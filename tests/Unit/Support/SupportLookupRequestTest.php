<?php

namespace Tests\Unit\Support;

use App\Services\Support\SupportLookupRequest;
use PHPUnit\Framework\TestCase;

class SupportLookupRequestTest extends TestCase
{
    private const SECRET = 'ssssssssssssssssssssssssssssssssssssssss';
    private const NOW = 1800000000;
    private const BODY = '{"email":"fan@example.com"}';

    public function test_fresh_signed_body_is_accepted(): void
    {
        $sig = SupportLookupRequest::sign(self::SECRET, (string) self::NOW, self::BODY);
        $this->assertTrue(SupportLookupRequest::verify(self::SECRET, (string) self::NOW, $sig, self::BODY, self::NOW + 10));
    }

    public function test_stale_changed_or_unsigned_requests_are_refused(): void
    {
        $sig = SupportLookupRequest::sign(self::SECRET, (string) self::NOW, self::BODY);
        $this->assertFalse(SupportLookupRequest::verify(self::SECRET, (string) self::NOW, $sig, self::BODY, self::NOW + 181));
        $this->assertFalse(SupportLookupRequest::verify(self::SECRET, (string) self::NOW, $sig, self::BODY . ' ', self::NOW));
        $this->assertFalse(SupportLookupRequest::verify(null, (string) self::NOW, $sig, self::BODY, self::NOW));
        $this->assertFalse(SupportLookupRequest::verify('short', (string) self::NOW, SupportLookupRequest::sign('short', (string) self::NOW, self::BODY), self::BODY, self::NOW));
        $this->assertFalse(SupportLookupRequest::verify(self::SECRET, 'abc', $sig, self::BODY, self::NOW));
        $this->assertFalse(SupportLookupRequest::verify(self::SECRET, (string) self::NOW, 'not-hex', self::BODY, self::NOW));
    }

    public function test_input_rules(): void
    {
        $this->assertSame(['ok' => true, 'email' => 'fan@example.com', 'reference' => null],
            SupportLookupRequest::parse(['email' => ' Fan@Example.com ']));
        $this->assertSame(['ok' => true, 'email' => null, 'reference' => 'AB12CD34'],
            SupportLookupRequest::parse(['reference' => 'AB12CD34']));
        $this->assertSame(['ok' => true, 'email' => null, 'reference' => null],
            SupportLookupRequest::parse(['phone' => '+268 7612 3456']));
        $this->assertSame('nothing_to_look_up', SupportLookupRequest::parse([])['error']);
        $this->assertSame('unknown_field', SupportLookupRequest::parse(['email' => 'a@b.co', 'name' => 'x'])['error']);
        $this->assertSame('invalid_email', SupportLookupRequest::parse(['email' => 'nope'])['error']);
        $this->assertSame('invalid_reference', SupportLookupRequest::parse(['reference' => 'a b;'])['error']);
        $this->assertSame('invalid_field', SupportLookupRequest::parse(['email' => 5])['error']);
        $this->assertSame('invalid_body', SupportLookupRequest::parse(['x'])['error']);
        $this->assertSame('invalid_body', SupportLookupRequest::parse(null)['error']);
    }
}
