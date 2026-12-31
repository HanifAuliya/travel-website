<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Lantai Runtuh: petak yang diinjak rontok sebentar kemudian, yang terakhir bertahan menang.
 *
 * Tiap HP ngitung badannya sendiri; server (cache) nyimpan petak mana diinjak jam berapa, dorongan, dan siapa yang sudah kalah.
 * Fase: main (termasuk aba-aba) → hasil → selesai.
 */
class Runtuh extends Aturan
{
    public const JEDA = 12;

    /** Dari pertama diinjak sampai rontok (detik) */
    public const RONTOK = 0.95;

    /** Mulai detik ini lantai menyusut dari pinggir, satu cincin tiap SUSUT detik: pasti ada akhirnya */
    public const MENYUSUT = 95;

    public const SUSUT = 4;

    public const WAKTU_HASIL = 9;

    public const JEDA_DORONG = 2.5;

    /** Nggak ada kabar selama ini = dianggap jatuh */
    public const HILANG = 9;

    /** Yang laptopnya lambat memuat arena dikasih tambahan waktu segini */
    public const TELAT = 16;

    public static function gudang(): Repository
    {
        return Umpet::gudang();
    }

    public static function token(GameRoom $room, int $pemain): string
    {
        $tok = hash_hmac('sha256', "runtuh:{$room->id}:$pemain:" . $room->isi('mulai_at', ''), (string) config('app.key'));
        self::gudang()->put("runtuh:tok:$tok", [$room->id, $pemain, $room->isi('mulai_at', '')], now()->addHours(6));

        return $tok;
    }

    public static function pemilik(mixed $tok): ?array
    {
        return is_string($tok) ? self::gudang()->get("runtuh:tok:$tok") : null;
    }

    /** main, ids, peta, jumlah (petak), hijau, l [[petak, jam]…], ada [petak => 1], dorong [[n, dari, ke, dx, dz, jam]…], kalah [id => detik], pegas, muncul, tutup */
    public static function info(int $room): array
    {
        return self::gudang()->get("runtuh:info:$room", []);
    }

    private static function ubah(int $room, callable $f): array
    {
        return self::gudang()->lock("runtuh:kunci:$room", 5)->betweenBlockedAttemptsSleepFor(8)->block(3, function () use ($room, $f) {
            $info = self::info($room);
            if ($info && $baru = $f($info)) {
                self::gudang()->put("runtuh:info:$room", $info = $baru, now()->addHours(2));
            }

            return $info;
        });
    }

    public static function posisi(int $room, array $ids): array
    {
        return array_filter(collect($ids)->mapWithKeys(fn ($id) => [$id => self::gudang()->get("runtuh:pos:$room:$id")])->all());
    }

    public static function simpanPosisi(int $room, int $id, array $pos): void
    {
        self::gudang()->put("runtuh:pos:$room:$id", $pos, now()->addHours(2));
    }

    /** Laporan satu orang: petak yang baru diinjak [[petak, jam]…], dorongan [ke, dx, dz], dan apakah dia jatuh ke dasar. */
    public static function lapor(int $room, int $id, array $injak, ?array $dorong, bool $mati): array
    {
        return self::ubah($room, function ($info) use ($room, $id, $injak, $dorong, $mati) {
            $t = microtime(true);
            if ($info['tutup'] || $t < $info['hijau'] || isset($info['kalah'][$id]) || ! in_array($id, $info['ids'], true)) {
                return null;
            }
            foreach ($injak as [$petak, $jam]) {
                if ($petak >= 0 && $petak < $info['jumlah'] && ! isset($info['ada'][$petak])) {
                    $info['ada'][$petak] = 1;
                    $info['l'][] = [$petak, round(max($info['hijau'], $t - 0.8, min($t, $jam)), 3)];
                }
            }
            if ($dorong && $dorong[0] !== $id && in_array($dorong[0], $info['ids'], true) && ! isset($info['kalah'][$dorong[0]]) && $t - ($info['pakai'][$id] ?? 0) > self::JEDA_DORONG - 0.4) {
                $pos = self::posisi($room, [$id, $dorong[0]]);
                if (count($pos) === 2 && hypot($pos[$id]['x'] - $pos[$dorong[0]]['x'], $pos[$id]['z'] - $pos[$dorong[0]]['z']) < 6 && abs($pos[$id]['y'] - $pos[$dorong[0]]['y']) < 4) {
                    $info['pakai'][$id] = $t;
                    $p = max(0.01, hypot($dorong[1], $dorong[2]));
                    $info['dorong'] = array_slice([...$info['dorong'], [++$info['n'], $id, $dorong[0], round($dorong[1] / $p, 3), round($dorong[2] / $p, 3), round($t, 3)]], -12);
                }
            }
            if ($mati) {
                $info['kalah'][$id] = round($t - $info['hijau'], 4);
            }

            return $info;
        });
    }

