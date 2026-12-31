<?php

namespace App\Support\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Senter Terakhir: satu hantu nggak kelihatan lawan semua orang yang cuma punya senter.
 *
 * Tiap HP ngitung badannya sendiri & apakah senternya kena hantu; server (cache) ngitung nyawa hantu, siapa pingsan, siapa dibangunkan, baterai.
 * Fase: main (termasuk aba-aba) → hasil → selesai.
 */
class Senter extends Aturan
{
    public const JEDA = 13;

    public const WAKTU = 180;

    public const WAKTU_HASIL = 9;

    /** Teman berdiri di dekat yang pingsan selama ini = bangun lagi */
    public const BANGUN = 3;

    /** Habis dibangunkan nggak bisa diterkam selama ini */
    public const KEBAL = 3;

    public const HILANG = 9;

    /** Baterai yang diambil muncul lagi di tempat lain setelah segini */
    public const BATERAI = 12;

    public static function gudang(): Repository
    {
        return Umpet::gudang();
    }

    public static function token(GameRoom $room, int $pemain): string
    {
        $tok = hash_hmac('sha256', "senter:{$room->id}:$pemain:" . $room->isi('mulai_at', ''), (string) config('app.key'));
        self::gudang()->put("senter:tok:$tok", [$room->id, $pemain, $room->isi('mulai_at', '')], now()->addHours(6));

        return $tok;
    }

    public static function pemilik(mixed $tok): ?array
    {
        return is_string($tok) ? self::gudang()->get("senter:tok:$tok") : null;
    }

    /** main, ids, hantu, hijau, nyawa 0–100, kena (jam terakhir disorot), jatuh [id => jam], tolong [id => detik], kebal [id => jam], tangkap [id => berapa kali], nolong, bat [titik => jam muncul], detak, usai */
    public static function info(int $room): array
    {
        return self::gudang()->get("senter:info:$room", []);
    }

    private static function ubah(int $room, callable $f): array
    {
        return self::gudang()->lock("senter:kunci:$room", 5)->betweenBlockedAttemptsSleepFor(8)->block(3, function () use ($room, $f) {
            $info = self::info($room);
            if ($info && $baru = $f($info)) {
                self::gudang()->put("senter:info:$room", $info = $baru, now()->addHours(2));
            }

            return $info;
        });
    }

    public static function posisi(int $room, array $ids): array
    {
        return array_filter(collect($ids)->mapWithKeys(fn ($id) => [$id => self::gudang()->get("senter:pos:$room:$id")])->all());
    }

    public static function simpanPosisi(int $room, int $id, array $pos): void
    {
        self::gudang()->put("senter:pos:$room:$id", $pos, now()->addHours(2));
    }

    /** Majukan keadaan bareng (maks ±8×/detik), sekalian proses terkaman & ambil baterai dari satu orang */
    public static function lapor(int $room, int $id, array $info, ?int $terkam = null, ?int $baterai = null): array
    {
        if ($terkam === null && $baterai === null && microtime(true) - $info['detak'] < 0.12) {
            return $info;
        }

        return self::ubah($room, function ($i) use ($room, $id, $terkam, $baterai) {
            $t = microtime(true);
            if ($i['usai'] || $t < $i['hijau']) {
                return null;
            }
            $dt = min(0.5, max(0, $t - max($i['detak'], $i['hijau'])));
            $i['detak'] = $t;
            $pos = array_filter(self::posisi($room, $i['ids']), fn ($p) => $t - $p['w'] < 2);
            $orang = array_values(array_diff($i['ids'], [$i['hantu']]));
            $dekat = fn ($a, $b, $j) => isset($pos[$a], $pos[$b]) && hypot($pos[$a]['x'] - $pos[$b]['x'], $pos[$a]['z'] - $pos[$b]['z']) < $j;
            // cahaya nggerus nyawa hantu
            $sorot = count(array_filter($orang, fn ($o) => ! isset($i['jatuh'][$o]) && (($pos[$o]['s'] ?? 0) & 2) && $dekat($o, $i['hantu'], 11)));
            if ($sorot) {
                $i['kena'] = $t;
                $i['nyawa'] = max(0, $i['nyawa'] - sqrt($sorot) * $dt * 100 / (7 + 2.5 * count($orang)));
            } elseif ($t - $i['kena'] > 3) {
                $i['nyawa'] = min(100, $i['nyawa'] + 1.5 * $dt);
            }
            // terkaman
            if ($terkam !== null && $id === $i['hantu'] && in_array($terkam, $orang, true) && ! isset($i['jatuh'][$terkam]) && $t > ($i['kebal'][$terkam] ?? 0) && $dekat($id, $terkam, 3.4)) {
                $i['jatuh'][$terkam] = round($t, 3);
                $i['tangkap'][$terkam] = ($i['tangkap'][$terkam] ?? 0) + 1;
                $i['tolong'][$terkam] = 0;
            }
            // yang pingsan dibangunkan teman di dekatnya
            foreach (array_keys($i['jatuh']) as $j) {
                $penolong = array_values(array_filter($orang, fn ($o) => $o !== $j && ! isset($i['jatuh'][$o]) && $dekat($o, $j, 1.9)));
                $i['tolong'][$j] = max(0, ($i['tolong'][$j] ?? 0) + ($penolong ? $dt : -$dt / 2));
                if ($i['tolong'][$j] >= self::BANGUN) {
                    unset($i['jatuh'][$j], $i['tolong'][$j]);
                    $i['kebal'][$j] = $t + self::KEBAL;
                    $i['nolong'][$penolong[0]] = ($i['nolong'][$penolong[0]] ?? 0) + 1;
                }
            }
            if ($baterai !== null && $id !== $i['hantu'] && isset($i['bat'][$baterai]) && $t >= $i['bat'][$baterai]) {
                $kosong = array_values(array_diff(range(0, $i['titik'] - 1), array_keys($i['bat'])));
                unset($i['bat'][$baterai]);
                $i['bat'][$kosong ? $kosong[array_rand($kosong)] : $baterai] = round($t + self::BATERAI, 3);
            }
            $i['usai'] = $i['nyawa'] <= 0 ? 'orang' : (count($i['jatuh']) >= count($orang) ? 'hantu' : ($t >= $i['hijau'] + self::WAKTU ? 'pagi' : null));

            return $i;
        });
    }

