<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\User;
use Common\Auth\Permissions\Permission;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * @coversNothing
 */
class ChannelControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('permissionables');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('user_role');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('channelables');
        Schema::dropIfExists('channels');
        Schema::dropIfExists('tracks');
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

        Schema::create('permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 30)->unique();
            $table->string('display_name');
            $table->string('group', 30);
            $table->timestamps();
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

        Schema::create('tracks', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->timestamps();
        });

        Schema::create('channels', function (Blueprint $table) {
            $table->increments('id');
            $table->string('slug', 50)->unique()->nullable();
            $table->string('name');
            $table->boolean('internal')->default(false);
            $table->text('description')->nullable();
            $table->string('type', 10)->default('channel');
            $table->boolean('public')->default(true);
            $table->integer('user_id')->unsigned()->nullable();
            $table->longText('config')->nullable();
            $table->timestamps();
        });

        Schema::create('channelables', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('channel_id')->unsigned()->index();
            $table->string('channelable_type', 20)->index();
            $table->integer('channelable_id')->unsigned()->index();
            $table->integer('order')->unsigned()->default(0)->index();
            $table->timestamp('created_at')->nullable();
            $table->unique(
                ['channelable_type', 'channelable_id', 'channel_id'],
                'channelables_unique'
            );
        });
    }

    protected function createUserWithPermissions(array $permissions = []): User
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
        foreach ($permissions as $permName) {
            $perm = Permission::create([
                'name' => $permName,
                'display_name' => $permName,
                'group' => 'test',
            ]);
            $user->permissions()->attach($perm->id);
        }
        return $user;
    }

    public function test_store_creates_channel(): void
    {
        $user = $this->createUserWithPermissions(['channels.create']);
        $response = $this->actingAs($user)->postJson('/api/v1/channel', [
            'name' => 'My Channel',
            'config' => [],
        ]);
        $response->assertStatus(200)->assertJsonPath('channel.name', 'My Channel');
        $this->assertDatabaseHas('channels', ['name' => 'My Channel']);
    }

    public function test_store_requires_permission(): void
    {
        $user = User::create([
            'first_name' => 'Jane',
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
        $response = $this->actingAs($user)->postJson('/api/v1/channel', [
            'name' => 'Unauthorized Channel',
            'config' => [],
        ]);
        $response->assertStatus(403);
    }

    public function test_add_and_remove_content(): void
    {
        $user = $this->createUserWithPermissions(['channels.update']);
        $channel = Channel::create([
            'name' => 'Content Channel',
            'slug' => Str::slug('content-channel') . uniqid(),
            'user_id' => $user->id,
            'config' => [],
        ]);
        $trackId = DB::table('tracks')->insertGetId([
            'name' => 'Track 1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->postJson("/api/v1/channel/{$channel->slug}/add", [
            'itemId' => $trackId,
            'itemType' => 'track',
        ]);
        $response->assertStatus(200);
        $this->assertDatabaseHas('channelables', [
            'channel_id' => $channel->id,
            'channelable_id' => $trackId,
            'channelable_type' => 'track',
        ]);

        $response = $this->actingAs($user)->postJson("/api/v1/channel/{$channel->slug}/remove", [
            'itemId' => $trackId,
            'itemType' => 'track',
        ]);
        $response->assertStatus(200);
        $this->assertDatabaseMissing('channelables', [
            'channel_id' => $channel->id,
            'channelable_id' => $trackId,
            'channelable_type' => 'track',
        ]);
    }

    public function test_reorder_content_updates_order_field(): void
    {
        $user = $this->createUserWithPermissions(['channels.update']);
        $channel = Channel::create([
            'name' => 'Reorder Channel',
            'slug' => Str::slug('reorder-channel') . uniqid(),
            'user_id' => $user->id,
            'config' => [],
        ]);
        $track1 = DB::table('tracks')->insertGetId([
            'name' => 'Track 1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $track2 = DB::table('tracks')->insertGetId([
            'name' => 'Track 2',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)->postJson("/api/v1/channel/{$channel->slug}/add", [
            'itemId' => $track1,
            'itemType' => 'track',
        ]);
        $this->actingAs($user)->postJson("/api/v1/channel/{$channel->slug}/add", [
            'itemId' => $track2,
            'itemType' => 'track',
        ]);

        $response = $this->actingAs($user)->postJson("/api/v1/channel/{$channel->id}/reorder-content", [
            'ids' => [$track2, $track1],
            'modelType' => 'track',
        ]);
        $response->assertStatus(200);

        $this->assertDatabaseHas('channelables', [
            'channel_id' => $channel->id,
            'channelable_id' => $track2,
            'order' => 0,
        ]);
        $this->assertDatabaseHas('channelables', [
            'channel_id' => $channel->id,
            'channelable_id' => $track1,
            'order' => 1,
        ]);
    }

    public function test_cannot_reorder_without_permission(): void
    {
        $owner = $this->createUserWithPermissions(['channels.update']);
        $channel = Channel::create([
            'name' => 'Private Channel',
            'slug' => Str::slug('private-channel') . uniqid(),
            'user_id' => $owner->id,
            'config' => [],
        ]);
        $trackId = DB::table('tracks')->insertGetId([
            'name' => 'Track 1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->actingAs($owner)->postJson("/api/v1/channel/{$channel->slug}/add", [
            'itemId' => $trackId,
            'itemType' => 'track',
        ]);

        $otherUser = User::create([
            'first_name' => 'Jack',
            'last_name' => 'Smith',
            'username' => uniqid('user', true),
            'language' => 'en',
            'country' => 'US',
            'timezone' => 'UTC',
            'email' => uniqid().'@example.com',
            'email_verified_at' => now(),
            'password' => 'secret',
            'remember_token' => null,
        ]);
        $response = $this->actingAs($otherUser)->postJson("/api/v1/channel/{$channel->id}/reorder-content", [
            'ids' => [$trackId],
            'modelType' => 'track',
        ]);
        $response->assertStatus(403);
    }
}
