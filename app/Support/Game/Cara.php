<?php

namespace App\Support\Game;

use App\Models\GameRoom;

/**
 * Cara main & tombol game 3D. Dipakai di layar "baca dulu" sebelum game mulai dan di tombol ❓ di dalam game, jadi
 * tulisannya cuma ada di sini. Game yang nggak ada di sini pakai 3 langkah dari GameRoom::KENALAN.
 */
class Cara
{
    /** Kontrol di HP */
    public const HP = [
        'bola' => 'Stik kiri buat menggelinding, tombol kanan buat ngebut. Kameranya ikut arah jalan sendiri.',
        'genset' => 'Stik kiri buat jalan, geser layar buat menengok. Tombol kanan muncul kalau ada yang bisa dikerjakan.',
        'kurir' => 'Stik kiri buat jalan, geser layar buat menengok. ✊ pegang / lepas, 💨 lempar, 🛒 dorong gerobak, 🐭 mengecil (bisa masuk kolong), 🏃 lari, 🔦 senter, 🧂 garam.',
        'pulau' => 'Stik kiri buat jalan, geser layar buat membidik. Tombol Tembak bisa ditahan sambil digeser, dan bidikannya dibantu sedikit.',
        'rantai' => 'Stik kiri buat jalan, geser layar buat menengok, tombol kanan buat Lompat dan Tahan.',
        'runtuh' => 'Stik kiri buat jalan, geser layar buat menengok, tombol kanan buat Loncat dan Dorong.',
        'senter' => 'Stik kiri buat jalan dan belok, geser layar buat mengarahkan senter, tombol kanan buat nyalakan senter atau nerkam.',
        'troli' => 'Di HP trolinya ngegas sendiri. Kamu tinggal belok, ngepot, dan pencet kotak barang.',
        'pesta' => 'Stik kiri buat jalan, geser layar buat menengok. Dekati sesuatu, nanti muncul tombolnya di kanan bawah.',
        'nyaru' => 'Stik kiri buat jalan, geser layar buat menengok. Waktu ngecat: sapu di badan buat ngecat, geser di luar badan buat muter, cubit buat mendekat.',
        'umpet' => 'Stik di kiri bawah buat jalan, tombol di kanan bawah buat nangkep atau kabur.',
        'dapur' => 'Stik di kiri bawah buat jalan, tombol di kanan bawah buat semua aksi.',
        'pindahan' => 'Stik di kiri bawah buat jalan, tombol di kanan bawah buat angkat dan lepas.',
        'bos' => 'Tahan tombol di bawah layar buat santai, lepas buat pura-pura kerja.',
        'wabah' => 'Stik di kiri bawah buat jalan, tombol di kanan bawah buat bersin atau ngebut.',
        'kursi' => 'Stik di kiri bawah buat jalan, tombol di kanan bawah buat duduk dan nendang.',
        'galon' => 'Stik di kiri bawah buat jalan, tombol di kanan bawah buat nangkep, ngerebut, dan ngebut.',
        'gugur' => 'Stik di kiri bawah buat jalan, tombol di kanan bawah buat dorong dan joget.',
    ];

    /** Tombol komputer buat game yang di dalam gamenya cuma ditulis satu kalimat */
    private const TOMBOL = [
        'umpet' => [['W A S D', 'jalan'], ['Spasi', 'nangkep (pencari) / kabur (yang sembunyi)'], ['R', 'muter badan']],
        'dapur' => [['W A S D', 'jalan'], ['Spasi', 'semua aksi'], ['Shift', 'ngebut']],
        'pindahan' => [['W A S D', 'jalan'], ['Spasi', 'angkat / lepas']],
        'bos' => [['Tahan 1 2 3', 'santai'], ['Spasi', 'lempar kertas'], ['1 2 3', 'aksi bos']],
        'wabah' => [['W A S D', 'jalan'], ['Spasi', 'bersin / ngebut']],
        'kursi' => [['W A S D', 'jalan'], ['Spasi', 'duduk'], ['Shift', 'nendang']],
        'galon' => [['W A S D', 'jalan'], ['Spasi', 'nangkep / ngerebut'], ['Shift', 'ngebut']],
        'gugur' => [['W A S D', 'jalan'], ['Spasi', 'dorong'], ['Shift', 'joget']],
    ];

