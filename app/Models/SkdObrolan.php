<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu pesan chat di room Latihan SKD. */
class SkdObrolan extends Model
{
    protected $table = 'skd_obrolan';

    protected $guarded = [];

    public function pemain(): BelongsTo
    {
        return $this->belongsTo(SkdPemain::class, 'pemain_id');
    }
}
