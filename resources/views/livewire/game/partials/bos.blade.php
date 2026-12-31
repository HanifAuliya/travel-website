{{-- Jangan Ketahuan Bos — kantor 3D di resources/js/components/bos*.js (wire:ignore selama satu permainan); hasil & chat dirender di sini --}}
@php
    $U = \App\Support\Game\Bos::class;
    $data = $room->data ?? [];
    $selesai = $room->status === 'selesai';
    $fase = $room->fase;
    $bos = $data['bos'] ?? 0;
    $karyawan = $data['karyawan'] ?? [];
    $sayaBos = $bos === $saya->id;
    $ikut = $sayaBos || in_array($saya->id, $karyawan, true);
    $orang = fn ($id) => $pemain->firstWhere('id', $id);
    $hasil = $data['hasil'] ?? null;
    $target = $U::TARGET * max(1, count($karyawan));

    if ($ikut && ! $selesai) {
        $status = ['fase' => $fase, 'sisa' => max(0, round(now()->diffInMilliseconds($U::batas($room), false) / 1000, 1))];
        $config = [
            'saya' => $saya->id, 'namaSaya' => $saya->nama, 'sayaBos' => $sayaBos, 'bos' => $bos, 'karyawan' => $karyawan, 'token' => $U::token($room, $saya->id), 'url' => route('game.bos.gerak'), 'fase' => $fase,
            'santai' => $U::SANTAI, 'gerak' => $U::GERAK,
            'orang' => (object) collect([$bos, ...$karyawan])->filter(fn ($id) => $orang($id))->mapWithKeys(function ($id) use ($hewan, $orang, $tokoh) {
                $k = $tokoh($orang($id));

                return [$id => ['nama' => $orang($id)->nama, 'hewan' => $hewan($orang($id)), 'foto' => $k['foto'], 'emoji' => $k['emoji']]];
            })->all(),
        ];
    }
    $caraMain = [
        ['😎', 'Karyawan: TAHAN tombol buat santai. 📱 Main HP +2, 🍜 Ngemil +3, 😴 Tidur +5 poin per detik. Ditahan 3 detik jadi ×1,5, lewat 6 detik jadi ×2.'],
        ['💼', 'Lepas tombol = balik pura-pura kerja, dan poinnya baru aman. Makin enak santainya, makin lama bangunnya: HP paling cepat, tidur paling lambat.'],
        ['❗', 'Tanda seru = bos mulai gerak, layar jadi kuning. Bisa beneran nengok, bisa cuma pura-pura!'],
        ['👀', 'Layar merah = bos lihat. Yang masih santai kena marah di depan semua orang: poin yang belum aman hangus, −' . $U::DENDA . ', dan ' . $U::LAMA_MARAH . ' detik nggak bisa ngapa-ngapain.'],
        ['🗞️', 'Lempar kertas ke temen yang santainya paling lama. Dia kaget dan telat ' . (int) $U::KAGET . ' detik balik kerja 😈'],
        ['😤', 'Kalau kamu bosnya: kamu kerja membelakangi mereka. Mereka cuma kelihatan bayangannya, tapi kamu bisa dengar seberapa berisik kantornya. Pakai Tengok, Kilat (lebih cepat), atau Pura-pura buat bikin mereka panik.'],
        ['🏆', 'Setelah ' . ($U::WAKTU_KERJA / 60) . ' menit, karyawan dengan poin santai terbanyak menang. Kecuali bosnya nangkep minimal ' . $target . ' kali: bosnya yang menang.'],
    ];
@endphp

<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_19rem] lg:gap-5 lg:items-start">
<div class="min-w-0">

