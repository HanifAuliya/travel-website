<?php

namespace App\Models;

use App\Support\Game\Aturan;
use App\Support\Game\Dapur;
use App\Support\Game\Desa;
use App\Support\Game\Gaya;
use App\Support\Game\Habisin;
use App\Support\Game\Juragan;
use App\Support\Game\Kapal;
use App\Support\Game\Angka;
use App\Support\Game\Bos;
use App\Support\Game\Galon;
use App\Support\Game\Gugur;
use App\Support\Game\Kurir;
use App\Support\Game\Kursi;
use App\Support\Game\Wabah;
use App\Support\Game\Minoritas;
use App\Support\Game\Nyaru;
use App\Support\Game\Rantai;
use App\Support\Game\Runtuh;
use App\Support\Game\Bola;
use App\Support\Game\Genset;
use App\Support\Game\Harga;
use App\Support\Game\Paling;
use App\Support\Game\Pesta;
use App\Support\Game\Stop;
use App\Support\Game\Pulau;
use App\Support\Game\Senter;
use App\Support\Game\Troli;
use App\Support\Game\Umpet;
use App\Support\Game\Sandi;
use App\Support\Game\Telepon;
use App\Support\Game\UlarTangga;
use App\Support\Game\Penyusup;
use App\Support\Game\Pindahan;
use App\Support\Game\TruthDare;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Room game kumpul-kumpul (Penyusup, Malam di Desa, Tebak Gaya, Truth or Dare, Habisin!). Tiap orang buka web di HP sendiri:
 * HP buat lihat peran / kata rahasia & voting, keseruannya ngobrol langsung.
 * Perubahan fase selalu lewat kunci() supaya dua HP nggak memajukan game bersamaan.
 */
class GameRoom extends Model
{
    protected $table = 'game_room';

    protected $guarded = [];

    protected $casts = ['data' => 'array', 'fase_at' => 'datetime', 'online' => 'boolean'];

    public const MAKS_PEMAIN = 8;

