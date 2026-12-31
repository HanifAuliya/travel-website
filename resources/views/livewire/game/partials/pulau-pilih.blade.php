{{-- Host milih cara main Pulau Pasang (di lobi & setelah selesai); yang lain cuma lihat pilihannya --}}
@php $U = \App\Support\Game\Pulau::class; $pilih = $U::pilihan($room); @endphp
<div class="bg-white rounded-2xl p-5 border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] mb-8">
    @foreach (['mode' => ['🎮 Main', $U::MODE], 'bot' => ['🤖 Lawan tambahan', $U::BOT]] as $apa => [$judul, $daftar])
        <h2 @class(['font-display text-xl font-extrabold', 'mt-5' => $apa === 'bot'])>{{ $judul }}</h2>
        @if ($host)
            <div @class(['grid gap-2 mt-3', 'grid-cols-2' => $apa === 'mode', 'grid-cols-3' => $apa === 'bot'])>
                @foreach ($daftar as $kunci => $m)
                    <button type="button" wire:key="pulau-{{ $apa }}-{{ $kunci }}" wire:click="pilihPulau('{{ $apa }}', '{{ $kunci }}')" aria-pressed="{{ $pilih[$apa] === $kunci ? 'true' : 'false' }}"
                            @class(['rounded-xl border-2 border-charcoal-900 px-2 py-3 text-center transition active:translate-y-0.5', 'bg-[#D8EEFA] ring-4 ring-[#2BA6A0]' => $pilih[$apa] === $kunci, 'bg-white' => $pilih[$apa] !== $kunci])>
                        <span class="block text-3xl leading-none">{{ $m['emoji'] }}</span>
                        <span class="block mt-1.5 text-sm font-extrabold leading-tight">{{ $m['nama'] }}</span>
                        <span class="block mt-1 text-xs font-semibold leading-snug text-stone-600">{{ $m['ket'] }}</span>
                    </button>
                @endforeach
            </div>
        @else
            <p class="mt-1 font-bold">{{ $daftar[$pilih[$apa]]['emoji'] }} {{ $daftar[$pilih[$apa]]['nama'] }} <span class="text-sm font-semibold text-stone-500">{{ $daftar[$pilih[$apa]]['ket'] }}</span></p>
        @endif
    @endforeach
</div>
