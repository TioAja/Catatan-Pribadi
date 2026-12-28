<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use App\Services\NoteEncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoteCrudAndIdorTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_update_and_delete_own_note_with_fresh_nonce(): void
    {
        $encryption = app(NoteEncryptionService::class);
        $owner = User::factory()->create(['username' => 'owner_crud']);

        $note = $owner->notes()->create([
            'title' => 'Judul Awal',
            'content_enc' => $encryption->encrypt('Isi awal rahasia'),
        ]);

        $originalCiphertext = $note->content_enc;

        // View
        $this->actingAs($owner)
            ->get("/notes/{$note->id}")
            ->assertStatus(200)
            ->assertSee('Judul Awal')
            ->assertSee('Isi awal rahasia');

        // Edit page
        $this->actingAs($owner)
            ->get("/notes/{$note->id}/edit")
            ->assertStatus(200)
            ->assertSee('Judul Awal')
            ->assertSee('Isi awal rahasia');

        // Update even with identical content must produce a fresh 12-byte nonce & ciphertext
        $this->actingAs($owner)
            ->post("/notes/{$note->id}/edit", [
                'title' => 'Judul Diubah',
                'content' => 'Isi awal rahasia',
            ])
            ->assertRedirect("/notes/{$note->id}");

        $note->refresh();
        $this->assertSame('Judul Diubah', $note->title);
        $this->assertNotSame($originalCiphertext, $note->content_enc);
        $this->assertSame('Isi awal rahasia', $encryption->decrypt($note->content_enc));

        // Delete
        $this->actingAs($owner)
            ->post("/notes/{$note->id}/delete")
            ->assertRedirect('/notes');

        $this->assertDatabaseMissing('notes', ['id' => $note->id]);
    }

    public function test_idor_is_blocked_with_403_for_other_regular_users(): void
    {
        $encryption = app(NoteEncryptionService::class);
        $userA = User::factory()->create(['username' => 'idor_attacker']);
        $userB = User::factory()->create(['username' => 'idor_victim']);

        $victimNote = $userB->notes()->create([
            'title' => 'Catatan Korban',
            'content_enc' => $encryption->encrypt('Rahasia milik user_b'),
        ]);

        // View blocked
        $this->actingAs($userA)
            ->get("/notes/{$victimNote->id}")
            ->assertStatus(403)
            ->assertDontSee('Rahasia milik user_b');

        // Edit form blocked
        $this->actingAs($userA)
            ->get("/notes/{$victimNote->id}/edit")
            ->assertStatus(403)
            ->assertDontSee('Rahasia milik user_b');

        // Update blocked
        $this->actingAs($userA)
            ->post("/notes/{$victimNote->id}/edit", [
                'title' => 'Diubah Penyerang',
                'content' => 'Hacked',
            ])
            ->assertStatus(403);

        // Delete blocked
        $this->actingAs($userA)
            ->post("/notes/{$victimNote->id}/delete")
            ->assertStatus(403);

        $victimNote->refresh();
        $this->assertSame('Catatan Korban', $victimNote->title);
        $this->assertSame('Rahasia milik user_b', $encryption->decrypt($victimNote->content_enc));
    }

    public function test_admin_is_authorized_to_view_update_and_delete_any_users_note(): void
    {
        $encryption = app(NoteEncryptionService::class);
        $admin = User::factory()->admin()->create(['username' => 'admin_crud']);
        $user = User::factory()->create(['username' => 'regular_owner']);

        $note = $user->notes()->create([
            'title' => 'Catatan User',
            'content_enc' => $encryption->encrypt('Isi milik user'),
        ]);

        $this->actingAs($admin)
            ->get("/notes/{$note->id}")
            ->assertStatus(200)
            ->assertSee('Isi milik user');

        $this->actingAs($admin)
            ->post("/notes/{$note->id}/edit", [
                'title' => 'Catatan Dimoderasi Admin',
                'content' => 'Isi baru oleh admin',
            ])
            ->assertRedirect("/notes/{$note->id}");

        $note->refresh();
        $this->assertSame('Catatan Dimoderasi Admin', $note->title);
        $this->assertSame('Isi baru oleh admin', $encryption->decrypt($note->content_enc));

        $this->actingAs($admin)
            ->post("/notes/{$note->id}/delete")
            ->assertRedirect('/notes');

        $this->assertDatabaseMissing('notes', ['id' => $note->id]);
    }
}
