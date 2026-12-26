<?php

namespace App\Http\Controllers;

use App\Support\Game\Troli;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Balap Troli: tukar posisi & barang jahil (±8×/detik). Tanpa sesi & database, pemain dikenali dari token rahasia. */
class TroliGerakController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $pemilik = Troli::pemilik($request->input('t'));
        abort_unless($pemilik, 403);
        [$room, $id, $main] = $pemilik;
        $info = Troli::info($room);
        abort_unless($info, 404);
        abort_unless($info['main'] === $main, 403); // halaman balapan sebelumnya yang belum sempat ganti
        $angka = fn ($k, $a, $b) => is_numeric($v = $request->input($k)) && is_finite((float) $v) ? round(max($a, min($b, (float) $v)), 3) : 0;
        if (is_numeric($request->input('x')) && is_numeric($request->input('z')) && ! $info['tutup']) {
            Troli::simpanPosisi($room, $id, [
                'x' => $angka('x', -200, 200), 'z' => $angka('z', -200, 200), 'a' => $angka('a', -7, 7), 'v' => $angka('v', -20, 40), 'b' => $angka('b', -6, 6), 'd' => $angka('d', -2, 2),
                'l' => $angka('l', -1, Troli::PUTARAN + 0.5), 's' => (int) $angka('s', 0, 63), 'i' => (int) $angka('i', 0, 9),
                'w' => abs(($w = $angka('w', 0, 9e12)) - microtime(true)) < 3 ? $w : microtime(true),
            ]);
        }
        $pakai = $request->input('pakai');
        if (is_array($pakai) && isset(Troli::BARANG[$pakai['j'] ?? '']) && is_numeric($pakai['x'] ?? null) && is_numeric($pakai['z'] ?? null)) {
            $info = Troli::pakai($room, $id, $pakai['j'], round(max(-200, min(200, (float) $pakai['x'])), 2), round(max(-200, min(200, (float) $pakai['z'])), 2), is_numeric($pakai['a'] ?? null) ? round((float) $pakai['a'], 2) : 0, (int) ($pakai['ke'] ?? 0));
        }
        if (is_numeric($request->input('habis'))) {
            $info = Troli::habis($room, (int) $request->input('habis'));
        }
        if ($angka('l', 0, 99) >= Troli::PUTARAN && ! isset($info['finis'][$id])) {
            $info = Troli::finis($room, $id);
        }
        $t = microtime(true);

        return response()->json([
            'ok' => true, 'n' => round($t, 3), 'f' => (object) $info['finis'], 'tutup' => $info['tutup'],
            'b' => (object) array_filter($info['barang'], fn ($b) => $t - $b[6] < Troli::BARANG[$b[0]]),
            's' => (object) array_map(fn ($p) => [$p['x'], $p['z'], $p['a'], $p['v'], $p['b'], $p['d'], $p['l'], $p['s'], $p['i'], round($p['w'], 3)], array_filter(Troli::posisi($room, $info['ids']), fn ($p) => $t - $p['w'] < 8)),
        ]);
    }
}
