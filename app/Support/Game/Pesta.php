<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use App\Models\Harapan;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Malam Tahun Baru: tempat nongkrong 3D di tepi danau. Nggak ada yang menang, siapa pun boleh masuk kapan aja.
 *
 * Pergantian tahunnya jam 12 malam WITA, tapi host boleh majuin/mundurin (ada yang nggak kuat begadang): jam di taman ikut geser jadi 00.00.
 * Posisi, kejadian (kembang api, lampion, piano), dan lilin lewat cache; harapan disimpan di tabel sendiri.
 * Fase: main → selesai (host yang nutup, atau setelah LAMA jam).
 */
class Pesta extends Aturan
{
    public const ZONA = 'Asia/Makassar';

    /** Lama pertunjukan kembang api (detik), sama dengan LAMA di pesta-langit.js */
    public const PERTUNJUKAN = 190;

    /** Host mutar ulang: hitung mundurnya segini dulu */
    public const ABA = 12;

    /** Taman nutup sendiri setelah buka segini jam, tapi paling cepat SISA jam setelah kembang apinya */
    public const LAMA = 10;

    public const SISA = 3;

    public const LILIN = 24;

    public const BEBEK = 4;

    /** kejadian => boleh lewat berapa sering per orang (detik) */
    public const KEJADIAN = ['kembang' => 0.7, 'lampion' => 2, 'lilin' => 0.15, 'nada' => 0, 'bebek' => 0, 'foto' => 3];

    /** Hewan => warnanya. Kuning cuma buat naganya Layali. */
    public const HEWAN = ['kelinci' => '#F29BBB', 'kucing' => '#F28A5B', 'katak' => '#55B97C', 'beruang' => '#A9774F', 'koala' => '#8FA6C4', 'hiu' => '#4C93D9', 'panda' => '#F4F1EA', 'dino' => '#9C78D8'];

    /** nama depan => hewan tetapnya; yang lain nggak akan kebagian */
    public const KHUSUS = ['layali' => 'naga', 'hanif' => 'hiu'];

    public static function gudang(): Repository
    {
        return Umpet::gudang();
    }

    /** @return array{0: float, 1: int} [jam pergantian (detik unix), tahun barunya]. Sampai 1 Januari sore masih acara yang tadi malam. */
    public static function puncak(?Carbon $kini = null): array
    {
        $kini = ($kini ?? now())->copy()->setTimezone(self::ZONA);
        $tahun = $kini->month === 1 && $kini->day === 1 && $kini->hour < 18 ? $kini->year - 1 : $kini->year;

        return [(float) Carbon::create($tahun + 1, 1, 1, 0, 0, 0, self::ZONA)->getTimestamp(), $tahun + 1];
    }

    /** Jam kembang api di room ini: pilihan host, atau tengah malam. */
    public static function jamRoom(GameRoom $room): float
    {
        return (float) $room->isi('puncak', self::puncak()[0]);
    }

    /** Host ganti jam kembang api. $menit = menit sejak 00.00 WITA. Mengembalikan pesan kalau ditolak. */
    public static function aturJam(GameRoom $room, GamePemain $pemain, int $menit): ?string
    {
        if ($room->host_id !== $pemain->id) {
            return 'Cuma host yang bisa ngatur jamnya.';
        }
        if ($room->fase !== 'main' || $menit < 0 || $menit > 1439) {
            return 'Jamnya belum bisa diatur.';
        }
        $kini = now()->setTimezone(self::ZONA);
        $jam = $kini->copy()->setTime(intdiv($menit, 60), $menit % 60);
        if ($jam->lte($kini)) {
            $jam->addDay();
        }
        if ($kini->diffInHours($jam) > 20) {
            return 'Jam segitu sudah lewat. Pilih yang nanti ya.';
        }
        $puncak = (float) $jam->getTimestamp();
        $room->refresh()->update(['data' => ['puncak' => $puncak] + ($room->data ?? [])]);
        self::ubah($room->id, fn ($i) => $i ? ['puncak' => $puncak, 'putar' => 0] + $i : null);

        return null;
    }

    public static function token(GameRoom $room, GamePemain $pemain, ?string $khusus = null): string
    {
        $main = $room->isi('mulai_at', '');
        self::gabung($room, $pemain, $khusus);
        $tok = hash_hmac('sha256', "pesta:{$room->id}:{$pemain->id}:$main", (string) config('app.key'));
        self::gudang()->put("pesta:tok:$tok", [$room->id, $pemain->id, $main], now()->addHours(24));

        return $tok;
    }

