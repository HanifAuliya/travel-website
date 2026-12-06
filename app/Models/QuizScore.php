<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class QuizScore extends Model
{
    protected $guarded = [];

    /** Urutan papan skor: skor tertinggi, lalu yang paling cepat. */
    public function scopePeringkat(Builder $query): void
    {
        $query->orderByDesc('skor')->orderBy('durasi_detik')->orderBy('id');
    }
}
