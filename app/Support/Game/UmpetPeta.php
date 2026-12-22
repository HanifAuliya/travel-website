<?php

namespace App\Support\Game;

/**
 * Peta Petak Umpet Kantor. Satuan meter, titik (0,0) di pojok kiri-belakang; x ke kanan, z ke arah kamera.
 * Bentuk 3D tiap perabot & barang ada di resources/js/components/umpet-aset.js (kuncinya harus sama).
 */
class UmpetPeta
{
    public const JARI = 0.32;

    public const LEBAR_PINTU = 1.6;

    public const TEBAL = 0.2;

    /** Perabot besar yang nggak bisa ditembus: jenis => [lebar, dalam] */
    public const PERABOT = [
        'meja' => [1.8, 0.9], 'mejapanjang' => [4.2, 1.5], 'mejabulat' => [1.4, 1.4], 'rak' => [2.0, 0.5], 'sofa' => [2.2, 0.95],
        'sekat' => [2.6, 0.16], 'pantry' => [3.0, 0.8], 'kulkas' => [0.9, 0.8], 'resepsionis' => [3.4, 0.9], 'rakgudang' => [3.0, 0.9],
        'pilar' => [0.7, 0.7], 'mobil' => [2.0, 4.2], 'papan' => [2.2, 0.4], 'server' => [0.9, 0.9], 'bangku' => [2.0, 0.6],
        'pohon' => [1.2, 1.2], 'akuarium' => [2.0, 0.7], 'pingpong' => [2.7, 1.5], 'pigura' => [1.4, 0.6],
    ];

    /** Barang yang bisa ditiru: jenis => [nama, emoji, jari-jari] */
    public const BARANG = [
        'kursi' => ['Kursi', '🪑', 0.36], 'galon' => ['Galon', '💧', 0.25], 'printer' => ['Printer', '🖨️', 0.38], 'tanaman' => ['Tanaman', '🪴', 0.3],
        'kardus' => ['Kardus', '📦', 0.34], 'sampah' => ['Tong Sampah', '🗑️', 0.24], 'laci' => ['Laci', '🗄️', 0.32], 'lampu' => ['Lampu', '💡', 0.25],
        'kipas' => ['Kipas', '🌀', 0.28], 'dispenser' => ['Dispenser', '🚰', 0.28], 'koper' => ['Koper', '🧳', 0.28], 'kerucut' => ['Kerucut', '🚧', 0.25],
        'ember' => ['Ember', '🪣', 0.25], 'ban' => ['Ban', '🛞', 0.36], 'apar' => ['Pemadam', '🧯', 0.2], 'beanbag' => ['Bean Bag', '🛋️', 0.45],
        'bola' => ['Bola Gym', '🔵', 0.38], 'payung' => ['Payung', '☂️', 0.2], 'speaker' => ['Speaker', '🔊', 0.3], 'kucing' => ['Kucing', '🐈', 0.28],
        'drum' => ['Drum', '🛢️', 0.34],
    ];

