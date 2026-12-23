@extends('adminlte::page')

@section('title', 'Ringkasan')

@section('content_header')
    <div class="u-page-header">
        <div>
            <h1 class="u-page-title">Ringkasan operasional</h1>
            <p class="u-page-subtitle">Status asisten internal dan referensi dokumen aktif untuk {{ Auth::user()->name }}</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('personas.index') }}" class="u-btn u-btn-secondary">
                Kelola persona
            </a>
            <a href="{{ route('chat.index') }}" class="u-btn u-btn-primary">
                Mulai sesi chat
            </a>
        </div>
    </div>
@stop

@section('content')
    <div class="u-page-enter">
        <div class="u-stat-grid">
            <div class="u-stat-card">
                <span class="u-stat-label">Persona AI terdaftar</span>
                <div class="u-stat-value">{{ $personaCount }}</div>
                <div class="u-stat-foot">
                    <span>Default: {{ $defaultPersona->name ?? 'Konfigurasi sistem' }}</span>
                    <a href="{{ route('personas.index') }}" class="u-stat-link">Lihat daftar</a>
                </div>
            </div>

            <div class="u-stat-card">
                <span class="u-stat-label">Sesi chat tersimpan</span>
                <div class="u-stat-value">{{ $sessionCount }}</div>
                <div class="u-stat-foot">
                    <span>Riwayat percakapan &amp; audit JSON</span>
                    <a href="{{ route('chat.index') }}" class="u-stat-link">Buka ruang chat</a>
                </div>
            </div>

            <div class="u-stat-card">
                <span class="u-stat-label">Model aktif Ollama</span>
                <div class="u-stat-value u-stat-model">{{ $ollamaModel }}</div>
                <div class="u-stat-foot u-mono">
                    <span class="u-status">
                        <span class="u-dot u-dot-accent"></span>
                        {{ $ollamaBaseUrl }}
                    </span>
                    <span>{{ $ollamaTimeout }}s timeout</span>
                </div>
            </div>
        </div>

        <div class="u-dash-grid">
            <div class="u-card">
                <div class="u-card-header">
                    <h2 class="u-card-title">Referensi dokumen SOP aktif</h2>
                    @if ($sopPath)
                        <span class="u-code-tag">{{ $sopPath }}</span>
                    @endif
                </div>
                <div class="u-card-pad">
                    @if ($sopContent !== '')
                        <pre class="u-raw-json m-0">{{ $sopContent }}</pre>
                    @else
                        <p class="u-meta mb-0">Belum ada dokumen referensi yang terpasang pada konfigurasi sistem.</p>
                    @endif
                </div>
            </div>

            <div class="u-card">
                <div class="u-card-header">
                    <h2 class="u-card-title">Sesi terbaru</h2>
                    <a href="{{ route('chat.index') }}" class="u-stat-link">Semua sesi</a>
                </div>
                @if ($recentSessions->isNotEmpty())
                    <div class="table-responsive">
                        <table class="u-table">
                            <thead>
                                <tr>
                                    <th>Topik</th>
                                    <th class="u-num">Pesan</th>
                                    <th class="u-num">Waktu</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentSessions as $sessionItem)
                                    <tr>
                                        <td>
                                            <a href="{{ route('chat.index', ['session' => $sessionItem->id]) }}"
                                               class="text-decoration-none fw-medium"
                                               style="color: var(--u-text-primary);">
                                                {{ $sessionItem->title ?: 'Sesi #'.$sessionItem->id }}
                                            </a>
                                            <div class="u-meta u-mono">
                                                {{ $sessionItem->aiPersona->name ?? 'Default sistem' }}
                                            </div>
                                        </td>
                                        <td class="u-num">{{ $sessionItem->messages_count }}</td>
                                        <td class="u-num u-meta">{{ $sessionItem->updated_at?->format('H:i') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="u-card-pad">
                        <p class="u-meta mb-0">Belum ada sesi chat tersimpan. Mulai percakapan pertama di ruang chat.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
@stop
