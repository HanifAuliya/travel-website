{{-- Baca aturan dulu: gamenya baru jalan setelah semua yang online pencet Siap (atau host nggak nunggu) --}}
@php
    $cara = \App\Support\Game\Cara::baca($room);
    $siap = $room->isi('baca_siap', []);
    $akuSiap = in_array($saya->id, $siap, true);
    $ditunggu = $aktif->filter(fn ($p) => $p->online() && ! in_array($p->id, $siap, true))->pluck('nama');
@endphp
<section wire:key="baca-{{ $room->fase_at?->getTimestamp() }}" class="rounded-3xl bg-cream-50 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] p-4 sm:p-6">
    <h1 class="font-display text-2xl sm:text-3xl font-extrabold">{{ $emojiGame }} Cara main {{ $namaGame }}</h1>
    <p class="mt-1 font-semibold text-charcoal-800">Baca dulu, santai aja. Gamenya baru mulai kalau semua sudah siap.</p>

    @if ($room->jenis === 'kapal')
        <div class="mt-4">@include('livewire.game.partials.kapal.panduan', ['mata' => \App\Support\Game\Kapal::pandang($room) === 'mata'])</div>
    @else
        @php $dua = count($cara['aturan']) > 1; @endphp
        <div @class(['grid sm:grid-cols-2 gap-x-6' => $dua])>
        @foreach ($cara['aturan'] as $judul => $isi)
            <div>
            @if ($judul)<h2 class="mt-4 font-display text-lg font-extrabold">{{ $judul }}</h2>@endif
            <ul @class(['mt-3 grid gap-x-6 gap-y-2.5 font-semibold leading-snug', 'text-[15px]' => count($isi) > 3, 'sm:grid-cols-2' => count($isi) > 3 && ! $dua])>
                @foreach ($isi as [$ikon, $teks])<li class="flex gap-2.5 items-start"><span class="text-xl leading-none">{{ $ikon }}</span><span>{{ $teks }}</span></li>@endforeach
            </ul>
            </div>
        @endforeach
        </div>
        @if ($cara['tombol'])
            <div class="mt-4 rounded-2xl bg-white border-2 border-charcoal-900 p-3 sm:p-4" x-data="{ sentuh: window.matchMedia('(pointer: coarse)').matches }">
                <h2 class="font-display text-lg font-extrabold">Tombolnya</h2>
                <p x-show="sentuh" x-cloak class="mt-1 text-sm font-semibold">{{ $cara['hp'] }}</p>
                <div x-show="! sentuh">
                    @foreach ($cara['tombol'] as $judul => $isi)
                        @if ($judul)<h3 class="mt-2 text-sm font-extrabold">{{ $judul }}</h3>@endif
                        <div class="mt-1.5 flex flex-wrap gap-x-5 gap-y-1.5 text-sm font-semibold">@foreach ($isi as [$t, $g])<span class="inline-flex items-center gap-1.5"><kbd class="shrink-0 rounded-md border-2 border-charcoal-900 bg-cream-50 px-1.5 py-0.5 text-xs font-extrabold">{{ $t }}</kbd>{{ $g }}</span>@endforeach</div>
                    @endforeach
                </div>
            </div>
        @endif
    @endif

    {{-- Nempel di bawah layar biar tombolnya selalu kelihatan walau aturannya panjang --}}
    <div class="sticky bottom-2 z-10 mt-4 rounded-2xl bg-white border-2 border-charcoal-900 px-3 py-2 flex items-center justify-between sm:justify-center gap-x-5">
        <div class="shrink-0 flex items-center gap-1.5">
            @foreach ($aktif as $p)<span wire:key="baca-{{ $p->id }}" title="{{ $p->nama }}" @class(['hidden sm:block rounded-full transition', 'ring-[3px] ring-[#30A46C]' => in_array($p->id, $siap, true), 'opacity-40 grayscale' => ! in_array($p->id, $siap, true)])>@include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-7 h-7 text-sm'])</span>@endforeach
            <span class="ml-1 text-sm font-extrabold tabular-nums">{{ $aktif->whereIn('id', $siap)->count() }}/{{ $aktif->count() }} siap</span>
        </div>
        @if ($akuSiap)
            <p class="font-bold text-sm sm:text-base">✅ Nunggu {{ $ditunggu->take(3)->join(', ', ' & ') ?: 'yang lain' }}{{ $ditunggu->count() > 3 ? ' & ' . ($ditunggu->count() - 3) . ' lagi' : '' }}</p>
        @else
            {{-- Sudah baca di sini, jadi popup cara main di dalam game nggak perlu muncul sendiri lagi --}}
            <button type="button" wire:loading.attr="disabled" wire:target="siap" class="px-5 sm:px-7 py-2 rounded-2xl bg-[#1F5E50] text-white font-display font-extrabold text-lg border-2 border-charcoal-900 shadow-[0_4px_0_#1E1E1E] active:translate-y-1 active:shadow-none disabled:opacity-60"
                    x-data @click="['{{ $room->jenis }}-cara', '{{ $room->jenis }}-cara-{{ $room->id }}'{!! $room->jenis === 'kapal' ? ", 'kapal-panduan-2'" : '' !!}].forEach((k) => localStorage.setItem(k, 1)); $wire.siap()">Sudah baca, siap!</button>
        @endif
    </div>
    @if ($host)
        <div x-data="{ yakin: false }" class="mt-3 text-center text-sm font-extrabold">
            <span x-show="! yakin" class="inline-flex gap-2"><button type="button" @click="yakin = true" class="px-3 py-2 rounded-xl bg-white border-2 border-charcoal-900">Mulai tanpa nunggu</button><button type="button" wire:click="keLobi" class="px-3 py-2 rounded-xl bg-white border-2 border-charcoal-900">Batal</button></span>
            <span x-show="yakin" x-cloak class="inline-flex flex-wrap items-center gap-2">Yang belum baca ditinggal <button type="button" wire:click="mulai" class="px-3 py-2 rounded-xl bg-charcoal-900 text-white">Mulai</button><button type="button" @click="yakin = false" class="px-3 py-2 rounded-xl bg-white border-2 border-charcoal-900">Nggak jadi</button></span>
        </div>
    @endif
</section>
