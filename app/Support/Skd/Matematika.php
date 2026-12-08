<?php

namespace App\Support\Skd;

use Illuminate\Support\HtmlString;

/**
 * Merapikan tulisan matematika ala ketikan Excel jadi tampilan matematika beneran:
 *   48^2 → 48²,  12 x 4 → 12 × 4,  24 - 12 → 24 − 12,  +/- → ±,
 *   3/5 dan (7 x 5) / 7 dan Jarak / Kecepatan → pecahan bersusun.
 * Hanya untuk tampilan; data aslinya (hasil impor) tidak diubah.
 */
class Matematika
{
    /** $perLangkah: tiap kalimat jadi baris sendiri (untuk "Cara Ngerjain" yang berisi beberapa langkah hitung). */
    public static function rapi(?string $teks, bool $perLangkah = false): HtmlString
    {
        $t = e((string) $teks);
        if ($perLangkah) {
            $t = preg_replace('/\.\s+(?=[A-Z])/', ".\n", $t);
        }

        $t = preg_replace('/\b(\d+) jam 0 menit\b/', '$1 jam', $t);
        $t = str_replace('+/-', '±', $t);

        // Pangkat
        $t = preg_replace('/([0-9a-zA-Z)])\^(\d+)/', '$1<sup>$2</sup>', $t);

        // Kali: angka/kurung x angka/kurung, atau kata x kata yang dipisah spasi
        $t = preg_replace('/(?<=[0-9)])\s*x\s*(?=[0-9(])/', ' × ', $t);
        $t = preg_replace('/(?<=[A-Za-z]) x (?=[A-Za-z0-9(])/', ' × ', $t);

        // Tambah di dalam rumus rapat, mis. (48+38) → (48 + 38)
        $t = preg_replace('/(?<=[0-9a-z])\+(?=[0-9a-z(])/', ' + ', $t);

        // Kurang: hanya di antara angka, kurung, pangkat, atau variabel satu huruf (bukan "rata-rata")
        $t = preg_replace('/(?<=\d|\)|<\/sup>|\b[a-z])\s?-\s?(?=\d|\(|[a-z]\b)/', ' − ', $t);

        // Pecahan
        // Operand: angka, atau nama besaran berhuruf kapital (boleh disambung 1–2 kata, mis. "Jumlah baru")
        $operand = '(\d+|[A-Z][a-z]+(?: [A-Za-z][a-z]+){0,2})';
        $t = preg_replace_callback('/\((\d+)\/(\d+)\)/', fn ($m) => self::pecahan($m[1], $m[2]), $t);
        $t = preg_replace_callback('/\(([^()]+)\)\s*\/\s*' . $operand . '/', fn ($m) => self::pecahan($m[1], $m[2]), $t);
        // Angka/angka boleh rapat (3/5); kalau pakai kata harus berspasi ("Jarak / Kecepatan"),
        // supaya pilihan kata seperti "Bagi/Untuk" atau satuan "km/jam" tetap apa adanya
        $t = preg_replace_callback('/(?<![\w<])(\d+(?:,\d+)?)\s*\/\s*(\d+)(?![\w])/', fn ($m) => self::pecahan($m[1], $m[2]), $t);
        $t = preg_replace_callback('/(?<![\w<])' . $operand . ' \/ ' . $operand . '/', fn ($m) => self::pecahan($m[1], $m[2]), $t);

        // Operator nempel ke angka sesudahnya, supaya "= 860" nggak kepotong ke baris baru
        $t = preg_replace('/ ([=×−+±]) /u', ' $1&nbsp;', $t);

        // __kata__ → kata bergaris bawah (soal TOEFL Written Expression); "____" (titik isian) tidak tersentuh
        $t = preg_replace('/__([^_\s](?:[^_]*[^_\s])?)__/', '<u>$1</u>', $t);

        // Kode gambar soal figural ([[matriks:...]] dst.) jadi SVG; kodenya tidak tersentuh aturan di atas
        return new HtmlString(GambarSoal::ganti($t));
    }

    /**
     * Soal bacaan (TOEFL Reading) ditulis "teks bacaan\n---\npertanyaan".
     *
     * @return array{0: ?string, 1: string} [bacaan atau null, pertanyaan]
     */
    public static function pisahBacaan(?string $teks): array
    {
        $bagian = preg_split('/\R---\R/', (string) $teks, 2);

        return count($bagian) === 2 ? [trim($bagian[0]), trim($bagian[1])] : [null, (string) $teks];
    }

    private static function pecahan(string $atas, string $bawah): string
    {
        return '<span class="pecahan"><span>' . trim($atas) . '</span><span>' . trim($bawah) . '</span></span>';
    }
}
