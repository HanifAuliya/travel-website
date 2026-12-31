<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Dapur Kacau: dua tim, dua dapur bersebelahan, pesanan yang sama. Ambil bahan → potong → masak → piring → antar.
 * Boleh masuk dapur lawan: nyolong bahan atau naruh kulit pisang.
 *
 * Fase (database, lewat Livewire): siap → masak → selesai.
 * Isi dapur (siapa pegang apa, kompor, pesanan, skor) ada di cache dan diubah lewat DapurGerakController, biar aksi terasa langsung.
 */
class Dapur extends Aturan
{
    public const TIM = [1 => 'Merah', 2 => 'Biru'];

    public const WAKTU_SIAP = 15;

    public const WAKTU_MASAK = 300;

    /** Matang tapi nggak diangkat sekian detik = gosong. */
    public const JEDA_GOSONG = 12;

    public const LAMA_PESANAN = 80;

    public const JEDA_PESANAN = 18;

    public const MAKS_PESANAN = 4;

    public const JUMLAH_PIRING = 4;

    /** Piring yang sudah diantar balik kotor setelah sekian detik. */
    public const PIRING_BALIK = 6;

    public const MAKS_KULIT = 8;

    public const DENDA = 5;

    /** Jarak ke meja di server; lebih longgar dari HP (1,5). */
    public const JANGKAUAN = 2.8;

    /** bahan => [nama, emoji, perlu dipotong, detik masak (0 = nggak dimasak)] */
    public const BAHAN = [
        'nasi' => ['Nasi', '🍚', false, 8], 'mie' => ['Mie', '🍜', false, 7], 'telur' => ['Telur', '🥚', false, 6],
        'ayam' => ['Ayam', '🍗', true, 9], 'sayur' => ['Sayur', '🥬', true, 0], 'cabai' => ['Cabai', '🌶️', true, 0],
    ];

    /** menu => [nama, isi, poin] */
    public const MENU = [
        'nasitelur' => ['Nasi Telur', ['nasi', 'telur'], 20],
        'mietelur' => ['Mie Telur', ['mie', 'telur'], 20],
        'nasgor' => ['Nasi Goreng', ['nasi', 'telur', 'cabai'], 30],
        'tumis' => ['Tumis Ayam', ['ayam', 'sayur', 'cabai'], 35],
        'mieayam' => ['Mie Ayam', ['mie', 'ayam', 'sayur'], 40],
        'geprek' => ['Ayam Geprek', ['nasi', 'ayam', 'cabai'], 40],
    ];

    public const UKURAN = [22, 10];

    public const MULAI = [5, 7.2];

    /** Dapur kiri (Merah): [jenis, x, z, putaran 90°]. Dapur kanan dicerminkan. Muka depan (sisi kerja) menghadap +z di putaran 0. */
    private const MEJA = [
        ['wastafel', 1.7, 0.6, 0], ['piring', 2.8, 0.6, 0], ['kompor', 4.2, 0.6, 0], ['kompor', 5.3, 0.6, 0], ['kompor', 6.4, 0.6, 0], ['meja', 7.5, 0.6, 0], ['sampah', 9.3, 0.6, 0],
        ['antar', 0.6, 3.6, 1], ['meja', 0.6, 4.9, 1],
        ['talenan', 3.6, 4.6, 0], ['meja', 4.65, 4.6, 0], ['meja', 5.7, 4.6, 0], ['talenan', 6.75, 4.6, 0],
        ['nasi', 1.8, 9.4, 2], ['mie', 2.9, 9.4, 2], ['telur', 4, 9.4, 2], ['ayam', 5.1, 9.4, 2], ['sayur', 6.2, 9.4, 2], ['cabai', 7.3, 9.4, 2], ['pisang', 8.8, 9.4, 2],
    ];

    /** Sekat di tengah, dua celah buat nyelonong ke dapur sebelah: [x1, z1, x2, z2] */
    public const SEKAT = [[10.85, 0, 11.15, 1.6], [10.85, 3.5, 11.15, 6.3], [10.85, 8.2, 11.15, 10]];

    // ---------------------------------------------------------------- dunia

