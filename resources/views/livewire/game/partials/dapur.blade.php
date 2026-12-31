{{-- Dapur Kacau — dunia 3D di resources/js/components/dapur*.js (wire:ignore selama satu permainan); hasil & chat dirender di sini --}}
@php
    $U = \App\Support\Game\Dapur::class;
    $data = $room->data ?? [];
    $selesai = $room->status === 'selesai';
    $fase = $room->fase;
    $tim = $data['tim'] ?? [];
    $ikut = isset($tim[$saya->id]);
    $sayaTim = $tim[$saya->id] ?? null;
    $orang = fn ($id) => $pemain->firstWhere('id', $id);
    $W = [1 => ['bg' => 'bg-[#E8483F]', 'hex' => '#E8483F', 'muda' => 'bg-[#FFE3DE]'], 2 => ['bg' => 'bg-[#2F7DE1]', 'hex' => '#2F7DE1', 'muda' => 'bg-[#DEECFF]']];
    $hasil = $data['hasil'] ?? null;

    if ($ikut && ! $selesai) {
        $status = ['fase' => $fase, 'sisa' => max(0, round(now()->diffInMilliseconds($U::batas($room), false) / 1000, 1))];
        $pos = $U::posisi($room->id, array_keys($tim));
        $config = [
            'saya' => $saya->id, 'token' => $U::token($room, $saya->id), 'url' => route('game.dapur.gerak'), 'fase' => $fase,
            'ukuran' => $U::UKURAN, 'meja' => $U::meja(), 'halangan' => $U::halangan(), 'sekat' => $U::SEKAT, 'bahan' => $U::BAHAN, 'menu' => $U::MENU,
            'gosong' => $U::JEDA_GOSONG, 'lama' => $U::LAMA_PESANAN, 'denda' => $U::DENDA,
            'awal' => (object) collect($tim)->map(fn ($t, $id) => isset($pos[$id]) ? [$pos[$id]['x'], $pos[$id]['z'], $pos[$id]['a']] : [$t === 1 ? $U::MULAI[0] : $U::UKURAN[0] - $U::MULAI[0], $U::MULAI[1], 0])->all(),
            'orang' => (object) collect($tim)->filter(fn ($t, $id) => $id === $saya->id || ($orang($id) && ! $orang($id)->keluar))->map(function ($t, $id) use ($hewan, $orang, $tokoh, $saya) {
                $k = $tokoh($orang($id));

                return ['nama' => $id === $saya->id ? 'Kamu' : $orang($id)->nama, 'tim' => $t, 'hewan' => $hewan($orang($id)), 'foto' => $k['foto'], 'emoji' => $k['emoji']];
            })->all(),
        ];
    }
    $caraMain = [
        ['🧾', 'Pesanan muncul di atas layar. Dua tim dapat pesanan yang sama, tinggal siapa yang lebih cepat.'],
        ['🔪', 'Ayam, sayur, dan cabai dipotong dulu di talenan: taruh, lalu pencet berkali-kali.'],
        ['🔥', 'Nasi, mie, telur, dan ayam potong dimasak di kompor. Centang hijau = matang. Tanda seru merah = sebentar lagi gosong!'],
        ['🍽️', 'Ambil piring, satukan semua isinya, lalu bawa ke jendela antar warna timmu. Makin cepat, tipnya makin besar.'],
        ['🫧', 'Piring cuma ' . $U::JUMLAH_PIRING . '. Setelah diantar, piringnya balik kotor ke wastafel dan harus dicuci.'],
        ['🍌', 'Lewat celah di tengah kamu bisa masuk dapur lawan: nyolong bahan, atau naruh kulit pisang biar mereka kepeleset.'],
        ['🏆', 'Setelah ' . intdiv($U::WAKTU_MASAK, 60) . ' menit dapur tutup, skor terbanyak menang. Pesanan yang kelamaan kena −' . $U::DENDA . '.'],
    ];
@endphp

<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_19rem] lg:gap-5 lg:items-start">
<div class="min-w-0">

