<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\NoteEncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_search(): void
    {
        $this->get('/search?q=test')->assertRedirect('/login');
    }

    public function test_regular_user_search_only_returns_own_matching_notes(): void
    {
        $encryption = app(NoteEncryptionService::class);
        $userA = User::factory()->create(['username' => 'search_user_a']);
        $userB = User::factory()->create(['username' => 'search_user_b']);

        $userA->notes()->create([
            'title' => 'Laporan Keamanan Minggu 1',
            'content_enc' => $encryption->encrypt('Isi milik A'),
        ]);

        $userA->notes()->create([
            'title' => 'Daftar Belanja',
            'content_enc' => $encryption->encrypt('Kopi'),
        ]);

        $userB->notes()->create([
            'title' => 'Laporan Keamanan Rahasia B',
            'content_enc' => $encryption->encrypt('Isi milik B'),
        ]);

        $response = $this->actingAs($userA)->get('/search?q=Laporan');

        $response->assertStatus(200);
        $response->assertSee('Laporan Keamanan Minggu 1');
        $response->assertDontSee('Daftar Belanja');
        $response->assertDontSee('Laporan Keamanan Rahasia B');
    }

    public function test_admin_search_returns_matching_notes_from_all_users(): void
    {
        $encryption = app(NoteEncryptionService::class);
        $admin = User::factory()->admin()->create(['username' => 'search_admin']);
        $userA = User::factory()->create(['username' => 'owner_one']);
        $userB = User::factory()->create(['username' => 'owner_two']);

        $userA->notes()->create([
            'title' => 'Audit Sistem Alpha',
            'content_enc' => $encryption->encrypt('A'),
        ]);

        $userB->notes()->create([
            'title' => 'Audit Sistem Beta',
            'content_enc' => $encryption->encrypt('B'),
        ]);

        $response = $this->actingAs($admin)->get('/search?q=Audit');

        $response->assertStatus(200);
        $response->assertSee('Audit Sistem Alpha');
        $response->assertSee('Audit Sistem Beta');
        $response->assertSee('owner_one');
        $response->assertSee('owner_two');
    }

    public function test_sql_injection_payloads_do_not_bypass_ownership_or_dump_users(): void
    {
        $encryption = app(NoteEncryptionService::class);
        $userA = User::factory()->create(['username' => 'sqli_attacker']);
        $userB = User::factory()->create(['username' => 'sqli_victim']);

        $userB->notes()->create([
            'title' => 'Rahasia Korban SQLi',
            'content_enc' => $encryption->encrypt('Secret B'),
        ]);

        // T-08a: OR 1=1 payload
        $orResponse = $this->actingAs($userA)->get('/search?q=' . urlencode("' OR 1=1 --"));
        $orResponse->assertStatus(200);
        $orResponse->assertDontSee('Rahasia Korban SQLi');
        $orResponse->assertSee('Tidak ditemukan catatan');

        // T-08b: UNION SELECT payload
        $unionPayload = "' UNION SELECT id, username || ':' || password FROM users --";
        $unionResponse = $this->actingAs($userA)->get('/search?q=' . urlencode($unionPayload));
        $unionResponse->assertStatus(200);
        $unionResponse->assertDontSee('sqli_victim');
        $unionResponse->assertDontSee('$2y$');
    }

    public function test_search_escapes_reflected_xss_in_query(): void
    {
        $user = User::factory()->create();
        $xssPayload = "<script>alert('XSS')</script>";

        $response = $this->actingAs($user)->get('/search?q=' . urlencode($xssPayload));

        $response->assertStatus(200);
        $response->assertDontSee($xssPayload, false);
        $response->assertSee('&lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;', false);
    }
}
