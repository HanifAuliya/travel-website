<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Nyaru: badan bunglonmu putih polos. Cat sendiri biar menyatu sama dinding atau benda, pilih pose, lalu diam.
 * Pencari keliling bawa pistol air: yang kena, catnya luntur dan ketahuan.
 *
 * Fase: cat (pencari cuma bisa lihat-lihat ruangan kosong) → cari → hasil → selesai. Sekali main satu ronde.
 * Posisi & lukisan badan lewat cache (NyaruGerakController), nggak nyentuh database.
 */
class Nyaru extends Aturan
{
    public const WAKTU_CAT = 110;

    public const WAKTU_CARI = 240;

    public const WAKTU_HASIL = 24;

    /** Tiap sekian detik lantai di sekitar yang sembunyi kena tetesan cat (petunjuk gambar, tanpa suara) */
    public const JEDA_TETES = 40;

    /** Tembakan: jarak semprot di HP & toleransi di server (gerakan orang lain kelihatan telat) */
    public const JARAK = 11;

    public const TANGKI = 6;

    /** Sisi gambar kulit bunglon (piksel) & ukuran kiriman terbesar (byte) */
    public const KULIT = 512;

    public const MAKS_KULIT = 420_000;

    public const POSE = 8;

    // ---------------------------------------------------------------- cache

    public static function gudang(): Repository
    {
        return Umpet::gudang();
    }

    public static function token(GameRoom $room, int $pemain): string
    {
        $tok = hash_hmac('sha256', "nyaru:{$room->id}:$pemain:" . $room->isi('mulai_at', ''), (string) config('app.key'));
        self::gudang()->put("nyaru:tok:$tok", [$room->id, $pemain, $room->isi('mulai_at', '')], now()->addHours(6));

        return $tok;
    }

    public static function pemilik(mixed $tok): ?array
    {
        return is_string($tok) ? self::gudang()->get("nyaru:tok:$tok") : null;
    }

    public static function info(int $room): array
    {
        return self::gudang()->get("nyaru:info:$room", []);
    }

    private static function siarkan(GameRoom $room): void
    {
        $d = $room->data;
        self::gudang()->put("nyaru:info:{$room->id}", [
            'main' => $d['mulai_at'], 'fase' => $room->fase, 'ids' => $d['urutan'], 'pencari' => $d['pencari'], 'ketemu' => array_keys($d['ketemu']), 'siap' => $d['siap'],
        ], now()->addHours(6));
    }

    public static function simpanPosisi(int $room, int $pemain, array $pos): void
    {
        self::gudang()->put("nyaru:pos:$room:$pemain", $pos, now()->addHours(2));
    }

    public static function posisi(int $room, array $ids): array
    {
        return array_filter(collect($ids)->mapWithKeys(fn ($id) => [$id => self::gudang()->get("nyaru:pos:$room:$id")])->all());
    }

    /** Lukisan badan: [versi, isi gambar] */
    public static function kulit(int $room, int $pemain): ?array
    {
        return self::gudang()->get("nyaru:kulit:$room:$pemain");
    }

    public static function simpanKulit(int $room, int $pemain, string $isi): int
    {
        $v = (int) self::gudang()->get("nyaru:versi:$room:$pemain", 0) + 1;
        self::gudang()->put("nyaru:kulit:$room:$pemain", [$v, $isi], now()->addHours(2));
        self::gudang()->put("nyaru:versi:$room:$pemain", $v, now()->addHours(2));

        return $v;
    }

    public static function versi(int $room, int $pemain): int
    {
        return (int) self::gudang()->get("nyaru:versi:$room:$pemain", 0);
    }

