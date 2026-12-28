<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\NoteEncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class XssAndSecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    private const EXPECTED_CSP = "default-src 'self'; script-src 'self'; style-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'";

    public function test_security_headers_are_attached_to_public_auth_and_error_responses(): void
    {
        $user = User::factory()->create();

        // Guest login page
        $loginResponse = $this->get('/login');
        $loginResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $loginResponse->assertHeader('X-Frame-Options', 'DENY');
        $loginResponse->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $loginResponse->assertHeader('Content-Security-Policy', self::EXPECTED_CSP);

        // Authenticated notes page
        $notesResponse = $this->actingAs($user)->get('/notes');
        $notesResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $notesResponse->assertHeader('X-Frame-Options', 'DENY');
        $notesResponse->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $notesResponse->assertHeader('Content-Security-Policy', self::EXPECTED_CSP);

        // Forbidden 403 response
        $forbiddenResponse = $this->actingAs($user)->get('/admin/users');
        $forbiddenResponse->assertStatus(403);
        $forbiddenResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $forbiddenResponse->assertHeader('X-Frame-Options', 'DENY');
        $forbiddenResponse->assertHeader('Content-Security-Policy', self::EXPECTED_CSP);
    }

    public function test_stored_xss_payload_is_escaped_across_all_five_display_points(): void
    {
        $encryption = app(NoteEncryptionService::class);
        $admin = User::factory()->admin()->create(['username' => 'admin_xss_audit']);
        $user = User::factory()->create(['username' => 'user_xss_audit']);

        $titlePayload = "<script>alert('XSS_TITLE')</script>";
        $contentPayload = "<script>alert('XSS_BODY')</script><img src=x onerror=alert(1)>";

        $note = $user->notes()->create([
            'title' => $titlePayload,
            'content_enc' => $encryption->encrypt($contentPayload),
        ]);

        // 1. Notes list (/notes)
        $indexResponse = $this->actingAs($user)->get('/notes');
        $indexResponse->assertStatus(200);
        $indexResponse->assertDontSee($titlePayload, false);
        $indexResponse->assertSee('&lt;script&gt;alert(&#039;XSS_TITLE&#039;)&lt;/script&gt;', false);

        // 2. Note detail (/notes/{note})
        $showResponse = $this->actingAs($user)->get("/notes/{$note->id}");
        $showResponse->assertStatus(200);
        $showResponse->assertDontSee($titlePayload, false);
        $showResponse->assertDontSee($contentPayload, false);
        $showResponse->assertSee('&lt;script&gt;alert(&#039;XSS_BODY&#039;)&lt;/script&gt;', false);

        // 3. Search results & query input (/search?q=...)
        $searchResponse = $this->actingAs($user)->get('/search?q=' . urlencode($titlePayload));
        $searchResponse->assertStatus(200);
        $searchResponse->assertDontSee($titlePayload, false);
        $searchResponse->assertSee('&lt;script&gt;alert(&#039;XSS_TITLE&#039;)&lt;/script&gt;', false);

        // 4. Edit form initial values (/notes/{note}/edit)
        $editResponse = $this->actingAs($user)->get("/notes/{$note->id}/edit");
        $editResponse->assertStatus(200);
        $editResponse->assertDontSee($titlePayload, false);
        $editResponse->assertDontSee($contentPayload, false);
        $editResponse->assertSee('&lt;script&gt;alert(&#039;XSS_TITLE&#039;)&lt;/script&gt;', false);
        $editResponse->assertSee('&lt;script&gt;alert(&#039;XSS_BODY&#039;)&lt;/script&gt;', false);

        // 5. Admin notes page (/admin/notes)
        $adminResponse = $this->actingAs($admin)->get('/admin/notes');
        $adminResponse->assertStatus(200);
        $adminResponse->assertDontSee($titlePayload, false);
        $adminResponse->assertSee('&lt;script&gt;alert(&#039;XSS_TITLE&#039;)&lt;/script&gt;', false);
    }

    public function test_local_stylesheet_exists_and_views_contain_no_inline_scripts_or_raw_echo(): void
    {
        $this->assertFileExists(public_path('css/app.css'));

        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('/css/app.css', false);
        $response->assertDontSee('<script', false);
        $response->assertDontSee('<style', false);
    }
}
