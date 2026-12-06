<x-layouts.app loader :title="($trip ? $trip->judul . ' ke ' . $trip->tujuan : 'Next Trip') . ' — ' . $settings['gang_name']"
               :description="$trip?->catatan ?? 'Hitung mundur trip berikutnya geng kita.'">
    <span id="top"></span>
    @include('sections.navbar')

    @if ($trip)
        @include('sections.nexttrip')
        @include('sections.peta', [
            'id' => 'rencana',
            'stops' => $rencana,
            'rencana' => true,
            'badge' => '📍 RENCANA RUTE • ' . strtoupper($trip->judul),
            'judul' => 'Mau Ke Mana Aja',
            'judulAksen' => 'di ' . $trip->tujuan . '?',
            'deskripsi' => 'Ini rencana kasarnya. Namanya juga geng kita, belokan dadakan pasti ada. Klik pin atau kartu buat lihat rencana tiap tempat.',
            'statistik' => [
                [number_format($jarakRencanaKm, 0, ',', '.') . ' km', '± jarak rencana'],
                [$rencana->where('titik_awal', false)->count(), 'tempat dituju'],
            ],
            'coretan' => '✏️ rencana, bukan janji (tapi diusahakan!)',
            'kelasLatar' => 'bg-sage-600/10',
        ])
        @include('sections.itinerary')
        <livewire:cuaca-tujuan :trip="$trip" />
        <livewire:voting :trip-id="$trip->id" />
        @if ($estimasi)
            @include('sections.struk', ['receipt' => $estimasi])
        @endif
        <livewire:tracker-kas :trip="$trip" />
    @else
        <section class="py-24 px-4 text-center">
            <div class="text-6xl mb-3">🗓️</div>
            <h1 class="font-display text-3xl sm:text-5xl font-extrabold text-charcoal-900">Belum ada trip berikutnya</h1>
            <p class="font-hand text-3xl text-sage-700 font-bold mt-2">Yuk bikin wacana baru di grup!</p>
            <a href="{{ route('home') }}" class="inline-block mt-6 px-6 py-3 rounded-2xl bg-sunset-500 text-white font-display font-bold sticker-box">← Balik ke Scrapbook</a>
        </section>
    @endif

    @include('sections.footer')
    @include('sections.toast')
</x-layouts.app>
