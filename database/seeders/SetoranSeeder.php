<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\Trip;
use Illuminate\Database\Seeder;

/**
 * Contoh setoran kas untuk trip berikutnya.
 * PERHATIAN: menjalankan seeder ini MENGHAPUS semua setoran trip tersebut.
 */
class SetoranSeeder extends Seeder
{
    public function run(): void
    {
        $trip = Trip::next();
        if (! $trip) {
            return;
        }
        $trip->setoran()->delete();

        $id = Member::query()->pluck('id', 'name');
        $rows = [
            [null, 45000, 'Sisa kas Jilid 1', '2026-05-30'],
            ['Nadia', 1000000, 'Setoran pertama, contoh buat yang lain', '2026-06-05'],
            ['Raka', 500000, null, '2026-06-20'],
            ['Hanif', 750000, null, '2026-07-02'],
            ['Nadia', 500000, null, '2026-08-01'],
            ['Raka', 500000, null, '2026-09-01'],
            ['Tari', 650000, null, '2026-09-15'],
            ['Salsa', 500000, 'abis gajian', '2026-10-03'],
            ['Fajar', 400000, null, '2026-11-10'],
        ];
        foreach ($rows as [$nama, $jumlah, $catatan, $tanggal]) {
            $trip->setoran()->create([
                'member_id' => $nama ? $id[$nama] : null,
                'jumlah' => $jumlah,
                'catatan' => $catatan,
                'disetor_at' => $tanggal,
            ]);
        }
    }
}
