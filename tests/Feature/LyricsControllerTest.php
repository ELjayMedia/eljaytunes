<?php

namespace Tests\Feature;

use App\Models\Lyric;
use App\Models\Track;
use App\Models\User;
use Common\Auth\Permissions\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LyricsControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function createAdminUser(): User
    {
        $user = User::factory()->create();
        $permission = Permission::create(['name' => 'admin']);
        $user->permissions()->attach($permission);
        return $user;
    }

    public function test_can_create_and_get_lyric(): void
    {
        $user = $this->createAdminUser();
        $track = Track::factory()->create();

        $response = $this->actingAs($user)->post('/api/v1/lyrics', [
            'text' => "Line one\nLine two",
            'track_id' => $track->id,
        ]);

        $response->assertStatus(200)->assertJsonPath('lyric.track_id', $track->id);

        $response = $this->actingAs($user)->get("/api/v1/tracks/{$track->id}/lyrics");
        $response->assertStatus(200)
            ->assertJsonPath('lines.0.text', 'Line one')
            ->assertJsonPath('lines.1.text', 'Line two');
    }

    public function test_can_update_lyric(): void
    {
        $user = $this->createAdminUser();
        $track = Track::factory()->create();
        $lyric = Lyric::create(['text' => 'Old text', 'track_id' => $track->id]);

        $response = $this->actingAs($user)->put("/api/v1/lyrics/{$lyric->id}", [
            'text' => 'New text',
            'track_id' => $track->id,
        ]);

        $response->assertStatus(200)->assertJsonPath('lyric.text', 'New text');
        $this->assertDatabaseHas('lyrics', [
            'id' => $lyric->id,
            'text' => 'New text',
        ]);
    }

    public function test_can_delete_lyrics(): void
    {
        $user = $this->createAdminUser();
        $track = Track::factory()->create();
        $lyric1 = Lyric::create(['text' => 'Lyric one', 'track_id' => $track->id]);
        $lyric2 = Lyric::create(['text' => 'Lyric two', 'track_id' => $track->id]);

        $ids = $lyric1->id . ',' . $lyric2->id;
        $response = $this->actingAs($user)->delete("/api/v1/lyrics/$ids");
        $response->assertStatus(200);

        $this->assertDatabaseMissing('lyrics', ['id' => $lyric1->id]);
        $this->assertDatabaseMissing('lyrics', ['id' => $lyric2->id]);
    }

    public function test_unauthorized_user_cannot_manage_lyrics(): void
    {
        $user = User::factory()->create();
        $track = Track::factory()->create();
        $lyric = Lyric::create(['text' => 'Old text', 'track_id' => $track->id]);

        $this->actingAs($user)->post('/api/v1/lyrics', [
            'text' => 'Test',
            'track_id' => $track->id,
        ])->assertStatus(403);

        $this->actingAs($user)->get("/api/v1/tracks/{$track->id}/lyrics")
            ->assertStatus(403);

        $this->actingAs($user)->put("/api/v1/lyrics/{$lyric->id}", [
            'text' => 'New text',
            'track_id' => $track->id,
        ])->assertStatus(403);

        $this->actingAs($user)->delete("/api/v1/lyrics/{$lyric->id}")
            ->assertStatus(403);
    }
}
