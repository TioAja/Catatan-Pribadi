@extends('layouts.app')

@section('title', $note->title . ' — CatatanAman')

@section('content')
<div class="card">
    <div class="topbar-inner">
        <h1>{{ $note->title }}</h1>
        <div class="actions">
            <a href="{{ route('notes.edit', $note) }}" class="btn btn-secondary">Ubah</a>
            <form class="inline-form" method="POST" action="{{ route('notes.destroy', $note) }}">
                @csrf
                <button type="submit" class="btn btn-danger">Hapus</button>
            </form>
            <a href="{{ route('notes.index') }}" class="btn btn-secondary">Kembali</a>
        </div>
    </div>

    <p class="muted">
        Pemilik: <strong>{{ $note->owner->username }}</strong> |
        Dibuat: {{ $note->created_at?->format('Y-m-d H:i') }} |
        Diperbarui: {{ $note->updated_at?->format('Y-m-d H:i') }}
    </p>

    <h2>Isi Catatan</h2>
    <div class="note-body">{{ $decryptedContent }}</div>
</div>
@endsection
