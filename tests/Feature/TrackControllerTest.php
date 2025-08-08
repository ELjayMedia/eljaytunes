<?php

namespace Tests\Feature;

use App\Models\User;
use Common\Auth\Permissions\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TrackControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function createAdminUser(): User
    {
        $user = User::factory()->create();
        $permission = Permission::create(['name' => 'admin']);
        $user->permissions()->attach($permission);
        return $user;
    }

    public function test_can_create_track_with_file_upload(): void
    {
        Storage::fake('public');
        $user = $this->createAdminUser();

        $file = UploadedFile::fake()->create('track.mp3', 100, 'audio/mpeg');
        $path = $file->store('track_media', 'public');

        $response = $this->actingAs($user)->post('/api/v1/tracks', [
            'name' => 'My Song',
            'duration' => 123000,
            'artists' => ['CURRENT_USER'],
            'src' => 'storage/' . $path,
            'file' => $file,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('track.name', 'My Song');

        $this->assertDatabaseHas('tracks', [
            'name' => 'My Song',
            'src' => 'storage/' . $path,
        ]);
    }

    public function test_can_show_full_track_data(): void
    {
        Storage::fake('public');
        $user = $this->createAdminUser();

        $file = UploadedFile::fake()->create('track.mp3', 100, 'audio/mpeg');
        $path = $file->store('track_media', 'public');
        $track = $this->actingAs($user)->post('/api/v1/tracks', [
            'name' => 'Show Track',
            'duration' => 111000,
            'artists' => ['CURRENT_USER'],
            'src' => 'storage/' . $path,
            'file' => $file,
        ])->json('track');

        $response = $this->actingAs($user)->get("/api/v1/tracks/{$track['id']}");
        $response->assertStatus(200)
            ->assertJsonPath('track.id', $track['id'])
            ->assertJsonPath('track.name', 'Show Track')
            ->assertJsonPath('track.src', 'storage/' . $path);
    }

    public function test_can_update_track_attributes(): void
    {
        Storage::fake('public');
        $user = $this->createAdminUser();

        $file = UploadedFile::fake()->create('track.mp3', 100, 'audio/mpeg');
        $path = $file->store('track_media', 'public');
        $track = $this->actingAs($user)->post('/api/v1/tracks', [
            'name' => 'Old Name',
            'duration' => 1000,
            'artists' => ['CURRENT_USER'],
            'src' => 'storage/' . $path,
            'file' => $file,
        ])->json('track');

        $response = $this->actingAs($user)->put("/api/v1/tracks/{$track['id']}", [
            'name' => 'New Name',
            'duration' => 2000,
            'artists' => ['CURRENT_USER'],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('track.name', 'New Name');

        $this->assertDatabaseHas('tracks', [
            'id' => $track['id'],
            'name' => 'New Name',
            'duration' => 2000,
        ]);
    }

    public function test_can_delete_tracks(): void
    {
        Storage::fake('public');
        $user = $this->createAdminUser();

        $file1 = UploadedFile::fake()->create('song1.mp3', 100, 'audio/mpeg');
        $path1 = $file1->store('track_media', 'public');
        $track1 = $this->actingAs($user)->post('/api/v1/tracks', [
            'name' => 'Track1',
            'duration' => 1000,
            'artists' => ['CURRENT_USER'],
            'src' => 'storage/' . $path1,
            'file' => $file1,
        ])->json('track');

        $file2 = UploadedFile::fake()->create('song2.mp3', 100, 'audio/mpeg');
        $path2 = $file2->store('track_media', 'public');
        $track2 = $this->actingAs($user)->post('/api/v1/tracks', [
            'name' => 'Track2',
            'duration' => 2000,
            'artists' => ['CURRENT_USER'],
            'src' => 'storage/' . $path2,
            'file' => $file2,
        ])->json('track');

        $ids = $track1['id'] . ',' . $track2['id'];
        $response = $this->actingAs($user)->delete("/api/v1/tracks/$ids");
        $response->assertStatus(200);

        $this->assertDatabaseMissing('tracks', ['id' => $track1['id']]);
        $this->assertDatabaseMissing('tracks', ['id' => $track2['id']]);
    }

    public function test_extract_metadata_from_track_file_returns_parsed_tags(): void
    {
        Storage::fake('public');
        $user = $this->createAdminUser();

        $fixture = base_path('samples/tracks/1.mp3');
        $uploaded = new UploadedFile($fixture, '1.mp3', 'audio/mpeg', null, true);

        $uploadResponse = $this->actingAs($user)->post('/api/v1/file-entries', [
            'file' => $uploaded,
            'disk' => 'public',
            'diskPrefix' => 'track_media',
        ]);
        $fileEntryId = $uploadResponse->json('fileEntry.id');

        $response = $this->actingAs($user)->postJson("/api/v1/tracks/$fileEntryId/extract-metadata");
        $response->assertStatus(200)
            ->assertJsonStructure(['metadata' => ['title', 'duration']]);
    }
}
