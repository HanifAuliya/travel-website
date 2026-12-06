<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu "Momen Receh": kejadian konyol selama trip (tabel lama: timeline_entries). */
class TimelineEntry extends Model
{
    protected $guarded = [];

    /** Tersangka utama momen ini (opsional). */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
