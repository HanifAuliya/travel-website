<x-layouts.app loader :title="$settings['gang_name'] . ' — Scrapbook & Recap Trip Geng Kita'" :description="$settings['hero_desc']">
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
        'rencana' => false,
        'badge' => '📍 UDAH PERNAH KE SINI SEMUA',
        'judul' => 'Tempat yang Pernah',
        'judulAksen' => 'Kita Datangi',
        'deskripsi' => 'Tiap pin di sini pernah kita injak bareng-bareng, lengkap sama ceritanya. Klik pin atau kartunya buat buka kenangan di tempat itu.',
        'statistik' => [
            [$stops->count(), 'tempat didatangi'],
            [$stops->pluck('daerah')->unique()->count(), 'daerah dijelajahi'],
        ],
        'judulDaftar' => 'Pernah Ke Sini',
        'tombol' => 'Kenang Satu-satu',
        'coretan' => '✏️ ada saksi & fotonya semua',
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