{{-- Tim & tombol cara main --}}
<div class="flex flex-wrap items-center gap-2 mb-3">
    @foreach ([1, 2] as $t)
        <div wire:key="dp-tim-{{ $t }}" class="{{ $W[$t]['bg'] }} text-white rounded-xl border-2 border-charcoal-900 pl-2.5 pr-1.5 py-1 flex items-center gap-1.5">
            <span class="text-xs font-extrabold">{{ $U::TIM[$t] }}</span>
            @foreach (collect($tim)->filter(fn ($q) => $q === $t)->keys()->map($orang)->filter() as $p)
                <span title="{{ $p->nama }}" @class(['rounded-full', 'ring-2 ring-white' => $p->id === $saya->id, 'opacity-40' => $p->keluar])>@include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-7 h-7 text-sm'])</span>
            @endforeach
        </div>
    @endforeach
    <div wire:ignore wire:key="dp-cara-{{ $data['mulai_at'] ?? '' }}" class="ml-auto" x-data="{ buka: false, kunci: 'dapur-cara-{{ $room->id }}', tutup() { this.buka = false; localStorage.setItem(this.kunci, 1) } }"
         x-init="buka = ! localStorage.getItem(kunci) && {{ $selesai ? 'false' : 'true' }}" @keydown.escape.window="tutup()">
        <button type="button" @click="buka = true" class="px-3 py-1.5 rounded-xl bg-white text-sm font-extrabold border-2 border-charcoal-900 shadow-[2px_2px_0_#1E1E1E]">❓ Cara main</button>
        <template x-teleport="body">
            <div x-show="buka" x-cloak x-transition.opacity class="fixed inset-0 z-[80] bg-black/60 grid place-items-center p-4" @click.self="tutup()">
                <div x-show="buka" x-transition.scale.90 class="w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-3xl bg-cream-50 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] p-6">
                    <h2 class="font-display text-3xl font-extrabold text-center">Cara main Dapur Kacau</h2>
                    <ul class="mt-5 space-y-3 text-sm font-semibold">
                        @foreach ($caraMain as [$ikon, $teks])
                            <li class="flex gap-3 items-start"><span class="shrink-0 text-2xl leading-none">{{ $ikon }}</span><span>{{ $teks }}</span></li>
                        @endforeach
                    </ul>
                    <p class="mt-4 text-xs font-bold text-stone-600">Komputer: WASD / panah buat jalan, Spasi buat semua aksi, Shift buat ngebut. HP: stik di kiri bawah, tombol di kanan bawah.</p>
                    <button type="button" @click="tutup()" class="mt-5 w-full py-3 rounded-2xl bg-[#FF7A3D] text-white font-display font-extrabold text-lg border-2 border-charcoal-900 shadow-[0_5px_0_#1E1E1E] active:translate-y-1 active:shadow-[0_1px_0_#1E1E1E]">Siap masak!</button>
                </div>
            </div>
        </template>
    </div>
</div>

