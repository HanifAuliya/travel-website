<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu kertas di papan harapan tahun baru. */
class Harapan extends Model
{
    protected $table = 'harapan';

    protected $guarded = [];

    public const MAKS_HURUF = 120;

    /** Paling banyak segini per orang per tahun */
    public const MAKS = 6;
}
