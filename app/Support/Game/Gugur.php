<?php

namespace App\Support\Game;

use App\Models\GameRoom;
use Illuminate\Support\Collection;

/**
 * Babak Gugur: lima permainan berurutan di pulau melayang. Yang kalah di satu babak gugur & nonton dari tribun, sampai sisa satu juara.
 *
 * Tiap babak: jeda (kartu aturan) → main → usai. Status orang: 0 nonton, 1 main, 2 lagi jatuh, 3 lagi terpental, 4 sudah sampai.
 */
class Gugur extends Arena
{
    public const KUNCI = 'gugur';

    public const WAKTU = 600;

    public const UKURAN = [26, 30];

    /** kode => [nama, ikon, aturan singkat, batas waktu (detik)] */
    public const BABAK = [
        'kucing' => ['Kucing Melek', '🐱', 'Lari ke garis akhir selagi kucingnya tidur. Begitu dia melek: DIAM! Yang gerak terpental.', 50],
        'jembatan' => ['Jembatan Biskuit', '🍪', 'Tiap baris ada satu biskuit rapuh. Kalau retak, cepat mundur atau pindah! Yang bertanda hijau pasti aman. Harus sampai ujung!', 75],
        'warna' => ['Lantai Warna', '🎨', 'Lari ke warna yang disebut sebelum lantai lainnya jatuh. Boleh dorong teman!', 90],
        'runtuh' => ['Lantai Runtuh', '🧱', 'Ubin yang diinjak langsung ambruk. Jangan berhenti jalan!', 60],
        'ring' => ['Final Dorong', '🥊', 'Ringnya makin kecil. Dorong semua orang sampai sisa kamu!', 110],
    ];

    public const TENGAH = [13, 15];

    public const LAMA_JEDA = 7;

    public const LAMA_USAI = 4;

    /** Waktu tambahan kalau belum ada yang sampai garis akhir */
    public const TAMBAH = 25;

    /** Kucing: garis akhir, ancang-ancang noleh, kelonggaran habis melek, batas goyang */
    public const GARIS = 4.5;

    public const NOLEH = 0.9;

    public const LONGGAR = 0.3;

    public const GOYANG = 0.22;

    /** Jembatan: baris, z mulai, panjang tiap baris */
    public const BARIS = 6;

    public const NYAWA = 3;

    /** Biskuit rapuh retak dulu segini lama sebelum ambruk: masih sempat mundur */
    public const RETAK_BISKUIT = 1.2;

    /** Garis finisnya di seberang, bukan di biskuit terakhir */
    public const UJUNG = 1.4;

    public const JEMBATAN = [22, 2.2];

    /** Lantai warna & runtuh sama-sama di kotak ini: [x, z, sisi] */
    public const LANTAI = [6, 8, 14];

    public const PETAK_WARNA = 7;

    public const LAMA_BOLONG = 1.6;

    public const PETAK_RUNTUH = 10;

    public const RETAK = 1.0;

    public const DORONG = 1.7;

    public const JEDA_DORONG = 1.1;

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $ids = $pemain->pluck('id')->shuffle()->values();
        $awal = $ids->mapWithKeys(fn ($id, $i) => [$id => [...self::tempat('kucing', $i, $ids->count()), M_PI]])->all();
        $this->buka($room, $awal, [
            'ke' => -1, 'jenis' => 'kucing', 'mode' => 'awal', 'sejak' => 0, 'sampai' => 0, 'isi' => [],
            'hidup' => $ids->all(), 'gugur' => [], 'status' => array_fill_keys($ids->all(), 1), 'nyawa' => array_fill_keys($ids->all(), self::NYAWA), 'antre' => [], 'oleh' => [],
            'catatan' => array_fill_keys($ids->all(), ['dorong' => 0, 'jatuhin' => 0, 'basah' => 0, 'joget' => 0, 'gugur' => null]),
        ], []);

