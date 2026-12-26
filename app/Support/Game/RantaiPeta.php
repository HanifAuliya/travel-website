<?php

namespace App\Support\Game;

/**
 * Menara Rantai Kaki: jalur spiral kotak. Tiap sisi satu rintangan sepanjang 20 m & naik 4 m, tiap pojok titik simpan.
 * Satu lantai = [jenis, x, y (permukaan atas), z, w, tebal, d, gerak]; gerak: s/a/t/f = ayun, k = kedip, b = ban berjalan, p = pantul.
 * Semua yang bergerak cuma fungsi waktu, jadi tiap HP ngitung sendiri & selalu sama.
 */
class RantaiPeta
{
    public const PETA = [
        'kantor' => ['nama' => 'Gudang Kantor', 'emoji' => '🗄️', 'latar' => '#F2C078', 'sisi' => ['tangga', 'lift', 'ban', 'zigzag', 'titian', 'geser', 'putar', 'kedip']],
        'dapur' => ['nama' => 'Dapur Raksasa', 'emoji' => '🍳', 'latar' => '#A8DEC4', 'sisi' => ['zigzag', 'pantul', 'geser', 'putar', 'ban', 'kedip', 'titian', 'lift']],
        'awan' => ['nama' => 'Negeri Awan', 'emoji' => '☁️', 'latar' => '#A9D4F5', 'sisi' => ['tangga', 'geser', 'pantul', 'kedip', 'lift', 'titian', 'zigzag', 'putar']],
    ];

    public const R = 13;

    public const NAIK = 4;

    public const POJOK = 6;

    private const SUDUT = [[-1, 1], [1, 1], [1, -1], [-1, -1]];

    private const ARAH = [[1, 0], [0, -1], [-1, 0], [0, 1]];

    /** Pusat pojok ke-$i: [x, y, z] */
    public static function pojok(int $i): array
    {
        [$a, $b] = self::SUDUT[$i % 4];

        return [$a * self::R, $i * self::NAIK, $b * self::R];
    }

    /** Tempat muncul pemain urutan ke-$n di pojok $i: [x, y, z, arah hadap] */
    public static function muncul(int $i, int $n): array
    {
        [$x, $y, $z] = self::pojok($i);
        [$dx, $dz] = self::ARAH[$i % 4];
        $maju = 1.2 - intdiv($n, 2) * 1.1;
        $samping = $n % 2 ? 0.8 : -0.8;

        return [round($x + $dx * $maju - $dz * $samping, 2), $y, round($z + $dz * $maju + $dx * $samping, 2), round(atan2(-$dx, -$dz), 3)];
    }

