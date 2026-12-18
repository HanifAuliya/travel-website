<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Sandi Kata: dua tim (Merah & Biru), tiap tim punya satu Juru Kunci yang tahu warna semua 25 kartu.
 * Juru Kunci ngasih petunjuk satu kata + angka, timnya nebak kartu. Kena kartu sendiri → boleh lanjut
 * (maks angka + 1), kena netral / lawan → giliran pindah, kena 💣 → langsung kalah. Kartu sendiri habis → menang.
 *
 * Fase: petunjuk → tebak → petunjuk (tim lain) …
 */
class Sandi extends Aturan
{
    public const TIM = [1 => 'Merah', 2 => 'Biru'];

    public const KATA = [
        'Apel', 'Bakso', 'Batik', 'Bulan', 'Candi', 'Durian', 'Elang', 'Gajah', 'Gitar', 'Gunung', 'Hujan', 'Jangkar', 'Jembatan',
        'Kapal', 'Kamera', 'Kancil', 'Kebun', 'Kereta', 'Kopi', 'Kunci', 'Layang', 'Lilin', 'Macan', 'Madu', 'Mahkota', 'Malam',
        'Mangga', 'Masjid', 'Monas', 'Motor', 'Naga', 'Nasi', 'Ombak', 'Padi', 'Pantai', 'Payung', 'Pasar', 'Pedang', 'Pelangi',
        'Pensil', 'Petir', 'Pohon', 'Pulau', 'Rambutan', 'Raja', 'Roket', 'Rumah', 'Sapi', 'Sate', 'Sekolah', 'Sepatu', 'Sepeda',
        'Singa', 'Sungai', 'Surat', 'Taman', 'Tangga', 'Telur', 'Tempe', 'Topi', 'Ular', 'Wayang', 'Air', 'Angin', 'Api', 'Awan',
        'Bambu', 'Bantal', 'Bawang', 'Bebek', 'Bintang', 'Bola', 'Buku', 'Cabai', 'Cermin', 'Cicak', 'Dapur', 'Dompet', 'Es',
        'Garam', 'Gelas', 'Gula', 'Hantu', 'Hati', 'Ikan', 'Jam', 'Jamu', 'Jeruk', 'Kaca', 'Kambing', 'Kelapa', 'Kerupuk', 'Kipas',
        'Kodok', 'Koin', 'Kuda', 'Kupu', 'Lampu', 'Laut', 'Lebah', 'Mobil', 'Monyet', 'Nanas', 'Pagar', 'Panda', 'Peta', 'Pintu',
        'Piring', 'Pisang', 'Rantai', 'Roti', 'Salju', 'Sambal', 'Semut', 'Sendok', 'Sikat', 'Susu', 'Tahu', 'Tali',
        'Tas', 'Teh', 'Tikus', 'Tiket', 'Tomat', 'Uang', 'Udang', 'Wortel', 'Zebra', 'Badut', 'Bioskop', 'Dokter', 'Guru', 'Hotel',
        'Istana', 'Jaket', 'Kantor', 'Koki', 'Komputer', 'Kursi', 'Meja', 'Mimpi', 'Musik', 'Nenek', 'Polisi', 'Pesawat', 'Pilot',
        'Radio', 'Ratu', 'Robot', 'Sabun', 'Selimut', 'Sirkus', 'Tentara', 'Televisi', 'Toko', 'Vespa', 'Warung',
    ];

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $acak = $pemain->shuffle()->values();
        $tim = [1 => [], 2 => []];
        foreach ($acak as $i => $p) {
            $tim[$i % 2 + 1][] = $p;
        }
        foreach ($tim as $t => $anggota) {
            foreach ($anggota as $j => $p) {
                $p->update(['tim' => $t, 'peran' => $j === 0 ? 'kunci' : 'agen']);
            }
        }
        $mulaiTim = random_int(1, 2);
        $warna = [...array_fill(0, 9, $mulaiTim), ...array_fill(0, 8, 3 - $mulaiTim), ...array_fill(0, 7, 0), 'bom'];
        shuffle($warna);
        $kata = collect(self::KATA)->shuffle()->take(25)->values();
        $kartu = $kata->map(fn ($k, $i) => ['kata' => $k, 'warna' => $warna[$i], 'buka' => false])->all();
        $room->fase('petunjuk', ['kartu' => $kartu, 'giliran' => $mulaiTim, 'petunjuk' => null, 'sisa' => 0, 'riwayat' => [], 'pertama' => $mulaiTim]);