    /**
     * Keterangan buat menu Game, biar langsung kebayang ini game apa:
     * jenis => [mirip game apa, kategori, lama main, cara main singkat (3 langkah)]
     */
    public const KENALAN = [
        'penyusup' => ['Undercover / Spyfall', 'Tebak kata', '10–15 menit', [
            'Semua dapat kata rahasia yang sama, kecuali satu penyusup yang dapat kata mirip tapi beda.',
            'Gantian jelasin katamu tanpa nyebut langsung (bisa ngomong langsung atau diketik kalau online).',
            'Voting siapa penyusupnya. Ketahuan → warga menang; bertahan sampai tinggal 2 orang → penyusup menang.',
        ]],
        'desa' => ['Werewolf / Mafia', 'Peran rahasia', '15–25 menit', [
            'Tiap orang dapat peran rahasia: Pengkhianat, Peramal, Penjaga, atau Warga.',
            'Malam: pengkhianat ngincar korban, peramal nerawang, penjaga melindungi, semua diam-diam lewat HP.',
            'Siang: debat dan voting siapa yang diusir. Pengkhianat habis → warga menang.',
        ]],
        'gaya' => ['Charades / tebak gaya', 'Akting', '10 menit', [
            'Dibagi dua tim, gantian satu orang memperagakan.',
            'Katanya cuma muncul di HP yang memperagakan, dan nggak boleh ngomong!',
            '60 detik per giliran, timnya nebak sebanyak mungkin. Skor tim terbanyak menang.',
        ]],
        'truthdare' => ['Truth or Dare klasik', 'Ngobrol & tantangan', 'bebas', [
            'Botol diputar, yang kena pilih Truth (jawab jujur) atau Dare (lakukan tantangan).',
            'Pertanyaan atau tantangannya muncul di semua HP, yang lain jadi saksi: sah atau nggak.',
            'Tiap orang kebagian 3 putaran, yang paling banyak sah menang.',
        ]],
        'habisin' => ['UNO', 'Game kartu', '10–20 menit', [
            'Tiap orang pegang 7 kartu, kartunya cuma kelihatan di HP sendiri.',
            'Buang kartu yang warna atau angkanya sama. Pakai +2, +4, Lompat, Balik, dan Bebas buat ngerjain temen.',
            'Sisa satu kartu wajib teriak "Sisa satu!". Yang pertama habis kartunya menang.',
        ]],
        'ulartangga' => ['Ular Tangga klasik', 'Papan & dadu', '10–15 menit', [
            'Semua bidak mulai di kotak 1. Gantian pencet dadu, bidak jalan sendiri kotak demi kotak.',
            'Berhenti di kaki tangga → naik. Berhenti di kepala ular → meluncur turun sampai ekornya. Dapat 6 → lempar lagi!',
            'Harus pas di kotak 100, kelebihan mantul mundur. Yang pertama sampai 100 menang.',
        ]],
        'kapal' => ['Among Us / social deduction', 'Peran rahasia & jalan-jalan', '10–15 menit', [
            'Semua jadi awak kapal pinisi, tapi 1–2 orang diam-diam jadi Penyusup. Jalan keliling kapal dan kerjain tugas mini di tiap ruangan.',
            'Penyusup nyingkirin awak diam-diam, kabur lewat lorong rahasia, dan bikin sabotase (lentera padam, kapal bocor).',
            'Nemu awak tumbang? Lapor → rapat, diskusi di chat, lalu voting siapa yang dibuang ke laut. Yang tumbang jadi hantu penonton. Tugas beres / penyusup habis → awak menang.',
        ]],
        'angka' => ['Keynesian beauty contest', 'Teori game & adu pikiran', '10–20 menit', [
            'Tiap ronde semua diam-diam pilih angka 0–100 dalam 60 detik. Angkanya dibuka barengan.',
            'Target = rata-rata semua angka × 0,8. Yang paling dekat target selamat, sisanya −1. Sampai −10 tersingkir.',
            'Tiap ada yang tersingkir muncul aturan baru: angka kembar nggak sah, tepat sasaran bikin yang kalah −2, dan pas tinggal berdua: 0 dikalahkan 100.',
        ]],
        'wabah' => ['Kejar-kejaran, yang kena ikut ngejar', '3D, lari & sembunyi', '±3 menit sekali main', [
            'Satu orang pilek dan mengejar yang sehat. Kena bersinnya = ikut pilek dan ikut ngejar!',
            'Yang sehat bisa ngebut, sembunyi di balik lemari, dan ambil masker yang menahan satu bersin.',
            'Sehat terakhir menang. Kalau semua ketularan, si pilek pertama yang menang.',
        ]],
        'kurir' => ['R.E.P.O. / horor kerja sama', '3D, seram tapi kocak', '±20–30 menit', [
            'Satu tim masuk bangunan angker malam-malam. Pegang barang antik, bawa pelan-pelan ke lingkaran setor. Kebentur = nilainya turun, jatuh keras = hancur!',
            'Barang berat butuh dua orang. Pakai gerobak biar aman, dan jangan berisik: ada hantu yang nguping, ada yang cuma gerak pas nggak dilihat. Teman yang lagi mengecil bisa digendong, bahkan dilempar!',
            'Target tercapai? Pencet tombol setor, lalu semua lari ke mobil. Uangnya buat belanja perlengkapan sebelum malam berikutnya. Tiga malam beres = tim menang.',
        ]],
        'kursi' => ['Kursi goyang, tapi kursinya beroda', '3D, adu cepat & jahil', '±3 menit', [
            'Semua muter mengelilingi kursi. Begitu lampu merah nyala, rebutan duduk! Lampu kuning cuma tipuan.',
            'Kursinya beroda: tendang menjauh sebelum temanmu sempat duduk.',
            'Kursi selalu kurang satu. Yang nggak kebagian gugur, sampai sisa satu juara.',
        ]],
        'gugur' => ['Lima babak, yang kalah langsung gugur', '3D, seru buat ramai-ramai', '±5 menit', [
            'Lari pas kucing raksasa tidur & diam pas dia melek, nyeberang jembatan biskuit rapuh, cari lantai warna yang benar, kabur dari lantai runtuh, lalu dorong-dorongan di final.',
            'Kalah di satu babak = gugur dan jadi penonton di tribun. Masih bisa sorak buat ngeramein!',
            'Terus sampai sisa satu juara. Kalau tinggal berdua, langsung final.',
        ]],
        'galon' => ['Rebut bendera, tapi benderanya galon', '3D, tim lawan tim', '±5 menit', [
            'Dua tim, masing-masing punya 3 galon. Curi galon lawan dan bawa pulang ke rakmu. Yang lagi dibawa nggak bisa ditangkap, tapi bisa direbut!',
            'Bawa galon jalannya lambat dan oleng, jadi harus dikawal teman.',
            'Ketangkap di wilayah lawan tanpa bawa galon = dikurung sampai dibebasin timmu. Galon lawan habis = menang; kalau waktunya habis, galon terbanyak yang menang.',
        ]],
        'bos' => ['Lampu merah lampu hijau di kantor', '3D, adu nyali & refleks', '±4 menit sekali main', [
            'Tahan tombol buat santai: main HP, ngemil, atau tidur. Makin nekat & makin lama, poinnya makin besar. Lepas tombol = pura-pura kerja, poinnya aman.',
            'Bos sesekali menoleh, kadang cuma pura-pura. Masih santai pas dia lihat? Kena marah di depan semua orang dan poinnya hangus!',
            'Bosnya bisa salah satu pemain (gantian) atau komputer. Poin santai terbanyak menang, kecuali bosnya berhasil nangkep cukup banyak.',
        ]],
        'pindahan' => ['Gotong barang bareng, tim lawan tim', '3D, kompak-kompakan', '±7 menit', [
            'Dua tim, dua rumah kembar bertingkat. Gotong sofa, kulkas, sampai piano ke truk masing-masing.',
            'Satu barang diangkat minimal 2 orang dan harus jalan searah. Dorong beda arah di dua ujung buat muter, saling tarik bikin jatuh!',
            'Kebentur pintu atau jatuh di tangga bikin barangnya lecet dan nilainya turun. Skor terbanyak menang.',
        ]],
        'dapur' => ['Masak bareng, tim lawan tim', '3D, kerja sama & panik', '±5 menit', [
            'Dibagi dua tim, dapurnya bersebelahan. Pesanannya sama: ambil bahan, potong, masak, taruh di piring, lalu antar ke jendela.',
            'Matang harus cepat diangkat, kelamaan jadi gosong! Piring yang balik kotor harus dicuci dulu.',
            'Boleh nyelonong ke dapur sebelah buat nyolong bahan atau naruh kulit pisang. Setelah 5 menit, skor terbanyak menang.',
        ]],
        'bola' => ['Hamsterball', '3D, balap rintangan lawan waktu', '±2–12 menit, tergantung mode', [
            'Kamu ada di dalam bola kaca. Gelindingkan sampai finis sebelum waktunya habis: masuk corong, disedot pipa ke atas, nempel di jalan magnet, meluncur, dan ditembak meriam.',
            'Bolanya berbobot: makin ngebut makin susah direm. Jatuh dari ketinggian bikin bolanya pecah, terus kamu muncul lagi di titik simpan.',
            'Mode utamanya Petualangan: 8 level yang makin susah. Ada juga Lawan Waktu, Balapan, dan Arena Seruduk. Host yang pilih.',
        ]],
        'pulau' => ['Terakhir bertahan di pulau', '3D, tembak-tembakan senjata mainan', '±5 menit sekali main', [
            'Terjun pakai payung, lalu cari senjata mainan di rumah, warung, dan dermaga. Ada senapan jagung sampai pelontar semangka.',
            'Air lautnya pasang terus. Pantai tenggelam duluan, jadi semua terdesak naik ke bukit mercusuar.',
            'Yang terakhir bertahan menang. Kalau gugur kamu jadi burung camar dan bisa ngejatuhin satu kado buat siapa aja.',
        ]],
        'genset' => ['Benerin genset, terus kabur', '3D, satu pemburu lawan semua', '±8 menit sekali main', [
            'Pasar malam terbengkalai, listriknya mati. Satu orang jadi Si Ijuk yang memburu, yang lain benerin genset biar gerbangnya bisa dibuka.',
            'Kena pukul dua kali tumbang, lalu digotong ke kurungan. Teman masih bisa nyelametin, asal belum telat.',
            'Robohkan papan, lompati jendela, atau ngumpet di loker biar lolos dari kejaran. Pemburunya gantian tiap main.',
        ]],
        'senter' => ['Kejar-kejaran sama hantu', '3D, satu hantu lawan semua', '±3 menit sekali main', [
            'Satu orang jadi hantu yang nggak kelihatan. Yang lain cuma punya senter, dan baterainya terbatas.',
            'Hantu baru kelihatan kalau kena cahaya. Sorot terus sampai nyawanya habis, atau bertahan sampai pagi.',
            'Hantu menang kalau semua orang pingsan. Teman yang pingsan bisa dibangunkan. Hantunya gantian tiap main.',
        ]],
        'runtuh' => ['Bertahan di lantai yang rontok', '3D, loncat & saling dorong', '±2 menit sekali main', [
            'Petak yang kamu injak bergetar lalu rontok. Terus bergerak, karena diam di tempat berarti jatuh.',
            'Jatuh belum tentu kalah: masih ada lapis di bawahnya. Loncat, loncat dua kali, atau pakai pegas buat balik ke atas.',
            'Dorong teman yang lagi di pinggir lubang. Yang terakhir bertahan menang.',
        ]],
        'troli' => ['Balapan gokart penuh jebakan', '3D, balapan & saling ngerjain', '±4 menit sekali main', [
            'Balapan naik troli belanja 4 putaran di supermarket, pasar, atau parkiran malam. Belok sambil ngepot buat ngumpulin tenaga ngebut.',
            'Tabrak kardus kejutan buat dapat barang: kulit pisang, sabun, balon air, soda, atau payung pelindung. Yang ketinggalan dapat barang lebih bagus.',
            'Yang pertama finis menang. Begitu ada yang finis, sisanya punya 45 detik buat nyusul.',
        ]],
        'rantai' => ['Panjat menara dirantai', '3D, satu tim & gampang bikin ribut', '±10 menit sekali main', [
            'Semua orang dirantai kakinya jadi satu barisan dan harus manjat menara sampai puncak. Lompatnya janjian dulu, soalnya rantainya cuma 3,6 meter.',
            'Ada yang kepeleset? Yang masih berdiri langsung Tahan biar nggak ikut ketarik. Yang gelantungan bisa manjat rantai buat naik lagi.',
            'Tiap pojok menara ada titik simpan. Semua jatuh? Balik bareng dari situ. Semua sampai puncak sebelum 14 menit? Satu tim menang!',
        ]],
        'nyaru' => ['Meccha Chameleon', '3D, lukis badan & sembunyi', '±6 menit sekali main', [
            'Badanmu putih polos. Dalam 110 detik cari tempat, nempel di dinding atau berpose, lalu cat badanmu semirip mungkin sama sekitarnya. Warnanya bisa disedot langsung dari dinding.',
            'Pencari keliling bawa pistol air. Curiga? Semprot! Yang kena catnya luntur dan ketahuan. Airnya terbatas, jadi jangan asal semprot.',
            'Tiap 40 detik muncul tetesan cat di dekat yang sembunyi. Bertahan 4 menit? Yang selamat menang. Semua ketemu? Pencari menang. Di akhir, semua lukisan dipamerkan.',
        ]],
        'umpet' => ['Petak umpet & prop hunt', '3D, sembunyi & cari', '±6 menit sekali main', [
            'Host milih petanya. Pencari tutup mata 45 detik. Yang lain jalan-jalan di ruangan 3D dan menyamar jadi barang: kursi, galon, printer, sampai kucing.',
            'Pencari keliling, dekati barang yang mencurigakan, lalu pencet Tangkap. Salah tebak? Tunggu 10 detik dulu baru bisa nangkep lagi.',
            'Tiap 30 detik daerah tempat orang sembunyi disorot cahaya. Ada yang bertahan sampai waktu habis? Yang selamat menang. Semua ketemu? Pencari menang. Main lagi, pencarinya gantian.',
        ]],
        'pesta' => ['Tempat nongkrong 3D', 'Santai, bukan lomba', 'bebas, sepuasnya', [
            'Jalan-jalan di tepi danau: naik biang lala dan kapal bebek, berenang, main piano, atau duduk di api unggun.',
            'Tulis harapanmu di papan, nyalain lilin, lepas lampion, dan luncurin kembang api sendiri.',
            'Jam 12 malam WITA (host bisa ganti jamnya) hitungannya habis: pesta kembang api, tulisan 2027, dan MANGGATAR di langit!',
        ]],
        'stop' => ['Tantangan stopwatch', 'Adu insting waktu', '3–6 menit', [
            'Jamnya jalan, lalu angkanya hilang. Hitung sendiri di kepala dan pencet STOP pas di detik yang diminta.',
            'Tiap ronde targetnya ganti dan ada gangguannya: jamnya bohong, oleng, atau tombolnya kabur.',
            'Paling dekat dapat +3, kedua +2, ketiga +1. Meleset maksimal 0,05 detik dapat bonus +1.',
        ]],
        'harga' => ['Kuis tebak harga', 'Adu hafal harga', '5–10 menit', [
            'Muncul barang sehari-hari, misalnya seblak, galon, atau helm. Semua nebak harganya diam-diam.',
            'Harganya dibuka. Paling dekat dapat +2, kedua +1, dan pas persis dapat bonus +1.',
            'Kalian bisa nitip barang sendiri. Yang nitip jadi penjualnya, dan dapat poin kalau semua orang ketipu.',
        ]],
        'paling' => ['Most likely to', 'Seru-seruan soal teman', '5–10 menit', [
            'Muncul pertanyaan, misalnya "Siapa yang paling mungkin telat ke nikahannya sendiri?". Semua diam-diam milih satu orang, boleh diri sendiri.',
            'Pilihan dibuka barengan. Pilihanmu sama dengan suara terbanyak? Dapat +1. Semua kompak milih orang yang sama? Semua dapat +2.',
            'Yang kepilih dapat gelar. Di akhir semua gelar dipajang, dan yang poinnya paling banyak menang. Kalian bisa nitip pertanyaan sendiri.',
        ]],
        'minoritas' => ['Kebalikan polling', 'Adu nebak pikiran teman', '5–10 menit', [
            'Tiap ronde muncul pertanyaan dengan 2 pilihan (mis. "Bakso atau Mie Ayam?"). Semua diam-diam milih dalam 25 detik.',
            'Pilihan dibuka barengan. Yang ada di pihak YANG LEBIH SEDIKIT dapat +1 poin. Sendirian di pihaknya? +2!',
            'Imbang atau semua kompak milih sama = nggak ada yang dapat. Setelah 8 ronde, poin terbanyak menang.',
        ]],
        'sandi' => ['Codenames / tebak kata tim', 'Tim & asosiasi kata', '15–20 menit', [
            'Dibagi dua tim, Merah & Biru. Tiap tim punya satu Juru Kunci yang tahu warna rahasia semua 25 kartu.',
            'Juru Kunci kasih petunjuk SATU kata + angka (mis. "Laut 2"), timnya nebak kartu mana yang dimaksud. Benar → boleh lanjut nebak.',
            'Kena kartu netral / lawan → giliran pindah. Kena 💣 → langsung kalah. Tim yang duluan buka semua kartunya menang.',
        ]],
        'telepon' => ['Gartic Phone / telephone pictionary', 'Gambar & tebak berantai', '10–15 menit', [
            'Semua nulis satu kalimat ngawur. Kalimatmu dioper ke temen buat digambar (nggak perlu jago gambar!).',
            'Gambarnya dioper lagi ke temen berikutnya buat ditebak jadi kalimat, lalu digambar lagi, terus sampai muter semua.',
            'Di akhir tiap rantai dibuka satu-satu dari kalimat awal sampai akhir. Kasih ❤️ ke yang paling kocak, ❤️ terbanyak menang.',
        ]],
        'juragan' => ['Monopoli / Get Rich', 'Papan & bisnis', '20–30 menit', [
            'Semua mulai dengan modal 💰1.500. Lempar 2 dadu, keliling papan berisi kota-kota Indonesia; lewat MULAI dapat gaji.',
            'Beli kota, lalu bangun Rumah → Vila → Gedung → Ikon Kota. Temen yang mampir bayar sewa; kuasai satu pulau → sewa 2×.',
            'Mampir di kota orang? Bayar sewa, lalu boleh AMBIL ALIH kotanya. Bangkrut keluar; setelah 15 putaran yang paling kaya menang.',
        ]],
    ];

