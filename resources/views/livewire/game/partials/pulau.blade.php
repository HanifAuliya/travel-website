{{-- Pulau Pasang — dunia 3D di resources/js/components/pulau*.js (wire:ignore per main); hasil dirender di sini --}}
@php
    $U = \App\Support\Game\Pulau::class;
    $data = $room->data ?? [];
    $selesai = $room->status === 'selesai';
    $urutan = $data['urutan'] ?? [];
    $ikut = in_array($saya->id, $urutan, true);
    $orang = fn ($id) => $pemain->firstWhere('id', $id);
    $namaOrang = fn ($id) => $id < 0 ? $U::namaBot($id) : ($orang($id)?->nama ?? 'Yang pergi');
    $hasil = $data['hasil'] ?? null;
    $info = $ikut && ! $selesai ? $U::info($room->id) : [];
    if ($info) {
        $status = ['main' => $data['mulai_at'], 'fase' => $room->fase];
        $config = $status + [
            'saya' => $saya->id, 'token' => $U::token($room, $saya->id), 'url' => route('game.pulau.gerak'), 'urutan' => $urutan, 'tim' => (object) $info['tim'], 'senjata' => $U::SENJATA, 'air' => $U::AIR, 'helm' => $U::HELM, 'maksTeh' => $U::MAKS_TEH, 'maksLempar' => $U::MAKS_LEMPAR,
            'muncul' => (object) $info['muncul'], 'hijau' => $info['hijau'], 'sekarang' => round(microtime(true), 3), 'posisi' => (object) array_map(fn ($p) => $p['p'], $U::posisi($room->id, $urutan)),
            'orang' => (object) collect($urutan)->mapWithKeys(fn ($id) => [$id => ['nama' => $namaOrang($id), 'hewan' => $id > 0 ? $hewan($orang($id)) : null, 'foto' => $id > 0 && $orang($id) ? $tokoh($orang($id))['foto'] : null]])->all(),
        ];
        $kawan = collect($info['tim'])->filter(fn ($n, $id) => $id !== $saya->id && $n === $info['tim'][$saya->id])->keys()->map($namaOrang)->join(' & ');
    }
    $caraMain = [
        ['☂️', 'Kamu terjun pakai payung. Arahkan ke rumah, warung, atau dermaga yang banyak barangnya.'],
        ['🌽', 'Injak barang buat ngambil. Muat dua senjata, pelurunya nggak habis tapi harus diisi ulang.'],
        ['🎯', 'Kena kepala lebih sakit. Tahan bidik biar tembakannya lebih rapat.'],
        ['🌊', 'Air laut naik lima kali. Yang kerendam darahnya berkurang, jadi terus naik ke mercusuar.'],
        ['🧋', 'Es teh nambah darah, helm panci nahan peluru, semak buat ngumpet.'],
        ['🐦', 'Kalau gugur kamu jadi burung camar dan bisa ngejatuhin satu kado buat siapa aja.'],
    ];
    $kunci = [['W A S D', 'jalan'], ['Mouse', 'membidik'], ['Klik kiri', 'tembak'], ['Klik kanan', 'bidik dekat'], ['Spasi', 'loncat'], ['R', 'isi peluru'], ['1 / 2', 'ganti senjata'], ['E', 'tukar senjata'], ['Q', 'minum es teh'], ['F', 'lempar petasan'], ['H', 'panduan ini']];
    $ikonSenjata = ['busa' => '🔫', 'jagung' => '🌽', 'semangka' => '🍉', 'jitu' => '🎯'];
@endphp

