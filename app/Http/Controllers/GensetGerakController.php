<?php

namespace App\Http\Controllers;

use App\Support\Game\Genset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Mati Lampu: tukar posisi, pekerjaan, dan aksi (±8×/detik). Tanpa sesi & database, pemain dikenali dari token rahasia. */
class GensetGerakController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $pemilik = Genset::pemilik($request->input('t'));
        abort_unless($pemilik, 403);
        [$room, $id, $main] = $pemilik;
        $info = Genset::info($room);
        abort_unless($info, 404);
        abort_unless($info['main'] === $main, 403); // halaman ronde sebelumnya yang belum sempat ganti
        $angka = fn ($k, $a, $b) => is_numeric($v = $request->input($k)) && is_finite((float) $v) ? round(max($a, min($b, (float) $v)), 3) : 0;
        if (is_numeric($request->input('x')) && is_numeric($request->input('z'))) {
            Genset::simpanPosisi($room, $id, [
                'x' => $angka('x', -40, 40), 'z' => $angka('z', -40, 40), 'a' => $angka('a', -7, 7), 'vx' => $angka('vx', -20, 20), 'vz' => $angka('vz', -20, 20), 's' => (int) $angka('s', 0, 63),
                'k' => (int) $angka('k', 0, 699), 'o' => (int) $angka('o', 0, 9e12), 'w' => abs(($w = $angka('w', 0, 9e12)) - microtime(true)) < 3 ? $w : microtime(true),
            ]);
        }
        $aksi = array_values(array_filter(array_slice((array) $request->input('aksi', []), 0, 6), fn ($a) => is_array($a) && is_string($a[0] ?? null) && is_numeric($a[1] ?? null)));
        $info = Genset::lapor($room, $id, $info, $aksi);
        $t = microtime(true);
        $bulat = fn (array $a) => array_map(fn ($v) => round($v, 1), $a);

        return response()->json([
            'ok' => true, 'n' => round($t, 3), 'usai' => $info['usai'], 'g' => $bulat($info['gen']), 'l' => $info['listrik'], 'gb' => $bulat($info['gerbang']), 'lb' => $info['lubang'], 'k' => (object) $info['kondisi'], 'kb' => (object) $info['kebal'],
            'ob' => (object) $bulat($info['obat']), 'dr' => (object) $bulat($info['darah']), 'th' => (object) $info['tahap'], 'kr' => (object) $info['kurung'], 'gt' => $info['gotong'], 'rb' => $info['ribut'], 'pp' => $info['papan'], 'hc' => $info['hancur'], 'ps' => $info['pusing'], 'pk' => $info['pukul'], 'll' => $info['lolong'],
            's' => (object) array_map(fn ($p) => [$p['x'], $p['z'], $p['a'], $p['vx'], $p['vz'], $p['s'], round($p['w'], 3), $p['k']], array_filter(Genset::posisi($room, $info['ids']), fn ($p) => $t - $p['w'] < 8)),
        ]);
    }
}
