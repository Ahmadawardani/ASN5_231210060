@extends('adminlte::page')

@section('title', 'Edit persona')

@section('content_header')
    <div class="u-page-header">
        <div>
            <h1 class="u-page-title">Edit persona: {{ $persona->name }}</h1>
            <p class="u-page-subtitle">Perbarui system prompt dan parameter inferensi persona</p>
        </div>
        <a href="{{ route('personas.index') }}" class="u-btn u-btn-secondary">Kembali</a>
    </div>
@stop

@section('content')
    <div class="u-page-enter">
        <div class="u-card">
            <form action="{{ route('personas.update', $persona) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="u-card-pad">
                    @include('personas._form', ['persona' => $persona])
                </div>
                <div class="u-card-footer">
                    <a href="{{ route('personas.index') }}" class="u-btn u-btn-secondary">Batal</a>
                    <button type="submit" class="u-btn u-btn-primary">Perbarui persona</button>
                </div>
            </form>
        </div>
    </div>
@stop
