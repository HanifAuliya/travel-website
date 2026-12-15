{{-- Truth or Dare --}}
@php
    $PILIHAN = \App\Support\Game\TruthDare::PILIHAN;
    $selesai = $room->status === 'selesai';
    $poin = $room->isi('poin', []);
    $nyerah = $room->isi('nyerah', []);
    $idGiliran = $room->isi('giliran');
    $kena = $idGiliran ? $pemain->firstWhere('id', $idGiliran) : null;
    $aku = $kena && $kena->id === $saya->id;
    $pilihan = $room->isi('pilihan');
    $baruPutar = $room->fase === 'pilih' && $room->fase_at && $room->fase_at->gt(now()->subSeconds(3));
@endphp

@if ($room->status === 'main')
    <div class="text-center text-xs font-extrabold text-stone-500 mb-2">PUTARAN {{ min($room->isi('putaran', 0) + 1, $room->isi('total', 1)) }} DARI {{ $room->isi('total') }}</div>

    @if ($room->fase === 'putar')
        <div class="relative bg-cream-50 rounded-3xl p-6 sticker-box !transform-none text-center">
            <div class="washi-tape"></div>
            <div class="text-7xl my-2 ayun">🍾</div>
            <h2 class="font-display text-3xl font-extrabold">Siapa yang kena?</h2>
            <p class="font-semibold text-charcoal-800 mt-1">Siapa aja boleh pencet. Yang paling jarang kena didahulukan, nggak bisa kena dua kali berturut-turut.</p>
            <button type="button" wire:click="aksi('putar')" class="mt-5 px-8 py-4 rounded-2xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-extrabold text-xl sticker-box">🌀 Putar botol</button>
            @if ($host)
                <div><button type="button" wire:click="lanjut" wire:confirm="Akhiri game sekarang? Pemenang dihitung dari poin yang ada." class="mt-4 px-4 py-2 rounded-xl bg-white text-xs font-extrabold border-2 border-charcoal-900">🏁 Akhiri game</button></div>
            @endif
        </div>

    @elseif ($kena)
        <div wire:key="giliran-td-{{ $room->isi('putaran') }}" x-data="{ putar: {{ $baruPutar ? 'true' : 'false' }} }" x-init="putar && setTimeout(() => putar = false, 1600)">
            {{-- Animasi botol berputar sebentar sebelum nama yang kena muncul --}}
            <div x-show="putar" class="relative bg-cream-50 rounded-3xl p-10 sticker-box !transform-none text-center">
                <div class="text-8xl inline-block animate-spin">🍾</div>
                <p class="font-hand text-2xl text-stone-500 mt-4">muter… muter…</p>
            </div>

            <div x-show="! putar" x-cloak>
                @if ($room->fase === 'pilih')
                    <div class="relative bg-cream-50 rounded-3xl p-6 sticker-box !transform-none text-center tempel-masuk">
                        <div class="washi-tape washi-tape-sunset"></div>
                        <div class="flex justify-center mb-2">@include('livewire.skd.partials.avatar', ['k' => $tokoh($kena), 'ukuran' => 'w-20 h-20 text-4xl'])</div>
                        <h2 class="font-display text-3xl font-extrabold">{{ $aku ? 'Kamu yang kena!' : $kena->nama . ' kena!' }} 👉</h2>
                        @if ($aku)
                            <p class="font-semibold text-charcoal-800 mt-1">Pilih satu. Berani?</p>
                            <div class="grid grid-cols-2 gap-3 max-w-md mx-auto mt-5">
                                <button type="button" wire:click="aksi('truth')" class="py-5 rounded-2xl bg-[#4A7FB5] text-white font-display font-extrabold text-2xl border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] -rotate-1">🤫 Truth</button>
                                <button type="button" wire:click="aksi('dare')" class="py-5 rounded-2xl bg-sunset-500 text-white font-display font-extrabold text-2xl border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] rotate-1">🔥 Dare</button>
                            </div>
                            <button type="button" wire:click="aksi('acak')" class="mt-3 px-4 py-2 rounded-xl bg-white text-sm font-extrabold border-2 border-charcoal-900">🎲 Terserah, acakin aja</button>
                        @else
                            <p class="font-hand text-2xl text-stone-500 mt-3 melayang">nunggu {{ $kena->nama }} milih Truth atau Dare…</p>
                            @if ($host)
                                <button type="button" wire:click="lanjut" class="mt-3 px-4 py-2 rounded-xl bg-white text-xs font-extrabold border-2 border-charcoal-900">🎲 Kelamaan, acakin</button>
                            @endif
                        @endif
                    </div>

                @elseif ($room->fase === 'tantangan')
                    <div @class([
                        'relative rounded-3xl p-6 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] text-center text-white tempel-masuk',
                        'bg-[#4A7FB5]' => $pilihan === 'truth',
                        'bg-sunset-500' => $pilihan === 'dare',
                    ])>
                        <div class="flex items-center justify-center gap-2">
                            @include('livewire.skd.partials.avatar', ['k' => $tokoh($kena), 'ukuran' => 'w-10 h-10 text-xl'])
                            <span class="font-display font-extrabold text-lg">{{ $aku ? 'Kamu' : $kena->nama }}</span>
                        </div>
                        <div class="inline-block mt-3 px-3 py-1 rounded-full bg-white/20 text-xs font-extrabold tracking-widest">{{ $PILIHAN[$pilihan][1] }} {{ strtoupper($PILIHAN[$pilihan][0]) }}</div>
                        <p wire:key="soal-{{ $room->isi('putaran') }}-{{ $room->isi('diganti') ? 2 : 1 }}" class="font-display text-2xl sm:text-3xl font-extrabold leading-snug my-5 jatuh-masuk">{{ $room->isi('soal') }}</p>

                        @if ($aku)
                            <p class="text-sm font-bold opacity-90">{{ $pilihan === 'truth' ? 'Jawab jujur ya, yang lain yang nentuin sah atau nggak.' : 'Lakukan sekarang, yang lain yang nentuin sah atau nggak.' }}</p>
                            <div class="flex flex-wrap justify-center gap-2 mt-4">
                                @unless ($room->isi('diganti'))
                                    <button type="button" wire:click="aksi('ganti')" class="px-4 py-2.5 rounded-xl bg-white text-charcoal-900 text-sm font-extrabold border-2 border-charcoal-900">🔄 Ganti soal (sekali)</button>
                                @endunless
                                <button type="button" wire:click="aksi('nyerah')" wire:confirm="Yakin nyerah? Nggak dapat poin putaran ini." class="px-4 py-2.5 rounded-xl bg-charcoal-900 text-white text-sm font-extrabold border-2 border-charcoal-900">🏳️ Nyerah</button>
                            </div>
                        @else
                            <button type="button" wire:click="aksi('sah')" class="px-8 py-4 rounded-2xl bg-sage-600 hover:bg-sage-700 text-white font-display font-extrabold text-xl border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E]">✅ Sah, udah {{ $pilihan === 'truth' ? 'dijawab' : 'dilakuin' }}!</button>
                            <p class="text-xs font-bold opacity-90 mt-2">Cukup satu orang yang pencet.</p>
                        @endif
                        @if ($host && ! $aku)
                            <div><button type="button" wire:click="lanjut" class="mt-4 px-4 py-2 rounded-xl bg-white text-charcoal-900 text-xs font-extrabold border-2 border-charcoal-900">⏭️ Lewati (nggak dihitung)</button></div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    @endif
