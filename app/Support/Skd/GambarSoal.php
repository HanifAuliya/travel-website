<?php

namespace App\Support\Skd;

/**
 * Gambar soal figural (SVG) dari kode di teks soal, supaya bank soal tetap berupa teks/Excel:
 *   [[matriks:a;b;c|d;e;f|g;h;?]]   matriks 3×3 (baris dipisah |, sel dipisah ;)
 *   [[serial:a;b;c;d;e;?]]          deret gambar
 *   [[bentuk:a]]                    satu gambar (untuk pilihan jawaban)
 * Sel: <bentuk><jumlah><isi?>@<putar?>, mis. seg2i@90 = 2 segitiga berisi diputar 90°.
 *   bentuk: seg (segitiga), kot (persegi), lin (lingkaran), bel (belah ketupat), bin (bintang), lim (segilima), pan (panah)
 *   isi   : i = diisi hitam, o (atau kosong) = garis saja
 * Versi JS: resources/js/components/gambar-soal.js — jaga keluarannya tetap sama persis.
 */
class GambarSoal
{
    public const POLA = '/\[\[(matriks|serial|bentuk):([a-z0-9@;|?]+)\]\]/';

    private const SEL = 60;

    public static function ganti(string $teks): string
    {
        return preg_replace_callback(self::POLA, fn ($m) => self::svg($m[1], $m[2]), $teks);
    }

    public static function svg(string $jenis, string $isi): string
    {
        $s = self::SEL;
        if ($jenis === 'bentuk') {
            return '<svg class="gambar-opsi" viewBox="0 0 ' . $s . ' ' . $s . '" width="' . $s . '" height="' . $s . '" role="img" aria-label="gambar">'
                . self::sel($isi, 0, 0) . '</svg>';
        }
        $baris = $jenis === 'matriks' ? explode('|', $isi) : [$isi];
        $kolom = max(array_map(fn ($b) => count(explode(';', $b)), $baris));
        $w = $kolom * $s;
        $h = count($baris) * $s;
        $out = '<svg class="gambar-soal" viewBox="-2 -2 ' . ($w + 4) . ' ' . ($h + 4) . '" width="' . ($w + 4) . '" height="' . ($h + 4) . '" role="img" aria-label="gambar ' . $jenis . '">';
        foreach ($baris as $r => $b) {
            foreach (explode(';', $b) as $c => $sel) {
                $x = $c * $s;
                $y = $r * $s;
                $out .= '<rect x="' . $x . '" y="' . $y . '" width="' . $s . '" height="' . $s . '" fill="' . ($sel === '?' ? '#F9D27A' : '#fff') . '" stroke="#1E1E1E" stroke-width="2"/>';
                $out .= self::sel($sel, $x, $y);
            }
        }

        return $out . '</svg>';
    }

    private static function sel(string $sel, int $x, int $y): string
    {
        $s = self::SEL;
        if ($sel === '?') {
            return '<text x="' . ($x + $s / 2) . '" y="' . ($y + $s / 2 + 10) . '" text-anchor="middle" font-size="28" font-weight="800" fill="#1E1E1E">?</text>';
        }
        if (! preg_match('/^(seg|kot|lin|bel|bin|lim|pan)([1-4])([io]?)(?:@(\d+))?$/', $sel, $m)) {
            return '';
        }
        [, $bentuk, $jumlah, $isi] = $m;
        $putar = (int) ($m[4] ?? 0);
        $tempat = [
            1 => [[.5, .5]],
            2 => [[.28, .5], [.72, .5]],
            3 => [[.5, .27], [.27, .72], [.73, .72]],
            4 => [[.28, .28], [.72, .28], [.28, .72], [.72, .72]],
        ][(int) $jumlah];
        $ukuran = (int) $jumlah === 1 ? 34 : 20;
        $gaya = $isi === 'i' ? 'fill="#1E1E1E" stroke="#1E1E1E" stroke-width="2"' : 'fill="none" stroke="#1E1E1E" stroke-width="2.5"';
        $out = '';
        foreach ($tempat as [$px, $py]) {
            $cx = self::n($x + $px * $s);
            $cy = self::n($y + $py * $s);
            $out .= self::bentuk($bentuk, $cx, $cy, $ukuran, $gaya, $putar);
        }

        return $out;
    }

    private static function bentuk(string $b, float $cx, float $cy, int $u, string $gaya, int $putar): string
    {
        $r = $u / 2;
        $tr = $putar ? ' transform="rotate(' . $putar . ' ' . $cx . ' ' . $cy . ')"' : '';
        if ($b === 'lin') {
            return '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . self::n($r) . '" ' . $gaya . '/>';
        }
        if ($b === 'kot') {
            return '<rect x="' . self::n($cx - $r * .85) . '" y="' . self::n($cy - $r * .85) . '" width="' . self::n($r * 1.7) . '" height="' . self::n($r * 1.7) . '" ' . $gaya . $tr . '/>';
        }
        $titik = match ($b) {
            'seg' => [[0, -1], [.95, .8], [-.95, .8]],
            'bel' => [[0, -1], [.75, 0], [0, 1], [-.75, 0]],
            'lim' => self::lingkar(5, 1, 1),
            'bin' => self::lingkar(10, 1, .45),
            'pan' => [[0, -1], [.75, -.15], [.28, -.15], [.28, .95], [-.28, .95], [-.28, -.15], [-.75, -.15]],
        };
        $p = implode(' ', array_map(fn ($t) => self::n($cx + $t[0] * $r) . ',' . self::n($cy + $t[1] * $r), $titik));

        return '<polygon points="' . $p . '" ' . $gaya . $tr . '/>';
    }

    /** Titik-titik poligon beraturan (sudut ganjil memakai jari-jari dalam, untuk bintang). */
    private static function lingkar(int $n, float $luar, float $dalam): array
    {
        $t = [];
        for ($i = 0; $i < $n; $i++) {
            $a = -M_PI / 2 + $i * 2 * M_PI / $n;
            $j = $i % 2 ? $dalam : $luar;
            $t[] = [round(cos($a) * $j, 3), round(sin($a) * $j, 3)];
        }

        return $t;
    }

    private static function n(float $v): string
    {
        $v = round($v, 1);

        return $v == (int) $v ? (string) (int) $v : (string) $v;
    }
}
