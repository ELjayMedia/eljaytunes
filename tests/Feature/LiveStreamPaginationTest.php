<?php

namespace Tests\Feature;

use App\Models\LiveStream;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LiveStreamPaginationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('artists', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('image_small')->nullable();
            $table->integer('plays')->default(0);
            $table->integer('views')->default(0);
            $table->boolean('verified')->default(false);
            $table->timestamps();
        });

        Schema::create('live_streams', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->unsignedBigInteger('artist_id');
            $table->string('stream_url');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('username');
            $table->string('language');
            $table->string('country');
            $table->string('timezone');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('remember_token')->nullable();
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_index_returns_paginated_results(): void
    {
        Sanctum::actingAs(User::factory()->create());

        LiveStream::factory()->count(3)->create();

        $response = $this->getJson('/api/v1/livestreams?perPage=2');

        $response->assertOk();
        $response->assertJsonStructure([
            'pagination' => [
                'data',
                'current_page',
                'per_page',
            ],
        ]);
        $this->assertCount(2, $response->json('pagination.data'));
    }
}

