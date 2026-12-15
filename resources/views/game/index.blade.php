<x-layouts.app :title="'Game Kumpul — ' . $settings['gang_name']" description="Game buat dimainin pas kumpul: Penyusup, Malam di Desa, Tebak Gaya, Truth or Dare, Habisin!. Tiap orang buka di HP masing-masing.">
    <span id="top"></span>
    @include('sections.navbar')
    <livewire:game.lobi />
    @include('sections.footer')
    @include('sections.toast')
</x-layouts.app>
