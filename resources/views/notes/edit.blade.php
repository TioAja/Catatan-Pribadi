@extends('layouts.app')

@section('title', 'Ubah Catatan — CatatanAman')

@section('content')
<div class="card">
    <h1>Ubah Catatan</h1>
    <p class="muted">Perubahan isi catatan akan dienkripsi ulang menggunakan AES-256-GCM dengan nonce baru.</p>

    <form method="POST" action="{{ route('notes.update', $note) }}">
        @csrf

        <div class="form-group">
            <label for="title">Judul Catatan</label>
            <input
                type="text"
                id="title"
                name="title"
                value="{{ old('title', $note->title) }}"
                maxlength="255"
                required
                autofocus
            >
        </div>

        <div class="form-group">
            <label for="content">Isi Catatan</label>
            <textarea id="content" name="content" required>{{ old('content', $decryptedContent) }}</textarea>
        </div>

        <div class="actions">
            <button type="submit" class="btn">Simpan Perubahan</button>
            <a href="{{ route('notes.show', $note) }}" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection
