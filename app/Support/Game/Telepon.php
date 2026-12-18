<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Telepon Rusak Gambar: tiap orang nulis satu kalimat (= satu "buku"). Bukunya dioper: orang berikut
 * menggambar kalimat itu, berikutnya menebak gambarnya jadi kalimat, lalu digambar lagi, dst. Tiap orang
 * kebagian tiap buku sekali. Di akhir semua buku dibuka satu-satu, semua boleh kasih ❤️; paling banyak ❤️ menang.
 *
 * Fase: isi (langkah 0..n-1) → buka → selesai. Gambar disimpan di cache file (bukan di kolom data room,
 * biar polling tetap ringan); data cuma nyimpan nama berkasnya.
 */
class Telepon extends Aturan
{
    public const WAKTU_TULIS = 60;

    public const WAKTU_GAMBAR = 90;

    public const WAKTU_TEBAK = 45;

    /** Kelonggaran setelah waktu habis (HP ngirim otomatis pas detik terakhir) */
    public const TENGGANG = 4;

    public const MAKS_GAMBAR = 400_000;

    public const CONTOH = [
        'Kucing naik motor bonceng tiga', 'Pak RT joget di atas genteng', 'Hiu makan bakso di pantai', 'Nenek main skateboard ke pasar',
        'Ayam pakai kacamata hitam', 'Gajah nyangkut di pintu angkot', 'Astronot jualan cilok di bulan', 'Pocong lagi antre sembako',
        'Kambing ikut wisuda', 'Robot nangis nonton sinetron', 'Bebek jadi satpam kompleks', 'Durian jatuh ke kepala badak',
    ];

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $urutan = $pemain->shuffle()->pluck('id')->all();
        $room->fase('isi', ['urutan' => $urutan, 'langkah' => 0, 'buku' => array_fill(0, count($urutan), []), 'suka' => [], 'tampil' => [0, 0], 'gambar' => []]);

