<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * TUNES-27: a listener who signed up through an artist's referral link.
 */
class ArtistReferral extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'artist_id' => 'integer',
        'user_id' => 'integer',
    ];

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
