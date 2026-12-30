<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Penyusup: tambahan pasangan kata, gelombang ketiga. Format: 'kata/kata lain'.
return new class extends Migration
{
    private const PENYUSUP = [
        'Makanan' => ['Rujak Buah/Asinan', 'Lumpia/Risoles', 'Pastel/Kroket', 'Nasi Pecel/Nasi Rames', 'Sop Buntut/Sop Iga', 'Lontong/Ketupat', 'Sambal Terasi/Sambal Matah', 'Abon/Dendeng', 'Bakpia/Pia Susu', 'Lemper/Arem-arem', 'Pisang Goreng/Pisang Molen', 'Pukis/Kue Pancong', 'Serabi/Kue Cubit', 'Puding/Agar-agar', 'Popcorn/Jagung Bakar', 'Sosis/Nugget', 'Sereal/Oatmeal', 'Keju/Mentega', 'Selai Kacang/Meses', 'Kerupuk Udang/Emping', 'Nasi Tumpeng/Nasi Kotak', 'Bubur Kacang Hijau/Kolak', 'Soto Banjar/Coto Makassar', 'Ketupat Kandangan/Lontong Orari', 'Rawon/Brongkos', 'Kue Ulang Tahun/Cupcake', 'Kuaci/Kacang Kulit', 'Telur Asin/Telur Pindang'],
        'Minuman' => ['Es Kelapa Muda/Es Timun Serut', 'Sirup/Jus Kemasan', 'Teh Hijau/Teh Melati', 'Susu Kedelai/Susu Almond', 'Kopi Tubruk/Kopi Saring', 'Milkshake/Smoothie', 'Es Lilin/Es Mambo', 'Jamu/Kunyit Asam', 'Susu Jahe/STMJ', 'Air Galon/Air Rebusan'],
        'Tempat' => ['Lift/Eskalator', 'Halte/Peron', 'Jalan Tol/Jalan Layang', 'Trotoar/Zebra Cross', 'Parkiran/Garasi', 'Basement/Gudang', 'Rooftop/Teras', 'Ruang Tamu/Ruang Keluarga', 'Gang/Komplek', 'Kelurahan/Kecamatan', 'Aula/Lapangan Upacara', 'UKS/Klinik Kampus', 'Taman Bermain/Timezone', 'Kebun Teh/Kebun Raya', 'Candi/Keraton', 'Jembatan/Terowongan', 'Dermaga/Mercusuar', 'Hutan/Rawa', 'Gurun/Savana', 'Kota Tua/Desa Wisata', 'Angkringan/Kaki Lima', 'Toko Roti/Toko Kue', 'Toko Baju/Butik', 'Toko Bangunan/Toko Elektronik', 'Studio Foto/Percetakan', 'Kolam Ikan/Akuarium', 'Pengadilan/Penjara', 'Gereja/Katedral'],
        'Benda' => ['Setrika/Catokan', 'Mesin Cuci/Mesin Jahit', 'Blender/Mixer', 'Microwave/Oven', 'Dispenser/Teko Listrik', 'Piring/Mangkuk', 'Gelas/Cangkir', 'Sedotan/Tusuk Gigi', 'Tisu/Kapas', 'Sabun/Sampo', 'Pasta Gigi/Obat Kumur', 'Karpet/Tikar', 'Gorden/Taplak Meja', 'Paku/Sekrup', 'Palu/Obeng', 'Tangga/Kursi', 'Tali/Rantai', 'Lem/Selotip', 'Stapler/Klip Kertas', 'Penggaris/Meteran', 'Buku Tulis/Binder', 'Spidol/Krayon', 'Amplop/Kardus', 'Stempel/Materai', 'Uang Kertas/Uang Koin', 'Kartu ATM/KTP', 'Cincin/Kalung', 'Anting/Bros', 'Ikat Rambut/Bando', 'Lipstik/Lip Balm', 'Bedak/Sunscreen', 'Kipas Tangan/Payung Lipat', 'Drum/Gendang', 'Piano/Keyboard', 'Suling/Harmonika', 'Biola/Selo', 'Trofi/Medali', 'Bendera/Spanduk', 'Celengan/Brankas', 'Korek Api/Pemantik'],
        'Pakaian' => ['Rok/Celana Kulot', 'Topi/Kupluk', 'Peci/Blangkon', 'Rompi/Cardigan', 'Kaos Oblong/Kaos Kutang', 'Sepatu Boots/Sepatu Futsal', 'Sandal Jepit/Selop', 'Jas Hujan/Jaket Parasut', 'Jilbab/Selendang', 'Baju Renang/Baju Olahraga', 'Ikat Pinggang/Suspender', 'Kostum Badut/Kostum Superhero'],
        'Kendaraan' => ['Kereta Gantung/Bianglala', 'Kapal Feri/Kapal Pesiar', 'Kapal Selam/Speedboat', 'Motor Matic/Motor Bebek', 'Motor Trail/Motor Gede', 'Mobil Sport/Mobil Balap', 'Jeep/Mobil Pick Up', 'Traktor/Ekskavator', 'Roket/Satelit', 'Balon Udara/Paralayang', 'Delman/Pedati', 'Skateboard/Sepatu Roda', 'MRT/LRT', 'Travel/Bus Pariwisata'],
        'Kegiatan' => ['Potong Rambut/Cat Rambut', 'Facial/Pijat', 'Cuci Piring/Cuci Motor', 'Ngecat Tembok/Pasang Wallpaper', 'Pindahan Rumah/Beres-beres Kamar', 'Buka Kado/Buka Paket', 'Nangis/Ketawa', 'Bersin/Batuk', 'Kesemutan/Kram', 'Kentut/Sendawa', 'Mimpi Buruk/Ketindihan', 'Kejebak Macet/Ketinggalan Bus', 'Kehabisan Bensin/Ban Bocor', 'Lupa Password/Lupa Nama Orang', 'Dikejar Anjing/Dikejar Deadline', 'Donor Darah/Suntik Vaksin', 'Operasi/Rawat Inap', 'Khitanan/Akikah', 'Lamaran/Akad Nikah', 'Bulan Madu/Liburan Keluarga', 'Ronda Malam/Kerja Bakti', 'Lomba 17 Agustus/Karnaval', 'Panjat Pinang/Balap Karung', 'Tarik Tambang/Lompat Tali', 'Main Kelereng/Main Gasing', 'Main Congklak/Main Bekel', 'Gosip/Curhat', 'Nawar Harga/Cari Diskon', 'Nabung/Investasi', 'Utang/Cicilan', 'Baca Buku/Dengar Podcast', 'Bangun Kesiangan/Datang Telat', 'Mogok Kerja/Demo', 'Resign/Pensiun', 'Magang/Kerja Paruh Waktu', 'Dinas Luar/Study Tour'],
        'Hewan' => ['Cacing/Lintah', 'Laba-laba/Kalajengking', 'Kecoa/Jangkrik', 'Belalang/Capung', 'Kelabang/Ulat', 'Kunang-kunang/Kepik', 'Landak/Trenggiling', 'Tupai/Musang', 'Tikus/Marmut', 'Kelelawar/Burung Walet', 'Beo/Kakatua', 'Merak/Kalkun', 'Rusa/Kijang', 'Banteng/Bison', 'Kuda Nil/Badak Air', 'Rubah/Rakun', 'Koala/Kukang', 'Kanguru/Walabi', 'Cheetah/Macan Tutul', 'Anjing Laut/Singa Laut', 'Ubur-ubur/Bintang Laut', 'Kerang/Siput', 'Lobster/Udang Karang', 'Ikan Cupang/Ikan Koi', 'Ikan Pari/Ikan Buntal', 'Bekantan/Orangutan', 'Biawak/Iguana', 'Kumbang/Lebah Madu'],
        'Profesi' => ['Presiden/Raja', 'Gubernur/Wali Kota', 'Menteri/Anggota DPR', 'Bidan/Dokter Kandungan', 'Apoteker/Ahli Gizi', 'Psikolog/Konselor', 'Akuntan/Teller Bank', 'Sekretaris/Resepsionis', 'HRD/Personalia', 'Masinis/Sopir Bus', 'Nahkoda/Pelaut', 'Astronot/Ilmuwan', 'Detektif/Agen Rahasia', 'Badut/Pesulap', 'Sutradara/Produser Film', 'Aktor/Stuntman', 'Komika/Pembawa Acara', 'Dalang/Pendongeng', 'Penulis Novel/Penyair', 'Pelukis/Pemahat', 'Penari/Koreografer', 'DJ/Drummer', 'Penjahit/Perancang Busana', 'Tukang Cukur/Penata Rias', 'Tukang Ledeng/Tukang Listrik', 'Tukang Kebun/Petugas Kebersihan', 'Peternak/Penggembala', 'Pawang Hujan/Dukun', 'Ustaz/Guru Ngaji', 'Wasit/Hakim Garis', 'Model/Influencer', 'Pemandu Wisata/Agen Travel'],
        'Buah & Sayur' => ['Jambu Air/Jambu Biji', 'Manggis/Duku', 'Sirsak/Srikaya', 'Belimbing/Buah Naga', 'Markisa/Delima', 'Matoa/Leci', 'Blewah/Timun Suri', 'Brokoli/Kembang Kol', 'Labu Siam/Labu Kuning', 'Tauge/Buncis', 'Daun Singkong/Daun Pepaya', 'Pare/Oyong', 'Jahe/Lengkuas', 'Kunyit/Kencur', 'Seledri/Daun Bawang', 'Jamur/Tahu', 'Petai/Jengkol', 'Singkong/Talas'],
        'Hiburan' => ['Stand Up Comedy/Lawak', 'Dangdut/Campursari', 'Pop/Jazz', 'Rock/Metal', 'Kpop/Jpop', 'Kuis TV/Ajang Pencarian Bakat', 'Rumah Hantu/Komidi Putar', 'Film Kartun/Film Superhero', 'Film Perang/Film Laga', 'Film Romantis/Film Sedih', 'Puzzle/Lego', 'Uno/Truf', 'Mobile Legends/PUBG', 'Minecraft/Roblox', 'PlayStation/Nintendo', 'Dongeng/Legenda', 'Pantun/Puisi', 'Tari Saman/Tari Kecak', 'Angklung/Gamelan', 'Kembang Api/Petasan', 'Meme/Stiker WhatsApp', 'Museum Lilin/Pameran Lukisan'],
        'Olahraga' => ['Tenis/Squash', 'Lompat Jauh/Lompat Tinggi', 'Tolak Peluru/Lempar Lembing', 'Angkat Besi/Binaraga', 'Arung Jeram/Dayung', 'Diving/Freediving', 'Balap Motor/Balap Mobil', 'Balap Sepeda/BMX', 'Taekwondo/Judo', 'Anggar/Kendo', 'Ice Skating/Ski', 'Bisbol/Kriket', 'Rugby/American Football', 'Hoki/Polo Air', 'Berkuda/Rodeo', 'Senam Zumba/Pilates', 'Plank/Sit Up', 'Dart/Ketapel'],
        'Alam & Cuaca' => ['Matahari/Bulan Purnama', 'Gerhana Matahari/Gerhana Bulan', 'Komet/Meteor', 'Planet Mars/Planet Saturnus', 'Awan/Kabut Pagi', 'Embun/Es Batu', 'Ombak/Arus Sungai', 'Pasir/Kerikil', 'Tanah Liat/Lumpur', 'Batu Bara/Emas', 'Berlian/Mutiara', 'Musim Hujan/Musim Kemarau', 'Musim Semi/Musim Gugur', 'Longsor/Kebakaran Hutan', 'Terumbu Karang/Rumput Laut', 'Pohon Beringin/Pohon Kelapa', 'Mawar/Melati', 'Anggrek/Bunga Matahari', 'Kaktus/Lidah Buaya', 'Bambu/Rotan'],
        'Sekolah & Kantor' => ['Ospek/MOS', 'Skripsi/Laporan Magang', 'Beasiswa/Uang Saku', 'Remedial/Les Tambahan', 'Contekan/Bocoran Soal', 'Ketua Kelas/Ketua OSIS', 'Pramuka/PMR', 'Ujian SIM/Tes CPNS', 'Lembar Jawaban/Kertas Soal', 'Matematika/Fisika', 'Biologi/Kimia', 'Sejarah/Geografi', 'Bahasa Inggris/Bahasa Arab', 'Kartu Pelajar/Kartu Perpustakaan', 'Jam Istirahat/Jam Pulang', 'Surat Lamaran/CV', 'Slip Gaji/Kuitansi', 'Lembur/Shift Malam', 'Promosi Jabatan/Mutasi', 'Outing Kantor/Family Gathering', 'Seragam Batik/Seragam Korpri', 'Rapat Zoom/Webinar', 'Anak Baru/Anak Magang', 'Arsip/Agenda Surat'],
        'Teknologi' => ['Keyboard/Mouse', 'Monitor/Layar Proyektor', 'Android/iPhone', 'Bluetooth/NFC', 'Aplikasi/Website', 'Virus Komputer/Hacker', 'ChatGPT/Google Assistant', 'Google Maps/Waze', 'Gojek/Grab', 'Shopee/Tokopedia', 'GoPay/OVO', 'QRIS/Transfer Bank', 'Drone/Mobil Remote', 'CCTV/Webcam', 'Robot/Mesin Otomatis', 'Kode QR/Barcode', 'Screenshot/Screen Record', 'Spam/Hoaks', 'Stiker/Emoji', 'Zoom/Google Meet', 'Excel/Word', 'PowerPoint/Canva', 'Baterai/Panel Surya', 'Mode Pesawat/Mode Hening'],
        'Tokoh & Makhluk' => ['Kuntilanak/Sundel Bolong', 'Pocong/Mumi', 'Tuyul/Babi Ngepet', 'Genderuwo/Buto Ijo', 'Vampir/Drakula', 'Zombie/Tengkorak Hidup', 'Naga/Dinosaurus', 'Unicorn/Pegasus', 'Putri Duyung/Peri', 'Alien/Monster', 'Penyihir/Peramal', 'Bajak Laut/Perompak', 'Ninja/Samurai', 'Ksatria/Prajurit', 'Malin Kundang/Sangkuriang', 'Bawang Putih/Cinderella', 'Kancil/Kelinci Cerdik', 'Batman/Superman', 'Spiderman/Iron Man', 'Doraemon/Shinchan', 'Naruto/Luffy', 'Upin Ipin/Bobo Boy', 'Tom and Jerry/Spongebob', 'Mickey Mouse/Donal Bebek'],
        'Orang & Keluarga' => ['Kakek/Nenek', 'Paman/Tante', 'Kakak/Adik', 'Sepupu/Keponakan', 'Mertua/Ipar', 'Anak Kembar/Anak Tunggal', 'Bayi/Balita', 'Remaja/Mahasiswa', 'Mantan/Gebetan', 'Sahabat/Teman Kantor', 'Tetangga/Pak RT', 'Teman Sebangku/Teman Sekamar', 'Pengantin/Saksi Nikah', 'Jomblo/Duda', 'Musuh/Saingan', 'Ibu Kos/Anak Kos'],
        'Perasaan & Sifat' => ['Rindu/Galau', 'Marah/Kesal', 'Takut/Gugup', 'Malu/Minder', 'Bahagia/Bangga', 'Cemburu/Iri', 'Bosan/Malas', 'Kaget/Bingung', 'Pelit/Hemat', 'Sombong/Percaya Diri', 'Cerewet/Kepo', 'Pelupa/Ceroboh', 'Lapar/Haus', 'Ngantuk/Capek', 'Jatuh Cinta/Patah Hati', 'Pusing/Mual'],
    ];

    public function up(): void
    {
        $kunci = fn ($a, $b) => collect([mb_strtolower($a), mb_strtolower($b)])->sort()->implode('|');
        $ada = DB::table('game_kata')->where('jenis', 'penyusup')->get(['kata', 'kata_lain'])->mapWithKeys(fn ($k) => [$kunci($k->kata, (string) $k->kata_lain) => true])->all();
        $baris = [];
        foreach (self::PENYUSUP as $kategori => $daftar) {
            foreach ($daftar as $pasangan) {
                [$a, $b] = explode('/', $pasangan);
                if (! isset($ada[$kunci($a, $b)])) {
                    $ada[$kunci($a, $b)] = true;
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
        foreach (self::PENYUSUP as $daftar) {
            foreach ($daftar as $pasangan) {
                [$a, $b] = explode('/', $pasangan);
                DB::table('game_kata')->where('jenis', 'penyusup')->where('kata', $a)->where('kata_lain', $b)->delete();
            }
        }
    }
};
