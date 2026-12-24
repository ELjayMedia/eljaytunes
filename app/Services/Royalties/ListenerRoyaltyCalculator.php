<?php

namespace App\Services\Royalties;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * TUNES-31 and TUNES-34: per-listener (user-centric) artist payouts.
 *
 * From each subscriber's payment EljayTunes keeps its share first (30%). The
 * rest (70%) is split only among the artists that subscriber played in the
 * period, by that subscriber's play share. There is no fixed per-stream rate.
 *
 * If the subscriber signed up through an artist's referral link, that artist's
 * slice is worked out at the referral rate (80%) instead of 70%, for 12 months
 * from sign-up. Other artists the subscriber played keep the normal rate.
 *
 * Money is integer cents. Each artist's slice is rounded down and the cents
 * left over stay with EljayTunes, so payouts never exceed the payment and the
 * split always adds back up to it exactly.
 *
 * A play credited to several artists (a feature) is split equally between
 * them before shares are worked out; pass those as fractional play counts via
 * creditPlays().
 */
final class ListenerRoyaltyCalculator
{
    public function __construct(
        private readonly int $platformShareBps = 3000,
        private readonly int $referralArtistShareBps = 8000,
        private readonly int $referralMonths = 12,
    ) {
        foreach ([$platformShareBps, $referralArtistShareBps] as $bps) {
            if ($bps < 0 || $bps > 10000) {
                throw new InvalidArgumentException('Shares must be between 0 and 10000 basis points.');
            }
        }
        if ($referralMonths < 0) {
            throw new InvalidArgumentException('Referral months cannot be negative.');
        }
    }

    public static function fromConfig(): self
    {
        return new self(
            (int) config('eljaytunes.royalties.platform_share_bps', 3000),
            (int) config('eljaytunes.royalties.referral_artist_share_bps', 8000),
            (int) config('eljaytunes.royalties.referral_months', 12),
        );
    }

    /**
     * Turn a list of plays into play counts per artist. Each play is a list
     * of the artist ids credited on that track; a play with several artists
     * counts as an equal fraction for each.
     *
     * @param array<int, int[]> $plays
     * @return array<int, float> artist id => plays
     */
    public static function creditPlays(array $plays): array
    {
        $counts = [];
        foreach ($plays as $artistIds) {
            $artistIds = array_values(array_unique(array_map('intval', $artistIds)));
            if (!$artistIds) {
                continue;
            }
            $each = 1 / count($artistIds);
            foreach ($artistIds as $id) {
                $counts[$id] = ($counts[$id] ?? 0) + $each;
            }
        }

        return $counts;
    }

    /**
     * @param int $paymentCents what the subscriber paid for the period
     * @param array<int, int|float> $playsByArtist artist id => plays in the period
     * @param int|null $referrerArtistId artist whose link the subscriber signed up through
     * @param DateTimeInterface|null $signedUpAt when the subscriber signed up
     * @param DateTimeInterface|null $periodStart start of the period being paid out
     */
    public function split(
        int $paymentCents,
        array $playsByArtist,
        ?int $referrerArtistId = null,
        ?DateTimeInterface $signedUpAt = null,
        ?DateTimeInterface $periodStart = null,
    ): ListenerSplit {
        if ($paymentCents < 0) {
            throw new InvalidArgumentException('Payment cannot be negative.');
        }

        $plays = array_filter($playsByArtist, fn ($n) => $n > 0);
        $totalPlays = array_sum($plays);
        if ($paymentCents === 0 || $totalPlays <= 0) {
            // Nobody was played: nothing is owed to artists for this period.
            return new ListenerSplit($paymentCents, $paymentCents, []);
        }

        $referralActive = $this->referralActive($referrerArtistId, $signedUpAt, $periodStart);
        $normalBps = 10000 - $this->platformShareBps;

        $shares = [];
        $paid = 0;
        ksort($plays);
        foreach ($plays as $artistId => $count) {
            $useReferral = $referralActive && (int) $artistId === $referrerArtistId;
            $bps = $useReferral ? $this->referralArtistShareBps : $normalBps;
            $amount = (int) floor($paymentCents * ($bps / 10000) * ($count / $totalPlays) + 1e-9);
            $shares[(int) $artistId] = new ArtistShare((int) $artistId, (float) $count, $amount, $useReferral);
            $paid += $amount;
        }

        return new ListenerSplit($paymentCents, $paymentCents - $paid, $shares);
    }

    /** Whether the referral rate applies to a period starting at $periodStart. */
    public function referralActive(
        ?int $referrerArtistId,
        ?DateTimeInterface $signedUpAt,
        ?DateTimeInterface $periodStart,
    ): bool {
        if ($referrerArtistId === null || $signedUpAt === null) {
            return false;
        }
        $start = DateTimeImmutable::createFromInterface($signedUpAt);
        $ends = $start->modify("+{$this->referralMonths} months");
        $at = $periodStart ? DateTimeImmutable::createFromInterface($periodStart) : $start;

        return $at >= $start && $at < $ends;
    }

    /**
     * What an artist dashboard shows as average earnings per stream, in
     * cents with two decimals. There is no fixed rate; this is only an average.
     */
    public static function averagePerStreamCents(int $earnedCents, int $streams): float
    {
        return $streams > 0 ? round($earnedCents / $streams, 2) : 0.0;
    }
}
