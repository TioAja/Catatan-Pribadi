@extends('layouts.app')

@section('title', 'Lab XSS (Rentan) — CatatanAman')

@section('content')
<div class="alert alert-error">
    <strong>SIMULASI RENTAN - KHUSUS DEMO LOKAL (XSS Tanpa Escaping):</strong>
    Halaman ini sengaja merender output tanpa escaping Blade untuk perbandingan sebelum perbaikan. Versi aman tersedia di <a href="{{ route('notes.show', $note) }}">/notes/{{ $note->id }}</a>.
</div>

<div class="card">
    <h1>{!! $note->title !!}</h1>
    <p class="muted">Pemilik: {{ $note->owner->username }}</p>
    <div class="note-body">{!! $decryptedContent !!}</div>
</div>
@endsection
