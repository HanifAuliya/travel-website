<?php

namespace App\Http\Controllers;

use App\Support\Game\Umpet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Petak Umpet Kantor: HP kirim posisinya ±5× per detik dan dapat posisi semua orang. Sama kayak Kapal Hantu:
 * tanpa sesi & database (cuma cache file), pemain dikenali dari token rahasia.
 */
class UmpetGerakController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $tok = $request->input('t');
        $pemilik = is_string($tok) ? Umpet::gudang()->get("umpet:tok:$tok") : null;
        if (! $pemilik) {
            return response()->json(['ok' => false], 403);
        }
        [$room, $id] = $pemilik;
        $info = Umpet::info($room);
        if (! $info) {
            return response()->json(['ok' => false], 404);
        }
        $pencari = in_array($id, $info['pencari'], true);
        $tutupMata = $pencari && $info['fase'] === 'sembunyi';

        // Kiriman dari ronde lama dan pencari yang masih tutup mata diabaikan
        if (! $tutupMata && $request->input('r') === $info['ronde'] && is_numeric($request->input('x')) && is_numeric($request->input('z'))) {
            [$l, $d] = $info['ukuran'];
            Umpet::simpanPosisi($room, $id, [
                'x' => round(max(0, min($l, (float) $request->input('x'))), 2), 'z' => round(max(0, min($d, (float) $request->input('z'))), 2),
                'a' => is_numeric($a = $request->input('a')) ? round(fmod((float) $a, 2 * M_PI), 2) : 0, 'g' => in_array($request->input('g'), [1, 2], true) ? $request->input('g') : 0, // 2 = lagi ngebut
                'w' => is_numeric($w = $request->input('w')) && abs($w - microtime(true)) < 3 ? (float) $w : microtime(true),
            ]);
        }

        // Pencari yang lagi tutup mata nggak dikasih tahu siapa sembunyi di mana
        $ids = $tutupMata ? $info['pencari'] : array_diff($info['ids'], $info['ketemu']);
        $semua = [];
        foreach (Umpet::posisi($room, $ids) as $pid => $p) {
            $semua[$pid] = [$p['x'], $p['z'], $p['a'], $p['g'], round($p['w'], 3), $info['samar'][$pid] ?? null];
        }

        return response()->json(['ok' => true, 'n' => round(microtime(true), 3), 'r' => $info['ronde'], 's' => (object) $semua]);
    }
}
