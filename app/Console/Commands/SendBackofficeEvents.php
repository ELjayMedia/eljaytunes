<?php

namespace App\Console\Commands;

use App\Services\Backoffice\PlatformEvent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * TUNES-41: send queued back office events to n8n. Run it as a Coolify
 * scheduled task every 15 minutes: php artisan eljaytunes:backoffice-send
 */
class SendBackofficeEvents extends Command
{
    protected $signature = 'eljaytunes:backoffice-send {--limit=50}';

    protected $description = 'Send queued back office events (artists) to the n8n intake';

    public function handle(): int
    {
        $secret = config('eljaytunes.backoffice.secret');
        $url = config('eljaytunes.backoffice.events_url');
        if (!$secret || !$url) {
            $this->info('Back office events are switched off (N8N_BACKOFFICE_SECRET or N8N_BACKOFFICE_EVENTS_URL unset).');

            return self::SUCCESS;
        }

        $rows = DB::table('backoffice_outbox')
            ->whereNull('sent_at')
            ->whereNull('failed_at')
            ->where(fn ($q) => $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))
            ->orderBy('id')
            ->limit(max(1, (int) $this->option('limit')))
            ->get();

        $sent = 0;
        foreach ($rows as $row) {
            $status = null;
            $error = null;
            try {
                $response = Http::timeout(20)
                    ->withHeaders(PlatformEvent::headers($secret, (string) time(), $row->body))
                    ->withBody($row->body, 'application/json')
                    ->post($url);
                $status = $response->status();
                $error = $response->successful() ? null : mb_substr('HTTP ' . $status . ' ' . $response->body(), 0, 500);
            } catch (Throwable $e) {
                $error = mb_substr($e->getMessage(), 0, 500);
            }

            $attempts = (int) $row->attempts + 1;
            $outcome = PlatformEvent::outcome($status);
            if ($outcome === 'retry' && $attempts >= PlatformEvent::MAX_ATTEMPTS) {
                $outcome = 'failed';
            }

            DB::table('backoffice_outbox')->where('id', $row->id)->update([
                'attempts' => $attempts,
                'sent_at' => $outcome === 'sent' ? now() : null,
                'failed_at' => $outcome === 'failed' ? now() : null,
                'next_attempt_at' => $outcome === 'retry' ? now()->addSeconds(PlatformEvent::retryDelaySeconds($attempts)) : null,
                'last_error' => $error,
                'updated_at' => now(),
            ]);
            $sent += $outcome === 'sent' ? 1 : 0;
        }

        $this->info("Sent {$sent} of {$rows->count()} back office events.");

        return self::SUCCESS;
    }
}
