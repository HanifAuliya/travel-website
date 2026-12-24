<?php

namespace App\Support\Game;

/**
 * Peta Nyaru: 6 ruangan (3 × 2) yang tiap dinding & lantainya punya motif sendiri, biar ada yang ditiru.
 * Motifnya digambar di resources/js/components/nyaru-motif.js, bendanya di nyaru-aset.js (kuncinya harus sama).
 */
class NyaruPeta
{
    /** Sisi satu ruangan, tebal & tinggi tembok, lebar lubang pintu (meter) */
    public const K = 7;

    public const TEBAL = 0.2;

    public const TINGGI = 3.2;

    public const PINTU = 2.4;

    public const JARI = 0.28;

    /** jenis => [lebar, dalam, tinggi] */
    public const BENDA = [
        'balok' => [1.5, 1.1, 1.2], 'beruang' => [1.2, 1.1, 1.6], 'cincin' => [1, 1, 1.35], 'rakmainan' => [2, 0.5, 1.5], 'krayon' => [1.1, 0.8, 1.8], 'roket' => [1.1, 1.1, 2.3], 'xilofon' => [1.9, 0.9, 0.45],
        'lolipop' => [1, 0.5, 2.1], 'donat' => [1.5, 0.6, 1.5], 'tongkat' => [1.1, 0.5, 2], 'toples' => [1, 1, 1.45], 'cupcake' => [1.2, 1.2, 1.4], 'eskrim' => [1, 1, 2], 'cokelat' => [1.4, 0.45, 1.8],
        'kanvas' => [1.1, 0.8, 1.8], 'patung' => [1, 1, 2.1], 'tabungcat' => [1.5, 0.9, 0.75], 'kubus' => [0.8, 0.8, 1.05], 'bangku' => [2, 0.7, 0.48], 'bola' => [1.2, 1.2, 1.2], 'kuas' => [0.8, 0.8, 1.9],
        'guci' => [0.9, 0.9, 1.4], 'gunungan' => [1.2, 0.5, 1.9], 'gong' => [1.6, 0.6, 1.7], 'payung' => [0.5, 0.5, 2.15], 'bale' => [2.2, 1.1, 0.5], 'keranjang' => [1.1, 1.1, 0.75], 'kain' => [1.5, 0.7, 1.05], 'angklung' => [1.7, 0.5, 1.4],
    ];

