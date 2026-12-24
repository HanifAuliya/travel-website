<?php

namespace App\Http\Controllers;

use App\Support\Game\Nyaru;
use App\Support\Game\NyaruPeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Nyaru: posisi (±6×/detik) dan lukisan badan. Tanpa sesi & database, pemain dikenali dari token rahasia. */
class NyaruGerakController extends Controller
{
    /** [room, pemain, info] atau tolak */
    private function kenali(Request $request): array
    {
        $pemilik = Nyaru::pemilik($request->input('t'));
        abort_unless($pemilik, 403);
        $info = Nyaru::info($pemilik[0]);
        abort_unless($info, 404);
        abort_unless($info['main'] === $pemilik[2], 403); // halaman ronde lama yang belum sempat ganti

        return [$pemilik[0], $pemilik[1], $info];
    }

    public function __invoke(Request $request): JsonResponse
    {
        [$room, $id, $info] = $this->kenali($request);
        $angka = fn ($v, $a, $b) => is_numeric($v) && is_finite((float) $v) ? round(max($a, min($b, (float) $v)), 3) : 0;
        if (is_numeric($request->input('x')) && is_numeric($request->input('z')) && ! in_array($id, $info['ketemu'], true) && $info['fase'] !== 'hasil') {
            [$l, $d] = NyaruPeta::ukuran();
            $tb = $request->input('tb');
            Nyaru::simpanPosisi($room, $id, [
                'x' => $angka($request->input('x'), 0, $l), 'y' => $angka($request->input('y'), 0, NyaruPeta::TINGGI), 'z' => $angka($request->input('z'), 0, $d),
                'a' => $angka($request->input('a'), -7, 7), 'p' => $angka($request->input('p'), -1.6, 1.6), 's' => (int) $angka($request->input('s'), 0, Nyaru::POSE - 1),
                'n' => $request->input('n') ? 1 : 0, 'g' => (int) $angka($request->input('g'), 0, 2),
                'tb' => is_array($tb) && count($tb) === 4 ? array_map(fn ($v) => $angka($v, -99, 99999), array_values($tb)) : null,
                'w' => is_numeric($w = $request->input('w')) && abs($w - microtime(true)) < 3 ? (float) $w : microtime(true),
            ]);
        }

        // Selama masih ngecat, pencari & yang sembunyi nggak saling lihat
        $pencari = in_array($id, $info['pencari'], true);
        $ids = $info['fase'] !== 'cat' ? $info['ids'] : ($pencari ? $info['pencari'] : array_diff($info['ids'], $info['pencari']));
        $semua = [];
        foreach (Nyaru::posisi($room, $ids) as $pid => $p) {
            $semua[$pid] = [$p['x'], $p['y'], $p['z'], $p['a'], $p['p'], $p['s'], $p['n'], $p['g'], round($p['w'], 3), Nyaru::versi($room, $pid), $p['tb']];
        }

        return response()->json(['ok' => true, 'n' => round(microtime(true), 3), 'm' => $info['main'], 'f' => $info['fase'], 'k' => array_values($info['ketemu']), 'siap' => count($info['siap']), 's' => (object) $semua]);
    }

    /** Terima lukisan badan (PNG / WebP 512 × 512, dikirim sebagai data URL). */
    public function simpan(Request $request): JsonResponse
    {
        [$room, $id, $info] = $this->kenali($request);
        $g = $request->input('g');
        abort_if($info['fase'] === 'hasil' || in_array($id, $info['pencari'], true) || in_array($id, $info['ketemu'], true), 409);
        abort_unless(is_string($g) && strlen($g) < Nyaru::MAKS_KULIT * 1.4 && preg_match('#^data:image/(png|webp);base64,#', $g), 422);
        $isi = base64_decode(substr($g, strpos($g, ',') + 1), true);
        $ukur = $isi && strlen($isi) <= Nyaru::MAKS_KULIT ? @getimagesizefromstring($isi) : false;
        abort_unless($ukur && $ukur[0] === Nyaru::KULIT && $ukur[1] === Nyaru::KULIT && in_array($ukur['mime'], ['image/png', 'image/webp'], true), 422);

        return response()->json(['ok' => true, 'v' => Nyaru::simpanKulit($room, $id, $isi)]);
    }

    public function lihat(Request $request, int $pemain): Response
    {
        [$room, $id, $info] = $this->kenali($request);
        abort_if(! in_array($pemain, $info['ids'], true) || $info['fase'] === 'cat' && in_array($id, $info['pencari'], true), 403);
        $kulit = Nyaru::kulit($room, $pemain);
        abort_unless($kulit, 404);

        return response($kulit[1], 200, ['Content-Type' => str_starts_with($kulit[1], 'RIFF') ? 'image/webp' : 'image/png', 'Cache-Control' => 'private, max-age=3600', 'X-Content-Type-Options' => 'nosniff']);
    }
}
