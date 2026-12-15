<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Bank kata game: pasangan kata Penyusup (kata + kata_lain), kata Tebak Gaya, pertanyaan Truth & tantangan Dare. */
class GameKata extends Model
{
    protected $table = 'game_kata';

    protected $guarded = [];

    protected $casts = ['aktif' => 'boolean'];

    public const JENIS = [
        'penyusup' => 'Penyusup (pasangan kata)',
        'gaya' => 'Tebak Gaya',
        'truth' => 'Truth or Dare: Truth (pertanyaan)',
        'dare' => 'Truth or Dare: Dare (tantangan)',
    ];
}
