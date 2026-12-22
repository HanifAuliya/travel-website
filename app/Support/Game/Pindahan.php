<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Pindahan Rumah: dua tim, dua rumah kembar. Perabot digotong bareng (minimal 2 orang) lewat pintu & tangga ke truk.
 * Dorongan semua pemegang dijumlah: searah = jalan, beda arah di dua ujung = muter, saling tarik = tegang lalu jatuh.
 *
 * Fase (database): siap → angkut → selesai. Gerak perabot dihitung di server tiap ada HP yang lapor
 * (PindahanGerakController), disimpan di cache per tim, jadi nggak ada HP yang jadi "pusat".
 */
class Pindahan extends Aturan
{
    public const TIM = [1 => 'Merah', 2 => 'Biru'];

    public const WAKTU_SIAP = 20;

    public const WAKTU_ANGKUT = 420;

    /** Satu tim beres duluan: tim lain masih dikasih waktu segini. */
    public const SISA_AKHIR = 45;

    public const BONUS_DULUAN = 50;

    public const UKURAN = [24, 17];

    public const TINGGI = 1.5;

    /** Tangga di rumah kiri: [x1, z1, x2, z2], turun ke arah +z */
    public const TANGGA = [8.2, 5, 11, 8];

    /** Tempat naruh barang di belakang truk (yang dihitung titik tengah barangnya) */
    public const ZONA = [5.2, 12.3, 7.7, 15.9];

    public const TRUK = [7.9, 12.6, 10.9, 15.6];

    /** kunci => [nama, emoji, lebar, dalam, nilai, kecepatan, x, z, putaran] di rumah kiri */
    public const BARANG = [
        'sofa' => ['Sofa', '🛋️', 2.2, 0.9, 50, 2.7, 2.2, 5.65, 0],
        'akuarium' => ['Akuarium', '🐠', 1.4, 0.7, 60, 2.7, 6.6, 10.6, 0],
        'kulkas' => ['Kulkas', '🧊', 1.0, 0.9, 60, 2.2, 9.1, 10.75, 0],
        'kasur' => ['Kasur', '🛏️', 2.0, 1.3, 40, 2.9, 1.9, 1.2, 0],
        'lemari' => ['Lemari', '🚪', 1.6, 0.8, 50, 2.5, 3.6, 4.1, 0],
        'piano' => ['Piano', '🎹', 1.9, 1.0, 80, 2.0, 7.3, 1.1, 0],
    ];

    private const TEMBOK = [
        [-1, -1, 0, 18], [-1, -1, 12, 0], [11, -1, 12, 18], [-1, 17, 12, 18],
        [0, 11.4, 1.5, 11.6], [3.4, 11.4, 11, 11.6],
        [0, 4.9, 8.2, 5.1], [8.1, 5.1, 8.3, 8],
        [5.4, 0, 5.6, 1.5], [5.4, 3.4, 5.6, 4.9],
        [4.9, 5.1, 5.1, 6.2], [4.9, 8.1, 5.1, 11.4],
        self::TRUK,
        [10.3, 10.7, 11, 11.4], [0, 10.7, 0.7, 11.4], // pot tanaman
    ];

    public const BENTUR = 8;

    public const JATUH = 15;

    private const LANGKAH = 0.05;

    // ---------------------------------------------------------------- dunia

    private static function cermin(array $k, int $tim): array
    {
        return $tim === 1 ? $k : [self::UKURAN[0] - $k[2], $k[1], self::UKURAN[0] - $k[0], $k[3]];
    }

    /** Tembok rumah satu tim: [x1, z1, x2, z2] */
    public static function tembok(int $tim): array
    {
        return array_map(fn ($k) => self::cermin($k, $tim), self::TEMBOK);
    }

    public static function zona(int $tim): array
    {
        return self::cermin(self::ZONA, $tim);
    }

    private static function diTangga(float $x, float $z, int $tim): bool
    {
        [$a, $b, $c, $d] = self::cermin(self::TANGGA, $tim);

        return $x > $a && $x < $c && $z > $b && $z < $d;
    }

    /** Titik pegangan ke-$h (0–3, dua di tiap ujung), relatif ke tengah barang & sudah diputar. */
    public static function pegangan(string $jenis, int $h, float $a): array
    {
        [, , $l, $d] = self::BARANG[$jenis];
        $lx = ($h % 2 ? 1 : -1) * ($l / 2 + 0.32);
        $lz = ($h === 1 || $h === 2 ? 1 : -1) * $d * 0.27;

        return [$lx * cos($a) + $lz * sin($a), -$lx * sin($a) + $lz * cos($a)];
    }

