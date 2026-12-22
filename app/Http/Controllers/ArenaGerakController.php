<?php

namespace App\Http\Controllers;

use App\Support\Game\Arena;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Game lari-larian 3D: HP kirim posisi & aksi, dapat keadaan semua orang. Tanpa sesi & database, dikenali dari token rahasia. */
class ArenaGerakController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $tok = $request->input('t');
        $pemilik = is_string($tok) ? Arena::gudang()->get("arena:tok:$tok") : null;
        if (! $pemilik) {
            return response()->json(['ok' => false], 403);
        }
        [$game, $room, $id, $main] = $pemilik;
        if (($game::keadaan($room)['main'] ?? $main) !== $main) {
            return response()->json(['ok' => false], 403); // tab dari permainan sebelumnya
        }
        $angka = fn (string $k) => is_numeric($v = $request->input($k)) ? (float) $v : null;
        $kini = now()->getPreciseTimestamp(3) / 1000;
        $aksi = $request->input('aksi');
        $s = $game::lapor($room, $id, [
            'x' => $angka('x'), 'z' => $angka('z'), 'a' => fmod($angka('a') ?? 0, 2 * M_PI), 'g' => (int) max(0, min(2, $angka('g') ?? 0)), 'tp' => (int) $angka('tp'),
            'w' => max($kini - 1, min($kini, $angka('w') ?? $kini)),
        ], is_string($aksi) ? $aksi : null);

        return $s ? response()->json(['ok' => true, 'n' => round($kini, 3), 'k' => $game::untukHp($s, $id)]) : response()->json(['ok' => false], 404);
    }
}