    /** jenis lantai: kayu | ubin | karpet | beton | rumput. perabot: [jenis, x, z, putaran 90° (0–3)].
     * ruang: [x1, z1, x2, z2] menutup seluruh lantai, dindingnya dihitung sendiri dari sisi yang bersebelahan; pintu: [x, z] titik tengahnya. */
    public const PETA = [
        'galeri' => [
            'nama' => 'Galeri Kita', 'emoji' => '🖼️', 'ukuran' => [22, 16], 'mulai' => [11, 8], 'jumlah' => 38,
            'lantai' => ['kayu', '#C98F62', '#BE8456'], 'dinding' => '#FBF3E6', 'aksen' => '#D6455D', 'latar' => '#F8DCD6', 'cahaya' => '#FFEBD2', 'atap' => true,
            'perabot' => [
                ['pigura', 2.2, 4, 0], ['pigura', 4.9, 4, 0], ['bangku', 3.5, 6, 2], ['pigura', 2.2, 11.6, 0], ['pigura', 4.9, 11.6, 0], ['bangku', 3.5, 13.8, 2],
                ['pigura', 9, 2.4, 0], ['pigura', 13, 2.4, 0], ['pigura', 9, 13.4, 0], ['pigura', 13, 13.4, 0], ['pohon', 14, 6.2, 0],
                ['pigura', 17.2, 3.2, 0], ['pigura', 19.8, 3.2, 0], ['pigura', 17.2, 9.6, 0], ['pigura', 19.8, 9.6, 0], ['sofa', 18.5, 12.4, 2], ['mejabulat', 18.5, 14.2, 0],
            ],
            'ruang' => [[0, 0, 7, 8], [0, 8, 7, 16], [7, 0, 15, 5], [7, 5, 15, 11], [7, 11, 15, 16], [15, 0, 22, 6.5], [15, 6.5, 22, 16]],
            'pintu' => [[7, 2.5], [7, 6.5], [7, 9.5], [7, 13.5], [15, 2.5], [15, 8.75], [15, 13.5], [3.5, 8], [18.5, 6.5], [11, 5], [11, 11]],
            'barang' => ['tanaman', 'kursi', 'lampu', 'koper', 'payung', 'speaker', 'beanbag', 'kucing'],
        ],
        'kantor' => [
            'nama' => 'Kantor Terbuka', 'emoji' => '💼', 'ukuran' => [22, 16], 'mulai' => [11, 8], 'jumlah' => 40,
            'lantai' => ['karpet', '#8FA9C4', '#86A0BC'], 'dinding' => '#F3EDE2', 'aksen' => '#FF8A5B', 'latar' => '#BFE3F2', 'cahaya' => '#FFF1DC', 'atap' => true,
            'perabot' => [
                ['meja', 3, 3.6, 0], ['meja', 5.2, 3.6, 0], ['sekat', 4.1, 4.5, 0], ['meja', 3, 5.4, 2], ['meja', 5.2, 5.4, 2],
                ['meja', 16.8, 3.6, 0], ['meja', 19, 3.6, 0], ['sekat', 17.9, 4.5, 0], ['meja', 16.8, 5.4, 2], ['meja', 19, 5.4, 2],
                ['meja', 3, 11, 0], ['meja', 5.2, 11, 0], ['sekat', 4.1, 11.9, 0], ['meja', 3, 12.8, 2], ['meja', 5.2, 12.8, 2],
                ['meja', 16.8, 11, 0], ['meja', 19, 11, 0], ['sekat', 17.9, 11.9, 0], ['meja', 16.8, 12.8, 2], ['meja', 19, 12.8, 2],
                ['rak', 9, 0.4, 0], ['rak', 13, 0.4, 0], ['mejabulat', 11, 12.6, 0], ['pohon', 11, 3.6, 0],
            ],
            'ruang' => [[0, 0, 7.6, 8], [0, 8, 7.6, 16], [7.6, 0, 14.4, 6], [7.6, 6, 14.4, 10.5], [7.6, 10.5, 14.4, 16], [14.4, 0, 22, 8], [14.4, 8, 22, 16]],
            'pintu' => [[7.6, 3], [7.6, 7], [7.6, 9.25], [7.6, 13.4], [14.4, 3], [14.4, 7], [14.4, 9.25], [14.4, 13.4], [3.8, 8], [18.2, 8], [11, 6], [11, 10.5]],
            'barang' => ['kursi', 'galon', 'printer', 'tanaman', 'sampah', 'laci', 'lampu', 'kardus'],
        ],
        'rapat' => [
            'nama' => 'Ruang Rapat & Pantry', 'emoji' => '☕', 'ukuran' => [20, 15], 'mulai' => [12.4, 8], 'jumlah' => 36,
            'lantai' => ['kayu', '#D9A872', '#CF9C64'], 'dinding' => '#E4F0E6', 'aksen' => '#3FA796', 'latar' => '#D8EEDD', 'cahaya' => '#FFE9C9', 'atap' => true,
            'perabot' => [
                ['mejapanjang', 5, 4.6, 0], ['papan', 5, 0.5, 0],
                ['pantry', 13, 0.6, 0], ['kulkas', 15.4, 0.6, 0], ['mejabulat', 16.8, 4.4, 0], ['mejabulat', 13, 4.4, 0],
                ['sofa', 3.4, 9.2, 0], ['sofa', 3.4, 12.8, 2], ['mejabulat', 3.4, 11, 0], ['akuarium', 11.7, 14.4, 0],
                ['rak', 19.6, 8.3, 3], ['mejabulat', 17.2, 12.6, 0], ['pohon', 8, 11, 0],
            ],
            'ruang' => [[0, 0, 9, 7.2], [9, 0, 20, 6.4], [0, 7.2, 9, 15], [9, 6.4, 20, 10.2], [9, 10.2, 14.4, 15], [14.4, 10.2, 20, 15]],
            'pintu' => [[9, 3], [9, 8.7], [9, 12.9], [6.6, 7.2], [11, 6.4], [17, 6.4], [11.7, 10.2], [17.2, 10.2], [14.4, 12.6]],
            'barang' => ['kursi', 'galon', 'dispenser', 'tanaman', 'sampah', 'speaker', 'beanbag', 'kucing'],
        ],
        'gudang' => [
            'nama' => 'Gudang Arsip', 'emoji' => '📦', 'ukuran' => [22, 16], 'mulai' => [11, 13.4], 'jumlah' => 46,
            'lantai' => ['beton', '#B9B4AA', '#ADA89E'], 'dinding' => '#D8C9B0', 'aksen' => '#E0A526', 'latar' => '#E9D9BC', 'cahaya' => '#FFDDA6', 'atap' => true,
            'perabot' => [
                ['rakgudang', 3.4, 2.6, 0], ['rakgudang', 6.6, 2.6, 0], ['rakgudang', 15.4, 2.6, 0], ['rakgudang', 18.6, 2.6, 0],
                ['rakgudang', 3.4, 6, 0], ['rakgudang', 6.6, 6, 0], ['rakgudang', 15.4, 6, 0], ['rakgudang', 18.6, 6, 0],
                ['rakgudang', 3.4, 9.4, 0], ['rakgudang', 6.6, 9.4, 0], ['rakgudang', 15.4, 9.4, 0], ['rakgudang', 18.6, 9.4, 0],
                ['meja', 11, 4.6, 0], ['pilar', 11, 8.6, 0], ['meja', 2, 14, 1], ['rak', 21.6, 13.4, 3],
            ],
            'ruang' => [[0, 0, 9, 7.7], [0, 7.7, 9, 16], [9, 0, 13, 6.6], [9, 6.6, 13, 11.2], [9, 11.2, 13, 16], [13, 0, 22, 7.7], [13, 7.7, 22, 16]],
            'pintu' => [[9, 4.3], [9, 10.3], [9, 13.4], [13, 4.3], [13, 10.3], [13, 13.4], [5, 7.7], [17, 7.7], [11, 6.6], [11, 11.2]],
            'barang' => ['kardus', 'drum', 'laci', 'kerucut', 'apar', 'ember', 'kipas', 'koper'],
        ],
        'lobi' => [
            'nama' => 'Lobi Gedung', 'emoji' => '🏢', 'ukuran' => [22, 15], 'mulai' => [11, 7.4], 'jumlah' => 36,
            'lantai' => ['ubin', '#F1ECE4', '#DDD3C4'], 'dinding' => '#CFE0EE', 'aksen' => '#C9A227', 'latar' => '#CDE7FA', 'cahaya' => '#FFFFFF', 'atap' => true,
            'perabot' => [
                ['resepsionis', 11, 2.6, 0], ['pilar', 6, 4.6, 0], ['pilar', 16, 4.6, 0], ['pilar', 6, 10.4, 0], ['pilar', 16, 10.4, 0],
                ['sofa', 2.8, 6, 1], ['sofa', 5, 7.6, 2], ['mejabulat', 4.8, 6, 0], ['sofa', 19.2, 6, 3], ['sofa', 17, 7.6, 2], ['mejabulat', 17.2, 6, 0],
                ['pohon', 1.2, 1.2, 0], ['pohon', 20.8, 1.2, 0], ['akuarium', 11, 12, 0], ['bangku', 3.4, 13.4, 0], ['bangku', 18.6, 13.4, 0],
            ],
            'ruang' => [[0, 0, 7.4, 9.4], [0, 9.4, 7.4, 15], [7.4, 0, 14.6, 5], [7.4, 5, 14.6, 10], [7.4, 10, 14.6, 15], [14.6, 0, 22, 9.4], [14.6, 9.4, 22, 15]],
            'pintu' => [[7.4, 2.6], [7.4, 7.2], [7.4, 12.6], [14.6, 2.6], [14.6, 7.2], [14.6, 12.6], [2.6, 9.4], [19.4, 9.4], [11, 5], [11, 10]],
            'barang' => ['tanaman', 'koper', 'payung', 'sampah', 'lampu', 'kursi', 'apar', 'galon'],
        ],
        'parkir' => [
            'nama' => 'Basement Parkir', 'emoji' => '🚗', 'ukuran' => [24, 16], 'mulai' => [12, 8], 'jumlah' => 40,
            'lantai' => ['beton', '#7E838C', '#777C85'], 'dinding' => '#A9B0BA', 'aksen' => '#F5C400', 'latar' => '#5B6470', 'cahaya' => '#E4EEFF', 'atap' => true,
            'perabot' => [
                ['mobil', 2.6, 3, 0], ['mobil', 6.2, 3, 0], ['mobil', 13.4, 3, 0], ['mobil', 21, 3, 0], ['mobil', 2.6, 13, 2], ['mobil', 9.8, 13, 2], ['mobil', 17.4, 13, 2], ['mobil', 21, 13, 2],
                ['pilar', 8, 5.4, 0], ['pilar', 16, 5.4, 0], ['pilar', 8, 10.6, 0], ['pilar', 16, 10.6, 0],
            ],
            'ruang' => [[0, 0, 8.8, 6.2], [8.8, 0, 15.2, 6.2], [15.2, 0, 24, 6.2], [0, 6.2, 24, 9.8], [0, 9.8, 7, 16], [7, 9.8, 13.6, 16], [13.6, 9.8, 24, 16]],
            'pintu' => [[4.4, 6.2], [11, 6.2], [18, 6.2], [4.4, 9.8], [12.2, 9.8], [19.2, 9.8], [8.8, 2.6], [15.2, 2.6], [7, 13], [13.6, 13]],
            'barang' => ['kerucut', 'ban', 'drum', 'apar', 'ember', 'kardus', 'sampah', 'kucing'],
        ],
        'rooftop' => [
            'nama' => 'Taman Rooftop', 'emoji' => '🌿', 'ukuran' => [22, 16], 'mulai' => [11, 8], 'jumlah' => 40,
            'lantai' => ['rumput', '#8CCB6E', '#7FC062'], 'dinding' => '#F0E3CF', 'aksen' => '#FF7BA5', 'latar' => '#FFD9B8', 'cahaya' => '#FFDFB0', 'atap' => false,
            'perabot' => [
                ['pohon', 3, 3, 0], ['pohon', 19, 3, 0], ['pohon', 3, 13, 0], ['pohon', 19, 13, 0], ['pohon', 8, 5, 0], ['pohon', 14, 11, 0],
                ['bangku', 6, 2.2, 0], ['bangku', 16, 2.2, 0], ['bangku', 6, 13.8, 2], ['bangku', 16, 13.8, 2],
                ['mejabulat', 14.6, 5.4, 0], ['mejabulat', 7.4, 10.6, 0], ['pantry', 11, 0.8, 0], ['bangku', 1.4, 8, 1], ['bangku', 20.6, 8, 3],
            ],
            'ruang' => [[0, 0, 9.2, 6.6], [0, 6.6, 9.2, 16], [9.2, 0, 12.8, 5.4], [9.2, 5.4, 12.8, 10.6], [9.2, 10.6, 12.8, 16], [12.8, 0, 22, 9.4], [12.8, 9.4, 22, 16]],
            'pintu' => [[9.2, 2.6], [9.2, 8.4], [9.2, 13.4], [12.8, 2.8], [12.8, 7.6], [12.8, 13.4], [4.4, 6.6], [17.4, 9.4], [11, 5.4], [11, 10.6]],
            'barang' => ['tanaman', 'beanbag', 'payung', 'ember', 'lampu', 'kucing', 'kursi', 'speaker'],
        ],
        'santai' => [
            'nama' => 'Ruang Main', 'emoji' => '🏓', 'ukuran' => [20, 15], 'mulai' => [10, 7.4], 'jumlah' => 38,
            'lantai' => ['karpet', '#B79AE0', '#AE90D9'], 'dinding' => '#FFE3EC', 'aksen' => '#5B8DEF', 'latar' => '#E6D8FF', 'cahaya' => '#FFF0F5', 'atap' => true,
            'perabot' => [
                ['pingpong', 4.4, 4, 0], ['pingpong', 15.6, 4, 0], ['sofa', 4, 10, 0], ['sofa', 4, 13.4, 2], ['mejabulat', 4, 11.7, 0],
                ['sofa', 16, 10, 0], ['sofa', 16, 13.4, 2], ['mejabulat', 16, 11.7, 0], ['rak', 8.4, 0.4, 0], ['rak', 11.6, 0.4, 0],
                ['akuarium', 10, 12, 0], ['pohon', 10, 3.6, 0],
            ],
            'ruang' => [[0, 0, 7, 7.6], [0, 7.6, 7, 15], [7, 0, 13, 5], [7, 5, 13, 10], [7, 10, 13, 15], [13, 0, 20, 7.6], [13, 7.6, 20, 15]],
            'pintu' => [[7, 2.8], [7, 6.3], [7, 8.8], [7, 12.6], [13, 2.8], [13, 6.3], [13, 8.8], [13, 12.6], [3.5, 7.6], [16.5, 7.6], [10, 5], [10, 10]],
            'barang' => ['beanbag', 'bola', 'speaker', 'kipas', 'tanaman', 'kucing', 'lampu', 'kursi'],
        ],
        'server' => [
            'nama' => 'Ruang Server', 'emoji' => '🖥️', 'ukuran' => [20, 14], 'mulai' => [10, 7], 'jumlah' => 36,
            'lantai' => ['ubin', '#4B5674', '#434D69'], 'dinding' => '#5D6A8C', 'aksen' => '#36E0C8', 'latar' => '#252C44', 'cahaya' => '#C9DBFF', 'atap' => true,
            'perabot' => [
                ['server', 3, 3, 0], ['server', 3.9, 3, 0], ['server', 4.8, 3, 0], ['server', 5.7, 3, 0], ['server', 14.3, 3, 0], ['server', 15.2, 3, 0], ['server', 16.1, 3, 0], ['server', 17, 3, 0],
                ['server', 3, 7, 0], ['server', 3.9, 7, 0], ['server', 4.8, 7, 0], ['server', 5.7, 7, 0], ['server', 14.3, 7, 0], ['server', 15.2, 7, 0], ['server', 16.1, 7, 0], ['server', 17, 7, 0],
                ['server', 3, 11, 0], ['server', 3.9, 11, 0], ['server', 4.8, 11, 0], ['server', 5.7, 11, 0], ['server', 14.3, 11, 0], ['server', 15.2, 11, 0], ['server', 16.1, 11, 0], ['server', 17, 11, 0],
                ['meja', 9, 1, 2], ['meja', 11.2, 1, 2], ['rak', 10, 13.6, 2],
            ],
            'ruang' => [[0, 0, 7.4, 5], [0, 5, 7.4, 9], [0, 9, 7.4, 14], [7.4, 0, 12.6, 4.4], [7.4, 4.4, 12.6, 9.6], [7.4, 9.6, 12.6, 14], [12.6, 0, 20, 5], [12.6, 5, 20, 9], [12.6, 9, 20, 14]],
            'pintu' => [[7.4, 2.6], [7.4, 7], [7.4, 11.4], [12.6, 2.6], [12.6, 7], [12.6, 11.4], [1.4, 5], [1.4, 9], [18.6, 5], [18.6, 9], [10, 4.4], [10, 9.6]],
            'barang' => ['kipas', 'apar', 'printer', 'kardus', 'laci', 'kursi', 'galon', 'speaker'],
        ],
    ];

