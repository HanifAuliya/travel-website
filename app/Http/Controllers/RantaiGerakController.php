<?php

namespace App\Http\Controllers;

use App\Support\Game\Rantai;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Rantai Kaki: tukar posisi (±8×/detik). Tanpa sesi & database, pemain dikenali dari token rahasia. */
class RantaiGerakController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $pemilik = Rantai::pemilik($request->input('t'));
        abort_unless($pemilik, 403);
        [$room, $id, $main] = $pemilik;
        $info = Rantai::info($room);
        abort_unless($info, 404);
        abort_unless($info['main'] === $main, 403); // halaman main sebelumnya yang belum sempat ganti
        $angka = fn ($v, $a, $b) => is_numeric($v) && is_finite((float) $v) ? round(max($a, min($b, (float) $v)), 3) : 0;
        $pos = null;
        if (is_numeric($request->input('x')) && is_numeric($request->input('y')) && is_numeric($request->input('z'))) {
            $pos = [
                'x' => $angka($request->input('x'), -60, 60), 'y' => $angka($request->input('y'), -60, 80), 'z' => $angka($request->input('z'), -60, 60),
                'a' => $angka($request->input('a'), -7, 7), 'n' => $request->input('n') ? 1 : 0, 's' => (int) $angka($request->input('s'), 0, 4),
                'e' => (int) $angka($request->input('e'), 0, 4), 'u' => (int) $angka($request->input('u'), 0, 9999),
                'w' => is_numeric($w = $request->input('w')) && abs($w - microtime(true)) < 3 ? (float) $w : microtime(true),
            ];
        }
        [$info, $hidup] = Rantai::lapor($room, $id, $pos);

        return response()->json([
            'ok' => true, 'n' => round(microtime(true), 3), 'cp' => $info['cp'], 'u' => $info['u'], 'b' => array_key_last($info['biang']), 'f' => $info['tamat'] ? 1 : 0,
            's' => (object) array_map(fn ($p) => [$p['x'], $p['y'], $p['z'], $p['a'], $p['n'], $p['s'], $p['e'], $p['u'], round($p['w'], 3)], $hidup),
        ]);
    }
}
