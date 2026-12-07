<?php

use App\Models\Trip;
use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Trip berikutnya diganti jadi road trip Banjarmasin → Pantai Batakan (Tanah Laut), 3 hari 2 malam.
 * Baris trip-nya tetap (setoran kas & centang checklist tidak hilang); rute, itinerary, voting,
 * dan struk estimasi diganti. Jalan otomatis saat deploy. Kalau belum ada trip berikutnya, dilewati.
 */
return new class extends Migration
{
    private const ZONA = 'Asia/Makassar';

    public function up(): void
    {
        $trip = Trip::query()->where('is_next', true)->latest('berangkat_at')->first();
        if (! $trip) {
            return;
        }

        DB::transaction(function () use ($trip) {
            $waktu = fn (string $s) => CarbonImmutable::parse($s, self::ZONA)->setTimezone(config('app.timezone'));

            $trip->update([
                'judul' => 'Trip Jilid 2: Batakan',
                'kendaraan' => 'mobil',
                'maskapai' => '8 KEPALA TRAVEL',
                'asal' => 'Banjarmasin', 'kode_asal' => 'BJM',
                'tujuan' => 'Pantai Batakan', 'kode_tujuan' => 'BTK',
                'berangkat_at' => $waktu('2027-03-20 06:00'),
                'pulang_at' => $waktu('2027-03-22 17:00'),
                'zona_waktu' => self::ZONA,
                'gate' => 'Menara Pandang',
                'catatan' => 'Road trip 3 hari 2 malam ke ujung selatan Tanah Laut: main air di Batakan, sunset di Tanjung Dewa, nyebrang ke Pulau Datu, ikan bakar tiap malam.',
            ]);

            // Rute di peta (koordinat perkiraan, bisa dirapikan di admin > Rencana Tujuan)
            $trip->stops()->delete();
            foreach ([
                ['Titik Kumpul Menara Pandang', 'Banjarmasin', -3.3197, 114.5918, 'Hari 1 • 06.00', 'Kumpul, sarapan soto Banjar, isi bensin. Yang telat bayarin soto semua.', true],
                ['Rehat di Pelaihari', 'Tanah Laut', -3.7997, 114.7650, 'Hari 1 • Pagi', 'Istirahat, beli bekal & air minum. Setengah perjalanan.', false],
                ['Pantai Batakan Baru', 'Panyipatan, Tanah Laut', -4.0750, 114.6380, 'Hari 1–3', 'Markas utama: main air, banana boat, foto formasi lompat bareng.', false],
                ['Pantai Tanjung Dewa', 'Panyipatan, Tanah Laut', -4.0450, 114.6900, 'Hari 1 • Sunset', 'Katanya sunset-nya juara. Ada dermaga untuk nyebrang ke Pulau Datu.', false],
                ['Pulau Datu', 'Laut Jawa, Tanah Laut', -4.0200, 114.7200, 'Hari 2 • Pagi', 'Nyebrang naik kapal nelayan dari Tanjung Dewa. Bawa air & sunblock.', false],
                ['Pantai Takisung', 'Takisung, Tanah Laut', -3.8900, 114.5900, 'Hari 3 • Siang', 'Mampir di jalan pulang, makan siang ikan bakar terakhir.', false],
            ] as $i => [$nama, $daerah, $lat, $lng, $label, $catatan, $awal]) {
                $trip->stops()->create(['urutan' => $i + 1, 'nama' => $nama, 'daerah' => $daerah, 'lat' => $lat, 'lng' => $lng,
                    'tanggal_label' => $label, 'catatan' => $catatan, 'foto' => null, 'titik_awal' => $awal]);
            }

            // Itinerary (jam WITA, disimpan apa adanya seperti input admin)
            $trip->itinerary()->delete();
            foreach ([
                ['2027-03-20 06:00', '2027-03-20 07:00', '🧳', 'Kumpul & sarapan soto Banjar', 'Menara Pandang, Banjarmasin', 'Yang telat bayarin soto semua.'],
                ['2027-03-20 07:00', '2027-03-20 09:00', '🚗', 'Jalan ke Tanah Laut', 'Banjarmasin → Pelaihari', 'Playlist mobil giliran Haqin.'],
                ['2027-03-20 09:00', '2027-03-20 09:30', '☕', 'Rehat & beli bekal', 'Pelaihari', null],
                ['2027-03-20 09:30', '2027-03-20 10:30', '🛣️', 'Lanjut ke Batakan', 'Pelaihari → Panyipatan', null],
                ['2027-03-20 10:30', '2027-03-20 12:00', '🏠', 'Check-in penginapan', 'Batakan', null],
                ['2027-03-20 13:00', '2027-03-20 16:00', '🏖️', 'Main air & banana boat', 'Pantai Batakan Baru', 'Sunblock wajib, jangan kayak trip kemarin.'],
                ['2027-03-20 17:00', '2027-03-20 18:30', '🌅', 'Sunset & foto lompat bareng', 'Pantai Tanjung Dewa', 'Latihan formasi dari sekarang!'],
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
                ['2027-03-22 13:00', '2027-03-22 15:00', '🛍️', 'Oleh-oleh', 'Pelaihari', null],
                ['2027-03-22 15:00', '2027-03-22 17:00', '🏁', 'Pulang, sampai Banjarmasin', 'Pelaihari → Banjarmasin', 'Bukan wacana, terbukti!'],
            ] as [$mulai, $selesai, $ikon, $judul, $lokasi, $catatan]) {
                $trip->itinerary()->create(['mulai_at' => $mulai . ':00', 'selesai_at' => $selesai . ':00', 'ikon' => $ikon,
                    'judul' => $judul, 'lokasi' => $lokasi, 'catatan' => $catatan]);
            }

            // Checklist: yang khusus pesawat diganti, status centang lainnya tetap
            $trip->checklistItems()->where('label', 'Tiket pesawat dibeli')->update(['label' => 'Mobil sewaan & sopir cadangan fix', 'done' => false]);

            // Voting lama (soal Lombok) diganti
            $trip->polls()->delete();
            foreach ([
                ['Nginep di mana di Batakan?', 'Pilih satu, nanti DP-nya Yuli yang urus.', [
                    ['Penginapan dekat pantai', '± Rp600 rb/kamar/malam'], ['Sewa rumah warga', 'Muat ber-8, dapur bisa dipakai'], ['Camping tenda di pantai', 'Paling murah, paling seru (kalau nggak hujan)'],
                ]],
                ['Jadi nyebrang ke Pulau Datu?', 'Naik kapal nelayan dari Tanjung Dewa, tergantung ombak.', [
                    ['Gas!', null], ['Lihat kondisi ombak', null], ['Nggak, aku jaga barang', null],
                ]],
            ] as $i => [$tanya, $desk, $opsi]) {
                $poll = $trip->polls()->create(['urutan' => $i + 1, 'pertanyaan' => $tanya, 'deskripsi' => $desk, 'ditutup' => false]);
                foreach ($opsi as $j => [$label, $ket]) {
                    $poll->options()->create(['urutan' => $j + 1, 'label' => $label, 'keterangan' => $ket]);
                }
            }

            // Struk estimasi
            $struk = $trip->receipt;
            if ($struk) {
                $struk->update([
                    'judul' => 'Trip Jilid 2: Batakan', 'periode' => 'Rencana 3H2M',
                    'pesan' => "Ini baru estimasi, harga bisa berubah.\nYang telat transfer jadi seksi angkat ikan bakar.",
                    'anotasi' => [
                        ['sisi' => 'kiri', 'teks' => 'Imah udah ditandain', 'baris' => 'statistik-5'],
                        ['sisi' => 'kanan', 'teks' => 'bensin bisa naik, cepetan!', 'baris' => 'pengeluaran-1'],
                        ['sisi' => 'kiri', 'teks' => 'Rahmi yang ngitung, wajar gede', 'baris' => 'pengeluaran-5'],
                        ['sisi' => 'kiri', 'teks' => 'Yuli: "transfer sekarang!"', 'baris' => 'sisa'],
                    ],
                ]);
                $struk->lines()->delete();
                foreach ([
                    ['statistik', 'Durasi', '3H', '2M', null],
                    ['statistik', 'Tempat dituju', '5', 'spot', null],
                    ['statistik', 'Jarak sekali jalan', '±105', 'km', null],
                    ['statistik', 'Target foto', '1.000', 'file', null],
                    ['statistik', 'Peluang Imah tidur di mobil', '95', '%', null],
                    ['statistik', 'Ikan bakar', '5', 'kg', null],
                    ['pengeluaran', 'Sewa 2 mobil + bensin', null, null, 2400000],
                    ['pengeluaran', 'Penginapan 2 malam', null, null, 2400000],
                    ['pengeluaran', 'Kapal ke Pulau Datu PP', null, null, 800000],
                    ['pengeluaran', 'Banana boat, tiket & parkir', null, null, 800000],
                    ['pengeluaran', 'Makan, ikan bakar & jajan', null, null, 3200000],
                    ['pengeluaran', 'Dana darurat', null, null, 500000],
                ] as $i => [$jenis, $item, $qty, $satuan, $harga]) {
                    $struk->lines()->create(['jenis' => $jenis, 'urutan' => $i % 6 + 1, 'item' => $item, 'qty' => $qty, 'satuan' => $satuan, 'harga' => $harga]);
                }
            }
        });
    }

    public function down(): void
    {
        // Data trip tidak dikembalikan otomatis; ubah lewat admin bila perlu.
    }
};
