<?php

namespace App\Http\Controllers\Artist;

use App\Models\Artist;
use App\Services\Artists\TicketivShows;
use Common\Core\BaseController;
use Illuminate\Http\JsonResponse;

class ArtistTicketivShowsController extends BaseController
{
    public function __invoke(Artist $artist, TicketivShows $shows): JsonResponse
    {
        abort_unless(TicketivShows::enabledFor($artist), 404);
        $this->authorize('show', $artist);

        return response()
            ->json(['shows' => $shows->forArtist($artist)])
            ->header('Cache-Control', 'no-store');
    }
}
