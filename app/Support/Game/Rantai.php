<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Rantai Kaki: semua orang dirantai berurutan & manjat menara bareng. Satu jatuh, yang lain ketarik.
 *
 * Gerakan & tarikan rantai dihitung di HP masing-masing. Server cuma nyimpan posisi (cache), nentuin titik simpan,
 * balik bareng ke titik simpan kalau semua sudah jatuh, dan nutup game begitu semua sampai puncak.
 * Fase: manjat → hasil → selesai.
 */
class Rantai extends Aturan
{
    public const WAKTU = 840;

    public const WAKTU_HASIL = 14;

    public const PANJANG = 3.6;

    /** Yang nggak ngabarin selama ini (detik) dilepas dulu dari rantai */
    public const HILANG = 5;

    /** Kalau orang yang paling tinggi pun sudah segini di bawah titik simpan, semuanya balik */
    public const JATUH = 5;

    public static function gudang(): Repository
    {
        return Umpet::gudang();
    }

    public static function token(GameRoom $room, int $pemain): string
    {
        $tok = hash_hmac('sha256', "rantai:{$room->id}:$pemain:" . $room->isi('mulai_at', ''), (string) config('app.key'));
        self::gudang()->put("rantai:tok:$tok", [$room->id, $pemain, $room->isi('mulai_at', '')], now()->addHours(6));

        return $tok;
    }

    public static function pemilik(mixed $tok): ?array
    {
        return is_string($tok) ? self::gudang()->get("rantai:tok:$tok") : null;
    }

    /** Keadaan bareng: main, ids, peta, awal (jam mulai), cp, u (sudah berapa kali balik), biang, tamat, puncak */
    public static function info(int $room): array
    {
        return self::gudang()->get("rantai:info:$room", []);
    }

    private static function simpanInfo(int $room, array $info): void
    {
        self::gudang()->put("rantai:info:$room", $info, now()->addHours(3));
    }

    public static function posisi(int $room, array $ids): array
    {
        return array_filter(collect($ids)->mapWithKeys(fn ($id) => [$id => self::gudang()->get("rantai:pos:$room:$id")])->all());
    }

    /** Terima posisi satu orang, lalu majukan keadaan bareng. Mengembalikan [info, posisi yang masih nyambung]. */
    public static function lapor(int $room, int $id, ?array $pos): array
    {
        if ($pos) {
            self::gudang()->put("rantai:pos:$room:$id", $pos, now()->addHours(2));
        }
        $info = self::info($room);
        $hidup = self::hidupkan($room, $info);
        if (self::berubah($info, $hidup)) {
            // Cek ulang di dalam kunci, biar dua HP yang lapor barengan nggak ngitung dua kali
            self::gudang()->lock("rantai:kunci:$room", 5)->get(function () use ($room, &$info, &$hidup) {
                $info = self::info($room);
                $hidup = self::hidupkan($room, $info);
                if ($baru = self::berubah($info, $hidup)) {
                    self::simpanInfo($room, $info = $baru);
                }
            });
        }

        return [$info, $hidup];
    }

    private static function hidupkan(int $room, array $info): array
    {
        return array_filter(self::posisi($room, $info['ids']), fn ($p) => microtime(true) - $p['w'] < self::HILANG);
    }

    private static function diPojok(array $p, int $i): bool
    {
        [$x, $y, $z] = RantaiPeta::pojok($i);
        $r = RantaiPeta::POJOK / 2 + 0.4;

        return $p['n'] && abs($p['x'] - $x) < $r && abs($p['z'] - $z) < $r && abs($p['y'] - $y) < 0.5;
    }

