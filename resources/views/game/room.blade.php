<x-layouts.app :title="'Room ' . $room->kode . ' — ' . $room->info()[0] . ' ' . $settings['gang_name']" description="Room game kumpul geng.">
    <span id="top"></span>
    @include('sections.navbar')
    <livewire:game.main :room="$room" />
    @include('sections.toast')
</x-layouts.app>
