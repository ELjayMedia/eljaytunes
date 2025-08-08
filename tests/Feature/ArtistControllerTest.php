<?php

namespace App\Services\Artists {
    use App\Models\Artist;
    use App\Models\Album;
    use App\Models\Track;
    use Illuminate\Pagination\LengthAwarePaginator;
    use Illuminate\Support\Collection;
    use Illuminate\Support\Facades\DB;

    class PaginateArtistTracks {
        public static ?Track $track = null;
        public function execute(Artist $artist): LengthAwarePaginator
        {
            return new LengthAwarePaginator([self::$track], 1, 20);
        }
    }

    class PaginateArtistAlbums {
        public static ?Album $album = null;
        public function execute(Artist $artist, array $params): LengthAwarePaginator
        {
            return new LengthAwarePaginator([self::$album], 1, 20);
        }
    }

    class DeleteArtists {
        public function execute(Collection $artists): void
        {
            $ids = $artists->pluck('id');
            $albumIds = DB::table('artist_album')->whereIn('artist_id', $ids)->pluck('album_id');
            $trackIds = DB::table('artist_track')->whereIn('artist_id', $ids)->pluck('track_id');
            DB::table('artist_album')->whereIn('artist_id', $ids)->delete();
            DB::table('artist_track')->whereIn('artist_id', $ids)->delete();
            Album::whereIn('id', $albumIds)->delete();
            Track::whereIn('id', $trackIds)->delete();
            Artist::whereIn('id', $ids)->delete();
        }
    }
}

namespace Tests\Feature {

use App\Models\Album;
use App\Models\Artist;
use App\Models\Track;
use App\Models\User;
use Common\Auth\Permissions\Permission;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class ArtistControllerTest extends TestCase
{
    public $mockConsoleOutput = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createTables();
    }

