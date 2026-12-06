<?php

namespace Database\Seeders;

use App\Models\Trip;
use Illuminate\Database\Seeder;

/**
 * Struk estimasi biaya untuk trip berikutnya (tampil di /next-trip).
 * Bisa dijalankan sendiri tanpa menghapus data lain:
 *   php artisan db:seed --class=EstimasiTripSeeder
 */
class EstimasiTripSeeder extends Seeder
{
    public function run(): void
    {
        $trip = Trip::next();
        if (! $trip) {
            return;
        }

        $trip->receipt()->delete(); // ganti struk lama kalau ada

        $receipt = $trip->receipt()->create([
            'judul' => $trip->judul,
            'toko' => '8 KEPALA, 1 ARAH',
            'alamat' => 'Jl. Wacana No. 8, Grup WA',
            'nomor' => 'EST-002',
            'periode' => 'Rencana 5H4M',
            'kasir' => 'Nadia (makin galak)',
            'jumlah_orang' => 8,
            'kas_terkumpul' => 0, // dihitung otomatis dari tabel setoran (tracker kas)
            'pesan' => "Ini baru estimasi, harga bisa berubah.\nYang telat transfer jadi seksi angkat koper.",
            // baris: "statistik-N" / "pengeluaran-N" (N mulai dari 1), atau "total" / "sisa"
            'anotasi' => [
                ['teks' => 'Dimas udah ditandain', 'sisi' => 'kiri', 'baris' => 'statistik-5'],
                ['teks' => 'harga bisa naik, cepetan beli!', 'sisi' => 'kanan', 'baris' => 'pengeluaran-1'],
                ['teks' => 'Salsa yang ngitung, wajar gede', 'sisi' => 'kiri', 'baris' => 'pengeluaran-6'],
                ['teks' => 'belajar dari kasus spion', 'sisi' => 'kanan', 'baris' => 'pengeluaran-7'],
                ['teks' => 'Nadia: "transfer sekarang!"', 'sisi' => 'kiri', 'baris' => 'sisa'],
            ],
        ]);

        $statistik = [
            ['Durasi', '5H', '4M'],
            ['Tempat dituju', '5', 'spot'],
            ['Penerbangan', '2', 'kali'],
            ['Target foto', '2.000', 'file'],
            ['Peluang Dimas nyerah di Rinjani', '87', '%'],
            ['Tusuk sate rembiga', '80', 'tusuk'],
        ];
        foreach ($statistik as $i => [$item, $qty, $satuan]) {
            $receipt->lines()->create(['jenis' => 'statistik', 'urutan' => $i + 1, 'item' => $item, 'qty' => $qty, 'satuan' => $satuan]);
        }

        $pengeluaran = [
            ['Tiket pesawat PP (8 org)', 18400000],
            ['Penginapan 4 malam', 6400000],
            ['Sewa mobil + bensin', 3200000],
            ['Boat ke Gili PP', 2400000],
            ['Snorkeling & tiket wisata', 1600000],
            ['Makan & jajan', 4000000],
            ['Dana darurat', 500000],
        ];
        foreach ($pengeluaran as $i => [$item, $harga]) {
            $receipt->lines()->create(['jenis' => 'pengeluaran', 'urutan' => $i + 1, 'item' => $item, 'harga' => $harga]);
        }
    }
}
