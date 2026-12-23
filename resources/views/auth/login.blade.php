@extends('adminlte::auth.login')

@section('title', 'Masuk')

@section('auth_body')
    <div class="mb-4">
        <h2 class="mb-1" style="font-size: 18px; font-weight: 500; color: var(--u-text-primary); letter-spacing: -0.015em;">
            Masuk ke ruang kerja
        </h2>
        <p class="mb-0" style="font-size: 13px; color: var(--u-text-secondary);">
            Gunakan akun terdaftar untuk mengakses asisten dan konfigurasi persona
        </p>
    </div>

    @if ($errors->any())
        <div class="u-alert u-alert-danger mb-3">
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form action="{{ route('login.process') }}" method="POST">
        @csrf

        <div class="mb-3">
            <label for="email" class="u-label">Email</label>
            <input type="email"
                   id="email"
                   name="email"
                   class="u-input @error('email') is-invalid @enderror"
                   placeholder="nama@perusahaan.com"
                   value="{{ old('email') }}"
                   required
                   autofocus>
        </div>

        <div class="mb-4">
            <label for="password" class="u-label">Kata sandi</label>
            <input type="password"
                   id="password"
                   name="password"
                   class="u-input @error('password') is-invalid @enderror"
                   placeholder="Masukkan kata sandi"
                   required>
        </div>

        <button type="submit" class="u-btn u-btn-primary w-100">
            Masuk
        </button>
    </form>
@stop

@section('auth_footer')
    <p class="mb-0 text-center" style="font-size: 13px; color: var(--u-text-secondary);">
        Belum memiliki akun?
        <a href="{{ route('register') }}" class="u-stat-link">Daftar akun</a>
    </p>
@stop
