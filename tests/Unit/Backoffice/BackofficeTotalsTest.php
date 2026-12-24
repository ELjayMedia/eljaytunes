<?php

namespace Tests\Unit\Backoffice;

use App\Services\Backoffice\BackofficeTotals;
use PHPUnit\Framework\TestCase;

/** TUNES-41: nightly totals for the n8n back office. */
class BackofficeTotalsTest extends TestCase
{
    private const SECRET = 'kkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkk';

    public function test_accepts_n8n_signature_with_or_without_prefix(): void
    {
        $sig = BackofficeTotals::sign(self::SECRET, '1766556000', 'date=2026-12-23');
        $this->assertTrue(BackofficeTotals::verify(self::SECRET, '1766556000', 'sha256=' . $sig, 'date=2026-12-23', 1766556000));
        $this->assertTrue(BackofficeTotals::verify(self::SECRET, '1766556000', $sig, 'date=2026-12-23', 1766556200));
    }

    public function test_refuses_bad_signatures(): void
    {
        $sig = BackofficeTotals::sign(self::SECRET, '1766556000', 'date=2026-12-23');
        $this->assertFalse(BackofficeTotals::verify(self::SECRET, '1766556000', $sig, 'date=2026-12-24', 1766556000));
        $this->assertFalse(BackofficeTotals::verify(self::SECRET, '1766556000', $sig, 'date=2026-12-23', 1766556301));
        $this->assertFalse(BackofficeTotals::verify('short', '1766556000', $sig, 'date=2026-12-23', 1766556000));
        $this->assertFalse(BackofficeTotals::verify(null, '1766556000', $sig, 'date=2026-12-23', 1766556000));
        $this->assertFalse(BackofficeTotals::verify(self::SECRET, 'x', $sig, 'date=2026-12-23', 1766556000));
    }

    public function test_day_rules_and_eswatini_window(): void
    {
        $this->assertTrue(BackofficeTotals::isDay('2026-12-23'));
        $this->assertFalse(BackofficeTotals::isDay('2026-02-29'));
        $this->assertFalse(BackofficeTotals::isDay('23-12-2026'));
        $this->assertFalse(BackofficeTotals::isDay(null));
        $this->assertSame(['2026-12-22 22:00:00', '2026-12-23 22:00:00'], BackofficeTotals::dayWindowUtc('2026-12-23'));
    }

    public function test_rail_mapping(): void
    {
        $this->assertSame('paystack', BackofficeTotals::railFor('Paystack'));
        $this->assertSame('momo', BackofficeTotals::railFor('momo'));
        $this->assertSame('card', BackofficeTotals::railFor('stripe'));
        $this->assertSame('other', BackofficeTotals::railFor('paypal'));
        $this->assertSame('other', BackofficeTotals::railFor(null));
    }

    public function test_sums_per_rail_in_emalangeni(): void
    {
        $totals = BackofficeTotals::sum('2026-12-23', [
            ['gateway' => 'momo', 'amount_cents' => 2500, 'currency' => 'SZL'],
            ['gateway' => 'momo', 'amount_cents' => 7000, 'currency' => 'szl'],
            ['gateway' => 'paystack', 'amount_cents' => 2500, 'currency' => null],
            ['gateway' => 'stripe', 'amount_cents' => 199, 'currency' => 'USD'],
        ]);

        $this->assertSame([
            'date' => '2026-12-23',
            'currency' => 'SZL',
            'rails' => [
                ['rail' => 'momo', 'gross' => 95.0, 'count' => 2, 'fees' => 0.0, 'refunds' => 0.0],
                ['rail' => 'paystack', 'gross' => 25.0, 'count' => 1, 'fees' => 0.0, 'refunds' => 0.0],
            ],
            'sms_sent' => 0,
            'other_currency_records' => 1,
        ], $totals);
    }

    public function test_quiet_day_has_no_rails_and_no_listener_fields(): void
    {
        $totals = BackofficeTotals::sum('2026-12-23', []);
        $this->assertSame([], $totals['rails']);
        $this->assertSame(0, preg_match('/"(fan|buyer|listener|reader|attendee|ticket_holder)(_[a-z_]+)?"\s*:/i', json_encode($totals)));
    }
}