    public static function pemilik(mixed $tok): ?array
    {
        return is_string($tok) ? self::gudang()->get("pesta:tok:$tok") : null;
    }

    /** main, orang [id => [nama, hewan, warna]], puncak (jam kembang api), putar (jam pertunjukan ulang), n, k [[n, id, jenis, isi, jam]…], pakai, lilin [slot => 1], bebek [i => [x, z, a]] */
    public static function info(int $room): array
    {
        return self::gudang()->get("pesta:info:$room", []);
    }

    private static function ubah(int $room, callable $f): array
    {
        return self::gudang()->lock("pesta:kunci:$room", 5)->betweenBlockedAttemptsSleepFor(8)->block(3, function () use ($room, $f) {
            $info = self::info($room);
            if ($baru = $f($info)) {
                self::gudang()->put("pesta:info:$room", $info = $baru, now()->addHours(24));
            }

            return $info;
        });
    }

    private static function kosong(string $main, float $puncak): array
    {
        return ['main' => $main, 'puncak' => $puncak, 'orang' => [], 'putar' => 0, 'n' => 0, 'k' => [], 'pakai' => [], 'lilin' => [], 'bebek' => []];
    }

    /** Daftarkan pemain (juga yang baru datang di tengah acara) dan kasih hewan yang belum dipakai. $khusus: hewan tetapnya (Layali naga, Hanif hiu). */
    private static function gabung(GameRoom $room, GamePemain $pemain, ?string $khusus): void
    {
        $main = $room->isi('mulai_at', '');
        $lama = self::info($room->id);
        if (($lama['main'] ?? null) === $main && isset($lama['orang'][$pemain->id]) && (! $khusus || $lama['orang'][$pemain->id][1] === $khusus)) {
            return;
        }
        self::ubah($room->id, function ($i) use ($room, $main, $pemain, $khusus) {
            $i = ($i['main'] ?? null) === $main ? $i : self::kosong($main, self::jamRoom($room)); // cache-nya bisa kosong habis situs diperbarui
            $umum = array_diff(array_keys(self::HEWAN), self::KHUSUS);
            $sisa = array_diff($umum, array_column($i['orang'], 1)) ?: $umum;
            $hewan = $khusus ?? array_values($sisa)[$pemain->id % count($sisa)];
            $i['orang'][$pemain->id] = [$pemain->nama, $hewan, self::HEWAN[$hewan] ?? '#FFD02E'];

            return $i;
        });
    }

    public static function posisi(int $room, array $ids): array
    {
        return array_filter(collect($ids)->mapWithKeys(fn ($id) => [$id => self::gudang()->get("pesta:pos:$room:$id")])->all());
    }

    public static function simpanPosisi(int $room, int $id, array $pos): void
    {
        self::gudang()->put("pesta:pos:$room:$id", $pos, now()->addHours(2));
    }

    /** Kejadian dari satu orang: [[jenis, isi]…]. Isinya dibersihkan di sini, yang ngawur dibuang. */
    public static function lapor(int $room, int $id, array $kejadian): array
    {
        return self::ubah($room, function ($info) use ($id, $kejadian) {
            if (! isset($info['orang'][$id])) {
                return null;
            }
            $t = microtime(true);
            foreach ($kejadian as [$jenis, $isi]) {
                if ($t - ($info['pakai']["$id:$jenis"] ?? 0) < (self::KEJADIAN[$jenis] ?? INF) || ! $isi = self::bersih($jenis, $isi)) {
                    continue;
                }
                $info['pakai']["$id:$jenis"] = $t;
                if ($jenis === 'lilin') {
                    $info['lilin'][$isi[0]] = 1;
                } elseif ($jenis === 'bebek') {
                    $info['bebek'][$isi[0]] = array_slice($isi, 1);
                }
                $info['k'][] = [++$info['n'], $id, $jenis, $isi, round($t, 3)];
            }
            $info['k'] = array_slice(array_values(array_filter($info['k'], fn ($k) => $t - $k[4] < 8)), -60);

            return $info;
        });
    }

