<?php

namespace Database\Seeders;

use App\Models\Award;
use App\Models\GuestbookNote;
use App\Models\Member;
use App\Models\Photo;
use App\Models\Receipt;
use App\Models\Setting;
use App\Models\Stop;
use App\Models\TimelineEntry;
use App\Models\Trip;
use Illuminate\Database\Seeder;

/**
 * Data awal website "8 Kepala, 1 Arah".
 * Semua isi di sini masih CONTOH: ganti dengan data asli kalian, lalu jalankan:
 *   php artisan migrate:fresh --seed
 */
class KitaKitaSeeder extends Seeder
{
    public function run(): void
    {
        $this->settings();
        $members = $this->members();
        $this->photos();
        $this->call(MomenRecehSeeder::class);
        $this->stops();
        $this->awards($members);
        $this->trip();
        $this->call([EstimasiTripSeeder::class, SetoranSeeder::class, FiturGengSeeder::class]);
        $this->receipt();
        $this->guestbook();
    }

    private function settings(): void
    {
        $data = [
            'gang_name' => '8 KEPALA, 1 ARAH',
            'gang_tagline' => 'bukan wacana lagi!',
            'hero_desc' => 'Berawal dari "yuk gas kapan-kapan" di grup chat, akhirnya beneran berangkat berdelapan! Ini tempat nyimpen foto aib, cerita nyasar gara-gara salah baca maps, dan tawa paling lepas tahun ini.',
            'hero_quote' => 'Yang penting jalan dulu, urusan capek dipikir pas pulang~',
            'hero_video' => 'video/landing.mov',
            'footer_quote' => 'Bukan soal seberapa jauh perginya, tapi sama siapa perginya.',
        ];
        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    /** @return array<int, Member> keyed by urutan (1-8) */
    private function members(): array
    {
        $members = [];
        foreach (require __DIR__ . '/data/anggota.php' as $slot => $data) {
            $members[$slot] = Member::create($data + ['avatar_fallback' => null]);
        }
        ksort($members);

        return $members;
    }

    private function photos(): void
    {
        $u = fn (string $id) => "https://images.unsplash.com/photo-{$id}?auto=format&fit=crop&w=800&q=80";
        $rows = [
            ['Lautan Awan Puncak', 'Puncak & Alam', '1464822759023-fed622ff2c3b', 'Menggigil bareng jam 5 pagi!', 'Hanif', 'Hari 1 • 05:15',
                'Berangkat jam 3 pagi dari penginapan sambil setengah merem. Begitu nyampe puncak dan lihat kabut pelan-pelan kebuka, semuanya langsung teriak kegirangan!'],
            ['Warung Mie Pinggir Jalan', 'Jajan & Nongkrong', '1555396273-367ea4eb4db5', 'Mie rebus terenak sedunia', 'Rahmi', 'Hari 1 • 08:30',
                'Turun dari gunung perut bunyi semua. Ketemu warung kayu sederhana, pesan 8 mie rebus telur + 2 piring gorengan panas. Ludes dalam 7 menit!'],
            ['Debat Maps di Simpang Tiga', 'Candid & Aib', '1539635278303-d4002c07eae3', 'Kiri atau kanan nih bos?!', 'Hanif', 'Hari 2 • 11:20',
                'Momen legendaris pas sinyal hilang total. Layali dan Imah adu argumen baca arah mata angin sementara yang lain sibuk ngemil keripik di belakang.'],
            ['Golden Hour Pantai Selatan', 'Pantai & Sunset', '1507525428034-b723cf961d3e', 'Langitnya kayak lukisan~', 'Yuli', 'Hari 3 • 17:40',
                'Duduk berjejer di pasir pantai nungguin matahari tenggelam. Nggak ada yang main HP, semuanya ngobrol santai soal rencana masa depan.'],
            ['Karaoke Dadakan di Mobil', 'Candid & Aib', '1527631746610-bca00a040d60', 'Suara pas-pasan, semangat 100%', 'Haqin', 'Hari 3 • 20:15',
                'Perjalanan pulang dari pantai ke kota ditemani playlist lagu nostalgia. Semua ikut teriak nyanyi sampai suara serak.'],
            ['Ngopi Sore Hutan Pinus', 'Puncak & Alam', '1476514525535-07fb3b4ae5f1', 'Adem banget parah!', 'Hanif', 'Hari 4 • 15:00',
                'Nemu spot ngopi di tengah hutan pinus yang sepi. Duduk melingkar di kursi lipat sambil main kartu UNO sampai sore.'],
        ];
        foreach ($rows as $i => [$title, $tab, $img, $hand, $credit, $date, $story]) {
            Photo::create([
                'urutan' => $i + 1, 'title' => $title, 'tab' => $tab, 'image' => $u($img),
                'handnote' => $hand, 'credit' => $credit, 'date_label' => $date, 'story' => $story,
            ]);
        }
    }

    private function stops(): void
    {
        $u = fn (string $id) => "https://images.unsplash.com/photo-{$id}?auto=format&fit=crop&w=600&q=80";
        $rows = [
            ['Titik Kumpul', 'Jakarta', -6.1754, 106.8272, 'Hari 1 • 03:30', 'Jemput 8 orang di 8 titik beda. Ica main Tetris di bagasi.', '1555899434-94d1368aa7af', true],
            ['Hutan Pinus Mangunan', 'Bantul, Yogyakarta', -7.9265, 110.4310, 'Hari 1 • 15:00', 'Ngopi sore di kursi lipat sambil main UNO sampai gelap.', '1476514525535-07fb3b4ae5f1', false],
            ['Nyasar Jalan Tikus', 'Perkebunan, Jawa Timur', -7.8700, 112.5200, 'Hari 2 • 11:20', "Rute 'motong 20 menit' versi Layali. Nyasar 15 km tapi view-nya juara.", '1539635278303-d4002c07eae3', false],
            ['Puncak Bromo', 'Probolinggo, Jawa Timur', -7.9425, 112.9530, 'Hari 3 • 05:15', 'Lautan awan jam 5 pagi. Imah akhirnya melek tanpa disuruh.', '1464822759023-fed622ff2c3b', false],
            ['Pantai Balekambang', 'Malang Selatan', -8.4040, 112.5340, 'Hari 3 • 17:40', 'Golden hour, nggak ada yang main HP. Malam terakhir paling hangat.', '1507525428034-b723cf961d3e', false],
        ];
        foreach ($rows as $i => [$nama, $daerah, $lat, $lng, $tgl, $catatan, $foto, $awal]) {
            Stop::create([
                'urutan' => $i + 1, 'nama' => $nama, 'daerah' => $daerah, 'lat' => $lat, 'lng' => $lng,
                'tanggal_label' => $tgl, 'catatan' => $catatan, 'foto' => $u($foto), 'titik_awal' => $awal,
            ]);
        }
    }

    /** @param array<int, Member> $members */
    private function awards(array $members): void
    {
        $rows = [
            ['🤖', 'Duta Besar AI', 1, 'Semua pertanyaan dijawab cepat. Bukan sama dia sih, sama AI-nya.'],
            ['🧭', 'Kapten Paling Dipatuhi', 2, 'Sekali bilang "ayo jalan", semua langsung nurut. Bahkan Haqin.'],
            ['📸', 'Paparazzi Abadi', 7, '1.200+ jepretan dalam 4 hari, dan dia sendiri cuma muncul di 3 foto.'],
            ['📢', 'Toa Berjalan', 6, 'Desibel tertinggi di setiap perjalanan. Mobil jadi nggak butuh speaker.'],
            ['🤫', 'Hemat Kata Terbaik', 4, 'Ngomong paling sedikit, tapi sekali nyeletuk paling bikin ngakak.'],
            ['😤', 'Pawang Terbaik Tahun Ini', 3, 'Sukses bikin Rahmi berangkat tepat waktu… sekali.'],
            ['💄', 'Ratu Glowing Anti Buru-Buru', 5, 'Rekor dandan 40 menit. Hasilnya? Paling cakep di semua foto.'],
            ['⏳', 'Anggota Paling Dinanti', 8, 'Fotonya belum nyampe, tapi tempatnya selalu disisain.'],
        ];
        foreach ($rows as $i => [$ikon, $kategori, $no, $alasan]) {
            Award::create([
                'urutan' => $i + 1, 'ikon' => $ikon, 'kategori' => $kategori,
                'member_id' => $members[$no]->id, 'alasan' => $alasan,
            ]);
        }
    }

    private function trip(): void
    {
        $trip = Trip::create([
            'judul' => 'Trip Jilid 2',
            'maskapai' => '8 KEPALA AIR',
            'asal' => 'Jakarta', 'kode_asal' => 'JKT',
            'tujuan' => 'Lombok', 'kode_tujuan' => 'LOP',
            'berangkat_at' => '2027-03-20 05:00:00',
            'hitung_dari' => '2026-05-29 00:00:00',
            'gate' => 'Grup WA',
            'catatan' => 'Gili, Rinjani (kalau kuat), dan sate rembiga. Rencana 5 hari 4 malam.',
            'is_next' => true,
        ]);

        $items = [
            'DP penginapan lunas',
            'Tiket pesawat dibeli',
            'Cuti kantor/kampus di-ACC',
            'Itinerary final dari Dita',
            'Uang kas terkumpul (cek Yuli)',
            'Playlist mobil siap (Haqin)',
            'Packing list dibagi ke grup',
        ];
        foreach ($items as $i => $label) {
            $trip->checklistItems()->create(['urutan' => $i + 1, 'label' => $label]);
        }

        // Rencana tujuan trip (peta di halaman Next Trip)
        $u = fn (string $id) => "https://images.unsplash.com/photo-{$id}?auto=format&fit=crop&w=600&q=80";
        $rencana = [
            ['Titik Kumpul Bandara', 'Soekarno-Hatta, Tangerang', -6.1256, 106.6559, 'Hari 1 • 05:00', 'Kumpul di Terminal 3. Yang telat bayarin kopi semua orang.', '1436491865332-7a61a109cc05', true],
            ['Pantai Kuta Mandalika', 'Lombok Tengah', -8.8955, 116.2900, 'Hari 1 • Sore', 'Check-in, lempar koper, langsung nyebur. Pasir merica katanya.', '1507525428034-b723cf961d3e', false],
            ['Bukit Merese', 'Lombok Tengah', -8.9010, 116.3260, 'Hari 1 • Sunset', 'Wajib foto formasi 8 orang lompat bareng. Latihan dari sekarang.', '1469474968028-56623f02e42e', false],
            ['Sate Rembiga', 'Mataram', -8.5650, 116.1080, 'Hari 2 • Siang', 'Misi kuliner utama Rahmi. Pedasnya katanya level dendam.', '1529563021893-cc83c992d75d', false],
            ['Gili Trawangan', 'Lombok Utara', -8.3500, 116.0410, 'Hari 2–3', 'Sepedaan keliling pulau, snorkeling bareng penyu, nggak ada motor!', '1544551763-46a013bb70d5', false],
            ['Sembalun & Bukit Pergasingan', 'Kaki Rinjani, Lombok Timur', -8.3570, 116.5300, 'Hari 4 • Subuh', 'Opsi "kalau kuat". Imah sudah dicatat sebagai yang paling mungkin menyerah.', '1464822759023-fed622ff2c3b', false],
        ];
        foreach ($rencana as $i => [$nama, $daerah, $lat, $lng, $tgl, $catatan, $foto, $awal]) {
            $trip->stops()->create([
                'urutan' => $i + 1, 'nama' => $nama, 'daerah' => $daerah, 'lat' => $lat, 'lng' => $lng,
                'tanggal_label' => $tgl, 'catatan' => $catatan, 'foto' => $u($foto), 'titik_awal' => $awal,
            ]);
        }
    }

    private function receipt(): void
    {
        $receipt = Receipt::create([
            'judul' => 'Jilid 1',
            'toko' => '8 KEPALA, 1 ARAH',
            'alamat' => 'Jl. Wacana No. 8, Grup WA',
            'nomor' => 'TRIP-001',
            'periode' => '26–29 Mei 2026',
            'kasir' => 'Yuli (galak)',
            'jumlah_orang' => 8,
            'kas_terkumpul' => 9906000,
            'pesan' => "Terima kasih sudah jalan bareng!\nBarang yang sudah dimakan tidak dapat dikembalikan.",
            // baris: "statistik-N" / "pengeluaran-N" (N mulai dari 1), atau "total" / "sisa"
            'anotasi' => [
                ['teks' => 'gara-gara Rahmi nambah terus', 'sisi' => 'kiri', 'baris' => 'statistik-2'],
                ['teks' => 'Imah: "cuma merem bentar"', 'sisi' => 'kanan', 'baris' => 'statistik-4'],
                ['teks' => 'yang ini jangan dibahas lagi', 'sisi' => 'kiri', 'baris' => 'pengeluaran-7'],
                ['teks' => 'Yuli bangga banget sama angka ini', 'sisi' => 'kanan', 'baris' => 'sisa'],
            ],
        ]);

        $statistik = [
            ['Jarak ditempuh', '1.027', 'km'],
            ['Mie rebus telur', '16', 'porsi'],
            ['Foto diambil', '1.284', 'file'],
            ['Jam tidur Imah di mobil', '11', 'jam'],
            ['Nyasar', '3', 'kali'],
            ['Putar balik (Layali)', '7', 'kali'],
            ['Lagu galau diputar', '42', 'lagu'],
            ['Gelas kopi', '37', 'gelas'],
        ];
        foreach ($statistik as $i => [$item, $qty, $satuan]) {
            $receipt->lines()->create(['jenis' => 'statistik', 'urutan' => $i + 1, 'item' => $item, 'qty' => $qty, 'satuan' => $satuan]);
        }

        $pengeluaran = [
            ['Sewa mobil + bensin', 2400000],
            ['Tol & parkir', 486000],
            ['Penginapan 3 malam', 3150000],
            ['Tiket masuk wisata', 920000],
            ['Makan & jajan', 2275000],
            ['Oleh-oleh bersama', 380000],
            ['Ganti spion (jangan tanya)', 250000],
        ];
        foreach ($pengeluaran as $i => [$item, $harga]) {
            $receipt->lines()->create(['jenis' => 'pengeluaran', 'urutan' => $i + 1, 'item' => $item, 'harga' => $harga]);
        }
    }

    private function guestbook(): void
    {
        $rows = [
            ['Layali', 'Tim Kursi Depan Terbaik', 'Thanks Haqin & Imah yang udah nemenin nyetir (walau Imah lebih banyak tidurnya). Kapan kita gas lagi?', 'bg-sunset-400/25'],
            ['Yuli', 'Sisa Kas Aman Sentosa', 'Bangga sama kalian semua yang bayar patungan tepat waktu. Sisa kas Rp45.000 kita simpen buat dana awal trip berikutnya!', 'bg-white'],
            ['Hanif', 'Capek Ngedit Foto Tapi Puas!', 'Total jepretan ada 1.200 lebih guys! Makasih udah mau nurut disuruh gaya aneh-aneh. Next trip wajib lebih lama!', 'bg-mustard-300/80'],
        ];
        foreach ($rows as $i => [$author, $title, $message, $color]) {
            GuestbookNote::create([
                'author' => $author, 'title' => $title, 'message' => $message, 'color' => $color,
                'created_at' => now()->subMinutes(10 - $i), 'updated_at' => now()->subMinutes(10 - $i),
            ]);
        }
    }
}
