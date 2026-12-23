<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Kapal Hantu Nusantara — awak kapal pinisi kerjain tugas, penyusup diam-diam nyingkirin awak.
 * Fase: jalan (bebas keliling) → rapat (lapor mayat / rapat darurat, diskusi + voting) → usir (dilempar ke laut) → jalan.
 * Posisi pemain nggak lewat Livewire: dikirim tiap ±0,2 detik ke /game/{kode}/gerak dan disimpan di cache (lihat posisi()).
 */
class Kapal extends Aturan
{
    public const LEBAR = 2400;

    public const TINGGI = 1000;

    public const JARI = 26;

    /** Ruangan: kunci => [nama, x, y, w, h] */
    public const RUANG = [
        'kemudi' => ['Ruang Kemudi', 120, 330, 360, 340],
        'dapur' => ['Dapur', 560, 110, 330, 270],
        'gudang' => ['Gudang Rempah', 560, 620, 330, 270],
        'geladak' => ['Geladak Utama', 960, 290, 520, 420],
        'kapten' => ['Kamar Kapten', 1560, 110, 330, 270],
        'palka' => ['Palka', 1560, 620, 330, 270],
        'haluan' => ['Haluan', 1960, 330, 330, 340],
        'awak' => ['Kamar Awak', 1000, 100, 440, 150],
        'meriam' => ['Ruang Meriam', 1000, 750, 440, 150],
    ];

    /** Lorong penghubung (sengaja masuk ±60 ke ruangan biar pas belok nggak nyangkut) */
    public const LORONG = [
        [360, 170, 110, 220], [360, 170, 260, 110], [360, 610, 110, 220], [360, 720, 260, 110],
        [830, 280, 190, 100], [830, 620, 190, 100], [1420, 280, 200, 100], [1420, 620, 200, 100],
        [1830, 280, 190, 130], [1830, 590, 190, 130], [420, 445, 600, 110], [1420, 445, 600, 110],
        [1170, 190, 100, 160], [1170, 650, 100, 160], [830, 150, 230, 100], [1380, 150, 240, 100], [830, 770, 230, 100], [1380, 770, 240, 100],
    ];

    /** Tugas: kunci => [nama, ruang, x, y] (mini game-nya di resources/js/components/kapal.js) */
    public const TUGAS = [
        'kompas' => ['Setel kompas', 'kemudi', 200, 420],
        'peta' => ['Tandai peta pelayaran', 'kemudi', 380, 620],
        'masak' => ['Aduk gulai', 'dapur', 720, 170],
        'rempah' => ['Timbang rempah', 'gudang', 720, 840],
        'tali' => ['Ikat tali layar', 'geladak', 1020, 340],
        'lentera' => ['Nyalakan lentera', 'kapten', 1720, 170],
        'pompa' => ['Pompa air palka', 'palka', 1720, 840],
        'jangkar' => ['Tarik jangkar', 'haluan', 2200, 500],
        'jaring' => ['Rapikan jaring', 'haluan', 2050, 620],
        'lipat' => ['Lipat baju awak', 'awak', 1100, 170],
        'mesiu' => ['Isi mesiu meriam', 'meriam', 1340, 840],
    ];

    public const TUGAS_PER_AWAK = 5;

    /** Titik perbaikan sabotase: kunci => [nama, jenis sabotase, x, y] */
    public const PERBAIKI = [
        'saklar' => ['Panel lentera', 'gelap', 600, 660],
        'tambal-a' => ['Tambal bocor (Palka)', 'bocor', 1850, 860],
        'tambal-b' => ['Tambal bocor (Gudang)', 'bocor', 860, 860],
    ];

    /** Lorong rahasia penyusup: semua nyambung, masuk dari mana aja bisa pilih keluar di mana. [x, y, ruang] */
    public const LUBANG = [
        [160, 370, 'kemudi'], [860, 145, 'dapur'], [600, 860, 'gudang'], [1400, 130, 'awak'], [1040, 870, 'meriam'],
        [1600, 145, 'kapten'], [1860, 650, 'palka'], [2255, 640, 'haluan'],
    ];

