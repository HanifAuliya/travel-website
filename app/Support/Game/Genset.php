<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Mati Lampu: satu pemburu (Si Ijuk) lawan semua. Orang benerin genset, buka gerbang, lalu kabur; pemburu ngurung mereka satu-satu.
 *
 * Tiap HP ngitung badannya sendiri & ngirim lagi ngerjain apa; server (cache) yang ngitung semua kemajuan & siapa kena apa.
 * Kondisi orang: 0 sehat, 1 luka, 2 tumbang, 3 digotong, 4 dikurung, 5 kalah, 6 lolos. Fase: main → hasil → selesai.
 */
class Genset extends Aturan
{
    public const JEDA = 14;

    public const WAKTU = 660;

    /** Semua genset nyala: tinggal segini detik buat kabur */
    public const RUNTUH = 150;

    public const WAKTU_HASIL = 9;

    public const HILANG = 12;

    public const L_GENSET = 42;

    public const L_OBATI = 10;

    public const L_TOLONG = 1.3;

    public const L_GERBANG = 14;

    public const L_HANCUR = 2.2;

    public const L_GOTONG = 15;

    public const L_KURUNG = 50;

    public const L_DARAH = 100;

    public const JEDA_LOLONG = 35;

    /** Pekerjaan yang lagi dipegang (kolom k): sisanya nomor bendanya */
    private const GENSET = 100;

    private const OBATI = 200;

    private const TOLONG = 300;

    private const GERBANG = 400;

    private const HANCUR = 500;

    private const LOKER = 600;

    public static function gudang(): Repository
    {
        return Umpet::gudang();
    }

    public static function token(GameRoom $room, int $pemain): string
    {
        $tok = hash_hmac('sha256', "genset:{$room->id}:$pemain:" . $room->isi('mulai_at', ''), (string) config('app.key'));
        self::gudang()->put("genset:tok:$tok", [$room->id, $pemain, $room->isi('mulai_at', '')], now()->addHours(6));

        return $tok;
    }

    public static function pemilik(mixed $tok): ?array
    {
        return is_string($tok) ? self::gudang()->get("genset:tok:$tok") : null;
    }

    public static function info(int $room): array
    {
        return self::gudang()->get("genset:info:$room", []);
    }

    private static function ubah(int $room, callable $f): array
    {
        return self::gudang()->lock("genset:kunci:$room", 5)->betweenBlockedAttemptsSleepFor(8)->block(3, function () use ($room, $f) {
            $info = self::info($room);
            if ($info && $baru = $f($info)) {
                self::gudang()->put("genset:info:$room", $info = $baru, now()->addHours(2));
            }

            return $info;
        });
    }

    public static function posisi(int $room, array $ids): array
    {
        return array_filter(collect($ids)->mapWithKeys(fn ($id) => [$id => self::gudang()->get("genset:pos:$room:$id")])->all());
    }

    public static function simpanPosisi(int $room, int $id, array $pos): void
    {
        self::gudang()->put("genset:pos:$room:$id", $pos, now()->addHours(2));
    }

    /** Berapa genset yang harus nyala buat sekian orang */
    public static function butuh(int $orang): int
    {
        return min(5, max(2, $orang + 1 - intdiv($orang, 3)));
    }

    /** Majukan keadaan bareng (maks ±8×/detik), sekalian proses aksi satu orang: [[nama, nomor], …] */
    public static function lapor(int $room, int $id, array $info, array $aksi = []): array
    {
        if (! $aksi && microtime(true) - $info['detak'] < 0.12) {
            return $info;
        }

        return self::ubah($room, function ($i) use ($room, $id, $aksi) {
            $t = microtime(true);
            if ($i['usai'] || $t < $i['hijau']) {
                return null;
            }
            $dt = min(0.6, max(0, $t - max($i['detak'], $i['hijau'])));
            $i['detak'] = $t;
            $pos = array_filter(self::posisi($room, $i['ids']), fn ($p) => $t - $p['w'] < 2.5);
            foreach ($aksi as [$nama, $no]) {
                self::laku($i, $pos, $id, (string) $nama, (int) $no, $t);
            }
            self::maju($i, $pos, $t, $dt);

            return $i;
        });
    }

