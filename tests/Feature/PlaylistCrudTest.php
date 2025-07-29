<?php

namespace Tests\Feature;

use App\Models\Playlist;
use App\Models\User;
use Common\Auth\Permissions\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlaylistCrudTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $perm = Permission::firstOrCreate(['name' => 'admin']);
        $user->permissions()->attach($perm->id);
        return $user;
    }

    public function test_crud_flow(): void
    {
        $user = $this->admin();
        $this->actingAs($user);

        $create = $this->postJson('/api/v1/playlists', ['name' => 'My Playlist']);
        $create->assertStatus(200);
        $id = $create->json('playlist.id');

        $this->putJson("/api/v1/playlists/$id", ['name' => 'Updated Playlist'])
            ->assertStatus(200);

        $this->getJson("/api/v1/playlists/$id")->assertStatus(200);

        $this->deleteJson("/api/v1/playlists/$id")->assertStatus(200);
    }
}
