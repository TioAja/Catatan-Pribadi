<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use App\Services\NoteEncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NoteSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_t03_notes_are_encrypted_with_aes_gcm_and_cascade_deleted_with_user(): void
    {
        $user = User::factory()->create(['username' => 't03_owner']);
        $secretText = 'Nomor rahasia proyek: 4455667788';

        $this->actingAs($user)->post('/notes/new', [
            'title' => 'Catatan T03',
            'content' => $secretText,
        ])->assertRedirect('/notes');

        $rawRow = DB::table('notes')->where('owner_id', $user->id)->first();
        $this->assertNotNull($rawRow);
        $this->assertStringNotContainsString('4455667788', $rawRow->content_enc);

        $decrypted = app(NoteEncryptionService::class)->decrypt($rawRow->content_enc);
        $this->assertSame($secretText, $decrypted);

        // Verify SQLite PRAGMA foreign_keys=ON ON DELETE CASCADE
        $user->delete();
        $this->assertSame(0, Note::where('id', $rawRow->id)->count());
    }

    public function test_t04_t05_t06_t08_comprehensive_web_security_controls(): void
    {
        $encryption = app(NoteEncryptionService::class);
        $admin = User::factory()->admin()->create(['username' => 'admin_sec_suite']);
        $userA = User::factory()->create(['username' => 'user_a_sec']);
        $userB = User::factory()->create(['username' => 'user_b_sec']);

        $xssPayload = "<script>alert('XSS')</script>";

        $noteB = $userB->notes()->create([
            'title' => 'Rahasia User B ' . $xssPayload,
            'content_enc' => $encryption->encrypt('Konten rahasia B ' . $xssPayload),
        ]);

        // T-06: IDOR protection (user_a cannot view, edit, update, or delete user_b's note)
        $this->actingAs($userA)->get("/notes/{$noteB->id}")->assertStatus(403);
        $this->actingAs($userA)->get("/notes/{$noteB->id}/edit")->assertStatus(403);
        $this->actingAs($userA)->post("/notes/{$noteB->id}/edit", ['title' => 'X', 'content' => 'Y'])->assertStatus(403);
        $this->actingAs($userA)->post("/notes/{$noteB->id}/delete")->assertStatus(403);

        // T-04: SQL Injection payloads in /search do not leak user_b's notes or users table
        $this->actingAs($userA)
            ->get('/search?q=' . urlencode("' OR 1=1 --"))
            ->assertStatus(200)
            ->assertDontSee('Rahasia User B');

        $this->actingAs($userA)
            ->get('/search?q=' . urlencode("' UNION SELECT id, username || ':' || password FROM users --"))
            ->assertStatus(200)
            ->assertDontSee('user_b_sec')
            ->assertDontSee('$2y$');

        // T-08: Role-based access control on /admin/*
        $this->actingAs($userA)->get('/admin/users')->assertStatus(403);
        $this->actingAs($userA)->get('/admin/notes')->assertStatus(403);

        $adminUsersRes = $this->actingAs($admin)->get('/admin/users');
        $adminUsersRes->assertStatus(200)
            ->assertSee('user_a_sec')
            ->assertSee('user_b_sec')
            ->assertDontSee('$2y$');

        // T-05: XSS escaping across admin & owner views + SecurityHeaders present
        $adminNotesRes = $this->actingAs($admin)->get('/admin/notes');
        $adminNotesRes->assertStatus(200)
            ->assertDontSee($xssPayload, false)
            ->assertSee('&lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;', false)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy');

        $this->actingAs($userB)
            ->get("/notes/{$noteB->id}")
            ->assertStatus(200)
            ->assertDontSee($xssPayload, false)
            ->assertSee('&lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;', false);
    }
}
