<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Ambil koordinat dari link Google Maps (termasuk link pendek hasil "Bagikan" seperti maps.app.goo.gl/…)
 * atau dari teks koordinat biasa "-3.316, 114.590".
 */
class LinkMaps
{
    /** Hanya mengikuti redirect ke domain Google, supaya server tidak bisa disuruh membuka alamat lain. */
    private const DOMAIN = '/(^|\.)(google\.[a-z.]+|goo\.gl|app\.goo\.gl|g\.co)$/i';

    /** @return array{lat: float, lng: float, nama: ?string}|null */
    public static function baca(string $teks): ?array
    {
        $teks = trim($teks);
        if ($teks === '') {
            return null;
        }

        // Koordinat biasa: "-3.3166, 114.5901" (dari klik kanan di Google Maps)
        if (preg_match('/^\s*(-?\d{1,2}(?:\.\d+)?)\s*[,;\s]\s*(-?\d{1,3}(?:\.\d+)?)\s*$/', $teks, $m)) {
            return self::hasil($m[1], $m[2], null);
        }

        if (! preg_match('~https?://\S+~i', $teks, $m)) {
            return null;
        }
        $url = rtrim($m[0], '.,)');

        // Link pendek: ikuti redirect sampai ketemu alamat lengkap
        for ($i = 0; $i < 5 && ! self::koordinatDari($url); $i++) {
            $host = (string) parse_url($url, PHP_URL_HOST);
            if (! preg_match(self::DOMAIN, $host)) {
                return null;
            }
            try {
                $res = Http::withOptions(['allow_redirects' => false])->timeout(8)
                    ->withHeaders(['User-Agent' => 'Mozilla/5.0'])->get($url);
            } catch (Throwable) {
                return null;
            }
            $lanjut = $res->header('Location');
            if (! $lanjut) {
                break;
            }
            $url = str_starts_with($lanjut, '/') ? 'https://' . $host . $lanjut : $lanjut;
        }

        $k = self::koordinatDari($url);

        return $k ? self::hasil($k[0], $k[1], self::namaTempat($url)) : null;
    }

    /** @return array{0: string, 1: string}|null */
    private static function koordinatDari(string $url): ?array
    {
        $u = urldecode($url);
        $pola = [
            '/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/',                                          // titik pin tempat (paling tepat)
            '/[?&](?:q|query|ll|center|destination|daddr)=(?:loc:)?(-?\d+\.\d+),\s*(-?\d+\.\d+)/', // ?q=lat,lng
            '/@(-?\d+\.\d+),(-?\d+\.\d+)/',                                              // posisi kamera peta
            '/\/search\/(-?\d+\.\d+),\s*\+?(-?\d+\.\d+)/',
        ];
        foreach ($pola as $p) {
            if (preg_match($p, $u, $m)) {
                return [$m[1], $m[2]];
            }
        }

        return null;
    }

    private static function namaTempat(string $url): ?string
    {
        if (! preg_match('~/place/([^/@?]+)~', $url, $m)) {
            return null;
        }
        $nama = trim(str_replace('+', ' ', urldecode($m[1])));

        return $nama !== '' && ! preg_match('/^-?\d/', $nama) ? $nama : null;
    }

    private static function hasil(string $lat, string $lng, ?string $nama): ?array
    {
        $lat = (float) $lat;
        $lng = (float) $lng;
        if (abs($lat) > 90 || abs($lng) > 180) {
            return null;
        }

        return ['lat' => round($lat, 7), 'lng' => round($lng, 7), 'nama' => $nama];
    }
}
