@extends('adminlte::auth.register')

@section('title', 'Daftar')

@section('auth_body')
    <div class="mb-4">
        <h2 class="mb-1" style="font-size: 18px; font-weight: 500; color: var(--u-text-primary); letter-spacing: -0.015em;">
            Buat akun baru
        </h2>
        <p class="mb-0" style="font-size: 13px; color: var(--u-text-secondary);">
            Daftarkan akun untuk mengelola persona AI dan riwayat sesi chat
        </p>
    </div>

    @if ($errors->any())
        <div class="u-alert u-alert-danger mb-3">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('register.process') }}" method="POST">
        @csrf

        <div class="mb-3">
            <label for="name" class="u-label">Nama lengkap</label>
            <input type="text"
                   id="name"
                   name="name"
                   class="u-input @error('name') is-invalid @enderror"
                   placeholder="Nama lengkap"
                   value="{{ old('name') }}"
                   required
                   autofocus>
        </div>

        <div class="mb-3">
            <label for="email" class="u-label">Email</label>
            <input type="email"
                   id="email"
                   name="email"
                   class="u-input @error('email') is-invalid @enderror"
                   placeholder="nama@perusahaan.com"
                   value="{{ old('email') }}"
                   required>
        </div>

        <div class="mb-3">
            <label for="password" class="u-label">Kata sandi</label>
            <input type="password"
                   id="password"
                   name="password"
                   class="u-input @error('password') is-invalid @enderror"
                   placeholder="Minimal 8 karakter"
                   required>
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="u-label">Konfirmasi kata sandi</label>
            <input type="password"
                   id="password_confirmation"
                   name="password_confirmation"
                   class="u-input"
                   placeholder="Ulangi kata sandi"
                   required>
        </div>

        <button type="submit" class="u-btn u-btn-primary w-100">
            Daftar
        </button>
    </form>
@stop

@section('auth_footer')
    <p class="mb-0 text-center" style="font-size: 13px; color: var(--u-text-secondary);">
        Sudah memiliki akun?
        <a href="{{ route('login') }}" class="u-stat-link">Masuk</a>
    </p>
@stop
