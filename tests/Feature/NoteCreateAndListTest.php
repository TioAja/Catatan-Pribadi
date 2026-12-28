<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use App\Services\NoteEncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoteCreateAndListTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_notes_routes_to_login(): void
    {
        $this->get('/notes')->assertRedirect('/login');
        $this->get('/notes/new')->assertRedirect('/login');
        $this->post('/notes/new', ['title' => 'T', 'content' => 'C'])->assertRedirect('/login');
    }

    public function test_regular_user_only_sees_own_notes_on_index(): void
    {
        $encryption = app(NoteEncryptionService::class);
        $userA = User::factory()->create(['username' => 'user_a_notes']);
        $userB = User::factory()->create(['username' => 'user_b_notes']);

        $userA->notes()->create([
            'title' => 'Catatan Milik User A',
            'content_enc' => $encryption->encrypt('Rahasia A'),
        ]);

        $userB->notes()->create([
            'title' => 'Catatan Milik User B',
            'content_enc' => $encryption->encrypt('Rahasia B'),
        ]);

        $response = $this->actingAs($userA)->get('/notes');

        $response->assertStatus(200);
        $response->assertSee('Catatan Milik User A');
        $response->assertDontSee('Catatan Milik User B');
    }

    public function test_admin_sees_all_notes_and_owners_on_index(): void
    {
        $encryption = app(NoteEncryptionService::class);
        $admin = User::factory()->admin()->create(['username' => 'admin_list']);
        $userA = User::factory()->create(['username' => 'owner_alpha']);
        $userB = User::factory()->create(['username' => 'owner_beta']);

        $userA->notes()->create([
            'title' => 'Note Alpha',
            'content_enc' => $encryption->encrypt('Isi Alpha'),
        ]);

        $userB->notes()->create([
            'title' => 'Note Beta',
            'content_enc' => $encryption->encrypt('Isi Beta'),
        ]);

        $response = $this->actingAs($admin)->get('/notes');

        $response->assertStatus(200);
        $response->assertSee('Note Alpha');
        $response->assertSee('Note Beta');
        $response->assertSee('owner_alpha');
        $response->assertSee('owner_beta');
    }

    public function test_user_can_create_note_with_encrypted_content_in_sqlite(): void
    {
        $user = User::factory()->create(['username' => 'creator_user']);
        $plaintext = 'Rahasia penting: PIN loker kantor 998877.';

        $this->actingAs($user)->get('/notes/new')->assertStatus(200);

        $response = $this->actingAs($user)->post('/notes/new', [
            'title' => 'Kode Loker',
            'content' => $plaintext,
        ]);

        $response->assertRedirect('/notes');
        $response->assertSessionHas('success');

        $note = Note::where('owner_id', $user->id)->where('title', 'Kode Loker')->firstOrFail();

        $this->assertNotSame($plaintext, $note->content_enc);
        $this->assertStringNotContainsString('998877', $note->content_enc);
        $this->assertSame($plaintext, app(NoteEncryptionService::class)->decrypt($note->content_enc));
    }

    public function test_create_note_validates_required_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/notes/new', ['title' => '', 'content' => ''])
            ->assertSessionHasErrors(['title', 'content']);
    }
}