<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_19rem] lg:gap-5 lg:items-start">
<div class="min-w-0">
<div class="panggung-umpet relative -mx-3 sm:-mx-5 lg:mx-0 rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden bg-[#8FD3E8]">
    @if ($selesai)
        <div class="absolute inset-0 overflow-y-auto text-white bg-[#1E7F96]" x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + r.height / 3) }, 300)">
            <div class="min-h-full grid place-items-center text-center p-6"><div class="w-full max-w-md">
                <div class="juara-umpet inline-block text-7xl">🏖️</div>
                <h2 class="mt-3 font-display text-3xl sm:text-4xl font-extrabold">{{ collect($hasil['juara'] ?? [])->map($namaOrang)->join(' & ') ?: 'Nggak ada yang' }} menang!</h2>
                <p class="mt-1 font-semibold">Terakhir bertahan di Pulau Pasang</p>
                <ul class="mt-5 space-y-1.5 text-left font-bold">
                    @foreach ($hasil['urut'] ?? [] as $n => $id)@php $juara = in_array($id, $hasil['juara'] ?? [], true); @endphp<li @class(['flex items-center gap-3 rounded-xl px-3 py-1.5', 'bg-white text-charcoal-900' => $juara, 'bg-black/20' => ! $juara])><span class="w-6 text-center tabular-nums">{{ $juara ? '🏆' : $n + 1 }}</span><span class="flex-1">{{ $namaOrang($id) }}</span><span class="text-sm tabular-nums">💥 {{ $hasil['bunuh'][$id] ?? 0 }} · luka {{ (int) ($hasil['luka'][$id] ?? 0) }}</span></li>@endforeach
                </ul>
            </div></div>
        </div>
    @elseif (! $info)
        <div class="absolute inset-0 grid place-items-center text-center p-6 text-charcoal-900"><div><p class="font-display text-2xl font-extrabold">🏖️ Pulau Pasang</p><p class="mt-1 font-semibold">Mereka lagi rebutan pulau. Tunggu sampai selesai, ya</p></div></div>
    @else
        <div id="pulau-status" hidden data-s="{{ json_encode($status) }}"></div>
        <div wire:ignore wire:key="pp-dunia-{{ $data['mulai_at'] }}" class="absolute inset-0 select-none text-white" x-data="pulau(@js($config))">
            <div class="absolute inset-0"><canvas x-ref="kanvas" class="block w-full h-full touch-none" aria-label="Pulau tropis, 3D"></canvas></div>
            <div class="absolute inset-0 pointer-events-none" aria-hidden="true" :style="`box-shadow: inset 0 0 110px rgba(226,40,40,${Math.max(h.merah * .75, h.hidup && h.h < 30 ? .4 : 0)})`"></div>
            <div x-show="h.basah" x-cloak class="absolute inset-0 pointer-events-none" style="box-shadow: inset 0 0 120px rgb(20 130 190/.85)"></div>
            <div x-show="teropong" x-cloak class="absolute inset-0 pointer-events-none" style="background: radial-gradient(circle at center, transparent 0 34vmin, #101418 34.6vmin)"><div class="absolute left-1/2 inset-y-0 w-px bg-black/70"></div><div class="absolute top-1/2 inset-x-0 h-px bg-black/70"></div></div>

            {{-- bidikan, tanda kena, arah serangan --}}
            <div x-show="h.hidup && ! h.terjun && menang === null && ! panduan" class="absolute left-1/2 top-1/2 w-9 h-9 -ml-[18px] -mt-[18px] pointer-events-none"><svg viewBox="0 0 36 36" class="w-full h-full" fill="none" stroke-linecap="round"><g stroke="#1E1E1E" stroke-width="5"><path :d="h.bidik ? 'M18 9v4M18 23v4M9 18h4M23 18h4' : 'M18 4v6M18 26v6M4 18h6M26 18h6'"/></g><g :stroke="h.incar ? '#FF5C4D' : '#FFFFFF'" stroke-width="2.5"><path :d="h.bidik ? 'M18 9v4M18 23v4M9 18h4M23 18h4' : 'M18 4v6M18 26v6M4 18h6M26 18h6'"/></g><circle cx="18" cy="18" r="1.6" :fill="h.incar ? '#FF5C4D' : '#FFFFFF'"/></svg></div>
            <div x-show="kena" x-cloak class="absolute left-1/2 top-1/2 w-12 h-12 -ml-6 -mt-6 pointer-events-none"><svg viewBox="0 0 48 48" class="w-full h-full" :stroke="kena > 1 ? '#FF5C4D' : '#FFFFFF'" stroke-width="4" stroke-linecap="round"><path d="M8 8l8 8M40 8l-8 8M8 40l8-8M40 40l-8-8"/></svg></div>
            <div x-show="arahLuka !== null" x-cloak class="absolute left-1/2 top-1/2 w-56 h-56 -ml-28 -mt-28 pointer-events-none" :style="`transform:rotate(${arahLuka ?? 0}deg)`"><div class="absolute left-1/2 top-0 w-20 h-3 -ml-10 rounded-full bg-[#FF3B30]"></div></div>

            {{-- pojok kiri: sisa orang & kabar --}}
            <div class="absolute top-2 left-2 sm:top-3 sm:left-3 pointer-events-none max-w-[60%]">
                <div class="flex gap-1.5 text-sm font-extrabold tabular-nums"><span class="rounded-xl bg-[#14303A]/90 px-2.5 py-1">👥 Sisa <span x-text="h.sisa"></span></span><span class="rounded-xl bg-[#14303A]/90 px-2.5 py-1">💥 <span x-text="h.bunuh"></span></span></div>
                @if ($kawan)<p class="mt-1.5 rounded-xl bg-[#7DFF9A] text-charcoal-900 px-2.5 py-0.5 text-xs font-extrabold w-fit">Satu tim sama {{ $kawan }}</p>@endif
                <ol class="mt-1.5 space-y-1 text-xs font-bold"><template x-for="g in gugur" :key="g.n"><li class="w-fit rounded-lg px-2 py-0.5" :class="g.penting ? 'bg-[#FFD666] text-charcoal-900' : 'bg-[#14303A]/85'"><span x-text="g.oleh"></span> <span x-text="g.j"></span> <span x-text="g.siapa"></span></li></template></ol>
            </div>
            {{-- pojok kanan: peta & air --}}
            <div class="absolute top-2 right-2 sm:top-3 sm:right-3 flex flex-col items-end gap-1.5">
                <button type="button" @click="bukaPanduan()" class="rounded-xl bg-white text-charcoal-900 border-2 border-charcoal-900 px-2.5 py-1 text-xs font-extrabold">❓<span class="hidden sm:inline"> Cara main</span></button>
                <canvas x-ref="peta" width="248" height="248" :class="sentuh ? 'w-20 h-20' : 'w-32 h-32'" class="rounded-2xl border-2 border-charcoal-900 bg-[#2B90B0] pointer-events-none" aria-label="Peta kecil"></canvas>
            </div>
            <div x-show="h.air && menang === null" x-cloak class="absolute inset-x-0 text-center pointer-events-none" :class="sentuh ? 'top-2' : 'top-12 sm:top-3'"><p class="inline-block rounded-xl px-3 py-1 text-xs sm:text-sm font-extrabold tabular-nums" :class="h.naik ? 'bg-[#B3261E]' : 'bg-[#14303A]/90'">🌊 <span x-text="h.air"></span></p></div>

            <div class="absolute top-[17%] inset-x-3 text-center pointer-events-none"><template x-if="pesan"><div class="pesan-umpet inline-block rounded-2xl border-2 border-charcoal-900 px-4 py-2 font-display font-extrabold text-sm sm:text-lg text-charcoal-900" :class="{ 'bg-[#8CE99A]': nada === 'bagus', 'bg-[#FF9D92]': nada === 'jelek', 'bg-white': nada === 'info' }" x-text="pesan"></div></template></div>
            <div x-show="aba && ! panduan" class="absolute top-[26%] inset-x-3 text-center pointer-events-none"><p x-show="aba === 'siap'" class="inline-block rounded-2xl bg-[#14303A]/90 px-4 py-1.5 font-display font-extrabold text-base sm:text-xl text-[#FFE08A]">☂️ Terjun <span class="tabular-nums" x-text="Math.ceil(h.mulai)"></span> detik lagi</p><template x-for="t in aba !== 'siap' ? [aba] : []" :key="t"><p class="hitung-rantai font-display font-extrabold text-6xl sm:text-8xl" x-text="t"></p></template></div>
            <div x-show="putus" x-cloak class="absolute top-[40%] inset-x-0 text-center pointer-events-none"><span class="rounded-xl bg-red-600 px-4 py-2 font-extrabold">Koneksi putus, nyambung lagi…</span></div>
            <div x-show="menang !== null" x-cloak class="absolute top-1/3 inset-x-3 text-center pointer-events-none"><div class="pesan-umpet inline-block rounded-3xl border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] px-7 py-3 text-charcoal-900" :class="menang ? 'bg-[#FFD666]' : 'bg-white'"><p class="font-display text-3xl font-extrabold" x-text="menang ? '🏆 Kamu menang!' : juara + ' menang!'"></p></div></div>

            {{-- bawah: darah, senjata, bekal --}}
            <div x-show="menang === null" class="absolute bottom-3 inset-x-0 flex flex-col items-center gap-1.5 pointer-events-none">
                <button type="button" x-show="h.tukar && h.hidup" x-cloak @pointerdown.prevent.stop="pakai()" class="touch-none pointer-events-auto rounded-xl bg-white text-charcoal-900 border-2 border-charcoal-900 px-3 py-1.5 text-sm font-extrabold"><kbd x-show="! sentuh" class="mr-1.5 rounded-md bg-charcoal-900 text-white px-1.5 py-0.5 text-xs">E</kbd>Tukar sama <span x-text="h.tukar"></span></button>
                <div x-show="h.isi || h.minum" x-cloak class="w-44 rounded-xl bg-[#14303A]/90 px-3 py-1 text-xs font-extrabold text-center"><span x-text="h.minum ? 'Minum es teh' : 'Isi peluru'"></span><div class="mt-1 h-2 rounded-full bg-white/20 overflow-hidden"><div class="h-full bg-[#FFD666]" :style="`width:${(h.minum || h.isi) * 100}%`"></div></div></div>
                <div x-show="! h.hidup" x-cloak class="rounded-2xl bg-[#14303A]/90 px-4 py-2 text-center font-extrabold text-sm"><p>🐦 Nonton <span x-text="h.tonton"></span> · <span x-text="sentuh ? 'ketuk layar buat ganti' : 'klik buat ganti'"></span></p><p x-show="h.kado && ! sentuh" class="mt-0.5 text-[#FFE08A]"><kbd class="mr-1 rounded-md bg-white text-charcoal-900 px-1.5 py-0.5 text-xs">E</kbd>Jatuhin kado buat dia</p></div>
                <div x-show="h.hidup" class="bar-pulau flex items-end gap-1.5 text-charcoal-900">
                    <template x-for="(s, n) in h.sj" :key="n"><button type="button" @pointerdown.prevent.stop="ganti(n)" class="relative w-[5.5rem] sm:w-32 rounded-xl border-2 border-charcoal-900 px-2 py-1 text-left leading-tight pointer-events-auto" :class="s && n === h.slot ? 'bg-[#FFD666]' : 'bg-white/85'"><span class="block text-[11px] sm:text-xs font-extrabold truncate"><span x-text="s ? @js($ikonSenjata)[s.j] + ' ' : ''"></span><span x-text="s ? s.n : 'Kosong'" :class="! s && 'text-stone-500'"></span></span><span class="block text-sm font-extrabold tabular-nums" x-text="s ? s.a + ' / ' + s.m : (n + 1)"></span></button></template>
                    <div class="w-32 sm:w-52 order-first"><div x-show="h.helm > 0" class="mb-1 h-2.5 rounded-full border-2 border-charcoal-900 bg-white/50 overflow-hidden"><div class="h-full bg-[#9FB4C8]" :style="`width:${h.helm / {{ $U::HELM }} * 100}%`"></div></div><div class="relative h-7 rounded-xl border-2 border-charcoal-900 bg-[#14303A] overflow-hidden"><div class="h-full transition-[width] duration-150" :class="h.h > 50 ? 'bg-[#5CD67A]' : h.h > 25 ? 'bg-[#FFB03A]' : 'bg-[#FF5C4D]'" :style="`width:${h.h}%`"></div><span class="absolute inset-0 grid place-items-center text-sm font-extrabold tabular-nums text-white [text-shadow:0_1px_2px_#000]" x-text="h.h"></span></div></div>
                    <div x-show="! sentuh" class="flex gap-1.5 text-xs font-extrabold"><span class="rounded-xl border-2 border-charcoal-900 bg-white/85 px-2 py-1 text-center" :class="! h.teh && 'opacity-60'">🧋 <span class="tabular-nums" x-text="h.teh"></span><span class="block text-[10px]">Q</span></span><span class="rounded-xl border-2 border-charcoal-900 bg-white/85 px-2 py-1 text-center" :class="! h.lempar && 'opacity-60'">🧨 <span class="tabular-nums" x-text="h.lempar"></span><span class="block text-[10px]">F</span></span></div>
                </div>
            </div>
            <div x-show="! sentuh && ! terkunci && ! panduan && ! muat && menang === null && h.hidup" x-cloak class="absolute top-[60%] inset-x-0 text-center pointer-events-none"><span class="rounded-xl bg-white text-charcoal-900 border-2 border-charcoal-900 px-3 py-1.5 text-sm font-extrabold">Klik layar buat mulai membidik</span></div>

            {{-- HP --}}
            <div x-show="sentuh && menang === null && h.hidup" x-cloak x-ref="stik" @pointerdown.prevent="stikMulai($event)" @pointermove="stikGerak($event)" @pointerup="stikLepas()" @pointercancel="stikLepas()" class="absolute left-4 bottom-20 w-32 h-32 rounded-full bg-white/15 border-2 border-white/80 touch-none"><div class="absolute left-1/2 top-1/2 w-14 h-14 -ml-7 -mt-7 rounded-full bg-white border-2 border-charcoal-900 pointer-events-none" :style="`transform:translate(${stik.x * 38}px,${stik.y * 38}px)`"></div></div>
            <div x-show="sentuh && menang === null && h.hidup && ! h.terjun" x-cloak class="absolute right-3 bottom-16 w-56 h-44 pointer-events-none font-display font-extrabold text-xs text-charcoal-900 [&>button]:absolute [&>button]:pointer-events-auto [&>button]:touch-none">
                <button type="button" @pointerdown.prevent="apiMulai($event)" @pointermove="apiGerak($event)" @pointerup="apiLepas()" @pointercancel="apiLepas()" class="tombol-umpet right-14 bottom-0 w-24 h-24 rounded-full bg-[#FF8A6B] text-sm">Tembak</button>
                <button type="button" @pointerdown.prevent="loncat()" class="tombol-umpet right-0 bottom-0 w-14 h-14 rounded-full bg-[#FFD666]">Loncat</button>
                <button type="button" @pointerdown.prevent="bidik()" class="tombol-umpet right-0 bottom-16 w-14 h-14 rounded-full" :class="h.bidik ? 'bg-[#8CE99A]' : 'bg-white/90'">Bidik</button>
                <button type="button" @pointerdown.prevent="isi()" class="tombol-umpet left-0 bottom-0 w-14 h-14 rounded-full bg-white/90">Isi</button>
                <button type="button" x-show="h.teh" @pointerdown.prevent="minum()" class="tombol-umpet left-1 bottom-16 w-14 h-14 rounded-full bg-white/90">🧋 <span x-text="h.teh"></span></button>
                <button type="button" x-show="h.lempar" @pointerdown.prevent="petasan()" class="tombol-umpet left-[4.6rem] bottom-[6.4rem] w-14 h-14 rounded-full bg-white/90">🧨 <span x-text="h.lempar"></span></button>
            </div>
            <button x-show="sentuh && ! h.hidup && h.kado && menang === null" x-cloak type="button" @pointerdown.prevent="pakai()" class="tombol-umpet touch-none absolute right-4 bottom-20 w-24 h-24 rounded-full bg-[#FFD666] text-charcoal-900 font-display font-extrabold text-sm">🎁 Jatuhin</button>

            <div x-show="muat" class="absolute inset-0 grid place-items-center text-center bg-[#8FD3E8] text-charcoal-900"><div><div class="text-7xl juara-umpet">🏖️</div><p class="mt-2 font-display font-extrabold text-xl">Nyiapin pulaunya…</p></div></div>
            <div x-show="gagal" x-cloak class="absolute inset-0 grid place-items-center text-center p-6 bg-cream-50 text-charcoal-900"><p class="font-bold">Browser ini nggak bisa nampilin 3D. Coba buka di Chrome / Safari terbaru, atau nyalain akselerasi hardware.</p></div>

            <div x-show="panduan" x-cloak x-transition.opacity class="absolute inset-0 z-20 bg-black/60 overflow-y-auto" @click.self="tutupPanduan()">
                <div class="min-h-full grid place-items-center p-3" @click.self="tutupPanduan()"><div class="w-full max-w-3xl rounded-3xl bg-cream-50 text-charcoal-900 border-2 border-charcoal-900 p-4 sm:px-6">
                    <h2 class="font-display text-2xl font-extrabold text-center">Cara main Pulau Pasang</h2>
                    <p class="text-center font-extrabold text-[#1E7F96]">Jadi yang terakhir bertahan<span x-show="h.mulai > 0 && h.mulai < 60" x-text="`, terjun dalam ${Math.ceil(h.mulai)} detik`"></span></p>
                    <ul class="mt-3 grid sm:grid-cols-2 gap-x-6 gap-y-2.5 text-sm font-semibold">@foreach ($caraMain as [$ikon, $teks])<li class="flex gap-2.5 items-start"><span class="text-xl leading-none">{{ $ikon }}</span><span>{{ $teks }}</span></li>@endforeach</ul>
                    <div x-show="! sentuh" class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-1.5 text-xs font-bold">@foreach ($kunci as [$t, $g])<div class="flex items-center gap-1.5"><kbd class="shrink-0 rounded-md border-2 border-charcoal-900 bg-white px-1.5 py-0.5 font-extrabold">{{ $t }}</kbd><span>{{ $g }}</span></div>@endforeach</div>
                    <p x-show="sentuh" class="mt-3 text-sm font-semibold">Stik kiri buat jalan, geser layar buat membidik. Tombol Tembak bisa ditahan sambil digeser, dan bidikannya dibantu sedikit.</p>
                    <button type="button" @click="tutupPanduan()" class="mt-4 w-full py-3 rounded-2xl bg-[#1E7F96] text-white font-display font-extrabold text-lg border-2 border-charcoal-900 shadow-[0_5px_0_#1E1E1E] active:translate-y-1 active:shadow-[0_1px_0_#1E1E1E]">Siap!</button>
                </div></div>
            </div>
        </div>
    @endif
</div>

@if ($host && ! $selesai)
    <div class="text-center mt-3" x-data="{ yakin: false }" wire:key="pp-host-{{ $room->fase }}">
        <button type="button" x-show="! yakin" @click="yakin = true" class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">{{ $room->fase === 'main' ? 'Akhiri permainan' : 'Lihat hasil' }}</button>
        <span x-show="yakin" x-cloak class="inline-flex gap-2"><button type="button" wire:click="lanjut" class="px-4 py-1.5 rounded-xl bg-[#1E7F96] text-white border-2 border-charcoal-900 text-xs font-extrabold">Ya, lanjut</button><button type="button" @click="yakin = false" class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">Batal</button></span>
    </div>
@endif
</div>
<aside class="hidden lg:block lg:sticky lg:top-28 lg:h-[calc(100vh-11rem)]">
    <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
</aside>
</div>
