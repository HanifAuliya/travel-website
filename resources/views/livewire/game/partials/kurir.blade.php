{{-- Kurir Angker — dunia 3D di resources/js/components/kurir*.js (wire:ignore selama satu malam); toko & hasil dirender di sini --}}
@php
    $U = \App\Support\Game\Kurir::class;
    $PETA = \App\Support\Game\KurirPeta::class;
    $data = $room->data ?? [];
    $selesai = $room->status === 'selesai';
    $fase = $room->fase;
    $ids = $data['kurir'] ?? [];
    $ikut = in_array($saya->id, $ids, true);
    $malam = $data['malam'] ?? 1;
    [$namaMalam, $ikonMalam] = $PETA::MALAM[$malam];
    $orang = fn ($id) => $pemain->firstWhere('id', $id);
    $s = $ikut && ! $selesai && $fase === 'malam' ? $U::keadaan($room->id) : null;
    if ($s && isset($s['o'][$saya->id])) {
        $denah = $U::denah($room->id);
        $config = [
            'saya' => $saya->id, 'token' => $U::token($room, $saya->id), 'url' => route('game.kurir.gerak'), 'malam' => $malam, 'nama' => $namaMalam, 'K' => $PETA::K, 'tinggi' => $PETA::TINGGI, 'zona' => $U::ZONA,
            'sel' => $s['sel'], 'pintu' => (object) $s['pintu'], 'tembok' => $denah['tembok'], 'perabot' => $denah['perabot'], 'kolong' => $PETA::KOLONG, 'setor' => array_map(fn ($z) => ['x' => $z['x'], 'z' => $z['z'], 'butuh' => $z['butuh']], $s['setor']),
            'barang' => array_column($s['barang'], 'j'), 'jenis' => $PETA::BARANG, 'ruang' => array_map(fn ($r) => $r[0], $PETA::RUANG), 'hantu' => array_column($s['h'], 'j'), 'namaHantu' => array_map(fn ($h) => $h[0], $U::HANTU),
            'beli' => (object) array_map(fn ($b) => (object) $b, $data['beli']), 'awal' => $U::untukHp($s),
            'orang' => (object) collect($s['o'])->keys()->mapWithKeys(fn ($id) => [$id => ($p = $orang($id)) ? ['nama' => $id === $saya->id ? 'Kamu' : $p->nama, 'keluar' => (bool) $p->keluar, 'hewan' => $hewan($p), 'foto' => $tokoh($p)['foto'], 'emoji' => $tokoh($p)['emoji']] : ['nama' => '?', 'keluar' => true, 'foto' => null, 'emoji' => '🙂']])->all(),
        ];
    }
    $caraMain = [
        ['📦', 'Satu tim, tiga malam. Cari barang antik di dalam bangunan, lalu taruh di kotak setor yang menyala sampai targetnya cukup.'],
        ['🏺', 'Bawa pelan-pelan! Kebentur atau jatuh bikin nilainya turun, dan bisa hancur. Barang besar (brankas, patung, harpa) harus diangkat berdua.'],
        ['🛒', 'Gerobak bikin barang aman. Taruh barang di atasnya, lalu dorong bareng-bareng ke kotak setor.'],
        ['🟩', 'Target cukup? Pencet tombol di kotak setor, lalu semua yang masih hidup lari ke mobil. Mobil itu tempat aman.'],
        ['⛑️', 'Teman tumbang ninggalin helm. Bawa helmnya ke kotak setor atau mobil, dia bangkit lagi.'],
        ['🐭', 'Pencet C (di HP tombol 🐭) buat mengecil: langkahmu senyap dan bisa ngumpet di kolong meja atau ranjang. Tapi masuklah sebelum hantunya dekat, kalau dia lihat kamu masuk, percuma!'],
        ['🤏', 'Teman yang lagi mini bisa digendong! Arahkan ke dia lalu pegang kayak barang: bawa kabur, taruh di atas meja, atau lempar. Yang digendong tinggal membesar buat turun.'],
        ['🧂', 'Garam bikin hantu di dekatmu pingsan. Barang yang dilempar kena hantu juga bisa!'],
    ];
    $kunci = [['WASD', 'jalan'], ['Mouse', 'menengok'], ['Klik / Spasi', 'pegang & lepas barang / teman mini'], ['Roda mouse', 'jauh / dekatkan barang'], ['Klik kanan / T', 'lempar'], ['E', 'gerobak & tombol setor'], ['Shift', 'lari (berisik!)'], ['C', 'mengecil / balik besar'], ['F', 'senter'], ['G', 'garam'], ['M', 'perbesar peta'], ['H', 'panduan ini']];
