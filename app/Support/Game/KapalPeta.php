<?php

namespace App\Support\Game;

/**
 * Peta-peta Kapal Hantu (ukuran dasar; dikali Kapal::SKALA waktu dipakai).
 * ruang: kunci => [nama, x, y, w, h] · lorong: [x, y, w, h], sengaja masuk ±60 ke ruangan biar belok nggak nyangkut
 * tugas: kunci => [nama, ruang, x, y] (mini game-nya di resources/js/components/kapal.js)
 * perbaiki: kunci => [nama, jenis sabotase, x, y, ruang] · lubang (jalan rahasia penyusup): [x, y, ruang]
 * warna: ruang => [dinding, lantai] · terbuka: ruangan tanpa atap. Isi ruangan 3D: TEMA di resources/js/components/kapal3d.js
 */
class KapalPeta
{
    public const DAFTAR = [
        'pinisi' => [
            'nama' => 'Kapal Pinisi', 'emoji' => '⛵', 'ket' => 'Banyak lorong & persimpangan', 'latar' => '#0E2A47', 'lebar' => 2400, 'tinggi' => 1000, 'meja' => [1220, 500],
            'ruang' => [
                'kemudi' => ['Ruang Kemudi', 120, 330, 360, 340], 'dapur' => ['Dapur', 560, 110, 330, 270], 'gudang' => ['Gudang Rempah', 560, 620, 330, 270],
                'geladak' => ['Geladak Utama', 960, 290, 520, 420], 'kapten' => ['Kamar Kapten', 1560, 110, 330, 270], 'palka' => ['Palka', 1560, 620, 330, 270],
                'haluan' => ['Haluan', 1960, 330, 330, 340], 'awak' => ['Kamar Awak', 1000, 100, 440, 150], 'meriam' => ['Ruang Meriam', 1000, 750, 440, 150],
            ],
            'lorong' => [
                [360, 170, 110, 220], [360, 170, 260, 110], [360, 610, 110, 220], [360, 720, 260, 110],
                [830, 280, 190, 100], [830, 620, 190, 100], [1420, 280, 200, 100], [1420, 620, 200, 100],
                [1830, 280, 190, 130], [1830, 590, 190, 130], [420, 445, 600, 110], [1420, 445, 600, 110],
                [1170, 190, 100, 160], [1170, 650, 100, 160], [830, 150, 230, 100], [1380, 150, 240, 100], [830, 770, 230, 100], [1380, 770, 240, 100],
            ],
            'tugas' => [
                'kompas' => ['Setel kompas', 'kemudi', 200, 420], 'peta' => ['Tandai peta pelayaran', 'kemudi', 380, 620], 'masak' => ['Aduk gulai', 'dapur', 720, 170],
                'rempah' => ['Timbang rempah', 'gudang', 720, 840], 'tali' => ['Ikat tali layar', 'geladak', 1020, 340], 'bendera' => ['Susun bendera sandi', 'geladak', 1380, 650],
                'lentera' => ['Nyalakan lentera', 'kapten', 1720, 170], 'gembok' => ['Buka peti kapten', 'kapten', 1660, 320], 'pompa' => ['Pompa air palka', 'palka', 1720, 840],
                'jangkar' => ['Tarik jangkar', 'haluan', 2200, 500], 'jaring' => ['Rapikan jaring', 'haluan', 2050, 620], 'ikan' => ['Pancing ikan', 'haluan', 2230, 390],
                'lipat' => ['Pilah baju awak', 'awak', 1100, 170], 'mesiu' => ['Isi meriam', 'meriam', 1340, 840], 'bidik' => ['Latihan bidik', 'meriam', 1080, 850],
            ],
            'perbaiki' => ['saklar' => ['Panel lentera', 'gelap', 600, 660, 'gudang'], 'tambal-a' => ['Tambal bocor (Palka)', 'bocor', 1850, 860, 'palka'], 'tambal-b' => ['Tambal bocor (Gudang)', 'bocor', 860, 860, 'gudang']],
            'lubang' => [[160, 370, 'kemudi'], [860, 145, 'dapur'], [600, 860, 'gudang'], [1400, 130, 'awak'], [1040, 870, 'meriam'], [1600, 145, 'kapten'], [1860, 650, 'palka'], [2255, 640, 'haluan']],
            'terbuka' => ['geladak', 'haluan'],
            'warna' => [
                'kemudi' => ['#7FA6B8', '#B98650'], 'dapur' => ['#E0A458', '#D9C19A'], 'gudang' => ['#9C6B45', '#8E6239'], 'geladak' => ['#8F6A45', '#C08F5C'], 'kapten' => ['#A6474B', '#8B5A34'],
                'palka' => ['#5F7480', '#7C5B3B'], 'haluan' => ['#6D8C7A', '#BC8A57'], 'awak' => ['#6A86B5', '#A87746'], 'meriam' => ['#7C5A6B', '#86603D'], 'lorong' => ['#94683F', '#9A6B3E'],
            ],
        ],
        'benteng' => [
            'nama' => 'Benteng Karang', 'emoji' => '🏰', 'ket' => 'Batu, melingkar, gampang dikepung', 'latar' => '#27364A', 'lebar' => 2210, 'tinggi' => 1200, 'meja' => [1120, 600],
            'ruang' => [
                'menara' => ['Menara Pengintai', 120, 90, 300, 240], 'senjata' => ['Gudang Senjata', 640, 90, 360, 220], 'penjara' => ['Penjara', 1240, 90, 360, 220], 'komandan' => ['Ruang Komandan', 1780, 90, 310, 250],
                'gerbang' => ['Gerbang', 120, 480, 300, 260], 'halaman' => ['Halaman Tengah', 860, 400, 520, 400], 'dermaga' => ['Dermaga Kecil', 1780, 470, 310, 280],
                'dapur' => ['Dapur Umum', 120, 870, 320, 240], 'mesiu' => ['Gudang Mesiu', 640, 900, 360, 210], 'sumur' => ['Sumur Tua', 1240, 900, 360, 210], 'barak' => ['Barak', 1780, 870, 310, 240],
            ],
            'lorong' => [
                [360, 150, 340, 100], [940, 150, 360, 100], [1540, 150, 300, 100], [380, 950, 320, 100], [940, 950, 360, 100], [1540, 950, 300, 100],
                [210, 270, 100, 270], [210, 680, 100, 250], [1890, 280, 100, 250], [1890, 690, 100, 240], [360, 560, 560, 100], [1320, 560, 520, 100],
                [900, 250, 100, 210], [1250, 250, 100, 210], [900, 740, 100, 220], [1250, 740, 100, 220],
            ],
            'tugas' => [
                'kompas' => ['Setel kompas pengintai', 'menara', 180, 150], 'bendera' => ['Susun bendera sandi', 'menara', 310, 130], 'bidik' => ['Latihan bidik', 'senjata', 820, 140], 'tali' => ['Ikat tali jembatan', 'senjata', 760, 270],
                'lentera' => ['Nyalakan lentera sel', 'penjara', 1400, 130], 'gembok' => ['Buka gembok sel', 'penjara', 1450, 270], 'peta' => ['Tandai peta serangan', 'komandan', 1990, 150],
                'jangkar' => ['Putar kerekan gerbang', 'gerbang', 350, 700], 'masak' => ['Aduk gulai prajurit', 'dapur', 240, 1060], 'rempah' => ['Timbang rempah', 'dapur', 170, 930], 'mesiu' => ['Isi meriam', 'mesiu', 800, 1050],
                'pompa' => ['Pompa air sumur', 'sumur', 1420, 1050], 'lipat' => ['Pilah baju prajurit', 'barak', 2030, 1040], 'ikan' => ['Pancing ikan', 'dermaga', 2040, 550], 'jaring' => ['Rapikan jaring', 'dermaga', 2040, 690],
            ],
            'perbaiki' => ['saklar' => ['Panel lentera', 'gelap', 160, 600, 'gerbang'], 'tambal-a' => ['Tambal bocor (Gudang Mesiu)', 'bocor', 760, 940, 'mesiu'], 'tambal-b' => ['Tambal bocor (Sumur Tua)', 'bocor', 1470, 940, 'sumur']],
            'lubang' => [[160, 290, 'menara'], [670, 280, 'senjata'], [1565, 280, 'penjara'], [1820, 305, 'komandan'], [155, 705, 'gerbang'], [1815, 715, 'dermaga'], [155, 1075, 'dapur'], [965, 1080, 'mesiu'], [1275, 1080, 'sumur'], [1815, 1080, 'barak']],
            'terbuka' => ['halaman', 'dermaga', 'gerbang'],
            'warna' => [
                'menara' => ['#8FA3B5', '#9AA0A6'], 'senjata' => ['#A08C86', '#8C8681'], 'penjara' => ['#6F7A88', '#7A7F88'], 'komandan' => ['#A8584F', '#9B7350'], 'gerbang' => ['#A79C88', '#B0A58E'], 'halaman' => ['#B5A88E', '#8FA36B'],
                'dermaga' => ['#8FA9AA', '#B08F62'], 'dapur' => ['#C59A6A', '#B5A48C'], 'mesiu' => ['#927A72', '#87796F'], 'sumur' => ['#6F9096', '#7F9494'], 'barak' => ['#7D8DB0', '#A08463'], 'lorong' => ['#9A9488', '#8F8A80'],
            ],
        ],
        'dermaga' => [
            'nama' => 'Kampung Dermaga', 'emoji' => '🏝️', 'ket' => 'Terbuka, langit senja, pohon kelapa', 'latar' => '#1E6A78', 'lebar' => 2430, 'tinggi' => 1120, 'meja' => [1140, 590],
            'ruang' => [
                'rumah' => ['Rumah Nelayan', 120, 90, 340, 230], 'warung' => ['Warung Kopi', 900, 90, 380, 210], 'gudang' => ['Gudang Garam', 1460, 90, 360, 230], 'mercusuar' => ['Mercusuar', 2020, 80, 280, 260],
                'perahu' => ['Tambatan Perahu', 120, 420, 340, 280], 'pasar' => ['Pasar Ikan', 900, 420, 480, 340], 'ujung' => ['Ujung Dermaga', 1980, 460, 330, 280],
                'bengkel' => ['Bengkel Perahu', 120, 820, 360, 200], 'jemur' => ['Jemuran Ikan', 900, 860, 400, 180], 'balai' => ['Balai Desa', 1480, 800, 360, 230], 'pos' => ['Pos Ronda', 2020, 830, 280, 200],
            ],
            'lorong' => [
                [400, 150, 560, 100], [1220, 150, 300, 100], [1760, 150, 320, 100], [420, 880, 540, 100], [1240, 890, 300, 100], [1780, 880, 300, 100], [400, 510, 560, 110], [1320, 510, 720, 110],
                [240, 260, 100, 220], [240, 640, 100, 240], [2110, 280, 100, 240], [2110, 680, 100, 210], [1040, 240, 100, 240], [1040, 700, 100, 220], [1600, 260, 100, 310], [1600, 560, 100, 300], [640, 200, 100, 370], [640, 560, 100, 380],
            ],
            'tugas' => [
                'lipat' => ['Pilah jemuran baju', 'rumah', 180, 150], 'lentera' => ['Nyalakan lentera', 'rumah', 330, 130], 'masak' => ['Aduk gulai ikan', 'warung', 1090, 130], 'rempah' => ['Timbang kopi', 'warung', 1190, 260],
                'gembok' => ['Buka peti garam', 'gudang', 1650, 130], 'kompas' => ['Setel kompas mercusuar', 'mercusuar', 2200, 130], 'bendera' => ['Susun bendera sandi', 'mercusuar', 2250, 240],
                'tali' => ['Ikat tali perahu', 'perahu', 170, 560], 'pompa' => ['Pompa air perahu', 'perahu', 380, 460], 'jangkar' => ['Tarik jangkar', 'ujung', 2250, 660], 'ikan' => ['Pancing ikan', 'ujung', 2260, 510],
                'jaring' => ['Rapikan jaring', 'jemur', 1190, 990], 'peta' => ['Tandai peta pelayaran', 'balai', 1650, 970], 'bidik' => ['Latihan bidik', 'pos', 2250, 890], 'mesiu' => ['Isi meriam', 'pos', 2170, 980],
            ],
            'perbaiki' => ['saklar' => ['Panel lentera', 'gelap', 1745, 850, 'balai'], 'tambal-a' => ['Tambal bocor (Gudang Garam)', 'bocor', 1550, 285, 'gudang'], 'tambal-b' => ['Tambal bocor (Bengkel)', 'bocor', 180, 960, 'bengkel']],
            'lubang' => [[155, 285, 'rumah'], [935, 270, 'warung'], [1785, 285, 'gudang'], [2055, 305, 'mercusuar'], [155, 665, 'perahu'], [445, 845, 'bengkel'], [1265, 1015, 'jemur'], [1515, 1000, 'balai'], [2055, 1000, 'pos'], [2015, 705, 'ujung']],
            'terbuka' => ['rumah', 'warung', 'gudang', 'mercusuar', 'perahu', 'pasar', 'ujung', 'bengkel', 'jemur', 'balai', 'pos', 'lorong'],
            'warna' => [
                'rumah' => ['#D9A05B', '#C99C66'], 'warung' => ['#D97F55', '#C8935A'], 'gudang' => ['#B8C2B0', '#CFC6AE'], 'mercusuar' => ['#D9746A', '#BFB9A8'], 'perahu' => ['#5FA3A8', '#B78A58'], 'pasar' => ['#D8B25E', '#DDBE88'],
                'ujung' => ['#6FA58A', '#B78A58'], 'bengkel' => ['#A98660', '#A87C50'], 'jemur' => ['#C9A66B', '#E0C48E'], 'balai' => ['#B5684F', '#B98650'], 'pos' => ['#7E94B8', '#C9A97A'], 'lorong' => ['#A8935C', '#C39A62'],
            ],
        ],
        'gua' => [
            'nama' => 'Gua Harta', 'emoji' => '💎', 'ket' => 'Remang, berkelok, kristal & emas', 'latar' => '#1D1633', 'lebar' => 2300, 'tinggi' => 1180, 'meja' => [1130, 630],
            'ruang' => [
                'kolam' => ['Danau Bawah Tanah', 120, 120, 360, 280], 'kristal' => ['Ruang Kristal', 700, 90, 340, 240], 'harta' => ['Ruang Harta', 1270, 90, 410, 240], 'jurang' => ['Tepi Jurang', 1880, 120, 300, 280],
                'tambang' => ['Tambang Lama', 120, 560, 340, 280], 'altar' => ['Altar Kuno', 880, 450, 500, 360], 'muara' => ['Mulut Gua', 1840, 520, 340, 270],
                'kemah' => ['Kemah Penjelajah', 420, 900, 380, 190], 'jamur' => ['Kebun Jamur', 1080, 920, 380, 180], 'karam' => ['Bangkai Kapal', 1720, 900, 380, 190],
            ],
            'lorong' => [
                [420, 170, 340, 100], [980, 150, 350, 100], [1620, 170, 320, 100], [240, 340, 100, 280], [400, 640, 540, 100], [1320, 600, 580, 100], [260, 780, 100, 250], [260, 930, 220, 100], [740, 940, 400, 100], [1400, 950, 380, 100],
                [1980, 340, 100, 240], [1980, 730, 100, 230], [900, 270, 100, 240], [1270, 270, 100, 240], [1120, 750, 100, 230], [560, 690, 100, 270],
            ],
            'tugas' => [
                'ikan' => ['Pancing ikan gua', 'kolam', 180, 200], 'pompa' => ['Pompa air danau', 'kolam', 350, 330], 'lentera' => ['Nyalakan lentera', 'kristal', 860, 140], 'gembok' => ['Buka peti harta', 'harta', 1480, 140], 'rempah' => ['Timbang emas', 'harta', 1500, 280],
                'tali' => ['Ikat tali jembatan', 'jurang', 2120, 210], 'bendera' => ['Susun bendera sandi', 'jurang', 2120, 340], 'jangkar' => ['Putar kerekan gerobak', 'tambang', 170, 690], 'kompas' => ['Setel kompas', 'altar', 1320, 760],
                'masak' => ['Aduk gulai', 'kemah', 540, 1040], 'lipat' => ['Pilah baju penjelajah', 'kemah', 690, 1050], 'bidik' => ['Latihan bidik', 'muara', 2120, 580], 'mesiu' => ['Isi meriam', 'muara', 1890, 750],
                'jaring' => ['Rapikan jaring', 'karam', 1860, 1040], 'peta' => ['Tandai peta harta', 'karam', 2030, 1040],
            ],
            'perbaiki' => ['saklar' => ['Panel lentera', 'gelap', 400, 595, 'tambang'], 'tambal-a' => ['Tambal bocor (Ruang Kristal)', 'bocor', 780, 295, 'kristal'], 'tambal-b' => ['Tambal bocor (Kebun Jamur)', 'bocor', 1310, 960, 'jamur']],
            'lubang' => [[160, 365, 'kolam'], [1010, 300, 'kristal'], [1645, 300, 'harta'], [1915, 370, 'jurang'], [155, 805, 'tambang'], [455, 1060, 'kemah'], [1425, 1070, 'jamur'], [1755, 1062, 'karam'], [2150, 755, 'muara'], [920, 780, 'altar']],
            'terbuka' => ['muara'],
            'warna' => [
                'kolam' => ['#4F7FA8', '#5F7F96'], 'kristal' => ['#8A6BC0', '#7466A0'], 'harta' => ['#B08A4A', '#9A7F58'], 'jurang' => ['#7A6A80', '#7F7282'], 'tambang' => ['#8C6F5C', '#86705E'], 'altar' => ['#6E8A84', '#849089'],
                'muara' => ['#7D9A86', '#C2AE84'], 'kemah' => ['#A0705A', '#957A60'], 'jamur' => ['#5E9478', '#63826C'], 'karam' => ['#6A7E92', '#7F8388'], 'lorong' => ['#75687C', '#7A6E78'],
            ],
        ],
    ];
}
