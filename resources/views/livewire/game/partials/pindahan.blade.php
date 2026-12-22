{{-- Pindahan Rumah — dunia 3D di resources/js/components/pindahan*.js (wire:ignore selama satu permainan); hasil & chat dirender di sini --}}
@php
    $U = \App\Support\Game\Pindahan::class;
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
            'saya' => $saya->id, 'tim' => $sayaTim, 'token' => $U::token($room, $saya->id), 'url' => route('game.pindahan.gerak'), 'fase' => $fase,
            'ukuran' => $U::UKURAN, 'tinggi' => $U::TINGGI, 'barang' => $U::BARANG, 'bentur' => $U::BENTUR, 'jatuh' => $U::JATUH,
            'tembok' => (object) [1 => $U::tembok(1), 2 => $U::tembok(2)], 'zona' => (object) [1 => $U::zona(1), 2 => $U::zona(2)], 'truk' => (object) [1 => $U::tembok(1)[12], 2 => $U::tembok(2)[12]],
            'awalBarang' => (object) collect([1, 2])->mapWithKeys(fn ($t) => [$t => array_map(fn ($b) => [$b['x'], $b['z'], $b['a']], $U::keadaan($room->id, $t)['barang'] ?? [])])->all(),
            'awal' => (object) collect($tim)->map(fn ($t, $id) => isset($pos[$id]) ? [$pos[$id]['x'], $pos[$id]['z'], $pos[$id]['a']] : [$t === 1 ? 2.4 : $U::UKURAN[0] - 2.4, 14, 0])->all(),
            'orang' => (object) collect($tim)->filter(fn ($t, $id) => $id === $saya->id || ($orang($id) && ! $orang($id)->keluar))->map(function ($t, $id) use ($orang, $tokoh, $saya) {
                $k = $tokoh($orang($id));

                return ['nama' => $id === $saya->id ? 'Kamu' : $orang($id)->nama, 'tim' => $t, 'foto' => $k['foto'], 'emoji' => $k['emoji']];
            })->all(),
        ];
    }
    $caraMain = [
        ['🛋️', 'Dua tim, dua rumah kembar. Gotong semua barang ke kotak kuning-hitam di belakang truk timmu.'],
        ['🙌', 'Dekati ujung barang lalu pencet Angkat. Minimal 2 orang baru keangkat, makin banyak makin ngebut.'],
        ['➡️', 'Semua harus jalan searah. Panah di kaki nunjukin arah dorongan tiap orang, jadi gampang lihat siapa yang nggak kompak.'],
        ['🔄', 'Mau muter? Orang di dua ujung jalan berlawanan ke samping, misalnya satu ke atas dan satu ke bawah.'],
        ['😱', 'Saling tarik bikin bar merah penuh, lalu barangnya jatuh (−' . $U::JATUH . '%). Kebentur kencang −' . $U::BENTUR . '%.'],
        ['🪜', 'Di tangga lebih gampang tegang. Kalau dilepas di tengah tangga, barangnya meluncur sampai bawah!'],
        ['🏆', 'Nilai barang ikut turun kalau lecet. Tim yang beres duluan dapat +' . $U::BONUS_DULUAN . ', lalu tim lain dikasih ' . $U::SISA_AKHIR . ' detik terakhir. Skor terbanyak menang.'],
    ];
@endphp

<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_19rem] lg:gap-5 lg:items-start">
<div class="min-w-0">

{{-- Tim & tombol cara main --}}
<div class="flex flex-wrap items-center gap-2 mb-3">
    @foreach ([1, 2] as $t)
        <div wire:key="pd-tim-{{ $t }}" class="{{ $W[$t]['bg'] }} text-white rounded-xl border-2 border-charcoal-900 pl-2.5 pr-1.5 py-1 flex items-center gap-1.5">
            <span class="text-xs font-extrabold">{{ $U::TIM[$t] }}</span>
            @foreach (collect($tim)->filter(fn ($q) => $q === $t)->keys()->map($orang)->filter() as $p)
                <span title="{{ $p->nama }}" @class(['rounded-full', 'ring-2 ring-white' => $p->id === $saya->id, 'opacity-40' => $p->keluar])>@include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-7 h-7 text-sm'])</span>
            @endforeach
        </div>
    @endforeach
    <div wire:ignore wire:key="pd-cara-{{ $data['mulai_at'] ?? '' }}" class="ml-auto" x-data="{ buka: false, kunci: 'pindahan-cara-{{ $room->id }}', tutup() { this.buka = false; localStorage.setItem(this.kunci, 1) } }"
         x-init="buka = ! localStorage.getItem(kunci) && {{ $selesai ? 'false' : 'true' }}" @keydown.escape.window="tutup()">
        <button type="button" @click="buka = true" class="px-3 py-1.5 rounded-xl bg-white text-sm font-extrabold border-2 border-charcoal-900 shadow-[2px_2px_0_#1E1E1E]">❓ Cara main</button>
        <template x-teleport="body">
            <div x-show="buka" x-cloak x-transition.opacity class="fixed inset-0 z-[80] bg-black/60 grid place-items-center p-4" @click.self="tutup()">
                <div x-show="buka" x-transition.scale.90 class="w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-3xl bg-cream-50 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] p-6">
                    <h2 class="font-display text-3xl font-extrabold text-center">Cara main Pindahan Rumah</h2>
                    <ul class="mt-5 space-y-3 text-sm font-semibold">
                        @foreach ($caraMain as [$ikon, $teks])
                            <li class="flex gap-3 items-start"><span class="shrink-0 text-2xl leading-none">{{ $ikon }}</span><span>{{ $teks }}</span></li>
                        @endforeach
                    </ul>
                    <p class="mt-4 text-xs font-bold text-stone-600">Komputer: WASD / panah buat jalan, Spasi buat angkat / lepas. HP: stik di kiri bawah, tombol di kanan bawah.</p>
                    <button type="button" @click="tutup()" class="mt-5 w-full py-3 rounded-2xl bg-[#7A5AF8] text-white font-display font-extrabold text-lg border-2 border-charcoal-900 shadow-[0_5px_0_#1E1E1E] active:translate-y-1 active:shadow-[0_1px_0_#1E1E1E]">Siap angkut!</button>
                </div>
            </div>
        </template>
    </div>
