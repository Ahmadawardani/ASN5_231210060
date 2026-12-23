<?php

namespace App\Http\Controllers;

use App\Models\AiPersona;
use App\Models\ChatSession;
use App\Services\OllamaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ChatController extends Controller
{
    /**
     * Menampilkan halaman antarmuka chat LLM atau daftar sesi dalam JSON.
     */
    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();

        $sessions = $user->chatSessions()
            ->with('aiPersona:id,name')
            ->latest('updated_at')
            ->get();

        $personas = $user->aiPersonas()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $activeSession = null;
        if ($request->filled('session')) {
            $activeSession = $user->chatSessions()
                ->with(['aiPersona', 'messages' => fn ($query) => $query->orderBy('id')])
                ->find($request->integer('session'));
        }

        if ($request->expectsJson()) {
            return response()->json([
                'sessions' => $sessions,
                'active_session' => $activeSession,
            ]);
        }

        return view('chat.index', [
            'sessions' => $sessions,
            'personas' => $personas,
            'activeSession' => $activeSession,
            'defaultModel' => config('services.ollama.default_model'),
            'defaultSystemPrompt' => $this->loadConfiguredFile(config('ai.system_prompt_path')),
            'hasKnowledgeDocument' => $this->loadConfiguredFile(config('ai.knowledge_document_path')) !== '',
            'defaultTemperature' => config('ai.default_temperature'),
            'defaultTopP' => config('ai.default_top_p'),
            'defaultNumCtx' => config('ai.default_num_ctx'),
            'defaultMaxTokens' => config('ai.default_max_tokens'),
            'defaultResponseFormat' => config('ai.default_response_format'),
        ]);
    }

    /**
     * Menampilkan detail sesi chat tertentu.
     */
    public function show(Request $request, ChatSession $chatSession): RedirectResponse|JsonResponse
    {
        abort_unless($chatSession->user_id === $request->user()->id, 403);

        $chatSession->load(['aiPersona', 'messages' => fn ($query) => $query->orderBy('id')]);

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $chatSession,
            ]);
        }

        return redirect()->route('chat.index', ['session' => $chatSession->id]);
    }

    /**
     * Membuat/melanjutkan chat session, menyimpan pesan user, mengirim riwayat ke Ollama, dan menyimpan jawaban.
     */
    public function store(Request $request, OllamaService $ollama): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'chat_session_id' => ['nullable', 'integer', 'exists:chat_sessions,id'],
            'ai_persona_id' => ['nullable', 'integer', 'exists:ai_personas,id'],
            'message' => ['required', 'string', 'max:5000'],
            'model' => ['nullable', 'string', 'max:100'],
            'system_prompt' => ['nullable', 'string', 'max:10000'],
            'temperature' => ['nullable', 'numeric', 'between:0,2'],
            'top_p' => ['nullable', 'numeric', 'between:0,1'],
            'num_ctx' => ['nullable', 'integer', 'min:512', 'max:32768'],
            'max_tokens' => ['nullable', 'integer', 'min:1'],
            'response_format' => ['nullable', 'in:json,text'],
            'include_document_context' => ['nullable', 'boolean'],
            'context_document' => ['nullable', 'string', 'max:20000'],
        ]);

        $user = $request->user();
        $isNewSession = empty($validated['chat_session_id']);
        $persona = null;

        if (! $isNewSession) {
            $session = ChatSession::query()
                ->where('user_id', $user->id)
                ->findOrFail($validated['chat_session_id']);
            $persona = $session->aiPersona;
        } else {
            if (! empty($validated['ai_persona_id'])) {
                $persona = AiPersona::query()
                    ->where('user_id', $user->id)
                    ->findOrFail($validated['ai_persona_id']);
            } else {
                $persona = $user->aiPersonas()->where('is_default', true)->first();
            }

            $systemPrompt = $validated['system_prompt']
                ?? $persona?->system_prompt
                ?? $this->loadConfiguredFile(config('ai.system_prompt_path'));

            $model = $validated['model']
                ?? $persona?->default_model
                ?? (string) config('services.ollama.default_model');

            $temperature = array_key_exists('temperature', $validated) && $validated['temperature'] !== null
                ? (float) $validated['temperature']
                : ($persona?->temperature ?? (float) config('ai.default_temperature', 0.0));

            $topP = array_key_exists('top_p', $validated) && $validated['top_p'] !== null
                ? (float) $validated['top_p']
                : ($persona?->top_p ?? (float) config('ai.default_top_p', 0.9));

            $numCtx = array_key_exists('num_ctx', $validated) && $validated['num_ctx'] !== null
                ? (int) $validated['num_ctx']
                : ($persona?->num_ctx ?? (int) config('ai.default_num_ctx', 4096));

            $maxTokens = array_key_exists('max_tokens', $validated) && $validated['max_tokens'] !== null
                ? (int) $validated['max_tokens']
                : ($persona?->max_tokens ?? config('ai.default_max_tokens'));

            $session = ChatSession::query()->create([
                'user_id' => $user->id,
                'ai_persona_id' => $persona?->id,
                'title' => Str::limit($validated['message'], 60),
                'model' => $model,
                'system_prompt' => $systemPrompt,
                'temperature' => $temperature,
                'top_p' => $topP,
                'num_ctx' => $numCtx,
                'max_tokens' => $maxTokens,
            ]);
        }

        // Simpan pesan user ke tabel chat_messages.
        $userMessage = $session->messages()->create([
            'role' => 'user',
            'content' => $validated['message'],
        ]);

        $effectiveSystemPrompt = $this->buildEffectiveSystemPrompt(
            (string) $session->system_prompt,
            $request,
            $validated
        );

        // Susun riwayat percakapan (system prompt + seluruh riwayat chat_messages) untuk dikirim ke Ollama.
        $messages = [];
        if ($effectiveSystemPrompt !== '') {
            $messages[] = [
                'role' => 'system',
                'content' => $effectiveSystemPrompt,
            ];
        }

        $history = $session->messages()
            ->orderBy('id')
            ->get(['role', 'content']);

        foreach ($history as $item) {
            $messages[] = [
                'role' => $item->role,
                'content' => $item->content,
            ];
        }

        $options = [
            'temperature' => $session->temperature,
            'top_p' => $session->top_p,
            'num_ctx' => $session->num_ctx,
            'max_tokens' => $session->max_tokens,
        ];

        $responseFormat = $this->resolveResponseFormat($request, $validated, (string) $session->system_prompt, $persona);
        if ($responseFormat === 'json') {
            $options['format'] = 'json';
        }

        $resolvedModel = filled($session->model)
            ? (string) $session->model
            : (string) config('services.ollama.default_model');

        try {
            $assistantReply = $ollama->chat($resolvedModel, $messages, $options);
        } catch (\Throwable $exception) {
            Log::error('Gagal memanggil OllamaService::chat', [
                'chat_session_id' => $session->id,
                'model' => $resolvedModel,
                'error' => $exception->getMessage(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Gagal menghubungi layanan Ollama.',
                    'error' => $exception->getMessage(),
                    'session_id' => $session->id,
                ], 502);
            }

            return redirect()
                ->route('chat.index', ['session' => $session->id])
                ->withErrors(['ollama' => 'Gagal menghubungi layanan Ollama: '.$exception->getMessage()]);
        }

        // Simpan jawaban dari Ollama ke tabel chat_messages.
        $assistantMessage = $session->messages()->create([
            'role' => 'assistant',
            'content' => $assistantReply,
        ]);

        $session->touch();

        if ($request->expectsJson()) {
            $decoded = json_decode($assistantReply, true);

            return response()->json([
                'session' => $session->fresh('aiPersona'),
                'user_message' => $userMessage,
                'assistant_message' => $assistantMessage,
                'raw_response' => $assistantReply,
                'parsed_json' => json_last_error() === JSON_ERROR_NONE ? $decoded : null,
            ], $isNewSession ? 201 : 200);
        }

        return redirect()
            ->route('chat.index', ['session' => $session->id])
            ->with('success', 'Respons AI berhasil diterima dan disimpan.');
    }

    /**
     * Menghapus sesi chat beserta riwayat pesannya.
     */
    public function destroy(Request $request, ChatSession $chatSession): RedirectResponse|JsonResponse
    {
        abort_unless($chatSession->user_id === $request->user()->id, 403);

        $chatSession->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Sesi chat berhasil dihapus.',
            ]);
        }

        return redirect()
            ->route('chat.index')
            ->with('success', 'Sesi chat berhasil dihapus.');
    }

    /**
     * Menggabungkan system prompt sesi dengan dokumen referensi internal bila diaktifkan.
     *
     * @param  array<string, mixed>  $validated
     */
    protected function buildEffectiveSystemPrompt(string $basePrompt, Request $request, array $validated): string
    {
        $prompt = trim($basePrompt);

        if (! empty($validated['context_document'])) {
            return trim($prompt."\n\n".$validated['context_document']);
        }

        $shouldIncludeDoc = $request->has('include_document_context')
            ? $request->boolean('include_document_context')
            : str_contains($prompt, 'Informasi tidak ditemukan dalam dokumen');

        if (! $shouldIncludeDoc) {
            return $prompt;
        }

        $documentContent = $this->loadConfiguredFile(config('ai.knowledge_document_path'));

        if ($documentContent === '') {
            return $prompt;
        }

        return trim($prompt."\n\n".$documentContent);
    }

    /**
     * Menentukan apakah respons Ollama harus menggunakan format JSON terstruktur.
     *
     * @param  array<string, mixed>  $validated
     */
    protected function resolveResponseFormat(Request $request, array $validated, string $systemPrompt, ?AiPersona $persona): ?string
    {
        if (! empty($validated['response_format'])) {
            return $validated['response_format'] === 'json' ? 'json' : null;
        }

        if ($persona === null && empty($validated['system_prompt'])) {
            $configured = config('ai.default_response_format');

            return $configured === 'json' ? 'json' : null;
        }

        if (str_contains($systemPrompt, 'JSON') || str_contains($systemPrompt, 'json')) {
            return 'json';
        }

        return null;
    }

    /**
     * Memuat teks prompt atau dokumen referensi dari path yang dikonfigurasi.
     */
    protected function loadConfiguredFile(?string $path): string
    {
        if (! is_string($path) || trim($path) === '') {
            return '';
        }

        $fullPath = str_starts_with($path, DIRECTORY_SEPARATOR) || preg_match('/^[A-Za-z]:\\\\/', $path)
            ? $path
            : base_path($path);

        if (! File::exists($fullPath)) {
            return '';
        }

        return trim(File::get($fullPath));
    }
}
