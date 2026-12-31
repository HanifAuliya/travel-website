{{-- Senter Terakhir — dunia 3D di resources/js/components/senter*.js (wire:ignore per main); hasil dirender di sini --}}
@php
    $U = \App\Support\Game\Senter::class;
    $P = \App\Support\Game\SenterPeta::class;
    $data = $room->data ?? [];
    $selesai = $room->status === 'selesai';
    $urutan = $data['urutan'] ?? [];
    $peta = $P::PETA[$data['peta']];
    $ikut = in_array($saya->id, $urutan, true);
    $orang = fn ($id) => $pemain->firstWhere('id', $id);
    $hasil = $data['hasil'] ?? null;
    $jadiHantu = ($data['hantu'] ?? 0) === $saya->id;
    if ($ikut && ! $selesai) {
        $info = $U::info($room->id);
        $status = ['main' => $data['mulai_at'], 'fase' => $room->fase];
        $config = $status + [
            'saya' => $saya->id, 'hantu' => $data['hantu'], 'token' => $U::token($room, $saya->id), 'url' => route('game.senter.gerak'), 'peta' => $data['peta'], 'denah' => $P::denah($data['peta']), 'kotak' => $P::KOTAK, 'titikBat' => $P::titik($data['peta'], 'b'),
            'urutan' => $urutan, 'muncul' => (object) ($info['muncul'] ?? array_fill_keys($urutan, [0, 0])), 'waktu' => $U::WAKTU, 'bangun' => $U::BANGUN, 'hijau' => $info['hijau'] ?? microtime(true), 'sekarang' => round(microtime(true), 3), 'posisi' => $U::posisi($room->id, [$saya->id])[$saya->id] ?? null,
            'orang' => (object) collect($urutan)->filter(fn ($id) => $orang($id))->mapWithKeys(fn ($id) => [$id => ['nama' => $id === $saya->id ? 'Kamu' : $orang($id)->nama, 'hewan' => $hewan($orang($id)), 'foto' => $tokoh($orang($id))['foto']]])->all(),
        ];
    }
    $caraMain = [
        ['👻', 'Satu orang jadi hantu yang nggak kelihatan. Yang lain bawa senter. Hantunya gantian tiap main.'],
        ['🔦', 'Hantu cuma kelihatan kalau kena cahaya. Selama kesorot dia melambat, nggak bisa nerkam, dan nyawanya berkurang.'],
        ['🔋', 'Senter boros baterai. Matikan buat ngisi pelan-pelan, atau cari baterai hijau.'],
        ['💓', 'Senter berkedip dan pinggir layar memerah tandanya hantu lagi dekat.'],
        ['🤝', 'Ada yang pingsan? Berdiri di sebelahnya ' . $U::BANGUN . ' detik buat bangunkan dia.'],
        ['🌅', 'Orang menang kalau nyawa hantu habis atau bertahan ' . intdiv($U::WAKTU, 60) . ' menit sampai pagi. Hantu menang kalau semuanya pingsan.'],
    ];
    $kunci = [['W A S D', 'jalan'], ['Mouse', 'arahkan senter'], ['Klik / Spasi', 'senter / terkam'], ['Shift', 'hantu ngebut'], ['Esc', 'lepas mouse'], ['H', 'panduan ini']];
@endphp

