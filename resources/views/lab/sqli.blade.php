@extends('layouts.app')

@section('title', 'Lab SQLi (Rentan) — CatatanAman')

@section('content')
<div class="alert alert-error">
    <strong>SIMULASI RENTAN - KHUSUS DEMO LOKAL (SQL Injection):</strong>
    Halaman ini sengaja menggunakan string concatenation SQL untuk perbandingan sebelum perbaikan. Versi aman tersedia di <a href="{{ route('notes.search', ['q' => $q]) }}">/search</a>.
</div>

<div class="card">
    <h1>Lab Simulasi SQL Injection</h1>
    <form method="GET" action="{{ route('lab.sqli') }}">
        <div class="form-group">
            <label for="q">Kata Kunci (Rentan)</label>
            <input type="text" id="q" name="q" value="{{ $q }}" placeholder="Contoh uji: ' OR 1=1 --">
        </div>
        <button type="submit" class="btn btn-danger">Jalankan Query Rentan</button>
    </form>

    @if($executedSql !== null)
        <p class="muted"><strong>SQL yang dieksekusi:</strong> <code>{{ $executedSql }}</code></p>
    @endif

    @if($sqlError !== null)
        <div class="alert alert-warning">{{ $sqlError }}</div>
    @endif

    @if(! empty($rows))
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Pemilik</th>
                    <th>Judul</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                    <tr>
                        <td>{{ $row->id ?? '-' }}</td>
                        <td>{{ $row->owner_username ?? '-' }}</td>
                        <td>{{ $row->title ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
