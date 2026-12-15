<?php

namespace App\Support\Game;

use App\Models\GameKata;
use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Support\Collection;

/**
 * Truth or Dare: botol diputar → satu orang kena → dia pilih Truth / Dare (atau acak) → soal keluar di semua HP.
 * Orang lain pencet "Sah" kalau sudah dijawab / dilakukan; yang kena boleh nyerah atau ganti soal sekali.
 * Fase: putar → pilih → tantangan → putar …; selesai setelah tiap orang kebagian ±3 putaran.
 */
class TruthDare extends Aturan
{
    public const PUTARAN_PER_ORANG = 3;

    public const PILIHAN = ['truth' => ['Truth', '🤫'], 'dare' => ['Dare', '🔥']];

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        foreach (array_keys(self::PILIHAN) as $jenis) {
            if (! GameKata::query()->where('jenis', $jenis)->where('aktif', true)->exists()) {
                return 'Bank ' . self::PILIHAN[$jenis][0] . ' masih kosong, isi dulu di admin.';
            }
        }
        $room->fase('putar', [
            'putaran' => 0,
            'total' => $pemain->count() * self::PUTARAN_PER_ORANG,
            'poin' => $pemain->mapWithKeys(fn (GamePemain $p) => [$p->id => 0])->all(),
            'nyerah' => $pemain->mapWithKeys(fn (GamePemain $p) => [$p->id => 0])->all(),
            'dipakai' => [], 'riwayat' => [], 'giliran' => null,
        ]);

        return null;
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target): void
    {
        $giliran = $room->isi('giliran');
        $ikut = array_key_exists($pemain->id, $room->isi('poin', []));
        if (! $ikut) {
            return; // masuk belakangan: nonton dulu
        }
        if ($aksi === 'putar' && $room->fase === 'putar') {
            $this->putar($room);
        } elseif (in_array($aksi, ['truth', 'dare', 'acak'], true) && $room->fase === 'pilih' && $pemain->id === $giliran) {
            $this->kasihSoal($room, $aksi === 'acak' ? array_rand(self::PILIHAN) : $aksi);
        } elseif ($aksi === 'ganti' && $room->fase === 'tantangan' && $pemain->id === $giliran && ! $room->isi('diganti')) {
            $soal = $this->soalBaru($room, $room->isi('pilihan'));
            $room->forceFill(['data' => array_merge($room->data, ['soal' => $soal, 'diganti' => true])])->save();
        } elseif ($aksi === 'sah' && $room->fase === 'tantangan' && $pemain->id !== $giliran) {
            $this->tutup($room, 'sah', $pemain->id);
        } elseif ($aksi === 'nyerah' && $room->fase === 'tantangan' && $pemain->id === $giliran) {
            $this->tutup($room, 'nyerah');
        }
    }

    /** Host: di fase putar = akhiri game; yang kena kelamaan milih = diacakkan; tantangan macet = dilewati. */
    public function lanjut(GameRoom $room): void
    {
        match ($room->fase) {
            'putar' => $this->akhiri($room),
            'pilih' => $this->kasihSoal($room, array_rand(self::PILIHAN)),
            'tantangan' => $this->tutup($room, 'lewat'),
            default => null,
        };
    }

    public function periksa(GameRoom $room): void
    {
        // Yang kena giliran keluar dari room → lewati gilirannya
        if (in_array($room->fase, ['pilih', 'tantangan'], true) && ! $room->aktif()->whereKey($room->isi('giliran'))->exists()) {
            $this->tutup($room, 'lewat');
        }
    }

    private function putar(GameRoom $room): void
    {
        // Cuma yang ikut dari awal game (yang masuk belakangan nonton dulu)
        $ikut = array_map('intval', array_keys($room->isi('poin', [])));
        $calon = $room->aktif()->whereIn('id', $ikut)->pluck('id');
        if ($calon->isEmpty()) {
            $this->akhiri($room);

            return;
        }
        // Jangan kena orang yang sama dua kali berturut-turut, dan utamakan yang paling jarang kena
        $kena = collect($room->isi('riwayat', []))->countBy('pemain');
        $sebelumnya = collect($room->isi('riwayat', []))->last()['pemain'] ?? null;
        $pool = $calon->count() > 1 ? $calon->reject(fn ($id) => $id === $sebelumnya) : $calon;
        $paling = $pool->min(fn ($id) => $kena[$id] ?? 0);
        $terpilih = $pool->filter(fn ($id) => ($kena[$id] ?? 0) === $paling)->random();

        $room->fase('pilih', ['giliran' => $terpilih, 'pilihan' => null, 'soal' => null, 'diganti' => false]);
    }

    private function kasihSoal(GameRoom $room, string $pilihan): void
    {
        $room->forceFill(['data' => array_merge($room->data, ['pilihan' => $pilihan])]);
        $room->fase('tantangan', ['soal' => $this->soalBaru($room, $pilihan)]);
    }

    private function tutup(GameRoom $room, string $hasil, ?int $saksi = null): void
    {
        $data = $room->data;
        $id = $data['giliran'];
        if ($hasil === 'sah') {
            $data['poin'][$id] = ($data['poin'][$id] ?? 0) + 1;
        } elseif ($hasil === 'nyerah') {
            $data['nyerah'][$id] = ($data['nyerah'][$id] ?? 0) + 1;
        }
        $data['riwayat'][] = ['pemain' => $id, 'pilihan' => $data['pilihan'], 'soal' => $data['soal'], 'hasil' => $hasil, 'saksi' => $saksi];
        $data['putaran'] = ($data['putaran'] ?? 0) + 1;
        $room->forceFill(['data' => $data]);

        if ($data['putaran'] >= $data['total']) {
            $this->akhiri($room);

            return;
        }
        $room->fase('putar', ['giliran' => null, 'pilihan' => null, 'soal' => null, 'diganti' => false]);
    }

    private function akhiri(GameRoom $room): void
    {
        $poin = collect($room->isi('poin', []));
        $teratas = $poin->max();
        $ids = $teratas > 0 ? $poin->filter(fn ($n) => $n === $teratas)->keys()->map(fn ($id) => (int) $id)->all() : [];
        $room->selesai($ids ? 'pemain' : 'seri', $ids);
    }

    /** Soal acak yang belum keluar di game ini (kalau habis, mulai ulang). */
    private function soalBaru(GameRoom $room, string $jenis): string
    {
        $dipakai = $room->isi('dipakai', []);
        $q = fn () => GameKata::query()->where('jenis', $jenis)->where('aktif', true);
        $soal = $q()->whereNotIn('id', $dipakai)->inRandomOrder()->first() ?? $q()->inRandomOrder()->first();
        $room->forceFill(['data' => array_merge($room->data ?? [], ['dipakai' => [...$dipakai, $soal->id]])]);

        return $soal->kata;
    }
}
