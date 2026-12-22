{{-- Petak Umpet Kantor — dunia 3D di resources/js/components/umpet*.js (wire:ignore per ronde); skor & hasil dirender di sini --}}
@php
    $U = \App\Support\Game\Umpet::class;
    $data = $room->data ?? [];
    $selesai = $room->status === 'selesai';
    $fase = $room->fase;
    $urutan = $data['urutan'] ?? [];
    $pencari = $data['pencari'] ?? [];
    $ketemu = $data['ketemu'] ?? [];
    $poin = $data['poin'] ?? [];
    $peta = \App\Support\Game\UmpetPeta::untukHp($data['peta']);
    $ikut = in_array($saya->id, $urutan, true);
    $sayaPencari = in_array($saya->id, $pencari, true);
    $orang = fn ($id) => $pemain->firstWhere('id', $id);
    $WARNA = ['#E5484D', '#3E63DD', '#30A46C', '#E59A00', '#8E4EC6', '#E93D82', '#12A594', '#F76B15'];
    $hasil = $data['hasil'] ?? null;
    $jumlahRonde = count($data['antrian'] ?? []);
    $sembunyi = $selesai ? [] : $U::sembunyi($room);

    if ($ikut && ! $selesai) {
        $status = [
            'ronde' => $room->ronde, 'fase' => $fase, 'sisa' => max(0, round(now()->diffInMilliseconds($U::batas($room), false) / 1000, 1)),
            'ketemu' => array_keys($ketemu), 'tebakan' => $data['tebakan'], 'kejadian' => $data['kejadian'], 'samar' => $data['samar'][$saya->id] ?? null,
            'sisaTebak' => $data['sisa_tebak'][$saya->id] ?? 0, 'berikut' => $data['berikut'][$saya->id] ?? null,
            'ubah' => $fase === 'cari' ? $U::JEDA_UBAH * ($data['ubah_ke'] + 1) : 0, 'tersisa' => count($sembunyi),
        ];
        $config = [
            'saya' => $saya->id, 'token' => $U::token($room, $saya->id), 'url' => route('game.umpet.gerak'), 'ronde' => $room->ronde, 'fase' => $fase,
            'peta' => $peta, 'barang' => $data['barang'], 'pencari' => $pencari, 'samar' => $data['samar'][$saya->id] ?? null, 'jari' => \App\Support\Game\UmpetPeta::JARI,
            'foto' => $U::foto($room, $peta['kunci'] === 'galeri' ? 25 : 5),
            'waktuCari' => $U::WAKTU_CARI, 'jedaCekikik' => $U::JEDA_CEKIKIK, 'jedaKabur' => $U::JEDA_KABUR,
            // Pencari nggak dikasih posisi yang sembunyi dari sini; nanti dari endpoint gerak setelah fase cari
            'awal' => (object) collect($U::posisi($room->id, $sayaPencari ? $pencari : $urutan))->map(fn ($p) => [$p['x'], $p['z'], $p['a']])->all(),
            'orang' => collect($urutan)->filter(fn ($id) => $orang($id) && ! $orang($id)->keluar)->mapWithKeys(function ($id) use ($orang, $tokoh, $saya, $WARNA, $urutan) {
                $k = $tokoh($orang($id));

                return [$id => ['nama' => $id === $saya->id ? 'Kamu' : $orang($id)->nama, 'warna' => $WARNA[array_search($id, $urutan, true) % 8], 'foto' => $k['foto'], 'emoji' => $k['emoji']]];
            })->all(),
        ];
    }
    $caraMain = [
        ['🙈', 'Pencari tutup mata ' . $U::WAKTU_SEMBUNYI . ' detik. Yang lain pilih mau jadi barang apa, lalu ngumpet di salah satu ruangan.'],
        ['🔄', 'Tiap ' . $U::JEDA_UBAH . ' detik samaran berubah sendiri dan nggak bisa dipilih. Bentuk berikutnya dikasih tahu, jadi pindah tempat dulu sebelum berubah di depan pencari.'],
        ['🚪', 'Pencari cuma bisa lihat isi ruangan yang dia masuki. Hampir ketahuan? Pencet Kabur buat ngebut lewat pintu lain.'],
        ['🛋️', 'Barang aslinya ditaruh di tempat yang wajar: kursi di meja, pemadam dekat pintu. Yang posisinya aneh patut dicurigai!'],
        ['🔎', 'Pencari dekati barang yang mencurigakan lalu pencet Tangkap. Salah tebak ngurangin jatah, cuma ada ' . $U::JATAH_TEBAK . '.'],
        ['🤭', 'Tiap ' . $U::JEDA_CEKIKIK . ' detik yang sembunyi cekikikan: barangnya goyang dan bunyi. Pasang kuping!'],
        ['🏆', 'Tiap tangkapan +2. Bertahan sampai akhir +3, ketahuan di paruh akhir +1. Semua kebagian jadi pencari, petanya ganti terus.'],
    ];
