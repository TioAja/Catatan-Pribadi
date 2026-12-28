<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Services\NoteEncryptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class NoteController extends Controller
{
    public function __construct(
        private readonly NoteEncryptionService $encryption,
    ) {}

    /**
     * Display the notes list (all notes for admin, owned notes for regular users).
     */
    public function index(): View
    {
        $user = Auth::user();

        $query = Note::with('owner')->latest();

        if (! $user->isAdmin()) {
            $query->where('owner_id', $user->id);
        }

        $notes = $query->get();

        return view('notes.index', [
            'notes' => $notes,
        ]);
    }

    /**
     * Show the form to create a new encrypted note.
     */
    public function create(): View
    {
        return view('notes.create');
    }

    /**
     * Store a newly created note with AES-256-GCM encrypted content.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
        ]);

        $request->user()->notes()->create([
            'title' => $validated['title'],
            'content_enc' => $this->encryption->encrypt($validated['content']),
        ]);

        return redirect()->route('notes.index')
            ->with('success', 'Catatan berhasil disimpan dan dienkripsi.');
    }

    /**
     * Display a decrypted note after server-side ownership/admin authorization.
     */
    public function show(Note $note): View
    {
        Gate::authorize('view', $note);

        $note->loadMissing('owner');

        return view('notes.show', [
            'note' => $note,
            'decryptedContent' => $this->encryption->decrypt($note->content_enc),
        ]);
    }

    /**
     * Show the edit form for a note after server-side authorization.
     */
    public function edit(Note $note): View
    {
        Gate::authorize('update', $note);

        return view('notes.edit', [
            'note' => $note,
            'decryptedContent' => $this->encryption->decrypt($note->content_enc),
        ]);
    }

    /**
     * Update a note and re-encrypt its content with a fresh 12-byte random nonce.
     */
    public function update(Request $request, Note $note): RedirectResponse
    {
        Gate::authorize('update', $note);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
        ]);

        $note->update([
            'title' => $validated['title'],
            'content_enc' => $this->encryption->encrypt($validated['content']),
        ]);

        return redirect()->route('notes.show', $note)
            ->with('success', 'Catatan berhasil diperbarui dan dienkripsi ulang.');
    }

    /**
     * Delete a note after server-side authorization.
     */
    public function destroy(Note $note): RedirectResponse
    {
        Gate::authorize('delete', $note);

        $note->delete();

        return redirect()->route('notes.index')
            ->with('success', 'Catatan berhasil dihapus.');
    }
}
