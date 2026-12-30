<?php

namespace App\Http\Controllers;

use App\Support\Game\Runtuh;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Lantai Runtuh: tukar posisi, petak yang diinjak, dan dorongan (±8×/detik). Tanpa sesi & database, pemain dikenali dari token rahasia. */
class RuntuhGerakController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $pemilik = Runtuh::pemilik($request->input('t'));
        abort_unless($pemilik, 403);
        [$room, $id, $main] = $pemilik;
        $info = Runtuh::info($room);
        abort_unless($info, 404);
        abort_unless($info['main'] === $main, 403); // halaman ronde sebelumnya yang belum sempat ganti
        $angka = fn ($k, $a, $b) => is_numeric($v = $request->input($k)) && is_finite((float) $v) ? round(max($a, min($b, (float) $v)), 3) : 0;
        if (is_numeric($request->input('x')) && is_numeric($request->input('y')) && is_numeric($request->input('z'))) {
            Runtuh::simpanPosisi($room, $id, [
                'x' => $angka('x', -60, 60), 'y' => $angka('y', -80, 20), 'z' => $angka('z', -60, 60), 'a' => $angka('a', -7, 7),
                'vx' => $angka('vx', -20, 20), 'vy' => $angka('vy', -40, 30), 'vz' => $angka('vz', -20, 20), 's' => (int) $angka('s', 0, 63),
                'w' => abs(($w = $angka('w', 0, 9e12)) - microtime(true)) < 3 ? $w : microtime(true),
            ]);
        }
        $injak = collect(is_array($i = $request->input('i')) ? $i : [])->take(24)->filter(fn ($p) => is_array($p) && is_numeric($p[0] ?? null) && is_numeric($p[1] ?? null))->map(fn ($p) => [(int) $p[0], (float) $p[1]])->values()->all();
        $d = $request->input('dorong');
        $d = is_array($d) && is_numeric($d[0] ?? null) && is_numeric($d[1] ?? null) && is_numeric($d[2] ?? null) ? [(int) $d[0], (float) $d[1], (float) $d[2]] : null;
        if ($injak || $d || $request->boolean('mati')) {
            $info = Runtuh::lapor($room, $id, $injak, $d, $request->boolean('mati'));
        }
        $t = microtime(true);

        return response()->json([
            'ok' => true, 'n' => round($t, 3), 'l' => array_slice($info['l'], (int) $angka('a_l', 0, 9999)), 'k' => (object) $info['kalah'], 'tutup' => $info['tutup'],
            'd' => array_values(array_filter($info['dorong'], fn ($d) => $t - $d[5] < 3)),
            's' => (object) array_map(fn ($p) => [$p['x'], $p['y'], $p['z'], $p['a'], $p['vx'], $p['vy'], $p['vz'], $p['s'], round($p['w'], 3)], array_filter(Runtuh::posisi($room, $info['ids']), fn ($p) => $t - $p['w'] < 8)),
        ]);
    }
}
