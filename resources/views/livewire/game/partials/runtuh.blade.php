{{-- Lantai Runtuh — dunia 3D di resources/js/components/runtuh*.js (wire:ignore per main); hasil dirender di sini --}}
@php
    $U = \App\Support\Game\Runtuh::class;
    $P = \App\Support\Game\RuntuhPeta::class;
    $data = $room->data ?? [];
    $selesai = $room->status === 'selesai';
    $urutan = $data['urutan'] ?? [];
    $peta = $P::PETA[$data['peta']];
    $ikut = in_array($saya->id, $urutan, true);
    $orang = fn ($id) => $pemain->firstWhere('id', $id);
    $hasil = $data['hasil'] ?? null;
    $menit = fn ($d) => intdiv((int) $d, 60) . ':' . str_pad((string) ((int) $d % 60), 2, '0', STR_PAD_LEFT);
    if ($ikut && ! $selesai) {
        $info = $U::info($room->id);
        $jumlah = $info['orang'] ?? count($urutan);
        $petak = $P::petak($data['peta'], $jumlah);
        $status = ['main' => $data['mulai_at'], 'fase' => $room->fase];
        $config = $status + [
            'saya' => $saya->id, 'token' => $U::token($room, $saya->id), 'url' => route('game.runtuh.gerak'), 'peta' => $data['peta'], 'petak' => $petak, 'petakJari' => $P::PETAK, 'tinggi' => $P::TINGGI, 'jari' => $P::jari($jumlah),
            'urutan' => $urutan, 'pegas' => $info['pegas'] ?? [], 'muncul' => (object) ($info['muncul'] ?? array_combine($urutan, $P::muncul($petak, $P::jari($jumlah), count($urutan)))), 'rontok' => $U::RONTOK, 'menyusut' => $U::MENYUSUT, 'susut' => $U::SUSUT, 'jedaDorong' => $U::JEDA_DORONG,
            'hijau' => $info['hijau'] ?? microtime(true), 'sekarang' => round(microtime(true), 3), 'kalah' => (object) ($info['kalah'] ?? []), 'posisi' => $U::posisi($room->id, [$saya->id])[$saya->id] ?? null,
            'orang' => (object) collect($urutan)->filter(fn ($id) => $orang($id))->mapWithKeys(fn ($id) => [$id => ['nama' => $id === $saya->id ? 'Kamu' : $orang($id)->nama, 'hewan' => $hewan($orang($id)), 'foto' => $tokoh($orang($id))['foto']]])->all(),
        ];
    }
    $caraMain = [
        ['🔴', 'Petak yang kamu injak memerah, bergetar, lalu rontok. Terus bergerak, karena diam di tempat berarti jatuh.'],
        ['🦘', 'Loncat buat nyebrang lubang. Pencet sekali lagi di udara buat loncat dua kali. Ini perlu waktu buat siap lagi.'],
        ['🫸', 'Dorong teman yang ada di depanmu. Paling jahat waktu dia lagi di pinggir lubang.'],
        ['🪜', 'Jatuh belum tentu kalah, masih ada lapis di bawahnya. Kamu baru kalah kalau jatuh dari lapis paling bawah.'],
        ['🟢', 'Pegas hijau melontarkanmu. Kalau di atasnya ada lubang, kamu bisa balik ke lapis atas.'],
        ['🚨', 'Setelah ' . $U::MENYUSUT . ' detik lantainya menyusut dari pinggir. Lari ke tengah! Yang terakhir bertahan menang.'],
    ];
    $kunci = [['W A S D', 'jalan'], ['Mouse', 'menengok'], ['Spasi', 'loncat (2×)'], ['Klik / E', 'dorong'], ['Esc', 'lepas mouse'], ['H', 'panduan ini']];
@endphp

