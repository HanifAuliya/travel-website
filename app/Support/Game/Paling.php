<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Siapa Paling: muncul pertanyaan "Siapa yang paling …?", semua diam-diam milih satu orang (boleh diri sendiri).
 * Yang pilihannya sama dengan suara terbanyak dapat +1, kalau semua kompak +2. Yang kepilih dapat gelar.
 * Pemain bisa nitip pertanyaan sendiri di lobi; titipan pasti didahulukan.
 *
 * Fase: pilih → buka (animasi hasil) → pilih …
 */
class Paling extends Aturan
{
    public const WAKTU_PILIH = 25;

    public const WAKTU_BUKA = 13;

    /** Pilihan jumlah pertanyaan sekali main */
    public const RONDE = [6, 10, 15];

    public const MAKS_TITIP = 5;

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

    // ---------------------------------------------------------------- pilihan di lobi (dibawa ke main berikutnya)

    /** @return array{ronde: int, titipan: list<array{id: int, t: string, oleh: int}>, dipakai: list<int>} */
    public static function simpanan(GameRoom $room): array
    {
        return $room->isi('paling', []) + ['ronde' => 10, 'titipan' => [], 'dipakai' => []];
    }

    public static function pilihRonde(GameRoom $room, int $ronde): void
    {
        if (in_array($ronde, self::RONDE, true)) {
            self::ubah($room, fn (array $s) => ['ronde' => $ronde] + $s);
        }
    }

    /** Titip pertanyaan. Mengembalikan pesan kalau ditolak. */
    public static function titip(GameRoom $room, GamePemain $pemain, string $isi): ?string
    {
        $isi = trim((string) preg_replace('/\s+/u', ' ', $isi));
        $isi = trim((string) preg_replace('/^siapa\s+(yang\s+|yg\s+)?paling\s*/iu', '', $isi), " \t.…?");
        if (mb_strlen($isi) < 3) {
            return 'Tulis dulu pertanyaannya ya.';
        }
        $isi = Str::limit($isi, self::MAKS_HURUF, '');
        $pesan = null;
        self::ubah($room, function (array $s) use ($pemain, $isi, &$pesan) {
            $punya = collect($s['titipan'])->where('oleh', $pemain->id);
            if ($punya->count() >= self::MAKS_TITIP) {
                $pesan = 'Maksimal '.self::MAKS_TITIP.' titipan per orang.';
            } elseif (collect($s['titipan'])->contains(fn ($q) => mb_strtolower($q['t']) === mb_strtolower($isi))) {
                $pesan = 'Pertanyaan itu sudah ada yang nitip.';
            } else {
                $s['titipan'][] = ['id' => 1 + (int) collect($s['titipan'])->max('id'), 't' => $isi, 'oleh' => $pemain->id];
            }

            return $s;
        });

        return $pesan;
    }

    public static function hapusTitipan(GameRoom $room, GamePemain $pemain, int $id): void
    {
        self::ubah($room, fn (array $s) => ['titipan' => array_values(array_filter($s['titipan'], fn ($q) => $q['id'] !== $id || $q['oleh'] !== $pemain->id))] + $s);
    }

    /** Beberapa orang bisa nitip bersamaan, jadi barisnya dikunci dulu. */
    private static function ubah(GameRoom $room, callable $aksi): void
    {
        DB::transaction(function () use ($room, $aksi) {
            $segar = GameRoom::query()->lockForUpdate()->findOrFail($room->id);
            if ($segar->status !== 'main') {
                $segar->update(['data' => ['paling' => $aksi(self::simpanan($segar))] + ($segar->data ?? [])]);
            }
        });
        $room->refresh();
    }

    // ---------------------------------------------------------------- jalannya game

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $s = self::simpanan($room);
        // Titipan dulu, sisanya dari daftar yang belum pernah keluar di room ini
        $titipan = collect($s['titipan'])->shuffle()->take($s['ronde']);
        $kurang = $s['ronde'] - $titipan->count();
        $sisa = array_diff(array_keys(self::SOAL), $s['dipakai']);
        if (count($sisa) < $kurang) {
            $s['dipakai'] = [];
            $sisa = array_keys(self::SOAL);
        }
        $bawaan = collect($sisa)->shuffle()->take($kurang);
        $s['dipakai'] = [...$s['dipakai'], ...$bawaan->all()];
        $s['titipan'] = collect($s['titipan'])->whereNotIn('id', $titipan->pluck('id'))->values()->all();
        $soal = $titipan->map(fn ($q) => ['t' => $q['t'], 'titipan' => true])
            ->concat($bawaan->map(fn ($i) => ['t' => self::SOAL[$i], 'titipan' => false]))->shuffle()->values()->all();

