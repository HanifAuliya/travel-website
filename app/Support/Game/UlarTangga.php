<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Ular Tangga: papan 1–100, gantian lempar dadu. Kena kaki tangga → naik; kena kepala ular → turun.
 * Dapat 6 → lempar lagi. Harus pas di 100; kelebihan → mantul mundur. Yang pertama sampai 100 menang.
 * Berhenti di kotak yang udah ada orangnya → orang itu kesenggol mundur satu kotak.
 *
 * Dadu dilempar di server (random_int) biar nggak bisa dicurangi. Tiap lemparan dicatat sebagai "kejadian"
 * (langkah demi langkah) supaya semua HP bisa memutar animasi yang sama.
 */
class UlarTangga extends Aturan
{
    public const WAKTU_GILIRAN = 20;

    /** kaki tangga => puncaknya */
    public const TANGGA = [4 => 25, 13 => 46, 33 => 49, 42 => 63, 50 => 69, 62 => 81, 74 => 92];

    /** kepala ular => ekornya */
    public const ULAR = [27 => 5, 40 => 3, 43 => 18, 54 => 31, 66 => 45, 76 => 58, 89 => 53, 95 => 75, 99 => 41];

    /** Warna badan ular (berurutan sesuai ULAR): [badan, belang] */
    public const WARNA_ULAR = [
        ['#4A9C5A', '#C8E6A0'], ['#E0533A', '#FFD25E'], ['#3A6EA5', '#BFE0FA'], ['#8E5BB5', '#F2D8FF'],
        ['#E8A33D', '#7A4A1E'], ['#2F5A3B', '#E8D8A8'], ['#D9483B', '#FFFFFF'], ['#2BB5B0', '#1E5E5B'], ['#EC6FA4', '#FFE3EF'],
    ];

    /**
     * Gaya tiap ular biar nggak ada yang kembar: [pola kulit, bentuk kepala, mata, tebal, gelombang, liuk].
     * pola: belang|cincin|punggung|bintik|sisik|kobra|zebra|totol|hati.
     */
    public const GAYA_ULAR = [
        ['belang', 'bulat', 'biasa', 3.0, 1.0, 1.0],
        ['cincin', 'segitiga', 'galak', 2.8, 1.4, .8],
        ['punggung', 'bulat', 'ngantuk', 3.2, .8, 1.2],
        ['bintik', 'tanduk', 'biasa', 3.0, 1.2, 1.0],
        ['sisik', 'segitiga', 'galak', 2.7, 1.6, .7],
        ['kobra', 'kobra', 'galak', 3.3, .9, 1.1],
        ['zebra', 'bulat', 'imut', 2.9, 1.1, 1.0],
        ['totol', 'tanduk', 'ngantuk', 3.1, 1.3, .9],
        ['hati', 'imut', 'imut', 3.0, 1.0, 1.2],
    ];

    /** Titik tengah kotak $n di papan (koordinat 0–100, kotak 1 di kiri bawah, zig-zag ke atas). */
    public static function titik(int $n): array
    {
        $n = max(1, min(100, $n));
        $baris = intdiv($n - 1, 10);
        $kolom = $baris % 2 === 0 ? ($n - 1) % 10 : 9 - ($n - 1) % 10;

        return [$kolom * 10 + 5, (9 - $baris) * 10 + 5];
    }

