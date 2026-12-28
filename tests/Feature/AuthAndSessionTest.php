<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_t01_registration_and_generic_login_errors(): void
    {
        // Reject invalid username, short password, and force role='user' even when role='admin' is sent
        $this->post('/register', [
            'username' => 'ab',
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ])->assertSessionHasErrors(['username', 'password']);

        $this->post('/register', [
            'username' => 't01_member',
            'password' => 'ValidPass123!',
            'password_confirmation' => 'ValidPass123!',
            'role' => 'admin',
        ])->assertRedirect('/login');

        $user = User::where('username', 't01_member')->firstOrFail();
        $this->assertSame('user', $user->role);

        // Generic login errors must be identical for unknown username vs wrong password
        $unknown = $this->from('/login')->post('/login', [
            'username' => 'nobody_here',
            'password' => 'ValidPass123!',
        ]);
        $unknown->assertRedirect('/login')
            ->assertSessionHasErrors(['auth' => 'Username atau password tidak valid.']);

        $wrongPass = $this->from('/login')->post('/login', [
            'username' => 't01_member',
            'password' => 'WrongPass123!',
        ]);
        $wrongPass->assertRedirect('/login')
            ->assertSessionHasErrors(['auth' => 'Username atau password tidak valid.']);
    }

    public function test_t02_seeder_produces_distinct_bcrypt_cost_12_hashes_for_same_password(): void
    {
        config(['hashing.bcrypt.rounds' => 12]);

        $ephemeralAdmin = 'TmpAdm_' . bin2hex(random_bytes(6)) . '!';
        $ephemeralUser = 'TmpUsr_' . bin2hex(random_bytes(6)) . '!';

        config([
            'catatan.seed_admin_password' => $ephemeralAdmin,
            'catatan.seed_user_password' => $ephemeralUser,
        ]);

        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin_demo')->firstOrFail();
        $userA = User::where('username', 'user_a')->firstOrFail();
        $userB = User::where('username', 'user_b')->firstOrFail();

        $this->assertSame('admin', $admin->role);
        $this->assertSame('user', $userA->role);
        $this->assertSame('user', $userB->role);

        $this->assertStringStartsWith('$2y$12$', $userA->password);
        $this->assertStringStartsWith('$2y$12$', $userB->password);
        $this->assertNotSame($userA->password, $userB->password);
        $this->assertTrue(Hash::check($ephemeralUser, $userA->password));
        $this->assertTrue(Hash::check($ephemeralUser, $userB->password));
    }

    public function test_t07_session_cookie_flags_and_old_cookie_rejection_after_logout(): void
    {
        config(['session.driver' => 'database']);

        $user = User::factory()->create([
            'username' => 'cookie_audit_user',
            'password' => Hash::make('CookiePass123!'),
        ]);

        $loginResponse = $this->post('/login', [
            'username' => 'cookie_audit_user',
            'password' => 'CookiePass123!',
        ]);
        $loginResponse->assertRedirect('/notes');

        $cookieName = config('session.cookie');
        $sessionCookie = $loginResponse->getCookie($cookieName, false);

        $this->assertNotNull($sessionCookie);
        $this->assertTrue($sessionCookie->isHttpOnly());
        $this->assertSame('lax', strtolower((string) $sessionCookie->getSameSite()));

        $sessionId = session()->getId();
        $rawCookieValue = $sessionCookie->getValue();

        $this->assertDatabaseHas('sessions', [
            'id' => $sessionId,
            'user_id' => $user->id,
        ]);

        // Logout must delete the server-side session from SQLite
        $this->withUnencryptedCookie($cookieName, $rawCookieValue)
            ->post('/logout')
            ->assertRedirect('/login')
            ->assertSessionHas('success');

        $this->assertSame(0, DB::table('sessions')->where('id', $sessionId)->count());

        // Old cookie must be rejected on protected routes (/notes)
        $this->withUnencryptedCookie($cookieName, $rawCookieValue)
            ->get('/notes')
            ->assertRedirect('/login');
        $this->assertGuest();
    }
}
