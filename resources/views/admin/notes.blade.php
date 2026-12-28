@extends('layouts.app')

@section('title', 'Admin: Semua Catatan — CatatanAman')

@section('content')
<div class="card">
    <div class="topbar-inner">
        <h1>Admin: Semua Catatan</h1>
        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Daftar Pengguna</a>
    </div>

    @if($notes->isEmpty())
        <p class="muted">Belum ada catatan dari pengguna mana pun.</p>
    @else
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Pemilik</th>
                    <th>Judul</th>
                    <th>Diperbarui</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($notes as $note)
                    <tr>
                        <td>{{ $note->id }}</td>
                        <td>{{ $note->owner->username }}</td>
                        <td>{{ $note->title }}</td>
                        <td>{{ $note->updated_at?->format('Y-m-d H:i') }}</td>
                        <td class="actions">
                            <a href="{{ route('notes.show', $note) }}" class="btn btn-secondary btn-sm">Lihat</a>
                            <a href="{{ route('notes.edit', $note) }}" class="btn btn-secondary btn-sm">Ubah</a>
                            <form class="inline-form" method="POST" action="{{ route('notes.destroy', $note) }}">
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