    /** Titik-titik badan ular dari kepala (indeks 0) ke ekor (32), meliuk sesuai gayanya & nggak keluar papan. */
    public static function badanUlar(int $kepala, int $ekor): array
    {
        [$x1, $y1] = self::titik($kepala);
        [$x2, $y2] = self::titik($ekor);
        $urut = array_search($kepala, array_keys(self::ULAR), true);
        [, , , , $kaliGelombang, $kaliLiuk] = self::GAYA_ULAR[$urut === false ? 0 : $urut % count(self::GAYA_ULAR)];
        $dx = $x2 - $x1;
        $dy = $y2 - $y1;
        $panjang = max(1, sqrt($dx * $dx + $dy * $dy));
        [$nx, $ny] = [-$dy / $panjang, $dx / $panjang]; // tegak lurus
        $liuk = max(1.5, min(3.6, $panjang / 12)) * $kaliLiuk;
        $gelombang = max(1, round($panjang / 22 * $kaliGelombang));
        $titik = [];
        for ($i = 0; $i <= 32; $i++) {
            $t = $i / 32;
            $o = sin($t * M_PI * 2 * $gelombang) * $liuk * sin($t * M_PI); // ujung-ujungnya lurus
            [$bx, $by] = [$x1 + $dx * $t, $y1 + $dy * $t];
            [$x, $y] = [$bx + $nx * $o, $by + $ny * $o];
            // Liukan yang bakal keluar papan dibalik ke dalam (bukan dipepet ke tepi)
            if ($x < 4.6 || $x > 95.4 || $y < 4.6 || $y > 95.4) {
                [$x, $y] = [$bx - $nx * $o, $by - $ny * $o];
            }
            $titik[] = [round(max(4.6, min(95.4, $x)), 2), round(max(4.6, min(95.4, $y)), 2)];
        }

        return $titik;
    }

    /** Path SVG dari sebagian titik badan (dipakai buat badan yang makin ke ekor makin kecil). */
    public static function pathTitik(array $titik): string
    {
        return 'M' . implode(' L', array_map(fn ($t) => $t[0] . ' ' . $t[1], $titik));
    }

    /** Jalur SVG badan ular dari kepala ke ekor (juga jadi rel bidak waktu meluncur turun). */
    public static function jalurUlar(int $kepala, int $ekor): string
    {
        return self::pathTitik(self::badanUlar($kepala, $ekor));
    }

    /**
     * Posisi & arah hadap kepala ular [x, y, derajat]. Normalnya menghadap searah badan (menjauhi ekor);
     * kalau kepala + lidahnya bakal keluar papan (ular di baris/kolom pinggir), kepalanya menoleh ke dalam.
     */
    public static function kepalaUlar(int $kepala, int $ekor): array
    {
        [$hx, $hy] = self::titik($kepala);
        [$ex, $ey] = self::titik($ekor);
        $dasar = rad2deg(atan2($hy - $ey, $hx - $ex));
        $muat = function (float $deg) use ($hx, $hy): bool {
            $r = deg2rad($deg);
            foreach ([5.8, 3.6] as $jarak) { // ujung lidah & ujung kepala
                [$x, $y] = [$hx + cos($r) * $jarak, $hy + sin($r) * $jarak];
                if ($x < 1.5 || $x > 98.5 || $y < 1.5 || $y > 98.5) {
                    return false;
                }
            }

            return true;
        };
        foreach ([0, 40, -40, 80, -80, 120, -120, 180] as $geser) {
            if ($muat($dasar + $geser)) {
                return [$hx, $hy, round($dasar + $geser, 1)];
            }
        }

        return [$hx, $hy, round($dasar, 1)];
    }

    public static function giliran(GameRoom $room): ?int
    {
        return $room->status === 'main' ? $room->isi('giliran') : null;
    }

    public static function batas(GameRoom $room): ?Carbon
    {
        $mulai = $room->isi('giliran_at');

        return $mulai && $room->status === 'main' ? Carbon::parse($mulai)->addSeconds(self::WAKTU_GILIRAN) : null;
    }

    // ---------------------------------------------------------------- jalannya game

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $urutan = $pemain->pluck('id')->shuffle()->values()->all();
        $room->fase('main', [
            'posisi' => array_fill_keys($urutan, 1),
            'urutan' => $urutan, 'giliran' => $urutan[0], 'giliran_at' => now()->toIso8601String(),
            'kejadian' => null, 'seq' => 0, 'riwayat' => [], 'lempar' => array_fill_keys($urutan, 0),
        ]);

