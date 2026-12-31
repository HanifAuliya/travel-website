<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Bola Gelinding: rintangan fisika di dalam bola kaca. Mode: petualangan (level 1 sampai 8 berurutan, lawan waktu, poin dijumlah), waktu (1 level, lawan waktu), balap (1 level tanpa batas waktu), arena (saling jatuhkan).
 *
 * Tiap HP ngitung bolanya sendiri; server (cache) nyimpan posisi, urutan finis, serudukan, dan skor arena.
 * Fase: main (termasuk aba-aba) → hasil → (petualangan: level berikutnya) → selesai.
 */
class Bola extends Aturan
{
    public const MODE = [
        'petualangan' => ['nama' => 'Petualangan', 'emoji' => '🏆', 'ket' => '8 level makin susah, lawan waktu, poinnya dijumlah'],
        'waktu' => ['nama' => 'Lawan Waktu', 'emoji' => '⏱️', 'ket' => 'Satu level, titik simpan nambah detik'],
        'balap' => ['nama' => 'Balapan', 'emoji' => '🏁', 'ket' => 'Satu level tanpa batas waktu, siapa cepat'],
        'arena' => ['nama' => 'Arena Seruduk', 'emoji' => '💥', 'ket' => 'Seruduk lawan sampai jatuh dari panggung'],
    ];

    /** Mode yang waktunya terus habis */
    public const BERPACU = ['petualangan', 'waktu'];

    /** Petualangan: sisa waktu yang dibawa ke level berikutnya, paling banyak segini detik */
    public const BONUS = 15;

    public const POIN = [10, 8, 6, 5, 4, 3, 2, 1];

    public const JEDA = 14;

    /** Aba-aba lintasan ke-2 dst (panduannya sudah dibaca) */
    public const JEDA_LANJUT = 8;

    public const WAKTU = 240;

    public const WAKTU_ARENA = 120;

    public const SISA_FINIS = 40;

    public const WAKTU_HASIL = 11;

    /** Yang nyeruduk dapat poin kalau korbannya jatuh sebelum segini detik */
    public const INGAT = 5;

    public static function gudang(): Repository
    {
        return Umpet::gudang();
    }

    public static function token(GameRoom $room, int $pemain): string
    {
        $tok = hash_hmac('sha256', "bola:{$room->id}:$pemain:" . $room->isi('mulai_at', ''), (string) config('app.key'));
        self::gudang()->put("bola:tok:$tok", [$room->id, $pemain, $room->isi('mulai_at', '')], now()->addHours(6));

        return $tok;
    }

    public static function pemilik(mixed $tok): ?array
    {
        return is_string($tok) ? self::gudang()->get("bola:tok:$tok") : null;
    }

    /** main, ids, mode, peta, hijau, finis [id => detik], tabrak [n => [dari, ke, ix, iy, iz, jam]], n, skor [id], jatuh [id], tutup */
    public static function info(int $room): array
    {
        return self::gudang()->get("bola:info:$room", []);
    }

    private static function ubah(int $room, callable $f): array
    {
        return self::gudang()->lock("bola:kunci:$room", 5)->betweenBlockedAttemptsSleepFor(8)->block(3, function () use ($room, $f) {
            $info = self::info($room);
            if ($info && $baru = $f($info)) {
                self::gudang()->put("bola:info:$room", $info = $baru, now()->addHours(3));
            }

            return $info;
        });
    }

    /** Posisi di babak ini saja: kiriman babak lama yang datang telat diabaikan */
    public static function posisi(int $room, array $ids, ?string $main = null): array
    {
        $main ??= self::info($room)['main'] ?? '';

        return array_filter(collect($ids)->mapWithKeys(fn ($id) => [$id => self::gudang()->get("bola:pos:$room:$id")])->all(), fn ($p) => $p && $p['m'] === $main);
    }

    public static function simpanPosisi(int $room, int $id, string $main, array $pos): void
    {
        self::gudang()->put("bola:pos:$room:$id", $pos + ['m' => $main], now()->addHours(2));
    }

    /** Nyeruduk seseorang: dorongannya dititipkan ke dia, sekalian dicatat siapa yang nyeruduk terakhir */
    public static function tabrak(int $room, int $id, int $ke, array $dorong): array
    {
        return self::ubah($room, function ($i) use ($id, $ke, $dorong) {
            $t = microtime(true);
            if ($i['tutup'] || $t < $i['hijau'] || $ke === $id || ! in_array($ke, $i['ids'], true)) {
                return null;
            }
            $i['tabrak'] = array_slice(array_filter($i['tabrak'], fn ($b) => $t - $b[5] < self::INGAT), -30, null, true);
            $i['tabrak'][++$i['n']] = [$id, $ke, ...$dorong, round($t, 3)];

            return $i;
        });
    }