    /** Semua koordinat di atas digambar dengan ukuran dasar, lalu kapalnya diperbesar segini (tokoh tetap). */
    public const SKALA = 1.3;

    private static ?array $peta = null;

    /** Peta dalam ukuran sebenarnya (sudah dikali SKALA): dipakai aturan, endpoint gerak & JS. */
    public static function peta(): array
    {
        if (self::$peta) {
            return self::$peta;
        }
        $k = self::SKALA;
        $kali = fn (array $a, int $mulai, int $n) => array_replace($a, array_combine(range($mulai, $mulai + $n - 1), array_map(fn ($v) => (int) round($v * $k), array_slice($a, $mulai, $n))));

        return self::$peta = [
            'lebar' => (int) round(self::LEBAR * $k), 'tinggi' => (int) round(self::TINGGI * $k),
            'ruang' => array_map(fn ($r) => $kali($r, 1, 4), self::RUANG),
            'lorong' => array_map(fn ($r) => $kali($r, 0, 4), self::LORONG),
            'tugas' => array_map(fn ($t) => $kali($t, 2, 2), self::TUGAS),
            'perbaiki' => array_map(fn ($t) => $kali($t, 2, 2), self::PERBAIKI),
            'lubang' => array_map(fn ($l) => $kali($l, 0, 2), self::LUBANG),
            'meja' => $kali(self::MEJA, 0, 2),
        ];
    }

    public const MEJA = [1220, 500];

    public const JARAK_BUNUH = 115;

    public const JARAK_PAKAI = 120;

    public const JEDA_BUNUH = 25;

    public const JEDA_SABOTASE = 30;

    public const WAKTU_BOCOR = 45;

    public const WAKTU_DISKUSI = 15;

    public const WAKTU_RAPAT = 75;

    public const WAKTU_USIR = 7;

    public const DARURAT_PER_ORANG = 1;

    // ---------------------------------------------------------------- posisi (cache, di luar kunci room)

    private static function gudang(): \Illuminate\Contracts\Cache\Repository
    {
        return Cache::store(config('cache.default') === 'array' ? 'array' : 'file');
    }

    /** Token rahasia buat kirim posisi (dibagikan ke HP pemain itu aja). */
    public static function token(GameRoom $room, int $pemain): string
    {
        $tok = hash_hmac('sha256', $room->id . ':' . $pemain . ':' . ($room->data['mulai_at'] ?? ''), (string) config('app.key'));
        self::gudang()->put('kapal:tok:' . $tok, [$room->id, $pemain], now()->addHours(6));

        return $tok;
    }

    public static function pemilikToken(string $tok): ?array
    {
        return self::gudang()->get('kapal:tok:' . $tok);
    }

    /** Titik boleh diinjak? (di dalam ruangan / lorong, dikurangi jari-jari badan) */
    public static function bisaDiinjak(float $x, float $y): bool
    {
        $r = self::JARI;
        $peta = self::peta();
        foreach ([...array_map(fn ($a) => array_slice($a, 1), $peta['ruang']), ...$peta['lorong']] as [$a, $b, $w, $h]) {
            if ($x >= $a + $r && $x <= $a + $w - $r && $y >= $b + $r && $y <= $b + $h - $r) {
                return true;
            }
        }

        return false;
    }

    /** Cap "dipindah server" (kumpul / nerkam): HP yang lihat cap baru wajib loncat ke posisi dari server. */
    private static function cap(): string
    {
        return Str::random(6);
    }

    public static function idsRoom(int $room): array
    {
        return self::gudang()->get("kapal:ids:$room", []);
    }

    public static function simpanPosisi(int $room, int $pemain, array $pos): void
    {
        self::gudang()->put("kapal:pos:$room:$pemain", $pos + ['t' => microtime(true)], now()->addHours(2));
    }

