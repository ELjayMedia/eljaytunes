<?php

namespace App\Models;

use Common\Core\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveStream extends BaseModel
{
    use HasFactory;

    const MODEL_TYPE = 'livestream';

    protected $table = 'live_streams';
    protected $guarded = ['id'];

    protected $casts = [
        'id' => 'integer',
        'artist_id' => 'integer',
        'is_active' => 'boolean',
    ];

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    public static function filterableFields(): array
    {
        return ['id'];
    }

    public function toNormalizedArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'artist_id' => $this->artist_id,
            'stream_url' => $this->stream_url,
            'model_type' => self::MODEL_TYPE,
        ];
    }

    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
        ];
    }

    public static function getModelTypeAttribute(): string
    {
        return self::MODEL_TYPE;
    }
}
