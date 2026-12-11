<?php

namespace Tests\Feature;

use App\Livewire\Admin\Kelola;
use App\Livewire\Skd\Lobi;
use App\Livewire\Skd\Main;
use App\Livewire\Skd\Obrolan;
use App\Models\Member;
use App\Models\SkdJawaban;
use App\Models\SkdObrolan;
use App\Models\SkdPemain;
use App\Models\SkdRoom;
use App\Models\SkdSoal;
use App\Models\User;
use App\Support\Skd\ImporSoal;
use App\Support\Skd\Karakter;
use App\Support\Skd\Matematika;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class LatihanSkdTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function soal(string $subtes = 'TIU', int $n = 1, array $isi = []): void
    {
        for ($i = 0; $i < $n; $i++) {
            SkdSoal::create(array_merge([
                'subtes' => $subtes, 'kategori' => 'Numerik - Deret Angka',
                'pertanyaan' => "Soal $subtes nomor $i: 2, 4, 6, ...",
                'opsi_a' => '8', 'opsi_b' => '9', 'opsi_c' => '10', 'opsi_d' => '7', 'opsi_e' => '12',
                'kunci' => $subtes === 'TKP' ? null : 'A',
                'skor_tkp' => $subtes === 'TKP' ? 'A:3, B:1, C:5, D:4, E:2' : null,
                'pembahasan' => 'Tambah 2 tiap suku.', 'trik' => 'Lihat selisihnya.',
            ], $isi));
        }
    }

    private function room(array $atur = [], int $pemain = 2): array
    {
        $room = SkdRoom::buat($atur + ['subtes' => ['TIU'], 'jumlah' => 10, 'klasemen_tiap' => 5]);
        $orang = [];
        foreach (array_slice(['Hanif', 'Layali', 'Dita'], 0, $pemain) as $nama) {
            $orang[] = SkdPemain::create(['room_id' => $room->id, 'nama' => $nama, 'karakter' => $this->karakter($nama)]);
        }
        $room->update(['host_id' => $orang[0]->id]);

        return [$room->fresh(), $orang];
    }

    private function karakter(string $nama): string
    {
        return Karakter::kunci(Member::query()->where('name', $nama)->firstOrFail());
    }

    public function test_halaman_latihan_skd_dan_link_di_header(): void
    {
        $this->soal('TIU', 3);

        $this->get('/')->assertOk()->assertSee(route('skd'))->assertSee('Latihan SKD');
        $this->get('/skd')->assertOk()->assertSee('Bikin Room')->assertSee('Gabung Room')->assertSee('PASSING GRADE');
        $this->get('/skd/ZZZZ')->assertNotFound();
    }

    public function test_bikin_room_bareng_dan_latihan_sendiri(): void
    {
        $this->soal('TIU', 6);
        $hanif = Member::query()->where('name', 'Hanif')->first();

        Livewire::test(Lobi::class)
            ->set('karakter', 'anggota-' . $hanif->id)
            ->set('jumlah', 5)
            ->call('buat')
            ->assertHasNoErrors()
            ->assertRedirect();

        $room = SkdRoom::query()->latest('id')->first();
        $this->assertSame('lobi', $room->status);
        $this->assertSame('Hanif', $room->host->nama);
        $this->get('/skd/' . $room->kode)->assertOk()->assertSee('Mulai Sekarang');

        Livewire::test(Lobi::class)->set('karakter', $this->karakter('Dita'))->set('jumlah', 5)->call('buat', true);
        $solo = SkdRoom::query()->latest('id')->first();
        $this->assertSame('main', $solo->status);
        $this->assertCount(5, $solo->soal_ids);
    }

    public function test_lobi_menolak_isian_kosong_dan_kode_salah(): void
    {
        Livewire::test(Lobi::class)->set('subtes', [])->call('buat')->assertHasErrors(['karakter', 'subtes']);
        Livewire::test(Lobi::class)->set('kodeGabung', 'QQQQ')->call('gabung')->assertHasErrors('kodeGabung');
    }

    public function test_alur_room_lengkap_dengan_pembahasan_dan_live_score_tiap_5_soal(): void
    {
        $this->soal('TIU', 10);
        [$room, [$hanif, $layali]] = $this->room();
        $this->assertTrue($room->mulai());

        for ($n = 0; $n < 5; $n++) {
            $room->refresh();
            $kunci = $room->soalSekarang()->kunci;
            $this->assertNotNull($room->jawab($hanif, $kunci));
            $this->assertNull($room->jawab($hanif, 'B'), 'tidak bisa jawab dua kali');
            $this->assertSame('soal', $room->fresh()->fase, 'masih nunggu Layali');
            $room->jawab($layali, $n < 2 ? $kunci : 'E');
            $this->assertSame('bahas', $room->fresh()->fase, 'semua sudah jawab → pembahasan');
            $room->fresh()->lanjut();
        }

        $room->refresh();
        $this->assertSame('klasemen', $room->fase, 'live score muncul setelah soal ke-5');
        $klasemen = $room->klasemen();
        $this->assertSame(['Hanif', 'Layali'], $klasemen->pluck('pemain.nama')->all());
        $this->assertSame([25, 10], $klasemen->pluck('skor')->all());
        $this->assertSame(5, $hanif->fresh()->beruntun);

        $room->lanjut();
        $this->assertSame(['soal', 5], [$room->fresh()->fase, $room->fresh()->nomor]);
    }

    public function test_soal_terakhir_menuju_hasil_akhir(): void
    {
        $this->soal('TIU', 2);
        [$room, [$hanif]] = $this->room(['jumlah' => 2], 1);
        $room->mulai();

        $room->jawab($hanif, 'A');
        $room->fresh()->lanjut();
        $room->fresh()->jawab($hanif, 'C');
        $room->fresh()->lanjut();

        $room->refresh();
        $this->assertSame('selesai', $room->status);
        $this->assertSame(5, $hanif->fresh()->skor);
    }

    public function test_skor_tkp_mengikuti_bobot_tiap_opsi(): void
    {
        $this->soal('TKP', 1);
        [$room, [$hanif, $layali]] = $this->room(['subtes' => ['TKP'], 'jumlah' => 5]);
        $room->mulai();

        $this->assertSame(5, $room->jawab($hanif, 'C')->skor);
        $this->assertSame(4, $room->fresh()->jawab($layali, 'D')->skor);
        $this->assertSame('C', SkdSoal::first()->jawabanTerbaik());
    }

    public function test_waktu_habis_menutup_soal_dan_yang_belum_jawab_dapat_nol(): void
    {
        $this->soal('TIU', 3);
        [$room, [$hanif, $layali]] = $this->room(['waktu' => 30]);
        $room->mulai();
        $room->jawab($hanif, 'A');

        $this->travel(31)->seconds();
        $this->assertNull($room->fresh()->jawab($layali, 'A'), 'lewat batas waktu ditolak');
        $room->fresh()->periksa();

        $room->refresh();
        $this->assertSame('bahas', $room->fase);
        $kosong = SkdJawaban::query()->where('pemain_id', $layali->id)->first();
        $this->assertNull($kosong->pilihan);
        $this->assertSame(0, $kosong->skor);
    }

    public function test_hanya_host_yang_bisa_mulai_dan_lanjut(): void
    {
        $this->soal('TIU', 3);
        [$room, [$hanif, $layali]] = $this->room();

        session(["skd.pemain.{$room->id}" => $layali->id]);
        Livewire::test(Main::class, ['room' => $room])->call('mulai')->assertForbidden();

        session(["skd.pemain.{$room->id}" => $hanif->id]);
        Livewire::test(Main::class, ['room' => $room])
            ->call('mulai')
            ->assertSee('SOAL 1/3')
            ->call('jawab', $room->fresh()->soalSekarang()->kunci)
            ->assertSee('Jawabanmu dikunci')
            ->call('tutupSoal')
            ->assertSee('Cara Ngerjain')
            ->assertSee('Trik cepat')
            ->assertSee('Tambah 2 tiap suku.');
    }

    public function test_gabung_room_dengan_karakter_baru(): void
    {
        $this->soal('TIU', 3);
        [$room] = $this->room([], 1);

        Livewire::test(Main::class, ['room' => $room])
            ->assertSee('Masuk Room')
            ->call('masuk')
            ->assertHasErrors('karakter')
            ->set('karakter', $this->karakter('Yuli'))
            ->call('masuk')
            ->assertHasNoErrors()
            ->assertSee('Yang udah masuk (2)');

        $this->assertSame(array_keys(Karakter::semua()), Member::query()->orderBy('urutan')->get()->map(fn ($m) => Karakter::kunci($m))->all(), 'karakter = kita berdelapan saja');
        $this->assertCount(8, Karakter::semua());
    }

    public function test_putus_jaringan_bisa_masuk_lagi_pakai_karakter_yang_sama(): void
    {
        $this->soal('TIU', 3);
        [$room, [$hanif, $layali]] = $this->room();
        $room->mulai();
        $room->jawab($layali, $room->soalSekarang()->kunci);

        // HP Layali ganti / sesi hilang: pilih karakter Layali lagi → nyambung ke pemain yang sama
        Livewire::test(Main::class, ['room' => $room->fresh()])
            ->assertSee('lanjut')
            ->set('karakter', $this->karakter('Layali'))
            ->call('masuk')
            ->assertHasNoErrors()
            ->assertSee('Jawabanmu dikunci');

        $this->assertSame(2, $room->pemain()->count(), 'nggak bikin pemain baru');
        $this->assertSame($layali->id, session("skd.pemain.{$room->id}"));
        $this->assertSame(5, $layali->fresh()->skor);
    }

    public function test_karakter_yang_lagi_dipakai_nggak_bisa_dipilih_dua_kali(): void
    {
        $this->soal('TIU', 3);
        [$room, [$hanif, $layali]] = $this->room();
        $layali->update(['sesi' => 'hp-layali', 'terlihat_at' => now()]); // HP Layali masih nyambung

        Livewire::test(Main::class, ['room' => $room])
            ->assertSee('🔒 dipakai')
            ->set('karakter', $this->karakter('Layali'))
            ->call('masuk')
            ->assertHasErrors('karakter');
        $this->assertSame('hp-layali', $layali->fresh()->sesi, 'Layali tetap dipegang HP-nya sendiri');

        // HP Layali putus pun karakternya tetap terkunci (orang lain nggak bisa nyerobot)
        $this->travel(SkdPemain::BATAS_ONLINE + 1)->seconds();
        Livewire::test(Main::class, ['room' => $room])
            ->assertSee('🔒 dipakai')
            ->set('karakter', $this->karakter('Layali'))
            ->call('masuk')
            ->assertHasErrors('karakter');
        $this->assertSame('hp-layali', $layali->fresh()->sesi);

        // HP Layali sendiri (sesi sama) tetap bisa masuk lagi
        session(['skd.token' => 'hp-layali']);
        Livewire::test(Main::class, ['room' => $room])
            ->set('karakter', $this->karakter('Layali'))
            ->call('masuk')
            ->assertHasNoErrors();
        $this->assertSame($layali->id, session("skd.pemain.{$room->id}"));
        $this->assertSame(2, $room->pemain()->count());
    }

    public function test_host_bisa_melepas_karakter_yang_putus_supaya_bisa_dipakai_masuk_lagi(): void
    {
        $this->soal('TIU', 3);
        [$room, [$hanif, $layali]] = $this->room();
        $hanif->update(['sesi' => 'hp-hanif', 'terlihat_at' => now()]);
        $layali->update(['sesi' => 'hp-layali-lama', 'terlihat_at' => now()]);
        $room->mulai();

        // Layali masih online → belum bisa dilepas
        session(['skd.token' => 'hp-hanif', "skd.pemain.{$room->id}" => $hanif->id]);
        Livewire::test(Main::class, ['room' => $room->fresh()])->call('lepas', $layali->id);
        $this->assertFalse($layali->fresh()->keluar);

        // Layali putus lama → host lepas
        $this->travel(SkdPemain::BATAS_ONLINE + 1)->seconds();
        Livewire::test(Main::class, ['room' => $room->fresh()])
            ->assertSee('Lagi putus koneksi')
            ->call('lepas', $layali->id)
            ->assertDispatched('kabar-skd');
        $this->assertTrue($layali->fresh()->keluar);

        // Layali dari HP baru bisa masuk lagi sebagai pemain yang sama
        session()->forget("skd.pemain.{$room->id}");
        session(['skd.token' => 'hp-layali-baru']);
        Livewire::test(Main::class, ['room' => $room->fresh()])
            ->set('karakter', $this->karakter('Layali'))
            ->call('masuk')
            ->assertHasNoErrors();
        $this->assertSame($layali->id, session("skd.pemain.{$room->id}"));
        $this->assertFalse($layali->fresh()->keluar);
        $this->assertSame(2, $room->pemain()->count());
    }

    public function test_bukan_host_nggak_bisa_melepas_karakter(): void
    {
        $this->soal('TIU', 3);
        [$room, [$hanif, $layali]] = $this->room();
        session(["skd.pemain.{$room->id}" => $layali->id]);
        Livewire::test(Main::class, ['room' => $room])->call('lepas', $hanif->id)->assertForbidden();
    }

    public function test_pemain_telat_tetap_bisa_ikut_mulai_soal_yang_berjalan(): void
    {
        $this->soal('TIU', 5);
        [$room, [$hanif, $layali]] = $this->room(['jumlah' => 5, 'klasemen_tiap' => 0]);
        $room->mulai();
        foreach ([$hanif, $layali] as $p) {
            $room->jawab($p, $room->soalSekarang()->kunci);
        }
        $room->lanjut($room->tandaJeda()); // ke soal 2

        Livewire::test(Main::class, ['room' => $room->fresh()])
            ->assertSee('nyusul')
            ->set('karakter', $this->karakter('Dita'))
            ->call('masuk')
            ->assertHasNoErrors()
            ->assertDispatched('kabar-skd')
            ->assertSee('SOAL 2/5');

        $dita = $room->pemain()->where('nama', 'Dita')->firstOrFail();
        $this->assertSame(1, $dita->mulai_nomor);

        // Soal ditunggu sampai Dita juga jawab, lalu skornya ikut klasemen
        $room->refresh()->jawab($hanif, 'A');
        $room->refresh()->jawab($layali, 'A');
        $this->assertSame('soal', $room->fresh()->fase, 'masih nunggu Dita');
        $room->refresh()->jawab($dita, 'A');
        $this->assertSame('bahas', $room->fresh()->fase);
        $this->assertSame(5, $room->fresh()->klasemen()->firstWhere('pemain.id', $dita->id)['skor']);
    }

    public function test_kabar_muncul_waktu_pemain_lain_keluar_putus_dan_nyambung_lagi(): void
    {
        $this->soal('TIU', 3);
        [$room, [$hanif, $layali]] = $this->room();
        $layali->update(['sesi' => 'hp-layali', 'terlihat_at' => now()]);
        $room->mulai();
        session(["skd.pemain.{$room->id}" => $hanif->id]);

        $lw = Livewire::test(Main::class, ['room' => $room->fresh()]);
        $lw->call('segarkan')->assertNotDispatched('kabar-skd');

        $this->travel(SkdPemain::BATAS_ONLINE + 1)->seconds();
        $hanif->update(['terlihat_at' => now()]);
        $lw->call('segarkan')->assertDispatched('kabar-skd', fn ($e, $data) => str_contains($data['daftar'][0]['teks'], 'Layali putus'));

        $layali->update(['terlihat_at' => now()]);
        $lw->call('segarkan')->assertDispatched('kabar-skd', fn ($e, $data) => str_contains($data['daftar'][0]['teks'], 'Layali udah nyambung'));

        $room->fresh()->keluar($layali->fresh());
        $lw->call('segarkan')->assertDispatched('kabar-skd', fn ($e, $data) => str_contains($data['daftar'][0]['teks'], 'Layali keluar'));

        $layali->update(['sesi' => 'hp-layali', 'terlihat_at' => now()]);
        $room->fresh()->masukLagi($layali->fresh());
        $lw->call('segarkan')->assertDispatched('kabar-skd', fn ($e, $data) => str_contains($data['daftar'][0]['teks'], 'Layali masuk lagi'));
    }

    public function test_database_menolak_karakter_kembar_di_satu_room(): void
    {
        [$room] = $this->room([], 1);

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        SkdPemain::create(['room_id' => $room->id, 'nama' => 'Hanif lagi', 'karakter' => $this->karakter('Hanif')]);
    }

    public function test_tiap_jeda_semua_siap_langsung_lanjut_dan_host_bisa_lanjut_duluan(): void
    {
        $this->soal('TIU', 10);
        [$room, [$hanif, $layali, $dita]] = $this->room([], 3);
        $room->mulai();
        foreach ([$hanif, $layali, $dita] as $p) {
            $room->fresh()->jawab($p, 'A');
        }
        $this->assertSame('bahas', $room->fresh()->fase);

        $room->fresh()->siap($hanif);
        $room->fresh()->siap($layali);
        $this->assertSame([0, 'bahas'], [$room->fresh()->nomor, $room->fresh()->fase], 'Dita belum siap');
        $room->fresh()->siap($dita);
        $this->assertSame([1, 'soal'], [$room->fresh()->nomor, $room->fresh()->fase], 'semua siap → soal berikutnya');

        // Jeda berikutnya: siap yang lama nggak kebawa, dan host bisa lanjut duluan
        foreach ([$hanif, $layali, $dita] as $p) {
            $room->fresh()->jawab($p, 'A');
        }
        $this->assertSame(0, $room->fresh()->aktif()->where('siap_di', $room->fresh()->tandaJeda())->count());
        session(["skd.pemain.{$room->id}" => $layali->id]);
        Livewire::test(Main::class, ['room' => $room])->assertSee('Siap lanjut')->call('lanjut')->assertForbidden();

        session(["skd.pemain.{$room->id}" => $hanif->id]);
        Livewire::test(Main::class, ['room' => $room])
            ->assertSee('Lanjut duluan')
            ->call('lanjut', '1-bahas')
            ->call('lanjut', '1-bahas');   // klik dobel nggak loncat dua soal
        $this->assertSame([2, 'soal'], [$room->fresh()->nomor, $room->fresh()->fase]);
    }

    public function test_keluar_room_nggak_menghambat_yang_lain_dan_host_pindah(): void
    {
        $this->soal('TIU', 3);
        [$room, [$hanif, $layali, $dita]] = $this->room([], 3);
        $room->mulai();
        $room->jawab($layali, 'A');
        $room->fresh()->jawab($dita, 'A');

        session(["skd.pemain.{$room->id}" => $hanif->id]);
        Livewire::test(Main::class, ['room' => $room])->call('keluar')->assertRedirect(route('skd'));

        $room->refresh();
        $this->assertTrue($hanif->fresh()->keluar);
        $this->assertSame($layali->id, $room->host_id, 'mahkota pindah ke yang masih di room');
        $this->assertSame('bahas', $room->fase, 'yang keluar nggak ditunggu jawab');

        $room->siap($layali);
        $room->fresh()->siap($dita);
        $this->assertSame([1, 'soal'], [$room->fresh()->nomor, $room->fresh()->fase], 'yang keluar nggak ditunggu siap');

        // Hanif masuk lagi pakai karakternya sendiri
        Livewire::test(Main::class, ['room' => $room->fresh()])->set('karakter', $this->karakter('Hanif'))->call('masuk')->assertHasNoErrors();
        $this->assertFalse($hanif->fresh()->keluar);
    }

    public function test_keluar_waktu_lobi_membebaskan_karakter(): void
    {
        $this->soal('TIU', 3);
        [$room, [$hanif, $layali]] = $this->room();

        $room->keluar($layali);

        $this->assertNull($layali->fresh());
        $this->assertSame(1, $room->pemain()->count());
    }

    public function test_impor_excel_simpan_semua_baris_dan_merapikan_kolom_bergeser(): void
    {
        $judul = ['id_soal', 'kategori', 'pertanyaan', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'kunci_jawaban', 'bobot_benar', 'pembahasan', 'trik_cepat'];
        $tiu = ['TIU-1', 'Numerik', '1 + 1 = ...', '1', '2', '3', '4', '5', 'B', '5', 'Satu tambah satu.', 'Hitung jari.'];
        $kembar = $tiu;
        $kembar[0] = 'TIU-1B';
        $geser = ['TIU-2', 'Verbal - Silogisme', 'Semua A adalah B...', 'p', 'q', 'r', 's', 't', 'C', 'Pembahasan di kolom bobot', 'Trik di kolom pembahasan', ''];
        $tkp = ['TKP-1', 'Pelayanan', 'Ada warga datang...', 'a', 'b', 'c', 'd', 'e', 'C', 'A:2, B:3, C:5, D:1, E:4', 'Bantu warga.', 'Pilih yang solutif.'];
        $judulTkp = $judul;
        $judulTkp[8] = 'opsi_skor_5';
        $judulTkp[9] = 'pemetaan_skor';

        $file = $this->buatXlsx([
            'TIU' => [$judul, $tiu, $kembar, $geser, ['TIU-3', 'x', '', '', '', '', '', '', 'A', '5', '', '']],
            'TKP' => [$judulTkp, $tkp],
        ]);

        $hasil = ImporSoal::dariFile($file);

        $this->assertSame(['baru' => 4, 'diperbarui' => 0, 'dilewati' => 1, 'kembar' => 1, 'per_subtes' => ['TIU' => 3, 'TKP' => 1]], $hasil);
        $this->assertSame(4, SkdSoal::query()->count(), 'semua baris valid disimpan, termasuk yang kembar');
        $s = SkdSoal::query()->where('kode', 'TIU-2')->first();
        $this->assertSame('Pembahasan di kolom bobot', $s->pembahasan);
        $this->assertSame('Trik di kolom pembahasan', $s->trik);
        $this->assertSame(5, SkdSoal::query()->where('kode', 'TKP-1')->first()->skorUntuk('C'));

        // impor ulang memperbarui berdasarkan kode, tidak menggandakan
        $ulang = ImporSoal::dariFile($file);
        $this->assertSame([0, 4], [$ulang['baru'], $ulang['diperbarui']]);
        $this->assertSame(4, SkdSoal::query()->count());
    }

    public function test_impor_membetulkan_jarak_yang_terpotong(): void
    {
        $judul = ['id_soal', 'kategori', 'pertanyaan', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'kunci_jawaban', 'bobot_benar', 'pembahasan', 'trik_cepat'];
        $baris = ['TIU-9', 'Numerik - Soal Cerita',
            'Jarak kota A ke kota B adalah 202 km. Sebuah kendaraan berangkat pukul 07.00 dengan kecepatan rata-rata 45 km/jam. Kendaraan tersebut tiba di kota B pada pukul...',
            '11.30', '11.00', '12.00', '11.45', '12.30', 'A', '5',
            'Waktu tempuh = Jarak / Kecepatan = 202 / 45 = 4 jam 30 menit. Tiba pukul 07.00 + 4.30 = 11.30.', 'JKW'];

        ImporSoal::dariFile($this->buatXlsx(['TIU' => [$judul, $baris]]));

        $s = SkdSoal::query()->where('kode', 'TIU-9')->first();
        $this->assertStringContainsString('adalah 202,5 km', $s->pertanyaan);
        $this->assertStringContainsString('= 202,5 / 45 =', $s->pembahasan);
    }

    public function test_tulisan_matematika_dirapikan_untuk_tampilan(): void
    {
        $rapi = fn (string $t, bool $langkah = false) => str_replace('&nbsp;', ' ', (string) Matematika::rapi($t, $langkah));

        $this->assertSame(
            'Hasil dari <span class="pecahan"><span>48<sup>2</sup> − 38<sup>2</sup></span><span>2</span></span> adalah...',
            $rapi('Hasil dari (48^2 - 38^2) / 2 adalah...'),
        );
        $this->assertSame('a<sup>2</sup> − b<sup>2</sup> = (a + b)(a − b) = 86 × 10 = 860.', $rapi('a^2 - b^2 = (a+b)(a-b) = 86 x 10 = 860.'));
        $this->assertSame('P = <span class="pecahan"><span>75</span><span>100</span></span> × 160', $rapi('P = (75/100) x 160'));
        $this->assertSame('<span class="pecahan"><span>Jarak</span><span>Kecepatan</span></span> = 3 jam', $rapi('Jarak / Kecepatan = 3 jam 0 menit'));
        $this->assertSame("Total = 12 × 4.\nDibagi 2 = 24.", $rapi('Total = 12 x 4. Dibagi 2 = 24.', true));
        $this->assertSame('(suku × 2) ± konstanta', $rapi('(suku x 2) +/- konstanta'));

        // yang bukan rumus dibiarkan: kata berulang, pilihan kata, satuan, dan HTML tetap di-escape
        $this->assertSame('rata-rata 50 km/jam, (Bagi/Untuk) &lt;b&gt;', $rapi('rata-rata 50 km/jam, (Bagi/Untuk) <b>'));
    }

    public function test_satu_room_tidak_dapat_soal_kembar(): void
    {
        $this->soal('TIU', 1, ['kode' => 'TIU-A']);
        $this->soal('TIU', 1, ['kode' => 'TIU-B']);        // isinya sama persis dengan TIU-A
        $this->soal('TIU', 1, ['kode' => 'TIU-C', 'pertanyaan' => 'Soal lain']);

        [$room] = $this->room(['jumlah' => 10]);
        $ids = $room->pilihSoal();

        $this->assertCount(2, $ids);
        $this->assertCount(2, SkdSoal::query()->whereIn('id', $ids)->distinct()->pluck('sidik'));
    }

    public function test_satu_room_hanya_dapat_satu_varian_per_kasus(): void
    {
        $this->soal('TKP', 1, ['kode' => 'TKP-1', 'pertanyaan' => 'Pada hari sibuk, warga datang...', 'kelompok' => 'K1']);
        $this->soal('TKP', 1, ['kode' => 'TKP-2', 'pertanyaan' => 'Menjelang akhir tahun, warga datang...', 'kelompok' => 'K1']);
        $this->soal('TKP', 1, ['kode' => 'TKP-3', 'pertanyaan' => 'Kasus lain']);

        [$room] = $this->room(['jumlah' => 10, 'subtes' => ['TKP']]);
        $ids = $room->pilihSoal();

        $this->assertCount(2, $ids);
        $this->assertCount(1, SkdSoal::query()->whereIn('id', $ids)->where('kelompok', 'K1')->get());
    }

    public function test_impor_menyimpan_kelompok_varian(): void
    {
        $judul = ['id_soal', 'kategori', 'pertanyaan', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'opsi_skor_5', 'pemetaan_skor', 'pembahasan', 'trik_cepat', 'kelompok'];
        $baris = ['TKP-9', 'Pelayanan Publik', 'Warga datang terlambat...', 'a', 'b', 'c', 'd', 'e', 'C', 'A:3, B:1, C:5, D:4, E:2', 'x', 'y', 'TKP-PEL01'];
        ImporSoal::dariFile($this->buatXlsx(['TKP' => [$judul, $baris]]));

        $this->assertSame('TKP-PEL01', SkdSoal::query()->where('kode', 'TKP-9')->value('kelompok'));
    }

    public function test_bank_soal_bisa_dicari_dan_ditambah_dari_admin(): void
    {
        $this->soal('TIU', 2);
        $this->soal('TWK', 1, ['pertanyaan' => 'Pancasila sila keempat tentang...', 'kategori' => 'Pilar Negara']);
        $this->actingAs(User::factory()->create());

        $this->get('/admin/skd-soal')->assertOk()->assertSee('Bank Soal SKD');

        Livewire::test(Kelola::class, ['resource' => 'skd-soal'])
            ->set('cari', 'Pancasila')
            ->assertSee('Pilar Negara')
            ->assertDontSee('Numerik - Deret Angka')
            ->set('cari', '')
            ->call('tambah')
            ->set('data.subtes', 'TKP')
            ->set('data.kategori', 'Jejaring Kerja')
            ->set('data.pertanyaan', 'Rekan kerja minta bantuan...')
            ->set('data.opsi_a', 'a')->set('data.opsi_b', 'b')->set('data.opsi_c', 'c')->set('data.opsi_d', 'd')->set('data.opsi_e', 'e')
            ->set('data.skor_tkp', 'A:1, B:2, C:3, D:4, E:5')
            ->call('simpan')
            ->assertHasNoErrors();

        $baru = SkdSoal::query()->where('kategori', 'Jejaring Kerja')->first();
        $this->assertSame('E', $baru->jawabanTerbaik());
        $this->assertNull($baru->kunci);
        $this->assertSame(40, strlen($baru->sidik));
    }

    public function test_form_admin_soal_punya_pratinjau_tampilan_soal(): void
    {
        $this->soal('TIU', 1);
        $this->actingAs(User::factory()->create());
        $soal = SkdSoal::query()->firstOrFail();

        Livewire::test(Kelola::class, ['resource' => 'skd-soal'])
            ->call('ubah', $soal->id)
            ->assertSet('asli.pertanyaan', $soal->pertanyaan)
            ->assertSee('BEGINI TAMPILANNYA DI SITUS')
            ->assertDontSee('PRATINJAU PERUBAHAN')
            ->set('data.pertanyaan', 'Soal yang sudah dibetulkan')
            ->assertSet('asli.pertanyaan', $soal->pertanyaan, 'nilai lama tetap buat menghitung kolom yang diubah')
            ->call('batal')
            ->assertSet('asli', []);
    }

    /** Bikin .xlsx minimal (inline string) untuk diuji importer. */
    public function test_chat_di_room(): void
    {
        [$room, [$hanif, $layali]] = $this->room();
        session(["skd.pemain.{$room->id}" => $hanif->id]);

        $c = Livewire::test(Obrolan::class, ['roomId' => $room->id]);
        $this->assertSame('Halo <b>geng</b>', $c->call('kirim', "  Halo   <b>geng</b> ")->effects['returns'][0]['isi']);
        $c->call('kirim', '   '); // kosong diabaikan
        $this->assertSame(1, SkdObrolan::query()->count());

        // Pemain lain menerima pesan baru setelah id terakhir yang dia punya
        session(["skd.pemain.{$room->id}" => $layali->id]);
        $lain = Livewire::test(Obrolan::class, ['roomId' => $room->id]);
        $semua = $lain->call('ambil', 0)->effects['returns'][0];
        $this->assertCount(1, $semua);
        $this->assertSame('Hanif', $semua[0]['nama']);
        $this->assertSame([], $lain->call('ambil', $semua[0]['id'])->effects['returns'][0]);

        // Yang belum masuk room tidak bisa ngirim; room lain tidak ikut kebaca
        session()->forget("skd.pemain.{$room->id}");
        Livewire::test(Obrolan::class, ['roomId' => $room->id])->call('kirim', 'numpang');
        [$roomLain] = $this->room();
        $this->assertSame([], Livewire::test(Obrolan::class, ['roomId' => $roomLain->id])->call('ambil', 0)->effects['returns'][0]);
        $this->assertSame(1, SkdObrolan::query()->count());

        // Anti-spam: maks. 6 pesan per 10 detik
        session(["skd.pemain.{$room->id}" => $layali->id]);
        $spam = Livewire::test(Obrolan::class, ['roomId' => $room->id]);
        foreach (range(1, 8) as $n) {
            $spam->call('kirim', "pesan $n");
        }
        $this->assertSame(7, SkdObrolan::query()->count());
    }

    public function test_kode_gambar_soal_figural_jadi_svg(): void
    {
        $html = (string) Matematika::rapi("Perhatikan matriks berikut.
[[matriks:seg1o;seg2o;seg3o|kot1i;kot2i;kot3i|pan1o@90;pan2o@90;?]]
Jawabannya...");
        $this->assertStringContainsString('<svg class="gambar-soal"', $html);
        $this->assertSame(9, substr_count($html, 'width="60" height="60"'), 'satu kotak per sel matriks 3x3');
        $this->assertStringContainsString('rotate(90', $html);
        $this->assertStringNotContainsString('[[', $html);

        $opsi = (string) Matematika::rapi('[[bentuk:bin3i]]');
        $this->assertStringContainsString('<svg class="gambar-opsi"', $opsi);
        $this->assertSame(3, substr_count($opsi, '<polygon'));

        // Kode yang tidak dikenal tidak diubah, dan teks tetap di-escape
        $this->assertSame('[[gambar:x]] &lt;b&gt;', (string) Matematika::rapi('[[gambar:x]] <b>'));
    }

    public function test_soal_toefl_empat_opsi_dengan_bacaan_dan_garis_bawah(): void
    {
        SkdSoal::create([
            'subtes' => 'TOEFL', 'kategori' => 'Reading',
            'pertanyaan' => "Beavers generally live in family clusters.\n---\nThe word __clusters__ is closest in meaning to",
            'opsi_a' => 'groups', 'opsi_b' => 'rivers', 'opsi_c' => 'trees', 'opsi_d' => 'houses', 'opsi_e' => null,
            'kunci' => 'A',
        ]);
        $soal = SkdSoal::query()->firstOrFail();
        $this->assertSame('', $soal->opsi_e, 'opsi kosong disimpan sebagai string kosong');
        $this->assertSame(['A', 'B', 'C', 'D'], array_keys($soal->opsi()));
        $this->assertEqualsCanonicalizing(['A', 'B', 'C', 'D'], $soal->urutanOpsi('ABCD'), 'opsi E yang kosong tidak ikut diacak');

        [$bacaan, $tanya] = Matematika::pisahBacaan($soal->pertanyaan);
        $this->assertSame('Beavers generally live in family clusters.', $bacaan);
        $this->assertSame('The word <u>clusters</u> is closest in meaning to', (string) Matematika::rapi($tanya));
        $this->assertSame('Isi ____ di sini', (string) Matematika::rapi('Isi ____ di sini'), 'titik isian tidak jadi garis bawah');

        [$room, [$hanif]] = $this->room(['subtes' => ['TOEFL'], 'jumlah' => 5], 1);
        session(["skd.pemain.{$room->id}" => $hanif->id]);
        Livewire::test(Main::class, ['room' => $room])
            ->call('mulai')
            ->assertSee('READING PASSAGE')
            ->assertDontSee('Play audio')
            ->assertSeeHtml('<u>clusters</u>')
            ->assertSee('houses')
            ->assertDontSeeHtml('data-opsi="4"')
            ->call('jawab', 'A')
            ->call('lanjut')
            ->assertSee('Perkiraan skor TOEFL ITP ≈ 677');

        // Lobi: TOEFL ikut jadi pilihan, tapi tidak masuk struk passing grade SKD (total tetap 311)
        $this->get('/skd')->assertOk()->assertSee('TOEFL ITP')->assertSee('311');
    }

    public function test_impor_sheet_toefl_boleh_empat_opsi(): void
    {
        $judul = ['id_soal', 'kategori', 'pertanyaan', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'kunci_jawaban', 'bobot_benar', 'pembahasan', 'trik_cepat'];
        $toefl = [
            ['TFL-1', 'Structure', 'Bears cannot see well ____ small eyes.', 'because of bears', 'because having', 'because they have', 'bears have', '', 'C', '5', '', ''],
            ['TFL-2', 'Structure', 'Kunci menunjuk opsi kosong', 'a', 'b', 'c', 'd', '', 'E', '5', '', ''],
            ['TFL-3', 'Structure', 'Cuma dua opsi', 'a', 'b', '', '', '', 'A', '5', '', ''],
        ];
        $tiu = [['TIU-1', 'Verbal', 'TIU tetap wajib lima opsi', 'a', 'b', 'c', 'd', '', 'A', '5', '', '']];

        $hasil = ImporSoal::dariFile($this->buatXlsx(['TOEFL' => [$judul, ...$toefl], 'TIU' => [$judul, ...$tiu]]));

        $this->assertSame(['TOEFL' => 1], $hasil['per_subtes']);
        $this->assertSame(3, $hasil['dilewati']);
        $this->assertSame(['A', 'B', 'C', 'D'], array_keys(SkdSoal::query()->where('kode', 'TFL-1')->firstOrFail()->opsi()));
    }

    private function buatXlsx(array $sheets): string
    {
        $path = tempnam(sys_get_temp_dir(), 'skd') . '.xlsx';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $daftar = '';
        $rels = '';
        $i = 0;
        foreach ($sheets as $nama => $baris) {
            $i++;
            $daftar .= "<sheet name=\"$nama\" sheetId=\"$i\" r:id=\"rId$i\"/>";
            $rels .= "<Relationship Id=\"rId$i\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet$i.xml\"/>";
            $xml = '';
            foreach ($baris as $r => $kolom) {
                $xml .= '<row r="' . ($r + 1) . '">';
                foreach ($kolom as $c => $nilai) {
                    if ($nilai === '') {
                        continue;
                    }
                    $ref = chr(65 + $c) . ($r + 1);
                    $xml .= "<c r=\"$ref\" t=\"inlineStr\"><is><t>" . htmlspecialchars((string) $nilai, ENT_XML1) . '</t></is></c>';
                }
                $xml .= '</row>';
            }
            $zip->addFromString("xl/worksheets/sheet$i.xml", '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>' . $xml . '</sheetData></worksheet>');
        }
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>' . $daftar . '</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $rels . '</Relationships>');
        $zip->close();

        return $path;
    }

    public function test_toefl_tidak_bisa_digabung_dengan_twk_tiu_tkp(): void
    {
        $lobi = Livewire::test(Lobi::class)->set('subtes', ['TWK', 'TIU']);
        $lobi->call('pilihSubtes', 'TOEFL')->assertSet('subtes', ['TOEFL']);
        $lobi->call('pilihSubtes', 'TKP')->assertSet('subtes', ['TKP']);
        $lobi->call('pilihSubtes', 'TIU')->assertSet('subtes', ['TIU', 'TKP']);

        // Kalau dipaksa lewat request tetap ditolak
        $this->soal('TIU', 3);
        $this->soal('TOEFL', 3);
        Livewire::test(Lobi::class)->set('karakter', $this->karakter('Hanif'))
            ->set('subtes', ['TIU', 'TOEFL'])->set('jumlah', 5)->call('buat')->assertHasErrors('subtes');
    }

    public function test_try_out_toefl_mengikuti_susunan_resmi_dan_bacaan_utuh(): void
    {
        foreach (['Structure' => 20, 'Written Expression' => 30] as $kategori => $n) {
            for ($i = 0; $i < $n; $i++) {
                $this->soal('TOEFL', 1, ['kategori' => $kategori, 'pertanyaan' => "$kategori soal $i ____ here."]);
            }
        }
        // Listening: 40 percakapan pendek + 4 talk panjang x 5 pertanyaan
        for ($i = 0; $i < 40; $i++) {
            $this->soal('TOEFL', 1, ['kategori' => 'Listening', 'pertanyaan' => 'Listen and choose the best answer.',
                'naskah' => "W: Short talk $i.\nM: Sure.\nN: What does the man mean?"]);
        }
        for ($t = 0; $t < 4; $t++) {
            for ($i = 0; $i < 5; $i++) {
                $this->soal('TOEFL', 1, ['kategori' => 'Listening', 'pertanyaan' => 'Listen and choose the best answer.',
                    'naskah' => "N: Listen to a talk about topic $t.\nW: Long lecture $t.\nN: Question $i about the talk?"]);
            }
        }
        // 8 bacaan x 10 pertanyaan
        for ($b = 0; $b < 8; $b++) {
            for ($i = 0; $i < 10; $i++) {
                $this->soal('TOEFL', 1, ['kategori' => 'Reading', 'pertanyaan' => "Passage $b text.\n---\nQuestion $b-$i?"]);
            }
        }

        // Pilihan try out hanya ada untuk TOEFL; pindah subtes mengembalikan jumlah biasa
        $lobi = Livewire::test(Lobi::class)->set('karakter', $this->karakter('Hanif'));
        $lobi->call('pilihSubtes', 'TOEFL')->call('pilihSubtes', 'TIU')->assertSet('subtes', ['TIU'])
            ->assertDontSee('Try Out (140)');
        $lobi->call('pilihSubtes', 'TOEFL')->assertSee('Try Out (140)')
            ->set('jumlah', SkdRoom::JUMLAH_TRYOUT)->set('kategori', 'Reading')
            ->call('buat', true)->assertHasNoErrors();

        $room = SkdRoom::query()->latest('id')->first();
        $this->assertTrue($room->tryout());
        $this->assertNull($room->atur('kategori'));
        $soal = SkdSoal::query()->findMany($room->soal_ids)->keyBy('id');
        $urut = collect($room->soal_ids)->map(fn ($id) => $soal[$id]);
        $this->assertCount(140, $urut);
        $this->assertSame(['Listening' => 50, 'Structure' => 15, 'Written Expression' => 25, 'Reading' => 50], $urut->countBy('kategori')->all());
        $this->assertSame(['Listening', 'Structure', 'Written Expression', 'Reading'], $urut->pluck('kategori')->unique()->values()->all());

        // Listening: 30 percakapan pendek dulu, lalu 4 talk panjang utuh (5 pertanyaan berurutan)
        $listening = $urut->where('kategori', 'Listening')->values();
        $this->assertTrue($listening->take(30)->every(fn ($s) => str_starts_with($s->naskah, 'W: Short')));
        foreach (array_chunk($listening->slice(30)->all(), 5) as $blok) {
            $this->assertCount(1, array_unique(array_map(fn ($s) => $s->kunciPercakapan(), $blok)));
            $this->assertSame(collect($blok)->pluck('id')->sort()->values()->all(), collect($blok)->pluck('id')->all());
        }

        // Reading: 5 bacaan utuh, pertanyaannya berurutan
        $reading = $urut->where('kategori', 'Reading')->values();
        $bacaan = $reading->map(fn ($s) => strtok($s->pertanyaan, '.'))->all();
        $this->assertCount(5, array_unique($bacaan));
        foreach (array_chunk($reading->all(), 10) as $blok) {
            $this->assertCount(1, array_unique(array_map(fn ($s) => strtok($s->pertanyaan, '.'), $blok)));
            $this->assertSame(collect($blok)->pluck('id')->sort()->values()->all(), collect($blok)->pluck('id')->all());
        }

        // Lobi biasa tetap menolak jumlah 90 untuk subtes selain TOEFL
        $this->soal('TIU', 3);
        Livewire::test(Lobi::class)->set('karakter', $this->karakter('Dita'))
            ->set('subtes', ['TIU'])->set('jumlah', SkdRoom::JUMLAH_TRYOUT)->call('buat')->assertHasErrors('jumlah');
    }

    public function test_soal_listening_pakai_suara_dan_naskah_baru_terlihat_setelah_ditutup(): void
    {
        $this->soal('TOEFL', 1, [
            'kategori' => 'Listening', 'pertanyaan' => 'Listen to the conversation and choose the best answer.',
            'naskah' => "W: Could you lend me your notes from Tuesday?\nM: I wasn't there either.\nN: What does the man mean?",
            'opsi_a' => 'He also missed the class.', 'opsi_b' => 'He will lend her his notes.', 'opsi_c' => 'He lost his notes.', 'opsi_d' => 'He was late on Tuesday.',
            'opsi_e' => null, 'pembahasan' => null, 'trik' => null,
        ]);
        $soal = SkdSoal::query()->firstOrFail();
        $this->assertSame([['W', 'Could you lend me your notes from Tuesday?'], ['M', "I wasn't there either."], ['N', 'What does the man mean?']],
            SkdSoal::barisNaskah($soal->naskah));

        [$room, [$hanif]] = $this->room(['subtes' => ['TOEFL'], 'jumlah' => 5], 1);
        session(["skd.pemain.{$room->id}" => $hanif->id]);
        Livewire::test(Main::class, ['room' => $room])
            ->call('mulai')
            ->assertSee('Play audio')
            ->assertSee('LISTENING')
            ->assertDontSee('Transcript')
            ->call('jawab', 'A')
            ->assertSee('Transcript')
            ->assertSee('Woman:')
            ->assertDontSee('Belum ada pembahasan', 'soal TOEFL tanpa pembahasan tidak diberi teks berbahasa Indonesia')
            ->assertDontSee('Baca pelan-pelan');
    }

    public function test_simulasi_cat_aturannya_terkunci_dan_susunannya_seperti_skd_asli(): void
    {
        $this->soal('TWK', 32);
        $this->soal('TIU', 37);
        $this->soal('TKP', 47);

        // Pengaturan lain diabaikan walau dikirim, semuanya ikut aturan CAT
        Livewire::test(Lobi::class)->set('karakter', $this->karakter('Hanif'))
            ->set('simulasi', true)->set('subtes', ['TIU'])->set('jumlah', 5)->set('waktu', 30)->set('pembahasan', true)
            ->call('buat')->assertHasNoErrors();

        $room = SkdRoom::query()->latest('id')->first();
        $this->assertTrue($room->simulasi());
        $this->assertSame(['TWK', 'TIU', 'TKP'], $room->atur('subtes'));
        $this->assertFalse($room->atur('pembahasan'));
        $this->assertSame(0, $room->atur('klasemen_tiap'));
        $this->get('/skd/' . $room->kode)->assertSee('Simulasi CAT CPNS')->assertSee('100 menit total');
        $room->mulai();
        $room->refresh();
        $this->assertCount(110, $room->soal_ids);

        $urutan = SkdSoal::query()->whereIn('id', $room->soal_ids)->pluck('subtes', 'id');
        $subtes = array_map(fn ($id) => $urutan[$id], $room->soal_ids);
        $this->assertSame(
            [...array_fill(0, 30, 'TWK'), ...array_fill(0, 35, 'TIU'), ...array_fill(0, 45, 'TKP')],
            $subtes,
        );
        $this->assertEqualsWithDelta(100 * 60, now()->diffInSeconds($room->batasWaktu()), 2, 'waktunya 100 menit total');
    }

    public function test_simulasi_langsung_lanjut_tanpa_pembahasan_dan_waktu_habis_mengakhiri_tes(): void
    {
        $this->soal('TWK', 30);
        $this->soal('TIU', 35);
        $this->soal('TKP', 45);
        [$room, [$hanif]] = $this->room(['simulasi' => true, 'jumlah' => SkdRoom::JUMLAH_SIMULASI, 'klasemen_tiap' => 0, 'pembahasan' => false], 1);
        $room->mulai();

        // Klik opsi cuma menandai; jawaban terkirim setelah konfirmasi "Yakin"
        session(["skd.pemain.{$room->id}" => $hanif->id]);
        $this->get('/skd/' . $room->kode)->assertSee('Yakin, kunci')->assertSee('Enter buat ngunci')
            ->assertDontSee('wire:click="jawab(', false);
        [$biasa, [$dita]] = $this->room([], 1);
        $biasa->mulai();
        session(["skd.pemain.{$biasa->id}" => $dita->id]);
        $this->get('/skd/' . $biasa->kode)->assertDontSee('Yakin, kunci')->assertSee('wire:click="jawab(', false);

        $room->fresh()->jawab($hanif, 'A');
        $room->refresh();
        $this->assertSame('soal', $room->fase, 'tanpa jeda pembahasan');
        $this->assertSame(1, $room->nomor);

        $this->travel(60)->minutes();
        $room->fresh()->jawab($hanif, 'A');
        $this->assertSame(2, $room->fresh()->nomor, 'batas waktunya total, bukan per soal');

        $this->travel(41)->minutes();
        $this->assertNull($room->fresh()->jawab($hanif, 'A'), 'lewat 100 menit ditolak');
        $room->fresh()->periksa();
        $room->refresh();
        $this->assertSame('selesai', $room->status);

        session(["skd.pemain.{$room->id}" => $hanif->id]);
        $this->get('/skd/' . $room->kode)
            ->assertSee('BELUM LULUS PASSING GRADE')
            ->assertSee('2 dari 110 soal dikerjakan')
            ->assertSee('/ 550 poin', false);
    }
}