    /** Dinding antar-ruangan, sudah dipotong pintu: [x1, z1, x2, z2] */
    public static function tembok(string $peta): array
    {
        ['ruang' => $ruang, 'pintu' => $pintu] = self::PETA[$peta];
        $t = self::TEBAL / 2;
        $hasil = [];
        foreach ([0, 1] as $s) { // 0: dinding di x tetap, 1: dinding di z tetap
            $o = 1 - $s;
            foreach ($ruang as $a) {
                foreach ($ruang as $b) {
                    [$dari, $sampai] = [max($a[$o], $b[$o]), min($a[$o + 2], $b[$o + 2])];
                    if ($a[$s + 2] != $b[$s] || $sampai - $dari < 0.01) {
                        continue;
                    }
                    $garis = $b[$s];
                    $lubang = array_filter(array_map(fn ($p) => abs($p[$s] - $garis) < 0.01 && $p[$o] > $dari && $p[$o] < $sampai ? $p[$o] : null, $pintu), fn ($v) => $v !== null);
                    sort($lubang);
                    $potong = [];
                    foreach ($lubang as $tengah) {
                        $potong[] = [$dari, $tengah - self::LEBAR_PINTU / 2];
                        $dari = $tengah + self::LEBAR_PINTU / 2;
                    }
                    foreach ([...$potong, [$dari, $sampai]] as [$p, $q]) {
                        if ($q - $p > 0.05) {
                            $hasil[] = array_map(fn ($v) => round($v, 3), $s ? [$p, $garis - $t, $q, $garis + $t] : [$garis - $t, $p, $garis + $t, $q]);
                        }
                    }
                }
            }
        }

        return $hasil;
    }

