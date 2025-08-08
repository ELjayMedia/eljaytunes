<?php

namespace Tests\Feature;

use App\Models\LiveStream;
use App\Models\Artist;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * @covers \App\Http\Controllers\LiveStreamController
 */
class LiveStreamControllerTest extends TestCase
{
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('live_streams');
        Schema::dropIfExists('artists');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('username', 100)->nullable();
            $table->string('language', 6)->nullable();
            $table->string('country', 40)->nullable();
            $table->string('timezone', 30)->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('artists', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('image_small')->nullable();
            $table->integer('plays')->default(0);
            $table->integer('views')->default(0);
            $table->boolean('verified')->default(false);
            $table->timestamps();
        });

        Schema::create('live_streams', function (Blueprint $table) {
            $table->increments('id');
            $table->string('title');
            $table->unsignedInteger('artist_id');
            $table->string('stream_url');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        $this->user = User::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'username' => 'johndoe',
            'language' => 'en',
            'country' => 'US',
            'timezone' => 'UTC',
            'email' => 'john@example.com',
            'email_verified_at' => now(),
            'password' => 'secret',
        ]);
    }

    public function test_guest_cannot_access_livestreams(): void
    {
        $response = $this->getJson('/api/v1/livestreams');

        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_view_livestreams(): void
    {
        $artist = Artist::create([
            'name' => 'Artist',
            'image_small' => null,
            'plays' => 0,
            'views' => 0,
            'verified' => true,
        ]);
        LiveStream::create([
            'title' => 'Test Stream',
            'artist_id' => $artist->id,
            'stream_url' => 'https://example.com/stream',
            'is_active' => true,
        ]);

        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/v1/livestreams');

        $response->assertOk()
            ->assertJsonFragment(['title' => 'Test Stream']);
    }

    public function test_can_create_livestream(): void
    {
        Sanctum::actingAs($this->user);
        $artist = Artist::create([
            'name' => 'Another Artist',
            'image_small' => null,
            'plays' => 0,
            'views' => 0,
            'verified' => true,
        ]);

        $payload = [
            'title' => 'New Stream',
            'artist_id' => $artist->id,
            'stream_url' => 'https://example.com/live',
            'is_active' => true,
        ];

        $response = $this->postJson('/api/v1/livestreams', $payload);

        $response->assertOk()
            ->assertJsonPath('livestream.title', 'New Stream');

        $this->assertDatabaseHas('live_streams', [
            'title' => 'New Stream',
            'artist_id' => $artist->id,
        ]);
    }
}
