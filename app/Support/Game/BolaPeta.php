<?php

namespace App\Support\Game;

/** Daftar lintasan & arena Bola Gelinding. Bentuknya di resources/js/components/bola-lintasan.js; "cp" (titik simpan) harus sama di sana. */
class BolaPeta
{
    /** wajar = waktu tempuh pemain lumayan (detik), dipakai buat jatah mode Kejar Waktu & batas paling cepat */
    public const PETA = [
        'kamar' => ['nama' => 'Kamar Mainan', 'emoji' => '🧸', 'latar' => '#8CCBF0', 'cp' => 4, 'wajar' => 40],
        'dapur' => ['nama' => 'Dapur Raksasa', 'emoji' => '🍳', 'latar' => '#F4A58A', 'cp' => 4, 'wajar' => 45],
        'pabrik' => ['nama' => 'Pabrik Palu', 'emoji' => '🔨', 'latar' => '#F2C14E', 'cp' => 5, 'wajar' => 50],
        'salju' => ['nama' => 'Lereng Es', 'emoji' => '🏔️', 'latar' => '#BFE6F5', 'cp' => 5, 'wajar' => 50],
        'neon' => ['nama' => 'Kota Neon', 'emoji' => '🌃', 'latar' => '#3A2C7A', 'cp' => 5, 'wajar' => 55],
        'langit' => ['nama' => 'Taman Langit', 'emoji' => '🌌', 'latar' => '#A996E8', 'cp' => 6, 'wajar' => 68],
    ];

    public const ARENA = [
        'piring' => ['nama' => 'Piring Goyang', 'emoji' => '🍽️', 'latar' => '#F7D9A0'],
        'donat' => ['nama' => 'Donat Licin', 'emoji' => '🍩', 'latar' => '#F5A9CB'],
    ];

    public static function untuk(string $mode): array
    {
        return $mode === 'arena' ? self::ARENA : self::PETA;
    }

    public static function satu(string $peta): array
    {
        return self::PETA[$peta] ?? self::ARENA[$peta];
    }

    /** Kejar Waktu: [bekal awal, tambahan tiap titik simpan] dalam detik */
    public static function jatah(string $peta): array
    {
        $p = self::PETA[$peta];
        $b = (int) ceil($p['wajar'] / ($p['cp'] + 1) * 1.3);

        return [$b + 8, $b];
    }
}