    /** Yang bertahan paling lama duluan */
    public static function urutan(array $info): array
    {
        $ids = $info['ids'];
        usort($ids, fn ($a, $b) => ($info['kalah'][$b] ?? INF) <=> ($info['kalah'][$a] ?? INF));

        return $ids;
    }

    // ---------------------------------------------------------------- aturan

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $ids = $pemain->pluck('id')->shuffle()->values()->all();
        $sesi = $room->isi('runtuh', []) + ['pilih' => null, 'lalu' => null];
        $peta = isset(RuntuhPeta::PETA[$sesi['pilih']]) ? $sesi['pilih'] : collect(array_keys(RuntuhPeta::PETA))->reject(fn ($p) => $p === $sesi['lalu'])->random();
        $sesi['lalu'] = $peta;
        $mulai = now()->toIso8601String() . '-' . random_int(100, 999);
        foreach ($ids as $id) {
            self::gudang()->forget("runtuh:pos:{$room->id}:$id");
        }
        $petak = RuntuhPeta::petak($peta, count($ids));
        $jari = RuntuhPeta::jari(count($ids));
        $pegas = collect($petak)->filter(fn ($p) => $p[0] > 0 && $p[3] < $jari - 1)->map(fn ($p, $i) => [$p[0], $i])->groupBy(0)->flatMap(fn ($g) => $g->random(3)->pluck(1))->values()->all();
        self::gudang()->put("runtuh:info:{$room->id}", [
            'main' => $mulai, 'ids' => $ids, 'peta' => $peta, 'orang' => count($ids), 'jumlah' => count($petak), 'hijau' => round(microtime(true) + self::JEDA, 3),
            'l' => [], 'ada' => [], 'dorong' => [], 'pakai' => [], 'n' => 0, 'kalah' => [], 'pegas' => $pegas, 'muncul' => array_combine($ids, RuntuhPeta::muncul($petak, $jari, count($ids))), 'tutup' => false,
        ], now()->addHours(2));
        $room->fase('main', ['mulai_at' => $mulai, 'urutan' => $ids, 'peta' => $peta, 'runtuh' => $sesi, 'hasil' => null]);

        return null;
    }

    public static function pilihPeta(GameRoom $room, ?string $peta): void
    {
        if ($peta === null || isset(RuntuhPeta::PETA[$peta])) {
            $room->update(['data' => array_merge($room->data ?? [], ['runtuh' => array_merge($room->isi('runtuh', []), ['pilih' => $peta])])]);
        }
    }

    public static function batas(GameRoom $room): Carbon
    {
        return $room->fase_at->copy()->addSeconds($room->fase === 'main' ? self::JEDA + self::MENYUSUT + self::SUSUT * 9 + 12 : self::WAKTU_HASIL);
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void {}

    public function lanjut(GameRoom $room): void
    {
        if ($room->fase === 'main') {
            $info = self::ubah($room->id, fn ($i) => ['tutup' => true] + $i) ?: ['ids' => $room->isi('urutan', []), 'kalah' => []];
            $room->fase('hasil', ['hasil' => ['urutan' => self::urutan($info), 'kalah' => $info['kalah']]]);
        } else {
            $aktif = $room->aktif()->pluck('id')->all();
            $juara = collect($room->isi('hasil')['urutan'] ?? [])->first(fn ($id) => in_array($id, $aktif, true));
            $room->selesai('runtuh', $juara ? [$juara] : []);
        }
    }

    public function periksa(GameRoom $room): void
    {
        if ($room->fase === 'main' && $info = self::info($room->id)) {
            $t = microtime(true);
            $aktif = $room->aktif()->pluck('id')->all();
            $pos = self::posisi($room->id, $info['ids']);
            $hilang = $t < $info['hijau'] + self::HILANG ? [] : array_filter($info['ids'], fn ($id) => ! isset($info['kalah'][$id]) && (! in_array($id, $aktif, true) || $t - ($pos[$id]['w'] ?? $info['hijau'] + self::TELAT) > self::HILANG));
            if ($hilang) {
                $info = self::ubah($room->id, fn ($i) => ['kalah' => $i['kalah'] + array_fill_keys($hilang, round($t - $i['hijau'], 2))] + $i);
            }
            if (count($info['ids']) - count($info['kalah']) <= 1) {
                $this->lanjut($room);

                return;
            }
        }
        if (now()->gte(self::batas($room))) {
            $this->lanjut($room);
        }
    }
}
