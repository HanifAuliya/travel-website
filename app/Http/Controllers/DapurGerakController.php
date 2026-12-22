<?php

namespace App\Http\Controllers;

use App\Support\Game\Dapur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Dapur Kacau: HP kirim posisi (±5× per detik) dan aksi masak, lalu dapat posisi semua orang plus isi dapur kalau berubah.
 * Tanpa sesi & database (cache aja), pemain dikenali dari token rahasia.
 */
class DapurGerakController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $tok = $request->input('t');
        $pemilik = is_string($tok) ? Dapur::gudang()->get("dapur:tok:$tok") : null;
        if (! $pemilik) {
            return response()->json(['ok' => false], 403);
        }
        [$room, $id] = $pemilik;
        $s = Dapur::segarkan($room);
        if (! $s || ! isset($s['tim'][$id])) {
            return response()->json(['ok' => false], 404);
        }
        if (is_numeric($request->input('x')) && is_numeric($request->input('z'))) {
            [$l, $d] = Dapur::UKURAN;
            Dapur::simpanPosisi($room, $id, [
                'x' => round(max(0, min($l, (float) $request->input('x'))), 2), 'z' => round(max(0, min($d, (float) $request->input('z'))), 2),
                'a' => is_numeric($a = $request->input('a')) ? round(fmod((float) $a, 2 * M_PI), 2) : 0,
                'g' => in_array($request->input('g'), [1, 2, 3, 4], true) ? $request->input('g') : 0, // 1 jalan, 2 ngebut, 3 jatuh, 4 kerja
                'w' => is_numeric($w = $request->input('w')) && abs($w - microtime(true)) < 3 ? (float) $w : microtime(true),
            ]);
        }
        $aksi = $request->input('aksi');
        if (is_string($aksi)) {
            $s = Dapur::kerja($room, $id, $aksi, is_int($request->input('i')) ? $request->input('i') : -1) ?? $s;
        }
        $semua = array_map(fn ($p) => [$p['x'], $p['z'], $p['a'], $p['g'], round($p['w'], 3)], Dapur::posisi($room, array_keys($s['tim'])));

        return response()->json([
            'ok' => true, 'n' => round(microtime(true), 3), 's' => (object) $semua, 'v' => $s['v'],
            'k' => $request->input('v') === $s['v'] ? null : Dapur::untukHp($s),
        ]);
    }
}
