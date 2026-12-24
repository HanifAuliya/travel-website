<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use App\Support\Game\KurirPeta as Peta;
use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Kurir Angker: satu tim (1–8 orang) masuk bangunan angker, angkut barang antik ke lingkaran setor, lalu pulang ke mobil.
 * Fase (database): malam → toko → malam … → selesai (3 malam).
 *
 * Isi satu malam ada di cache. Barang & gerobak dihitung di HP yang memegang (pemilik) biar responsif, server cuma
 * mencatat; hantu, nyawa, suara, dan uang dihitung server tiap ada HP yang lapor (KurirGerakController).
 */
class Kurir extends Aturan
{
    public const WAKTU_TOKO = 45;

    public const NYAWA = 100;

    /** jenis => [nama, emoji, cara menghadapi, kecepatan ronda, mengejar, sakit] */
    public const HANTU = [
        'kuping' => ['Si Kuping', '👂', 'Buta, tapi dengar semuanya. Mengecil = langkahmu nggak kedengaran.', 1.3, 4.3, 35],
        'manekin' => ['Manekin', '🧍', 'Cuma bergerak kalau nggak ada yang lihat. Tatap terus sambil mundur, atau ngumpet di kolong.', 0, 4.0, 45],
        'tuyul' => ['Tuyul', '👶', 'Nyolong barang, termasuk dari gerobak. Dekati, dia kaget dan barangnya jatuh.', 1.8, 3.4, 0],
        'lentera' => ['Tuan Lentera', '🏮', 'Matanya tajam, apalagi kalau sentermu nyala. Kabur ke balik tembok, atau ngumpet di kolong sebelum dia dekat.', 1.5, 4.1, 50],
    ];

    /** kunci => [nama, emoji, keterangan, harga, maksimal beli per orang] */
    public const TOKO = [
        'kuat' => ['Sarung Tangan Kuat', '💪', 'Angkat barang lebih berat', 45, 3],
        'lari' => ['Sepatu Lari', '👟', 'Tenaga lari lebih awet', 35, 3],
        'nyawa' => ['Jaket Tebal', '❤️', 'Nyawa +25', 40, 3],
        'jangkau' => ['Tali Panjang', '🪢', 'Pegang barang dari lebih jauh', 30, 2],
        'garam' => ['Garam Ekstra', '🧂', '+1 garam tiap malam', 25, 3],
    ];

    /** Hantu yang mengejar sedekat ini lihat kita masuk kolong */
    public const KETAHUAN = 3.0;

    private const LANGKAH = 0.1;

    /** Hitungan jarak antar ruangan, dipakai ulang selama satu laporan */
    private static array $ingat = [];

    /** Hantu baru bangun setelah segini detik. */
    public const TENANG = 25;

    public const ZONA = 1.9; // setengah lebar lingkaran setor

    // ---------------------------------------------------------------- cache

    public static function gudang(): Repository
    {
        return Umpet::gudang();
    }

    private static function kini(): float
    {
        return now()->getPreciseTimestamp(3) / 1000;
    }

    public static function token(GameRoom $room, int $pemain): string
    {
        $tok = hash_hmac('sha256', "kurir:{$room->id}:$pemain:" . $room->isi('mulai_at', ''), (string) config('app.key'));
        self::gudang()->put("kurir:tok:$tok", [$room->id, $pemain, $room->isi('mulai_at')], now()->addHours(3));

        return $tok;
    }

    public static function keadaan(int $room): ?array
    {
        return self::gudang()->get("kurir:isi:$room");
    }

    public static function simpan(int $room, array $s): void
    {
        self::gudang()->put("kurir:isi:$room", $s, now()->addHours(3));
    }

    /** Tembok & perabot nggak berubah selama semalam, jadi disimpan terpisah biar tiap laporan ringan. */
    public static function denah(int $room): array
    {
        return self::gudang()->get("kurir:denah:$room") ?? ['tembok' => [], 'perabot' => []];
    }

    private static function ubah(int $room, Closure $f): ?array
    {
        return self::gudang()->lock("kurir:kunci:$room", 5)->betweenBlockedAttemptsSleepFor(6)->block(3, function () use ($room, $f) {
            $s = self::keadaan($room);
            if ($s) {
                $f($s);
                self::simpan($room, $s);
            }

            return $s;
        });
    }

    // ---------------------------------------------------------------- fase (Livewire)

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $ids = $pemain->pluck('id')->all();
        $room->forceFill(['data' => array_merge($room->data ?? [], [
            'kurir' => $ids, 'uang' => 0, 'setoran' => 0, 'beli' => array_fill_keys($ids, []), 'catatan' => array_fill_keys($ids, ['setor' => 0, 'pecah' => 0, 'tumbang' => 0, 'berisik' => 0, 'tolong' => 0]), 'hasil' => null,
        ])]);
        $this->mulaiMalam($room, 1);