    /** jenis => [nama, emoji, min pemain, ringkasan, kelas aturan] */
    public const JENIS = [
        'penyusup' => ['Penyusup', '🕵️', 3, 'Semua dapat kata rahasia yang sama, kecuali satu penyusup yang katanya mirip tapi beda. Jelaskan katamu tanpa nyebut langsung, lalu voting siapa penyusupnya. Bisa main online juga, tanpa ketemu.', Penyusup::class],
        'desa' => ['Malam di Desa', '🌙', 5, 'Ada pengkhianat di antara warga. Malam hari pengkhianat beraksi, peramal menerawang, penjaga melindungi. Siang hari semua debat & voting siapa yang diusir.', Desa::class],
        'gaya' => ['Tebak Gaya', '🎭', 4, 'Dua tim gantian. Yang dapat giliran memperagakan kata di HP-nya tanpa ngomong, timnya nebak sebanyak mungkin dalam 60 detik.', Gaya::class],
        'truthdare' => ['Truth or Dare', '🍾', 3, 'Botol diputar, yang kena pilih Truth (jawab jujur) atau Dare (lakukan tantangan). Yang lain jadi saksi: sah atau nggak. Paling banyak tantangan sah, menang.', TruthDare::class],
        'habisin' => ['Habisin!', '🃏', 2, 'Game kartu: buang kartu yang warna atau nilainya cocok, pakai kartu Lompat, Balik, +2, dan Bebas buat ngerjain temen. Sisa satu wajib teriak! Yang pertama habis kartunya menang.', Habisin::class],
        'ulartangga' => ['Ular Tangga', '🐍', 2, 'Gantian lempar dadu, bidakmu jalan di papan 1–100. Kena tangga naik, kena kepala ular meluncur turun! Dapat 6 lempar lagi. Yang pertama pas di kotak 100 menang.', UlarTangga::class],
        'kapal' => ['Kapal Hantu', '⛵', 4, 'Jalan keliling kapal pinisi dan kerjain tugas. Tapi ada penyusup di antara awak yang diam-diam nyingkirin orang! Lapor mayat, rapat, lalu voting siapa yang dibuang ke laut.', Kapal::class],
        'angka' => ['Angka 0,8', '🎯', 2, 'Adu baca pikiran! Semua diam-diam pilih angka 0–100. Target = rata-rata × 0,8. Yang paling dekat selamat, sisanya kehilangan nyawa. Sampai −10 tersingkir, dan tiap ada yang tumbang muncul aturan baru.', Angka::class],
        'wabah' => ['Wabah Bersin', '🤧', 3, 'Satu orang pilek, yang lain kabur! Kena bersin = ikut pilek dan ikut ngejar. Ngebut, ngumpet di balik lemari, cari masker. Sehat terakhir menang.', Wabah::class],
        'kurir' => ['Kurir Angker', '📦', 1, 'Horor kerja sama 3D! Angkut barang antik dari rumah angker tanpa bikin pecah, dorong gerobaknya, dan jangan sampai hantunya dengar. Target setor tercapai? Lari ke mobil!', Kurir::class],
        'kursi' => ['Rebutan Kursi', '🪑', 2, 'Muter bareng keliling kursi, lalu begitu lampu merah nyala: rebutan duduk! Kursinya beroda, jadi bisa ditendang menjauh sebelum temanmu duduk.', Kursi::class],
        'gugur' => ['Babak Gugur', '🏆', 2, 'Lima babak menegangkan di pulau melayang! Diam pas kucing raksasa melek, pilih biskuit yang nggak rapuh, dan jangan sampai jatuh. Yang kalah gugur jadi penonton, sampai sisa satu juara.', Gugur::class],
        'galon' => ['Rebut Galon', '💧', 2, 'Dua tim saling curi galon! Bawanya berat dan oleng, jadi harus dikawal. Ketangkap di wilayah lawan? Dikurung sampai dibebasin temanmu.', Galon::class],
        'bos' => ['Jangan Ketahuan Bos', '😴', 2, 'Pura-pura kerja, padahal main HP, ngemil, atau tidur di kantor 3D! Kumpulin poin santai, tapi begitu bos menoleh semua harus kelihatan kerja. Yang telat kena marah.', Bos::class],
        'pindahan' => ['Pindahan Rumah', '🛋️', 2, 'Dua tim adu pindahan di rumah 3D! Gotong sofa, kasur, sampai piano bareng-bareng lewat pintu sempit dan tangga. Nggak kompak? Nyangkut, atau jatuh.', Pindahan::class],
        'dapur' => ['Dapur Kacau', '🍳', 2, 'Dua tim adu masak di dapur 3D! Potong, masak, cuci piring, lalu antar pesanan sebelum pelanggannya ngambek. Awas gosong, dan awas kulit pisang dari dapur sebelah.', Dapur::class],
        'bola' => ['Bola Gelinding', '🔮', 2, 'Balap rintangan lawan waktu di dalam bola kaca! Masuk corong, disedot pipa, nempel di jalan terbalik, meluncur, sampai ditembak meriam. 8 level dan 2 arena.', Bola::class],
        'pulau' => ['Pulau Pasang', '🏖️', 1, 'Tembak-tembakan pakai senjata mainan di pulau yang pelan-pelan tenggelam. Terjun, cari senjata, naik ke tempat tinggi, dan jadi yang terakhir bertahan!', Pulau::class],
        'genset' => ['Mati Lampu', '🎪', 2, 'Satu orang jadi Si Ijuk yang memburu, yang lain benerin genset di pasar malam terbengkalai. Nyalakan listriknya, buka gerbang, lalu kabur!', Genset::class],
        'senter' => ['Senter Terakhir', '🔦', 2, 'Satu orang jadi hantu yang nggak kelihatan. Yang lain cuma punya senter. Sorot hantunya sampai habis sebelum kalian pingsan semua!', Senter::class],
        'runtuh' => ['Lantai Runtuh', '🏝️', 2, 'Lantai yang kamu injak rontok sebentar kemudian. Loncat, dorong temanmu ke lubang, dan jadi yang terakhir bertahan!', Runtuh::class],
        'troli' => ['Balap Troli', '🏎️', 2, 'Balapan naik troli belanja! Ngepot di lorong supermarket, lempar balon air ke yang di depan, dan tinggalin kulit pisang buat yang di belakang.', Troli::class],
        'rantai' => ['Rantai Kaki', '⛓️', 2, 'Satu tim dirantai kakinya, lalu manjat menara bareng. Satu orang kepeleset, semuanya ketarik! Janjian lompat, tahan yang jatuh, dan jangan saling nyalahin.', Rantai::class],
        'nyaru' => ['Nyaru', '🦎', 2, 'Petak umpet pakai cat! Badanmu putih polos: cat sendiri sampai menyatu sama batik, permen, atau lukisan museum, lalu diam. Pencari keliling bawa pistol air. Lukisanmu cukup mirip?', Nyaru::class],
        'umpet' => ['Petak Umpet Kantor', '🙈', 2, 'Petak umpet 3D! Menyamar jadi kursi, galon, atau printer, lalu diam di antara barang asli. Pencari harus nebak mana yang palsu. Host bebas milih dari 9 peta, dari kantor sampai rooftop.', Umpet::class],
        'pesta' => ['Malam Tahun Baru', '🎆', 1, 'Rayain tahun baru bareng di tepi danau! Hitung mundur, pesta kembang api, papan harapan, lampion, biang lala, kapal bebek, sampai piano.', Pesta::class],
        'stop' => ['Stop di 10', '⏱️', 2, 'Hitungan jalan, lalu angkanya hilang. Berani berhenti pas di detik ke-10? Tiap ronde targetnya ganti, dan jamnya makin ngaco.', Stop::class],
        'harga' => ['Tebak Harga', '🏷️', 2, 'Seblak berapa? Galon berapa? Helm berapa? Semua nebak diam-diam, yang paling dekat dapat poin. Bisa pakai jajanan langganan kalian sendiri.', Harga::class],
        'paling' => ['Siapa Paling', '👀', 3, 'Siapa yang paling mungkin telat ke nikahannya sendiri? Semua milih satu teman diam-diam, lalu dibuka barengan. Tebakanmu sama dengan suara terbanyak? Dapat poin!', Paling::class],
        'minoritas' => ['Mayoritas Kalah', '🙃', 3, 'Pertanyaan 2 pilihan, semua milih diam-diam. Tapi awas: yang menang justru yang ada di pihak PALING SEDIKIT! Tebak pilihan temen, lalu pilih kebalikannya.', Minoritas::class],
        'sandi' => ['Sandi Kata', '🔐', 4, 'Dua tim adu kode! Juru Kunci kasih petunjuk satu kata + angka, timnya nebak kartu kata yang cocok di papan 5×5. Hati-hati, ada kartu 💣: kena itu langsung kalah!', Sandi::class],
        'telepon' => ['Telepon Rusak Gambar', '📞', 3, 'Tulis kalimat ngawur, temen gambar, temen berikutnya nebak gambarnya, digambar lagi… Di akhir semua rantai dibuka: dijamin melenceng jauh! Kasih ❤️ ke yang paling kocak.', Telepon::class],
        'juragan' => ['Juragan Nusantara', '🏝️', 2, 'Keliling papan kota-kota Indonesia: beli kota, bangun rumah sampai jadi ikon kota, tagih sewa ke temen yang mampir, bahkan ambil alih kotanya! Bangkrut keluar, yang paling kaya menang.', Juragan::class],
    ];

