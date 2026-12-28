@extends('layouts.app')

@section('title', 'Lab IDOR (Rentan) — CatatanAman')

@section('content')
<div class="alert alert-error">
    <strong>SIMULASI RENTAN - KHUSUS DEMO LOKAL (IDOR Tanpa NotePolicy):</strong>
    Halaman ini sengaja melewatkan pemeriksaan kepemilikan di server untuk perbandingan sebelum perbaikan. Versi aman tersedia di <a href="{{ route('notes.show', $note) }}">/notes/{{ $note->id }}</a>.
</div>

<div class="card">
    <h1>{{ $note->title }}</h1>
    <p class="muted">Pemilik sebenarnya: <strong>{{ $note->owner->username }}</strong> (Login saat ini: {{ auth()->user()->username }})</p>
    <div class="note-body">{{ $decryptedContent }}</div>
</div>
@endsection