@endphp

<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_21rem] lg:gap-6 lg:items-start">
<div class="min-w-0">

{{-- Cara main: muncul sendiri sekali tiap game baru, bisa dibuka lagi lewat tombol ❓ --}}
<div wire:ignore wire:key="up-cara-{{ $data['mulai_at'] ?? '' }}" x-data="{ buka: false, kunci: 'umpet-cara-{{ $room->id }}', tutup() { this.buka = false; localStorage.setItem(this.kunci, 1) } }"
     x-init="buka = ! localStorage.getItem(kunci) && {{ $selesai ? 'false' : 'true' }}" @keydown.escape.window="tutup()">
    <div class="flex justify-end mb-2">
        <button type="button" @click="buka = true" class="px-3 py-1.5 rounded-xl bg-white text-sm font-extrabold border-2 border-charcoal-900 shadow-[2px_2px_0_#1E1E1E]">❓ Cara main</button>
    </div>
    <template x-teleport="body">
        <div x-show="buka" x-cloak x-transition.opacity class="fixed inset-0 z-[80] bg-black/60 grid place-items-center p-4" @click.self="tutup()">
            <div x-show="buka" x-transition.scale.90 class="w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-3xl bg-cream-50 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] p-6">
                <h2 class="font-display text-3xl font-extrabold text-center">Cara main Petak Umpet Kantor</h2>
                <ul class="mt-5 space-y-3 text-sm font-semibold">
                    @foreach ($caraMain as [$ikon, $teks])
                        <li class="flex gap-3 items-start"><span class="shrink-0 text-2xl leading-none">{{ $ikon }}</span><span>{{ $teks }}</span></li>
                    @endforeach
                </ul>
                <p class="mt-4 text-xs font-bold text-stone-600">Komputer: WASD / panah buat jalan, Spasi buat nangkep (pencari) atau kabur (yang sembunyi), R buat muter badan. HP: pakai stik di kiri bawah.</p>
                <button type="button" @click="tutup()" class="mt-5 w-full py-3 rounded-2xl bg-[#2BA6A0] text-white font-display font-extrabold text-lg border-2 border-charcoal-900 shadow-[0_5px_0_#1E1E1E] active:translate-y-1 active:shadow-[0_1px_0_#1E1E1E]">Ngerti, sembunyi!</button>
            </div>
        </div>
    </template>
</div>

{{-- Skor --}}
<div class="flex flex-wrap gap-2 mb-3">
    @foreach (collect($urutan)->map($orang)->filter()->sortByDesc(fn ($p) => $poin[$p->id] ?? 0) as $p)
        <div wire:key="up-poin-{{ $p->id }}" @class(['rounded-xl pl-1.5 pr-2.5 py-1 border-2 border-charcoal-900 flex items-center gap-2 bg-white', 'ring-2 ring-[#2BA6A0]' => $p->id === $saya->id, 'opacity-50' => $p->keluar || (! $selesai && isset($ketemu[$p->id]))])>
            @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-7 h-7 text-sm'])
            <span class="text-xs font-extrabold max-w-[6rem] truncate">{{ $p->nama }}</span>
            @unless ($selesai)<span class="text-sm">{{ in_array($p->id, $pencari, true) ? '🔎' : (isset($ketemu[$p->id]) ? '💥' : '🙈') }}</span>@endunless
            <span class="font-display font-extrabold tabular-nums">{{ $poin[$p->id] ?? 0 }}</span>
        </div>
    @endforeach