    public function pemain(): HasMany
    {
        return $this->hasMany(GamePemain::class, 'room_id');
    }

    /** Masih di room (belum pencet Keluar). */
    public function aktif(): HasMany
    {
        return $this->pemain()->where('keluar', false);
    }

    /** Masih di room & belum tersingkir. */
    public function hidup(): HasMany
    {
        return $this->aktif()->where('hidup', true);
    }

    public function suara(): HasMany
    {
        return $this->hasMany(GameSuara::class, 'room_id');
    }

    public function info(): array
    {
        return self::JENIS[$this->jenis];
    }

    public function aturan(): Aturan
    {
        return app(self::JENIS[$this->jenis][4]);
    }

    public function isi(string $kunci, mixed $bawaan = null): mixed
    {
        return ($this->data ?? [])[$kunci] ?? $bawaan;
    }

    // ---------------------------------------------------------------- membuat room

    /** Game yang bisa dimainkan online (tanpa ketemu): petunjuk diketik & ada obrolan di room. */
    public const BISA_ONLINE = ['penyusup'];

    /** Game tim lawan tim; sisanya main sendiri-sendiri. Dipakai buat ngelompokin halaman pilihan game. */
    public const TIM = ['galon', 'pindahan', 'dapur', 'sandi', 'gaya'];

