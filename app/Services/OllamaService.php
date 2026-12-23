<?php

namespace App\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class OllamaService
{
    /**
     * Mengirim permintaan percakapan ke endpoint Ollama POST /api/chat.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options
     *
     * @throws RequestException
     */
    public function chat(string $model, array $messages, array $options = []): string
    {
        $resolvedModel = trim($model) !== ''
            ? $model
            : (string) config('services.ollama.default_model');

        $format = null;
        if (array_key_exists('format', $options)) {
            $format = $options['format'];
            unset($options['format']);
        }

        // Filter hanya nilai null agar nilai valid seperti temperature 0.0 tidak ikut terhapus.
        $filteredOptions = array_filter(
            $options,
            static fn (mixed $value): bool => $value !== null
        );

        // Ollama /api/chat memakai `num_predict` untuk membatasi token output;
        // kita pertahankan `max_tokens` sekaligus mengisi `num_predict` jika belum diset.
        if (isset($filteredOptions['max_tokens']) && ! isset($filteredOptions['num_predict'])) {
            $filteredOptions['num_predict'] = (int) $filteredOptions['max_tokens'];
        }

        $payload = [
            'model' => $resolvedModel,
            'messages' => $messages,
            'stream' => false,
        ];

        if ($format !== null) {
            $payload['format'] = $format;
        }

        // Hanya sertakan kunci options jika tidak kosong agar backward-compatible
        // dan menghindari serialisasi array kosong `[]` di JSON yang ditolak Ollama.
        if ($filteredOptions !== []) {
            $payload['options'] = $filteredOptions;
        }

        $timeout = $this->timeout();
        $currentMaxExecutionTime = (int) ini_get('max_execution_time');
        if ($currentMaxExecutionTime > 0 && $currentMaxExecutionTime < ($timeout + 30)) {
            @set_time_limit($timeout + 30);
        }

        $response = Http::timeout($timeout)
            ->acceptJson()
            ->post($this->baseUrl().'/api/chat', $payload);

        $response->throw();

        return (string) $response->json('message.content', '');
    }

    /**
     * Mengambil daftar model terpasang dari endpoint Ollama GET /api/tags.
     *
     * @return array<int, array<string, mixed>>
     */
    public function tags(): array
    {
        $response = Http::timeout($this->timeout())
            ->acceptJson()
            ->get($this->baseUrl().'/api/tags');

        $response->throw();

        $models = $response->json('models', []);

        return is_array($models) ? $models : [];
    }

    protected function baseUrl(): string
    {
        return rtrim((string) config('services.ollama.base_url'), '/');
    }

    protected function timeout(): int
    {
        return (int) config('services.ollama.timeout', 120);
    }
}
