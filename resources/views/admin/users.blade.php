@extends('layouts.app')

@section('title', 'Admin: Daftar Pengguna — CatatanAman')

@section('content')
<div class="card">
    <div class="topbar-inner">
        <h1>Admin: Daftar Pengguna</h1>
        <a href="{{ route('admin.notes.index') }}" class="btn btn-secondary">Lihat Semua Catatan</a>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Role</th>
                <th>Jumlah Catatan</th>
                <th>Tanggal Daftar</th>
            </tr>
        </thead>
        <tbody>
            @foreach($users as $user)
                <tr>
                    <td>{{ $user->id }}</td>
                    <td>{{ $user->username }}</td>
                    <td>
                        <span class="badge {{ $user->isAdmin() ? 'badge-admin' : '' }}">{{ $user->role }}</span>
                    </td>
                    <td>{{ $user->notes_count }}</td>
                    <td>{{ $user->created_at?->format('Y-m-d H:i') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