    /** Semua orang satu tim melawan gamenya. */
    public const BARENG = ['pesta', 'rantai', 'kurir'];

    /** Game yang dikasih label BARU & dipajang paling atas di halaman pilihan (yang terbaru duluan). */
    public const BARU = ['pesta', 'stop', 'harga', 'paling', 'pulau', 'genset', 'bola', 'senter', 'runtuh', 'troli', 'rantai', 'nyaru', 'kurir', 'gugur', 'wabah', 'kursi', 'galon', 'bos', 'pindahan', 'dapur', 'umpet'];

    /**
     * Game santai (bukan layar penuh): kolom chat di samping, di HP di bawah gamenya. Game lain (GAME_PAPAN) naruh
     * kolomnya sendiri di samping papan & di HP pakai tombol 💬. Kapal Hantu: chat cuma muncul pas rapat.
     */
    public const KOLOM_CHAT = ['penyusup', 'desa', 'gaya', 'truthdare', 'habisin'];

    /** Game papan: di layar lebar halamannya lebih lebar & chat jadi panel di samping papan */
    public const GAME_PAPAN = ['ulartangga', 'juragan', 'kapal', 'telepon', 'sandi', 'angka', 'minoritas', 'umpet', 'dapur', 'pindahan', 'bos', 'wabah', 'kursi', 'galon', 'gugur', 'kurir', 'nyaru', 'rantai', 'troli', 'runtuh', 'senter', 'bola', 'genset', 'pulau', 'paling', 'stop', 'harga', 'pesta'];

