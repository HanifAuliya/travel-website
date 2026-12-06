<?php

namespace App\Models;

use App\Support\Skd\Karakter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SkdPemain extends Model
{
    protected $table = 'skd_pemain';

    protected $guarded = [];

    protected $casts = ['keluar' => 'boolean'];

    public function room(): BelongsTo
    {
        return $this->belongsTo(SkdRoom::class, 'room_id');
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(SkdJawaban::class, 'pemain_id');
    }

    public function tokoh(): array
    {
        return Karakter::cari($this->karakter);
    }
}
