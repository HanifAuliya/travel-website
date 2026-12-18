<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Support\Collection;

/**
 * Mayoritas Kalah: tiap ronde muncul pertanyaan dengan 2 pilihan. Semua diam-diam milih.
 * Yang ada di pihak MINORITAS dapat poin (+1, sendirian +2). Imbang = nggak ada yang dapat.
 * Setelah sekian ronde, poin terbanyak menang.
 *
 * Fase: pilih (25 dtk) → buka (animasi hasil) → pilih …
 */
class Minoritas extends Aturan
{
    public const WAKTU_PILIH = 25;

    public const WAKTU_BUKA = 10;

    public const RONDE = 8;

    /** [pertanyaan, pilihan A, pilihan B] */
    public const SOAL = [
        ['Makan malam enaknya…', 'Bakso', 'Mie Ayam'],
        ['Sarapan pilih…', 'Nasi Uduk', 'Bubur Ayam'],
        ['Bubur ayam kamu…', 'Diaduk', 'Nggak diaduk'],
        ['Martabak pilih…', 'Manis', 'Telur'],
        ['Minum pagi…', 'Kopi', 'Teh'],
        ['Mi instan…', 'Goreng', 'Kuah'],
        ['Nasi goreng…', 'Pedas', 'Nggak pedas'],
        ['Gorengan favorit…', 'Bakwan', 'Tahu Isi'],
        ['Kalau jajan…', 'Seblak', 'Cilok'],
        ['Es pilih…', 'Es Teh', 'Es Jeruk'],
        ['Pizza…', 'Pakai nanas', 'Tanpa nanas'],
        ['Ayam goreng bagian…', 'Paha', 'Dada'],
        ['Makan pakai…', 'Tangan', 'Sendok'],
        ['Sate…', 'Ayam', 'Kambing'],
        ['Soto…', 'Bening', 'Santan'],
        ['Durian…', 'Suka banget', 'Nggak kuat baunya'],
        ['Buah pilih…', 'Mangga', 'Semangka'],
        ['Camilan malam…', 'Keripik', 'Coklat'],
        ['Kerupuk di nasi…', 'Wajib', 'Nggak perlu'],
        ['Sambal…', 'Terasi', 'Bawang'],
        ['Roti bakar…', 'Coklat keju', 'Selai kacang'],
        ['Telur…', 'Ceplok', 'Dadar'],
        ['Liburan ke…', 'Pantai', 'Gunung'],
        ['Liburan ke…', 'Jepang', 'Korea'],
        ['Liburan ke…', 'Bali', 'Lombok'],
        ['Mudik naik…', 'Kereta', 'Bus'],
        ['Jalan-jalan sama…', 'Teman', 'Keluarga'],
        ['Nginep di…', 'Hotel', 'Villa'],
        ['Main ke…', 'Mal', 'Taman'],
        ['Suasana…', 'Kota besar', 'Desa sepi'],
        ['Cuaca favorit…', 'Hujan', 'Cerah'],
        ['Waktu favorit…', 'Pagi', 'Malam'],
        ['Kamu tipe…', 'Bangun pagi', 'Begadang'],
        ['Tidur pakai…', 'Kipas', 'AC'],
        ['Tidur…', 'Lampu nyala', 'Lampu mati'],
        ['Mandi…', 'Air dingin', 'Air hangat'],
        ['Mandi pas…', 'Pagi', 'Malam'],
        ['Kamar…', 'Rapi', 'Berantakan tapi nyaman'],
        ['Hari Minggu…', 'Rebahan', 'Keluar rumah'],
        ['Peliharaan…', 'Kucing', 'Anjing'],
        ['Hewan lucu…', 'Kelinci', 'Hamster'],
        ['Lebih takut…', 'Kecoa', 'Ular'],
        ['Lebih takut…', 'Hantu', 'Ditagih utang'],
        ['Film…', 'Horor', 'Komedi'],
        ['Tontonan…', 'Drakor', 'Anime'],
        ['Nonton film di…', 'Bioskop', 'Rumah'],
        ['Musik…', 'Pop', 'Dangdut'],
        ['Dengerin lagu…', 'Galau', 'Semangat'],
        ['Main game di…', 'HP', 'PC / Konsol'],
        ['Sosmed favorit…', 'Instagram', 'TikTok'],
        ['Chat lebih suka…', 'Ngetik', 'Voice note'],
        ['Ditelepon…', 'Langsung angkat', 'Biarin, nanti chat'],
        ['Baca…', 'Buku fisik', 'E-book'],
        ['Belanja…', 'Online', 'Datang ke toko'],
        ['Bayar pakai…', 'Tunai', 'QRIS'],
        ['HP…', 'Android', 'iPhone'],
        ['Mode HP…', 'Gelap', 'Terang'],
        ['Notifikasi WA…', 'Langsung baca', 'Numpuk ratusan'],
        ['Baterai HP kamu biasanya…', 'Di atas 50%', 'Selalu sekarat'],
        ['Kerja / belajar…', 'Sendiri', 'Kelompok'],
        ['Ngerjain tugas…', 'Dicicil', 'Sistem kebut semalam'],
        ['Datang janjian…', 'Tepat waktu', 'Telat dikit'],
        ['Pas ujian duduk…', 'Depan', 'Belakang'],
        ['Pelajaran favorit…', 'Matematika', 'Bahasa'],
        ['Kerja…', 'Di kantor', 'Dari rumah'],
        ['Gaji…', 'Besar tapi sibuk', 'Pas-pasan tapi santai'],
        ['Mending…', 'Kaya tapi kesepian', 'Pas-pasan tapi banyak teman'],
        ['Punya kekuatan…', 'Bisa terbang', 'Bisa menghilang'],
        ['Punya kekuatan…', 'Baca pikiran', 'Lihat masa depan'],
        ['Mending…', 'Balik ke masa lalu', 'Loncat ke masa depan'],
        ['Mending nggak bisa…', 'Pakai HP seminggu', 'Makan nasi seminggu'],
        ['Mending…', 'Panas terus', 'Hujan terus'],
        ['Mending…', 'Selalu telat 10 menit', 'Selalu kecepetan 30 menit'],
        ['Mending ketahuan…', 'Kentut', 'Ngupil'],
        ['Mending…', 'Nyanyi di depan umum', 'Joget di depan umum'],
        ['Mending ketemu…', 'Mantan', 'Dosen pembimbing'],
        ['Mending kehilangan…', 'Dompet', 'HP'],
        ['Mending makan…', 'Satu jenis makanan selamanya', 'Nggak boleh ngemil selamanya'],
        ['Mending tinggal di…', 'Apartemen kota', 'Rumah di desa'],
        ['Mending…', 'Rumah gede jauh', 'Rumah kecil dekat'],
        ['Kalau menang undian…', 'Ditabung', 'Langsung dibelanjain'],
        ['Kado…', 'Barang', 'Uang'],
        ['Ulang tahun…', 'Dirayain rame', 'Diam-diam aja'],
        ['Pacaran…', 'Sering ketemu', 'Sering chat'],
        ['Tipe teman…', 'Pendiam', 'Heboh'],
        ['Kamu orangnya…', 'Introvert', 'Ekstrovert'],
        ['Kalau marah…', 'Diam', 'Ngomel'],
        ['Kalau sedih…', 'Cerita ke orang', 'Dipendam'],
        ['Rencana…', 'Detail banget', 'Dadakan aja'],
        ['Foto…', 'Selfie', 'Difotoin'],
        ['Warna favorit…', 'Hitam', 'Putih'],
        ['Baju…', 'Kaos', 'Kemeja'],
        ['Alas kaki…', 'Sandal', 'Sepatu'],
        ['Rambut…', 'Pendek', 'Panjang'],
        ['Olahraga…', 'Lari', 'Renang'],
        ['Olahraga…', 'Futsal', 'Badminton'],
        ['Nonton bola…', 'Timnas', 'Liga Eropa'],
        ['Kendaraan…', 'Motor', 'Mobil'],
        ['Transportasi online…', 'Ojek', 'Mobil'],
        ['Ke tempat dekat…', 'Jalan kaki', 'Naik motor'],
        ['Superhero…', 'Batman', 'Superman'],
        ['Kartun masa kecil…', 'Doraemon', 'Spongebob'],
        ['Kalau ada zombie…', 'Kabur', 'Lawan'],
        ['Kalau ketemu alien…', 'Ajak ngobrol', 'Lari'],
        ['Pas hujan deras…', 'Neduh', 'Terobos aja'],
        ['Kalau salah kirim chat…', 'Hapus buat semua', 'Pura-pura nggak terjadi'],
        ['Kalau makan bareng…', 'Bayar sendiri-sendiri', 'Gantian traktir'],
        ['Lagu di karaoke…', 'Lagu lawas', 'Lagu baru'],
        ['Nasi padang…', 'Dibungkus', 'Makan di tempat'],
        ['Indomie…', 'Pakai telur', 'Pakai kornet'],
        ['Es krim…', 'Coklat', 'Vanila'],
        ['Kopi…', 'Hitam', 'Susu'],
        ['Teh…', 'Manis', 'Tawar'],
        ['Bakso…', 'Urat', 'Halus'],
        ['Kalau lapar tengah malam…', 'Masak', 'Pesan online'],
        ['Kalau bosan…', 'Main HP', 'Tidur'],
        ['Tempat ngopi…', 'Warkop', 'Kafe kekinian'],
        ['Hadiah impian…', 'Motor baru', 'Liburan ke luar negeri'],
    ];

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $room->fase('pilih', [
            'poin' => $pemain->mapWithKeys(fn ($p) => [$p->id => 0])->all(),
            'soal' => $this->ambilSoal($room), 'pilihan' => [], 'hasil' => null, 'riwayat' => [],
        ]);

