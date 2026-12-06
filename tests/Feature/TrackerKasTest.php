<?php

namespace Tests\Feature;

use App\Livewire\TrackerKas;
use App\Models\Trip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TrackerKasTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_menampilkan_progres_setoran_per_anggota_tanpa_form(): void
    {
        Livewire::test(TrackerKas::class, ['trip' => Trip::next()])
            ->assertSee('Siapa Udah')
            ->assertSee('Rp4.845.000')          // total kas = jumlah semua setoran
            ->assertSee('BELUM SETOR 👀')      // Dimas & Bima belum setor
            ->assertSee('NYICIL 🐢')
            ->assertDontSee('Khusus Bendahara') // pencatatan pindah ke halaman admin
            ->assertDontSee('Catat Setoran');
    }

    public function test_struk_estimasi_memakai_total_setoran(): void
    {
        $this->assertSame(4845000, Trip::next()->receipt->kasTerkumpul());

        $this->get('/next-trip')->assertOk()->assertSee('Rp4.845.000')->assertSee('Siapa Udah');
    }
}