    /** Dua kotak berputar saling tumpuk? Kotak: [x, z, setengah lebar, setengah dalam, sudut] */
    private static function tumpuk(array $p, array $q): bool
    {
        $dx = $q[0] - $p[0];
        $dz = $q[1] - $p[1];
        foreach ([$p[4], $q[4]] as $a) {
            foreach ([[cos($a), -sin($a)], [sin($a), cos($a)]] as [$ux, $uz]) {
                $r = 0;
                foreach ([$p, $q] as $k) {
                    $r += $k[2] * abs(cos($k[4]) * $ux - sin($k[4]) * $uz) + $k[3] * abs(sin($k[4]) * $ux + cos($k[4]) * $uz);
                }
                if (abs($dx * $ux + $dz * $uz) >= $r) {
                    return false;
                }
            }
        }

        return true;
    }

    /** Barang $jenis muat di (x, z, sudut)? $lain = kotak barang lain yang belum dikirim. */
    public static function muat(string $jenis, float $x, float $z, float $a, int $tim, array $lain = []): bool
    {
        static $kotak = [];
        $kotak[$tim] ??= array_map(fn ($k) => [($k[0] + $k[2]) / 2, ($k[1] + $k[3]) / 2, ($k[2] - $k[0]) / 2, ($k[3] - $k[1]) / 2, 0.0], self::tembok($tim));
        [, , $l, $d] = self::BARANG[$jenis];
        $saya = [$x, $z, $l / 2, $d / 2, $a];
        foreach ([...$kotak[$tim], ...$lain] as $k) {
            if (self::tumpuk($saya, $k)) {
                return false;
            }
        }

        return true;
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
        $tok = hash_hmac('sha256', "pindahan:{$room->id}:$pemain:" . $room->isi('mulai_at', ''), (string) config('app.key'));
        self::gudang()->put("pindahan:tok:$tok", [$room->id, $pemain, $room->isi('tim')[$pemain] ?? 0, $room->isi('mulai_at')], now()->addHours(3));

        return $tok;
    }

    public static function keadaan(int $room, int $tim): ?array
    {
        return self::gudang()->get("pindahan:isi:$room:$tim");
    }

    private static function simpan(int $room, int $tim, array $s): void
    {
        self::gudang()->put("pindahan:isi:$room:$tim", $s, now()->addHours(3));
    }

    private static function ubah(int $room, int $tim, Closure $f): ?array
    {
        return self::gudang()->lock("pindahan:kunci:$room:$tim", 5)->betweenBlockedAttemptsSleepFor(8)->block(3, function () use ($room, $tim, $f) {
            $s = self::keadaan($room, $tim);
            if ($s) {
                $f($s);
                self::simpan($room, $tim, $s);
            }

            return $s;
        });
    }

    public static function simpanPosisi(int $room, int $pemain, array $pos): void
    {
        self::gudang()->put("pindahan:pos:$room:$pemain", $pos, now()->addHours(2));
    }

    public static function posisi(int $room, array $ids): array
    {
        return array_filter(array_combine($ids, array_map(fn ($id) => self::gudang()->get("pindahan:pos:$room:$id"), $ids)));
    }

    // ---------------------------------------------------------------- fase (Livewire)

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $tim = [];
        $mulaiAt = now()->toIso8601String();
        foreach ($pemain->shuffle()->values() as $i => $p) {
            $p->update(['tim' => $tim[$p->id] = $i % 2 + 1]);
        }
        foreach ([1, 2] as $t) {
            $ids = array_keys($tim, $t, true);
            $barang = [];
            foreach (self::BARANG as $j => [, , , , , , $x, $z, $a]) {
                $barang[$j] = ['x' => $t === 1 ? $x : self::UKURAN[0] - $x, 'z' => $z, 'a' => $t === 1 ? $a : -$a, 'vx' => 0, 'vz' => 0, 'w' => 0, 'utuh' => 100, 'tegang' => 0, 'kebal' => 0, 'kirim' => 0];
            }
            self::simpan($room->id, $t, [
                'main' => $mulaiAt, 'mulai' => null, 't' => self::kini(), 'barang' => $barang, 'pegang' => [], 'lihat' => array_fill_keys($ids, self::kini()), 'skor' => 0, 'tamat' => null, 'no' => 0, 'kejadian' => [],
                'catatan' => array_fill_keys($ids, ['gotong' => 0, 'jatuh' => 0, 'kirim' => 0]),
            ]);
            foreach ($ids as $i => $id) {
                $x = 2.2 + $i * 1.1;
                self::simpanPosisi($room->id, $id, ['x' => $t === 1 ? $x : self::UKURAN[0] - $x, 'z' => 14.2, 'a' => M_PI, 'g' => 0, 'w' => microtime(true)]);
            }
        }
        $room->fase('siap', ['mulai_at' => $mulaiAt, 'tim' => $tim, 'hasil' => null]);

