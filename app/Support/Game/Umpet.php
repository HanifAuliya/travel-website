<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use App\Models\Photo;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Petak Umpet Kantor: yang sembunyi menyamar jadi barang kantor, pencari nebak barang mana yang palsu.
 * Samaran dipilih pas sembunyi, lalu berubah sendiri tiap JEDA_UBAH detik jadi harus pindah-pindah ruangan.
 * Sekali main satu ronde. Petanya dipilih host (atau acak), pencarinya bergilir tiap main lagi.
 *
 * Fase: sembunyi (pencari tutup mata) → cari → hasil → selesai.
 * Posisi & penyamaran lewat cache (UmpetGerakController), nggak nyentuh database.
 */
class Umpet extends Aturan
{
    public const WAKTU_SEMBUNYI = 45;

    public const WAKTU_CARI = 300;

    public const WAKTU_HASIL = 10;

    /** Salah tebak = pencarinya nggak bisa nangkep dulu sekian detik. */
    public const JEDA_TEBAK = 10;

    /** Pas dicari, samaran berubah sendiri tiap sekian detik (nggak bisa dipilih). */
    public const JEDA_UBAH = 90;

    /** Tiap sekian detik daerah tempat orang sembunyi disorot (gambar aja, tanpa suara). */
    public const JEDA_SOROT = 30;

    /** Tombol Kabur bisa dipakai lagi setelah sekian detik. */
    public const JEDA_KABUR = 9;

    /** Jarak nangkep di server; lebih longgar dari HP (1,9) karena gerakan orang lain kelihatan telat ±1 detik. */
    public const JARAK_TANGKAP = 4.0;

    // ---------------------------------------------------------------- cache: token, posisi, info ronde

    public static function gudang(): Repository
    {
        return Cache::store(config('cache.default') === 'array' ? 'array' : 'file');
    }

    /** Token rahasia buat kirim posisi (cuma dikasih ke HP pemain itu). */
    public static function token(GameRoom $room, int $pemain): string
    {
        $tok = hash_hmac('sha256', "umpet:{$room->id}:$pemain:" . $room->isi('mulai_at', ''), (string) config('app.key'));
        self::gudang()->put("umpet:tok:$tok", [$room->id, $pemain], now()->addHours(6));

        return $tok;
    }

    public static function info(int $room): array
    {
        return self::gudang()->get("umpet:info:$room", []);
    }

    /** Salin keadaan ronde yang dibutuhkan endpoint gerak ke cache. */
    private static function siarkan(GameRoom $room): void
    {
        $d = $room->data;
        self::gudang()->put("umpet:info:{$room->id}", [
            'ronde' => $room->ronde, 'fase' => $room->fase, 'ids' => $d['urutan'], 'pencari' => $d['pencari'],
            'ketemu' => array_keys($d['ketemu']), 'samar' => $d['samar'], 'ukuran' => UmpetPeta::PETA[$d['peta']]['ukuran'],
        ], now()->addHours(6));
    }

    public static function simpanPosisi(int $room, int $pemain, array $pos): void
    {
        self::gudang()->put("umpet:pos:$room:$pemain", $pos, now()->addHours(2));
    }

    /** [pemain_id => ['x','z','a','g','w']] */
    public static function posisi(int $room, array $ids): array
    {
        $hasil = [];
        foreach ($ids as $id) {
            if ($p = self::gudang()->get("umpet:pos:$room:$id")) {
                $hasil[$id] = $p;
            }
        }

        return $hasil;
    }

    // ---------------------------------------------------------------- aturan

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $ids = $pemain->pluck('id')->all();
        // Dibawa ke main berikutnya di room yang sama: pilihan peta host, peta terakhir, dan siapa udah berapa kali jadi pencari
        $sesi = $room->isi('umpet', []) + ['pilih' => null, 'lalu' => null, 'kali' => []];
        $pencari = collect($ids)->shuffle()->sortBy(fn ($id) => $sesi['kali'][$id] ?? 0)->take(count($ids) >= 6 ? 2 : 1)->values()->all();
        foreach ($pencari as $id) {
            $sesi['kali'][$id] = ($sesi['kali'][$id] ?? 0) + 1;
        }
        $peta = isset(UmpetPeta::PETA[$sesi['pilih']]) ? $sesi['pilih'] : collect(array_keys(UmpetPeta::PETA))->reject(fn ($p) => $p === $sesi['lalu'])->random();
        $sesi['lalu'] = $peta;
        $room->forceFill(['data' => array_merge($room->data ?? [], [
            'mulai_at' => now()->toIso8601String(), 'urutan' => $ids, 'pencari' => $pencari, 'peta' => $peta, 'umpet' => $sesi, 'kejadian' => [], 'nomor' => 0,
        ])]);
        $this->siapkanRonde($room);

