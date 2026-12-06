<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItineraryItem extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['mulai_at' => 'datetime', 'selesai_at' => 'datetime'];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    /** Jam di itinerary ditulis dalam zona waktu trip (mis. WITA), bukan zona waktu aplikasi. */
    public function mulaiLokal(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->getRawOriginal('mulai_at'), $this->trip->zona_waktu);
    }

    public function selesaiLokal(): ?CarbonImmutable
    {
        $raw = $this->getRawOriginal('selesai_at');

        return $raw ? CarbonImmutable::parse($raw, $this->trip->zona_waktu) : null;
    }
}
