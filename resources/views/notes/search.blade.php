@extends('layouts.app')

@section('title', 'Pencarian Catatan — CatatanAman')

@section('content')
<div class="card">
    <h1>Pencarian Catatan</h1>
    <p class="muted">Pencarian hanya membaca kolom <strong>judul</strong> catatan di SQLite.</p>

    <form method="GET" action="{{ route('notes.search') }}">
        <div class="form-group">
            <label for="q">Kata Kunci Judul</label>
            <input
                type="text"
                id="q"
                name="q"
                value="{{ $q }}"
                maxlength="100"
                placeholder="Masukkan kata kunci judul..."
                autofocus
            >
        </div>

        <div class="actions">
            <button type="submit" class="btn">Cari</button>
            <a href="{{ route('notes.index') }}" class="btn btn-secondary">Kembali ke Daftar</a>
        </div>
    </form>
</div>

@if($q !== '')
    <div class="card">
        <h2>Hasil Pencarian untuk "{{ $q }}"</h2>

        @if($notes->isEmpty())
            <p class="muted">Tidak ditemukan catatan dengan judul yang cocok dengan "{{ $q }}".</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Judul</th>
                        @if(auth()->user()->isAdmin())
                            <th>Pemilik</th>
                        @endif
                        <th>Diperbarui</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($notes as $note)
                        <tr>
                            <td>{{ $note->title }}</td>
                            @if(auth()->user()->isAdmin())
                                <td>{{ $note->owner->username }}</td>
                            @endif
                            <td>{{ $note->updated_at?->format('Y-m-d H:i') }}</td>
                            <td class="actions">
                                <a href="{{ route('notes.show', $note) }}" class="btn btn-secondary btn-sm">Lihat</a>
                                <a href="{{ route('notes.edit', $note) }}" class="btn btn-secondary btn-sm">Ubah</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endif
@endsection
