<?php

namespace Tests\Unit;

use App\Services\OllamaService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OllamaServiceTest extends TestCase
{
    public function test_chat_posts_to_api_chat_and_filters_null_options(): void
    {
        config([
            'services.ollama.base_url' => 'http://127.0.0.1:11434',
            'services.ollama.default_model' => 'qwen2.5-coder:3b',
            'services.ollama.timeout' => 95,
        ]);

        Http::fake([
            'http://127.0.0.1:11434/api/chat' => Http::response([
                'message' => [
                    'role' => 'assistant',
                    'content' => 'Respons uji dari Ollama',
                ],
            ], 200),
        ]);

        $service = new OllamaService();
        $reply = $service->chat(
            'qwen2.5-coder:3b',
            [
                ['role' => 'system', 'content' => 'Aturan sistem'],
                ['role' => 'user', 'content' => 'Halo'],
            ],
            [
                'temperature' => 0.0,
                'top_p' => 0.9,
                'num_ctx' => 4096,
                'max_tokens' => null,
            ]
        );

        $this->assertSame('Respons uji dari Ollama', $reply);

        Http::assertSent(function (Request $request): bool {
            $data = $request->data();

            return $request->url() === 'http://127.0.0.1:11434/api/chat'
                && $request->method() === 'POST'
                && $data['model'] === 'qwen2.5-coder:3b'
                && $data['stream'] === false
                && array_key_exists('options', $data)
                && $data['options']['temperature'] === 0.0
                && $data['options']['top_p'] === 0.9
                && $data['options']['num_ctx'] === 4096
                && ! array_key_exists('max_tokens', $data['options']);
        });
    }

    public function test_chat_is_backward_compatible_when_options_empty(): void
    {
        config([
            'services.ollama.base_url' => 'http://127.0.0.1:11434',
            'services.ollama.default_model' => 'qwen2.5-coder:3b',
            'services.ollama.timeout' => 120,
        ]);

        Http::fake([
            'http://127.0.0.1:11434/api/chat' => Http::response([
                'message' => [
                    'role' => 'assistant',
                    'content' => 'Tanpa opsi',
                ],
            ], 200),
        ]);

        $service = new OllamaService();
        $reply = $service->chat('qwen2.5-coder:3b', [
            ['role' => 'user', 'content' => 'Tes tanpa options'],
        ]);

        $this->assertSame('Tanpa opsi', $reply);

        Http::assertSent(function (Request $request): bool {
            $data = $request->data();

            return $request->url() === 'http://127.0.0.1:11434/api/chat'
                && ! array_key_exists('options', $data)
                && ! array_key_exists('format', $data);
        });
    }

    public function test_chat_forwards_all_options_and_top_level_json_format(): void
    {
        config([
            'services.ollama.base_url' => 'http://127.0.0.1:11434',
            'services.ollama.default_model' => 'qwen2.5-coder:3b',
            'services.ollama.timeout' => 120,
        ]);

        Http::fake([
            'http://127.0.0.1:11434/api/chat' => Http::response([
                'message' => [
                    'role' => 'assistant',
                    'content' => '{"jawaban":"OK","sumber_ditemukan":true,"tingkat_keyakinan":"tinggi"}',
                ],
            ], 200),
        ]);

        $service = new OllamaService();
        $reply = $service->chat(
            '',
            [['role' => 'user', 'content' => 'Uji format json']],
            [
                'temperature' => 0.2,
                'top_p' => 0.8,
                'num_ctx' => 2048,
                'max_tokens' => 256,
                'format' => 'json',
            ]
        );

        $this->assertJson($reply);

        Http::assertSent(function (Request $request): bool {
            $data = $request->data();

            return $data['model'] === 'qwen2.5-coder:3b'
                && $data['format'] === 'json'
                && $data['options']['temperature'] === 0.2
                && $data['options']['top_p'] === 0.8
                && $data['options']['num_ctx'] === 2048
                && $data['options']['max_tokens'] === 256
                && $data['options']['num_predict'] === 256;
        });
    }
}
