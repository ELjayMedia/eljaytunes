<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Track;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * @covers \App\Http\Controllers\UserLibrary\UserLibraryTracksController
 * @covers \App\Http\Controllers\UserLibrary\UserLibraryAlbumsController
 * @covers \App\Http\Controllers\UserLibrary\UserLibraryArtistsController
 * @covers \App\Http\Controllers\UserProfileController
 */
class UserLibraryTest extends TestCase
{
    use DatabaseTransactions;

    protected User $user;

    protected static bool $migrated = false;

    protected function setUp(): void
    {
        parent::setUp();
        if (!static::$migrated) {
            Artisan::call('migrate');
            static::$migrated = true;
        }

        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    public function test_user_can_add_and_remove_track_from_library(): void
    {
        $artist = Artist::factory()->create();
        $album = Album::factory()->create();
        $track = Track::factory()->create(['album_id' => $album->id]);
        $track->artists()->attach($artist->id, ['primary' => true]);
        $album->artists()->attach($artist->id, ['primary' => true]);

        $response = $this->postJson('/api/v1/users/me/add-to-library', [
            'likeables' => [
                ['likeable_id' => $track->id, 'likeable_type' => 'track'],
            ],
        ]);
        $response->assertOk();

        $this->assertDatabaseHas('likes', [
            'user_id' => $this->user->id,
            'likeable_id' => $track->id,
            'likeable_type' => 'track',
        ]);
        $this->assertDatabaseCount('likes', 1);

        $response = $this->postJson('/api/v1/users/me/remove-from-library', [
            'likeables' => [
                ['likeable_id' => $track->id, 'likeable_type' => 'track'],
            ],
        ]);
        $response->assertOk();

        $this->assertDatabaseMissing('likes', [
            'user_id' => $this->user->id,
            'likeable_id' => $track->id,
            'likeable_type' => 'track',
        ]);
        $this->assertDatabaseCount('likes', 0);
    }

    public function test_can_fetch_liked_tracks(): void
    {
        $artist = Artist::factory()->create();
        $album = Album::factory()->create();
        $track = Track::factory()->create(['album_id' => $album->id]);
        $track->artists()->attach($artist->id, ['primary' => true]);
        $album->artists()->attach($artist->id, ['primary' => true]);

        $this->postJson('/api/v1/users/me/add-to-library', [
            'likeables' => [
                ['likeable_id' => $track->id, 'likeable_type' => 'track'],
            ],
        ])->assertOk();

        $response = $this->getJson("/api/v1/users/{$this->user->id}/liked-tracks");
        $response->assertOk()->assertJsonPath('pagination.data.0.id', $track->id);
    }

    public function test_can_fetch_liked_albums(): void
    {
        $artist = Artist::factory()->create();
        $album = Album::factory()->create();
        $album->artists()->attach($artist->id, ['primary' => true]);

        $this->postJson('/api/v1/users/me/add-to-library', [
            'likeables' => [
                ['likeable_id' => $album->id, 'likeable_type' => 'album'],
            ],
        ])->assertOk();

        $response = $this->getJson("/api/v1/users/{$this->user->id}/liked-albums");
        $response->assertOk()->assertJsonPath('pagination.data.0.id', $album->id);
    }

    public function test_can_fetch_liked_artists(): void
    {
        $artist = Artist::factory()->create();

        $this->postJson('/api/v1/users/me/add-to-library', [
            'likeables' => [
                ['likeable_id' => $artist->id, 'likeable_type' => 'artist'],
            ],
        ])->assertOk();

        $response = $this->getJson("/api/v1/users/{$this->user->id}/liked-artists");
        $response->assertOk()->assertJsonPath('pagination.data.0.id', $artist->id);
    }

    public function test_user_profile_update_persists(): void
    {
        $payload = [
            'user' => ['first_name' => 'Updated'],
            'profile' => ['description' => 'New bio'],
            'links' => [],
        ];

        $response = $this->putJson('/api/v1/users/profile/update', $payload);
        $response->assertOk()->assertJsonPath('user.first_name', 'Updated');

        $this->assertDatabaseHas('users', [
            'id' => $this->user->id,
            'first_name' => 'Updated',
        ]);

        $this->assertDatabaseHas('user_profiles', [
            'user_id' => $this->user->id,
            'description' => 'New bio',
        ]);
    }
}

