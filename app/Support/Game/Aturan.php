<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use App\Models\GameSuara;
use Illuminate\Support\Collection;

/** Aturan satu jenis game. Semua method dipanggil dengan baris room terkunci (lihat GameRoom::kunci). */
abstract class Aturan
{
    /** Bagi peran / kata & masuk fase pertama. Mengembalikan pesan kalau gagal. */
    abstract public function mulai(GameRoom $room, Collection $pemain): ?string;

    abstract public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target): void;

    /** Tombol host "lanjut". */
    abstract public function lanjut(GameRoom $room): void;

    /** Tiap polling: maju sendiri kalau syaratnya terpenuhi. */
    abstract public function periksa(GameRoom $room): void;

    /** Simpan / ganti pilihan pemain untuk fase ini (boleh ganti selama fasenya belum ditutup). */
    protected function simpanPilihan(GameRoom $room, GamePemain $pemain, string $fase, ?int $target): void
    {
        GameSuara::query()->updateOrCreate(
            ['room_id' => $room->id, 'ronde' => $room->ronde, 'fase' => $fase, 'pemain_id' => $pemain->id],
            ['target_id' => $target],
        );
    }

    /** Target sah: pemain yang masih hidup di room ini. */
    protected function targetHidup(GameRoom $room, ?int $target): ?GamePemain
    {
        return $target ? $room->hidup()->find($target) : null;
    }

    /** Sudah semua pemain (yang wajib) memilih di fase ini? */
    protected function semuaSudah(GameRoom $room, string $fase, Collection $wajib): bool
    {
        $sudah = array_keys($room->suaraFase($fase));

        return $wajib->isNotEmpty() && $wajib->every(fn (GamePemain $p) => in_array($p->id, $sudah, true));
    }

    /**
     * Hitung voting: [tersingkir id|null, rekap [target_id => jumlah]]. Seri, atau "lewati" yang paling banyak,
     * berarti nggak ada yang tersingkir.
     */
    protected function hitung(GameRoom $room, string $fase): array
    {
        $suara = collect($room->suaraFase($fase));
        $rekap = $suara->filter()->countBy()->sortDesc();
        $lewat = $suara->filter(fn ($t) => $t === null)->count();
        if ($rekap->isEmpty()) {
            return [null, []];
        }
        $teratas = $rekap->first();
        $seri = $rekap->filter(fn ($n) => $n === $teratas)->count() > 1;

        return [$seri || $lewat >= $teratas ? null : (int) $rekap->keys()->first(), $rekap->all()];
    }
}
