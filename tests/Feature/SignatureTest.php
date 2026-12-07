<?php

namespace Tests\Feature;

use Mostafawebdev\WebhookDispatcher\Support\Signature;
use Tests\TestCase;

class SignatureTest extends TestCase
{
    public function test_it_signs_a_timestamp_and_a_body(): void
    {
        $header = Signature::sign('{"a":1}', 'secret', 1765000000);

        $this->assertStringStartsWith('t=1765000000,v1=', $header);
        $this->assertSame('t=1765000000,v1='.hash_hmac('sha256', '1765000000.{"a":1}', 'secret'), $header);
    }

    public function test_it_verifies_its_own_signature(): void
    {
        $header = Signature::sign('{"a":1}', 'secret', 1765000000);

        $this->assertTrue(Signature::verify($header, '{"a":1}', 'secret', 300, 1765000100));
    }

    public function test_a_changed_body_fails_verification(): void
    {
        $header = Signature::sign('{"a":1}', 'secret', 1765000000);

        $this->assertFalse(Signature::verify($header, '{"a":2}', 'secret', 300, 1765000100));
    }

    public function test_the_wrong_secret_fails_verification(): void
    {
        $header = Signature::sign('{"a":1}', 'secret', 1765000000);

        $this->assertFalse(Signature::verify($header, '{"a":1}', 'other', 300, 1765000100));
    }

    public function test_an_old_signature_fails_verification(): void
    {
        $header = Signature::sign('{"a":1}', 'secret', 1765000000);

        $this->assertFalse(Signature::verify($header, '{"a":1}', 'secret', 300, 1765009999));
    }

    public function test_a_malformed_header_fails_quietly(): void
    {
        $this->assertFalse(Signature::verify('nonsense', '{"a":1}', 'secret'));
        $this->assertFalse(Signature::verify('t=abc,v1=def', '{"a":1}', 'secret'));
    }
}
