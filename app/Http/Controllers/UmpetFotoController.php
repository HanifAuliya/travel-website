<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use App\Support\Gambar;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Foto galeri versi kecil & persegi buat dipajang di dinding Petak Umpet (±20 KB, aslinya bisa 500 KB).
 * Dibuat sekali lalu disimpan; ikut dibuat ulang kalau fotonya diedit.
 */
class UmpetFotoController extends Controller
{
    public const SISI = 384;

    public function __invoke(int $photo): Response
    {
        $photo = Photo::query()->findOrFail($photo);
        $disk = Storage::disk('local');
        $nama = "umpet-foto/{$photo->id}-" . substr(md5($photo->image . $photo->updated_at), 0, 10) . '.webp';
        if (! $disk->exists($nama)) {
            $isi = $this->kecilkan($photo);
            abort_unless($isi, 404);
            $disk->put($nama, $isi);
        }

        return response($disk->get($nama), 200, ['Content-Type' => 'image/webp', 'Cache-Control' => 'public, max-age=604800']);
    }

    private function kecilkan(Photo $photo): ?string
    {
        if (! Gambar::bisa() || str_starts_with((string) $photo->image, 'http')) {
            return null;
        }
        $akar = $photo->isUpload() ? Storage::disk('public')->path('') : public_path();
        $path = rtrim($akar, '/\\') . '/' . ltrim(Gambar::denganWebp((string) $photo->image, $akar), '/');
        $img = is_file($path) ? @imagecreatefromstring((string) file_get_contents($path)) : false;
        if (! $img) {
            return null;
        }
        if (preg_match('/\.jpe?g$/i', $path)) {
            $img = Gambar::putarSesuaiExif($img, $path);
        }
        [$l, $t] = [imagesx($img), imagesy($img)];
        $s = min($l, $t);
        $kecil = imagecreatetruecolor(self::SISI, self::SISI);
        // Foto berdiri: potongannya agak ke atas, biar muka nggak kepotong
        imagecopyresampled($kecil, $img, 0, 0, intdiv($l - $s, 2), (int) (($t - $s) * 0.35), self::SISI, self::SISI, $s, $s);
        ob_start();
        imagewebp($kecil, null, 78);

        return ob_get_clean() ?: null;
    }
}