        return null;
    }

    /** Soal yang belum keluar di room ini (dibawa antar "Main lagi"); kalau habis, mulai dari awal lagi. */
    private function ambilSoal(GameRoom $room): array
    {
        $bekas = $room->isi('soal_dipakai', []);
        $sisa = array_values(array_diff(array_keys(self::SOAL), $bekas));
        if (! $sisa) {
            $bekas = [];
            $sisa = array_keys(self::SOAL);
        }
        $i = $sisa[array_rand($sisa)];
        $room->forceFill(['data' => array_merge($room->data ?? [], ['soal_dipakai' => [...$bekas, $i]])]);

        return ['i' => $i, 'tanya' => self::SOAL[$i][0], 'a' => self::SOAL[$i][1], 'b' => self::SOAL[$i][2]];
    }

    public static function batas(GameRoom $room): ?\Illuminate\Support\Carbon
    {
        return $room->fase_at?->copy()->addSeconds($room->fase === 'pilih' ? self::waktuPilih($room) : self::WAKTU_BUKA);
    }

    /** Ronde pertama lebih lama: sambil baca cara main. */
    public static function waktuPilih(GameRoom $room): int
    {
        return $room->ronde <= 1 ? self::WAKTU_PILIH + 20 : self::WAKTU_PILIH;
    }

    /** Pemain yang ikut ronde (masih di room & terdaftar dari awal game). */
    public static function peserta(GameRoom $room): Collection
    {
        $poin = $room->isi('poin', []);

        return $room->aktif()->orderBy('id')->get()->filter(fn ($p) => array_key_exists($p->id, $poin))->values();
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void
    {
        if ($aksi !== 'pilih' || $room->fase !== 'pilih' || ! in_array($target, [0, 1], true)) {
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
        $jumlah = [0 => count(array_keys($pilihan, 0, true)), 1 => count(array_keys($pilihan, 1, true))];

        // Minoritas = pihak yang lebih sedikit tapi tetap ada orangnya. Imbang / semua satu pihak = nggak ada yang dapat.
        $minor = null;
        $sebab = 'imbang';
        if ($jumlah[0] !== $jumlah[1]) {
            $kecil = $jumlah[0] < $jumlah[1] ? 0 : 1;
            if ($jumlah[$kecil] > 0) {
                $minor = $kecil;
                $sebab = $jumlah[$kecil] === 1 && count($pilihan) >= 3 ? 'sendirian' : 'minoritas';
            } else {
                $sebab = 'kompak';
            }
        }
        $nilai = $sebab === 'sendirian' ? 2 : 1;
        $dapat = [];
        if ($minor !== null) {
            foreach ($pilihan as $id => $p) {
                if ($p === $minor) {
                    $dapat[$id] = $nilai;
                    $data['poin'][$id] = ($data['poin'][$id] ?? 0) + $nilai;
                }
            }
        }

        $data['hasil'] = [
            'pilihan' => array_map(fn ($id) => $pilihan[$id] ?? null, array_combine($peserta, $peserta) ?: []),
            'jumlah' => $jumlah, 'minor' => $minor, 'sebab' => $sebab, 'dapat' => $dapat,
        ];
        $data['riwayat'][] = ['soal' => $data['soal'], 'jumlah' => $jumlah, 'minor' => $minor];
        $data['pilihan'] = [];
        $room->forceFill(['data' => $data]);
        $room->fase('buka');
    }

    private function rondeBerikut(GameRoom $room): void
    {
        $peserta = self::peserta($room);
        if ($room->ronde >= self::RONDE || $peserta->count() < 2) {
            $poin = array_intersect_key($room->isi('poin', []), array_flip($peserta->pluck('id')->all()));
            $max = $poin ? max($poin) : 0;
            $menang = $max > 0 ? array_keys($poin, $max, true) : [];
            $room->selesai($menang ? 'poin' : 'seri', $menang);

            return;
        }
        $room->forceFill(['ronde' => $room->ronde + 1]);
        $room->fase('pilih', ['hasil' => null, 'soal' => $this->ambilSoal($room)]);
    }
}
