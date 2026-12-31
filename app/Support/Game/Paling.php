<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Siapa Paling: muncul pertanyaan "Siapa yang paling …?", semua diam-diam milih satu orang (boleh diri sendiri).
 * Yang pilihannya sama dengan suara terbanyak dapat +1, kalau semua kompak +2. Yang kepilih dapat gelar.
 * Pemain bisa nitip pertanyaan sendiri di lobi; titipan pasti didahulukan.
 *
 * Fase: pilih → buka (animasi hasil) → pilih …
 */
class Paling extends Ringan
{
    public const KUNCI = 'paling';

    public const WAKTU_PILIH = 25;

    public const RONDE = [6, 10, 15];

    public const RONDE_AWAL = 10;

    public const MAKS_HURUF = 90;

    /** Lanjutan dari "Siapa yang paling …?" */
    public const SOAL = [
        // janjian & kebiasaan
        'mungkin telat ke nikahannya sendiri', 'sering bilang "otw" padahal masih rebahan', 'lama kalau disuruh siap-siap', 'cepat tidur kalau lagi nongkrong', 'susah dibangunin pagi',
        'mungkin datang kepagian satu jam', 'sering lupa naruh HP, padahal lagi dipegang', 'sering ketinggalan barang', 'mungkin salah hari pas janjian', 'sering bilang "terserah" tapi nolak semua usulan',
        'lama mandinya', 'gampang ngantuk di perjalanan', 'mungkin batalin janji gara-gara hujan gerimis', 'rajin bikin daftar rencana tapi nggak dikerjain', 'mungkin masang sepuluh alarm dan tetap telat',
        // makan
        'cepat ngabisin makanan', 'kuat makan pedas', 'mungkin bilang "aku nggak laper" lalu ngambil punya orang', 'lama milih menu', 'sering ngajak jajan', 'nggak bisa hidup tanpa kopi', 'mungkin nangis gara-gara makanannya habis',
        'mungkin pesan makanan jam dua pagi', 'jago masak', 'mungkin gosongin mi instan', 'mungkin nambah nasi sampai tiga kali', 'sering bilang diet mulai besok', 'mungkin nyobain semua jajanan di pasar malam', 'ribet kalau pesan minuman', 'mungkin bawa bekal ke restoran',
        // chat & HP
        'lama balas chat', 'sering salah kirim chat', 'sering kirim stiker', 'mungkin voice note sampai lima menit', 'sering ngilang dari grup lalu muncul tiba-tiba', 'banyak foto selfie di galerinya', 'mungkin ketahuan stalking lalu nggak sengaja kepencet like',
        'sering baterai HP-nya tinggal 5%', 'mungkin bikin status galau jam satu malam', 'mungkin jadi seleb dadakan', 'betah scroll video sampai subuh', 'sering ngirim video lucu', 'mungkin lupa password semua akunnya', 'mungkin ketipu berita hoaks di grup keluarga', 'cerewet di grup tapi diam pas ketemu',
        // jalan-jalan
        'mungkin nyasar padahal sudah pakai peta', 'heboh kalau diajak liburan', 'banyak bawa barang pas pergi dua hari', 'mungkin ketinggalan kereta', 'semangat foto-foto di tempat wisata', 'mungkin tidur sepanjang perjalanan', 'cocok jadi pemandu wisata',
        'mungkin beli oleh-oleh lebih banyak dari bajunya', 'takut naik wahana ekstrem', 'mungkin ngajak pulang duluan', 'mungkin jadi teman ngobrol sopir sepanjang jalan', 'betah tinggal di desa tanpa sinyal', 'mungkin pindah ke luar negeri',
        // sifat
        'gampang ketawa', 'gampang nangis pas nonton film', 'jago nyimpen rahasia', 'susah nyimpen rahasia', 'sabar', 'gampang panik', 'gampang kaget', 'keras kepala kalau debat', 'jago ngeles', 'baik hati sama orang asing', 'gampang dibujuk',
        'susah minta maaf duluan', 'suka ikut campur tapi niatnya baik', 'bisa diandalkan pas darurat', 'jago menghibur teman yang sedih', 'jago bikin suasana jadi rame', 'kelihatan kalem padahal aslinya heboh', 'gampang akrab sama siapa aja', 'nggak bisa bohong', 'suka mikirin hal kecil sampai semalaman',
        // uang & kerja
        'mungkin kaya duluan', 'boros pas baru gajian', 'pelit sama diri sendiri tapi royal ke teman', 'mungkin beli barang diskon yang nggak dibutuhin', 'pantas jadi bendahara', 'pantas jadi ketua geng', 'mungkin buka usaha sendiri', 'rajin belajar',
        'mungkin belajar semalam sebelum ujian tapi nilainya bagus', 'cocok jadi guru', 'cocok jadi pembawa acara', 'mungkin ketiduran pas rapat', 'mungkin jadi bos yang galak', 'mungkin jadi bos yang kebaikan', 'mungkin jadi pejabat', 'mungkin nanya "tugasnya apa?" lima menit sebelum dikumpul',
        // ngayal
        'lama bertahan di pulau terpencil', 'cepat ketangkap kalau ada zombie', 'mungkin ngajak ngobrol hantu', 'mungkin lari duluan ninggalin teman pas ada hantu', 'cocok jadi pemeran utama sinetron', 'cocok jadi penjahat di film', 'mungkin menang lomba makan kerupuk', 'mungkin ikut ajang nyanyi lalu viral',
        'mungkin diculik alien terus dibalikin karena cerewet', 'mungkin punya kebun binatang di rumah', 'cocok jadi superhero tapi salah kostum', 'mungkin nyelametin kucing dari atas pohon', 'mungkin ketahuan ngomong sendiri', 'mungkin jadi mata-mata tapi langsung ketahuan',
        // lucu-lucuan
        'fals kalau nyanyi tapi pede', 'heboh kalau joget', 'garing leluconnya', 'jago meniru gaya orang', 'mungkin ketawa di momen yang salah', 'mungkin kesandung di depan orang banyak', 'mungkin dadah ke orang yang ternyata bukan dadah ke dia', 'mungkin salah masuk mobil orang', 'mungkin curang pas main game',
        'nggak terima kalau kalah main', 'heboh kalau menang', 'takut sama kecoa', 'mungkin ngomong pas tidur', 'mungkin pakai baju kebalik seharian tanpa sadar', 'jago cari alasan', 'mungkin ketiduran di game ini', 'mungkin milih dirinya sendiri di pertanyaan ini',
        // manis
        'pantas dikasih hadiah hari ini', 'dikangenin kalau nggak ikut kumpul', 'perhatian sama teman', 'bikin betah diajak ngobrol', 'cocok diajak bikin usaha bareng', 'pengin kamu ajak liburan bareng', 'banyak berubah jadi lebih baik tahun ini', 'jago ngasih nasihat, walaupun nggak dipakai sendiri', 'cocok dititipin rumah', 'mungkin tetap datang walaupun rumahnya paling jauh',
    ];

