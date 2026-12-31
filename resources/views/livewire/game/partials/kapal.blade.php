{{-- Kapal Hantu Nusantara — peta & gerak di resources/js/components/kapal.js (wire:ignore), rapat/voting/hasil dirender di sini --}}
@php
    $K = \App\Support\Game\Kapal::class;
    $data = $room->data ?? [];
    $selesai = $room->status === 'selesai';
    $urutan = $data['urutan'] ?? [];
    $ikut = in_array($saya->id, $urutan, true);
    $sayaPenyusup = in_array($saya->id, $data['penyusup'] ?? [], true);
    $sayaHidup = $ikut && $saya->hidup && ! $saya->keluar;
    $fase = $room->fase;
    $WARNA = [['#E5484D', '#B32D33'], ['#3E63DD', '#2A46A8'], ['#30A46C', '#1F7A4F'], ['#F6EFE4', '#B9AC98'], ['#8E4EC6', '#6A3597'], ['#E93D82', '#B42863'], ['#12A594', '#0B7A6D'], ['#F76B15', '#C2500B']];
    $namaDari = fn ($id) => $id === $saya->id ? 'Kamu' : ($pemain->firstWhere('id', $id)?->nama ?? '?');
    $warnaDari = fn ($id) => $hewan($pemain->firstWhere('id', $id)) ? ['#FFD02E', '#C99A00'] : $WARNA[($data['warna'][$id] ?? 0) % 8]; // kuning khusus Layali
    $hewanDari = fn ($id) => $hewan($pemain->firstWhere('id', $id)) ?? ['kucing', 'hiu', 'katak', 'bebek', 'dino', 'kelinci', 'koala', 'beruang'][($data['warna'][$id] ?? 0) % 8];
    $progres = $K::progres($data);
    $rapat = $data['rapat'] ?? null;
    $usir = $data['usir'] ?? null;

    // Yang dikirim ke JS: siapa kelihatan, tugasku, mayat, sabotase, jeda
    $orang = [];
    foreach ($urutan as $id) {
        $p = $pemain->firstWhere('id', $id);
        if (! $p) {
            continue;
        }
        $k = $tokoh($p);
        $orang[$id] = [
            'nama' => $id === $saya->id ? 'Kamu' : $p->nama, 'warna' => $warnaDari($id), 'hewan' => $hewanDari($id), 'foto' => $k['foto'], 'emoji' => $k['emoji'],
            // Yang masih hidup nggak tahu siapa yang udah jadi hantu (kecuali lihat mayatnya)
            'hidup' => (bool) $p->hidup, 'keluar' => (bool) $p->keluar,
            'teman' => $sayaPenyusup && in_array($id, $data['penyusup'] ?? [], true),
        ];
    }
    $sisaJeda = fn ($iso) => $iso ? max(0, (int) ceil(now()->diffInMilliseconds(\Illuminate\Support\Carbon::parse($iso), false) / 1000)) : 0;
    $status = [
        'fase' => $selesai ? 'selesai' : $fase, 'kumpul' => $data['kumpul'] ?? 0, 'hidup' => $sayaHidup, 'penyusup' => $sayaPenyusup,
        'orang' => $orang, 'mayat' => $fase === 'jalan' ? ($data['mayat'] ?? []) : [], 'tugas' => $data['tugas'][$saya->id] ?? [],
        'sabotase' => $data['sabotase'] ?? null, 'sisaBocor' => $sisaJeda($data['sabotase']['batas'] ?? null),
        'jedaBunuh' => $sayaPenyusup ? $sisaJeda($data['jeda_bunuh'][$saya->id] ?? null) : 0,
        'jedaSabotase' => $sayaPenyusup ? $sisaJeda($data['jeda_sabotase'] ?? null) : 0,
        'darurat' => $K::DARURAT_PER_ORANG - ($data['darurat'][$saya->id] ?? 0), 'progres' => $progres,
        'kejadian' => $data['kejadian'] ?? null, 'ikut' => $ikut,
    ];
    $config = $ikut && ! $selesai ? [
        'saya' => $saya->id, 'token' => $K::token($room, $saya->id), 'url' => route('game.kapal.gerak'), 'mulai' => $data['mulai_at'] ?? '',
        'pandang' => $K::pandang($room), ...($petaIni = $K::peta($K::kunciPeta($room))), 'jari' => $K::JARI, 'namaRuang' => array_map(fn ($r) => $r[0], $petaIni['ruang']),
        'jarakBunuh' => $K::JARAK_BUNUH, 'jarakPakai' => $K::JARAK_PAKAI,
    ] : null;
    $suaraRapat = $fase === 'rapat' ? $room->suaraFase('rapat') : [];
    $mulaiVoting = $rapat ? \Illuminate\Support\Carbon::parse($rapat['at'])->addSeconds($K::WAKTU_DISKUSI) : null;
    $votingBuka = $mulaiVoting && now()->gte($mulaiVoting); // selama diskusi semua tombol pilih terkunci
    $akhirRapat = $rapat ? \Illuminate\Support\Carbon::parse($rapat['at'])->addSeconds($K::WAKTU_RAPAT) : null;
    // Mata sendiri: layar selebar mungkin; kolom kanan baru muncul pas rapat & selesai (ada chat)
    $luas = $K::pandang($room) === 'mata' && ! $selesai && $fase !== 'rapat';
