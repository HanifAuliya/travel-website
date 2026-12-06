<x-layouts.app :title="$settings['gang_name'] . ' — Scrapbook & Recap Trip Geng Kita'" :description="$settings['hero_desc']">
    @include('sections.navbar')
    @include('sections.hero')
    @include('sections.squad')
    @include('sections.award')
    @include('sections.jejak')
    <livewire:galeri />
    @include('sections.timeline')
    @if ($receipt)
        @include('sections.struk')
    @endif
    @include('sections.nexttrip')
    <livewire:buku-tamu />
    @include('sections.footer')
    @include('sections.modals')
</x-layouts.app>
