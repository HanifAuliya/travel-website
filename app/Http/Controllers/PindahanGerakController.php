<?php

namespace App\Http\Controllers;

use App\Support\Game\Pindahan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Pindahan Rumah: HP kirim posisi, arah dorong, dan aksi pegang/lepas; dapat posisi semua orang & perabot dua tim.
 * Tanpa sesi & database (cache aja), pemain dikenali dari token rahasia.
 */
class PindahanGerakController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $tok = $request->input('t');
        $pemilik = is_string($tok) ? Pindahan::gudang()->get("pindahan:tok:$tok") : null;
        if (! $pemilik) {
            return response()->json(['ok' => false], 403);
        }
        [$room, $id, $tim, $main] = $pemilik;
        if ((Pindahan::keadaan($room, 1)['main'] ?? $main) !== $main) {
            return response()->json(['ok' => false], 403); // tab dari permainan sebelumnya
        }
        $angka = fn (string $k) => is_numeric($v = $request->input($k)) ? (float) $v : 0.0;
        if (is_numeric($request->input('x')) && is_numeric($request->input('z'))) {
            [$l, $d] = Pindahan::UKURAN;
            $w = $angka('w');
            Pindahan::simpanPosisi($room, $id, [
                'x' => round(max(0, min($l, $angka('x'))), 2), 'z' => round(max(0, min($d, $angka('z'))), 2), 'a' => round(fmod($angka('a'), 2 * M_PI), 2),
                'g' => $request->input('g') === 1 ? 1 : 0, 'w' => abs($w - microtime(true)) < 3 ? $w : microtime(true),
            ]);
        }
        $aksi = $request->input('aksi');
        $jenis = $request->input('b');
        $s = in_array($tim, [1, 2], true) ? Pindahan::lapor(
            $room, $tim, $id, max(-1, min(1, $angka('ux'))), max(-1, min(1, $angka('uz'))),
            is_string($aksi) ? $aksi : null, is_string($jenis) ? $jenis : null, is_int($request->input('h')) ? $request->input('h') : -1,
        ) : null;
        $lawan = Pindahan::keadaan($room, 3 - (int) $tim);
        if (! $s || ! $lawan) {
            return response()->json(['ok' => false], 404);
        }
        $ids = [...array_keys($s['catatan']), ...array_keys($lawan['catatan'])];

        return response()->json([
            'ok' => true, 'n' => round(microtime(true), 3),
            's' => (object) array_map(fn ($p) => [$p['x'], $p['z'], $p['a'], $p['g'], round($p['w'], 3)], Pindahan::posisi($room, $ids)),
            'k' => [$tim => Pindahan::untukHp($s), 3 - $tim => Pindahan::untukHp($lawan)],
        ]);
    }
}
