<?php

namespace App\Support\Game;

/** Daftar lintasan & arena Bola Gelinding. Bentuknya di resources/js/components/bola-lintasan.js; "cp" (titik simpan) harus sama di sana. */
class BolaPeta
{
    /** Urutannya = nomor level di Petualangan. wajar = waktu tempuh pemain lumayan (detik), dipakai buat jatah mode Kejar Waktu & batas paling cepat */
    public const PETA = [
        'kamar' => ['nama' => 'Kamar Mainan', 'emoji' => '🧸', 'latar' => '#8CCBF0', 'cp' => 4, 'wajar' => 45],
        'dapur' => ['nama' => 'Dapur Raksasa', 'emoji' => '🍳', 'latar' => '#F4A58A', 'cp' => 4, 'wajar' => 45],
        'air' => ['nama' => 'Taman Air', 'emoji' => '🛝', 'latar' => '#8FE3F2', 'cp' => 4, 'wajar' => 42],
        'pabrik' => ['nama' => 'Pabrik Palu', 'emoji' => '🔨', 'latar' => '#F2C14E', 'cp' => 4, 'wajar' => 60],
        'salju' => ['nama' => 'Lereng Es', 'emoji' => '🏔️', 'latar' => '#BFE6F5', 'cp' => 4, 'wajar' => 45],
        'neon' => ['nama' => 'Kota Neon', 'emoji' => '🌃', 'latar' => '#3A2C7A', 'cp' => 5, 'wajar' => 65],
        'langit' => ['nama' => 'Taman Langit', 'emoji' => '🌌', 'latar' => '#A996E8', 'cp' => 5, 'wajar' => 65],
        'luar' => ['nama' => 'Antariksa', 'emoji' => '🚀', 'latar' => '#27336E', 'cp' => 6, 'wajar' => 78],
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

    public static function level(string $peta): ?int
    {
        $n = array_search($peta, array_keys(self::PETA), true);

        return $n === false ? null : $n + 1;
    }

    /** Lawan waktu: [bekal awal, tambahan tiap titik simpan] dalam detik */
    public static function jatah(string $peta): array
    {
        $p = self::PETA[$peta];
        $b = (int) ceil($p['wajar'] / ($p['cp'] + 1) * 1.5);

        return [$b + 10, $b];
    }
}
