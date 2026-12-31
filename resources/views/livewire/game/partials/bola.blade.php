{{-- Bola Gelinding — dunia 3D di resources/js/components/bola*.js (wire:ignore per babak); hasil dirender di sini --}}
@php
    $U = \App\Support\Game\Bola::class;
    $P = \App\Support\Game\BolaPeta::class;
    $data = $room->data ?? [];
    $selesai = $room->status === 'selesai';
    $urutan = $data['urutan'] ?? [];
    $peta = $P::satu($data['peta']);
    $kunciMode = $data['mode'] ?? 'petualangan';
    $mode = $U::MODE[$kunciMode];
    $arena = $kunciMode === 'arena';
    $tualang = $kunciMode === 'petualangan';
    $babak = ($data['babak'] ?? 0) + 1;
    $level = fn ($p) => ($n = $P::level($p)) ? "Level $n: " : '';
    $berpacu = in_array($kunciMode, $U::BERPACU, true);
    $ikut = in_array($saya->id, $urutan, true);
    $orang = fn ($id) => $pemain->firstWhere('id', $id);
    $hasil = $data['hasil'] ?? null;
    $poin = $data['poin'] ?? [];
    $detik = fn ($d) => sprintf('%d:%04.1f', intdiv((int) $d, 60), fmod($d, 60));
    $main = ! $selesai && $room->fase === 'main';
    if ($ikut && $main) {
        $info = $U::info($room->id);
        $status = ['main' => $data['mulai_at'], 'fase' => $room->fase];
        $config = $status + [
            'saya' => $saya->id, 'token' => $U::token($room, $saya->id), 'url' => route('game.bola.gerak'), 'mode' => $kunciMode, 'peta' => $data['peta'], 'urutan' => $urutan, 'lama' => $U::lamanya($kunciMode), 'jatah' => $berpacu ? [$P::jatah($data['peta'])[0] + ($info['bonus'][$saya->id] ?? 0), $P::jatah($data['peta'])[1]] : [999, 0],
            'hijau' => $info['hijau'] ?? microtime(true), 'sekarang' => round(microtime(true), 3), 'posisi' => $U::posisi($room->id, [$saya->id])[$saya->id] ?? null,
            'orang' => (object) collect($urutan)->filter(fn ($id) => $orang($id))->mapWithKeys(fn ($id) => [$id => ['nama' => $id === $saya->id ? 'Kamu' : $orang($id)->nama, 'hewan' => $hewan($orang($id)), 'foto' => $tokoh($orang($id))['foto']]])->all(),
        ];
    }
    $caraMain = array_merge([
        ['🔮', 'Bolamu berbobot: makin kencang makin susah direm. Lepas tombol sebelum belokan.'],
        ['⚡', 'Ngebut sebentar ke arah jalanmu, terus tunggu tenaganya penuh lagi.'],
    ], $arena ? [
        ['💥', 'Seruduk lawan sampai jatuh dari panggung. Tiap lawan yang jatuh gara-gara kamu = 1 poin.'],
        ['🟡', 'Tiang bulat memantulkan bola. Pakai buat menjebak lawan, tapi awas kamu sendiri yang mental.'],
        ['🔄', 'Jatuh nggak langsung kalah, kamu muncul lagi. Poin terbanyak dalam ' . intdiv($U::WAKTU_ARENA, 60) . ' menit menang.'],
    ] : [
        ['💔', 'Jatuh bikin bolamu pecah, terus kamu muncul lagi di titik simpan terakhir.'],
        ['🧲', 'Jalan ungu itu magnet, bolamu nempel walau terbalik. Tahan maju biar nggak melorot.'],
        ['🌀', 'Lubang corong menuju pipa di bawahnya, pipa hijau menyedot ke atas, meriam menembakkanmu ke seberang.'],
        ['🟢', 'Papan hijau melontarkan bola, papan panah kuning bikin ngebut.'],
        $kunciMode === 'waktu' ? ['⏱️', 'Waktumu terus habis. Tiap titik simpan menambah detik. Yang finis duluan atau paling jauh menang.'] : ($tualang ? ['⏱️', 'Waktumu terus habis, titik simpan menambah detik. Finis ke-1 dapat 10 poin, ke-2 dapat 8, dst. Kalau kehabisan waktu, kamu tetap ikut level berikutnya.'] : ['🏁', 'Yang pertama sampai garis finis menang.']),
    ]);
    $kunci = [['W A S D', 'gelinding'], ['Spasi', 'ngebut'], ['H', 'panduan ini']];
