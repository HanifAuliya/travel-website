<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rangka game ringan yang polanya sama: tiap ronde semua jawab (fase pilih), lalu dibuka barengan (fase buka).
 * Poin terbanyak menang. Pilihan host & titipan pemain disimpan di data room dengan nama KUNCI, dibawa ke main berikutnya.
 */
abstract class Ringan extends Aturan
{
    public const KUNCI = '';

    public const WAKTU_BUKA = 13;

    /** Pilihan jumlah ronde sekali main */
    public const RONDE = [];

    public const RONDE_AWAL = 0;

    public const MAKS_TITIP = 5;

    /** Lama fase pilih, detik */
    abstract public static function waktuPilih(GameRoom $room): float;

    /** Tutup jawaban, hitung poin, pindah ke fase buka. */
    abstract protected function buka(GameRoom $room): void;

    // ---------------------------------------------------------------- pilihan di lobi

    /** @return array{ronde: int, titipan: list<array>, dipakai: list<int>} */
    public static function simpanan(GameRoom $room): array
    {
        return $room->isi(static::KUNCI, []) + ['ronde' => static::RONDE_AWAL, 'titipan' => [], 'dipakai' => []];
    }

    public static function pilihRonde(GameRoom $room, int $ronde): void
    {
        if (in_array($ronde, static::RONDE, true)) {
            static::ubah($room, fn (array $s) => ['ronde' => $ronde] + $s);
        }
    }

    public static function hapusTitipan(GameRoom $room, GamePemain $pemain, int $id): void
    {
        static::ubah($room, fn (array $s) => ['titipan' => array_values(array_filter($s['titipan'], fn ($q) => $q['id'] !== $id || $q['oleh'] !== $pemain->id))] + $s);
    }

    /** Tambah satu titipan ($t = tulisannya, nggak boleh dobel). Mengembalikan pesan kalau ditolak. */
    protected static function tambahTitipan(GameRoom $room, GamePemain $pemain, string $t, array $lain = []): ?string
    {
        $pesan = null;
        static::ubah($room, function (array $s) use ($pemain, $t, $lain, &$pesan) {
            if (collect($s['titipan'])->where('oleh', $pemain->id)->count() >= static::MAKS_TITIP) {
                $pesan = 'Maksimal '.static::MAKS_TITIP.' titipan per orang.';
            } elseif (collect($s['titipan'])->contains(fn ($q) => mb_strtolower($q['t']) === mb_strtolower($t))) {
                $pesan = 'Itu sudah ada yang nitip.';
            } else {
                $s['titipan'][] = ['id' => 1 + (int) collect($s['titipan'])->max('id'), 't' => $t, 'oleh' => $pemain->id] + $lain;
            }

            return $s;
        });

        return $pesan;
    }

    /** Beberapa orang bisa nitip bersamaan, jadi barisnya dikunci dulu. */
    private static function ubah(GameRoom $room, callable $aksi): void
    {
        DB::transaction(function () use ($room, $aksi) {
            $segar = GameRoom::query()->lockForUpdate()->findOrFail($room->id);
            if ($segar->status !== 'main') {
                $segar->update(['data' => [static::KUNCI => $aksi(static::simpanan($segar))] + ($segar->data ?? [])]);
            }
        });
        $room->refresh();
    }

    /**
     * Soal buat sekali main: titipan dulu, sisanya nomor dari daftar bawaan yang belum pernah keluar di room ini.
     *
     * @return array{0: Collection, 1: Collection, 2: array} [titipan, nomor bawaan, simpanan baru]
     */
    protected static function ambil(GameRoom $room, int $banyakBawaan): array
    {
        $s = static::simpanan($room);
        $titipan = collect($s['titipan'])->shuffle()->take($s['ronde']);
        $kurang = $s['ronde'] - $titipan->count();
        $sisa = array_diff(range(0, $banyakBawaan - 1), $s['dipakai']);
        if (count($sisa) < $kurang) {
            $s['dipakai'] = [];
            $sisa = range(0, $banyakBawaan - 1);
        }
        $bawaan = collect($sisa)->shuffle()->take($kurang);
        $s['dipakai'] = [...$s['dipakai'], ...$bawaan->all()];
        $s['titipan'] = collect($s['titipan'])->whereNotIn('id', $titipan->pluck('id'))->values()->all();

        return [$titipan, $bawaan, $s];
    }