        return null;
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target): void
    {
        if ($aksi === 'lempar' && $room->isi('giliran') === $pemain->id) {
            $this->lempar($room, $pemain->id, 'lempar');
        }
    }

    /** Host: lemparkan dadu buat yang kelamaan. */
    public function lanjut(GameRoom $room): void
    {
        if ($id = $room->isi('giliran')) {
            $this->lempar($room, $id, 'waktu');
        }
    }

    public function periksa(GameRoom $room): void
    {
        $id = $room->isi('giliran');
        if (! $id) {
            return;
        }
        $aktif = $room->aktif()->pluck('id')->all();
        $masihMain = array_values(array_intersect($room->isi('urutan', []), $aktif));
        if (count($masihMain) < 2) {
            $room->selesai('pemain', $masihMain);

            return;
        }
        if (! in_array($id, $aktif, true)) {
            $this->majukan($room); // yang lagi giliran keluar → lewati
        } elseif (now()->gte(self::batas($room))) {
            $this->lempar($room, $id, 'waktu'); // kelamaan → dilemparkan otomatis
        }
    }

    // ---------------------------------------------------------------- langkah-langkah

    /** Lempar dadu & jalankan bidak. $dadu bisa diisi buat test. */
    public function lempar(GameRoom $room, int $id, string $sebab, ?int $dadu = null): void
    {
        $data = $room->data;
        $dadu ??= random_int(1, 6);
        $dari = $data['posisi'][$id] ?? 1;

        // Langkah satu per satu (mantul kalau lewat 100)
        $langkah = [];
        $pos = $dari;
        $arah = 1;
        for ($i = 0; $i < $dadu; $i++) {
            if ($pos === 100) {
                $arah = -1;
            }
            $pos += $arah;
            $langkah[] = $pos;
        }
        $mendarat = $pos;
        $ke = self::TANGGA[$mendarat] ?? self::ULAR[$mendarat] ?? $mendarat;
        $jenis = match (true) {
            isset(self::TANGGA[$mendarat]) => 'tangga',
            isset(self::ULAR[$mendarat]) => 'ular',
            $arah === -1 => 'mantul',
            default => 'jalan',
        };
        $menang = $ke === 100;
        $lagi = $dadu === 6 && ! $menang;

        $data['posisi'][$id] = $ke;
        // Nyenggol: yang udah duluan di kotak itu mundur satu kotak (kecuali di kotak 1 & 100)
        $geser = [];
        if ($ke > 1 && $ke < 100) {
            foreach ($data['posisi'] as $lain => $n) {
                if ((int) $lain !== $id && $n === $ke) {
                    $data['posisi'][$lain] = $ke - 1;
                    $geser[] = ['pemain' => (int) $lain, 'ke' => $ke - 1];
                }
            }
        }
        $data['lempar'][$id] = ($data['lempar'][$id] ?? 0) + 1;
        $data['seq'] = ($data['seq'] ?? 0) + 1;
        $data['kejadian'] = [
            'seq' => $data['seq'], 'pemain' => $id, 'dadu' => $dadu, 'dari' => $dari, 'langkah' => $langkah,
            'mendarat' => $mendarat, 'ke' => $ke, 'jenis' => $menang ? 'menang' : $jenis, 'lagi' => $lagi,
            'sebab' => $sebab, 'geser' => $geser, 'at' => now()->toIso8601String(),
        ];
        array_unshift($data['riwayat'], ['pemain' => $id, 'dadu' => $dadu, 'mendarat' => $mendarat, 'ke' => $ke, 'jenis' => $data['kejadian']['jenis'], 'sebab' => $sebab,
            'geser' => array_column($geser, 'pemain')]);
        $data['riwayat'] = array_slice($data['riwayat'], 0, 6);
        $room->forceFill(['data' => $data]);

        if ($menang) {
            $room->selesai('pemain', [$id]);

            return;
        }
        if ($lagi) {
            $room->forceFill(['data' => array_merge($room->data, ['giliran_at' => now()->toIso8601String()])])->save();

            return;
        }
        $this->majukan($room);
    }

    private function majukan(GameRoom $room): void
    {
        $urutan = $room->isi('urutan', []);
        $aktif = $room->aktif()->pluck('id')->all();
        $n = count($urutan);
        $i = array_search($room->isi('giliran'), $urutan, true);
        $id = $room->isi('giliran');
        for ($l = 1; $l <= $n; $l++) {
            $calon = $urutan[($i + $l) % $n];
            if (in_array($calon, $aktif, true)) {
                $id = $calon;
                break;
            }
        }
        $room->forceFill(['data' => array_merge($room->data, [
            'giliran' => $id, 'giliran_at' => now()->toIso8601String(),
        ])])->save();
    }
}
