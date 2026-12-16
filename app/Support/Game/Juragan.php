<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Juragan Nusantara: game papan jual-beli kota (gaya Monopoli / Get Rich, tapi desain & aturannya sendiri).
 * Papan 28 kotak keliling. Lempar 2 dadu, beli kota, bangun dari Rumah → Vila → Gedung → Ikon Kota.
 * Mampir ke kota orang → bayar sewa, lalu boleh AMBIL ALIH kotanya (bayar 2× nilai) kecuali sudah jadi Ikon.
 * Punya semua kota satu pulau → sewa 2×. Bangkrut → keluar. Setelah BATAS_PUTARAN, yang paling kaya menang.
 *
 * Semua hitungan di server (dadu juga). Tiap langkah dicatat sebagai "kejadian" supaya semua HP memutar animasi sama.
 */
class Juragan extends Aturan
{
    public const MODAL = 1500;

    public const GAJI = 200;

    public const WAKTU = 30;

    public const BATAS_PUTARAN = 15;

    /** Nama level bangunan (0 = baru tanah/kavling) */
    public const LEVEL = ['Kavling', 'Rumah', 'Vila', 'Gedung', 'Ikon Kota'];

    /** Pengali sewa per level */
    public const SEWA = [0.2, 0.6, 1.2, 2.0, 3.2];

    /** pulau => [nama, warna] */
    public const PULAU = [
        'sumut' => ['Sumatra Utara', '#8E5BB5'],
        'sumsel' => ['Sumatra Selatan', '#4A7FB5'],
        'kalimantan' => ['Kalimantan', '#2BB5B0'],
        'sulawesi' => ['Sulawesi', '#4A7C59'],
        'nusa' => ['Bali & Nusa', '#E8A33D'],
        'jatim' => ['Jawa Timur & Tengah', '#FF6B4A'],
        'jabar' => ['Jawa Barat & Yogya', '#D9483B'],
        'istimewa' => ['Istimewa', '#1E1E1E'],
    ];

    /**
     * Isi kotak papan (indeks 0–27, searah jarum jam dari MULAI di pojok kanan bawah).
     * kota: [jenis, nama, pulau, harga, emoji]; lainnya: [jenis, nama, emoji]
     */
    public const PAPAN = [
        ['mulai', 'MULAI', '🚩'],
        ['kota', 'Medan', 'sumut', 60, '🍜'],
        ['kota', 'Padang', 'sumut', 70, '🍛'],
        ['kejutan', 'Kejutan', '🎁'],
        ['kota', 'Palembang', 'sumsel', 90, '🌉'],
        ['kota', 'Lampung', 'sumsel', 100, '🐘'],
        ['kota', 'Pekanbaru', 'sumsel', 110, '🛢️'],
        ['macet', 'Macet!', '🚧'],
        ['kota', 'Pontianak', 'kalimantan', 130, '🌞'],
        ['kota', 'Banjarmasin', 'kalimantan', 140, '🛶'],
        ['kejutan', 'Kejutan', '🎁'],
        ['kota', 'Balikpapan', 'kalimantan', 150, '🦧'],
        ['kota', 'Makassar', 'sulawesi', 170, '⛵'],
        ['kota', 'Manado', 'sulawesi', 180, '🐠'],
        ['pesta', 'Pesta Rakyat', '🎉'],
        ['kota', 'Lombok', 'nusa', 200, '🏝️'],
        ['kota', 'Labuan Bajo', 'nusa', 210, '🦎'],
        ['kejutan', 'Kejutan', '🎁'],
        ['kota', 'Bali', 'nusa', 220, '🛕'],
        ['kota', 'Surabaya', 'jatim', 240, '🦈'],
        ['kota', 'Semarang', 'jatim', 250, '🏮'],
        ['bandara', 'Bandara', '✈️'],
        ['kota', 'Yogyakarta', 'jabar', 270, '🏯'],
        ['kota', 'Bandung', 'jabar', 280, '🌋'],
        ['kota', 'Bogor', 'jabar', 300, '🌿'],
        ['pajak', 'Pajak', '💸'],
        ['kota', 'Raja Ampat', 'istimewa', 350, '🐋'],
        ['kota', 'Jakarta', 'istimewa', 400, '🗼'],
    ];