    public static function buat(string $jenis, bool $online = false): self
    {
        return self::create([
            'kode' => self::kodeBaru(), 'jenis' => $jenis, 'status' => 'lobi', 'data' => [],
            'online' => $online && in_array($jenis, self::BISA_ONLINE, true),
        ]);
    }

    public function obrolan(): HasMany
    {
        return $this->hasMany(GameObrolan::class, 'room_id');
    }

    private static function kodeBaru(): string
    {
        $huruf = 'ABCDEFGHJKLMNPRSTUVWXYZ'; // tanpa I, O, Q biar nggak ketuker angka
        do {
            $kode = '';
            for ($i = 0; $i < 4; $i++) {
                $kode .= $huruf[random_int(0, strlen($huruf) - 1)];
            }
        } while (self::query()->where('kode', $kode)->exists());

        return $kode;
    }

    // ---------------------------------------------------------------- jalannya game

    /** Data room yang dibawa ke permainan berikutnya */
    private const DIBAWA = ['kata_dipakai' => true, 'soal_dipakai' => true, 'umpet' => true, 'nyaru' => true, 'rantai' => true, 'troli' => true, 'runtuh' => true, 'senter' => true, 'bola' => true, 'genset' => true, 'pulau' => true, 'paling' => true, 'stop' => true, 'harga' => true, 'bos_sesi' => true, 'kapal_pandang' => true, 'kapal_peta' => true, 'kapal_peta_lalu' => true, 'wabah_kali' => true];

