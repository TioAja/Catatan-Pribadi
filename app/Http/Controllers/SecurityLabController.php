<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Services\NoteEncryptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

/**
 * Local-only security comparison lab for before/after demonstrations (SQLi, XSS, IDOR).
 * Every endpoint aborts with 404 unless APP_ENV=local AND SECURITY_DEMO_MODE=true.
 */
class SecurityLabController extends Controller
{
    public function __construct(
        private readonly NoteEncryptionService $encryption,
    ) {}

    /**
     * Vulnerable SQL concatenation search simulation (compare against /search).
     */
    public function sqli(Request $request): View
    {
        $this->ensureLabEnabled();

        $q = (string) $request->query('q', '');
        $rows = [];
        $sqlError = null;
        $executedSql = null;

        if ($q !== '') {
            $ownerId = (int) Auth::id();
            $executedSql = "SELECT notes.id, notes.title, users.username AS owner_username FROM notes JOIN users ON users.id = notes.owner_id WHERE notes.owner_id = {$ownerId} AND notes.title LIKE '%{$q}%'";

            try {
                $rows = DB::select($executedSql);
            } catch (Throwable $e) {
                $sqlError = $e->getMessage();
            }
        }

        return view('lab.sqli', [
            'q' => $q,
            'rows' => $rows,
            'executedSql' => $executedSql,
            'sqlError' => $sqlError,
        ]);
    }

    /**
     * Vulnerable unescaped output simulation (compare against /notes/{note}).
     */
    public function xss(Note $note): View
    {
        $this->ensureLabEnabled();
        Gate::authorize('view', $note);

        $note->loadMissing('owner');

        return view('lab.xss', [
            'note' => $note,
            'decryptedContent' => $this->encryption->decrypt($note->content_enc),
        ]);
    }

    /**
     * Vulnerable missing-ownership-check simulation (compare against /notes/{note}).
     */
    public function idor(Note $note): View
    {
        $this->ensureLabEnabled();

        // Intentionally missing Gate::authorize('view', $note) for local IDOR comparison only.
        $note->loadMissing('owner');

        return view('lab.idor', [
            'note' => $note,
            'decryptedContent' => $this->encryption->decrypt($note->content_enc),
        ]);
    }

    /**
     * Strictly block all lab routes outside explicit local demo mode.
     */
    private function ensureLabEnabled(): void
    {
        if (! app()->environment('local') || config('catatan.security_demo_mode') !== true) {
            abort(404);
        }
    }
}
