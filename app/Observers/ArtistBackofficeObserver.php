<?php

namespace App\Observers;

use App\Models\Artist;
use App\Services\Backoffice\PlatformEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * TUNES-41 part 3: when an artist is added or renamed, queue one
 * customer.upserted event for the n8n back office (Perfex customer). Nothing
 * is queued while N8N_BACKOFFICE_SECRET or N8N_BACKOFFICE_EVENTS_URL is unset.
 * Saving an artist never fails because of this.
 */
class ArtistBackofficeObserver
{
    public function saved(Artist $artist): void
    {
        if (!config('eljaytunes.backoffice.secret') || !config('eljaytunes.backoffice.events_url')) {
            return;
        }
        if (!$artist->wasRecentlyCreated && !$artist->wasChanged('name')) {
            return;
        }

        try {
            $event = PlatformEvent::artistUpserted((int) $artist->id, (string) $artist->name, now());
            DB::table('backoffice_outbox')->insertOrIgnore([
                'event_id' => $event['id'],
                'kind' => $event['kind'],
                'body' => PlatformEvent::encode($event),
                'next_attempt_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('backoffice-outbox: artist event not queued', ['artist' => $artist->id, 'error' => $e->getMessage()]);
        }
    }
}
