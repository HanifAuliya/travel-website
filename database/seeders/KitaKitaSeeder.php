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
        $this->timeline();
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
            'hero_video' => 'video/landing.mp4',
            'footer_quote' => 'Bukan soal seberapa jauh perginya, tapi sama siapa perginya.',
        ];
        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    /** @return array<int, Member> keyed by urutan (1-8) */
    private function members(): array
    {
        $u = fn (string $id) => "https://images.unsplash.com/photo-{$id}?auto=format&fit=crop&w=500&q=80";
        $rows = [
            ['Hanif', 'Si Tukang Foto & Arsip', 'Selalu bawa kamera & rekam momen candid', '1507003211169-0a1dd7228f2d',
                'Pawang kamera geng kita! Rela jongkok, manjat batu, atau lari duluan demi dapetin angle foto terbaik buat 7 temannya.',
                '“Tahan gaya dulu woy, jangan merem!”', 'Galeri HP-nya penuh foto aib anak-anak pas tidur di mobil.'],
            ['Raka', 'Tukang Nyetir & Maps', 'Nyetir santai asal kopi hitam aman', '1500648767791-00dcc994a43e',
                'Kapten jalanan andalan yang jago ngelewatin tanjakan curam maupun gang sempit gara-gara salah belok.',
                '“Percaya sama gue, jalan tikus ini motong 20 menit!”', 'Pernah muter balik 3 kali gara-gara kelewatan plang warung.'],
            ['Nadia', 'Bendahara Galak', 'Catat pengeluaran sampai ke parkir Rp2.000', '1494790108377-be9c29b29330',
                'Menteri keuangan super teliti. Tanpa Nadia, uang kas pasti udah ludes di hari pertama buat jajan random.',
                '“Struknya mana?! Jangan lupa transfer patungan ya!”', 'Bisa ngitung split bill berdelapan lebih cepat dari kalkulator.'],
            ['Dimas', 'Tukang Tidur di Mobil', 'Baru jalan 5 menit langsung merem', '1519085360753-af0119f7cbe7',
                'Spesialis tidur di segala medan dan posisi. Ajaibnya, begitu nyampe tempat makan langsung melek 100%.',
                '“Udah nyampe mana nih? Kok cepet banget?”', 'Punya 50 foto tidur mangap yang diabadikan Hanif.'],
            ['Salsa', 'Radar Kuliner & Jajan', 'Save puluhan tempat makan viral sejak H-30', '1438761681033-6461ffad8d80',
                'Penyelamat perut keroncongan. Semua rekomendasi warung kaki lima sampai kafe hidden gem ada di tangannya.',
                '“Katanya bakso di pengkolan depan enak banget, mampir yuk!”', "Selalu bilang 'aku kenyang' tapi ngabisin sisa makanan teman."],
            ['Fajar', 'DJ Mobil & Badut Geng', 'Putar lagu galau 2000-an pas lagi macet', '1506794778202-cad84cf45f1d',
                'Pencair suasana paling ampuh. Garing atau receh, jokes-nya selalu bikin satu mobil ketawa ngakak.',
                '“Volume gedein dong, bagian reff-nya nih!”', 'Suaranya paling kencang pas karaokean di jalan, tapi paling fals.'],
            ['Tari', 'Alarm Berjalan & Planner', 'Gedor pintu kamar pas subuh', '1534528741775-53994a69daeb',
                'Orang paling disiplin soal waktu biar itinerary nggak cuma jadi wacana di atas kertas.',
                '“Woy bangun! Katanya mau ngejar sunrise?!”', 'Dia yang paling rajin bangunin, tapi mandi dan dandan-nya paling lama.'],
            ['Bima', 'Ahli Bagasi & Logistik', 'Main Tetris nyusun 8 koper di bagasi', '1522075469751-3a6694fb2f61',
                'Manusia serba siap sedia. Dari kabel roll, jas hujan plastik, sampai obat masuk angin semua ada di tasnya.',
                '“Sini tasnya gue yang atur, pasti muat!”', 'Tas punggungnya lebih berat dari koper dua orang digabung.'],
        ];

        $members = [];
        foreach ($rows as $i => [$name, $nick, $habit, $photo, $bio, $quote, $fun]) {
            $no = $i + 1;
            $members[$no] = Member::create([
                'urutan' => $no,
                'name' => $name,
                'nickname' => $nick,
                'habit' => $habit,
                'bio' => $bio,
                'quote' => $quote,
                'fun_fact' => $fun,
                'avatar' => "images/anggota/anggota{$no}.jpg",
                'avatar_fallback' => $u($photo),
            ]);
        }

        return $members;
    }

    private function photos(): void
    {
        $u = fn (string $id) => "https://images.unsplash.com/photo-{$id}?auto=format&fit=crop&w=800&q=80";
        $rows = [
            ['Lautan Awan Puncak', 'Puncak & Alam', '1464822759023-fed622ff2c3b', 'Menggigil bareng jam 5 pagi!', 'Hanif', 'Hari 1 • 05:15',
                'Berangkat jam 3 pagi dari penginapan sambil setengah merem. Begitu nyampe puncak dan lihat kabut pelan-pelan kebuka, semuanya langsung teriak kegirangan!'],
            ['Warung Mie Pinggir Jalan', 'Jajan & Nongkrong', '1555396273-367ea4eb4db5', 'Mie rebus terenak sedunia', 'Salsa', 'Hari 1 • 08:30',
                'Turun dari gunung perut bunyi semua. Ketemu warung kayu sederhana, pesan 8 mie rebus telur + 2 piring gorengan panas. Ludes dalam 7 menit!'],
            ['Debat Maps di Simpang Tiga', 'Candid & Aib', '1539635278303-d4002c07eae3', 'Kiri atau kanan nih bos?!', 'Hanif', 'Hari 2 • 11:20',
                'Momen legendaris pas sinyal hilang total. Raka dan Dimas adu argumen baca arah mata angin sementara yang lain sibuk ngemil keripik di belakang.'],
            ['Golden Hour Pantai Selatan', 'Pantai & Sunset', '1507525428034-b723cf961d3e', 'Langitnya kayak lukisan~', 'Nadia', 'Hari 3 • 17:40',
                'Duduk berjejer di pasir pantai nungguin matahari tenggelam. Nggak ada yang main HP, semuanya ngobrol santai soal rencana masa depan.'],
            ['Karaoke Dadakan di Mobil', 'Candid & Aib', '1527631746610-bca00a040d60', 'Suara pas-pasan, semangat 100%', 'Fajar', 'Hari 3 • 20:15',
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

    private function timeline(): void
    {
        $rows = [
            ['H-7 • GRUP CHAT', 'Dari Wacana Abadi Jadi Fix Berangkat!',
                'Setelah 4 bulan cuma kirim-kirim reels tempat wisata tanpa eksekusi, akhirnya Nadia todong transfer DP penginapan. Nggak ada yang bisa mundur lagi!'],
            ['HARI 1 • 03:30 PAGI', 'Drama Jemputan & Bagasi Penuh Sesak',
                'Muter jemput 8 orang di titik berbeda. Bima sukses masukin 8 tas ke bagasi dengan teknik Tetris tingkat dewa, sementara Dimas langsung tidur di menit ke-4.'],
            ['HARI 2 • SIANG BOLONG', 'Nyasar 15 KM Gara-Gara Jalan Tikus',
                'Ngikutin rute alternatif biar cepet, eh malah masuk jalan perkebunan sepi. Untung pemandangannya cakep banget jadi sekalian berhenti buat foto-foto!'],
            ['HARI 3 • MALAM TERAKHIR', 'Deep Talk & Bakar-Bakar Sampai Subuh',
                'Malam penutupan di teras penginapan. Ketawa ngebahas kejadian konyol selama 3 hari, evaluasi kas sama bendahara, dan janji bakal bikin trip jilid 2.'],
        ];
        foreach ($rows as $i => [$day, $title, $desc]) {
            TimelineEntry::create(['urutan' => $i + 1, 'day_label' => $day, 'title' => $title, 'description' => $desc]);
        }
    }

    private function stops(): void
    {
        $u = fn (string $id) => "https://images.unsplash.com/photo-{$id}?auto=format&fit=crop&w=600&q=80";
        $rows = [
            ['Titik Kumpul', 'Jakarta', -6.1754, 106.8272, 'Hari 1 • 03:30', 'Jemput 8 orang di 8 titik beda. Bima main Tetris di bagasi.', '1555899434-94d1368aa7af', true],
            ['Hutan Pinus Mangunan', 'Bantul, Yogyakarta', -7.9265, 110.4310, 'Hari 1 • 15:00', 'Ngopi sore di kursi lipat sambil main UNO sampai gelap.', '1476514525535-07fb3b4ae5f1', false],
            ['Nyasar Jalan Tikus', 'Perkebunan, Jawa Timur', -7.8700, 112.5200, 'Hari 2 • 11:20', "Rute 'motong 20 menit' versi Raka. Nyasar 15 km tapi view-nya juara.", '1539635278303-d4002c07eae3', false],
            ['Puncak Bromo', 'Probolinggo, Jawa Timur', -7.9425, 112.9530, 'Hari 3 • 05:15', 'Lautan awan jam 5 pagi. Dimas akhirnya melek tanpa disuruh.', '1464822759023-fed622ff2c3b', false],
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
            ['📸', 'Paparazzi Abadi', 1, '1.200+ jepretan dalam 4 hari. Kira-kira 900 di antaranya aib.'],
            ['🧭', 'Jalan Tikus Terbaik', 2, 'Janjinya motong 20 menit, kenyataannya nyasar 15 km. Tapi view-nya juara.'],
            ['💰', 'Menteri Keuangan Tergalak', 3, 'Satu-satunya orang yang minta struk parkir Rp2.000.'],
            ['😴', 'Raja Tidur Segala Medan', 4, 'Rekor: merem di menit ke-4 perjalanan. 50 foto tidur mangap terdokumentasi.'],
            ['🍜', 'Radar Kuliner Terakurat', 5, '12 warung dalam 3 hari, dan semuanya enak. Katanya kenyang, tapi ngabisin punya orang.'],
            ['🎤', 'Suara Fals, Semangat Juara', 6, 'Paling kencang di setiap reff, paling jauh dari nada aslinya.'],
            ['⏰', 'Alarm Paling Berisik', 7, 'Gedor pintu jam 3 pagi, tapi tetap jadi yang terakhir selesai dandan.'],
            ['🎒', 'Master Tetris Bagasi', 8, '8 koper, 3 kardus oleh-oleh, 1 galon. Semua muat. Fisika pun menyerah.'],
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
            'Itinerary final dari Tari',
            'Uang kas terkumpul (cek Nadia)',
            'Playlist mobil siap (Fajar)',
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
            ['Sate Rembiga', 'Mataram', -8.5650, 116.1080, 'Hari 2 • Siang', 'Misi kuliner utama Salsa. Pedasnya katanya level dendam.', '1529563021893-cc83c992d75d', false],
            ['Gili Trawangan', 'Lombok Utara', -8.3500, 116.0410, 'Hari 2–3', 'Sepedaan keliling pulau, snorkeling bareng penyu, nggak ada motor!', '1544551763-46a013bb70d5', false],
            ['Sembalun & Bukit Pergasingan', 'Kaki Rinjani, Lombok Timur', -8.3570, 116.5300, 'Hari 4 • Subuh', 'Opsi "kalau kuat". Dimas sudah dicatat sebagai yang paling mungkin menyerah.', '1464822759023-fed622ff2c3b', false],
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
            'kasir' => 'Nadia (galak)',
            'jumlah_orang' => 8,
            'kas_terkumpul' => 9906000,
            'pesan' => "Terima kasih sudah jalan bareng!\nBarang yang sudah dimakan tidak dapat dikembalikan.",
            // baris: "statistik-N" / "pengeluaran-N" (N mulai dari 1), atau "total" / "sisa"
            'anotasi' => [
                ['teks' => 'gara-gara Salsa nambah terus', 'sisi' => 'kiri', 'baris' => 'statistik-2'],
                ['teks' => 'Dimas: "cuma merem bentar"', 'sisi' => 'kanan', 'baris' => 'statistik-4'],
                ['teks' => 'yang ini jangan dibahas lagi', 'sisi' => 'kiri', 'baris' => 'pengeluaran-7'],
                ['teks' => 'Nadia bangga banget sama angka ini', 'sisi' => 'kanan', 'baris' => 'sisa'],
            ],
        ]);

        $statistik = [
            ['Jarak ditempuh', '1.027', 'km'],
            ['Mie rebus telur', '16', 'porsi'],
            ['Foto diambil', '1.284', 'file'],
            ['Jam tidur Dimas di mobil', '11', 'jam'],
            ['Nyasar', '3', 'kali'],
            ['Putar balik (Raka)', '7', 'kali'],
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
            ['Raka', 'Tim Kursi Depan Terbaik', 'Thanks Fajar & Dimas yang udah nemenin nyetir (walau Dimas lebih banyak tidurnya). Kapan kita gas lagi?', 'bg-sunset-400/25'],
            ['Nadia', 'Sisa Kas Aman Sentosa', 'Bangga sama kalian semua yang bayar patungan tepat waktu. Sisa kas Rp45.000 kita simpen buat dana awal trip berikutnya!', 'bg-white'],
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
