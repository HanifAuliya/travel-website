<?php

namespace App\Support\Game;

/**
 * Kurir Angker: denah acak tiap malam. Kotak 8×8 m di grid; kotak (cx, cz) berpusat di (cx*8, cz*8).
 * Kotak pertama selalu halaman tempat mobil parkir (aman), rumahnya memanjang ke arah -z.
 * Hantu melayang menembus perabot tapi nggak menembus tembok, jadi rutenya cukup dari pintu ke pintu.
 */
class KurirPeta
{
    public const K = 8;

    public const TINGGI = 2.9;

    private const TEBAL = 0.1;

    /** malam => [nama, emoji, jumlah kotak, detik, kuota (bagian dari total nilai), titik setor, jenis ruangan] */
    public const MALAM = [
        1 => ['Rumah Belanda', '🏚️', 8, 540, 0.42, 1, ['tamu', 'makan', 'tidur', 'perpus', 'gudang']],
        2 => ['Museum Tutup', '🏛️', 10, 600, 0.47, 2, ['pameran', 'patung', 'perpus', 'kerja', 'gudang']],
        3 => ['Rumah Sakit Kosong', '🏥', 12, 660, 0.5, 2, ['bangsal', 'periksa', 'tunggu', 'kerja', 'gudang']],
    ];

    /** perabot => [lebar, dalam, tinggi permukaan, bisa ditaruh barang di atasnya] */
    public const PERABOT = [
        'mobil' => [4.4, 1.9, 1.9, 0],
        'rakbuku' => [1.5, 0.45, 1.9, 0], 'ranjangbesar' => [2.2, 1.3, 0.62, 1], 'mejatulis' => [1.5, 0.7, 0.8, 1], 'peti' => [0.95, 0.66, 0.97, 0], 'tong' => [0.72, 0.68, 0.88, 1],
        'karung' => [1, 0.66, 0.85, 0], 'sofa' => [2.1, 0.9, 0.5, 1], 'mejamakan' => [2.2, 1.1, 0.78, 1], 'perapian' => [1.9, 0.6, 1.2, 1], 'jamtua' => [0.6, 0.45, 2.1, 0],
        'lemari' => [1.5, 0.65, 2.05, 0], 'nakas' => [0.6, 0.5, 0.6, 1], 'alas' => [0.8, 0.8, 0.9, 1], 'etalase' => [1.8, 0.7, 0.95, 1], 'pilar' => [0.62, 0.62, 2.4, 0],
        'ranjang' => [2.2, 0.95, 0.58, 1], 'lemariobat' => [1.2, 0.5, 1.8, 0], 'bangku' => [1.8, 0.6, 0.5, 1], 'troli' => [0.9, 0.55, 0.82, 1], 'rakgudang' => [1.8, 0.6, 1.9, 0], 'mejapanjang' => [2, 0.8, 0.8, 1],
    ];

    /** Yang bawahnya berongga: kurir yang lagi mengecil bisa masuk & nggak kelihatan hantu */
    public const KOLONG = ['mejamakan', 'mejatulis', 'mejapanjang', 'ranjang', 'ranjangbesar'];

