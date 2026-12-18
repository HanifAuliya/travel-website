<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Penyusup: catat kapan kata terakhir dipakai (biar yang lama nggak keluar didahulukan) + tambah banyak pasangan kata baru.
return new class extends Migration
{
    private const PENYUSUP = [
        'Makanan' => [
            ['Bubur Ayam', 'Nasi Uduk'], ['Gado-gado', 'Karedok'], ['Ketoprak', 'Lontong Sayur'], ['Siomay', 'Batagor'], ['Pempek', 'Tekwan'],
            ['Nasi Padang', 'Nasi Kapau'], ['Ayam Geprek', 'Ayam Goreng Tepung'], ['Mi Ayam Bakso', 'Kwetiau'], ['Pizza', 'Burger'], ['Sushi', 'Onigiri'],
            ['Kebab', 'Shawarma'], ['Dimsum', 'Bakpao'], ['Opor Ayam', 'Gulai Ayam'], ['Nasi Kuning', 'Nasi Liwet'], ['Telur Dadar', 'Telur Ceplok'],
            ['Tahu Bulat', 'Tahu Isi'], ['Cilok', 'Cimol'], ['Kerak Telor', 'Martabak Telur'], ['Klepon', 'Onde-onde'], ['Kue Lapis', 'Bolu'],
            ['Es Krim', 'Es Puter'], ['Coklat', 'Permen'], ['Keripik Singkong', 'Kerupuk'], ['Bakwan', 'Tempe Mendoan'], ['Spaghetti', 'Mi Goreng Jawa'],
            ['Kentang Goreng', 'Singkong Goreng'], ['Ramen', 'Udon'], ['Steak', 'Iga Bakar'], ['Ayam Bakar', 'Ikan Bakar'], ['Nasi Bakar', 'Nasi Timbel'],
        ],
        'Minuman' => [
            ['Es Cendol', 'Es Dawet'], ['Es Campur', 'Es Teler'], ['Boba', 'Thai Tea'], ['Jus Alpukat', 'Jus Mangga'], ['Susu Coklat', 'Susu Stroberi'],
            ['Kopi Hitam', 'Espresso'], ['Teh Botol', 'Teh Kotak'], ['Air Kelapa', 'Es Degan'], ['Wedang Jahe', 'Bandrek'], ['Soda', 'Minuman Berenergi'],
            ['Matcha Latte', 'Green Tea'], ['Yakult', 'Yoghurt'], ['Air Mineral', 'Air Soda'], ['Cappuccino', 'Latte'], ['Es Kopi Susu Gula Aren', 'Es Kopi Pandan'],
        ],
        'Tempat' => [
            ['Kebun Binatang', 'Taman Safari'], ['Waterpark', 'Kolam Renang'], ['Taman Kota', 'Alun-alun'], ['Kantor Pos', 'Bank'], ['Apotek', 'Klinik'],
            ['Salon', 'Barbershop'], ['Gym', 'Lapangan Futsal'], ['Hotel', 'Villa'], ['Museum', 'Galeri Seni'], ['Minimarket', 'Supermarket'],
            ['Warteg', 'Rumah Makan Padang'], ['Pom Bensin', 'Bengkel'], ['Sawah', 'Kebun'], ['Air Terjun', 'Sungai'], ['Pulau', 'Gua'],
            ['Kantor Polisi', 'Pos Satpam'], ['Pasar Malam', 'Bazar'], ['Laundry', 'Tempat Cuci Mobil'], ['Studio Musik', 'Tempat Karaoke'], ['Kuburan', 'Rumah Kosong'],
            ['Lapangan Basket', 'Lapangan Voli'], ['Kantin', 'Food Court'], ['Atap Rumah', 'Balkon'], ['Dapur', 'Ruang Makan'], ['Kamar Mandi', 'Toilet Umum'],
        ],
        'Benda' => [
            ['Kulkas', 'Freezer'], ['Televisi', 'Proyektor'], ['Laptop', 'Komputer'], ['Headset', 'Speaker'], ['Kacamata', 'Lensa Kontak'],
            ['Topi', 'Helm'], ['Dompet', 'Tas Pinggang'], ['Pensil', 'Pulpen'], ['Penghapus', 'Tipe-X'], ['Gunting', 'Pisau'],
            ['Sapu', 'Pel'], ['Ember', 'Gayung'], ['Sikat Gigi', 'Sisir'], ['Handuk', 'Selimut'], ['Kasur', 'Sofa'],
            ['Lemari', 'Rak Buku'], ['Kunci', 'Gembok'], ['Cermin', 'Kaca Jendela'], ['Panci', 'Wajan'], ['Rice Cooker', 'Kompor'],
            ['Powerbank', 'Charger'], ['Remote TV', 'Joystick'], ['Bola', 'Balon'], ['Layangan', 'Pesawat Kertas'], ['Boneka', 'Robot Mainan'],
            ['Kalender', 'Jam Dinding'], ['Lampu', 'Lentera'], ['Termos', 'Botol Minum'], ['Masker', 'Sapu Tangan'], ['Parfum', 'Deodoran'],
        ],
        'Pakaian' => [
            ['Kemeja', 'Kaos'], ['Jaket', 'Hoodie'], ['Celana Jeans', 'Celana Kain'], ['Sarung', 'Kain Batik'], ['Piyama', 'Daster'],
            ['Kaos Kaki', 'Sarung Tangan'], ['Dasi', 'Syal'], ['Kebaya', 'Gamis'], ['Jas', 'Blazer'], ['Seragam Sekolah', 'Seragam Kantor'],
        ],
        'Kendaraan' => [
            ['Mobil', 'Taksi'], ['Bus', 'Angkot'], ['Kereta', 'KRL'], ['Pesawat', 'Helikopter'], ['Kapal Laut', 'Perahu'],
            ['Becak', 'Bajaj'], ['Ojek Online', 'Ojek Pangkalan'], ['Truk', 'Pick Up'], ['Skuter', 'Sepeda Listrik'], ['Ambulans', 'Mobil Pemadam'],
        ],
        'Kegiatan' => [
            ['Begadang', 'Lembur'], ['Nyuci Baju', 'Nyetrika'], ['Ngepel', 'Nyapu'], ['Jogging', 'Jalan Pagi'], ['Bersepeda', 'Touring Motor'],
            ['Mancing', 'Berkebun'], ['Main Game', 'Nonton YouTube'], ['Arisan', 'Reuni'], ['Kondangan', 'Wisuda'], ['Ulang Tahun', 'Syukuran'],
            ['Ujian', 'Ulangan Harian'], ['Wawancara Kerja', 'Presentasi'], ['Antre', 'Nunggu Ojol'], ['Bukber', 'Sahur'], ['Takbiran', 'Malam Tahun Baru'],
            ['Live Streaming', 'Bikin Konten'], ['Yoga', 'Senam'], ['Pacaran', 'PDKT'], ['Diet', 'Puasa'], ['Piknik', 'Barbeque'],
        ],
        'Hewan' => [
            ['Anjing', 'Serigala'], ['Sapi', 'Kerbau'], ['Kuda', 'Zebra'], ['Singa', 'Macan'], ['Monyet', 'Gorila'],
            ['Buaya', 'Komodo'], ['Ular', 'Belut'], ['Kodok', 'Kura-kura'], ['Elang', 'Burung Hantu'], ['Nyamuk', 'Lalat'],
            ['Lebah', 'Tawon'], ['Kelinci', 'Hamster'], ['Gajah', 'Badak'], ['Ikan Mas', 'Ikan Lele'], ['Kepiting', 'Udang'],
            ['Paus', 'Hiu Paus'], ['Jerapah', 'Unta'], ['Panda', 'Beruang'], ['Pinguin', 'Burung Unta'], ['Cumi-cumi', 'Gurita'],
        ],
        'Profesi' => [
            ['Dokter', 'Perawat'], ['Guru', 'Dosen'], ['Polisi', 'Tentara'], ['Pilot', 'Pramugari'], ['Koki', 'Barista'],
            ['Petani', 'Nelayan'], ['Youtuber', 'Selebgram'], ['Penyanyi', 'Rapper'], ['Satpam', 'Tukang Parkir'], ['Kurir', 'Driver Ojol'],
            ['Programmer', 'Desainer'], ['Fotografer', 'Videografer'], ['Montir', 'Tukang Las'], ['Hakim', 'Pengacara'], ['Wartawan', 'Penyiar Radio'],
            ['Kasir', 'Pelayan Restoran'], ['Arsitek', 'Tukang Bangunan'], ['Dokter Gigi', 'Dokter Hewan'], ['Atlet', 'Pelatih'], ['Pemadam Kebakaran', 'Tim SAR'],
        ],
        'Buah & Sayur' => [
            ['Apel', 'Pir'], ['Jeruk', 'Lemon'], ['Semangka', 'Melon'], ['Mangga', 'Pepaya'], ['Durian', 'Nangka'],
            ['Rambutan', 'Kelengkeng'], ['Stroberi', 'Ceri'], ['Anggur', 'Kismis'], ['Pisang', 'Sukun'], ['Nanas', 'Salak'],
            ['Wortel', 'Lobak'], ['Bayam', 'Kangkung'], ['Kentang', 'Ubi'], ['Tomat', 'Cabai Merah'], ['Bawang Merah', 'Bawang Putih'],
            ['Jagung', 'Kacang Panjang'], ['Kol', 'Sawi'], ['Timun', 'Terong'], ['Alpukat', 'Kiwi'], ['Kelapa', 'Kurma'],
        ],
        'Hiburan' => [
            ['Drama Korea', 'Anime'], ['Film Horor', 'Film Komedi'], ['Sinetron', 'FTV'], ['Konser', 'Festival Musik'], ['Sirkus', 'Sulap'],
            ['Wayang', 'Ketoprak Panggung'], ['Podcast', 'Radio'], ['Komik', 'Novel'], ['TikTok', 'Instagram'], ['Netflix', 'Bioskop Online'],
            ['Catur', 'Monopoli'], ['Kartu Remi', 'Domino'], ['Petak Umpet', 'Ular Tangga'], ['Bianglala', 'Roller Coaster'], ['Teka-teki Silang', 'Sudoku'],
        ],
        'Olahraga' => [
            ['Basket', 'Voli'], ['Silat', 'Karate'], ['Tinju', 'Gulat'], ['Panahan', 'Menembak'], ['Golf', 'Biliar'],
            ['Lari Maraton', 'Lari Estafet'], ['Bowling', 'Sepak Takraw'], ['Panjat Tebing', 'Hiking'], ['Surfing', 'Selancar Angin'], ['Senam Lantai', 'Senam Aerobik'],
        ],
        'Alam & Cuaca' => [
            ['Hujan', 'Gerimis'], ['Petir', 'Kilat'], ['Pelangi', 'Matahari Terbenam'], ['Bulan', 'Bintang'], ['Salju', 'Hujan Es'],
            ['Banjir', 'Tsunami'], ['Gempa', 'Gunung Meletus'], ['Angin Topan', 'Angin Puting Beliung'], ['Kabut', 'Asap'], ['Laut', 'Samudra'],
        ],
        'Sekolah & Kantor' => [
            ['Upacara', 'Apel Pagi'], ['PR', 'Tugas Kelompok'], ['Rapor', 'Ijazah'], ['Kepala Sekolah', 'Wali Kelas'], ['Bos', 'Manajer'],
            ['Rapat', 'Briefing'], ['Gaji', 'THR'], ['Cuti', 'Libur Nasional'], ['Absen', 'Izin Sakit'], ['Papan Tulis', 'Proyektor Kelas'],
        ],
        'Teknologi' => [
            ['WhatsApp', 'Telegram'], ['Google', 'YouTube'], ['WiFi', 'Kuota Internet'], ['Email', 'SMS'], ['Selfie', 'Foto Grup'],
            ['Video Call', 'Telepon'], ['Password', 'PIN'], ['Flashdisk', 'Hard Disk'], ['Printer', 'Mesin Fotokopi'], ['Smartwatch', 'Earbuds'],
        ],
    ];

    public function up(): void
    {
        Schema::table('game_kata', function (Blueprint $table) {
            $table->timestamp('dipakai_at')->nullable()->after('aktif');
        });

        $ada = DB::table('game_kata')->where('jenis', 'penyusup')->get(['kata', 'kata_lain'])
            ->map(fn ($k) => mb_strtolower($k->kata . '|' . $k->kata_lain))->flip();
        $baris = [];
        foreach (self::PENYUSUP as $kategori => $pasangan) {
            foreach ($pasangan as [$a, $b]) {
                if (! isset($ada[mb_strtolower("$a|$b")]) && ! isset($ada[mb_strtolower("$b|$a")])) {
                    $baris[] = ['jenis' => 'penyusup', 'kategori' => $kategori, 'kata' => $a, 'kata_lain' => $b, 'aktif' => true, 'created_at' => now(), 'updated_at' => now()];
                }
            }
        }
        foreach (array_chunk($baris, 100) as $potong) {
            DB::table('game_kata')->insert($potong);
        }
    }

    public function down(): void
    {
        foreach (self::PENYUSUP as $pasangan) {
            foreach ($pasangan as [$a, $b]) {
                DB::table('game_kata')->where('jenis', 'penyusup')->where('kata', $a)->where('kata_lain', $b)->delete();
            }
        }
        Schema::table('game_kata', function (Blueprint $table) {
            $table->dropColumn('dipakai_at');
        });
    }
};
