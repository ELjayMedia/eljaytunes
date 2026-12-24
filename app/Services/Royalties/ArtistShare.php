<?php

namespace App\Services\Royalties;

/** One artist's slice of one subscriber's payment for a period. */
final class ArtistShare
{
    public function __construct(
        public readonly int $artistId,
        public readonly float $plays,
        public readonly int $amountCents,
        public readonly bool $referralRate,
    ) {
    }
}