    /** Arena: aku jatuh. Poinnya buat yang terakhir nyeruduk aku. */
    public static function jatuh(int $room, int $id): array
    {
        return self::ubah($room, function ($i) use ($id) {
            $t = microtime(true);
            if ($i['mode'] !== 'arena' || $i['tutup'] || $t < $i['hijau'] || $t - ($i['jatuhnya'][$id] ?? 0) < 1.2) {
                return null;
            }
            $i['jatuhnya'][$id] = $t;
            $i['jatuh'][$id] = ($i['jatuh'][$id] ?? 0) + 1;
            $oleh = collect($i['tabrak'])->last(fn ($b) => $b[1] === $id && $t - $b[5] < self::INGAT)[0] ?? null;
            if ($oleh) {
                $i['skor'][$oleh] = ($i['skor'][$oleh] ?? 0) + 1;
            }
            $i['kabar'] = [($i['kabar'][0] ?? 0) + 1, $id, $oleh];

            return $i;
        });
    }

    public static function finis(int $room, int $id): array
    {
        return self::ubah($room, function ($i) use ($id) {
            $detik = round(microtime(true) - $i['hijau'], 2);
            if ($i['mode'] === 'arena' || $i['tutup'] || isset($i['finis'][$id]) || $detik < BolaPeta::PETA[$i['peta']]['wajar'] * 0.4) {
                return null;
            }
            $i['finis'][$id] = $detik;

            return $i;
        });
    }

    /** Jam habisnya jatah waktu seorang pemain (mode yang berpacu waktu), dihitung dari titik simpan yang sudah dilewati */
    public static function habisnya(array $info, ?array $pos, int $id): float
    {
        [$bekal, $tambah] = BolaPeta::jatah($info['peta']);

        return $info['hijau'] + $bekal + ($info['bonus'][$id] ?? 0) + $tambah * ($pos['c'] ?? 0);
    }

    public static function urutan(array $info, array $posisi): array
    {
        $ids = $info['ids'];
        $kunci = $info['mode'] === 'arena'
            ? fn ($id) => [-($info['skor'][$id] ?? 0), $info['jatuh'][$id] ?? 0]
            : fn ($id) => [$info['finis'][$id] ?? INF, -($posisi[$id]['l'] ?? 0)];
        usort($ids, fn ($a, $b) => $kunci($a) <=> $kunci($b));

        return $ids;
    }

    // ---------------------------------------------------------------- aturan

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $sesi = $room->isi('bola', []) + ['mode' => 'petualangan', 'pilih' => null, 'lalu' => null];
        $mode = $sesi['mode'];
        $kunci = array_keys(BolaPeta::untuk($mode));
        if ($mode === 'petualangan') { // dari level yang dipilih sampai level terakhir
            $rute = array_slice($kunci, (int) array_search($sesi['pilih'], $kunci, true));
        } else {
            $rute = [in_array($sesi['pilih'], $kunci, true) ? $sesi['pilih'] : collect($kunci)->reject(fn ($p) => $p === $sesi['lalu'])->random()];
        }
        $sesi['lalu'] = $rute[0];
        $room->update(['data' => array_merge($room->data ?? [], ['bola' => $sesi, 'mode' => $mode, 'rute' => $rute, 'poin' => []])]);
        $this->babak($room, 0, $pemain->pluck('id')->shuffle()->values()->all(), self::JEDA);