        return null;
    }

    /** Host milih peta buat main berikutnya (null = acak). */
    public static function pilihPeta(GameRoom $room, ?string $peta): void
    {
        if ($peta === null || isset(UmpetPeta::PETA[$peta])) {
            $room->update(['data' => array_merge($room->data ?? [], ['umpet' => array_merge($room->isi('umpet', []), ['pilih' => $peta])])]);
        }
    }

    /** Foto scrapbook buat dipajang di dinding: tiap main beda, tapi sama buat semua pemain. */
    public static function foto(GameRoom $room, int $maks = 25): array
    {
        return Photo::query()->where('image', 'not like', 'http%')->get(['id', 'updated_at'])
            ->sortBy(fn ($f) => crc32($f->id . $room->isi('mulai_at') . $room->ronde))->take($maks)
            ->map(fn ($f) => route('game.umpet.foto', ['photo' => $f->id, 'v' => $f->updated_at?->timestamp]))->values()->all();
    }

    private function siapkanRonde(GameRoom $room): void
    {
        $d = $room->data;
        ['peta' => $peta, 'pencari' => $pencari] = $d;
        $barang = UmpetPeta::PETA[$peta]['barang'];
        $samar = $berikut = [];
        foreach (array_diff($d['urutan'], $pencari) as $id) {
            $samar[$id] = $barang[array_rand($barang)];
            $berikut[$id] = self::samaranLain($barang, $samar[$id]);
        }
        [$mx, $mz] = UmpetPeta::PETA[$peta]['mulai'];
        foreach ($d['urutan'] as $i => $id) {
            $sudut = 2 * M_PI * $i / count($d['urutan']);
            self::simpanPosisi($room->id, $id, ['x' => round($mx + cos($sudut) * 0.9, 2), 'z' => round($mz + sin($sudut) * 0.9, 2), 'a' => 0, 'g' => 0, 'w' => microtime(true)]);
        }
        $room->fase('sembunyi', [
            'barang' => UmpetPeta::tebar($peta), 'samar' => $samar, 'berikut' => $berikut, 'ubah_ke' => 0, 'ketemu' => [],
            'tebakan' => [], 'boleh_tebak' => [], 'hasil' => null,
        ]);
        self::siarkan($room);
    }

    private static function samaranLain(array $barang, string $kini): string
    {
        return collect($barang)->reject(fn ($j) => $j === $kini)->random();
    }

    public static function lama(string $fase): int
    {
        return ['sembunyi' => self::WAKTU_SEMBUNYI, 'cari' => self::WAKTU_CARI][$fase] ?? self::WAKTU_HASIL;
    }

    public static function batas(GameRoom $room): Carbon
    {
        return $room->fase_at->copy()->addSeconds(self::lama((string) $room->fase));
    }

    /** Yang masih sembunyi: ikut dari awal, belum keluar, bukan pencari, belum ketemu. */
    public static function sembunyi(GameRoom $room): array
    {
        $d = $room->data;

        return array_values(array_diff(array_intersect($d['urutan'], $room->aktif()->pluck('id')->all()), $d['pencari'], array_keys($d['ketemu'])));
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void
    {
        if ($aksi === 'samar') {
            $this->ganti($room, $pemain->id, $isi['jenis'] ?? null);
        } elseif ($aksi === 'tebak' && $target !== null) {
            $this->tebak($room, $pemain->id, $target, ($isi['jenis'] ?? '') === 'orang');
        }
    }

    private function ganti(GameRoom $room, int $id, mixed $jenis): void
    {
        $d = $room->data;
        if ($room->fase !== 'sembunyi' || ! in_array($jenis, UmpetPeta::PETA[$d['peta']]['barang'], true)
            || ! in_array($id, self::sembunyi($room), true) || $d['samar'][$id] === $jenis) {
            return;
        }
        $d['samar'][$id] = $jenis;
        $d['berikut'][$id] = self::samaranLain(UmpetPeta::PETA[$d['peta']]['barang'], $jenis);
        $room->forceFill(['data' => $d])->save();
        self::siarkan($room);
    }

    /** Sudah waktunya berubah? Semua yang masih sembunyi ganti bareng ke bentuk yang sudah diumumkan ke mereka. */
    private function ubahOtomatis(GameRoom $room): void
    {
        $d = $room->data;
        $ke = intdiv((int) $room->fase_at->diffInSeconds(now(), true), self::JEDA_UBAH);
        if ($room->fase !== 'cari' || $ke <= $d['ubah_ke']) {
            return;
        }
        $d['ubah_ke'] = $ke;
        foreach (self::sembunyi($room) as $id) {
            $d['samar'][$id] = $d['berikut'][$id];
            $d['berikut'][$id] = self::samaranLain(UmpetPeta::PETA[$d['peta']]['barang'], $d['samar'][$id]);
        }
        $this->catat($d, ['jenis' => 'ubah']);
        $room->forceFill(['data' => $d])->save();
        self::siarkan($room);
    }

    /** Sisa detik sampai pencari ini boleh nebak lagi. */
    public static function sisaJeda(GameRoom $room, int $id): float
    {
        return max(0, round(($room->isi('boleh_tebak', [])[$id] ?? 0) - now()->getPreciseTimestamp(3) / 1000, 1));
    }

    private function tebak(GameRoom $room, int $id, int $target, bool $orang): void
    {
        $d = $room->data;
        if ($room->fase !== 'cari' || ! in_array($id, $d['pencari'], true) || self::sisaJeda($room, $id) > 0) {
            return;
        }
        if ($orang) {
            if (! in_array($target, self::sembunyi($room), true)) {
                return;
            }
            $pos = self::posisi($room->id, [$id, $target]);
            if (count($pos) < 2 || hypot($pos[$id]['x'] - $pos[$target]['x'], $pos[$id]['z'] - $pos[$target]['z']) > self::JARAK_TANGKAP) {
                return;
            }
            $lama = (int) $room->fase_at->diffInSeconds(now(), true);
            $d['ketemu'][$target] = ['oleh' => $id, 'detik' => $lama, 'jadi' => $d['samar'][$target]];
            $this->catat($d, ['jenis' => 'ketemu', 'oleh' => $id, 'siapa' => $target]);
        } else {
            if (! isset($d['barang'][$target]) || in_array($target, $d['tebakan'], true)) {
                return;
            }
            $d['tebakan'][] = $target;
            $d['boleh_tebak'][$id] = now()->getPreciseTimestamp(3) / 1000 + self::JEDA_TEBAK;
            $this->catat($d, ['jenis' => 'salah', 'oleh' => $id, 'barang' => $target]);
        }
        $room->forceFill(['data' => $d])->save();
        self::siarkan($room);
        $this->cekHabis($room);
    }

    private function catat(array &$d, array $kejadian): void
    {
        $d['nomor']++;
        $d['kejadian'] = array_slice([...$d['kejadian'], ['n' => $d['nomor'], ...$kejadian]], -6);
    }

    /** Ronde beres sebelum waktunya? */
    private function cekHabis(GameRoom $room): void
    {
        $d = $room->data;
        $pencari = array_intersect($d['pencari'], $room->aktif()->pluck('id')->all());
        if (! self::sembunyi($room)) {
            $this->tutupRonde($room, 'habis');
        } elseif (! $pencari) {
            $this->tutupRonde($room, 'kabur');
        }
    }

    private function tutupRonde(GameRoom $room, string $sebab): void
    {
        $selamat = self::sembunyi($room);
        $room->fase('hasil', ['hasil' => ['sebab' => $sebab, 'selamat' => $selamat]]);
        self::siarkan($room);
    }

    public function lanjut(GameRoom $room): void
    {
        if ($room->fase === 'sembunyi') {
            $room->fase('cari');
            self::siarkan($room);
        } elseif ($room->fase === 'cari') {
            $this->tutupRonde($room, 'waktu');
        } else {
            // Ada yang selamat → yang selamat menang. Semua ketemu → pencari menang.
            $selamat = $room->isi('hasil')['selamat'] ?? [];
            $room->selesai($selamat ? 'sembunyi' : 'pencari', array_intersect($selamat ?: $room->isi('pencari', []), $room->aktif()->pluck('id')->all()));
        }
    }

    public function periksa(GameRoom $room): void
    {
        if (now()->gte(self::batas($room))) {
            $this->lanjut($room);
        } elseif ($room->fase !== 'hasil') {
            $this->ubahOtomatis($room);
            $this->cekHabis($room);
        }
    }
}
