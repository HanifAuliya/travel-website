<?php

namespace App\Support\Game;

/**
 * Lintasan Balap Troli. Garis tengah = kurva tertutup lewat titik-titik kontrol, dicacah tiap ±2 m.
 * Semua benda ditaruh pakai [bagian lap 0–1, geser ke samping −1…1], jadi pasti ada di lintasan.
 */
class TroliPeta
{
    public const PETA = [
        'supermarket' => [
            'nama' => 'Supermarket', 'emoji' => '🛒', 'latar' => '#BFE3F2', 'lebar' => 10,
            'titik' => [[10, 40], [10, 10], [10, -22], [20, -44], [38, -46], [48, -30], [48, 0], [52, 24], [66, 34], [80, 22], [82, -4], [84, -32], [98, -46], [113, -34], [115, 0], [114, 40], [102, 64], [78, 72], [48, 68], [22, 66]],
            'kotak' => [0.13, 0.34, 0.55, 0.78], 'ngebut' => [[0.05, 0.4], [0.27, -0.4], [0.62, 0.3], [0.86, -0.3]], 'lompat' => [0.41, 0.7],
            'halang' => [[0.2, 0.45], [0.31, -0.5], [0.47, 0.35], [0.66, -0.4], [0.83, 0.5], [0.91, -0.1]], 'lewat' => [[0.09, 5.5], [0.5, 6.5], [0.74, 6]],
        ],
        'pasar' => [
            'nama' => 'Pasar Pagi', 'emoji' => '🍉', 'latar' => '#F6D28B', 'lebar' => 10,
            'titik' => [[0, 0], [30, -5], [58, -2], [77, -20], [69, -44], [46, -51], [29, -36], [10, -32], [-6, -46], [-30, -54], [-52, -40], [-52, -14], [-67, 6], [-58, 30], [-34, 36], [-20, 14]],
            'kotak' => [0.1, 0.33, 0.56, 0.8], 'ngebut' => [[0.05, -0.3], [0.24, 0.3], [0.5, -0.4], [0.72, 0.4]], 'lompat' => [0.43, 0.88],
            'halang' => [[0.15, 0.4], [0.27, -0.5], [0.38, 0.45], [0.61, -0.35], [0.67, 0.5], [0.76, -0.45], [0.94, 0.2]], 'lewat' => [[0.19, 5], [0.47, 6], [0.84, 5.5]],
        ],
        'parkiran' => [
            'nama' => 'Parkiran Malam', 'emoji' => '🅿️', 'latar' => '#6C78B8', 'lebar' => 11,
            'titik' => [[0, 0], [40, 0], [78, -1], [97, -14], [96, -36], [78, -46], [56, -38], [34, -28], [14, -34], [7, -52], [20, -69], [50, -71], [80, -74], [98, -88], [90, -106], [64, -109], [30, -105], [-8, -105], [-27, -88], [-26, -52], [-28, -18], [-18, -3]],
            'kotak' => [0.09, 0.3, 0.52, 0.76], 'ngebut' => [[0.04, 0.4], [0.24, -0.4], [0.46, 0.3], [0.68, -0.3], [0.86, 0.4]], 'lompat' => [0.61, 0.82],
            'halang' => [[0.13, -0.4], [0.2, 0.4], [0.36, -0.5], [0.42, 0.45], [0.57, -0.3], [0.72, 0.5], [0.93, -0.4]], 'lewat' => [[0.06, 7], [0.49, 7.5], [0.65, 6.5]],
        ],
    ];

    /** Garis tengah: [[x, z]…], jaraknya rata ±2 m */
    public static function garis(string $peta): array
    {
        $t = self::PETA[$peta]['titik'];
        $n = count($t);
        $rapat = [];
        for ($i = 0; $i < $n; $i++) {
            [$a, $b, $c, $d] = [$t[($i + $n - 1) % $n], $t[$i], $t[($i + 1) % $n], $t[($i + 2) % $n]];
            for ($k = 0; $k < 40; $k++) {
                $s = $k / 40;
                $rapat[] = array_map(fn ($j) => 0.5 * (2 * $b[$j] + ($c[$j] - $a[$j]) * $s + (2 * $a[$j] - 5 * $b[$j] + 4 * $c[$j] - $d[$j]) * $s ** 2 + (3 * $b[$j] - $a[$j] - 3 * $c[$j] + $d[$j]) * $s ** 3), [0, 1]);
            }
        }
        $rapat[] = $rapat[0];
        $jarak = [0];
        for ($i = 1; $i < count($rapat); $i++) {
            $jarak[] = $jarak[$i - 1] + hypot($rapat[$i][0] - $rapat[$i - 1][0], $rapat[$i][1] - $rapat[$i - 1][1]);
        }
        $m = (int) round(end($jarak) / 2);
        $hasil = [];
        for ($i = 0, $j = 0; $i < $m; $i++) {
            $mau = end($jarak) * $i / $m;
            while ($jarak[$j + 1] < $mau) {
                $j++;
            }
            $s = ($mau - $jarak[$j]) / max(0.0001, $jarak[$j + 1] - $jarak[$j]);
            $hasil[] = [round($rapat[$j][0] + ($rapat[$j + 1][0] - $rapat[$j][0]) * $s, 3), round($rapat[$j][1] + ($rapat[$j + 1][1] - $rapat[$j][1]) * $s, 3)];
        }

        return $hasil;
    }

    public static function untukHp(string $peta): array
    {
        return ['kunci' => $peta, 'garis' => self::garis($peta)] + array_diff_key(self::PETA[$peta], ['titik' => 1]);
    }
}