    // ---------------------------------------------------------------- jalannya game

    protected function mulaiDengan(GameRoom $room, Collection $pemain, array $soal, array $lain = []): void
    {
        $room->fase('pilih', $lain + [
            'soal' => array_values($soal), 'poin' => $pemain->mapWithKeys(fn ($p) => [$p->id => 0])->all(),
            'pilihan' => [], 'hasil' => null, 'riwayat' => [],
        ]);
    }

    public static function jumlahRonde(GameRoom $room): int
    {
        return count($room->isi('soal', []));
    }

    public static function soal(GameRoom $room): ?array
    {
        return $room->isi('soal', [])[$room->ronde - 1] ?? null;
    }

    public static function batas(GameRoom $room): ?Carbon
    {
        return $room->fase_at?->copy()->addMilliseconds((int) (1000 * ($room->fase === 'pilih' ? static::waktuPilih($room) : static::WAKTU_BUKA)));
    }

    /** Pemain yang ikut (masih di room & terdaftar dari awal game). */
    public static function peserta(GameRoom $room): Collection
    {
        $poin = $room->isi('poin', []);

        return $room->aktif()->orderBy('id')->get()->filter(fn ($p) => array_key_exists($p->id, $poin))->values();
    }

    /** Yang wajib jawab ronde ini. */
    public static function penjawab(GameRoom $room): Collection
    {
        return static::peserta($room);
    }

    /** Simpan jawaban; kalau semua sudah jawab langsung dibuka. */
    protected function jawab(GameRoom $room, GamePemain $pemain, int $isi): void
    {
        $penjawab = static::penjawab($room);
        if (! $penjawab->contains('id', $pemain->id)) {
            return;
        }
        $data = $room->data;
        $data['pilihan'][$pemain->id] = $isi;
        $room->forceFill(['data' => $data])->save();
        if ($penjawab->every(fn ($p) => isset($data['pilihan'][$p->id]))) {
            $this->buka($room);
        }
    }

    /** Jawaban yang sah ronde ini: [pemain_id => isi] */
    protected static function jawaban(GameRoom $room): array
    {
        return array_intersect_key($room->isi('pilihan', []), array_flip(static::penjawab($room)->pluck('id')->all()));
    }

    protected function tutup(GameRoom $room, array $dapat, array $hasil, array $riwayat): void
    {
        $data = $room->data;
        foreach ($dapat as $id => $n) {
            $data['poin'][$id] = ($data['poin'][$id] ?? 0) + $n;
        }
        $data['hasil'] = $hasil + ['dapat' => $dapat];
        $data['riwayat'][] = $riwayat;
        $data['pilihan'] = [];
        $room->forceFill(['data' => $data]);
        $room->fase('buka');
    }

    public function lanjut(GameRoom $room): void
    {
        $room->fase === 'pilih' ? $this->buka($room) : $this->rondeBerikut($room);
    }

    public function periksa(GameRoom $room): void
    {
        if (now()->gte(static::batas($room))) {
            $this->lanjut($room);
        }
    }

    private function rondeBerikut(GameRoom $room): void
    {
        $peserta = static::peserta($room);
        if ($room->ronde >= static::jumlahRonde($room) || $peserta->count() < 2) {
            $poin = array_intersect_key($room->isi('poin', []), array_flip($peserta->pluck('id')->all()));
            $max = $poin ? max($poin) : 0;
            $menang = $max > 0 ? array_keys($poin, $max, true) : [];
            $room->selesai($menang ? 'poin' : 'seri', $menang);

            return;
        }
        $room->forceFill(['ronde' => $room->ronde + 1]);
        $room->fase('pilih', ['hasil' => null, 'pilihan' => []]);
    }
}
