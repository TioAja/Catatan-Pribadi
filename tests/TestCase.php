<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if ((string) config('catatan.note_encryption_key') === '') {
            config([
                'catatan.note_encryption_key' => 'base64:' . base64_encode(random_bytes(32)),
            ]);
        }
    }
}
