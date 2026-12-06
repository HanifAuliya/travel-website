<?php

namespace Tests\Feature;

use App\Livewire\TrackerKas;
use App\Models\Member;
use App\Models\Trip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TrackerKasTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private Trip $trip;

    protected function setUp(): void
    {
        parent::setUp();
        config(['kitakita.pin_bendahara' => '246810']);
        $this->trip = Trip::next();
    }

    public function test_menampilkan_progres_setoran_per_anggota(): void
    {
        Livewire::test(TrackerKas::class, ['trip' => $this->trip])
            ->assertSee('Siapa Udah')
            ->assertSee('Rp4.845.000')          // total kas = jumlah semua setoran
            ->assertSee('BELUM SETOR 👀')      // Dimas & Bima belum setor
            ->assertSee('NYICIL 🐢')
            ->assertSee('🔒 Khusus Bendahara')
            ->assertDontSee('📒 Catat Setoran');
    }

    public function test_struk_estimasi_memakai_total_setoran(): void
    {
        $this->assertSame(4845000, $this->trip->receipt->kasTerkumpul());

        $this->get('/next-trip')->assertOk()->assertSee('Rp4.845.000')->assertSee('Siapa Udah');
    }

    public function test_pin_salah_ditolak_dan_tidak_bisa_mencatat(): void
    {
        $dimas = Member::query()->where('name', 'Dimas')->first();

        Livewire::test(TrackerKas::class, ['trip' => $this->trip])
            ->set('pin', '000000')
            ->call('masuk')
            ->assertHasErrors('pin')
            ->set('memberId', $dimas->id)
            ->set('jumlah', '500000')
            ->call('simpan')
            ->assertForbidden();

        $this->assertSame(0, (int) $this->trip->setoran()->where('member_id', $dimas->id)->sum('jumlah'));
    }

    public function test_bendahara_bisa_mencatat_dan_menghapus_setoran(): void
    {
        $dimas = Member::query()->where('name', 'Dimas')->first();

        $komponen = Livewire::test(TrackerKas::class, ['trip' => $this->trip])
            ->set('pin', '246810')
            ->call('masuk')
            ->assertHasNoErrors()
            ->assertSee('📒 Catat Setoran')
            ->set('memberId', $dimas->id)
            ->set('jumlah', '500000')
            ->set('catatan', 'akhirnya')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertDispatched('toast');

        $setoran = $this->trip->setoran()->where('member_id', $dimas->id)->first();
        $this->assertSame(500000, $setoran->jumlah);
        $this->assertSame(5345000, $this->trip->fresh()->receipt->kasTerkumpul());

        $komponen->call('hapus', $setoran->id);
        $this->assertModelMissing($setoran);
    }

    public function test_jumlah_setoran_divalidasi(): void
    {
        Livewire::test(TrackerKas::class, ['trip' => $this->trip])
            ->set('pin', '246810')
            ->call('masuk')
            ->set('memberId', null)
            ->set('jumlah', '500')
            ->call('simpan')
            ->assertHasErrors(['memberId', 'jumlah']);
    }
}
