<?php

namespace Tests\Feature;

use App\Admin\Resources;
use App\Livewire\Admin\Kelola;
use App\Livewire\Admin\StrukEditor;
use App\Models\Member;
use App\Models\Photo;
use App\Models\Receipt;
use App\Models\Setoran;
use App\Models\Setting;
use App\Models\Trip;
use App\Models\User;
use App\Support\LinkMaps;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function admin(): User
    {
        return User::factory()->create(['username' => 'geng', 'password' => 'rahasia-banget']);
    }

    public function test_perintah_kita_admin_bikin_akun_tanpa_env(): void
    {
        $this->artisan('kita:admin', ['--username' => 'admin'])
            ->expectsQuestion('Password baru (min. 8 karakter)', 'rahasia-geng')
            ->assertSuccessful();

        $this->post('/admin/login', ['username' => 'admin', 'password' => 'rahasia-geng'])->assertRedirect('/admin');
        $this->assertAuthenticated();

        // email lengkap juga bisa
        $this->post('/admin/logout');
        $this->post('/admin/login', ['username' => 'admin@kita-kita.test', 'password' => 'rahasia-geng'])->assertRedirect('/admin');
        $this->assertAuthenticated();
    }

    public function test_setiap_menu_punya_pratinjau_tampilan_di_situs(): void
    {
        $this->actingAs($this->admin());

        foreach (array_keys(Resources::all()) as $kunci) {
            $def = Resources::find($kunci);
            if ($def['komponen'] || $def['field'] === []) {
                continue; // editor struk punya pratinjau sendiri; skor kuis tidak bisa diubah
            }
            $this->assertTrue(view()->exists("livewire.admin.pratinjau.$kunci"), "pratinjau untuk menu $kunci belum ada");

            $model = ($def['query'])()->first();
            $uji = Livewire::test(Kelola::class, ['resource' => $kunci]);
            if ($def['bisa_tambah']) {
                $uji->call('tambah')->assertSee('BEGINI TAMPILANNYA DI SITUS')->assertDontSee('PRATINJAU PERUBAHAN');
            }
            if ($model && $def['bisa_ubah']) {
                $uji->call('ubah', $model->getKey())->assertSee('BEGINI TAMPILANNYA DI SITUS');
            }
        }
    }

    public function test_itinerary_di_admin_dikelompokkan_per_hari_tanpa_struk(): void
    {
        $this->actingAs($this->admin());
        $trip = \App\Models\Trip::query()->where('is_next', true)->first();
        $berangkat = $trip->berangkat_at->toDateString();

        Livewire::test(Kelola::class, ['resource' => 'itinerary'])
            ->assertSeeInOrder(['Hari 1 •', 'Hari 2 •'])
            ->assertSee(\Carbon\Carbon::parse($berangkat)->locale('id')->translatedFormat('l, j F Y'))
            ->call('tambah')
            ->assertSee('BEGINI TAMPILANNYA DI SITUS')
            ->assertDontSee('PRATINJAU PERUBAHAN');
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/setoran')->assertRedirect('/admin/login');
    }

    public function test_login_salah_ditolak_dan_benar_masuk(): void
    {
        $this->admin();

        $this->post('/admin/login', ['username' => 'geng', 'password' => 'salah'])->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->post('/admin/login', ['username' => 'geng', 'password' => 'rahasia-banget'])->assertRedirect('/admin');
        $this->assertAuthenticated();
    }

    public function test_semua_halaman_admin_bisa_dibuka(): void
    {
        $this->actingAs($this->admin());

        foreach (array_keys(Resources::all()) as $key) {
            $this->get("/admin/$key")->assertOk();
        }
        $this->get('/admin/ngawur')->assertNotFound();
    }

    public function test_komponen_kelola_menolak_tamu(): void
    {
        Livewire::test(Kelola::class, ['resource' => 'setoran'])->assertForbidden();
    }

    public function test_admin_bisa_catat_ubah_hapus_setoran(): void
    {
        $this->actingAs($this->admin());
        $dimas = Member::query()->where('name', 'Imah')->first();
        $trip = Trip::next();

        $kelola = Livewire::test(Kelola::class, ['resource' => 'setoran'])
            ->call('tambah')
            ->set('data.member_id', (string) $dimas->id)
            ->set('data.jumlah', '750000')
            ->set('data.catatan', 'akhirnya setor')
            ->call('simpan')
            ->assertHasNoErrors();

        $setoran = Setoran::query()->where('member_id', $dimas->id)->first();
        $this->assertSame(750000, $setoran->jumlah);
        $this->assertSame($trip->id, $setoran->trip_id);
        $this->assertSame(4845000 + 750000, $trip->receipt->kasTerkumpul());

        $kelola->call('ubah', $setoran->id)->set('data.jumlah', '800000')->call('simpan')->assertHasNoErrors();
        $this->assertSame(800000, $setoran->fresh()->jumlah);

        $kelola->call('hapus', $setoran->id);
        $this->assertModelMissing($setoran);
    }

    public function test_validasi_form_admin(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(Kelola::class, ['resource' => 'setoran'])
            ->call('tambah')
            ->set('data.jumlah', '')
            ->call('simpan')
            ->assertHasErrors('data.jumlah');
    }

    public function test_tidak_bisa_hapus_anggota_atau_tambah_skor_kuis(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(Kelola::class, ['resource' => 'anggota'])->call('hapus', Member::query()->first()->id)->assertForbidden();
        Livewire::test(Kelola::class, ['resource' => 'skor-kuis'])->call('tambah')->assertForbidden();
    }

    public function test_menandai_trip_berikutnya_hanya_satu(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(Kelola::class, ['resource' => 'trip'])
            ->call('tambah')
            ->set('data.judul', 'Trip Jilid 3')
            ->set('data.asal', 'Jakarta')->set('data.kode_asal', 'JKT')
            ->set('data.tujuan', 'Labuan Bajo')->set('data.kode_tujuan', 'LBJ')
            ->set('data.berangkat_at', '2027-09-01T05:00')
            ->set('data.hitung_dari', '2027-03-25T00:00')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame(1, Trip::query()->where('is_next', true)->count());
        $this->assertSame('Trip Jilid 3', Trip::next()->judul);
    }

    public function test_struk_trip_landing_bisa_diatur_dari_admin(): void
    {
        $this->actingAs($this->admin());
        $struk = Receipt::query()->selesai()->latest('id')->first();

        $editor = Livewire::test(StrukEditor::class, ['mode' => 'trip'])
            ->assertSet('receiptId', $struk->id)
            ->set('kepala.pesan', 'Sampai jumpa di jilid berikutnya!')
            ->set('baru.pengeluaran.item', 'Es kelapa')
            ->set('baru.pengeluaran.harga', '50000')
            ->call('tambah', 'pengeluaran')
            ->assertHasNoErrors()
            ->assertSee('Es kelapa')                      // langsung muncul di pratinjau
            ->call('tambahCoretan')
            ->set('coretan.0.sisi', 'kanan')
            ->set('coretan.0.teks', 'mahal tapi worth it');

        $es = $struk->lines()->where('item', 'Es kelapa')->first();
        $this->assertSame(50000, $es->harga);
        $this->assertSame('kanan', $struk->fresh()->anotasi[0]['sisi']);

        // Ubah baris yang sudah ada & tersimpan otomatis
        $editor->set("baris.{$es->id}.harga", '65000')->assertHasNoErrors();
        $this->assertSame(65000, $es->fresh()->harga);

        $this->get('/')->assertSee('Sampai jumpa di jilid berikutnya!')->assertSee('Es kelapa')->assertSee('mahal tapi worth it');
    }

    public function test_editor_struk_menolak_isian_salah_dan_bisa_geser_hapus(): void
    {
        $this->actingAs($this->admin());
        $struk = Receipt::query()->selesai()->latest('id')->first();
        [$a, $b] = $struk->pengeluaran->take(2)->all();

        $editor = Livewire::test(StrukEditor::class, ['mode' => 'trip'])
            ->call('tambah', 'pengeluaran')
            ->assertHasErrors(['baru.pengeluaran.item', 'baru.pengeluaran.harga'])
            ->set('kepala.jumlah_orang', '0')
            ->assertHasErrors('kepala.jumlah_orang');
        $this->assertNotSame(0, $struk->fresh()->jumlah_orang);

        $editor->call('geser', $b->id, -1);
        $this->assertSame($b->id, $struk->fresh()->pengeluaran->first()->id);

        $editor->call('hapus', $a->id);
        $this->assertModelMissing($a);
    }

    public function test_editor_struk_estimasi_dan_struk_baru(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(StrukEditor::class, ['mode' => 'estimasi'])
            ->assertSet('receiptId', Trip::next()->receipt->id)
            ->assertSee('Setoran Kas')
            ->assertDontSee('Kas terkumpul (Rp)');      // kas estimasi dihitung dari setoran

        $jumlah = Receipt::query()->selesai()->count();
        Livewire::test(StrukEditor::class, ['mode' => 'trip'])->call('buatBaru');
        $this->assertSame($jumlah + 1, Receipt::query()->selesai()->count());

        $this->get('/admin/struk-trip')->assertOk()->assertSee('PRATINJAU');
        $this->get('/admin/struk-estimasi')->assertOk();
    }

    public function test_editor_struk_menolak_tamu(): void
    {
        Livewire::test(StrukEditor::class, ['mode' => 'trip'])->assertForbidden();
    }

    public function test_teks_situs_dari_admin_tampil_di_landing(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(Kelola::class, ['resource' => 'pengaturan'])
            ->call('ubah', 'hero_stat3_label')
            ->set('data.value', 'Kali Salah Belok')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame('Kali Salah Belok', Setting::get('hero_stat3_label'));
        $this->get('/')->assertSee('Kali Salah Belok')->assertSee(Setting::get('struk_intro'));
    }

    public function test_tambah_foto_galeri_dengan_upload_dari_admin(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        Livewire::test(Kelola::class, ['resource' => 'foto'])
            ->call('tambah')
            ->set('unggah.image', UploadedFile::fake()->image('pantai.jpg', 800, 600))
            ->set('data.title', 'Pantai dari admin')
            ->set('data.tab', array_key_first(Photo::TABS))
            ->set('data.handnote', 'cakep')
            ->set('data.credit', 'Hanif')
            ->call('simpan')
            ->assertHasNoErrors();

        $foto = Photo::query()->where('title', 'Pantai dari admin')->first();
        $this->assertTrue($foto->isUpload());
        $this->assertStringEndsWith('.webp', $foto->image);
        Storage::disk('public')->assertExists($foto->image);
    }

    public function test_upload_foto_anggota_dari_admin(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $raka = Member::query()->where('name', 'Layali')->first();

        Livewire::test(Kelola::class, ['resource' => 'anggota'])
            ->call('ubah', $raka->id)
            ->set('unggah.avatar', UploadedFile::fake()->image('raka.png', 400, 400))
            ->call('simpan')
            ->assertHasNoErrors();

        $avatar = $raka->fresh()->avatar;
        $this->assertStringStartsWith('storage/anggota/', $avatar);
        $this->assertStringEndsWith('.webp', $avatar);
        Storage::disk('public')->assertExists(substr($avatar, strlen('storage/')));
    }

    public function test_upload_menolak_bukan_gambar(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        Livewire::test(Kelola::class, ['resource' => 'foto'])
            ->call('tambah')
            ->set('unggah.image', UploadedFile::fake()->create('virus.pdf', 100, 'application/pdf'))
            ->call('simpan')
            ->assertHasErrors('unggah.image');
    }

    public function test_link_google_maps_dibaca_jadi_koordinat(): void
    {
        $tempat = 'https://www.google.com/maps/place/Pantai+Batakan/@-3.9790000,114.6500000,15z/data=!4m6!3m5!1s0x0:0x0!8m2!3d-3.9812345!4d114.6634567';
        Http::fake([
            'maps.app.goo.gl/*' => Http::response('', 302, ['Location' => $tempat]),
            '*' => Http::response('jangan dibuka', 200),
        ]);

        $this->assertSame(['lat' => -3.9812345, 'lng' => 114.6634567, 'nama' => 'Pantai Batakan'], LinkMaps::baca('Lihat ya https://maps.app.goo.gl/AbC123xyz'));
        $this->assertSame(['lat' => -3.3166, 'lng' => 114.5901, 'nama' => null], LinkMaps::baca('-3.3166, 114.5901'));
        $this->assertSame(-6.2, LinkMaps::baca('https://maps.google.com/?q=-6.2,106.8')['lat']);
        $this->assertNull(LinkMaps::baca('https://contoh.com/redirect?x=1'), 'domain selain Google tidak diikuti');
        $this->assertNull(LinkMaps::baca('99, 500'));
        Http::assertSentCount(1);

        // Di form admin: lat/lng (dan nama yang masih kosong) langsung terisi
        $this->actingAs($this->admin());
        Livewire::test(Kelola::class, ['resource' => 'rencana'])
            ->call('tambah')
            ->assertSee('tempel link Google Maps')
            ->call('bacaLokasi', 'https://maps.app.goo.gl/AbC123xyz')
            ->assertSet('data.lat', -3.9812345)
            ->assertSet('data.lng', 114.6634567)
            ->assertSet('data.nama', 'Pantai Batakan')
            ->assertDispatched('lokasi-terbaca');
    }
}