    private static function bersih(string $jenis, mixed $isi): ?array
    {
        if (! is_array($isi)) {
            return null;
        }
        $isi = array_values($isi);
        $n = fn (int $i, float $a, float $b) => is_numeric($isi[$i] ?? null) && is_finite((float) $isi[$i]) ? round(max($a, min($b, (float) $isi[$i])), 2) : $a;

        return match ($jenis) {
            'kembang' => [(int) $n(0, 0, 5), (int) $n(1, 0, 6), $n(2, -90, 90), $n(3, -90, 90)],
            'lampion' => [Str::limit(trim((string) preg_replace('/\s+/u', ' ', is_string($isi[0] ?? null) ? $isi[0] : '')), 60, ''), $n(1, -90, 90), $n(2, -90, 90)],
            'lilin' => [(int) $n(0, 0, self::LILIN - 1)],
            // [[nada, ms sejak not pertama]…]: jaraknya ikut dikirim supaya iramanya tetap pas di HP orang lain
            'nada' => collect($isi)->take(24)->filter(fn ($x) => is_array($x) && is_numeric($x[0] ?? null) && is_numeric($x[1] ?? null))->map(fn ($x) => [max(0, min(60, (int) $x[0])), max(0, min(3000, (int) $x[1]))])->values()->all(),
            'bebek' => [(int) $n(0, 0, self::BEBEK - 1), $n(1, -90, 90), $n(2, -90, 90), $n(3, -7, 7)],
            'foto' => [1],
            default => null,
        };
    }

    // ---------------------------------------------------------------- papan harapan

    /** Mengembalikan pesan kalau ditolak. */
    public static function tulisHarapan(GameRoom $room, GamePemain $pemain, string $isi): ?string
    {
        $isi = Str::limit(trim((string) preg_replace('/\s+/u', ' ', $isi)), Harapan::MAKS_HURUF, '');
        $tahun = self::puncak()[1];
        if (mb_strlen($isi) < 2) {
            return 'Tulis dulu harapannya ya.';
        }
        if (Harapan::query()->where('tahun', $tahun)->where('karakter', $pemain->karakter)->count() >= Harapan::MAKS) {
            return 'Maksimal '.Harapan::MAKS.' harapan per orang. Hapus satu dulu ya.';
        }
        Harapan::query()->create(['tahun' => $tahun, 'nama' => $pemain->nama, 'karakter' => $pemain->karakter, 'isi' => $isi]);
        self::kabari($room);

        return null;
    }

    public static function hapusHarapan(GameRoom $room, GamePemain $pemain, int $id): void
    {
        Harapan::query()->whereKey($id)->where('karakter', $pemain->karakter)->delete();
        self::kabari($room);
    }

    /** Papannya berubah: semua layar di room ini ambil ulang. */
    private static function kabari(GameRoom $room): void
    {
        $room->refresh()->update(['data' => ['papan' => Str::random(6)] + ($room->data ?? [])]);
    }

    /** [[id, nama, isi, tahun, punyaku]…], tahun terbaru dulu */
    public static function daftarHarapan(GamePemain $saya): array
    {
        return Harapan::query()->orderByDesc('tahun')->orderBy('id')->limit(120)->get()
            ->map(fn (Harapan $h) => [$h->id, $h->nama, $h->isi, $h->tahun, $h->karakter === $saya->karakter])->all();
    }

    // ---------------------------------------------------------------- aturan

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $mulai = now()->toIso8601String().'-'.random_int(100, 999);
        foreach ($pemain as $p) {
            self::gudang()->forget("pesta:pos:{$room->id}:{$p->id}");
        }
        self::gudang()->put("pesta:info:{$room->id}", self::kosong($mulai, self::jamRoom($room)), now()->addHours(24));
        $room->fase('main', ['mulai_at' => $mulai]);

        return null;
    }

    /** Host mutar pertunjukan kembang apinya sekarang (latihan, atau buat yang telat). */
    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void
    {
        if ($aksi === 'putar' && $room->host_id === $pemain->id && $room->fase === 'main') {
            self::ubah($room->id, function ($i) {
                $t = microtime(true);
                $sibuk = $i && $t - $i['putar'] < self::PERTUNJUKAN || abs($t + self::ABA - ($i['puncak'] ?? 0)) < self::PERTUNJUKAN + 20;

                return $i && ! $sibuk ? ['putar' => round($t + self::ABA, 3)] + $i : null;
            });
        }
    }

    public function lanjut(GameRoom $room): void
    {
        $room->selesai('pesta', []);
    }

    public function periksa(GameRoom $room): void
    {
        if (now()->gte($room->fase_at->copy()->addHours(self::LAMA)) && now()->getTimestamp() >= self::jamRoom($room) + self::SISA * 3600) {
            $this->lanjut($room);
        }
    }
}
