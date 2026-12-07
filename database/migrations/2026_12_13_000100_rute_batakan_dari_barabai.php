<?php

use App\Models\Trip;
use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Trip Batakan berangkat dari Barabai (Lapangan Dwiwarna), bukan Banjarmasin.
 * Rute & jam hari pertama/terakhir menyesuaikan; koordinat dari OpenStreetMap.
 * Hanya mengubah trip berikutnya yang tujuannya Pantai Batakan.
 */
return new class extends Migration
{
    private const ZONA = 'Asia/Makassar';

    public function up(): void
    {
        $trip = Trip::query()->where('is_next', true)->where('tujuan', 'Pantai Batakan')->first();
        if (! $trip) {
            return;
        }

        DB::transaction(function () use ($trip) {
            $waktu = fn (string $s) => CarbonImmutable::parse($s, self::ZONA)->setTimezone(config('app.timezone'));

            $trip->update([
                'asal' => 'Barabai', 'kode_asal' => 'BRB',
                'gate' => 'Lapangan Dwiwarna',
                'berangkat_at' => $waktu('2027-03-20 05:00'),
                'pulang_at' => $waktu('2027-03-22 19:00'),
                'catatan' => 'Road trip 3 hari 2 malam dari Barabai ke ujung selatan Tanah Laut: sarapan ketupat Kandangan, main air di Batakan, sunset di Tanjung Dewa, nyebrang ke Pulau Datu, ikan bakar tiap malam.',
            ]);

            $trip->stops()->delete();
            foreach ([
                ['Titik Kumpul Lapangan Dwiwarna', 'Barabai, Hulu Sungai Tengah', -2.5849456, 115.3854353, 'Hari 1 • 05.00', 'Kumpul habis subuh, cek ban & bensin. Yang telat traktir ketupat semua.', true],
                ['Sarapan Ketupat Kandangan', 'Kandangan, Hulu Sungai Selatan', -2.7865407, 115.2658658, 'Hari 1 • Pagi', 'Ketupat Kandangan kuah haruan dulu biar kuat nyetir.', false],
                ['Rehat di Pelaihari', 'Tanah Laut', -3.8022409, 114.7678705, 'Hari 1 • Siang', 'Istirahat, beli bekal & air minum. Tinggal sejam lagi.', false],
                ['Pantai Batakan', 'Panyipatan, Tanah Laut', -4.0961087, 114.6293407, 'Hari 1–3', 'Markas utama: main air, banana boat, foto formasi lompat bareng.', false],
                ['Tanjung Dewa', 'Panyipatan, Tanah Laut', -4.0700274, 114.6329112, 'Hari 1 • Sunset', 'Katanya sunset-nya juara. Ada dermaga untuk nyebrang ke Pulau Datu.', false],
                ['Pulau Datu', 'Tanjung Dewa, Tanah Laut', -4.0627885, 114.6164338, 'Hari 2 • Pagi', 'Nyebrang naik kapal nelayan dari Tanjung Dewa. Bawa air & sunblock.', false],
                ['Pantai Takisung', 'Takisung, Tanah Laut', -3.8667022, 114.6091631, 'Hari 3 • Siang', 'Mampir di jalan pulang, makan siang ikan bakar terakhir.', false],
            ] as $i => [$nama, $daerah, $lat, $lng, $label, $catatan, $awal]) {
                $trip->stops()->create(['urutan' => $i + 1, 'nama' => $nama, 'daerah' => $daerah, 'lat' => $lat, 'lng' => $lng,
                    'tanggal_label' => $label, 'catatan' => $catatan, 'foto' => null, 'titik_awal' => $awal]);
            }

            $trip->itinerary()->delete();
            foreach ([
                ['2027-03-20 05:00', '2027-03-20 05:30', '🧳', 'Kumpul & berangkat', 'Lapangan Dwiwarna, Barabai', 'Yang telat traktir ketupat semua.'],
                ['2027-03-20 05:30', '2027-03-20 06:30', '🚗', 'Jalan ke Kandangan', 'Barabai → Kandangan', 'Playlist mobil giliran Haqin.'],
                ['2027-03-20 06:30', '2027-03-20 07:15', '🍲', 'Sarapan ketupat Kandangan', 'Kandangan', null],
                ['2027-03-20 07:15', '2027-03-20 10:30', '🛣️', 'Lanjut lewat Rantau–Martapura–Banjarbaru', 'Kandangan → Pelaihari', 'Gantian nyetir tiap 2 jam.'],
                ['2027-03-20 10:30', '2027-03-20 11:00', '☕', 'Rehat & beli bekal', 'Pelaihari', null],
                ['2027-03-20 11:00', '2027-03-20 12:00', '🚗', 'Lanjut ke Batakan', 'Pelaihari → Panyipatan', null],
                ['2027-03-20 12:00', '2027-03-20 13:00', '🏠', 'Check-in & makan siang', 'Batakan', null],
                ['2027-03-20 13:30', '2027-03-20 16:30', '🏖️', 'Main air & banana boat', 'Pantai Batakan', 'Sunblock wajib, jangan kayak trip kemarin.'],
                ['2027-03-20 17:00', '2027-03-20 18:30', '🌅', 'Sunset & foto lompat bareng', 'Tanjung Dewa', 'Latihan formasi dari sekarang!'],
                ['2027-03-20 19:00', '2027-03-20 21:00', '🐟', 'Ikan bakar malam pertama', 'Batakan', null],
                ['2027-03-21 07:00', '2027-03-21 08:00', '🍳', 'Sarapan', 'Penginapan', null],
                ['2027-03-21 08:00', '2027-03-21 12:00', '⛵', 'Nyebrang ke Pulau Datu', 'Dermaga Tanjung Dewa', 'Cek cuaca & ombak dulu, kalau tinggi diganti santai di pantai.'],
                ['2027-03-21 12:30', '2027-03-21 14:00', '🍛', 'Makan siang', 'Batakan', null],
                ['2027-03-21 14:00', '2027-03-21 16:00', '😴', 'Istirahat / tidur siang', 'Penginapan', 'Imah pasti duluan tidur.'],
                ['2027-03-21 16:00', '2027-03-21 18:00', '🌳', 'Jalan sore & foto di mangrove', 'Tanjung Dewa', null],
                ['2027-03-21 19:00', '2027-03-21 22:00', '🔥', 'Bakar-bakar, kuis & malam penghargaan', 'Batakan', null],
                ['2027-03-22 05:30', '2027-03-22 07:00', '🌄', 'Pagi terakhir di pantai', 'Pantai Batakan', null],
                ['2027-03-22 08:00', '2027-03-22 09:00', '🧳', 'Packing & check-out', 'Penginapan', 'Cek kolong kasur, jangan ada yang ketinggalan.'],
                ['2027-03-22 10:00', '2027-03-22 12:30', '🐟', 'Mampir & makan siang', 'Pantai Takisung', null],
                ['2027-03-22 13:00', '2027-03-22 14:00', '🛍️', 'Oleh-oleh', 'Pelaihari', null],
                ['2027-03-22 14:00', '2027-03-22 19:00', '🏁', 'Pulang, sampai Barabai', 'Pelaihari → Barabai', 'Bukan wacana, terbukti!'],
            ] as [$mulai, $selesai, $ikon, $judul, $lokasi, $catatan]) {
                $trip->itinerary()->create(['mulai_at' => $mulai . ':00', 'selesai_at' => $selesai . ':00', 'ikon' => $ikon,
                    'judul' => $judul, 'lokasi' => $lokasi, 'catatan' => $catatan]);
            }

            if ($struk = $trip->receipt) {
                $struk->lines()->where('item', 'Jarak sekali jalan')->update(['qty' => '±250']);
                $struk->lines()->where('item', 'Tempat dituju')->update(['qty' => '6']);
                $struk->lines()->where('item', 'Sewa 2 mobil + bensin')->update(['harga' => 3200000]);
            }
        });
    }

    public function down(): void
    {
        // Data trip tidak dikembalikan otomatis; ubah lewat admin bila perlu.
    }
};
