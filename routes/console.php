<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('skd:impor {file : path file .xlsx bank soal}', function (string $file) {
    if (! is_file($file)) {
        $this->error("File tidak ditemukan: $file");

        return 1;
    }
    $hasil = \App\Support\Skd\ImporSoal::dariFile($file);
    $this->info("Soal baru: {$hasil['baru']} | diperbarui: {$hasil['diperbarui']} | baris rusak: {$hasil['dilewati']}");
    if ($hasil['kembar']) {
        $this->warn("  {$hasil['kembar']} soal baru isinya kembar dengan soal lain (tetap disimpan; satu room nggak akan dapat soal kembar).");
    }
    foreach ($hasil['per_subtes'] as $subtes => $n) {
        $this->line("  $subtes: $n soal baru");
    }
    $this->line('Total bank soal: ' . \App\Models\SkdSoal::query()->count() . ' (isi unik: ' . \App\Models\SkdSoal::query()->distinct()->count('sidik') . ')');

    return 0;
})->purpose('Impor bank soal SKD (TWK/TIU/TKP) dari file Excel');