    /** [pemain_id => ['x','y','a','g','v','t']] */
    public static function posisi(int $room, array $ids): array
    {
        if (! $ids) {
            return [];
        }
        $kunci = array_map(fn ($id) => "kapal:pos:$room:$id", $ids);
        $hasil = [];
        foreach (self::gudang()->many($kunci) as $k => $v) {
            if ($v) {
                $hasil[(int) Str::afterLast($k, ':')] = $v;
            }
        }

        return $hasil;
    }

    /** Pindahkan semua orang ke sekeliling meja (awal game & habis rapat). */
    private static function kumpulkan(GameRoom $room, array $ids): void
    {
        $n = max(1, count($ids));
        foreach (array_values($ids) as $i => $id) {
            $sudut = 2 * M_PI * $i / $n - M_PI / 2;
            $meja = self::peta()['meja'];
            self::simpanPosisi($room->id, $id, ['x' => round($meja[0] + cos($sudut) * 160), 'y' => round($meja[1] + sin($sudut) * 160), 'h' => round(atan2(cos($sudut), sin($sudut)), 2) /* madep meja */, 'a' => 1, 'g' => 0, 'v' => 0, 'p' => self::cap()]);
        }
        self::gudang()->put("kapal:ids:{$room->id}", array_values($room->isi('urutan', $ids)), now()->addHours(6));
    }

    private static function jarak(?array $a, ?array $b): float
    {
        if (! $a || ! $b) {
            return INF;
        }

        return hypot($a['x'] - $b['x'], $a['y'] - $b['y']);
    }

    private static function dekat(GameRoom $room, int $id, array $titik, int $batas): bool
    {
        $p = self::posisi($room->id, [$id])[$id] ?? null;

        return self::jarak($p, ['x' => $titik[0], 'y' => $titik[1]]) <= $batas;
    }

    // ---------------------------------------------------------------- aturan

    /** Pandangan yang dipilih host: mata sendiri (3D) atau dari atas. Satu room sama semua biar adil. */
    public const PANDANG = ['mata' => ['👁️', 'Mata sendiri', '3D, lebih tegang'], 'atas' => ['🗺️', 'Dari atas', 'Lebih ringan & nggak bikin pusing']];

    public static function pandang(GameRoom $room): string
    {
        return isset(self::PANDANG[$p = $room->isi('kapal_pandang', 'mata')]) ? $p : 'mata';
    }

    public static function pilihPandang(GameRoom $room, string $pandang): void
    {
        if (isset(self::PANDANG[$pandang])) {
            $room->update(['data' => array_merge($room->data ?? [], ['kapal_pandang' => $pandang])]);
        }
    }

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $ids = $pemain->pluck('id')->shuffle()->values()->all();
        $jumlahPenyusup = count($ids) >= 7 ? 2 : 1;
        $penyusup = array_slice($ids, 0, $jumlahPenyusup);
        $tugas = [];
        foreach ($ids as $id) {
            $tugas[$id] = array_fill_keys(collect(array_keys(self::TUGAS))->shuffle()->take(self::TUGAS_PER_AWAK)->all(), false);
        }
        $warna = [];
        foreach ($pemain->pluck('id')->values() as $i => $id) {
            $warna[$id] = $i;
        }
        foreach ($pemain as $p) {
            $p->update(['peran' => in_array($p->id, $penyusup, true) ? 'penyusup' : 'awak']);
        }
        $room->fase('jalan', [
            'urutan' => $pemain->pluck('id')->values()->all(), 'warna' => $warna, 'penyusup' => $penyusup, 'tugas' => $tugas,
            'mayat' => [], 'mati' => [], 'darurat' => [], 'sabotase' => null, 'kumpul' => 1, 'rapat' => null, 'usir' => null, 'kejadian' => null, 'seq' => 0,
            'jeda_bunuh' => array_fill_keys($penyusup, now()->addSeconds(15)->toIso8601String()),
            'jeda_sabotase' => now()->addSeconds(20)->toIso8601String(), 'mulai_at' => now()->toIso8601String(),
        ]);
        self::kumpulkan($room, $ids);

