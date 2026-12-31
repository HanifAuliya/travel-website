{{-- Rantai Kaki — dunia 3D di resources/js/components/rantai*.js (wire:ignore per main); hasil dirender di sini --}}
@php
    $U = \App\Support\Game\Rantai::class;
    $P = \App\Support\Game\RantaiPeta::class;
    $data = $room->data ?? [];
    $selesai = $room->status === 'selesai';
    $urutan = $data['urutan'] ?? [];
    $peta = $P::untukHp($data['peta']);
    $puncak = $P::puncak($data['peta']);
    $ikut = in_array($saya->id, $urutan, true);
    $orang = fn ($id) => $pemain->firstWhere('id', $id);
    $info = $U::info($room->id) + ['cp' => 0, 'u' => 0, 'awal' => microtime(true)];
    $hasil = $data['hasil'] ?? null;
    if ($ikut && ! $selesai) {
        $status = ['main' => $data['mulai_at'], 'fase' => $room->fase, 'sisa' => max(0, round(now()->diffInMilliseconds($U::batas($room), false) / 1000, 1))];
        $config = $status + [
            'saya' => $saya->id, 'token' => $U::token($room, $saya->id), 'url' => route('game.rantai.gerak'), 'peta' => $peta, 'urutan' => $urutan, 'panjang' => $U::PANJANG, 'puncak' => $puncak, 'tinggi' => $puncak * $P::NAIK,
            'cp' => $info['cp'], 'u' => $info['u'], 'awal' => $info['awal'], 'sekarang' => round(microtime(true), 3),
            'muncul' => array_map(fn ($i) => array_map(fn ($n) => $P::muncul($i, $n), array_keys($urutan)), range(0, $puncak)),
            'posisi' => (object) array_map(fn ($p) => [$p['x'], $p['y'], $p['z'], $p['a']], array_filter($U::posisi($room->id, $urutan), fn ($p) => $p['u'] === $info['u'])),
            'orang' => (object) collect($urutan)->filter(fn ($id) => $orang($id))->mapWithKeys(fn ($id) => [$id => ['nama' => $id === $saya->id ? 'Kamu' : $orang($id)->nama, 'hewan' => $hewan($orang($id)), 'foto' => $tokoh($orang($id))['foto']]])->all(),
        ];
    }
    $caraMain = [
        ['⛓️', 'Kaki kalian dirantai jadi satu barisan. Manjat menara bareng sampai piala di puncak, waktunya ' . intdiv($U::WAKTU, 60) . ' menit.'],
        ['🦘', 'Rantainya pendek! Lompat bareng, atau gantian satu-satu. Pencet 1 buat nyalain hitungan 3, 2, 1 di layar semua orang.'],
        ['🧱', 'Ada yang jatuh? Tekan Tahan biar kakimu nancep. Kalau nggak, kamu keseret ikut jatuh. Makin banyak yang gelantungan, makin berat.'],
        ['🧗', 'Kamu yang gelantungan? Tahan Lompat buat manjat rantai sampai naik lagi. Teman di atas bisa bantu narik sambil jalan mundur.'],
        ['🚩', 'Tiap pojok ada titik simpan. Kalau semuanya jatuh, kalian balik bareng ke titik simpan terakhir.'],
        ['🌀', 'Lantai yang bergetar sebentar lagi hilang. Bola ayun dan palang muter bikin kamu kelempar, jadi lihat gerakannya dulu.'],
    ];
    $kunci = [['WASD', 'jalan'], ['Mouse', 'menengok'], ['Spasi', 'lompat / manjat rantai'], ['Shift', 'tahan'], ['1', 'hitung 3, 2, 1'], ['2 3 4', 'tunggu, tahan, jalan'], ['H', 'panduan ini'], ['Esc', 'lepas mouse']];
@endphp

