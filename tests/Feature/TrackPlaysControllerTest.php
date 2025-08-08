<?php

namespace Tests\Feature;

use App\Models\Track;
use App\Models\User;
use App\Services\Tracks\LogTrackPlay;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TrackPlaysControllerTest extends TestCase
{
    public function test_user_can_log_and_retrieve_track_play(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('username')->nullable();
            $table->string('language')->nullable();
            $table->string('country')->nullable();
            $table->string('timezone')->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('tracks', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->unsignedInteger('owner_id')->nullable();
            $table->timestamps();
        });

        Schema::create('track_plays', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('track_id');
            $table->unsignedInteger('user_id')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        $user = User::factory()->create();
        $track = Track::create(['name' => 'Test Track', 'owner_id' => $user->id]);

        Gate::shouldReceive('authorize')->andReturn(true);
        $this->mock(LogTrackPlay::class, function ($mock) use ($track, $user) {
            $mock->shouldReceive('execute')->once()->andReturn(
                $track->plays()->create(['user_id' => $user->id])
            );
        });

        $response = $this->actingAs($user)
            ->postJson("/api/v1/tracks/plays/{$track->id}/log");
        $response->assertOk();

        $this->assertDatabaseHas('track_plays', [
            'track_id' => $track->id,
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/v1/tracks/plays/{$user->id}");
        $response->assertOk()
            ->assertJsonPath('pagination.data.0.id', $track->id);
    }
}
