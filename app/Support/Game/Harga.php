<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Tebak Harga: muncul barang sehari-hari, semua nebak harganya diam-diam. Paling dekat +2, kedua +1 (kalau penebaknya
 * minimal 3), pas persis bonus +1. Pemain bisa nitip barang sendiri; yang nitip sudah tahu harganya, jadi dia jadi
 * penjualnya: nggak ikut nebak, dan dapat +1 kalau tebakan semua orang meleset lebih dari 10%.
 */
class Harga extends Ringan
{
    public const KUNCI = 'harga';

    public const WAKTU_BUKA = 15;

    public const WAKTU_PILIH = 35;

    public const RONDE = [5, 8, 12];

    public const RONDE_AWAL = 8;

    public const MAKS_HURUF = 50;

    public const MAKS_HARGA = 999_999_999;

    public const EMOJI = ['🍜', '🍗', '🍢', '🧋', '☕', '🍰', '🛵', '👕', '👟', '🎁', '📱', '🏠'];

    /** [barang, emoji, harga]. Harga kira-kira di Indonesia, tiap daerah bisa beda. */
    public const BARANG = [
        ['Seblak komplit seporsi', '🍲', 18000], ['Bakso semangkuk', '🍜', 18000], ['Mi ayam semangkuk', '🍜', 15000], ['Nasi goreng gerobak', '🍳', 17000], ['Nasi padang lauk rendang', '🍛', 27000],
        ['Ayam geprek plus nasi', '🍗', 16000], ['Pecel lele plus nasi', '🐟', 22000], ['Sate ayam 10 tusuk', '🍢', 25000], ['Bubur ayam semangkuk', '🥣', 13000], ['Ketoprak seporsi', '🥗', 16000],
        ['Gado-gado seporsi', '🥗', 18000], ['Soto ayam plus nasi', '🍲', 20000], ['Martabak manis cokelat keju', '🥞', 45000], ['Martabak telur biasa', '🥚', 40000], ['Batagor seporsi', '🥟', 15000],
        ['Cilok seplastik', '🍡', 5000], ['Gorengan satu biji', '🍤', 2000], ['Pisang goreng cokelat keju', '🍌', 17000], ['Es teh manis segelas', '🧊', 5000], ['Es kopi susu gula aren', '☕', 20000],
        ['Boba ukuran sedang', '🧋', 22000], ['Kelapa muda utuh', '🥥', 15000], ['Es krim cone minimarket', '🍦', 9000], ['Donat kentang satu', '🍩', 6000], ['Ayam krispi waralaba plus nasi', '🍗', 36000],
        ['Pizza ukuran sedang', '🍕', 98000], ['Tumpeng mini', '🎂', 35000], ['Kue ulang tahun diameter 20 cm', '🎂', 175000], ['Risol mayo satu', '🥟', 4000], ['Rujak buah sebungkus', '🍍', 12000],
        ['Beras premium 5 kg', '🍚', 76000], ['Minyak goreng 2 liter', '🛢️', 40000], ['Telur ayam 1 kg', '🥚', 30000], ['Gula pasir 1 kg', '🧂', 18500], ['Cabai rawit 1 kg', '🌶️', 65000],
        ['Bawang merah 1 kg', '🧅', 42000], ['Daging sapi 1 kg', '🥩', 135000], ['Ayam potong satu ekor', '🐔', 40000], ['Tempe sepapan', '🫘', 7000], ['Mi instan goreng sebungkus', '🍜', 3500],
        ['Kecap manis isi ulang besar', '🍶', 24000], ['Susu UHT 1 liter', '🥛', 20000], ['Roti tawar sebungkus', '🍞', 17000], ['Kopi saset satu renceng', '☕', 16000], ['Air mineral botol 600 ml', '💧', 4000],
        ['Isi ulang galon di depot', '💧', 6000], ['Galon air bermerek, isi saja', '💧', 22000], ['Gas elpiji 3 kg', '🔥', 22000], ['Gas elpiji 12 kg', '🔥', 200000], ['Sabun mandi batangan', '🧼', 5000],
        ['Sampo botol 170 ml', '🧴', 26000], ['Pasta gigi ukuran besar', '🪥', 15000], ['Detergen bubuk 800 gram', '🧺', 24000], ['Tisu wajah 250 lembar', '🧻', 13000], ['Tabir surya 50 ml', '🧴', 55000],
        ['Sapu ijuk', '🧹', 25000], ['Ember plastik besar', '🪣', 30000], ['Payung lipat', '☂️', 50000], ['Sandal jepit', '🩴', 16000], ['Kaus polos', '👕', 45000],
        ['Sepatu lari kelas pemula', '👟', 550000], ['Jaket ojek online', '🧥', 250000], ['Tas ransel laptop', '🎒', 220000], ['Kacamata minus plus lensa', '👓', 350000], ['Helm standar SNI', '🪖', 280000],
        ['Bensin nonsubsidi 1 liter', '⛽', 12900], ['Ganti oli motor matik', '🛵', 65000], ['Ban luar motor matik', '🛞', 230000], ['Cuci motor', '🧽', 15000], ['Cuci mobil', '🚗', 50000],
        ['Potong rambut di barbershop', '💈', 45000], ['Cuci kiloan per kg', '👚', 7000], ['Tiket bioskop hari biasa', '🎬', 40000], ['Popcorn bioskop sedang', '🍿', 48000], ['Main futsal sewa lapangan 1 jam', '⚽', 130000],
        ['Sewa kos sebulan di kota sedang', '🏠', 850000], ['Paket data 30 GB sebulan', '📶', 85000], ['Wifi rumah 30 Mbps sebulan', '📡', 270000], ['Token listrik paling kecil', '⚡', 20000], ['Kabel cas USB-C', '🔌', 35000],
        ['Powerbank 10.000 mAh', '🔋', 190000], ['Earphone kabel biasa', '🎧', 50000], ['Tetikus nirkabel', '🖱️', 110000], ['Flashdisk 64 GB', '💾', 75000], ['Kipas angin berdiri', '🌀', 280000],
        ['Penanak nasi 1,8 liter', '🍚', 330000], ['Setrika listrik', '👔', 190000], ['Kulkas satu pintu', '🧊', 2100000], ['Mesin cuci dua tabung', '🧺', 1900000], ['AC setengah PK', '❄️', 3300000],
        ['Televisi 32 inci', '📺', 1900000], ['Motor matik baru paling murah', '🛵', 19500000], ['Sepeda lipat', '🚲', 1600000], ['Emas batangan 1 gram', '🥇', 2400000], ['Buku tulis 58 lembar', '📓', 6000],
        ['Pulpen gel', '🖊️', 5000], ['Novel tebal', '📚', 99000], ['Fotokopi selembar', '📄', 300], ['Meterai', '📮', 10000], ['Parkir motor di minimarket', '🅿️', 2000],
        ['Bantal tidur', '🛏️', 60000], ['Kasur busa satu orang', '🛏️', 650000], ['Bunga mawar setangkai', '🌹', 15000], ['Makanan kucing 1 kg', '🐈', 45000], ['Ikan cupang biasa', '🐠', 15000],
    ];

