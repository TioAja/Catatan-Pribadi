@extends('layouts.app')

@section('title', 'Login — CatatanAman')

@section('content')
<div class="card">
    <h1>Login</h1>
    <p class="muted">Masuk ke akun CatatanAman Anda.</p>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="form-group">
            <label for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                value="{{ old('username') }}"
                required
                autofocus
            >
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                required
            >
        </div>

        <div class="actions">
            <button type="submit" class="btn">Masuk</button>
            <a href="{{ route('register') }}" class="btn btn-secondary">Belum punya akun? Daftar</a>
        </div>
    </form>
</div>
@endsection
