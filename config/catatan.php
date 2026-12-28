<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Note Encryption Key (AES-256-GCM)
    |--------------------------------------------------------------------------
    |
    | 256-bit (32-byte) symmetric key used by NoteEncryptionService to encrypt
    | and decrypt note contents. Accepts "base64:...", "hex:...", or raw 64-hex.
    |
    */
    'note_encryption_key' => env('NOTE_ENCRYPTION_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | Seeder Passwords (Local / Testing Only)
    |--------------------------------------------------------------------------
    */
    'seed_admin_password' => env('SEED_ADMIN_PASSWORD', ''),
    'seed_user_password' => env('SEED_USER_PASSWORD', ''),

    /*
    |--------------------------------------------------------------------------
    | Local Security Lab Demo Mode (MUST remain false outside local demos)
    |--------------------------------------------------------------------------
    */
    'security_demo_mode' => filter_var(env('SECURITY_DEMO_MODE', false), FILTER_VALIDATE_BOOL),
];