    /**
     * Host pencet Mulai: semua orang masuk layar aturan dulu (status 'baca'). Gamenya baru jalan setelah semua yang
     * online pencet Siap, atau host memilih nggak nunggu (langsung mulai()). Mengembalikan pesan kalau belum bisa.
     */
    public function bersiap(): ?string
    {
        return $this->kunci(function (self $room) {
            if (in_array($room->status, ['main', 'baca'], true)) {
                return null;
            }
            if ($pesan = $room->kurangOrang()) {
                return $pesan;
            }
            $room->forceFill(['status' => 'baca', 'fase' => 'baca', 'fase_at' => now(), 'data' => ['baca_siap' => []] + ($room->data ?? [])])->save();

            return null;
        });
    }

    /** Pemain sudah selesai baca aturannya. */
    public function siap(GamePemain $pemain): void
    {
        $this->kunci(function (self $room) use ($pemain) {
            if ($room->status !== 'baca' || $pemain->room_id !== $room->id || $pemain->refresh()->keluar) {
                return;
            }
            $room->update(['data' => ['baca_siap' => array_values(array_unique([...$room->isi('baca_siap', []), $pemain->id]))] + $room->data]);
            $room->mulaiKalauSiap();
        });
    }

    /** Yang HP-nya putus nggak ditunggu. */
    private function mulaiKalauSiap(): void
    {
        $siap = $this->isi('baca_siap', []);
        if ($siap && ! $this->kurangOrang() && $this->aktif()->get()->every(fn (GamePemain $p) => in_array($p->id, $siap, true) || ! $p->online())) {
            $this->mulai();
        }
    }

    private function kurangOrang(): ?string
    {
        [$nama, , $min] = $this->info();
        $n = $this->aktif()->count();

        return $n < $min ? "$nama butuh minimal $min orang, sekarang baru $n." : null;
    }

