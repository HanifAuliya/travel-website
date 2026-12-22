<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Jangan Ketahuan Bos: karyawan santai diam-diam (tahan tombol), bos sesekali menoleh.
 *
 * Fase: siap → kerja → selesai. Keadaan main di cache (bukan database), dihitung malas tiap ada HP yang lapor.
 * HP melapor "lagi nahan tombol apa" plus jam kejadiannya, jadi yang sinyalnya lambat nggak dirugikan (maks TELAT detik).
 */
class Bos extends Aturan
{
    public const WAKTU_SIAP = 15;

    public const WAKTU_KERJA = 240;

    /** kunci => [nama, emoji, poin per detik, detik buat balik kerja setelah tombol dilepas] */
    public const SANTAI = ['hp' => ['Main HP', '📱', 2, 0.15], 'ngemil' => ['Ngemil', '🍜', 3, 0.45], 'tidur' => ['Tidur', '😴', 5, 0.7]];

    /** kunci => [nama, emoji, detik memutar badan, detik melihat, jeda pakai lagi] */
    public const GERAK = ['tengok' => ['Tengok', '👀', 1.1, 2.2, 0], 'kilat' => ['Kilat', '⚡', 0.65, 1.6, 25], 'palsu' => ['Pura-pura', '🙃', 0.5, 0, 0]];

    /** Gerakan bos baru mulai sekian detik setelah dipencet, biar kelihatan barengan di semua HP. */
    public const ANCANG = 0.3;

    public const BALIK = 0.5;

    public const TOLERANSI = 0.15;

    public const TELAT = 1.0;

    public const DENDA = 10;

    public const LAMA_MARAH = 4;

    public const JEDA_LEMPAR = 12;

    public const TERBANG = 0.7;

    public const KAGET = 1.0;

    /** Bos menang kalau nangkep sekian kali per karyawan. */
    public const TARGET = 3;

    /** Bos pemain hilang sekian detik → diganti komputer. */
    private const BOS_HILANG = 6;

    /** Makin lama ditahan makin besar: 3 detik pertama ×1, 3 detik berikutnya ×1,5, sesudahnya ×2. */
    public static function nilai(string $akt, float $lama): int
    {
        return (int) floor(self::SANTAI[$akt][2] * (min($lama, 3) + 1.5 * max(0, min($lama - 3, 3)) + 2 * max(0, $lama - 6)) + 0.001);
    }

    // ---------------------------------------------------------------- cache

    public static function gudang(): Repository
    {
        return Umpet::gudang();
    }

    private static function kini(): float
    {
        return now()->getPreciseTimestamp(3) / 1000;
    }

    public static function token(GameRoom $room, int $pemain): string
    {
        $tok = hash_hmac('sha256', "bos:{$room->id}:$pemain:" . $room->isi('mulai_at', ''), (string) config('app.key'));
        self::gudang()->put("bos:tok:$tok", [$room->id, $pemain, $room->isi('mulai_at')], now()->addHours(3));

        return $tok;
    }

    public static function keadaan(int $room): ?array
    {
        return self::gudang()->get("bos:isi:$room");
    }

    private static function ubah(int $room, Closure $f): ?array
    {
        return self::gudang()->lock("bos:kunci:$room", 5)->betweenBlockedAttemptsSleepFor(8)->block(3, function () use ($room, $f) {
            $s = self::keadaan($room);
            if ($s) {
                $f($s);
                self::gudang()->put("bos:isi:$room", $s, now()->addHours(3));
            }

            return $s;
        });
    }

    // ---------------------------------------------------------------- fase (Livewire)

