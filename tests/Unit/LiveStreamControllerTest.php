<?php

namespace Tests\Unit;

use App\Http\Controllers\LiveStreamController;
use App\Models\LiveStream;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class LiveStreamControllerTest extends TestCase
{
    public function test_store_creates_livestream(): void
    {
        $liveStream = Mockery::mock(LiveStream::class);
        $request = Request::create('/','POST',[
            'title' => 'Show',
            'artist_id' => 1,
            'stream_url' => 'http://example.com',
        ]);

        $liveStream->shouldReceive('create')->once()->andReturn(new LiveStream());

        $controller = new LiveStreamController($liveStream, $request);
        $response = $controller->store();

        $this->assertEquals(200, $response->status());
    }
}