    private static function jarak(?array $p, array $q): float
    {
        return $p ? hypot($p['x'] - ($q['x'] ?? $q[0]), $p['z'] - ($q['z'] ?? $q[1])) : 999;
    }

    private static function catat(array &$i, string $apa, int $id): void
    {
        $i['catat'][$apa][$id] = ($i['catat'][$apa][$id] ?? 0) + 1;
    }

    /** Pemburu melepas yang digotong; $kondisi barunya */
    private static function lepas(array &$i, int $kondisi, float $t): void
    {
        if ($g = $i['gotong']) {
            $i['kondisi'][$g[0]] = $kondisi;
            $i['kebal'][$g[0]] = $t + 3;
            $i['gotong'] = null;
        }
    }

    private static function laku(array &$i, array $pos, int $id, string $nama, int $no, float $t): void
    {
        $aku = $pos[$id] ?? null;
        if (! $aku) {
            return;
        }
        if ($id !== $i['pemburu']) {
            $bisa = ($i['kondisi'][$id] ?? 5) < 2;
            if ($nama === 'papan' && $bisa && ($i['papan'][$no] ?? 9) === 0) {
                $p = array_slice(GensetPeta::jenis('papan')[$no], 1, 2);
                if (self::jarak($aku, $p) < 2.4) {
                    $i['papan'][$no] = 1;
                    if (self::jarak($pos[$i['pemburu']] ?? null, $p) < 1.9) {
                        $i['pusing'] = $t + 2.6;
                        self::lepas($i, 1, $t);
                        self::catat($i, 'getok', $id);
                    }
                }
            } elseif ($nama === 'cek' && $bisa && $aku['k'] >= self::GENSET && $aku['k'] < self::OBATI && ($g = $aku['k'] - self::GENSET) >= 0 && isset($i['gen'][$g]) && $i['gen'][$g] < 100 && $t > ($i['cek'][$id] ?? 0)) {
                $i['cek'][$id] = $t + 1.5;
                $i['gen'][$g] = max(0, min(100, $i['gen'][$g] + ($no > 1 ? 4 : ($no > 0 ? 0 : -9))));
                if ($no < 1) {
                    $i['ribut'] = [$g, round($t, 3)];
                }
            }

            return;
        }
        if ($t < $i['pusing']) {
            return;
        }
        if ($nama === 'pukul' && ! $i['gotong'] && $t > $i['pukul'] && ($i['kondisi'][$no] ?? 9) < 2 && $t > ($i['kebal'][$no] ?? 0) && self::jarak($aku, $pos[$no] ?? [999, 999]) < 3.3 && intdiv($pos[$no]['k'] ?? 0, 100) * 100 !== self::LOKER) {
            $i['kondisi'][$no]++;
            $i['kebal'][$no] = $t + 1.8;
            $i['darah'][$no] = self::L_DARAH;
            $i['obat'][$no] = 0;
            $i['pukul'] = $t + 2.4;
            self::catat($i, 'pukul', $no);
        } elseif ($nama === 'angkat' && ! $i['gotong'] && ($i['kondisi'][$no] ?? 9) === 2 && self::jarak($aku, $pos[$no] ?? [999, 999]) < 2.6) {
            $i['kondisi'][$no] = 3;
            $i['gotong'] = [$no, 0];
        } elseif ($nama === 'loker' && ! $i['gotong'] && ($l = GensetPeta::jenis('loker')[$no] ?? null) && self::jarak($aku, [$l[1], $l[2]]) < 2.2) {
            foreach ($pos as $o => $p) {
                if ($p['k'] === self::LOKER + $no && ($i['kondisi'][$o] ?? 9) < 2) {
                    $i['kondisi'][$o] = 3;
                    $i['darah'][$o] = self::L_DARAH;
                    $i['gotong'] = [$o, 0];
                    break;
                }
            }
        } elseif ($nama === 'kurung' && $i['gotong'] && isset(GensetPeta::KURUNGAN[$no]) && ! in_array($no, array_column($i['kurung'], 0), true) && self::jarak($aku, GensetPeta::KURUNGAN[$no]) < 2.8) {
            $o = $i['gotong'][0];
            $i['gotong'] = null;
            $i['tahap'][$o] = ($i['tahap'][$o] ?? 0) + 1;
            $i['kondisi'][$o] = $i['tahap'][$o] > 2 ? 5 : 4;
            if ($i['kondisi'][$o] === 4) {
                $i['kurung'][$o] = [$no, self::L_KURUNG, 0];
            }
            self::catat($i, 'kurung', $o);
        } elseif ($nama === 'lepas') {
            self::lepas($i, 2, $t);
        } elseif ($nama === 'lolong' && $t > $i['lolong'] + self::JEDA_LOLONG) {
            $i['lolong'] = round($t, 3);
        }
    }

