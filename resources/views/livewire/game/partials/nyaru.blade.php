{{-- Nyaru — dunia 3D di resources/js/components/nyaru*.js (wire:ignore per main); hasil & juara dirender di sini --}}
@php
    $U = \App\Support\Game\Nyaru::class;
    $data = $room->data ?? [];
    $selesai = $room->status === 'selesai';
    $fase = $room->fase;
    $urutan = $data['urutan'] ?? [];
    $pencari = $data['pencari'] ?? [];
    $ketemu = $data['ketemu'] ?? [];
    $peta = \App\Support\Game\NyaruPeta::untukHp($data['peta']);
    $ikut = in_array($saya->id, $urutan, true);
    $sayaPencari = in_array($saya->id, $pencari, true);
    $orang = fn ($id) => $pemain->firstWhere('id', $id);
    $sembunyi = $selesai ? [] : $U::sembunyi($room);
    if ($ikut && ! $selesai) {
        $status = [
            'main' => $data['mulai_at'], 'fase' => $fase, 'sisa' => max(0, round(now()->diffInMilliseconds($U::batas($room), false) / 1000, 1)), 'tersisa' => count($sembunyi), 'siap' => $data['siap'],
            'ketemuInfo' => (object) array_map(fn ($k) => [$orang($k['oleh'])?->nama ?? '?', $k['detik']], $ketemu),
        ];
        // Selama masih ngecat, pencari nggak dikasih tahu posisi yang sembunyi
        $terlihat = $fase === 'cat' ? ($sayaPencari ? $pencari : array_diff($urutan, $pencari)) : $urutan;
        $config = [
            'saya' => $saya->id, 'token' => $U::token($room, $saya->id), 'main' => $data['mulai_at'], 'fase' => $fase, 'sisa' => $status['sisa'], 'pencari' => $pencari, 'ketemu' => array_keys($ketemu),
            'url' => route('game.nyaru.gerak'), 'urlSimpan' => route('game.nyaru.simpan'), 'urlKulit' => route('game.nyaru.kulit', ['pemain' => '0000']), 'maksKulit' => $U::MAKS_KULIT,
            'peta' => $peta, 'waktuCari' => $U::WAKTU_CARI, 'waktuHasil' => $U::WAKTU_HASIL, 'jedaTetes' => $U::JEDA_TETES, 'jarak' => $U::JARAK, 'tangki' => $U::TANGKI,
            'awal' => (object) array_map(fn ($p) => [$p['x'], $p['y'], $p['z'], $p['a'], $p['p'], $p['s'], $p['n']], $U::posisi($room->id, [...$terlihat, $saya->id])),
            'orang' => (object) collect($urutan)->filter(fn ($id) => $orang($id) && ! $orang($id)->keluar)->mapWithKeys(fn ($id) => [$id => ['nama' => $id === $saya->id ? 'Kamu' : $orang($id)->nama]])->all(),
        ];
    }
    $caraMain = [
        ['🦎', 'Badanmu putih polos. Kamu punya ' . $U::WAKTU_CAT . ' detik buat cari tempat dan ngecat badanmu sampai menyatu sama sekitarnya.'],
        ['🧗', 'Kamu bisa nempel! Dekati dinding lalu pencet Nempel. Habis itu bisa merayap ke atas dan memutar badan.'],
        ['💉', 'Pakai Pipet buat nyedot warna langsung dari dinding atau benda, lalu sapukan ke badan. Geser di luar badan buat muter pandangan.'],
        ['🕺', 'Ada 8 pose: bintang, angkat tangan, rebah miring, meringkuk, sampai bungkuk. Pilih yang paling cocok sama tempatmu, lalu diam.'],
        ['🔫', 'Pencari bawa pistol air. Yang kena catnya luntur dan ketahuan. Airnya cuma ' . $U::TANGKI . ' semprotan, ngisinya pelan-pelan.'],
        ['💧', 'Tiap ' . $U::JEDA_TETES . ' detik muncul lingkaran pink di lantai dekat yang sembunyi. Bertahan ' . intdiv($U::WAKTU_CARI, 60) . ' menit? Kamu menang!'],
    ];
    $kunci = $sayaPencari
        ? [['WASD', 'jalan'], ['Mouse', 'menengok'], ['Klik / Spasi', 'semprot'], ['H', 'panduan ini']]
        : [['WASD', 'jalan / merayap'], ['Mouse', 'menengok'], ['E', 'nempel dinding'], ['Spasi', 'lompat'], ['R', 'putar badan'], ['1–8', 'pose'], ['F', 'mulai / selesai ngecat'], ['Klik kanan', 'sedot warna'], ['B G X', 'kuas, ember, hapus'], ['[ ]', 'ukuran kuas'], ['Z', 'batal'], ['H', 'panduan ini']];
