{{-- Juragan Nusantara — papan 3D, bidak, dadu, uang. Animasi di resources/js/components/juragan.js --}}
@php
    $J = \App\Support\Game\Juragan::class;
    $data = $room->data ?? [];
    $selesai = $room->status === 'selesai';
    $urutan = $data['urutan'] ?? [];
    $posisi = $data['posisi'] ?? [];
    $uang = $data['uang'] ?? [];
    $milik = $data['milik'] ?? [];
    $bangkrut = $data['bangkrut'] ?? [];
    $ikut = in_array($saya->id, $urutan, true);
    $idGiliran = $J::giliran($room);
    $giliranku = $idGiliran === $saya->id;
    $tahap = $data['tahap'] ?? 'lempar';
    $tawaran = $J::tawaran($data);
    $batas = $J::batas($room);
    $kej = $data['kejadian'] ?? null;
    $seq = $data['seq'] ?? 0;
    $namaDari = fn ($id) => $id === $saya->id ? 'Kamu' : ($pemain->firstWhere('id', $id)?->nama ?? '?');
    $WARNA = ['#FF6B4A', '#4A7FB5', '#4A7C59', '#E8A33D', '#8E5BB5', '#C2185B', '#2BB5B0', '#1E1E1E'];
    $warnaDari = fn ($id) => $WARNA[array_search($id, $urutan, true) % 8] ?? '#1E1E1E';
    $rupiah = fn ($n) => number_format($n, 0, ',', '.');
    $bisaTerbang = $giliranku && $tahap === 'terbang' && ! $selesai;
    // Yang masih main (buat hitung kapan yang kena macet bisa jalan lagi)
    $masihMain = collect($urutan)->filter(fn ($id) => empty($bangkrut[$id]) && ! ($pemain->firstWhere('id', $id)?->keluar ?? true))->values()->all();
    $sisaMacet = fn ($id) => $J::sisaMacet($data, $masihMain, $id);
    $pemainAuto = $room->status === 'main' ? $J::pemainAuto($room, $data) : [];
    $autoSaya = ! empty($data['auto'][$saya->id]);
    $peringkat = collect($urutan)->sortByDesc(fn ($id) => (empty($bangkrut[$id]) ? 1e9 : 0) + $J::kekayaan($data, $id))->values();
@endphp

