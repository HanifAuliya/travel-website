{{-- Mati Lampu — dunia 3D di resources/js/components/genset*.js (wire:ignore per main); hasil dirender di sini --}}
@php
    $U = \App\Support\Game\Genset::class;
    $P = \App\Support\Game\GensetPeta::class;
    $data = $room->data ?? [];
    $selesai = $room->status === 'selesai';
    $urutan = $data['urutan'] ?? [];
    $ikut = in_array($saya->id, $urutan, true);
    $orang = fn ($id) => $pemain->firstWhere('id', $id);
    $hasil = $data['hasil'] ?? null;
    $jadiPemburu = ($data['pemburu'] ?? 0) === $saya->id;
    $info = $ikut && ! $selesai ? $U::info($room->id) : [];
    if ($info) {
        $status = ['main' => $data['mulai_at'], 'fase' => $room->fase];
        $config = $status + [
            'saya' => $saya->id, 'pemburu' => $data['pemburu'], 'token' => $U::token($room, $saya->id), 'url' => route('game.genset.gerak'), 'benda' => $P::benda(), 'padat' => $P::padat($info['titik']), 'titik' => $info['titik'],
            'kurungan' => $P::KURUNGAN, 'gerbang' => $P::GERBANG, 'saklar' => $P::SAKLAR, 'lubang' => $P::LUBANG, 'butuh' => $info['butuh'], 'waktu' => $U::WAKTU, 'runtuh' => $U::RUNTUH, 'obati' => $U::L_OBATI, 'tolong' => $U::L_TOLONG, 'hancur' => $U::L_HANCUR, 'gotong' => $U::L_GOTONG, 'jedaLolong' => $U::JEDA_LOLONG,
            'urutan' => $urutan, 'muncul' => (object) $info['muncul'], 'hijau' => $info['hijau'], 'sekarang' => round(microtime(true), 3), 'posisi' => $U::posisi($room->id, [$saya->id])[$saya->id] ?? null,
            'orang' => (object) collect($urutan)->filter(fn ($id) => $orang($id))->mapWithKeys(fn ($id) => [$id => ['nama' => $id === $saya->id ? 'Kamu' : $orang($id)->nama, 'hewan' => $hewan($orang($id)), 'foto' => $tokoh($orang($id))['foto']]])->all(),
        ];
    }
    $caraMain = $jadiPemburu ? [
        ['👹', 'Kamu Si Ijuk. Cegah mereka kabur dari pasar malam. Kamu lari sedikit lebih cepat.'],
        ['🔪', 'Sabet orang dua kali sampai tumbang. Habis nyabet kamu melambat sebentar.'],
        ['⛓️', 'Gotong yang tumbang ke kurungan. Tiga kali dikurung, dia kalah.'],
        ['👣', 'Orang yang lari ninggalin jejak menyala. Yang jalan pelan nggak.'],
        ['🗣️', 'Lolongan bikin semua yang lagi lari ketahuan tempatnya.'],
        ['🏆', 'Kamu menang kalau yang lolos kurang dari setengah.'],
    ] : [
        ['🔧', 'Benerin genset sampai jumlahnya cukup. Makin rame makin cepat.'],
        ['🎯', 'Pas lingkarannya muncul, pencet waktu jarum masuk bagian terang. Meleset berarti meledak dan ketahuan.'],
        ['🚪', 'Listrik nyala? Tarik tuas gerbang, terus lari keluar sebelum waktunya habis.'],
        ['🩹', 'Kena dua kali tumbang. Teman bisa ngobatin, bangunin, dan ngeluarin kamu dari kurungan.'],
        ['🪵', 'Dikejar? Robohkan papan, lompati jendela, atau ngumpet di loker.'],
        ['🤫', 'Lari ninggalin jejak yang cuma dilihat pemburu. Jalan pelan biar aman.'],
    ];
    $kunci = $jadiPemburu
        ? [['W A S D', 'jalan'], ['Mouse', 'menengok'], ['Klik / Spasi', 'sabet'], ['E', 'gotong, kurung, buka, hancurkan'], ['Shift', 'melolong'], ['H', 'panduan ini']]
        : [['W A S D', 'lari'], ['Mouse', 'menengok'], ['Tahan E / Klik', 'benerin, obati, selametin'], ['Spasi', 'papan, lompat, tes ketepatan'], ['Tahan Shift', 'jalan pelan'], ['H', 'panduan ini']];
    $kondisi = ['🙂', '🤕', '😵', '👹', '⛓️', '💀', '🏃'];