    /** Titip pertanyaan. Mengembalikan pesan kalau ditolak. */
    public static function titip(GameRoom $room, GamePemain $pemain, string $isi): ?string
    {
        $isi = trim((string) preg_replace('/\s+/u', ' ', $isi));
        $isi = trim((string) preg_replace('/^siapa\s+(yang\s+|yg\s+)?paling\s*/iu', '', $isi), " \t.…?");
        if (mb_strlen($isi) < 3) {
            return 'Tulis dulu pertanyaannya ya.';
        }

        return self::tambahTitipan($room, $pemain, Str::limit($isi, self::MAKS_HURUF, ''));
    }

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        [$titipan, $bawaan, $simpan] = self::ambil($room, count(self::SOAL));
        $soal = $titipan->map(fn ($q) => ['t' => $q['t'], 'titipan' => true])
            ->concat($bawaan->map(fn ($i) => ['t' => self::SOAL[$i], 'titipan' => false]))->shuffle();
        $this->mulaiDengan($room, $pemain, $soal->all(), [self::KUNCI => $simpan]);

        return null;
    }

    /** Ronde pertama lebih lama: sambil baca cara main. */
    public static function waktuPilih(GameRoom $room): float
    {
        return $room->ronde <= 1 ? self::WAKTU_PILIH + 20 : self::WAKTU_PILIH;
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void
    {
        if ($aksi === 'pilih' && $room->fase === 'pilih' && self::peserta($room)->contains('id', $target)) {
            $this->jawab($room, $pemain, $target);
        }
    }

    protected function buka(GameRoom $room): void
    {
        $suara = self::jawaban($room);
        $jumlah = array_count_values($suara);
        arsort($jumlah);
        $max = $jumlah ? max($jumlah) : 0;
        // Semua beda-beda (paling banyak cuma 1 suara) = nggak ada yang kepilih
        $terpilih = $max >= 2 ? array_keys($jumlah, $max, true) : [];
        $kompak = count($jumlah) === 1 && $max >= 3;
        $dapat = array_map(fn () => $kompak ? 2 : 1, array_filter($suara, fn ($target) => in_array($target, $terpilih, true)));
        $this->tutup($room, $dapat, [
            'suara' => $suara, 'diam' => array_values(array_diff(self::peserta($room)->pluck('id')->all(), array_keys($suara))), 'jumlah' => $jumlah, 'terpilih' => $terpilih,
            'sebab' => ! $suara ? 'kosong' : (! $terpilih ? 'pecah' : ($kompak ? 'kompak' : (count($terpilih) > 1 ? 'seri' : 'terbanyak'))),
        ], ['t' => self::soal($room)['t'] ?? '', 'terpilih' => $terpilih, 'suara' => $max]);
    }
}
