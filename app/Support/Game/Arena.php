<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;

/**
 * Dasar game lari-larian 3D (Wabah Bersin, Rebutan Kursi, Rebut Galon, Babak Gugur).
 *
 * Fase: siap → main → selesai. HP lapor posisi sendiri; yang menentukan kena / dapat / tertangkap server.
 * Keadaan main di cache, dimajukan malas tiap ada laporan. Tampilannya resources/js/components/arena*.js.
 */
abstract class Arena extends Aturan
{
    public const WAKTU_SIAP = 12;

    /** Awalan kunci cache = jenis game */
    public const KUNCI = '';

    /** Batas lama main (detik) */
    public const WAKTU = 180;

    /** Lebar × dalam arena */
    public const UKURAN = [26, 18];

    /** [x1, z1, x2, z2, model perabot, putaran] */
    public const HALANGAN = [];

    /** Majukan permainan sampai $kini, lalu kerjakan $aksi pemain $id (null = cuma dimajukan). */
    abstract protected static function langkah(array &$s, float $kini, ?int $id = null, ?string $aksi = null): void;

    /** [data bersama, data tiap pemain [id => ...]] buat dikirim ke HP. */
    abstract protected static function tampil(array $s, float $kini, int $id): array;

    /** Simpan hasil & tentukan pemenang: [pemenang, ids, hasil]. */
    abstract protected static function hasil(array $s): array;

    // ---------------------------------------------------------------- cache

    public static function gudang(): Repository
    {
        return Umpet::gudang();
    }

    protected static function kini(): float
    {
        return now()->getPreciseTimestamp(3) / 1000;
    }

    public static function token(GameRoom $room, int $pemain): string
    {
        $tok = hash_hmac('sha256', static::KUNCI . ":{$room->id}:$pemain:" . $room->isi('mulai_at', ''), (string) config('app.key'));
        self::gudang()->put("arena:tok:$tok", [static::class, $room->id, $pemain, $room->isi('mulai_at')], now()->addHours(3));

        return $tok;
    }

    public static function keadaan(int $room): ?array
    {
        return self::gudang()->get(static::KUNCI . ":isi:$room");
    }

    public static function simpan(int $room, array $s): void
    {
        self::gudang()->put(static::KUNCI . ":isi:$room", $s, now()->addHours(3));
    }

    protected static function ubah(int $room, callable $f): ?array
    {
        return self::gudang()->lock(static::KUNCI . ":kunci:$room", 5)->betweenBlockedAttemptsSleepFor(8)->block(3, function () use ($room, $f) {
            $s = static::keadaan($room);
            if ($s) {
                $f($s);
                static::simpan($room, $s);
            }

            return $s;
        });
    }

    // ---------------------------------------------------------------- fase (Livewire)

    /** Dipanggil dari mulai(): $awal = [id => [x, z, sudut]] */
    protected function buka(GameRoom $room, array $awal, array $isi, array $data): void
    {
        $kini = self::kini();
        $mulaiAt = now()->toIso8601String();
        static::simpan($room->id, [
            'main' => $mulaiAt, 'mulai' => null, 'tamat' => null, 'no' => 0, 'kejadian' => [],
            'p' => array_map(fn ($q) => ['x' => $q[0], 'z' => $q[1], 'a' => $q[2], 'g' => 0, 'w' => $kini, 'lihat' => $kini, 'tp' => 0, 'jeda' => []], $awal),
            ...$isi,
        ]);
        $room->fase('siap', ['mulai_at' => $mulaiAt, 'ikut' => array_keys($awal), 'hasil' => null, ...$data]);
    }