    /**
     * zona: 6 ruangan, urut kiri ke kanan lalu ke depan: [motif lantai, motif dinding, motif karpet, benda].
     * Motif: [jenis, warna...]. Benda: [jenis, sisi U/S/B/T, geser] nempel tembok, atau [jenis, 'X', x, z] di tengah.
     */
    public const PETA = [
        'mainan' => [
            'nama' => 'Kamar Main', 'emoji' => '🧸', 'latar' => '#FFD9A8', 'lis' => '#FFFFFF', 'langit' => '#FFF4E2',
            'zona' => [
                [['papan', '#F3C78B', '#E9B873'], ['garis', '#FF8A73', '#FFF1DC'], ['lingkar', '#3E8DE0', '#FFFFFF', '#FFD12E'], [['beruang', 'U', 0], ['balok', 'B', -2.3], ['rakmainan', 'B', 2], ['krayon', 'U', 2.5]]],
                [['kotak', '#BFE6F5', '#FFFFFF'], ['awan', '#7CC6F2', '#FFFFFF'], ['bintang', '#2F4FA8', '#FFD12E'], [['roket', 'X', 0, 0], ['balok', 'U', -2.4], ['bola', 'U', 2.6]]],
                [['puzzle', '#FFD12E', '#30A46C', '#3E8DE0', '#F0564A'], ['polka', '#30A46C', '#CFF5DC'], null, [['cincin', 'U', 1.9], ['xilofon', 'U', 0], ['rakmainan', 'T', -1.8], ['balok', 'T', 2.4]]],
                [['kotak', '#F9B8CE', '#FFE9F0'], ['bintang', '#8E5BD6', '#FFE27A'], ['polka', '#FFFFFF', '#F2789F'], [['beruang', 'S', 2.4], ['rakmainan', 'S', -1.6], ['krayon', 'B', 2.3], ['cincin', 'X', 0.4, 0.2]]],
                [['papan', '#D9A066', '#CC9258'], ['bata', '#F0564A', '#FFD9CF'], ['zigzag', '#FFFFFF', '#30A46C', '#FFD12E'], [['xilofon', 'X', 0, 0], ['bola', 'S', -2.6], ['balok', 'S', 2.4]]],
                [['polka', '#FFE9A8', '#FF9D4D'], ['zigzag', '#1FA8A0', '#FFFFFF', '#FFD12E'], ['garis', '#F0564A', '#FFFFFF'], [['roket', 'T', 2.4], ['beruang', 'T', -2.3], ['cincin', 'S', 0], ['krayon', 'S', -2.5]]],
            ],
        ],
        'permen' => [
            'nama' => 'Pabrik Permen', 'emoji' => '🍭', 'latar' => '#FFC4DC', 'lis' => '#FFFFFF', 'langit' => '#FFEAF3',
            'zona' => [
                [['kotak', '#FFB3CF', '#FFFFFF'], ['miring', '#FF6F9F', '#FFFFFF'], ['lingkar', '#FF6F9F', '#FFFFFF', '#7FE0C3'], [['lolipop', 'U', -2.6], ['cupcake', 'U', 0], ['donat', 'B', 2], ['toples', 'B', -1.6]]],
                [['wafel', '#E8B06A', '#C98A45'], ['meleleh', '#6B3A22', '#FFE3C2'], null, [['cokelat', 'U', -2.4], ['cokelat', 'U', 2.4], ['eskrim', 'X', 0, 0]]],
                [['tabur', '#FFF6E8', '#FF6F9F', '#3EC1D3', '#FFD12E'], ['sisik', '#3EC1D3', '#8DE3EC', '#FFFFFF'], ['bunga', '#FFFFFF', '#FF6F9F', '#FFD12E'], [['donat', 'U', 0.3], ['tongkat', 'T', -2.3], ['toples', 'T', 2.2], ['lolipop', 'U', 2.7]]],
                [['kotak', '#C9F2E4', '#7FE0C3'], ['tabur', '#7A4A2B', '#FFD12E', '#FF6F9F', '#FFFFFF'], ['miring', '#FFFFFF', '#FF6F9F'], [['cupcake', 'S', -2.3], ['eskrim', 'S', 2.5], ['donat', 'X', 0, 0.2], ['tongkat', 'B', 1.5]]],
                [['miring', '#FFE27A', '#FFF7D6'], ['polka', '#FF9D4D', '#FFE9C9'], ['wafel', '#F2C078', '#D79A4F'], [['toples', 'X', 0, 0], ['tongkat', 'S', -2.4], ['cokelat', 'S', 2.4]]],
                [['sisik', '#C7A6F0', '#E3D2FA', '#FFFFFF'], ['wafel', '#FFB3CF', '#FF7FAE'], ['lingkar', '#8E5BD6', '#FFFFFF', '#FFD12E'], [['eskrim', 'T', 2.4], ['cupcake', 'T', -2.3], ['donat', 'S', 0], ['lolipop', 'S', -2.6]]],
            ],
        ],
        'seni' => [
            'nama' => 'Museum Seni', 'emoji' => '🎨', 'latar' => '#CFE3F2', 'lis' => '#22242E', 'langit' => '#FFFFFF',
            'zona' => [
                [['papan', '#B98352', '#AD7747'], ['mondrian', '#FFFFFF', '#E23B2E', '#2558B8', '#F7CF2D'], ['mondrian', '#FFFFFF', '#E23B2E', '#2558B8', '#F7CF2D'], [['kubus', 'U', 0], ['bangku', 'X', 0, 0.4], ['kanvas', 'B', 2.3], ['patung', 'B', -2.4]]],
                [['kotak', '#22242E', '#F5F2EA'], ['ombak', '#22242E', '#F5F2EA'], ['lingkar', '#F5F2EA', '#22242E', '#E23B2E'], [['patung', 'X', 0, 0], ['bola', 'U', -2.5], ['kubus', 'U', 2.7]]],
                [['tegel', '#EFE7DA', '#C9713F', '#2F5D73'], ['memphis', '#FFD9E4', '#1FA8A0', '#F7A72D', '#2E2A5C'], null, [['kuas', 'U', 1.9], ['tabungcat', 'U', 0], ['kanvas', 'T', -2.3], ['kubus', 'T', 2.6]]],
                [['segitiga', '#F7E3C6', '#F0A04B', '#D9593D', '#6A3B6E'], ['cipratan', '#FBF8F1', '#E23B2E', '#2558B8', '#F7CF2D'], ['ombak', '#2558B8', '#BFD6F7'], [['tabungcat', 'S', 2.4], ['kuas', 'S', -2.6], ['kanvas', 'B', 1.4], ['bola', 'X', 0, 0]]],
                [['papan', '#8C5A3A', '#7F4F32'], ['segitiga', '#1D3557', '#457B9D', '#A8DADC', '#E63946'], ['memphis', '#FFF3C9', '#E23B2E', '#1FA8A0', '#2E2A5C'], [['bangku', 'X', 0, 0], ['patung', 'S', 2.5], ['kubus', 'S', -2.7]]],
                [['cipratan', '#2A2C38', '#FF6F9F', '#3EC1D3', '#FFD12E'], ['lingkar', '#F28E2B', '#FFF3DF', '#B8336A'], ['kotak', '#FFFFFF', '#22242E'], [['kuas', 'T', 2.5], ['bola', 'T', -2.4], ['tabungcat', 'S', 0], ['kanvas', 'S', -2.5]]],
            ],
        ],
        'batik' => [
            'nama' => 'Rumah Batik', 'emoji' => '🪭', 'latar' => '#E9C79A', 'lis' => '#4B2A18', 'langit' => '#F7E9D2',
            'zona' => [
                [['tegel', '#F2E2C4', '#8C3B24', '#2F5D50'], ['kawung', '#5A2E1A', '#F0D9AE', '#C98B3C'], ['parang', '#F2E2C4', '#7A3B1E'], [['guci', 'U', -2.6], ['gunungan', 'U', 0], ['bale', 'B', 2], ['keranjang', 'B', -1.6]]],
                [['papan', '#9A5F36', '#8D552F'], ['megamendung', '#B5263A', '#E8616C', '#FBE3DD'], null, [['gong', 'X', 0, 0], ['guci', 'U', 2.6], ['kain', 'U', -2.4]]],
                [['anyam', '#E0B878', '#C2924F'], ['parang', '#1F3A5F', '#E9D8B4'], ['kawung', '#F2E2C4', '#7A3B1E', '#C98B3C'], [['payung', 'U', 2.1], ['angklung', 'U', 0], ['kain', 'T', -2.3], ['guci', 'T', 2.5]]],
                [['tegel', '#E6EFE6', '#2F7A6B', '#E0A030'], ['megamendung', '#1F4E9E', '#5C93DB', '#E3EEFB'], ['bunga', '#7A1F2E', '#F2C14E', '#F7E9D2'], [['bale', 'S', 0], ['payung', 'S', 2.8], ['gunungan', 'B', 1.4], ['keranjang', 'S', -2.7]]],
                [['anyam', '#C98B4E', '#A66C36'], ['bunga', '#2F5D50', '#F2C14E', '#E8616C'], ['megamendung', '#6A3B8E', '#A67BC9', '#F0E3F7'], [['keranjang', 'X', 0, 0], ['angklung', 'S', -2.3], ['gunungan', 'S', 2.5]]],
                [['papan', '#7A4526', '#6E3D21'], ['ulos', '#8E1F2F', '#1E1A1E', '#F2C14E', '#F7E9D2'], ['tegel', '#F2E2C4', '#1F4E9E', '#B5263A'], [['gong', 'T', 2.2], ['kain', 'T', -2.3], ['guci', 'S', -2.6], ['payung', 'S', 0]]],
            ],
        ],
    ];

