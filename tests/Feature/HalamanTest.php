<?php

namespace Tests\Feature;

use App\Models\Trip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HalamanTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_landing_page_menampilkan_jejak_dan_teaser_trip(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Tempat yang Pernah')          // peta jejak (sudah dikunjungi)
            ->assertDontSee('Titik Kumpul')            // titik kumpul bukan tempat yang didatangi
            ->assertSee('Puncak Bromo')
            ->assertDontSee('Gili Trawangan')          // rencana trip tidak ikut di peta jejak
            ->assertSee('Struk Trip')                  // struk trip yang sudah lewat
            ->assertDontSee('Estimasi Biaya')
            ->assertSee(route('next-trip'), false);    // teaser menuju halaman next trip
    }

    public function test_halaman_next_trip_menampilkan_boarding_pass_dan_rencana(): void
    {
        $this->get('/next-trip')
            ->assertOk()
            ->assertSee('Hitung Mundur')
            ->assertSee('Checklist Persiapan')
            ->assertSee('Mau Ke Mana Aja')
            ->assertSee('Gili Trawangan')
            ->assertDontSee('Puncak Bromo')
            ->assertSee('Estimasi Biaya')              // struk estimasi biaya trip
            ->assertSee('Rp36.500.000')
            ->assertSee('KAS KURANG')
            ->assertSee('Nabung / orang / bulan');
    }

    public function test_halaman_next_trip_tetap_jalan_tanpa_trip(): void
    {
        Trip::query()->delete();

        $this->get('/next-trip')->assertOk()->assertSee('Belum ada trip berikutnya');
    }
}