        return null;
    }

    /** Kartu tim $t yang belum kebuka. */
    public static function sisaKartu(GameRoom $room, int $t): int
    {
        return collect($room->isi('kartu', []))->filter(fn ($k) => $k['warna'] === $t && ! $k['buka'])->count();
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void
    {
        $giliran = $room->isi('giliran');
        if ($pemain->tim !== $giliran) {
            return;
        }
        if ($aksi === 'petunjuk' && $room->fase === 'petunjuk' && $pemain->peran === 'kunci') {
            $kata = Str::of((string) ($isi['kata'] ?? ''))->squish()->limit(30, '')->toString();
            $jumlah = max(0, min(9, (int) ($isi['jumlah'] ?? 1)));
            // Petunjuk nggak boleh kata yang ada di papan (yang belum kebuka)
            $diPapan = collect($room->isi('kartu'))->contains(fn ($k) => ! $k['buka'] && Str::lower($k['kata']) === Str::lower($kata));
            if ($kata === '' || str_contains($kata, ' ') || $diPapan) {
                return;
            }
            $this->catat($room, ['jenis' => 'petunjuk', 'tim' => $giliran, 'kata' => $kata, 'jumlah' => $jumlah]);
            $room->fase('tebak', ['petunjuk' => ['kata' => $kata, 'jumlah' => $jumlah], 'sisa' => $jumlah === 0 ? 25 : $jumlah + 1]);
        } elseif ($aksi === 'buka' && $room->fase === 'tebak' && $pemain->peran === 'agen' && $target !== null) {
            $this->buka($room, $pemain, $target);
        } elseif ($aksi === 'cukup' && $room->fase === 'tebak' && $pemain->peran === 'agen') {
            $this->catat($room, ['jenis' => 'cukup', 'tim' => $giliran, 'oleh' => $pemain->id]);
            $this->gantiGiliran($room);
        }
    }

    private function buka(GameRoom $room, GamePemain $pemain, int $i): void
    {
        $data = $room->data;
        if (! isset($data['kartu'][$i]) || $data['kartu'][$i]['buka']) {
            return;
        }
        $data['kartu'][$i]['buka'] = true;
        $data['kartu'][$i]['oleh'] = $pemain->id;
        $warna = $data['kartu'][$i]['warna'];
        $t = $data['giliran'];
        $data['sisa']--;
        $room->forceFill(['data' => $data]);
        $this->catat($room, ['jenis' => 'buka', 'tim' => $t, 'oleh' => $pemain->id, 'kata' => $data['kartu'][$i]['kata'], 'warna' => $warna]);

        if ($warna === 'bom') {
            $this->menang($room, 3 - $t, 'bom');
        } elseif (self::sisaKartu($room, 1) === 0) {
            $this->menang($room, 1, 'habis');
        } elseif (self::sisaKartu($room, 2) === 0) {
            $this->menang($room, 2, 'habis');
        } elseif ($warna !== $t || $room->isi('sisa') <= 0) {
            $this->gantiGiliran($room);
        } else {
            $room->save();
        }
    }

    private function gantiGiliran(GameRoom $room): void
    {
        $room->forceFill(['ronde' => $room->ronde + 1]);
        $room->fase('petunjuk', ['giliran' => 3 - $room->isi('giliran'), 'petunjuk' => null, 'sisa' => 0]);
    }

    private function catat(GameRoom $room, array $isi): void
    {
        $riwayat = $room->isi('riwayat', []);
        $riwayat[] = $isi;
        $room->forceFill(['data' => array_merge($room->data, ['riwayat' => array_slice($riwayat, -40)])]);
    }

    private function menang(GameRoom $room, int $t, string $sebab): void
    {
        $room->forceFill(['data' => array_merge($room->data, ['tim_menang' => $t, 'sebab' => $sebab])]);
        $room->selesai('tim' . $t, $room->aktif()->where('tim', $t)->pluck('id')->all());
    }

    /** Host: kelamaan → lewati giliran tim ini. */
    public function lanjut(GameRoom $room): void
    {
        $this->catat($room, ['jenis' => 'lewat', 'tim' => $room->isi('giliran')]);
        $this->gantiGiliran($room);
    }

    public function periksa(GameRoom $room): void
    {
        // Juru kunci tim yang lagi giliran keluar → anggota lain naik jadi juru kunci
        $t = $room->isi('giliran');
        $tim = $room->aktif()->where('tim', $t)->orderBy('id')->get();
        if ($tim->isNotEmpty() && ! $tim->contains('peran', 'kunci')) {
            $tim->first()->update(['peran' => 'kunci']);
        }
    }
}