@endif

@if ($selesai)
    @php $juara = $pemain->whereIn('id', $room->isi('pemenang_ids', [])); @endphp
    <div class="relative rounded-3xl p-6 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] text-center bg-charcoal-900 text-white -rotate-1 mb-6">
        @if ($juara->isNotEmpty())
            <div class="flex justify-center gap-2 mb-2">
                @foreach ($juara as $p)
                    @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-14 h-14 text-2xl'])
                @endforeach
            </div>
            <div class="font-display text-3xl font-extrabold">🎉 {{ $juara->pluck('nama')->join(', ', ' & ') }} paling berani!</div>
            <p class="font-semibold mt-1 opacity-80">{{ $poin[$juara->first()->id] ?? 0 }} tantangan sah</p>
        @else
            <div class="font-display text-3xl font-extrabold">🤷 Belum ada yang dapat poin</div>
        @endif
    </div>
@endif

{{-- Papan poin --}}
<div class="relative bg-cream-50 rounded-3xl p-5 sticker-box !transform-none mt-6">
    <h3 class="font-display text-lg font-extrabold mb-3">🏅 Poin game ini</h3>
    <div class="grid sm:grid-cols-2 gap-2">
        @foreach ($pemain->filter(fn ($p) => array_key_exists($p->id, $poin))->sortByDesc(fn ($p) => $poin[$p->id])->values() as $p)
            <div wire:key="poin-td-{{ $p->id }}" @class(['flex items-center gap-2 bg-white rounded-xl border-2 border-charcoal-900 px-3 py-2', 'ring-4 ring-mustard-400' => $p->id === $idGiliran])>
                @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-8 h-8 text-base'])
                <span class="flex-1 font-bold text-sm">{{ $p->nama }}</span>
                <span class="font-display font-extrabold">✅ {{ $poin[$p->id] }}</span>
                @if ($nyerah[$p->id] ?? 0)<span class="text-xs font-bold text-stone-500">🏳️ {{ $nyerah[$p->id] }}</span>@endif
            </div>
        @endforeach
    </div>
</div>

@if ($room->isi('riwayat'))
    <div class="relative bg-cream-50 rounded-3xl p-5 sticker-box !transform-none mt-6">
        <h3 class="font-display text-lg font-extrabold mb-3">📜 Yang udah kejadian</h3>
        <div class="space-y-2">
            @foreach (array_reverse($room->isi('riwayat')) as $r)
                @php $p = $pemain->firstWhere('id', $r['pemain']); @endphp
                <div class="bg-white rounded-xl border-2 border-charcoal-900 px-3 py-2 text-sm">
                    <b>{{ $p?->nama }}</b>
                    @if ($r['pilihan'])<span class="text-xs font-extrabold {{ $r['pilihan'] === 'truth' ? 'text-[#4A7FB5]' : 'text-sunset-600' }}">{{ $PILIHAN[$r['pilihan']][1] }} {{ $PILIHAN[$r['pilihan']][0] }}</span>@endif
                    · {{ ['sah' => '✅ sah', 'nyerah' => '🏳️ nyerah', 'lewat' => '⏭️ dilewati'][$r['hasil']] }}
                    @if ($r['soal'])<div class="text-xs font-semibold text-stone-600">{{ $r['soal'] }}</div>@endif
                </div>
            @endforeach
        </div>
    </div>
@endif