        return null;
    }

    /** Tempat mulai orang ke-$i dari $n di babak $jenis */
    public static function tempat(string $jenis, int $i, int $n): array
    {
        if ($jenis === 'kucing' || $jenis === 'jembatan') {
            return [self::TENGAH[0] + ($i - ($n - 1) / 2) * ($jenis === 'kucing' ? 1.9 : 1.1), $jenis === 'kucing' ? 27.5 : 26];
        }
        $a = 2 * M_PI * $i / max(1, $n) + 0.3;

        return [self::TENGAH[0] + sin($a) * 4, self::TENGAH[1] + cos($a) * 4];
    }

    /** Kursi tribun buat yang gugur ke-$i */
    public static function tribun(int $i): array
    {
        return [$i % 2 ? 24.6 : 1.4, 11 + intdiv($i, 2) * 2.4];
    }

    public static function jari(float $lama): float
    {
        return max(1.0, 6.5 - max(0, $lama) * 0.07);
    }

    private static function siapkan(array &$s, float $kini): void
    {
        $kode = array_keys(self::BABAK);
        // Tinggal berdua (dari yang tadinya lebih): langsung final
        $s['ke'] = count($s['hidup']) <= 2 && count($s['p']) > 2 ? count($kode) - 1 : min($s['ke'] + 1, count($kode) - 1);
        $s['jenis'] = $kode[$s['ke']];
        $s['mode'] = 'jeda';
        $s['sejak'] = $kini;
        $s['sampai'] = $kini + self::LAMA_JEDA;
        $s['oleh'] = [];
        foreach ($s['antre'] as $k => [, $x, $z, $status]) {
            self::pindah($s, $k, $x, $z, $kini);
            $s['status'][$k] = $status;
        }
        $s['antre'] = [];
        foreach ($s['hidup'] as $i => $k) {
            self::pindah($s, $k, ...[...self::tempat($s['jenis'], $i, count($s['hidup'])), $kini]);
            $s['status'][$k] = 1;
            $s['nyawa'][$k] = self::NYAWA;
        }
        $s['isi'] = match ($s['jenis']) {
            'kucing' => ['lampu' => 'hijau', 't' => 0, 'jangkar' => []],
            'jembatan' => ['rapuh' => array_map(fn () => random_int(0, 1), range(1, self::BARIS)), 'pecah' => [], 'aman' => [], 'retak' => []],
            'warna' => ['putaran' => 0, 'sub' => 'cari', 't' => 0, 'target' => 0, 'pola' => '', 'jatuh' => [], 'awal' => count($s['hidup'])],
            'runtuh' => ['ubin' => [], 'awal' => count($s['hidup'])],
            default => [],
        };
        if ($s['jenis'] === 'warna') {
            $s['isi']['pola'] = implode('', array_map(fn () => random_int(0, 3), range(1, self::PETAK_WARNA ** 2)));
        }
    }

    protected static function langkah(array &$s, float $kini, ?int $id = null, ?string $aksi = null): void
    {
        foreach ($s['antre'] as $k => [$t, $x, $z, $status]) {
            if ($kini >= $t) {
                unset($s['antre'][$k]);
                self::pindah($s, $k, $x, $z, $kini);
                $s['status'][$k] = $status;
            }
        }
        if ($s['mode'] === 'awal' || ($s['mode'] === 'usai' && $kini >= $s['sampai'])) {
            self::siapkan($s, $kini);
        }
        if ($id && $aksi === 'joget' && self::pakai($s, $id, 'joget', $kini, 2)) {
            $s['catatan'][$id]['joget']++;
            self::catat($s, ['j' => 'joget', 'p' => $id]);
        }
        if ($s['mode'] === 'jeda' && $kini >= $s['sampai']) {
            $s['mode'] = 'main';
            $s['sejak'] = $kini;
            $s['sampai'] = $kini + self::BABAK[$s['jenis']][3];
            foreach ($s['hidup'] as $k) { // yang ngilang dihitung dari sini
                $s['p'][$k]['lihat'] = max($s['p'][$k]['lihat'], $kini - 6);
            }
            self::catat($s, ['j' => 'main']);
            if ($s['jenis'] === 'kucing') {
                $s['isi']['t'] = $kini + random_int(20, 35) / 10;
            } elseif ($s['jenis'] === 'warna') {
                self::acakWarna($s, $kini);
            }
        }
        if ($s['mode'] !== 'main') {
            return;
        }
        foreach ($s['hidup'] as $k) { // HP mati / keluar
            if ($kini - $s['p'][$k]['lihat'] > 12) {
                self::gugurkan($s, $k, $kini, 3);
                if ($s['tamat']) {
                    return;
                }
            }
        }
        $aktif = $id && ($s['status'][$id] ?? 0) === 1 && in_array($id, $s['hidup'], true) ? $id : null;
        if ($aktif && $aksi === 'dorong' && in_array($s['jenis'], ['warna', 'runtuh', 'ring'], true) && self::pakai($s, $id, 'dorong', $kini, self::JEDA_DORONG)) {
            self::dorong($s, $id, $kini);
        }
        self::{$s['jenis']}($s, $kini, $aktif);
    }

    private static function dorong(array &$s, int $id, float $kini): void
    {
        $p = $s['p'][$id];
        $kena = collect($s['hidup'])->filter(fn ($k) => $k !== $id && $s['status'][$k] === 1 && self::jarak($p, $s['p'][$k]) < self::DORONG)
            ->sortBy(fn ($k) => self::jarak($p, $s['p'][$k]))->first();
        if (! $kena) {
            self::catat($s, ['j' => 'luput', 'p' => $id]);

            return;
        }
        $q = $s['p'][$kena];
        $j = self::jarak($p, $q);
        [$x, $z] = $j > 0.05 ? [($q['x'] - $p['x']) / $j, ($q['z'] - $p['z']) / $j] : [sin($p['a']), cos($p['a'])];
        $s['oleh'][$kena] = [$id, $kini];
        $s['catatan'][$id]['dorong']++;
        self::catat($s, ['j' => 'dorong', 'p' => $id, 'k' => $kena, 'x' => round($x, 2), 'z' => round($z, 2)]);
    }

    /** $status: 2 jatuh, 3 terpental */
    private static function gugurkan(array &$s, int $id, float $kini, int $status): void
    {
        if ($s['tamat'] || ! in_array($id, $s['hidup'], true)) {
            return;
        }
        $s['hidup'] = array_values(array_diff($s['hidup'], [$id]));
        $s['status'][$id] = $status;
        $s['antre'][$id] = [$kini + 1.5, ...self::tribun(count($s['gugur'])), 0];
        $s['gugur'][] = $id;
        $s['catatan'][$id]['gugur'] = $s['ke'] + 1;
        [$oleh, $t] = $s['oleh'][$id] ?? [null, 0];
        $oleh = $kini - $t < 2.5 ? $oleh : null;
        if ($oleh) {
            $s['catatan'][$oleh]['jatuhin']++;
        }
        self::catat($s, ['j' => 'gugur', 'p' => $id, 'd' => $oleh]);
        self::cekJuara($s, $kini);
    }

    /** Sisa satu orang = juara. Di babak yang ada garis akhirnya, dia tetap harus sampai dulu. */
    private static function cekJuara(array &$s, float $kini): void
    {
        $n = count($s['hidup']);
        if ($s['tamat'] || $n > 1 || ($n === 1 && in_array($s['jenis'], ['kucing', 'jembatan'], true) && $s['status'][$s['hidup'][0]] !== 4)) {
            return;
        }
        $s['tamat'] = $kini;
        if ($n) {
            self::catat($s, ['j' => 'juara', 'p' => $s['hidup'][0]]);
        }
    }

    private static function usaikan(array &$s, float $kini): void
    {
        if ($s['tamat']) {
            return;
        }
        $s['mode'] = 'usai';
        $s['sejak'] = $kini;
        $s['sampai'] = $kini + self::LAMA_USAI;
        self::catat($s, ['j' => 'usai']);
    }

    /** Babak lari ke garis akhir: selesai kalau semua sampai, atau waktunya habis (yang belum sampai gugur). Belum ada yang sampai = waktunya ditambah. */
    private static function cekGaris(array &$s, float $kini, ?int $id, float $garis): void
    {
        if ($id && $s['status'][$id] === 1 && $s['p'][$id]['z'] <= $garis) {
            $s['status'][$id] = 4;
            self::catat($s, ['j' => 'sampai', 'p' => $id]);
            self::cekJuara($s, $kini);
        }
        if ($s['tamat']) {
            return;
        }
        $belum = array_values(array_filter($s['hidup'], fn ($k) => $s['status'][$k] !== 4));
        if ($belum && $kini < $s['sampai']) {
            return;
        }
        if (count($belum) === count($s['hidup'])) {
            $s['sampai'] = $kini + self::TAMBAH;
            self::catat($s, ['j' => 'tambah']);

            return;
        }
        foreach ($belum as $k) {
            self::gugurkan($s, $k, $kini, 3);
        }
        self::usaikan($s, $kini);
    }

    // ---------------------------------------------------------------- lima babaknya

    private static function kucing(array &$s, float $kini, ?int $id): void
    {
        $i = &$s['isi'];
        if ($i['lampu'] === 'hijau' && $kini >= $i['t']) {
            $i = [...$i, 'lampu' => 'noleh', 't' => $kini + self::NOLEH];
            self::catat($s, ['j' => 'noleh']);
        } elseif ($i['lampu'] === 'noleh' && $kini >= $i['t']) {
            $i = [...$i, 'lampu' => 'merah', 'mulai' => $i['t'], 't' => $kini + random_int(16, 28) / 10];
        } elseif ($i['lampu'] === 'merah' && $kini >= $i['t']) {
            $i = [...$i, 'lampu' => 'hijau', 't' => $kini + random_int(18, 42) / 10];
        }
        if ($id && $i['lampu'] === 'merah') {
            $p = $s['p'][$id];
            if ($p['w'] >= $i['mulai'] + self::LONGGAR) {
                $q = $i['jangkar'][$id] ?? null;
                if (! $q || $q[0] !== $i['mulai']) {
                    $i['jangkar'][$id] = [$i['mulai'], $p['x'], $p['z']];
                } elseif (hypot($p['x'] - $q[1], $p['z'] - $q[2]) > self::GOYANG) {
                    unset($i);
                    self::gugurkan($s, $id, $kini, 3);
                    if ($s['tamat']) {
                        return;
                    }
                    $id = null;
                }
            }
        }
        unset($i);
        self::cekGaris($s, $kini, $id, self::GARIS);
    }

    private static function jembatan(array &$s, float $kini, ?int $id): void
    {
        [$mulai, $panjang] = self::JEMBATAN;
        $akhir = $mulai - self::BARIS * $panjang;
        foreach ($s['isi']['retak'] as $b => $t) {
            if ($kini >= $t) {
                $s['isi']['pecah'][$b] = $s['isi']['rapuh'][$b];
            }
        }
        if ($id) {
            $p = $s['p'][$id];
            $baris = (int) floor(($mulai - $p['z']) / $panjang);
            $kolom = $p['x'] < self::TENGAH[0] ? 0 : 1;
            $diJembatan = $p['z'] < $mulai && $p['z'] > $akhir;
            if ($diJembatan && $s['isi']['rapuh'][$baris] !== $kolom) {
                $s['isi']['aman'][$baris] = $kolom; // sudah terbukti aman: ditandai buat semua orang
            }
            $rapuh = $diJembatan && $s['isi']['rapuh'][$baris] === $kolom;
            if ($rapuh && ! isset($s['isi']['retak'][$baris])) {
                $s['isi']['retak'][$baris] = $kini + self::RETAK_BISKUIT;
                self::catat($s, ['j' => 'retak', 'p' => $id]);
            } elseif ($rapuh && $p['w'] >= $s['isi']['retak'][$baris]) { // masih berdiri di situ waktu ambruk
                self::catat($s, ['j' => 'pecah', 'p' => $id]);
                $s['catatan'][$id]['basah']++;
                $s['nyawa'][$id]--;
                if ($s['nyawa'][$id] < 1 && count($s['hidup']) > 1) {
                    self::gugurkan($s, $id, $kini, 2);
                    if ($s['tamat']) {
                        return;
                    }
                } else {
                    $s['nyawa'][$id] = max(1, $s['nyawa'][$id]); // tinggal sendirian: boleh coba terus sampai ujung
                    $s['status'][$id] = 2;
                    $s['antre'][$id] = [$kini + 1.3, ...self::tempat('jembatan', (int) array_search($id, $s['hidup'], true), count($s['hidup'])), 1];
                }
            }
        }
        self::cekGaris($s, $kini, $id, $akhir - self::UJUNG);
    }

    private static function acakWarna(array &$s, float $kini): void
    {
        $i = &$s['isi'];
        $i['putaran']++;
        $i['target'] = random_int(0, 3);
        $lain = array_values(array_diff([0, 1, 2, 3], [$i['target']]));
        $petak = array_merge(array_fill(0, max(4, 13 - $i['putaran']), $i['target']), array_map(fn () => $lain[random_int(0, 2)], range(1, self::PETAK_WARNA ** 2)));
        $petak = array_slice($petak, 0, self::PETAK_WARNA ** 2);
        shuffle($petak);
        $i = [...$i, 'pola' => implode('', $petak), 'sub' => 'cari', 't' => $kini + max(1.8, 4.6 - 0.4 * $i['putaran']), 'jatuh' => []];
    }

    public static function petak(array $p, int $n): int
    {
        [$x, $z, $sisi] = self::LANTAI;
        $ke = fn ($v) => max(0, min($n - 1, (int) floor($v / ($sisi / $n))));

        return $ke($p['z'] - $z) * $n + $ke($p['x'] - $x);
    }

    /** Yang boleh gugur di babak ini: sepertiga orang, biar masih ada yang main di final */
    private static function kuota(array $s): bool
    {
        return $s['isi']['awal'] - count($s['hidup']) >= max(1, intdiv($s['isi']['awal'], 3));
    }

    private static function warna(array &$s, float $kini, ?int $id): void
    {
        if ($s['isi']['sub'] === 'cari' && $kini >= $s['isi']['t']) {
            $s['isi'] = [...$s['isi'], 'sub' => 'jatuh', 'mulai' => $s['isi']['t'], 't' => $kini + self::LAMA_BOLONG];
        }
        if ($s['isi']['sub'] !== 'jatuh') {
            return;
        }
        if ($id && $s['p'][$id]['w'] >= $s['isi']['mulai'] + 0.15 && (int) $s['isi']['pola'][self::petak($s['p'][$id], self::PETAK_WARNA)] !== $s['isi']['target']) {
            $s['status'][$id] = 2;
            $s['isi']['jatuh'][] = $id;
            self::catat($s, ['j' => 'jatuh', 'p' => $id]);
        }
        if ($kini < $s['isi']['t']) {
            return;
        }
        $jatuh = array_values(array_intersect($s['isi']['jatuh'], $s['hidup']));
        if ($jatuh && count($jatuh) === count($s['hidup'])) { // semua jatuh barengan: diulang
            foreach ($jatuh as $i => $k) {
                $s['antre'][$k] = [$kini, ...self::tempat('warna', $i, count($jatuh)), 1];
            }
            self::catat($s, ['j' => 'ulang']);
        } else {
            foreach ($jatuh as $k) {
                self::gugurkan($s, $k, $kini, 2);
            }
        }
        if ($s['tamat']) {
            return;
        }
        self::kuota($s) || $kini >= $s['sampai'] ? self::usaikan($s, $kini) : self::acakWarna($s, $kini);
    }

    private static function runtuh(array &$s, float $kini, ?int $id): void
    {
        $s['isi']['ubin'] = array_filter($s['isi']['ubin'], fn ($u) => $u[1] > $kini - 1);
        if ($id && $kini - $s['sejak'] > 1) {
            $p = $s['p'][$id];
            $n = self::petak($p, self::PETAK_RUNTUH);
            $u = $s['isi']['ubin'][$n] ?? null;
            if (! $u || $u[1] <= $p['w']) {
                // Makin lama, ubinnya makin lambat balik
                $s['isi']['ubin'][$n] = [$kini, $kini + self::RETAK + 3 + ($kini - $s['sejak']) * 0.35];
            } elseif ($p['w'] > $u[0] + self::RETAK + 0.12) {
                self::gugurkan($s, $id, $kini, 2);
            }
        }
        if (! $s['tamat'] && (self::kuota($s) || $kini >= $s['sampai'])) {
            self::usaikan($s, $kini);
        }
    }

    private static function ring(array &$s, float $kini, ?int $id): void
    {
        $tengah = ['x' => self::TENGAH[0], 'z' => self::TENGAH[1]];
        if ($id && self::jarak($s['p'][$id], $tengah) > self::jari($kini - $s['sejak']) + 0.12) {
            self::gugurkan($s, $id, $kini, 2);
        }
        if (! $s['tamat'] && $kini >= $s['sampai']) { // kelamaan: yang paling tengah menang
            $urut = $s['hidup'];
            usort($urut, fn ($a, $b) => self::jarak($s['p'][$b], $tengah) <=> self::jarak($s['p'][$a], $tengah));
            foreach (array_slice($urut, 0, -1) as $k) {
                self::gugurkan($s, $k, $kini, 2);
            }
        }
    }

    // ---------------------------------------------------------------- tampilan

    protected static function tampil(array $s, float $kini, int $id): array
    {
        $i = $s['isi'];
        // Yang rahasia nggak dikirim: kapan kucingnya noleh & biskuit mana yang rapuh
        $isi = match ($s['jenis']) {
            'kucing' => ['lampu' => $i['lampu'] ?? 'hijau', 't' => ($i['lampu'] ?? '') === 'noleh' ? round($i['t'], 3) : 0],
            'jembatan' => ['pecah' => (object) $i['pecah'], 'aman' => (object) $i['aman'], 'retak' => (object) array_map(fn ($t, $b) => [$i['rapuh'][$b], round($t, 2)], $i['retak'], array_keys($i['retak'])), 'baris' => array_keys($i['retak'])],
            'warna' => ['target' => $s['mode'] === 'main' ? $i['target'] : -1, 'pola' => $i['pola'], 'sub' => $i['sub'], 't' => round($i['t'], 3), 'putaran' => $i['putaran']],
            'runtuh' => ['ubin' => array_map(fn ($n, $u) => [$n, round($u[0], 2), round($u[1], 2)], array_keys($i['ubin']), $i['ubin'])],
            default => [],
        };

        return [
            ['babak' => $s['ke'] + 1, 'jenis' => $s['jenis'], 'mode' => $s['mode'], 'sejak' => round($s['sejak'], 3), 'sampai' => round($s['sampai'], 3), 'hidup' => count($s['hidup']), 'isi' => (object) $isi],
            collect($s['status'])->map(fn ($v, $k) => [$v, $s['nyawa'][$k]])->all(),
        ];
    }

    protected static function hasil(array $s): array
    {
        $juara = count($s['hidup']) === 1 ? $s['hidup'] : [];

        return [$juara ? 'juara' : 'seri', $juara, ['urutan' => [...$s['hidup'], ...array_reverse($s['gugur'])], 'catatan' => $s['catatan'], 'babak' => max(1, $s['ke'] + 1)]];
    }
}