    /** Rintangan satu sisi: [[jenis, u, v, y, panjang, lebar, gerak]…], [bahaya…]; u = jarak dari pojok awal, v = ke samping. */
    private static function rintangan(string $jenis): array
    {
        $l = [];
        $b = [];
        switch ($jenis) {
            case 'tangga':
                for ($i = 0; $i < 6; $i++) {
                    $l[] = ['lantai', 2.1 + 3.15 * $i, $i % 2 ? 0.6 : -0.6, 0.6 * ($i + 1), 2.1, 2.8];
                }
                break;
            case 'zigzag':
                for ($i = 0; $i < 7; $i++) {
                    $l[] = ['kecil', 1.75 + 2.75 * $i, $i % 2 ? 1.2 : -1.2, 0.5 * ($i + 1), 2.1, 2.2];
                }
                break;
            case 'geser':
                for ($i = 0; $i < 4; $i++) {
                    $l[] = ['geser', 2.9 + 4.7 * $i, 0, 0.8 * ($i + 1), 3, 3, ['s' => 'v', 'a' => 2, 't' => 7, 'f' => $i * 1.2]];
                }
                break;
            case 'titian':
                $l = [['titian', 4.6, 0, 0.8, 7.6, 1], ['lantai', 10, 0, 1.7, 2.4, 3], ['titian', 14.6, 0, 2.5, 6, 1], ['kecil', 18.8, 0, 3.3, 1.6, 2.2]];
                $b = [['bola', 3.4, 0, 0.8, 0], ['bola', 6.4, 0, 0.8, 1.6], ['bola', 14.6, 0, 2.5, 0.8]];
                break;
            case 'kedip':
                for ($i = 0; $i < 6; $i++) {
                    $l[] = ['kedip', 2 + 3.2 * $i, 0, 0.6 * ($i + 1), 2.6, 3, ['k' => [7.2, 1.6, $i * 1.1]]];
                }
                break;
            case 'putar':
                $l = [['lantai', 4.4, 0, 0.9, 7, 7], ['kecil', 9.7, 0, 1.8, 1.9, 3], ['lantai', 15, 0, 2.6, 7, 7], ['kecil', 19.1, 0, 3.4, 1, 3]];
                $b = [['palang', 4.4, 0, 0.9, 6.5], ['palang', 15, 0, 2.6, -5.6]];
                break;
            case 'ban':
                $l = [['ban', 3.4, 0, 1, 5.2, 3, ['b' => [-2, 0]]], ['ban', 10, 0, 2, 5.2, 3.4, ['b' => [0, 1.6]]], ['ban', 16.4, 0, 3, 5.2, 3, ['b' => [-2.4, 0]]]];
                break;
            case 'pantul':
                $l = [['pantul', 2, 0, 0.3, 2.4, 3, ['p' => 10.4]], ['lantai', 5.4, 0, 2.6, 3.6, 3.4], ['pantul', 8.9, 0, 1.6, 2.4, 3, ['p' => 10.4]], ['lantai', 12.4, 0, 3.4, 4, 3.4], ['kecil', 16.9, 0, 3.2, 3, 2.4]];
                break;
            case 'lift':
                $l = [
                    ['lift', 2.4, 0, 0.8, 2.8, 3, ['s' => 'y', 'a' => 0.8, 't' => 6, 'f' => 0]], ['lantai', 6.2, 0, 1.6, 2.6, 3],
                    ['lift', 9.4, 0, 1.9, 2.6, 3, ['s' => 'y', 'a' => 0.9, 't' => 6.5, 'f' => 2]], ['lantai', 13, 0, 2.6, 2.8, 3],
                    ['lift', 16.6, 0, 3.2, 2.8, 3, ['s' => 'y', 'a' => 0.8, 't' => 5.5, 'f' => 4]],
                ];
        }

        return [$l, $b];
    }

    /** Denah lengkap buat HP. */
    public static function untukHp(string $peta): array
    {
        $sisi = self::PETA[$peta]['sisi'];
        $lantai = $bahaya = [];
        foreach (range(0, count($sisi)) as $i) {
            [$x, $y, $z] = self::pojok($i);
            $lantai[] = ['pojok', $x, $y, $z, self::POJOK, 0.8, self::POJOK, null];
            if (! isset($sisi[$i])) {
                break;
            }
            [$dx, $dz] = self::ARAH[$i % 4];
            $ke = fn ($u, $v) => [round($x + $dx * (self::POJOK / 2 + $u) - $dz * $v, 3), round($z + $dz * (self::POJOK / 2 + $u) + $dx * $v, 3)];
            [$l, $b] = self::rintangan($sisi[$i]);
            foreach ($l as $p) {
                [$px, $pz] = $ke($p[1], $p[2]);
                $g = $p[6] ?? null;
                if (($g['s'] ?? '') === 'v') {
                    $g['s'] = $dx ? 'z' : 'x';
                }
                if (isset($g['b'])) {
                    $g['b'] = [$dx * $g['b'][0] - $dz * $g['b'][1], $dz * $g['b'][0] + $dx * $g['b'][1]];
                }
                $lantai[] = [$p[0], $px, round($y + $p[3], 3), $pz, $dx ? $p[4] : $p[5], $p[0] === 'titian' ? 0.35 : 0.5, $dx ? $p[5] : $p[4], $g];
            }
            foreach ($b as [$j, $u, $v, $h, $n]) {
                [$px, $pz] = $ke($u, $v);
                // bola: ayun ke samping jalur, n = geseran waktu; palang: n = lama satu putaran (minus = kebalik)
                $bahaya[] = [$j, $px, round($y + $h, 3), $pz, $n, $dx ? 'z' : 'x'];
            }
        }

        return ['kunci' => $peta, 'lantai' => $lantai, 'bahaya' => $bahaya, 'pojok' => array_map(self::pojok(...), range(0, count($sisi)))] + array_diff_key(self::PETA[$peta], ['sisi' => 1]);
    }

    public static function puncak(string $peta): int
    {
        return count(self::PETA[$peta]['sisi']);
    }
}
