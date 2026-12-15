{{-- Tebak Gaya --}}
@php
    $selesai = $room->status === 'selesai';
    $skor = $room->isi('skor', [1 => 0, 2 => 0]);
    $idPeraga = \App\Support\Game\Gaya::pemeraga($room);
    $peraga = $idPeraga ? $pemain->firstWhere('id', $idPeraga) : null;
    $aku = $peraga && $peraga->id === $saya->id;
    $batas = \App\Support\Game\Gaya::batas($room);
    $warnaTim = [1 => 'bg-sunset-500', 2 => 'bg-[#4A7FB5]'];
    $antrian = $room->isi('antrian', []);
@endphp

{{-- Papan skor --}}
<div class="grid grid-cols-2 gap-3 mb-6">
    @foreach ([1, 2] as $t)
        <div class="rounded-2xl {{ $warnaTim[$t] }} text-white border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] p-4 {{ $t === 1 ? '-rotate-1' : 'rotate-1' }}">
            <div class="flex items-center justify-between">
                <span class="font-display font-extrabold">Tim {{ $t }}{{ $saya->tim === $t ? ' (kamu)' : '' }}</span>
                <span class="font-display text-4xl font-extrabold">{{ $skor[$t] ?? 0 }}</span>
            </div>
            <div class="flex flex-wrap gap-1 mt-2">
                @foreach ($pemain->where('tim', $t) as $p)
                    @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-7 h-7 text-sm'])
                @endforeach
            </div>
        </div>
    @endforeach
</div>

@if ($room->status === 'main' && $peraga)
    <div class="text-center text-xs font-extrabold text-stone-500 mb-2">GILIRAN {{ $room->isi('giliran', 0) + 1 }} DARI {{ count($antrian) }}</div>

    @if ($room->fase === 'siap')
        <div class="relative bg-cream-50 rounded-3xl p-6 sticker-box !transform-none text-center">
            <div class="washi-tape"></div>
            <div class="flex justify-center mb-2">@include('livewire.skd.partials.avatar', ['k' => $tokoh($peraga), 'ukuran' => 'w-20 h-20 text-4xl'])</div>
            <h2 class="font-display text-3xl font-extrabold">Giliran {{ $aku ? 'kamu' : $peraga->nama }}!</h2>
            <p class="font-semibold text-charcoal-800 mt-1">Tim {{ $peraga->tim }} siap-siap nebak. Waktunya {{ \App\Support\Game\Gaya::DURASI }} detik, peragakan tanpa ngomong ya 🤐</p>
            @if ($aku)
                <button type="button" wire:click="aksi('mulai')" class="mt-5 px-8 py-4 rounded-2xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-extrabold text-xl sticker-box">▶️ Mulai</button>
                <p class="text-xs font-bold text-stone-500 mt-2">Kata muncul di HP-mu aja. Hadapkan layar ke dirimu sendiri.</p>
            @else
                <p class="font-hand text-2xl text-stone-500 mt-4 melayang">nunggu {{ $peraga->nama }} pencet mulai…</p>
            @endif
            @if ($host && ! $aku)
                <button type="button" wire:click="lanjut" wire:confirm="Lewati giliran {{ $peraga->nama }}?" class="mt-4 px-4 py-2 rounded-xl bg-white text-xs font-extrabold border-2 border-charcoal-900">⏭️ Lewati giliran ini</button>
            @endif
        </div>

    @elseif ($room->fase === 'main')
        <div class="relative bg-white rounded-3xl p-6 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] text-center">
            <span wire:key="timer-gaya-{{ $room->isi('giliran') }}"
                  x-data="{ sisa: {{ max(0, (int) now()->diffInMilliseconds($batas)) }}, t: null,
                            init() { const akhir = Date.now() + this.sisa; this.t = setInterval(() => { this.sisa = Math.max(0, akhir - Date.now()); if (! this.sisa) { clearInterval(this.t); $wire.segarkan(); } }, 250); },
                            destroy() { clearInterval(this.t); } }"
                  :class="sisa < 10000 ? 'bg-sunset-500 text-white animate-pulse' : 'bg-mustard-300'"
                  class="inline-block px-4 py-1.5 rounded-xl border-2 border-charcoal-900 font-mono font-extrabold text-2xl">
                ⏱️ <span x-text="Math.ceil(sisa / 1000)"></span>
            </span>

            @if ($aku)
                <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mt-5">PERAGAKAN:</div>
                <div wire:key="kata-{{ $room->isi('giliran') }}-{{ count($room->isi('benar', [])) + count($room->isi('lewat', [])) }}" class="font-display text-4xl sm:text-6xl font-extrabold text-charcoal-900 my-4 jatuh-masuk">{{ $room->isi('kata') }}</div>
                <div class="grid grid-cols-2 gap-3 max-w-md mx-auto">
                    <button type="button" wire:click="aksi('lewat')" class="py-4 rounded-2xl bg-white text-charcoal-900 font-display font-extrabold text-lg border-2 border-charcoal-900 shadow-[3px_3px_0_#1E1E1E]">⏭️ Lewati</button>
                    <button type="button" wire:click="aksi('benar')" class="py-4 rounded-2xl bg-sage-600 hover:bg-sage-700 text-white font-display font-extrabold text-lg border-2 border-charcoal-900 shadow-[3px_3px_0_#1E1E1E]">✅ Benar!</button>
                </div>
            @else
                <div class="flex justify-center mt-4">@include('livewire.skd.partials.avatar', ['k' => $tokoh($peraga), 'ukuran' => 'w-16 h-16 text-3xl'])</div>
                <h2 class="font-display text-2xl font-extrabold mt-2">{{ $peraga->nama }} lagi memperagakan</h2>
                <p class="font-hand text-2xl {{ $saya->tim === $peraga->tim ? 'text-sage-700' : 'text-stone-500' }}">
                    {{ $saya->tim === $peraga->tim ? 'ayo tebak, teriak aja! 📣' : 'tim lawan lagi main, jangan bantuin ya 😏' }}
                </p>
            @endif
            <div class="mt-4 text-sm font-extrabold">✅ {{ count($room->isi('benar', [])) }} benar · ⏭️ {{ count($room->isi('lewat', [])) }} dilewati</div>
            @if ($host)
                <button type="button" wire:click="lanjut" wire:confirm="Akhiri giliran ini sekarang?" class="mt-4 px-4 py-2 rounded-xl bg-white text-xs font-extrabold border-2 border-charcoal-900">⏹️ Akhiri giliran</button>
            @endif
        </div>
    @endif