<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_19rem] lg:gap-5 lg:items-start">
<div class="min-w-0">
<div class="panggung-umpet relative -mx-3 sm:-mx-5 lg:mx-0 rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden bg-[#15183A]">
    @if ($selesai)
        @php $hantuMenang = ($hasil['usai'] ?? '') === 'hantu'; $tukangHantu = $orang($data['hantu'] ?? 0); @endphp
        <div class="absolute inset-0 overflow-y-auto text-white {{ $hantuMenang ? 'bg-[#3B3A78]' : 'bg-[#A35A1F]' }}" x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + r.height / 3) }, 300)">
            <div class="min-h-full grid place-items-center text-center p-6"><div class="w-full max-w-md">
                <div class="juara-umpet inline-block text-7xl">{{ $hantuMenang ? '👻' : '🌅' }}</div>
                <h2 class="mt-3 font-display text-3xl sm:text-4xl font-extrabold">{{ $hantuMenang ? 'Hantunya menang!' : 'Orang-orangnya selamat!' }}</h2>
                <p class="mt-1 font-semibold">{{ $hantuMenang ? 'Semuanya pingsan.' : (($hasil['usai'] ?? '') === 'orang' ? 'Hantunya habis kena senter.' : 'Berhasil bertahan sampai pagi.') }} {{ $peta['emoji'] }} {{ $peta['nama'] }}</p>
                <ul class="mt-5 space-y-1.5 text-left font-bold">
                    <li class="flex items-center gap-3 rounded-xl px-3 py-1.5 bg-white text-charcoal-900"><span class="text-xl">👻</span><span class="flex-1">{{ $tukangHantu?->nama }}</span><span>nerkam {{ array_sum($hasil['tangkap'] ?? []) }}×</span></li>
                    @foreach (array_diff($urutan, [$data['hantu'] ?? 0]) as $id)<li class="flex items-center gap-3 rounded-xl px-3 py-1.5 bg-black/20"><span class="text-xl">{{ in_array($id, $hasil['jatuh'] ?? []) ? '😵' : '🔦' }}</span><span class="flex-1">{{ $orang($id)?->nama }}</span><span class="text-sm">pingsan {{ $hasil['tangkap'][$id] ?? 0 }}×, nolong {{ $hasil['nolong'][$id] ?? 0 }}×</span></li>@endforeach
                </ul>
            </div></div>
        </div>
    @elseif (! $ikut)
        <div class="absolute inset-0 grid place-items-center text-center p-6 text-white"><div><p class="font-display text-2xl font-extrabold">{{ $peta['emoji'] }} {{ $peta['nama'] }}</p><p class="mt-1 font-semibold">Mereka lagi dikejar hantu, sebentar lagi selesai</p></div></div>
    @else
        <div id="senter-status" hidden data-s="{{ json_encode($status) }}"></div>
        <div wire:ignore wire:key="sn-dunia-{{ $data['mulai_at'] }}" class="absolute inset-0 select-none text-white" x-data="senter(@js($config))">
            <div class="absolute inset-0"><canvas x-ref="kanvas" class="block w-full h-full touch-none" aria-label="{{ $peta['nama'] }} yang gelap, 3D"></canvas></div>
            <div class="absolute inset-0 pointer-events-none" aria-hidden="true" :class="h.dekat > .15 && 'detak-umpet-tepi'" :style="`box-shadow: inset 0 0 ${60 + h.dekat * 90}px rgba(220,30,50,${h.dekat * .85})`"></div>
            <div x-show="hantu && h.tersorot" x-cloak class="absolute inset-0 pointer-events-none" style="box-shadow: inset 0 0 110px rgb(255 190 70 / .85)"></div>

            <div class="absolute top-2 left-2 sm:top-3 sm:left-3 pointer-events-none w-40 sm:w-52">
                <div class="rounded-xl bg-[#22242E]/90 px-3 py-1.5"><div class="flex justify-between text-xs font-extrabold"><span>👻 {{ $jadiHantu ? 'Nyawamu' : 'Nyawa hantu' }}</span><span class="tabular-nums" x-text="Math.ceil(h.nyawa)"></span></div><div class="mt-1 h-2.5 rounded-full bg-white/20 overflow-hidden"><div class="h-full transition-all duration-200" :style="`background:#B9A6FF;width:${h.nyawa}%`"></div></div></div>
                <ol class="mt-1.5 space-y-1 text-xs font-bold"><template x-for="d in h.daftar" :key="d[0]"><li class="flex items-center gap-1.5 rounded-lg bg-[#22242E]/90 px-2 py-0.5 w-fit"><span class="w-2.5 h-2.5 rounded-full" :style="`background:${d[2]}`"></span><span x-text="d[1]"></span><span x-show="d[3]" class="text-[#FF9D92]">pingsan</span></li></template></ol>
            </div>
            <div class="absolute top-2 right-2 sm:top-3 sm:right-3 flex items-center gap-1.5"><button type="button" @click="bukaPanduan()" class="rounded-xl bg-white text-charcoal-900 border-2 border-charcoal-900 px-2.5 py-1 text-xs font-extrabold">❓<span class="hidden sm:inline"> Cara main</span></button><div class="rounded-xl px-2.5 py-1 font-display font-extrabold text-lg leading-none tabular-nums bg-[#22242E]" x-text="h.mulai > 0 ? 'Siap' : '🌅 ' + waktu(h.sisa)"></div></div>

            <div class="absolute top-[24%] sm:top-16 inset-x-3 text-center pointer-events-none"><template x-if="pesan"><div class="pesan-umpet inline-block rounded-2xl border-2 border-charcoal-900 px-4 py-2 font-display font-extrabold text-sm sm:text-lg text-charcoal-900" :class="{ 'bg-[#8CE99A]': nada === 'bagus', 'bg-[#FF9D92]': nada === 'jelek', 'bg-white': nada === 'info' }" x-text="pesan"></div></template></div>
            <div x-show="aba && ! panduan" class="absolute top-[26%] inset-x-3 text-center pointer-events-none"><p class="inline-block rounded-2xl bg-[#22242E]/90 px-5 py-2 font-display font-extrabold text-lg sm:text-2xl {{ $jadiHantu ? 'text-[#C9BBFF]' : 'text-[#FFE08A]' }}">{{ $jadiHantu ? '👻 Kamu hantunya! Terkam semua orang' : '🔦 Kamu bawa senter. Hantunya ' . ($orang($data['hantu'])?->nama ?? '') }}</p><template x-for="t in aba !== 'siap' ? [aba] : []" :key="t"><p class="hitung-rantai font-display font-extrabold text-7xl sm:text-8xl" x-text="t"></p></template></div>
            <div x-show="putus" x-cloak class="absolute top-1/2 inset-x-0 text-center pointer-events-none"><span class="rounded-xl bg-red-600 px-4 py-2 font-extrabold">Koneksi putus, nyambung lagi…</span></div>
            <div x-show="usai" x-cloak class="absolute bottom-10 inset-x-3 text-center pointer-events-none"><div class="pesan-umpet inline-block rounded-3xl border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] px-7 py-3 bg-[#FFD666] text-charcoal-900"><p class="font-display text-3xl font-extrabold" x-text="usai === 'hantu' ? '👻 Hantunya menang!' : usai === 'orang' ? '🔦 Hantunya habis!' : '🌅 Sudah pagi, kalian selamat!'"></p><p class="font-bold" x-text="(usai === 'hantu') === hantu ? 'Kamu menang!' : 'Kamu kalah'"></p></div></div>
            <div x-show="! hantu && (h.jatuh || h.nolong > 0) && ! usai" x-cloak class="absolute bottom-52 lg:bottom-24 inset-x-0 text-center pointer-events-none"><div class="inline-block w-64 rounded-2xl border-2 border-charcoal-900 bg-white text-charcoal-900 px-4 py-2 font-extrabold text-sm"><span x-text="h.jatuh ? (h.tolong > 0 ? 'Lagi dibangunkan…' : 'Kamu pingsan. Tunggu teman datang') : 'Tetap di sini, dia hampir bangun…'"></span><div class="mt-1 h-2.5 rounded-full bg-charcoal-900/15 overflow-hidden"><div class="h-full" :style="`background:#2F9C55;width:${(h.jatuh ? h.tolong : h.nolong) * 100}%`"></div></div></div></div>

            @if ($jadiHantu)
                <div x-show="! sentuh && ! usai" class="absolute bottom-4 inset-x-0 flex justify-center gap-3 pointer-events-none">@foreach ([['terkam', 'Terkam', 'Klik', '#FF9D92'], ['kabur', 'Ngebut', 'Shift', '#B9A6FF']] as [$k, $n, $t, $w])<div class="w-40 whitespace-nowrap rounded-xl bg-[#22242E]/90 px-3 py-1.5 text-xs font-bold" :class="h.{{ $k }} < 1 && 'opacity-75'"><div class="flex justify-between"><span>{{ $n }}</span><kbd class="font-extrabold text-[#FFD666]">{{ $t }}</kbd></div><div class="mt-1 h-2 rounded-full bg-white/20 overflow-hidden"><div class="h-full" :style="`background:{{ $w }};width:${h.{{ $k }} * 100}%`"></div></div></div>@endforeach</div>
            @else
                <div x-show="! usai && ! h.jatuh" class="absolute bottom-4 inset-x-0 flex justify-center pointer-events-none"><div class="w-52 rounded-xl bg-[#22242E]/90 px-3 py-1.5 text-xs font-bold"><div class="flex justify-between whitespace-nowrap"><span x-text="h.nyala ? '🔦 Senter nyala' : '🔦 Senter mati'"></span><span x-show="! sentuh"><kbd class="font-extrabold text-[#FFD666]">Klik</kbd></span></div><div class="mt-1 h-3 rounded-full bg-white/20 overflow-hidden"><div class="h-full" :style="`background:${h.bat < 25 ? '#FF7A6B' : '#8CE99A'};width:${h.bat}%`"></div></div></div></div>
            @endif
            <div x-show="! sentuh && ! terkunci && ! panduan && ! muat && ! usai" x-cloak class="absolute bottom-[4.75rem] inset-x-0 text-center pointer-events-none"><span class="rounded-xl bg-white text-charcoal-900 border-2 border-charcoal-900 px-3 py-1.5 text-sm font-extrabold">Klik layar buat menengok pakai mouse</span></div>

            {{-- HP --}}
            <div x-show="sentuh && ! usai" x-cloak x-ref="stik" @pointerdown.prevent="stikMulai($event)" @pointermove="stikGerak($event)" @pointerup="stikLepas()" @pointercancel="stikLepas()" class="absolute left-3 bottom-20 w-32 h-32 rounded-full bg-white/10 border-2 border-white/70 touch-none"><div class="absolute left-1/2 top-1/2 w-14 h-14 -ml-7 -mt-7 rounded-full bg-white border-2 border-charcoal-900 pointer-events-none" :style="`transform:translate(${stik.x * 38}px,${stik.y * 38}px)`"></div></div>
            <div x-show="sentuh && ! usai" x-cloak class="absolute right-3 bottom-24 flex items-end gap-2">@if ($jadiHantu)<button type="button" @pointerdown.prevent="kabur()" class="tombol-umpet touch-none w-[4.75rem] h-[4.75rem] rounded-full bg-[#B9A6FF] text-charcoal-900 font-display font-extrabold text-sm" :class="h.kabur < 1 && 'opacity-50'">Ngebut</button>@endif<button type="button" @pointerdown.prevent="pakai()" class="tombol-umpet touch-none w-24 h-24 rounded-full font-display font-extrabold text-lg {{ $jadiHantu ? 'bg-[#C2416B]' : 'bg-[#FFD666] text-charcoal-900' }}">{{ $jadiHantu ? 'Terkam' : 'Senter' }}</button></div>

            <div x-show="muat" class="absolute inset-0 grid place-items-center text-center bg-[#15183A]"><div><div class="text-7xl juara-umpet">🔦</div><p class="mt-2 font-display font-extrabold text-xl">Matiin lampunya…</p></div></div>
            <div x-show="gagal" x-cloak class="absolute inset-0 grid place-items-center text-center p-6 bg-cream-50 text-charcoal-900"><p class="font-bold">Browser ini nggak bisa nampilin 3D. Coba buka di Chrome / Safari terbaru, atau nyalain akselerasi hardware.</p></div>

            <div x-show="panduan" x-cloak x-transition.opacity class="absolute inset-0 z-20 bg-black/60 overflow-y-auto" @click.self="tutupPanduan()">
                <div class="min-h-full grid place-items-center p-3" @click.self="tutupPanduan()"><div class="w-full max-w-3xl rounded-3xl bg-cream-50 text-charcoal-900 border-2 border-charcoal-900 p-4 sm:px-6">
                    <h2 class="font-display text-2xl font-extrabold text-center">Cara main Senter Terakhir</h2>
                    <p class="text-center font-extrabold text-[#3B3A78]">{{ $jadiHantu ? 'Kamu jadi hantunya' : 'Kamu bawa senter' }}<span x-show="h.mulai > 0 && h.mulai < 60" x-text="`, mulai dalam ${Math.ceil(h.mulai)} detik`"></span></p>
                    <ul class="mt-3 grid sm:grid-cols-2 gap-x-6 gap-y-2.5 text-sm font-semibold">@foreach ($caraMain as [$ikon, $teks])<li class="flex gap-2.5 items-start"><span class="text-xl leading-none">{{ $ikon }}</span><span>{{ $teks }}</span></li>@endforeach</ul>
                    <div x-show="! sentuh" class="mt-4 grid grid-cols-2 sm:grid-cols-3 gap-1.5 text-xs font-bold">@foreach ($kunci as [$t, $g])<div class="flex items-center gap-1.5"><kbd class="shrink-0 rounded-md border-2 border-charcoal-900 bg-white px-1.5 py-0.5 font-extrabold">{{ $t }}</kbd><span>{{ $g }}</span></div>@endforeach</div>
                    <p x-show="sentuh" class="mt-3 text-sm font-semibold">Stik kiri buat jalan dan belok, geser layar buat mengarahkan senter, tombol kanan buat nyalakan senter atau nerkam.</p>
                    <button type="button" @click="tutupPanduan()" class="mt-4 w-full py-3 rounded-2xl bg-[#3B3A78] text-white font-display font-extrabold text-lg border-2 border-charcoal-900 shadow-[0_5px_0_#1E1E1E] active:translate-y-1 active:shadow-[0_1px_0_#1E1E1E]">Siap!</button>
                </div></div>
            </div>
        </div>
    @endif
</div>

@if ($host && ! $selesai)
    <div class="text-center mt-3" x-data="{ yakin: false }" wire:key="sn-host-{{ $room->fase }}">
        <button type="button" x-show="! yakin" @click="yakin = true" class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">{{ $room->fase === 'main' ? 'Akhiri permainan' : 'Lihat hasil' }}</button>
        <span x-show="yakin" x-cloak class="inline-flex gap-2"><button type="button" wire:click="lanjut" class="px-4 py-1.5 rounded-xl bg-[#3B3A78] text-white border-2 border-charcoal-900 text-xs font-extrabold">Ya, lanjut</button><button type="button" @click="yakin = false" class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">Batal</button></span>
    </div>
@endif
</div>
<aside class="hidden lg:block lg:sticky lg:top-28 lg:h-[calc(100vh-11rem)]">
    <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
</aside>
</div>
