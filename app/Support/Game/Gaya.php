<?php

namespace App\Support\Game;

use App\Models\GameKata;
use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Support\Collection;

/**
 * Tebak Gaya: dua tim gantian, tiap orang dapat satu giliran memperagakan. Kata cuma muncul di HP yang
 * memperagakan; dia pencet "Benar" kalau timnya nebak benar, atau "Lewati". Fase: siap → main (60 detik) → siap …
 */
class Gaya extends Aturan
{
    public const DURASI = 60;

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        if (! GameKata::query()->where('jenis', 'gaya')->where('aktif', true)->exists()) {
            return 'Bank kata Tebak Gaya masih kosong, isi dulu di admin.';
        }
        $acak = $pemain->shuffle()->values();
        $tim = [1 => [], 2 => []];
        foreach ($acak as $i => $p) {
            $p->update(['tim' => $i % 2 + 1]);
            $tim[$i % 2 + 1][] = $p->id;
        }
        // Gantian tim 1 → tim 2 → tim 1 …, tiap orang sekali
        $antrian = [];
        for ($i = 0; $i < max(count($tim[1]), count($tim[2])); $i++) {
            foreach ([1, 2] as $t) {
                if (isset($tim[$t][$i])) {
                    $antrian[] = $tim[$t][$i];
                }
            }
        }
        $room->fase('siap', ['antrian' => $antrian, 'giliran' => 0, 'skor' => [1 => 0, 2 => 0], 'dipakai' => [], 'riwayat' => []]);

        return null;
    }

    /** Pemain yang sedang dapat giliran memperagakan. */
    public static function pemeraga(GameRoom $room): ?int
    {
        return $room->isi('antrian', [])[$room->isi('giliran', 0)] ?? null;
    }

    public static function batas(GameRoom $room): ?\Illuminate\Support\Carbon
    {
        return $room->fase === 'main' && $room->fase_at ? $room->fase_at->copy()->addSeconds(self::DURASI) : null;
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target): void
    {
        if ($pemain->id !== self::pemeraga($room)) {
            return;
        }
        if ($aksi === 'mulai' && $room->fase === 'siap') {
            $room->fase('main', ['kata' => $this->kataBaru($room), 'benar' => [], 'lewat' => []]);
        } elseif (in_array($aksi, ['benar', 'lewat'], true) && $room->fase === 'main' && now()->lt(self::batas($room))) {
            $data = $room->data;
            $data[$aksi][] = $data['kata'];
            if ($aksi === 'benar') {
                $data['skor'][$pemain->tim]++;
            }
            $room->forceFill(['data' => $data]);
            $kata = $this->kataBaru($room); // waktu giliran tetap jalan, cuma katanya yang ganti
            $room->forceFill(['data' => array_merge($room->data, ['kata' => $kata])])->save();
        }
    }

    public function lanjut(GameRoom $room): void
    {
        if ($room->fase === 'main') {
            $this->tutupGiliran($room);
        } elseif ($room->fase === 'siap') {
            // Yang dapat giliran nggak ada / nggak bisa main → lewati gilirannya
            $this->giliranBerikut($room);
        }
    }

    public function periksa(GameRoom $room): void
    {
        if ($room->fase === 'main' && now()->gte(self::batas($room))) {
            $this->tutupGiliran($room);
        }
    }

    private function tutupGiliran(GameRoom $room): void
    {
        $id = self::pemeraga($room);
        $riwayat = $room->isi('riwayat', []);
        $riwayat[] = ['pemain' => $id, 'tim' => $room->pemain()->find($id)?->tim, 'benar' => $room->isi('benar', []), 'lewat' => $room->isi('lewat', [])];
        $room->forceFill(['data' => array_merge($room->data, ['riwayat' => $riwayat, 'kata' => null, 'benar' => [], 'lewat' => []])]);
        $this->giliranBerikut($room);
    }

    private function giliranBerikut(GameRoom $room): void
    {
        $giliran = $room->isi('giliran', 0) + 1;
        if ($giliran < count($room->isi('antrian', []))) {
            $room->fase('siap', ['giliran' => $giliran]);

            return;
        }
        $skor = $room->isi('skor');
        $menang = $skor[1] === $skor[2] ? null : ($skor[1] > $skor[2] ? 1 : 2);
        $room->selesai($menang ? 'tim' . $menang : 'seri', $menang ? $room->pemain()->where('tim', $menang)->pluck('id')->all() : []);
    }

    /** Kata acak yang belum keluar di game ini (kalau sudah habis semua, mulai ulang). */
    private function kataBaru(GameRoom $room): string
    {
        $dipakai = $room->isi('dipakai', []);
        $kata = GameKata::query()->where('jenis', 'gaya')->where('aktif', true)->whereNotIn('id', $dipakai)->inRandomOrder()->first()
            ?? GameKata::query()->where('jenis', 'gaya')->where('aktif', true)->inRandomOrder()->first();
        $dipakai = in_array($kata->id, $dipakai, true) ? [$kata->id] : [...$dipakai, $kata->id];
        $room->forceFill(['data' => array_merge($room->data ?? [], ['dipakai' => $dipakai])]);

        return $kata->kata;
    }
}