<div class="relative">
    {{-- Gradien bersama untuk semua ilustrasi Juragan (ikon kota, bangunan, peta) --}}
    <svg width="0" height="0" class="absolute" aria-hidden="true">
        <defs>
            @foreach ([
                'jr-emas' => ['#FFE38A', '#F4B942', '#C98A1E'], 'jr-merah' => ['#FF8A6E', '#E0533A', '#B83A26'],
                'jr-pink' => ['#F8BBD0', '#E91E63', '#C2185B'], 'jr-laut' => ['#8FD3F4', '#4A9FD5', '#2F6FA8'],
                'jr-toska' => ['#7FE0D6', '#2BB5B0', '#1E8A86'], 'jr-toska-laut' => ['#A8EDE6', '#4FC6C0', '#2A8FB5'],
                'jr-kayu' => ['#D9A066', '#B07A44', '#7E5428'], 'jr-perak' => ['#FFFFFF', '#D9DDE2', '#9AA3AD'],
                'jr-komodo' => ['#A8B88A', '#7C8F5A', '#55663A'], 'jr-bata' => ['#E8A877', '#C97B4A', '#9C5A30'],
                'jr-kaca' => ['#CFE9FA', '#8FC2E8', '#5E95C6'], 'jr-kaca-gelap' => ['#8FB8DA', '#5A88B8', '#3A6694'],
                'jr-hutan' => ['#7FC48A', '#3F8E55', '#2A6B3D'], 'jr-kantong' => ['#9FD39A', '#5FAE6A', '#3F8A4C'],
                'jr-rumput' => ['#B5E08F', '#86C267', '#5E9E48'], 'jr-tanah' => ['#E8C08F', '#C98B4E', '#A06A35'],
                'jr-aspal' => ['#B9B9B9', '#8E8E8E', '#6B6B6B'], 'jr-pohon' => ['#8FD39A', '#4A9C5A', '#2F6B3D'],
                'jr-pulau' => ['#C8E6A0', '#9CCB6E', '#73A84E'],
            ] as $id => [$a, $b, $c])
                <linearGradient id="{{ $id }}" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{{ $a }}"/><stop offset=".55" stop-color="{{ $b }}"/><stop offset="1" stop-color="{{ $c }}"/></linearGradient>
            @endforeach
            <pattern id="jr-ombak" width="12" height="6" patternUnits="userSpaceOnUse"><path d="M0 3 q3 -2.4 6 0 t6 0" fill="none" stroke="#FFFFFF" stroke-opacity=".45" stroke-width=".7"/></pattern>
        </defs>
    </svg>
    {{-- Layar lebar: 3 kolom setinggi layar (dompet | papan | aksi + chat), tanpa perlu scroll. HP: bertumpuk. --}}
    <div class="meja-jr grid gap-5 items-start lg:items-stretch lg:grid-cols-[15.5rem_minmax(0,1fr)_18.5rem] xl:grid-cols-[17rem_minmax(0,1fr)_21rem] lg:gap-4 xl:gap-5">
        {{-- ================= PAPAN ================= --}}
        <div class="min-w-0 lg:order-2 lg:flex lg:items-start lg:justify-center">
            <div class="w-full lg:max-w-[var(--papan-jr)]">
            <div class="panggung-jr">
                <div class="papan-jr relative mx-auto w-full max-w-[680px] aspect-square">
                    {{-- Petak-petak --}}
                    <div class="absolute inset-0 grid grid-cols-8 grid-rows-8 gap-[0.5cqw] p-[1cqw] rounded-[2.2cqw] bg-[#2F5A3B] border-[3px] border-charcoal-900 shadow-[0_1.4cqw_0_#1E1E1E] papan-alas">
                        @foreach ($J::PAPAN as $i => $_)
                            @php
                                $k = $J::kotak($i);
                                [$baris, $kolom] = $J::letak($i);
                                $m = $milik[$i] ?? null;
                                $pojok = in_array($i, [0, 7, 14, 21], true);
                                $pemilik = $m ? $warnaDari($m['pemain']) : null;
                            @endphp
                            <div wire:key="petak-{{ $i }}"
                                 @if ($bisaTerbang && $i !== 21) role="button" wire:click="aksi('terbang', {{ $i }})" @endif
                                 @class([
                                    'petak-jr relative rounded-[1cqw] border-2 border-charcoal-900',
                                    'petak-pojok' => $pojok,
                                    'petak-tujuan' => $bisaTerbang && $i !== 21,
                                 ])
                                 style="grid-row: {{ $baris }}; grid-column: {{ $kolom }}; {{ $pemilik ? "--pemilik: {$pemilik};" : '' }}"
                                 data-petak="{{ $i }}">
                                @if ($k['jenis'] === 'kota')
                                    @php $warnaPulau = $J::PULAU[$k['pulau']][1]; @endphp
                                    <div @class(['absolute inset-0 rounded-[0.8cqw] overflow-hidden petak-kota', 'petak-dimiliki' => $m])>
                                        <div class="absolute inset-x-0 bottom-0 h-[33%] flex flex-col items-center justify-center leading-none" style="background: {{ $warnaPulau }}">
                                            <span class="nama-petak">{{ $k['nama'] }}</span>
                                            <span class="harga-petak">{{ $m ? '💸' . $rupiah($J::sewa($data, $i)) : '💰' . $rupiah($k['harga']) }}</span>
                                        </div>
                                    </div>
                                    @if ($m)
                                        <div wire:key="bangunan-{{ $i }}-{{ $m['level'] }}-{{ $m['pemain'] }}" class="bangunan-jr">
                                            @include('livewire.game.partials.juragan.bangunan', ['level' => $m['level'], 'warna' => $pemilik, 'kotak' => $i])
                                        </div>
                                        @if ($m['level'] === 4)<span class="absolute -top-[1.4cqw] -right-[1cqw] text-[2.4cqw] z-10">⭐</span>@endif
                                    @else
                                        <span class="ikon-petak">@include('livewire.game.partials.juragan.ikon', ['i' => $i])</span>
                                    @endif
                                @else
                                    <div @class(['absolute inset-0 rounded-[0.8cqw] overflow-hidden flex flex-col items-center justify-center text-center',
                                        'bg-sage-600 text-white' => $k['jenis'] === 'mulai',
                                        'petak-macet text-charcoal-900' => $k['jenis'] === 'macet',
                                        'bg-[#8E5BB5] text-white' => $k['jenis'] === 'pesta',
                                        'petak-langit text-charcoal-900' => $k['jenis'] === 'bandara',
                                        'bg-mustard-300 text-charcoal-900' => $k['jenis'] === 'kejutan',
                                        'bg-[#FFE3DC] text-charcoal-900' => $k['jenis'] === 'pajak',
                                    ])>
                                        <span @class(['ikon-khusus', 'kado-jr' => $k['jenis'] === 'kejutan'])>@include('livewire.game.partials.juragan.ikon', ['i' => $i])</span>
                                        <span class="nama-khusus">{{ $k['nama'] }}</span>
                                        @if ($k['jenis'] === 'mulai')<span class="ket-khusus">+{{ $J::GAJI }} gaji</span>@endif
                                        @if ($k['jenis'] === 'pesta')<span class="ket-khusus">kas 💰{{ $rupiah($data['kas'] ?? 0) }}</span>@endif
                                        @if ($k['jenis'] === 'macet')<span class="ket-khusus">giliran berikutnya hangus</span>@endif
                                        @if ($k['jenis'] === 'bandara')<span class="ket-khusus">terbang ke mana aja</span>@endif
                                    </div>
                                @endif
                            </div>
                        @endforeach

                        {{-- Tengah papan: pemandangan + dadu --}}
                        <div class="tengah-jr relative rounded-[1.6cqw] border-2 border-charcoal-900 overflow-hidden" style="grid-row: 2 / 8; grid-column: 2 / 8;">
                            <div class="absolute inset-0 laut-jr"></div>
                            {{-- Peta Nusantara (gambar sendiri, disederhanakan) --}}
                            <svg viewBox="0 0 120 80" preserveAspectRatio="xMidYMid meet" class="absolute inset-0 w-full h-full" aria-hidden="true">
                                <rect x="-40" y="-40" width="200" height="160" fill="url(#jr-ombak)" class="ombak-peta"/>
                                <path d="M20 46 Q44 26 66 36 T108 34" fill="none" stroke="#FFFEFA" stroke-width=".8" stroke-dasharray="2 2.4" opacity=".9"/>
                                <g stroke="#1E1E1E" stroke-width=".9" stroke-linejoin="round" fill="url(#jr-pulau)">
                                    <path d="M5 13 C9 12 14 17 19 22 C25 28 31 35 35 41 C37 45 37 49 35 50 C31 48 26 43 21 37 C15 30 9 23 5 17 C4 15 4 14 5 13 Z"/>
                                    <path d="M38 52 C44 51 52 51.5 60 52.5 C66 53 71 54 73 55.5 C71 57 64 57 56 56.5 C48 56 41 55 38 53.5 Z"/>
                                    <ellipse cx="76" cy="57" rx="1.7" ry="1.1"/><ellipse cx="80.5" cy="57.4" rx="2.1" ry="1.2"/>
                                    <ellipse cx="87" cy="58" rx="3.4" ry="1.3"/><ellipse cx="94.5" cy="58.6" rx="2.8" ry="1.2"/><ellipse cx="99.5" cy="61" rx="3.2" ry="1.4"/>
                                    <path d="M44 24 C46 18 50 15 55 14 C60 13 65 15 67 20 C69 25 67 31 64 36 C61 40 55 42 50 40 C46 38 43 34 43 30 C43 28 43 26 44 24 Z"/>
                                    <path d="M74 22 C77 20.5 82 20.5 86 22 L84 23.5 C81 23 78 23.5 77 25 C76.5 27 78 28.5 81 29 L86 29.5 L85 31 L80 31.5 C78.5 33 79 37 80.5 41 L78.5 42 C76.5 39 75.5 35 75.5 32 C74 35 72.5 39 70.5 41 L69.5 39.5 C71.5 36 73 32 73 28 C72 26 72.5 23.5 74 22 Z"/>
                                    <ellipse cx="93" cy="28" rx="1.4" ry="2.6"/><ellipse cx="95" cy="38" rx="2.4" ry="1.2"/>
                                    <path d="M100 32 C104 29 110 30 115 33 C118 35 119 39 119 44 L119 52 C114 51 108 48 104 45 C101 43 101 40 102 37 C99 36.5 97 34.5 98 32.5 C99 31.5 100 31.5 100 32 Z"/>
                                </g>
                                <g stroke="none" fill="#2F5A3B" opacity=".3">
                                    <circle cx="20" cy="30" r="1.6"/><circle cx="54" cy="24" r="2"/><circle cx="58" cy="32" r="1.4"/><circle cx="110" cy="41" r="2"/><circle cx="52" cy="54" r="1"/>
                                </g>
                                {{-- Landmark kecil di peta --}}
                                @foreach ([[21, 33, 2], [45, 53, 27], [76, 56.5, 18], [99, 27, 26]] as [$x, $y, $ik])
                                    <svg x="{{ $x - 6 }}" y="{{ $y - 10 }}" width="12" height="12" viewBox="0 0 48 48" overflow="visible" class="landmark-peta">@include('livewire.game.partials.juragan.ikon', ['i' => $ik])</svg>
                                @endforeach
                                <g transform="translate(108 66)" stroke="#1E1E1E" stroke-width=".6">
                                    <circle r="6" fill="#FFFEFA" fill-opacity=".85"/>
                                    <path d="M0 -5 L1.3 0 L0 5 L-1.3 0 Z" fill="#D9483B"/><path d="M-5 0 L0 1.3 L5 0 L0 -1.3 Z" fill="#1E1E1E" fill-opacity=".5"/>
                                    <text y="-6.8" font-size="3" text-anchor="middle" stroke="none" fill="#1E1E1E" font-weight="800">U</text>
                                </g>
                            </svg>

                            <div class="relative h-full flex flex-col items-center justify-center text-center px-[3cqw]">
                                <div class="font-hand text-[3.2cqw] leading-none text-charcoal-900 bg-white/70 rounded-full px-[1.6cqw]">keliling nusantara, jadi</div>
                                <div class="font-display font-extrabold text-[6.2cqw] leading-[0.95] text-charcoal-900 judul-jr">Juragan<br>Nusantara</div>

                                <div wire:ignore class="flex gap-[3cqw] my-[2.6cqw]">
                                    @foreach ([0, 1] as $d)
                                        <div x-data="daduUT({ nilai: {{ $kej['dadu'][$d] ?? [3, 4][$d] }} })" @jr-dadu.window="lempar($event.detail[{{ $d }}])" class="dadu-ut dadu-jr" :class="guling && 'guling'" style="animation-delay: {{ $d * 90 }}ms">
                                            <div class="kubus" x-ref="kubus">
                                                @php $TITIK = [1 => [5], 2 => [1, 9], 3 => [1, 5, 9], 4 => [1, 3, 7, 9], 5 => [1, 3, 5, 7, 9], 6 => [1, 3, 4, 6, 7, 9]]; @endphp
                                                @foreach ($TITIK as $angka => $titik)
                                                    <div class="sisi sisi-{{ $angka }}">
                                                        @foreach ($titik as $t)
                                                            <span class="titik @if ($angka === 1) titik-satu @endif" style="grid-area: {{ intdiv($t - 1, 3) + 1 }} / {{ ($t - 1) % 3 + 1 }}"></span>
                                                        @endforeach
                                                    </div>
                                                @endforeach
                                            </div>
                                            <div class="bayang-dadu"></div>
                                        </div>
                                    @endforeach
                                </div>

                                @if (! $selesai)
                                    <div class="inline-flex items-center gap-[1cqw] rounded-full bg-white/90 border-2 border-charcoal-900 px-[2cqw] py-[0.8cqw] text-[2.3cqw] font-extrabold">
                                        @if ($idGiliran)
                                            <span class="w-[1.8cqw] h-[1.8cqw] rounded-full border border-charcoal-900" style="background: {{ $warnaDari($idGiliran) }}"></span>
                                            {{ $giliranku ? 'Giliranmu!' : 'Giliran ' . $namaDari($idGiliran) }}
                                        @endif
                                        <span class="text-stone-500">· putaran {{ min($data['putaran'] ?? 1, $J::BATAS_PUTARAN) }}/{{ $J::BATAS_PUTARAN }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Bidak & efek uang (dikelola JS) --}}
                    <div wire:ignore wire:key="jr-bidak-{{ $room->fase_at?->getTimestamp() }}" class="lapisan-bidak-jr"
                         x-data="juragan({ posisi: @js((object) $posisi), seq: {{ $seq }}, id: {{ $kej['id'] ?? 0 }}, jumlah: @js($kej ? ['jalan' => count($kej['jalan'] ?? []), 'uang' => count($kej['uang'] ?? []), 'info' => count($kej['info'] ?? []), 'jual' => count($kej['jual'] ?? [])] : null), letak: @js(collect(range(0, 27))->map(fn ($i) => $J::letak($i))->all()) })"
                         @jr-kejadian.window="terima($event.detail)">
                        @foreach ($urutan as $id)
                            @php $p = $pemain->firstWhere('id', $id); @endphp
                            @if ($p)
                                <div class="bidak-jr @if (! empty($bangkrut[$id])) bidak-bangkrut @endif" data-bidak="{{ $id }}" data-nama="{{ $id === $saya->id ? 'Kamu' : $p->nama }}" style="--warna: {{ $warnaDari($id) }}">
                                    <div class="bidak-badan">
                                        <div class="bidak-kepala @if ($id === $saya->id) bidak-saya @endif">
                                            @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-full h-full text-[2.4cqw]'])
                                        </div>
                                        <div class="bidak-alas"></div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                        <template x-for="i in [pesanKe]" :key="i">
                            <div x-show="pesan" class="absolute inset-0 flex items-center justify-center z-[60] pointer-events-none">
                                <div class="banner-kejadian banner-jr mx-[6cqw] text-center px-[3cqw] py-[2cqw] rounded-[2cqw] border-2 border-charcoal-900 shadow-[5px_5px_0_#1E1E1E] font-display font-extrabold"
                                     :class="pesan?.kelas">
                                    <div class="text-[6cqw] leading-none" x-text="pesan?.ikon"></div>
                                    <div class="text-[3.4cqw] leading-tight mt-[0.6cqw]" x-text="pesan?.teks"></div>
                                    <div x-show="pesan?.sub" class="text-[2.4cqw] font-semibold opacity-80 mt-[0.4cqw]" x-text="pesan?.sub"></div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
                {{-- ================= KARTU MELAYANG (muncul di tengah setelah bidak berhenti) ================= --}}
                @php
                    $lelang = ($data['tahap'] ?? null) === 'lelang' ? ($data['lelang'] ?? null) : null;
                    $tukar = $data['tukar'] ?? null;
                    $kartuKey = match (true) {
                        $giliranku && (bool) $tawaran => 'tawar-' . $tawaran['kotak'] . '-' . $tawaran['jenis'] . '-' . $seq,
                        (bool) $lelang => 'lelang-' . $lelang['kotak'] . '-' . $seq,
                        $tukar && in_array($saya->id, [$tukar['dari'], $tukar['ke']], true) => 'tukar-' . $tukar['batas'],
                        default => null,
                    };
                    $namaKota = fn ($i) => $J::PAPAN[$i][1];
                    $kotakKartu = match (true) {
                        $giliranku && (bool) $tawaran => $tawaran['kotak'],
                        (bool) $lelang => $lelang['kotak'],
                        default => null,
                    };
                @endphp
                @if ($kartuKey && ! $selesai)
                    <div wire:key="kartu-{{ $kartuKey }}" class="absolute inset-0 z-[80] flex items-center justify-center p-4"
                         x-data="kartuJr({{ $kotakKartu ?? 'null' }})" @jr-sibuk.window="sibuk($event.detail)" @resize.window.debounce.150ms="atur()" x-show="tampil" x-cloak>
                        <div class="absolute inset-0 bg-charcoal-900/20 rounded-[1.6rem]" x-show="tampil && ! panah" x-transition.opacity></div>
                        <div x-ref="kartu" class="kartu-melayang w-[16rem] max-w-[calc(100%-1rem)]" :class="x === null ? 'relative' : 'absolute'"
                             :style="x === null ? '' : `left:${x}px; top:${y}px; transform-origin:${asal}`" x-show="tampil">
                            <div class="kartu-melayang-isi relative">
                                <div x-show="panah" class="panah-kartu" :class="'panah-' + panah" :style="panah === 'atas' || panah === 'bawah' ? `left:${pX}px` : `top:${pY}px`"></div>
                                <div class="relative rounded-3xl border-2 border-charcoal-900 bg-cream-50 shadow-[5px_6px_0_#1E1E1E] overflow-hidden text-center">
                                <div class="kilap-kartu"></div>

                                @if ($giliranku && $tawaran)
                                    @php
                                        $i = $tawaran['kotak'];
                                        $kt = $J::kotak($i);
                                        $levelBaru = match ($tawaran['jenis']) { 'beli' => 0, 'bangun' => $tawaran['level'], default => $milik[$i]['level'] ?? 0 };
                                        $calon = $data;
                                        $calon['milik'][$i] = ['pemain' => $saya->id, 'level' => $levelBaru];
                                    @endphp
                                    <div class="py-1 text-white font-display font-extrabold text-xs" style="background: {{ $J::PULAU[$kt['pulau']][1] }}">{{ $kt['nama'] }} · {{ $J::PULAU[$kt['pulau']][0] }}</div>
                                    <div class="relative h-[4.5rem]" style="background: linear-gradient(#CFEAF8, #F2F8E8 62%, #B5DB8F 63%)">
                                        <div class="absolute left-1/2 bottom-0.5 w-[4.5rem] h-[4.5rem] bangunan-pratinjau">
                                            @include('livewire.game.partials.juragan.bangunan', ['level' => $levelBaru, 'warna' => $warnaDari($saya->id), 'kotak' => $i])
                                        </div>
                                    </div>
                                    <div class="px-3 pt-2 pb-3">
                                        <p class="font-display font-extrabold text-base leading-tight">
                                            @switch($tawaran['jenis'])
                                                @case('beli') Beli {{ $kt['nama'] }}? @break
                                                @case('bangun') Bangun {{ $J::LEVEL[$levelBaru] }}? @break
                                                @default Ambil alih dari {{ $namaDari($milik[$i]['pemain']) }}?
                                            @endswitch
                                        </p>
                                        <div class="grid grid-cols-2 gap-1.5 mt-2 text-left">
                                            <div class="rounded-lg bg-white border-2 border-charcoal-900 px-2 py-1"><div class="text-[10px] font-extrabold text-stone-500">BAYAR</div><div class="font-display font-extrabold">💰{{ $rupiah($tawaran['ongkos']) }}</div></div>
                                            <div class="rounded-lg bg-white border-2 border-charcoal-900 px-2 py-1"><div class="text-[10px] font-extrabold text-stone-500">SEWA JADI</div><div class="font-display font-extrabold">💸{{ $rupiah($J::sewa($calon, $i)) }}</div></div>
                                        </div>
                                        <p class="text-[10px] leading-tight font-bold text-stone-500 mt-1">uangmu 💰{{ $rupiah($uang[$saya->id] ?? 0) }}@if ($tawaran['jenis'] === 'beli') · kalau nggak beli, kotanya dilelang @endif</p>
                                        <div class="flex gap-2 mt-2">
                                            <button type="button" wire:click="aksi('ya')" wire:loading.attr="disabled" @click="window.suara?.('klik')" class="flex-1 py-2 rounded-xl bg-sunset-500 text-white font-display font-extrabold border-2 border-charcoal-900 shadow-[3px_3px_0_#1E1E1E]">
                                                {{ ['beli' => '🏷️ Beli', 'bangun' => '🏗️ Bangun', 'ambil' => '😈 Ambil'][$tawaran['jenis']] }}
                                            </button>
                                            <button type="button" wire:click="aksi('tidak')" class="flex-1 py-2 rounded-xl bg-white font-extrabold border-2 border-charcoal-900">{{ $tawaran['jenis'] === 'beli' ? '🔨 Lelang' : 'Nggak dulu' }}</button>
                                        </div>
                                    </div>

                                @elseif ($lelang)
                                    @php
                                        $kt = $J::kotak($lelang['kotak']);
                                        $sisaLelang = max(0, (int) now()->diffInMilliseconds(\Illuminate\Support\Carbon::parse($lelang['batas']), false));
                                        $uangku = $uang[$saya->id] ?? 0;
                                        $bisaIkut = $ikut && empty($bangkrut[$saya->id]);
                                    @endphp
                                    <div class="py-1 bg-charcoal-900 text-white font-display font-extrabold text-sm">🔨 LELANG · {{ $kt['nama'] }}</div>
                                    <div class="relative h-16" style="background: linear-gradient(#CFEAF8, #F2F8E8 62%, #B5DB8F 63%)">
                                        <div class="absolute left-1/2 -translate-x-1/2 bottom-0.5 w-14 h-14">@include('livewire.game.partials.juragan.ikon', ['i' => $lelang['kotak']])</div>
                                        <span class="palu-jr absolute right-3 top-2 text-3xl">🔨</span>
                                    </div>
                                    <div class="px-3 pt-2 pb-3">
                                        <div class="text-[10px] font-extrabold text-stone-500">TAWARAN TERTINGGI · harga asli 💰{{ $rupiah($kt['harga']) }}</div>
                                        <div wire:key="tawaran-{{ $lelang['harga'] }}" class="angka-uang font-display font-extrabold text-2xl">💰{{ $rupiah($lelang['harga']) }}</div>
                                        <div class="text-sm font-bold">{{ $lelang['penawar'] ? 'oleh ' . $namaDari($lelang['penawar']) : 'belum ada yang nawar' }}</div>
                                        <div wire:key="lelang-timer-{{ $lelang['batas'] }}" class="mx-auto mt-2 h-2 rounded-full bg-charcoal-900/15 overflow-hidden"
                                             x-data="{ sisa: {{ $sisaLelang }}, total: {{ $J::WAKTU_LELANG * 1000 }}, t: null,
                                                       init() { const akhir = Date.now() + this.sisa; this.t = setInterval(() => { this.sisa = Math.max(0, akhir - Date.now()); if (! this.sisa) { clearInterval(this.t); $wire.segarkan(); } }, 150); },
                                                       destroy() { clearInterval(this.t); } }">
                                            <div class="h-full rounded-full bg-sunset-500" :style="`width: ${Math.min(100, sisa / total * 100)}%`"></div>
                                        </div>
                                        @if ($bisaIkut)
                                            <div class="grid grid-cols-3 gap-1.5 mt-2">
                                                @foreach ([10, 50, 100] as $naik)
                                                    @php $n = max(10, $lelang['harga'] + $naik); @endphp
                                                    <button type="button" wire:click="aksi('tawar-lelang', {{ $n }})" @disabled($n > $uangku || $lelang['penawar'] === $saya->id) @click="window.suara?.('klik')"
                                                            class="py-2 rounded-xl bg-mustard-400 font-display font-extrabold text-sm border-2 border-charcoal-900 shadow-[2px_2px_0_#1E1E1E] disabled:opacity-40">+{{ $naik }}</button>
                                                @endforeach
                                            </div>
                                            <p class="text-[11px] font-bold text-stone-500 mt-1.5">{{ $lelang['penawar'] === $saya->id ? 'kamu lagi unggul 😎' : 'uangmu 💰' . $rupiah($uangku) }}</p>
                                        @endif
                                    </div>

                                @elseif ($tukar)
                                    @php
                                        $daftarKota = fn ($ids) => collect($ids)->map(fn ($i) => $namaKota($i) . (($milik[$i]['level'] ?? 0) ? ' (' . $J::LEVEL[$milik[$i]['level']] . ')' : ''))->implode(', ');
                                        $untukku = $tukar['ke'] === $saya->id;
                                    @endphp
                                    <div class="py-1 bg-sage-600 text-white font-display font-extrabold text-sm">🤝 TAWARAN TUKAR</div>
                                    <div class="px-3 pt-2 pb-3">
                                        <p class="font-display font-extrabold leading-tight">{{ $untukku ? $namaDari($tukar['dari']) . ' ngajak tukar!' : 'Nunggu jawaban ' . $namaDari($tukar['ke']) . '…' }}</p>
                                        <div class="grid grid-cols-2 gap-1.5 mt-2 text-left text-xs font-semibold">
                                            <div class="rounded-xl bg-white border-2 border-charcoal-900 p-2">
                                                <div class="text-[10px] font-extrabold text-stone-500">{{ $untukku ? 'KAMU DAPAT' : 'KAMU KASIH' }}</div>
                                                <div>{{ $daftarKota($tukar['beri_kota']) ?: '—' }}</div>
                                                @if ($tukar['beri_uang'])<div class="font-extrabold">+ 💰{{ $rupiah($tukar['beri_uang']) }}</div>@endif
                                            </div>
                                            <div class="rounded-xl bg-white border-2 border-charcoal-900 p-2">
                                                <div class="text-[10px] font-extrabold text-stone-500">{{ $untukku ? 'KAMU KASIH' : 'KAMU DAPAT' }}</div>
                                                <div>{{ $daftarKota($tukar['minta_kota']) ?: '—' }}</div>
                                                @if ($tukar['minta_uang'])<div class="font-extrabold">+ 💰{{ $rupiah($tukar['minta_uang']) }}</div>@endif
                                            </div>
                                        </div>
                                        <div class="flex gap-2 mt-2">
                                            @if ($untukku)
                                                <button type="button" wire:click="aksi('terima-tukar')" class="flex-1 py-2 rounded-xl bg-sage-600 text-white font-display font-extrabold border-2 border-charcoal-900 shadow-[3px_3px_0_#1E1E1E]">🤝 Deal!</button>
                                                <button type="button" wire:click="aksi('tolak-tukar')" class="flex-1 py-2 rounded-xl bg-white font-extrabold border-2 border-charcoal-900">Ogah</button>
                                            @else
                                                <button type="button" wire:click="aksi('batal-tukar')" class="flex-1 py-2 rounded-xl bg-white font-extrabold border-2 border-charcoal-900">Batalin tawaran</button>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
            @if ($kej)
                <span wire:key="jr-kej-{{ $seq }}" x-data x-init="$nextTick(() => window.dispatchEvent(new CustomEvent('jr-kejadian', { detail: @js(['seq' => $seq, 'kejadian' => $kej, 'posisi' => (object) $posisi]) })))"></span>
            @endif
        </div>

        </div>

        {{-- ================= KIRI: dompet & kabar ================= --}}
        <div class="min-w-0 order-3 lg:order-1 space-y-5 lg:space-y-0 lg:flex lg:flex-col lg:gap-4 lg:h-[var(--tinggi-jr)] lg:min-h-0">
            {{-- Dompet semua juragan --}}
            <div class="relative bg-cream-50 rounded-3xl p-4 lg:p-3 sticker-box !transform-none lg:shrink-0 lg:flex lg:flex-col lg:min-h-0 lg:max-h-[68%]">
                <h3 class="font-display font-extrabold mb-2">💼 Dompet para juragan</h3>
                <div class="space-y-2 lg:space-y-1.5 lg:min-h-0 lg:overflow-y-auto lg:-mr-1 lg:pr-1">
                    @foreach ($peringkat as $id)
                        @php
                            $p = $pemain->firstWhere('id', $id);
                            $kota = collect($milik)->filter(fn ($m) => $m['pemain'] === $id);
                        @endphp
                        @if ($p)
                            <div wire:key="dompet-{{ $id }}" data-dompet="{{ $id }}" @class([
                                'relative flex items-center gap-2 rounded-2xl border-2 border-charcoal-900 bg-white px-2 py-1.5',
                                'giliran-nyala' => $id === $idGiliran,
                                'opacity-45 grayscale' => ! empty($bangkrut[$id]) || $p->keluar,
                            ])>
                                <span class="rounded-full p-0.5 shrink-0" style="background: {{ $warnaDari($id) }}">@include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-8 h-8 text-base'])</span>
                                <div class="flex-1 min-w-0">
                                    <div class="text-sm font-extrabold truncate">{{ $id === $saya->id ? 'Kamu' : $p->nama }} @if (in_array($id, $pemainAuto, true) && empty($bangkrut[$id]))<span class="text-[10px] font-extrabold text-[#2E7DA8]" title="{{ empty($data['auto'][$id]) ? 'Lagi ninggalin room, dijalankan otomatis' : 'Mode auto nyala' }}">🤖 auto</span>@endif @if (! empty($bangkrut[$id]))<span class="text-[10px] text-sunset-600">BANGKRUT</span>@endif</div>
                                    <div class="text-[11px] font-bold text-stone-500 truncate">🏙️ {{ $kota->count() }} · aset {{ $rupiah($J::kekayaan($data, $id)) }}</div>
                                    @if (($sm = $sisaMacet($id)) !== null)
                                        <div class="text-[10px] font-extrabold leading-4 text-[#A8641C] truncate" title="Kena macet: bisa jalan lagi setelah {{ $sm }} giliran orang lain">🚧 macet · bebas {{ $sm }} giliran lagi</div>
                                    @endif
                                </div>
                                <span wire:key="uang-{{ $id }}-{{ $uang[$id] ?? 0 }}" class="angka-uang shrink-0 font-display font-extrabold text-base">💰{{ $rupiah($uang[$id] ?? 0) }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>
                <p class="text-[11px] font-semibold text-stone-500 mt-2 lg:shrink-0">Kas Pesta Rakyat: 💰{{ $rupiah($data['kas'] ?? 0) }} · kuasai satu pulau → sewa 2×</p>
            </div>

            {{-- Riwayat --}}
            @if (! empty($data['riwayat']))
                <div class="relative bg-white rounded-3xl p-4 lg:p-3 border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] lg:flex-1 lg:min-h-0 lg:flex lg:flex-col">
                    <h3 class="font-display font-extrabold mb-2">📜 Kabar terbaru</h3>
                    <ul class="space-y-1 text-sm lg:text-xs font-semibold lg:min-h-0 lg:overflow-y-auto">
                        @foreach ($data['riwayat'] as $r)
                            <li wire:key="jr-riw-{{ $seq }}-{{ $loop->index }}" class="flex gap-2 items-start {{ $loop->first ? 'geser-masuk' : '' }}">
                                <span class="w-2.5 h-2.5 mt-1.5 shrink-0 rounded-full border border-charcoal-900" style="background: {{ $warnaDari($r['pemain']) }}"></span>
                                <span><b>{{ $namaDari($r['pemain']) }}</b>
                                    @switch($r['jenis'])
                                        @case('lempar') lempar 🎲{{ $r['dadu'][0] }}+{{ $r['dadu'][1] }}{{ $r['dadu'][0] === $r['dadu'][1] ? ' (dobel!)' : '' }}{{ ($r['sebab'] ?? '') === 'waktu' ? ' (otomatis)' : (($r['sebab'] ?? '') === 'auto' ? ' 🤖' : '') }} @break
                                        @case('terbang') terbang naik pesawat ✈️ @break
                                        @case('kejutan') dapat kejutan: {{ $r['teks'] }} @break
                                        @case('beli') beli {{ $J::PAPAN[$r['kotak']][1] }} 🏷️ @break
                                        @case('bangun') bangun {{ $J::LEVEL[$r['level']] }} di {{ $J::PAPAN[$r['kotak']][1] }} 🏗️ @break
                                        @case('ambil') ambil alih {{ $J::PAPAN[$r['kotak']][1] }} 😈 @break
                                        @case('masuk-macet') kejebak macet 🚧 giliran berikutnya hangus @break
                                        @case('macet') masih macet, giliran dilewati 🚧 (habis ini bebas) @break
                                        @case('lelang-mulai') nggak beli {{ $J::PAPAN[$r['kotak']][1] }} → dilelang 🔨 @break
                                        @case('lelang') menang lelang {{ $J::PAPAN[$r['kotak']][1] }} 💰{{ $rupiah($r['n']) }} 🔨 @break
                                        @case('lelang-sepi') — lelang {{ $J::PAPAN[$r['kotak']][1] }} sepi, nggak ada yang nawar @break
                                        @case('tukar') tukar kota sama {{ $namaDari($r['ke']) }} 🤝 @break
                                        @case('tolak-tukar') nolak ajakan tukar {{ $namaDari($r['ke']) }} 🙅 @break
                                    @endswitch
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        {{-- ================= KANAN: aksi & chat ================= --}}
        <div class="min-w-0 order-2 lg:order-3 space-y-5 lg:space-y-0 lg:flex lg:flex-col lg:gap-4 lg:h-[var(--tinggi-jr)] lg:min-h-0">
            {{-- Aksi --}}
            @if (! $selesai)
                <div class="relative rounded-3xl p-5 lg:p-4 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] bg-charcoal-900 text-white text-center lg:shrink-0"
                     x-data="{ sibuk: false }" @jr-sibuk.window="sibuk = $event.detail">
                    @if ($giliranku && $tahap === 'lempar' && $tukar)
                        <p class="font-display font-extrabold text-lg">🤝 Nunggu jawaban {{ $namaDari($tukar['ke']) }}…</p>
                        <p class="text-sm font-semibold text-white/70">Lihat kartu di papan.</p>
                    @elseif ($giliranku && $tahap === 'lempar')
                        <p class="font-hand text-2xl text-mustard-300 leading-none mb-3">{{ ($kej['lagi'] ?? false) && ($kej['pemain'] ?? null) === $saya->id ? 'dobel! lempar lagi 🎉' : 'giliranmu, juragan!' }}</p>
                        <button type="button" wire:click="aksi('lempar')" wire:loading.attr="disabled" wire:target="aksi" :disabled="sibuk" @click="window.suara?.('klik')"
                                class="tombol-denyut whitespace-nowrap px-8 py-3.5 rounded-2xl bg-mustard-400 text-charcoal-900 font-display font-extrabold text-xl border-2 border-charcoal-900 shadow-[4px_4px_0_#FF6B4A] disabled:opacity-60 disabled:animate-none">
                            <span x-show="! sibuk">🎲🎲 Lempar dadu!</span><span x-show="sibuk" x-cloak>tunggu bidaknya…</span>
                        </button>
                        @php
                            $kotaSiapa = collect($urutan)->mapWithKeys(fn ($pid) => [$pid => collect($milik)->filter(fn ($m) => $m['pemain'] === $pid)
                                ->map(fn ($m, $i) => ['i' => (int) $i, 'nama' => $J::PAPAN[$i][1], 'level' => $J::LEVEL[$m['level']], 'warna' => $J::PULAU[$J::PAPAN[$i][2]][1]])->values()])->all();
                            $lawanTukar = collect($urutan)->filter(fn ($pid) => $pid !== $saya->id && empty($bangkrut[$pid]))
                                ->map(fn ($pid) => ['id' => $pid, 'nama' => $namaDari($pid), 'uang' => $uang[$pid] ?? 0])->values();
                        @endphp
                        <div x-data="{ buka: false, ke: {{ $lawanTukar->first()['id'] ?? 0 }}, beri: [], minta: [], beriUang: 0, mintaUang: 0, kota: @js($kotaSiapa), lawan: @js($lawanTukar) }" class="mt-3">
                            <button type="button" @click="buka = true" :disabled="sibuk" class="px-4 py-2 rounded-xl bg-white/10 text-white text-sm font-extrabold border-2 border-white/40 disabled:opacity-50">🤝 Tukar kota dulu</button>
                            <template x-teleport="body">
                                <div x-show="buka" x-cloak class="fixed inset-0 z-[200] flex items-center justify-center p-4 bg-charcoal-900/50" @keydown.escape.window="buka = false" @click.self="buka = false">
                                    <div x-show="buka" x-transition.scale.origin.bottom class="kartu-melayang w-full max-w-md max-h-[90vh] overflow-y-auto rounded-3xl border-2 border-charcoal-900 bg-cream-50 shadow-[6px_8px_0_#1E1E1E] p-5 text-charcoal-900 text-left">
                                        <h3 class="font-display text-2xl font-extrabold">🤝 Ajak tukar kota</h3>
                                        <label class="block text-[11px] font-extrabold tracking-widest text-stone-500 mt-3 mb-1">SAMA SIAPA?</label>
                                        <div class="flex flex-wrap gap-1.5">
                                            <template x-for="l in lawan" :key="l.id">
                                                <button type="button" @click="ke = l.id; minta = []; mintaUang = 0" class="px-3 py-1.5 rounded-xl border-2 border-charcoal-900 text-sm font-extrabold" :class="ke === l.id ? 'bg-charcoal-900 text-white' : 'bg-white'" x-text="l.nama"></button>
                                            </template>
                                        </div>
                                        <div class="grid grid-cols-2 gap-3 mt-4">
                                            <div>
                                                <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-1">KAMU KASIH</div>
                                                <template x-for="k in kota[{{ $saya->id }}]" :key="k.i">
                                                    <label class="flex items-center gap-1.5 text-sm font-semibold py-0.5"><input type="checkbox" :value="k.i" x-model.number="beri"><span class="w-2.5 h-2.5 rounded-full border border-charcoal-900" :style="`background:${k.warna}`"></span><span x-text="k.nama"></span></label>
                                                </template>
                                                <p x-show="! kota[{{ $saya->id }}].length" class="text-xs text-stone-500">belum punya kota</p>
                                                <label class="block text-xs font-bold mt-2">+ uang 💰<input type="number" min="0" step="10" x-model.number="beriUang" class="w-full mt-0.5 rounded-lg border-2 border-charcoal-900 px-2 py-1"></label>
                                            </div>
                                            <div>
                                                <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-1">KAMU MINTA</div>
                                                <template x-for="k in (kota[ke] ?? [])" :key="k.i">
                                                    <label class="flex items-center gap-1.5 text-sm font-semibold py-0.5"><input type="checkbox" :value="k.i" x-model.number="minta"><span class="w-2.5 h-2.5 rounded-full border border-charcoal-900" :style="`background:${k.warna}`"></span><span x-text="k.nama"></span></label>
                                                </template>
                                                <p x-show="! (kota[ke] ?? []).length" class="text-xs text-stone-500">dia belum punya kota</p>
                                                <label class="block text-xs font-bold mt-2">+ uang 💰<input type="number" min="0" step="10" x-model.number="mintaUang" class="w-full mt-0.5 rounded-lg border-2 border-charcoal-900 px-2 py-1"></label>
                                            </div>
                                        </div>
                                        <div class="flex gap-2 mt-5">
                                            <button type="button" :disabled="! beri.length && ! minta.length"
                                                    @click="$wire.aksi('usul-tukar', null, { ke, beri_kota: beri, minta_kota: minta, beri_uang: beriUang || 0, minta_uang: mintaUang || 0 }); buka = false"
                                                    class="flex-1 py-3 rounded-2xl bg-sage-600 text-white font-display font-extrabold border-2 border-charcoal-900 shadow-[3px_3px_0_#1E1E1E] disabled:opacity-40">Kirim tawaran</button>
                                            <button type="button" @click="buka = false" class="px-4 py-3 rounded-2xl bg-white font-extrabold border-2 border-charcoal-900">Batal</button>
                                        </div>
                                        <p class="text-[11px] font-semibold text-stone-500 mt-2">Minimal satu kota ikut ditukar. Dia punya {{ \App\Support\Game\Juragan::WAKTU_TUKAR }} detik buat jawab.</p>
                                    </div>
                                </div>
                            </template>
                        </div>
                    @elseif ($bisaTerbang)
                        <div class="text-4xl pesawat-jr inline-block">✈️</div>
                        <p class="font-display font-extrabold text-xl mt-1">Mau terbang ke mana?</p>
                        <p class="text-sm font-semibold text-white/70 mb-3">Ketuk kota tujuan di papan (yang berkedip), atau lempar dadu biasa.</p>
                        <button type="button" wire:click="aksi('lempar')" class="px-5 py-2.5 rounded-xl bg-white text-charcoal-900 font-extrabold text-sm border-2 border-charcoal-900">🎲 Lempar biasa aja</button>
                    @elseif ($giliranku && $tawaran)
                        <p class="font-display font-extrabold text-lg">👆 Pilih di kartu yang muncul di kotanya</p>
                    @elseif (($data['tahap'] ?? null) === 'lelang')
                        <p class="font-display font-extrabold text-lg">🔨 Lagi lelang {{ $J::PAPAN[$data['lelang']['kotak']][1] }}!</p>
                        <p class="text-sm font-semibold text-white/70">Semua boleh nawar di kartu di papan.</p>
                    @elseif ($idGiliran)
                        <p class="font-display font-extrabold text-lg">⏳ Giliran {{ $namaDari($idGiliran) }}</p>
                        <p class="text-sm font-semibold text-white/70">{{ ['lempar' => 'lagi siap-siap lempar dadu…', 'tawar' => 'lagi mikir mau beli atau nggak… 🤔', 'terbang' => 'lagi milih mau terbang ke mana ✈️'][$tahap] ?? '' }}</p>
                    @endif
                    @if (! $selesai && ($smSaya = $sisaMacet($saya->id)) !== null)
                        <div class="mt-3 mx-auto max-w-xs rounded-2xl bg-[#F4D06F] text-charcoal-900 border-2 border-charcoal-900 px-3 py-2 text-left">
                            <div class="font-display font-extrabold">🚧 Kamu kejebak macet!</div>
                            <div class="text-xs font-bold leading-snug">Giliranmu yang berikutnya hangus. Kamu bisa lempar dadu lagi setelah <b>{{ $smSaya }} giliran</b> orang lain.</div>
                        </div>
                    @endif
                    @if (! $ikut)
                        <p class="text-xs font-bold text-mustard-300 mt-2">👀 Kamu nonton dulu, ikut di game berikutnya.</p>
                    @endif
                    @if ($batas)
                        <div wire:key="jr-timer-{{ $idGiliran }}-{{ $data['giliran_at'] ?? '' }}" class="mx-auto mt-4 max-w-[14rem] h-2 rounded-full bg-white/20 overflow-hidden"
                             x-data="{ sisa: {{ max(0, (int) now()->diffInMilliseconds($batas)) }}, total: {{ $J::WAKTU * 1000 }}, t: null,
                                       init() { const akhir = Date.now() + this.sisa; this.t = setInterval(() => { this.sisa = Math.max(0, akhir - Date.now()); if (! this.sisa) { clearInterval(this.t); $wire.segarkan(); } }, 200); },
                                       destroy() { clearInterval(this.t); } }">
                            <div class="h-full rounded-full transition-[width] duration-200 ease-linear" :class="sisa < 8000 ? 'bg-sunset-500' : 'bg-mustard-400'" :style="`width: ${sisa / total * 100}%`"></div>
                        </div>
                    @endif
                </div>
                @if ($ikut && empty($bangkrut[$saya->id]))
                    <button type="button" wire:click="aksi('auto')" data-tombol-auto
                            @class(['w-full flex items-center justify-between gap-3 rounded-2xl border-2 border-charcoal-900 px-4 py-2.5 text-left shadow-[3px_3px_0_#1E1E1E] transition active:translate-y-0.5 active:shadow-none lg:shrink-0',
                                    'bg-[#BFE3F2]' => $autoSaya, 'bg-white' => ! $autoSaya])>
                        <span>
                            <span class="block font-display font-extrabold text-sm">🤖 Mode auto {{ $autoSaya ? 'NYALA' : 'mati' }}</span>
                            <span class="block text-[11px] font-semibold text-stone-600 leading-snug">{{ $autoSaya ? 'Giliranmu dijalankan otomatis: lempar, beli kalau duitnya cukup, ikut lelang.' : 'Nyalain kalau mau ditinggal. Ditinggal >45 detik juga otomatis jalan.' }}</span>
                        </span>
                        <span @class(['relative shrink-0 w-11 h-6 rounded-full border-2 border-charcoal-900 transition', 'bg-[#2E7DA8]' => $autoSaya, 'bg-stone-300' => ! $autoSaya])>
                            <span @class(['absolute top-0.5 w-4 h-4 rounded-full bg-white border-2 border-charcoal-900 transition-all', 'left-[1.3rem]' => $autoSaya, 'left-0.5' => ! $autoSaya])></span>
                        </span>
                    </button>
                @endif
                @if ($host && $idGiliran && ! $giliranku)
                    <div class="text-center -mt-2">
                        <button type="button" wire:click="lanjut" class="px-4 py-2 rounded-xl bg-white text-xs font-extrabold border-2 border-charcoal-900">⏭️ Jalankan giliran {{ $namaDari($idGiliran) }}</button>
                    </div>
                @endif
            @endif

            {{-- Chat (layar lebar; di HP pakai chat melayang) --}}
            <div class="hidden lg:block lg:flex-1 lg:min-h-0">
                <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
            </div>

        </div>
    </div>
