<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Pulau Pasang: terjun ke pulau, cari senjata mainan, jadi yang terakhir bertahan sebelum air laut nutup semuanya.
 *
 * Tiap HP ngitung badan & pelurunya sendiri lalu lapor siapa yang kena; server (cache) memeriksa dan yang ngurus darah, barang, air, dan pemenang.
 * Bot (id negatif) digerakkan salah satu HP, si "dalang". Kalau dia pergi, tugasnya pindah sendiri. Fase: main → hasil → selesai.
 */
class Pulau extends Aturan
{
    public const JEDA = 12;

    public const WAKTU = 350;

    public const WAKTU_HASIL = 8;

    public const HILANG = 15;

    public const DARAH = 100;

    public const HELM = 50;

    public const TEH = 45;

    /** Tembakan bot ke orang asli nggak sesakit aslinya */
    public const BOT_LEMBUT = 0.65;

    public const MAKS_TEH = 3;

    public const MAKS_LEMPAR = 4;

    /** Air pasang: [mulai naik, selesai naik, tinggi akhirnya], detik sejak terjun */
    public const AIR = [[55, 75, 1.5], [105, 125, 3.1], [155, 175, 4.8], [205, 225, 6.3], [260, 310, 9.2]];

    /** luka = pengurang darah (kepala ×1,5), jeda = detik antar tembakan, isi = peluru sekali isi, laju = m/detik, area = ledakan */
    public const SENJATA = [
        'busa' => ['nama' => 'Pistol busa', 'luka' => 15, 'jeda' => 0.27, 'isi' => 12, 'ulang' => 1.1, 'laju' => 52, 'sebar' => 0.012, 'jauh' => 60, 'jatuh' => 2],
        'jagung' => ['nama' => 'Senapan jagung', 'luka' => 8, 'jeda' => 0.1, 'isi' => 30, 'ulang' => 1.7, 'laju' => 56, 'sebar' => 0.032, 'jauh' => 45, 'jatuh' => 3, 'otomatis' => true],
        'semangka' => ['nama' => 'Pelontar semangka', 'luka' => 55, 'jeda' => 1.1, 'isi' => 3, 'ulang' => 2.3, 'laju' => 23, 'sebar' => 0.01, 'jauh' => 60, 'jatuh' => 11, 'area' => 3.4],
        'jitu' => ['nama' => 'Ketapel jitu', 'luka' => 60, 'jeda' => 1.25, 'isi' => 4, 'ulang' => 2.1, 'laju' => 95, 'sebar' => 0.002, 'jauh' => 110, 'jatuh' => 3, 'zum' => true],
        'petasan' => ['nama' => 'Petasan', 'luka' => 60, 'jeda' => 0.9, 'isi' => 1, 'ulang' => 0, 'laju' => 15, 'sebar' => 0, 'jauh' => 45, 'jatuh' => 13, 'area' => 3.8],
    ];

    /** Isi tumpukan barang, dikocok lalu dibagi ke titik-titiknya */
    private const TUMPUKAN = ['busa' => 13, 'jagung' => 12, 'semangka' => 6, 'jitu' => 7, 'helm' => 7, 'teh' => 9, 'petasan' => 6];

    private const NAMA_BOT = ['Bot Cireng', 'Bot Klepon', 'Bot Cilok', 'Bot Bakwan', 'Bot Seblak', 'Bot Lemper', 'Bot Risol', 'Bot Combro'];

    public const MODE = [
        'solo' => ['nama' => 'Sendiri-sendiri', 'emoji' => '🙋', 'ket' => 'Semua lawan semua, sisa satu menang'],
        'tim' => ['nama' => 'Berdua', 'emoji' => '👯', 'ket' => 'Tim isi dua orang, dibagi acak'],
    ];

