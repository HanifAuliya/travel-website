<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Support\Collection;

/**
 * Stop di 10: hitungan jalan, angkanya hilang, lalu pencet STOP sedekat mungkin dengan target. Tiap ronde target &
 * gangguannya ganti. Waktunya diukur di HP masing-masing (biar sinyal lemot nggak ngaruh), server cuma ngecek masuk akal.
 * Paling dekat +3, kedua +2, ketiga +1, meleset maksimal 0,05 detik dapat bonus +1.
 */
class Stop extends Ringan
{
    public const KUNCI = 'stop';

    public const RONDE = [5, 8, 12];

    public const RONDE_AWAL = 8;

    /** Hitung mundur sebelum jamnya jalan (ronde pertama lebih lama, sambil baca cara main) */
    public const JEDA = 5;

    public const JEDA_AWAL = 15;

    /** Lewat target sekian detik belum pencet juga = ketinggalan */
    public const LEWAT = 6;

    public const PAS = 50;

    public const TARGET = [5, 6, 7, 7.5, 8, 9, 11, 12, 12.5, 13, 14, 15];

    /** kunci => [emoji, nama, keterangan, detik ke berapa angkanya hilang (null = nggak hilang tapi bohong)] */
    public const GANGGUAN = [
        'polos' => ['😌', 'Pemanasan', 'Angkanya hilang di detik ke-3', 3],
        'cepat' => ['🐇', 'Jam ngebut', 'Setelah detik ke-3 jamnya kecepetan, jangan dipercaya', 3],
        'lambat' => ['🐌', 'Jam males', 'Setelah detik ke-3 jamnya melambat, jangan dipercaya', 3],
        'acak' => ['🤪', 'Jam ngaco', 'Setelah detik ke-3 angkanya asal muncul', 3],
        'goyang' => ['🥴', 'Jam oleng', 'Jamnya goyang ke mana-mana', 3],
        'detak' => ['💓', 'Detak ngawur', 'Jamnya berdetak, tapi temponya nggak sama', 3],
        'ramai' => ['🎉', 'Rame banget', 'Banyak yang lewat di depan jam', 3],
        'kabur' => ['🫥', 'Hilang duluan', 'Angkanya cuma kelihatan 1 detik', 1],
        'lari' => ['🏃', 'Tombol kabur', 'Tombol STOP-nya nggak bisa diam', 3],
    ];

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $n = self::simpanan($room)['ronde'];
        $target = collect(self::TARGET)->shuffle()->take($n - 1);
        $lain = array_keys(array_diff_key(self::GANGGUAN, ['polos' => 1]));
        $gangguan = collect($lain)->shuffle()->concat(collect($lain)->shuffle())->take($n - 1);
        // Pembukanya selalu 10 detik tanpa gangguan
        $soal = $target->values()->map(fn ($d, $i) => ['target' => $d, 'gangguan' => $gangguan[$i]])->prepend(['target' => 10, 'gangguan' => 'polos']);
        $this->mulaiDengan($room, $pemain, $soal->all());

        return null;
    }

    public static function jeda(GameRoom $room): int
    {
        return $room->ronde <= 1 ? self::JEDA_AWAL : self::JEDA;
    }

    public static function waktuPilih(GameRoom $room): float
    {
        return self::jeda($room) + self::soal($room)['target'] + self::LEWAT + 1.5; // 1,5 detik buat kiriman yang mepet
    }

    /** $target = milidetik sejak jamnya jalan */
    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void
    {
        if ($aksi !== 'stop' || $room->fase !== 'pilih' || ! $target || isset($room->isi('pilihan', [])[$pemain->id])) {
            return; // cuma sekali pencet
        }
        $nyata = $room->fase_at->diffInMilliseconds(now()) - self::jeda($room) * 1000;
        if ($nyata < 0 || $target < 300 || $target > 1000 * (self::soal($room)['target'] + self::LEWAT)) {
            return;
        }
        // fase_at dibulatkan ke detik dan kirimannya bisa telat; selisih yang lebih jauh dari itu pakai jam server
        $this->jawab($room, $pemain, $target > $nyata + 1500 || $target < $nyata - 6000 ? max(300, (int) $nyata) : $target);
    }

    protected function buka(GameRoom $room): void
    {
        $target = self::soal($room)['target'];
        $selisih = array_map(fn ($ms) => (int) round($ms - $target * 1000), self::jawaban($room));
        uasort($selisih, fn ($a, $b) => abs($a) <=> abs($b));
        $dapat = $urut = [];
        foreach ($selisih as $id => $s) {
            // yang selisihnya sama persis dapat peringkat yang sama
            $peringkat = count(array_filter($selisih, fn ($x) => abs($x) < abs($s))) + 1;
            $nilai = max(0, 4 - $peringkat) + (abs($s) <= self::PAS ? 1 : 0);
            if ($nilai) {
                $dapat[$id] = $nilai;
            }
            $urut[] = ['id' => $id, 's' => $s];
        }
        $this->tutup($room, $dapat, ['urut' => $urut], ['target' => $target, 'id' => $urut[0]['id'] ?? null, 's' => $urut[0]['s'] ?? null]);
    }
}