    // ---------------------------------------------------------------- aturan

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $ids = $pemain->pluck('id')->all();
        $sesi = $room->isi('nyaru', []) + ['pilih' => null, 'lalu' => null, 'kali' => []];
        $pencari = collect($ids)->shuffle()->sortBy(fn ($id) => $sesi['kali'][$id] ?? 0)->take(count($ids) >= 6 ? 2 : 1)->values()->all();
        foreach ($pencari as $id) {
            $sesi['kali'][$id] = ($sesi['kali'][$id] ?? 0) + 1;
        }
        $peta = isset(NyaruPeta::PETA[$sesi['pilih']]) ? $sesi['pilih'] : collect(array_keys(NyaruPeta::PETA))->reject(fn ($p) => $p === $sesi['lalu'])->random();
        $sesi['lalu'] = $peta;
        foreach (array_values($ids) as $i => $id) {
            [$x, $z] = NyaruPeta::mulai($i);
            self::simpanPosisi($room->id, $id, ['x' => $x, 'y' => 0, 'z' => $z, 'a' => 0, 'p' => 0, 's' => 0, 'n' => 0, 'g' => 0, 'tb' => null, 'w' => microtime(true)]);
            self::gudang()->forget("nyaru:kulit:{$room->id}:$id");
            self::gudang()->forget("nyaru:versi:{$room->id}:$id");
        }
        $room->fase('cat', [
            'mulai_at' => now()->toIso8601String() . '-' . random_int(100, 999), 'urutan' => $ids, 'pencari' => $pencari, 'peta' => $peta, 'nyaru' => $sesi,
            'ketemu' => [], 'siap' => [], 'hasil' => null,
        ]);
        self::siarkan($room);

        return null;
    }

    public static function pilihPeta(GameRoom $room, ?string $peta): void
    {
        if ($peta === null || isset(NyaruPeta::PETA[$peta])) {
            $room->update(['data' => array_merge($room->data ?? [], ['nyaru' => array_merge($room->isi('nyaru', []), ['pilih' => $peta])])]);
        }
    }

    public static function batas(GameRoom $room): Carbon
    {
        return $room->fase_at->copy()->addSeconds(['cat' => self::WAKTU_CAT, 'cari' => self::WAKTU_CARI][$room->fase] ?? self::WAKTU_HASIL);
    }

    /** Yang masih sembunyi: ikut dari awal, belum keluar, bukan pencari, belum ketemu. */
    public static function sembunyi(GameRoom $room): array
    {
        $d = $room->data;

        return array_values(array_diff(array_intersect($d['urutan'], $room->aktif()->pluck('id')->all()), $d['pencari'], array_keys($d['ketemu'])));
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void
    {
        $d = $room->data;
        $sembunyi = self::sembunyi($room);
        if ($aksi === 'siap' && $room->fase === 'cat' && in_array($pemain->id, $sembunyi, true)) {
            $d['siap'] = in_array($pemain->id, $d['siap'], true) ? array_values(array_diff($d['siap'], [$pemain->id])) : [...$d['siap'], $pemain->id];
            $room->forceFill(['data' => $d])->save();
            self::siarkan($room);
            if (! array_diff($sembunyi, $d['siap'])) {
                $this->lanjut($room);
            }
        } elseif ($aksi === 'kena' && $room->fase === 'cari' && in_array($pemain->id, $d['pencari'], true) && in_array($target, $sembunyi, true)) {
            $pos = self::posisi($room->id, [$pemain->id, $target]);
            if (count($pos) < 2 || hypot($pos[$pemain->id]['x'] - $pos[$target]['x'], $pos[$pemain->id]['z'] - $pos[$target]['z']) > self::JARAK + 3) {
                return;
            }
            $d['ketemu'][$target] = ['oleh' => $pemain->id, 'detik' => (int) $room->fase_at->diffInSeconds(now(), true)];
            $room->forceFill(['data' => $d])->save();
            self::siarkan($room);
            $this->cekHabis($room);
        }
    }

    private function cekHabis(GameRoom $room): void
    {
        if (! self::sembunyi($room)) {
            $this->tutup($room, 'habis');
        } elseif (! array_intersect($room->isi('pencari'), $room->aktif()->pluck('id')->all())) {
            $this->tutup($room, 'kabur');
        }
    }

    private function tutup(GameRoom $room, string $sebab): void
    {
        $room->fase('hasil', ['hasil' => ['sebab' => $sebab, 'selamat' => self::sembunyi($room)]]);
        self::siarkan($room);
    }

    public function lanjut(GameRoom $room): void
    {
        if ($room->fase === 'cat') {
            $room->fase('cari');
            self::siarkan($room);
        } elseif ($room->fase === 'cari') {
            $this->tutup($room, 'waktu');
        } else {
            $selamat = $room->isi('hasil')['selamat'] ?? [];
            $room->selesai($selamat ? 'sembunyi' : 'pencari', array_intersect($selamat ?: $room->isi('pencari', []), $room->aktif()->pluck('id')->all()));
        }
    }

    public function periksa(GameRoom $room): void
    {
        if (now()->gte(self::batas($room))) {
            $this->lanjut($room);
        } elseif ($room->fase !== 'hasil') {
            $this->cekHabis($room);
        }
    }
}
