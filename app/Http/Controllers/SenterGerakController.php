<?php

namespace App\Http\Controllers;

use App\Support\Game\Senter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Senter Terakhir: tukar posisi, terkaman, dan baterai (±8×/detik). Tanpa sesi & database, pemain dikenali dari token rahasia. */
class SenterGerakController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $pemilik = Senter::pemilik($request->input('t'));
        abort_unless($pemilik, 403);
        [$room, $id, $main] = $pemilik;
        $info = Senter::info($room);
        abort_unless($info, 404);
        abort_unless($info['main'] === $main, 403); // halaman ronde sebelumnya yang belum sempat ganti
        $angka = fn ($k, $a, $b) => is_numeric($v = $request->input($k)) && is_finite((float) $v) ? round(max($a, min($b, (float) $v)), 3) : 0;
        if (is_numeric($request->input('x')) && is_numeric($request->input('z'))) {
            Senter::simpanPosisi($room, $id, [
                'x' => $angka('x', -40, 40), 'z' => $angka('z', -40, 40), 'a' => $angka('a', -7, 7), 'vx' => $angka('vx', -20, 20), 'vz' => $angka('vz', -20, 20), 's' => (int) $angka('s', 0, 63),
                'w' => abs(($w = $angka('w', 0, 9e12)) - microtime(true)) < 3 ? $w : microtime(true),
            ]);
        }
        $bulat = fn ($k) => is_numeric($request->input($k)) ? (int) $request->input($k) : null;
        $info = Senter::lapor($room, $id, $info, $bulat('terkam'), $bulat('bat'));
        $t = microtime(true);

        return response()->json([
            'ok' => true, 'n' => round($t, 3), 'h' => round($info['nyawa'], 1), 'j' => (object) $info['jatuh'], 'tl' => (object) $info['tolong'], 'kb' => (object) $info['kebal'], 'b' => (object) $info['bat'], 'usai' => $info['usai'],
            's' => (object) array_map(fn ($p) => [$p['x'], $p['z'], $p['a'], $p['vx'], $p['vz'], $p['s'], round($p['w'], 3)], array_filter(Senter::posisi($room, $info['ids']), fn ($p) => $t - $p['w'] < 8)),
        ]);
    }
}
