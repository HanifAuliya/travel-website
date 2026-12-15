<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Ular Tangga: papan 1–100, gantian lempar dadu. Kena kaki tangga → naik; kena kepala ular → turun.
 * Dapat 6 → lempar lagi. Harus pas di 100; kelebihan → mantul mundur. Yang pertama sampai 100 menang.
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
        ['#4A7C59', '#9BC4A6'], ['#FF6B4A', '#FFC2B2'], ['#4A7FB5', '#A9CBEB'], ['#8E5BB5', '#D4B8EA'],
        ['#E8A33D', '#FBE1AE'], ['#2F5A3B', '#7FB08C'], ['#D9483B', '#F7B4AC'], ['#3A6EA5', '#9DC2E8'], ['#C2185B', '#F4A6C6'],
    ];

    /** Titik tengah kotak $n di papan (koordinat 0–100, kotak 1 di kiri bawah, zig-zag ke atas). */
    public static function titik(int $n): array
    {
        $n = max(1, min(100, $n));
        $baris = intdiv($n - 1, 10);
        $kolom = $baris % 2 === 0 ? ($n - 1) % 10 : 9 - ($n - 1) % 10;

        return [$kolom * 10 + 5, (9 - $baris) * 10 + 5];
    }

    /** Jalur SVG badan ular dari kepala ke ekor: meliuk-liuk (path ini juga jadi rel bidak waktu meluncur turun). */
    public static function jalurUlar(int $kepala, int $ekor): string
    {
        [$x1, $y1] = self::titik($kepala);
        [$x2, $y2] = self::titik($ekor);
        $dx = $x2 - $x1;
        $dy = $y2 - $y1;
        $panjang = max(1, sqrt($dx * $dx + $dy * $dy));
        [$nx, $ny] = [-$dy / $panjang, $dx / $panjang]; // tegak lurus
        $liuk = max(1.5, min(3.5, $panjang / 12));
        $gelombang = max(1, round($panjang / 22));
        $titik = [];
        for ($i = 0; $i <= 32; $i++) {
            $t = $i / 32;
            $o = sin($t * M_PI * 2 * $gelombang) * $liuk * sin($t * M_PI); // ujung-ujungnya lurus
            // Jaga badan tetap di dalam papan (tebal badan ±2,1 + garis tepi)
            $x = max(3.2, min(96.8, $x1 + $dx * $t + $nx * $o));
            $y = max(3.2, min(96.8, $y1 + $dy * $t + $ny * $o));
            $titik[] = round($x, 2) . ' ' . round($y, 2);
        }

        return 'M' . implode(' L', $titik);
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
        $data['lempar'][$id] = ($data['lempar'][$id] ?? 0) + 1;
        $data['seq'] = ($data['seq'] ?? 0) + 1;
        $data['kejadian'] = [
            'seq' => $data['seq'], 'pemain' => $id, 'dadu' => $dadu, 'dari' => $dari, 'langkah' => $langkah,
            'mendarat' => $mendarat, 'ke' => $ke, 'jenis' => $menang ? 'menang' : $jenis, 'lagi' => $lagi,
            'sebab' => $sebab, 'at' => now()->toIso8601String(),
        ];
        array_unshift($data['riwayat'], ['pemain' => $id, 'dadu' => $dadu, 'mendarat' => $mendarat, 'ke' => $ke, 'jenis' => $data['kejadian']['jenis'], 'sebab' => $sebab]);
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