    public const BOT = [
        0 => ['nama' => 'Tanpa bot', 'emoji' => '🚫', 'ket' => 'Cuma kalian'],
        6 => ['nama' => 'Genapin jadi 6', 'emoji' => '🤖', 'ket' => 'Pas buat main bertiga atau berempat'],
        8 => ['nama' => 'Genapin jadi 8', 'emoji' => '🤖', 'ket' => 'Lebih rusuh'],
    ];

    public static function pilihan(GameRoom $room): array
    {
        return array_merge(['mode' => 'solo', 'bot' => 6], $room->isi('pulau', []));
    }

    public static function pilih(GameRoom $room, string $apa, string $nilai): void
    {
        if (($apa === 'mode' && isset(self::MODE[$nilai])) || ($apa === 'bot' && isset(self::BOT[(int) $nilai]))) {
            $room->update(['data' => array_merge($room->data ?? [], ['pulau' => [$apa => $apa === 'bot' ? (int) $nilai : $nilai] + self::pilihan($room)])]);
        }
    }

    public static function namaBot(int $id): string
    {
        return self::NAMA_BOT[(-$id - 1) % count(self::NAMA_BOT)];
    }

    public static function gudang(): Repository
    {
        return Umpet::gudang();
    }

    public static function token(GameRoom $room, int $pemain): string
    {
        $tok = hash_hmac('sha256', "pulau:{$room->id}:$pemain:".$room->isi('mulai_at', ''), (string) config('app.key'));
        self::gudang()->put("pulau:tok:$tok", [$room->id, $pemain, $room->isi('mulai_at', '')], now()->addHours(6));

        return $tok;
    }

    public static function pemilik(mixed $tok): ?array
    {
        return is_string($tok) ? self::gudang()->get("pulau:tok:$tok") : null;
    }

    public static function info(int $room): array
    {
        return self::gudang()->get("pulau:info:$room", []);
    }

    private static function ubah(int $room, callable $f): array
    {
        return self::gudang()->lock("pulau:kunci:$room", 5)->betweenBlockedAttemptsSleepFor(8)->block(3, function () use ($room, $f) {
            $info = self::info($room);
            if ($info && $baru = $f($info)) {
                self::gudang()->put("pulau:info:$room", $info = $baru, now()->addHours(2));
            }

            return $info;
        });
    }

    public static function posisi(int $room, array $ids): array
    {
        return array_filter(collect($ids)->mapWithKeys(fn ($id) => [$id => self::gudang()->get("pulau:pos:$room:$id")])->all());
    }

    public static function simpanPosisi(int $room, int $id, array $pos): void
    {
        self::gudang()->put("pulau:pos:$room:$id", $pos, now()->addHours(2));
    }

    /** Tinggi air laut $d detik setelah terjun (hitungan yang sama ada di pulau3d.js) */
    public static function air(float $d): float
    {
        $h = 0.0;
        foreach (self::AIR as [$a, $b, $t]) {
            if ($d <= $a) {
                break;
            }
            $h += ($t - $h) * min(1, ($d - $a) / ($b - $a));
        }

        return $h;
    }

    /** Majukan keadaan bareng (maks ±8×/detik), sekalian proses aksi: [[siapa, nama, …isi], …] */
    public static function lapor(int $room, int $id, array $info, array $aksi = []): array
    {
        if (! $aksi && microtime(true) - $info['detak'] < 0.12) {
            return $info;
        }

        return self::ubah($room, function ($i) use ($room, $id, $aksi) {
            $t = microtime(true);
            if ($i['usai'] !== null || $t < $i['hijau']) {
                return null;
            }
            $dt = min(1, max(0, $t - max($i['detak'], $i['hijau'])));
            $i['detak'] = $t;
            $pos = self::posisi($room, $i['ids']);
            foreach ($aksi as $a) {
                $siapa = (int) $a[0];
                if ($siapa === $id || ($siapa < 0 && $id === $i['dalang'] && isset($i['hp'][$siapa]))) {
                    self::laku($i, $pos, $siapa, (string) $a[1], array_slice($a, 2), $t);
                }
            }
            self::maju($i, $pos, $t, $dt);

            return $i;
        });
    }