    /** Semua meja dua dapur: [jenis, x, z, putar, tim] */
    public static function meja(): array
    {
        $kanan = array_map(fn ($m) => [$m[0], round(self::UKURAN[0] - $m[1], 2), $m[2], $m[3] === 1 ? 3 : $m[3], 2], self::MEJA);

        return [...array_map(fn ($m) => [...$m, 1], self::MEJA), ...$kanan];
    }

    public static function halangan(): array
    {
        return [...array_map(fn ($m) => [$m[1] - 0.5, $m[2] - ($m[0] === 'antar' ? 0.8 : 0.5), $m[1] + 0.5, $m[2] + ($m[0] === 'antar' ? 0.8 : 0.5)], self::meja()), ...self::SEKAT];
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
        $tok = hash_hmac('sha256', "dapur:{$room->id}:$pemain:" . $room->isi('mulai_at', ''), (string) config('app.key'));
        self::gudang()->put("dapur:tok:$tok", [$room->id, $pemain, $room->isi('mulai_at')], now()->addHours(3));

        return $tok;
    }

    public static function keadaan(int $room): ?array
    {
        return self::gudang()->get("dapur:isi:$room");
    }

    /** Ubah isi dapur satu-satu (terkunci). $f menerima keadaan by reference; return false = nggak ada yang berubah. */
    private static function ubah(int $room, Closure $f): ?array
    {
        return self::gudang()->lock("dapur:kunci:$room", 5)->betweenBlockedAttemptsSleepFor(8)->block(3, function () use ($room, $f) {
            $s = self::keadaan($room);
            if (! $s) {
                return null;
            }
            if ($f($s) !== false) {
                $s['v']++;
                self::gudang()->put("dapur:isi:$room", $s, now()->addHours(3));
            }

            return $s;
        });
    }

    public static function simpanPosisi(int $room, int $pemain, array $pos): void
    {
        self::gudang()->put("dapur:pos:$room:$pemain", $pos, now()->addHours(2));
    }

    public static function posisi(int $room, array $ids): array
    {
        return array_filter(array_combine($ids, array_map(fn ($id) => self::gudang()->get("dapur:pos:$room:$id"), $ids)));
    }

    // ---------------------------------------------------------------- fase (Livewire)

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $tim = [];
        foreach ($pemain->shuffle()->values() as $i => $p) {
            $p->update(['tim' => $tim[$p->id] = $i % 2 + 1]);
        }
        $menu = [];
        while (count($menu) < 40) { // dua-duanya dapat urutan pesanan yang sama; dua pertama yang gampang
            $menu = [...$menu, ...collect(array_keys(self::MENU))->shuffle()->all()];
        }
        $menu = ['nasitelur', 'mietelur', ...$menu];
        $kosong = ['skor' => 0, 'antri' => [], 'urut' => 0, 'baru' => 0, 'bersih' => self::JUMLAH_PIRING, 'kotor' => 0, 'pulang' => [], 'jadi' => 0, 'lewat' => 0];
        $catatan = array_fill_keys(array_keys($tim), ['antar' => 0, 'gosong' => 0, 'jatuh' => 0, 'potong' => 0, 'cuci' => 0]);
        self::gudang()->put("dapur:isi:{$room->id}", [
            'v' => 1, 'mulai' => null, 'tim' => $tim, 't' => [1 => $kosong, 2 => $kosong], 'menu' => $menu, 'pegang' => [], 'isi' => [], 'kulit' => [], 'no' => 0,
            'kejadian' => [], 'catatan' => $catatan,
        ], now()->addHours(3));
        $ke = [1 => 0, 2 => 0];
        foreach ($tim as $id => $t) {
            $x = self::MULAI[0] + [0, -1.5, 1.5, 3][$ke[$t]++ % 4];
            self::simpanPosisi($room->id, $id, ['x' => $t === 1 ? $x : self::UKURAN[0] - $x, 'z' => self::MULAI[1], 'a' => 0, 'g' => 0, 'w' => microtime(true)]);
        }
        $room->fase('siap', ['mulai_at' => now()->toIso8601String(), 'tim' => $tim, 'hasil' => null]);

