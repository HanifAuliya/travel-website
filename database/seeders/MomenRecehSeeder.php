<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\TimelineEntry;
use Illuminate\Database\Seeder;

/**
 * Contoh "Momen Receh" (kejadian konyol selama trip).
 * PERHATIAN: menjalankan seeder ini MENGGANTI semua momen yang ada.
 */
class MomenRecehSeeder extends Seeder
{
    public function run(): void
    {
        TimelineEntry::query()->delete();
        $id = Member::query()->pluck('id', 'name');

        $rows = [
            ['😴', 'Dimas', 'HARI 1 • MENIT KE-4', 'Tidur Sebelum Keluar Kompleks',
                'Mobil baru jalan 4 menit, Dimas udah mangap. Total 11 jam tidur di mobil, tercatat resmi di struk.'],
            ['🎒', 'Bima', 'HARI 1 • 03:30 PAGI', 'Tetris Bagasi Tingkat Dewa',
                '8 tas, 3 kardus oleh-oleh, dan 1 galon. Semua muat. Bima cuma bilang, "percaya proses."'],
            ['🧭', 'Raka', 'HARI 2 • SIANG BOLONG', 'Jalan Tikus "Motong 20 Menit"',
                'Katanya biar cepet, malah masuk kebun sepi dan nyasar 15 km. Untung view-nya juara, jadi sekalian foto-foto.'],
            ['🧾', 'Nadia', 'SEPANJANG TRIP', 'Struk Parkir Rp2.000 Pun Ditagih',
                'Nadia minta struk parkir dua ribu perak, lengkap sama foto karcisnya. Akuntabilitas nomor satu.'],
            ['🎤', 'Fajar', 'HARI 2 • DI TOL', 'Konser Fals Satu Mobil',
                '42 lagu galau dinyanyiin full dari awal sampai reff terakhir. Nada? Urusan belakangan.'],
            ['🪞', null, 'HARI 3 • PARKIRAN', 'Spion yang Jangan Ditanya',
                'Ada Rp250.000 di struk yang sampai sekarang nggak ada yang mau ngaku. Kasus ditutup demi kedamaian geng.'],
        ];

        foreach ($rows as $i => [$ikon, $nama, $label, $judul, $cerita]) {
            TimelineEntry::create([
                'urutan' => $i + 1, 'ikon' => $ikon, 'member_id' => $nama ? $id[$nama] ?? null : null,
                'day_label' => $label, 'title' => $judul, 'description' => $cerita,
            ]);
        }
    }
}