    private static function jarak(?array $a, ?array $b): float
    {
        return $a && $b ? hypot($a['x'] - $b['x'], $a['z'] - $b['z']) : 999;
    }

    private static function taruh(array &$i, string $jenis, float $x, float $y, float $z): void
    {
        $i['barang'][] = [$jenis, round($x, 2), round($y, 2), round($z, 2)];
        $i['bv']++;
    }

    private static function laku(array &$i, array $pos, int $id, string $nama, array $isi, float $t): void
    {
        $aku = $pos[$id] ?? null;
        $n = is_numeric($isi[0] ?? null) ? (int) $isi[0] : 0;
        if (! $aku || ! isset($i['hp'][$id])) {
            return;
        }
        if ($nama === 'suplai') { // camar: sekali aja, jatuh di dekat orang yang lagi ditonton
            if ($i['hp'][$id] <= 0 && empty($i['camar'][$id]) && ($i['hp'][$n] ?? 0) > 0 && isset($pos[$n])) {
                $i['camar'][$id] = 1;
                $s = random_int(0, 628) / 100;
                self::taruh($i, 'suplai', $pos[$n]['x'] + cos($s) * 2.5, $pos[$n]['y'], $pos[$n]['z'] + sin($s) * 2.5);
            }

            return;
        }
        if ($nama === 'kena') {
            self::kena($i, $pos, $id, $n, (string) ($isi[1] ?? ''), is_numeric($isi[2] ?? null) ? (float) $isi[2] : 1, ! empty($isi[3]), $t);

            return;
        }
        if ($i['hp'][$id] <= 0) {
            return;
        }
        if ($nama === 'minum' && $i['teh'][$id] > 0 && $i['hp'][$id] < self::DARAH && $t > ($i['laju'][$id]['teh'] ?? 0)) {
            $i['laju'][$id]['teh'] = $t + 1;
            $i['teh'][$id]--;
            $i['hp'][$id] = min(self::DARAH, $i['hp'][$id] + self::TEH);
        } elseif ($nama === 'lempar' && $i['lempar'][$id] > 0) {
            $i['lempar'][$id]--;
            $i['ledak'][$id][] = $t; // petasan yang masih boleh melukai
        } elseif ($nama === 'ambil' && isset($i['barang'][$n]) && hypot($i['barang'][$n][1] - $aku['x'], $i['barang'][$n][3] - $aku['z']) < 4) {
            self::ambil($i, $id, $n, (int) ! empty($isi[1]), $aku);
        }
    }

    private static function ambil(array &$i, int $id, int $n, int $slot, array $aku): void
    {
        [$j, $x, $y, $z] = $i['barang'][$n];
        $punya = $i['senjata'][$id];
        if (isset(self::SENJATA[$j]) && $j !== 'petasan') {
            if (in_array($j, $punya, true)) {
                return;
            }
            $kosong = array_search(null, $punya, true);
            $slot = $kosong === false ? $slot : $kosong;
            $lama = $punya[$slot];
            $i['senjata'][$id][$slot] = $j;
            unset($i['barang'][$n]);
            $i['bv']++;
            if ($lama) {
                self::taruh($i, $lama, $x, $y, $z);
            }

            return;
        }
        if ($j === 'helm' && $i['helm'][$id] < self::HELM) {
            $i['helm'][$id] = self::HELM;
        } elseif ($j === 'teh' && $i['teh'][$id] < self::MAKS_TEH) {
            $i['teh'][$id]++;
        } elseif ($j === 'petasan' && $i['lempar'][$id] < self::MAKS_LEMPAR) {
            $i['lempar'][$id] = min(self::MAKS_LEMPAR, $i['lempar'][$id] + 2);
        } elseif ($j === 'suplai') {
            $i['helm'][$id] = self::HELM;
            $i['teh'][$id] = min(self::MAKS_TEH, $i['teh'][$id] + 2);
            $i['lempar'][$id] = min(self::MAKS_LEMPAR, $i['lempar'][$id] + 2);
        } else {
            return;
        }
        unset($i['barang'][$n]);
        $i['bv']++;
    }

