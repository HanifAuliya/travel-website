{{-- Mayoritas Kalah --}}
@php
    $M = \App\Support\Game\Minoritas::class;
    $poin = $room->isi('poin', []);
    $hasil = $room->isi('hasil');
    $soal = $room->isi('soal');
    $selesai = $room->status === 'selesai';
    // Pas animasi buka, poin di atas masih poin sebelum ronde ini (biar hasilnya nggak kebocoran duluan)
    if ($room->fase === 'buka' && ! $selesai && $hasil) {
        foreach ($hasil['dapat'] as $id => $n) {
            $poin[$id] = ($poin[$id] ?? 0) - $n;
        }
    }
    $orang = fn ($id) => $pemain->firstWhere('id', $id);
    $peserta = $M::peserta($room);
    $ikut = $peserta->contains('id', $saya->id);
    $pilihanSemua = $room->isi('pilihan', []);
    $pilihanku = $pilihanSemua[$saya->id] ?? null;
    $sudahPilih = count(array_intersect_key($pilihanSemua, array_flip($peserta->pluck('id')->all())));
    $semua = collect(array_keys($poin))->map($orang)->filter()->sortByDesc(fn ($p) => $poin[$p->id])->values();
    $sisi = [0 => $soal['a'] ?? '', 1 => $soal['b'] ?? ''];
@endphp

<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_21rem] xl:grid-cols-[minmax(0,1fr)_23rem] lg:gap-6 lg:items-start">
<div class="min-w-0">

{{-- Cara main: muncul sendiri sekali tiap game baru (disimpan di HP), bisa dibuka lagi lewat tombol ❓ --}}
<div wire:ignore wire:key="mn-cara-{{ $room->id }}" x-data="{ buka: false }"
     x-init="if (! localStorage.getItem('minor-cara-{{ $room->id }}') && {{ $selesai ? 'false' : 'true' }}) { buka = true }"
     @keydown.escape.window="buka = false">
    <div class="flex justify-end mb-2">
        <button type="button" @click="buka = true" class="px-3 py-1.5 rounded-xl bg-white text-sm font-extrabold border-2 border-charcoal-900 shadow-[2px_2px_0_#1E1E1E]">❓ Cara main</button>
    </div>
    <template x-teleport="body">
        <div x-show="buka" x-cloak x-transition.opacity class="fixed inset-0 z-[80] bg-black/70 backdrop-blur-sm grid place-items-center p-4" @click.self="buka = false; localStorage.setItem('minor-cara-{{ $room->id }}', 1)">
            <div x-show="buka" x-transition.scale.90 class="arena-minor relative w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-3xl border-2 border-white/30 text-white p-6 shadow-[0_0_60px_rgba(255,92,138,.3)]">
                <div class="text-center">
                    <div class="text-5xl mb-1">🙃</div>
                    <h2 class="font-display text-3xl font-extrabold teks-minor">Cara main Mayoritas Kalah</h2>
                    <p class="text-sm text-white/60 font-semibold mt-1">Kebalikan polling: yang menang justru yang pilihannya paling sedikit.</p>
                </div>
                <ol class="mt-5 space-y-3 text-sm font-semibold">
                    <li class="flex gap-3"><span class="shrink-0 w-7 h-7 rounded-full bg-[#5EEAD4] text-charcoal-900 grid place-items-center font-extrabold">1</span><span>Tiap ronde muncul pertanyaan dengan <b>2 pilihan</b>. Semua <b>diam-diam milih</b> dalam {{ $M::WAKTU_PILIH }} detik. Masih boleh ganti sebelum semua milih.</span></li>
                    <li class="flex gap-3"><span class="shrink-0 w-7 h-7 rounded-full bg-[#5EEAD4] text-charcoal-900 grid place-items-center font-extrabold">2</span><span>Pilihan dibuka barengan. Yang ada di pihak <b class="text-[#FFD666]">YANG LEBIH SEDIKIT</b> dapat <b class="text-[#FFD666]">+1 poin</b>.</span></li>
                    <li class="flex gap-3"><span class="shrink-0 w-7 h-7 rounded-full bg-[#5EEAD4] text-charcoal-900 grid place-items-center font-extrabold">3</span><span><b>Sendirian</b> di pihakmu (min. 3 yang milih)? Bonus <b class="text-[#FFD666]">+2</b>! Imbang atau semua kompak milih sama = nggak ada yang dapat.</span></li>
                    <li class="flex gap-3"><span class="shrink-0 w-7 h-7 rounded-full bg-[#5EEAD4] text-charcoal-900 grid place-items-center font-extrabold">4</span><span>Setelah <b>{{ $M::RONDE }} ronde</b>, poin terbanyak menang. Nggak milih = nggak dapat apa-apa.</span></li>
                </ol>
                <div class="mt-4 rounded-2xl bg-white/5 border border-white/15 p-4 text-sm font-semibold">
                    <div class="font-extrabold text-[#FFD666] mb-1">💡 Contoh</div>
                    "Bakso atau Mie Ayam?" 5 orang: 3 pilih Bakso, 2 pilih Mie Ayam → yang pilih <b>Mie Ayam dapat +1</b>.
                    <div class="text-white/60 mt-1">Jangan pilih yang kamu suka, tebak pilihan temen lalu ambil kebalikannya. Tapi kalau semua mikir begitu… 🤔</div>
                </div>
                <button type="button" @click="buka = false; localStorage.setItem('minor-cara-{{ $room->id }}', 1)" class="mt-6 w-full py-3 rounded-2xl font-display font-extrabold text-lg bg-white text-charcoal-900 border-2 border-charcoal-900 shadow-[0_5px_0_#1E1E1E] active:translate-y-1 active:shadow-[0_1px_0_#1E1E1E]">Ngerti, gas! 🙃</button>
            </div>
        </div>
    </template>