        return null;
    }

    public static function batas(GameRoom $room): Carbon
    {
        return $room->fase_at->copy()->addSeconds($room->fase === 'siap' ? self::WAKTU_SIAP : self::WAKTU_MASAK);
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void
    {
        // Semua aksi masak lewat DapurGerakController
    }

    public function lanjut(GameRoom $room): void
    {
        if ($room->fase === 'siap') {
            $room->fase('masak');
            self::ubah($room->id, function (&$s) {
                $s['mulai'] = self::kini();
                self::majukan($s);
            });

            return;
        }
        $s = self::ubah($room->id, function (&$s) {
            $s['mulai'] = null; // dapur ditutup
        });
        $skor = [1 => $s['t'][1]['skor'] ?? 0, 2 => $s['t'][2]['skor'] ?? 0];
        $room->forceFill(['data' => array_merge($room->data, ['hasil' => [
            'skor' => $skor, 'jadi' => [1 => $s['t'][1]['jadi'] ?? 0, 2 => $s['t'][2]['jadi'] ?? 0], 'catatan' => $s['catatan'] ?? [],
        ]])]);
        $menang = $skor[1] <=> $skor[2];
        $juara = $menang ? ($menang > 0 ? 1 : 2) : null;
        $room->selesai($juara ? (string) $juara : 'seri', array_intersect(array_keys($room->isi('tim'), $juara, true), $room->aktif()->pluck('id')->all()));
    }

    public function periksa(GameRoom $room): void
    {
        if (now()->gte(self::batas($room))) {
            $this->lanjut($room);
        }
    }

    // ---------------------------------------------------------------- isi dapur

    /** Ada pesanan baru / hangus / piring balik yang sudah waktunya? */
    private static function perluMaju(array $s): bool
    {
        if (! $s['mulai']) {
            return false;
        }
        $kini = self::kini();
        foreach ($s['t'] as $t) {
            if (($t['pulang'] && min($t['pulang']) <= $kini) || ($t['antri'] && min(array_column($t['antri'], 2)) + self::LAMA_PESANAN <= $kini)
                || (count($t['antri']) < self::MAKS_PESANAN && ($t['baru'] <= $kini || count($t['antri']) < 2))) {
                return true;
            }
        }

        return false;
    }

    private static function majukan(array &$s): void
    {
        $kini = self::kini();
        foreach ($s['t'] as $no => &$t) {
            $balik = count(array_filter($t['pulang'], fn ($w) => $w <= $kini));
            $t['kotor'] += $balik;
            $t['pulang'] = array_values(array_filter($t['pulang'], fn ($w) => $w > $kini));
            foreach ($t['antri'] as $i => [, , $lahir]) {
                if ($lahir + self::LAMA_PESANAN <= $kini) {
                    unset($t['antri'][$i]);
                    $t['skor'] = max(0, $t['skor'] - self::DENDA);
                    $t['lewat']++;
                    self::catat($s, ['j' => 'lewat', 'tim' => $no]);
                }
            }
            $t['antri'] = array_values($t['antri']);
            while (count($t['antri']) < 2 || (count($t['antri']) < self::MAKS_PESANAN && $t['baru'] <= $kini)) {
                $t['antri'][] = [$t['urut'] + 1, $s['menu'][$t['urut'] % count($s['menu'])], $kini];
                $t['urut']++;
                $t['baru'] = $kini + self::JEDA_PESANAN;
            }
        }
    }

    private static function catat(array &$s, array $k): void
    {
        $s['no']++;
        $s['kejadian'] = array_slice([...$s['kejadian'], ['n' => $s['no'], ...$k]], -8);
    }

    /** Dipanggil tiap HP kirim posisi. */
    public static function segarkan(int $room): ?array
    {
        $s = self::keadaan($room);

        return $s && self::perluMaju($s) ? self::ubah($room, fn (&$s) => self::perluMaju($s) ? self::majukan($s) : false) : $s;
    }

    /** Keadaan bahan sekarang: 0 mentah, 1 terpotong, 2 matang, 3 gosong. Yang di kompor dihitung dari waktunya. */
    private static function wujud(array $b): int
    {
        if (! isset($b['m'])) {
            return $b['s'];
        }
        $lama = self::kini() - $b['m'];
        $masak = self::BAHAN[$b['j']][3];

        return $lama < $masak ? $b['s'] : ($lama < $masak + self::JEDA_GOSONG ? 2 : 3);
    }

    /** Sudah boleh naik piring? */
    private static function siapSaji(array $b): bool
    {
        return isset(self::BAHAN[$b['j']]) && self::wujud($b) === (self::BAHAN[$b['j']][3] ? 2 : 1);
    }

    private static function kePiring(array &$piring, array $b): bool
    {
        if ($piring['j'] !== 'piring' || ! self::siapSaji($b) || in_array($b['j'], $piring['isi'], true) || count($piring['isi']) >= 3) {
            return false;
        }
        $piring['isi'][] = $b['j'];

        return true;
    }

    /**
     * Satu aksi pemain. $aksi: e (ambil/taruh di meja $i), potong, cuci, lempar (kulit pisang), jatuh (kepeleset kulit $i).
     * Aksi yang nggak masuk akal diabaikan.
     */
    public static function kerja(int $room, int $id, string $aksi, int $i): ?array
    {
        return self::ubah($room, function (&$s) use ($room, $id, $aksi, $i) {
            if (! $s['mulai'] || ! isset($s['tim'][$id]) || ! ($pos = self::posisi($room, [$id])[$id] ?? null)) {
                return false;
            }
            $h = $s['pegang'][$id] ?? null;
            if ($aksi === 'lempar') {
                if (($h['j'] ?? '') !== 'pisang') {
                    return false;
                }
                unset($s['pegang'][$id]);
                $s['no']++;
                $x = max(0.4, min(self::UKURAN[0] - 0.4, $pos['x'] + sin($pos['a']) * 0.9));
                $z = max(0.4, min(self::UKURAN[1] - 0.4, $pos['z'] + cos($pos['a']) * 0.9));
                foreach (self::halangan() as [$a, $b, $c, $d]) { // jangan nyangkut di dalam meja
                    if ($x > $a - 0.1 && $x < $c + 0.1 && $z > $b - 0.1 && $z < $d + 0.1) {
                        [$x, $z] = [$pos['x'], $pos['z']];
                    }
                }
                $s['kulit'] = array_slice([...$s['kulit'], [$s['no'], round($x, 2), round($z, 2), $id]], -self::MAKS_KULIT);

                return true;
            }
            if ($aksi === 'jatuh') {
                $ke = array_search($i, array_column($s['kulit'], 0), true);
                if ($ke === false) {
                    return false;
                }
                [, , , $oleh] = $s['kulit'][$ke];
                array_splice($s['kulit'], $ke, 1);
                if (($h['j'] ?? '') === 'piring') {
                    $s['t'][$s['tim'][$id]]['pulang'][] = self::kini() + self::PIRING_BALIK;
                }
                unset($s['pegang'][$id]);
                $s['catatan'][$id]['jatuh']++;
                self::catat($s, ['j' => 'jatuh', 'siapa' => $id, 'oleh' => $oleh]);

                return true;
            }
            $m = self::meja()[$i] ?? null;
            if (! $m || hypot($m[1] - $pos['x'], $m[2] - $pos['z']) > self::JANGKAUAN) {
                return false;
            }
            $t = &$s['t'][$m[4]];
            if ($aksi === 'cuci') {
                if ($m[0] !== 'wastafel' || $t['kotor'] < 1) {
                    return false;
                }
                $t['kotor']--;
                $t['bersih']++;
                $s['catatan'][$id]['cuci']++;

                return true;
            }
            $c = $s['isi'][$i] ?? null;
            if ($aksi === 'potong') {
                if ($m[0] !== 'talenan' || ! $c || $c['s'] !== 0) {
                    return false;
                }
                $s['isi'][$i]['s'] = 1;
                $s['catatan'][$id]['potong']++;

                return true;
            }

            return $aksi === 'e' && self::ambilTaruh($s, $t, $id, $i, $m, $h, $c);
        });
    }

    private static function ambilTaruh(array &$s, array &$t, int $id, int $i, array $m, ?array $h, ?array $c): bool
    {
        $pegang = function (?array $b) use (&$s, $id) {
            if ($b) {
                $s['pegang'][$id] = $b;
            } else {
                unset($s['pegang'][$id]);
            }

            return true;
        };
        if (isset(self::BAHAN[$m[0]]) || $m[0] === 'pisang') {
            return match (true) {
                ! $h => $pegang(['j' => $m[0], 's' => 0]),
                $h['j'] === $m[0] && $h['s'] === 0 => $pegang(null), // nggak jadi, balikin
                default => false,
            };
        }
        if ($m[0] === 'sampah') {
            return match (true) {
                ! $h => false,
                $h['j'] === 'piring' => $h['isi'] ? $pegang(['j' => 'piring', 'isi' => []]) : false,
                default => $pegang(null),
            };
        }
        if ($m[0] === 'piring') {
            if (($h['j'] ?? '') === 'piring' && ! $h['isi']) {
                $t['bersih']++;

                return $pegang(null);
            }
            $p = ['j' => 'piring', 'isi' => []];
            if ($t['bersih'] < 1 || ($h && ! self::kePiring($p, $h))) {
                return false;
            }
            $t['bersih']--;

            return $pegang($p);
        }
        if ($m[0] === 'antar') {
            if (($h['j'] ?? '') !== 'piring' || $s['tim'][$id] !== $m[4]) {
                return false;
            }
            foreach ($t['antri'] as $k => [, $menu, $lahir]) {
                [, $isi, $poin] = self::MENU[$menu];
                if (count($isi) === count($h['isi']) && ! array_diff($isi, $h['isi'])) {
                    $tip = (int) round(10 * max(0, 1 - (self::kini() - $lahir) / self::LAMA_PESANAN));
                    $t['skor'] += $poin + $tip;
                    $t['jadi']++;
                    array_splice($t['antri'], $k, 1);
                    $t['pulang'][] = self::kini() + self::PIRING_BALIK;
                    $s['catatan'][$id]['antar']++;
                    self::catat($s, ['j' => 'antar', 'siapa' => $id, 'tim' => $m[4], 'menu' => $menu, 'poin' => $poin + $tip]);

                    return $pegang(null);
                }
            }
            self::catat($s, ['j' => 'tolak', 'siapa' => $id]);

            return true;
        }
        if (! in_array($m[0], ['meja', 'talenan', 'kompor'], true)) {
            return false;
        }
        // Naruh di tempat kosong
        if (! $c) {
            $bahan = self::BAHAN[$h['j'] ?? ''] ?? null;
            $boleh = $h && match ($m[0]) {
                'meja' => true,
                'talenan' => $bahan && $bahan[2] && $h['s'] === 0,
                'kompor' => $bahan && $bahan[3] && $h['s'] === ($bahan[2] ? 1 : 0),
            };
            if (! $boleh) {
                return false;
            }
            $s['isi'][$i] = $m[0] === 'kompor' ? [...$h, 'm' => self::kini()] : $h;

            return $pegang(null);
        }
        if (! $h) {
            if ($m[0] === 'kompor') {
                $c = ['j' => $c['j'], 's' => self::wujud($c)];
                if ($c['s'] < 2) {
                    return false; // belum matang
                }
                if ($c['s'] === 3) {
                    $s['catatan'][$id]['gosong']++;
                    self::catat($s, ['j' => 'gosong', 'siapa' => $id]);
                }
            }
            unset($s['isi'][$i]);

            return $pegang($c);
        }
        // Gabung ke piring, dari tangan ke meja atau sebaliknya
        if (self::kePiring($h, $c)) {
            unset($s['isi'][$i]);

            return $pegang($h);
        }
        if (self::kePiring($s['isi'][$i], $h)) {
            return $pegang(null);
        }

        return false;
    }

    /** Yang dikirim ke HP. */
    public static function untukHp(array $s): array
    {
        return [
            'mulai' => $s['mulai'], 'pegang' => (object) $s['pegang'], 'isi' => (object) $s['isi'], 'kulit' => $s['kulit'], 'kejadian' => $s['kejadian'],
            't' => array_map(fn ($t) => ['skor' => $t['skor'], 'antri' => $t['antri'], 'bersih' => $t['bersih'], 'kotor' => $t['kotor']], $s['t']),
        ];
    }
}
