{{-- Host milih pandangan Kapal Hantu (di lobi & setelah selesai); yang lain cuma lihat --}}
@php
    $PILIHAN = \App\Support\Game\Kapal::PANDANG;
    $dipilih = \App\Support\Game\Kapal::pandang($room);
@endphp
<div class="bg-white rounded-2xl p-5 border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] mb-8">
    <h2 class="font-display text-xl font-extrabold">⛵ {{ $host ? 'Mau lihat dari mana?' : 'Pandangan' }}</h2>
    @if ($host)
        <div class="grid grid-cols-2 gap-2 mt-3">
            @foreach ($PILIHAN as $kunci => [$ikon, $nama, $ket])
                <button type="button" wire:key="pandang-{{ $kunci }}" wire:click="pilihPandang('{{ $kunci }}')" aria-pressed="{{ $dipilih === $kunci ? 'true' : 'false' }}"
                        @class(['rounded-xl border-2 border-charcoal-900 px-2 py-3 text-center transition active:translate-y-0.5', 'bg-[#FFE08A] ring-4 ring-[#E0A100]' => $dipilih === $kunci, 'bg-white' => $dipilih !== $kunci])>
                    <span class="block text-3xl leading-none">{{ $ikon }}</span>
                    <span class="block mt-1.5 text-sm font-extrabold leading-tight">{{ $nama }}</span>
                    <span class="block text-xs font-semibold text-stone-600">{{ $ket }}</span>
                </button>
            @endforeach
        </div>
    @else
        <p class="mt-1 font-bold">{{ $PILIHAN[$dipilih][0] }} {{ $PILIHAN[$dipilih][1] }} <span class="text-sm font-semibold text-stone-500">dipilih {{ $namaHost }}</span></p>
    @endif
</div>
@php
    $PETA = ['acak' => ['nama' => 'Acak', 'emoji' => '🎲', 'ket' => 'Kejutan tiap main', 'latar' => '#FFF8EC']] + \App\Support\Game\KapalPeta::DAFTAR;
    $petaDipilih = \App\Support\Game\Kapal::pilihanPeta($room);
@endphp
<div class="bg-white rounded-2xl p-5 border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] mb-8">
    <h2 class="font-display text-xl font-extrabold">🗺️ {{ $host ? 'Pilih peta' : 'Peta' }}</h2>
    @if ($host)
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 mt-3">
            @foreach ($PETA as $kunci => $p)
                <button type="button" wire:key="peta-kapal-{{ $kunci }}" wire:click="pilihPetaKapal('{{ $kunci }}')" aria-pressed="{{ $petaDipilih === $kunci ? 'true' : 'false' }}"
                        @class(['rounded-xl border-2 border-charcoal-900 p-2 text-center transition active:translate-y-0.5', 'ring-4 ring-[#E0A100]' => $petaDipilih === $kunci, 'text-white' => $kunci !== 'acak']) style="background: {{ $p['latar'] }}">
                    @if ($kunci === 'acak')
                        <span class="grid place-items-center h-16 text-4xl">🎲</span>
                    @else
                        <svg viewBox="0 0 {{ $p['lebar'] }} {{ $p['tinggi'] }}" class="w-full h-16" aria-hidden="true">
                            @foreach ($p['lorong'] as [$x, $y, $w, $h])<rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="{{ $h }}" fill="{{ $p['warna']['lorong'][1] }}"/>@endforeach
                            @foreach ($p['ruang'] as $k => [, $x, $y, $w, $h])<rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="{{ $h }}" rx="20" fill="{{ $p['warna'][$k][0] }}" stroke="#fff" stroke-opacity=".5" stroke-width="10"/>@endforeach
                        </svg>
                    @endif
                    <span class="block mt-1 text-sm font-extrabold leading-tight">{{ $p['emoji'] }} {{ $p['nama'] }}</span>
                    <span class="block text-xs font-semibold opacity-80 leading-tight">{{ $p['ket'] }}</span>
                </button>
            @endforeach
        </div>
    @else
        <p class="mt-1 font-bold">{{ $PETA[$petaDipilih]['emoji'] }} {{ $PETA[$petaDipilih]['nama'] }} <span class="text-sm font-semibold text-stone-500">dipilih {{ $namaHost }}</span></p>
    @endif
</div>
@if ($room->status === 'lobi')
    <div class="bg-[#FFF8EC] rounded-2xl p-5 border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] mb-8">
        <h2 class="font-display text-xl font-extrabold mb-3">❓ Cara main & tombol</h2>
        @include('livewire.game.partials.kapal.panduan', ['mata' => $dipilih === 'mata'])
    </div>
@endif