    private static function maju(array &$i, array $pos, float $t, float $dt): void
    {
        $orang = array_keys($i['kondisi']);
        $kerja = fn (int $jenis, int $no) => array_values(array_filter($orang, fn ($o) => $i['kondisi'][$o] < 2 && ($pos[$o]['k'] ?? 0) === $jenis + $no));
        // genset
        $nyala = count(array_filter($i['gen'], fn ($g) => $g >= 100));
        foreach ($i['titik'] as $n => $titik) {
            if ($i['gen'][$n] >= 100 || $nyala >= $i['butuh']) {
                continue;
            }
            if ($tukang = array_filter($kerja(self::GENSET, $n), fn ($o) => self::jarak($pos[$o], $titik) < 2.6)) {
                $i['gen'][$n] = min(100, $i['gen'][$n] + [0, 1, 1.75, 2.3, 2.7][min(4, count($tukang))] * $dt * 100 / self::L_GENSET);
                if ($i['gen'][$n] >= 100) {
                    $nyala++;
                    foreach ($tukang as $o) {
                        self::catat($i, 'genset', $o);
                    }
                }
            }
        }
        if ($nyala >= $i['butuh'] && ! $i['listrik']) {
            $i['listrik'] = round($t, 3);
        }
        // gerbang
        foreach (GensetPeta::SAKLAR as $n => $s) {
            if ($i['listrik'] && $i['gerbang'][$n] < 100 && array_filter($kerja(self::GERBANG, $n), fn ($o) => self::jarak($pos[$o], $s) < 2.4)) {
                $i['gerbang'][$n] = min(100, $i['gerbang'][$n] + $dt * 100 / self::L_GERBANG);
            }
        }
        // pemburu menghancurkan papan
        $h = ($pos[$i['pemburu']]['k'] ?? 0) - self::HANCUR;
        if ($h >= 0 && $h < 100 && ($i['papan'][$h] ?? 0) === 1 && $t > $i['pusing']) {
            $i['hancur'] = [$h, ($i['hancur'][0] ?? -1) === $h ? $i['hancur'][1] + $dt : $dt];
            if ($i['hancur'][1] >= self::L_HANCUR) {
                $i['papan'][$h] = 2;
                $i['hancur'] = null;
            }
        } else {
            $i['hancur'] = null;
        }
        // digotong: berontak terus sampai lepas
        if ($i['gotong']) {
            $i['gotong'][1] += $dt * ((($pos[$i['gotong'][0]]['s'] ?? 0) & 4) ? 1.7 : 1);
            if ($i['gotong'][1] >= self::L_GOTONG) {
                $i['pusing'] = $t + 1.6;
                self::lepas($i, 1, $t);
            }
        }
        $sendiri = count($orang) === 1;
        foreach ($orang as $o) {
            $k = $i['kondisi'][$o];
            if ($k === 4) {
                $penolong = array_filter($kerja(self::TOLONG, $i['kurung'][$o][0]), fn ($x) => self::jarak($pos[$x], GensetPeta::KURUNGAN[$i['kurung'][$o][0]]) < 2.6);
                $i['kurung'][$o][1] -= $penolong ? 0 : $dt;
                $i['kurung'][$o][2] = $penolong ? $i['kurung'][$o][2] + $dt : 0;
                if ($i['kurung'][$o][2] >= self::L_TOLONG || ($sendiri && $i['tahap'][$o] === 1 && $i['kurung'][$o][1] < self::L_KURUNG - 9)) {
                    unset($i['kurung'][$o]);
                    $i['kondisi'][$o] = 1;
                    $i['kebal'][$o] = $t + 6;
                    if ($penolong) {
                        self::catat($i, 'nolong', reset($penolong));
                    }
                } elseif ($i['kurung'][$o][1] <= 0) {
                    if (++$i['tahap'][$o] > 2) {
                        unset($i['kurung'][$o]);
                        $i['kondisi'][$o] = 5;
                    } else {
                        $i['kurung'][$o][1] = self::L_KURUNG;
                    }
                }
            } elseif ($k === 1 || $k === 2) {
                $tabib = array_values(array_filter($orang, fn ($x) => $x !== $o && $i['kondisi'][$x] < 2 && ($pos[$x]['k'] ?? 0) === self::OBATI && ($pos[$x]['o'] ?? 0) === $o && self::jarak($pos[$x], $pos[$o] ?? [999, 999]) < 2.4));
                $i['obat'][$o] = ($i['obat'][$o] ?? 0) + count($tabib) * $dt;
                if ($i['obat'][$o] >= self::L_OBATI) {
                    $i['kondisi'][$o]--;
                    $i['obat'][$o] = 0;
                    self::catat($i, 'obati', $tabib[0]);
                } elseif ($k === 2 && ! $tabib && ($i['darah'][$o] -= $dt) <= 0) {
                    $i['kondisi'][$o] = 5;
                }
            }
            if ($i['kondisi'][$o] < 3 && isset($pos[$o])) {
                foreach (GensetPeta::GERBANG as $n => $g) {
                    if ($i['gerbang'][$n] >= 100 && abs($pos[$o]['x']) > abs($g[0]) + 1.6 && $pos[$o]['x'] * $g[0] > 0) {
                        $i['kondisi'][$o] = 6;
                    }
                }
                if ($i['lubang'] !== null && self::jarak($pos[$o], GensetPeta::LUBANG[$i['lubang']]) < 0.95) {
                    $i['kondisi'][$o] = 6;
                }
            }
        }
        $sisa = array_filter($i['kondisi'], fn ($k) => $k < 5);
        // tinggal sendirian & listrik belum nyala: ada lubang kabur
        if (count($sisa) === 1 && ! $sendiri && ! $i['listrik'] && $i['lubang'] === null) {
            $i['lubang'] = array_rand(GensetPeta::LUBANG);
        }
        $habis = $t > $i['hijau'] + self::WAKTU || ($i['listrik'] && $t > $i['listrik'] + self::RUNTUH);
        $pasrah = ! array_filter($sisa, fn ($k) => $k < 2 || $k === 3) && ! ($sendiri && in_array(4, $sisa, true) && max($i['tahap'] ?: [0]) === 1);
        if (! $sisa || $habis || $pasrah) {
            self::tutup($i);
        }
    }

