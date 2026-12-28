<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\NoteEncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityLabGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_lab_routes_return_404_when_demo_mode_is_disabled_or_not_local_env(): void
    {
        $encryption = app(NoteEncryptionService::class);
        $user = User::factory()->create();
        $note = $user->notes()->create([
            'title' => 'Lab Target',
            'content_enc' => $encryption->encrypt('Konten uji'),
        ]);

        // 1. Default testing env + SECURITY_DEMO_MODE=false -> 404
        config(['catatan.security_demo_mode' => false]);
        $this->actingAs($user)->get('/lab/sqli')->assertStatus(404);
        $this->actingAs($user)->get("/lab/xss/{$note->id}")->assertStatus(404);
        $this->actingAs($user)->get("/lab/idor/{$note->id}")->assertStatus(404);

        // 2. Non-local env (testing/production) + SECURITY_DEMO_MODE=true -> 404
        config(['catatan.security_demo_mode' => true]);
        $this->actingAs($user)->get('/lab/sqli')->assertStatus(404);
        $this->actingAs($user)->get("/lab/xss/{$note->id}")->assertStatus(404);
        $this->actingAs($user)->get("/lab/idor/{$note->id}")->assertStatus(404);

        // 3. Local env + SECURITY_DEMO_MODE=false -> 404
        config(['catatan.security_demo_mode' => false]);
        $previousEnv = $this->app['env'];
        $this->app['env'] = 'local';

        try {
            $this->actingAs($user)->get('/lab/sqli')->assertStatus(404);
            $this->actingAs($user)->get("/lab/xss/{$note->id}")->assertStatus(404);
            $this->actingAs($user)->get("/lab/idor/{$note->id}")->assertStatus(404);
        } finally {
            $this->app['env'] = $previousEnv;
        }
    }

    public function test_lab_routes_work_only_when_both_local_env_and_demo_mode_enabled(): void
    {
        $encryption = app(NoteEncryptionService::class);
        $userA = User::factory()->create(['username' => 'lab_user_a']);
        $userB = User::factory()->create(['username' => 'lab_user_b']);

        $noteA = $userA->notes()->create([
            'title' => 'Lab Note A',
            'content_enc' => $encryption->encrypt('<b>Isi Lab A</b>'),
        ]);

        $noteB = $userB->notes()->create([
            'title' => 'Lab Rahasia B',
            'content_enc' => $encryption->encrypt('Rahasia B untuk lab IDOR'),
        ]);

        $previousEnv = $this->app['env'];
        $this->app['env'] = 'local';
        config(['catatan.security_demo_mode' => true]);

        try {
            // SQLi demo shows warning & demonstrates OR 1=1 returning userB's note
            $this->actingAs($userA)
                ->get('/lab/sqli?q=' . urlencode("' OR 1=1 --"))
                ->assertStatus(200)
                ->assertSee('SIMULASI RENTAN - KHUSUS DEMO LOKAL')
                ->assertSee('Lab Rahasia B');

            // XSS demo renders raw HTML without escaping
            $this->actingAs($userA)
                ->get("/lab/xss/{$noteA->id}")
                ->assertStatus(200)
                ->assertSee('SIMULASI RENTAN - KHUSUS DEMO LOKAL')
                ->assertSee('<b>Isi Lab A</b>', false);

            // IDOR demo allows viewing noteB without policy check
            $this->actingAs($userA)
                ->get("/lab/idor/{$noteB->id}")
                ->assertStatus(200)
                ->assertSee('SIMULASI RENTAN - KHUSUS DEMO LOKAL')
                ->assertSee('Rahasia B untuk lab IDOR');
        } finally {
            $this->app['env'] = $previousEnv;
            config(['catatan.security_demo_mode' => false]);
        }
    }
}
