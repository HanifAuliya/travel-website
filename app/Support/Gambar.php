<?php

namespace App\Support;

use Throwable;

/**
 * Kecilkan foto (JPG/PNG/WEBP) di tempat: sisi terpanjang maks. 1600px dan dikompres ulang.
 * Nama & format file tetap sama, jadi path di database tidak perlu diubah. File hanya ditimpa
 * bila hasilnya memang lebih kecil. Butuh ekstensi GD; tanpa GD tidak melakukan apa-apa.
 */
class Gambar
{
    public const MAKS_SISI = 1600;

    /** Foto di bawah ukuran ini yang sisinya sudah kecil dibiarkan. */
    public const BATAS_BYTE = 350 * 1024;

    public static function kecilkan(string $path, int $maks = self::MAKS_SISI, int $kualitas = 80): bool
    {
        if (! extension_loaded('gd') || ! is_file($path)) {
            return false;
        }

        $info = @getimagesize($path);
        if (! $info) {
            return false;
        }
        [$lebar, $tinggi, $tipe] = $info;

        if (max($lebar, $tinggi) <= $maks && filesize($path) <= self::BATAS_BYTE) {
            return false;
        }

        try {
            $img = match ($tipe) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
                IMAGETYPE_PNG => @imagecreatefrompng($path),
                IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
                default => false,
            };
            if (! $img) {
                return false;
            }

            if ($tipe === IMAGETYPE_JPEG) {
                $img = self::putarSesuaiExif($img, $path);
            }

            $skala = min(1, $maks / max(imagesx($img), imagesy($img)));
            if ($skala < 1) {
                $kecil = imagescale($img, (int) round(imagesx($img) * $skala), (int) round(imagesy($img) * $skala), IMG_BICUBIC);
                imagedestroy($img);
                $img = $kecil;
            }

            $sementara = $path.'.kecil';
            $ok = match ($tipe) {
                IMAGETYPE_JPEG => imagejpeg($img, $sementara, $kualitas),
                IMAGETYPE_PNG => self::simpanPng($img, $sementara),
                IMAGETYPE_WEBP => imagewebp($img, $sementara, $kualitas),
            };
            imagedestroy($img);

            clearstatcache();
            if ($ok && is_file($sementara) && filesize($sementara) < filesize($path)) {
                return rename($sementara, $path);
            }
            @unlink($sementara);
        } catch (Throwable) {
            @unlink($path.'.kecil');
        }

        return false;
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

    private static function simpanPng(\GdImage $img, string $tujuan): bool
    {
        imagealphablending($img, false);
        imagesavealpha($img, true);

        return imagepng($img, $tujuan, 9);
    }
}
