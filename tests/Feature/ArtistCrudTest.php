<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\User;
use Common\Auth\Permissions\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArtistCrudTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): User
    {
        $user = User::factory()->create();
        $permission = Permission::firstOrCreate(['name' => 'admin']);
        $user->permissions()->attach($permission->id);
        return $user;
    }

    public function test_crud_flow(): void
    {
        $user = $this->createAdminUser();
        $this->actingAs($user);

        $create = $this->postJson('/api/v1/artists', ['name' => 'Test Artist']);
        $create->assertStatus(200);
        $id = $create->json('artist.id');

        $this->putJson("/api/v1/artists/$id", ['name' => 'Updated Artist'])
            ->assertStatus(200);

        $this->getJson("/api/v1/artists/$id")->assertStatus(200);

        $this->deleteJson("/api/v1/artists/$id")->assertStatus(200);
    }
}
