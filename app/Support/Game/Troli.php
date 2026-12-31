<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Balap Troli: balapan 4 putaran sambil saling ngerjain.
 *
 * Tiap HP ngitung trolinya sendiri; server (cache) cuma nyimpan posisi, daftar barang jahil, dan urutan finis.
 * Fase: balap (termasuk aba-aba) → hasil → selesai.
 */
class Troli extends Aturan
{
    public const PUTARAN = 4;

    /** Aba-aba: jeda dari mulai sampai lampu hijau (biar semua sempat kebuka & baca panduan) */
    public const JEDA = 14;

    public const WAKTU = 330;

    /** Setelah yang pertama finis, sisanya dikasih waktu segini */
    public const SISA_FINIS = 45;

    public const WAKTU_HASIL = 12;

    /** Satu putaran secepat apa pun nggak mungkin di bawah ini (detik) */
    public const TERCEPAT = 14;

    /** Barang yang dilempar / dijatuhin: umurnya (detik) */
    public const BARANG = ['pisang' => 45, 'sabun' => 25, 'balon' => 4];

    public static function gudang(): Repository
    {
        return Umpet::gudang();
    }

    public static function token(GameRoom $room, int $pemain): string
    {
        $tok = hash_hmac('sha256', "troli:{$room->id}:$pemain:" . $room->isi('mulai_at', ''), (string) config('app.key'));
        self::gudang()->put("troli:tok:$tok", [$room->id, $pemain, $room->isi('mulai_at', '')], now()->addHours(6));

        return $tok;
    }

    public static function pemilik(mixed $tok): ?array
    {
        return is_string($tok) ? self::gudang()->get("troli:tok:$tok") : null;
    }

    /** main, ids, peta, hijau (jam mulai jalan), finis [id => detik], barang [id => [jenis, x, z, a, dari, ke, jam]], n, tutup */
    public static function info(int $room): array
    {
        return self::gudang()->get("troli:info:$room", []);
    }

    /** Ubah keadaan bareng di dalam kunci. $f menerima info & mengembalikan info baru (atau null = biarkan). */
    private static function ubah(int $room, callable $f): array
    {
        return self::gudang()->lock("troli:kunci:$room", 5)->betweenBlockedAttemptsSleepFor(8)->block(3, function () use ($room, $f) {
            $info = self::info($room);
            if ($info && $baru = $f($info)) {
                self::gudang()->put("troli:info:$room", $info = $baru, now()->addHours(3));
            }

            return $info;
        });
    }

    public static function posisi(int $room, array $ids): array
    {
        return array_filter(collect($ids)->mapWithKeys(fn ($id) => [$id => self::gudang()->get("troli:pos:$room:$id")])->all());
    }

    public static function simpanPosisi(int $room, int $id, array $pos): void
    {
        self::gudang()->put("troli:pos:$room:$id", $pos, now()->addHours(2));
    }

    /** Barang baru dari satu orang: ditaruh di lintasan, atau balon ke arah seseorang. */
    public static function pakai(int $room, int $id, string $jenis, float $x, float $z, float $a, int $ke): array
    {
        return self::ubah($room, function ($info) use ($id, $jenis, $x, $z, $a, $ke) {
            $t = microtime(true);
            $punya = array_filter($info['barang'], fn ($b) => $b[4] === $id && $t - $b[6] < 1);
            if ($info['tutup'] || $t < $info['hijau'] || count($punya) >= 3 || $jenis === 'balon' && ($ke === $id || ! in_array($ke, $info['ids'], true))) {
                return null;
            }
            $info['barang'] = array_filter($info['barang'], fn ($b) => $t - $b[6] < self::BARANG[$b[0]]);
            $info['barang'][++$info['n']] = [$jenis, $x, $z, $a, $id, $jenis === 'balon' ? $ke : 0, round($t, 3)];
            $info['barang'] = array_slice($info['barang'], -40, null, true);

            return $info;
        });
    }

    /** Pisangnya sudah kelindes. */
    public static function habis(int $room, int $barang): array
    {
        return self::ubah($room, function ($info) use ($barang) {
            if (($info['barang'][$barang][0] ?? '') !== 'pisang') {
                return null;
            }
            unset($info['barang'][$barang]);

            return $info;
        });
    }

