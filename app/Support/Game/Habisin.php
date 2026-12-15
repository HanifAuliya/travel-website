<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Habisin!: game kartu buang-cocokkan. Tiap orang pegang 7 kartu; buang kartu yang warnanya atau nilainya
 * sama dengan kartu teratas, atau kartu Bebas. Nggak punya? Ambil satu. Yang pertama habis kartunya menang.
 *
 * Dek 104 kartu (id 0–103, isinya dihitung dari id): 4 warna × (1–9 dua kali + Lompat, Balik, +2 masing-masing dua),
 * ditambah 4 Bebas & 4 Bebas +4. Tangan tiap orang disimpan di data room dan cuma digambar di HP pemiliknya.
 * Sisa satu kartu wajib teriak "Sisa satu!"; kalau lupa dan ketahuan orang lain → ambil 2.
 */
class Habisin extends Aturan
{
    public const KARTU_AWAL = 7;

    public const WAKTU_GILIRAN = 40;

    /** warna => [nama, emoji, kelas latar] */
    public const WARNA = [
        'sambal' => ['Sambal', '🌶️', 'bg-sunset-500'],
        'daun' => ['Daun', '🌿', 'bg-sage-600'],
        'mentari' => ['Mentari', '☀️', 'bg-mustard-400'],
        'ombak' => ['Ombak', '🌊', 'bg-[#4A7FB5]'],
    ];

    /** nilai kartu aksi => [label pendek, emoji, nama lengkap] */
    public const AKSI = [
        'lompat' => ['⦸', '⏭️', 'Lompat'],
        'balik' => ['⇄', '🔁', 'Balik arah'],
        'tambah2' => ['+2', '✌️', 'Tambah 2'],
        'bebas' => ['★', '🎨', 'Bebas'],
        'bebas4' => ['+4', '💥', 'Bebas +4'],
    ];

    // ---------------------------------------------------------------- kartu

    /** Isi kartu dari id-nya: ['warna' => warna|null, 'nilai' => '1'…'9'|lompat|balik|tambah2|bebas|bebas4]. */
    public static function kartu(int $id): array
    {
        if ($id >= 96) {
            return ['warna' => null, 'nilai' => $id < 100 ? 'bebas' : 'bebas4'];
        }
        $warna = array_keys(self::WARNA)[intdiv($id, 24)];
        $i = $id % 24;
        $nilai = $i < 18 ? (string) ($i % 9 + 1) : ['lompat', 'balik', 'tambah2'][intdiv($i - 18, 2)];

        return ['warna' => $warna, 'nilai' => $nilai];
    }

    /** Boleh dibuang di atas kartu teratas (dengan warna aktif $warna)? */
    public static function cocok(int $id, int $atas, string $warna): bool
    {
        $k = self::kartu($id);

        return $k['warna'] === null || $k['warna'] === $warna || $k['nilai'] === self::kartu($atas)['nilai'];
    }

    public static function giliran(GameRoom $room): ?int
    {
        return $room->status === 'main' ? $room->isi('giliran') : null;
    }

    public static function batas(GameRoom $room): ?Carbon
    {
        $mulai = $room->isi('giliran_at');

        return $mulai && $room->status === 'main' ? Carbon::parse($mulai)->addSeconds(self::WAKTU_GILIRAN) : null;
    }

    /** Kartu di tangan pemain (urut warna lalu nilai biar enak dilihat). */
    public static function tangan(GameRoom $room, int $pemain): array
    {
        $kartu = $room->isi('tangan', [])[$pemain] ?? [];
        sort($kartu);

        return $kartu;
    }

    // ---------------------------------------------------------------- jalannya game

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $dek = range(0, 103);
        shuffle($dek);
        $tangan = [];
        foreach ($pemain as $p) {
            $tangan[$p->id] = array_splice($dek, 0, self::KARTU_AWAL);
        }
        // Kartu pembuka harus kartu angka
        $i = collect($dek)->search(fn ($id) => ctype_digit(self::kartu($id)['nilai']));
        [$atas] = array_splice($dek, $i, 1);

        $urutan = $pemain->pluck('id')->shuffle()->values()->all();
        $room->fase('main', [
            'dek' => $dek, 'buang' => [$atas], 'tangan' => $tangan, 'warna' => self::kartu($atas)['warna'],
            'urutan' => $urutan, 'arah' => 1, 'giliran' => $urutan[0], 'giliran_at' => now()->toIso8601String(),
            'sudah_ambil' => false, 'teriak' => [], 'lupa' => null, 'kejadian' => null, 'seq' => 0,
        ]);

