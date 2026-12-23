<?php

namespace Tests\Feature;

use App\Models\AiPersona;
use App\Models\ChatSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PersonaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_persona_resource_excludes_show_route(): void
    {
        $this->assertFalse(Route::has('personas.show'));
        $this->assertTrue(Route::has('personas.index'));
        $this->assertTrue(Route::has('personas.create'));
        $this->assertTrue(Route::has('personas.store'));
        $this->assertTrue(Route::has('personas.edit'));
        $this->assertTrue(Route::has('personas.update'));
        $this->assertTrue(Route::has('personas.destroy'));
    }

    public function test_user_can_crud_ai_persona_and_model_casts_and_relations_work(): void
    {
        $user = User::factory()->create();

        $createResponse = $this->actingAs($user)->postJson(route('personas.store'), [
            'name' => 'Asisten Rekrutmen',
            'description' => 'Membantu proses seleksi kandidat HR.',
            'system_prompt' => 'Anda adalah asisten rekrutmen divisi HR yang objektif.',
            'default_model' => 'qwen2.5-coder:3b',
            'temperature' => 0.7,
            'top_p' => 0.9,
            'num_ctx' => 4096,
            'max_tokens' => 512,
            'is_default' => true,
        ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('data.name', 'Asisten Rekrutmen');

        $persona = AiPersona::query()->firstOrFail();

        $this->assertSame($user->id, $persona->user->id);
        $this->assertTrue($user->aiPersonas->contains($persona));
        $this->assertIsFloat($persona->temperature);
        $this->assertIsFloat($persona->top_p);
        $this->assertIsInt($persona->num_ctx);
        $this->assertIsInt($persona->max_tokens);
        $this->assertIsBool($persona->is_default);
        $this->assertTrue($persona->is_default);

        $updateResponse = $this->actingAs($user)->putJson(route('personas.update', $persona), [
            'name' => 'Asisten Payroll',
            'description' => 'Membantu kebijakan payroll HR.',
            'system_prompt' => 'Anda adalah asisten payroll divisi HR.',
            'temperature' => 0.2,
            'top_p' => 0.85,
            'num_ctx' => 8192,
            'max_tokens' => 1024,
            'is_default' => false,
        ]);

        $updateResponse->assertOk()
            ->assertJsonPath('data.name', 'Asisten Payroll');

        $session = ChatSession::query()->create([
            'user_id' => $user->id,
            'ai_persona_id' => $persona->id,
            'title' => 'Tes Relasi Persona',
            'model' => 'qwen2.5-coder:3b',
        ]);

        $this->assertTrue($persona->chatSessions->contains($session));

        $this->actingAs($user)->get(route('personas.index'))->assertOk()->assertSee('Asisten Payroll');
        $this->actingAs($user)->get(route('personas.create'))->assertOk();
        $this->actingAs($user)->get(route('personas.edit', $persona))->assertOk()->assertSee('Asisten Payroll');

        $deleteResponse = $this->actingAs($user)->deleteJson(route('personas.destroy', $persona));
        $deleteResponse->assertOk();

        $this->assertDatabaseMissing('ai_personas', ['id' => $persona->id]);
        $this->assertNull($session->fresh()->ai_persona_id);
    }

    public function test_returns_422_json_when_temperature_is_2_5_and_top_p_is_1_2(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('personas.store'), [
            'name' => 'Persona Invalid',
            'description' => 'Uji validasi parameter di luar batas.',
            'system_prompt' => 'Anda adalah asisten HR.',
            'temperature' => 2.5,
            'top_p' => 1.2,
            'num_ctx' => 4096,
            'max_tokens' => 500,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['temperature', 'top_p']);
    }

    public function test_returns_422_json_for_invalid_num_ctx_and_max_tokens(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('personas.store'), [
            'name' => 'Persona Invalid Ctx',
            'system_prompt' => 'Anda adalah asisten HR.',
            'temperature' => 0.7,
            'top_p' => 0.9,
            'num_ctx' => 256,
            'max_tokens' => 0,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['num_ctx', 'max_tokens']);
    }

    public function test_user_cannot_edit_or_delete_other_users_persona(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $persona = AiPersona::query()->create([
            'user_id' => $owner->id,
            'name' => 'Persona Rahasia',
            'system_prompt' => 'Prompt internal',
            'temperature' => 0.5,
            'top_p' => 0.9,
            'num_ctx' => 4096,
        ]);

        $this->actingAs($otherUser)
            ->putJson(route('personas.update', $persona), [
                'name' => 'Ubah',
                'system_prompt' => 'Prompt baru',
                'temperature' => 0.5,
                'top_p' => 0.9,
                'num_ctx' => 4096,
            ])
            ->assertStatus(403);

        $this->actingAs($otherUser)
            ->deleteJson(route('personas.destroy', $persona))
            ->assertStatus(403);
    }
}
