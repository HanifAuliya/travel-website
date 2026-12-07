<?php

namespace App\Support;

use Throwable;

/**
 * Foto ringan: semua JPG/PNG diubah ke WebP (sisi terpanjang maks. 1600px). Situs otomatis memakai
 * versi .webp bila ada di samping file aslinya (lihat denganWebp), jadi path lama di database tetap jalan.
 * Butuh ekstensi GD dengan dukungan WebP; tanpa itu tidak melakukan apa-apa.
 */
class Gambar
{
    public const MAKS_SISI = 1600;

    public const KUALITAS = 80;

    private const POLA_ASLI = '/\.(jpe?g|png)$/i';

    public static function bisa(): bool
    {
        return extension_loaded('gd') && function_exists('imagewebp');
    }

    /**
     * Buat versi .webp di samping file (atau kecilkan file .webp itu sendiri). Mengembalikan path .webp,
     * atau null bila bukan gambar yang didukung / GD tidak tersedia. File asli dihapus bila $hapusAsli.
     */
    public static function keWebp(string $path, bool $hapusAsli = false): ?string
    {
        if (! self::bisa() || ! is_file($path)) {
            return null;
        }

        $info = @getimagesize($path);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return null;
        }
        [$lebar, $tinggi, $tipe] = $info;

        $sudahWebp = $tipe === IMAGETYPE_WEBP;
        $tujuan = $sudahWebp ? $path : (preg_replace('/\.[a-z0-9]+$/i', '', $path).'.webp');

        if ($sudahWebp && max($lebar, $tinggi) <= self::MAKS_SISI) {
            return $path;
        }
        // Sudah pernah diubah dan aslinya tidak berubah sejak itu.
        if (! $sudahWebp && is_file($tujuan) && filemtime($tujuan) >= filemtime($path)) {
            if ($hapusAsli) {
                @unlink($path);
            }

            return $tujuan;
        }

        try {
            $img = match ($tipe) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
                IMAGETYPE_PNG => @imagecreatefrompng($path),
                IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            };
            if (! $img) {
                return null;
            }
            if ($tipe === IMAGETYPE_JPEG) {
                $img = self::putarSesuaiExif($img, $path);
            }
            if (! imageistruecolor($img)) {
                imagepalettetotruecolor($img);
            }
            imagealphablending($img, false);
            imagesavealpha($img, true);

            $skala = min(1, self::MAKS_SISI / max(imagesx($img), imagesy($img)));
            if ($skala < 1) {
                $kecil = imagescale($img, (int) round(imagesx($img) * $skala), (int) round(imagesy($img) * $skala), IMG_BICUBIC);
                imagedestroy($img);
                $img = $kecil;
                imagealphablending($img, false);
                imagesavealpha($img, true);
            }

            $sementara = $tujuan.'.tmp';
            $ok = imagewebp($img, $sementara, self::KUALITAS);
            imagedestroy($img);

            if (! $ok || ! is_file($sementara) || filesize($sementara) === 0) {
                @unlink($sementara);

                return null;
            }
            rename($sementara, $tujuan);
            if ($hapusAsli && ! $sudahWebp) {
                @unlink($path);
            }

            return $tujuan;
        } catch (Throwable) {
            @unlink($tujuan.'.tmp');

            return null;
        }
    }

    /** Path relatif terhadap $akar: ganti ke versi .webp bila file itu ada. */
    public static function denganWebp(string $relatif, string $akar): string
    {
        if (preg_match(self::POLA_ASLI, $relatif)) {
            $webp = preg_replace(self::POLA_ASLI, '.webp', $relatif);
            if (is_file(rtrim($akar, '/\\').'/'.$webp)) {
                return $webp;
            }
        }

        return $relatif;
    }

    /** Foto HP sering disimpan miring dengan tanda orientasi EXIF; GD mengabaikannya, jadi putar dulu. */
    private static function putarSesuaiExif(\GdImage $img, string $path): \GdImage
    {
        $orientasi = function_exists('exif_read_data') ? (@exif_read_data($path)['Orientation'] ?? 1) : 1;
        $sudut = [3 => 180, 6 => -90, 8 => 90][$orientasi] ?? 0;
        if ($sudut === 0) {
            return $img;
        }
        $putar = imagerotate($img, $sudut, 0);
        imagedestroy($img);

        return $putar;
    }
}