@endphp

<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_19rem] lg:gap-5 lg:items-start">
<div class="min-w-0">
<div class="panggung-umpet panggung-nyaru relative -mx-3 sm:-mx-5 lg:mx-0 rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden" style="background: {{ $peta['latar'] }}">
    @if ($selesai)
        @php $juara = collect($room->isi('pemenang_ids', []))->map($orang)->filter(); @endphp
        <div class="absolute inset-0 grid place-items-center text-center p-6 bg-[#7C3AED] text-white" x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + r.height / 3) }, 300)">
            <div>
                <div class="flex flex-wrap justify-center gap-3 mb-4">
                    @foreach ($juara as $j)<div class="juara-umpet">@include('livewire.skd.partials.avatar', ['k' => $tokoh($j), 'ukuran' => $juara->count() > 2 ? 'w-16 h-16 text-3xl' : 'w-24 h-24 text-5xl'])</div>@endforeach
                </div>
                <h2 class="font-display text-3xl sm:text-4xl font-extrabold">{{ $juara->isEmpty() ? 'Nggak ada yang menang' : $juara->pluck('nama')->join(', ', ' & ') . ' menang!' }}</h2>
                <p class="mt-1 font-semibold">{{ $room->isi('pemenang') === 'pencari' ? 'Semua bunglon ketemu' : 'Nyarunya sempurna sampai akhir' }} di {{ $peta['nama'] }}</p>
                <div class="mt-4 space-y-1 text-sm font-bold text-white/85">
                    @foreach ($ketemu as $id => $k)<p>💦 {{ $orang($id)?->nama }} disemprot {{ $orang($k['oleh'])?->nama }} di detik {{ $k['detik'] }}</p>@endforeach
                </div>
            </div>
        </div>
    @elseif (! $ikut)
        <div class="absolute inset-0 grid place-items-center text-center p-6 bg-[#7C3AED] text-white"><div><p class="font-display text-2xl font-extrabold">{{ $peta['emoji'] }} {{ $peta['nama'] }}</p><p class="mt-1 font-semibold">{{ count($sembunyi) }} bunglon masih nyaru</p></div></div>
    @else
        <div id="nyaru-status" hidden data-s="{{ json_encode($status) }}"></div>
        <div wire:ignore wire:key="ny-dunia-{{ $data['mulai_at'] }}" class="absolute inset-0 select-none text-white" x-data="nyaru(@js($config))">
            <div class="absolute inset-0"><canvas x-ref="kanvas" class="block w-full h-full touch-none" :class="cat && (alat === 'pipet' ? 'cursor-crosshair' : 'cursor-none')" aria-label="Ruangan 3D {{ $peta['nama'] }}"></canvas></div>
            <div class="bahaya-nyaru" :style="`opacity:${bahaya}`"></div>

            {{-- Atas --}}
            <div class="absolute top-2 inset-x-2 sm:top-3 sm:inset-x-3 flex items-start justify-between gap-2 pointer-events-none">
                <div class="rounded-2xl bg-[#22242E] px-3 py-2">
                    <div class="font-display font-extrabold text-sm leading-tight">{{ $peta['emoji'] }} {{ $peta['nama'] }}</div>
                    <div class="text-xs font-bold text-white/80" x-text="fase === 'cat' ? `${siap} dari ${tersisa} siap` : `${tersisa} bunglon masih nyaru`"></div>
                </div>
                <div class="flex flex-col items-end gap-1.5">
                    <div class="rounded-2xl px-3 py-2 font-display font-extrabold text-2xl leading-none tabular-nums" :class="sisa <= 15 && fase !== 'hasil' ? 'bg-red-600 detak-umpet' : 'bg-[#22242E]'" x-text="waktu()" aria-label="Sisa waktu"></div>
                    <button type="button" @click="bukaPanduan()" class="pointer-events-auto rounded-xl bg-white text-charcoal-900 border-2 border-charcoal-900 px-2.5 py-1 text-xs font-extrabold">❓<span class="hidden sm:inline"> Cara main</span></button>
                </div>
            </div>
            <div class="absolute top-[4.6rem] sm:top-20 inset-x-3 text-center pointer-events-none"><template x-if="pesan"><div class="pesan-umpet inline-block rounded-2xl border-2 border-charcoal-900 px-4 py-2 font-display font-extrabold text-sm sm:text-lg text-charcoal-900" :class="{ 'bg-[#8CE99A]': nada === 'bagus', 'bg-[#FF9D92]': nada === 'jelek', 'bg-white': nada === 'info' }" x-text="pesan"></div></template></div>
            <div x-show="putus" x-cloak class="absolute top-1/2 inset-x-0 text-center pointer-events-none"><span class="rounded-xl bg-red-600 px-4 py-2 font-extrabold">Koneksi putus, nyambung lagi…</span></div>

            <div x-show="sentuh && ! cat && fase !== 'hasil'" x-cloak x-ref="stik" @pointerdown.prevent="stikMulai($event)" @pointermove="stikGerak($event)" @pointerup="stikLepas()" @pointercancel="stikLepas()" class="absolute left-3 bottom-4 w-28 h-28 rounded-full bg-black/30 border-2 border-white/70 touch-none"><div class="absolute left-1/2 top-1/2 w-12 h-12 -ml-6 -mt-6 rounded-full bg-white border-2 border-charcoal-900 pointer-events-none" :style="`transform:translate(${stik.x * 34}px,${stik.y * 34}px)`"></div></div>
            <div x-show="! sentuh && ! terkunci && ! panduan && ! muat && ! cat && fase !== 'hasil'" x-cloak class="absolute top-[64%] inset-x-0 text-center pointer-events-none"><span class="rounded-xl bg-white text-charcoal-900 border-2 border-charcoal-900 px-3 py-1.5 text-sm font-extrabold">Klik layar buat menengok pakai mouse</span></div>

            @if ($sayaPencari)
                <div x-show="fase !== 'hasil'" class="bidik-nyaru" aria-hidden="true"></div>
                <div x-show="fase === 'cat'" x-cloak class="absolute bottom-36 sm:bottom-5 inset-x-3 text-center pointer-events-none"><span class="inline-block rounded-2xl bg-[#22242E] px-4 py-2 font-extrabold text-sm">🔎 Kamu pencari. Hafalin ruangannya dulu, mereka lagi ngecat (belum kelihatan)</span></div>
                <div x-show="fase === 'cari'" x-cloak class="absolute right-3 bottom-12 lg:bottom-4 flex flex-col items-end gap-2">
                    <div class="rounded-2xl bg-[#22242E] px-3 py-2 flex items-center gap-1.5" aria-label="Isi air"><template x-for="i in {{ $U::TANGKI }}" :key="i"><span class="relative w-4 h-7 rounded-md bg-white/20 overflow-hidden"><span class="absolute inset-x-0 bottom-0 bg-[#56C8F5]" :style="`height:${Math.max(0, Math.min(1, air - i + 1)) * 100}%`"></span></span></template></div>
                    <button type="button" x-show="sentuh" @pointerdown.prevent="tembak()" class="tombol-umpet touch-none w-24 h-24 rounded-full bg-[#1C8FC9] font-display font-extrabold text-lg disabled:bg-stone-500" :disabled="air < 1">Semprot!</button>
                </div>
            @else
                {{-- Jalan-jalan: nempel, lompat, putar, pose, ngecat --}}
                <div x-show="! cat && ! ketemu && fase !== 'hasil'" class="absolute right-3 bottom-12 lg:bottom-4 flex flex-col items-end gap-2 max-w-[62%]">
                    <button type="button" x-show="fase === 'cat'" @click="tekanSiap()" class="tombol-samar rounded-xl px-4 h-11 font-extrabold text-sm" :class="sudahSiap ? 'bg-[#8CE99A] text-charcoal-900' : 'bg-white text-charcoal-900'" x-text="sudahSiap ? '✓ Siap, nunggu yang lain' : 'Udah nyaru, siap!'"></button>
                    <div class="flex flex-wrap justify-end gap-2 text-charcoal-900">
                        <button type="button" @click="tempelDinding()" x-show="nempel || dekat" class="tombol-samar h-11 px-3 rounded-xl bg-[#8DE3EC] font-extrabold text-sm"><span x-text="nempel ? 'Lepas' : 'Nempel'"></span><kbd x-show="! sentuh" class="tuts-nyaru">E</kbd></button>
                        <button type="button" @click="putar()" class="tombol-samar h-11 px-3 rounded-xl bg-[#FFD666] font-extrabold text-sm">Putar<kbd x-show="! sentuh" class="tuts-nyaru">R</kbd></button>
                        <button type="button" x-show="sentuh && ! nempel" @pointerdown.prevent="lompat()" class="tombol-samar h-11 px-3 rounded-xl bg-white font-extrabold text-sm">Lompat</button>
                        <button type="button" @click="bukaPose = ! bukaPose" class="tombol-samar h-11 px-3 rounded-xl bg-white font-extrabold text-sm">Pose<kbd x-show="! sentuh" class="tuts-nyaru">1–8</kbd></button>
                    </div>
                    <button type="button" @click="gantiCat()" class="tombol-umpet rounded-2xl bg-[#7C3AED] text-white px-6 h-14 font-display font-extrabold text-lg">🎨 Cat badan<kbd x-show="! sentuh" class="tuts-nyaru">F</kbd></button>
                </div>
                <div x-show="bukaPose" x-cloak x-transition @click.outside="bukaPose = false" class="absolute right-3 bottom-56 lg:bottom-48 grid grid-cols-4 gap-1.5 rounded-2xl bg-[#22242E] p-2">
                    @foreach ([['Berdiri', '🧍'], ['Bintang', '⭐'], ['Jongkok', '🐸'], ['Bola', '🫘'], ['Rebah', '😴'], ['Duduk', '🪑'], ['Jungkir', '🙃'], ['Tiang', '🕯️']] as $i => [$nama, $ikon])
                        <button type="button" @click="pilihPose({{ $i }})" class="tombol-samar w-16 h-16 rounded-xl bg-white text-charcoal-900" :class="pose === {{ $i }} && 'dipakai'"><span class="block text-2xl leading-none">{{ $ikon }}</span><span class="block mt-1 text-xs font-extrabold">{{ $nama }}</span></button>
                    @endforeach
                </div>

                {{-- Papan cat --}}
                <div x-show="cat && fase !== 'hasil'" x-cloak class="papan-nyaru absolute inset-x-2 mx-auto sm:w-fit bottom-12 lg:bottom-3 rounded-2xl bg-[#22242E] border-2 border-charcoal-900 p-2 sm:p-3">
                    <div class="flex items-center gap-1.5 flex-wrap justify-center text-charcoal-900">
                        @foreach ([['pipet', '💉', 'Pipet', 'bg-[#8DE3EC]'], ['kuas', '🖌️', 'Kuas', 'bg-white'], ['ember', '🪣', 'Ember', 'bg-white'], ['hapus', '🧽', 'Hapus', 'bg-white']] as [$a, $ikon, $nama, $latar])
                            <button type="button" @click="pilihAlat('{{ $a }}')" class="tombol-samar h-12 min-w-14 px-2 rounded-xl {{ $latar }}" :class="alat === '{{ $a }}' && 'dipakai'"><span class="block text-lg leading-none">{{ $ikon }}</span><span class="block text-xs font-extrabold">{{ $nama }}</span></button>
                        @endforeach
                        <span class="flex items-center gap-1 rounded-xl bg-white/15 h-12 px-1.5">
                            @foreach ([6, 11, 18, 26] as $i => $d)
                                <button type="button" @click="pilihUkuran({{ $i }})" class="w-8 sm:w-9 h-10 grid place-items-center rounded-lg" :class="ukuran === {{ $i }} && 'bg-white/30'" aria-label="Ukuran kuas {{ $i + 1 }}"><span class="rounded-full border border-white/70" :style="`width:{{ $d }}px;height:{{ $d }}px;background:${alat === 'hapus' ? '#fff' : warna}`"></span></button>
                            @endforeach
                        </span>
                        <button type="button" @click="batal()" :disabled="! undo" class="tombol-samar h-12 px-3 rounded-xl bg-white font-extrabold text-sm disabled:opacity-40" aria-label="Batal">↩︎<span class="hidden sm:inline"> Batal</span></button>
                        <button type="button" @click="semua()" class="tombol-samar h-12 px-3 rounded-xl bg-[#FFD666] font-extrabold text-sm">Cat semua</button>
                    </div>
                    <div class="mt-2 flex items-center gap-1.5 flex-wrap justify-center">
                        <button type="button" @click="aturWarna = ! aturWarna" class="h-9 rounded-lg border-2 border-white px-3 text-xs font-extrabold" :style="`background:${warna};color:${hsl[2] > 55 ? '#1E1E1E' : '#fff'}`">Atur warna</button>
                        <template x-for="w in riwayat" :key="w"><button type="button" @click="pakaiWarna(w, false)" class="w-9 h-9 rounded-lg border-2" :class="w === warna ? 'border-white' : 'border-white/30'" :style="`background:${w}`" :aria-label="`Pakai warna ${w}`"></button></template>
                        <button type="button" @click="gantiCat()" class="tombol-samar h-11 px-4 rounded-xl bg-[#8CE99A] text-charcoal-900 font-display font-extrabold">Selesai<kbd x-show="! sentuh" class="tuts-nyaru">F</kbd></button>
                    </div>
                    <div x-show="aturWarna" x-cloak class="mt-2 grid gap-1.5 text-xs font-extrabold">
                        <label class="flex items-center gap-2"><span class="w-14">Warna</span><input type="range" min="0" max="359" :value="hsl[0]" @input="ubahHsl(0, $event.target.value)" class="geser-nyaru flex-1" style="background: linear-gradient(90deg,#f00,#ff0,#0f0,#0ff,#00f,#f0f,#f00)"></label>
                        <label class="flex items-center gap-2"><span class="w-14">Pekat</span><input type="range" min="0" max="100" :value="hsl[1]" @input="ubahHsl(1, $event.target.value)" class="geser-nyaru flex-1" :style="`background:linear-gradient(90deg,hsl(${hsl[0]} 0% ${hsl[2]}%),hsl(${hsl[0]} 100% ${hsl[2]}%))`"></label>
                        <label class="flex items-center gap-2"><span class="w-14">Terang</span><input type="range" min="0" max="100" :value="hsl[2]" @input="ubahHsl(2, $event.target.value)" class="geser-nyaru flex-1" :style="`background:linear-gradient(90deg,#000,hsl(${hsl[0]} ${hsl[1]}% 50%),#fff)`"></label>
                    </div>
                </div>
                <div x-show="cat" x-cloak class="absolute left-2 top-[4.6rem] sm:left-3 sm:top-20 flex flex-col gap-1.5 items-start">
                    <button type="button" @click="putar()" class="tombol-samar h-10 px-3 rounded-xl bg-[#FFD666] text-charcoal-900 font-extrabold text-sm">Putar</button>
                    <span class="rounded-lg bg-[#22242E] px-2 py-1 text-xs font-bold" x-text="tersimpan ? '✓ Tersimpan' : 'Menyimpan…'"></span>
                </div>
                <div x-show="bahaya > .25 && ! ketemu" x-cloak class="absolute right-3 top-28 sm:right-auto sm:left-1/2 sm:-translate-x-1/2 sm:top-32 whitespace-nowrap text-sm sm:text-base rounded-2xl bg-red-600 px-4 py-1.5 font-display font-extrabold pointer-events-none detak-umpet">👀 Pencari dekat, diam!</div>
                <div x-show="ketemu && fase === 'cari'" x-cloak class="absolute right-3 bottom-4 left-36 sm:left-auto mb-9 lg:mb-0 rounded-2xl bg-[#22242E] text-sm font-bold px-4 py-2">Kamu ketahuan. Jalan-jalan aja sambil nonton 👻</div>
            @endif

            {{-- Pameran lukisan --}}
            <template x-if="fase === 'hasil' && tur"><div class="absolute bottom-6 inset-x-3 text-center pointer-events-none"><div class="hasil-nyaru inline-block rounded-3xl border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] px-7 py-3 text-charcoal-900" :key="tur.n" :class="tur.selamat ? 'bg-[#8CE99A]' : 'bg-white'"><p class="font-display text-2xl sm:text-3xl font-extrabold" x-text="tur.nama"></p><p class="font-bold" x-text="tur.ket"></p></div></div></template>

            <div x-show="muat" class="absolute inset-0 grid place-items-center text-center" style="background: {{ $peta['latar'] }}"><div class="text-charcoal-900"><div class="text-7xl juara-umpet">🦎</div><p class="mt-2 font-display font-extrabold text-xl">Nyiapin cat…</p></div></div>
            <div x-show="gagal" x-cloak class="absolute inset-0 grid place-items-center text-center p-6 bg-cream-50 text-charcoal-900"><p class="font-bold">Browser ini nggak bisa nampilin 3D. Coba buka di Chrome / Safari terbaru, atau nyalain akselerasi hardware.</p></div>

            <div x-show="panduan" x-cloak x-transition.opacity class="absolute inset-0 z-20 bg-black/60 overflow-y-auto" @click.self="tutupPanduan()">
                <div class="min-h-full grid place-items-center p-3" @click.self="tutupPanduan()"><div class="w-full max-w-3xl rounded-3xl bg-cream-50 text-charcoal-900 border-2 border-charcoal-900 p-4 sm:px-6">
                    <h2 class="font-display text-2xl font-extrabold text-center">Cara main Nyaru</h2>
                    <p class="mt-1 text-center font-extrabold {{ $sayaPencari ? 'text-red-700' : 'text-[#6D28D9]' }}">{{ $sayaPencari ? 'Kali ini kamu pencarinya' : 'Kali ini kamu bunglon' }}</p>
                    <ul class="mt-3 grid sm:grid-cols-2 gap-x-6 gap-y-2.5 text-sm font-semibold">@foreach ($caraMain as [$ikon, $teks])<li class="flex gap-2.5 items-start"><span class="text-xl leading-none">{{ $ikon }}</span><span>{{ $teks }}</span></li>@endforeach</ul>
                    <div x-show="! sentuh" class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-1.5 text-xs font-bold">@foreach ($kunci as [$t, $g])<div class="flex items-center gap-1.5"><kbd class="shrink-0 rounded-md border-2 border-charcoal-900 bg-white px-1.5 py-0.5 font-extrabold">{{ $t }}</kbd><span>{{ $g }}</span></div>@endforeach</div>
                    <p x-show="sentuh" class="mt-3 text-sm font-semibold">Stik kiri buat jalan, geser layar buat menengok.{{ $sayaPencari ? '' : ' Waktu ngecat: sapu di badan buat ngecat, geser di luar badan buat muter, cubit buat mendekat.' }}</p>
                    <button type="button" @click="tutupPanduan()" class="mt-4 w-full py-3 rounded-2xl bg-[#7C3AED] text-white font-display font-extrabold text-lg border-2 border-charcoal-900 shadow-[0_5px_0_#1E1E1E] active:translate-y-1 active:shadow-[0_1px_0_#1E1E1E]">{{ $sayaPencari ? 'Siap nyari!' : 'Siap nyaru!' }}</button>
                </div></div>
            </div>
        </div>
    @endif
</div>

@if ($host && ! $selesai)
    <div class="text-center mt-3" x-data="{ yakin: false }" wire:key="ny-host-{{ $fase }}">
        <button type="button" x-show="! yakin" @click="yakin = true" class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">{{ ['cat' => 'Mulai cari sekarang', 'cari' => 'Akhiri permainan'][$fase] ?? 'Lihat juara' }}</button>
        <span x-show="yakin" x-cloak class="inline-flex gap-2"><button type="button" wire:click="lanjut" class="px-4 py-1.5 rounded-xl bg-[#7C3AED] text-white border-2 border-charcoal-900 text-xs font-extrabold">Ya, lanjut</button><button type="button" @click="yakin = false" class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">Batal</button></span>
    </div>
@endif
</div>
<aside class="hidden lg:block lg:sticky lg:top-28 lg:h-[calc(100vh-11rem)]">
    <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
</aside>
</div>