@endphp

<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_19rem] lg:gap-5 lg:items-start">
<div class="min-w-0">
<div class="panggung-umpet relative -mx-3 sm:-mx-5 lg:mx-0 rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden bg-[#1B2740]">
    @if ($selesai)
        @php $lolos = count(array_filter($hasil['kondisi'] ?? [], fn ($k) => $k === 6)); $dia = ($hasil['usai'] ?? '') === 'pemburu'; @endphp
        <div class="absolute inset-0 overflow-y-auto text-white {{ $dia ? 'bg-[#7E211C]' : 'bg-[#1F6B5C]' }}" x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + r.height / 3) }, 300)">
            <div class="min-h-full grid place-items-center text-center p-6"><div class="w-full max-w-md">
                <div class="juara-umpet inline-block text-7xl">{{ $dia ? '👹' : '🎡' }}</div>
                <h2 class="mt-3 font-display text-3xl sm:text-4xl font-extrabold">{{ $dia ? 'Si Ijuk menang!' : 'Mereka lolos dari Si Ijuk!' }}</h2>
                <p class="mt-1 font-semibold">{{ $lolos }} dari {{ count($hasil['kondisi'] ?? []) }} orang berhasil kabur</p>
                <ul class="mt-5 space-y-1.5 text-left font-bold">
                    <li class="flex items-center gap-3 rounded-xl px-3 py-1.5 bg-white text-charcoal-900"><span class="text-xl">👹</span><span class="flex-1">{{ $orang($data['pemburu'] ?? 0)?->nama }}</span><span class="text-sm">nyabet {{ array_sum($hasil['catat']['pukul'] ?? []) }}×, ngurung {{ array_sum($hasil['catat']['kurung'] ?? []) }}×</span></li>
                    @foreach ($hasil['kondisi'] ?? [] as $id => $k)<li class="flex items-center gap-3 rounded-xl px-3 py-1.5 bg-black/20"><span class="text-xl">{{ $kondisi[$k] }}</span><span class="flex-1">{{ $orang($id)?->nama }}</span><span class="text-sm">🔧 {{ $hasil['catat']['genset'][$id] ?? 0 }} · nolong {{ ($hasil['catat']['nolong'][$id] ?? 0) + ($hasil['catat']['obati'][$id] ?? 0) }}×</span></li>@endforeach
                </ul>
            </div></div>
        </div>
    @elseif (! $info)
        <div class="absolute inset-0 grid place-items-center text-center p-6 text-white"><div><p class="font-display text-2xl font-extrabold">🎪 Mati Lampu</p><p class="mt-1 font-semibold">Mereka lagi diburu di pasar malam. Tunggu sampai selesai, ya</p></div></div>
    @else
        <div id="genset-status" hidden data-s="{{ json_encode($status) }}"></div>
        <div wire:ignore wire:key="gn-dunia-{{ $data['mulai_at'] }}" class="absolute inset-0 select-none text-white" x-data="genset(@js($config))">
            <div class="absolute inset-0"><canvas x-ref="kanvas" class="block w-full h-full touch-none" aria-label="Pasar malam terbengkalai, 3D"></canvas></div>
            <div class="absolute inset-0 pointer-events-none" aria-hidden="true" :class="h.dekat > .35 && 'detak-umpet-tepi'" :style="`box-shadow: inset 0 0 ${50 + h.dekat * 120}px rgba(210,20,30,${Math.max(h.dekat * .8, h.noda)})`"></div>
            <div x-show="h.loker" x-cloak class="absolute inset-0 pointer-events-none" style="background:linear-gradient(90deg,#120F16 0 22%,transparent 30% 70%,#120F16 78%)"></div>
            <div x-show="h.pusing && buru" x-cloak class="absolute inset-0 pointer-events-none" style="box-shadow:inset 0 0 160px rgb(255 214 102/.8)"></div>

            <div class="absolute top-2 left-2 sm:top-3 sm:left-3 pointer-events-none">
                <div class="rounded-xl bg-[#17141E]/85 px-3 py-1.5 w-fit"><p class="text-xs font-extrabold" x-text="h.listrik ? '⚡ Listrik nyala, buka gerbang' : '🔧 Genset ' + h.jadi + ' dari ' + {{ $info['butuh'] }}"></p><div x-show="! h.listrik" class="mt-1 flex gap-1">@for ($i = 0; $i < $info['butuh']; $i++)<span class="h-2 w-6 rounded-full" :class="h.jadi > {{ $i }} ? 'bg-[#FFD666]' : 'bg-white/20'"></span>@endfor</div></div>
                <ol class="mt-1.5 space-y-1 text-xs font-bold"><template x-for="d in h.daftar" :key="d[0]"><li class="flex items-center gap-1.5 rounded-lg bg-[#17141E]/85 px-2 py-0.5 w-fit" :class="d[3] === 5 && 'opacity-60'"><span class="w-2.5 h-2.5 rounded-full" :style="`background:${d[2]}`"></span><span x-text="d[1]"></span><span x-text="@js($kondisi)[d[3]]"></span><span x-show="d[3] === 4" class="tabular-nums text-[#FF9D92]" x-text="d[4]"></span></li></template></ol>
            </div>
            <div class="absolute top-2 right-2 sm:top-3 sm:right-3 flex items-center gap-1.5"><button type="button" @click="bukaPanduan()" class="rounded-xl bg-white text-charcoal-900 border-2 border-charcoal-900 px-2.5 py-1 text-xs font-extrabold">❓<span class="hidden sm:inline"> Cara main</span></button><div class="rounded-xl px-2.5 py-1 font-display font-extrabold text-lg leading-none tabular-nums" :class="h.listrik ? 'bg-[#B3261E]' : 'bg-[#17141E]'" x-text="h.mulai > 0 ? 'Siap' : waktu(h.sisa)"></div></div>

            <div class="absolute top-[20%] sm:top-16 inset-x-3 text-center pointer-events-none"><template x-if="pesan"><div class="pesan-umpet inline-block rounded-2xl border-2 border-charcoal-900 px-4 py-2 font-display font-extrabold text-sm sm:text-lg text-charcoal-900" :class="{ 'bg-[#8CE99A]': nada === 'bagus', 'bg-[#FF9D92]': nada === 'jelek', 'bg-white': nada === 'info' }" x-text="pesan"></div></template></div>
            <div x-show="aba && ! panduan" class="absolute top-[24%] inset-x-3 text-center pointer-events-none"><p class="inline-block rounded-2xl bg-[#17141E]/90 px-5 py-2 font-display font-extrabold text-lg sm:text-2xl {{ $jadiPemburu ? 'text-[#FF9D92]' : 'text-[#FFE08A]' }}">{{ $jadiPemburu ? '👹 Kamu Si Ijuk! Jangan ada yang lolos' : '🔧 Benerin genset, terus kabur. Pemburunya ' . ($orang($data['pemburu'])?->nama ?? '') }}</p><template x-for="t in aba !== 'siap' ? [aba] : []" :key="t"><p class="hitung-rantai font-display font-extrabold text-7xl sm:text-8xl" x-text="t"></p></template></div>
            <div x-show="putus" x-cloak class="absolute top-1/2 inset-x-0 text-center pointer-events-none"><span class="rounded-xl bg-red-600 px-4 py-2 font-extrabold">Koneksi putus, nyambung lagi…</span></div>
            <div x-show="usai" x-cloak class="absolute bottom-10 inset-x-3 text-center pointer-events-none"><div class="pesan-umpet inline-block rounded-3xl border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] px-7 py-3 bg-[#FFD666] text-charcoal-900"><p class="font-display text-3xl font-extrabold" x-text="usai === 'pemburu' ? '👹 Si Ijuk menang!' : '🎡 Mereka lolos!'"></p><p class="font-bold" x-text="(buru ? usai === 'pemburu' : akhir === 6) ? 'Kamu menang!' : 'Kamu kalah'"></p></div></div>

            {{-- tes ketepatan: jarum muter sekali, berhenti di bagian terang --}}
            <template x-if="cek"><div class="absolute inset-0 grid place-items-center pointer-events-none"><div class="relative w-40 h-40"><svg viewBox="0 0 100 100" class="absolute inset-0 w-full h-full"><circle cx="50" cy="50" r="42" fill="rgb(20 17 26 / .55)" stroke="rgb(255 255 255 / .35)" stroke-width="4"/><g fill="none" stroke-width="9"><circle cx="50" cy="50" r="42" pathLength="360" stroke="#FFFFFF" :stroke-dasharray="`${cek.l} 360`" :transform="`rotate(${cek.z - 90} 50 50)`"/><circle cx="50" cy="50" r="42" pathLength="360" stroke="#FFC22E" :stroke-dasharray="`${cek.p} 360`" :transform="`rotate(${cek.z - 90} 50 50)`"/></g></svg><div class="absolute inset-0" x-init="$el.animate([{ transform: 'rotate(0deg)' }, { transform: 'rotate(360deg)' }], { duration: cek.d * 1000, fill: 'forwards' })"><div class="absolute left-1/2 top-0 -ml-[2px] h-1/2 w-1 rounded bg-[#FF4D3D]"></div></div><div class="absolute inset-0 grid place-items-center"><kbd class="rounded-lg bg-white text-charcoal-900 border-2 border-charcoal-900 px-2 py-0.5 text-xs font-extrabold" x-text="sentuh ? 'Ketuk' : 'Spasi'"></kbd></div></div></div></template>
            <template x-if="nilai !== null"><div class="absolute top-[36%] inset-x-0 text-center pointer-events-none"><span class="pesan-umpet inline-block font-display font-extrabold text-3xl" :class="nilai > 1 ? 'text-[#FFD666]' : nilai ? 'text-white' : 'text-[#FF7A6B]'" x-text="['Meleset!', 'Oke', 'Pas banget!'][nilai]"></span></div></template>

            {{-- petunjuk kerja --}}
            <div x-show="! usai" class="absolute bottom-4 inset-x-0 flex flex-col items-center gap-2 pointer-events-none">
                <div x-show="h.kurung" x-cloak class="rounded-xl bg-[#17141E]/90 px-4 py-2 font-extrabold text-sm">⛓️ Kamu dikurung, sisa <span class="tabular-nums" x-text="h.kurung"></span> detik (<span x-text="h.tahap"></span> dari 3)</div>
                <div x-show="h.tonton" x-cloak class="rounded-xl bg-[#17141E]/90 px-4 py-2 font-extrabold text-sm">👀 Nonton <span x-text="h.tonton"></span> · <span x-text="sentuh ? 'ketuk layar buat ganti' : 'klik buat ganti'"></span></div>
                <div x-show="h.pulih" x-cloak class="w-60 rounded-xl bg-[#17141E]/90 px-3 py-1.5 text-xs font-extrabold"><span x-text="buru ? h.gotong + ' berontak' : 'Berontak!'"></span><div class="mt-1 h-2.5 rounded-full bg-white/20 overflow-hidden"><div class="h-full bg-[#FFD666]" :style="`width:${h.pulih * 100}%`"></div></div></div>
                <div class="flex flex-wrap justify-center gap-2" x-show="! panduan && h.mulai <= 0">
                    <div x-show="h.bidik" x-cloak class="min-w-44 rounded-xl bg-white text-charcoal-900 border-2 border-charcoal-900 px-3 py-1.5 text-sm font-extrabold"><kbd x-show="! sentuh" class="mr-1.5 rounded-md bg-charcoal-900 text-white px-1.5 py-0.5 text-xs" x-text="h.tahan ? 'Tahan E' : 'E'"></kbd><span x-text="h.bidik"></span><div x-show="h.tahan" class="mt-1 h-2 rounded-full bg-charcoal-900/15 overflow-hidden"><div class="h-full" :style="`background:${h.kerja ? '#2F9C55' : '#9A9A9A'};width:${h.maju * 100}%`"></div></div></div>
                    <div x-show="h.cepat && ! sentuh && ! cek" x-cloak class="h-fit rounded-xl bg-[#FFD666] text-charcoal-900 border-2 border-charcoal-900 px-3 py-1.5 text-sm font-extrabold"><kbd class="mr-1.5 rounded-md bg-charcoal-900 text-white px-1.5 py-0.5 text-xs">Spasi</kbd><span x-text="h.cepat"></span></div>
                </div>
                @if ($jadiPemburu)<div x-show="! sentuh" class="w-44 rounded-xl bg-[#17141E]/90 px-3 py-1.5 text-xs font-bold"><div class="flex justify-between"><span>🗣️ Lolongan</span><kbd class="font-extrabold text-[#FFD666]">Shift</kbd></div><div class="mt-1 h-2 rounded-full bg-white/20 overflow-hidden"><div class="h-full bg-[#FF9D92]" :style="`width:${h.lolong * 100}%`"></div></div></div>@endif
            </div>
            <div x-show="! sentuh && ! terkunci && ! panduan && ! muat && ! usai" x-cloak class="absolute top-[66%] inset-x-0 text-center pointer-events-none"><span class="rounded-xl bg-white text-charcoal-900 border-2 border-charcoal-900 px-3 py-1.5 text-sm font-extrabold">Klik layar buat menengok pakai mouse</span></div>

            {{-- HP --}}
            <div x-show="sentuh && ! usai && h.kondisi < 5" x-cloak x-ref="stik" @pointerdown.prevent="stikMulai($event)" @pointermove="stikGerak($event)" @pointerup="stikLepas()" @pointercancel="stikLepas()" class="absolute left-3 bottom-20 w-32 h-32 rounded-full bg-white/10 border-2 border-white/70 touch-none"><div class="absolute left-1/2 top-1/2 w-14 h-14 -ml-7 -mt-7 rounded-full bg-white border-2 border-charcoal-900 pointer-events-none" :style="`transform:translate(${stik.x * 38}px,${stik.y * 38}px)`"></div></div>
            <div x-show="sentuh && ! usai && h.kondisi < 5" x-cloak class="absolute right-3 bottom-16 flex flex-col items-end gap-2 font-display font-extrabold text-xs text-charcoal-900">
                <div class="flex gap-2">
                    @if ($jadiPemburu)<button type="button" @pointerdown.prevent="lolong()" class="tombol-umpet touch-none w-16 h-16 rounded-full bg-[#B9A6FF]" :class="h.lolong < 1 && 'opacity-50'">Lolong</button>@else<button type="button" @pointerdown.prevent="gantiPelan()" class="tombol-umpet touch-none w-16 h-16 rounded-full" :class="pelan ? 'bg-[#8CE99A]' : 'bg-white/80'">Pelan</button>@endif
                    <button type="button" x-show="h.bidik" @pointerdown.prevent="kerja(true)" @pointerup="kerja(false)" @pointercancel="kerja(false)" @pointerleave="kerja(false)" class="tombol-umpet touch-none w-[4.75rem] h-[4.75rem] rounded-full bg-white leading-tight px-1" x-text="h.tahan ? 'Tahan' : 'Pakai'"></button>
                </div>
                <button type="button" @pointerdown.prevent="spasi()" x-show="buru || h.cepat || cek" class="tombol-umpet touch-none w-24 h-24 rounded-full bg-[#FFD666] text-sm leading-tight px-2" x-text="cek ? 'Sekarang!' : h.cepat || 'Sabet'"></button>
            </div>

            <div x-show="muat" class="absolute inset-0 grid place-items-center text-center bg-[#1B2740]"><div><div class="text-7xl juara-umpet">🎪</div><p class="mt-2 font-display font-extrabold text-xl">Buka gerbang pasar malam…</p></div></div>
            <div x-show="gagal" x-cloak class="absolute inset-0 grid place-items-center text-center p-6 bg-cream-50 text-charcoal-900"><p class="font-bold">Browser ini nggak bisa nampilin 3D. Coba buka di Chrome / Safari terbaru, atau nyalain akselerasi hardware.</p></div>

            <div x-show="panduan" x-cloak x-transition.opacity class="absolute inset-0 z-20 bg-black/60 overflow-y-auto" @click.self="tutupPanduan()">
                <div class="min-h-full grid place-items-center p-3" @click.self="tutupPanduan()"><div class="w-full max-w-3xl rounded-3xl bg-cream-50 text-charcoal-900 border-2 border-charcoal-900 p-4 sm:px-6">
                    <h2 class="font-display text-2xl font-extrabold text-center">Cara main Mati Lampu</h2>
                    <p class="text-center font-extrabold text-[#7E211C]">{{ $jadiPemburu ? 'Kamu jadi pemburunya' : 'Kamu harus kabur' }}<span x-show="h.mulai > 0 && h.mulai < 60" x-text="`, mulai dalam ${Math.ceil(h.mulai)} detik`"></span></p>
                    <ul class="mt-3 grid sm:grid-cols-2 gap-x-6 gap-y-2.5 text-sm font-semibold">@foreach ($caraMain as [$ikon, $teks])<li class="flex gap-2.5 items-start"><span class="text-xl leading-none">{{ $ikon }}</span><span>{{ $teks }}</span></li>@endforeach</ul>
                    <div x-show="! sentuh" class="mt-4 grid grid-cols-2 sm:grid-cols-3 gap-1.5 text-xs font-bold">@foreach ($kunci as [$t, $g])<div class="flex items-center gap-1.5"><kbd class="shrink-0 rounded-md border-2 border-charcoal-900 bg-white px-1.5 py-0.5 font-extrabold">{{ $t }}</kbd><span>{{ $g }}</span></div>@endforeach</div>
                    <p x-show="sentuh" class="mt-3 text-sm font-semibold">Stik kiri buat jalan, geser layar buat menengok. Tombol kanan muncul kalau ada yang bisa dikerjakan.</p>
                    <button type="button" @click="tutupPanduan()" class="mt-4 w-full py-3 rounded-2xl bg-[#7E211C] text-white font-display font-extrabold text-lg border-2 border-charcoal-900 shadow-[0_5px_0_#1E1E1E] active:translate-y-1 active:shadow-[0_1px_0_#1E1E1E]">Siap!</button>
                </div></div>
            </div>
        </div>
    @endif
</div>

@if ($host && ! $selesai)
    <div class="text-center mt-3" x-data="{ yakin: false }" wire:key="gn-host-{{ $room->fase }}">
        <button type="button" x-show="! yakin" @click="yakin = true" class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">{{ $room->fase === 'main' ? 'Akhiri permainan' : 'Lihat hasil' }}</button>
        <span x-show="yakin" x-cloak class="inline-flex gap-2"><button type="button" wire:click="lanjut" class="px-4 py-1.5 rounded-xl bg-[#7E211C] text-white border-2 border-charcoal-900 text-xs font-extrabold">Ya, lanjut</button><button type="button" @click="yakin = false" class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">Batal</button></span>
    </div>
@endif
</div>
<aside class="hidden lg:block lg:sticky lg:top-28 lg:h-[calc(100vh-11rem)]">
    <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
</aside>
</div>