    public static function batas(GameRoom $room): Carbon
    {
        if ($room->fase === 'siap') {
            return $room->fase_at->copy()->addSeconds(static::WAKTU_SIAP);
        }
        $batas = $room->fase_at->copy()->addSeconds(static::WAKTU);
        $tamat = static::keadaan($room->id)['tamat'] ?? null;

        // Beres lebih cepat: kasih 3 detik buat lihat kejadian terakhirnya
        return $tamat ? $batas->min(Carbon::createFromTimestampMs((int) (($tamat + 3) * 1000))) : $batas;
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void
    {
        // Semua aksi lewat ArenaGerakController
    }

    public function lanjut(GameRoom $room): void
    {
        if ($room->fase === 'siap') {
            $room->fase('main');
            static::ubah($room->id, function (&$s) {
                $s['mulai'] = self::kini();
                static::langkah($s, $s['mulai']);
            });

            return;
        }
        $s = static::ubah($room->id, function (&$s) {
            if (! $s['tamat']) {
                static::langkah($s, self::kini());
            }
            $s['mulai'] = null;
        });
        [$pemenang, $ids, $hasil] = $s ? static::hasil($s) : ['seri', [], []];
        $room->forceFill(['data' => array_merge($room->data, ['hasil' => $hasil])]);
        $room->selesai($pemenang, array_intersect($ids, $room->aktif()->pluck('id')->all()));
    }

    public function periksa(GameRoom $room): void
    {
        if (now()->gte(static::batas($room))) {
            $this->lanjut($room);
        }
    }

    // ---------------------------------------------------------------- laporan HP

    public static function lapor(int $room, int $id, array $pos, ?string $aksi): ?array
    {
        return static::ubah($room, function (&$s) use ($id, $pos, $aksi) {
            if (! isset($s['p'][$id])) {
                return;
            }
            $kini = self::kini();
            $p = &$s['p'][$id];
            $p['lihat'] = $kini;
            // Posisi dari sebelum dipindah server (dikurung, pindah babak) diabaikan; begitu juga lompatan yang nggak masuk akal
            if (isset($pos['x'], $pos['z']) && $pos['tp'] === $p['tp'] && $pos['w'] >= $p['w'] && hypot($pos['x'] - $p['x'], $pos['z'] - $p['z']) < 2.5 + 9 * max(0, $kini - $p['w'])) {
                [$l, $d] = static::UKURAN;
                $p = array_merge($p, ['x' => max(0, min($l, $pos['x'])), 'z' => max(0, min($d, $pos['z'])), 'a' => $pos['a'], 'g' => $pos['g'], 'w' => $pos['w']]);
            }
            unset($p);
            if ($s['mulai'] && ! $s['tamat']) {
                static::langkah($s, $kini, $id, $aksi);
            }
        });
    }

    public static function untukHp(array $s, int $id): array
    {
        $kini = self::kini();
        [$bersama, $tiap] = static::tampil($s, $kini, $id);
        $orang = [];
        foreach ($s['p'] as $k => $p) {
            $orang[$k] = [round($p['x'], 2), round($p['z'], 2), round($p['a'], 2), $p['g'], round($p['w'], 3), $p['tp'], $tiap[$k] ?? null];
        }

        return ['mulai' => (bool) $s['mulai'], 'tamat' => (bool) $s['tamat'], 'p' => (object) $orang, 'x' => $bersama, 'jeda' => (object) array_map(fn ($v) => round($v, 3), $s['p'][$id]['jeda'] ?? []), 'kejadian' => $s['kejadian']];
    }

    // ---------------------------------------------------------------- alat bantu

    protected static function catat(array &$s, array $k): void
    {
        $s['no']++;
        $s['kejadian'] = array_slice([...$s['kejadian'], ['n' => $s['no'], ...$k]], -10);
    }

    /** Pakai tombol berjeda; false kalau belum boleh. */
    protected static function pakai(array &$s, int $id, string $nama, float $kini, float $jeda): bool
    {
        if ($kini < ($s['p'][$id]['jeda'][$nama] ?? 0)) {
            return false;
        }
        $s['p'][$id]['jeda'][$nama] = $kini + $jeda;

        return true;
    }

    protected static function pindah(array &$s, int $id, float $x, float $z, float $kini): void
    {
        $s['p'][$id] = array_merge($s['p'][$id], ['x' => $x, 'z' => $z, 'g' => 0, 'w' => $kini, 'tp' => $s['p'][$id]['tp'] + 1]);
    }

    protected static function jarak(array $a, array $b): float
    {
        return hypot($a['x'] - $b['x'], $a['z'] - $b['z']);
    }

    /** Ada perabot di antara dua titik? */
    public static function kehalang(float $x1, float $z1, float $x2, float $z2): bool
    {
        $n = max(1, (int) ceil(hypot($x2 - $x1, $z2 - $z1) / 0.2));
        for ($i = 1; $i < $n; $i++) {
            $x = $x1 + ($x2 - $x1) * $i / $n;
            $z = $z1 + ($z2 - $z1) * $i / $n;
            foreach (static::HALANGAN as [$a, $b, $c, $d]) {
                if ($x > $a && $x < $c && $z > $b && $z < $d) {
                    return true;
                }
            }
        }

        return false;
    }
}