    private static function tutup(array &$i): void
    {
        $i['kondisi'] = array_map(fn ($k) => $k === 6 ? 6 : 5, $i['kondisi']);
        $i['kurung'] = [];
        $i['gotong'] = null;
        $lolos = count(array_filter($i['kondisi'], fn ($k) => $k === 6));
        $i['usai'] = $lolos * 2 >= count($i['kondisi']) ? 'orang' : 'pemburu';
    }

    // ---------------------------------------------------------------- aturan

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $ids = $pemain->pluck('id')->shuffle()->values()->all();
        $sesi = $room->isi('genset', []) + ['pernah' => []];
        $belum = array_values(array_diff($ids, $sesi['pernah'])); // pemburunya gantian
        $sesi['pernah'] = $belum ? $sesi['pernah'] : [];
        $pemburu = $belum[0] ?? $ids[0];
        $sesi['pernah'][] = $pemburu;
        $mulai = now()->toIso8601String() . '-' . random_int(100, 999);
        foreach ($ids as $id) {
            self::gudang()->forget("genset:pos:{$room->id}:$id");
        }
        $orang = array_values(array_diff($ids, [$pemburu]));
        $butuh = self::butuh(count($orang));
        $titik = collect(GensetPeta::GENSET)->shuffle()->take($butuh + 2)->values()->all();
        $dia = collect(GensetPeta::PEMBURU)->random();
        $muncul = collect(GensetPeta::ORANG)->sortByDesc(fn ($p) => hypot($p[0] - $dia[0], $p[1] - $dia[1]))->take(max(7, count($orang)))->shuffle()->take(count($orang))->values()->all();
        self::gudang()->put("genset:info:{$room->id}", [
            'main' => $mulai, 'ids' => $ids, 'pemburu' => $pemburu, 'hijau' => round(microtime(true) + self::JEDA, 3), 'detak' => 0, 'usai' => null,
            'butuh' => $butuh, 'titik' => $titik, 'gen' => array_fill(0, count($titik), 0), 'listrik' => 0, 'gerbang' => [0, 0], 'lubang' => null,
            'kondisi' => array_fill_keys($orang, 0), 'kebal' => [], 'obat' => [], 'darah' => [], 'tahap' => [], 'kurung' => [], 'gotong' => null, 'cek' => [], 'ribut' => null,
            'papan' => array_fill(0, count(GensetPeta::jenis('papan')), 0), 'hancur' => null, 'pusing' => 0, 'pukul' => 0, 'lolong' => 0, 'catat' => [],
            'muncul' => [$pemburu => $dia] + array_combine($orang, $muncul),
        ], now()->addHours(2));
        $room->fase('main', ['mulai_at' => $mulai, 'urutan' => $ids, 'pemburu' => $pemburu, 'genset' => $sesi, 'hasil' => null]);

