<x-layouts.app :title="$settings['gang_name'] . ' — Scrapbook & Recap Trip Geng Kita'" :description="$settings['hero_desc']">
    {{--
        Urutan landing page (scrapbook kenangan):
        kenalan → ke mana aja → foto-foto → struk (rekap & patungan) → momen receh
        → malam penghargaan (yang ngelakuin momen receh dapat award) → papan catatan
        (pesan penutup) → kuis (main-main) → teaser trip berikutnya
    --}}
    @include('sections.navbar')
    @include('sections.hero')
    @include('sections.squad')
    @include('sections.peta', [
        'id' => 'jejak',
        'stops' => $stops,
        'jarakKm' => $jarakKm,
        'rencana' => false,
        'badge' => '🗺️ PETA JEJAK • TEMPAT YANG PERNAH KITA DATANGI',
        'judul' => 'Ke Mana Aja',
        'judulAksen' => 'Kita Nyasar?',
        'deskripsi' => 'Garis putus-putus ini rute asli kita (plus belokan yang nggak direncanakan). Klik pin atau kartu di samping buat lihat cerita tiap tempat.',
        'labelJarak' => '± jarak ditempuh',
        'labelJumlah' => 'tempat disinggahi',
        'coretan' => '✏️ rute versi kita, bukan versi Google Maps',
        'kelasLatar' => 'bg-mustard-300/25',
    ])
    <livewire:galeri />
    @if ($receipt)
        @include('sections.struk')
    @endif
    @include('sections.momen')
    @include('sections.award')
    <livewire:buku-tamu />
    <livewire:kuis />
    @include('sections.teaser-trip')
    @include('sections.footer')
    @include('sections.modals')
    @include('sections.toast')
</x-layouts.app>