@endphp

<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_19rem] lg:gap-5 lg:items-start">
<div class="min-w-0">
<div class="panggung-umpet relative -mx-3 sm:-mx-5 lg:mx-0 rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden bg-[#BFE3F5]">
    @if ($selesai || $room->fase === 'hasil')
        @php
            $daftar = $hasil['urutan'] ?? [];
            if ($tualang) { $lama = array_flip($daftar); usort($daftar, fn ($a, $b) => [-($poin[$a] ?? 0), $lama[$a]] <=> [-($poin[$b] ?? 0), $lama[$b]]); }
            $juara = $orang($selesai ? ($data['pemenang_ids'][0] ?? 0) : ($hasil['urutan'][0] ?? 0));
            $akhir = ! $tualang || $babak >= count($data['rute'] ?? []);
        @endphp
        <div class="absolute inset-0 overflow-y-auto bg-[#1F6FA8] text-white" @if ($selesai) x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + r.height / 3) }, 300)" @endif>
            <div class="min-h-full grid place-items-center text-center p-6"><div class="w-full max-w-md">
                <div class="juara-umpet inline-block text-7xl">{{ $akhir ? '🏆' : '🏁' }}</div>
                <h2 class="mt-3 font-display text-3xl sm:text-4xl font-extrabold">{{ $juara?->nama ?? 'Nggak ada yang' }} {{ $akhir && $selesai ? 'juara!' : ($arena ? 'paling galak!' : 'paling cepat!') }}</h2>
                <p class="mt-1 font-semibold">{{ $mode['emoji'] }} {{ $mode['nama'] }}, {{ $peta['emoji'] }} {{ $level($data['peta']) }}{{ $peta['nama'] }}</p>
                <ol class="mt-5 space-y-1.5 text-left font-bold">
                    @foreach ($daftar as $n => $id)
                        <li @class(['flex items-center gap-3 rounded-xl px-3 py-1.5', 'bg-white text-charcoal-900' => $n === 0, 'bg-black/20' => $n > 0])>
                            <span class="w-6 font-display text-xl font-extrabold tabular-nums">{{ $n + 1 }}</span><span class="flex-1 truncate">{{ $orang($id)?->nama }}</span>
                            <span class="text-sm tabular-nums">@if ($arena){{ $hasil['skor'][$id] ?? 0 }} poin, jatuh {{ $hasil['jatuh'][$id] ?? 0 }}×@else{{ isset($hasil['finis'][$id]) ? $detik($hasil['finis'][$id]) : 'sampai ' . ($hasil['jauh'][$id] ?? 0) . '%' }}@endif</span>
                            @if ($tualang)<span class="w-16 text-right font-display text-lg font-extrabold tabular-nums">{{ $poin[$id] ?? 0 }} <span class="text-xs">poin</span></span>@endif
                        </li>
                    @endforeach
                </ol>
                @if (! $selesai && ! $akhir)@php $lagi = $P::satu($data['rute'][$babak]); @endphp<p class="mt-5 font-display text-lg font-extrabold">Berikutnya {{ $lagi['emoji'] }} {{ $level($data['rute'][$babak]) }}{{ $lagi['nama'] }}</p>@endif
            </div></div>
        </div>
    @elseif (! $ikut)
        <div class="absolute inset-0 grid place-items-center text-center p-6 text-charcoal-900"><div><p class="font-display text-2xl font-extrabold">{{ $peta['emoji'] }} {{ $peta['nama'] }}</p><p class="mt-1 font-semibold">Mereka lagi menggelinding, sebentar lagi selesai</p></div></div>
    @else
        <div id="bola-status" hidden data-s="{{ json_encode($status) }}"></div>
        <div wire:ignore wire:key="bl-dunia-{{ $data['mulai_at'] }}" class="absolute inset-0 select-none text-white" x-data="bola(@js($config))">
            <div class="absolute inset-0"><canvas x-ref="kanvas" class="block w-full h-full touch-none" aria-label="{{ $peta['nama'] }}, 3D"></canvas></div>

            <div class="absolute top-2 left-2 sm:top-3 sm:left-3 pointer-events-none flex items-start gap-2">
                <p class="urut-troli font-display font-extrabold leading-none text-5xl sm:text-6xl tabular-nums"><span x-text="h.no"></span><span class="text-2xl" x-text="'/' + h.dari"></span></p>
            </div>
            <ol class="absolute top-16 sm:top-20 left-2 sm:left-3 space-y-1 text-xs font-bold pointer-events-none"><template x-for="d in h.daftar" :key="d[0]"><li class="flex items-center gap-1.5 rounded-lg bg-[#22242E]/85 px-2 py-0.5 w-fit" :class="d[5] && 'opacity-60'"><span class="w-2.5 h-2.5 rounded-full" :style="`background:${d[2]}`"></span><span x-text="d[1]"></span><span class="text-[#FFD666] tabular-nums" x-text="mode === 'arena' ? d[3] : d[4] ? '🏁' : Math.min(99, Math.floor(d[3] * 100)) + '%'"></span></li></template></ol>
            <div class="absolute top-2 right-2 sm:top-3 sm:right-3 flex items-center gap-1.5"><button type="button" @click="bukaPanduan()" class="rounded-xl bg-white text-charcoal-900 border-2 border-charcoal-900 px-2.5 py-1 text-xs font-extrabold">❓<span class="hidden sm:inline"> Cara main</span></button>
                <div class="rounded-xl px-2.5 py-1 font-display font-extrabold text-lg leading-none tabular-nums" :class="berpacu && h.jatah < 6 && h.mulai <= 0 ? 'bg-[#D7263D]' : 'bg-[#22242E]'" x-text="h.mulai > 0 ? 'Siap' : mode === 'arena' ? waktu(h.sisa) : berpacu ? '⏱️ ' + h.jatah.toFixed(1) : detik(h.jalan)"></div></div>
            <p class="absolute top-11 right-2 sm:top-14 sm:right-3 text-right text-xs font-extrabold pointer-events-none"><span class="rounded-lg bg-[#22242E]/85 px-2 py-0.5">{{ $peta['emoji'] }} {{ $level($data['peta']) }}{{ $peta['nama'] }}</span></p>
            @unless ($arena)<div class="absolute top-3.5 left-1/2 -translate-x-1/2 w-[34%] h-3 rounded-full bg-[#22242E]/70 pointer-events-none hidden sm:block" aria-hidden="true"><template x-for="d in h.daftar" :key="d[0]"><span class="absolute top-1/2 w-4 h-4 -ml-2 -mt-2 rounded-full border-2 border-white transition-all duration-200" :style="`left:${Math.min(100, d[3] * 100)}%;background:${d[2]}`"></span></template></div>@endunless

            <div class="absolute top-[24%] sm:top-16 inset-x-3 text-center pointer-events-none"><template x-if="pesan"><div class="pesan-umpet inline-block rounded-2xl border-2 border-charcoal-900 px-4 py-2 font-display font-extrabold text-sm sm:text-lg text-charcoal-900" :class="{ 'bg-[#8CE99A]': nada === 'bagus', 'bg-[#FF9D92]': nada === 'jelek', 'bg-white': nada === 'info' }" x-text="pesan"></div></template></div>
            <div x-show="aba && ! panduan" class="absolute top-[26%] inset-x-3 text-center pointer-events-none"><p x-show="aba === 'siap'" class="inline-block rounded-2xl bg-[#22242E]/90 px-5 py-2 font-display font-extrabold text-lg sm:text-2xl">{{ $peta['emoji'] }} {{ $level($data['peta']) }}{{ $peta['nama'] }}</p><template x-for="t in aba !== 'siap' ? [aba] : []" :key="t"><p class="hitung-rantai font-display font-extrabold text-7xl sm:text-8xl" x-text="t"></p></template></div>
            <div x-show="putus" x-cloak class="absolute top-1/2 inset-x-0 text-center pointer-events-none"><span class="rounded-xl bg-red-600 px-4 py-2 font-extrabold">Koneksi putus, nyambung lagi…</span></div>
            <div x-show="usai" x-cloak class="absolute top-[30%] inset-x-3 text-center pointer-events-none"><div class="pesan-umpet inline-block rounded-3xl border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] px-7 py-3 text-charcoal-900" :class="juara ? 'bg-[#FFD666]' : 'bg-white'"><p class="font-display text-3xl font-extrabold" x-text="usai"></p><p class="font-bold tabular-nums" x-text="ket"></p></div></div>

            <div x-show="! h.nonton" class="absolute bottom-4 inset-x-0 flex justify-center pointer-events-none"><div class="w-52 whitespace-nowrap rounded-xl bg-[#22242E]/90 px-3 py-1.5 text-xs font-bold"><div class="flex justify-between"><span>⚡ Ngebut <kbd x-show="! sentuh" class="ml-1 font-extrabold text-[#FFD666]">Spasi</kbd></span><span class="tabular-nums" x-text="h.laju + ' km/j'"></span></div><div class="mt-1 h-2.5 rounded-full bg-white/20 overflow-hidden"><div class="h-full" :style="`background:${h.ngebut < 1 ? '#C9A24A' : '#FFD666'};width:${h.ngebut * 100}%`"></div></div></div></div>
            <div x-show="h.nonton" x-cloak class="absolute bottom-16 lg:bottom-5 inset-x-0 flex justify-center items-center gap-2 text-charcoal-900"><button type="button" @click="tonton(-1)" aria-label="Tonton sebelumnya" class="w-11 h-11 rounded-2xl bg-white border-2 border-charcoal-900 font-extrabold">◀</button><span class="rounded-2xl bg-white border-2 border-charcoal-900 px-4 py-2 font-extrabold" x-text="'👀 Nonton ' + h.nonton"></span><button type="button" @click="tonton(1)" aria-label="Tonton berikutnya" class="w-11 h-11 rounded-2xl bg-white border-2 border-charcoal-900 font-extrabold">▶</button></div>

            {{-- HP --}}
            <div x-show="sentuh && ! h.nonton" x-cloak x-ref="stik" @pointerdown.prevent="stikMulai($event)" @pointermove="stikGerak($event)" @pointerup="stikLepas()" @pointercancel="stikLepas()" class="absolute left-3 bottom-20 w-36 h-36 rounded-full bg-black/20 border-2 border-white/80 touch-none"><div class="absolute left-1/2 top-1/2 w-14 h-14 -ml-7 -mt-7 rounded-full bg-white border-2 border-charcoal-900 pointer-events-none" :style="`transform:translate(${stik.x * 42}px,${stik.y * 42}px)`"></div></div>
            <button x-show="sentuh && ! h.nonton" x-cloak type="button" @pointerdown.prevent="ngebut()" class="tombol-umpet touch-none absolute right-4 bottom-24 w-24 h-24 rounded-full bg-[#FFD666] text-charcoal-900 font-display font-extrabold text-lg" :class="h.ngebut < 1 && 'opacity-50'">Ngebut</button>

            <div x-show="muat" class="absolute inset-0 grid place-items-center text-center bg-[#1F6FA8]"><div><div class="text-7xl juara-umpet">🔮</div><p class="mt-2 font-display font-extrabold text-xl">Niup bola kacanya…</p></div></div>
            <div x-show="gagal" x-cloak class="absolute inset-0 grid place-items-center text-center p-6 bg-cream-50 text-charcoal-900"><p class="font-bold">Browser ini nggak bisa nampilin 3D. Coba buka di Chrome / Safari terbaru, atau nyalain akselerasi hardware.</p></div>

            <div x-show="panduan" x-cloak x-transition.opacity class="absolute inset-0 z-20 bg-black/60 overflow-y-auto" @click.self="tutupPanduan()">
                <div class="min-h-full grid place-items-center p-3" @click.self="tutupPanduan()"><div class="w-full max-w-3xl rounded-3xl bg-cream-50 text-charcoal-900 border-2 border-charcoal-900 p-4 sm:px-6">
                    <h2 class="font-display text-2xl font-extrabold text-center">Cara main Bola Gelinding</h2>
                    <p class="text-center font-extrabold text-[#1F6FA8]">{{ $mode['emoji'] }} {{ $mode['nama'] }}<span x-show="h.mulai > 0 && h.mulai < 60" x-text="`, mulai dalam ${Math.ceil(h.mulai)} detik`"></span></p>
                    <ul class="mt-3 grid sm:grid-cols-2 gap-x-6 gap-y-2 sm:gap-y-2.5 text-[13px] sm:text-sm leading-snug font-semibold">@foreach ($caraMain as [$ikon, $teks])<li class="flex gap-2.5 items-start"><span class="text-xl leading-none">{{ $ikon }}</span><span>{{ $teks }}</span></li>@endforeach</ul>
                    <div x-show="! sentuh" class="mt-4 flex flex-wrap justify-center gap-x-6 gap-y-1.5 text-xs font-bold">@foreach ($kunci as [$t, $g])<div class="flex items-center gap-1.5"><kbd class="shrink-0 rounded-md border-2 border-charcoal-900 bg-white px-1.5 py-0.5 font-extrabold">{{ $t }}</kbd><span>{{ $g }}</span></div>@endforeach</div>
                    <p x-show="sentuh" class="mt-3 text-sm font-semibold">Stik kiri buat menggelinding, tombol kanan buat ngebut. Kameranya ikut arah jalan sendiri.</p>
                    <button type="button" @click="tutupPanduan()" class="sticky bottom-2 mt-4 w-full py-3 rounded-2xl bg-[#1F6FA8] text-white font-display font-extrabold text-lg border-2 border-charcoal-900 shadow-[0_5px_0_#1E1E1E] active:translate-y-1 active:shadow-[0_1px_0_#1E1E1E]">Gelinding!</button>
                </div></div>
            </div>
        </div>
    @endif
</div>

@if ($host && ! $selesai)
    <div class="text-center mt-3" x-data="{ yakin: false }" wire:key="bl-host-{{ $data['mulai_at'] ?? '' }}-{{ $room->fase }}">
        <button type="button" x-show="! yakin" @click="yakin = true" class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">{{ $room->fase === 'main' ? ($tualang ? 'Akhiri level ini' : 'Akhiri permainan') : 'Lanjut' }}</button>
        <span x-show="yakin" x-cloak class="inline-flex gap-2"><button type="button" wire:click="lanjut" class="px-4 py-1.5 rounded-xl bg-[#1F6FA8] text-white border-2 border-charcoal-900 text-xs font-extrabold">Ya, lanjut</button><button type="button" @click="yakin = false" class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">Batal</button></span>
    </div>
@endif
</div>
<aside class="hidden lg:block lg:sticky lg:top-28 lg:h-[calc(100vh-11rem)]">
    <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
</aside>
</div>
