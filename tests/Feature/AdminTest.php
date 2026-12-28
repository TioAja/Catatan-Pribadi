<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\NoteEncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_admin_routes(): void
    {
        $this->get('/admin/users')->assertRedirect('/login');
        $this->get('/admin/notes')->assertRedirect('/login');
    }

    public function test_regular_user_cannot_access_admin_routes(): void
    {
        $user = User::factory()->create(['username' => 'normal_user']);

        $this->actingAs($user)->get('/admin/users')->assertStatus(403);
        $this->actingAs($user)->get('/admin/notes')->assertStatus(403);
    }

    public function test_admin_can_view_users_list_without_exposing_password_hashes(): void
    {
        $admin = User::factory()->admin()->create([
            'username' => 'admin_panel_test',
            'password' => Hash::make('AdminPanel123!'),
        ]);

        $userA = User::factory()->create([
            'username' => 'alpha_member',
            'password' => Hash::make('MemberPass123!'),
        ]);

        $encryption = app(NoteEncryptionService::class);
        $userA->notes()->create([
            'title' => 'Catatan Alpha',
            'content_enc' => $encryption->encrypt('Isi catatan'),
        ]);

        $response = $this->actingAs($admin)->get('/admin/users');

        $response->assertStatus(200);
        $response->assertSee('admin_panel_test');
        $response->assertSee('alpha_member');
        $response->assertDontSee('$2y$');
        $response->assertDontSee($userA->password);
    }

    public function test_admin_notes_page_displays_all_notes_and_escapes_stored_xss(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin_notes_view']);
        $user = User::factory()->create(['username' => 'xss_note_owner']);

        $xssPayload = "<script>alert('XSS')</script>";
        $encryption = app(NoteEncryptionService::class);

        $user->notes()->create([
            'title' => $xssPayload,
            'content_enc' => $encryption->encrypt($xssPayload),
        ]);

        $response = $this->actingAs($admin)->get('/admin/notes');

        $response->assertStatus(200);
        $response->assertSee('xss_note_owner');
        $response->assertDontSee($xssPayload, false);
        $response->assertSee('&lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;', false);
    }
}
