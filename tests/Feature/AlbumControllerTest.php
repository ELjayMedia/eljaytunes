<?php

namespace Tests\Feature;

use App\Http\Controllers\AlbumController;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Track;
use App\Models\User;
use Common\Auth\Permissions\Permission;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * @covers \App\Http\Controllers\AlbumController
 */
class AlbumControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected User $user;

    protected static bool $migrated = false;

    protected function setUp(): void
    {
        parent::setUp();
        if (!static::$migrated) {
            Artisan::call("migrate");
            static::$migrated = true;
        }

        $this->user = User::factory()->create();
        $permission = Permission::create([
            'name' => 'admin',
            'display_name' => 'admin',
            'group' => 'admin',
        ]);
        $this->user->permissions()->attach($permission);

        Sanctum::actingAs($this->user);
    }

    public function test_index_returns_albums_list(): void
    {
        $artist = Artist::factory()->create();
        Album::factory()->count(2)->create()->each(function (Album $album) use ($artist) {
            $album->artists()->attach($artist->id, ['primary' => true]);
            $track = Track::factory()->create(['album_id' => $album->id]);
            $track->artists()->attach($artist->id, ['primary' => true]);
        });

        $response = $this->getJson('/api/v1/albums');

        $response->assertOk()
            ->assertJsonCount(2, 'pagination.data');
    }

    public function test_can_create_album(): void
    {
        $artist = Artist::factory()->create();
        $track = Track::factory()->make();

        $payload = [
            'name' => 'Test Album',
            'release_date' => now()->toDateString(),
            'artists' => [$artist->id],
            'tracks' => [
                ['name' => $track->name],
            ],
        ];

        $response = $this->postJson('/api/v1/albums', $payload);

        $response->assertOk()->assertJsonFragment(['name' => 'Test Album']);

        $albumId = $response->json('album.id');
        $this->assertDatabaseHas('albums', ['id' => $albumId, 'name' => 'Test Album']);
        $this->assertDatabaseHas('tracks', ['album_id' => $albumId, 'name' => $track->name]);
    }

    public function test_can_update_album(): void
    {
        $artist = Artist::factory()->create();
        $album = Album::factory()->create();
        $album->artists()->attach($artist->id, ['primary' => true]);
        $track = Track::factory()->create(['album_id' => $album->id]);
        $track->artists()->attach($artist->id, ['primary' => true]);

        $payload = [
            'name' => 'Updated Album',
            'release_date' => now()->toDateString(),
            'artists' => [$artist->id],
            'tracks' => [
                ['id' => $track->id, 'name' => 'Updated Track'],
            ],
        ];

        $response = $this->putJson("/api/v1/albums/{$album->id}", $payload);

        $response->assertOk()->assertJsonFragment(['name' => 'Updated Album']);
        $this->assertDatabaseHas('albums', ['id' => $album->id, 'name' => 'Updated Album']);
        $this->assertDatabaseHas('tracks', ['id' => $track->id, 'name' => 'Updated Track']);
    }

    public function test_can_delete_album(): void
    {
        $artist = Artist::factory()->create();
        $album = Album::factory()->create();
        $album->artists()->attach($artist->id, ['primary' => true]);
        $track = Track::factory()->create(['album_id' => $album->id]);
        $track->artists()->attach($artist->id, ['primary' => true]);

        $response = $this->deleteJson("/api/v1/albums/{$album->id}");

        $response->assertOk();
        $this->assertDatabaseMissing('albums', ['id' => $album->id]);
    }

    public function test_show_album_displays_tracks_and_artists(): void
    {
        $artist = Artist::factory()->create();
        $album = Album::factory()->create();
        $album->artists()->attach($artist->id, ['primary' => true]);
        $track = Track::factory()->create(['album_id' => $album->id]);
        $track->artists()->attach($artist->id, ['primary' => true]);

        $response = $this->getJson("/api/v1/albums/{$album->id}");

        $response->assertOk();
        $response->assertJsonPath('album.tracks.0.id', $track->id);
        $response->assertJsonPath('album.artists.0.id', $artist->id);
        $response->assertJsonPath('album.tracks.0.artists.0.id', $artist->id);
    }
}