        return null;
    }

    private function babak(GameRoom $room, int $n, array $ids, int $jeda, array $bonus = []): void
    {
        $mulai = now()->toIso8601String() . '-' . random_int(100, 999);
        foreach ($ids as $id) {
            self::gudang()->forget("bola:pos:{$room->id}:$id");
        }
        self::gudang()->put("bola:info:{$room->id}", [
            'main' => $mulai, 'ids' => $ids, 'mode' => $room->isi('mode'), 'peta' => $room->isi('rute')[$n], 'hijau' => round(microtime(true) + $jeda, 3),
            'finis' => [], 'tabrak' => [], 'n' => 0, 'skor' => [], 'jatuh' => [], 'jatuhnya' => [], 'kabar' => null, 'tutup' => false, 'bonus' => $bonus,
        ], now()->addHours(3));
        $room->fase('main', ['mulai_at' => $mulai, 'urutan' => $ids, 'peta' => $room->isi('rute')[$n], 'babak' => $n, 'jeda' => $jeda, 'hasil' => null]);
    }

    public static function pilihPeta(GameRoom $room, ?string $peta): void
    {
        self::simpanSesi($room, ['pilih' => $peta], $peta === null || isset(BolaPeta::PETA[$peta]) || isset(BolaPeta::ARENA[$peta]));
    }

    public static function pilihMode(GameRoom $room, string $mode): void
    {
        self::simpanSesi($room, ['mode' => $mode, 'pilih' => null], isset(self::MODE[$mode]));
    }

    private static function simpanSesi(GameRoom $room, array $isi, bool $sah): void
    {
        if ($sah) {
            $room->update(['data' => array_merge($room->data ?? [], ['bola' => array_merge($room->isi('bola', []), $isi)])]);
        }
    }

    public static function lamanya(string $mode): int
    {
        return $mode === 'arena' ? self::WAKTU_ARENA : self::WAKTU;
    }

    public static function batas(GameRoom $room): Carbon
    {
        if ($room->fase !== 'main') {
            return $room->fase_at->copy()->addSeconds(self::WAKTU_HASIL);
        }
        $jeda = $room->isi('jeda', self::JEDA);
        $batas = $room->fase_at->copy()->addSeconds($jeda + self::lamanya($room->isi('mode', 'petualangan')) + 1);
        $finis = self::info($room->id)['finis'] ?? [];

        return $finis && ! in_array($room->isi('mode'), self::BERPACU, true) ? $batas->min($room->fase_at->copy()->addSeconds((int) ceil($jeda + min($finis) + self::SISA_FINIS))) : $batas;
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void {}

    public function lanjut(GameRoom $room): void
    {
        $aktif = $room->aktif()->pluck('id')->all();
        if ($room->fase === 'main') {
            $info = self::ubah($room->id, fn ($i) => ['tutup' => true] + $i) ?: ['ids' => $room->isi('urutan', []), 'mode' => $room->isi('mode'), 'peta' => $room->isi('peta')];
            $info += ['finis' => [], 'skor' => [], 'jatuh' => []];
            $pos = self::posisi($room->id, $info['ids']);
            $urut = self::urutan($info, $pos);
            $poin = $room->isi('poin', []);
            foreach ($urut as $n => $id) {
                $poin[$id] = ($poin[$id] ?? 0) + (isset($info['finis'][$id]) ? self::POIN[$n] ?? 1 : 0);
            }
            $bonus = $info['mode'] === 'petualangan' ? collect($info['finis'])->map(fn ($d, $id) => (int) max(0, min(self::BONUS, self::habisnya($info, $pos[$id] ?? null, $id) - $info['hijau'] - $d)))->all() : [];
            $room->fase('hasil', ['poin' => $poin, 'hasil' => [
                'bonus' => $bonus,
                'urutan' => $urut, 'finis' => $info['finis'], 'skor' => $info['skor'], 'jatuh' => $info['jatuh'],
                'jauh' => array_map(fn ($p) => (int) round(min(1, $p['l']) * 100), $pos),
            ]]);
        } elseif ($room->isi('babak', 0) + 1 < count($room->isi('rute', [])) && count(array_intersect($room->isi('urutan', []), $aktif)) > 0) {
            // petualangan: yang di belakang start duluan
            $this->babak($room, $room->isi('babak') + 1, array_values(array_reverse(array_intersect($room->isi('hasil')['urutan'], $aktif))), self::JEDA_LANJUT, $room->isi('hasil')['bonus'] ?? []);
        } else {
            $urut = $room->isi('hasil')['urutan'] ?? [];
            if ($room->isi('mode') === 'petualangan') {
                $poin = $room->isi('poin', []);
                $lama = array_flip($urut);
                $urut = array_keys($poin);
                usort($urut, fn ($a, $b) => [-$poin[$a], $lama[$a] ?? 99] <=> [-$poin[$b], $lama[$b] ?? 99]);
            }
            $juara = collect($urut)->first(fn ($id) => in_array($id, $aktif, true));
            $room->selesai('bola', $juara ? [$juara] : []);
        }
    }

    public function periksa(GameRoom $room): void
    {
        $beres = false;
        if ($room->fase === 'main' && $room->isi('mode') !== 'arena' && $info = self::info($room->id)) {
            $t = microtime(true);
            $sisa = array_diff(array_intersect($info['ids'], $room->aktif()->pluck('id')->all()), array_keys($info['finis']));
            if (in_array($info['mode'], self::BERPACU, true)) {
                $pos = self::posisi($room->id, $sisa);
                $sisa = array_filter($sisa, fn ($id) => $t < self::habisnya($info, $pos[$id] ?? null, $id) + 1.5);
            }
            $beres = ! $sisa;
        }
        if ($beres || now()->gte(self::batas($room))) {
            $this->lanjut($room);
        }
    }
}
