<?php

namespace App\Http\Controllers;

use App\Models\LiveStream;
use Common\Core\BaseController;
use Illuminate\Http\Request;

class LiveStreamController extends BaseController
{
    public function __construct(protected LiveStream $liveStream, protected Request $request)
    {
    }

    public function index()
    {
        $pagination = $this->liveStream
            ->where('is_active', true)
            ->with('artist')
            ->paginate($this->request->integer('perPage', 15));

        return $this->success(['pagination' => $pagination]);
    }

    public function store()
    {
        $this->validate($this->request, [
            'title' => 'required|string',
            'artist_id' => 'required|exists:artists,id',
            'stream_url' => 'required|string',
            'is_active' => 'boolean',
        ]);

        $liveStream = $this->liveStream->create([
            'title' => $this->request->get('title'),
            'artist_id' => $this->request->get('artist_id'),
            'stream_url' => $this->request->get('stream_url'),
            'is_active' => $this->request->get('is_active', true),
        ]);

        return $this->success(['livestream' => $liveStream]);
    }
}

