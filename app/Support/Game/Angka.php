<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Support\Collection;

/**
 * Angka 0,8 (kontes tebak rata-rata): tiap ronde semua diam-diam pilih angka 0–100. Target = rata-rata × 0,8.
 * Yang paling dekat target selamat, sisanya −1. Sampai −10 tersingkir. Tiap ada yang tersingkir, aturan
 * tambahan berlaku:
 *  1. Angka kembar nggak sah (yang milih kena hukuman).
 *  2. Ada yang tepat sasaran → yang kalah kena −2.
 *  3. Tinggal 2 orang: kalau satu milih 0, yang milih 100 menang.
 *
 * Fase: pilih (60 dtk) → buka (animasi hasil) → pilih …
 */
class Angka extends Aturan
{
    public const WAKTU_PILIH = 60;

    public const WAKTU_BUKA = 16;

    public const BATAS = -10;

    public const ATURAN = [
        1 => 'Angka kembar nggak sah: yang milih angka sama kena hukuman.',
        2 => 'Tepat sasaran: kalau ada yang pas banget sama target, yang kalah kena −2.',
        3 => 'Tinggal berdua: kalau satu milih 0, yang milih 100 menang.',
    ];

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $room->fase('pilih', ['nyawa' => $pemain->mapWithKeys(fn ($p) => [$p->id => 0])->all(), 'pilihan' => [], 'hasil' => null, 'aturan' => self::aturanAktif(0, $pemain->count()), 'riwayat' => []]);

        return null;
    }

    /** Aturan tambahan yang berlaku: tiap yang tersingkir buka satu aturan; aturan 3 cuma pas tinggal 2 orang. */
    public static function aturanAktif(int $keluar, int $hidup): array
    {
        $aktif = array_values(array_filter([1, 2], fn ($k) => $keluar >= $k));
        if ($hidup === 2) {
            $aktif[] = 3;
        }

        return $aktif;
    }

    public static function batas(GameRoom $room): ?\Illuminate\Support\Carbon
    {
        return $room->fase_at?->copy()->addSeconds($room->fase === 'pilih' ? self::waktuPilih($room) : self::WAKTU_BUKA);
    }

    /** Ronde pertama lebih lama: sambil baca cara main. */
    public static function waktuPilih(GameRoom $room): int
    {
        return $room->ronde <= 1 ? self::WAKTU_PILIH + 30 : self::WAKTU_PILIH;
    }

    /** Pemain yang masih bertahan (nyawa > batas & belum keluar room). */
    public static function peserta(GameRoom $room): Collection
    {
        $nyawa = $room->isi('nyawa', []);

        return $room->aktif()->orderBy('id')->get()->filter(fn ($p) => isset($nyawa[$p->id]) && $nyawa[$p->id] > self::BATAS)->values();
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void
    {
        if ($aksi !== 'pilih' || $room->fase !== 'pilih' || $target === null || $target < 0 || $target > 100) {
            return;
        }
        if (! self::peserta($room)->contains('id', $pemain->id)) {
            return;
        }
        $data = $room->data;
        $data['pilihan'][$pemain->id] = $target;
        $room->forceFill(['data' => $data])->save();
        if (self::peserta($room)->every(fn ($p) => isset($data['pilihan'][$p->id]))) {
            $this->hitungRonde($room);
        }
    }

    public function lanjut(GameRoom $room): void
    {
        $room->fase === 'pilih' ? $this->hitungRonde($room) : $this->rondeBerikut($room);
    }

    public function periksa(GameRoom $room): void
    {
        if (now()->gte(self::batas($room))) {
            $this->lanjut($room);
        }
    }

    private function hitungRonde(GameRoom $room): void
    {
        $data = $room->data;
        $peserta = self::peserta($room)->pluck('id')->all();
        $pilihan = array_intersect_key($data['pilihan'] ?? [], array_flip($peserta));
        $aturan = $data['aturan'] ?? [];

        // Angka kembar nggak sah (aturan 1); yang nggak milih juga nggak sah
        $hitungan = array_count_values($pilihan);
        $sah = array_filter($pilihan, fn ($a) => ! in_array(1, $aturan, true) || $hitungan[$a] === 1);
        $rata = $sah ? array_sum($sah) / count($sah) : 0;
        $target = round($rata * 0.8, 2);

        $menang = [];
        $sebab = 'dekat';
        if (in_array(3, $aturan, true) && in_array(0, $sah, true) && in_array(100, $sah, true)) {
            $menang = array_keys($sah, 100, true);
            $sebab = 'nol-seratus';
        } elseif ($sah) {
            $jarak = array_map(fn ($a) => abs($a - $target), $sah);
            $min = min($jarak);
            $menang = array_keys(array_filter($jarak, fn ($j) => abs($j - $min) < 0.0001));
        }
        $tepat = $sebab === 'dekat' && $menang && in_array(2, $aturan, true) && collect($menang)->contains(fn ($id) => (int) round($target) === $sah[$id]);
        $hukuman = $tepat ? 2 : 1;

        $kurang = [];
        $baruKeluar = [];
        foreach ($peserta as $id) {
            if (in_array($id, $menang, true)) {
                continue;
            }
            $kurang[$id] = $hukuman;
            $data['nyawa'][$id] = max(self::BATAS, $data['nyawa'][$id] - $hukuman);
            if ($data['nyawa'][$id] <= self::BATAS) {
                $baruKeluar[] = $id;
            }
        }

        $keluarTotal = collect($data['nyawa'])->filter(fn ($n) => $n <= self::BATAS)->count();
        $sisa = count($peserta) - count($baruKeluar);
        $aturanBaru = array_values(array_diff(self::aturanAktif($keluarTotal, $sisa), $aturan));

        $data['hasil'] = [
            'pilihan' => array_map(fn ($id) => $pilihan[$id] ?? null, array_combine($peserta, $peserta)),
            'sah' => array_keys($sah), 'rata' => round($rata, 2), 'target' => $target, 'menang' => $menang, 'sebab' => $sebab,
            'tepat' => $tepat, 'kurang' => $kurang, 'keluar' => $baruKeluar, 'aturanBaru' => $aturanBaru,
        ];
        $data['aturan'] = self::aturanAktif($keluarTotal, $sisa);
        $data['riwayat'][] = ['target' => $target, 'menang' => $menang];
        $data['pilihan'] = [];
        $room->forceFill(['data' => $data]);
        $room->fase('buka');
    }

    private function rondeBerikut(GameRoom $room): void
    {
        $peserta = self::peserta($room);
        if ($peserta->count() <= 1) {
            $menang = $peserta->pluck('id')->all();
            if (! $menang) {
                // Semua tumbang barengan → yang nyawanya paling banyak sebelum ronde terakhir ya sama, anggap seri
                $menang = $room->isi('hasil')['menang'] ?? [];
            }
            $room->selesai($menang ? 'bertahan' : 'seri', $menang);

            return;
        }
        $room->forceFill(['ronde' => $room->ronde + 1]);
        $room->fase('pilih', ['hasil' => null]);
    }
}