<div class="panggung-umpet relative -mx-3 sm:-mx-5 lg:mx-0 rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden bg-[#FFD9B0]">
    @if ($selesai)
        @php
            $juara = ['1' => 1, '2' => 2][$room->isi('pemenang')] ?? null;
            $catatan = collect($hasil['catatan'] ?? []);
            $gelar = collect([['antar', '🛎️', 'Paling banyak ngantar'], ['potong', '🔪', 'Raja potong'], ['cuci', '🫧', 'Pahlawan cuci piring'], ['gosong', '🔥', 'Tukang gosong'], ['jatuh', '🍌', 'Langganan kepeleset']])
                ->map(function ($g) use ($catatan, $orang) {
                    $n = $catatan->max($g[0]);

                    return $n ? [$g[1], $g[2], $orang($catatan->search(fn ($c) => $c[$g[0]] === $n))?->nama, $n] : null;
                })->filter(fn ($g) => $g && $g[2]);
        @endphp
        <div class="absolute inset-0 overflow-y-auto {{ $juara ? $W[$juara]['bg'] : 'bg-[#2B2D3A]' }} text-white" @if ($juara) x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + r.height / 3) }, 300)" @endif>
            <div class="min-h-full grid place-items-center text-center p-5">
                <div class="w-full max-w-lg">
                    @if ($juara)
                        <div class="flex flex-wrap justify-center gap-3 mb-3">
                            @foreach (collect($tim)->filter(fn ($q) => $q === $juara)->keys()->map($orang)->filter() as $j)
                                <div class="juara-umpet">@include('livewire.skd.partials.avatar', ['k' => $tokoh($j), 'ukuran' => 'w-16 h-16 sm:w-20 sm:h-20 text-3xl'])</div>
                            @endforeach
                        </div>
                    @endif
                    <h2 class="font-display text-3xl sm:text-4xl font-extrabold">{{ $juara ? 'Tim ' . $U::TIM[$juara] . ' menang!' : 'Seri!' }}</h2>
                    <div class="mt-4 grid grid-cols-2 gap-3">
                        @foreach ([1, 2] as $t)
                            <div class="{{ $W[$t]['muda'] }} text-charcoal-900 rounded-2xl border-2 border-charcoal-900 p-3">
                                <div class="text-sm font-extrabold">Tim {{ $U::TIM[$t] }}</div>
                                <div class="font-display text-4xl font-extrabold tabular-nums">{{ $hasil['skor'][$t] ?? 0 }}</div>
                                <div class="text-xs font-bold">{{ $hasil['jadi'][$t] ?? 0 }} pesanan terkirim</div>
                            </div>
                        @endforeach
                    </div>
                    @if ($gelar->isNotEmpty())
                        <ul class="mt-4 space-y-1.5 text-sm font-bold text-left">
                            @foreach ($gelar as [$ikon, $judul, $nama, $n])
                                <li class="flex items-center gap-2 rounded-xl bg-black/20 px-3 py-1.5"><span>{{ $ikon }}</span><span class="flex-1">{{ $judul }}</span><span>{{ $nama }} ({{ $n }}×)</span></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    @elseif (! $ikut)
        <div class="absolute inset-0 grid place-items-center text-center p-6">
            <p class="font-display text-2xl font-extrabold">Dapurnya lagi ramai, tunggu permainan berikutnya ya 🍳</p>
        </div>
    @else
        <div id="dapur-status" hidden data-s="{{ json_encode($status) }}"></div>
        <div wire:ignore wire:key="dp-dunia-{{ $data['mulai_at'] }}" class="absolute inset-0 select-none" x-data="dapurKacau(@js($config))">
            <div class="absolute inset-0"><canvas x-ref="kanvas" class="block w-full h-full touch-none" aria-label="Dapur 3D dua tim"></canvas></div>

            {{-- Atas: pesanan, waktu, skor --}}
            <div class="absolute top-2 sm:top-3 inset-x-2 sm:inset-x-3 flex flex-col-reverse sm:flex-row items-start justify-between gap-2 pointer-events-none">
                <div class="flex gap-1 sm:gap-2 w-full sm:w-auto">
                    <template x-for="p in antri" :key="p[0]">
                        <div class="kartu-dapur w-[calc(25%-3px)] sm:w-32 rounded-xl bg-white border-2 border-charcoal-900 overflow-hidden text-center" :class="umur(p[2]) < .25 && 'gawat'">
                            <div class="h-2 bg-stone-200"><div class="h-full origin-left" :style="`transform: scaleX(${umur(p[2])}); background: ${umur(p[2]) > .5 ? '#46C46A' : umur(p[2]) > .25 ? '#FFB52E' : '#FF4B3E'}`"></div></div>
                            <div class="px-0.5 pt-1 text-[11px] sm:text-sm font-extrabold leading-none sm:leading-tight whitespace-nowrap" x-text="menu(p[1])[0]"></div>
                            <div class="flex justify-center gap-0.5 sm:gap-2 px-0.5 pt-0.5 sm:pt-0 pb-1">
                                <template x-for="j in menu(p[1])[1]" :key="j">
                                    <div class="leading-none"><div class="text-base sm:text-2xl leading-none" x-text="cfgIkon(j)"></div><div class="text-[9px] sm:text-xs mt-0.5 whitespace-nowrap" x-text="cara(j)"></div></div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
                <div class="self-end sm:self-auto flex items-stretch rounded-2xl border-2 border-charcoal-900 overflow-hidden text-white font-display font-extrabold tabular-nums shrink-0">
                    <div class="{{ $W[1]['bg'] }} px-3 py-1.5 text-xl" :class="tim === 1 && 'underline underline-offset-4'" x-text="skor[1]" aria-label="Skor Merah"></div>
                    <div class="px-3 py-1.5 text-xl" :class="sisa <= 20 && fase === 'masak' ? 'bg-[#FFD666] text-charcoal-900' : 'bg-charcoal-900'" x-text="`${Math.floor(sisa / 60)}:${String(sisa % 60).padStart(2, '0')}`" aria-label="Sisa waktu"></div>
                    <div class="{{ $W[2]['bg'] }} px-3 py-1.5 text-xl" :class="tim === 2 && 'underline underline-offset-4'" x-text="skor[2]" aria-label="Skor Biru"></div>
                </div>
            </div>

            <div class="absolute bottom-36 lg:bottom-28 inset-x-3 text-center pointer-events-none">
                <template x-if="pesan"><div class="pesan-umpet inline-block rounded-2xl border-2 border-charcoal-900 px-4 py-2 font-display font-extrabold text-base sm:text-lg text-charcoal-900" :class="{ 'bg-[#8CE99A]': nada === 'bagus', 'bg-[#FF9D92]': nada === 'jelek', 'bg-white': nada === 'info' }" x-text="pesan"></div></template>
            </div>

            {{-- Belum buka --}}
            <div x-show="fase === 'siap'" x-transition.opacity.duration.400ms class="absolute inset-x-0 top-1/3 text-center pointer-events-none">
                <div class="inline-block mx-4 rounded-3xl {{ $W[$sayaTim]['bg'] }} text-white border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] px-6 py-4">
                    <p class="font-display font-extrabold text-xl">Kamu Tim {{ $U::TIM[$sayaTim] }}, dapurmu di {{ $sayaTim === 1 ? 'kiri' : 'kanan' }}</p>
                    <p class="font-display font-extrabold text-5xl tabular-nums" x-text="sisa"></p>
                    <p class="text-sm font-bold">Bagi tugas dulu, siapa potong, siapa masak</p>
                </div>
            </div>

            <div x-ref="stik" @pointerdown.prevent="stikMulai($event)" @pointermove="stikGerak($event)" @pointerup="stikLepas()" @pointercancel="stikLepas()"
                 class="absolute left-4 bottom-4 w-28 h-28 rounded-full bg-charcoal-900/30 border-2 border-white/60 touch-none lg:opacity-60">
                <div class="absolute left-1/2 top-1/2 w-12 h-12 -ml-6 -mt-6 rounded-full bg-white border-2 border-charcoal-900 pointer-events-none" :style="`transform: translate(${stik.x * 34}px, ${stik.y * 34}px)`"></div>
            </div>
            <div class="absolute right-4 bottom-4 flex items-end gap-2">
                <button type="button" @pointerdown.prevent="ngebut()" :disabled="jeda > 0" class="tombol-umpet w-16 h-16 rounded-full bg-[#FFD666] font-display font-extrabold text-xs disabled:bg-stone-300">Ngebut</button>
                <button type="button" @pointerdown.prevent="aksi()" :disabled="! sasaran" class="tombol-umpet w-28 h-28 rounded-full bg-[#FF7A3D] text-white disabled:bg-stone-400 px-2">
                    <span class="block font-display font-extrabold text-lg leading-tight" x-text="sasaran || (fase === 'siap' ? 'Tunggu' : 'Dekati meja')"></span>
                </button>
            </div>

            <div x-show="muat" class="absolute inset-0 grid place-items-center text-center bg-[#FFD9B0]"><p class="font-display font-extrabold text-xl text-charcoal-900">Manasin kompor…</p></div>
            <div x-show="gagal" x-cloak class="absolute inset-0 grid place-items-center text-center p-6 bg-cream-50"><p class="font-bold">Browser ini nggak bisa nampilin 3D. Coba buka di Chrome / Safari terbaru, atau nyalain akselerasi hardware.</p></div>
        </div>
    @endif