    public static function finis(int $room, int $id): array
    {
        return self::ubah($room, function ($info) use ($id) {
            $detik = round(microtime(true) - $info['hijau'], 2);
            if ($info['tutup'] || isset($info['finis'][$id]) || $detik < self::TERCEPAT * self::PUTARAN) {
                return null;
            }
            $info['finis'][$id] = $detik;

            return $info;
        });
    }

    /** Urutan: yang finis menurut waktu, sisanya menurut jauhnya. */
    public static function urutan(array $info, array $posisi): array
    {
        $ids = $info['ids'];
        usort($ids, fn ($a, $b) => [$info['finis'][$a] ?? INF, -($posisi[$a]['l'] ?? 0)] <=> [$info['finis'][$b] ?? INF, -($posisi[$b]['l'] ?? 0)]);

        return $ids;
    }

    // ---------------------------------------------------------------- aturan

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $ids = $pemain->pluck('id')->shuffle()->values()->all();
        $sesi = $room->isi('troli', []) + ['pilih' => null, 'lalu' => null];
        $peta = isset(TroliPeta::PETA[$sesi['pilih']]) ? $sesi['pilih'] : collect(array_keys(TroliPeta::PETA))->reject(fn ($p) => $p === $sesi['lalu'])->random();
        $sesi['lalu'] = $peta;
        $mulai = now()->toIso8601String() . '-' . random_int(100, 999);
        foreach ($ids as $id) {
            self::gudang()->forget("troli:pos:{$room->id}:$id");
        }
        self::gudang()->put("troli:info:{$room->id}", [
            'main' => $mulai, 'ids' => $ids, 'peta' => $peta, 'hijau' => round(microtime(true) + self::JEDA, 3), 'finis' => [], 'barang' => [], 'n' => 0, 'tutup' => false,
        ], now()->addHours(3));
        $room->fase('balap', ['mulai_at' => $mulai, 'urutan' => $ids, 'peta' => $peta, 'troli' => $sesi, 'hasil' => null]);

        return null;
    }

    public static function pilihPeta(GameRoom $room, ?string $peta): void
    {
        if ($peta === null || isset(TroliPeta::PETA[$peta])) {
            $room->update(['data' => array_merge($room->data ?? [], ['troli' => array_merge($room->isi('troli', []), ['pilih' => $peta])])]);
        }
    }

    public static function batas(GameRoom $room): Carbon
    {
        if ($room->fase !== 'balap') {
            return $room->fase_at->copy()->addSeconds(self::WAKTU_HASIL);
        }
        $batas = $room->fase_at->copy()->addSeconds(self::JEDA + self::WAKTU);
        $finis = self::info($room->id)['finis'] ?? [];

        return $finis ? $batas->min($room->fase_at->copy()->addSeconds((int) ceil(self::JEDA + min($finis) + self::SISA_FINIS))) : $batas;
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void {}

    private function tutup(GameRoom $room): void
    {
        $info = self::ubah($room->id, fn ($i) => ['tutup' => true] + $i) ?: ['ids' => $room->isi('urutan', []), 'finis' => []];
        $room->fase('hasil', ['hasil' => ['urutan' => self::urutan($info, self::posisi($room->id, $info['ids'])), 'finis' => $info['finis']]]);
    }

    public function lanjut(GameRoom $room): void
    {
        if ($room->fase === 'balap') {
            $this->tutup($room);
        } else {
            $aktif = $room->aktif()->pluck('id')->all();
            $juara = collect($room->isi('hasil')['urutan'] ?? [])->first(fn ($id) => in_array($id, $aktif, true));
            $room->selesai('balap', $juara ? [$juara] : []);
        }
    }

    public function periksa(GameRoom $room): void
    {
        $habis = $room->fase === 'balap' && ! array_diff(array_intersect($room->isi('urutan', []), $room->aktif()->pluck('id')->all()), array_keys(self::info($room->id)['finis'] ?? []));
        if ($habis || now()->gte(self::batas($room))) {
            $this->lanjut($room);
        }
    }
}