        return null;
    }

    public static function penyusup(GameRoom $room, int $id): bool
    {
        return in_array($id, $room->isi('penyusup', []), true);
    }

    /** Persen tugas awak yang udah beres (0–100). Awak yang udah tumbang jadi penonton: tugasnya nggak dihitung lagi. */
    public static function progres(array $data): int
    {
        $total = 0;
        $beres = 0;
        foreach ($data['tugas'] ?? [] as $id => $daftar) {
            if (in_array($id, $data['penyusup'] ?? [], true) || ! empty($data['keluar'][$id]) || ! empty($data['mati'][$id])) {
                continue;
            }
            $total += count($daftar);
            $beres += count(array_filter($daftar));
        }

        return $total ? (int) floor($beres / $total * 100) : 0;
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void
    {
        $id = $pemain->id;
        $data = $room->data;
        if (! in_array($id, $data['urutan'] ?? [], true)) {
            return;
        }
        $fase = $room->fase;
        if ($aksi === 'pilih' && $fase === 'rapat' && $pemain->hidup) {
            if (now()->lt(Carbon::parse($data['rapat']['at'])->addSeconds(self::WAKTU_DISKUSI))) {
                return;
            }
            if ($target !== null && ! $this->targetHidup($room, $target)) {
                return;
            }
            $this->simpanPilihan($room, $pemain, 'rapat', $target);
            $this->cekVoting($room);

            return;
        }
        if ($fase !== 'jalan') {
            return;
        }
        $penyusup = self::penyusup($room, $id);
        $kunci = (string) ($isi['kunci'] ?? '');

        if ($aksi === 'tugas' && ! $penyusup && $pemain->hidup && isset($data['tugas'][$id][$kunci]) && ! $data['tugas'][$id][$kunci]
            && self::dekat($room, $id, array_slice(self::peta()['tugas'][$kunci], 2), self::JARAK_PAKAI + 40)) {
            $data['tugas'][$id][$kunci] = true;
            $room->forceFill(['data' => $data])->save();
            $this->cekMenang($room);
        } elseif ($aksi === 'bunuh' && $penyusup && $pemain->hidup && $target) {
            $this->bunuh($room, $pemain, $target);
        } elseif ($aksi === 'lapor' && $pemain->hidup) {
            $saya = self::posisi($room->id, [$id])[$id] ?? null;
            foreach ($data['mayat'] as $m) {
                if (self::jarak($saya, $m) <= self::JARAK_PAKAI + 30) {
                    $this->mulaiRapat($room, $id, $m['id']);

                    return;
                }
            }
        } elseif ($aksi === 'darurat' && $pemain->hidup && empty($data['sabotase']['batas'])
            && ($data['darurat'][$id] ?? 0) < self::DARURAT_PER_ORANG && self::dekat($room, $id, self::peta()['meja'], self::JARAK_PAKAI + 40)) {
            $data['darurat'][$id] = ($data['darurat'][$id] ?? 0) + 1;
            $room->forceFill(['data' => $data])->save();
            $this->mulaiRapat($room, $id, null);
        } elseif ($aksi === 'sabotase' && $penyusup && $pemain->hidup && ! $data['sabotase'] && in_array($kunci, ['gelap', 'bocor'], true)
            && now()->gte(Carbon::parse($data['jeda_sabotase']))) {
            $data['sabotase'] = ['jenis' => $kunci, 'beres' => [], 'batas' => $kunci === 'bocor' ? now()->addSeconds(self::WAKTU_BOCOR)->toIso8601String() : null];
            $this->catat($data, ['jenis' => 'sabotase', 'sabotase' => $kunci]);
            $room->forceFill(['data' => $data])->save();
        } elseif ($aksi === 'perbaiki' && $pemain->hidup && ($s = $data['sabotase']) && isset(self::PERBAIKI[$kunci])
            && self::PERBAIKI[$kunci][1] === $s['jenis'] && self::dekat($room, $id, array_slice(self::peta()['perbaiki'][$kunci], 2), self::JARAK_PAKAI + 40)) {
            $s['beres'] = array_values(array_unique([...$s['beres'], $kunci]));
            $perlu = collect(self::PERBAIKI)->filter(fn ($p) => $p[1] === $s['jenis'])->count();
            if (count($s['beres']) >= $perlu) {
                $data['sabotase'] = null;
                $data['jeda_sabotase'] = now()->addSeconds(self::JEDA_SABOTASE)->toIso8601String();
                $this->catat($data, ['jenis' => 'beres', 'sabotase' => $s['jenis']]);
            } else {
                $data['sabotase'] = $s;
            }
            $room->forceFill(['data' => $data])->save();
        }
    }

    private function catat(array &$data, array $kejadian): void
    {
        $data['seq'] = ($data['seq'] ?? 0) + 1;
        $data['kejadian'] = $kejadian + ['seq' => $data['seq']];
    }

    private function bunuh(GameRoom $room, GamePemain $pelaku, int $target): void
    {
        $data = $room->data;
        $korban = $this->targetHidup($room, $target);
        if (! $korban || self::penyusup($room, $korban->id) || now()->lt(Carbon::parse($data['jeda_bunuh'][$pelaku->id] ?? now()))) {
            return;
        }
        $pos = self::posisi($room->id, [$pelaku->id, $korban->id]);
        if (self::jarak($pos[$pelaku->id] ?? null, $pos[$korban->id] ?? null) > self::JARAK_BUNUH + 25) {
            return;
        }
        $korban->update(['hidup' => false]);
        $data['mati'][$korban->id] = true;
        $data['mayat'][] = ['id' => $korban->id, 'x' => $pos[$korban->id]['x'], 'y' => $pos[$korban->id]['y']];
        $data['jeda_bunuh'][$pelaku->id] = now()->addSeconds(self::JEDA_BUNUH)->toIso8601String();
        $this->catat($data, ['jenis' => 'bunuh', 'pelaku' => $pelaku->id, 'korban' => $korban->id]);
        $room->forceFill(['data' => $data])->save();
        // Pelaku pindah ke tempat korban (kayak nerkam)
        self::simpanPosisi($room->id, $pelaku->id, ['x' => $pos[$korban->id]['x'], 'y' => $pos[$korban->id]['y'], 'a' => $pos[$pelaku->id]['a'] ?? 1, 'g' => 0, 'v' => 0, 'p' => self::cap()]);
        $this->cekMenang($room);
    }

    private function mulaiRapat(GameRoom $room, int $pelapor, ?int $mayat): void
    {
        $data = $room->data;
        $data['rapat'] = ['pelapor' => $pelapor, 'mayat' => $mayat, 'at' => now()->toIso8601String()];
        $data['sabotase'] = null;
        $this->catat($data, ['jenis' => $mayat ? 'lapor' : 'darurat', 'pemain' => $pelapor, 'mayat' => $mayat]);
        $room->forceFill(['ronde' => $room->ronde + 1, 'data' => $data])->save();
        $room->fase('rapat');
    }

    private function cekVoting(GameRoom $room): void
    {
        if ($this->semuaSudah($room, 'rapat', $room->hidup()->get()->filter(fn ($p) => in_array($p->id, $room->isi('urutan', []), true)))) {
            $this->tutupRapat($room);
        }
    }

    private function tutupRapat(GameRoom $room): void
    {
        [$keluar, $rekap] = $this->hitung($room, 'rapat');
        $data = $room->data;
        $data['usir'] = ['id' => $keluar, 'penyusup' => $keluar ? self::penyusup($room, $keluar) : false, 'rekap' => $rekap,
            'suara' => $room->suaraFase('rapat'), 'sisa' => 0];
        if ($keluar) {
            $room->pemain()->whereKey($keluar)->update(['hidup' => false]);
            $data['mati'][$keluar] = true;
        }
        $sisa = $room->hidup()->pluck('id')->intersect($data['penyusup'])->count();
        $data['usir']['sisa'] = $sisa;
        $room->forceFill(['data' => $data])->save();
        $room->fase('usir');
    }

    public function lanjut(GameRoom $room): void
    {
        match ($room->fase) {
            'rapat' => $this->tutupRapat($room),
            'usir' => $this->balikJalan($room),
            default => null,
        };
    }

    private function balikJalan(GameRoom $room): void
    {
        if ($this->cekMenang($room, true)) {
            return;
        }
        $data = $room->data;
        $data['mayat'] = [];
        $data['rapat'] = null;
        $data['usir'] = null;
        $data['kumpul'] = ($data['kumpul'] ?? 0) + 1;
        foreach ($data['penyusup'] as $p) {
            $data['jeda_bunuh'][$p] = now()->addSeconds(self::JEDA_BUNUH)->toIso8601String();
        }
        $data['jeda_sabotase'] = now()->addSeconds(self::JEDA_SABOTASE)->toIso8601String();
        $room->forceFill(['data' => $data])->save();
        $room->fase('jalan');
        self::kumpulkan($room, $room->aktif()->pluck('id')->intersect($data['urutan'])->values()->all());
    }

    public function periksa(GameRoom $room): void
    {
        $data = $room->data;
        // Yang pencet Keluar dihitung udah nggak main (tugasnya nggak dihitung lagi)
        $keluar = $room->pemain()->where('keluar', true)->pluck('id')->intersect($data['urutan'] ?? [])->values()->all();
        if ($keluar !== array_keys(array_filter($data['keluar'] ?? []))) {
            $data['keluar'] = array_fill_keys($keluar, true);
            $room->forceFill(['data' => $data])->save();
        }
        if ($this->cekMenang($room)) {
            return;
        }
        $mulai = $room->fase_at ?? now();
        if ($room->fase === 'jalan' && ($b = $data['sabotase']['batas'] ?? null) && now()->gte(Carbon::parse($b))) {
            $this->menang($room, 'penyusup', 'Kapal tenggelam! Kebocorannya nggak ketambal 🌊');
        } elseif ($room->fase === 'rapat' && now()->gte($mulai->copy()->addSeconds(self::WAKTU_RAPAT))) {
            $this->tutupRapat($room);
        } elseif ($room->fase === 'usir' && now()->gte($mulai->copy()->addSeconds(self::WAKTU_USIR))) {
            $this->balikJalan($room);
        }
    }

    /** Cek syarat menang; true kalau game selesai. */
    private function cekMenang(GameRoom $room, bool $habisUsir = false): bool
    {
        // Selama animasi dibuang ke laut, pengumuman menangnya ditahan dulu
        if ($room->status !== 'main' || ($room->fase === 'usir' && ! $habisUsir)) {
            return false;
        }
        $data = $room->data;
        $hidup = $room->hidup()->pluck('id')->intersect($data['urutan'] ?? [])->values();
        $penyusup = $hidup->intersect($data['penyusup'])->count();
        $awak = $hidup->count() - $penyusup;
        if ($penyusup === 0) {
            return $this->menang($room, 'awak', 'Semua penyusup ketahuan & dibuang ke laut!');
        }
        if ($penyusup >= $awak) {
            return $this->menang($room, 'penyusup', 'Awak yang tersisa kalah jumlah sama penyusup.');
        }
        if (self::progres($data) >= 100) {
            return $this->menang($room, 'awak', 'Semua tugas kapal beres, kapal selamat berlayar! ⛵');
        }

        return false;
    }

    private function menang(GameRoom $room, string $pihak, string $alasan): bool
    {
        $data = $room->data;
        $ids = collect($data['urutan'])->filter(fn ($id) => ($pihak === 'penyusup') === in_array($id, $data['penyusup'], true))->values()->all();
        $room->forceFill(['data' => array_merge($data, ['alasan' => $alasan, 'pihak' => $pihak])])->save();
        $room->selesai($pihak === 'penyusup' ? 'Penyusup' : 'Awak kapal', $ids);

        return true;
    }
}
