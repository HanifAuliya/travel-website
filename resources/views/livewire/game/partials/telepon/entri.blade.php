{{-- Satu entri rantai Telepon Rusak: kalimat / gambar, siapa yang bikin, tombol ❤️ --}}
@php
    $p = $pemain->firstWhere('id', $e['oleh']);
    $love = $suka[$kunci] ?? [];
    $punyaku = $e['oleh'] === $saya->id;
    $kuSuka = in_array($saya->id, $love, true);
@endphp
<div wire:key="tl-e-{{ $kunci }}" @class(['flex gap-3 items-start', 'tempel-masuk' => $baru ?? false])>
    <div class="shrink-0 text-center w-14">
        @if ($p)
            @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-10 h-10 text-lg'])
            <div class="text-[10px] font-extrabold truncate mt-0.5">{{ $p->nama }}</div>
        @endif
    </div>
    <div class="flex-1 min-w-0">
        @if ($e['jenis'] === 'teks')
            <div class="inline-block max-w-full rounded-2xl rounded-tl-sm bg-white border-2 border-charcoal-900 px-4 py-2 font-display text-lg font-extrabold break-words">“{{ $e['isi'] }}”</div>
        @elseif ($e['jenis'] === 'gambar')
            <img src="{{ route('game.telepon.gambar', ['room' => $room->id, 'nama' => $e['isi']]) }}" alt="Gambar {{ $p?->nama }}" loading="lazy" class="w-full max-w-md aspect-[4/3] rounded-2xl bg-white border-2 border-charcoal-900 object-contain">
        @else
            <div class="max-w-md rounded-2xl border-2 border-dashed border-charcoal-900 bg-white px-4 py-8 text-center font-hand text-xl text-stone-500">(nggak sempat gambar 😅)</div>
        @endif
        @if ($e['jenis'] !== 'kosong')
            <div class="mt-1">
                @if ($bisaSuka && ! $punyaku)
                    <button type="button" wire:click="aksi('suka', null, { kunci: '{{ $kunci }}' })" @class(['px-2.5 py-0.5 rounded-full border-2 border-charcoal-900 text-xs font-extrabold', 'bg-sunset-500 text-white' => $kuSuka, 'bg-white' => ! $kuSuka])>❤️ {{ count($love) ?: '' }}</button>
                @elseif (count($love))
                    <span class="px-2.5 py-0.5 rounded-full bg-white border-2 border-charcoal-900 text-xs font-extrabold">❤️ {{ count($love) }}</span>
                @endif
            </div>
        @endif
    </div>
</div>