    /**
     * Isi layar "baca dulu" (perannya belum dibagi, jadi semua peran dijelaskan).
     *
     * @return array{aturan: array<string, list<array>>, tombol: array<string, list<array>>, hp: ?string} judul bagian => isi
     */
    public static function baca(GameRoom $room): array
    {
        $j = $room->jenis;
        $aturan = match ($j) {
            'wabah', 'kursi', 'gugur', 'galon' => ['' => self::arena($j)],
            'bola' => ['' => self::bola($room->isi('bola', [])['mode'] ?? 'petualangan')],
            'bos' => ['' => self::bos(Bos::TARGET * max(1, $room->aktif()->count() - (($room->isi('bos_sesi', [])['pilih'] ?? 'pemain') === 'komputer' ? 0 : 1)))],
            'genset' => ['Kalau kamu harus kabur' => self::genset(false), 'Kalau kamu jadi Si Ijuk' => self::genset(true)],
            'dapur', 'kurir', 'nyaru', 'pesta', 'pindahan', 'pulau', 'rantai', 'runtuh', 'senter', 'troli', 'umpet' => ['' => self::$j()],
            default => ['' => array_map(fn ($t, $i) => [['1️⃣', '2️⃣', '3️⃣'][$i], $t], GameRoom::KENALAN[$j][3], array_keys(GameRoom::KENALAN[$j][3]))],
        };
        $tombol = match ($j) {
            'genset' => ['Yang kabur' => self::tombolGenset(false), 'Si Ijuk' => self::tombolGenset(true)],
            'nyaru' => ['Yang sembunyi' => self::tombolNyaru(false), 'Pencari' => self::tombolNyaru(true)],
            'bola', 'kurir', 'pesta', 'pulau', 'rantai', 'runtuh', 'senter', 'troli' => ['' => self::{'tombol'.ucfirst($j)}()],
            default => isset(self::TOMBOL[$j]) ? ['' => self::TOMBOL[$j]] : [],
        };

        return ['aturan' => $aturan, 'tombol' => array_map(fn ($t) => array_values(array_filter($t, fn ($k) => $k[0] !== 'H')), $tombol), 'hp' => self::HP[$j] ?? null];
    }