<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_19rem] lg:gap-5 lg:items-start">
<div class="min-w-0">
<div class="panggung-umpet relative -mx-3 sm:-mx-5 lg:mx-0 rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden" style="background: {{ $peta['latar'] }}">
    @if ($selesai)
        @php $sampai = $hasil['sampai'] ?? false; @endphp
        <div class="absolute inset-0 overflow-y-auto {{ $sampai ? 'bg-[#1F8A5B]' : 'bg-[#B5402A]' }} text-white" x-data x-init="{{ $sampai ? 'setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + r.height / 3) }, 300)' : '' }}">
            <div class="min-h-full grid place-items-center text-center p-6"><div>
                <div class="flex flex-wrap justify-center items-center gap-1 mb-4">
                    @foreach (collect($urutan)->map($orang)->filter() as $j)@if (! $loop->first)<span class="text-2xl" aria-hidden="true">⛓️</span>@endif<div class="juara-umpet">@include('livewire.skd.partials.avatar', ['k' => $tokoh($j), 'ukuran' => 'w-14 h-14 text-2xl'])</div>@endforeach
                </div>
                <h2 class="font-display text-3xl sm:text-4xl font-extrabold">{{ $sampai ? 'Sampai puncak!' : 'Belum sampai puncak' }}</h2>
                <p class="mt-1 font-semibold">{{ $sampai ? $peta['nama'] . ' ditaklukkan dalam ' . intdiv($hasil['detik'], 60) . ' menit ' . ($hasil['detik'] % 60) . ' detik' : 'Titik simpan ' . ($hasil['cp'] ?? 0) . ' dari ' . $puncak . ' di ' . $peta['nama'] }}</p>
                <div class="mt-5 space-y-1 font-bold">
                    <p>Jatuh bareng {{ $hasil['jatuh'] ?? 0 }} kali</p>
                    @foreach (array_slice($hasil['biang'] ?? [], 0, 3, true) as $id => $n)<p class="text-white/85">{{ $loop->first ? '🏅 Biang jatuh:' : '' }} {{ $orang($id)?->nama }}, {{ $n }} kali</p>@endforeach
                </div>
            </div></div>
        </div>
    @elseif (! $ikut)
        <div class="absolute inset-0 grid place-items-center text-center p-6 bg-[#E4572E] text-white"><div><p class="font-display text-2xl font-extrabold">{{ $peta['emoji'] }} {{ $peta['nama'] }}</p><p class="mt-1 font-semibold">Mereka baru sampai titik simpan {{ $info['cp'] }} dari {{ $puncak }}</p></div></div>
    @else
        <div id="rantai-status" hidden data-s="{{ json_encode($status) }}"></div>
        <div wire:ignore wire:key="rt-dunia-{{ $data['mulai_at'] }}" class="absolute inset-0 select-none text-white" x-data="rantai(@js($config))">
            <div class="absolute inset-0"><canvas x-ref="kanvas" class="block w-full h-full touch-none" aria-label="Menara 3D {{ $peta['nama'] }}"></canvas></div>
            <div class="absolute inset-0 bg-charcoal-900 pointer-events-none" :style="`opacity:${Math.min(1, h.gelap * 1.4)}`"></div>

            {{-- Atas --}}
            <div class="absolute top-2 inset-x-2 sm:top-3 sm:inset-x-3 flex items-start justify-between gap-2 pointer-events-none">
                <div class="rounded-2xl bg-[#22242E] px-3 py-2"><div class="font-display font-extrabold text-sm leading-tight">{{ $peta['emoji'] }} {{ $peta['nama'] }}</div><div class="text-xs font-bold text-white/80" x-text="`🚩 ${cp} dari {{ $puncak }}`"></div></div>
                <div class="flex flex-col items-end gap-1.5">
                    <div class="rounded-2xl px-3 py-2 font-display font-extrabold text-2xl leading-none tabular-nums" :class="sisa <= 60 && fase !== 'hasil' ? 'bg-red-600 detak-umpet' : 'bg-[#22242E]'" x-text="waktu()" aria-label="Sisa waktu"></div>
                    <button type="button" @click="bukaPanduan()" class="pointer-events-auto rounded-xl bg-white text-charcoal-900 border-2 border-charcoal-900 px-2.5 py-1 text-xs font-extrabold">❓<span class="hidden sm:inline"> Cara main</span></button>
                </div>
            </div>

            {{-- Penggaris menara --}}
            <div class="absolute left-3 sm:left-4 top-[4.9rem] bottom-40 lg:bottom-6 w-3 rounded-full bg-[#22242E]/80 border-2 border-white/80 pointer-events-none" aria-hidden="true">
                @for ($i = 1; $i <= $puncak; $i++)<span class="absolute left-1/2 -translate-x-1/2 translate-y-1/2 w-3.5 h-3.5 rounded-full border-2 border-[#22242E]" :class="cp >= {{ $i }} ? 'bg-[#8CE99A]' : 'bg-white/70'" style="bottom: {{ $i / $puncak * 100 }}%"></span>@endfor
                <template x-for="(p, i) in h.titik" :key="p[0]"><span class="absolute w-3 h-3 rounded-full border-2 border-white translate-y-1/2 transition-[bottom] duration-150" :style="`background:${p[2]};left:${14 + (i % 2) * 9}px;bottom:${Math.max(0, Math.min(100, p[1] / tinggi * 100))}%`"></span></template>
            </div>

            <div class="absolute top-[4.6rem] sm:top-20 inset-x-12 text-center pointer-events-none"><template x-if="pesan"><div class="pesan-umpet inline-block rounded-2xl border-2 border-charcoal-900 px-4 py-2 font-display font-extrabold text-sm sm:text-lg text-charcoal-900" :class="{ 'bg-[#8CE99A]': nada === 'bagus', 'bg-[#FF9D92]': nada === 'jelek', 'bg-white': nada === 'info' }" x-text="pesan"></div></template></div>
            <div class="absolute top-[24%] inset-x-0 text-center pointer-events-none"><template x-for="t in hitung ? [hitung] : []" :key="t"><span class="hitung-rantai inline-block font-display font-extrabold text-7xl sm:text-8xl" :class="t === 'LOMPAT!' ? 'text-[#8CE99A]' : 'text-white'" x-text="t"></span></template></div>
            <div x-show="putus" x-cloak class="absolute top-1/2 inset-x-0 text-center pointer-events-none"><span class="rounded-xl bg-red-600 px-4 py-2 font-extrabold">Koneksi putus, nyambung lagi…</span></div>

            {{-- Keadaan rantai --}}
            <div class="absolute bottom-48 lg:bottom-6 inset-x-12 text-center pointer-events-none">
                <span x-show="h.gantung && fase !== 'hasil'" x-cloak class="inline-block rounded-2xl bg-[#FFD666] text-charcoal-900 border-2 border-charcoal-900 px-4 py-2 font-display font-extrabold text-sm sm:text-base" x-text="h.manjat ? 'Naik terus…' : (sentuh ? 'Kamu gelantungan! Tahan Lompat buat manjat' : 'Kamu gelantungan! Tahan Spasi buat manjat')"></span>
                <span x-show="! h.gantung && h.beban > 0 && fase !== 'hasil'" x-cloak class="inline-block rounded-2xl border-2 border-charcoal-900 px-4 py-2 font-display font-extrabold text-sm sm:text-base" :class="h.tahan ? 'bg-[#8CE99A] text-charcoal-900' : 'bg-red-600 text-white detak-umpet'" x-text="h.tahan ? `Mantap, kamu nahan ${h.sebelah.join(' & ')}` : `${h.sebelah.join(' & ')} gelantungan! ${sentuh ? 'Pencet Tahan' : 'Tahan Shift'}`"></span>
                <span x-show="! sentuh && ! terkunci && ! panduan && ! muat && fase !== 'hasil' && ! h.gantung && ! h.beban" x-cloak class="inline-block rounded-xl bg-white text-charcoal-900 border-2 border-charcoal-900 px-3 py-1.5 text-sm font-extrabold">Klik layar buat menengok pakai mouse</span>
            </div>
            <div x-show="! sentuh && terkunci" x-cloak class="absolute right-3 bottom-3 flex flex-col items-end gap-1 text-xs font-bold pointer-events-none">
                @foreach ([['Spasi', 'lompat'], ['Shift', 'tahan'], ['1', 'hitung 3, 2, 1'], ['2 3 4', 'teriak']] as [$t, $g])<span class="rounded-lg bg-[#22242E]/80 px-2 py-1"><kbd class="font-extrabold text-[#FFD666]">{{ $t }}</kbd> {{ $g }}</span>@endforeach
            </div>

            {{-- HP --}}
            <div x-show="sentuh && fase !== 'hasil'" x-cloak x-ref="stik" @pointerdown.prevent="stikMulai($event)" @pointermove="stikGerak($event)" @pointerup="stikLepas()" @pointercancel="stikLepas()" class="absolute left-3 bottom-5 w-28 h-28 rounded-full bg-black/30 border-2 border-white/70 touch-none"><div class="absolute left-1/2 top-1/2 w-12 h-12 -ml-6 -mt-6 rounded-full bg-white border-2 border-charcoal-900 pointer-events-none" :style="`transform:translate(${stik.x * 34}px,${stik.y * 34}px)`"></div></div>
            <div x-show="sentuh && fase !== 'hasil'" x-cloak class="absolute right-3 bottom-16 flex items-end gap-2">
                <button type="button" @pointerdown.prevent="pegang(true)" @pointerup="pegang(false)" @pointercancel="pegang(false)" @pointerleave="pegang(false)" class="tombol-umpet touch-none w-[4.5rem] h-[4.5rem] rounded-full bg-[#FFD666] text-charcoal-900 font-display font-extrabold text-sm" :class="h.tahan && 'ditahan'">Tahan</button>
                <button type="button" @pointerdown.prevent="lompat(true)" @pointerup="lompat(false)" @pointercancel="lompat(false)" @pointerleave="lompat(false)" class="tombol-umpet touch-none w-24 h-24 rounded-full bg-[#E4572E] font-display font-extrabold text-lg" x-text="h.gantung ? 'Manjat' : 'Lompat'"></button>
            </div>
            <div x-show="sentuh && fase !== 'hasil'" x-cloak class="absolute right-3 bottom-44 flex gap-1.5 text-charcoal-900">@foreach ([[1, '3 2 1', 'bg-[#8DE3EC]'], [2, 'Tunggu', 'bg-white'], [3, 'Tahan!', 'bg-white']] as [$n, $t, $l])<button type="button" @click="teriak({{ $n }})" class="tombol-samar h-11 px-3 rounded-xl {{ $l }} font-extrabold text-xs">{{ $t }}</button>@endforeach</div>

            <div x-show="muat" class="absolute inset-0 grid place-items-center text-center" style="background: {{ $peta['latar'] }}"><div class="text-charcoal-900"><div class="text-7xl juara-umpet">⛓️</div><p class="mt-2 font-display font-extrabold text-xl">Masang rantai…</p></div></div>
            <div x-show="gagal" x-cloak class="absolute inset-0 grid place-items-center text-center p-6 bg-cream-50 text-charcoal-900"><p class="font-bold">Browser ini nggak bisa nampilin 3D. Coba buka di Chrome / Safari terbaru, atau nyalain akselerasi hardware.</p></div>

            <div x-show="panduan" x-cloak x-transition.opacity class="absolute inset-0 z-20 bg-black/60 overflow-y-auto" @click.self="tutupPanduan()">
                <div class="min-h-full grid place-items-center p-3" @click.self="tutupPanduan()"><div class="w-full max-w-3xl rounded-3xl bg-cream-50 text-charcoal-900 border-2 border-charcoal-900 p-4 sm:px-6">
                    <h2 class="font-display text-2xl font-extrabold text-center">Cara main Rantai Kaki</h2>
                    <ul class="mt-3 grid sm:grid-cols-2 gap-x-6 gap-y-2.5 text-sm font-semibold">@foreach ($caraMain as [$ikon, $teks])<li class="flex gap-2.5 items-start"><span class="text-xl leading-none">{{ $ikon }}</span><span>{{ $teks }}</span></li>@endforeach</ul>
                    <div x-show="! sentuh" class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-1.5 text-xs font-bold">@foreach ($kunci as [$t, $g])<div class="flex items-center gap-1.5"><kbd class="shrink-0 rounded-md border-2 border-charcoal-900 bg-white px-1.5 py-0.5 font-extrabold">{{ $t }}</kbd><span>{{ $g }}</span></div>@endforeach</div>
                    <p x-show="sentuh" class="mt-3 text-sm font-semibold">Stik kiri buat jalan, geser layar buat menengok, tombol kanan buat Lompat dan Tahan.</p>
                    <button type="button" @click="tutupPanduan()" class="mt-4 w-full py-3 rounded-2xl bg-[#E4572E] text-white font-display font-extrabold text-lg border-2 border-charcoal-900 shadow-[0_5px_0_#1E1E1E] active:translate-y-1 active:shadow-[0_1px_0_#1E1E1E]">Siap manjat!</button>
                </div></div>
            </div>
        </div>
    @endif
</div>

@if ($host && ! $selesai)
    <div class="text-center mt-3" x-data="{ yakin: false }" wire:key="rt-host-{{ $room->fase }}">
        <button type="button" x-show="! yakin" @click="yakin = true" class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">{{ $room->fase === 'manjat' ? 'Akhiri permainan' : 'Lihat hasil' }}</button>
        <span x-show="yakin" x-cloak class="inline-flex gap-2"><button type="button" wire:click="lanjut" class="px-4 py-1.5 rounded-xl bg-[#E4572E] text-white border-2 border-charcoal-900 text-xs font-extrabold">Ya, lanjut</button><button type="button" @click="yakin = false" class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">Batal</button></span>
    </div>
@endif
</div>
<aside class="hidden lg:block lg:sticky lg:top-28 lg:h-[calc(100vh-11rem)]">
    <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
</aside>
</div>
