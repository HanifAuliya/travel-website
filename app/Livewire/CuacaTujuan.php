<?php

namespace App\Livewire;

use App\Models\Trip;
use App\Support\Cuaca;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Prakiraan cuaca tiap tujuan trip; dimuat belakangan supaya halaman tetap cepat. */
#[Lazy]
class CuacaTujuan extends Component
{
    #[Locked]
    public int $tripId;

    public function mount(Trip $trip): void
    {
        $this->tripId = $trip->id;
    }

    public function placeholder()
    {
        return <<<'HTML'
        <section id="cuaca" class="py-16 sm:py-20 px-4 sm:px-8 border-b-2 border-charcoal-900 bg-sky-100/40 scroll-mt-24">
            <div class="max-w-6xl mx-auto text-center font-hand text-2xl text-stone-500">⛅ Lagi ngintip langit tujuan…</div>
        </section>
        HTML;
    }

    public function render()
    {
        $trip = Trip::query()->with('stops')->findOrFail($this->tripId);
        $tujuan = $trip->stops->where('titik_awal', false)->take(6)->values();

        return view('livewire.cuaca-tujuan', [
            'trip' => $trip,
            'tujuan' => $tujuan,
            'cuaca' => Cuaca::untukTrip($trip, $tujuan),
        ]);
    }
}