    public static function arena(string $jenis): array
    {
        return [
            'wabah' => [
                ['🤧', 'Satu orang pilek. Dekati yang sehat, hadap ke dia, lalu pencet HACHOO! Semburannya ke arah depan dan ada ancang-ancang sebentar.'],
                ['🏃', 'Yang kena langsung ikut pilek dan ikut ngejar. Makin lama makin ramai!'],
                ['💨', 'Yang sehat punya Ngebut 1,2 detik, bisa dipakai lagi tiap 8 detik. Bersin nggak nembus lemari, jadi ngumpet di baliknya.'],
                ['😷', 'Ambil masker: kebal satu kali bersin. Kotak biru di peta kecil = masker.'],
                ['🏆', 'Sehat terakhir menang. Kalau 3 menit habis, semua yang masih sehat menang. Kalau semua ketularan, si pilek pertama yang menang.'],
            ],
            'kursi' => [
                ['🟢', 'Lampu hijau: semua muter otomatis mengelilingi kursi. Kursinya selalu kurang satu.'],
                ['🟡', 'Lampu kuning cuma tipuan. Jangan kecele!'],
                ['🔴', 'Lampu MERAH: talinya turun, lari ke kursi kosong dan pencet DUDUK.'],
                ['🦵', 'Kursinya beroda! Tendang kursi kosong biar meluncur menjauh dari temanmu.'],
                ['🏆', 'Yang nggak kebagian gugur. Lanjut terus sampai sisa satu juara.'],
            ],
            'gugur' => [
                ['🐱', 'Kucing Melek: lari ke garis akhir selagi kucingnya tidur (hijau). Begitu dia noleh (merah), lepas stikmu dan DIAM. Yang gerak terpental!'],
                ['🍪', 'Jembatan Biskuit: tiap baris ada satu biskuit rapuh. Kalau retak, cepat mundur atau pindah. Telat berarti jatuh dan ulang dari awal, nyawamu 3. Biskuit yang terbukti aman ditandai hijau, dan harus sampai garis akhir di seberang.'],
                ['🎨', 'Lantai Warna: lari ke warna yang disebut sebelum lantai lainnya jatuh. Makin lama makin cepat.'],
                ['🧱', 'Lantai Runtuh: ubin yang kamu injak ambruk sebentar lagi. Jalan terus!'],
                ['🥊', 'Final Dorong: ringnya makin kecil. Dekati lawan, pencet Dorong. Bisa juga dipakai di Lantai Warna & Lantai Runtuh.'],
                ['🍿', 'Kalah = gugur dan nonton dari tribun. Tetap bisa Sorak dan chat.'],
                ['🏆', 'Sisa satu orang = juara. Kalau tinggal berdua, langsung final.'],
            ],
            'galon' => [
                ['💧', 'Tiap tim punya 3 galon. Lari ke rak lawan, sentuh galonnya, lalu bawa pulang ke rakmu. Galon di rakmu juga bisa dicuri balik, jadi tetap dijaga!'],
                ['😈', 'Yang bawa galon nggak bisa ditangkap, tapi bisa direbut: dekati, pencet Rebut! Galonnya langsung pindah ke tanganmu. Habis ngerebut, sebentar kamu nggak bisa direbut balik.'],
                ['🥴', 'Bawa galon jalannya lambat dan oleng. Kalau ada teman yang mengawal di dekatmu, jadi lebih cepat dan stabil.'],
                ['🫴', 'Lawan yang masuk wilayahmu tanpa bawa galon bisa ditangkap: dekati, pencet Tangkap. Dia dikurung!'],
                ['🔓', 'Teman dikurung? Datangi kurungannya di wilayah lawan buat bebasin. Kalau nggak, bebas sendiri setelah 25 detik.'],
                ['🏆', 'Bikin galon lawan HABIS = langsung menang. Kalau 5 menit habis duluan, tim yang galonnya paling banyak menang.'],
            ],
        ][$jenis];
    }

    public static function bola(string $kunciMode): array
    {
        $U = Bola::class;
        [$arena, $tualang] = [$kunciMode === 'arena', $kunciMode === 'petualangan'];

        return array_merge([
            ['🔮', 'Bolamu berbobot: makin kencang makin susah direm. Lepas tombol sebelum belokan.'],
            ['⚡', 'Ngebut sebentar ke arah jalanmu, terus tunggu tenaganya penuh lagi.'],
        ], $arena ? [
            ['💥', 'Seruduk lawan sampai jatuh dari panggung. Tiap lawan yang jatuh gara-gara kamu = 1 poin.'],
            ['🟡', 'Tiang bulat memantulkan bola. Pakai buat menjebak lawan, tapi awas kamu sendiri yang mental.'],
            ['🔄', 'Jatuh nggak langsung kalah, kamu muncul lagi. Poin terbanyak dalam '.intdiv($U::WAKTU_ARENA, 60).' menit menang.'],
        ] : [
            ['💔', 'Jatuh bikin bolamu pecah, terus kamu muncul lagi di titik simpan terakhir.'],
            ['🧲', 'Jalan ungu itu magnet, bolamu nempel walau terbalik. Tahan maju biar nggak melorot.'],
            ['🌀', 'Lubang corong menuju pipa di bawahnya, pipa hijau menyedot ke atas, meriam menembakkanmu ke seberang.'],
            ['🟢', 'Papan hijau melontarkan bola, papan panah kuning bikin ngebut.'],
            $kunciMode === 'waktu' ? ['⏱️', 'Waktumu terus habis. Tiap titik simpan menambah detik. Yang finis duluan atau paling jauh menang.'] : ($tualang ? ['⏱️', 'Waktumu terus habis, titik simpan menambah detik. Finis ke-1 dapat 10 poin, ke-2 dapat 8, dst. Kalau kehabisan waktu, kamu tetap ikut level berikutnya.'] : ['🏁', 'Yang pertama sampai garis finis menang.']),
        ]);
    }