    /** jenis => [nama, isi: [perabot, sisi U/S/B/T atau X (tengah), geser di sepanjang tembok]] */
    public const RUANG = [
        'mobil' => ['Halaman', [['mobil', 'S', 0]]],
        'tamu' => ['Ruang Tamu', [['perapian', 'U', 0], ['sofa', 'B', -2.6], ['sofa', 'T', 2.6], ['jamtua', 'U', 3.3], ['nakas', 'S', -3.2], ['rakbuku', 'S', 2.6], ['mejamakan', 'X', 0]]],
        'makan' => ['Ruang Makan', [['mejamakan', 'X', 0], ['lemari', 'U', -2.7], ['etalase', 'S', 2.6], ['nakas', 'T', -3.1], ['tong', 'B', 3.3], ['jamtua', 'T', 0]]],
        'tidur' => ['Kamar Tidur', [['ranjangbesar', 'B', 0], ['ranjangbesar', 'U', 2.5], ['nakas', 'B', -3.2], ['lemari', 'T', 2.7], ['mejatulis', 'S', -2.6], ['peti', 'U', -3]]],
        'perpus' => ['Perpustakaan', [['rakbuku', 'U', -2.6], ['rakbuku', 'U', 2.6], ['rakbuku', 'S', -2.6], ['rakbuku', 'S', 2.6], ['mejatulis', 'X', 0], ['nakas', 'T', 3.1], ['rakbuku', 'B', 0]]],
        'gudang' => ['Gudang', [['rakgudang', 'U', 2.5], ['rakgudang', 'S', -2.5], ['peti', 'B', -2.8], ['tong', 'B', 3], ['karung', 'T', -2.8], ['tong', 'T', 3], ['peti', 'U', -2.9], ['mejapanjang', 'X', 0]]],
        'pameran' => ['Ruang Pameran', [['alas', 'X', 0], ['etalase', 'U', -2.5], ['etalase', 'S', 2.5], ['alas', 'B', 2.8], ['alas', 'T', -2.8], ['bangku', 'U', 2.6], ['pilar', 'S', -3.2], ['mejapanjang', 'B', -2.6]]],
        'patung' => ['Galeri Patung', [['pilar', 'U', -3.2], ['pilar', 'U', 3.2], ['pilar', 'S', -3.2], ['pilar', 'S', 3.2], ['alas', 'B', 0], ['alas', 'T', 0], ['alas', 'U', -1.9], ['bangku', 'X', 0], ['mejapanjang', 'B', 2.7]]],
        'kerja' => ['Ruang Kerja', [['mejatulis', 'U', -2.6], ['mejatulis', 'S', 2.6], ['lemari', 'T', 2.6], ['rakbuku', 'B', -2.7], ['nakas', 'U', 3], ['mejatulis', 'X', 0]]],
        'bangsal' => ['Bangsal', [['ranjang', 'B', -2.5], ['ranjang', 'B', 2.5], ['ranjang', 'T', -2.5], ['ranjang', 'T', 2.5], ['troli', 'X', 0], ['nakas', 'U', -1.9], ['nakas', 'S', 1.9]]],
        'periksa' => ['Ruang Periksa', [['ranjang', 'X', 0], ['lemariobat', 'U', -2.6], ['lemariobat', 'S', 2.6], ['troli', 'T', 2.6], ['mejatulis', 'B', -2.6], ['nakas', 'U', 2.9]]],
        'tunggu' => ['Ruang Tunggu', [['bangku', 'U', -2.6], ['bangku', 'U', 2.6], ['bangku', 'S', -2.6], ['etalase', 'B', 0], ['nakas', 'T', -3], ['bangku', 'X', 0], ['mejapanjang', 'T', 2.5]]],
    ];

    /** kunci => [nama, emoji, jari-jari, tinggi, berat, rapuh, nilai min, maks, malam khusus (0 = semua)] */
    public const BARANG = [
        'cangkir' => ['Cangkir Emas', '🏆', 0.15, 0.24, 0.5, 0.5, 9, 15, 0], 'jam' => ['Jam Kuno', '🕰️', 0.17, 0.34, 0.7, 1.0, 12, 20, 0], 'vas' => ['Vas Porselen', '🏺', 0.18, 0.46, 0.8, 1.6, 18, 30, 0],
        'radio' => ['Radio Tua', '📻', 0.22, 0.3, 0.9, 0.8, 10, 18, 0], 'boneka' => ['Boneka Porselen', '🪆', 0.16, 0.42, 0.6, 1.3, 14, 24, 0], 'permata' => ['Permata', '💎', 0.13, 0.2, 0.4, 0.3, 26, 40, 0],
        'gramofon' => ['Gramofon', '🎺', 0.26, 0.6, 1.2, 1.1, 22, 34, 1], 'lilin' => ['Lampu Kristal', '🪔', 0.2, 0.45, 0.9, 1.5, 18, 28, 1], 'lukisan' => ['Lukisan', '🖼️', 0.32, 0.6, 1.0, 0.8, 24, 38, 1],
        'mahkota' => ['Mahkota', '👑', 0.16, 0.2, 0.6, 0.4, 28, 42, 2], 'topeng' => ['Topeng Kayu', '🎭', 0.2, 0.42, 0.7, 0.6, 18, 30, 2], 'telur' => ['Telur Purba', '🥚', 0.22, 0.44, 1.1, 1.7, 30, 46, 2],
        'mikroskop' => ['Mikroskop', '🔬', 0.18, 0.42, 0.9, 1.0, 18, 30, 3], 'monitor' => ['Monitor Jantung', '📟', 0.24, 0.36, 1.1, 1.0, 22, 36, 3], 'toples' => ['Toples Misterius', '🫙', 0.16, 0.36, 0.7, 1.7, 26, 40, 3],
        'brankas' => ['Brankas', '🗄️', 0.36, 0.66, 3.2, 0.25, 52, 78, 0], 'kepala' => ['Kepala Patung', '🗿', 0.38, 0.8, 3.4, 0.7, 60, 90, 0], 'harpa' => ['Harpa', '🎶', 0.36, 1.15, 2.8, 1.2, 58, 88, 0],
    ];