</div>

<div class="panggung-umpet relative -mx-3 sm:-mx-5 lg:mx-0 rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden bg-[#A9DDF5]">
    @if ($selesai)
        @php
            $juara = ['1' => 1, '2' => 2][$room->isi('pemenang')] ?? null;
            $catatan = collect($hasil['catatan'] ?? []);
            $gelar = collect([['gotong', '💪', 'Paling jauh menggotong', ' m'], ['kirim', '🚚', 'Paling banyak masuk truk', '×'], ['jatuh', '😱', 'Paling sering ngejatuhin', '×']])
                ->map(function ($g) use ($catatan, $orang) {
                    $n = $catatan->max($g[0]);

                    return round($n) > 0 ? [$g[1], $g[2], $orang($catatan->search(fn ($c) => $c[$g[0]] === $n))?->nama, round($n) . $g[3]] : null;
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
                                <div class="mt-1 flex flex-wrap justify-center gap-x-2 gap-y-0.5 text-xs font-bold">
                                    @foreach ($U::BARANG as $j => $b)
                                        <span @class(['opacity-30' => ! isset($hasil['barang'][$t][$j])])>{{ $b[1] }}{{ isset($hasil['barang'][$t][$j]) ? ' ' . $hasil['barang'][$t][$j] . '%' : '' }}</span>
                                    @endforeach
                                </div>
                                @if (($hasil['duluan'] ?? null) === $t)<div class="mt-1 text-xs font-extrabold">Beres duluan +{{ $U::BONUS_DULUAN }}</div>@endif
                            </div>
                        @endforeach
                    </div>
                    @if ($gelar->isNotEmpty())
                        <ul class="mt-4 space-y-1.5 text-sm font-bold text-left">
                            @foreach ($gelar as [$ikon, $judul, $nama, $n])
                                <li class="flex items-center gap-2 rounded-xl bg-black/20 px-3 py-1.5"><span>{{ $ikon }}</span><span class="flex-1">{{ $judul }}</span><span>{{ $nama }} ({{ $n }})</span></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    @elseif (! $ikut)
        <div class="absolute inset-0 grid place-items-center text-center p-6">
            <p class="font-display text-2xl font-extrabold">Lagi pada pindahan, tunggu permainan berikutnya ya 🛋️</p>
        </div>
    @else
        <div id="pindahan-status" hidden data-s="{{ json_encode($status) }}"></div>
        <div wire:ignore wire:key="pd-dunia-{{ $data['mulai_at'] }}" class="absolute inset-0 select-none" x-data="pindahanRumah(@js($config))">
            <div class="absolute inset-0"><canvas x-ref="kanvas" class="block w-full h-full touch-none" aria-label="Dua rumah 3D"></canvas></div>

            {{-- Atas: daftar barang, waktu, skor --}}
            <div class="absolute top-2 sm:top-3 inset-x-2 sm:inset-x-3 flex flex-col-reverse sm:flex-row items-start justify-between gap-2 pointer-events-none">
                <div class="flex gap-1 sm:gap-1.5">
                    @foreach ($U::BARANG as $j => [$namaBarang, $ikon])
                        <div title="{{ $namaBarang }}" class="w-12 sm:w-16 rounded-xl border-2 border-charcoal-900 text-center py-0.5 transition-colors" :class="terkirim('{{ $j }}') ? 'bg-[#8CE99A]' : 'bg-white'">
                            <div class="text-xl sm:text-2xl leading-tight">{{ $ikon }}</div>
                            <div class="text-[10px] sm:text-xs font-extrabold leading-tight tabular-nums" :class="! terkirim('{{ $j }}') && utuh('{{ $j }}') < 60 && 'text-red-600'" x-text="(terkirim('{{ $j }}') ? '✓ ' : '') + utuh('{{ $j }}') + '%'"></div>
                        </div>
                    @endforeach
                </div>
                <div class="self-end sm:self-auto flex items-stretch rounded-2xl border-2 border-charcoal-900 overflow-hidden text-white font-display font-extrabold tabular-nums shrink-0">
                    <div class="{{ $W[1]['bg'] }} px-3 py-1.5 text-xl" :class="tim === 1 && 'underline underline-offset-4'" x-text="skor[1]" aria-label="Skor Merah"></div>
                    <div class="px-3 py-1.5 text-xl" :class="sisa <= 20 && fase === 'angkut' ? 'bg-[#FFD666] text-charcoal-900' : 'bg-charcoal-900'" x-text="`${Math.floor(sisa / 60)}:${String(sisa % 60).padStart(2, '0')}`" aria-label="Sisa waktu"></div>
                    <div class="{{ $W[2]['bg'] }} px-3 py-1.5 text-xl" :class="tim === 2 && 'underline underline-offset-4'" x-text="skor[2]" aria-label="Skor Biru"></div>
                </div>
            </div>

            <div class="absolute bottom-36 lg:bottom-28 inset-x-3 text-center pointer-events-none">
                <template x-if="pesan"><div class="pesan-umpet inline-block rounded-2xl border-2 border-charcoal-900 px-4 py-2 font-display font-extrabold text-base sm:text-lg text-charcoal-900" :class="{ 'bg-[#8CE99A]': nada === 'bagus', 'bg-[#FF9D92]': nada === 'jelek', 'bg-white': nada === 'info' }" x-text="pesan"></div></template>
            </div>

            {{-- Belum buka --}}
            <div x-show="fase === 'siap'" x-transition.opacity.duration.400ms class="absolute inset-x-0 top-1/3 text-center pointer-events-none">
                <div class="inline-block mx-4 rounded-3xl {{ $W[$sayaTim]['bg'] }} text-white border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] px-6 py-4">
                    <p class="font-display font-extrabold text-xl">Kamu Tim {{ $U::TIM[$sayaTim] }}, rumahmu di {{ $sayaTim === 1 ? 'kiri' : 'kanan' }}</p>
                    <p class="font-display font-extrabold text-5xl tabular-nums" x-text="sisa"></p>
                    <p class="text-sm font-bold">Cari pasangan gotong dulu, sofa atau piano duluan?</p>
                </div>
            </div>

            <div x-ref="stik" @pointerdown.prevent="stikMulai($event)" @pointermove="stikGerak($event)" @pointerup="stikLepas()" @pointercancel="stikLepas()"
                 class="absolute left-4 bottom-4 w-28 h-28 rounded-full bg-charcoal-900/30 border-2 border-white/60 touch-none lg:opacity-60">
                <div class="absolute left-1/2 top-1/2 w-12 h-12 -ml-6 -mt-6 rounded-full bg-white border-2 border-charcoal-900 pointer-events-none" :style="`transform: translate(${stik.x * 34}px, ${stik.y * 34}px)`"></div>
            </div>
            <div class="absolute right-4 bottom-4 flex items-end gap-2">
                <div x-show="bawa && kurang > 0" x-cloak class="mb-2 rounded-2xl bg-charcoal-900/85 text-[#FFE14D] text-xs font-extrabold px-3 py-2">Panggil 1 orang lagi</div>
                <button type="button" @pointerdown.prevent="aksi()" :disabled="! sasaran" class="tombol-umpet w-28 h-28 rounded-full text-white disabled:bg-stone-400 px-2" :class="bawa ? 'bg-[#E8483F]' : 'bg-[#7A5AF8]'">
                    <span class="block font-display font-extrabold text-lg leading-tight" x-text="sasaran || (fase === 'siap' ? 'Tunggu' : 'Dekati barang')"></span>
                </button>
            </div>

            <div x-show="muat" class="absolute inset-0 grid place-items-center text-center bg-[#A9DDF5]"><p class="font-display font-extrabold text-xl text-charcoal-900">Nyalain truk…</p></div>
            <div x-show="gagal" x-cloak class="absolute inset-0 grid place-items-center text-center p-6 bg-cream-50"><p class="font-bold">Browser ini nggak bisa nampilin 3D. Coba buka di Chrome / Safari terbaru, atau nyalain akselerasi hardware.</p></div>
        </div>
    @endif
</div>

@if ($host && ! $selesai)
    <div class="text-center mt-4">
        <button type="button" wire:click="lanjut" @if ($fase !== 'siap') wire:confirm="Akhiri permainan sekarang?" @endif class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">{{ $fase === 'siap' ? 'Mulai angkut sekarang' : 'Akhiri permainan' }}</button>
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
