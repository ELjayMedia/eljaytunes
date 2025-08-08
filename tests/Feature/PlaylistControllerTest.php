<?php

namespace Tests\Feature;

use App\Models\Playlist;
use App\Models\User;
use Common\Auth\Permissions\Permission;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * @coversNothing
 */
class PlaylistControllerTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropIfExists('permissionables');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('playlist_user');
        Schema::dropIfExists('playlist_track');
        Schema::dropIfExists('playlists');
        Schema::dropIfExists('tracks');
        Schema::dropIfExists('user_role');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('username', 100)->nullable();
            $table->string('image')->nullable();
            $table->string('language', 6)->nullable();
            $table->string('country', 40)->nullable();
            $table->string('timezone', 30)->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('playlists', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->boolean('public')->default(0);
            $table->string('image')->nullable();
            $table->string('description')->nullable();
            $table->bigInteger('owner_id')->unsigned()->nullable()->index();
            $table->boolean('collaborative')->default(0);
            $table->timestamps();
        });
        Schema::create('playlist_user', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('playlist_id')->unsigned();
            $table->integer('user_id')->unsigned();
            $table->boolean('editor')->default(1)->index();
            $table->unique(['playlist_id', 'user_id']);
        });
        Schema::create('permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 30)->unique();
            $table->string('display_name');
            $table->text('description')->nullable();
            $table->string('group', 30);
            $table->text('restrictions')->nullable();
            $table->timestamps();
        });
        Schema::create('permissionables', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('permission_id')->index();
            $table->integer('permissionable_id')->index();
            $table->string('permissionable_type', 40)->index();
            $table->text('restrictions')->nullable();
            $table->unique(
                ['permission_id', 'permissionable_id', 'permissionable_type'],
                'permissionables_unique'
            );
        });
        Schema::create('roles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->boolean('default')->default(0);
            $table->boolean('guests')->default(0);
            $table->boolean('internal')->default(0);
            $table->integer('order')->default(0);
            $table->timestamps();
        });
        Schema::create('user_role', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('user_id');
            $table->integer('role_id');
            $table->timestamp('created_at')->nullable();
            $table->unique(['user_id', 'role_id']);
        });

        Schema::create('tracks', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->timestamps();
        });
        Schema::create('playlist_track', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('playlist_id');
            $table->integer('track_id');
        });
    }

    protected function createUserWithPermissions(): User
    {
        $user = User::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'username' => uniqid('user', true),
            'language' => 'en',
            'country' => 'US',
            'timezone' => 'UTC',
            'email' => uniqid().'@example.com',
            'email_verified_at' => now(),
            'password' => 'secret',
            'remember_token' => null,
        ]);
        foreach (['playlists.view', 'playlists.create'] as $permName) {
            $perm = Permission::create([
                'name' => $permName,
                'display_name' => $permName,
                'group' => 'test',
            ]);
            $user->permissions()->attach($perm->id);
        }
        return $user;
    }

    public function test_index_paginates_playlists(): void
    {
        $user = $this->createUserWithPermissions();
        $this->actingAs($user, 'sanctum');

        Playlist::unguard();
        for ($i = 1; $i <= 20; $i++) {
            $user->playlists()->create([
                'name' => "Playlist $i",
                'public' => true,
            ], ['editor' => true]);
        }

        $response = $this->getJson('/api/v1/playlists');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'pagination' => ['data', 'next_page']
            ]);
        $this->assertCount(15, $response->json('pagination.data'));
        $this->assertEquals(2, $response->json('pagination.next_page'));
    }

    public function test_store_creates_playlist_for_user(): void
    {
        $user = $this->createUserWithPermissions();
        $this->actingAs($user, 'sanctum');

        $data = [
            'name' => 'My Playlist',
            'description' => 'This is a sample playlist description.',
            'public' => true,
        ];

        $response = $this->postJson('/api/v1/playlists', $data);

        $response->assertStatus(200);
        $playlistId = $response->json('playlist.id');
        $this->assertDatabaseHas('playlists', [
            'id' => $playlistId,
            'owner_id' => $user->id,
            'name' => $data['name'],
        ]);
        $this->assertDatabaseHas('playlist_user', [
            'playlist_id' => $playlistId,
            'user_id' => $user->id,
        ]);
    }

    public function test_update_updates_name_and_description(): void
    {
        $user = $this->createUserWithPermissions();
        $this->actingAs($user, 'sanctum');

        Playlist::unguard();
        $playlist = $user->playlists()->create([
            'name' => 'Old Name',
            'description' => 'Old playlist description lorem ipsum.',
            'public' => true,
        ], ['editor' => true]);

        $update = [
            'name' => 'New Name',
            'description' => 'New playlist description lorem ipsum dolor.',
        ];

        $response = $this->putJson("/api/v1/playlists/{$playlist->id}", $update);

        $response->assertStatus(200);
        $this->assertDatabaseHas('playlists', [
            'id' => $playlist->id,
            'name' => $update['name'],
            'description' => $update['description'],
        ]);
    }

    public function test_follow_and_unfollow_playlist_modifies_pivot(): void
    {
        $user = $this->createUserWithPermissions();
        $this->actingAs($user, 'sanctum');

        $other = User::create([
            'first_name' => 'Other',
            'last_name' => 'User',
            'username' => uniqid('other', true),
            'language' => 'en',
            'country' => 'US',
            'timezone' => 'UTC',
            'email' => uniqid().'@example.com',
            'email_verified_at' => now(),
            'password' => 'secret',
            'remember_token' => null,
        ]);
        Playlist::unguard();
        $playlist = $other->playlists()->create([
            'name' => 'Public Playlist',
            'public' => true,
        ], ['editor' => true]);

        $follow = $this->postJson("/api/v1/playlists/{$playlist->id}/follow");
        $follow->assertStatus(200);
        $this->assertDatabaseHas('playlist_user', [
            'playlist_id' => $playlist->id,
            'user_id' => $user->id,
        ]);

        $unfollow = $this->postJson("/api/v1/playlists/{$playlist->id}/unfollow");
        $unfollow->assertStatus(200);
        $this->assertDatabaseMissing('playlist_user', [
            'playlist_id' => $playlist->id,
            'user_id' => $user->id,
        ]);
    }
}
