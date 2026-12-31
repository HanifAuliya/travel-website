{{-- Balap Troli — dunia 3D di resources/js/components/troli*.js (wire:ignore per main); hasil dirender di sini --}}
@php
    $U = \App\Support\Game\Troli::class;
    $data = $room->data ?? [];
    $selesai = $room->status === 'selesai';
    $urutan = $data['urutan'] ?? [];
    $peta = \App\Support\Game\TroliPeta::untukHp($data['peta']);
    $ikut = in_array($saya->id, $urutan, true);
    $orang = fn ($id) => $pemain->firstWhere('id', $id);
    $hasil = $data['hasil'] ?? null;
    $menit = fn ($d) => intdiv((int) $d, 60) . ':' . str_pad(number_format(fmod($d, 60), 1), 4, '0', STR_PAD_LEFT);
    if ($ikut && ! $selesai) {
        $info = $U::info($room->id);
        $status = ['main' => $data['mulai_at'], 'fase' => $room->fase, 'sisa' => max(0, round(now()->diffInMilliseconds($U::batas($room), false) / 1000, 1))];
        $xs = array_column($peta['garis'], 0);
        $zs = array_column($peta['garis'], 1);
        $config = $status + [
            'saya' => $saya->id, 'token' => $U::token($room, $saya->id), 'url' => route('game.troli.gerak'), 'peta' => $peta, 'panjang' => count($peta['garis']) * 2, 'urutan' => $urutan, 'putaran' => $U::PUTARAN,
            'hijau' => $info['hijau'] ?? microtime(true), 'sekarang' => round(microtime(true), 3), 'posisi' => $U::posisi($room->id, [$saya->id])[$saya->id] ?? null,
            'orang' => (object) collect($urutan)->filter(fn ($id) => $orang($id))->mapWithKeys(fn ($id) => [$id => ['nama' => $id === $saya->id ? 'Kamu' : $orang($id)->nama, 'hewan' => $hewan($orang($id)), 'foto' => $tokoh($orang($id))['foto']]])->all(),
        ];
    }
    $caraMain = [
        ['🏁', 'Balapan ' . $U::PUTARAN . ' putaran. Yang pertama finis menang. Setelah itu sisanya punya ' . $U::SISA_FINIS . ' detik buat nyusul.'],
        ['📦', 'Tabrak kardus tanda tanya buat dapat barang. Yang ketinggalan dapat barang lebih bagus.'],
        ['💨', 'Ngepot: tahan tombolnya sambil belok, lalu lepas. Percikan biru ngebut sebentar, percikan pink ngebut lama.'],
        ['🍌', 'Kulit pisang dan sabun ditaruh di belakangmu. Balon air ngejar orang yang persis di depanmu.'],
        ['☂️', 'Payung nahan satu serangan. Soda bikin ngebut. Roket diskon bikin ngebut dan kebal.'],
        ['🟧', 'Lewati panah oranye buat ngebut, dan papan lompat buat terbang. Hindari tumpukan barang dan yang lagi nyebrang.'],
    ];
    $kunci = [['W / ↑', 'gas'], ['A D / ← →', 'belok'], ['S / ↓', 'rem'], ['Shift', 'ngepot'], ['Spasi', 'pakai barang'], ['H', 'panduan ini']];
@endphp

