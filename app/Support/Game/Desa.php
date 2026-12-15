<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Support\Collection;

/**
 * Malam di Desa (tebak peran). Peran rahasia: pengkhianat (1, atau 2 kalau ≥ 7 orang), peramal, penjaga, sisanya warga.
 * Fase: malam (pengkhianat pilih korban, penjaga lindungi, peramal terawang) → pagi (pengumuman) → vote (siang)
 * → hasil → malam berikutnya. Warga menang kalau semua pengkhianat terusir; pengkhianat menang kalau jumlahnya
 * sudah sama dengan sisa warga.
 */
class Desa extends Aturan
{
    /** peran => [nama, emoji, aksi malam] */
    public const PERAN = [
        'pengkhianat' => ['Pengkhianat', '🗡️', 'bunuh'],
        'peramal' => ['Peramal', '🔮', 'terawang'],
        'penjaga' => ['Penjaga', '🛡️', 'jaga'],
        'warga' => ['Warga', '🧑‍🌾', null],
    ];

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $peran = [...array_fill(0, $pemain->count() >= 7 ? 2 : 1, 'pengkhianat'), 'peramal', 'penjaga'];
        $peran = array_pad($peran, $pemain->count(), 'warga');
        shuffle($peran);
        foreach ($pemain->values() as $i => $p) {
            $p->update(['peran' => $peran[$i]]);
        }
        $room->fase('malam', ['terawang' => [], 'malam' => null, 'terakhir' => null]);

        return null;
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target): void
    {
        if ($aksi === 'vote' && $room->fase === 'vote' && $pemain->hidup) {
            // target null = "lewati" (nggak mau ngusir siapa-siapa)
            if ($target === null || ($target !== $pemain->id && $this->targetHidup($room, $target))) {
                $this->simpanPilihan($room, $pemain, 'vote', $target);
                $this->periksa($room);
            }

            return;
        }
        if ($room->fase !== 'malam' || ! $pemain->hidup || $aksi !== (self::PERAN[$pemain->peran][2] ?? null)) {
            return;
        }
        $sasaran = $this->targetHidup($room, $target);
        $sah = match ($aksi) {
            'bunuh' => $sasaran && $sasaran->peran !== 'pengkhianat',
            'terawang' => $sasaran && $sasaran->id !== $pemain->id,
            'jaga' => (bool) $sasaran,
        };
        if ($sah) {
            $this->simpanPilihan($room, $pemain, $aksi, $sasaran->id);
            $this->periksa($room);
        }
    }

    public function lanjut(GameRoom $room): void
    {
        match ($room->fase) {
            'malam' => $this->tutupMalam($room),
            'pagi' => $room->fase('vote'),
            'vote' => $this->tutupVote($room),
            'hasil' => $this->malamBaru($room),
            default => null,
        };
    }

    public function periksa(GameRoom $room): void
    {
        if ($room->fase === 'malam') {
            $hidup = $room->hidup()->get();
            $selesai = $hidup->filter(fn (GamePemain $p) => self::PERAN[$p->peran][2] !== null)
                ->every(fn (GamePemain $p) => array_key_exists($p->id, $room->suaraFase(self::PERAN[$p->peran][2])));
            if ($selesai) {
                $this->tutupMalam($room);
            }
        } elseif ($room->fase === 'vote' && $this->semuaSudah($room, 'vote', $room->hidup()->get())) {
            $this->tutupVote($room);
        }
    }

    private function tutupMalam(GameRoom $room): void
    {
        // Kalau pengkhianatnya dua dan beda pilihan: suara terbanyak, seri = pilihan yang masuk duluan
        $incar = collect($room->suaraFase('bunuh'))->filter()->countBy()->sortDesc()->keys()->first();
        $dijaga = collect($room->suaraFase('jaga'))->filter()->first();
        $korban = $incar && (int) $incar !== (int) $dijaga ? $room->pemain()->find($incar) : null;
        $korban?->update(['hidup' => false]);

        $terawang = $room->isi('terawang', []);
        foreach ($room->suaraFase('terawang') as $peramal => $target) {
            $t = $room->pemain()->find($target);
            $terawang[] = ['ronde' => $room->ronde, 'peramal' => (int) $peramal, 'target' => (int) $target, 'pengkhianat' => $t?->peran === 'pengkhianat'];
        }
        $room->fase('pagi', [
            'terawang' => $terawang,
            'malam' => ['korban' => $korban?->id, 'peran' => $korban?->peran, 'selamat' => (bool) $incar && ! $korban],
            'kejadian' => 'malam',
        ]);
        $this->cekMenang($room);
    }

    private function tutupVote(GameRoom $room): void
    {
        [$keluar, $rekap] = $this->hitung($room, 'vote');
        $korban = $keluar ? $room->pemain()->find($keluar) : null;
        $korban?->update(['hidup' => false]);
        $room->fase('hasil', ['terakhir' => ['id' => $korban?->id, 'peran' => $korban?->peran, 'rekap' => $rekap], 'kejadian' => 'vote']);
        $this->cekMenang($room);
    }

    private function malamBaru(GameRoom $room): void
    {
        $room->forceFill(['ronde' => $room->ronde + 1]);
        $room->fase('malam', ['malam' => null, 'terakhir' => null]);
    }

    private function cekMenang(GameRoom $room): void
    {
        $hidup = $room->hidup()->get();
        $jahat = $hidup->where('peran', 'pengkhianat')->count();
        if ($jahat === 0) {
            $room->selesai('warga', $room->pemain()->where('peran', '!=', 'pengkhianat')->pluck('id')->all());
        } elseif ($jahat >= $hidup->count() - $jahat) {
            $room->selesai('pengkhianat', $room->pemain()->where('peran', 'pengkhianat')->pluck('id')->all());
        }
    }
}
