<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'CatatanAman')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="topbar">
        <div class="container topbar-inner">
            <a class="brand" href="{{ url('/') }}">CatatanAman</a>

            <nav class="nav-links" aria-label="Navigasi utama">
                @auth
                    <a href="{{ \Illuminate\Support\Facades\Route::has('notes.index') ? route('notes.index') : url('/notes') }}">Catatan Saya</a>
                    <a href="{{ \Illuminate\Support\Facades\Route::has('notes.create') ? route('notes.create') : url('/notes/new') }}">Tambah Catatan</a>

                    @if(auth()->user()->isAdmin())
                        <a href="{{ \Illuminate\Support\Facades\Route::has('admin.users.index') ? route('admin.users.index') : url('/admin/users') }}">Admin: Pengguna</a>
                        <a href="{{ \Illuminate\Support\Facades\Route::has('admin.notes.index') ? route('admin.notes.index') : url('/admin/notes') }}">Admin: Semua Catatan</a>
                    @endif

                    <form class="search-inline" method="GET" action="{{ \Illuminate\Support\Facades\Route::has('notes.search') ? route('notes.search') : url('/search') }}">
                        <input type="text" name="q" value="{{ request('q', '') }}" placeholder="Cari judul..." aria-label="Cari judul catatan">
                        <button type="submit" class="btn btn-sm">Cari</button>
                    </form>

                    <span class="nav-user">
                        {{ auth()->user()->username }}
                        @if(auth()->user()->isAdmin())
                            <span class="badge badge-admin">admin</span>
                        @endif
                    </span>

                    <form class="inline-form" method="POST" action="{{ \Illuminate\Support\Facades\Route::has('logout') ? route('logout') : url('/logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-danger btn-sm">Logout</button>
                    </form>
                @else
                    <a href="{{ \Illuminate\Support\Facades\Route::has('login') ? route('login') : url('/login') }}">Login</a>
                    <a href="{{ \Illuminate\Support\Facades\Route::has('register') ? route('register') : url('/register') }}">Registrasi</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="container main-content">
        @if(session('success'))
            <div class="alert alert-success" role="status">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-error" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @if(isset($errors) && $errors->any())
            <div class="alert alert-error" role="alert">
                <strong>Terjadi kesalahan:</strong>
                <ul class="error-list">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
