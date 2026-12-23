@extends('adminlte::page')

@section('title', 'Chat asisten')

@section('content_header')
    <div class="u-page-header">
        <div>
            <h1 class="u-page-title">Chat asisten</h1>
            <p class="u-page-subtitle">Sesi tanya jawab operasional berbasis dokumen internal dan parameter persona</p>
        </div>
        <a href="{{ route('chat.index') }}" class="u-btn u-btn-secondary">
            Sesi baru
        </a>
    </div>
@stop

@section('content')
    <div class="u-page-enter">
        @if (session('success'))
            <div class="u-alert u-alert-success alert-dismissible fade show" role="alert">
                <span>{{ session('success') }}</span>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="u-alert u-alert-danger">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="u-chat-layout">
            <aside class="u-card">
                <div class="u-card-header">
                    <h2 class="u-card-title">Riwayat sesi</h2>
                    <span class="u-meta u-mono">{{ $sessions->count() }}</span>
                </div>
                <div class="u-session-list">
                    @forelse ($sessions as $sessionItem)
                        @php
                            $isActive = $activeSession && $activeSession->id === $sessionItem->id;
                        @endphp
                        <div class="u-session-item {{ $isActive ? 'is-active' : '' }}">
                            <a href="{{ route('chat.index', ['session' => $sessionItem->id]) }}" class="u-session-link">
                                <div class="u-session-title">
                                    {{ $sessionItem->title ?: 'Sesi #'.$sessionItem->id }}
                                </div>
                                <div class="u-session-meta">
                                    {{ $sessionItem->aiPersona->name ?? 'Default sistem' }} · {{ $sessionItem->model ?: $defaultModel }}
                                </div>
                            </a>
                            <form action="{{ route('chat.destroy', $sessionItem) }}"
                                  method="POST"
                                  onsubmit="return confirm('Hapus sesi chat ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="u-btn u-btn-ghost-danger u-btn-sm" title="Hapus sesi" aria-label="Hapus sesi">
                                    <i class="bi bi-trash3" style="font-size: 14px;"></i>
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="u-card-pad text-center u-meta">
                            Belum ada sesi percakapan
                        </div>
                    @endforelse
                </div>
            </aside>

            <section class="d-flex flex-column gap-3">
                <div class="u-card">
                    <div class="u-card-header flex-wrap">
                        <h2 class="u-card-title">
                            @if ($activeSession)
                                {{ $activeSession->title ?: 'Sesi #'.$activeSession->id }}
                            @else
                                Percakapan baru
                            @endif
                        </h2>
                        <div class="u-meta u-mono">
                            @if ($activeSession)
                                {{ $activeSession->model ?: $defaultModel }} · temp {{ number_format((float) $activeSession->temperature, 1) }} · top-p {{ number_format((float) $activeSession->top_p, 2) }} · ctx {{ $activeSession->num_ctx }}
                            @else
                                {{ $defaultModel }} · siap menerima pertanyaan
                            @endif
                        </div>
                    </div>

                    <div class="u-thread">
                        @if ($activeSession && $activeSession->messages->isNotEmpty())
                            @foreach ($activeSession->messages as $msg)
                                @if ($msg->role === 'user')
                                    <div class="u-msg-user">
                                        <div class="u-msg-head">
                                            <span class="u-msg-author">Teller / Pengguna</span>
                                            <span class="u-meta u-mono">{{ $msg->created_at?->format('H:i:s') }}</span>
                                        </div>
                                        <div style="white-space: pre-wrap;">{{ $msg->content }}</div>
                                    </div>
                                @else
                                    @php
                                        $parsed = json_decode($msg->content, true);
                                        $isValidJson = json_last_error() === JSON_ERROR_NONE && is_array($parsed);
                                        $isStructuredReply = $isValidJson && array_key_exists('jawaban', $parsed);
                                        $isFound = (bool) ($parsed['sumber_ditemukan'] ?? false);
                                    @endphp

                                    <div class="u-msg-assistant">
                                        <div class="u-msg-head">
                                            <span class="u-msg-author">
                                                {{ $activeSession->aiPersona->name ?? 'Asisten internal' }}
                                            </span>
                                            <span class="u-meta u-mono">{{ $msg->created_at?->format('H:i:s') }}</span>
                                        </div>

                                        @if ($isStructuredReply)
                                            <div class="u-compliance-slip {{ $isFound ? '' : 'is-unverified' }}">
                                                <p class="u-compliance-answer">{{ $parsed['jawaban'] }}</p>

                                                <div class="u-compliance-meta u-mono">
                                                    <span class="u-status">
                                                        <span class="u-dot {{ $isFound ? 'u-dot-positive' : 'u-dot-warning' }}"></span>
                                                        Sumber ditemukan: {{ $isFound ? 'true' : 'false' }}
                                                    </span>
                                                    <span>
                                                        Tingkat keyakinan: {{ $parsed['tingkat_keyakinan'] ?? '-' }}
                                                    </span>
                                                </div>
                                            </div>

                                            <details class="mt-2">
                                                <summary class="u-meta" style="cursor: pointer;">Lihat JSON mentah</summary>
                                                <pre class="u-raw-json mb-0"><code>{{ $msg->content }}</code></pre>
                                            </details>
                                        @else
                                            <div style="white-space: pre-wrap;">{{ $msg->content }}</div>
                                        @endif
                                    </div>
                                @endif
                            @endforeach
                        @else
                            <div class="py-4">
                                <p class="mb-2 fw-medium" style="color: var(--u-text-primary);">
                                    Ruang verifikasi dokumen internal
                                </p>
                                <p class="u-meta mb-0">
                                    Pilih persona dan kirim pertanyaan untuk memulai sesi. Model aktif dari konfigurasi:
                                    <span class="u-code-tag">{{ $defaultModel }}</span>
                                </p>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="u-card">
                    <form action="{{ route('chat.store') }}" method="POST" id="chat-form">
                        @csrf
                        @if ($activeSession)
                            <input type="hidden" name="chat_session_id" value="{{ $activeSession->id }}">
                        @endif

                        <div class="u-card-pad">
                            @if (! $activeSession)
                                <div class="row g-3 mb-3">
                                    <div class="col-md-5">
                                        <label for="ai_persona_id" class="u-label">Persona AI</label>
                                        <select id="ai_persona_id" name="ai_persona_id" class="u-select">
                                            <option value="">Default enterprise (konfigurasi sistem)</option>
                                            @foreach ($personas as $persona)
                                                <option value="{{ $persona->id }}"
                                                        data-temp="{{ $persona->temperature }}"
                                                        data-top-p="{{ $persona->top_p }}"
                                                        data-num-ctx="{{ $persona->num_ctx }}"
                                                        data-max-tokens="{{ $persona->max_tokens }}"
                                                        data-model="{{ $persona->default_model }}"
                                                        {{ old('ai_persona_id') == $persona->id || ($persona->is_default && ! old('ai_persona_id')) ? 'selected' : '' }}>
                                                    {{ $persona->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="col-md-4">
                                        <label for="model" class="u-label">Model Ollama</label>
                                        <input type="text"
                                               id="model"
                                               name="model"
                                               class="u-input u-mono"
                                               value="{{ old('model', $defaultModel) }}"
                                               placeholder="{{ $defaultModel }}">
                                    </div>

                                    <div class="col-md-3">
                                        <label for="response_format" class="u-label">Format output</label>
                                        <select id="response_format" name="response_format" class="u-select">
                                            <option value="json" {{ old('response_format', $defaultResponseFormat) === 'json' ? 'selected' : '' }}>JSON terstruktur</option>
                                            <option value="text" {{ old('response_format', $defaultResponseFormat) === 'text' ? 'selected' : '' }}>Teks biasa</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row g-3 mb-3 p-3 rounded" style="background-color: var(--u-bg-raised); border: 1px solid var(--u-border);">
                                    <div class="col-md-4">
                                        <label for="temperature" class="u-label">Temperature</label>
                                        <input type="number" step="0.1" min="0" max="2" id="temperature" name="temperature"
                                               class="u-input u-mono" value="{{ old('temperature', $defaultTemperature) }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="top_p" class="u-label">Top P</label>
                                        <input type="number" step="0.05" min="0" max="1" id="top_p" name="top_p"
                                               class="u-input u-mono" value="{{ old('top_p', $defaultTopP) }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="num_ctx" class="u-label">Num Ctx</label>
                                        <input type="number" min="512" max="32768" id="num_ctx" name="num_ctx"
                                               class="u-input u-mono" value="{{ old('num_ctx', $defaultNumCtx) }}">
                                    </div>

                                    @if ($hasKnowledgeDocument)
                                        <div class="col-12 pt-1">
                                            <div class="form-check mb-0">
                                                <input type="checkbox" class="form-check-input" id="include_document_context"
                                                       name="include_document_context" value="1" checked>
                                                <label class="form-check-label" for="include_document_context" style="font-size: 13px; color: var(--u-text-secondary);">
                                                    Sertakan dokumen SOP internal (Limit Transfer Harian Nasabah) sebagai konteks
                                                </label>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            <div>
                                <label for="message" class="u-label">Pertanyaan</label>
                                <textarea id="message"
                                          name="message"
                                          rows="3"
                                          class="u-textarea"
                                          placeholder="Contoh: Berapa limit transfer harian nasabah?"
                                          required>{{ old('message') }}</textarea>
                            </div>
                        </div>

                        <div class="u-card-footer">
                            <span class="u-meta">
                                @if ($activeSession)
                                    Melanjutkan riwayat sesi #{{ $activeSession->id }}
                                @else
                                    Sesi baru akan tersimpan ke riwayat percakapan
                                @endif
                            </span>
                            <button type="submit" class="u-btn u-btn-primary" id="chat-submit-btn">
                                Kirim ke Ollama
                            </button>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </div>
@stop

@section('js')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const personaSelect = document.getElementById('ai_persona_id');
        if (personaSelect) {
            personaSelect.addEventListener('change', function () {
                const selected = personaSelect.options[personaSelect.selectedIndex];
                if (!selected || !selected.value) return;
                const temp = document.getElementById('temperature');
                const topP = document.getElementById('top_p');
                const numCtx = document.getElementById('num_ctx');
                const model = document.getElementById('model');
                if (temp && selected.dataset.temp) temp.value = selected.dataset.temp;
                if (topP && selected.dataset.topP) topP.value = selected.dataset.topP;
                if (numCtx && selected.dataset.numCtx) numCtx.value = selected.dataset.numCtx;
                if (model && selected.dataset.model) model.value = selected.dataset.model;
            });
        }
    });
</script>
@stop
