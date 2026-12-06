<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Setoran extends Model
{
    protected $table = 'setoran';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['jumlah' => 'integer', 'disetor_at' => 'date'];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** Nama penyetor; kosong berarti saldo awal kas. */
    public function penyetor(): string
    {
        return $this->member?->name ?? 'Saldo awal';
    }
}
