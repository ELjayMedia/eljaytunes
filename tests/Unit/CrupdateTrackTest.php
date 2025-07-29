<?php

namespace Tests\Unit;

use App\Services\Tracks\CrupdateTrack;
use App\Models\Track;
use Common\Tags\Tag;
use App\Models\Genre;
use Mockery;
use Tests\TestCase;

class CrupdateTrackTest extends TestCase
{
    public function test_execute_returns_track_instance(): void
    {
        $track = Mockery::mock(Track::class);
        $tag = Mockery::mock(Tag::class);
        $genre = Mockery::mock(Genre::class);

        $relation = Mockery::mock();
        $relation->shouldReceive('sync')->andReturnNull();

        $track->shouldReceive('newInstance')->andReturn($track);
        $track->shouldReceive('fill')->andReturn($track);
        $track->shouldReceive('save')->andReturnTrue();
        $track->shouldReceive('tags')->andReturn($relation);
        $track->shouldReceive('genres')->andReturn($relation);
        $track->shouldReceive('artists')->andReturn($relation);

        $tag->shouldReceive('insertOrRetrieve')->andReturn(collect());
        $genre->shouldReceive('insertOrRetrieve')->andReturn(collect());

        $service = new CrupdateTrack($track, $tag, $genre);
        $result = $service->execute(['name' => 'Example', 'duration' => 1]);

        $this->assertInstanceOf(Track::class, $result);
    }
}