@endphp

<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_19rem] lg:gap-5 lg:items-start">
<div class="min-w-0">
<div class="panggung-kurir relative -mx-3 sm:-mx-5 lg:mx-0 rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden bg-[#14121C] text-white">
    @if ($selesai)
        @php
            $menang = $room->isi('pemenang') === 'menang';
            $sebab = $data['hasil']['sebab'] ?? null;
            $catatan = collect($data['catatan'] ?? []);
            $gelar = collect([['setor', '💰', 'Paling banyak pencet setor', ' jt'], ['pecah', '🏺', 'Tangan paling licin', ' jt'], ['berisik', '📢', 'Paling berisik', ' langkah'], ['tolong', '⛑️', 'Penyelamat', '×'], ['tumbang', '👻', 'Langganan hantu', '×']])->map(function ($g) use ($catatan, $orang) {
                $n = $catatan->max($g[0]);

                return $n > 0 ? [$g[1], $g[2], $orang($catatan->search(fn ($c) => $c[$g[0]] === $n))?->nama, $n . $g[3]] : null;
            })->filter(fn ($g) => $g && $g[2]);
        @endphp
        <div class="absolute inset-0 overflow-y-auto {{ $menang ? 'bg-[#1F6B4A]' : 'bg-[#3A1D2E]' }}" @if ($menang) x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + r.height / 3) }, 300)" @endif>
            <div class="min-h-full grid place-items-center text-center p-5">
                <div class="w-full max-w-lg">
                    <div class="text-6xl juara-umpet">{{ $menang ? '🚚' : '👻' }}</div>
                    <h2 class="mt-2 font-display text-3xl sm:text-4xl font-extrabold">{{ $menang ? 'Tiga malam beres, semua kaya!' : ['waktu' => 'Kehabisan waktu!', 'tumbang' => 'Semua tumbang!'][$sebab] ?? 'Permainan diakhiri' }}</h2>
                    <p class="mt-1 font-bold">{{ $menang ? 'Kerja sama yang hebat.' : 'Malam ' . $malam . ' di ' . $namaMalam . '. Coba lagi, rumahnya bakal beda.' }}</p>
                    <div class="mt-4 inline-block rounded-2xl bg-[#FFD86B] text-charcoal-900 border-2 border-charcoal-900 px-6 py-2"><div class="text-xs font-extrabold">Total setoran</div><div class="font-display text-3xl font-extrabold tabular-nums">Rp {{ $data['setoran'] ?? 0 }} jt</div></div>
                    @if ($gelar->isNotEmpty())
                        <ul class="mt-4 space-y-1.5 text-sm font-bold text-left">
                            @foreach ($gelar as [$ikon, $judul, $nama, $n])
                                <li class="flex items-center gap-2 rounded-xl bg-black/25 px-3 py-1.5"><span>{{ $ikon }}</span><span class="flex-1">{{ $judul }}</span><span>{{ $nama }} ({{ $n }})</span></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    @elseif (! $ikut)
        <div class="absolute inset-0 grid place-items-center text-center p-6"><p class="font-display text-2xl font-extrabold">Kurirnya lagi di dalam rumah angker. Tunggu permainan berikutnya ya 📦</p></div>
    @elseif ($fase === 'toko')
        @php $siap = $data['siap'] ?? []; [$namaNanti, $ikonNanti] = $PETA::MALAM[$malam + 1]; @endphp
        <div wire:key="kurir-toko-{{ $malam }}" class="absolute inset-0 overflow-y-auto bg-[#2A1E3F]">
            <div class="min-h-full grid place-items-center p-4">
                <div class="w-full max-w-3xl">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div><h2 class="font-display text-2xl sm:text-3xl font-extrabold">Malam {{ $malam }} beres! 🛍️ Belanja dulu</h2><p class="text-sm font-bold text-white/80">Uangnya dipakai bareng, jadi rundingan dulu di chat. Berikutnya: {{ $ikonNanti }} {{ $namaNanti }}</p></div>
                        <div class="rounded-2xl bg-[#FFD86B] text-charcoal-900 border-2 border-charcoal-900 px-4 py-1.5 font-display text-2xl font-extrabold tabular-nums">Rp {{ $data['uang'] }} jt</div>
                    </div>
                    <div class="mt-4 grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach ($U::TOKO as $k => [$nama, $ikon, $ket, , $maks])
                            @php $punya = $data['beli'][$saya->id][$k] ?? 0; $harga = $U::harga($room, $saya->id, $k); @endphp
                            <button type="button" wire:key="toko-{{ $k }}" wire:click="aksi('beli', null, { kunci: '{{ $k }}' })" @disabled($punya >= $maks || $data['uang'] < $harga) class="tombol-samar rounded-2xl bg-white text-charcoal-900 text-left p-3 flex gap-3 items-center disabled:opacity-50">
                                <span class="text-4xl">{{ $ikon }}</span>
                                <span class="min-w-0 flex-1"><span class="block font-display font-extrabold leading-tight">{{ $nama }}</span><span class="block text-xs font-bold text-stone-600">{{ $ket }}</span>
                                    <span class="mt-1 flex items-center justify-between text-xs font-extrabold"><span>{{ str_repeat('●', $punya) . str_repeat('○', $maks - $punya) }}</span><span>{{ $punya >= $maks ? 'Penuh' : 'Rp ' . $harga . ' jt' }}</span></span></span>
                            </button>
                        @endforeach
                    </div>
                    <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                        <button type="button" wire:click="aksi('siap')" @disabled(in_array($saya->id, $siap, true)) class="tombol-umpet rounded-2xl bg-[#30A46C] disabled:bg-stone-500 px-8 py-3 font-display text-lg font-extrabold">{{ in_array($saya->id, $siap, true) ? 'Nunggu yang lain (' . count($siap) . '/' . count($ids) . ')' : 'Siap berangkat!' }}</button>
                        <span class="font-display font-extrabold tabular-nums">Berangkat otomatis {{ $U::sisa($room) }} dtk</span>
                    </div>
                </div>
            </div>
        </div>
    @elseif (isset($config))
        <div wire:ignore wire:key="kurir-dunia-{{ $data['mulai_at'] }}" class="absolute inset-0 select-none" x-data="kurirAngker(@js($config))">
            <div class="absolute inset-0"><canvas x-ref="kanvas" class="block w-full h-full touch-none" aria-label="Bangunan angker 3D"></canvas></div>
            <div class="bahaya-kurir" :style="`opacity:${bahaya}`" :class="dikejar && 'kejar'"></div>
            <div x-show="kolong && ! mati" x-cloak x-transition.opacity class="kolong-kurir absolute inset-0 pointer-events-none"></div>
            <div class="luka-kurir" :style="`opacity:${luka}`"></div>
            <div x-show="mati" x-cloak class="absolute inset-0 pointer-events-none bg-[#3B6FA8]/25"></div>

            {{-- Titik bidik & info barang --}}
            <div x-show="! mati && ! muat" class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 pointer-events-none"><div class="rounded-full border-2 border-white/90 transition-all" :class="pegang ? 'w-3 h-3 bg-[#FFD86B]' : bidik ? 'w-5 h-5' : 'w-1.5 h-1.5 bg-white/80'"></div></div>
            <div x-show="bidik && ! mati" x-cloak class="absolute left-1/2 -translate-x-1/2 pointer-events-none text-center" :class="bidik?.orang && ! sentuh ? 'top-[80%]' : 'top-[66%]'">
                <div class="inline-flex items-center gap-2 rounded-xl bg-[#14121C]/85 border border-white/25 px-3 py-1.5 whitespace-nowrap"><span class="text-xl" x-text="bidik?.ikon"></span><span class="font-extrabold text-sm" x-text="bidik?.nama"></span><span x-show="bidik && ! bidik.helm && ! bidik.orang" class="font-extrabold text-sm text-[#FFD86B] tabular-nums" x-text="`Rp ${bidik?.nilai} jt`"></span></div>
                <div class="mt-1 text-xs font-extrabold" :class="bidik?.kurang ? 'text-[#FF9D92]' : 'text-white/90'" x-text="bidik?.kurang ? 'Berat! Panggil 1 orang lagi' : pegang ? (sentuh ? '' : 'Klik lepas · klik kanan lempar') : bidik?.orang ? (sentuh ? '' : 'Klik buat gendong') : bidik?.helm ? 'Bawa ke kotak setor / mobil' : bidik?.berat ? 'Berat, angkat berdua' : sentuh ? '' : 'Klik buat pegang'"></div>
            </div>

            {{-- Atas kiri: peta & teman --}}
            <div class="kiri-kurir absolute top-2 left-2 sm:top-3 sm:left-3 space-y-1.5">
                <button type="button" @click="petaBesar = ! petaBesar; $el.blur()" aria-label="Peta" class="block rounded-2xl bg-[#14121C]/80 border-2 border-white/30 p-1"><canvas x-ref="peta" :class="petaBesar ? 'w-64 h-64 sm:w-96 sm:h-96' : 'w-20 h-20 sm:w-36 sm:h-36'"></canvas></button>
                <div class="hidden sm:block text-xs font-extrabold bg-[#14121C]/70 rounded-lg px-2 py-0.5 w-fit" x-text="ruang"></div>
                <template x-for="t in teman" :key="t.id"><div class="flex items-center gap-1.5 text-[11px] sm:text-xs font-extrabold bg-[#14121C]/70 rounded-lg px-2 py-0.5 w-fit"><span class="w-2.5 h-2.5 rounded-full" :style="`background:${t.warna}`"></span><span class="max-w-20 truncate" x-text="t.nama"></span><span x-text="t.mati ? '⛑️' : pulang && t.pulang ? '🚚' : ''"></span><span x-show="! t.mati" class="w-9 h-1.5 rounded bg-white/25 overflow-hidden"><span class="block h-full bg-[#7CFFA8]" :style="`width:${t.hp}%`"></span></span></div></template>
            </div>
            {{-- Atas tengah: tujuan --}}
            <div class="absolute top-2 sm:top-3 left-1/2 -translate-x-1/2 pointer-events-none text-center" :class="petaBesar && 'max-sm:hidden'">
                <div class="inline-block rounded-2xl border-2 px-3 py-1" :class="pulang ? 'bg-[#1F6B4A] border-[#7CFFA8] kedip-bahaya' : isi >= butuh ? 'bg-[#1F6B4A]/90 border-[#7CFFA8]' : 'bg-[#14121C]/80 border-white/30'">
                    <div class="font-display font-extrabold text-sm sm:text-lg tabular-nums whitespace-nowrap" x-text="pulang ? '🚚 Semua ke mobil!' : `🟩 Rp ${isi} / ${butuh} jt`"></div>
                    <div class="text-[10px] sm:text-xs font-bold" x-text="pulang ? 'Ditunggu semua yang masih hidup' : isi >= butuh ? 'Cukup! Pencet tombol setor' : cfgSetor > 1 ? `Titik setor ${ke + 1} dari ${cfgSetor}` : 'Taruh barang di kotak setor'" x-data="{ cfgSetor: {{ count($config['setor']) }} }"></div>
                </div>
            </div>
            <div class="absolute top-2 right-2 sm:top-3 sm:right-3 flex flex-col items-end gap-1.5">
                <div class="rounded-xl border-2 px-2.5 py-1 font-display font-extrabold tabular-nums" :class="sisa <= 60 ? 'bg-[#E5484D] border-white kedip-bahaya' : 'bg-[#14121C]/80 border-white/30'" x-text="waktu()" aria-label="Sisa waktu"></div>
                <button type="button" @click="panduan = true" class="rounded-xl bg-white text-charcoal-900 border-2 border-charcoal-900 px-2.5 py-1 text-xs font-extrabold">❓<span class="hidden sm:inline"> Cara main</span></button>
            </div>

            <div class="absolute top-[22%] inset-x-3 text-center pointer-events-none"><template x-if="pesan"><div class="pesan-umpet inline-block rounded-2xl border-2 border-charcoal-900 px-4 py-2 font-display font-extrabold text-sm sm:text-lg text-charcoal-900" :class="{ 'bg-[#8CE99A]': nada === 'bagus', 'bg-[#FF9D92]': nada === 'jelek', 'bg-white': nada === 'info' }" x-text="pesan"></div></template></div>
            <div x-show="kolong && ! mati" x-cloak x-transition.opacity class="absolute inset-0 pointer-events-none grid justify-items-center items-start pt-24 sm:pt-20"><span class="rounded-full border-2 border-charcoal-900 px-4 py-1.5 font-display font-extrabold text-sm sm:text-base text-charcoal-900" :class="kolong === 2 ? 'bg-[#FF9D92] kedip-bahaya' : 'bg-[#8CE99A]'" x-text="kolong === 2 ? '😱 Ketahuan! Dia lihat kamu masuk' : '🫣 Aman di kolong'"></span></div>
            <div x-show="digendong && ! mati" x-cloak x-transition.opacity class="absolute inset-0 pointer-events-none grid justify-items-center items-start pt-24 sm:pt-20"><span class="rounded-full border-2 border-charcoal-900 bg-[#FFD86B] px-4 py-1.5 font-display font-extrabold text-sm sm:text-base text-charcoal-900" x-text="`🐭 Digendong ${digendong} · ${sentuh ? 'pencet Besar' : 'C'} buat turun`"></span></div>
            <div x-show="mati" x-cloak class="absolute bottom-24 inset-x-0 text-center pointer-events-none font-display font-extrabold">👻 Kamu jadi arwah, bebas keliling. Tunggu teman bawa helmmu ⛑️</div>
            <div x-show="putus" x-cloak class="absolute top-1/2 inset-x-0 text-center pointer-events-none"><span class="rounded-xl bg-[#E5484D] px-4 py-2 font-extrabold">Koneksi putus, nyambung lagi…</span></div>
            <div x-show="tamat" x-cloak x-transition.opacity.duration.700ms class="absolute inset-0 grid place-items-center text-center bg-[#14121C]/85"><div class="spanduk-kapal"><div class="text-7xl" x-text="tamat === 'beres' ? '🚚' : '👻'"></div><p class="font-display text-3xl font-extrabold" x-text="{ beres: 'Malam ini beres!', tumbang: 'Semua tumbang…', waktu: 'Waktu habis…', berhenti: 'Diakhiri' }[tamat]"></p></div></div>

            {{-- Bawah: nyawa, tenaga, suara --}}
            <div x-show="! mati" class="absolute left-3 pointer-events-none space-y-1" :class="sentuh ? 'nyawa-kurir bottom-36 w-28' : 'bottom-3 w-52'">
                <div class="flex items-center gap-1.5 text-xs font-extrabold"><span>❤️</span><span class="flex-1 h-3 rounded-full bg-black/60 border border-white/40 overflow-hidden"><span class="block h-full transition-all" :class="hp / maks > .35 ? 'bg-[#E5484D]' : 'bg-[#FF5A4E] kedip-bahaya'" :style="`width:${hp / maks * 100}%`"></span></span><span class="tabular-nums w-7" x-text="hp"></span></div>
                <div class="flex items-center gap-1.5 text-xs font-extrabold"><span>👟</span><span class="flex-1 h-2 rounded-full bg-black/60 border border-white/40 overflow-hidden"><span class="block h-full" :class="lelah ? 'bg-stone-400' : 'bg-[#FFD86B]'" :style="`width:${tenaga}%`"></span></span><span class="w-7"></span></div>
                <div class="flex items-center gap-1.5 text-xs font-extrabold"><span>👂</span><span class="flex gap-0.5 items-end"><template x-for="i in 6" :key="i"><span class="w-2 rounded-sm transition-all" :style="`height:${4 + i * 2}px;background:${suara * 2 >= i ? (i > 4 ? '#FF5A4E' : i > 2 ? '#FFD86B' : '#7CFFA8') : 'rgba(255,255,255,.22)'}`"></span></template></span><span x-text="jongkok ? 'Senyap' : suara >= 2 ? 'Berisik!' : ''"></span></div>
            </div>
            <div x-show="! sentuh && ! mati" class="absolute bottom-3 right-3 flex flex-wrap justify-end gap-1.5 text-xs font-extrabold pointer-events-none max-w-[55%]">
                <span x-show="dekat !== null || dorong" class="rounded-lg bg-[#FFD86B] text-charcoal-900 px-2 py-1" x-text="dorong ? 'E · lepas gerobak' : dekat === 'setor' ? 'E · SETOR!' : 'E · dorong gerobak'"></span>
                <span class="rounded-lg bg-[#14121C]/75 px-2 py-1" :class="garam < 1 && 'opacity-50'" x-text="`G · 🧂 ${garam}`"></span><span class="rounded-lg bg-[#14121C]/75 px-2 py-1" x-text="senter ? 'F · 🔦 nyala' : 'F · 🔦 mati'"></span><span class="rounded-lg px-2 py-1" :class="jongkok ? 'bg-[#7CFFA8] text-charcoal-900' : 'bg-[#14121C]/75'" x-text="jongkok ? 'C · 🐭 mini' : 'C · mengecil'"></span>
            </div>
            <div x-show="! sentuh && ! terkunci && ! panduan && ! muat && ! tamat" x-cloak class="absolute bottom-14 inset-x-0 text-center pointer-events-none"><span class="rounded-xl bg-white text-charcoal-900 px-3 py-1.5 text-sm font-extrabold">Klik layar atau jalan buat mulai</span></div>

            {{-- Kontrol sentuh --}}
            <template x-if="sentuh"><div>
                <div x-ref="stik" @pointerdown.prevent="stikMulai($event)" @pointermove="stikGerak($event)" @pointerup="stikLepas()" @pointercancel="stikLepas()" class="absolute left-4 bottom-4 w-28 h-28 rounded-full bg-black/35 border-2 border-white/60 touch-none"><div class="absolute left-1/2 top-1/2 w-12 h-12 -ml-6 -mt-6 rounded-full bg-white border-2 border-charcoal-900 pointer-events-none" :style="`transform:translate(${stik.x * 34}px,${stik.y * 34}px)`"></div></div>
                <div x-show="! mati" class="absolute right-3 bottom-20 grid grid-cols-3 gap-2 justify-items-end items-end touch-none">
                    <button type="button" @pointerdown.prevent="gantiSenter()" class="tombol-kurir" :class="senter ? 'bg-[#B8860B]' : 'bg-[#4A4560]'" aria-label="Senter">🔦</button>
                    <button type="button" @pointerdown.prevent="pakaiGaram()" class="tombol-kurir bg-[#4A4560]" :class="garam < 1 && 'opacity-50'" aria-label="Garam">🧂<small x-text="garam"></small></button>
                    <button type="button" x-show="(dekat !== null || dorong) && ! pegang" @pointerdown.prevent="aksiKerja()" class="tombol-kurir bg-[#30A46C]" aria-label="Kerjakan"><span x-text="dorong ? '✋' : dekat === 'setor' ? '🟩' : '🛒'"></span><small x-text="dorong ? 'Lepas' : dekat === 'setor' ? 'Setor' : 'Dorong'"></small></button><span x-show="dekat === null && ! dorong && ! pegang"></span>
                    <button type="button" @pointerdown.prevent="gantiJongkok()" class="tombol-kurir" :class="jongkok ? 'bg-[#30A46C]' : 'bg-[#4A4560]'"><span x-text="jongkok ? '🧍' : '🐭'"></span><small x-text="jongkok ? 'Besar' : 'Mengecil'"></small></button>
                    <button type="button" @pointerdown.prevent="gantiLari()" class="tombol-kurir" :class="lari ? 'bg-[#E07A3F]' : 'bg-[#4A4560]'">🏃<small>Lari</small></button>
                    <button type="button" @pointerdown.prevent="aksiPegang()" :disabled="! bidik && ! pegang" class="tombol-kurir besar bg-[#7A5AF8] disabled:opacity-50"><span x-text="pegang ? '🖐️' : '✊'"></span><small x-text="pegang ? 'Lepas' : 'Pegang'"></small></button>
                    <button type="button" x-show="pegang" @pointerdown.prevent="aksiLempar()" class="tombol-kurir bg-[#E5484D] col-start-3 row-start-1">💨<small>Lempar</small></button>
                </div>
            </div></template>

            <div x-show="muat" class="absolute inset-0 grid place-items-center text-center bg-[#14121C]"><div><div class="text-6xl juara-umpet">{{ $ikonMalam }}</div><p class="mt-2 font-display font-extrabold text-xl">Malam {{ $malam }}: {{ $namaMalam }}</p></div></div>
            <div x-show="gagal" x-cloak class="absolute inset-0 grid place-items-center text-center p-6 bg-cream-50 text-charcoal-900"><p class="font-bold">Browser ini nggak bisa nampilin 3D. Coba buka di Chrome / Safari terbaru, atau nyalain akselerasi hardware.</p></div>

            <div x-show="panduan" x-cloak x-transition.opacity class="absolute inset-0 z-20 bg-black/70 overflow-y-auto" @click.self="tutupPanduan()">
                <div class="min-h-full grid place-items-center p-3" @click.self="tutupPanduan()"><div class="w-full max-w-4xl rounded-3xl bg-cream-50 text-charcoal-900 border-2 border-charcoal-900 p-4 sm:px-6">
                    <h2 class="font-display text-2xl font-extrabold text-center">Cara main Kurir Angker 📦</h2>
                    <ul class="mt-2 grid sm:grid-cols-2 lg:grid-cols-3 gap-x-5 gap-y-2 text-sm font-semibold">@foreach ($caraMain as [$ikon, $teks])<li class="flex gap-2 items-start"><span class="text-xl leading-none">{{ $ikon }}</span><span>{{ $teks }}</span></li>@endforeach</ul>
                    <h3 class="mt-3 font-display font-extrabold">Hantu di sini</h3>
                    <ul class="mt-1 grid sm:grid-cols-2 gap-x-5 gap-y-1.5 text-sm font-semibold">@foreach (array_unique($config['hantu']) as $h)<li class="flex gap-2"><span class="text-xl leading-none">{{ $U::HANTU[$h][1] }}</span><span><b>{{ $U::HANTU[$h][0] }}:</b> {{ $U::HANTU[$h][2] }}</span></li>@endforeach</ul>
                    <h3 class="mt-3 font-display font-extrabold">Tombol</h3>
                    <div x-show="! sentuh" class="mt-1 grid grid-cols-2 sm:grid-cols-4 gap-1.5 text-xs font-bold">@foreach ($kunci as [$t, $g])<div class="flex items-center gap-1.5"><kbd class="shrink-0 rounded-md border-2 border-charcoal-900 bg-white px-1.5 py-0.5 font-extrabold">{{ $t }}</kbd><span>{{ $g }}</span></div>@endforeach</div>
                    <p x-show="sentuh" class="mt-1 text-sm font-semibold">Stik kiri buat jalan, geser layar buat menengok. ✊ pegang / lepas, 💨 lempar, 🛒 dorong gerobak, 🐭 mengecil (bisa masuk kolong), 🏃 lari, 🔦 senter, 🧂 garam.</p>
                    <button type="button" @click="tutupPanduan()" class="mt-4 w-full py-3 rounded-2xl bg-[#7A5AF8] text-white font-display font-extrabold text-lg border-2 border-charcoal-900 shadow-[0_5px_0_#1E1E1E]">Masuk rumahnya!</button>
                </div></div>
            </div>
        </div>
    @else
        <div class="absolute inset-0 grid place-items-center"><p class="font-display font-extrabold">Sebentar…</p></div>
    @endif
</div>

@if ($host && ! $selesai)
    <div class="text-center mt-3">
        <button type="button" wire:click="lanjut" @if ($fase !== 'toko') wire:confirm="Akhiri permainan sekarang?" @endif class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">{{ $fase === 'toko' ? 'Berangkat sekarang' : 'Akhiri permainan' }}</button>
    </div>
@endif
</div>
<aside class="hidden lg:block lg:sticky lg:top-28 lg:h-[calc(100vh-10rem)]">
    <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
</aside>
</div>
