<?php

namespace Database\Factories;

use App\Models\Artist;
use App\Models\LiveStream;
use Illuminate\Database\Eloquent\Factories\Factory;

class LiveStreamFactory extends Factory
{
    protected $model = LiveStream::class;

    public function definition(): array
    {
        return [
            'title' => $this->faker->sentence,
            'artist_id' => Artist::factory(),
            'stream_url' => $this->faker->url,
            'is_active' => true,
        ];
    }
}