        return null;
    }

    public static function jumlah(GameRoom $room): int
    {
        return count($room->isi('urutan', []));
    }

    /** Langkah genap = nulis/nebak (teks), ganjil = gambar. */
    public static function jenisLangkah(int $langkah): string
    {
        return $langkah === 0 ? 'tulis' : ($langkah % 2 ? 'gambar' : 'tebak');
    }

    public static function waktu(int $langkah): int
    {
        return ['tulis' => self::WAKTU_TULIS, 'gambar' => self::WAKTU_GAMBAR, 'tebak' => self::WAKTU_TEBAK][self::jenisLangkah($langkah)];
    }

    public static function batas(GameRoom $room): ?\Illuminate\Support\Carbon
    {
        return $room->fase === 'isi' && $room->fase_at ? $room->fase_at->copy()->addSeconds(self::waktu($room->isi('langkah', 0))) : null;
    }

    /** Buku yang sedang dipegang pemain di langkah ini (buku b dipegang urutan ke-(b + langkah) mod n). */
    public static function bukuPemain(GameRoom $room, int $id): ?int
    {
        $i = array_search($id, $room->isi('urutan', []), true);
        if ($i === false) {
            return null;
        }
        $n = self::jumlah($room);

        return (($i - $room->isi('langkah', 0)) % $n + $n) % $n;
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void
    {
        if ($aksi === 'kirim' && $room->fase === 'isi') {
            $this->kirim($room, $pemain, $isi);
        } elseif ($aksi === 'suka' && $room->fase === 'buka') {
            $kunci = (string) ($isi['kunci'] ?? '');
            [$b, $l] = array_map('intval', explode('-', $kunci) + [1 => -1]);
            $entri = $room->isi('buku', [])[$b][$l] ?? null;
            if (! $entri || $entri['oleh'] === $pemain->id || $l > self::bukaSampai($room, $b)) {
                return; // nggak bisa nge-love punya sendiri / yang belum dibuka
            }
            $data = $room->data;
            $daftar = $data['suka'][$kunci] ?? [];
            $data['suka'][$kunci] = in_array($pemain->id, $daftar, true) ? array_values(array_diff($daftar, [$pemain->id])) : [...$daftar, $pemain->id];
            $room->forceFill(['data' => $data])->save();
        }
    }

    private function kirim(GameRoom $room, GamePemain $pemain, array $isi): void
    {
        $b = self::bukuPemain($room, $pemain->id);
        $langkah = $room->isi('langkah', 0);
        if ($b === null || isset($room->isi('buku')[$b][$langkah]) || now()->gt(self::batas($room)->addSeconds(self::TENGGANG))) {
            return;
        }
        if (self::jenisLangkah($langkah) === 'gambar') {
            $png = self::bacaGambar((string) ($isi['gambar'] ?? ''));
            if ($png === null) {
                return;
            }
            $nama = Str::random(20);
            self::gudang()->put(self::kunciGambar($room->id, $nama), $png, now()->addHours(12));
            $entri = ['oleh' => $pemain->id, 'jenis' => 'gambar', 'isi' => $nama];
        } else {
            $teks = Str::of((string) ($isi['teks'] ?? ''))->squish()->limit(80, '')->toString();
            if ($teks === '') {
                return;
            }
            $entri = ['oleh' => $pemain->id, 'jenis' => 'teks', 'isi' => $teks];
        }
        $data = $room->data;
        $data['buku'][$b][$langkah] = $entri;
        $room->forceFill(['data' => $data])->save();
        $this->cekLangkah($room);
    }

    public function lanjut(GameRoom $room): void
    {
        if ($room->fase === 'isi') {
            $this->tutupLangkah($room); // host: kelamaan, lanjut aja
        } elseif ($room->fase === 'buka') {
            $this->bukaBerikut($room);
        }
    }

    public function periksa(GameRoom $room): void
    {
        if ($room->fase === 'isi') {
            $this->cekLangkah($room);
        }
    }

    private function cekLangkah(GameRoom $room): void
    {
        $langkah = $room->isi('langkah', 0);
        $buku = $room->isi('buku', []);
        $aktif = $room->aktif()->pluck('id')->all();
        $belum = collect($room->isi('urutan', []))->filter(function ($id) use ($room, $buku, $langkah, $aktif) {
            return in_array($id, $aktif, true) && ! isset($buku[self::bukuPemain($room, $id)][$langkah]);
        });
        if ($belum->isEmpty() || now()->gt(self::batas($room)->addSeconds(self::TENGGANG))) {
            $this->tutupLangkah($room);
        }
    }

    /** Yang belum ngirim (kabur / telat) diisi pengganti biar rantainya tetap nyambung. */
    private function tutupLangkah(GameRoom $room): void
    {
        $data = $room->data;
        $langkah = $data['langkah'];
        foreach ($data['urutan'] as $i => $id) {
            $b = self::bukuPemain($room, $id);
            if (! isset($data['buku'][$b][$langkah])) {
                $data['buku'][$b][$langkah] = self::jenisLangkah($langkah) === 'gambar'
                    ? ['oleh' => $id, 'jenis' => 'kosong', 'isi' => null]
                    : ['oleh' => $id, 'jenis' => 'teks', 'isi' => $langkah === 0 ? Arr::random(self::CONTOH) : '(nggak sempat nebak 🤷)'];
            }
        }
        $room->forceFill(['data' => $data]);
        if ($langkah + 1 >= count($data['urutan'])) {
            $room->fase('buka', ['tampil' => [0, 0]]);
        } else {
            $room->fase('isi', ['langkah' => $langkah + 1]);
        }
    }

    /** Sampai entri ke berapa buku $b sudah dibuka. */
    public static function bukaSampai(GameRoom $room, int $b): int
    {
        [$bk, $l] = $room->isi('tampil', [0, 0]);

        return $b < $bk ? PHP_INT_MAX : ($b === $bk ? $l : -1);
    }

    private function bukaBerikut(GameRoom $room): void
    {
        [$b, $l] = $room->isi('tampil', [0, 0]);
        $n = self::jumlah($room);
        if ($l + 1 < $n) {
            $room->fase('buka', ['tampil' => [$b, $l + 1]]);
        } elseif ($b + 1 < $n) {
            $room->fase('buka', ['tampil' => [$b + 1, 0]]);
        } else {
            $this->akhiri($room);
        }
    }

    private function akhiri(GameRoom $room): void
    {
        $poin = [];
        foreach ($room->isi('suka', []) as $kunci => $ids) {
            [$b, $l] = array_map('intval', explode('-', $kunci));
            $oleh = $room->isi('buku')[$b][$l]['oleh'] ?? null;
            if ($oleh) {
                $poin[$oleh] = ($poin[$oleh] ?? 0) + count($ids);
            }
        }
        $room->forceFill(['data' => array_merge($room->data, ['poin' => $poin])]);
        $teratas = $poin ? max($poin) : 0;
        $juara = $teratas > 0 ? array_keys(array_filter($poin, fn ($p) => $p === $teratas)) : [];
        $room->selesai($juara ? 'seniman' : 'seri', $juara);
    }

    // ---------------------------------------------------------------- gambar

    public static function gudang(): \Illuminate\Contracts\Cache\Repository
    {
        return Cache::store(config('cache.default') === 'array' ? 'array' : 'file');
    }

    public static function kunciGambar(int $room, string $nama): string
    {
        return "telepon:gambar:$room:$nama";
    }

    /** data:image/png|webp|jpeg;base64,… → byte gambar (dicek beneran gambar), atau null. */
    public static function bacaGambar(string $dataUrl): ?string
    {
        if (! preg_match('#^data:image/(png|webp|jpeg);base64,([A-Za-z0-9+/=]+)$#', $dataUrl, $m)) {
            return null;
        }
        $isi = base64_decode($m[2], true);
        if ($isi === false || strlen($isi) > self::MAKS_GAMBAR || strlen($isi) < 50) {
            return null;
        }
        $tanda = ['png' => "\x89PNG", 'webp' => 'RIFF', 'jpeg' => "\xFF\xD8"][$m[1]];

        return str_starts_with($isi, $tanda) ? $isi : null;
    }
}
