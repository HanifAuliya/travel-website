<?php

namespace App\Support\Game;

use App\Models\GameKata;
use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Support\Collection;

/**
 * Penyusup: semua dapat kata yang sama, satu orang (penyusup) dapat kata yang mirip tapi beda.
 * Fase: jelaskan (gantian ngomong, offline) → vote → hasil → jelaskan ronde berikutnya … sampai selesai.
 * Warga menang kalau penyusup tersingkir; penyusup menang kalau bertahan sampai tinggal 2 orang.
 */
class Penyusup extends Aturan
{
    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $kata = GameKata::query()->where('jenis', 'penyusup')->where('aktif', true)->whereNotNull('kata_lain')->inRandomOrder()->first();
        if (! $kata) {
            return 'Bank kata Penyusup masih kosong, isi dulu di admin.';
        }
        // Acak mana yang jadi kata warga, biar nggak ketebak dari urutan di bank kata
        [$warga, $penyusup] = random_int(0, 1) ? [$kata->kata, $kata->kata_lain] : [$kata->kata_lain, $kata->kata];
        $siPenyusup = $pemain->random();
        foreach ($pemain as $p) {
            $jadi = $p->id === $siPenyusup->id;
            $p->update(['peran' => $jadi ? 'penyusup' : 'warga', 'kata' => $jadi ? $penyusup : $warga]);
        }
        $room->fase('jelaskan', [
            'warga' => $warga, 'penyusup' => $penyusup, 'kategori' => $kata->kategori,
            'urutan' => $pemain->pluck('id')->shuffle()->values()->all(),
        ]);

        return null;
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target): void
    {
        if ($aksi === 'vote' && $room->fase === 'vote' && $pemain->hidup && $target !== $pemain->id && $this->targetHidup($room, $target)) {
            $this->simpanPilihan($room, $pemain, 'vote', $target);
            $this->periksa($room);
        }
    }

    public function lanjut(GameRoom $room): void
    {
        match ($room->fase) {
            'jelaskan' => $room->fase('vote'),
            'vote' => $this->tutupVote($room),
            'hasil' => $this->rondeBaru($room),
            default => null,
        };
    }

    public function periksa(GameRoom $room): void
    {
        if ($room->fase === 'vote' && $this->semuaSudah($room, 'vote', $room->hidup()->get())) {
            $this->tutupVote($room);
        }
    }

    private function tutupVote(GameRoom $room): void
    {
        [$keluar, $rekap] = $this->hitung($room, 'vote');
        $korban = $keluar ? $room->pemain()->find($keluar) : null;
        $korban?->update(['hidup' => false]);
        $room->fase('hasil', ['terakhir' => ['id' => $korban?->id, 'peran' => $korban?->peran, 'rekap' => $rekap]]);

        $penyusup = $room->pemain()->where('peran', 'penyusup')->first();
        if ($korban && $korban->peran === 'penyusup') {
            $room->selesai('warga', $room->pemain()->where('peran', 'warga')->pluck('id')->all());
        } elseif ($room->hidup()->count() <= 2 && $penyusup?->hidup) {
            $room->selesai('penyusup', [$penyusup->id]);
        }
    }

    private function rondeBaru(GameRoom $room): void
    {
        $room->forceFill(['ronde' => $room->ronde + 1]);
        $room->fase('jelaskan', ['urutan' => $room->hidup()->pluck('id')->shuffle()->values()->all(), 'terakhir' => null]);
    }
}