    private static function kena(array &$i, array $pos, int $id, int $target, string $j, float $nilai, bool $kepala, float $t): void
    {
        $s = self::SENJATA[$j] ?? null;
        $area = isset($s['area']);
        if (! $s || ($i['hp'][$target] ?? 0) <= 0 || ! isset($pos[$target]) || self::jarak($pos[$id], $pos[$target]) > $s['jauh'] + 8) {
            return;
        }
        if ($target === $id ? ! $area : $i['tim'][$id] === $i['tim'][$target]) {
            return;
        }
        if ($j === 'petasan') { // cuma yang beneran dilempar barusan
            if (! array_filter($i['ledak'][$id] ?? [], fn ($w) => $t - $w < 5)) {
                return;
            }
        } elseif ($i['hp'][$id] > 0 ? ! in_array($j, $i['senjata'][$id], true) : $t - ($i['gugur'][$id] ?? 0) > 1.5) {
            return; // peluru yang sudah terbang waktu penembaknya gugur masih dihitung
        }
        // jatah tembakan: nggak bisa lebih cepat dari senjatanya (ledakan boleh kena beberapa orang sekaligus)
        $kunci = $area ? "$j:$target" : $j;
        $jatah = max($i['laju'][$id][$kunci] ?? 0, $t - 1.2);
        if ($jatah > $t) {
            return;
        }
        $i['laju'][$id][$kunci] = $jatah + $s['jeda'] * 0.85;
        $luka = $s['luka'] * ($area ? max(0.2, min(1, $nilai)) : ($kepala ? 1.5 : 1)) * ($target === $id ? 0.5 : 1);
        $luka *= $id < 0 && $target > 0 ? self::BOT_LEMBUT : 1;
        self::lukai($i, $pos, $target, $luka, $id, $j, $t, $kepala);
    }

    private static function lukai(array &$i, array $pos, int $target, float $luka, int $dari, string $j, float $t, bool $kepala = false): void
    {
        $tahan = $j === 'air' ? 0 : min($i['helm'][$target], $luka * 0.6);
        $i['helm'][$target] = round($i['helm'][$target] - $tahan, 1);
        $sisa = max(0, $i['hp'][$target] - ($luka - $tahan));
        $nyata = $i['hp'][$target] - $sisa;
        $i['hp'][$target] = round($sisa, 2);
        if ($j !== 'air') {
            $i['kena'][] = [++$i['no'], $target, $dari, (int) round($luka), (int) $kepala, (int) isset(self::SENJATA[$j]['area'])];
            $i['kena'] = array_slice($i['kena'], -14);
            if ($dari !== $target) {
                $i['akhir'][$target] = [$dari, $t];
                $i['luka'][$dari] = round(($i['luka'][$dari] ?? 0) + $nyata, 1);
            }
        }
        if ($sisa <= 0) {
            [$oleh, $w] = $i['akhir'][$target] ?? [0, 0];
            self::gugur($i, $pos, $target, $dari && $dari !== $target ? $dari : ($t - $w < 9 ? $oleh : 0), $j, $t);
        }
    }

