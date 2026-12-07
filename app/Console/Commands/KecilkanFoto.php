<?php

namespace App\Console\Commands;

use App\Support\Gambar;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class KecilkanFoto extends Command
{
    protected $signature = 'kita:kecilkan-foto';

    protected $description = 'Ubah foto JPG/PNG di storage/app/public & public/images ke WebP (maks. 1600px) supaya situs ringan';

    public function handle(): int
    {
        if (! Gambar::bisa()) {
            $this->warn('GD/WebP tidak tersedia, foto tidak diubah.');

            return self::SUCCESS;
        }

        $jumlah = 0;
        $sebelum = 0;
        $sesudah = 0;

        foreach ([storage_path('app/public'), public_path('images')] as $folder) {
            if (! is_dir($folder)) {
                continue;
            }
            foreach (File::allFiles($folder) as $file) {
                if (! in_array(strtolower($file->getExtension()), ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    continue;
                }
                $asli = $file->getPathname();
                $ukuranAsli = $file->getSize();
                $webp = Gambar::keWebp($asli);
                if ($webp && $webp !== $asli) {
                    clearstatcache();
                    $sebelum += $ukuranAsli;
                    $sesudah += filesize($webp);
                    $jumlah++;
                }
            }
        }

        $this->info(sprintf('Foto WebP: %d (%.1f MB → %.1f MB)', $jumlah, $sebelum / 1048576, $sesudah / 1048576));

        return self::SUCCESS;
    }
}
