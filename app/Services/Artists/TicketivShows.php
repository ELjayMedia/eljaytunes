<?php

namespace App\Services\Artists;

use App\Models\Artist;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class TicketivShows
{
    private const UAT_ORIGIN = 'https://uat.ticketiv.app';

    public static function enabledFor(Artist $artist): bool
    {
        $id = (string) config('services.ticketiv.uat_artist_id', '');

        return app()->environment(['uat', 'staging'])
            && !$artist->disabled
            && preg_match('/\A[1-9][0-9]{0,15}\z/', $id) === 1
            && $id === (string) $artist->getKey();
    }

    public function forArtist(Artist $artist): array
    {
        if (!self::enabledFor($artist)) {
            return [];
        }

        try {
            $response = Http::acceptJson()
                ->withoutRedirecting()
                ->connectTimeout(0.5)
                ->timeout(1.5)
                ->get(self::UAT_ORIGIN . '/api/v1/integrations/eljaytunes/artists/'
                    . $artist->getKey() . '/shows');
        } catch (ConnectionException) {
            return [];
        }

        $raw = $response->status() === 200 ? $response->json('shows') : null;
        if (!is_array($raw) || !array_is_list($raw)) {
            return [];
        }

        $shows = [];
        foreach (array_slice($raw, 0, 10) as $show) {
            if (!is_array($show)) {
                continue;
            }

            $title = $show['title'] ?? null;
            $starts = $show['starts_at'] ?? null;
            $url = $show['ticket_url'] ?? null;
            if (!is_string($title) || trim($title) === '' || strlen($title) > 800
                || !is_string($starts) || strlen($starts) > 35
                || preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})\z/', $starts) !== 1
                || !is_string($url)
                || preg_match('~\Ahttps://uat\.ticketiv\.app/events/[a-zA-Z0-9][a-zA-Z0-9-]{0,199}\z~', $url) !== 1) {
                continue;
            }

            $timestamp = strtotime($starts);
            if ($timestamp === false || $timestamp < time()) {
                continue;
            }

            $shows[$url] = ['title' => trim($title), 'starts_at' => $starts, 'ticket_url' => $url];
        }

        return array_values($shows);
    }
}
