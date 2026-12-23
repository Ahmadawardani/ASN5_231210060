@extends('adminlte::page')

@section('title', 'Persona AI')

@section('content_header')
    <div class="u-page-header">
        <div>
            <h1 class="u-page-title">Persona AI</h1>
            <p class="u-page-subtitle">Konfigurasi system prompt dan parameter inferensi per asisten</p>
        </div>
        <a href="{{ route('personas.create') }}" class="u-btn u-btn-primary">
            Tambah persona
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

        <div class="u-card">
            <div class="u-card-header">
                <h2 class="u-card-title">Daftar persona</h2>
                <span class="u-meta u-mono">{{ $personas->count() }} terdaftar</span>
            </div>
            <div class="table-responsive">
                <table class="u-table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Model</th>
                            <th class="u-num">Temperature</th>
                            <th class="u-num">Top P</th>
                            <th class="u-num">Num Ctx</th>
                            <th class="u-num">Max tokens</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($personas as $persona)
                            <tr>
                                <td>
                                    <div class="fw-medium">{{ $persona->name }}</div>
                                    @if ($persona->description)
                                        <div class="u-meta mt-1">{{ $persona->description }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="u-code-tag">
                                        {{ $persona->default_model ?: $defaultModel.' (config)' }}
                                    </span>
                                </td>
                                <td class="u-num">{{ number_format((float) $persona->temperature, 1) }}</td>
                                <td class="u-num">{{ number_format((float) $persona->top_p, 2) }}</td>
                                <td class="u-num">{{ number_format((int) $persona->num_ctx, 0, ',', '.') }}</td>
                                <td class="u-num">{{ $persona->max_tokens !== null ? number_format((int) $persona->max_tokens, 0, ',', '.') : '—' }}</td>
                                <td>
                                    @if ($persona->is_default)
                                        <span class="u-status">
                                            <span class="u-dot u-dot-accent"></span>
                                            Default
                                        </span>
                                    @else
                                        <span class="u-status">
                                            <span class="u-dot"></span>
                                            Aktif
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('personas.edit', $persona) }}" class="u-btn u-btn-secondary u-btn-sm">
                                        Edit
                                    </a>
                                    <form action="{{ route('personas.destroy', $persona) }}"
                                          method="POST"
                                          class="d-inline ms-1"
                                          onsubmit="return confirm('Hapus persona {{ $persona->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="u-btn u-btn-ghost-danger u-btn-sm">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 u-meta">
                                    Belum ada persona AI tersimpan
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@stop
