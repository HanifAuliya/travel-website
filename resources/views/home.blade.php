<x-layouts.app :title="$settings['gang_name'] . ' — Scrapbook & Recap Trip Geng Kita'" :description="$settings['hero_desc']">
    @include('sections.navbar')
    @include('sections.hero')
    @include('sections.squad')
    <livewire:kuis />
    @include('sections.award')
    @include('sections.peta', [
        'id' => 'jejak',
        'stops' => $stops,
        'jarakKm' => $jarakKm,
        'rencana' => false,
        'badge' => '🗺️ PETA JEJAK • RUTE GENG KITA',
        'judul' => 'Ke Mana Aja',
        'judulAksen' => 'Kita Nyasar?',
        'deskripsi' => 'Garis putus-putus ini rute asli kita (plus belokan yang nggak direncanakan). Klik pin atau kartu di samping buat lihat cerita tiap tempat.',
        'labelJarak' => '± jarak ditempuh',
        'labelJumlah' => 'tempat disinggahi',
        'coretan' => '✏️ rute versi kita, bukan versi Google Maps',
        'kelasLatar' => 'bg-mustard-300/25',
    ])
    <livewire:galeri />
    @include('sections.timeline')
    @if ($receipt)
        @include('sections.struk')
    @endif
    @include('sections.teaser-trip')
    <livewire:buku-tamu />
    @include('sections.footer')
    @include('sections.modals')
    @include('sections.toast')
</x-layouts.app>