@endif

@if ($selesai)
    @php $pemenang = $room->isi('pemenang'); @endphp
    <div class="relative rounded-3xl p-6 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] text-center {{ $pemenang === 'seri' ? 'bg-charcoal-900' : $warnaTim[(int) substr($pemenang, 3)] }} text-white -rotate-1 mb-6">
        <div class="font-display text-3xl sm:text-4xl font-extrabold">{{ $pemenang === 'seri' ? '🤝 Seri! Sama kuat' : '🎉 Tim ' . substr($pemenang, 3) . ' menang!' }}</div>
        <p class="font-semibold mt-1">{{ $skor[1] }} : {{ $skor[2] }}</p>
    </div>
@endif

@if ($room->isi('riwayat'))
    <div class="relative bg-cream-50 rounded-3xl p-5 sticker-box !transform-none mt-6">
        <h3 class="font-display text-lg font-extrabold mb-3">📜 Rekap giliran</h3>
        <div class="space-y-2">
            @foreach (array_reverse($room->isi('riwayat')) as $r)
                @php $p = $pemain->firstWhere('id', $r['pemain']); @endphp
                <div class="bg-white rounded-xl border-2 border-charcoal-900 px-3 py-2 text-sm">
                    <b>{{ $p?->nama }}</b> <span class="text-xs font-bold text-stone-500">Tim {{ $r['tim'] }}</span> · ✅ {{ count($r['benar']) }}
                    @if ($r['benar'])<div class="text-xs font-semibold text-sage-700">{{ implode(', ', $r['benar']) }}</div>@endif
                    @if ($r['lewat'])<div class="text-xs font-semibold text-stone-400 line-through">{{ implode(', ', $r['lewat']) }}</div>@endif
                </div>
            @endforeach
        </div>
    </div>
@endif
