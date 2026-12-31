<?php

namespace App\Support\Game;

/**
 * Peta Mati Lampu: pasar malam terbengkalai. Semua satuan meter, sudut kelipatan 90 derajat (selain hiasan bundar).
 * Bentuk bendanya dari Blender (blender/genset_aset.py); di sini cuma letak & bagian yang padat.
 */
class GensetPeta
{
    public const LEBAR = 26;

    public const DALAM = 20;

    /** Kotak padat [setengah x, setengah z] atau lingkaran [jari-jari]; benda lain nggak padat */
    public const PADAT = [
        'dinding' => [1.05, 0.16], 'jendela' => [1.05, 0.16], 'pagar' => [2.02, 0.16], 'kios' => [1.55, 1.05], 'loker' => [0.5, 0.42], 'peti' => [0.5, 0.5], 'gerobak' => [0.9, 0.5], 'bangku' => [0.85, 0.3], 'genset' => [0.55, 0.85],
        'komidi' => [3.1], 'tenda' => [3.5], 'kurungan' => [0.85], 'pohon' => [0.34], 'drum' => [0.32], 'batu' => [0.8], 'tiang' => [0.14], 'kakiroda' => [1.45, 1.6],
    ];

    /** Pola dinding buat kejar-kejaran, titik nol di tengahnya: [benda, x, z, putar] */
    private const POLA = [
        'L' => [['dinding', -2, -1.5, 0], ['jendela', 0, -1.5, 0], ['dinding', 2, -1.5, 0], ['dinding', 3, -0.5, 90], ['dinding', 3, 1.5, 90], ['papan', -4.05, -1.5, 0], ['peti', -5.5, -1.5, 0]],
        'U' => [['dinding', -1, -1.7, 0], ['dinding', 1, -1.7, 0], ['dinding', -1, 1.7, 0], ['jendela', 1, 1.7, 0], ['peti', 2.1, -1.1, 0], ['papan', 2.1, 0.45, 90]],
        'K' => [['kios', 0, 0, 0], ['papan', 2.6, 0, 0], ['drum', 3.9, 0, 0], ['peti', -2.1, -0.5, 0]],
    ];

    private const TEMPAT = [
        ['L', -9, 9, 0], ['L', 9.5, -7, 180], ['L', 19.5, -14, 90], ['L', -13, 16, 0], ['U', -10, -4, 0], ['U', 10.5, 3, 90], ['U', -20.5, 8, 90], ['U', 11, 15.5, 0], ['K', 2, 13, 0], ['K', -5.5, -8.5, 0], ['K', 21, 0, 270], ['K', -21.5, -2, 90],
    ];

    private const BENDA = [
        ['komidi', 0, 1.5, 0], ['kakiroda', 0, -14, 90], ['tenda', -17, -11, 0], ['tenda', 17.5, 9.5, 0],
        ['loker', -2.6, 8.4, 0], ['loker', 6.2, -17.6, 0], ['loker', -25.2, 3.4, 90], ['loker', 25.2, -5.6, 270], ['loker', -14, 3.4, 0], ['loker', 12.6, -15.6, 90], ['loker', 6.8, 8.6, 180], ['loker', -11.6, -19.2, 0], ['loker', 17.5, 19.2, 180],
        ['gerobak', 5.5, -3.4, 0], ['gerobak', -15.4, 6.2, 90], ['gerobak', 23.5, -9.2, 0], ['gerobak', -3.5, 17.2, 0], ['bangku', -5.2, 1.6, 90], ['bangku', 5.2, 2, 270], ['bangku', -1.6, 6.4, 180], ['bangku', 8, 18.8, 180], ['bangku', -20.6, -18.8, 0],
        ['drum', -6.5, -1.2, 0], ['drum', 14.6, -10.6, 0], ['drum', 13.9, -10.9, 0], ['drum', -24.6, 11.8, 0], ['drum', 24.4, 3.8, 0], ['peti', 3.8, -9.2, 0], ['peti', -24.8, -15.6, 0], ['peti', 24.6, 17.2, 0],
        ['batu', -22.6, 13.2, 0], ['batu', 6.6, 12.2, 90], ['batu', 15.4, -4, 0], ['batu', -12.4, -14.8, 90], ['batu', 24, -17.6, 0], ['batu', -2.4, -3.6, 0],
        ['pohon', -24, -6.2, 0], ['pohon', -7.4, 13.8, 0], ['pohon', 6.2, 5.8, 0], ['pohon', 15.6, -18.4, 0], ['pohon', -22.4, 18, 0], ['pohon', 24.2, 13.8, 0], ['pohon', -8.6, -15.6, 0], ['pohon', 3.2, 18.4, 0], ['pohon', 15, 1.2, 0], ['pohon', -14.8, -6.4, 0], ['pohon', 4.4, -19, 0], ['pohon', -17.4, 2.4, 0],
        ['tiang', -4.2, 5.2, 0], ['tiang', 4.4, -2.2, 180], ['tiang', -16.4, 12, 90], ['tiang', 14.2, 12.6, 270], ['tiang', 13.4, -3.6, 0], ['tiang', -12.6, -9.4, 180], ['tiang', 22.6, 8.8, 90], ['tiang', -22.8, -8.2, 270], ['tiang', 9.4, -13, 0], ['tiang', -1.2, 19, 180],
    ];