    /** Kartu Kejutan: [teks, jenis, nilai] */
    public const KEJUTAN = [
        ['Dapat THR dari kantor!', 'uang', 150],
        ['Juara lomba panjat pinang 🎋', 'uang', 100],
        ['Jualan online laris manis', 'uang', 80],
        ['Ketilang lupa bawa SIM 👮', 'uang', -100],
        ['Bayar parkir liar…', 'uang', -50],
        ['Ulang tahun! Semua kasih angpao', 'angpao', 25],
        ['Kalah taruhan, traktir semua 🍢', 'traktir', 25],
        ['Naik ojek ke MULAI', 'pindah', 0],
        ['Pesawat promo! Terbang ke Bandara', 'pindah', 21],
        ['Kena tilang, mobil ditahan → Macet', 'pindah', 7],
        ['Salah jalan, mundur 3 kotak', 'mundur', 3],
        ['Renovasi! Bayar 20 per bangunan', 'renovasi', 20],
    ];

    // ---------------------------------------------------------------- bantuan papan

    public static function kotak(int $i): array
    {
        $k = self::PAPAN[$i];

        return $k[0] === 'kota'
            ? ['jenis' => 'kota', 'nama' => $k[1], 'pulau' => $k[2], 'harga' => $k[3], 'emoji' => $k[4]]
            : ['jenis' => $k[0], 'nama' => $k[1], 'emoji' => $k[2]];
    }

    /** Letak kotak di grid 8×8 [baris, kolom] (1-based). MULAI kanan bawah, jalan ke kiri, naik, ke kanan, turun. */
    public static function letak(int $i): array
    {
        return match (true) {
            $i <= 7 => [8, 8 - $i],
            $i <= 14 => [8 - ($i - 7), 1],
            $i <= 21 => [1, 1 + ($i - 14)],
            default => [1 + ($i - 21), 8],
        };
    }

    /** Ongkos naik ke level $ke (1–4). */
    public static function ongkosBangun(int $harga, int $ke): int
    {
        return (int) round($harga * ($ke === 4 ? 1.0 : 0.5));
    }

    /** Nilai aset satu kota (harga tanah + semua bangunan). */
    public static function nilai(int $i, int $level): int
    {
        $harga = self::PAPAN[$i][3];
        $total = $harga;
        for ($l = 1; $l <= $level; $l++) {
            $total += self::ongkosBangun($harga, $l);
        }

        return $total;
    }

    public static function sewa(array $data, int $i): int
    {
        $milik = $data['milik'][$i] ?? null;
        if (! $milik) {
            return 0;
        }
        $sewa = (int) round(self::PAPAN[$i][3] * self::SEWA[$milik['level']]);

        return self::kuasaiPulau($data, $milik['pemain'], self::PAPAN[$i][2]) ? $sewa * 2 : $sewa;
    }

    public static function kuasaiPulau(array $data, int $pemain, string $pulau): bool
    {
        foreach (self::PAPAN as $i => $k) {
            if ($k[0] === 'kota' && $k[2] === $pulau && (($data['milik'][$i]['pemain'] ?? null) !== $pemain)) {
                return false;
            }
        }

        return true;
    }

    public static function hargaAmbilAlih(array $data, int $i): int
    {
        return self::nilai($i, $data['milik'][$i]['level'] ?? 0) * 2;
    }

    /** Kekayaan = uang tunai + nilai semua kota. */
    public static function kekayaan(array $data, int $pemain): int
    {
        $total = $data['uang'][$pemain] ?? 0;
        foreach ($data['milik'] ?? [] as $i => $m) {
            if ($m['pemain'] === $pemain) {
                $total += self::nilai((int) $i, $m['level']);
            }
        }

        return $total;
    }

    public static function giliran(GameRoom $room): ?int
    {
        return $room->status === 'main' ? $room->isi('giliran') : null;
    }

    public static function batas(GameRoom $room): ?Carbon
    {
        $mulai = $room->isi('giliran_at');

        return $mulai && $room->status === 'main' ? Carbon::parse($mulai)->addSeconds(self::WAKTU) : null;
    }

    /** Tawaran yang sedang menunggu jawaban pemain giliran: [jenis beli|bangun|ambil, ongkos] atau null. */
    public static function tawaran(array $data): ?array
    {
        return ($data['tahap'] ?? null) === 'tawar' ? $data['tawaran'] : null;
    }

    // ---------------------------------------------------------------- jalannya game

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $urutan = $pemain->pluck('id')->shuffle()->values()->all();
        $room->fase('main', [
            'urutan' => $urutan, 'posisi' => array_fill_keys($urutan, 0), 'uang' => array_fill_keys($urutan, self::MODAL),
            'milik' => [], 'macet' => [], 'terbang' => [], 'bangkrut' => [], 'kas' => 0,
            'giliran' => $urutan[0], 'giliran_at' => now()->toIso8601String(), 'tahap' => 'lempar', 'tawaran' => null,
            'dobel' => 0, 'putaran' => 1, 'seq' => 0, 'kejadian' => null, 'riwayat' => [], 'lelang' => null, 'tukar' => null,
        ]);