    public static function tombolBola(): array
    {
        return [['W A S D', 'gelinding'], ['Spasi', 'ngebut'], ['H', 'panduan ini']];
    }

    public static function bos(int $target): array
    {
        $U = Bos::class;

        return [
            ['😎', 'Karyawan: TAHAN tombol buat santai. 📱 Main HP +2, 🍜 Ngemil +3, 😴 Tidur +5 poin per detik. Ditahan 3 detik jadi ×1,5, lewat 6 detik jadi ×2.'],
            ['💼', 'Lepas tombol = balik pura-pura kerja, dan poinnya baru aman. Makin enak santainya, makin lama bangunnya: HP paling cepat, tidur paling lambat.'],
            ['❗', 'Tanda seru = bos mulai gerak, layar jadi kuning. Bisa beneran nengok, bisa cuma pura-pura!'],
            ['👀', 'Layar merah = bos lihat. Yang masih santai kena marah di depan semua orang: poin yang belum aman hangus, −'.$U::DENDA.', dan '.$U::LAMA_MARAH.' detik nggak bisa ngapa-ngapain.'],
            ['🗞️', 'Lempar kertas ke temen yang santainya paling lama. Dia kaget dan telat '.(int) $U::KAGET.' detik balik kerja 😈'],
            ['😤', 'Kalau kamu bosnya: kamu kerja membelakangi mereka. Mereka cuma kelihatan bayangannya, tapi kamu bisa dengar seberapa berisik kantornya. Pakai Tengok, Kilat (lebih cepat), atau Pura-pura buat bikin mereka panik.'],
            ['🏆', 'Setelah '.($U::WAKTU_KERJA / 60).' menit, karyawan dengan poin santai terbanyak menang. Kecuali bosnya nangkep minimal '.$target.' kali: bosnya yang menang.'],
        ];
    }

    public static function dapur(): array
    {
        $U = Dapur::class;

        return [
            ['🧾', 'Pesanan muncul di atas layar. Dua tim dapat pesanan yang sama, tinggal siapa yang lebih cepat.'],
            ['🔪', 'Ayam, sayur, dan cabai dipotong dulu di talenan: taruh, lalu pencet berkali-kali.'],
            ['🔥', 'Nasi, mie, telur, dan ayam potong dimasak di kompor. Centang hijau = matang. Tanda seru merah = sebentar lagi gosong!'],
            ['🍽️', 'Ambil piring, satukan semua isinya, lalu bawa ke jendela antar warna timmu. Makin cepat, tipnya makin besar.'],
            ['🫧', 'Piring cuma '.$U::JUMLAH_PIRING.'. Setelah diantar, piringnya balik kotor ke wastafel dan harus dicuci.'],
            ['🍌', 'Lewat celah di tengah kamu bisa masuk dapur lawan: nyolong bahan, atau naruh kulit pisang biar mereka kepeleset.'],
            ['🏆', 'Setelah '.intdiv($U::WAKTU_MASAK, 60).' menit dapur tutup, skor terbanyak menang. Pesanan yang kelamaan kena −'.$U::DENDA.'.'],
        ];
    }

    public static function genset(bool $jadiPemburu): array
    {
        return $jadiPemburu ? [
            ['👹', 'Kamu Si Ijuk. Cegah mereka kabur dari pasar malam. Kamu lari sedikit lebih cepat.'],
            ['🔪', 'Sabet orang dua kali sampai tumbang. Habis nyabet kamu melambat sebentar.'],
            ['⛓️', 'Gotong yang tumbang ke kurungan. Tiga kali dikurung, dia kalah.'],
            ['👣', 'Orang yang lari ninggalin jejak menyala. Yang jalan pelan nggak.'],
            ['🗣️', 'Lolongan bikin semua yang lagi lari ketahuan tempatnya.'],
            ['🏆', 'Kamu menang kalau yang lolos kurang dari setengah.'],
        ] : [
            ['🔧', 'Benerin genset sampai jumlahnya cukup. Makin rame makin cepat.'],
            ['🎯', 'Pas lingkarannya muncul, pencet waktu jarum masuk bagian terang. Meleset berarti meledak dan ketahuan.'],
            ['🚪', 'Listrik nyala? Tarik tuas gerbang, terus lari keluar sebelum waktunya habis.'],
            ['🩹', 'Kena dua kali tumbang. Teman bisa ngobatin, bangunin, dan ngeluarin kamu dari kurungan.'],
            ['🪵', 'Dikejar? Robohkan papan, lompati jendela, atau ngumpet di loker.'],
            ['🤫', 'Lari ninggalin jejak yang cuma dilihat pemburu. Jalan pelan biar aman.'],
        ];
    }

