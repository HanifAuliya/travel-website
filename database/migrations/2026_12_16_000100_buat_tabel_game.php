<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Menu Game buat dimainin pas kumpul: Penyusup, Malam di Desa, Tebak Gaya.
// Tiap orang buka web di HP sendiri; room pakai kode 4 huruf & karakter kita berdelapan (seperti Latihan SKD).
return new class extends Migration
{
    /** Pasangan kata Penyusup: mirip tapi beda (warga dapat satu, penyusup dapat satunya). */
    private const PENYUSUP = [
        'Makanan' => [['Bakso', 'Mie Ayam'], ['Nasi Goreng', 'Mie Goreng'], ['Sate', 'Satai Taichan'], ['Martabak Manis', 'Terang Bulan Mini'], ['Gorengan', 'Cireng'], ['Rendang', 'Semur'], ['Soto', 'Rawon'], ['Pecel Lele', 'Ayam Penyet'], ['Seblak', 'Mi Instan'], ['Es Teh', 'Es Jeruk'], ['Kopi Susu', 'Teh Tarik'], ['Donat', 'Roti Bakar']],
        'Tempat' => [['Pantai', 'Danau'], ['Gunung', 'Bukit'], ['Mal', 'Pasar'], ['Bioskop', 'Teater'], ['Stasiun', 'Terminal'], ['Bandara', 'Pelabuhan'], ['Kafe', 'Warung Kopi'], ['Perpustakaan', 'Toko Buku'], ['Rumah Sakit', 'Puskesmas'], ['Kos', 'Asrama'], ['Masjid', 'Musala'], ['Kampus', 'Sekolah']],
        'Benda' => [['Motor', 'Sepeda'], ['Gitar', 'Ukulele'], ['Payung', 'Jas Hujan'], ['Kipas Angin', 'AC'], ['Sendok', 'Garpu'], ['Bantal', 'Guling'], ['Sandal', 'Sepatu'], ['Tas Ransel', 'Koper'], ['HP', 'Tablet'], ['Kamera', 'Teropong'], ['Lilin', 'Senter'], ['Jam Tangan', 'Gelang']],
        'Kegiatan' => [['Nonton Film', 'Nonton Konser'], ['Naik Gunung', 'Camping'], ['Renang', 'Snorkeling'], ['Karaoke', 'Nonton Band'], ['Mudik', 'Liburan'], ['Belanja Online', 'Belanja di Pasar'], ['Futsal', 'Sepak Bola'], ['Badminton', 'Tenis Meja'], ['Masak', 'Bikin Kue'], ['Tidur Siang', 'Rebahan'], ['Foto Studio', 'Photobox'], ['Ngopi', 'Nongkrong']],
        'Hewan' => [['Kucing', 'Harimau'], ['Bebek', 'Angsa'], ['Kupu-kupu', 'Ngengat'], ['Kambing', 'Domba'], ['Lumba-lumba', 'Hiu'], ['Cicak', 'Tokek'], ['Ayam', 'Burung Merpati'], ['Semut', 'Rayap']],
    ];

    /** Kata Tebak Gaya: diperagakan tanpa bicara. */
    private const GAYA = [
        'Kegiatan' => ['Naik ojek', 'Main badminton', 'Selfie', 'Masak mi', 'Nyetir mobil', 'Cuci baju', 'Joget', 'Mancing', 'Lari pagi', 'Main gitar', 'Mandi', 'Sikat gigi', 'Nyapu', 'Ngepel', 'Belanja', 'Berenang', 'Main bola', 'Push up', 'Yoga', 'Makan bakso pedas', 'Nunggu angkot', 'Ketinggalan kereta', 'Main layangan', 'Manjat pohon', 'Ngantuk di kelas', 'Bangun kesiangan', 'Nyari sinyal', 'Foto bareng', 'Antre panjang', 'Mati lampu'],
        'Pekerjaan' => ['Dokter gigi', 'Polisi lalu lintas', 'Tukang parkir', 'Pilot', 'Koki', 'Guru', 'Fotografer', 'Tukang cukur', 'Satpam', 'Penyanyi', 'Kurir paket', 'Pelayan restoran', 'Penjahit', 'Petani', 'Pemadam kebakaran', 'Kasir', 'Astronot', 'Pesulap', 'Tukang bakso', 'Penari'],
        'Hewan' => ['Gajah', 'Monyet', 'Kanguru', 'Ular', 'Kepiting', 'Pinguin', 'Ayam bertelur', 'Kucing marah', 'Anjing menggonggong', 'Burung terbang', 'Ikan', 'Katak', 'Kelinci', 'Sapi', 'Kuda'],
        'Benda & Lainnya' => ['Payung', 'Kipas angin', 'Mesin cuci', 'Pintu otomatis', 'Lift', 'Jam weker', 'Kamera', 'Komputer hang', 'Gunting', 'Robot', 'Hantu', 'Zombie', 'Superhero terbang', 'Patung', 'Badai'],
    ];

    public function up(): void
    {
        Schema::create('game_room', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 4)->unique();
            $table->string('jenis', 20);              // penyusup | desa | gaya
            $table->string('status', 10)->default('lobi'); // lobi | main | selesai
            $table->string('fase', 20)->nullable();
            $table->unsignedInteger('ronde')->default(0);
            $table->json('data')->nullable();          // keadaan game (kata, urutan, giliran, hasil malam, dll.)
            $table->unsignedBigInteger('host_id')->nullable();
            $table->timestamp('fase_at')->nullable();
            $table->timestamps();
        });

        Schema::create('game_pemain', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('game_room')->cascadeOnDelete();
            $table->string('nama', 40);
            $table->string('karakter', 40);
            $table->string('sesi', 64)->nullable();
            $table->timestamp('terlihat_at')->nullable();
            $table->boolean('keluar')->default(false);
            $table->boolean('hidup')->default(true);
            $table->string('peran', 20)->nullable();   // rahasia: warga/penyusup, pengkhianat/peramal/penjaga
            $table->string('kata', 80)->nullable();    // kata rahasia Penyusup
            $table->unsignedTinyInteger('tim')->nullable(); // Tebak Gaya: 1 atau 2
            $table->integer('skor')->default(0);       // menang berapa kali di room ini
            $table->timestamps();
            $table->unique(['room_id', 'karakter']);
        });

        Schema::create('game_suara', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('game_room')->cascadeOnDelete();
            $table->unsignedInteger('ronde');
            $table->string('fase', 20);                // vote | bunuh | jaga | terawang
            $table->foreignId('pemain_id')->constrained('game_pemain')->cascadeOnDelete();
            $table->unsignedBigInteger('target_id')->nullable(); // null = lewati
            $table->timestamps();
            $table->unique(['room_id', 'ronde', 'fase', 'pemain_id']);
        });

        Schema::create('game_kata', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 20);               // penyusup | gaya
            $table->string('kategori', 40)->nullable();
            $table->string('kata', 80);
            $table->string('kata_lain', 80)->nullable(); // pasangan untuk Penyusup
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        $baris = [];
        foreach (self::PENYUSUP as $kategori => $pasangan) {
            foreach ($pasangan as [$a, $b]) {
                $baris[] = ['jenis' => 'penyusup', 'kategori' => $kategori, 'kata' => $a, 'kata_lain' => $b];
            }
        }
        foreach (self::GAYA as $kategori => $kata) {
            foreach ($kata as $k) {
                $baris[] = ['jenis' => 'gaya', 'kategori' => $kategori, 'kata' => $k, 'kata_lain' => null];
            }
        }
        DB::table('game_kata')->insert(array_map(fn ($b) => $b + ['aktif' => true, 'created_at' => now(), 'updated_at' => now()], $baris));
    }

    public function down(): void
    {
        Schema::dropIfExists('game_suara');
        Schema::dropIfExists('game_pemain');
        Schema::dropIfExists('game_kata');
        Schema::dropIfExists('game_room');
    }
};