    /** [x, z, arah engsel]: sebelah barat dan timur */
    public const GERBANG = [[-26, -10], [26, 10]];

    /** Saklar pembuka tiap gerbang */
    public const SAKLAR = [[-25.2, -13.2], [25.2, 13.2]];

    /** Tempat genset bisa muncul [x, z, putar] */
    public const GENSET = [[-8.4, 10.2, 90], [8.8, -8.2, 90], [-10.2, -4, 90], [10.5, 3.2, 0], [20.6, -14.6, 0], [-20.5, 8.2, 0], [2, 16.6, 90], [0, -18, 90], [-12.4, 17.6, 90], [-22.6, -16.4, 0], [22.4, 17, 90], [16.6, -1, 0], [-15.6, 0, 90]];

    public const KURUNGAN = [[-4.6, 11.4, 0], [6.4, -11.4, 180], [-16.6, -3.4, 0], [14.6, 7.4, 0], [20, -7.4, 0], [-18.4, 14.4, 0], [7.4, 11.2, 0], [-6, -13.4, 180], [23, 12.4, 90]];

    public const ORANG = [[-4.6, -3.2], [4.8, 8], [-22.8, 5], [22.8, 5.2], [12, -18.4], [-9.4, 13.6], [-18, -17.4], [16.4, 16.2], [3.4, -6.4]];

    public const PEMBURU = [[-24, 16], [24, -13.2], [0, -8.4], [-0.4, 9.6], [20, 17.8]];

    public const LUBANG = [[-6.6, 6.2], [12.6, -8.4], [-18.8, 4.2], [7.6, 17.4], [-3.2, -17.4]];

    private static ?array $jadi = null;

    /** @return array<int, array{0:string,1:float,2:float,3:int}> semua benda tetap, termasuk papan & jendela, tanpa genset */
    public static function benda(): array
    {
        if (self::$jadi) {
            return self::$jadi;
        }
        $h = self::BENDA;
        foreach (self::TEMPAT as [$pola, $x, $z, $a]) {
            [$c, $s] = [(int) round(cos(deg2rad($a))), (int) round(sin(deg2rad($a)))];
            foreach (self::POLA[$pola] as [$j, $u, $v, $b]) { // putaran sumbu tegak three.js: x' = xc + zs, z' = -xs + zc
                $h[] = [$j, round($x + $u * $c + $v * $s, 3), round($z - $u * $s + $v * $c, 3), ($a + $b) % 360];
            }
        }
        foreach (self::KURUNGAN as [$x, $z, $a]) {
            $h[] = ['kurungan', $x, $z, $a];
        }
        for ($i = 0; $i < 13; $i++) {
            $h[] = ['pagar', -24 + $i * 4, -self::DALAM, 180];
            $h[] = ['pagar', -24 + $i * 4, self::DALAM, 0];
        }
        for ($i = 0; $i < 10; $i++) {
            $z = -18 + $i * 4;
            $z === self::GERBANG[0][1] ?: $h[] = ['pagar', -self::LEBAR, $z, 270];
            $z === self::GERBANG[1][1] ?: $h[] = ['pagar', self::LEBAR, $z, 90];
        }

        return self::$jadi = $h;
    }

    /** Benda sejenis berurutan: nomor papan / kurungan / loker / jendela dihitung dari sini */
    public static function jenis(string $j): array
    {
        return array_values(array_filter(self::benda(), fn ($b) => $b[0] === $j));
    }

    /** Bagian padat: [x, z, setengah x, setengah z] atau [x, z, jari-jari] */
    public static function padat(array $genset = []): array
    {
        $h = [];
        foreach ([...self::benda(), ...array_map(fn ($g) => ['genset', ...$g], $genset)] as [$j, $x, $z, $a]) {
            if ($u = self::PADAT[$j] ?? null) {
                $h[] = count($u) === 1 ? [$x, $z, $u[0]] : ($a % 180 ? [$x, $z, $u[1], $u[0]] : [$x, $z, $u[0], $u[1]]);
            }
        }
        foreach ([[-2.6, -1.5], [2.6, -1.5], [-2.6, 1.5], [2.6, 1.5]] as [$u, $v]) {
            $h[] = [$u, -14 + $v, 0.36];
        }
        foreach (self::GERBANG as [$x, $z]) {
            foreach ([-2.3, 2.3] as $d) {
                $h[] = [$x, $z + $d, 0.5, 0.5];
                $h[] = [$x + ($x < 0 ? -2.6 : 2.6), $z + $d, 2.2, 0.2]; // lorong keluar
            }
        }

        return $h;
    }
}