        return null;
    }

    private function mulaiMalam(GameRoom $room, int $malam): void
    {
        $aktif = $room->aktif()->pluck('id')->all();
        $ids = array_values(array_intersect($room->isi('kurir'), $aktif));
        $p = Peta::buat($malam, count($ids));
        $kini = self::kini();
        $orang = [];
        foreach ($ids as $i => $id) {
            $beli = $room->isi('beli')[$id] ?? [];
            $maks = self::NYAWA + 25 * ($beli['nyawa'] ?? 0);
            $orang[$id] = ['x' => 16 + ($i % 4 - 1.5) * 1.1, 'z' => -0.6 + intdiv($i, 4) * 1.1, 'a' => 0, 'p' => 0, 'g' => 0, 'u' => 0, 's' => 1, 'w' => 0, 'lihat' => $kini, 'hp' => $maks, 'maks' => $maks,
                'mati' => 0, 'pg' => -1, 't' => [0, 0, 0], 'dr' => -1, 'garam' => 1 + ($beli['garam'] ?? 0), 'kebal' => 0, 'ribut' => 0, 'dengar' => 0];
        }
        $gerobak = [['x' => 13.4, 'z' => -1.2, 'a' => 0, 'p' => 0]];
        if (count($ids) > 4) {
            $gerobak[] = ['x' => 18.6, 'z' => -1.2, 'a' => 0, 'p' => 0];
        }
        $mulaiAt = now()->toIso8601String() . "-$malam-" . random_int(100, 999);
        self::gudang()->put("kurir:denah:{$room->id}", ['tembok' => $p['tembok'], 'perabot' => $p['perabot']], now()->addHours(3));
        $p['kolong'] = array_values(array_map(fn ($q) => array_slice($q, 1, 4), array_filter($p['perabot'], fn ($q) => in_array($q[0], Peta::KOLONG, true))));
        unset($p['tembok'], $p['perabot']);
        self::simpan($room->id, [
            'main' => $mulaiAt, 'malam' => $malam, 'mulai' => $kini, 't' => $kini, 'habis' => $kini + Peta::MALAM[$malam][3], ...$p, 'g' => $gerobak, 'o' => $orang, 'h' => self::hantu($malam, count($ids), $p),
            'suara' => [], 'ke' => 0, 'uang' => 0, 'pulang' => 0, 'tamat' => null, 'tamat_t' => 0, 'no' => 0, 'kejadian' => [], 'catatan' => $room->isi('catatan'),
        ]);
        $room->ronde = $malam;
        $room->fase('malam', ['mulai_at' => $mulaiAt, 'malam' => $malam]);
    }

    private static function hantu(int $malam, int $n, array $p): array
    {
        $isi = [1 => $n > 2 ? ['kuping', 'tuyul'] : ['kuping'], 2 => ['manekin', 'kuping', 'tuyul'], 3 => ['lentera', 'manekin', 'kuping', 'tuyul']][$malam];
        if ($n > 5) {
            $isi[] = $malam === 1 ? 'manekin' : 'lentera';
        }
        $jauh = Peta::jarak($p['sel'], $p['pintu'], '2,0');
        $kamar = array_keys(array_filter($jauh, fn ($j) => $j >= 3)) ?: array_keys(array_filter($jauh, fn ($j) => $j >= 2));
        shuffle($kamar);

        return array_map(function ($j, $i) use ($kamar, $p) {
            $s = $p['sel'][$kamar[$i % count($kamar)]];

            return ['j' => $j, 'x' => $s['x'] * Peta::K + 0.5, 'z' => $s['z'] * Peta::K + 0.5, 'a' => 0, 'm' => 'ronda', 'k' => 0, 'tx' => null, 'tz' => null, 'sampai' => 0, 'jeda' => 0, 'bawa' => -1, 'lihat' => 0];
        }, $isi, array_keys($isi));
    }

    public static function sisa(GameRoom $room): int
    {
        return $room->fase === 'toko' ? max(0, (int) now()->diffInSeconds($room->fase_at->copy()->addSeconds(self::WAKTU_TOKO), false)) : 0;
    }

    public static function harga(GameRoom $room, int $id, string $kunci): int
    {
        return (int) round(self::TOKO[$kunci][3] * (1 + 0.5 * ($room->isi('beli')[$id][$kunci] ?? 0)));
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void
    {
        $data = $room->data;
        if ($room->fase !== 'toko' || ! in_array($pemain->id, $data['kurir'], true)) {
            return;
        }
        $k = $isi['kunci'] ?? '';
        if ($aksi === 'beli' && is_string($k) && isset(self::TOKO[$k])) {
            $harga = self::harga($room, $pemain->id, $k);
            $punya = $data['beli'][$pemain->id][$k] ?? 0;
            if ($data['uang'] >= $harga && $punya < self::TOKO[$k][4]) {
                $data['uang'] -= $harga;
                $data['beli'][$pemain->id][$k] = $punya + 1;
                $room->forceFill(['data' => $data])->save();
            }
        } elseif ($aksi === 'siap') {
            $data['siap'] = array_values(array_unique([...($data['siap'] ?? []), $pemain->id]));
            $room->forceFill(['data' => $data])->save();
            $this->periksa($room);
        }
    }

    /** Host: lewati toko, atau akhiri permainan. */
    public function lanjut(GameRoom $room): void
    {
        if ($room->fase === 'toko') {
            $this->mulaiMalam($room, $room->isi('malam') + 1);
        } else {
            $this->tutup($room, self::ubah($room->id, fn (&$s) => $s['tamat'] ??= 'berhenti'));
        }
    }

    public function periksa(GameRoom $room): void
    {
        if ($room->fase === 'toko') {
            $aktif = array_intersect($room->isi('kurir'), $room->aktif()->pluck('id')->all());
            if (self::sisa($room) <= 0 || ! array_diff($aktif, $room->isi('siap', []))) {
                $this->mulaiMalam($room, $room->isi('malam') + 1);
            }

            return;
        }
        $s = self::keadaan($room->id);
        if (! $s) {
            $room->selesai('kalah', []); // cache hilang

            return;
        }
        if (! $s['tamat'] && self::kini() > $s['habis'] + 1) {
            $s = self::ubah($room->id, function (&$s) {
                $s['tamat'] ??= 'waktu';
            });
        }
        if ($s['tamat'] && self::kini() - $s['tamat_t'] > 3.5) {
            $this->tutup($room, $s);
        }
    }

    private function tutup(GameRoom $room, ?array $s): void
    {
        $data = $room->data;
        $data['catatan'] = $s['catatan'] ?? $data['catatan'];
        $data['uang'] += $s['uang'] ?? 0;
        $data['setoran'] += $s['uang'] ?? 0;
        $malam = $data['malam'];
        $sebab = $s['tamat'] ?? 'berhenti';
        if ($sebab === 'beres' && $malam < count(Peta::MALAM)) {
            $room->forceFill(['data' => $data]);
            $room->fase('toko', ['siap' => []]);

            return;
        }
        $data['hasil'] = ['sebab' => $sebab, 'malam' => $malam];
        $room->forceFill(['data' => $data]);
        $menang = $sebab === 'beres';
        $room->selesai($menang ? 'menang' : 'kalah', $menang ? array_values(array_intersect($data['kurir'], $room->aktif()->pluck('id')->all())) : []);
    }

    // ---------------------------------------------------------------- laporan dari HP

    private static function catat(array &$s, array $k): void
    {
        $s['no']++;
        $s['kejadian'] = array_slice([...$s['kejadian'], ['n' => $s['no'], ...$k]], -10);
    }

    private static function bunyi(array &$s, float $x, float $z, float $r): void
    {
        $s['suara'][] = [round($x, 1), round($z, 1), $r, $s['t']];
    }

    /** Di mana barang ini? Yang di gerobak ikut posisi gerobaknya. */
    public static function letak(array $s, array $b): array
    {
        if ($b['g'] < 0) {
            return [$b['x'], $b['z']];
        }
        $g = $s['g'][$b['g']];

        return [$g['x'] + $b['x'] * cos($g['a']) + $b['z'] * sin($g['a']), $g['z'] - $b['x'] * sin($g['a']) + $b['z'] * cos($g['a'])];
    }

    /** $in sudah dibersihkan controller: x z a p g s w, pg t dr, b (barang milikku), gr (gerobakku), rusak, aksi */
    public static function lapor(int $room, int $id, array $in): ?array
    {
        self::$ingat = [];

        return self::ubah($room, function (&$s) use ($id, $in) {
            $kini = self::kini();
            $s['t'] = max($s['t'], $kini - 1);
            while (! $s['tamat'] && $s['t'] + self::LANGKAH <= $kini) {
                $s['t'] += self::LANGKAH;
                self::langkah($s);
            }
            if (! isset($s['o'][$id])) {
                return;
            }
            $o = &$s['o'][$id];
            $o['lihat'] = $kini;
            if ($o['mati'] || $s['tamat']) {
                return;
            }
            $basi = isset($in['w']) && $in['w'] < $o['w']; // laporan lama yang nyampenya belakangan
            if ($basi) {
                unset($in['x'], $in['b'], $in['gr']);
                $in = [...$in, 'pg' => $o['pg'], 'dr' => $o['dr'], 't' => $o['t'], 'gn' => $o['gn'] ?? 0];
            }
            if (isset($in['x'])) {
                foreach (['x', 'z', 'a', 'p', 'g', 's', 'w'] as $k) {
                    $o[$k] = $in[$k];
                }
                $o['y'] = $in['y'] ?? 0;
                if ($o['g'] !== 3) { // membesar = turun dari gendongan
                    self::turun($s, $id);
                }
                self::ngumpet($s, $id);
            }
            // Pegangan & gerobak dikirim sebagai keadaan, bukan perintah: satu laporan hilang nggak bikin nyangkut
            $i = $in['pg'] ?? -1;
            $o['pg'] = isset($s['barang'][$i]) && ! isset($s['barang'][$i]['hilang']) && $s['barang'][$i]['p'] >= 0 ? $i : -1;
            $o['t'] = $in['t'] ?? [0, 0, 0];
            if ($o['pg'] >= 0) {
                $b = &$s['barang'][$i];
                $lama = $b['p'];
                if (! $lama || (($s['o'][$lama]['pg'] ?? -1) !== $i)) {
                    if ($b['g'] >= 0) {
                        [$b['x'], $b['z']] = self::letak($s, $b);
                        $b['g'] = -1;
                        $b['y'] = 0.5;
                    }
                    $b['p'] = $id;
                    $b['angkat'] = 1;
                }
                unset($b);
            }
            $j = $in['dr'] ?? -1;
            $o['dr'] = isset($s['g'][$j]) && (! $s['g'][$j]['p'] || $s['g'][$j]['p'] === $id) ? $j : -1;
            foreach ($s['g'] as $k => &$g) {
                if ($o['dr'] === $k) {
                    $g['p'] = $id;
                    if (isset($in['gr'])) {
                        [$g['x'], $g['z'], $g['a']] = $in['gr'];
                    }
                } elseif ($g['p'] === $id) {
                    $g['p'] = 0;
                }
            }
            unset($g);
            // Teman yang lagi mini bisa digendong, dilepas, atau dilempar
            if (isset($in['lt']) && $in['lt'][0] === ($o['gn'] ?? 0) && $o['gn']) {
                self::catat($s, ['j' => 'lempar', 'p' => $id, 'k' => $o['gn'], 'v' => array_slice($in['lt'], 1), 'x' => $o['x'], 'z' => $o['z']]);
                $in['gn'] = 0;
            }
            $o['gn'] = self::bisaGendong($s, $id, $in['gn'] ?? 0) ? $in['gn'] : 0;
            foreach ($in['rusak'] ?? [] as [$i, $bagian, $kencang]) {
                self::rusak($s, $id, $i, $bagian, $kencang);
            }
            foreach ($in['b'] ?? [] as [$i, $x, $y, $z, $a, $ger, $diam]) {
                if (! isset($s['barang'][$i]) || isset($s['barang'][$i]['hilang']) || $s['barang'][$i]['p'] !== $id) {
                    continue;
                }
                $b = &$s['barang'][$i];
                [$b['x'], $b['y'], $b['z'], $b['a']] = [$x, $y, $z, $a];
                $b['g'] = isset($s['g'][$ger]) ? $ger : -1;
                if ($diam && $o['pg'] !== $i) {
                    $b['p'] = 0;
                }
                unset($b);
            }
            // Langkah kaki kedengaran
            $r = [0, 3.4, 8, 0][$o['g']] + ($o['dr'] >= 0 && $o['g'] && $o['g'] < 3 ? 2 : 0);
            if ($r && $s['t'] - $o['ribut'] > 0.4) {
                $o['ribut'] = $s['t'];
                self::bunyi($s, $o['x'], $o['z'], $r);
                if ($o['g'] === 2) {
                    $s['catatan'][$id]['berisik']++;
                }
            }
            if (($in['aksi'] ?? null) === 'setor') {
                self::setor($s, $id);
            } elseif (($in['aksi'] ?? null) === 'garam' && $o['garam'] > 0) {
                $o['garam']--;
                self::catat($s, ['j' => 'garam', 'p' => $id, 'x' => $o['x'], 'z' => $o['z']]);
                foreach ($s['h'] as &$h) {
                    if (hypot($h['x'] - $o['x'], $h['z'] - $o['z']) < 4.5) {
                        self::pingsan($s, $h, 7);
                    }
                }
            }
        });
    }

    /** $id (ukuran biasa, tangan kosong) boleh menggendong $k yang lagi mini, dekat, dan belum digendong orang lain */
    private static function bisaGendong(array $s, int $id, int $k): bool
    {
        [$o, $q] = [$s['o'][$id], $s['o'][$k] ?? null];

        return $q && $k !== $id && ! $q['mati'] && $q['g'] === 3 && $o['g'] !== 3 && $o['pg'] < 0 && $o['dr'] < 0 && hypot($q['x'] - $o['x'], $q['z'] - $o['z']) < 5
            && ! array_filter($s['o'], fn ($p, $i) => $i !== $id && ($p['gn'] ?? 0) === $k, ARRAY_FILTER_USE_BOTH);
    }

    private static function turun(array &$s, int $id): void
    {
        foreach ($s['o'] as &$q) {
            $q['gn'] = ($q['gn'] ?? 0) === $id ? 0 : $q['gn'] ?? 0;
        }
    }

    /** Mengecil di kolong perabot: 0 = nggak, 1 = aman, 2 = percuma, ada hantu yang lihat dia masuk */
    private static function ngumpet(array &$s, int $id): void
    {
        $o = &$s['o'][$id];
        $masuk = $o['g'] === 3 && ($o['y'] ?? 0) < 0.3 && array_filter($s['kolong'] ?? [], fn ($k) => $o['x'] > $k[0] && $o['x'] < $k[2] && $o['z'] > $k[1] && $o['z'] < $k[3]);
        if (! $masuk) {
            $o['u'] = 0;
        } elseif (! ($o['u'] ?? 0)) {
            $o['u'] = array_filter($s['h'], fn ($h) => $h['m'] === 'kejar' && $h['k'] === $id && hypot($h['x'] - $o['x'], $h['z'] - $o['z']) < self::KETAHUAN && Peta::tembus($s['pintu'], $h['x'], $h['z'], $o['x'], $o['z'])) ? 2 : 1;
        }
    }

    private static function pingsan(array &$s, array &$h, float $lama): void
    {
        self::jatuhin($s, $h);
        $h['m'] = 'pingsan';
        $h['k'] = 0;
        $h['sampai'] = $s['t'] + $lama;
    }

    private static function rusak(array &$s, int $id, int $i, float $bagian, float $kencang): void
    {
        $b = $s['barang'][$i] ?? null;
        if (! $b || isset($b['hilang']) || $b['p'] !== $id) {
            return;
        }
        [$x, $z] = self::letak($s, $b);
        foreach ($s['h'] as &$h) { // dilempar kena hantu
            if ($kencang > 4 && $h['m'] !== 'pingsan' && hypot($h['x'] - $x, $h['z'] - $z) < 1.5) {
                self::pingsan($s, $h, 2.5 + (Peta::BARANG[$b['j']][4] ?? 0.5) * 1.5);
                self::catat($s, ['j' => 'hantam', 'p' => $id, 'h' => $h['j'], 'x' => $x, 'z' => $z]);
            }
        }
        unset($h);
        if ($b['j'] === 'helm') {
            return;
        }
        self::bunyi($s, $x, $z, min(16, 6 + $kencang * 1.6));
        $rugi = (int) min($b['n'], max(1, round($b['n0'] * $bagian)));
        $b['n'] -= $rugi;
        $s['catatan'][$id]['pecah'] += $rugi;
        $hancur = $b['n'] < $b['n0'] * 0.2;
        if ($hancur) {
            $s['catatan'][$id]['pecah'] += $b['n'];
            $b = [...$b, 'n' => 0, 'p' => 0, 'g' => -1, 'x' => $x, 'z' => $z, 'hilang' => 1];
        }
        $s['barang'][$i] = $b;
        self::catat($s, ['j' => $hancur ? 'hancur' : 'retak', 'p' => $id, 'b' => $i, 'v' => $hancur ? $b['n0'] : $rugi, 'x' => round($x, 2), 'y' => $b['y'], 'z' => round($z, 2)]);
    }

    private static function setor(array &$s, int $id): void
    {
        $z = $s['setor'][$s['ke']] ?? null;
        $o = $s['o'][$id];
        if (! $z || $z['beres'] || $z['isi'] < $z['butuh'] || hypot($o['x'] - $z['x'], $o['z'] - $z['z']) > 4) {
            return;
        }
        foreach (self::dalamZona($s, $z) as $i) {
            $s['barang'][$i] = [...$s['barang'][$i], 'hilang' => 1, 'p' => 0];
        }
        $s['setor'][$s['ke']]['beres'] = $s['t'];
        $s['uang'] += $z['isi'];
        $s['catatan'][$id]['setor'] += $z['isi'];
        self::bunyi($s, $z['x'], $z['z'], 14);
        $s['ke']++;
        if (! isset($s['setor'][$s['ke']])) {
            $s['pulang'] = $s['t'];
        }
        self::catat($s, ['j' => 'setor', 'p' => $id, 'v' => $z['isi'], 'x' => $z['x'], 'z' => $z['z'], 'pulang' => $s['pulang'] ? 1 : 0]);
    }

    /** Nomor barang berharga yang ada di lingkaran setor ini. */
    private static function dalamZona(array $s, array $z): array
    {
        return array_keys(array_filter($s['barang'], function ($b) use ($s, $z) {
            if (isset($b['hilang']) || $b['j'] === 'helm' || $b['p'] < 0) {
                return false;
            }
            [$x, $q] = self::letak($s, $b);

            return abs($x - $z['x']) < self::ZONA && abs($q - $z['z']) < self::ZONA;
        }));
    }

    // ---------------------------------------------------------------- satu langkah (0,1 detik)

    private static function langkah(array &$s): void
    {
        $t = $s['t'];
        $hidup = [];
        foreach ($s['o'] as $id => &$o) {
            if ($o['mati']) {
                continue;
            }
            if ($t - $o['lihat'] > 8) { // HP-nya hilang: barangnya dilepas, hantu nggak peduli
                $o['pg'] = $o['dr'] = -1;
                $o['gn'] = 0;
                foreach ($s['barang'] as &$b) {
                    if ($b['p'] === $id) {
                        $b['p'] = 0;
                        $b['y'] = $b['g'] < 0 ? 0 : $b['y'];
                    }
                }
                unset($b);
                foreach ($s['g'] as &$g) {
                    $g['p'] = $g['p'] === $id ? 0 : $g['p'];
                }
                unset($g);

                continue;
            }
            $hidup[$id] = $o;
        }
        unset($o);

        // Lingkaran setor, helm teman, dan pulang
        if (isset($s['setor'][$s['ke']])) {
            $s['setor'][$s['ke']]['isi'] = array_sum(array_map(fn ($i) => $s['barang'][$i]['n'], self::dalamZona($s, $s['setor'][$s['ke']])));
        }
        foreach ($s['barang'] as $i => $b) {
            if ($b['j'] !== 'helm' || isset($b['hilang']) || ! isset($b['angkat'])) { // helm harus dibawa teman dulu
                continue;
            }
            [$x, $z] = self::letak($s, $b);
            $aman = Peta::kotak($x, $z) === [2, 0];
            foreach ($s['setor'] as $q) {
                $aman = $aman || (abs($x - $q['x']) < self::ZONA && abs($z - $q['z']) < self::ZONA);
            }
            if ($aman) {
                $s['barang'][$i]['hilang'] = 1;
                $s['o'][$b['o']] = [...$s['o'][$b['o']], 'mati' => 0, 'hp' => (int) round($s['o'][$b['o']]['maks'] / 2), 'x' => round($x, 2), 'z' => round($z, 2), 'y' => 0, 'kebal' => $t + 4, 'g' => 0];
                foreach (array_keys(array_filter($hidup, fn ($o) => hypot($o['x'] - $x, $o['z'] - $z) < 4)) as $id) {
                    $s['catatan'][$id]['tolong']++;
                }
                self::catat($s, ['j' => 'bangkit', 'p' => $b['o'], 'x' => round($x, 2), 'z' => round($z, 2)]);
            }
        }
        if ($s['pulang'] && $hidup && ! array_filter($hidup, fn ($o) => Peta::kotak($o['x'], $o['z']) !== [2, 0])) {
            [$s['tamat'], $s['tamat_t']] = ['beres', $t];
            self::catat($s, ['j' => 'pulang']);

            return;
        }
        if ($t >= $s['habis']) {
            [$s['tamat'], $s['tamat_t']] = ['waktu', $t];

            return;
        }
        $s['suara'] = array_values(array_filter($s['suara'], fn ($q) => $t - $q[3] < 0.6));
        if ($t - $s['mulai'] > self::TENANG) {
            foreach (array_keys($s['h']) as $i) {
                self::gerakHantu($s, $i, $hidup);
            }
        }
        if (! array_filter($s['o'], fn ($o) => ! $o['mati'])) {
            [$s['tamat'], $s['tamat_t']] = ['tumbang', $t];
        }
    }

    private static function jatuhin(array &$s, array &$h): void
    {
        if ($h['bawa'] >= 0 && isset($s['barang'][$h['bawa']])) {
            $s['barang'][$h['bawa']] = [...$s['barang'][$h['bawa']], 'p' => 0, 'x' => round($h['x'], 2), 'z' => round($h['z'], 2), 'y' => 0, 'g' => -1];
        }
        $h['bawa'] = -1;
    }

    /** Jalan ke arah tujuan. Mengembalikan true kalau sudah sampai / nggak ada jalan. */
    private static function jalan(array &$s, array &$h, float $kec): bool
    {
        if ($h['tx'] === null || Peta::kotak($h['tx'], $h['tz']) === [2, 0]) {
            return true;
        }
        $q = Peta::langkah($s['sel'], $s['pintu'], $h['x'], $h['z'], $h['tx'], $h['tz'], self::$ingat);
        if (! $q) {
            return true;
        }
        [$dx, $dz] = [$q[0] - $h['x'], $q[1] - $h['z']];
        $j = hypot($dx, $dz);
        if (hypot($h['tx'] - $h['x'], $h['tz'] - $h['z']) < 0.25) {
            return true;
        }
        $l = min($j, $kec * self::LANGKAH);
        $h['x'] += $dx / max($j, 0.001) * $l;
        $h['z'] += $dz / max($j, 0.001) * $l;
        $h['a'] = atan2(-$dx, -$dz);

        return false;
    }

    private static function acak(array $s, array &$h, int $minimal = 1): void
    {
        $sini = implode(',', Peta::kotak($h['x'], $h['z']));
        $jauh = Peta::jarak($s['sel'], $s['pintu'], isset($s['sel'][$sini]) ? $sini : '2,-1');
        $pilihan = array_filter($jauh, fn ($j, $k) => $j >= $minimal && $k !== '2,0', ARRAY_FILTER_USE_BOTH) ?: array_diff_key($jauh, ['2,0' => 1]);
        $q = $s['sel'][array_rand($pilihan)];
        $h['tx'] = $q['x'] * Peta::K + random_int(-20, 20) / 10;
        $h['tz'] = $q['z'] * Peta::K + random_int(-20, 20) / 10;
    }

    private static function gerakHantu(array &$s, int $i, array $hidup): void
    {
        $h = &$s['h'][$i];
        $t = $s['t'];
        [, , , $ronda, $kejar, $sakit] = self::HANTU[$h['j']];
        if ($h['m'] === 'pingsan') {
            if ($t < $h['sampai']) {
                return;
            }
            $h['m'] = 'ronda';
            $h['tx'] = null;
        }
        $aman = fn ($o) => ($o['u'] ?? 0) === 1;
        $lihat = fn ($o) => Peta::tembus($s['pintu'], $h['x'], $h['z'], $o['x'], $o['z']);
        $jarak = fn ($o) => hypot($o['x'] - $h['x'], $o['z'] - $h['z']);
        $incaran = array_filter($hidup, fn ($o, $id) => ! $s['o'][$id]['mati'] && Peta::kotak($o['x'], $o['z']) !== [2, 0], ARRAY_FILTER_USE_BOTH);

        if ($h['m'] === 'kabur') { // habis menyerang / kaget: menjauh dulu
            if (self::jalan($s, $h, $kejar * 1.1) || $t > $h['sampai']) {
                self::jatuhin($s, $h);
                $h['m'] = 'ronda';
                $h['tx'] = null;
                $h['jeda'] = $t + 4;
            }

            return;
        }

        if ($h['j'] === 'tuyul') {
            foreach ($incaran as $o) {
                if ($jarak($o) < 1.9 && $lihat($o)) {
                    $kaget = $h['bawa'];
                    self::jatuhin($s, $h);
                    self::acak($s, $h, 2);
                    $h['m'] = 'kabur';
                    $h['sampai'] = $t + 9;
                    self::catat($s, ['j' => 'kaget', 'h' => $i, 'b' => $kaget, 'x' => round($h['x'], 2), 'z' => round($h['z'], 2)]);

                    return;
                }
            }
            if ($h['bawa'] >= 0) {
                $s['barang'][$h['bawa']] = [...$s['barang'][$h['bawa']], 'x' => round($h['x'], 2), 'z' => round($h['z'], 2), 'y' => 0.95, 'g' => -1];
                if (self::jalan($s, $h, $kejar * 0.8)) {
                    self::jatuhin($s, $h);
                    $h['jeda'] = $t + 10;
                    $h['tx'] = null;
                }

                return;
            }
            $b = $s['barang'][$h['k'] - 1] ?? null;
            if ($h['m'] === 'incar' && $b && ! isset($b['hilang']) && $b['p'] === 0) {
                [$h['tx'], $h['tz']] = self::letak($s, $b);
                if (self::jalan($s, $h, $kejar * 0.7) && hypot($h['tx'] - $h['x'], $h['tz'] - $h['z']) < 0.6) {
                    $s['barang'][$h['k'] - 1]['p'] = -1 - $i;
                    $h['bawa'] = $h['k'] - 1;
                    $h['m'] = 'ronda';
                    self::acak($s, $h, 2);
                    self::catat($s, ['j' => 'nyolong', 'h' => $i, 'b' => $h['bawa'], 'x' => round($h['x'], 2), 'z' => round($h['z'], 2)]);
                }

                return;
            }
            $h['m'] = 'ronda';
            if ($t > $h['jeda'] && random_int(1, 40) === 1) {
                $bisa = array_keys(array_filter($s['barang'], fn ($b) => ! isset($b['hilang']) && $b['p'] === 0 && $b['j'] !== 'helm' && Peta::BARANG[$b['j']][4] <= 2 && Peta::kotak(...self::letak($s, $b)) !== [2, 0]));
                if ($bisa) {
                    $h['k'] = $bisa[array_rand($bisa)] + 1;
                    $h['m'] = 'incar';
                }
            }
        } elseif ($h['j'] === 'manekin') {
            foreach ($incaran as $o) { // dilihat orang = beku
                $sudut = atan2(-($h['x'] - $o['x']), -($h['z'] - $o['z'])) - $o['a'];
                if ($jarak($o) < 15 && cos($sudut) > 0.72 && $lihat($o)) {
                    $h['m'] = 'beku';

                    return;
                }
            }
            $dekat = array_filter($incaran, fn ($o) => ! $aman($o) && $jarak($o) < 13 && ($lihat($o) || $jarak($o) < 7));
            uasort($dekat, fn ($a, $b) => $jarak($a) <=> $jarak($b));
            $id = array_key_first($dekat);
            if (! $id || $t < $h['jeda']) {
                $h['m'] = 'ronda';
                $h['k'] = 0;

                return;
            }
            [$h['m'], $h['k'], $h['tx'], $h['tz']] = ['kejar', $id, $dekat[$id]['x'], $dekat[$id]['z']];
        } elseif ($h['j'] === 'kuping') {
            $dengar = array_filter($s['suara'], fn ($q) => hypot($q[0] - $h['x'], $q[1] - $h['z']) < $q[2] && Peta::kotak($q[0], $q[1]) !== [2, 0]);
            if ($dengar && $t > $h['jeda']) {
                usort($dengar, fn ($a, $b) => $b[2] <=> $a[2]);
                [$h['m'], $h['tx'], $h['tz'], $h['sampai']] = ['kejar', $dengar[0][0], $dengar[0][1], $t + 6];
            }
        } else { // Tuan Lentera
            $terlihat = $t < $h['jeda'] ? [] : array_filter($incaran, function ($o) use ($h, $jarak, $lihat, $aman) {
                $jauh = ($o['s'] ? 12 : 7) * ($o['g'] === 3 ? 0.6 : 1);
                $sudut = atan2(-($o['x'] - $h['x']), -($o['z'] - $h['z'])) - $h['a'];

                return ! $aman($o) && $jarak($o) < $jauh && ($jarak($o) < 2 || cos($sudut) > ($h['m'] === 'kejar' ? 0 : 0.42)) && $lihat($o);
            });
            if ($terlihat) {
                uasort($terlihat, fn ($a, $b) => $jarak($a) <=> $jarak($b));
                $id = array_key_first($terlihat);
                [$h['m'], $h['k'], $h['tx'], $h['tz'], $h['sampai']] = ['kejar', $id, $terlihat[$id]['x'], $terlihat[$id]['z'], $t + 5];
            }
        }

        if ($h['m'] === 'kejar') {
            foreach ($incaran as $id => $o) {
                $kena = $h['j'] === 'kuping' ? ($jarak($o) < 1.2 && ($o['g'] === 1 || $o['g'] === 2 || $jarak($o) < 0.6)) : $jarak($o) < 1.2;
                if ($kena && ! $aman($o) && $t > $h['jeda'] && $t > $s['o'][$id]['kebal'] && $lihat($o)) {
                    self::pukul($s, $id, $i, $sakit);
                    $h['jeda'] = $t + 3;
                    if ($h['j'] === 'manekin') { // hilang, muncul lagi di ruangan jauh
                        self::acak($s, $h, 2);
                        [$h['x'], $h['z'], $h['m'], $h['k'], $h['jeda']] = [$h['tx'], $h['tz'], 'ronda', 0, $t + 8];
                    } elseif ($h['j'] !== 'lentera') {
                        self::acak($s, $h, 2);
                        $h['m'] = 'kabur';
                        $h['sampai'] = $t + 5;
                    }

                    return;
                }
            }
            if (self::jalan($s, $h, $t < $h['jeda'] ? $ronda : $kejar) && $t > $h['sampai'] - 4 || ($h['j'] !== 'manekin' && $t > $h['sampai'])) {
                $h['m'] = 'ronda';
                $h['tx'] = null;
                $h['k'] = 0;
            }

            return;
        }
        if ($h['tx'] === null || self::jalan($s, $h, $ronda)) {
            self::acak($s, $h);
        }
    }

    private static function pukul(array &$s, int $id, int $i, int $sakit): void
    {
        $o = &$s['o'][$id];
        $h = $s['h'][$i];
        $o['hp'] = max(0, $o['hp'] - $sakit);
        $o['kebal'] = $s['t'] + 2;
        self::catat($s, ['j' => 'kena', 'p' => $id, 'h' => $i, 'x' => round($h['x'], 2), 'z' => round($h['z'], 2)]);
        if ($o['hp'] > 0) {
            return;
        }
        $o['mati'] = 1;
        foreach ($s['barang'] as &$b) {
            if ($b['p'] === $id) {
                $b['p'] = 0;
                $b['y'] = $b['g'] < 0 ? 0 : $b['y'];
            }
        }
        unset($b);
        foreach ($s['g'] as &$g) {
            $g['p'] = $g['p'] === $id ? 0 : $g['p'];
        }
        unset($g);
        $o['pg'] = $o['dr'] = -1;
        $o['gn'] = $o['y'] = 0;
        self::turun($s, $id);
        $s['catatan'][$id]['tumbang']++;
        $s['barang'][] = ['j' => 'helm', 'o' => $id, 'x' => $o['x'], 'y' => 0, 'z' => $o['z'], 'a' => 0, 'n' => 0, 'n0' => 0, 'p' => 0, 'g' => -1];
        self::catat($s, ['j' => 'tumbang', 'p' => $id, 'x' => $o['x'], 'z' => $o['z']]);
    }

    /** Yang dikirim ke HP */
    public static function untukHp(array $s): array
    {
        $q = fn ($v) => round($v, 2);

        return [
            'o' => (object) array_map(fn ($o) => [$q($o['x']), $q($o['z']), $o['a'], $o['p'], $o['g'], $o['s'], round($o['w'], 3), $o['hp'], $o['maks'], $o['mati'], $o['pg'], $o['t'], $o['dr'], $o['garam'], $o['u'] ?? 0, $o['y'] ?? 0, $o['gn'] ?? 0], $s['o']),
            'b' => array_map(fn ($b) => isset($b['hilang']) ? 0 : [$q($b['x']), $q($b['y']), $q($b['z']), $b['a'], $b['n'], $b['p'], $b['g'], $b['j'] === 'helm' ? $b['o'] : 0], $s['barang']),
            'g' => array_map(fn ($g) => [$q($g['x']), $q($g['z']), $g['a'], $g['p']], $s['g']),
            'h' => array_map(fn ($h) => [$q($h['x']), $q($h['z']), $q($h['a']), $h['m'], $h['m'] === 'kejar' ? $h['k'] : 0], $s['h']),
            's' => array_map(fn ($z) => [$z['isi'], $z['beres'] ? 1 : 0], $s['setor']),
            'ke' => $s['ke'], 'pulang' => $s['pulang'] ? 1 : 0, 'uang' => $s['uang'], 'sisa' => max(0, round($s['habis'] - $s['t'], 1)), 'tamat' => $s['tamat'], 'kejadian' => $s['kejadian'],
        ];
    }
}
