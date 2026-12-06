<x-layouts.app :title="'Room ' . $room->kode . ' — Latihan SKD ' . $settings['gang_name']" description="Room latihan SKD CPNS bareng geng.">
    <span id="top"></span>
    @include('sections.navbar')
    <livewire:skd.main :room="$room" />
    @include('sections.toast')
    @include('skd.partials.kabar')
</x-layouts.app>