    /** Host milih siapa bosnya: 'pemain' (gantian) atau 'komputer'. */
    public static function pilihBos(GameRoom $room, string $siapa): void
    {
        if (in_array($siapa, ['pemain', 'komputer'], true)) {
            $room->update(['data' => array_merge($room->data ?? [], ['bos_sesi' => array_merge($room->isi('bos_sesi', []), ['pilih' => $siapa])])]);
        }
    }

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $sesi = array_merge(['pilih' => 'pemain', 'kali' => []], $room->isi('bos_sesi', []));
        $ids = $pemain->pluck('id');
        $bos = 0;
        if ($sesi['pilih'] === 'pemain') {
            $bos = $ids->shuffle()->sortBy(fn ($id) => $sesi['kali'][$id] ?? 0)->first();
            $sesi['kali'][$bos] = ($sesi['kali'][$bos] ?? 0) + 1;
        }
        $karyawan = $ids->reject(fn ($id) => $id === $bos)->shuffle()->values()->all();
        $mulaiAt = now()->toIso8601String();
        $kini = self::kini();
        self::gudang()->put("bos:isi:{$room->id}", [
            'main' => $mulaiAt, 'mulai' => null, 'bos' => $bos, 'lihat_bos' => $kini, 'lagi' => 0, 'tengok' => [], 'bebas' => 0, 'kilat' => 0, 'tangkap' => 0, 'no' => 0, 'kejadian' => [],
            'w' => array_fill_keys($karyawan, [
                'akt' => null, 'sejak' => 0, 'lepas' => null, 'selesai' => null, 'w' => 0, 'lihat' => $kini, 'bank' => 0, 'marah' => 0, 'tahan' => false, 'kena' => 0, 'lempar' => 0,
                'catatan' => ['hp' => 0, 'ngemil' => 0, 'tidur' => 0, 'kali' => 0, 'lempar' => 0],
            ]),
        ], now()->addHours(3));
        $room->fase('siap', ['mulai_at' => $mulaiAt, 'bos' => $bos, 'karyawan' => $karyawan, 'bos_sesi' => $sesi, 'hasil' => null]);