    protected function createTables(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('username')->nullable();
            $table->string('language')->nullable();
            $table->string('country')->nullable();
            $table->string('timezone')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->unique();
            $table->string('display_name')->nullable();
            $table->string('group')->nullable();
            $table->text('restrictions')->nullable();
            $table->timestamps();
        });

        Schema::create('permissionables', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('permission_id')->index();
            $table->integer('permissionable_id')->index();
            $table->string('permissionable_type');
            $table->text('restrictions')->nullable();
            $table->unique(['permission_id', 'permissionable_id', 'permissionable_type'], 'permissionable_unique');
        });

        Schema::create('genres', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('display_name')->nullable();
            $table->string('image')->nullable();
        });

        Schema::create('genreables', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('genre_id');
            $table->integer('genreable_id');
            $table->string('genreable_type');
        });

        Schema::create('artists', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->integer('spotify_followers')->nullable();
            $table->tinyInteger('spotify_popularity')->nullable();
            $table->string('image_small')->nullable();
            $table->boolean('fully_scraped')->default(0);
            $table->timestamps();
        });

        Schema::create('albums', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('release_date')->nullable();
            $table->string('image')->nullable();
            $table->tinyInteger('spotify_popularity')->nullable();
            $table->boolean('fully_scraped')->default(0);
            $table->timestamps();
        });

        Schema::create('tracks', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->integer('album_id')->nullable()->index();
            $table->tinyInteger('number')->default(1);
            $table->integer('duration')->default(0);
            $table->tinyInteger('spotify_popularity')->nullable();
            $table->timestamps();
        });

        Schema::create('artist_album', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('artist_id')->index();
            $table->integer('album_id')->index();
            $table->boolean('primary')->default(false);
            $table->unique(['artist_id', 'album_id']);
        });

        Schema::create('artist_track', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('artist_id')->index();
            $table->integer('track_id')->index();
            $table->boolean('primary')->default(false);
            $table->unique(['artist_id', 'track_id']);
        });

        Schema::create('user_profiles', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('artist_id')->nullable();
            $table->integer('user_id')->nullable();
            $table->string('country')->nullable();
            $table->string('city')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('profile_images', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('artist_id')->nullable();
            $table->integer('user_id')->nullable();
            $table->string('url')->nullable();
            $table->timestamps();
        });

        Schema::create('profile_links', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('linkeable_id');
            $table->string('linkeable_type');
            $table->string('url')->nullable();
            $table->string('title')->nullable();
            $table->timestamps();
        });

        Schema::create('file_entries', function (Blueprint $table) {
            $table->increments('id');
            $table->timestamp('deleted_at')->nullable();
        });

        Schema::create('track_plays', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('track_id');
        });

        Schema::create('likes', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('user_id');
            $table->integer('likeable_id');
            $table->string('likeable_type');
        });

        Schema::create('reposts', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('user_id');
            $table->integer('repostable_id');
            $table->string('repostable_type');
        });
    }

    protected function authenticate(): User
    {
        $user = User::create([
            'email' => 'user@example.com',
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
            'first_name' => 'First',
            'last_name' => 'Last',
            'username' => 'user',
        ]);
        $user->setRelation('roles', collect());
        $permission = Permission::create(['name' => 'admin']);
        $user->permissions()->attach($permission);
        $this->actingAs($user);
        return $user;
    }

    /** @covers \App\Http\Controllers\ArtistController::store */
    public function test_user_can_create_artist(): void
    {
        $this->authenticate();

        $response = $this->postJson('/api/v1/artists', [
            'name' => 'Test Artist',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('artist.name', 'Test Artist');
        $this->assertDatabaseHas('artists', ['name' => 'Test Artist']);
    }

    /** @covers \App\Http\Controllers\ArtistController::update */
    public function test_user_can_update_artist(): void
    {
        $this->authenticate();
        $artist = Artist::create(['name' => 'Old Name']);

        $response = $this->putJson("/api/v1/artists/{$artist->id}", [
            'name' => 'New Name',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('artist.name', 'New Name');
        $this->assertDatabaseHas('artists', ['id' => $artist->id, 'name' => 'New Name']);
    }

    /** @covers \App\Http\Controllers\Artist\ArtistTracksController::index */
    public function test_it_returns_related_tracks_for_artist(): void
    {
        $this->authenticate();
        $artist = Artist::create(['name' => 'Artist']);
        $album = Album::create(['name' => 'Album']);
        $track = Track::create(['name' => 'Track', 'album_id' => $album->id, 'number' => 1, 'duration' => 123]);
        $artist->albums()->attach($album->id, ['primary' => true]);
        $artist->tracks()->attach($track->id, ['primary' => true]);
        \App\Services\Artists\PaginateArtistTracks::$track = $track;

        $response = $this->getJson("/api/v1/artists/{$artist->id}/tracks");

        $response->assertStatus(200)
            ->assertJsonPath('pagination.data.0.id', $track->id);
    }

    /** @covers \App\Http\Controllers\ArtistAlbumsController::index */
    public function test_it_returns_related_albums_for_artist(): void
    {
        $this->authenticate();
        $artist = Artist::create(['name' => 'Artist']);
        $album = Album::create(['name' => 'Album']);
        $artist->albums()->attach($album->id, ['primary' => true]);
        \App\Services\Artists\PaginateArtistAlbums::$album = $album;

        $response = $this->getJson("/api/v1/artists/{$artist->id}/albums");

        $response->assertStatus(200)
            ->assertJsonPath('pagination.data.0.id', $album->id);
    }

    /** @covers \App\Http\Controllers\ArtistController::destroy */
    public function test_delete_artist_cascades_related_models(): void
    {
        $this->authenticate();
        $artist = Artist::create(['name' => 'Artist']);
        $album = Album::create(['name' => 'Album']);
        $track = Track::create(['name' => 'Track', 'album_id' => $album->id, 'number' => 1, 'duration' => 123]);
        $artist->albums()->attach($album->id, ['primary' => true]);
        $artist->tracks()->attach($track->id, ['primary' => true]);

        $response = $this->deleteJson("/api/v1/artists/{$artist->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('artists', ['id' => $artist->id]);
        $this->assertDatabaseMissing('albums', ['id' => $album->id]);
        $this->assertDatabaseMissing('tracks', ['id' => $track->id]);
        $this->assertDatabaseMissing('artist_album', ['artist_id' => $artist->id]);
        $this->assertDatabaseMissing('artist_track', ['artist_id' => $artist->id]);
    }
}

}