@endphp

<div @class(['grid gap-5 items-start', 'lg:grid-cols-[minmax(0,1fr)_21rem]' => ! $luas])>
    <div class="min-w-0">
        {{-- Progres tugas bersama --}}
        <div class="mb-3 flex items-center gap-3">
            <span class="font-display font-extrabold text-sm whitespace-nowrap">⛵ Tugas kapal</span>
            <div class="flex-1 h-4 rounded-full bg-charcoal-900 border-2 border-charcoal-900 overflow-hidden">
                <div class="h-full bg-gradient-to-r from-[#30A46C] to-[#7EE0A6] transition-all duration-700" style="width: {{ $progres }}%"></div>
            </div>
            <span class="font-display font-extrabold text-sm w-10 text-right">{{ $progres }}%</span>
        </div>

        {{-- Panggung: peta & gerak (JS) + lapisan rapat / usir / hasil (Blade) --}}
        <div class="panggung-kapal {{ $luas ? 'lg:!h-[max(30rem,calc(100vh-12.6rem))]' : '' }} relative rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden bg-[#0E2A47]">
            <div id="kapal-status" hidden data-s="{{ json_encode($status) }}"></div>
            @if ($config)
                <div wire:ignore wire:key="kapal-peta-{{ $data['mulai_at'] ?? '' }}" class="absolute inset-0" x-data="kapalHantu(@js($config))">
                    @include('livewire.game.partials.kapal.peta')
                </div>
            @else
                <div class="absolute inset-0 grid place-items-center text-center text-white p-6">
                    <div>
                        <div class="text-6xl mb-2 melayang">⛵</div>
                        <p class="font-display font-extrabold text-xl">{{ $selesai ? 'Pelayaran selesai' : 'Kamu nonton dulu' }}</p>
                        @if (! $selesai)<p class="text-sm text-white/70 font-semibold">Ikut di game berikutnya ya!</p>@endif
                    </div>
                </div>
            @endif

            {{-- ===== RAPAT ===== --}}
            @if ($fase === 'rapat' && ! $selesai && $rapat)
                <div wire:key="kapal-rapat-{{ $room->ronde }}" class="absolute inset-0 z-30 bg-[#0E2A47]/95 overflow-y-auto p-3 sm:p-5 rapat-kapal">
                    <div class="max-w-2xl mx-auto">
                        <div class="text-center text-white mb-3">
                            <div class="font-display font-extrabold text-2xl sm:text-3xl">{{ $rapat['mayat'] ? '💀 Mayat ditemukan!' : '📢 Rapat darurat!' }}</div>
                            <p class="text-sm font-semibold text-white/80">
                                {{ $namaDari($rapat['pelapor']) }} {{ $rapat['mayat'] ? 'nemuin ' . $namaDari($rapat['mayat']) . ' udah tumbang' : 'mukul gong rapat' }}. Diskusi di chat, lalu pilih siapa yang dibuang ke laut.
                            </p>
                            <div class="mt-2 inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-extrabold"
                                 x-data="{ v: {{ max(0, (int) now()->diffInMilliseconds($mulaiVoting, false)) }}, a: {{ max(0, (int) now()->diffInMilliseconds($akhirRapat, false)) }}, t: null,
                                           init() { const v = Date.now() + this.v, a = Date.now() + this.a; this.t = setInterval(() => { const dulu = this.v; this.v = Math.max(0, v - Date.now()); if (dulu > 0 && ! this.v) this.$wire.$refresh(); this.a = Math.max(0, a - Date.now()); }, 250); },
                                           destroy() { clearInterval(this.t) } }">
                                <span x-show="v > 0">💬 Diskusi dulu… voting dibuka <span x-text="Math.ceil(v / 1000)"></span> dtk</span>
                                <span x-show="v <= 0">🗳️ Voting! sisa <span x-text="Math.ceil(a / 1000)"></span> dtk</span>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                            @foreach ($urutan as $id)
                                @php $p = $pemain->firstWhere('id', $id); $w = $warnaDari($id); $pilihanku = $suaraRapat[$saya->id] ?? false; @endphp
                                @continue(! $p)
                                <button type="button" wire:key="kartu-rapat-{{ $id }}"
                                        @if ($votingBuka && $sayaHidup && $p->hidup && ! $p->keluar && ! array_key_exists($saya->id, $suaraRapat)) wire:click="aksi('pilih', {{ $id }})" wire:confirm="Buang {{ $p->nama }} ke laut?" @else disabled @endif
                                        @class(['relative flex items-center gap-2 rounded-2xl border-2 border-charcoal-900 px-2.5 py-2 text-left transition',
                                                'bg-white' => $p->hidup && ! $p->keluar,
                                                'hover:-translate-y-0.5 hover:shadow-[3px_3px_0_#F5B700]' => $votingBuka && $p->hidup && ! $p->keluar,
                                                'opacity-70 cursor-not-allowed' => ! $votingBuka && $p->hidup && ! $p->keluar,
                                                'bg-stone-400/60 opacity-60' => ! $p->hidup || $p->keluar,
                                                'ring-4 ring-[#F5B700]' => $pilihanku === $id])>
                                    <span class="relative shrink-0">
                                        @include('livewire.game.partials.kapal.awak', ['w' => $w, 'h' => $hewanDari($id), 'k' => $tokoh($p), 'ukuran' => 'w-11 h-12', 'mati' => ! $p->hidup])
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block font-extrabold text-sm truncate">{{ $namaDari($id) }}</span>
                                        <span class="block text-[11px] font-bold text-stone-500">
                                            @if (! $p->hidup || $p->keluar) ✝ udah tumbang
                                            @elseif ($rapat['pelapor'] === $id) 📢 pelapor
                                            @elseif ($sayaPenyusup && in_array($id, $data['penyusup'], true)) <span class="text-[#E5484D]">🗡️ penyusup</span>
                                            @else &nbsp; @endif
                                        </span>
                                    </span>
                                    @if (array_key_exists($id, $suaraRapat))
                                        <span class="absolute -top-2 -right-2 rounded-full bg-[#30A46C] text-white text-[10px] font-extrabold px-1.5 py-0.5 border-2 border-charcoal-900 cap-masuk">✓ milih</span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                        <div class="text-center mt-3">
                            @if (! $votingBuka)
                                <p class="text-white/80 text-sm font-bold">🔒 Voting masih dikunci. Diskusi dulu di chat ya!</p>
                            @elseif ($sayaHidup && ! array_key_exists($saya->id, $suaraRapat))
                                <button type="button" wire:click="aksi('pilih')" class="px-5 py-2 rounded-xl bg-white/15 text-white text-sm font-extrabold border-2 border-white/40 hover:bg-white/25">⏭️ Lewati (nggak milih siapa-siapa)</button>
                            @elseif ($sayaHidup)
                                <p class="text-white/80 text-sm font-bold">✓ Pilihanmu: {{ $suaraRapat[$saya->id] ? $namaDari($suaraRapat[$saya->id]) : 'lewati' }} — nunggu yang lain…</p>
                            @else
                                <p class="text-white/70 text-sm font-bold">👻 Hantu nggak bisa ikut voting, nonton aja.</p>
                            @endif
                            @if ($host && $votingBuka)
                                <button type="button" wire:click="lanjut" class="ml-2 mt-2 px-3 py-1.5 rounded-lg bg-white text-xs font-extrabold border-2 border-charcoal-900">⏭️ Tutup voting</button>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            {{-- ===== DIBUANG KE LAUT ===== --}}
            @if ($fase === 'usir' && ! $selesai && $usir)
                @php $u = $usir['id'] ? $pemain->firstWhere('id', $usir['id']) : null; @endphp
                <div wire:key="kapal-usir-{{ $room->ronde }}" class="absolute inset-0 z-30 overflow-hidden laut-usir grid place-items-center">
                    @if ($u)
                        <div class="tercebur">
                            @include('livewire.game.partials.kapal.awak', ['w' => $warnaDari($u->id), 'h' => $hewanDari($u->id), 'k' => $tokoh($u), 'ukuran' => 'w-24 h-28', 'mati' => false])
                        </div>
                    @endif
                    <div class="relative text-center text-white px-6 mt-40">
                        <p class="font-display font-extrabold text-2xl sm:text-3xl ketik-usir">
                            @if (! $u) Nggak ada yang dibuang. (Seri / dilewati)
                            @else {{ $namaDari($u->id) }} {{ $usir['penyusup'] ? 'adalah Penyusup.' : 'bukan Penyusup.' }} @endif
                        </p>
                        <p class="mt-2 text-sm font-bold text-white/75 muncul-telat">{{ $usir['sisa'] }} penyusup masih di kapal.</p>
                        @if (! empty($usir['rekap']))
                            <div class="mt-3 flex flex-wrap justify-center gap-1.5 muncul-telat">
                                @foreach ($usir['rekap'] as $tid => $n)
                                    <span class="rounded-full bg-white/15 px-2 py-0.5 text-xs font-bold">{{ $namaDari((int) $tid) }}: {{ $n }} suara</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            {{-- ===== SELESAI ===== --}}
            @if ($selesai && ($data['pihak'] ?? null))
                @php $menangPenyusup = $data['pihak'] === 'penyusup'; $sayaMenang = in_array($saya->id, $room->isi('pemenang_ids', []), true); @endphp
                <div class="absolute inset-0 z-30 overflow-y-auto grid place-items-center p-4 {{ $menangPenyusup ? 'bg-gradient-to-b from-[#3B0D11] to-[#12060A]' : 'bg-gradient-to-b from-[#0E2A47] to-[#1E5C8A]' }}">
                    <div class="text-center text-white cap-masuk">
                        <div class="font-display font-extrabold text-4xl sm:text-5xl {{ $menangPenyusup ? 'text-[#FF6B6B]' : 'text-[#7EE0A6]' }}">{{ $menangPenyusup ? 'Penyusup Menang' : 'Awak Kapal Menang' }}</div>
                        <p class="mt-1 font-bold text-white/80">{{ $data['alasan'] ?? '' }}</p>
                        @if ($ikut)<p class="mt-1 font-hand text-2xl">{{ $sayaMenang ? 'Kamu menang! 🎉' : 'Yah, kamu kalah 😵' }}</p>@endif
                        <div class="mt-5 flex flex-wrap justify-center gap-3">
                            @foreach ($urutan as $id)
                                @php $p = $pemain->firstWhere('id', $id); @endphp
                                @continue(! $p)
                                <div class="flex flex-col items-center w-20">
                                    @include('livewire.game.partials.kapal.awak', ['w' => $warnaDari($id), 'h' => $hewanDari($id), 'k' => $tokoh($p), 'ukuran' => 'w-14 h-16', 'mati' => ! $p->hidup])
                                    <span class="mt-1 text-xs font-extrabold truncate max-w-full">{{ $namaDari($id) }}</span>
                                    <span class="text-[10px] font-extrabold {{ in_array($id, $data['penyusup'], true) ? 'text-[#FF6B6B]' : 'text-[#7EE0A6]' }}">{{ in_array($id, $data['penyusup'], true) ? '🗡️ Penyusup' : '⚓ Awak' }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
        <p class="mt-2 text-xs font-semibold text-stone-500 hidden lg:block">Jalan: <b>WASD</b> · Misi: <b>Spasi</b> · Lapor: <b>R</b> · Peta: <b>M</b> · Semua tombol: <b>H</b>@if ($K::pandang($room) === 'mata') · <b>Klik layar</b> buat nengok pakai mouse @endif</p>
    </div>

    {{-- Kanan: peran & chat --}}
    <div @class(['min-w-0 space-y-4 lg:sticky lg:top-24', 'lg:hidden' => $luas])>
        @if ($ikut)
            <div @class(['rounded-3xl border-2 border-charcoal-900 p-4 shadow-[4px_4px_0_#1E1E1E] text-white', 'bg-[#5B1A1F]' => $sayaPenyusup, 'bg-[#1B3A5C]' => ! $sayaPenyusup])>
                <div class="font-display font-extrabold text-lg">{{ $sayaPenyusup ? '🗡️ Kamu Penyusup' : '⚓ Kamu Awak Kapal' }} @if (! $sayaHidup)<span class="text-sm">· 👻 hantu</span>@endif</div>
                <p class="text-xs font-semibold text-white/80 leading-snug mt-0.5">
                    @if ($sayaPenyusup)
                        Singkirkan awak tanpa ketahuan, kabur lewat lorong rahasia, bikin sabotase. Pura-pura ngerjain tugas!
                        @php $teman = collect($data['penyusup'])->reject(fn ($i) => $i === $saya->id); @endphp
                        @if ($teman->isNotEmpty())<br>Temen penyusup: <b>{{ $teman->map($namaDari)->join(', ') }}</b>@endif
                    @elseif ($sayaHidup)
                        Kerjain semua tugasmu & cari tahu siapa penyusupnya. Nemu mayat → lapor!
                    @else
                        Kamu udah tumbang & jadi penonton. Pantau aja jalannya game, tugasmu nggak dihitung lagi.
                    @endif
                </p>
            </div>
        @endif
        {{-- Chat cuma muncul pas rapat (dan habis game) --}}
        <div @class(['hidden lg:h-[calc(100vh-17rem)] lg:min-h-[18rem]', 'lg:block' => $selesai || $fase === 'rapat'])>
            <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
        </div>
    </div>
</div>
