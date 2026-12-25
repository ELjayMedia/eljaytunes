<?php

namespace Tests\Unit\Backoffice;

use App\Services\Backoffice\RoyaltyStatement;
use App\Services\Royalties\ListenerRoyaltyCalculator;
use PHPUnit\Framework\TestCase;

/** TUNES-41 part 2: monthly royalties statement for the n8n back office (AGENCY-153). */
class RoyaltyStatementTest extends TestCase
{
    public function test_month_rules_and_eswatini_window(): void
    {
        $this->assertTrue(RoyaltyStatement::isMonth('2026-12'));
        $this->assertFalse(RoyaltyStatement::isMonth('2026-13'));
        $this->assertFalse(RoyaltyStatement::isMonth('2026-1'));
        $this->assertFalse(RoyaltyStatement::isMonth(null));
        $this->assertSame(['2026-11-30 22:00:00', '2026-12-31 22:00:00'], RoyaltyStatement::monthWindowUtc('2026-12'));
        $this->assertSame(['2025-12-31 22:00:00', '2026-12-31 22:00:00'], RoyaltyStatement::monthWindowUtc('2026-12', 11));
        // 23:30 UTC on 30 Nov is already 1 December in Eswatini.
        $this->assertSame('2026-12', RoyaltyStatement::eswatiniMonth('2026-11-30 23:30:00'));
    }

    public function test_a_quarterly_payment_counts_towards_each_month_it_covers(): void
    {
        $this->assertSame(3, RoyaltyStatement::monthsCovered('month', 3));
        $this->assertSame(12, RoyaltyStatement::monthsCovered('year', 1));
        $this->assertSame(1, RoyaltyStatement::monthsCovered(null, null));

        // E70 quarterly paid in October: 23.34 + 23.33 + 23.33.
        $parts = array_map(fn ($m) => RoyaltyStatement::shareForMonth(7000, '2026-10', 3, $m), ['2026-09', '2026-10', '2026-11', '2026-12', '2027-01']);
        $this->assertSame([0, 2334, 2333, 2333, 0], $parts);
        $this->assertSame(7000, array_sum($parts));
        $this->assertSame(2500, RoyaltyStatement::shareForMonth(2500, '2026-12', 1, '2026-12'));
        $this->assertSame(0, RoyaltyStatement::shareForMonth(2500, '2026-11', 1, '2026-12'));
    }

    public function test_plays_on_a_shared_track_split_between_its_artists(): void
    {
        $this->assertSame(
            [1 => 3.0, 2 => 1.0, 3 => 1.0],
            RoyaltyStatement::playsByArtist([10 => 2, 11 => 3, 12 => 5], [10 => [1], 11 => [2, 3, 1], 12 => []]) + [],
        );
    }

    public function test_statement_splits_each_subscriber_and_sums_per_artist(): void
    {
        $statement = RoyaltyStatement::build(
            '2026-12',
            // Two monthly subscribers at E25.
            [100 => 2500, 200 => 2500],
            [
                100 => [1 => 3, 2 => 1],   // 70% of 25 = 17.50: 13.12 / 4.37
                200 => [2 => 1],           // 17.50 to artist 2
            ],
            [],
            [1 => 'Frans <b>Mkhaliphi</b>', 2 => ''],
            new ListenerRoyaltyCalculator(),
        );

        $this->assertSame('2026-12', $statement['month']);
        $this->assertSame('SZL', $statement['currency']);
        $this->assertSame([
            ['external_id' => 'artist-1', 'artist_id' => 1, 'name' => 'Frans Mkhaliphi', 'amount' => 13.12, 'plays' => 3.0],
            ['external_id' => 'artist-2', 'artist_id' => 2, 'name' => 'Artist 2', 'amount' => 21.87, 'plays' => 2.0],
        ], $statement['artists']);
        $this->assertSame(['subscriber_payments' => 50.0, 'artists' => 34.99, 'platform' => 15.01], $statement['totals']);
        $this->assertSame(2, $statement['subscribers']);
        // n8n's reference is "royalty:<month>:<external_id>", 64 characters at most.
        $this->assertLessThanOrEqual(64, strlen('royalty:2026-12:' . $statement['artists'][0]['external_id']));
    }

    public function test_referring_artist_gets_the_referral_share_in_the_first_year(): void
    {
        $statement = RoyaltyStatement::build(
            '2026-12',
            [100 => 2500],
            [100 => [7 => 1]],
            [100 => ['artist_id' => 7, 'signed_up_at' => '2026-11-15 10:00:00']],
            [7 => 'Referrer'],
            new ListenerRoyaltyCalculator(),
        );
        $this->assertSame(20.0, $statement['artists'][0]['amount']);
    }

    public function test_subscriber_who_played_nothing_leaves_it_with_eljaytunes(): void
    {
        $statement = RoyaltyStatement::build('2026-12', [100 => 2500], [], [], [], new ListenerRoyaltyCalculator());
        $this->assertSame([], $statement['artists']);
        $this->assertSame(25.0, $statement['totals']['platform']);
    }

    public function test_answer_has_no_listener_fields(): void
    {
        $statement = RoyaltyStatement::build('2026-12', [100 => 2500], [100 => [1 => 1]], [], [], new ListenerRoyaltyCalculator());
        // The n8n intake refuses any body with fan, buyer or listener fields.
        $this->assertDoesNotMatchRegularExpression('/"(fan|buyer|listener|reader|attendee|ticket_holder)(_[a-z_]+)?"\s*:/i', json_encode($statement));
    }
}