{{-- Bos, karyawan & tombol cara main --}}
<div class="flex flex-wrap items-center gap-2 mb-3">
    <div class="bg-[#C8443C] text-white rounded-xl border-2 border-charcoal-900 pl-2.5 pr-1.5 py-1 flex items-center gap-1.5">
        <span class="text-xs font-extrabold">😤 Bos</span>
        @if ($orang($bos))
            <span title="{{ $orang($bos)->nama }}" @class(['rounded-full', 'ring-2 ring-white' => $sayaBos])>@include('livewire.skd.partials.avatar', ['k' => $tokoh($orang($bos)), 'ukuran' => 'w-7 h-7 text-sm'])</span>
        @else
            <span class="text-xs font-extrabold pr-1">Komputer</span>
        @endif
    </div>
    <div class="bg-white rounded-xl border-2 border-charcoal-900 pl-2.5 pr-1.5 py-1 flex items-center gap-1.5">
        <span class="text-xs font-extrabold">💼 <span class="hidden sm:inline">Karyawan</span></span>
        @foreach (collect($karyawan)->map($orang)->filter() as $p)
            <span title="{{ $p->nama }}" @class(['rounded-full', 'ring-2 ring-[#E0A100]' => $p->id === $saya->id, 'opacity-40' => $p->keluar])>@include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-7 h-7 text-sm'])</span>
        @endforeach
    </div>
    <div wire:ignore wire:key="bs-cara-{{ $data['mulai_at'] ?? '' }}" class="ml-auto" x-data="{ buka: false, kunci: 'bos-cara-{{ $room->id }}', tutup() { this.buka = false; localStorage.setItem(this.kunci, 1) } }"
         x-init="buka = ! localStorage.getItem(kunci) && {{ $selesai ? 'false' : 'true' }}" @keydown.escape.window="tutup()">
        <button type="button" @click="buka = true" class="px-3 py-1.5 rounded-xl bg-white text-sm font-extrabold border-2 border-charcoal-900 shadow-[2px_2px_0_#1E1E1E]">❓ Cara main</button>
        <template x-teleport="body">
            <div x-show="buka" x-cloak x-transition.opacity class="fixed inset-0 z-[80] bg-black/60 grid place-items-center p-4" @click.self="tutup()">
                <div x-show="buka" x-transition.scale.90 class="w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-3xl bg-cream-50 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] p-6">
                    <h2 class="font-display text-3xl font-extrabold text-center">Cara main Jangan Ketahuan Bos</h2>
                    <ul class="mt-5 space-y-3 text-sm font-semibold">
                        @foreach ($caraMain as [$ikon, $teks])
                            <li class="flex gap-3 items-start"><span class="shrink-0 text-2xl leading-none">{{ $ikon }}</span><span>{{ $teks }}</span></li>
                        @endforeach
                    </ul>
                    <p class="mt-4 text-xs font-bold text-stone-600">Komputer: tahan 1, 2, atau 3 buat santai, Spasi buat lempar kertas. Jadi bos: pencet 1, 2, 3. HP: tahan tombol di bawah layar.</p>
                    <button type="button" @click="tutup()" class="mt-5 w-full py-3 rounded-2xl bg-[#FFD12E] text-charcoal-900 font-display font-extrabold text-lg border-2 border-charcoal-900 shadow-[0_5px_0_#1E1E1E] active:translate-y-1 active:shadow-[0_1px_0_#1E1E1E]">Siap pura-pura kerja!</button>
                </div>
            </div>
        </template>
    </div>
</div>

