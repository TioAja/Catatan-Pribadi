@extends('layouts.app')

@section('title', 'Daftar Catatan — CatatanAman')

@section('content')
<div class="card">
    <div class="topbar-inner">
        <h1>{{ auth()->user()->isAdmin() ? 'Semua Catatan (Admin)' : 'Catatan Saya' }}</h1>
        <a href="{{ route('notes.create') }}" class="btn">+ Tambah Catatan</a>
    </div>

    <div class="alert alert-warning">
        <strong>Catatan Keamanan:</strong> Isi catatan dienkripsi dengan AES-256-GCM. Judul catatan disimpan sebagai teks biasa untuk fitur pencarian, jadi <strong>jangan menaruh informasi rahasia di judul</strong>.
    </div>

    @if($notes->isEmpty())
        <p class="muted">Belum ada catatan.</p>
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
                            <a href="{{ \Illuminate\Support\Facades\Route::has('notes.show') ? route('notes.show', $note) : url('/notes/' . $note->id) }}" class="btn btn-secondary btn-sm">Lihat</a>
                            <a href="{{ \Illuminate\Support\Facades\Route::has('notes.edit') ? route('notes.edit', $note) : url('/notes/' . $note->id . '/edit') }}" class="btn btn-secondary btn-sm">Ubah</a>
                            <form class="inline-form" method="POST" action="{{ \Illuminate\Support\Facades\Route::has('notes.destroy') ? route('notes.destroy', $note) : url('/notes/' . $note->id . '/delete') }}">
                                @csrf
                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
