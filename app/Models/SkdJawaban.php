<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkdJawaban extends Model
{
    protected $table = 'skd_jawaban';

    protected $guarded = [];

    public function soal(): BelongsTo
    {
        return $this->belongsTo(SkdSoal::class, 'soal_id');
    }

    public function pemain(): BelongsTo
    {
        return $this->belongsTo(SkdPemain::class, 'pemain_id');
    }
}