    public static function tombolGenset(bool $jadiPemburu): array
    {
        return $jadiPemburu
            ? [['W A S D', 'jalan'], ['Mouse', 'menengok'], ['Klik / Spasi', 'sabet'], ['E', 'gotong, kurung, buka, hancurkan'], ['Shift', 'melolong'], ['H', 'panduan ini']]
            : [['W A S D', 'lari'], ['Mouse', 'menengok'], ['Tahan E / Klik', 'benerin, obati, selametin'], ['Spasi', 'papan, lompat, tes ketepatan'], ['Tahan Shift', 'jalan pelan'], ['H', 'panduan ini']];
    }

    public static function kurir(): array
    {
        return [
            ['📦', 'Satu tim, tiga malam. Cari barang antik di dalam bangunan, lalu taruh di kotak setor yang menyala sampai targetnya cukup.'],
            ['🏺', 'Bawa pelan-pelan! Kebentur atau jatuh bikin nilainya turun, dan bisa hancur. Barang besar (brankas, patung, harpa) harus diangkat berdua.'],
            ['🛒', 'Gerobak bikin barang aman. Taruh barang di atasnya, lalu dorong bareng-bareng ke kotak setor.'],
            ['🟩', 'Target cukup? Pencet tombol di kotak setor, lalu semua yang masih hidup lari ke mobil. Mobil itu tempat aman.'],
            ['⛑️', 'Teman tumbang ninggalin helm. Bawa helmnya ke kotak setor atau mobil, dia bangkit lagi.'],
            ['🐭', 'Pencet C (di HP tombol 🐭) buat mengecil: langkahmu senyap dan bisa ngumpet di kolong meja atau ranjang. Tapi masuklah sebelum hantunya dekat, kalau dia lihat kamu masuk, percuma!'],
            ['🤏', 'Teman yang lagi mini bisa digendong! Arahkan ke dia lalu pegang kayak barang: bawa kabur, taruh di atas meja, atau lempar. Yang digendong tinggal membesar buat turun.'],
            ['🧂', 'Garam bikin hantu di dekatmu pingsan. Barang yang dilempar kena hantu juga bisa!'],
        ];
    }

    public static function tombolKurir(): array
    {
        return [['WASD', 'jalan'], ['Mouse', 'menengok'], ['Klik / Spasi', 'pegang & lepas barang / teman mini'], ['Roda mouse', 'jauh / dekatkan barang'], ['Klik kanan / T', 'lempar'], ['E', 'gerobak & tombol setor'], ['Shift', 'lari (berisik!)'], ['C', 'mengecil / balik besar'], ['F', 'senter'], ['G', 'garam'], ['M', 'perbesar peta'], ['H', 'panduan ini']];
    }

    public static function nyaru(): array
    {
        $U = Nyaru::class;

        return [
            ['🦎', 'Badanmu putih polos. Kamu punya '.$U::WAKTU_CAT.' detik buat cari tempat dan ngecat badanmu sampai menyatu sama sekitarnya.'],
            ['🧗', 'Kamu bisa nempel! Dekati dinding lalu pencet Nempel. Habis itu bisa merayap ke atas dan memutar badan.'],
            ['💉', 'Pakai Pipet buat nyedot warna langsung dari dinding atau benda, lalu sapukan ke badan. Geser di luar badan buat muter pandangan.'],
            ['🕺', 'Ada 8 pose: bintang, angkat tangan, rebah miring, meringkuk, sampai bungkuk. Pilih yang paling cocok sama tempatmu, lalu diam.'],
            ['🔫', 'Pencari bawa pistol air. Yang kena catnya luntur dan ketahuan. Airnya cuma '.$U::TANGKI.' semprotan, ngisinya pelan-pelan.'],
            ['💧', 'Tiap '.$U::JEDA_TETES.' detik muncul lingkaran pink di lantai dekat yang sembunyi. Bertahan '.intdiv($U::WAKTU_CARI, 60).' menit? Kamu menang!'],
        ];
    }