</div>

<div class="panggung-umpet relative rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden" style="background: {{ $peta['latar'] }}">
    @if ($selesai)
        @php $juara = collect($room->isi('pemenang_ids', []))->map($orang)->filter(); @endphp
        <div class="absolute inset-0 grid place-items-center text-center p-6 bg-[#2BA6A0] text-white" x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + r.height / 3) }, 300)">
            <div class="w-full min-w-0">
                @if ($juara->isNotEmpty())
                    <div class="flex flex-wrap justify-center gap-3 mb-4">
                        @foreach ($juara as $j)
                            <div class="juara-umpet">@include('livewire.skd.partials.avatar', ['k' => $tokoh($j), 'ukuran' => $juara->count() > 2 ? 'w-16 h-16 text-3xl' : 'w-24 h-24 text-5xl'])</div>
                        @endforeach
                    </div>
                    <h2 class="font-display text-3xl sm:text-4xl font-extrabold">{{ $juara->pluck('nama')->join(', ', ' & ') }} menang!</h2>
                    <p class="mt-1 font-semibold">{{ $poin[$juara->first()->id] ?? 0 }} poin dari {{ $jumlahRonde }} ronde</p>
                @else
                    <h2 class="font-display text-4xl font-extrabold">Seri, belum ada yang dapat poin</h2>
                @endif
            </div>
        </div>
    @elseif (! $ikut)
        <div class="absolute inset-0 grid place-items-center text-center p-6 bg-[#2BA6A0] text-white">
            <div>
                <p class="font-display text-2xl font-extrabold">{{ $peta['emoji'] }} {{ $peta['nama'] }}, ronde {{ $room->ronde }}/{{ $jumlahRonde }}</p>
                <p class="mt-1 font-semibold">{{ count($sembunyi) }} orang masih sembunyi</p>
            </div>
        </div>
    @else
        <div id="umpet-status" hidden data-s="{{ json_encode($status) }}"></div>
        <div wire:ignore wire:key="up-dunia-{{ $data['mulai_at'] }}-{{ $room->ronde }}" class="absolute inset-0 select-none" x-data="petakUmpet(@js($config))">
            <div class="absolute inset-0"><canvas x-ref="kanvas" class="block w-full h-full touch-none" aria-label="Ruangan 3D {{ $peta['nama'] }}"></canvas></div>

            {{-- Atas: waktu & keterangan --}}
            <div class="absolute top-3 inset-x-3 flex items-start justify-between gap-2 pointer-events-none">
                <div class="rounded-2xl bg-charcoal-900/85 text-white px-3 py-2">
                    <div class="font-display font-extrabold text-sm leading-tight">{{ $peta['emoji'] }} {{ $peta['nama'] }}</div>
                    <div class="text-xs font-bold text-white/75">Ronde {{ $room->ronde }}/{{ $jumlahRonde }} · <span x-text="tersisa"></span> sembunyi</div>
                    @if ($sayaPencari)<div x-show="fase === 'cari' && ubah > 0" class="text-xs font-bold text-[#FFD666]">Semua berubah dalam <span class="tabular-nums" x-text="ubah"></span> dtk</div>@endif
                </div>
                <div class="rounded-2xl px-3 py-2 text-white font-display font-extrabold text-2xl leading-none tabular-nums" :class="sisa <= 10 && fase === 'cari' ? 'bg-red-600 detak-umpet' : 'bg-charcoal-900/85'" x-text="sisa" aria-label="Sisa detik"></div>
            </div>

            {{-- Pesan kejadian --}}
            <div class="absolute top-20 inset-x-3 text-center pointer-events-none">
                <template x-if="pesan"><div class="pesan-umpet inline-block rounded-2xl border-2 border-charcoal-900 px-4 py-2 font-display font-extrabold text-lg" :class="{ 'bg-[#FFD666] text-charcoal-900': nadaPesan === 'kena', 'bg-[#FF8A80] text-charcoal-900': nadaPesan === 'salah', 'bg-white text-charcoal-900': nadaPesan === 'info' }" x-text="pesan"></div></template>
            </div>

            {{-- Stik --}}
            <div x-show="fase !== 'hasil' && ! (pencari && fase === 'sembunyi')" x-cloak x-ref="stik" @pointerdown.prevent="stikMulai($event)" @pointermove="stikGerak($event)" @pointerup="stikLepas()" @pointercancel="stikLepas()"
                 class="absolute left-4 bottom-4 w-28 h-28 rounded-full bg-charcoal-900/30 border-2 border-white/60 touch-none lg:opacity-60">
                <div class="absolute left-1/2 top-1/2 w-12 h-12 -ml-6 -mt-6 rounded-full bg-white border-2 border-charcoal-900 pointer-events-none" :style="`transform: translate(${stik.x * 34}px, ${stik.y * 34}px)`"></div>
            </div>

            @if ($sayaPencari)
                <div x-show="fase === 'cari'" x-cloak class="absolute right-4 bottom-4 text-center">
                    <div class="mb-2 text-xs font-extrabold text-white bg-charcoal-900/85 rounded-full px-3 py-1">Jatah tebak: <span x-text="sisaTebak"></span></div>
                    <button type="button" @click="tebak()" :disabled="! sasaran" class="tombol-umpet w-28 h-28 rounded-full bg-[#FF5C4D] text-white disabled:bg-stone-400">
                        <span class="block font-display font-extrabold text-lg leading-tight" x-text="sisaTebak < 1 ? 'Habis' : sasaran ? 'Tangkap!' : 'Dekati barang'"></span>
                        <span class="block text-xs font-bold" x-show="sasaran" x-text="sasaran"></span>
                    </button>
                </div>
                <div x-show="fase === 'sembunyi'" x-transition.opacity.duration.500ms class="absolute inset-0 bg-charcoal-900 text-white grid place-items-center text-center p-6">
                    <div>
                        <div class="text-6xl tutup-umpet">🙈</div>
                        <p class="mt-3 font-display font-extrabold text-2xl">Kamu pencari, tutup mata dulu</p>
                        <p class="font-display font-extrabold text-6xl tabular-nums mt-2" x-text="sisa"></p>
                        <p class="mt-2 text-sm font-semibold text-white/75">Temenmu lagi cari tempat di {{ $peta['nama'] }}</p>
                    </div>
                </div>
            @else
                <div x-show="fase === 'sembunyi'" x-cloak class="absolute right-3 bottom-3 left-36 flex flex-col items-end gap-2 pointer-events-none">
                    <div class="text-xs font-extrabold text-white bg-charcoal-900/85 rounded-full px-3 py-1">Pilih mau jadi apa, lalu cari ruangan</div>
                    <div class="text-xs font-bold text-charcoal-900 bg-white/90 rounded-full px-3 py-1" x-text="cocok(samar)"></div>
                    <div class="flex flex-wrap justify-end gap-1.5 pointer-events-auto max-w-[19rem]">
                        @foreach ($peta['jenis'] as $j => [$nama, $ikon])
                            <button type="button" @click="nyamar('{{ $j }}')" title="{{ $nama }}" aria-label="Nyamar jadi {{ $nama }}"
                                    class="tombol-samar w-11 h-11 rounded-xl bg-white text-2xl leading-none" :class="samar === '{{ $j }}' && 'dipakai'">{{ $ikon }}</button>
                        @endforeach
                        <button type="button" @click="putar()" title="Putar badan" class="tombol-samar h-11 px-3 rounded-xl bg-[#FFD666] font-extrabold text-sm">Putar</button>
                    </div>
                </div>
                <div x-show="fase === 'cari' && ! ketemu" x-cloak class="absolute right-4 bottom-4 left-36 flex flex-col items-end gap-2 pointer-events-none">
                    <div x-show="ubah > 0" class="rounded-2xl px-3 py-1.5 text-right text-white" :class="ubah <= 10 ? 'bg-red-600 detak-umpet' : 'bg-charcoal-900/85'">
                        <div class="text-xs font-bold">Berubah dalam <span class="tabular-nums" x-text="ubah"></span> dtk jadi</div>
                        <div class="font-display font-extrabold leading-tight" x-text="namaBarang(berikut)"></div>
                        <div class="text-xs font-bold text-white/85" x-text="cocok(berikut)"></div>
                    </div>
                    <div class="flex items-end gap-2 pointer-events-auto">
                        <button type="button" @click="putar()" title="Putar badan" class="tombol-samar h-11 px-3 rounded-xl bg-[#FFD666] font-extrabold text-sm">Putar</button>
                        <button type="button" @click="kabur()" :disabled="jedaKabur > 0" class="tombol-umpet w-24 h-24 rounded-full bg-[#2BA6A0] text-white disabled:bg-stone-500">
                            <span class="block font-display font-extrabold text-lg leading-tight" x-text="jedaKabur > 0 ? jedaKabur : 'Kabur!'"></span>
                        </button>
                    </div>
                </div>
                <div x-show="ketemu && fase === 'cari'" x-cloak class="absolute right-3 bottom-3 rounded-2xl bg-charcoal-900/85 text-white text-sm font-bold px-4 py-2">Kamu udah ketahuan, jalan-jalan aja sambil nonton 👻</div>
            @endif

            <div x-show="muat" class="absolute inset-0 grid place-items-center text-center" style="background: {{ $peta['latar'] }}"><p class="font-display font-extrabold text-xl text-charcoal-900">Nata ruangan…</p></div>
            <div x-show="gagal" x-cloak class="absolute inset-0 grid place-items-center text-center p-6 bg-cream-50"><p class="font-bold">Browser ini nggak bisa nampilin 3D. Coba buka di Chrome / Safari terbaru, atau nyalain akselerasi hardware.</p></div>
        </div>

        @if ($fase === 'hasil' && $hasil)
            <div wire:key="up-hasil-{{ $room->ronde }}" class="hasil-umpet absolute inset-x-3 bottom-3 mx-auto max-w-md rounded-3xl bg-cream-50 border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] p-4 text-center">
                <h3 class="font-display text-2xl font-extrabold">{{ ['habis' => 'Semua ketemu!', 'jatah' => 'Jatah tebak habis!', 'kabur' => 'Pencarinya kabur'][$hasil['sebab']] ?? 'Waktu habis!' }}</h3>
                <div class="mt-2 space-y-1 text-sm font-bold">
                    @foreach ($hasil['selamat'] as $id)
                        <p>🙈 {{ $orang($id)?->nama }} selamat jadi {{ strtolower($peta['jenis'][$data['samar'][$id]][0]) }} <span class="text-[#1B7F79]">+3</span></p>
                    @endforeach
                    @foreach ($ketemu as $id => $k)
                        <p class="text-stone-600">💥 {{ $orang($id)?->nama }} ({{ strtolower($peta['jenis'][$k['jadi']][0]) }}) ketahuan {{ $orang($k['oleh'])?->nama }} di detik {{ $k['detik'] }}</p>
                    @endforeach
                </div>
                @if ($host)
                    <button type="button" wire:click="lanjut" class="mt-3 px-5 py-2 rounded-xl bg-[#2BA6A0] text-white border-2 border-charcoal-900 text-sm font-extrabold">{{ $room->ronde >= $jumlahRonde ? 'Lihat juara' : 'Ronde berikutnya' }}</button>
                @endif
            </div>
        @endif
    @endif
</div>

@if ($host && ! $selesai && $fase !== 'hasil')
    <div class="text-center mt-4">
        <button type="button" wire:click="lanjut" wire:confirm="{{ $fase === 'sembunyi' ? 'Mulai mencari sekarang?' : 'Akhiri ronde ini sekarang?' }}" class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">{{ $fase === 'sembunyi' ? 'Mulai cari sekarang' : 'Akhiri ronde' }}</button>
    </div>
@endif

</div>
<aside class="hidden lg:block lg:sticky lg:top-28 lg:h-[calc(100vh-11rem)]">
    <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
</aside>
</div>