        $room->fase('pilih', [
            'paling' => $s, 'soal' => $soal, 'poin' => $pemain->mapWithKeys(fn ($p) => [$p->id => 0])->all(),
            'pilihan' => [], 'hasil' => null, 'riwayat' => [],
        ]);

        return null;
    }

    public static function jumlahRonde(GameRoom $room): int
    {
        return count($room->isi('soal', []));
    }

    public static function soal(GameRoom $room): ?array
    {
        return $room->isi('soal', [])[$room->ronde - 1] ?? null;
    }

    /** Ronde pertama lebih lama: sambil baca cara main. */
    public static function waktuPilih(GameRoom $room): int
    {
        return $room->ronde <= 1 ? self::WAKTU_PILIH + 20 : self::WAKTU_PILIH;
    }

    public static function batas(GameRoom $room): ?Carbon
    {
        return $room->fase_at?->copy()->addSeconds($room->fase === 'pilih' ? self::waktuPilih($room) : self::WAKTU_BUKA);
    }

    /** Pemain yang ikut (masih di room & terdaftar dari awal game). */
    public static function peserta(GameRoom $room): Collection
    {
        $poin = $room->isi('poin', []);

        return $room->aktif()->orderBy('id')->get()->filter(fn ($p) => array_key_exists($p->id, $poin))->values();
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void
    {
        if ($aksi !== 'pilih' || $room->fase !== 'pilih') {
            return;
        }
        $peserta = self::peserta($room);
        if (! $peserta->contains('id', $pemain->id) || ! $peserta->contains('id', $target)) {
            return;
        }
        $data = $room->data;
        $data['pilihan'][$pemain->id] = $target;
        $room->forceFill(['data' => $data])->save();
        if ($peserta->every(fn ($p) => isset($data['pilihan'][$p->id]))) {
            $this->buka($room);
        }
    }

    public function lanjut(GameRoom $room): void
    {
        $room->fase === 'pilih' ? $this->buka($room) : $this->rondeBerikut($room);
    }

    public function periksa(GameRoom $room): void
    {
        if (now()->gte(self::batas($room))) {
            $this->lanjut($room);
        }
    }

    private function buka(GameRoom $room): void
    {
        $data = $room->data;
        $peserta = self::peserta($room)->pluck('id')->all();
        $suara = array_intersect_key($data['pilihan'] ?? [], array_flip($peserta));
        $jumlah = array_count_values($suara);
        arsort($jumlah);
        $max = $jumlah ? max($jumlah) : 0;
        // Semua beda-beda (paling banyak cuma 1 suara) = nggak ada yang kepilih
        $terpilih = $max >= 2 ? array_keys($jumlah, $max, true) : [];
        $kompak = count($jumlah) === 1 && $max >= 3;
        $dapat = [];
        foreach ($suara as $id => $target) {
            if (in_array($target, $terpilih, true)) {
                $dapat[$id] = $kompak ? 2 : 1;
                $data['poin'][$id] = ($data['poin'][$id] ?? 0) + $dapat[$id];
            }
        }
        $data['hasil'] = [
            'suara' => $suara, 'diam' => array_values(array_diff($peserta, array_keys($suara))), 'jumlah' => $jumlah, 'terpilih' => $terpilih, 'dapat' => $dapat,
            'sebab' => ! $suara ? 'kosong' : (! $terpilih ? 'pecah' : ($kompak ? 'kompak' : (count($terpilih) > 1 ? 'seri' : 'terbanyak'))),
        ];
        $data['riwayat'][] = ['t' => self::soal($room)['t'] ?? '', 'terpilih' => $terpilih, 'suara' => $max];
        $data['pilihan'] = [];
        $room->forceFill(['data' => $data]);
        $room->fase('buka');
    }

    private function rondeBerikut(GameRoom $room): void
    {
        $peserta = self::peserta($room);
        if ($room->ronde >= self::jumlahRonde($room) || $peserta->count() < 2) {
            $poin = array_intersect_key($room->isi('poin', []), array_flip($peserta->pluck('id')->all()));
            $max = $poin ? max($poin) : 0;
            $menang = $max > 0 ? array_keys($poin, $max, true) : [];
            $room->selesai($menang ? 'poin' : 'seri', $menang);

            return;
        }
        $room->forceFill(['ronde' => $room->ronde + 1]);
        $room->fase('pilih', ['hasil' => null, 'pilihan' => []]);
    }
}
