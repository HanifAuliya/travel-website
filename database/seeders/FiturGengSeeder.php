<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\Poll;
use App\Models\Trip;
use Illuminate\Database\Seeder;

/** Contoh voting & itinerary untuk trip berikutnya. */
class FiturGengSeeder extends Seeder
{
    public function run(): void
    {
        $trip = Trip::next();
        if (! $trip) {
            return;
        }

        $trip->update(['pulang_at' => '2027-03-24 15:30:00', 'zona_waktu' => 'Asia/Makassar']);
        $this->itinerary($trip);
        $this->voting($trip);
    }

    private function itinerary(Trip $trip): void
    {
        $trip->itinerary()->delete();

        // Jam dalam zona waktu trip (WITA)
        $hari = [
            '2027-03-20' => [
                ['06:00', '07:00', '🧳', 'Kumpul di bandara', 'Soekarno-Hatta T3', '05.00 WIB. Yang telat bayarin kopi semua.'],
                ['08:00', '11:00', '✈️', 'Terbang ke Lombok', 'JKT → LOP', 'Dimas pasti tidur sebelum take off.'],
                ['11:30', '13:00', '🍛', 'Ambil mobil sewaan & makan siang', 'Praya', null],
                ['13:30', '15:00', '🏠', 'Check-in penginapan', 'Kuta Mandalika', null],
                ['15:30', '17:30', '🏖️', 'Main air di pantai', 'Pantai Kuta Mandalika', 'Pasir merica, bawa sandal.'],
                ['17:45', '19:00', '🌅', 'Sunset & foto lompat bareng', 'Bukit Merese', 'Latihan formasi dari sekarang!'],
            ],
            '2027-03-21' => [
                ['08:00', '10:30', '🚗', 'Sarapan lalu jalan ke Mataram', 'Kuta → Mataram', null],
                ['11:30', '13:00', '🍢', 'Misi sate rembiga', 'Mataram', 'Level pedas: dendam.'],
                ['14:00', '15:00', '⛴️', 'Ke Pelabuhan Bangsal', 'Lombok Utara', null],
                ['15:30', '16:30', '🚤', 'Nyebrang ke Gili Trawangan', 'Bangsal → Gili T', null],
                ['18:30', '21:00', '🌙', 'Jajan di night market', 'Gili Trawangan', null],
            ],
            '2027-03-22' => [
                ['08:00', '12:00', '🐢', 'Snorkeling bareng penyu', 'Gili Trawangan', 'Kamera tahan air: Hanif.'],
                ['13:00', '16:30', '🚲', 'Sepedaan keliling pulau', 'Gili Trawangan', null],
                ['17:30', '19:00', '🌇', 'Sunset di ayunan pantai', 'Gili Trawangan', null],
            ],
            '2027-03-23' => [
                ['07:00', '10:30', '🚤', 'Balik ke Lombok & jalan ke Sembalun', 'Gili T → Sembalun', null],
                ['12:00', '14:00', '🏡', 'Check-in & istirahat', 'Sembalun', null],
                ['15:00', '18:00', '⛰️', 'Naik Bukit Pergasingan', 'Kaki Rinjani', 'Opsional, tergantung hasil voting.'],
            ],
            '2027-03-24' => [
                ['08:00', '11:00', '🛍️', 'Oleh-oleh & ke bandara', 'Sembalun → Praya', null],
                ['12:30', '15:30', '✈️', 'Terbang pulang', 'LOP → JKT', 'Sampai Jakarta ± 14.30 WIB.'],
            ],
        ];
        foreach ($hari as $tanggal => $acara) {
            foreach ($acara as [$mulai, $selesai, $ikon, $judul, $lokasi, $catatan]) {
                $trip->itinerary()->create([
                    'mulai_at' => "$tanggal $mulai:00",
                    'selesai_at' => "$tanggal $selesai:00",
                    'ikon' => $ikon, 'judul' => $judul, 'lokasi' => $lokasi, 'catatan' => $catatan,
                ]);
            }
        }
    }

    private function voting(Trip $trip): void
    {
        Poll::query()->delete();
        $id = Member::query()->pluck('id', 'name');

        $daftar = [
            [$trip->id, 'Nginep di mana pas di Kuta Mandalika?', 'Pilih satu, nanti DP-nya Nadia yang urus.', [
                ['Villa Sasak', 'Ada kolam, ± Rp1,6 jt/malam', ['Hanif', 'Raka', 'Salsa']],
                ['Homestay Bu Ani', 'Sarapan gratis, ± Rp900 rb/malam', ['Nadia']],
                ['Hostel dekat pantai', 'Paling murah, ± Rp650 rb/malam', ['Tari']],
            ]],
            [$trip->id, 'Naik Bukit Pergasingan jadi nggak?', 'Treking ± 2 jam, start sore biar dapat sunset.', [
                ['Gas!', null, ['Raka', 'Bima']],
                ['Lihat kondisi', null, ['Fajar']],
                ['Nggak, aku jaga barang', null, ['Dimas']],
            ]],
            [null, 'Tujuan trip Jilid 3?', 'Mulai dipikirin dari sekarang biar nggak wacana.', [
                ['Labuan Bajo', null, ['Hanif', 'Tari']],
                ['Toraja', null, []],
                ['Belitung', null, ['Salsa']],
                ['Dieng', null, ['Dimas']],
            ]],
        ];

        foreach ($daftar as $u => [$tripId, $pertanyaan, $deskripsi, $opsi]) {
            $poll = Poll::create(['trip_id' => $tripId, 'urutan' => $u + 1, 'pertanyaan' => $pertanyaan, 'deskripsi' => $deskripsi]);
            foreach ($opsi as $i => [$label, $keterangan, $pemilih]) {
                $option = $poll->options()->create(['urutan' => $i + 1, 'label' => $label, 'keterangan' => $keterangan]);
                foreach ($pemilih as $nama) {
                    $poll->votes()->create(['poll_option_id' => $option->id, 'member_id' => $id[$nama]]);
                }
            }
        }
    }
}
