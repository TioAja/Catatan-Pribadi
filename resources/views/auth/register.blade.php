@extends('layouts.app')

@section('title', 'Registrasi — CatatanAman')

@section('content')
<div class="card">
    <h1>Registrasi Akun</h1>
    <p class="muted">Buat akun pengguna baru untuk menyimpan catatan pribadi Anda.</p>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="form-group">
            <label for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                value="{{ old('username') }}"
                minlength="3"
                maxlength="32"
                pattern="[a-zA-Z0-9_]+"
                required
                autofocus
            >
            <small class="muted">3–32 karakter (hanya huruf, angka, dan underscore).</small>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                minlength="8"
                maxlength="72"
                required
            >
            <small class="muted">Minimal 8 karakter, maksimal 72 byte.</small>
        </div>

        <div class="form-group">
            <label for="password_confirmation">Konfirmasi Password</label>
            <input
                type="password"
                id="password_confirmation"
                name="password_confirmation"
                minlength="8"
                maxlength="72"
                required
            >
        </div>

        <div class="actions">
            <button type="submit" class="btn">Daftar</button>
            <a href="{{ url('/login') }}" class="btn btn-secondary">Sudah punya akun? Login</a>
        </div>
    </form>
</div>
@endsection