    public static function rupiah(int $n): string
    {
        return 'Rp'.number_format($n, 0, ',', '.');
    }

    /** Titip barang. Mengembalikan pesan kalau ditolak. */
    public static function titip(GameRoom $room, GamePemain $pemain, string $barang, int $harga, string $emoji): ?string
    {
        $barang = Str::limit(trim((string) preg_replace('/\s+/u', ' ', $barang)), self::MAKS_HURUF, '');
        if (mb_strlen($barang) < 2) {
            return 'Tulis dulu nama barangnya ya.';
        }
        if ($harga < 100 || $harga > self::MAKS_HARGA) {
            return 'Harganya minimal Rp100 ya.';
        }

        return self::tambahTitipan($room, $pemain, $barang, ['h' => $harga, 'e' => in_array($emoji, self::EMOJI, true) ? $emoji : '🎁']);
    }

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        [$titipan, $bawaan, $simpan] = self::ambil($room, count(self::BARANG));
        $soal = $titipan->map(fn ($q) => ['t' => $q['t'], 'e' => $q['e'], 'h' => $q['h'], 'oleh' => $q['oleh']])
            ->concat($bawaan->map(fn ($i) => ['t' => self::BARANG[$i][0], 'e' => self::BARANG[$i][1], 'h' => self::BARANG[$i][2], 'oleh' => null]))->shuffle();
        $this->mulaiDengan($room, $pemain, $soal->all(), [self::KUNCI => $simpan]);

        return null;
    }

    public static function waktuPilih(GameRoom $room): float
    {
        return $room->ronde <= 1 ? self::WAKTU_PILIH + 20 : self::WAKTU_PILIH;
    }

    /** Yang nitip barangnya nggak ikut nebak. */
    public static function penjawab(GameRoom $room): Collection
    {
        $penjual = self::soal($room)['oleh'] ?? null;

        return self::peserta($room)->filter(fn ($p) => $p->id !== $penjual)->values();
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void
    {
        if ($aksi === 'tebak' && $room->fase === 'pilih' && $target >= 1 && $target <= self::MAKS_HARGA) {
            $this->jawab($room, $pemain, $target);
        }
    }

    protected function buka(GameRoom $room): void
    {
        $soal = self::soal($room);
        $tebak = self::jawaban($room);
        $jarak = array_map(fn ($h) => abs($h - $soal['h']), $tebak);
        asort($jarak);
        $dapat = $urut = [];
        foreach ($jarak as $id => $d) {
            $peringkat = count(array_filter($jarak, fn ($x) => $x < $d)) + 1;
            $nilai = ($peringkat === 1 ? 2 : ($peringkat === 2 && count($jarak) >= 3 ? 1 : 0)) + ($d === 0 ? 1 : 0);
            if ($nilai) {
                $dapat[$id] = $nilai;
            }
            $urut[] = ['id' => $id, 'h' => $tebak[$id]];
        }
        $penjual = self::peserta($room)->contains('id', $soal['oleh']) ? $soal['oleh'] : null;
        if ($penjual && $jarak && min($jarak) > $soal['h'] * 0.1) {
            $dapat[$penjual] = 1;
        }
        $this->tutup($room, $dapat, ['urut' => $urut, 'penjual' => $penjual], ['t' => $soal['t'], 'e' => $soal['e'], 'h' => $soal['h'], 'id' => $urut[0]['id'] ?? null, 'tebak' => $urut[0]['h'] ?? null]);
    }
}
