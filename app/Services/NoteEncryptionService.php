<?php

namespace App\Services;

use RuntimeException;

class NoteEncryptionService
{
    private const CIPHER = 'aes-256-gcm';

    private const NONCE_LENGTH = 12;

    private const TAG_LENGTH = 16;

    private string $key;

    /**
     * Initialize the encryption service with a 256-bit key.
     */
    public function __construct(?string $encodedKey = null)
    {
        $rawConfigKey = $encodedKey ?? (string) config('catatan.note_encryption_key', '');
        $this->key = $this->decodeKey($rawConfigKey);
    }

    /**
     * Encrypt plaintext note content using AES-256-GCM and a fresh 12-byte random nonce.
     *
     * Output format: base64(nonce [12B] || tag [16B] || ciphertext).
     */
    public function encrypt(string $plaintext): string
    {
        $nonce = random_bytes(self::NONCE_LENGTH);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            $this->key,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            '',
            self::TAG_LENGTH
        );

        if ($ciphertext === false || strlen($tag) !== self::TAG_LENGTH) {
            throw new RuntimeException('Gagal mengenkripsi isi catatan.');
        }

        return base64_encode($nonce . $tag . $ciphertext);
    }

    /**
     * Decrypt a Base64-encoded AES-256-GCM payload and verify its authentication tag.
     */
    public function decrypt(string $encodedPayload): string
    {
        $raw = base64_decode($encodedPayload, true);

        if ($raw === false || strlen($raw) < self::NONCE_LENGTH + self::TAG_LENGTH) {
            throw new RuntimeException('Payload enkripsi catatan tidak valid.');
        }

        $nonce = substr($raw, 0, self::NONCE_LENGTH);
        $tag = substr($raw, self::NONCE_LENGTH, self::TAG_LENGTH);
        $ciphertext = substr($raw, self::NONCE_LENGTH + self::TAG_LENGTH);

        $plaintext = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            $this->key,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag
        );

        if ($plaintext === false) {
            throw new RuntimeException('Dekripsi gagal: data korup atau tag autentikasi tidak valid.');
        }

        return $plaintext;
    }

    /**
     * Decode and validate that the configured encryption key is exactly 32 bytes (256 bits).
     */
    private function decodeKey(string $encodedKey): string
    {
        $encodedKey = trim($encodedKey);

        if ($encodedKey === '') {
            throw new RuntimeException('NOTE_ENCRYPTION_KEY belum dikonfigurasi.');
        }

        if (str_starts_with($encodedKey, 'base64:')) {
            $decoded = base64_decode(substr($encodedKey, 7), true);
        } elseif (str_starts_with($encodedKey, 'hex:')) {
            $hex = substr($encodedKey, 4);
            $decoded = ($hex !== '' && strlen($hex) % 2 === 0 && ctype_xdigit($hex))
                ? hex2bin($hex)
                : false;
        } elseif (strlen($encodedKey) === 64 && ctype_xdigit($encodedKey)) {
            $decoded = hex2bin($encodedKey);
        } else {
            $decoded = base64_decode($encodedKey, true);
        }

        if ($decoded === false || strlen($decoded) !== 32) {
            throw new RuntimeException('NOTE_ENCRYPTION_KEY harus berupa kunci 256-bit (32 byte).');
        }

        return $decoded;
    }
}