        return null;
    }

    public const WAKTU_LELANG = 20;

    public const WAKTU_TUKAR = 25;

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void
    {
        $data = $room->data;
        $id = $pemain->id;
        if (! in_array($id, $data['urutan'], true) || ! empty($data['bangkrut'][$id])) {
            return;
        }
        // Aksi yang boleh dilakukan siapa aja
        if ($aksi === 'auto') {
            $data['auto'][$id] = empty($data['auto'][$id]);
            $room->forceFill(['data' => $data])->save();

            return;
        }
        if ($aksi === 'tawar-lelang') {
            $this->tawarLelang($room, $id, (int) $target);

            return;
        }
        if ($aksi === 'terima-tukar' || $aksi === 'tolak-tukar') {
            if (($data['tukar']['ke'] ?? null) === $id) {
                $this->jawabTukar($room, $aksi === 'terima-tukar');
            }

            return;
        }
        if ($data['giliran'] !== $id) {
            return;
        }
        $tahap = $data['tahap'];
        if ($aksi === 'usul-tukar' && $tahap === 'lempar' && empty($data['tukar'])) {
            $this->usulTukar($room, $id, $isi);
        } elseif ($aksi === 'batal-tukar' && ! empty($data['tukar'])) {
            $data['tukar'] = null;
            $data['giliran_at'] = now()->toIso8601String();
            $room->forceFill(['data' => $data])->save();
        } elseif (! empty($data['tukar'])) {
            return; // lagi nunggu jawaban tukar
        } elseif ($aksi === 'lempar' && in_array($tahap, ['lempar', 'terbang'], true)) {
            $this->lempar($room, $id);
        } elseif ($aksi === 'terbang' && $tahap === 'terbang' && $target !== null && isset(self::PAPAN[$target]) && $target !== 21) {
            $this->terbang($room, $id, $target);
        } elseif ($aksi === 'ya' && $tahap === 'tawar') {
            $this->terimaTawaran($room, $id);
        } elseif ($aksi === 'tidak' && $tahap === 'tawar') {
            $this->tolak($room);
        }
    }

    /** Host: jalankan giliran orang yang kelamaan. */
    public function lanjut(GameRoom $room): void
    {
        $this->otomatis($room);
    }

    public function periksa(GameRoom $room): void
    {
        if (! $room->isi('giliran')) {
            return;
        }
        $aktif = $room->aktif()->pluck('id')->all();
        $data = $room->data;
        $main = array_values(array_filter($data['urutan'], fn ($id) => in_array($id, $aktif, true) && empty($data['bangkrut'][$id])));
        if (count($main) < 2) {
            $this->akhiri($room, $main);

            return;
        }
        $auto = self::pemainAuto($room, $data);
        if (($data['tahap'] ?? null) === 'lelang') {
            if (now()->gte(Carbon::parse($data['lelang']['batas']))) {
                $this->tutupLelang($room);
            } else {
                $this->autoTawarLelang($room, $auto);
            }

            return;
        }
        if (! empty($data['tukar'])) {
            // Yang diajak tukar lagi auto → langsung ditolak (aman, nggak asal tukar)
            if (now()->gte(Carbon::parse($data['tukar']['batas'])) || in_array($data['tukar']['ke'], $auto, true)) {
                $this->jawabTukar($room, false);
            }

            return;
        }
        if (! in_array($data['giliran'], $main, true)) {
            $this->selesaiGiliran($room, $data, true);
        } elseif (in_array($data['giliran'], $auto, true) && now()->gte(Carbon::parse($data['giliran_at'])->addSeconds(self::JEDA_AUTO))) {
            $this->mainAuto($room);
        } elseif (now()->gte(self::batas($room))) {
            $this->otomatis($room);
        }
    }

    // ---------------------------------------------------------------- mode auto

    /** Jeda sebelum pemain auto jalan (biar animasi giliran sebelumnya kelar & yang lain sempat lihat). */
    public const JEDA_AUTO = 4;

    /** Ditinggal lebih dari ini (HP ditutup / pindah aplikasi) → dimainkan otomatis. */
    public const BATAS_DITINGGAL = 45;

    /** Pemain yang dimainkan bot: nyalain mode auto sendiri, atau udah lama nggak buka room-nya. */
    public static function pemainAuto(GameRoom $room, array $data): array
    {
        return $room->aktif()->get()
            ->filter(fn (GamePemain $p) => in_array($p->id, $data['urutan'], true) && empty($data['bangkrut'][$p->id])
                && (! empty($data['auto'][$p->id]) || ! $p->terlihat_at || $p->terlihat_at->lt(now()->subSeconds(self::BATAS_DITINGGAL))))
            ->pluck('id')->all();
    }

    /** Otak bot: lempar, beli/bangun kalau masih ada cadangan, terbang ke kota terbaik yang kebeli. */
    private function mainAuto(GameRoom $room): void
    {
        $data = $room->data;
        $id = $data['giliran'];
        $uang = $data['uang'][$id] ?? 0;
        if ($data['tahap'] === 'tawar' && ($t = $data['tawaran'])) {
            $sisa = $uang - $t['ongkos'];
            $mau = match ($t['jenis']) {
                'beli' => $sisa >= 150,
                'bangun' => $sisa >= 300,
                'ambil' => $sisa >= 600,
                default => false,
            };
            $mau ? $this->terimaTawaran($room, $id) : $this->tolak($room);
        } elseif ($data['tahap'] === 'terbang') {
            $pilihan = collect(self::PAPAN)->keys()
                ->filter(fn ($i) => self::PAPAN[$i][0] === 'kota' && empty($data['milik'][$i]) && self::PAPAN[$i][3] <= $uang - 150)
                ->sortByDesc(fn ($i) => self::PAPAN[$i][3]);
            $pilihan->isNotEmpty() ? $this->terbang($room, $id, $pilihan->first()) : $this->lempar($room, $id, 'auto');
        } else {
            $this->lempar($room, $id, 'auto');
        }
    }

    /** Pemain auto ikut nawar lelang dengan wajar: maksimal ±80% harga asli & tetap nyisain cadangan. */
    private function autoTawarLelang(GameRoom $room, array $auto): void
    {
        $data = $room->data;
        $l = $data['lelang'];
        $harga = self::PAPAN[$l['kotak']][3];
        foreach ($auto as $id) {
            $n = max(10, $l['harga'] + 10);
            if ($l['penawar'] !== $id && $n <= $harga * 0.8 && $n <= ($data['uang'][$id] ?? 0) - 150) {
                $this->tawarLelang($room, $id, $n);

                return; // satu tawaran per cek, biar orang sempat bales
            }
        }
    }

    /** Kelamaan: lempar sendiri / tolak tawaran / batal terbang. */
    private function otomatis(GameRoom $room): void
    {
        $data = $room->data;
        $id = $data['giliran'];
        match ($data['tahap']) {
            'lempar' => $this->lempar($room, $id, 'waktu'),
            'terbang' => $this->lempar($room, $id, 'waktu'),
            'lelang' => null,
            default => $this->tolak($room),
        };
    }

    /** Nggak jadi beli → kotanya dilelang ke semua orang. Nolak bangun / ambil alih → lanjut. */
    private function tolak(GameRoom $room): void
    {
        $data = $room->data;
        $t = $data['tawaran'];
        if (($t['jenis'] ?? null) === 'beli') {
            $data['tahap'] = 'lelang';
            $data['tawaran'] = null;
            $data['lelang'] = ['kotak' => $t['kotak'], 'harga' => 0, 'penawar' => null, 'lagi' => $t['lagi'] ?? false,
                'batas' => now()->addSeconds(self::WAKTU_LELANG)->toIso8601String()];
            $this->catat($data, ['jenis' => 'lelang-mulai', 'pemain' => $data['giliran'], 'kotak' => $t['kotak']], false);
            $room->forceFill(['data' => $data])->save();

            return;
        }
        ($t['lagi'] ?? false) ? $this->lemparLagi($room, $data) : $this->selesaiGiliran($room, $data);
    }

    // ---------------------------------------------------------------- lelang

    private function tawarLelang(GameRoom $room, int $id, int $n): void
    {
        $data = $room->data;
        $l = $data['lelang'] ?? null;
        if (($data['tahap'] ?? null) !== 'lelang' || ! $l || now()->gte(Carbon::parse($l['batas']))) {
            return;
        }
        if ($n < 10 || $n <= $l['harga'] || $n > ($data['uang'][$id] ?? 0)) {
            return;
        }
        $data['lelang']['harga'] = $n;
        $data['lelang']['penawar'] = $id;
        // Ada tawaran baru → waktu ditambah biar yang lain sempat membalas
        $batas = Carbon::parse($l['batas']);
        $data['lelang']['batas'] = max($batas, now()->addSeconds(8))->toIso8601String();
        $room->forceFill(['data' => $data])->save();
    }

    private function tutupLelang(GameRoom $room): void
    {
        $data = $room->data;
        $l = $data['lelang'];
        if ($l['penawar'] && empty($data['milik'][$l['kotak']]) && ($data['uang'][$l['penawar']] ?? 0) >= $l['harga']) {
            $this->catat($data, ['jenis' => 'lelang', 'pemain' => $l['penawar'], 'kotak' => $l['kotak'], 'n' => $l['harga']], false);
            $this->bayar($data, $l['penawar'], null, $l['harga'], 'Menang lelang ' . self::PAPAN[$l['kotak']][1]);
            $data['milik'][$l['kotak']] = ['pemain' => $l['penawar'], 'level' => 0];
        } else {
            $this->catat($data, ['jenis' => 'lelang-sepi', 'pemain' => $data['giliran'], 'kotak' => $l['kotak']], false);
        }
        $data['lelang'] = null;
        $l['lagi'] ? $this->lemparLagi($room, $data) : $this->selesaiGiliran($room, $data);
    }

    // ---------------------------------------------------------------- tukar kota

    /** Usul tukar: $isi = [ke, beri_kota[], beri_uang, minta_kota[], minta_uang]. */
    private function usulTukar(GameRoom $room, int $id, array $isi): void
    {
        $data = $room->data;
        $ke = (int) ($isi['ke'] ?? 0);
        $aktif = $room->aktif()->pluck('id')->all();
        if ($ke === $id || ! in_array($ke, $data['urutan'], true) || ! empty($data['bangkrut'][$ke]) || ! in_array($ke, $aktif, true)) {
            return;
        }
        $kota = fn ($daftar, $pemilik) => collect((array) $daftar)->map(fn ($i) => (int) $i)->unique()
            ->filter(fn ($i) => ($data['milik'][$i]['pemain'] ?? null) === $pemilik)->values()->all();
        $usul = [
            'dari' => $id, 'ke' => $ke,
            'beri_kota' => $kota($isi['beri_kota'] ?? [], $id),
            'minta_kota' => $kota($isi['minta_kota'] ?? [], $ke),
            'beri_uang' => max(0, min((int) ($isi['beri_uang'] ?? 0), $data['uang'][$id])),
            'minta_uang' => max(0, min((int) ($isi['minta_uang'] ?? 0), $data['uang'][$ke])),
            'batas' => now()->addSeconds(self::WAKTU_TUKAR)->toIso8601String(),
        ];
        if (! $usul['beri_kota'] && ! $usul['minta_kota']) {
            return; // tukar harus melibatkan kota
        }
        $data['tukar'] = $usul;
        $data['giliran_at'] = now()->toIso8601String();
        $room->forceFill(['data' => $data])->save();
    }

    private function jawabTukar(GameRoom $room, bool $terima): void
    {
        $data = $room->data;
        $t = $data['tukar'];
        $sah = $terima
            && collect($t['beri_kota'])->every(fn ($i) => ($data['milik'][$i]['pemain'] ?? null) === $t['dari'])
            && collect($t['minta_kota'])->every(fn ($i) => ($data['milik'][$i]['pemain'] ?? null) === $t['ke'])
            && $data['uang'][$t['dari']] >= $t['beri_uang'] && $data['uang'][$t['ke']] >= $t['minta_uang'];
        if ($sah) {
            $this->catat($data, ['jenis' => 'tukar', 'pemain' => $t['dari'], 'ke' => $t['ke'], 'beri' => $t['beri_kota'], 'minta' => $t['minta_kota']], false);
            foreach ($t['beri_kota'] as $i) {
                $data['milik'][$i]['pemain'] = $t['ke'];
            }
            foreach ($t['minta_kota'] as $i) {
                $data['milik'][$i]['pemain'] = $t['dari'];
            }
            $this->bayar($data, $t['dari'], $t['ke'], $t['beri_uang'], 'Uang tukar kota');
            $this->bayar($data, $t['ke'], $t['dari'], $t['minta_uang'], 'Uang tukar kota');
        } else {
            $this->catat($data, ['jenis' => 'tolak-tukar', 'pemain' => $t['ke'], 'ke' => $t['dari']], false);
        }
        $data['tukar'] = null;
        $data['giliran_at'] = now()->toIso8601String();
        $room->forceFill(['data' => $data])->save();
    }

    // ---------------------------------------------------------------- langkah-langkah

    /** Lempar 2 dadu. $dadu bisa diisi buat test. */
    public function lempar(GameRoom $room, int $id, string $sebab = 'lempar', ?array $dadu = null): void
    {
        $data = $room->data;
        $dadu ??= [random_int(1, 6), random_int(1, 6)];
        $dobel = $dadu[0] === $dadu[1];
        $data['dobel'] = $dobel ? $data['dobel'] + 1 : 0;
        $data['terbang'][$id] = false;
        $this->catat($data, ['jenis' => 'lempar', 'pemain' => $id, 'dadu' => $dadu, 'sebab' => $sebab]);
        $data = $this->jalan($data, $id, $dadu[0] + $dadu[1]);
        $this->setelahMendarat($room, $data, $id, $dobel && $data['dobel'] < 3);
    }

    private function terbang(GameRoom $room, int $id, int $ke): void
    {
        $data = $room->data;
        $dari = $data['posisi'][$id];
        $data['terbang'][$id] = false;
        $this->catat($data, ['jenis' => 'terbang', 'pemain' => $id]);
        $gajian = $ke < $dari && $ke !== 0;
        $data['posisi'][$id] = $ke;
        $this->tambahLangkah($data, ['pemain' => $id, 'dari' => $dari, 'ke' => $ke, 'terbang' => true]);
        if ($gajian || $ke === 0) {
            $this->ubahUang($data, $id, self::GAJI, 'Gaji lewat MULAI');
        }
        $this->setelahMendarat($room, $data, $id, false);
    }

    /** Maju $n kotak (negatif = mundur), gajian kalau lewat MULAI. */
    private function jalan(array $data, int $id, int $n): array
    {
        $dari = $data['posisi'][$id];
        $langkah = [];
        $pos = $dari;
        for ($i = 0; $i < abs($n); $i++) {
            $pos = ($pos + ($n > 0 ? 1 : -1) + 28) % 28;
            $langkah[] = $pos;
            if ($n > 0 && $pos === 0) {
                $this->ubahUang($data, $id, self::GAJI, 'Gaji lewat MULAI', 'mulai');
            }
        }
        $data['posisi'][$id] = $pos;
        $this->tambahLangkah($data, ['pemain' => $id, 'dari' => $dari, 'langkah' => $langkah, 'ke' => $pos]);

        return $data;
    }

    /** Selesaikan efek kotak tempat mendarat. */
    private function setelahMendarat(GameRoom $room, array $data, int $id, bool $lagi, int $dalam = 0): void
    {
        $i = $data['posisi'][$id];
        $k = self::kotak($i);
        $tawaran = null;

        if ($k['jenis'] === 'kota') {
            $milik = $data['milik'][$i] ?? null;
            if (! $milik) {
                if ($data['uang'][$id] >= $k['harga']) {
                    $tawaran = ['jenis' => 'beli', 'kotak' => $i, 'ongkos' => $k['harga']];
                }
            } elseif ($milik['pemain'] === $id) {
                $ke = $milik['level'] + 1;
                if ($ke <= 4 && $data['uang'][$id] >= self::ongkosBangun($k['harga'], $ke)) {
                    $tawaran = ['jenis' => 'bangun', 'kotak' => $i, 'ongkos' => self::ongkosBangun($k['harga'], $ke), 'level' => $ke];
                }
            } elseif (empty($data['bangkrut'][$milik['pemain']])) {
                $sewa = self::sewa($data, $i);
                $this->bayar($data, $id, $milik['pemain'], $sewa, 'Sewa ' . $k['nama']);
                if (empty($data['bangkrut'][$id]) && $milik['level'] < 4 && $data['uang'][$id] >= self::hargaAmbilAlih($data, $i)) {
                    $tawaran = ['jenis' => 'ambil', 'kotak' => $i, 'ongkos' => self::hargaAmbilAlih($data, $i)];
                }
            }
        } elseif ($k['jenis'] === 'pajak') {
            $n = max(50, (int) round($data['uang'][$id] * 0.1 / 10) * 10);
            $this->bayar($data, $id, null, $n, 'Pajak');
            $data['kas'] += $n;
        } elseif ($k['jenis'] === 'pesta') {
            if ($data['kas'] > 0) {
                $this->ubahUang($data, $id, $data['kas'], 'Dapat kas Pesta Rakyat', 'pesta');
                $data['kas'] = 0;
            }
        } elseif ($k['jenis'] === 'macet') {
            $data['macet'][$id] = 1;
            $lagi = false;
            $this->catat($data, ['jenis' => 'masuk-macet', 'pemain' => $id], false);
        } elseif ($k['jenis'] === 'bandara') {
            $data['terbang'][$id] = true;
            $lagi = false;
        } elseif ($k['jenis'] === 'kejutan' && $dalam === 0) {
            $kartu = self::KEJUTAN[array_rand(self::KEJUTAN)];
            $this->catat($data, ['jenis' => 'kejutan', 'pemain' => $id, 'teks' => $kartu[0]], false);
            [$teks, $jenis, $nilai] = $kartu;
            $lain = array_filter($data['urutan'], fn ($p) => $p !== $id && empty($data['bangkrut'][$p]));
            if ($jenis === 'uang') {
                $nilai > 0 ? $this->ubahUang($data, $id, $nilai, $teks) : $this->bayar($data, $id, null, -$nilai, $teks);
            } elseif ($jenis === 'angpao') {
                foreach ($lain as $p) {
                    $this->bayar($data, $p, $id, $nilai, 'Angpao');
                }
            } elseif ($jenis === 'traktir') {
                foreach ($lain as $p) {
                    $this->bayar($data, $id, $p, $nilai, 'Traktiran');
                }
            } elseif ($jenis === 'renovasi') {
                $n = collect($data['milik'])->where('pemain', $id)->sum('level') * $nilai;
                if ($n > 0) {
                    $this->bayar($data, $id, null, $n, 'Renovasi');
                }
            } elseif ($jenis === 'pindah' || $jenis === 'mundur') {
                if ($jenis === 'mundur') {
                    $data = $this->jalan($data, $id, -$nilai);
                } else {
                    $maju = ($nilai - $data['posisi'][$id] + 28) % 28;
                    $data = $this->jalan($data, $id, $maju === 0 ? 28 : $maju);
                }
                if (empty($data['bangkrut'][$id])) {
                    $this->setelahMendarat($room, $data, $id, $lagi && $nilai !== 7, $dalam + 1);

                    return;
                }
            }
        }

        if (! empty($data['bangkrut'][$id])) {
            $this->selesaiGiliran($room, $data);

            return;
        }
        if ($tawaran) {
            $data['tahap'] = 'tawar';
            $data['tawaran'] = $tawaran + ['lagi' => $lagi];
            $data['giliran_at'] = now()->toIso8601String();
            $room->forceFill(['data' => $data])->save();

            return;
        }
        $lagi ? $this->lemparLagi($room, $data) : $this->selesaiGiliran($room, $data);
    }

    private function terimaTawaran(GameRoom $room, int $id): void
    {
        $data = $room->data;
        $t = $data['tawaran'];
        $i = $t['kotak'];
        if ($data['uang'][$id] < $t['ongkos']) {
            $this->selesaiGiliran($room, $data);

            return;
        }
        $nama = self::PAPAN[$i][1];
        if ($t['jenis'] === 'beli') {
            $this->bayar($data, $id, null, $t['ongkos'], 'Beli ' . $nama);
            $data['milik'][$i] = ['pemain' => $id, 'level' => 0];
        } elseif ($t['jenis'] === 'bangun') {
            $this->bayar($data, $id, null, $t['ongkos'], 'Bangun ' . self::LEVEL[$t['level']] . ' di ' . $nama);
            $data['milik'][$i]['level'] = $t['level'];
        } elseif ($t['jenis'] === 'ambil') {
            $lama = $data['milik'][$i]['pemain'];
            $this->bayar($data, $id, $lama, $t['ongkos'], 'Ambil alih ' . $nama);
            $data['milik'][$i]['pemain'] = $id;
        }
        $this->catat($data, ['jenis' => $t['jenis'], 'pemain' => $id, 'kotak' => $i, 'level' => $data['milik'][$i]['level']], false);
        $t['lagi'] ? $this->lemparLagi($room, $data) : $this->selesaiGiliran($room, $data);
    }

    private function lemparLagi(GameRoom $room, array $data): void
    {
        $data['tahap'] = 'lempar';
        $data['tawaran'] = null;
        $data['giliran_at'] = now()->toIso8601String();
        $data['kejadian']['lagi'] = true;
        $room->forceFill(['data' => $data])->save();
    }

    /**
     * Berapa giliran orang lain lagi sampai pemain yang kena macet bisa jalan: sisa giliran yang lagi jalan,
     * orang-orang sebelum dia, giliran dia yang hangus, lalu satu putaran orang lain. Null kalau nggak kena macet.
     */
    public static function sisaMacet(array $data, array $main, int $pemain): ?int
    {
        if (empty($data['macet'][$pemain]) || ! in_array($pemain, $main, true)) {
            return null;
        }
        $main = array_values($main);
        $m = count($main);
        $g = array_search($data['giliran'], $main, true);
        $p = array_search($pemain, $main, true);
        if ($g === false || $g === $p) {
            return $m - 1;
        }
        $antara = ($p - $g - 1 + $m) % $m;

        return 1 + $antara + ($m - 1);
    }

    /** Ganti giliran ke pemain berikutnya (lewati yang bangkrut/keluar, yang kena macet kehilangan 1 giliran). */
    private function selesaiGiliran(GameRoom $room, array $data, bool $paksa = false): void
    {
        $aktif = $room->aktif()->pluck('id')->all();
        $urutan = $data['urutan'];
        $n = count($urutan);
        $i = array_search($data['giliran'], $urutan, true);
        $berikut = null;
        for ($l = 1; $l <= $n * 2; $l++) {
            $j = ($i + $l) % $n;
            $calon = $urutan[$j];
            if ($j === 0) {
                $data['putaran']++;
            }
            if (! in_array($calon, $aktif, true) || ! empty($data['bangkrut'][$calon])) {
                continue;
            }
            if (! empty($data['macet'][$calon])) {
                $data['macet'][$calon] = 0; // kena macet: giliran ini hangus
                $this->catat($data, ['jenis' => 'macet', 'pemain' => $calon], false);

                continue;
            }
            $berikut = $calon;
            break;
        }

        $main = array_values(array_filter($urutan, fn ($id) => in_array($id, $aktif, true) && empty($data['bangkrut'][$id])));
        if (! $berikut || count($main) < 2 || $data['putaran'] > self::BATAS_PUTARAN) {
            $room->forceFill(['data' => $data]);
            $this->akhiri($room, $main);

            return;
        }
        $data['giliran'] = $berikut;
        $data['tahap'] = ! empty($data['terbang'][$berikut]) ? 'terbang' : 'lempar';
        $data['tawaran'] = null;
        $data['dobel'] = 0;
        $data['giliran_at'] = now()->toIso8601String();
        $room->forceFill(['data' => $data])->save();
    }

    /** Yang paling kaya di antara yang masih main menang. */
    private function akhiri(GameRoom $room, array $main): void
    {
        $data = $room->data;
        $kaya = collect($main)->sortByDesc(fn ($id) => self::kekayaan($data, $id))->values();
        $room->selesai('pemain', $kaya->isEmpty() ? [] : [$kaya[0]]);
    }

    // ---------------------------------------------------------------- uang

    private function ubahUang(array &$data, int $id, int $n, string $ket, string $jenis = 'uang'): void
    {
        $data['uang'][$id] += $n;
        $data['kejadian']['uang'][] = ['ke' => $id, 'n' => $n, 'ket' => $ket, 'jenis' => $jenis];
    }

    /** $dari bayar $n ke $ke (null = bank). Uang kurang → jual kota termurah separuh harga; masih kurang → bangkrut. */
    private function bayar(array &$data, int $dari, ?int $ke, int $n, string $ket): void
    {
        if ($n <= 0) {
            return;
        }
        while ($data['uang'][$dari] < $n) {
            $punya = collect($data['milik'])->filter(fn ($m) => $m['pemain'] === $dari)
                ->sortBy(fn ($m, $i) => self::nilai((int) $i, $m['level']));
            if ($punya->isEmpty()) {
                break;
            }
            $i = (int) $punya->keys()->first();
            $hasil = intdiv(self::nilai($i, $punya->first()['level']), 2);
            unset($data['milik'][$i]);
            $data['uang'][$dari] += $hasil;
            $data['kejadian']['jual'][] = ['pemain' => $dari, 'kotak' => $i, 'n' => $hasil];
        }
        $dibayar = min($n, max(0, $data['uang'][$dari]));
        $data['uang'][$dari] -= $n;
        $data['kejadian']['uang'][] = ['dari' => $dari, 'ke' => $ke, 'n' => $n, 'ket' => $ket, 'jenis' => 'bayar'];
        if ($ke !== null) {
            $data['uang'][$ke] += $dibayar;
        }
        if ($data['uang'][$dari] < 0) {
            $data['uang'][$dari] = 0;
            $data['bangkrut'][$dari] = true;
            $data['kejadian']['bangkrut'] = $dari;
        }
    }

    // ---------------------------------------------------------------- catatan kejadian (buat animasi)

    /** Mulai kejadian baru ($baru) atau tambahkan info ke kejadian yang sedang berjalan. */
    private function catat(array &$data, array $isi, bool $baru = true): void
    {
        if ($baru || ! $data['kejadian']) {
            $data['seq']++;
            $data['kejadian'] = ['id' => $data['seq'], 'seq' => $data['seq'], 'at' => now()->toIso8601String(), 'jalan' => [], 'uang' => [], 'info' => []] + $isi;
        } else {
            $data['kejadian']['seq'] = ++$data['seq'];
            $data['kejadian']['at'] = now()->toIso8601String();
            $data['kejadian']['info'][] = $isi;
        }
        array_unshift($data['riwayat'], $isi);
        $data['riwayat'] = array_slice($data['riwayat'], 0, 8);
    }

    private function tambahLangkah(array &$data, array $langkah): void
    {
        $data['kejadian']['jalan'][] = $langkah;
    }
}
