<?php

namespace App\Providers;

use App\Http\Controllers\Admin\GuardedUpdateController;
use App\Http\Controllers\Backoffice\DailyTotalsController;
use App\Http\Controllers\Backoffice\RoyaltyStatementController;
use App\Http\Controllers\Support\SupportLookupController;
use App\Listeners\DeleteModelsRelatedToUser;
use App\Models\Album;
use App\Models\Artist;
use App\Models\Channel;
use App\Models\Genre;
use App\Models\Playlist;
use App\Models\Track;
use App\Models\User;
use App\Observers\ArtistBackofficeObserver;
use App\Policies\MusicUploadPolicy;
use App\Policies\TrackCommentPolicy;
use App\Services\Admin\GetAnalyticsHeaderData;
use App\Services\AppBootstrapData;
use App\Services\AppValueLists;
use App\Services\Providers\Spotify\SpotifyHttpClient;
use App\Services\UrlGenerator;
use Common\Admin\Analytics\Actions\GetAnalyticsHeaderDataAction;
use Common\Auth\Events\UsersDeleted;
use Common\Channels\UpdateAllChannelsContent;
use Common\Comments\Comment;
use Common\Core\Bootstrap\BootstrapData;
use Common\Core\Contracts\AppUrlGenerator;
use Common\Core\Install\UpdateController;
use Common\Core\Values\ValueLists;
use Common\Files\FileEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use App\Listeners\CreditArtistReferral;
use App\Listeners\CreditSocialSignupReferral;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot()
    {
        Model::preventLazyLoading(!app()->isProduction());

        // Behind Cloudflare Tunnel -> Traefik (plain HTTP inside), the proxy
        // rewrites X-Forwarded-Proto to http. When the public APP_URL is https,
        // generate https URLs and secure cookies regardless.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
            // TrustProxies trusts '*', so the forwarded proto decides
            // isSecure(); Traefik sets it to http, override it.
            request()->headers->set('X-Forwarded-Proto', 'https');
            request()->server->set('HTTPS', 'on');
        }

        Relation::enforceMorphMap([
            Artist::MODEL_TYPE => Artist::class,
            Album::MODEL_TYPE => Album::class,
            Track::MODEL_TYPE => Track::class,
            Playlist::MODEL_TYPE => Playlist::class,
            Genre::MODEL_TYPE => Genre::class,
            User::MODEL_TYPE => User::class,
        ]);

        Gate::policy(FileEntry::class, MusicUploadPolicy::class);
        Gate::policy(Comment::class, TrackCommentPolicy::class);

        // EljayTunes: TUNES-40 support panel lookup. Server to server from
        // ELJAY Connect, signed, no session (see SupportLookupController).
        Route::post('api/v1/eljay/support/lookup', SupportLookupController::class)
            ->middleware('throttle:60,1');

        // EljayTunes: TUNES-41 nightly totals for the n8n back office
        // (AGENCY-152). Server to server, signed, read-only, no session.
        Route::get('api/v1/eljay/backoffice/daily-totals', DailyTotalsController::class)
            ->middleware('throttle:30,1');

        // EljayTunes: TUNES-41 monthly royalties statement for the n8n back
        // office (AGENCY-153). Same signing as the nightly totals.
        Route::get('api/v1/eljay/backoffice/royalty-statement', RoyaltyStatementController::class)
            ->middleware('throttle:30,1');

        // EljayTunes: TUNES-41 queue artist changes for the n8n back office.
        Artist::observe(ArtistBackofficeObserver::class);

        Route::bind('channel', function (
            $idOrSlug,
            \Illuminate\Routing\Route $route,
        ) {
            if ($route->getActionMethod() === 'destroy') {
                $channelIds = explode(',', $idOrSlug);
                return app(Channel::class)->whereIn('id', $channelIds)->get();
            } elseif (ctype_digit($idOrSlug)) {
                return app(Channel::class)->findOrFail($idOrSlug);
            } else {
                return app(Channel::class)
                    ->where('slug', $idOrSlug)
                    ->firstOrFail();
            }
        });

        $this->commands([UpdateAllChannelsContent::class]);
    }

    public function register()
    {
        $this->app->bind(BootstrapData::class, AppBootstrapData::class);

        $this->app->bind(
            GetAnalyticsHeaderDataAction::class,
            GetAnalyticsHeaderData::class,
        );

        $this->app->bind(AppUrlGenerator::class, UrlGenerator::class);

        $this->app->bind(ValueLists::class, AppValueLists::class);

        // The vendor's one-click updater overwrites our code; refuse it
        // unless switched on in config/vendor-updates.php.
        $this->app->bind(UpdateController::class, GuardedUpdateController::class);

        $this->app->singleton(SpotifyHttpClient::class, function () {
            return new SpotifyHttpClient();
        });

        Event::listen(UsersDeleted::class, DeleteModelsRelatedToUser::class);
        Event::listen(Registered::class, CreditArtistReferral::class);
        // TUNES-27: Google/Facebook sign-ups fire SocialLogin, not Registered.
        Event::listen(\Common\Auth\Events\SocialLogin::class, CreditSocialSignupReferral::class);
    }
}
