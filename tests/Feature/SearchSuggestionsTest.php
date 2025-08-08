<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Artist;
use App\Models\User;
use Common\Auth\Permissions\Permission;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** @coversNothing */
class SearchSuggestionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('permissionables');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('user_role');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('artist_album');
        Schema::dropIfExists('albums');
        Schema::dropIfExists('artists');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('permissionables', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('permission_id')->index();
            $table->integer('permissionable_id')->index();
            $table->string('permissionable_type');
            $table->text('restrictions')->nullable();
            $table->unique(
                ['permission_id', 'permissionable_id', 'permissionable_type'],
                'permissionable_unique',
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

        Schema::create('artists', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('image_small')->nullable();
            $table->timestamps();
        });

        Schema::create('albums', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('image')->nullable();
            $table->timestamps();
        });

        Schema::create('artist_album', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('artist_id')->index();
            $table->integer('album_id')->index();
            $table->boolean('primary')->default(false);
            $table->unique(['artist_id', 'album_id']);
        });
    }

    protected function createUserWithPermissions(): User
    {
        $user = User::create(['email' => 'test@example.com', 'password' => 'secret']);
        $view = Permission::create(['name' => 'music.view']);
        $update = Permission::create(['name' => 'music.update']);
        $user->permissions()->attach([$view->id, $update->id]);
        return $user;
    }

    public function test_can_get_artist_search_suggestions(): void
    {
        $user = $this->createUserWithPermissions();
        $artist1 = Artist::create(['name' => 'Alpha Artist']);
        $artist2 = Artist::create(['name' => 'Alfred Artist']);
        $artist3 = Artist::create(['name' => 'Beta Artist']);

        $response = $this->actingAs($user)->get('/api/v1/search/suggestions/artist?query=Al&limit=2&excludeSelf=1');

        $response->assertStatus(200)->assertJsonCount(2, 'results');
        $this->assertEqualsCanonicalizing(
            [$artist1->id, $artist2->id],
            array_column($response->json('results'), 'id')
        );
        $this->assertFalse(in_array($artist3->id, array_column($response->json('results'), 'id')));
    }

    public function test_can_get_album_search_suggestions(): void
    {
        $user = $this->createUserWithPermissions();
        $artist = Artist::create(['name' => 'Main Artist']);
        $album1 = Album::create(['name' => 'Alpha Album']);
        $album2 = Album::create(['name' => 'Alfred Album']);
        $album3 = Album::create(['name' => 'Beta Album']);
        $artist->albums()->attach([$album1->id, $album2->id, $album3->id]);

        $response = $this->actingAs($user)->get('/api/v1/search/suggestions/album?query=Al&limit=2');

        $response->assertStatus(200)->assertJsonCount(2, 'results');
        $this->assertEqualsCanonicalizing(
            [$album1->id, $album2->id],
            array_column($response->json('results'), 'id')
        );
        $this->assertFalse(in_array($album3->id, array_column($response->json('results'), 'id')));
    }

    public function test_can_show_artist_search_suggestion_details(): void
    {
        $user = $this->createUserWithPermissions();
        $artist = Artist::create(['name' => 'Detail Artist']);

        $response = $this->actingAs($user)->get("/api/v1/search/suggestions/artist/{$artist->id}");

        $response
            ->assertStatus(200)
            ->assertJsonPath('model.id', $artist->id)
            ->assertJsonPath('model.name', 'Detail Artist')
            ->assertJsonPath('model.model_type', Artist::MODEL_TYPE);
    }
}