        return null;
    }

    public static function batas(GameRoom $room): Carbon
    {
        return $room->fase_at->copy()->addSeconds($room->fase === 'main' ? self::JEDA + self::WAKTU + 3 : self::WAKTU_HASIL);
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void {}

    public function lanjut(GameRoom $room): void
    {
        if ($room->fase === 'main') {
            $info = self::ubah($room->id, function ($i) {
                $i['usai'] ?: self::tutup($i);

                return $i;
            }) ?: ['usai' => 'pemburu'];
            $room->fase('hasil', ['hasil' => ['usai' => $info['usai'], 'kondisi' => $info['kondisi'] ?? [], 'catat' => $info['catat'] ?? []]]);
        } else {
            $hasil = $room->isi('hasil', []);
            $menang = array_keys(array_filter($hasil['kondisi'] ?? [], fn ($k) => $k === 6));
            if (($hasil['usai'] ?? '') === 'pemburu') {
                $menang[] = $room->isi('pemburu');
            }
            $room->selesai('genset', array_values(array_intersect($menang, $room->aktif()->pluck('id')->all())));
        }
    }

    public function periksa(GameRoom $room): void
    {
        if ($room->fase === 'main' && $info = self::info($room->id)) {
            $t = microtime(true);
            if ($t > $info['hijau'] + self::HILANG) { // yang pergi dianggap kalah; pemburunya pergi = semua lolos
                $aktif = $room->aktif()->pluck('id')->all();
                $pos = self::posisi($room->id, $info['ids']);
                $hilang = array_filter($info['ids'], fn ($id) => ! in_array($id, $aktif, true) || $t - ($pos[$id]['w'] ?? $info['hijau'] + 14) > self::HILANG);
                if (array_filter($hilang, fn ($id) => ($info['kondisi'][$id] ?? 0) < 5)) {
                    $info = self::ubah($room->id, function ($i) use ($hilang) {
                        $kabur = in_array($i['pemburu'], $hilang, true);
                        foreach ($i['kondisi'] as $id => $k) {
                            if ($k < 5 && ($kabur || in_array($id, $hilang, true))) {
                                $i['kondisi'][$id] = $kabur && ! in_array($id, $hilang, true) ? 6 : 5;
                                unset($i['kurung'][$id]);
                                $i['gotong'] = ($i['gotong'][0] ?? 0) === $id ? null : $i['gotong'];
                            }
                        }
                        ! $kabur || $i['usai'] ?: self::tutup($i);

                        return $i;
                    });
                }
            }
            if (self::lapor($room->id, 0, $info)['usai']) {
                $this->lanjut($room);

                return;
            }
        }
        if (now()->gte(self::batas($room))) {
            $this->lanjut($room);
        }
    }
}
