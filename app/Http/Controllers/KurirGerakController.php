<?php

namespace App\Http\Controllers;

use App\Support\Game\Kurir;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Kurir Angker: HP kirim posisi + barang yang dipegangnya, dapat keadaan semua orang, barang & hantu. Cache aja, tanpa sesi. */
class KurirGerakController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $tok = $request->input('t');
        $pemilik = is_string($tok) ? Kurir::gudang()->get("kurir:tok:$tok") : null;
        if (! $pemilik) {
            return response()->json(['ok' => false], 403);
        }
        [$room, $id, $main] = $pemilik;
        if ((Kurir::keadaan($room)['main'] ?? null) !== $main) {
            return response()->json(['ok' => false], 403); // tab dari malam sebelumnya
        }
        $batas = fn ($v, float $a, float $b, int $d = 2) => round(max($a, min($b, is_numeric($v) ? (float) $v : 0.0)), $d);
        $posisi = fn ($v) => $batas($v, -60, 60);
        $sudut = fn ($v) => round(fmod(is_numeric($v) ? (float) $v : 0.0, 2 * M_PI), 2);
        $in = ['pg' => is_int($request->input('pg')) ? $request->input('pg') : -1, 'dr' => is_int($request->input('dr')) ? $request->input('dr') : -1, 'aksi' => $request->input('aksi'), 'gn' => is_int($request->input('gn')) ? $request->input('gn') : 0];
        if (is_numeric($request->input('x')) && is_numeric($request->input('z'))) {
            $w = $request->input('w');
            $in += [
                'x' => $posisi($request->input('x')), 'z' => $posisi($request->input('z')), 'a' => $sudut($request->input('a')), 'p' => $batas($request->input('p'), -1.5, 1.5),
                'y' => $batas($request->input('y'), 0, 3), 'g' => (int) $batas($request->input('g'), 0, 3), 's' => $request->input('s') ? 1 : 0, 'w' => is_numeric($w) && abs($w - microtime(true)) < 3 ? (float) $w : microtime(true),
            ];
        }
        $daftar = fn (string $k, int $maks, int $panjang) => array_filter(array_slice(is_array($q = $request->input($k)) ? array_values($q) : [], 0, $maks), fn ($b) => is_array($b) && count($b) === $panjang && array_is_list($b) && is_int($b[0]));
        $tiga = fn ($q) => is_array($q) && count($q) === 3 && array_is_list($q);
        if ($tiga($request->input('tj'))) {
            $in['t'] = array_map($posisi, $request->input('tj'));
        }
        if ($tiga($q = $request->input('gr'))) {
            $in['gr'] = [$posisi($q[0]), $posisi($q[1]), $sudut($q[2])];
        }
        $in['b'] = array_map(fn ($b) => [$b[0], $posisi($b[1]), $batas($b[2], 0, 3), $posisi($b[3]), $sudut($b[4]), (int) $batas($b[5], -1, 5), (bool) $b[6]], $daftar('b', 6, 7));
        $in['rusak'] = array_map(fn ($b) => [$b[0], $batas($b[1], 0, 1, 3), $batas($b[2], 0, 20)], $daftar('rusak', 6, 3));
        if (is_array($q = $request->input('lt')) && count($q) === 4 && array_is_list($q) && is_int($q[0])) { // lempar teman yang digendong
            $in['lt'] = [$q[0], $batas($q[1], -9, 9), $batas($q[2], -9, 9), $batas($q[3], -9, 9)];
        }
        $s = Kurir::lapor($room, $id, $in);

        return $s ? response()->json(['ok' => true, 'n' => round(microtime(true), 3), 'k' => Kurir::untukHp($s)]) : response()->json(['ok' => false], 404);
    }
}