    public static function tombolNyaru(bool $sayaPencari): array
    {
        return $sayaPencari
            ? [['WASD', 'jalan'], ['Mouse', 'menengok'], ['Klik / Spasi', 'semprot'], ['H', 'panduan ini']]
            : [['WASD', 'jalan / merayap'], ['Mouse', 'menengok'], ['E', 'nempel dinding'], ['Spasi', 'lompat'], ['R', 'putar badan'], ['1–8', 'pose'], ['F', 'mulai / selesai ngecat'], ['Klik kanan', 'sedot warna'], ['B G X', 'kuas, ember, hapus'], ['[ ]', 'ukuran kuas'], ['Z', 'batal'], ['H', 'panduan ini']];
    }

    public static function pindahan(): array
    {
        $U = Pindahan::class;

        return [
            ['🛋️', 'Dua tim, dua rumah kembar. Gotong semua barang ke kotak kuning-hitam di belakang truk timmu.'],
            ['🙌', 'Dekati ujung barang lalu pencet Angkat. Minimal 2 orang baru keangkat, makin banyak makin ngebut.'],
            ['➡️', 'Semua harus jalan searah. Panah di kaki nunjukin arah dorongan tiap orang, jadi gampang lihat siapa yang nggak kompak.'],
            ['🔄', 'Mau muter? Orang di dua ujung jalan berlawanan ke samping, misalnya satu ke atas dan satu ke bawah.'],
            ['😱', 'Saling tarik bikin bar merah penuh, lalu barangnya jatuh (−'.$U::JATUH.'%). Kebentur kencang −'.$U::BENTUR.'%.'],
            ['🪜', 'Di tangga lebih gampang tegang. Kalau dilepas di tengah tangga, barangnya meluncur sampai bawah!'],
            ['🏆', 'Nilai barang ikut turun kalau lecet. Tim yang beres duluan dapat +'.$U::BONUS_DULUAN.', lalu tim lain dikasih '.$U::SISA_AKHIR.' detik terakhir. Skor terbanyak menang.'],
        ];
    }

    public static function pesta(): array
    {
        return [
            ['🎆', 'Kembang apinya jam 12 malam WITA. Host bisa ganti jamnya lewat ⏰ Atur jam. Hitungannya ada di pojok atas dan di jam besar tengah taman.'],
            ['📝', 'Datangi papan harapan, lalu tulis harapanmu. Tulisannya tersimpan, jadi bisa dibaca lagi tahun depan.'],
            ['🎡', 'Naik biang lala atau kapal bebek, dua-duanya muat berdua. Bisa juga berenang di danau.'],
            ['🎹', 'Main piano gantian, semua orang ikut dengar. Tutsnya 61, hurufnya sama kayak piano di Roblox, dan not dari sana bisa ditempel.'],
            ['🕯️', 'Nyalain lilin di dermaga, lepas lampion ke langit, dan duduk bareng di api unggun.'],
            ['🎵', 'Pilih musik latar lewat tombol Musik di pojok kanan atas. Bisa diganti atau dimatikan kapan aja.'],
            ['🎇', 'Mau kembang api sendiri? Pilih bentuk dan warnanya, luncurin kapan aja.'],
        ];
    }

    public static function tombolPesta(): array
    {
        return [['W A S D', 'jalan / berenang / dayung'], ['Mouse', 'menengok'], ['E / Klik', 'pakai yang ada di dekatmu'], ['Spasi', 'loncat / turun'], ['1 2 3 4', 'joget'], ['F', 'kembang api'], ['L', 'lampion'], ['C', 'mode foto'], ['M', 'pilih musik'], ['H', 'panduan ini']];
    }

