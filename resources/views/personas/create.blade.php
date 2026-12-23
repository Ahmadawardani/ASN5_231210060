@extends('adminlte::page')

@section('title', 'Tambah persona')

@section('content_header')
    <div class="u-page-header">
        <div>
            <h1 class="u-page-title">Tambah persona AI</h1>
            <p class="u-page-subtitle">Definisikan instruksi peran dan parameter inferensi baru</p>
        </div>
        <a href="{{ route('personas.index') }}" class="u-btn u-btn-secondary">Kembali</a>
    </div>
@stop

@section('content')
    <div class="u-page-enter">
        <div class="u-card">
            <form action="{{ route('personas.store') }}" method="POST">
                @csrf
                <div class="u-card-pad">
                    @include('personas._form', ['persona' => null])
                </div>
                <div class="u-card-footer">
                    <a href="{{ route('personas.index') }}" class="u-btn u-btn-secondary">Batal</a>
                    <button type="submit" class="u-btn u-btn-primary">Simpan persona</button>
                </div>
            </form>
        </div>
    </div>
@stop