        return null;
    }

    public static function batas(GameRoom $room): Carbon
    {
        return $room->fase_at->copy()->addSeconds($room->fase === 'siap' ? self::WAKTU_SIAP : self::WAKTU_KERJA);
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void
    {
        // Semua aksi lewat BosGerakController
    }

    public function lanjut(GameRoom $room): void
    {
        if ($room->fase === 'siap') {
            $room->fase('kerja');
            self::ubah($room->id, function (&$s) {
                $s['mulai'] = self::kini();
                $s['lagi'] = $s['mulai'] + 4;
            });

            return;
        }
        $s = self::ubah($room->id, function (&$s) {
            $kini = self::kini();
            self::proses($s, $kini);
            foreach ($s['w'] as &$p) { // jam pulang: yang lagi santai tetap dihitung
                if ($p['akt']) {
                    $lama = ($p['lepas'] ?? $kini) - $p['sejak'];
                    $p['bank'] += self::nilai($p['akt'], $lama);
                    $p['catatan'][$p['akt']] += round($lama, 1);
                    $p['akt'] = null;
                }
            }
            unset($p);
            $s['mulai'] = null;
        });
        $aktif = $room->aktif()->pluck('id')->all();
        $bank = array_map(fn ($p) => $p['bank'], $s['w'] ?? []);
        $target = self::target($s ?? ['w' => []]);
        $bos = $s['bos'] ?? 0;
        $room->forceFill(['data' => array_merge($room->data, ['hasil' => [
            'bank' => $bank, 'tangkap' => $s['tangkap'] ?? 0, 'target' => $target, 'catatan' => array_map(fn ($p) => $p['catatan'], $s['w'] ?? []),
        ]])]);
        if ($bos && in_array($bos, $aktif, true) && $s['tangkap'] >= $target) {
            $room->selesai('bos', [$bos]);

            return;
        }
        $ikut = array_intersect_key($bank, array_flip($aktif));
        $top = $ikut ? max($ikut) : 0;
        $room->selesai($top > 0 ? 'karyawan' : 'seri', $top > 0 ? array_keys($ikut, $top, true) : []);
    }

    public function periksa(GameRoom $room): void
    {
        if (now()->gte(self::batas($room))) {
            $this->lanjut($room);
        }
    }

    // ---------------------------------------------------------------- jalannya permainan

    public static function target(array $s): int
    {
        return self::TARGET * max(1, count($s['w']));
    }

    private static function catat(array &$s, array $k): void
    {
        $s['no']++;
        $s['kejadian'] = array_slice([...$s['kejadian'], ['n' => $s['no'], ...$k]], -10);
    }

    private static function gerakBos(array &$s, string $jenis, float $kini): float
    {
        [, , $putar, $lihat, $jeda] = self::GERAK[$jenis];
        $mulai = $kini + self::ANCANG;
        $a = $mulai + $putar;
        $b = $a + $lihat;
        $akhir = $b + self::BALIK;
        $s['no']++;
        $s['tengok'] = array_slice([...$s['tengok'], ['n' => $s['no'], 'j' => $jenis, 's' => $mulai, 'a' => $a, 'b' => $b, 'e' => $akhir]], -3);
        $s['bebas'] = $akhir + ($jenis === 'palsu' ? 0.4 : 1);
        if ($jeda) {
            $s['kilat'] = $akhir + $jeda;
        }

        return $akhir;
    }

    /** Majukan semuanya sampai $kini: bos komputer, yang ketahuan, yang selamat balik kerja. */
    private static function proses(array &$s, float $kini): void
    {
        if (! $s['bos'] || $kini - $s['lihat_bos'] > self::BOS_HILANG) {
            if ($kini >= $s['lagi'] && $kini >= $s['bebas']) {
                $d = random_int(1, 100);
                $akhir = self::gerakBos($s, $d <= 60 ? 'tengok' : ($d <= 78 && $kini >= $s['kilat'] ? 'kilat' : 'palsu'), $kini);
                $s['lagi'] = $akhir + random_int(12, 75) / 10;
            }
        }
        foreach ($s['w'] as $id => &$p) {
            if (! $p['akt']) {
                continue;
            }
            if ($p['selesai'] === null && $kini - $p['lihat'] > 1.5) { // HP-nya putus: anggap dilepas pas terakhir kelihatan
                $p['lepas'] = max($p['w'], $p['sejak']);
                $p['selesai'] = $p['lepas'] + self::SANTAI[$p['akt']][3];
            }
            foreach ($s['tengok'] as $t) {
                $kena = max($t['a'], $p['sejak']) + self::TOLERANSI;
                if ($kena < $t['b'] && ($p['selesai'] ?? $p['w']) > $kena) {
                    $hilang = self::nilai($p['akt'], max(0, $kena - $p['sejak'])) + min($p['bank'], self::DENDA);
                    self::catat($s, ['j' => 'marah', 'p' => $id, 'a' => $p['akt'], 'nilai' => $hilang]);
                    $s['tangkap']++;
                    $p['bank'] = max(0, $p['bank'] - self::DENDA);
                    $p['catatan']['kali']++;
                    $p['marah'] = $kini + self::LAMA_MARAH;
                    $p['akt'] = null;
                    $p['tahan'] = true; // harus lepas tombol dulu
                    continue 2;
                }
            }
            if ($p['selesai'] !== null && $kini >= $p['selesai']) {
                $lama = $p['lepas'] - $p['sejak'];
                $n = self::nilai($p['akt'], $lama);
                $p['bank'] += $n;
                $p['catatan'][$p['akt']] += round($lama, 1);
                if ($n > 0) {
                    self::catat($s, ['j' => 'aman', 'p' => $id, 'nilai' => $n]);
                }
                $p['akt'] = null;
            }
        }
    }

    /**
     * Laporan satu HP. Karyawan: $akt = tombol yang lagi ditahan (null = kerja) pada jam $w. $aksi: lempar.
     * Bos: $aksi = tengok | kilat | palsu.
     */
    public static function lapor(int $room, int $id, ?float $w, ?string $akt, ?string $aksi = null): ?array
    {
        return self::ubah($room, function (&$s) use ($id, $w, $akt, $aksi) {
            $kini = self::kini();
            if ($id === $s['bos']) {
                $s['lihat_bos'] = $kini;
            }
            if (! $s['mulai']) {
                return;
            }
            if ($id === $s['bos'] && isset(self::GERAK[$aksi]) && $kini >= $s['bebas'] && ($aksi !== 'kilat' || $kini >= $s['kilat'])) {
                self::gerakBos($s, $aksi, $kini);
            }
            $w = max($s['mulai'], $kini - self::TELAT, min($kini, $w ?? $kini));
            if (isset($s['w'][$id])) {
                $p = &$s['w'][$id];
                $p['lihat'] = $kini;
                if ($w >= $p['w']) { // laporan yang nyampenya kebalik urutannya diabaikan
                    if ($p['akt'] && $p['selesai'] === null && $akt !== $p['akt']) {
                        $p['lepas'] = max($w, $p['sejak']);
                        // Lagi kaget kena lempar kertas: telat balik kerja
                        $mulaiBalik = $p['kena'] && $p['lepas'] >= $p['kena'] ? max($p['lepas'], $p['kena'] + self::KAGET) : $p['lepas'];
                        $p['selesai'] = $mulaiBalik + self::SANTAI[$p['akt']][3];
                    }
                    $p['w'] = $w;
                    if ($akt === null) {
                        $p['tahan'] = false;
                    }
                }
                unset($p);
            }
            self::proses($s, $kini);
            if (! isset($s['w'][$id])) {
                return;
            }
            $p = &$s['w'][$id];
            if (! $p['akt'] && isset(self::SANTAI[$akt]) && ! $p['tahan'] && $kini >= $p['marah'] && $w >= $p['w']) {
                $p = array_merge($p, ['akt' => $akt, 'sejak' => max($w, $p['marah'], $p['selesai'] ?? 0), 'lepas' => null, 'selesai' => null, 'kena' => 0]);
            }
            if ($aksi === 'lempar' && $kini >= $p['lempar'] && $kini >= $p['marah']) {
                $sasaran = collect($s['w'])->filter(fn ($q, $k) => $k !== $id && $q['akt'] && $q['selesai'] === null && ! $q['kena'])->sortBy('sejak')->keys()->first();
                if ($sasaran) {
                    $s['w'][$sasaran]['kena'] = $kini + self::TERBANG;
                    $p['lempar'] = $kini + self::JEDA_LEMPAR;
                    $p['catatan']['lempar']++;
                    self::catat($s, ['j' => 'lempar', 'p' => $id, 'k' => $sasaran]);
                }
            }
        });
    }

    /** Yang dikirim ke HP pemain $id. Bos nggak dikasih tahu siapa yang santai selama dia belum menoleh. */
    public static function untukHp(array $s, int $id): array
    {
        $kini = self::kini();
        $bos = $id === $s['bos'];
        $melihat = collect($s['tengok'])->contains(fn ($t) => $t['a'] < $t['b'] && $kini >= $t['a'] && $kini <= $t['b'] + 0.4);
        $tutup = $bos && ! $melihat && $s['mulai'];
        $r = fn ($v) => $v ? round($v, 3) : 0;

        return [
            'mulai' => (bool) $s['mulai'], 'tangkap' => $s['tangkap'],
            'tengok' => array_map(fn ($t) => [$t['n'], $t['j'], $r($t['s']), $r($t['a']), $r($t['b']), $r($t['e'])], $s['tengok']),
            // [santai apa, sejak, balik kerja jam berapa, simpanan, dimarahi sampai, berapa kali ketahuan]
            'w' => (object) array_map(fn ($p) => $tutup ? [0, 0, 0, $p['bank'], $r($p['marah']), $p['catatan']['kali']]
                : [$p['akt'] ?? 0, $r($p['sejak']), $r($p['akt'] ? $p['selesai'] : 0), $p['bank'], $r($p['marah']), $p['catatan']['kali']], $s['w']),
            'kejadian' => array_values(array_filter($s['kejadian'], fn ($k) => ! $bos || $k['j'] === 'marah')),
            'siap' => $bos ? ['tengok' => $r($s['bebas']), 'kilat' => $r(max($s['bebas'], $s['kilat'])), 'palsu' => $r($s['bebas'])] : ['lempar' => $r($s['w'][$id]['lempar'] ?? 0)],
            // Suara mencurigakan buat bos: ngorok paling berisik, main HP paling senyap
            'berisik' => $bos && $s['w'] ? round(collect($s['w'])->sum(fn ($p) => ['hp' => 0.35, 'ngemil' => 0.7, 'tidur' => 1][$p['akt'] ?? ''] ?? 0) / count($s['w']), 1) : 0,
        ];
    }
}