</div>

@if ($host && ! $selesai)
    <div class="text-center mt-4">
        <button type="button" wire:click="lanjut" @if ($fase !== 'siap') wire:confirm="Tutup dapur sekarang?" @endif class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">{{ $fase === 'siap' ? 'Mulai masak sekarang' : 'Akhiri permainan' }}</button>
    </div>
@endif

</div>
<aside class="mt-6 lg:mt-0 lg:sticky lg:top-28" x-data="{ tab: @js($sayaTim ? 'tim' : 'semua') }">
    @if ($sayaTim)
        <div class="hidden lg:flex gap-1.5 mb-2">
            <button type="button" @click="tab = 'tim'" :class="tab === 'tim' ? '{{ $W[$sayaTim]['bg'] }} text-white' : 'bg-white'" class="flex-1 px-3 py-1.5 rounded-xl border-2 border-charcoal-900 text-sm font-extrabold">🔒 Tim {{ $U::TIM[$sayaTim] }}</button>
            <button type="button" @click="tab = 'semua'" :class="tab === 'semua' ? 'bg-charcoal-900 text-white' : 'bg-white'" class="flex-1 px-3 py-1.5 rounded-xl border-2 border-charcoal-900 text-sm font-extrabold">💬 Semua</button>
        </div>
        <div x-show="tab === 'tim'" class="lg:h-[calc(100vh-13rem)]">
            <livewire:game.obrolan :room-id="$room->id" :panel="true" :tim="$sayaTim" :key="'obrolan-tim-' . $room->id . '-' . $saya->id . '-' . $sayaTim" />
        </div>
    @endif
    <div x-show="tab === 'semua'" class="hidden lg:block lg:h-[calc(100vh-13rem)]">
        <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
    </div>
</aside>
</div>
