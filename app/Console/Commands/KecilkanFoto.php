<?php

namespace App\Console\Commands;

use App\Support\Gambar;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class KecilkanFoto extends Command
{
    protected $signature = 'kita:kecilkan-foto';

    protected $description = 'Kecilkan foto besar di storage/app/public & public/images (maks. 1600px) supaya situs ringan';

    public function handle(): int
    {
        $jumlah = 0;
        $hemat = 0;

        foreach ([storage_path('app/public'), public_path('images')] as $folder) {
            if (! is_dir($folder)) {
                continue;
            }
            foreach (File::allFiles($folder) as $file) {
                if (! in_array(strtolower($file->getExtension()), ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    continue;
                }
                $sebelum = $file->getSize();
                if (Gambar::kecilkan($file->getPathname())) {
                    clearstatcache();
                    $hemat += $sebelum - filesize($file->getPathname());
                    $jumlah++;
                }
            }
        }

        $this->info("Foto dikecilkan: {$jumlah} (hemat ".number_format($hemat / 1048576, 1).' MB)');

        return self::SUCCESS;
    }
}
