<?php

namespace App\Support\Game;

/** Arena Lantai Runtuh: beberapa lapis petak segi enam. Makin banyak pemain, makin luas. */
class RuntuhPeta
{
    public const PETA = [
        'kue' => ['nama' => 'Kue Lapis Raksasa', 'emoji' => '🎂', 'latar' => '#FFC9D6'],
        'gedung' => ['nama' => 'Atap Gedung', 'emoji' => '🏙️', 'latar' => '#F2A477'],
        'es' => ['nama' => 'Pulau Es', 'emoji' => '🧊', 'latar' => '#A9DDF3'],
    ];

    /** Jari-jari petak (m) & jarak antar lapis */
    public const PETAK = 1.12;

    public const TINGGI = 6.5;

    public static function jari(int $orang): int
    {
        return [2 => 5, 3 => 5, 4 => 6, 5 => 7, 6 => 7][$orang] ?? ($orang < 2 ? 5 : 8);
    }

    /** [[lapis, q, r, cincin]…]; cincin = jarak dari tengah (0…jari), yang paling luar runtuh duluan di akhir */
    public static function petak(string $peta, int $orang): array
    {
        $R = self::jari($orang);
        $hasil = [];
        for ($l = 0; $l < ($orang < 3 ? 4 : 5); $l++) {
            for ($q = -2 * $R; $q <= 2 * $R; $q++) {
                for ($r = -$R; $r <= $R; $r++) {
                    $cincin = max(abs($q), abs($r), abs($q + $r));
                    if ($peta === 'gedung') { // persegi panjang
                        $x = abs($q + $r / 2);
                        $cincin = max(abs($r), (int) ceil($x / ($R + 0.5) * $R));
                        $ada = $x <= $R + 0.01 && abs($r) < $R;
                    } else {
                        $ada = $cincin <= $R;
                    }
                    if ($peta === 'es') { // tepinya nggak rata, lapis ganjil bolong di tengah
                        $ada = $ada && ! ($l % 2 && $cincin < 2) && ! ($cincin === $R && crc32("$l:$q:$r") % 100 < 38);
                    }
                    if ($ada) {
                        $hasil[] = [$l, $q, $r, $cincin];
                    }
                }
            }
        }

        return $hasil;
    }

    /** Titik muncul: petak lapis teratas yang menyebar melingkar */
    public static function muncul(array $petak, int $jari, int $orang): array
    {
        $atas = array_filter($petak, fn ($p) => $p[0] === 0);
        $hasil = [];
        for ($i = 0; $i < $orang; $i++) {
            $a = $i / $orang * 2 * M_PI;
            [$x, $z] = [cos($a) * ($jari - 1.6) * 1.6, sin($a) * ($jari - 1.6) * 1.6];
            $jauh = array_map(fn ($p) => hypot(sqrt(3) * ($p[1] + $p[2] / 2) - $x, 1.5 * $p[2] - $z), $atas);
            $hasil[] = array_search(min($jauh), $jauh, true);
        }

        return $hasil;
    }
}