    /** Keadaan bareng yang baru, atau null kalau nggak ada yang berubah. */
    private static function berubah(array $info, array $hidup): ?array
    {
        if ($info['tamat']) {
            return null;
        }
        $sah = array_filter($hidup, fn ($p) => $p['u'] === $info['u']); // yang belum sempat pindah ke titik simpan nggak dihitung
        if (! $sah) {
            return null;
        }
        $puncak = RantaiPeta::puncak($info['peta']);
        $baru = $info;
        for ($i = $puncak; $i > $info['cp']; $i--) {
            if (array_filter($sah, fn ($p) => self::diPojok($p, $i))) {
                $baru['cp'] = $i;
                break;
            }
        }
        if ($baru['cp'] === $puncak && count($sah) === count($hidup) && count(array_filter($sah, fn ($p) => self::diPojok($p, $puncak))) === count($hidup)) {
            $baru['tamat'] = microtime(true);
        } elseif (max(array_column($sah, 'y')) < RantaiPeta::pojok($baru['cp'])[1] - self::JATUH) {
            $baru['u']++;
            $biang = array_keys($sah, collect($sah)->sortBy('y')->first(), true)[0];
            $baru['biang'][$biang] = ($baru['biang'][$biang] ?? 0) + 1;
        }

        return $baru === $info ? null : $baru;
    }

    // ---------------------------------------------------------------- aturan

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $ids = $pemain->pluck('id')->shuffle()->values()->all();
        $sesi = $room->isi('rantai', []) + ['pilih' => null, 'lalu' => null];
        $peta = isset(RantaiPeta::PETA[$sesi['pilih']]) ? $sesi['pilih'] : collect(array_keys(RantaiPeta::PETA))->reject(fn ($p) => $p === $sesi['lalu'])->random();
        $sesi['lalu'] = $peta;
        $mulai = now()->toIso8601String() . '-' . random_int(100, 999);
        foreach ($ids as $n => $id) {
            [$x, $y, $z, $a] = RantaiPeta::muncul(0, $n);
            self::gudang()->put("rantai:pos:{$room->id}:$id", ['x' => $x, 'y' => $y, 'z' => $z, 'a' => $a, 'n' => 1, 's' => 0, 'e' => 0, 'u' => 0, 'w' => microtime(true)], now()->addHours(2));
        }
        self::simpanInfo($room->id, ['main' => $mulai, 'ids' => $ids, 'peta' => $peta, 'awal' => round(microtime(true), 3), 'cp' => 0, 'u' => 0, 'biang' => [], 'tamat' => null]);
        $room->fase('manjat', ['mulai_at' => $mulai, 'urutan' => $ids, 'peta' => $peta, 'rantai' => $sesi, 'hasil' => null]);

        return null;
    }

    public static function pilihPeta(GameRoom $room, ?string $peta): void
    {
        if ($peta === null || isset(RantaiPeta::PETA[$peta])) {
            $room->update(['data' => array_merge($room->data ?? [], ['rantai' => array_merge($room->isi('rantai', []), ['pilih' => $peta])])]);
        }
    }

    public static function batas(GameRoom $room): Carbon
    {
        return $room->fase_at->copy()->addSeconds($room->fase === 'manjat' ? self::WAKTU : self::WAKTU_HASIL);
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void {}

    private function tutup(GameRoom $room): void
    {
        $info = self::info($room->id) + ['cp' => 0, 'u' => 0, 'biang' => [], 'tamat' => null];
        $detik = $info['tamat'] ? (int) round($info['tamat'] - $info['awal']) : null;
        arsort($info['biang']);
        $room->fase('hasil', ['hasil' => ['sampai' => (bool) $info['tamat'], 'cp' => $info['cp'], 'detik' => $detik, 'jatuh' => $info['u'], 'biang' => $info['biang']]]);
        if (! $info['tamat'] && isset($info['main'])) {
            self::simpanInfo($room->id, ['tamat' => microtime(true)] + $info);
        }
    }

    public function lanjut(GameRoom $room): void
    {
        if ($room->fase === 'manjat') {
            $this->tutup($room);
        } else {
            $sampai = $room->isi('hasil')['sampai'] ?? false;
            $room->selesai($sampai ? 'tim' : 'menara', $sampai ? array_intersect($room->isi('urutan', []), $room->aktif()->pluck('id')->all()) : []);
        }
    }

    public function periksa(GameRoom $room): void
    {
        if (now()->gte(self::batas($room)) || $room->fase === 'manjat' && (self::info($room->id)['tamat'] ?? null)) {
            $this->lanjut($room);
        }
    }
}
