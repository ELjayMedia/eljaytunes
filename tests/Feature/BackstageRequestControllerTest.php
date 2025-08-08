<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\BackstageRequest;
use App\Models\User;
use App\Notifications\BackstageRequestWasHandled;
use Common\Auth\Permissions\Permission;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * @coversNothing
 */
class BackstageRequestControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('permissionables');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('user_role');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('backstage_requests');
        Schema::dropIfExists('artists');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('artists', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->boolean('verified')->default(false);
            $table->timestamps();
        });

        Schema::create('backstage_requests', function (Blueprint $table) {
            $table->increments('id');
            $table->string('type', 20)->index()->default('become-artist');
            $table->string('artist_name')->nullable();
            $table->unsignedInteger('artist_id')->nullable();
            $table->text('data')->nullable();
            $table->unsignedInteger('user_id')->index();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamps();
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
            $table->unique(['permission_id','permissionable_id','permissionable_type'], 'permissionables_unique');
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->boolean('default')->default(false);
            $table->boolean('guests')->default(false);
            $table->boolean('internal')->default(false);
            $table->integer('order')->default(0);
            $table->timestamps();
        });

        Schema::create('user_role', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('user_id');
            $table->integer('role_id');
            $table->timestamp('created_at')->nullable();
            $table->unique(['user_id','role_id']);
        });
    }

    protected function createAdminUser(): User
    {
        $admin = User::create([
            'email' => 'admin@example.com',
            'password' => bcrypt('secret'),
            'email_verified_at' => now(),
        ]);

        $perm = Permission::create([
            'name' => 'backstageRequests.handle',
            'display_name' => 'Handle requests',
            'group' => 'test',
        ]);
        $admin->permissions()->attach($perm->id);

        return $admin;
    }

    protected function createRequestForUser(User $user, Artist $artist): BackstageRequest
    {
        return BackstageRequest::create([
            'type' => 'verify-artist',
            'artist_name' => $artist->name,
            'artist_id' => $artist->id,
            'data' => json_encode([]),
            'user_id' => $user->id,
            'status' => 'pending',
        ]);
    }

    public function test_admin_can_approve_request(): void
    {
        $admin = $this->createAdminUser();
        $requester = User::create([
            'email' => 'foo@example.com',
            'password' => bcrypt('secret'),
            'email_verified_at' => now(),
        ]);
        $artist = Artist::create(['name' => 'Artist']);
        $request = $this->createRequestForUser($requester, $artist);

        Notification::fake();

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/backstage-request/{$request->id}/approve");

        $response->assertOk();
        $this->assertEquals('approved', $response->json('request.status'));
        $this->assertEquals('approved', $request->fresh()->status);
        Notification::assertSentTo($requester, BackstageRequestWasHandled::class);
        $this->assertTrue($artist->fresh()->verified);
    }

    public function test_admin_can_deny_request(): void
    {
        $admin = $this->createAdminUser();
        $requester = User::create([
            'email' => 'bar@example.com',
            'password' => bcrypt('secret'),
            'email_verified_at' => now(),
        ]);
        $artist = Artist::create(['name' => 'Artist2']);
        $request = $this->createRequestForUser($requester, $artist);

        Notification::fake();

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/backstage-request/{$request->id}/deny", ['notes' => 'nope']);

        $response->assertOk();
        $this->assertEquals('denied', $response->json('request.status'));
        $this->assertEquals('denied', $request->fresh()->status);
        Notification::assertSentTo($requester, BackstageRequestWasHandled::class);
    }
}