    public static function ukuran(): array
    {
        return [3 * self::K, 2 * self::K];
    }

    /** Benda di peta: [jenis, tengah x, tengah z, putaran 90°, x1, z1, x2, z2, tinggi] */
    public static function benda(string $peta): array
    {
        $hasil = [];
        foreach (self::PETA[$peta]['zona'] as $i => [, , , $isi]) {
            [$cx, $cz] = [($i % 3 + 0.5) * self::K, (intdiv($i, 3) + 0.5) * self::K];
            foreach ($isi as $b) {
                [$w, $d, $h] = self::BENDA[$b[0]];
                $tepi = self::K / 2 - self::TEBAL / 2 - $d / 2 - 0.03;
                [$x, $z, $putar] = match ($b[1]) {
                    'U' => [$b[2], -$tepi, 0], 'S' => [$b[2], $tepi, 2], 'B' => [-$tepi, $b[2], 1], 'T' => [$tepi, $b[2], 3], default => [$b[2], $b[3], 0],
                };
                [$a, $c] = $putar % 2 ? [$d / 2, $w / 2] : [$w / 2, $d / 2];
                $hasil[] = [$b[0], round($cx + $x, 2), round($cz + $z, 2), $putar, round($cx + $x - $a, 2), round($cz + $z - $c, 2), round($cx + $x + $a, 2), round($cz + $z + $c, 2), $h];
            }
        }

        return $hasil;
    }

