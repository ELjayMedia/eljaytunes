<?php

namespace App\Services\Royalties;

/** The result of splitting one subscriber's payment. Always sums to the payment. */
final class ListenerSplit
{
    /** @param ArtistShare[] $artists keyed by artist id */
    public function __construct(
        public readonly int $paymentCents,
        public readonly int $platformCents,
        public readonly array $artists,
    ) {
    }

    public function artistTotalCents(): int
    {
        return array_sum(array_map(fn (ArtistShare $s) => $s->amountCents, $this->artists));
    }

    public function forArtist(int $artistId): int
    {
        return isset($this->artists[$artistId]) ? $this->artists[$artistId]->amountCents : 0;
    }
}