<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_19rem] lg:gap-5 lg:items-start">
<div class="min-w-0">
<div class="panggung-umpet relative -mx-3 sm:-mx-5 lg:mx-0 rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden" style="background: {{ $peta['latar'] }}">
    @if ($selesai)
        @php $juara = $orang($room->isi('pemenang_ids', [])[0] ?? 0); @endphp
        <div class="absolute inset-0 overflow-y-auto bg-[#8E2A50] text-white" x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + r.height / 3) }, 300)">
            <div class="min-h-full grid place-items-center text-center p-6"><div class="w-full max-w-md">
                @if ($juara)<div class="juara-umpet inline-block">@include('livewire.skd.partials.avatar', ['k' => $tokoh($juara), 'ukuran' => 'w-24 h-24 text-5xl'])</div>@endif
                <h2 class="mt-3 font-display text-3xl sm:text-4xl font-extrabold">{{ $juara ? $juara->nama . ' bertahan paling lama!' : 'Semuanya jatuh' }}</h2>
                <p class="mt-1 font-semibold">{{ $peta['emoji'] }} {{ $peta['nama'] }}</p>
                <ol class="mt-5 space-y-1.5 text-left font-bold">
                    @foreach ($hasil['urutan'] ?? [] as $i => $id)<li class="flex items-center gap-3 rounded-xl px-3 py-1.5 {{ $i ? 'bg-white/10' : 'bg-[#FFD666] text-charcoal-900' }}"><span class="w-6 font-display font-extrabold text-lg">{{ $i + 1 }}</span><span class="flex-1">{{ $orang($id)?->nama }}</span><span class="tabular-nums">{{ isset($hasil['kalah'][$id]) ? 'jatuh di ' . $menit($hasil['kalah'][$id]) : 'masih berdiri' }}</span></li>@endforeach
                </ol>
            </div></div>
        </div>
    @elseif (! $ikut)
        <div class="absolute inset-0 grid place-items-center text-center p-6 bg-[#8E2A50] text-white"><div><p class="font-display text-2xl font-extrabold">{{ $peta['emoji'] }} {{ $peta['nama'] }}</p><p class="mt-1 font-semibold">Mereka lagi loncat-loncatan, sebentar lagi selesai</p></div></div>
    @else
        <div id="runtuh-status" hidden data-s="{{ json_encode($status) }}"></div>
        <div wire:ignore wire:key="rt-dunia-{{ $data['mulai_at'] }}" class="absolute inset-0 select-none text-white" x-data="runtuh(@js($config))">
            <div class="absolute inset-0"><canvas x-ref="kanvas" class="block w-full h-full touch-none" aria-label="Arena 3D {{ $peta['nama'] }}"></canvas></div>

            {{-- Kiri atas: sisa pemain & siapa di lapis berapa --}}
            <div class="absolute top-2 left-2 sm:top-3 sm:left-3 pointer-events-none">
                <div class="flex items-end gap-2"><span class="urut-troli font-display font-extrabold leading-none text-6xl" x-text="h.sisa"></span><span class="urut-troli font-display font-extrabold text-xl pb-1">bertahan</span></div>
                <ol class="mt-2 space-y-1 text-xs font-bold"><template x-for="d in h.daftar" :key="d[0]"><li class="flex items-center gap-1.5 rounded-lg bg-[#22242E]/80 px-2 py-0.5 w-fit" :class="d[3] && 'opacity-60'"><span class="w-2.5 h-2.5 rounded-full" :style="`background:${d[2]}`"></span><span :class="d[3] && 'line-through'" x-text="d[1]"></span><span x-show="! d[3]" class="text-[#FFD666]" x-text="`lapis ${d[4]}`"></span></li></template></ol>
            </div>
            <div class="absolute top-2 right-2 sm:top-3 sm:right-3 flex items-center gap-1.5"><button type="button" @click="bukaPanduan()" class="rounded-xl bg-white text-charcoal-900 border-2 border-charcoal-900 px-2.5 py-1 text-xs font-extrabold">❓<span class="hidden sm:inline"> Cara main</span></button><div class="rounded-xl px-2.5 py-1 font-display font-extrabold text-lg leading-none tabular-nums" :class="h.main > {{ $U::MENYUSUT }} ? 'bg-red-600' : 'bg-[#22242E]'" x-text="h.mulai > 0 ? 'Siap' : waktu(h.main)"></div></div>

            <div class="absolute top-[24%] sm:top-20 inset-x-3 text-center pointer-events-none"><template x-if="pesan"><div class="pesan-umpet inline-block rounded-2xl border-2 border-charcoal-900 px-4 py-2 font-display font-extrabold text-sm sm:text-lg text-charcoal-900" :class="{ 'bg-[#8CE99A]': nada === 'bagus', 'bg-[#FF9D92]': nada === 'jelek', 'bg-white': nada === 'info' }" x-text="pesan"></div></template></div>
            <div class="absolute top-[32%] inset-x-0 text-center pointer-events-none"><template x-for="t in aba && ! panduan ? [aba] : []" :key="t"><span class="hitung-rantai inline-block font-display font-extrabold" :class="t === 'siap' ? 'text-4xl sm:text-5xl' : t === 'LARI!' ? 'text-8xl text-[#8CE99A]' : 'text-8xl'" x-text="t === 'siap' ? 'Siap-siap…' : t"></span></template></div>
            <div x-show="putus" x-cloak class="absolute top-1/2 inset-x-0 text-center pointer-events-none"><span class="rounded-xl bg-red-600 px-4 py-2 font-extrabold">Koneksi putus, nyambung lagi…</span></div>
            <div x-show="juara !== null" x-cloak class="absolute bottom-10 inset-x-3 text-center pointer-events-none"><div class="pesan-umpet inline-block rounded-3xl border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] px-7 py-3 bg-[#FFD666] text-charcoal-900"><p class="font-display text-3xl font-extrabold" x-text="juara ? (juara === {{ $saya->id }} ? 'KAMU MENANG! 🏆' : `${namaJuara()} menang! 🏆`) : 'Waktunya habis!'"></p><p x-show="juara !== {{ $saya->id }}" class="font-bold" x-text="`Kamu nomor ${urut}`"></p></div></div>

            {{-- Jatah loncat dobel & dorong (komputer) --}}
            <div x-show="! sentuh && ! h.mati && juara === null" class="absolute bottom-4 inset-x-0 flex justify-center gap-3 pointer-events-none">
                @foreach ([['dobel', 'Loncat dobel', 'Spasi 2×', '#8DE3EC'], ['dorong', 'Dorong', 'Klik', '#FFB067']] as [$k, $n, $t, $w])<div class="w-44 whitespace-nowrap rounded-xl bg-[#22242E]/85 px-3 py-1.5 text-xs font-bold" :class="h.{{ $k }} < 1 && 'opacity-75'"><div class="flex justify-between"><span>{{ $n }}</span><kbd class="font-extrabold text-[#FFD666]">{{ $t }}</kbd></div><div class="mt-1 h-2 rounded-full bg-white/20 overflow-hidden"><div class="h-full" :style="`background:{{ $w }};width:${Math.max(0, Math.min(1, h.{{ $k }})) * 100}%`"></div></div></div>@endforeach
            </div>
            <div x-show="! sentuh && ! terkunci && ! panduan && ! muat && ! h.mati && juara === null" x-cloak class="absolute bottom-20 inset-x-0 text-center pointer-events-none"><span class="rounded-xl bg-white text-charcoal-900 border-2 border-charcoal-900 px-3 py-1.5 text-sm font-extrabold">Klik layar buat menengok pakai mouse</span></div>
            <div x-show="h.mati && h.nonton && juara === null" x-cloak class="absolute bottom-16 lg:bottom-5 inset-x-0 flex justify-center items-center gap-2 text-charcoal-900"><button type="button" @click="tonton(-1)" class="tombol-umpet w-12 h-12 rounded-2xl bg-white text-xl" aria-label="Tonton sebelumnya">◀</button><span class="rounded-2xl bg-white border-2 border-charcoal-900 px-4 py-2.5 font-display font-extrabold" x-text="`👀 Nonton ${h.nonton}`"></span><button type="button" @click="tonton(1)" class="tombol-umpet w-12 h-12 rounded-2xl bg-white text-xl" aria-label="Tonton berikutnya">▶</button></div>

            {{-- HP --}}
            <div x-show="sentuh && ! h.mati && juara === null" x-cloak x-ref="stik" @pointerdown.prevent="stikMulai($event)" @pointermove="stikGerak($event)" @pointerup="stikLepas()" @pointercancel="stikLepas()" class="absolute left-3 bottom-14 w-32 h-32 rounded-full bg-black/30 border-2 border-white/70 touch-none"><div class="absolute left-1/2 top-1/2 w-14 h-14 -ml-7 -mt-7 rounded-full bg-white border-2 border-charcoal-900 pointer-events-none" :style="`transform:translate(${stik.x * 38}px,${stik.y * 38}px)`"></div></div>
            <div x-show="sentuh && ! h.mati && juara === null" x-cloak class="absolute right-3 bottom-20 flex items-end gap-2"><button type="button" @pointerdown.prevent="dorong()" class="tombol-umpet touch-none w-[4.75rem] h-[4.75rem] rounded-full bg-[#FFB067] text-charcoal-900 font-display font-extrabold text-sm" :class="h.dorong < 1 && 'opacity-50'">Dorong</button><button type="button" @pointerdown.prevent="loncat()" class="tombol-umpet touch-none w-24 h-24 rounded-full bg-[#C2416B] font-display font-extrabold text-lg leading-tight">Loncat<span class="block text-[10px] font-bold" x-text="h.dobel < 1 ? 'dobel: tunggu' : 'dobel: siap'"></span></button></div>

            <div x-show="muat" class="absolute inset-0 grid place-items-center text-center" style="background: {{ $peta['latar'] }}"><div class="text-charcoal-900"><div class="text-7xl juara-umpet">{{ $peta['emoji'] }}</div><p class="mt-2 font-display font-extrabold text-xl">Nyusun lantainya…</p></div></div>
            <div x-show="gagal" x-cloak class="absolute inset-0 grid place-items-center text-center p-6 bg-cream-50 text-charcoal-900"><p class="font-bold">Browser ini nggak bisa nampilin 3D. Coba buka di Chrome / Safari terbaru, atau nyalain akselerasi hardware.</p></div>

            <div x-show="panduan" x-cloak x-transition.opacity class="absolute inset-0 z-20 bg-black/60 overflow-y-auto" @click.self="tutupPanduan()">
                <div class="min-h-full grid place-items-center p-3" @click.self="tutupPanduan()"><div class="w-full max-w-3xl rounded-3xl bg-cream-50 text-charcoal-900 border-2 border-charcoal-900 p-4 sm:px-6">
                    <h2 class="font-display text-2xl font-extrabold text-center">Cara main Lantai Runtuh</h2>
                    <p x-show="h.mulai > 0" class="text-center font-extrabold text-[#A82E58]" x-text="`Mulai dalam ${Math.max(0, Math.ceil(h.mulai))} detik`"></p>
                    <ul class="mt-3 grid sm:grid-cols-2 gap-x-6 gap-y-2.5 text-sm font-semibold">@foreach ($caraMain as [$ikon, $teks])<li class="flex gap-2.5 items-start"><span class="text-xl leading-none">{{ $ikon }}</span><span>{{ $teks }}</span></li>@endforeach</ul>
                    <div x-show="! sentuh" class="mt-4 grid grid-cols-2 sm:grid-cols-3 gap-1.5 text-xs font-bold">@foreach ($kunci as [$t, $g])<div class="flex items-center gap-1.5"><kbd class="shrink-0 rounded-md border-2 border-charcoal-900 bg-white px-1.5 py-0.5 font-extrabold">{{ $t }}</kbd><span>{{ $g }}</span></div>@endforeach</div>
                    <p x-show="sentuh" class="mt-3 text-sm font-semibold">Stik kiri buat jalan, geser layar buat menengok, tombol kanan buat Loncat dan Dorong.</p>
                    <button type="button" @click="tutupPanduan()" class="mt-4 w-full py-3 rounded-2xl bg-[#C2416B] text-white font-display font-extrabold text-lg border-2 border-charcoal-900 shadow-[0_5px_0_#1E1E1E] active:translate-y-1 active:shadow-[0_1px_0_#1E1E1E]">Siap lari!</button>
                </div></div>
            </div>
        </div>
    @endif
</div>

@if ($host && ! $selesai)
    <div class="text-center mt-3" x-data="{ yakin: false }" wire:key="rt-host-{{ $room->fase }}">
        <button type="button" x-show="! yakin" @click="yakin = true" class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">{{ $room->fase === 'main' ? 'Akhiri permainan' : 'Lihat hasil' }}</button>
        <span x-show="yakin" x-cloak class="inline-flex gap-2"><button type="button" wire:click="lanjut" class="px-4 py-1.5 rounded-xl bg-[#C2416B] text-white border-2 border-charcoal-900 text-xs font-extrabold">Ya, lanjut</button><button type="button" @click="yakin = false" class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">Batal</button></span>
    </div>
@endif
</div>
<aside class="hidden lg:block lg:sticky lg:top-28 lg:h-[calc(100vh-11rem)]">
    <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
</aside>
</div>