        return null;
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target): void
    {
        if (! array_key_exists($pemain->id, $room->isi('tangan', []))) {
            return; // masuk belakangan: nonton dulu
        }
        $giliranku = $room->isi('giliran') === $pemain->id;

        if ($aksi === 'main' || str_starts_with($aksi, 'main-')) {
            $warna = str_starts_with($aksi, 'main-') ? substr($aksi, 5) : null;
            if ($giliranku && $target !== null) {
                $this->buang($room, $pemain->id, $target, $warna);
            }
        } elseif ($aksi === 'ambil' && $giliranku && ! $room->isi('sudah_ambil')) {
            $this->ambilGiliran($room, $pemain->id);
        } elseif ($aksi === 'lewat' && $giliranku && $room->isi('sudah_ambil')) {
            $this->kejadian($room, 'lewat', $pemain->id);
            $this->majukan($room);
        } elseif ($aksi === 'sisa1') {
            $this->teriak($room, $pemain->id);
        } elseif ($aksi === 'tangkap' && $room->isi('lupa') && $room->isi('lupa') !== $pemain->id) {
            $kena = $room->isi('lupa');
            $data = $this->ambilKartu($room->data, $kena, 2);
            $data['lupa'] = null;
            $room->forceFill(['data' => $data]);
            $this->kejadian($room, 'tangkap', $pemain->id, ['target' => $kena, 'n' => 2]);
            $room->save();
        }
    }

    /** Host: lewati giliran orang yang kelamaan (dia ambil 1 kartu dulu kalau belum). */
    public function lanjut(GameRoom $room): void
    {
        $this->lewatiPaksa($room);
    }

    public function periksa(GameRoom $room): void
    {
        $id = $room->isi('giliran');
        if (! $id) {
            return;
        }
        $aktif = $room->aktif()->pluck('id')->all();
        $masihMain = array_values(array_intersect($room->isi('urutan', []), $aktif));
        if (count($masihMain) < 2) {
            // Yang lain keluar semua → sisa satu orang menang
            $room->selesai('pemain', $masihMain);

            return;
        }
        if (! in_array($id, $aktif, true) || now()->gte(self::batas($room))) {
            $this->lewatiPaksa($room);
        }
    }

    // ---------------------------------------------------------------- langkah-langkah

    private function buang(GameRoom $room, int $id, int $kartu, ?string $warna): void
    {
        $data = $room->data;
        $tangan = $data['tangan'][$id] ?? [];
        $atas = end($data['buang']);
        if (! in_array($kartu, $tangan, true) || ! self::cocok($kartu, $atas, $data['warna'])) {
            return;
        }
        $k = self::kartu($kartu);
        if ($k['warna'] === null && ! isset(self::WARNA[$warna])) {
            return; // kartu Bebas wajib pilih warna
        }

        $data['tangan'][$id] = array_values(array_diff($tangan, [$kartu]));
        $data['buang'][] = $kartu;
        $data['warna'] = $k['warna'] ?? $warna;
        if ($data['lupa'] && $data['lupa'] !== $id) {
            $data['lupa'] = null; // kesempatan nangkap sudah lewat
        }
        $sisa = count($data['tangan'][$id]);
        if ($sisa === 1 && empty($data['teriak'][$id])) {
            $data['lupa'] = $id;
        }
        unset($data['teriak'][$id]);
        $room->forceFill(['data' => $data]);

        if ($sisa === 0) {
            $this->kejadian($room, 'menang', $id, ['kartu' => $kartu]);
            $room->selesai('pemain', [$id]);

            return;
        }

        $tambahan = ['kartu' => $kartu, 'warna' => $data['warna']];
        $lompati = false;
        if ($k['nilai'] === 'balik') {
            $data['arah'] = -$data['arah'];
            $room->forceFill(['data' => $data]);
            $lompati = $this->jumlahMain($room) === 2; // berdua: Balik = Lompat
        } elseif ($k['nilai'] === 'lompat') {
            $lompati = true;
        } elseif (in_array($k['nilai'], ['tambah2', 'bebas4'], true)) {
            $korban = $this->berikutnya($room, $id);
            $n = $k['nilai'] === 'tambah2' ? 2 : 4;
            $room->forceFill(['data' => $this->ambilKartu($room->data, $korban, $n)]);
            $tambahan += ['target' => $korban, 'n' => $n];
            $lompati = true;
        }
        if ($lompati && ! isset($tambahan['target'])) {
            $tambahan['target'] = $this->berikutnya($room, $id);
        }
        $this->kejadian($room, 'buang', $id, $tambahan);
        $this->majukan($room, $lompati);
    }

    private function ambilGiliran(GameRoom $room, int $id): void
    {
        $data = $room->data;
        if ($data['lupa'] && $data['lupa'] !== $id) {
            $data['lupa'] = null;
        }
        $sebelum = $data['tangan'][$id] ?? [];
        $data = $this->ambilKartu($data, $id, 1);
        $baru = array_values(array_diff($data['tangan'][$id], $sebelum));
        $data['sudah_ambil'] = true;
        $room->forceFill(['data' => $data]);
        $this->kejadian($room, 'ambil', $id, ['n' => 1]);

        // Kartu yang diambil nggak bisa dibuang → giliran langsung lewat
        $bisa = $baru && self::cocok($baru[0], end($data['buang']), $data['warna']);
        if (! $bisa) {
            $this->majukan($room);

            return;
        }
        $room->save();
    }

    private function teriak(GameRoom $room, int $id): void
    {
        $data = $room->data;
        $jumlah = count($data['tangan'][$id] ?? []);
        if ($data['lupa'] === $id) {
            $data['lupa'] = null; // keburu ingat sebelum ketangkep
        } elseif ($jumlah <= 2) {
            $data['teriak'][$id] = true;
        } else {
            return;
        }
        $room->forceFill(['data' => $data]);
        $this->kejadian($room, 'teriak', $id);
        $room->save();
    }

    private function lewatiPaksa(GameRoom $room): void
    {
        $id = $room->isi('giliran');
        if (! $id) {
            return;
        }
        if (! $room->isi('sudah_ambil') && $room->aktif()->whereKey($id)->exists()) {
            $room->forceFill(['data' => $this->ambilKartu($room->data, $id, 1)]);
        }
        $this->kejadian($room, 'waktu', $id);
        $this->majukan($room);
    }

    /** Pindah giliran ke orang berikutnya (atau lompati satu orang). */
    private function majukan(GameRoom $room, bool $lompati = false): void
    {
        $id = $this->berikutnya($room, $room->isi('giliran'));
        if ($lompati) {
            $id = $this->berikutnya($room, $id);
        }
        $room->forceFill(['data' => array_merge($room->data, [
            'giliran' => $id, 'giliran_at' => now()->toIso8601String(), 'sudah_ambil' => false,
        ])])->save();
    }

    private function berikutnya(GameRoom $room, int $dari): int
    {
        $urutan = $room->isi('urutan', []);
        $aktif = $room->aktif()->pluck('id')->all();
        $n = count($urutan);
        $i = array_search($dari, $urutan, true);
        for ($langkah = 1; $langkah <= $n; $langkah++) {
            $calon = $urutan[(($i + $langkah * $room->isi('arah', 1)) % $n + $n) % $n];
            if (in_array($calon, $aktif, true)) {
                return $calon;
            }
        }

        return $dari;
    }

    private function jumlahMain(GameRoom $room): int
    {
        return count(array_intersect($room->isi('urutan', []), $room->aktif()->pluck('id')->all()));
    }

    /** Ambil $n kartu dari dek ke tangan pemain; dek habis → tumpukan buangan (kecuali teratas) dikocok jadi dek. */
    private function ambilKartu(array $data, int $id, int $n): array
    {
        for ($i = 0; $i < $n; $i++) {
            if (! $data['dek']) {
                $atas = array_pop($data['buang']);
                $data['dek'] = $data['buang'];
                shuffle($data['dek']);
                $data['buang'] = [$atas];
                if (! $data['dek']) {
                    break; // semua kartu lagi dipegang orang
                }
            }
            $data['tangan'][$id][] = array_pop($data['dek']);
        }

        return $data;
    }

    /** Catat kejadian terakhir (buat animasi & banner di semua HP). */
    private function kejadian(GameRoom $room, string $jenis, int $pemain, array $lain = []): void
    {
        $seq = $room->isi('seq', 0) + 1;
        $room->forceFill(['data' => array_merge($room->data, [
            'seq' => $seq,
            'kejadian' => ['seq' => $seq, 'jenis' => $jenis, 'pemain' => $pemain, 'at' => now()->toIso8601String()] + $lain,
        ])]);
    }
}