    /** Mulai (atau main lagi) tanpa nunggu. Mengembalikan pesan kalau belum bisa mulai. */
    public function mulai(): ?string
    {
        return $this->kunci(function (self $room) {
            if ($room->status === 'main') {
                return null;
            }
            if ($pesan = $room->kurangOrang()) {
                return $pesan;
            }
            $pemain = $room->aktif()->orderBy('id')->get();
            $room->suara()->delete();
            $room->pemain()->update(['hidup' => true, 'peran' => null, 'kata' => null, 'tim' => null]);
            // Yang dibawa ke game berikutnya di room yang sama: kata Penyusup yang udah keluar (biar nggak keulang),
            // pilihan peta + giliran pencari Petak Umpet, dan pilihan + giliran bos
            $bawa = array_intersect_key($room->data ?? [], self::DIBAWA);
            $room->forceFill(['status' => 'main', 'ronde' => 1, 'data' => $bawa, 'fase_at' => now()]);

            return $room->aturan()->mulai($room, $pemain->each->refresh());
        });
    }

    /** Ganti game di room yang sama: orang, klasemen & obrolannya tetap, balik ke lobi game yang baru. */
    public function gantiGame(string $jenis): bool
    {
        if (! isset(self::JENIS[$jenis])) {
            return false;
        }

        return $this->kunci(function (self $room) use ($jenis) {
            if ($room->status === 'main') {
                return false;
            }
            $room->suara()->delete();
            $room->pemain()->update(['hidup' => true, 'peran' => null, 'kata' => null, 'tim' => null]);
            $room->forceFill([
                'jenis' => $jenis, 'status' => 'lobi', 'fase' => null, 'online' => $room->online && in_array($jenis, self::BISA_ONLINE, true),
                'data' => array_intersect_key($room->data ?? [], self::DIBAWA),
            ])->save();

            return true;
        });
    }

    /** Aksi pemain (voting, aksi malam, "benar"/"lewat", dll.). */
    public function aksi(GamePemain $pemain, string $aksi, ?int $target = null, array $isi = []): void
    {
        if ($pemain->room_id !== $this->id) {
            return;
        }
        $this->kunci(function (self $room) use ($pemain, $aksi, $target, $isi) {
            $pemain->refresh();
            if ($room->status === 'main' && ! $pemain->keluar) {
                $room->aturan()->aksi($room, $pemain, $aksi, $target, $isi);
            }
        });
    }

    /** Mode online: pemain mengetik petunjuk. Mengembalikan pesan kalau ditolak. */
    public function tulis(GamePemain $pemain, string $isi): ?string
    {
        if ($pemain->room_id !== $this->id) {
            return null;
        }

        return $this->kunci(function (self $room) use ($pemain, $isi) {
            $pemain->refresh();
            $aturan = $room->aturan();
            if ($room->status !== 'main' || $pemain->keluar || ! method_exists($aturan, 'tulis')) {
                return null;
            }

            return $aturan->tulis($room, $pemain, $isi);
        });
    }

    /** Tombol host: lanjut ke fase berikutnya (atau paksa hitung suara kalau ada yang kelamaan). */
    public function lanjut(): void
    {
        $this->kunci(function (self $room) {
            if ($room->status === 'main') {
                $room->aturan()->lanjut($room);
            }
        });
    }

    /** Dipanggil tiap polling: maju sendiri kalau semua sudah memilih / waktu habis. */
    public function periksa(): void
    {
        if (! in_array($this->status, ['main', 'baca'], true)) {
            return;
        }
        $this->kunci(function (self $room) {
            if ($room->status === 'main') {
                $room->aturan()->periksa($room);
            } elseif ($room->status === 'baca') {
                $room->mulaiKalauSiap();
            }
        });
    }

    /** Ganti fase (dipanggil aturan, di dalam kunci). */
    public function fase(string $fase, array $data = []): void
    {
        $this->forceFill(['fase' => $fase, 'fase_at' => now(), 'data' => array_merge($this->data ?? [], $data)])->save();
    }

    /** Game selesai: $pemenang = nama pihak/tim yang menang, $ids = pemain yang dapat poin. */
    public function selesai(string $pemenang, array $ids): void
    {
        $this->pemain()->whereIn('id', $ids)->increment('skor');
        $this->forceFill([
            'status' => 'selesai', 'fase' => 'selesai', 'fase_at' => now(),
            'data' => array_merge($this->data ?? [], ['pemenang' => $pemenang, 'pemenang_ids' => array_values($ids)]),
        ])->save();
    }

    /** Suara di ronde ini untuk satu fase: [pemain_id => target_id|null]. */
    public function suaraFase(string $fase): array
    {
        return $this->suara()->where('ronde', $this->ronde)->where('fase', $fase)->pluck('target_id', 'pemain_id')->all();
    }

    public function keluar(GamePemain $pemain): void
    {
        $this->kunci(function (self $room) use ($pemain) {
            $pemain->update(['keluar' => true]);
            if ($room->host_id === $pemain->id) {
                $room->update(['host_id' => $room->aktif()->orderBy('id')->value('id')]);
            }
        });
    }

    /** Jalankan perubahan dengan baris room terkunci. */
    private function kunci(callable $aksi): mixed
    {
        $hasil = DB::transaction(function () use ($aksi) {
            $room = self::query()->lockForUpdate()->findOrFail($this->id);

            return $aksi($room);
        });
        $this->refresh();

        return $hasil;
    }
}