</div>

{{-- ================= SELESAI ================= --}}
@if ($selesai)
    @php $juara = $pemain->firstWhere('id', $room->isi('pemenang_ids', [])[0] ?? null); @endphp
    <div wire:key="jr-juara-{{ $seq }}" class="relative rounded-3xl p-6 mt-8 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] text-center bg-charcoal-900 text-white -rotate-1 cap-masuk"
         x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + 20); setTimeout(() => window.tembakKonfeti?.(r.left + r.width * .2, r.top + 40), 350); setTimeout(() => window.tembakKonfeti?.(r.left + r.width * .8, r.top + 40), 700); window.suara?.('menang'); }, 1500)">
        @if ($juara)
            <div class="flex justify-center mb-2">@include('livewire.skd.partials.avatar', ['k' => $tokoh($juara), 'ukuran' => 'w-20 h-20 text-4xl'])</div>
            <div class="font-display text-3xl sm:text-4xl font-extrabold">👑 {{ $juara->id === $saya->id ? 'Kamu' : $juara->nama }} jadi Juragan Nusantara!</div>
            <p class="font-semibold mt-1 opacity-80">Total kekayaan 💰{{ $rupiah($J::kekayaan($data, $juara->id)) }}</p>
        @else
            <div class="font-display text-3xl font-extrabold">Game selesai</div>
        @endif
    </div>
@endif
