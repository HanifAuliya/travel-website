<?php

namespace App\Support\Game;

/**
 * Denah Senter Terakhir. Ditulis separuh kiri saja, lalu dicerminkan.
 * # tembok, x perabot (cahaya & hantu bisa lewat), b tempat baterai, S orang muncul, H hantu muncul.
 */
class SenterPeta
{
    public const KOTAK = 1.7;

    public const PETA = [
        'kantor' => ['nama' => 'Kantor Kosong', 'emoji' => '🏢', 'latar' => '#7F93B8', 'denah' => [
            '############', '#b....#....b', '#.xx..#.xx..', '#.xx.....x..', '#.....#.....', '###.###.##.#', '#........S..', '#.x.xx.#..SS',
            '#.x.xx.#..S.', '#........S..', '###.##.###.#', '#....#......', '#.xx...xxx.x', '#H.b.#b.....', '############']],
        'museum' => ['nama' => 'Museum Tua', 'emoji' => '🏛️', 'latar' => '#C7A67A', 'denah' => [
            '############', '#H...b#.....', '#.x...#..x..', '#...........', '#..##.##.##.', '#.b#.......#', '#..#.x.S.x..', '#......SS..x',
            '#..#.x.S.x..', '#.b#.......#', '#..##.##.##.', '#...........', '#.x.x.#..x.b', '#.....#.....', '############']],
        'kebun' => ['nama' => 'Kebun Labirin', 'emoji' => '🌿', 'latar' => '#7FB38A', 'denah' => [
            '############', '#H....#..b..', '#.###.#.###.', '#.#b......#.', '#.#.###.#.#.', '#.....#.#...', '###.#.#..S.#', '#...#...SS.x',
            '#.#.#.#..S..', '#.#...#.###.', '#.###......#', '#...#.##.#..', '#.#.#b.#.##.', '#.#......#.b', '############']],
    ];

    /** @return string[] denah penuh */
    public static function denah(string $peta): array
    {
        return array_map(fn ($b) => $b . strrev(substr($b, 0, -1)), self::PETA[$peta]['denah']);
    }

    /** Titik tengah semua kotak berhuruf ini: [[x, z]…] */
    public static function titik(string $peta, string $huruf): array
    {
        $d = self::denah($peta);
        $hasil = [];
        foreach ($d as $j => $b) {
            foreach (str_split($b) as $i => $h) {
                if ($h === $huruf) {
                    $hasil[] = [round(($i - (strlen($b) - 1) / 2) * self::KOTAK, 3), round(($j - (count($d) - 1) / 2) * self::KOTAK, 3)];
                }
            }
        }

        return $hasil;
    }
}