    // ---------------------------------------------------------------- aturan

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $ids = $pemain->pluck('id')->shuffle()->values()->all();
        $sesi = $room->isi('senter', []) + ['pilih' => null, 'lalu' => null, 'pernah' => []];
        $peta = isset(SenterPeta::PETA[$sesi['pilih']]) ? $sesi['pilih'] : collect(array_keys(SenterPeta::PETA))->reject(fn ($p) => $p === $sesi['lalu'])->random();
        // hantunya gantian: yang belum pernah duluan
        $belum = array_values(array_diff($ids, $sesi['pernah']));
        $sesi['pernah'] = $belum ? $sesi['pernah'] : [];
        $hantu = $belum[0] ?? $ids[0];
        $sesi['pernah'][] = $hantu;
        $sesi['lalu'] = $peta;
        $mulai = now()->toIso8601String() . '-' . random_int(100, 999);
        foreach ($ids as $id) {
            self::gudang()->forget("senter:pos:{$room->id}:$id");
        }
        $S = collect(SenterPeta::titik($peta, 'S'))->shuffle()->values();
        $orang = array_values(array_diff($ids, [$hantu]));
        $titik = count(SenterPeta::titik($peta, 'b'));
        $hijau = round(microtime(true) + self::JEDA, 3);
        self::gudang()->put("senter:info:{$room->id}", [
            'main' => $mulai, 'ids' => $ids, 'hantu' => $hantu, 'hijau' => $hijau, 'nyawa' => 100, 'kena' => 0, 'jatuh' => [], 'tolong' => [], 'kebal' => [], 'tangkap' => [], 'nolong' => [],
            'titik' => $titik, 'bat' => array_fill_keys((array) array_rand(range(0, $titik - 1), min($titik - 1, max(2, intdiv(count($orang) + 2, 2)))), $hijau), 'detak' => 0, 'usai' => null,
            'muncul' => [$hantu => collect(SenterPeta::titik($peta, 'H'))->random()] + array_combine($orang, $S->take(count($orang))->all()),
        ], now()->addHours(2));
        $room->fase('main', ['mulai_at' => $mulai, 'urutan' => $ids, 'hantu' => $hantu, 'peta' => $peta, 'senter' => $sesi, 'hasil' => null]);

        return null;
    }

    public static function pilihPeta(GameRoom $room, ?string $peta): void
    {
        if ($peta === null || isset(SenterPeta::PETA[$peta])) {
            $room->update(['data' => array_merge($room->data ?? [], ['senter' => array_merge($room->isi('senter', []), ['pilih' => $peta])])]);
        }
    }

    public static function batas(GameRoom $room): Carbon
    {
        return $room->fase_at->copy()->addSeconds($room->fase === 'main' ? self::JEDA + self::WAKTU + 1 : self::WAKTU_HASIL);
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target, array $isi = []): void {}

    public function lanjut(GameRoom $room): void
    {
        if ($room->fase === 'main') {
            $info = self::ubah($room->id, fn ($i) => ['usai' => $i['usai'] ?? 'pagi'] + $i) ?: ['usai' => 'pagi'];
            $room->fase('hasil', ['hasil' => ['usai' => $info['usai'], 'tangkap' => $info['tangkap'] ?? [], 'nolong' => $info['nolong'] ?? [], 'jatuh' => array_keys($info['jatuh'] ?? []), 'nyawa' => (int) round($info['nyawa'] ?? 0)]]);
        } else {
            $hantu = $room->isi('hantu');
            $menang = ($room->isi('hasil')['usai'] ?? '') === 'hantu' ? [$hantu] : array_diff($room->isi('urutan', []), [$hantu]);
            $room->selesai('senter', array_values(array_intersect($menang, $room->aktif()->pluck('id')->all())));
        }
    }

    public function periksa(GameRoom $room): void
    {
        if ($room->fase === 'main' && $info = self::info($room->id)) {
            $t = microtime(true);
            if ($t > $info['hijau'] + self::HILANG) { // yang pergi / putus koneksi dianggap pingsan; hantunya pergi = orang menang
                $aktif = $room->aktif()->pluck('id')->all();
                $pos = self::posisi($room->id, $info['ids']);
                $hilang = array_filter($info['ids'], fn ($id) => ! in_array($id, $aktif, true) || $t - ($pos[$id]['w'] ?? $info['hijau'] + 14) > self::HILANG);
                if (array_diff($hilang, array_keys($info['jatuh']))) {
                    $info = self::ubah($room->id, fn ($i) => ['usai' => $i['usai'] ?? (in_array($i['hantu'], $hilang, true) ? 'orang' : null), 'jatuh' => $i['jatuh'] + array_fill_keys(array_diff($hilang, [$i['hantu']]), $t)] + $i);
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