        return null;
    }

    public static function batas(GameRoom $room): Carbon
    {
        $batas = $room->fase_at->copy()->addSeconds($room->fase === 'siap' ? self::WAKTU_SIAP : self::WAKTU_ANGKUT);
        $tamat = array_filter([self::keadaan($room->id, 1)['tamat'] ?? null, self::keadaan($room->id, 2)['tamat'] ?? null]);
        if ($room->fase !== 'angkut' || ! $tamat) {
            return $batas;
        }

        return $batas->min(Carbon::createFromTimestampMs((int) ((count($tamat) === 2 ? max($tamat) + 3 : min($tamat) + self::SISA_AKHIR) * 1000)));
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void
    {
        // Semua aksi lewat PindahanGerakController
    }

    public function lanjut(GameRoom $room): void
    {
        if ($room->fase === 'siap') {
            $room->fase('angkut');
            foreach ([1, 2] as $t) {
                self::ubah($room->id, $t, function (&$s) {
                    $s['mulai'] = $s['t'] = self::kini();
                });
            }

            return;
        }
        $s = [];
        foreach ([1, 2] as $t) {
            $s[$t] = self::ubah($room->id, $t, function (&$s) {
                $s['mulai'] = null;
                $s['pegang'] = [];
            });
        }
        $duluan = collect([1, 2])->filter(fn ($t) => $s[$t]['tamat'] ?? null)->sortBy(fn ($t) => $s[$t]['tamat'])->first();
        $skor = array_map(fn ($q) => $q['skor'] ?? 0, $s);
        if ($duluan) {
            $skor[$duluan] += self::BONUS_DULUAN;
        }
        $room->forceFill(['data' => array_merge($room->data, ['hasil' => [
            'skor' => $skor, 'duluan' => $duluan, 'catatan' => ($s[1]['catatan'] ?? []) + ($s[2]['catatan'] ?? []),
            'barang' => array_map(fn ($q) => array_map(fn ($b) => $b['kirim'] ? $b['utuh'] : null, $q['barang'] ?? []), $s),
        ]])]);
        $banding = $skor[1] <=> $skor[2];
        $juara = $banding ? ($banding > 0 ? 1 : 2) : null;
        $room->selesai($juara ? (string) $juara : 'seri', array_intersect(array_keys($room->isi('tim'), $juara, true), $room->aktif()->pluck('id')->all()));
    }

    public function periksa(GameRoom $room): void
    {
        if (now()->gte(self::batas($room))) {
            $this->lanjut($room);
        }
    }

    // ---------------------------------------------------------------- gotong-gotong

    private static function catat(array &$s, array $k): void
    {
        $s['no']++;
        $s['kejadian'] = array_slice([...$s['kejadian'], ['n' => $s['no'], ...$k]], -6);
    }

    /** Minimal berapa orang biar keangkat: 2, atau 1 kalau timnya memang tinggal sendirian. */
    public static function butuh(array $s): int
    {
        return min(2, max(1, count(array_filter($s['lihat'], fn ($w) => $s['t'] - $w < 10))));
    }

    /**
     * Dipanggil tiap HP lapor: majukan gerak perabot timnya, lalu simpan arah dorong ($ux, $uz) pemain ini.
     * $aksi: pegang (barang $jenis, pegangan $h) atau lepas.
     */
    public static function lapor(int $room, int $tim, int $id, float $ux, float $uz, ?string $aksi = null, ?string $jenis = null, int $h = -1): ?array
    {
        return self::ubah($room, $tim, function (&$s) use ($room, $tim, $id, $ux, $uz, $aksi, $jenis, $h) {
            if (! isset($s['catatan'][$id])) {
                return; // token dari permainan sebelumnya
            }
            $kini = self::kini();
            if ($s['mulai']) {
                // Kelamaan nggak ada yang lapor: lanjut dari sekarang aja, jangan loncat
                $s['t'] = max($s['t'], $kini - 0.5);
                while ($s['t'] + self::LANGKAH <= $kini) {
                    $s['t'] += self::LANGKAH;
                    self::langkah($s, $tim);
                }
            } else {
                $s['t'] = $kini;
            }
            $s['lihat'][$id] = $kini;
            if (! $s['mulai']) {
                return;
            }
            if ($aksi === 'lepas') {
                unset($s['pegang'][$id]);
            } elseif ($aksi === 'pegang' && ! isset($s['pegang'][$id]) && isset($s['barang'][$jenis]) && ! $s['barang'][$jenis]['kirim'] && $h >= 0 && $h < 4) {
                $b = $s['barang'][$jenis];
                [$rx, $rz] = self::pegangan($jenis, $h, $b['a']);
                $pos = self::posisi($room, [$id])[$id] ?? null;
                $dipakai = array_filter($s['pegang'], fn ($p) => $p[0] === $jenis && $p[1] === $h);
                if ($pos && ! $dipakai && hypot($b['x'] + $rx - $pos['x'], $b['z'] + $rz - $pos['z']) < 2.6) {
                    $s['pegang'][$id] = [$jenis, $h, 0, 0];
                }
            }
            if (isset($s['pegang'][$id])) {
                $p = max(1, hypot($ux, $uz));
                $s['pegang'][$id][2] = round($ux / $p, 2);
                $s['pegang'][$id][3] = round($uz / $p, 2);
            }
        });
    }

    private static function langkah(array &$s, int $tim): void
    {
        $dt = self::LANGKAH;
        foreach ($s['pegang'] as $id => $p) {
            $diam = $s['t'] - ($s['lihat'][$id] ?? 0);
            if ($diam > 5) {
                unset($s['pegang'][$id]); // HP-nya hilang
            } elseif ($diam > 1.2) {
                $s['pegang'][$id][2] = $s['pegang'][$id][3] = 0;
            }
        }
        $butuh = self::butuh($s);
        foreach ($s['barang'] as $j => &$b) {
            if ($b['kirim']) {
                continue;
            }
            $orang = array_filter($s['pegang'], fn ($p) => $p[0] === $j);
            $n = count($orang);
            $b['kebal'] = max(0, $b['kebal'] - $dt);
            $tangga = self::diTangga($b['x'], $b['z'], $tim);
            $vx = $vz = $w = 0;
            $tarik = 0;
            if ($n >= $butuh) {
                $kec = self::BARANG[$j][5] * (1 + 0.12 * ($n - 2)) * ($tangga ? 0.65 : 1);
                $vx = array_sum(array_column($orang, 2)) / $n;
                $vz = array_sum(array_column($orang, 3)) / $n;
                $lengan = array_map(fn ($p) => self::pegangan($j, $p[1], $b['a']), $orang);
                $puntir = $jari = 0;
                foreach ($orang as $id => $p) {
                    [$rx, $rz] = $lengan[$id];
                    $puntir += $n === 1 ? 0.5 * ($rz * $p[2] - $rx * $p[3]) : $rz * ($p[2] - $vx) - $rx * ($p[3] - $vz);
                    $jari += $rx * $rx + $rz * $rz;
                }
                $w = $puntir / ($jari + 0.2);
                if ($n > 1) {
                    foreach ($orang as $id => $p) {
                        [$rx, $rz] = $lengan[$id];
                        $tarik += hypot($p[2] - $vx - $w * $rz, $p[3] - $vz + $w * $rx) / $n;
                    }
                }
                [$vx, $vz, $w] = [$vx * $kec, $vz * $kec, $w * $kec];
            }
            $b['tegang'] = max(0, min(1, $b['tegang'] + ($tarik > 0.6 ? ($tangga ? 0.95 : 0.6) : -0.8) * $dt));
            if ($b['tegang'] >= 1) {
                self::jatuhkan($s, $b, $j, 'jatuh');

                continue;
            }
            if ($tangga && $n < $butuh) {
                $vz = 3.4; // dilepas di tangga: meluncur ke bawah
                $b['luncur'] = true;
            }
            $f = 1 - exp(-$dt * 7);
            $b['vx'] += ($vx - $b['vx']) * $f;
            $b['vz'] += ($vz - $b['vz']) * $f;
            $b['w'] += ($w - $b['w']) * $f;
            if (abs($b['vx']) + abs($b['vz']) + abs($b['w']) < 0.02) {
                $b['vx'] = $b['vz'] = $b['w'] = 0;
            } else {
                self::geser($s, $b, $j, $tim, $dt);
            }
            if (($b['luncur'] ?? false) && ! self::diTangga($b['x'], $b['z'], $tim)) {
                unset($b['luncur']);
                if ($n < $butuh) {
                    self::jatuhkan($s, $b, $j, 'luncur');
                }
            }
            if ($n >= $butuh) {
                foreach ($orang as $id => $p) {
                    $s['catatan'][$id]['gotong'] = round(($s['catatan'][$id]['gotong'] ?? 0) + hypot($b['vx'], $b['vz']) * $dt, 2);
                }
            }
            [$x1, $z1, $x2, $z2] = self::zona($tim);
            if ($b['x'] > $x1 && $b['x'] < $x2 && $b['z'] > $z1 && $b['z'] < $z2 && $n) {
                $nilai = (int) round(self::BARANG[$j][4] * $b['utuh'] / 100);
                $b['kirim'] = count(array_filter($s['barang'], fn ($q) => $q['kirim'])) + 1;
                $s['skor'] += $nilai;
                foreach ($orang as $id => $p) {
                    $s['catatan'][$id]['kirim']++;
                    unset($s['pegang'][$id]);
                }
                self::catat($s, ['j' => 'kirim', 'b' => $j, 'nilai' => $nilai]);
                if ($b['kirim'] === count(self::BARANG)) {
                    $s['tamat'] = $s['t'];
                }
            }
        }
    }

    private static function jatuhkan(array &$s, array &$b, string $j, string $sebab): void
    {
        $b['utuh'] = max(10, $b['utuh'] - self::JATUH);
        $b['vx'] = $b['vz'] = $b['w'] = $b['tegang'] = 0;
        foreach ($s['pegang'] as $id => $p) {
            if ($p[0] === $j) {
                $s['catatan'][$id]['jatuh']++;
                unset($s['pegang'][$id]);
            }
        }
        self::catat($s, ['j' => $sebab, 'b' => $j]);
    }

    /** Geser sejauh satu langkah; mentok = coba menyusur tembok atau muter sedikit. */
    private static function geser(array &$s, array &$b, string $j, int $tim, float $dt): void
    {
        $lain = [];
        foreach ($s['barang'] as $k => $q) {
            if ($k !== $j && ! $q['kirim']) {
                $lain[] = [$q['x'], $q['z'], self::BARANG[$k][2] / 2, self::BARANG[$k][3] / 2, $q['a']];
            }
        }
        [$dx, $dz, $da] = [$b['vx'] * $dt, $b['vz'] * $dt, $b['w'] * $dt];
        foreach ([[1, 1, $da], [1, 1, $da + 0.03], [1, 1, $da - 0.03], [1, 1, 0], [1, 0, $da], [0, 1, $da], [1, 0, 0], [0, 1, 0], [0, 0, $da]] as [$kx, $kz, $a]) {
            if (! self::muat($j, $b['x'] + $dx * $kx, $b['z'] + $dz * $kz, $b['a'] + $a, $tim, $lain)) {
                continue;
            }
            $hilang = hypot($kx ? 0 : $b['vx'], $kz ? 0 : $b['vz']);
            $b['x'] += $dx * $kx;
            $b['z'] += $dz * $kz;
            $b['a'] += $a;
            $b['vx'] *= $kx;
            $b['vz'] *= $kz;
            self::bentur($s, $b, $j, $hilang);

            return;
        }
        $hilang = hypot($b['vx'], $b['vz']);
        $b['vx'] = $b['vz'] = $b['w'] = 0;
        self::bentur($s, $b, $j, $hilang);
    }

    private static function bentur(array &$s, array &$b, string $j, float $kencang): void
    {
        if ($kencang < 1.3 || $b['kebal'] > 0) {
            return;
        }
        $b['kebal'] = 1.5;
        $b['utuh'] = max(10, $b['utuh'] - self::BENTUR);
        self::catat($s, ['j' => 'bentur', 'b' => $j]);
    }

    /** Yang dikirim ke HP: b = [x, z, sudut, utuh, tegang, kirim] per barang, p = pegangan [barang, titik, arah x, arah z] */
    public static function untukHp(array $s): array
    {
        return [
            't' => round($s['t'], 3), 'mulai' => (bool) $s['mulai'], 'skor' => $s['skor'], 'butuh' => self::butuh($s), 'kejadian' => $s['kejadian'], 'p' => (object) $s['pegang'],
            'b' => array_map(fn ($b) => [round($b['x'], 3), round($b['z'], 3), round($b['a'], 3), $b['utuh'], round($b['tegang'], 2), $b['kirim']], $s['barang']),
        ];
    }
}