    private static function gugur(array &$i, array $pos, int $id, int $oleh, string $j, float $t): void
    {
        $i['hp'][$id] = 0;
        $i['gugur'][$id] = $t;
        $i['mati'][] = [$id, $oleh, $j];
        if ($oleh) {
            $i['bunuh'][$oleh] = ($i['bunuh'][$oleh] ?? 0) + 1;
        }
        if ($p = $pos[$id] ?? null) { // barangnya berserakan
            $isi = [...array_filter($i['senjata'][$id]), ...($i['teh'][$id] ? ['teh'] : []), ...($i['lempar'][$id] ? ['petasan'] : [])];
            foreach ($isi as $n => $b) {
                self::taruh($i, $b, $p['x'] + cos($n * 1.9) * 0.9, $p['y'] + 0.05, $p['z'] + sin($n * 1.9) * 0.9);
            }
        }
        $i['senjata'][$id] = [null, null];
        $i['teh'][$id] = $i['lempar'][$id] = $i['helm'][$id] = 0;
    }

    private static function maju(array &$i, array $pos, float $t, float $dt): void
    {
        // dalang: yang nggerakin bot. Pindah kalau HP-nya putus atau layarnya ditinggal
        $siap = fn ($id) => isset($pos[$id]) && $t - $pos[$id]['w'] < 2.5 && ! ($pos[$id]['m'] ?? 0);
        if (min($i['ids']) < 0 && ! $siap($i['dalang'])) {
            $i['dalang'] = collect($i['ids'])->filter(fn ($id) => $id > 0 && $siap($id))->sortByDesc(fn ($id) => $pos[$id]['w'])->first() ?? $i['dalang'];
        }
        $d = $t - $i['hijau'];
        $air = self::air($d);
        foreach ($i['hp'] as $id => $hp) {
            if ($hp > 0 && $air > 0.2 && isset($pos[$id]) && $pos[$id]['y'] < $air - 0.55) {
                self::lukai($i, $pos, $id, $dt * (6 + $air * 1.1), 0, 'air', $t);
            }
        }
        self::cekUsai($i, $d > self::WAKTU);
    }

    /** Tinggal satu tim, semua orang asli gugur, atau waktunya habis */
    private static function cekUsai(array &$i, bool $paksa = false): void
    {
        $sisa = array_keys(array_filter($i['hp'], fn ($h) => $h > 0));
        $tim = array_unique(array_map(fn ($id) => $i['tim'][$id], $sisa));
        if ($i['usai'] !== null || (! $paksa && count($tim) > 1 && max($sisa) > 0)) {
            return;
        }
        if ($sisa) {
            usort($sisa, fn ($a, $b) => [$i['hp'][$b], $i['bunuh'][$b] ?? 0] <=> [$i['hp'][$a], $i['bunuh'][$a] ?? 0]);
        }
        $i['usai'] = $i['tim'][$sisa[0] ?? end($i['mati'])[0]];
    }

    // ---------------------------------------------------------------- aturan

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $ids = $pemain->pluck('id')->shuffle()->values()->all();
        $pilih = self::pilihan($room);
        $jumlah = max(count($ids), count($ids) < 2 ? max(6, $pilih['bot']) : $pilih['bot']);
        for ($n = 1; count($ids) < $jumlah; $n++) {
            $ids[] = -$n;
        }
        $berdua = $pilih['mode'] === 'tim' && count($ids) > 2;
        shuffle($ids);
        $tim = [];
        foreach ($ids as $n => $id) {
            $tim[$id] = $berdua ? intdiv($n, 2) : $n;
        }
        $mulai = now()->toIso8601String().'-'.random_int(100, 999);
        $muncul = [];
        foreach ($ids as $n => $id) {
            self::gudang()->forget("pulau:pos:{$room->id}:$id");
            $s = ($berdua ? intdiv($n, 2) * 2 + ($n % 2) * 0.25 : $n) / count($ids) * 2 * M_PI + 0.4;
            $muncul[$id] = [round(cos($s) * 34, 2), 44, round(sin($s) * 34, 2)];
        }
        $semua = fn ($v) => array_fill_keys($ids, $v);
        self::gudang()->put("pulau:info:{$room->id}", [
            'main' => $mulai, 'ids' => $ids, 'tim' => $tim, 'berdua' => $berdua, 'hijau' => round(microtime(true) + self::JEDA, 3), 'detak' => 0, 'usai' => null, 'dalang' => max($ids),
            'hp' => $semua(self::DARAH), 'helm' => $semua(0), 'senjata' => $semua([null, null]), 'teh' => $semua(0), 'lempar' => $semua(0), 'laju' => [], 'ledak' => [], 'akhir' => [], 'gugur' => [], 'camar' => [],
            'barang' => self::sebar(), 'bv' => 1, 'mati' => [], 'kena' => [], 'no' => 0, 'bunuh' => [], 'luka' => [], 'muncul' => $muncul,
        ], now()->addHours(2));
        $room->fase('main', ['mulai_at' => $mulai, 'urutan' => $ids, 'pulau' => $pilih, 'hasil' => null]);

