{{-- Host milih siapa bosnya di Jangan Ketahuan Bos (di lobi & setelah selesai); yang lain cuma lihat --}}
@php
    $PILIHAN = ['pemain' => ['🧑‍💼', 'Salah satu pemain', 'Gantian tiap main lagi'], 'komputer' => ['🤖', 'Komputer', 'Semua jadi karyawan']];
    $dipilih = $room->isi('bos_sesi', [])['pilih'] ?? 'pemain';
@endphp
<div class="bg-white rounded-2xl p-5 border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] mb-8">
    <h2 class="font-display text-xl font-extrabold">😤 {{ $host ? 'Siapa bosnya?' : 'Bos berikutnya' }}</h2>
    @if ($host)
        <div class="grid grid-cols-2 gap-2 mt-3">
            @foreach ($PILIHAN as $kunci => [$ikon, $nama, $ket])
                <button type="button" wire:key="bos-{{ $kunci }}" wire:click="pilihBos('{{ $kunci }}')" aria-pressed="{{ $dipilih === $kunci ? 'true' : 'false' }}"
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
