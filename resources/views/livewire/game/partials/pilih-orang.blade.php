{{-- Pilih satu orang (voting / aksi malam). $calon = pemain yang bisa dipilih, $aksi = nama aksi, $lewat = boleh "lewati" --}}
@php
    $lewat ??= false;
    $sudahPilih = array_key_exists($aksi, $pilihanSaya);
    $terpilih = isset($pilihanSaya[$aksi]) ? (int) $pilihanSaya[$aksi] : null;
@endphp
<div class="grid grid-cols-3 sm:grid-cols-4 gap-3">
    @foreach ($calon as $p)
        @php $k = $tokoh($p); $dipilih = $sudahPilih && $terpilih === $p->id; @endphp
        <button type="button" wire:click="aksi('{{ $aksi }}', {{ $p->id }})" wire:key="{{ $aksi }}-{{ $room->ronde }}-{{ $p->id }}"
                @class([
                    'relative bg-white p-1.5 pb-1 rounded-xl border-2 border-charcoal-900 transition-all text-center',
                    'bg-mustard-300 shadow-[3px_3px_0_#1E1E1E] -rotate-2 scale-105' => $dipilih,
                    'hover:-translate-y-0.5 hover:shadow-[3px_3px_0_#1E1E1E]' => ! $dipilih,
                ])>
            @if ($k['foto'])
                <img src="{{ $k['foto'] }}" alt="{{ $k['nama'] }}" class="w-full aspect-square object-cover rounded-lg">
            @else
                <span class="w-full aspect-square rounded-lg bg-cream-200 flex items-center justify-center text-3xl">{{ $k['emoji'] }}</span>
            @endif
            <span class="block font-hand text-lg leading-tight truncate">{{ $p->nama }}</span>
            @if ($dipilih)<span class="absolute -top-2 -right-2 w-7 h-7 rounded-full bg-sunset-500 text-white text-sm flex items-center justify-center border-2 border-charcoal-900">✓</span>@endif
        </button>
    @endforeach
    @if ($lewat)
        <button type="button" wire:click="aksi('{{ $aksi }}', null)" @class([
            'rounded-xl border-2 border-dashed border-charcoal-900 font-display font-extrabold text-sm p-3',
            'bg-mustard-300 border-solid' => $sudahPilih && $terpilih === null,
            'bg-white' => ! ($sudahPilih && $terpilih === null),
        ])>🤷 Lewati<br><span class="text-[11px] font-bold">nggak ngusir siapa-siapa</span></button>
    @endif
</div>
<p class="text-xs font-bold text-stone-500 mt-2">{{ $sudahPilih ? '✅ Pilihanmu tersimpan. Masih bisa diganti sebelum ditutup.' : 'Ketuk satu orang.' }}</p>
