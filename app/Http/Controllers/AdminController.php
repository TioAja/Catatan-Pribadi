<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Models\User;
use Illuminate\View\View;

class AdminController extends Controller
{
    /**
     * Display all users and their note counts without exposing password hashes.
     */
    public function users(): View
    {
        $users = User::query()
            ->select(['id', 'username', 'role', 'created_at'])
            ->withCount('notes')
            ->orderBy('id')
            ->get();

        return view('admin.users', [
            'users' => $users,
        ]);
    }

    /**
     * Display all notes across all users with owner information.
     */
    public function notes(): View
    {
        $notes = Note::with('owner:id,username')
            ->latest()
            ->get();

        return view('admin.notes', [
            'notes' => $notes,
        ]);
    }
}
