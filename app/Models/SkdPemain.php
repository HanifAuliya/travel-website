<?php

namespace App\Models;

use App\Support\Skd\Karakter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class SkdPemain extends Model
{
    protected $table = 'skd_pemain';

    protected $guarded = [];

    protected $casts = ['keluar' => 'boolean', 'terlihat_at' => 'datetime'];

    /** Lewat segini detik tanpa detak dari HP-nya, pemain dianggap putus dan karakternya boleh dipakai masuk lagi. */
    public const BATAS_ONLINE = 15;

    /** Masih di room & HP-nya masih nyambung (polling jalan). */
    public function online(): bool
    {
        return ! $this->keluar && $this->terlihat_at && $this->terlihat_at->gt(now()->subSeconds(self::BATAS_ONLINE));
    }

    /** Penanda browser ini (disimpan di sesi; tetap sama walau ID sesi di-regenerate). */
    public static function tokenSesi(): string
    {
        if (! session()->has('skd.token')) {
            session(['skd.token' => Str::random(32)]);
        }

        return session('skd.token');
    }

    /** Dipakai oleh sesi browser ini? */
    public function milik(string $sesi): bool
    {
        return $this->sesi === null || $this->sesi === $sesi;
    }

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
