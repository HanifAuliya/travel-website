<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu pesan obrolan di room game mode online. */
class GameObrolan extends Model
{
    protected $table = 'game_obrolan';

    protected $guarded = [];

    public const BATAS_HURUF = 200;

    public function pemain(): BelongsTo
    {
        return $this->belongsTo(GamePemain::class, 'pemain_id');
    }
}
