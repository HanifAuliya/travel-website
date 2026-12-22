<?php

namespace App\Http\Controllers;

use App\Support\Game\Bos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Jangan Ketahuan Bos: HP lapor tombol yang ditahan & aksi, dapat keadaan kantor. Tanpa sesi & database, dikenali dari token rahasia. */
class BosGerakController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $tok = $request->input('t');
        $pemilik = is_string($tok) ? Bos::gudang()->get("bos:tok:$tok") : null;
        if (! $pemilik) {
            return response()->json(['ok' => false], 403);
        }
        [$room, $id, $main] = $pemilik;
        if ((Bos::keadaan($room)['main'] ?? $main) !== $main) {
            return response()->json(['ok' => false], 403); // tab dari permainan sebelumnya
        }
        $teks = fn (string $k) => is_string($v = $request->input($k)) ? $v : null;
        $w = $request->input('w');
        $s = Bos::lapor($room, $id, is_numeric($w) ? (float) $w : null, $teks('akt'), $teks('aksi'));

        return $s ? response()->json(['ok' => true, 'n' => round(microtime(true), 3), 'k' => Bos::untukHp($s, $id)]) : response()->json(['ok' => false], 404);
    }
}
