<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Services\Artists\TicketivShows;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TicketivShowsTest extends TestCase
{
    private const URL = 'https://uat.ticketiv.app/api/v1/integrations/eljaytunes/artists/42/shows';

    private function pilotArtist(): Artist
    {
        $this->app->instance('env', 'uat');
        config(['services.ticketiv.uat_artist_id' => '42']);

        return (new Artist())->forceFill(['id' => 42, 'disabled' => false]);
    }

    public function test_projects_only_upcoming_show_fields_and_deduplicates_links(): void
    {
        $artist = $this->pilotArtist();
        $valid = [
            'title' => 'Test show',
            'starts_at' => '2099-06-18T16:00:00+00:00',
            'ticket_url' => 'https://uat.ticketiv.app/events/test-show',
        ];
        Http::preventStrayRequests();
        Http::fake([
            self::URL => Http::response(['shows' => [
                $valid + ['private_data' => 'not returned'],
                $valid,
                array_replace($valid, ['starts_at' => '2000-01-01T00:00:00Z']),
                array_replace($valid, ['ticket_url' => 'https://elsewhere.example/events/demo']),
            ]]),
        ]);

        $this->assertSame([$valid], (new TicketivShows())->forArtist($artist));
        Http::assertSentCount(1);
    }

    public function test_production_unmapped_and_disabled_artists_make_no_request(): void
    {
        $artist = $this->pilotArtist();
        Http::fake();
        $service = new TicketivShows();
        $this->assertSame([], $service->forArtist((new Artist())->forceFill(['id' => 43])));
        $this->assertSame([], $service->forArtist((clone $artist)->forceFill(['disabled' => true])));
        $artist->forceFill(['disabled' => false]);
        $this->app->instance('env', 'production');
        $this->assertSame([], $service->forArtist($artist));
        Http::assertNothingSent();
    }

    public function test_no_shows_and_provider_failures_are_non_blocking(): void
    {
        $artist = $this->pilotArtist();
        Http::preventStrayRequests();
        Http::fakeSequence(self::URL)
            ->push(['shows' => []])
            ->push(['error' => 'not_found'], 404)
            ->push(['error' => 'unavailable'], 503)
            ->push('', 302, ['Location' => 'https://elsewhere.example']);
        $service = new TicketivShows();
        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->assertSame([], $service->forArtist($artist));
        }
    }

    public function test_connection_failure_is_non_blocking(): void
    {
        $artist = $this->pilotArtist();
        Http::fake([self::URL => static fn () => throw new ConnectionException('Timed out')]);
        $this->assertSame([], (new TicketivShows())->forArtist($artist));
    }
}