</div>

<div class="arena-minor relative rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden text-white p-4 sm:p-6">
    <div class="absolute inset-0 pointer-events-none pola-minor"></div>

    {{-- Poin semua pemain --}}
    <div class="relative flex flex-wrap gap-2 mb-5">
        @foreach ($semua as $p)
            <div wire:key="mn-poin-{{ $p->id }}" @class(['rounded-xl pl-1.5 pr-2.5 py-1.5 border flex items-center gap-2 bg-white/5', 'border-white/15' => $p->id !== $saya->id, 'border-[#FFD666] ring-1 ring-[#FFD666]' => $p->id === $saya->id])>
                @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-7 h-7 text-sm'])
                <div class="leading-tight">
                    <div class="text-xs font-extrabold max-w-[6rem] truncate">{{ $p->nama }}</div>
                    @if (! $selesai && $room->fase === 'pilih')
                        <div class="text-[10px] font-bold {{ isset($pilihanSemua[$p->id]) ? 'text-emerald-300' : 'text-white/40' }}">{{ isset($pilihanSemua[$p->id]) ? '✓ udah milih' : 'mikir…' }}</div>
                    @endif
                </div>
                <span class="ml-1 font-display font-extrabold text-lg tabular-nums text-[#FFD666]">{{ $poin[$p->id] }}</span>
            </div>
        @endforeach
    </div>

    @if ($selesai)
        {{-- ================= SELESAI ================= --}}
        @php
            $juara = collect($room->isi('pemenang_ids', []))->map($orang)->filter();
            $poinAkhir = $room->isi('poin', []);
        @endphp
        <div class="relative text-center py-4" x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + 80) }, 300)">
            <div class="text-xs font-extrabold tracking-[0.3em] text-white/50">GAME SELESAI</div>
            @if ($juara->isNotEmpty())
                <div class="flex justify-center gap-3 my-4">
                    @foreach ($juara as $j)
                        <div class="relative">
                            <div class="absolute -top-6 left-1/2 -translate-x-1/2 text-3xl">👑</div>
                            @include('livewire.skd.partials.avatar', ['k' => $tokoh($j), 'ukuran' => 'w-24 h-24 text-5xl'])
                        </div>
                    @endforeach
                </div>
                <h2 class="font-display text-4xl font-extrabold teks-minor">{{ $juara->pluck('nama')->join(' & ') }} menang!</h2>
                <p class="text-white/60 font-semibold mt-1">{{ $poinAkhir[$juara->first()->id] ?? 0 }} poin · paling jago jadi minoritas 🙃</p>
            @else
                <h2 class="font-display text-4xl font-extrabold teks-minor my-6">Semua 0 poin, kompak banget 😭</h2>
            @endif
        </div>

        <div class="relative mt-2 space-y-1.5">
            <div class="text-[11px] font-extrabold tracking-[0.25em] text-white/50 mb-1">RIWAYAT RONDE</div>
            @foreach ($room->isi('riwayat', []) as $i => $r)
                <div class="rounded-xl bg-white/5 border border-white/10 px-3 py-2 text-sm font-semibold flex flex-wrap items-center gap-x-2">
                    <span class="text-white/40 font-extrabold">{{ $i + 1 }}.</span>
                    <span class="text-white/70">{{ $r['soal']['tanya'] }}</span>
                    <span @class(['font-extrabold', 'text-[#5EEAD4]' => $r['minor'] === 0, 'text-white/50' => $r['minor'] !== 0])>{{ $r['soal']['a'] }} {{ $r['jumlah'][0] }}</span>
                    <span class="text-white/30">vs</span>
                    <span @class(['font-extrabold', 'text-[#FF8FB1]' => $r['minor'] === 1, 'text-white/50' => $r['minor'] !== 1])>{{ $r['soal']['b'] }} {{ $r['jumlah'][1] }}</span>
                    @if ($r['minor'] !== null)<span>🏆</span>@endif
                </div>
            @endforeach
        </div>

    @elseif ($room->fase === 'pilih' && $soal)
        {{-- ================= PILIH ================= --}}
        <div wire:ignore wire:key="mn-pilih-{{ $room->ronde }}" class="relative"
             x-data="minorPilih({ sisa: {{ max(0, (int) now()->diffInSeconds($M::batas($room), false)) }}, total: {{ $M::waktuPilih($room) }}, awal: @js($pilihanku) })">
            <div class="flex items-center justify-between text-xs font-extrabold tracking-[0.25em] text-white/50">
                <span>RONDE {{ $room->ronde }}/{{ $M::RONDE }}</span>
                <span class="tabular-nums tracking-normal text-sm" :class="sisa <= 5 ? 'text-red-400 animate-pulse' : 'text-white/70'" x-text="'⏱ ' + sisa + ' dtk'"></span>
            </div>
            <div class="mt-2 h-2 rounded-full bg-white/10 overflow-hidden">
                <div class="h-full rounded-full transition-[width] duration-1000 ease-linear" :class="sisa <= 5 ? 'bg-red-500' : 'bg-gradient-to-r from-[#5EEAD4] to-[#FF8FB1]'" :style="'width:' + lebar + '%'"></div>
            </div>

            <h2 class="mt-6 text-center font-display text-2xl sm:text-3xl font-extrabold">{{ $soal['tanya'] }}</h2>
            <p class="text-center text-sm text-white/60 font-semibold mt-1">Pilih yang menurutmu <b class="text-[#FFD666]">bakal dipilih paling sedikit orang</b></p>

            @if ($ikut)
                <div class="mt-6 grid grid-cols-[1fr_auto_1fr] items-center gap-2 sm:gap-4">
                    @foreach ([0, 1] as $i)
                        @if ($i === 1)<div class="vs-minor text-2xl sm:text-3xl">VS</div>@endif
                        <button type="button" @click="ambil({{ $i }})" :disabled="sisa === 0"
                                class="pilihan-minor sisi-{{ $i }}" :class="{ 'dipilih': pilih === {{ $i }}, 'redup': pilih !== null && pilih !== {{ $i }} }">
                            <span class="font-display font-extrabold text-xl sm:text-3xl leading-tight">{{ $sisi[$i] }}</span>
                            <span x-show="pilih === {{ $i }}" x-cloak class="mt-2 text-xs font-extrabold px-2 py-0.5 rounded-full bg-white/80 text-charcoal-900">✓ pilihanmu</span>
                        </button>
                    @endforeach
                </div>
                <p class="text-center text-xs text-white/50 font-semibold mt-4" x-text="pilih === null ? 'Ketuk salah satu' : 'Masih boleh ganti sebelum semua milih / waktu habis'"></p>
            @else
                <p class="text-center font-hand text-2xl text-white/60 py-10">Kamu masuk pas game udah jalan, tonton dulu ya 👀</p>
            @endif
        </div>
        <p class="relative text-center text-sm font-extrabold text-white/70 mt-3">{{ $sudahPilih }}/{{ $peserta->count() }} udah milih</p>

    @elseif ($hasil && $soal)
        {{-- ================= BUKA HASIL (animasi) ================= --}}
        @php
            $daftar = collect($hasil['pilihan']);
            $urut = $daftar->filter(fn ($v) => $v !== null)->keys()->values();
            $kosong = $daftar->filter(fn ($v) => $v === null)->keys();
            $lewat = max(0, (int) round($room->fase_at->diffInMilliseconds(now())));
            $minor = $hasil['minor'];
        @endphp
        <div wire:ignore wire:key="mn-buka-{{ $room->ronde }}" class="relative"
             x-data="minorBuka({ lewat: {{ $lewat }}, n: {{ $urut->count() }}, jumlah: @js($hasil['jumlah']), adaMinor: {{ $minor !== null ? 'true' : 'false' }} })">
            <div class="text-center text-xs font-extrabold tracking-[0.25em] text-white/50">RONDE {{ $room->ronde }}/{{ $M::RONDE }} · DIBUKA</div>
            <h2 class="mt-2 text-center font-display text-xl sm:text-2xl font-extrabold">{{ $soal['tanya'] }}</h2>

            <div class="mt-8 grid grid-cols-2 gap-3 sm:gap-5">
                @foreach ([0, 1] as $i)
                    @php $warna = $i === 0 ? '#5EEAD4' : '#FF8FB1'; @endphp
                    <div class="kolom-minor sisi-{{ $i }}" :class="{ 'juara': fVonis && {{ $minor === $i ? 'true' : 'false' }}, 'kalah': fVonis && {{ $minor !== null && $minor !== $i ? 'true' : 'false' }} }" @if ($minor === $i) data-minor @endif>
                        @if ($minor === $i)
                            <div x-show="fVonis" x-cloak class="cap-minor menang">{{ $hasil['sebab'] === 'sendirian' ? 'SENDIRIAN! +2' : 'MINORITAS' }}</div>
                        @elseif ($minor !== null)
                            <div x-show="fVonis" x-cloak class="cap-minor kalah">MAYORITAS 😴</div>
                        @endif
                        <div class="text-center font-display font-extrabold text-lg sm:text-2xl leading-tight" style="color: {{ $warna }}">{{ $sisi[$i] }}</div>
                        <div class="mt-2 flex items-center gap-2">
                            <div class="bar-minor flex-1"><span :style="'width:' + persen({{ $i }}) + '%; background: {{ $warna }}'"></span></div>
                            <span x-show="fHitung" x-cloak class="font-display font-extrabold text-2xl tabular-nums" x-text="angka({{ $i }})"></span>
                        </div>
                        <div class="mt-3 min-h-[3.5rem] flex flex-wrap justify-center gap-2">
                            @foreach ($urut as $k => $id)
                                @continue($daftar[$id] !== $i)
                                @php $p = $orang($id); @endphp
                                <div class="avatar-jatuh relative flex flex-col items-center w-14" :class="sudah({{ $k }}) && 'turun'">
                                    @if ($p)@include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-11 h-11 text-xl'])@endif
                                    <span class="text-[10px] font-extrabold truncate max-w-full mt-0.5">{{ $p?->nama }}</span>
                                    @if (isset($hasil['dapat'][$id]))
                                        <span x-show="fPoin" x-cloak class="plus-minor absolute -top-3 right-0 font-display font-extrabold text-xl text-[#FFD666] drop-shadow">+{{ $hasil['dapat'][$id] }}</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($kosong->isNotEmpty())
                <p x-show="fHitung" x-cloak class="mt-3 text-center text-xs font-bold text-white/50">😴 Nggak milih: {{ $kosong->map(fn ($id) => $orang($id)?->nama)->filter()->join(', ') }}</p>
            @endif

            <div x-show="fVonis" x-cloak class="mt-5 text-center">
                @if ($hasil['sebab'] === 'imbang')
                    <div class="spanduk-minor">⚖️ Imbang! Nggak ada yang dapat poin</div>
                @elseif ($hasil['sebab'] === 'kompak')
                    <div class="spanduk-minor">🤝 Semua kompak milih sama… nggak ada minoritas!</div>
                @elseif ($hasil['sebab'] === 'sendirian')
                    <div class="spanduk-minor">🐺 Serigala penyendiri! Dapat +2</div>
                @endif
            </div>
        </div>

        @if ($host)
            <div class="relative text-center mt-5">
                <button type="button" wire:click="lanjut" class="px-5 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/25 text-sm font-extrabold">{{ $room->ronde >= $M::RONDE ? 'Lihat juara 🏆' : 'Ronde berikutnya ➜' }}</button>
            </div>
        @endif
    @endif

    @if ($host && ! $selesai && $room->fase === 'pilih')
        <div class="relative text-center mt-4">
            <button type="button" wire:click="lanjut" wire:confirm="Buka pilihan sekarang? Yang belum milih nggak dapat poin." class="px-4 py-1.5 rounded-xl bg-white/10 border border-white/25 text-xs font-extrabold">⏩ Buka sekarang</button>
        </div>
    @endif
</div>

</div>
{{-- Chat di samping (layar lebar; di HP pakai chat melayang) --}}
<aside class="hidden lg:block lg:sticky lg:top-28 lg:h-[calc(100vh-11rem)]">
    <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
</aside>
</div>
