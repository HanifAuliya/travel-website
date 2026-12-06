{{-- Pilih karakter: kita berdelapan (polaroid mini). $dipakai = karakter yang sudah diambil pemain lain;
     $diRoom (opsional) = karakter yang sudah ada di room, dipilih lagi = masuk lagi sebagai pemain itu. --}}
@php $diRoom ??= []; @endphp
<div class="grid grid-cols-4 sm:grid-cols-8 gap-2.5">
    @foreach ($karakterList as $kunci => $k)
        @php $diambil = in_array($kunci, $dipakai, true); $dipilih = $karakter === $kunci; @endphp
        <button type="button" wire:click="$set('karakter', '{{ $kunci }}')" @disabled($diambil) wire:key="kar-{{ $kunci }}" style="--i: {{ $loop->index }}"
                title="{{ $k['nama'] }}{{ $diambil ? ' (lagi dipakai)' : '' }}"
                @class([
                    'relative bg-white p-1.5 pb-1 rounded-md border-2 transition-all text-center tempel-masuk',
                    'border-charcoal-900 shadow-[3px_3px_0_#1E1E1E] -rotate-3 scale-105 bg-mustard-300' => $dipilih,
                    'border-charcoal-900/15 hover:border-charcoal-900 hover:-rotate-2' => ! $dipilih && ! $diambil,
                    'opacity-60 grayscale cursor-not-allowed border-transparent' => $diambil,
                    ($loop->even ? 'rotate-1' : '-rotate-1') => ! $dipilih,
                ])>
            @if ($k['foto'])
                <img src="{{ $k['foto'] }}" alt="{{ $k['nama'] }}" loading="lazy" class="w-full aspect-square object-cover rounded-sm">
            @else
                <span class="w-full aspect-square rounded-sm bg-cream-200 flex items-center justify-center text-3xl">{{ $k['emoji'] }}</span>
            @endif
            <span class="block font-hand text-base leading-tight truncate">{{ $k['nama'] }}</span>
            @if ($diambil)<span class="absolute -top-2 -left-2 px-1.5 py-0.5 rounded-md bg-charcoal-900 text-white text-[9px] font-extrabold border-2 border-charcoal-900 rotate-6">🔒 dipakai</span>@elseif (in_array($kunci, $diRoom, true))<span class="absolute -top-2 -left-2 px-1.5 py-0.5 rounded-md bg-sage-600 text-white text-[9px] font-extrabold border-2 border-charcoal-900 -rotate-6">🔁 lanjut</span>@endif
            @if ($dipilih)<span class="absolute -top-2 -right-2 w-6 h-6 rounded-full bg-sunset-500 text-white text-xs flex items-center justify-center border-2 border-charcoal-900">✓</span>@endif
        </button>
    @endforeach
</div>
