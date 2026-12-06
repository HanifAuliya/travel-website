<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Collection;

/** Data yang dipakai bersama oleh semua halaman. */
class Situs
{
    /** @return array<string, string|null> */
    public static function settings(): array
    {
        return Setting::query()->pluck('value', 'key')->all() + [
            'gang_name' => '8 KEPALA, 1 ARAH',
            'gang_tagline' => 'bukan wacana lagi!',
            'hero_desc' => '',
            'hero_quote' => '',
            'footer_quote' => '',
        ];
    }

    /** Jarak darat kira-kira = jarak garis lurus antar titik × 1,3. */
    public static function jarakKm(Collection $stops): float
    {
        $titik = $stops->values();
        $total = 0;
        for ($i = 1; $i < $titik->count(); $i++) {
            $total += self::haversine($titik[$i - 1]->lat, $titik[$i - 1]->lng, $titik[$i]->lat, $titik[$i]->lng);
        }

        return round($total * 1.3);
    }

    private static function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * 6371 * asin(sqrt($h));
    }
}
