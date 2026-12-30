<?php

namespace App\Http\Controllers;

use App\Support\Game\Bola;
use App\Support\Game\BolaPeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Bola Gelinding: tukar posisi, serudukan, dan finis (±8×/detik). Tanpa sesi & database, pemain dikenali dari token rahasia. */
class BolaGerakController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $pemilik = Bola::pemilik($request->input('t'));
        abort_unless($pemilik, 403);
        [$room, $id, $main] = $pemilik;
        $info = Bola::info($room);
        abort_unless($info, 404);
        abort_unless($info['main'] === $main, 403); // halaman babak sebelumnya yang belum sempat ganti
        $jepit = fn ($v, $a, $b) => is_numeric($v) && is_finite((float) $v) ? round(max($a, min($b, (float) $v)), 3) : 0;
        $angka = fn ($k, $a, $b) => $jepit($request->input($k), $a, $b);
        $cp = BolaPeta::satu($info['peta'])['cp'] ?? 0;
        if (is_numeric($request->input('x')) && is_numeric($request->input('z')) && ! $info['tutup']) {
            $lama = Bola::posisi($room, [$id], $main)[$id] ?? null;
            Bola::simpanPosisi($room, $id, $main, [
                'x' => $angka('x', -900, 900), 'y' => $angka('y', -400, 400), 'z' => $angka('z', -900, 900), 'vx' => $angka('vx', -50, 50), 'vy' => $angka('vy', -50, 50), 'vz' => $angka('vz', -50, 50),
                'l' => max($lama['l'] ?? 0, is_numeric($request->input('l')) ? $angka('l', 0, 1) : 0), 'c' => max($lama['c'] ?? 0, min(($lama['c'] ?? 0) + 1, (int) $angka('c', 0, $cp))), 's' => (int) $angka('s', 0, 63), 'k' => round(max(0, min(1, (float) (is_numeric($request->input('l')) ? $request->input('l') : 0))), 5),
                'w' => abs(($w = $angka('w', 0, 9e12)) - microtime(true)) < 3 ? $w : microtime(true),
            ]);
        }
        $tb = $request->input('tb');
        if (is_array($tb) && is_numeric($tb[0] ?? null)) {
            $info = Bola::tabrak($room, $id, (int) $tb[0], [$jepit($tb[1] ?? 0, -16, 16), $jepit($tb[2] ?? 0, -6, 8), $jepit($tb[3] ?? 0, -16, 16)]);
        }
        if ($request->input('jatuh')) {
            $info = Bola::jatuh($room, $id);
        }
        if ($request->input('fin') && ! isset($info['finis'][$id]) && (Bola::posisi($room, [$id], $main)[$id]['c'] ?? 0) >= $cp) {
            $info = Bola::finis($room, $id);
        }
        $t = microtime(true);

        return response()->json([
            'ok' => true, 'n' => round($t, 3), 'f' => (object) $info['finis'], 'tutup' => $info['tutup'], 'sk' => (object) $info['skor'], 'jt' => (object) $info['jatuh'], 'kb' => $info['kabar'],
            'tb' => (object) array_filter($info['tabrak'], fn ($b) => $b[1] === $id && $t - $b[5] < 2),
            's' => (object) array_map(fn ($p) => [$p['x'], $p['y'], $p['z'], $p['vx'], $p['vy'], $p['vz'], $p['l'], $p['c'], $p['s'], round($p['w'], 3), $p['k']], array_filter(Bola::posisi($room, $info['ids'], $main), fn ($p) => $t - $p['w'] < 8)),
        ]);
    }
}
