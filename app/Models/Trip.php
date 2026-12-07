<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Trip extends Model
{
    protected $guarded = [];

    /** Kendaraan utama trip: [ikon Lucide, emoji, label]. Dipakai di boarding pass dan teaser. */
    public const KENDARAAN = [
        'pesawat' => ['plane', '✈️', 'Pesawat'],
        'mobil' => ['car', '🚗', 'Mobil (road trip)'],
        'kapal' => ['ship', '⛴️', 'Kapal'],
        'kereta' => ['train-front', '🚆', 'Kereta'],
        'bus' => ['bus', '🚌', 'Bus'],
    ];

    public function ikonKendaraan(): string
    {
        return (self::KENDARAAN[$this->kendaraan] ?? self::KENDARAAN['pesawat'])[0];
    }

    public function emojiKendaraan(): string
    {
        return (self::KENDARAAN[$this->kendaraan] ?? self::KENDARAAN['pesawat'])[1];
    }

    protected function casts(): array
    {
        return ['berangkat_at' => 'datetime', 'pulang_at' => 'datetime', 'hitung_dari' => 'datetime', 'is_next' => 'boolean'];
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class)->orderBy('urutan');
    }

    /** Rencana tujuan yang akan dikunjungi di trip ini. */
    public function stops(): HasMany
    {
        return $this->hasMany(Stop::class)->orderBy('urutan');
    }

    public function itinerary(): HasMany
    {
        return $this->hasMany(ItineraryItem::class)->orderBy('mulai_at');
    }

    public function polls(): HasMany
    {
        return $this->hasMany(Poll::class)->orderBy('urutan')->orderBy('id');
    }

    /** Setoran kas anggota untuk trip ini. */
    public function setoran(): HasMany
    {
        return $this->hasMany(Setoran::class);
    }

    /** Struk estimasi biaya trip ini. */
    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class)->latestOfMany();
    }

    /** Singkatan zona waktu Indonesia untuk ditampilkan (WIB/WITA/WIT). */
    public function labelZona(): string
    {
        return ['Asia/Jakarta' => 'WIB', 'Asia/Pontianak' => 'WIB', 'Asia/Makassar' => 'WITA', 'Asia/Jayapura' => 'WIT'][$this->zona_waktu] ?? $this->zona_waktu;
    }

    public static function next(): ?self
    {
        return static::query()->where('is_next', true)->latest('berangkat_at')->first();
    }
}
