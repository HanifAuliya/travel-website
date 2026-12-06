<x-layouts.app :title="'Latihan SKD CPNS — ' . $settings['gang_name']" description="Latihan soal SKD CPNS bareng geng: TWK, TIU, TKP lengkap dengan pembahasan dan trik cepat.">
    <span id="top"></span>
    @include('sections.navbar')
    <livewire:skd.lobi />
    @include('sections.footer')
    @include('sections.toast')
</x-layouts.app>
