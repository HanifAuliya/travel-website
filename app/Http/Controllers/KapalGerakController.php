<?php

namespace App\Http\Controllers;

use App\Support\Game\Kapal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Kapal Hantu: HP kirim posisinya ±5× per detik dan dapat posisi semua orang. Sengaja tanpa sesi & database
 * (cuma cache) biar ringan; pemain dikenali dari token rahasia yang cuma dikasih ke HP-nya sendiri.
 */
class KapalGerakController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $pemilik = Kapal::pemilikToken((string) $request->input('t'));
        if (! $pemilik) {
            return response()->json(['ok' => false], 403);
        }
        [$room, $id] = $pemilik;
        $lama = Kapal::posisi($room, [$id])[$id] ?? null;
        // Kalau server baru mindahin (kumpul / nerkam) dan HP belum tahu, posisi kiriman HP diabaikan
        if ($request->has('x') && (! $lama || ($lama['p'] ?? null) === $request->input('p'))) {
            $x = max(0, min(Kapal::peta()['lebar'], (float) $request->input('x')));
            $y = max(0, min(Kapal::peta()['tinggi'], (float) $request->input('y')));
            Kapal::simpanPosisi($room, $id, ['x' => round($x), 'y' => round($y), 'a' => $request->input('a') < 0 ? -1 : 1,
                'h' => is_numeric($h = $request->input('h')) ? round(fmod((float) $h, 2 * M_PI), 2) : null,
                'g' => $request->boolean('g') ? 1 : 0, 'v' => $request->boolean('v') ? 1 : 0, 'p' => $lama['p'] ?? null,
                // Cap waktu dari HP pengirim (sudah disamakan ke jam server): lebih rata daripada waktu kiriman sampai
                'w' => is_numeric($w = $request->input('w')) && abs($w - microtime(true)) < 3 ? (float) $w : null]);
        }
        $semua = [];
        foreach (Kapal::posisi($room, Kapal::idsRoom($room)) as $pid => $pos) {
            $semua[$pid] = [$pos['x'], $pos['y'], $pos['a'], $pos['g'], $pos['v'], $pos['p'] ?? null, round($pos['w'] ?? $pos['t'] ?? 0, 3), $pos['h'] ?? null];
        }

        // n = jam server, biar HP bisa memutar ulang gerakan orang lain sesuai waktu aslinya (mulus)
        return response()->json(['ok' => true, 'n' => round(microtime(true), 3), 's' => $semua]);
    }
}