    private const ARAH = [[1, 0], [-1, 0], [0, 1], [0, -1]];

    public static function kunciPintu(int $a, int $b, int $c, int $d): string
    {
        return min($a, $c) . ',' . min($b, $d) . ($b === $d ? 'x' : 'z');
    }

    /** Bikin satu malam: sel, pintu, tembok, perabot, barang, titik setor. */
    public static function buat(int $malam, int $n): array
    {
        [, , $jumlah, , $rasio, $setor, $jenis] = self::MALAM[$malam];
        $jumlah += intdiv($n, 3);
        $sel = ['2,0' => ['x' => 2, 'z' => 0, 'j' => 'mobil'], '2,-1' => ['x' => 2, 'z' => -1, 'j' => '']];
        $pintu = ['2,-1z' => 1.2];
        while (count($sel) < $jumlah + 1) {
            $asal = $sel[array_rand(array_slice($sel, 1, null, true))];
            [$dx, $dz] = self::ARAH[random_int(0, 3)];
            [$x, $z] = [$asal['x'] + $dx, $asal['z'] + $dz];
            if ($x < 0 || $x > 4 || $z > -1 || $z < -5 || isset($sel["$x,$z"])) {
                continue;
            }
            $sel["$x,$z"] = ['x' => $x, 'z' => $z, 'j' => ''];
            $pintu[self::kunciPintu($asal['x'], $asal['z'], $x, $z)] = random_int(1, 10) <= 3 ? 2.4 : 1.2;
        }
        foreach ($sel as $s) { // pintu tambahan biar selalu ada jalan memutar pas dikejar
            foreach ([[1, 0], [0, 1]] as [$dx, $dz]) {
                $k = self::kunciPintu($s['x'], $s['z'], $s['x'] + $dx, $s['z'] + $dz);
                if ($s['j'] !== 'mobil' && $s['z'] + $dz < 0 && isset($sel[($s['x'] + $dx) . ',' . ($s['z'] + $dz)]) && ! isset($pintu[$k]) && random_int(1, 10) <= 5) {
                    $pintu[$k] = 1.2;
                }
            }
        }
        $aduk = [];
        foreach ($sel as $k => $s) {
            if ($s['j'] === '') {
                if (! $aduk) {
                    $aduk = $jenis;
                    shuffle($aduk);
                }
                $sel[$k]['j'] = array_pop($aduk);
            }
        }
        $jauh = self::jarak($sel, $pintu, '2,0');
        arsort($jauh);
        $urut = array_keys($jauh);
        $titik = $setor === 1 ? [$urut[intdiv(count($urut), 3)]] : [$urut[intdiv(count($urut), 2)], $urut[0]];

        $perabot = [];
        $tempat = [];
        foreach ($sel as $k => $s) {
            $sini = [];
            foreach (self::RUANG[$s['j']][1] as [$p, $sisi, $geser]) {
                [$w, $d, $h, $atas] = self::PERABOT[$p];
                if ($sisi === 'X') {
                    if (in_array($k, $titik, true)) {
                        continue;
                    }
                    [$x, $z, $putar] = [0, 0, 0];
                } else {
                    $arah = ['U' => [0, -1, 0], 'S' => [0, 1, 2], 'B' => [-1, 0, 1], 'T' => [1, 0, 3]][$sisi];
                    $lebar = $pintu[self::kunciPintu($s['x'], $s['z'], $s['x'] + $arah[0], $s['z'] + $arah[1])] ?? 0;
                    if ($lebar && abs($geser) - $w / 2 < $lebar + 0.15) {
                        continue;
                    }
                    $tepi = self::K / 2 - self::TEBAL - $d / 2 - 0.02;
                    $geser = max(-1, min(1, $geser / 9)) * 9;
                    $geser = max(-($tepi + $d / 2 - $w / 2), min($tepi + $d / 2 - $w / 2, $geser));
                    [$x, $z, $putar] = [$arah[0] ? $arah[0] * $tepi : $geser, $arah[1] ? $arah[1] * $tepi : $geser, $arah[2]];
                }
                [$a, $b] = $putar % 2 ? [$d / 2, $w / 2] : [$w / 2, $d / 2];
                foreach ($sini as $q) {
                    if ($x + $a > $q[0] - 0.05 && $x - $a < $q[2] + 0.05 && $z + $b > $q[1] - 0.05 && $z - $b < $q[3] + 0.05) {
                        continue 2;
                    }
                }
                $sini[] = [$x - $a, $z - $b, $x + $a, $z + $b];
                [$gx, $gz] = [$s['x'] * self::K + $x, $s['z'] * self::K + $z];
                $perabot[] = [$p, round($gx - $a, 2), round($gz - $b, 2), round($gx + $a, 2), round($gz + $b, 2), $h, $putar];
                if ($atas) {
                    $tempat[] = [$gx, $h, $gz];
                }
            }
            if ($s['j'] !== 'mobil' && ! in_array($k, $titik, true)) {
                foreach ([[2.4, 1.9], [-2.4, 1.9], [1.9, -2.4], [-1.9, -2.4]] as [$x, $z]) {
                    foreach ($sini as $q) {
                        if ($x + 0.45 > $q[0] && $x - 0.45 < $q[2] && $z + 0.45 > $q[1] && $z - 0.45 < $q[3]) {
                            continue 2;
                        }
                    }
                    $lantai[] = [$s['x'] * self::K + $x, 0, $s['z'] * self::K + $z];
                }
            }
        }

        // Barang: yang ringan kebanyakan di atas perabot, yang berat selalu di lantai
        $lantai ??= [];
        shuffle($tempat);
        shuffle($lantai);
        $semua = array_filter(self::BARANG, fn ($b) => ! $b[8] || $b[8] === $malam);
        $berat = array_keys(array_filter($semua, fn ($b) => $b[4] > 2));
        $ringan = array_keys(array_filter($semua, fn ($b) => $b[4] <= 2));
        shuffle($berat);
        shuffle($ringan);
        $barang = [];
        for ($i = 0, $banyak = 9 + 2 * $malam + $n; $i < $banyak; $i++) {
            $gede = $n > 1 && $i < 1 + $malam;
            $t = $gede || ($i % 4 === 3 && count($lantai) > 3) || ! $tempat ? array_pop($lantai) : array_pop($tempat);
            if (! $t) {
                continue;
            }
            $j = $gede ? $berat[$i % count($berat)] : $ringan[$i % count($ringan)];
            $nilai = random_int(self::BARANG[$j][6], self::BARANG[$j][7]);
            $barang[] = ['j' => $j, 'x' => round($t[0], 2), 'y' => $t[1], 'z' => round($t[2], 2), 'a' => round(random_int(-60, 60) / 100, 2), 'n' => $nilai, 'n0' => $nilai, 'p' => 0, 'g' => -1];
        }
        $total = array_sum(array_column($barang, 'n0'));

        return [
            'sel' => $sel, 'pintu' => $pintu, 'tembok' => self::tembok($sel, $pintu), 'perabot' => $perabot, 'barang' => $barang,
            'setor' => array_map(fn ($k) => ['x' => $sel[$k]['x'] * self::K, 'z' => $sel[$k]['z'] * self::K, 'butuh' => (int) ceil($total * $rasio / count($titik) / 5) * 5, 'isi' => 0, 'beres' => 0], $titik),
        ];
    }

