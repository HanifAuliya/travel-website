<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pilihan pemain di satu ronde: voting siang, atau aksi malam (bunuh / jaga / terawang). */
class GameSuara extends Model
{
    protected $table = 'game_suara';

    protected $guarded = [];
}
