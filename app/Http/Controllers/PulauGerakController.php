<?php

namespace App\Http\Controllers;

use App\Support\Game\Pulau;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Pulau Pasang: tukar posisi, tembakan, dan aksi. Tanpa sesi & database, pemain dikenali dari token rahasia. */
class PulauGerakController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $pemilik = Pulau::pemilik($request->input('t'));
        abort_unless($pemilik, 403);
        [$room, $id, $main] = $pemilik;
        $info = Pulau::info($room);
        abort_unless($info, 404);
        abort_unless($info['main'] === $main, 403); // halaman ronde sebelumnya yang belum sempat ganti
        $this->simpan($room, $id, $request->input('p'));
        if ($id === $info['dalang']) {
            foreach (array_slice((array) $request->input('b', []), 0, 8, true) as $bot => $p) {
                (int) $bot < 0 && isset($info['hp'][(int) $bot]) && $this->simpan($room, (int) $bot, $p);
            }
        }
        $aksi = array_values(array_filter(array_slice((array) $request->input('aksi', []), 0, 40), fn ($a) => is_array($a) && is_numeric($a[0] ?? null) && is_string($a[1] ?? null)));
        $info = Pulau::lapor($room, $id, $info, $aksi);
        $t = microtime(true);
        $dalang = $id === $info['dalang'];
        $tas = fn (int $o) => [$info['senjata'][$o], $info['teh'][$o], $info['lempar'][$o]];

        return response()->json([
            'ok' => true, 'n' => round($t, 3), 'usai' => $info['usai'], 'h' => $info['hp'], 'hl' => $info['helm'], 'aku' => $tas($id), 'cm' => (int) ! empty($info['camar'][$id]),
            'd' => $dalang, 'bt' => $dalang ? (object) collect($info['ids'])->filter(fn ($o) => $o < 0)->mapWithKeys(fn ($o) => [$o => $tas($o)])->all() : null,
            'bv' => $info['bv'], 'bg' => (int) $request->input('bv') === $info['bv'] ? null : (object) $info['barang'], 'mt' => $info['mati'], 'kn' => $info['kena'], 'bn' => $info['bunuh'][$id] ?? 0,
            's' => (object) array_map(fn ($p) => $p['p'], array_filter(Pulau::posisi($room, array_diff($info['ids'], [$id])), fn ($p) => $t - $p['w'] < 8)),
        ]);
    }

    /** $p = [x, y, z, arah, dongak, vx, vy, vz, tanda, senjata, waktu, [tembakan…], layar ditinggal] */
    private function simpan(int $room, int $id, mixed $p): void
    {
        if (! is_array($p) || count($p) < 12) {
            return;
        }
        $angka = fn ($v, $a, $b, $d = 2) => is_numeric($v) && is_finite((float) $v) ? round(max($a, min($b, (float) $v)), $d) : 0;
        $t = microtime(true);
        $w = $angka($p[10], 0, 9e12, 3);
        $w = abs($w - $t) < 3 ? $w : round($t, 3);
        $tembak = [];
        foreach (array_slice(is_array($p[11]) ? $p[11] : [], -10) as $s) {
            if (is_array($s) && count($s) === 9) {
                $tembak[] = array_map(fn ($v) => $angka($v, -9e12, 9e12, 3), array_values($s));
            }
        }
        $isi = [$angka($p[0], -75, 75), $angka($p[1], -8, 70), $angka($p[2], -75, 75), $angka($p[3], -7, 7), $angka($p[4], -2, 2), $angka($p[5], -30, 30), $angka($p[6], -40, 40), $angka($p[7], -30, 30), (int) $angka($p[8], 0, 1023), (int) $angka($p[9], 0, 9), $w, $tembak];
        Pulau::simpanPosisi($room, $id, ['x' => $isi[0], 'y' => $isi[1], 'z' => $isi[2], 'w' => $w, 'm' => (int) ! empty($p[12]), 'p' => $isi]);
    }
}
