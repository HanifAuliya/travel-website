<?php

namespace App\Models;

use App\Support\Skd\Karakter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GamePemain extends Model
{
    protected $table = 'game_pemain';

    protected $guarded = [];

    protected $casts = ['keluar' => 'boolean', 'hidup' => 'boolean', 'terlihat_at' => 'datetime'];

    /** Lewat segini detik tanpa detak dari HP-nya, pemain dianggap putus (karakternya boleh diambil alih dari HP lain). */
    public const BATAS_ONLINE = 15;

    public function online(): bool
    {
        return ! $this->keluar && $this->terlihat_at && $this->terlihat_at->gt(now()->subSeconds(self::BATAS_ONLINE));
    }

    public function milik(string $sesi): bool
    {
        return $this->sesi === null || $this->sesi === $sesi;
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(GameRoom::class, 'room_id');
    }

    public function tokoh(): array
    {
        return Karakter::cari($this->karakter);
    }
}
