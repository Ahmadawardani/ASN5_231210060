<?php

namespace Tests\Feature;

use App\Models\AiPersona;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_enterprise_system_prompt_file_meets_minimum_word_count_and_anatomy(): void
    {
        $path = base_path((string) config('ai.system_prompt_path'));
        $this->assertFileExists($path);

        $content = File::get($path);
        $wordCount = str_word_count($content);

        $this->assertGreaterThanOrEqual(120, $wordCount);
        $this->assertStringContainsString('[PERAN]', $content);
        $this->assertStringContainsString('[RUANG LINGKUP]', $content);
        $this->assertStringContainsString('[ATURAN DAN LARANGAN]', $content);
        $this->assertStringContainsString('[FORMAT JAWABAN]', $content);
        $this->assertStringContainsString('[PENANGANAN DATA TIDAK DITEMUKAN]', $content);
        $this->assertStringContainsString(
            'jawab Informasi tidak ditemukan dalam dokumen bila konteks tidak memuat jawabannya',
            $content
        );
    }

    public function test_chat_store_creates_session_saves_messages_and_returns_valid_json_schema(): void
    {
        config([
            'services.ollama.base_url' => 'http://127.0.0.1:11434',
            'services.ollama.default_model' => 'qwen2.5-coder:3b',
            'services.ollama.timeout' => 120,
        ]);

        $user = User::factory()->create();
        $persona = AiPersona::query()->create([
            'user_id' => $user->id,
            'name' => 'Asisten Teller Bank (Enterprise JSON)',
            'system_prompt' => File::get(base_path((string) config('ai.system_prompt_path'))),
            'temperature' => 0.0,
            'top_p' => 0.9,
            'num_ctx' => 4096,
            'max_tokens' => null,
            'is_default' => true,
        ]);

        $expectedReply = json_encode([
            'jawaban' => 'Limit transfer harian nasabah Tabungan Reguler antar rekening bank yang sama Rp 25.000.000/hari dan antar bank Rp 15.000.000/hari.',
            'sumber_ditemukan' => true,
            'tingkat_keyakinan' => 'tinggi',
        ], JSON_UNESCAPED_SLASHES);

        Http::fake([
            'http://127.0.0.1:11434/api/chat' => Http::response([
                'message' => [
                    'role' => 'assistant',
                    'content' => $expectedReply,
                ],
            ], 200),
        ]);

        $response = $this->actingAs($user)->postJson(route('chat.store'), [
            'ai_persona_id' => $persona->id,
            'message' => 'Berapa limit transfer harian nasabah?',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('session.user_id', $user->id)
            ->assertJsonPath('session.ai_persona_id', $persona->id)
            ->assertJsonPath('session.temperature', 0)
            ->assertJsonPath('parsed_json.sumber_ditemukan', true)
            ->assertJsonPath('parsed_json.tingkat_keyakinan', 'tinggi');

        $this->assertDatabaseHas('chat_sessions', [
            'user_id' => $user->id,
            'ai_persona_id' => $persona->id,
            'model' => 'qwen2.5-coder:3b',
            'temperature' => 0.0,
            'top_p' => 0.9,
            'num_ctx' => 4096,
        ]);

        $this->assertDatabaseHas('chat_messages', [
            'role' => 'user',
            'content' => 'Berapa limit transfer harian nasabah?',
        ]);

        $this->assertDatabaseHas('chat_messages', [
            'role' => 'assistant',
            'content' => $expectedReply,
        ]);

        Http::assertSent(function (Request $request): bool {
            $data = $request->data();

            return $data['model'] === 'qwen2.5-coder:3b'
                && $data['format'] === 'json'
                && (float) $data['options']['temperature'] === 0.0
                && count($data['messages']) === 2
                && $data['messages'][0]['role'] === 'system'
                && str_contains($data['messages'][0]['content'], 'SOP LIMIT TRANSFER HARIAN NASABAH')
                && $data['messages'][1]['role'] === 'user'
                && $data['messages'][1]['content'] === 'Berapa limit transfer harian nasabah?';
        });

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('qwen2.5-coder:3b');

        $this->actingAs($user)
            ->get(route('chat.index'))
            ->assertOk()
            ->assertSee('Chat asisten')
            ->assertSee('Riwayat sesi');

        $sessionId = $response->json('session.id');
        $this->actingAs($user)
            ->get(route('chat.index', ['session' => $sessionId]))
            ->assertOk()
            ->assertSee('Berapa limit transfer harian nasabah?')
            ->assertSee('Sumber ditemukan: true');
    }

    public function test_chat_store_continues_session_history_and_handles_out_of_document_response(): void
    {
        config([
            'services.ollama.base_url' => 'http://127.0.0.1:11434',
            'services.ollama.default_model' => 'qwen2.5-coder:3b',
        ]);

        $user = User::factory()->create();

        $firstReply = json_encode([
            'jawaban' => 'Nasabah Tabungan Gold memiliki limit transfer antar bank Rp 50.000.000/hari.',
            'sumber_ditemukan' => true,
            'tingkat_keyakinan' => 'tinggi',
        ]);

        $secondReply = json_encode([
            'jawaban' => 'Informasi tidak ditemukan dalam dokumen',
            'sumber_ditemukan' => false,
            'tingkat_keyakinan' => 'rendah',
        ]);

        Http::fake([
            'http://127.0.0.1:11434/api/chat' => Http::sequence()
                ->push(['message' => ['role' => 'assistant', 'content' => $firstReply]], 200)
                ->push(['message' => ['role' => 'assistant', 'content' => $secondReply]], 200),
        ]);

        $first = $this->actingAs($user)->postJson(route('chat.store'), [
            'message' => 'Berapa limit transfer nasabah Gold?',
        ]);

        $first->assertStatus(201);
        $sessionId = $first->json('session.id');

        $second = $this->actingAs($user)->postJson(route('chat.store'), [
            'chat_session_id' => $sessionId,
            'message' => 'Berapa suku bunga pinjaman KPR subsidi?',
        ]);

        $second->assertStatus(200)
            ->assertJsonPath('parsed_json.jawaban', 'Informasi tidak ditemukan dalam dokumen')
            ->assertJsonPath('parsed_json.sumber_ditemukan', false)
            ->assertJsonPath('parsed_json.tingkat_keyakinan', 'rendah');

        $this->assertDatabaseCount('chat_messages', 4);

        $recorded = Http::recorded();
        $secondPayload = $recorded[1][0]->data();

        $this->assertCount(4, $secondPayload['messages']);
        $this->assertSame('system', $secondPayload['messages'][0]['role']);
        $this->assertSame('user', $secondPayload['messages'][1]['role']);
        $this->assertSame('assistant', $secondPayload['messages'][2]['role']);
        $this->assertSame('user', $secondPayload['messages'][3]['role']);
    }
}