        return null;
    }

    /** Titik barangnya dari peta (blender/pulau_peta.py) */
    public static function titik(): array
    {
        return json_decode(file_get_contents(resource_path('js/components/model/pulau-peta.json')), true)['barang'];
    }

    private static function sebar(): array
    {
        $isi = [];
        foreach (self::TUMPUKAN as $j => $n) {
            array_push($isi, ...array_fill(0, $n, $j));
        }
        shuffle($isi);

        return array_map(fn ($p, $n) => [$isi[$n % count($isi)], $p[0], $p[1], $p[2]], $t = self::titik(), array_keys($t));
    }

    public static function batas(GameRoom $room): Carbon
    {
        return $room->fase_at->copy()->addSeconds($room->fase === 'main' ? self::JEDA + self::WAKTU + 3 : self::WAKTU_HASIL);
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void {}

    public function lanjut(GameRoom $room): void
    {
        if ($room->fase === 'main') {
            $info = self::ubah($room->id, function ($i) {
                self::cekUsai($i, true);

                return $i;
            });
            $juara = array_keys(array_filter($info['tim'] ?? [], fn ($n) => $n === $info['usai']));
            $urut = array_values(array_unique([...$juara, ...collect($info['hp'] ?? [])->filter(fn ($h) => $h > 0)->sortDesc()->keys(), ...array_reverse(array_column($info['mati'] ?? [], 0))]));
            $room->fase('hasil', ['hasil' => ['juara' => $juara, 'urut' => $urut, 'bunuh' => $info['bunuh'] ?? [], 'luka' => $info['luka'] ?? [], 'tim' => $info['tim'] ?? [], 'berdua' => $info['berdua'] ?? false]]);
        } else {
            $room->selesai('pulau', array_values(array_intersect($room->isi('hasil', [])['juara'] ?? [], $room->aktif()->pluck('id')->all())));
        }
    }

    public function periksa(GameRoom $room): void
    {
        if ($room->fase === 'main' && $info = self::info($room->id)) {
            $t = microtime(true);
            if ($t > $info['hijau'] + self::HILANG) { // yang pergi dianggap gugur
                $aktif = $room->aktif()->pluck('id')->all();
                $pos = self::posisi($room->id, $info['ids']);
                $hilang = array_filter($info['ids'], fn ($id) => $id > 0 && $info['hp'][$id] > 0 && (! in_array($id, $aktif, true) || $t - ($pos[$id]['w'] ?? $info['hijau']) > self::HILANG));
                if ($hilang) {
                    $info = self::ubah($room->id, function ($i) use ($hilang, $pos, $t) {
                        foreach ($hilang as $id) {
                            $i['hp'][$id] > 0 && self::gugur($i, $pos, $id, 0, 'pergi', $t);
                        }
                        self::cekUsai($i);

                        return $i;
                    });
                }
            }
            if (self::lapor($room->id, 0, $info)['usai'] !== null) {
                $this->lanjut($room);

                return;
            }
        }
        if (now()->gte(self::batas($room))) {
            $this->lanjut($room);
        }
    }
}