<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_19rem] lg:gap-5 lg:items-start">
<div class="min-w-0">
<div class="panggung-umpet relative -mx-3 sm:-mx-5 lg:mx-0 rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden" style="background: {{ $peta['latar'] }}">
    @if ($selesai)
        @php $juara = $orang($room->isi('pemenang_ids', [])[0] ?? 0); @endphp
        <div class="absolute inset-0 overflow-y-auto bg-[#0B6B67] text-white" x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + r.height / 3) }, 300)">
            <div class="min-h-full grid place-items-center text-center p-6"><div class="w-full max-w-md">
                @if ($juara)<div class="juara-umpet inline-block">@include('livewire.skd.partials.avatar', ['k' => $tokoh($juara), 'ukuran' => 'w-24 h-24 text-5xl'])</div>@endif
                <h2 class="mt-3 font-display text-3xl sm:text-4xl font-extrabold">{{ $juara ? $juara->nama . ' juara Balap Troli!' : 'Nggak ada yang finis' }}</h2>
                <p class="mt-1 font-semibold">{{ $peta['emoji'] }} {{ $peta['nama'] }}, {{ $U::PUTARAN }} putaran</p>
                <ol class="mt-5 space-y-1.5 text-left font-bold">
                    @foreach ($hasil['urutan'] ?? [] as $i => $id)<li class="flex items-center gap-3 rounded-xl px-3 py-1.5 {{ $i ? 'bg-white/10' : 'bg-[#FFD666] text-charcoal-900' }}"><span class="w-6 font-display font-extrabold text-lg">{{ $i + 1 }}</span><span class="flex-1">{{ $orang($id)?->nama }}</span><span class="tabular-nums">{{ isset($hasil['finis'][$id]) ? $menit($hasil['finis'][$id]) : 'belum finis' }}</span></li>@endforeach
                </ol>
            </div></div>
        </div>
    @elseif (! $ikut)
        <div class="absolute inset-0 grid place-items-center text-center p-6 bg-[#0B6B67] text-white"><div><p class="font-display text-2xl font-extrabold">{{ $peta['emoji'] }} {{ $peta['nama'] }}</p><p class="mt-1 font-semibold">Mereka lagi balapan, sebentar lagi selesai</p></div></div>
    @else
        <div id="troli-status" hidden data-s="{{ json_encode($status) }}"></div>
        <div wire:ignore wire:key="tr-dunia-{{ $data['mulai_at'] }}" class="absolute inset-0 select-none text-white" x-data="troli(@js($config))">
            <div class="absolute inset-0"><canvas x-ref="kanvas" class="block w-full h-full touch-none" aria-label="Lintasan 3D {{ $peta['nama'] }}"></canvas></div>
            <div class="basah-troli" :class="h.basah && 'kena'" aria-hidden="true">@foreach ([[12, 20, 90], [30, 60, 130], [52, 16, 110], [68, 48, 150], [86, 22, 100], [20, 78, 80], [80, 76, 120], [46, 82, 90]] as [$x, $y, $s])<span style="left: {{ $x }}%; top: {{ $y }}%; width: {{ $s }}px; height: {{ $s }}px"></span>@endforeach</div>
            <div class="ngebut-troli" :class="h.ngebut && 'jalan'" aria-hidden="true"></div>

            {{-- Kiri atas: urutan & putaran --}}
            <div class="absolute top-2 left-2 sm:top-3 sm:left-3 pointer-events-none">
                <div class="flex items-end gap-2"><span class="urut-troli font-display font-extrabold leading-none text-6xl sm:text-7xl" :class="h.urut === 1 ? 'text-[#FFD666]' : 'text-white'" x-text="h.urut"></span><span class="urut-troli font-display font-extrabold text-xl pb-1" x-text="`dari ${h.dari}`"></span></div>
                <div class="mt-1.5 inline-block rounded-xl bg-[#22242E] px-3 py-1 font-extrabold text-sm" x-text="`Putaran ${h.lap} dari {{ $U::PUTARAN }}`"></div>
                <ol class="hidden sm:block mt-2 space-y-1 text-xs font-bold"><template x-for="(d, i) in h.daftar" :key="d[0]"><li class="flex items-center gap-1.5 rounded-lg bg-[#22242E]/80 px-2 py-0.5 w-fit"><span class="w-3 text-white/70" x-text="i + 1"></span><span class="w-2.5 h-2.5 rounded-full" :style="`background:${d[2]}`"></span><span x-text="d[1]"></span></li></template></ol>
            </div>
            {{-- Kanan atas: waktu, panduan, peta kecil --}}
            <div class="absolute top-2 right-2 sm:top-3 sm:right-3 flex flex-col items-end gap-1.5">
                <div class="flex items-center gap-1.5"><button type="button" @click="bukaPanduan()" class="rounded-xl bg-white text-charcoal-900 border-2 border-charcoal-900 px-2.5 py-1 text-xs font-extrabold">❓<span class="hidden sm:inline"> Cara main</span></button><div class="rounded-xl px-2.5 py-1 font-display font-extrabold text-lg leading-none tabular-nums" :class="sisa <= 45 && h.mulai < 0 ? 'bg-red-600' : 'bg-[#22242E]'" x-text="h.mulai < 0 ? waktu(sisa) : 'Siap'"></div></div>
                @php [$mx, $mz, $lx, $lz] = [min($xs) - 9, min($zs) - 9, max($xs) - min($xs) + 18, max($zs) - min($zs) + 18]; @endphp
                <svg viewBox="{{ $mx }} {{ $mz }} {{ $lx }} {{ $lz }}" class="peta-troli w-24 sm:w-36 max-h-36 rounded-xl bg-[#22242E]/75 pointer-events-none" aria-hidden="true"><polygon points="{{ collect($peta['garis'])->filter(fn ($p, $i) => $i % 3 === 0)->map(fn ($p) => $p[0] . ',' . $p[1])->join(' ') }}" fill="none" stroke="#FFFFFF" stroke-width="7" stroke-linejoin="round"/>
                    @for ($i = 0; $i < 8; $i++)<circle r="5.5" stroke="#22242E" stroke-width="1.5" :cx="h.titik[{{ $i }}]?.[1] ?? -999" :cy="h.titik[{{ $i }}]?.[2] ?? -999" :fill="h.titik[{{ $i }}]?.[3] ?? '#FFF'"/>@endfor
                </svg>
            </div>

            <div class="absolute top-[21%] sm:top-24 inset-x-3 text-center pointer-events-none"><template x-if="pesan"><div class="pesan-umpet inline-block rounded-2xl border-2 border-charcoal-900 px-4 py-2 font-display font-extrabold text-sm sm:text-lg text-charcoal-900" :class="{ 'bg-[#8CE99A]': nada === 'bagus', 'bg-[#FF9D92]': nada === 'jelek', 'bg-white': nada === 'info' }" x-text="pesan"></div></template></div>
            <div class="absolute top-[34%] inset-x-0 text-center pointer-events-none"><template x-for="t in aba && ! panduan ? [aba] : []" :key="t"><span class="hitung-rantai inline-block font-display font-extrabold" :class="t === 'siap' ? 'text-4xl sm:text-5xl' : t === 'GAS!' ? 'text-8xl text-[#8CE99A]' : 'text-8xl'" x-text="t === 'siap' ? 'Siap-siap…' : t"></span></template></div>
            <div x-show="h.salah && ! juara" x-cloak class="absolute top-[34%] inset-x-0 text-center pointer-events-none"><span class="rounded-2xl bg-red-600 px-5 py-2 font-display font-extrabold text-2xl detak-umpet">↩️ Salah arah!</span></div>
            <div x-show="putus" x-cloak class="absolute top-1/2 inset-x-0 text-center pointer-events-none"><span class="rounded-xl bg-red-600 px-4 py-2 font-extrabold">Koneksi putus, nyambung lagi…</span></div>
            <div x-show="juara" x-cloak class="absolute bottom-10 inset-x-3 text-center pointer-events-none"><div class="pesan-umpet inline-block rounded-3xl border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] px-7 py-3 text-charcoal-900" :class="juara === 1 ? 'bg-[#FFD666]' : 'bg-white'"><p class="font-display text-3xl font-extrabold" x-text="juara === 1 ? 'JUARA 1! 🏆' : `Finis nomor ${juara}`"></p><p class="font-bold" x-text="`Waktumu ${waktu(waktuku)}. Nunggu yang lain finis…`"></p></div></div>

            {{-- Barang --}}
            <div x-show="! juara" class="absolute bottom-52 right-3 sm:right-auto sm:bottom-4 sm:left-1/2 sm:-translate-x-1/2 flex items-center gap-3">
                <button type="button" @pointerdown.prevent="pakai()" class="barang-troli relative w-20 h-20 rounded-2xl border-[3px] border-charcoal-900 grid place-items-center text-5xl touch-none" :class="item > 0 ? 'bg-[#FFD666] ada' : 'bg-[#22242E]/70'" aria-label="Pakai barang"><span x-text="item ? barang(gambar)[0] : ''"></span></button>
                <div x-show="item > 0" x-cloak class="hidden sm:block absolute left-full ml-3 w-max rounded-xl bg-[#22242E] px-3 py-2 text-sm font-bold"><div class="font-display font-extrabold" x-text="barang(item)[1]"></div><div class="text-white/80 text-xs"><kbd class="text-[#FFD666] font-extrabold">Spasi</kbd> <span x-text="barang(item)[2]"></span></div></div>
            </div>
            <div class="hidden sm:flex absolute bottom-4 right-4 flex-col items-end gap-1.5 pointer-events-none">
                <div class="w-32 h-3 rounded-full bg-[#22242E]/80 border-2 border-white/80 overflow-hidden" x-show="h.drift > 0" x-cloak><div class="h-full" :class="h.drift > 1.9 ? 'bg-[#FF6BD6]' : h.drift > .85 ? 'bg-[#5AC8FF]' : 'bg-white'" :style="`width:${Math.min(100, h.drift / 1.9 * 100)}%`"></div></div>
                <div class="urut-troli font-display font-extrabold text-4xl leading-none tabular-nums"><span x-text="h.laju"></span><span class="text-base"> km/j</span></div>
            </div>
            <div x-show="! sentuh && h.mulai > -12 && ! juara" class="hidden lg:flex absolute left-4 bottom-4 flex-col items-start gap-1 text-xs font-bold pointer-events-none">@foreach ([['WASD', 'jalan'], ['Shift', 'ngepot'], ['Spasi', 'pakai barang']] as [$t, $g])<span class="rounded-lg bg-[#22242E]/80 px-2 py-1"><kbd class="font-extrabold text-[#FFD666]">{{ $t }}</kbd> {{ $g }}</span>@endforeach</div>

            {{-- HP: gas otomatis --}}
            <div x-show="sentuh && ! juara" x-cloak class="absolute left-3 bottom-16 flex gap-2.5">@foreach ([['kiri', '◀', 'Belok kiri'], ['kanan', '▶', 'Belok kanan']] as [$k, $t, $n])<button type="button" @pointerdown.prevent="pencet('{{ $k }}', true)" @pointerup="pencet('{{ $k }}', false)" @pointercancel="pencet('{{ $k }}', false)" @pointerleave="pencet('{{ $k }}', false)" class="tombol-umpet touch-none w-[4.75rem] h-24 rounded-2xl bg-white text-charcoal-900 text-3xl" aria-label="{{ $n }}">{{ $t }}</button>@endforeach</div>
            <div x-show="sentuh && ! juara" x-cloak class="absolute right-3 bottom-20 flex items-end gap-2"><button type="button" @pointerdown.prevent="pencet('rem', true)" @pointerup="pencet('rem', false)" @pointercancel="pencet('rem', false)" @pointerleave="pencet('rem', false)" class="tombol-umpet touch-none w-14 h-14 rounded-full bg-[#FF9D92] text-charcoal-900 font-extrabold text-xs">Rem</button><button type="button" @pointerdown.prevent="pencet('ngepot', true)" @pointerup="pencet('ngepot', false)" @pointercancel="pencet('ngepot', false)" @pointerleave="pencet('ngepot', false)" class="tombol-umpet touch-none w-24 h-24 rounded-full bg-[#0E8F8A] font-display font-extrabold text-lg">Ngepot</button></div>

            <div x-show="muat" class="absolute inset-0 grid place-items-center text-center" style="background: {{ $peta['latar'] }}"><div class="text-charcoal-900"><div class="text-7xl juara-umpet">🛒</div><p class="mt-2 font-display font-extrabold text-xl">Ngeluarin troli…</p></div></div>
            <div x-show="gagal" x-cloak class="absolute inset-0 grid place-items-center text-center p-6 bg-cream-50 text-charcoal-900"><p class="font-bold">Browser ini nggak bisa nampilin 3D. Coba buka di Chrome / Safari terbaru, atau nyalain akselerasi hardware.</p></div>

            <div x-show="panduan" x-cloak x-transition.opacity class="absolute inset-0 z-20 bg-black/60 overflow-y-auto" @click.self="tutupPanduan()">
                <div class="min-h-full grid place-items-center p-3" @click.self="tutupPanduan()"><div class="w-full max-w-3xl rounded-3xl bg-cream-50 text-charcoal-900 border-2 border-charcoal-900 p-4 sm:px-6">
                    <h2 class="font-display text-2xl font-extrabold text-center">Cara main Balap Troli</h2>
                    <p x-show="h.mulai > 0" class="text-center font-extrabold text-[#0B6B67]" x-text="`Mulai dalam ${Math.max(0, Math.ceil(h.mulai))} detik`"></p>
                    <ul class="mt-3 grid sm:grid-cols-2 gap-x-6 gap-y-2.5 text-sm font-semibold">@foreach ($caraMain as [$ikon, $teks])<li class="flex gap-2.5 items-start"><span class="text-xl leading-none">{{ $ikon }}</span><span>{{ $teks }}</span></li>@endforeach</ul>
                    <div x-show="! sentuh" class="mt-4 grid grid-cols-2 sm:grid-cols-3 gap-1.5 text-xs font-bold">@foreach ($kunci as [$t, $g])<div class="flex items-center gap-1.5"><kbd class="shrink-0 rounded-md border-2 border-charcoal-900 bg-white px-1.5 py-0.5 font-extrabold">{{ $t }}</kbd><span>{{ $g }}</span></div>@endforeach</div>
                    <p x-show="sentuh" class="mt-3 text-sm font-semibold">Di HP trolinya ngegas sendiri. Kamu tinggal belok, ngepot, dan pencet kotak barang.</p>
                    <button type="button" @click="tutupPanduan()" class="mt-4 w-full py-3 rounded-2xl bg-[#0E8F8A] text-white font-display font-extrabold text-lg border-2 border-charcoal-900 shadow-[0_5px_0_#1E1E1E] active:translate-y-1 active:shadow-[0_1px_0_#1E1E1E]">Siap balapan!</button>
                </div></div>
            </div>
        </div>
    @endif
</div>

@if ($host && ! $selesai)
    <div class="text-center mt-3" x-data="{ yakin: false }" wire:key="tr-host-{{ $room->fase }}">
        <button type="button" x-show="! yakin" @click="yakin = true" class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">{{ $room->fase === 'balap' ? 'Akhiri balapan' : 'Lihat hasil' }}</button>
        <span x-show="yakin" x-cloak class="inline-flex gap-2"><button type="button" wire:click="lanjut" class="px-4 py-1.5 rounded-xl bg-[#0E8F8A] text-white border-2 border-charcoal-900 text-xs font-extrabold">Ya, lanjut</button><button type="button" @click="yakin = false" class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">Batal</button></span>
    </div>
@endif
</div>
<aside class="hidden lg:block lg:sticky lg:top-28 lg:h-[calc(100vh-11rem)]">
    <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
</aside>
</div>