    /** Jumlah pintu dari satu kotak ke semua kotak lain. */
    public static function jarak(array $sel, array $pintu, string $dari): array
    {
        $jauh = [$dari => 0];
        for ($antre = [$dari]; $antre;) {
            $k = array_shift($antre);
            foreach (self::ARAH as [$dx, $dz]) {
                [$x, $z] = [$sel[$k]['x'] + $dx, $sel[$k]['z'] + $dz];
                if (isset($sel["$x,$z"]) && ! isset($jauh["$x,$z"]) && isset($pintu[self::kunciPintu($sel[$k]['x'], $sel[$k]['z'], $x, $z)])) {
                    $jauh["$x,$z"] = $jauh[$k] + 1;
                    $antre[] = "$x,$z";
                }
            }
        }

        return $jauh;
    }

    private static function tembok(array $sel, array $pintu): array
    {
        $hasil = [];
        $h = self::K / 2;
        $t = self::TEBAL;
        foreach ($sel as $s) {
            foreach (self::ARAH as [$dx, $dz]) {
                $tetangga = isset($sel[($s['x'] + $dx) . ',' . ($s['z'] + $dz)]);
                if ($tetangga && ($dx < 0 || $dz < 0)) {
                    continue; // sudah dibuat dari sebelah
                }
                $lebar = $pintu[self::kunciPintu($s['x'], $s['z'], $s['x'] + $dx, $s['z'] + $dz)] ?? 0;
                [$px, $pz] = [$s['x'] * self::K + $dx * $h, $s['z'] * self::K + $dz * $h];
                foreach ($lebar ? [[-$h - $t, -$lebar], [$lebar, $h + $t]] : [[-$h - $t, $h + $t]] as [$a, $b]) {
                    $hasil[] = array_map(fn ($v) => round($v, 2), $dx ? [$px - $t, $pz + $a, $px + $t, $pz + $b] : [$px + $a, $pz - $t, $px + $b, $pz + $t]);
                }
            }
        }

        return $hasil;
    }