    /** Potongan tembok [x1, z1, x2, z2]; antar ruangan ada lubang pintu di tengahnya. */
    public static function tembok(): array
    {
        [$K, $t, $p] = [self::K, self::TEBAL / 2, self::PINTU / 2];
        [$l, $d] = self::ukuran();
        $hasil = [[-$t, -$t, $l + $t, $t], [-$t, $d - $t, $l + $t, $d + $t], [-$t, -$t, $t, $d + $t], [$l - $t, -$t, $l + $t, $d + $t]];
        foreach ([1, 2] as $i) {
            foreach ([0, 1] as $j) {
                $hasil[] = [$i * $K - $t, $j * $K, $i * $K + $t, ($j + 0.5) * $K - $p];
                $hasil[] = [$i * $K - $t, ($j + 0.5) * $K + $p, $i * $K + $t, ($j + 1) * $K];
            }
        }
        foreach ([0, 1, 2] as $i) {
            $hasil[] = [$i * $K, $K - $t, ($i + 0.5) * $K - $p, $K + $t];
            $hasil[] = [($i + 0.5) * $K + $p, $K - $t, ($i + 1) * $K, $K + $t];
        }

        return $hasil;
    }

    public static function kosong(string $peta, float $x, float $z, float $r = self::JARI): bool
    {
        foreach ([...self::tembok(), ...array_map(fn ($b) => array_slice($b, 4, 4), self::benda($peta))] as [$a, $b, $c, $d]) {
            if (hypot($x - max($a, min($c, $x)), $z - max($b, min($d, $z))) < $r) {
                return false;
            }
        }

        return true;
    }

    /** Tempat mulai: di depan pintu-pintu, satu orang satu tempat */
    public static function mulai(int $i): array
    {
        $K = self::K;
        $t = [[1.5, 1], [0.5, 1], [2.5, 1], [1, 0.5], [2, 0.5], [1, 1.5], [2, 1.5]][$i % 7];

        return [$t[0] * $K + ($i >= 7 ? 0.7 : 0), $t[1] * $K];
    }

    public static function untukHp(string $peta): array
    {
        $p = self::PETA[$peta];

        return [
            'kunci' => $peta, 'nama' => $p['nama'], 'emoji' => $p['emoji'], 'latar' => $p['latar'], 'lis' => $p['lis'], 'langit' => $p['langit'],
            'zona' => array_map(fn ($z) => array_slice($z, 0, 3), $p['zona']), 'benda' => self::benda($peta), 'tembok' => self::tembok(),
            'K' => self::K, 'tinggi' => self::TINGGI, 'pintu' => self::PINTU, 'ukuran' => self::ukuran(),
        ];
    }
}