    public static function pulau(): array
    {
        return [
            ['☂️', 'Kamu terjun pakai payung. Arahkan ke rumah, warung, atau dermaga yang banyak barangnya.'],
            ['🌽', 'Injak barang buat ngambil. Muat dua senjata, pelurunya nggak habis tapi harus diisi ulang.'],
            ['🎯', 'Kena kepala lebih sakit. Tahan bidik biar tembakannya lebih rapat.'],
            ['🌊', 'Air laut naik lima kali. Yang kerendam darahnya berkurang, jadi terus naik ke mercusuar.'],
            ['🧋', 'Es teh nambah darah, helm panci nahan peluru, semak buat ngumpet.'],
            ['🐦', 'Kalau gugur kamu jadi burung camar dan bisa ngejatuhin satu kado buat siapa aja.'],
        ];
    }

    public static function tombolPulau(): array
    {
        return [['W A S D', 'jalan'], ['Mouse', 'membidik'], ['Klik kiri', 'tembak'], ['Klik kanan', 'bidik dekat'], ['Spasi', 'loncat'], ['R', 'isi peluru'], ['1 / 2', 'ganti senjata'], ['E', 'tukar senjata'], ['Q', 'minum es teh'], ['F', 'lempar petasan'], ['H', 'panduan ini']];
    }

    public static function rantai(): array
    {
        $U = Rantai::class;

        return [
            ['⛓️', 'Kaki kalian dirantai jadi satu barisan. Manjat menara bareng sampai piala di puncak, waktunya '.intdiv($U::WAKTU, 60).' menit.'],
            ['🦘', 'Rantainya pendek! Lompat bareng, atau gantian satu-satu. Pencet 1 buat nyalain hitungan 3, 2, 1 di layar semua orang.'],
            ['🧱', 'Ada yang jatuh? Tekan Tahan biar kakimu nancep. Kalau nggak, kamu keseret ikut jatuh. Makin banyak yang gelantungan, makin berat.'],
            ['🧗', 'Kamu yang gelantungan? Tahan Lompat buat manjat rantai sampai naik lagi. Teman di atas bisa bantu narik sambil jalan mundur.'],
            ['🚩', 'Tiap pojok ada titik simpan. Kalau semuanya jatuh, kalian balik bareng ke titik simpan terakhir.'],
            ['🌀', 'Lantai yang bergetar sebentar lagi hilang. Bola ayun dan palang muter bikin kamu kelempar, jadi lihat gerakannya dulu.'],
        ];
    }

    public static function tombolRantai(): array
    {
        return [['WASD', 'jalan'], ['Mouse', 'menengok'], ['Spasi', 'lompat / manjat rantai'], ['Shift', 'tahan'], ['1', 'hitung 3, 2, 1'], ['2 3 4', 'tunggu, tahan, jalan'], ['H', 'panduan ini'], ['Esc', 'lepas mouse']];
    }

    public static function runtuh(): array
    {
        $U = Runtuh::class;

        return [
            ['🔴', 'Petak yang kamu injak memerah, bergetar, lalu rontok. Terus bergerak, karena diam di tempat berarti jatuh.'],
            ['🦘', 'Loncat buat nyebrang lubang. Pencet sekali lagi di udara buat loncat dua kali. Ini perlu waktu buat siap lagi.'],
            ['🫸', 'Dorong teman yang ada di depanmu. Paling jahat waktu dia lagi di pinggir lubang.'],
            ['🪜', 'Jatuh belum tentu kalah, masih ada lapis di bawahnya. Kamu baru kalah kalau jatuh dari lapis paling bawah.'],
            ['🟢', 'Pegas hijau melontarkanmu. Kalau di atasnya ada lubang, kamu bisa balik ke lapis atas.'],
            ['🚨', 'Setelah '.$U::MENYUSUT.' detik lantainya menyusut dari pinggir. Lari ke tengah! Yang terakhir bertahan menang.'],
        ];
    }

    public static function tombolRuntuh(): array
    {
        return [['W A S D', 'jalan'], ['Mouse', 'menengok'], ['Spasi', 'loncat (2×)'], ['Klik / E', 'dorong'], ['Esc', 'lepas mouse'], ['H', 'panduan ini']];
    }