    /** Kotak perabot & dinding yang nggak bisa ditembus: [x1, z1, x2, z2] */
    public static function halangan(string $peta): array
    {
        static $simpan = [];

        return $simpan[$peta] ??= [...array_map(function ($p) {
            [$l, $d] = self::PERABOT[$p[0]];
            if ($p[3] % 2) {
                [$l, $d] = [$d, $l];
            }

            return [round($p[1] - $l / 2, 3), round($p[2] - $d / 2, 3), round($p[1] + $l / 2, 3), round($p[2] + $d / 2, 3)];
        }, self::PETA[$peta]['perabot']), ...self::tembok($peta)];
    }

    /** Titik ini lantai kosong buat benda berjari-jari $r? */
    public static function kosong(string $peta, float $x, float $z, float $r): bool
    {
        [$l, $d] = self::PETA[$peta]['ukuran'];
        if ($x < $r || $z < $r || $x > $l - $r || $z > $d - $r) {
            return false;
        }
        foreach (self::halangan($peta) as [$a, $b, $c, $e]) {
            if (hypot($x - max($a, min($c, $x)), $z - max($b, min($e, $z))) < $r) {
                return false;
            }
        }

        return true;
    }

    /** Tebar barang asli secara acak: [[jenis, x, z, sudut], …]. Lebih suka nempel dinding / perabot, kayak kantor beneran. */
    public static function tebar(string $peta): array
    {
        $info = self::PETA[$peta];
        [$l, $d] = $info['ukuran'];
        $acak = fn (float $a, float $b) => $a + ($b - $a) * mt_rand() / mt_getrandmax();
        $hasil = [];
        for ($coba = 0; $coba < 4000 && count($hasil) < $info['jumlah']; $coba++) {
            $jenis = $info['barang'][count($hasil) % count($info['barang'])]; // rata: tiap jenis ada beberapa
            $r = self::BARANG[$jenis][2];
            $x = $acak(0.5, $l - 0.5);
            $z = $acak(0.5, $d - 0.5);
            if (! self::kosong($peta, $x, $z, $r + 0.08) || hypot($x - $info['mulai'][0], $z - $info['mulai'][1]) < 1.9) {
                continue;
            }
            if (mt_rand(0, 99) < 65 && self::kosong($peta, $x, $z, $r + 0.75)) {
                continue; // di tengah-tengah: jarang
            }
            foreach ($hasil as [$j, $x2, $z2]) {
                if (hypot($x - $x2, $z - $z2) < $r + self::BARANG[$j][2] + 0.3) {
                    continue 2;
                }
            }
            $hasil[] = [$jenis, round($x, 2), round($z, 2), round($acak(0, 2 * M_PI), 2)];
        }

        return $hasil;
    }

    /** Semua yang dibutuhkan HP buat menggambar peta. */
    public static function untukHp(string $peta): array
    {
        $info = self::PETA[$peta];

        return [
            'kunci' => $peta, ...$info, 'halangan' => self::halangan($peta), 'tembok' => self::tembok($peta),
            'jenis' => collect($info['barang'])->mapWithKeys(fn ($j) => [$j => self::BARANG[$j]])->all(),
        ];
    }
}
