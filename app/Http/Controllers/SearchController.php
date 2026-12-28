<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SearchController extends Controller
{
    /**
     * Search notes by title using parameterized Eloquent queries (anti-SQLi) and role scoping.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $q = trim((string) ($validated['q'] ?? ''));
        $notes = collect();

        if ($q !== '') {
            $query = Note::query()->with('owner')->latest();

            if (! Auth::user()->isAdmin()) {
                $query->where('owner_id', Auth::id());
            }

            $notes = $query
                ->where('title', 'LIKE', '%' . $q . '%')
                ->get();
        }

        return view('notes.search', [
            'q' => $q,
            'notes' => $notes,
        ]);
    }
}