<div class="panggung-umpet relative -mx-3 sm:-mx-5 lg:mx-0 rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden bg-[#F3D9B8]">
    @if ($selesai)
        @php
            $menang = $room->isi('pemenang');
            $juara = collect($data['pemenang_ids'] ?? [])->map($orang)->filter();
            $catatan = collect($hasil['catatan'] ?? []);
            $urut = collect($hasil['bank'] ?? [])->sortDesc()->filter(fn ($n, $id) => $orang($id));
            $gelar = collect([['tidur', '😴', 'Paling lama tidur', ' dtk'], ['ngemil', '🍜', 'Tukang ngemil', ' dtk'], ['hp', '📱', 'Nggak lepas dari HP', ' dtk'], ['kali', '😭', 'Langganan dimarahi', '×'], ['lempar', '🗞️', 'Paling jahil', '×']])
                ->map(function ($g) use ($catatan, $orang) {
                    $n = $catatan->max($g[0]);

                    return round($n) > 0 ? [$g[1], $g[2], $orang($catatan->search(fn ($c) => $c[$g[0]] === $n))?->nama, round($n) . $g[3]] : null;
                })->filter(fn ($g) => $g && $g[2]);
        @endphp
        <div class="absolute inset-0 overflow-y-auto {{ $menang === 'bos' ? 'bg-[#C8443C]' : ($menang === 'karyawan' ? 'bg-[#1F7F78]' : 'bg-[#2B2D3A]') }} text-white" @if ($juara->isNotEmpty()) x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + r.height / 3) }, 300)" @endif>
            <div class="min-h-full grid place-items-center text-center p-5">
                <div class="w-full max-w-lg">
                    <div class="flex flex-wrap justify-center gap-3 mb-3">
                        @foreach ($juara as $j)
                            <div class="juara-umpet">@include('livewire.skd.partials.avatar', ['k' => $tokoh($j), 'ukuran' => 'w-16 h-16 sm:w-20 sm:h-20 text-3xl'])</div>
                        @endforeach
                    </div>
                    <h2 class="font-display text-3xl sm:text-4xl font-extrabold">{{ $juara->isEmpty() ? 'Nggak ada yang menang' : ($menang === 'bos' ? 'Bos ' . $juara->first()->nama . ' menang!' : $juara->pluck('nama')->join(', ', ' & ') . ' paling santai!') }}</h2>
                    <p class="mt-1 text-sm font-bold">Bos nangkep {{ $hasil['tangkap'] ?? 0 }} kali{{ $bos ? ' dari target ' . ($hasil['target'] ?? $target) : '' }}</p>
                    <ol class="mt-4 space-y-1.5 text-left">
                        @foreach ($urut as $id => $n)
                            <li class="flex items-center gap-3 rounded-xl bg-white text-charcoal-900 border-2 border-charcoal-900 px-3 py-1.5">
                                <span class="font-display font-extrabold w-5">{{ $loop->iteration }}</span>
                                @include('livewire.skd.partials.avatar', ['k' => $tokoh($orang($id)), 'ukuran' => 'w-8 h-8 text-base'])
                                <span class="flex-1 font-bold">{{ $orang($id)->nama }}</span>
                                <span class="text-xs font-bold text-stone-600">ketahuan {{ $catatan[$id]['kali'] ?? 0 }}×</span>
                                <span class="font-display text-xl font-extrabold tabular-nums">{{ $n }}</span>
                            </li>
                        @endforeach
                    </ol>
                    @if ($gelar->isNotEmpty())
                        <ul class="mt-3 space-y-1.5 text-sm font-bold text-left">
                            @foreach ($gelar as [$ikon, $judul, $nama, $n])
                                <li class="flex items-center gap-2 rounded-xl bg-black/25 px-3 py-1.5"><span>{{ $ikon }}</span><span class="flex-1">{{ $judul }}</span><span>{{ $nama }} ({{ $n }})</span></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    @elseif (! $ikut)
        <div class="absolute inset-0 grid place-items-center text-center p-6">
            <p class="font-display text-2xl font-extrabold">Lagi jam kerja, tunggu permainan berikutnya ya 💼</p>
        </div>
    @else
        <div id="bos-status" hidden data-s="{{ json_encode($status) }}"></div>
        <div wire:ignore wire:key="bs-dunia-{{ $data['mulai_at'] }}" class="absolute inset-0 select-none" x-data="ketahuanBos(@js($config))">
            <div class="absolute inset-0"><canvas x-ref="kanvas" class="block w-full h-full" aria-label="Kantor 3D"></canvas></div>

            @if ($sayaBos)
                {{-- Bos kerja di mejanya; karyawan di belakang cuma bayangan sampai dia menoleh --}}
                <div x-show="fase === 'kerja' && dekat" x-transition.opacity.duration.500ms class="absolute bottom-32 inset-x-3 flex justify-center pointer-events-none">
                    <div class="w-full max-w-sm rounded-2xl bg-white border-2 border-charcoal-900 px-3 py-2 text-charcoal-900">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-extrabold whitespace-nowrap">👂 Di belakang</span>
                            <div class="flex-1 h-4 rounded-full border-2 border-charcoal-900 bg-stone-200 overflow-hidden"><div class="h-full transition-all duration-300" :class="berisik > .6 ? 'bg-[#E8483F]' : berisik > .3 ? 'bg-[#F2A900]' : 'bg-[#46A05A]'" :style="`width: ${Math.max(4, berisik * 100)}%`"></div></div>
                        </div>
                        <p class="mt-0.5 text-xs font-bold text-center" x-text="berisik > .6 ? 'Rame banget, ada yang ngorok?' : berisik > .3 ? 'Kok kayak ada yang ngunyah…' : berisik > 0 ? 'Ada yang cekikikan' : 'Sunyi. Terlalu sunyi…'"></p>
                    </div>
                </div>
            @endif
            <div class="bingkai-bos" :class="{ awas: mode === 'awas', lihat: mode === 'lihat', kena: kedip }"></div>

            {{-- Atas: keadaan bos, waktu, skor --}}
            <div class="absolute top-2 sm:top-3 inset-x-2 sm:inset-x-3 flex items-start justify-between gap-2 pointer-events-none">
                <div class="rounded-2xl border-2 border-charcoal-900 px-2.5 sm:px-3 py-1.5 font-display font-extrabold text-sm sm:text-lg whitespace-nowrap transition-colors" :class="{ 'bg-[#8CE99A] text-charcoal-900': mode === 'aman', 'bg-[#FFD12E] text-charcoal-900': mode === 'awas', 'bg-[#E8483F] text-white': mode === 'lihat' }"
                     x-text="{{ $sayaBos ? "mode === 'lihat' ? '👀 Kelihatan semua!' : mode === 'awas' ? '🙄 Balik badan…' : '⌨️ Pura-pura sibuk'" : "mode === 'lihat' ? '👀 BOS LIHAT!' : mode === 'awas' ? '❗ Bos gerak!' : '😌 Aman'" }}"></div>
                <div class="flex items-stretch rounded-2xl border-2 border-charcoal-900 overflow-hidden text-white font-display font-extrabold tabular-nums shrink-0">
                    <div class="px-2 sm:px-3 py-1.5 text-base sm:text-xl" :class="sisa <= 20 && fase === 'kerja' ? 'bg-[#FFD666] text-charcoal-900' : 'bg-charcoal-900'" x-text="`${Math.floor(sisa / 60)}:${String(sisa % 60).padStart(2, '0')}`" aria-label="Sisa waktu"></div>
                    @if ($bos)<div class="bg-[#C8443C] px-2 sm:px-3 py-1.5 text-base sm:text-xl" aria-label="Tangkapan bos">😤 <span x-text="tangkap"></span>/{{ $target }}</div>@endif
                    @unless ($sayaBos)<div class="bg-[#1F7F78] px-2 sm:px-3 py-1.5 text-base sm:text-xl" aria-label="Poin aman kamu">💰 <span x-text="bank"></span></div>@endunless
                </div>
            </div>

            <div class="absolute inset-x-3 text-center pointer-events-none" :class="dekat ? 'bottom-52' : 'bottom-32'">
                <template x-if="pesan"><div class="pesan-umpet inline-block rounded-2xl border-2 border-charcoal-900 px-4 py-2 font-display font-extrabold text-base sm:text-lg text-charcoal-900" :class="{ 'bg-[#8CE99A]': nada === 'bagus', 'bg-[#FF9D92]': nada === 'jelek', 'bg-white': nada === 'info' }" x-text="pesan"></div></template>
            </div>

            {{-- Belum mulai --}}
            <div x-show="fase === 'siap'" x-transition.opacity.duration.400ms class="absolute inset-x-0 top-1/3 text-center pointer-events-none">
                <div class="inline-block mx-4 rounded-3xl {{ $sayaBos ? 'bg-[#C8443C]' : 'bg-[#1F7F78]' }} text-white border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] px-6 py-4">
                    <p class="font-display font-extrabold text-xl">{{ $sayaBos ? 'Kamu bosnya! 😤' : 'Kamu karyawan teladan 😇' }}</p>
                    <p class="font-display font-extrabold text-5xl tabular-nums" x-text="sisa"></p>
                    <p class="text-sm font-bold">{{ $sayaBos ? 'Tangkap ' . $target . ' kali buat menang' : 'Tahan tombol buat santai, lepas begitu bos gerak' }}</p>
                </div>
            </div>

            {{-- Tombol --}}
            <div class="absolute bottom-4 inset-x-3 flex items-end justify-center gap-2 sm:gap-3">
                @if ($sayaBos)
                    @foreach ($U::GERAK as $k => [$nama, $ikon])
                        <button type="button" @pointerdown.prevent="gerak('{{ $k }}')" :disabled="fase !== 'kerja' || tunggu.{{ $k }} > 0" class="tombol-umpet flex-1 max-w-44 h-24 rounded-3xl text-charcoal-900 disabled:bg-stone-400 {{ ['tengok' => 'bg-[#FF8A7A]', 'kilat' => 'bg-[#FFD12E]', 'palsu' => 'bg-white'][$k] }}">
                            <span class="block text-3xl leading-none">{{ $ikon }}</span>
                            <span class="block mt-1 font-display font-extrabold leading-tight" x-text="tunggu.{{ $k }} > 0 ? tunggu.{{ $k }} + ' dtk' : '{{ $nama }}'"></span>
                        </button>
                    @endforeach
                @else
                    @foreach ($U::SANTAI as $k => [$nama, $ikon, $poin])
                        <button type="button" @pointerdown.prevent="mulai('{{ $k }}', $event)" @pointerup="lepas()" @pointercancel="lepas()" @lostpointercapture="lepas()" @contextmenu.prevent :disabled="fase !== 'kerja' || dimarahi > 0"
                                class="tombol-umpet touch-none flex-1 max-w-44 h-24 rounded-3xl text-charcoal-900 disabled:bg-stone-400 {{ ['hp' => 'bg-[#9BE7F5]', 'ngemil' => 'bg-[#FFC078]', 'tidur' => 'bg-[#CDB8FF]'][$k] }}" :class="aktif === '{{ $k }}' && 'ditahan'">
                            <span class="block text-3xl leading-none">{{ $ikon }}</span>
                            <span class="block mt-1 font-display font-extrabold text-sm sm:text-base leading-tight" x-text="dimarahi ? 'Diomelin ' + dimarahi + ' dtk' : aktif === '{{ $k }}' ? (mode === 'aman' ? 'Lepas = aman' : 'LEPAS!') : 'Tahan: {{ $nama }}'"></span>
                            <span class="block text-xs font-bold">+{{ $poin }}/dtk</span>
                        </button>
                    @endforeach
                    @if (count($karyawan) > 1)
                        <button type="button" @pointerdown.prevent="lempar()" :disabled="fase !== 'kerja' || tunggu.lempar > 0 || dimarahi > 0" class="tombol-umpet shrink-0 w-16 sm:w-24 h-24 rounded-3xl bg-white text-charcoal-900 disabled:bg-stone-400">
                            <span class="block text-2xl sm:text-3xl leading-none">🗞️</span>
                            <span class="block mt-1 font-display font-extrabold text-xs sm:text-base leading-tight" x-text="tunggu.lempar > 0 ? tunggu.lempar + ' dtk' : 'Lempar'"></span>
                        </button>
                    @endif
                @endif
            </div>

            <div x-show="muat" class="absolute inset-0 grid place-items-center text-center bg-[#F3D9B8]"><p class="font-display font-extrabold text-xl text-charcoal-900">Absen dulu…</p></div>
            <div x-show="gagal" x-cloak class="absolute inset-0 grid place-items-center text-center p-6 bg-cream-50"><p class="font-bold">Browser ini nggak bisa nampilin 3D. Coba buka di Chrome / Safari terbaru, atau nyalain akselerasi hardware.</p></div>
        </div>
    @endif
</div>

@if ($host && ! $selesai)
    <div class="text-center mt-4">
        <button type="button" wire:click="lanjut" @if ($fase !== 'siap') wire:confirm="Akhiri permainan sekarang?" @endif class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">{{ $fase === 'siap' ? 'Mulai kerja sekarang' : 'Akhiri permainan' }}</button>
    </div>
@endif

</div>
{{-- Satu chat untuk semua orang; di HP pakai tombol chat melayang dari main.blade --}}
<aside class="hidden lg:block lg:sticky lg:top-28 lg:h-[calc(100vh-10rem)]">
    <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
</aside>
</div>