    public static function kotak(float $x, float $z): array
    {
        return [(int) round($x / self::K), (int) round($z / self::K)];
    }

    /** Garis lurus antara dua titik nggak kehalang tembok? (tiap pindah kotak harus lewat pintu) */
    public static function tembus(array $pintu, float $x1, float $z1, float $x2, float $z2): bool
    {
        [$a, $b] = self::kotak($x1, $z1);
        [$c, $d] = self::kotak($x2, $z2);
        foreach ([[$a, $c, $x1, $x2, $z1, $z2, 'x'], [$b, $d, $z1, $z2, $x1, $x2, 'z']] as [$dari, $ke, $u1, $u2, $v1, $v2, $arah]) {
            for ($i = min($dari, $ke); $i < max($dari, $ke); $i++) {
                $v = $v1 + ($v2 - $v1) * (($i + 0.5) * self::K - $u1) / ($u2 - $u1);
                $s = (int) round($v / self::K);
                if (abs($v - $s * self::K) > ($pintu[$arah === 'x' ? "$i,{$s}x" : "$s,{$i}z"] ?? -1)) {
                    return false;
                }
            }
        }

        return true;
    }

    /** Titik berikutnya buat sampai ke tujuan: langsung kalau sekotak, kalau nggak tengah pintu berikutnya. */
    public static function langkah(array $sel, array $pintu, float $x, float $z, float $tx, float $tz, array &$ingat = []): ?array
    {
        [$a, $b] = self::kotak($x, $z);
        [$c, $d] = self::kotak($tx, $tz);
        if ($a === $c && $b === $d) {
            return [$tx, $tz];
        }
        if (! isset($sel["$a,$b"], $sel["$c,$d"])) {
            return null;
        }
        $jauh = $ingat["$c,$d"] ??= self::jarak($sel, $pintu, "$c,$d");
        $kini = $jauh["$a,$b"] ?? null;
        foreach ($kini === null ? [] : self::ARAH as [$dx, $dz]) {
            if (($jauh[($a + $dx) . ',' . ($b + $dz)] ?? 99) < $kini && isset($pintu[self::kunciPintu($a, $b, $a + $dx, $b + $dz)])) {
                return [$a * self::K + $dx * (self::K / 2 + 0.35), $b * self::K + $dz * (self::K / 2 + 0.35)];
            }
        }

        return null;
    }
}
