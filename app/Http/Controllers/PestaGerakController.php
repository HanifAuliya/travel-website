<?php

namespace App\Http\Controllers;

use App\Support\Game\Pesta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Malam Tahun Baru: tiap HP kirim posisi & kejadiannya, dibalas keadaan semua orang. Tanpa sesi biar enteng. */
class PestaGerakController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $pemilik = Pesta::pemilik($request->input('t'));
        abort_unless($pemilik, 403);
        [$room, $id, $main] = $pemilik;
        $info = Pesta::info($room);
        abort_unless($info && $info['main'] === $main, 403);
        $angka = fn ($k, $a, $b) => is_numeric($v = $request->input($k)) && is_finite((float) $v) ? round(max($a, min($b, (float) $v)), 3) : 0;
        $t = microtime(true);
        if (is_numeric($request->input('x')) && is_numeric($request->input('z'))) {
            Pesta::simpanPosisi($room, $id, [
                $angka('x', -120, 120), $angka('y', -5, 60), $angka('z', -120, 120), $angka('a', -7, 7), $angka('vx', -20, 20), $angka('vz', -20, 20),
                (int) $angka('s', 0, 255), (int) $angka('k', 0, 99), abs(($w = $angka('w', 0, 9e12)) - $t) < 3 ? $w : round($t, 3),
            ]);
        }
        $kejadian = collect(is_array($e = $request->input('e')) ? $e : [])->take(8)->filter(fn ($k) => is_array($k) && is_string($k[0] ?? null))->map(fn ($k) => [$k[0], $k[1] ?? null])->values()->all();
        if ($kejadian) {
            $info = Pesta::lapor($room, $id, $kejadian);
        }
        $sejak = (int) $angka('n', 0, 9e9);

        return response()->json([
            'n' => round(microtime(true), 3), 'puncak' => $info['puncak'], 'putar' => $info['putar'], 'e' => array_values(array_filter($info['k'], fn ($k) => $k[0] > $sejak)),
            'o' => (object) $info['orang'], 'lilin' => array_keys($info['lilin']), 'bebek' => (object) $info['bebek'],
            's' => (object) array_filter(Pesta::posisi($room, array_keys($info['orang'])), fn ($p) => $t - $p[8] < 9),
        ]);
    }
}
