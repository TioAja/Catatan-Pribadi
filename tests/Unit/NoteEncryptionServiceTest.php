<?php

namespace Tests\Unit;

use App\Services\NoteEncryptionService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class NoteEncryptionServiceTest extends TestCase
{
    private function createService(): NoteEncryptionService
    {
        $key = 'base64:' . base64_encode(random_bytes(32));

        return new NoteEncryptionService($key);
    }

    public function test_encrypt_and_decrypt_returns_original_plaintext(): void
    {
        $service = $this->createService();
        $plaintext = "Catatan pribadi rahasia: kode akses 12345 & simbol <script>alert(1)</script>\nBaris kedua.";

        $encrypted = $service->encrypt($plaintext);

        $this->assertNotSame($plaintext, $encrypted);
        $this->assertStringNotContainsString('rahasia', $encrypted);
        $this->assertSame($plaintext, $service->decrypt($encrypted));
    }

    public function test_encrypt_produces_unique_nonce_and_ciphertext_per_call(): void
    {
        $service = $this->createService();
        $plaintext = 'Isi catatan identik yang dienkripsi dua kali.';

        $first = $service->encrypt($plaintext);
        $second = $service->encrypt($plaintext);

        $this->assertNotSame($first, $second);

        $firstRaw = base64_decode($first, true);
        $secondRaw = base64_decode($second, true);

        $this->assertIsString($firstRaw);
        $this->assertIsString($secondRaw);
        $this->assertNotSame(substr($firstRaw, 0, 12), substr($secondRaw, 0, 12));
        $this->assertSame($plaintext, $service->decrypt($first));
        $this->assertSame($plaintext, $service->decrypt($second));
    }

    public function test_decrypt_fails_when_ciphertext_or_tag_is_tampered(): void
    {
        $service = $this->createService();
        $encrypted = $service->encrypt('Data sensitif yang harus terlindungi integritasnya.');

        $raw = base64_decode($encrypted, true);
        $this->assertIsString($raw);

        // Flip 1 bit in the last byte (ciphertext/tag area)
        $lastIndex = strlen($raw) - 1;
        $tamperedRaw = $raw;
        $tamperedRaw[$lastIndex] = chr(ord($tamperedRaw[$lastIndex]) ^ 0x01);

        $this->expectException(RuntimeException::class);
        $service->decrypt(base64_encode($tamperedRaw));
    }

    public function test_supports_hex_key_format_and_rejects_invalid_keys(): void
    {
        $hexService = new NoteEncryptionService('hex:' . bin2hex(random_bytes(32)));
        $encrypted = $hexService->encrypt('Halo hex key');
        $this->assertSame('Halo hex key', $hexService->decrypt($encrypted));

        $this->expectException(RuntimeException::class);
        new NoteEncryptionService('too-short-key');
    }
}
