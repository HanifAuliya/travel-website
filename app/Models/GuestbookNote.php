<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuestbookNote extends Model
{
    protected $guarded = [];

    public const COLORS = ['bg-white', 'bg-mustard-300/75', 'bg-sunset-400/20', 'bg-sage-500/20'];
}
