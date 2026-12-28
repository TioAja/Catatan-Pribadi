<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_login_page_and_authenticated_user_is_redirected(): void
    {
        $this->get('/login')->assertStatus(200)->assertSee('Login');

        $user = User::factory()->create();
        $this->actingAs($user)->get('/login')->assertRedirect('/notes');
    }

    public function test_user_and_admin_can_login_and_session_id_is_regenerated(): void
    {
        $user = User::factory()->create([
            'username' => 'user_login_test',
            'password' => Hash::make('MySecretPass123!'),
        ]);

        $admin = User::factory()->admin()->create([
            'username' => 'admin_login_test',
            'password' => Hash::make('AdminPass123!'),
        ]);

        $this->get('/login');
        $oldSessionId = session()->getId();

        $response = $this->post('/login', [
            'username' => $user->username,
            'password' => 'MySecretPass123!',
        ]);

        $response->assertRedirect('/notes');
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldSessionId, session()->getId());

        // Verify admin login works cleanly as well
        $this->post('/logout');
        $this->post('/login', [
            'username' => $admin->username,
            'password' => 'AdminPass123!',
        ])->assertRedirect('/notes');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_login_displays_identical_generic_error_for_unknown_user_and_wrong_password(): void
    {
        User::factory()->create([
            'username' => 'known_user',
            'password' => Hash::make('CorrectPass123!'),
        ]);

        $unknownResponse = $this->from('/login')->post('/login', [
            'username' => 'non_existent_user',
            'password' => 'AnyPassword123!',
        ]);

        $unknownResponse->assertRedirect('/login');
        $unknownResponse->assertSessionHasErrors([
            'auth' => 'Username atau password tidak valid.',
        ]);
        $this->assertGuest();

        $wrongPasswordResponse = $this->from('/login')->post('/login', [
            'username' => 'known_user',
            'password' => 'WrongPassword123!',
        ]);

        $wrongPasswordResponse->assertRedirect('/login');
        $wrongPasswordResponse->assertSessionHasErrors([
            'auth' => 'Username atau password tidak valid.',
        ]);
        $this->assertGuest();
    }

    public function test_logout_deletes_database_session_and_rejects_old_session_cookie(): void
    {
        config(['session.driver' => 'database']);

        $user = User::factory()->create([
            'username' => 'session_user',
            'password' => Hash::make('SessionPass123!'),
        ]);

        // Login using database session driver
        $loginResponse = $this->post('/login', [
            'username' => 'session_user',
            'password' => 'SessionPass123!',
        ]);
        $loginResponse->assertRedirect('/notes');

        $sessionId = session()->getId();
        $cookieName = config('session.cookie');
        $rawSessionCookie = $loginResponse->getCookie($cookieName, false)?->getValue();

        $this->assertNotNull($rawSessionCookie);
        $this->assertDatabaseHas('sessions', [
            'id' => $sessionId,
            'user_id' => $user->id,
        ]);

        // Logout sending the active session cookie must invoke AuthController@logout and delete DB row
        $logoutResponse = $this->withUnencryptedCookie($cookieName, $rawSessionCookie)
            ->post('/logout');
        $logoutResponse->assertRedirect('/login');
        $logoutResponse->assertSessionHas('success', 'Anda telah keluar.');
        $this->assertGuest();
        $this->assertSame(0, DB::table('sessions')->where('id', $sessionId)->count());

        // Reusing the old raw session cookie must no longer be authenticated
        $this->withUnencryptedCookie($cookieName, $rawSessionCookie)
            ->get('/login')
            ->assertStatus(200);
        $this->assertGuest();
    }
}