    public static function senter(): array
    {
        $U = Senter::class;

        return [
            ['👻', 'Satu orang jadi hantu yang nggak kelihatan. Yang lain bawa senter. Hantunya gantian tiap main.'],
            ['🔦', 'Hantu cuma kelihatan kalau kena cahaya. Selama kesorot dia melambat, nggak bisa nerkam, dan nyawanya berkurang.'],
            ['🔋', 'Senter boros baterai. Matikan buat ngisi pelan-pelan, atau cari baterai hijau.'],
            ['💓', 'Senter berkedip dan pinggir layar memerah tandanya hantu lagi dekat.'],
            ['🤝', 'Ada yang pingsan? Berdiri di sebelahnya '.$U::BANGUN.' detik buat bangunkan dia.'],
            ['🌅', 'Orang menang kalau nyawa hantu habis atau bertahan '.intdiv($U::WAKTU, 60).' menit sampai pagi. Hantu menang kalau semuanya pingsan.'],
        ];
    }

    public static function tombolSenter(): array
    {
        return [['W A S D', 'jalan'], ['Mouse', 'arahkan senter'], ['Klik / Spasi', 'senter / terkam'], ['Shift', 'hantu ngebut'], ['Esc', 'lepas mouse'], ['H', 'panduan ini']];
    }

    public static function troli(): array
    {
        $U = Troli::class;

        return [
            ['🏁', 'Balapan '.$U::PUTARAN.' putaran. Yang pertama finis menang. Setelah itu sisanya punya '.$U::SISA_FINIS.' detik buat nyusul.'],
            ['📦', 'Tabrak kardus tanda tanya buat dapat barang. Yang ketinggalan dapat barang lebih bagus.'],
            ['💨', 'Ngepot: tahan tombolnya sambil belok, lalu lepas. Percikan biru ngebut sebentar, percikan pink ngebut lama.'],
            ['🍌', 'Kulit pisang dan sabun ditaruh di belakangmu. Balon air ngejar orang yang persis di depanmu.'],
            ['☂️', 'Payung nahan satu serangan. Soda bikin ngebut. Roket diskon bikin ngebut dan kebal.'],
            ['🟧', 'Lewati panah oranye buat ngebut, dan papan lompat buat terbang. Hindari tumpukan barang dan yang lagi nyebrang.'],
        ];
    }

    public static function tombolTroli(): array
    {
        return [['W / ↑', 'gas'], ['A D / ← →', 'belok'], ['S / ↓', 'rem'], ['Shift', 'ngepot'], ['Spasi', 'pakai barang'], ['H', 'panduan ini']];
    }

    public static function umpet(): array
    {
        $U = Umpet::class;

        return [
            ['🙈', 'Pencari tutup mata '.$U::WAKTU_SEMBUNYI.' detik. Yang lain pilih mau jadi barang apa, lalu ngumpet di salah satu ruangan.'],
            ['🔄', 'Tiap '.$U::JEDA_UBAH.' detik samaran berubah sendiri dan nggak bisa dipilih. Bentuk berikutnya dikasih tahu, jadi pindah tempat dulu sebelum berubah di depan pencari.'],
            ['🚪', 'Pencari cuma bisa lihat isi ruangan yang dia masuki. Hampir ketahuan? Pencet Kabur buat ngebut lewat pintu lain.'],
            ['🛋️', 'Barang aslinya ditaruh di tempat yang wajar: kursi di meja, pemadam dekat pintu. Yang posisinya aneh patut dicurigai!'],
            ['🔎', 'Pencari dekati barang yang mencurigakan lalu pencet Tangkap. Salah tebak? Tunggu '.$U::JEDA_TEBAK.' detik dulu baru bisa nangkep lagi.'],
            ['🔦', 'Tiap '.$U::JEDA_SOROT.' detik daerah tempat orang sembunyi disorot cahaya pink beberapa detik. Orangnya ada di dalam lingkaran, tapi nggak selalu pas di tengah.'],
            ['🏆', 'Ada yang bertahan sampai akhir? Yang selamat menang. Semua ketemu? Pencari yang menang. Main lagi, pencarinya gantian.'],
        ];
    }
}
