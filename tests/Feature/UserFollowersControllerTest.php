<?php

namespace Tests\Feature;

use App\Models\User;
use Common\Auth\Middleware\VerifyApiAccessMiddleware;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * @coversNothing
 */
class UserFollowersControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        app('router')->aliasMiddleware('verifyApiAccess', VerifyApiAccessMiddleware::class);
        $this->withoutMiddleware(VerifyApiAccessMiddleware::class);

        Schema::dropIfExists('permissionables');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('user_role');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('follows');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('username')->nullable();
            $table->string('image')->nullable();
            $table->string('language')->nullable();
            $table->string('country')->nullable();
            $table->string('timezone')->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('follows', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('follower_id');
            $table->unsignedInteger('followed_id');
            $table->timestamps();
            $table->unique(['follower_id', 'followed_id']);
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->unique();
            $table->string('display_name')->nullable();
            $table->string('group')->nullable();
            $table->text('restrictions')->nullable();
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
                'permissionable_unique'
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
    }

    public function test_user_can_follow_and_unfollow_another_user(): void
    {
        $userA = User::create([
            'email' => 'a@example.com',
            'password' => bcrypt('secret'),
            'email_verified_at' => now(),
        ]);
        $userB = User::create([
            'email' => 'b@example.com',
            'password' => bcrypt('secret'),
            'email_verified_at' => now(),
        ]);

        $this->actingAs($userA)
            ->postJson("/api/v1/users/{$userB->id}/follow")
            ->assertOk();

        $this->assertDatabaseHas('follows', [
            'follower_id' => $userA->id,
            'followed_id' => $userB->id,
        ]);

        $this->actingAs($userA)
            ->getJson("/api/v1/users/{$userA->id}/followed-users")
            ->assertOk()
            ->assertJsonPath('pagination.data.0.id', $userB->id);

        $this->actingAs($userB)
            ->getJson("/api/v1/users/{$userB->id}/followers")
            ->assertOk()
            ->assertJsonPath('pagination.data.0.id', $userA->id);

        $this->actingAs($userA)
            ->postJson("/api/v1/users/{$userB->id}/unfollow")
            ->assertOk();

        $this->assertDatabaseMissing('follows', [
            'follower_id' => $userA->id,
            'followed_id' => $userB->id,
        ]);

        $this->actingAs($userA)
            ->getJson("/api/v1/users/{$userA->id}/followed-users")
            ->assertOk()
            ->assertJsonCount(0, 'pagination.data');

        $this->actingAs($userB)
            ->getJson("/api/v1/users/{$userB->id}/followers")
            ->assertOk()
            ->assertJsonCount(0, 'pagination.data');
    }
}
