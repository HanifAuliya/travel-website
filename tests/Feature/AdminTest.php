<?php

namespace Tests\Feature;

use App\Admin\Resources;
use App\Livewire\Admin\Kelola;
use App\Models\Member;
use App\Models\Setoran;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function admin(): User
    {
        return User::factory()->create(['email' => 'admin@test.test', 'password' => 'rahasia-banget']);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/setoran')->assertRedirect('/admin/login');
    }

    public function test_login_salah_ditolak_dan_benar_masuk(): void
    {
        $this->admin();

        $this->post('/admin/login', ['email' => 'admin@test.test', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/admin/login', ['email' => 'admin@test.test', 'password' => 'rahasia-banget'])->assertRedirect('/admin');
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
        $dimas = Member::query()->where('name', 'Dimas')->first();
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
}
