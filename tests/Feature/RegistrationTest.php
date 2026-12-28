<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_registration_page(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Registrasi Akun');
    }

    public function test_authenticated_user_cannot_access_registration_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/register');

        $response->assertRedirect('/notes');
    }

    public function test_user_can_register_with_valid_data_and_bcrypt_hash(): void
    {
        config(['hashing.bcrypt.rounds' => 12]);

        $response = $this->post('/register', [
            'username' => 'ris_test01',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('success');

        $user = User::where('username', 'ris_test01')->firstOrFail();

        $this->assertSame('user', $user->role);
        $this->assertStringStartsWith('$2y$12$', $user->password);
        $this->assertTrue(Hash::check('SecretPass123!', $user->password));
    }

    public function test_registration_ignores_role_mass_assignment_attempt(): void
    {
        $response = $this->post('/register', [
            'username' => 'attacker_01',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
            'role' => 'admin',
        ]);

        $response->assertRedirect('/login');

        $user = User::where('username', 'attacker_01')->firstOrFail();
        $this->assertSame('user', $user->role);
    }

    public function test_registration_validates_username_and_password_constraints(): void
    {
        User::factory()->create(['username' => 'existing_user']);

        // Invalid username characters and duplicate
        $this->post('/register', [
            'username' => 'bad-user!',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
        ])->assertSessionHasErrors('username');

        $this->post('/register', [
            'username' => 'existing_user',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
        ])->assertSessionHasErrors('username');

        // Too short password
        $this->post('/register', [
            'username' => 'valid_user1',
            'password' => 'short7',
            'password_confirmation' => 'short7',
        ])->assertSessionHasErrors('password');

        // Over 72-byte password (multi-byte UTF-8 test)
        $over72Bytes = str_repeat('é', 40); // 40 chars, 80 bytes
        $this->post('/register', [
            'username' => 'valid_user2',
            'password' => $over72Bytes,
            'password_confirmation' => $over72Bytes,
        ])->assertSessionHasErrors('password');
    }
}
