<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Track;
use App\Models\User;
use Common\Auth\Permissions\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackCrudTest extends TestCase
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

        $artist = Artist::factory()->create();

        $create = $this->postJson('/api/v1/tracks', [
            'name' => 'My Track',
            'duration' => 100,
            'artists' => [$artist->id],
        ]);
        $create->assertStatus(200);
        $id = $create->json('track.id');

        $this->putJson("/api/v1/tracks/$id", [
            'name' => 'Updated Track',
            'duration' => 100,
            'artists' => [$artist->id],
        ])->assertStatus(200);

        $this->getJson("/api/v1/tracks/$id")->assertStatus(200);

        $this->deleteJson("/api/v1/tracks/$id")->assertStatus(200);
    }
}
