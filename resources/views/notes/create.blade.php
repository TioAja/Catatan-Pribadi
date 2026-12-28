@extends('layouts.app')

@section('title', 'Tambah Catatan — CatatanAman')

@section('content')
<div class="card">
    <h1>Tambah Catatan Baru</h1>
    <p class="muted">Isi catatan akan dienkripsi secara otomatis menggunakan AES-256-GCM sebelum disimpan ke SQLite.</p>

    <form method="POST" action="{{ route('notes.store') }}">
        @csrf

        <div class="form-group">
            <label for="title">Judul Catatan</label>
            <input
                type="text"
                id="title"
                name="title"
                value="{{ old('title') }}"
                maxlength="255"
                required
                autofocus
            >
            <small class="muted">Jangan menaruh informasi rahasia di judul karena kolom ini digunakan untuk pencarian.</small>
        </div>

        <div class="form-group">
            <label for="content">Isi Catatan</label>
            <textarea id="content" name="content" required>{{ old('content') }}</textarea>
        </div>

        <div class="actions">
            <button type="submit" class="btn">Simpan Catatan</button>
            <a href="{{ route('notes.index') }}" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection
