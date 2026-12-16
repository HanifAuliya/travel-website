{{-- Ular Tangga — papan, bidak, dadu. Animasi bidak & dadu di resources/js/components/ular-tangga.js --}}
@php
    $U = \App\Support\Game\UlarTangga::class;
    $selesai = $room->status === 'selesai';
    $posisi = $room->isi('posisi', []);
    $urutan = $room->isi('urutan', []);
    $ikut = array_key_exists($saya->id, $posisi);
    $idGiliran = $U::giliran($room);
    $giliranku = $idGiliran === $saya->id;
    $batas = $U::batas($room);
    $kej = $room->isi('kejadian');
    $seq = $room->isi('seq', 0);
    $kejBaru = $kej && \Illuminate\Support\Carbon::parse($kej['at'])->gt(now()->subSeconds(6));
    $namaDari = fn ($id) => $id === $saya->id ? 'Kamu' : ($pemain->firstWhere('id', $id)?->nama ?? '?');
    $WARNA = ['#FF6B4A', '#4A7FB5', '#4A7C59', '#E8A33D', '#8E5BB5', '#C2185B', '#2BB5B0', '#1E1E1E'];
    $warnaBidak = fn ($id) => $WARNA[array_search($id, $urutan, true) % 8] ?? '#1E1E1E';
    // Warna kotak: tiap baris punya nada sendiri, kotak selang-seling terang/gelap
    $NADA = [['#D4EDB9', '#B5DD8E'], ['#FFF0BE', '#FFD978'], ['#FFD9CC', '#FFB59E'], ['#CFE6FA', '#A6CEF2'], ['#E9DAFA', '#CFB6F0']];
    // Hiasan kecil di beberapa kotak biasa (posisinya tetap)
    $HIASAN = [7 => 'bunga', 16 => 'jamur', 22 => 'batu', 29 => 'rumput', 37 => 'bunga', 48 => 'jamur', 57 => 'rumput', 61 => 'batu', 68 => 'bunga', 79 => 'jamur', 84 => 'rumput', 97 => 'bunga', 35 => 'kupu', 72 => 'kupu'];
    $daftarUlar = array_keys($U::ULAR);
    $riwayat = $room->isi('riwayat', []);
@endphp

<div class="relative">
    {{-- ================= PEMAIN ================= --}}
    <div class="flex flex-wrap justify-center gap-2 sm:gap-3 mb-5">
        @foreach ($urutan as $id)
            @php $p = $pemain->firstWhere('id', $id); @endphp
            @if ($p)
                <div wire:key="ut-pemain-{{ $id }}" @class([
                    'relative flex items-center gap-2 rounded-2xl border-2 border-charcoal-900 pl-1.5 pr-3 py-1.5 bg-white',
                    'giliran-nyala bg-[#FFF3E0]' => $id === $idGiliran,
                    'shadow-[3px_3px_0_#1E1E1E]' => $id !== $idGiliran,
                    'opacity-40' => $p->keluar,
                ])>
                    <span class="rounded-full p-0.5" style="background: {{ $warnaBidak($id) }}">
                        @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-8 h-8 text-base'])
                    </span>
                    <div class="leading-tight">
                        <div class="text-xs font-extrabold">{{ $id === $saya->id ? $p->nama . ' (kamu)' : $p->nama }}</div>
                        <div class="text-[11px] font-bold text-stone-500">kotak <span class="font-display font-extrabold text-charcoal-900 text-sm">{{ $posisi[$id] ?? 1 }}</span></div>
                    </div>
                </div>
            @endif
        @endforeach
    </div>

    <div class="grid lg:grid-cols-[minmax(0,1fr)_21rem] xl:grid-cols-[minmax(0,1fr)_23rem] gap-6 items-start">
        {{-- ================= PAPAN ================= --}}
        <div class="min-w-0">
            <div class="bingkai-ut relative mx-auto w-full max-w-[720px] p-[2.2%] rounded-[1.8rem] border-[3px] border-charcoal-900 shadow-[7px_7px_0_#1E1E1E]">
            @foreach (['top-[-1.2%] left-[-1.2%]', 'top-[-1.2%] right-[-1.2%] -scale-x-100', 'bottom-[-1.2%] left-[-1.2%] -scale-y-100', 'bottom-[-1.2%] right-[-1.2%] -scale-100'] as $sudutDaun)
                <svg viewBox="0 0 40 40" class="absolute {{ $sudutDaun }} w-[11%] z-20 pointer-events-none daun-ut" aria-hidden="true">
                    <path d="M4 4 C14 2 22 8 24 18 C14 18 6 12 4 4 Z" fill="#4A9C5A" stroke="#1E1E1E" stroke-width="1.4" stroke-linejoin="round"/>
                    <path d="M4 4 C2 14 8 22 18 24 C18 14 12 6 4 4 Z" fill="#6DBB6A" stroke="#1E1E1E" stroke-width="1.4" stroke-linejoin="round"/>
                    <path d="M4 4 L20 16 M4 4 L16 20" stroke="#1E1E1E" stroke-opacity=".4" stroke-width="1"/>
                    <circle cx="6" cy="6" r="3.2" fill="#FF6B4A" stroke="#1E1E1E" stroke-width="1.2"/><circle cx="6" cy="6" r="1.2" fill="#FFE38A"/>
                </svg>
            @endforeach
            <div class="papan-ut relative w-full aspect-square rounded-[1.1rem] border-[3px] border-charcoal-900 overflow-hidden bg-[#FDF6E3]">
                {{-- Kotak-kotak --}}
                <div class="absolute inset-0 grid grid-cols-10 grid-rows-10">
                    @for ($baris = 9; $baris >= 0; $baris--)
                        @for ($k = 0; $k < 10; $k++)
                            @php
                                $n = $baris * 10 + ($baris % 2 === 0 ? $k : 9 - $k) + 1;
                                $nada = $NADA[$baris % 5][($n + $baris) % 2];
                                $khusus = isset($U::TANGGA[$n]) ? 'tangga' : (isset($U::ULAR[$n]) ? 'ular' : null);
                            @endphp
                            <div class="kotak-ut relative">
                                <div class="kotak-ut-isi absolute inset-[4%] rounded-[16%]" style="--nada: {{ $n === 100 ? '#F4B942' : $nada }}"></div>
                                @if (isset($HIASAN[$n]))
                                    <svg viewBox="0 0 20 20" class="absolute right-[8%] bottom-[8%] w-[38%] h-[38%] opacity-80 {{ $HIASAN[$n] === 'kupu' ? 'kupu-ut' : '' }}" aria-hidden="true">
                                        @switch($HIASAN[$n])
                                            @case('bunga')
                                                <path d="M10 18 V11" stroke="#3F8E55" stroke-width="1.4"/>
                                                @foreach ([0, 72, 144, 216, 288] as $r)<ellipse cx="10" cy="6" rx="2" ry="3" transform="rotate({{ $r }} 10 9)" fill="#FFFFFF" stroke="#1E1E1E" stroke-width=".7"/>@endforeach
                                                <circle cx="10" cy="9" r="1.8" fill="#F4B942" stroke="#1E1E1E" stroke-width=".7"/>
                                                @break
                                            @case('jamur')
                                                <path d="M7.5 18 V12 H12.5 V18 Z" fill="#FFF6E3" stroke="#1E1E1E" stroke-width=".8"/>
                                                <path d="M3 12 Q10 1 17 12 Z" fill="#E0533A" stroke="#1E1E1E" stroke-width=".8" stroke-linejoin="round"/>
                                                <circle cx="8" cy="8" r="1.2" fill="#FFFFFF"/><circle cx="12.5" cy="9.5" r=".9" fill="#FFFFFF"/>
                                                @break
                                            @case('batu')
                                                <path d="M2 18 Q3 11 9 11 Q16 10 18 18 Z" fill="#B9B9B9" stroke="#1E1E1E" stroke-width=".8" stroke-linejoin="round"/>
                                                <path d="M6 14 Q9 13 11 14" stroke="#FFFFFF" stroke-opacity=".7" stroke-width=".8" fill="none"/>
                                                @break
                                            @case('rumput')
                                                <path d="M3 18 Q5 10 6 8 Q7 13 8 18 M8 18 Q10 6 11 4 Q12 11 13 18 M12 18 Q15 11 17 9 Q16 14 17 18" fill="#4A9C5A" stroke="#1E1E1E" stroke-width=".7" stroke-linejoin="round"/>
                                                @break
                                            @case('kupu')
                                                <path d="M10 10 Q4 2 3 8 Q3 12 10 10 Q16 2 17 8 Q17 12 10 10 Q5 16 6 13 Z M10 10 Q15 16 14 13 Z" fill="#8E5BB5" stroke="#1E1E1E" stroke-width=".7" stroke-linejoin="round"/>
                                                <path d="M10 7 V14" stroke="#1E1E1E" stroke-width="1"/>
                                                @break
                                        @endswitch
                                    </svg>
                                @endif
                                <span @class(['absolute top-[9%] left-[10%] font-display font-extrabold leading-none text-[clamp(7px,1.9vw,13px)]', 'text-charcoal-900/60' => $n !== 100])>{{ $n }}</span>
                                @if ($n === 100)
                                    <span class="absolute inset-0 flex flex-col items-center justify-center pt-[18%]"><span class="text-[clamp(14px,4vw,26px)] mahkota-ut">👑</span><span class="font-display font-extrabold text-[clamp(5px,1.3vw,9px)]">FINIS</span></span>
                                @elseif ($n === 1)
                                    <span class="absolute bottom-[8%] inset-x-0 text-center font-display font-extrabold text-[clamp(5px,1.3vw,9px)] text-sage-700">MULAI</span>
                                @endif
                            </div>
                        @endfor
                    @endfor
                </div>

                {{-- Tangga & ular --}}
                <svg viewBox="0 0 100 100" class="absolute inset-0 w-full h-full pointer-events-none" aria-hidden="true">
                    <defs>
                        <filter id="ut-bayang" x="-20%" y="-20%" width="140%" height="140%"><feDropShadow dx=".5" dy=".7" stdDeviation=".25" flood-color="#1E1E1E" flood-opacity=".35"/></filter>
                        <linearGradient id="ut-kayu" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#E8B86D"/><stop offset="1" stop-color="#A86A2C"/></linearGradient>
                    </defs>
                    @foreach ($U::TANGGA as $kaki => $puncak)
                        @php
                            [$x1, $y1] = $U::titik($kaki);
                            [$x2, $y2] = $U::titik($puncak);
                            $dx = $x2 - $x1; $dy = $y2 - $y1; $pj = sqrt($dx * $dx + $dy * $dy);
                            [$nx, $ny] = [-$dy / $pj * 1.9, $dx / $pj * 1.9];
                            $anak = (int) floor($pj / 3.4);
                        @endphp
                        <g filter="url(#ut-bayang)">
                            @for ($i = 1; $i < $anak; $i++)
                                @php $t = $i / $anak; @endphp
                                <line x1="{{ $x1 + $dx * $t + $nx }}" y1="{{ $y1 + $dy * $t + $ny }}" x2="{{ $x1 + $dx * $t - $nx }}" y2="{{ $y1 + $dy * $t - $ny }}" stroke="#1E1E1E" stroke-width="1.5" stroke-linecap="round"/>
                                <line x1="{{ $x1 + $dx * $t + $nx }}" y1="{{ $y1 + $dy * $t + $ny }}" x2="{{ $x1 + $dx * $t - $nx }}" y2="{{ $y1 + $dy * $t - $ny }}" stroke="#E8B86D" stroke-width=".8" stroke-linecap="round"/>
                            @endfor
                            @foreach ([1, -1] as $sisi)
                                <line x1="{{ $x1 + $nx * $sisi }}" y1="{{ $y1 + $ny * $sisi }}" x2="{{ $x2 + $nx * $sisi }}" y2="{{ $y2 + $ny * $sisi }}" stroke="#1E1E1E" stroke-width="2" stroke-linecap="round"/>
                                <line x1="{{ $x1 + $nx * $sisi }}" y1="{{ $y1 + $ny * $sisi }}" x2="{{ $x2 + $nx * $sisi }}" y2="{{ $y2 + $ny * $sisi }}" stroke="url(#ut-kayu)" stroke-width="1.15" stroke-linecap="round"/>
                            @endforeach
                        </g>
                        <path id="ut-jalur-{{ $kaki }}" d="M{{ $x1 }} {{ $y1 }} L{{ $x2 }} {{ $y2 }}" fill="none" stroke="none"/>
                    @endforeach

                    @foreach ($U::ULAR as $kepala => $ekor)
                        @php
                            [$warnaBadan, $warnaBelang] = $U::WARNA_ULAR[$loop->index % count($U::WARNA_ULAR)];
                            [$pola, $bentuk, $mata, $tebal] = $U::GAYA_ULAR[$loop->index % count($U::GAYA_ULAR)];
                            $titikBadan = $U::badanUlar($kepala, $ekor);
                            $jalur = $U::pathTitik($titikBadan);
                            $badanUtama = $U::pathTitik(array_slice($titikBadan, 0, 26));
                            // Makin ke ekor makin kecil: [dari, sampai, skala tebal]
                            $ruas = [[0, 26, 1], [25, 29, .8], [28, 31, .58], [30, 33, .36]];
                            [$hx, $hy, $sudut] = $U::kepalaUlar($kepala, $ekor);
                            [$tx, $ty] = end($titikBadan);
                        @endphp
                        <g filter="url(#ut-bayang)" class="ular-ut" style="--d: {{ $loop->index * 0.37 }}s">
                            <path id="ut-jalur-{{ $kepala }}" d="{{ $jalur }}" fill="none" stroke="none"/>
                            @foreach ($ruas as [$a, $b, $sk])
                                <path d="{{ $U::pathTitik(array_slice($titikBadan, $a, $b - $a)) }}" fill="none" stroke="#1E1E1E" stroke-width="{{ $tebal * $sk + 1.2 }}" stroke-linecap="round" stroke-linejoin="round"/>
                            @endforeach
                            @if ($pola === 'sisik' && $loop->index % 2)
                                <circle cx="{{ $tx }}" cy="{{ $ty }}" r=".9" fill="#E8C07A" stroke="#1E1E1E" stroke-width=".35"/>
                            @endif
                            @foreach ($ruas as [$a, $b, $sk])
                                <path d="{{ $U::pathTitik(array_slice($titikBadan, $a, $b - $a)) }}" fill="none" stroke="{{ $warnaBadan }}" stroke-width="{{ $tebal * $sk }}" stroke-linecap="round" stroke-linejoin="round"/>
                            @endforeach
                            {{-- Pola kulit (tiap ular beda) --}}
                            @switch($pola)
                                @case('belang')
                                    <path d="{{ $badanUtama }}" fill="none" stroke="{{ $warnaBelang }}" stroke-width="{{ $tebal }}" stroke-dasharray="1.1 2.3" stroke-linejoin="round"/>
                                    @break
                                @case('cincin')
                                    <path d="{{ $badanUtama }}" fill="none" stroke="{{ $warnaBelang }}" stroke-width="{{ $tebal }}" stroke-dasharray="1.6 2.6" stroke-linejoin="round"/>
                                    <path d="{{ $badanUtama }}" fill="none" stroke="#1E1E1E" stroke-width="{{ $tebal }}" stroke-dasharray=".55 3.65" stroke-dashoffset="-.5" stroke-linejoin="round"/>
                                    <path d="{{ $badanUtama }}" fill="none" stroke="#1E1E1E" stroke-width="{{ $tebal }}" stroke-dasharray=".55 3.65" stroke-dashoffset="-2.6" stroke-linejoin="round"/>
                                    @break
                                @case('punggung')
                                    <path d="{{ $badanUtama }}" fill="none" stroke="{{ $warnaBelang }}" stroke-width="{{ $tebal * .32 }}" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="{{ $badanUtama }}" fill="none" stroke="#1E1E1E" stroke-opacity=".55" stroke-width=".55" stroke-dasharray=".01 1.6" stroke-linecap="round"/>
                                    @break
                                @case('bintik')
                                    <path d="{{ $badanUtama }}" fill="none" stroke="{{ $warnaBelang }}" stroke-width="{{ $tebal * .55 }}" stroke-dasharray=".01 2.2" stroke-linecap="round"/>
                                    @break
                                @case('sisik')
                                    <path d="{{ $badanUtama }}" fill="none" stroke="{{ $warnaBelang }}" stroke-opacity=".55" stroke-width="{{ $tebal }}" stroke-dasharray=".3 .7" stroke-linejoin="round"/>
                                    <path d="{{ $badanUtama }}" fill="none" stroke="#FFF3C9" stroke-opacity=".7" stroke-width="{{ $tebal * .3 }}" stroke-linecap="round" stroke-linejoin="round"/>
                                    @break
                                @case('kobra')
                                    <path d="{{ $badanUtama }}" fill="none" stroke="{{ $warnaBelang }}" stroke-width="{{ $tebal * .5 }}" stroke-dasharray="2.4 1.2" stroke-linejoin="round"/>
                                    @break
                                @case('zebra')
                                    <path d="{{ $badanUtama }}" fill="none" stroke="{{ $warnaBelang }}" stroke-width="{{ $tebal }}" stroke-dasharray=".55 .75" stroke-linejoin="round"/>
                                    @break
                                @case('totol')
                                    <path d="{{ $badanUtama }}" fill="none" stroke="{{ $warnaBelang }}" stroke-width="{{ $tebal * .62 }}" stroke-dasharray=".01 3" stroke-linecap="round"/>
                                    <path d="{{ $badanUtama }}" fill="none" stroke="{{ $warnaBelang }}" stroke-opacity=".7" stroke-width="{{ $tebal * .3 }}" stroke-dasharray=".01 3" stroke-dashoffset="-1.5" stroke-linecap="round"/>
                                    @break
                                @case('hati')
                                    <path d="{{ $badanUtama }}" fill="none" stroke="{{ $warnaBelang }}" stroke-width="{{ $tebal * .5 }}" stroke-dasharray=".01 2.6" stroke-linecap="round"/>
                                    <path d="{{ $badanUtama }}" fill="none" stroke="{{ $warnaBelang }}" stroke-width="{{ $tebal * .5 }}" stroke-dasharray=".01 2.6" stroke-dashoffset="-.45" stroke-linecap="round" transform="translate(.25 -.25)"/>
                                    @break
                            @endswitch
                            {{-- Kilap punggung --}}
                            <path d="{{ $badanUtama }}" fill="none" stroke="#FFFFFF" stroke-opacity=".28" stroke-width=".55" stroke-linecap="round" transform="translate(-.45 -.45)"/>

                            {{-- Kepala --}}
                            <g transform="translate({{ $hx }} {{ $hy }}) rotate({{ $sudut }})">
                                <path class="lidah-ut" d="M2.6 0 L4.6 0 L5.5 -.7 M4.6 0 L5.5 .7" fill="none" stroke="#D9483B" stroke-width=".55" stroke-linecap="round"/>
                                @switch($bentuk)
                                    @case('kobra')
                                        <ellipse cx="-1" cy="0" rx="2.6" ry="3.9" fill="{{ $warnaBadan }}" stroke="#1E1E1E" stroke-width=".7"/>
                                        <ellipse cx="-1.1" cy="0" rx="1.4" ry="2.6" fill="{{ $warnaBelang }}" opacity=".85"/>
                                        <ellipse cx=".6" cy="0" rx="2.6" ry="2" fill="{{ $warnaBadan }}" stroke="#1E1E1E" stroke-width=".7"/>
                                        @break
                                    @case('segitiga')
                                        <path d="M3.4 0 Q2.6 2.5 -1.4 2.7 Q-2.6 0 -1.4 -2.7 Q2.6 -2.5 3.4 0 Z" fill="{{ $warnaBadan }}" stroke="#1E1E1E" stroke-width=".7" stroke-linejoin="round"/>
                                        <path d="M-.6 -1.2 L1.4 0 L-.6 1.2" fill="none" stroke="{{ $warnaBelang }}" stroke-width=".45" stroke-linecap="round" stroke-linejoin="round"/>
                                        @break
                                    @case('tanduk')
                                        @foreach ([-1, 1] as $s)
                                            <path d="M-.8 {{ $s * 1.7 }} L-2.6 {{ $s * 3.1 }} L-.1 {{ $s * 2.1 }} Z" fill="#FFF3C9" stroke="#1E1E1E" stroke-width=".4" stroke-linejoin="round"/>
                                        @endforeach
                                        <ellipse cx=".4" cy="0" rx="3" ry="2.4" fill="{{ $warnaBadan }}" stroke="#1E1E1E" stroke-width=".7"/>
                                        @break
                                    @case('imut')
                                        <ellipse cx=".3" cy="0" rx="3.1" ry="2.6" fill="{{ $warnaBadan }}" stroke="#1E1E1E" stroke-width=".7"/>
                                        <g transform="translate(-1.9 -2.1) rotate(-30)">
                                            <path d="M0 0 L-1.2 -.8 L-1.2 .8 Z M0 0 L1.2 -.8 L1.2 .8 Z" fill="#FF6B9A" stroke="#1E1E1E" stroke-width=".3" stroke-linejoin="round"/>
                                            <circle r=".35" fill="#FF6B9A" stroke="#1E1E1E" stroke-width=".25"/>
                                        </g>
                                        @break
                                    @default
                                        <ellipse cx=".4" cy="0" rx="3" ry="2.4" fill="{{ $warnaBadan }}" stroke="#1E1E1E" stroke-width=".7"/>
                                @endswitch
                                @foreach ([-1, 1] as $s)
                                    @if ($mata === 'ngantuk')
                                        <circle cx="1.3" cy="{{ $s * 1.05 }}" r=".7" fill="#FFFEFA" stroke="#1E1E1E" stroke-width=".3"/>
                                        <circle cx="1.5" cy="{{ $s * 1.05 }}" r=".33" fill="#1E1E1E"/>
                                        <path d="M.62 {{ $s * 1.05 }} A.7 .7 0 0 1 1.98 {{ $s * 1.05 }} Z" transform="rotate({{ $s > 0 ? 180 : 0 }} 1.3 {{ $s * 1.05 }})" fill="{{ $warnaBadan }}" stroke="#1E1E1E" stroke-width=".25"/>
                                    @elseif ($mata === 'imut')
                                        <circle cx="1.3" cy="{{ $s * 1.1 }}" r=".85" fill="#1E1E1E" class="mata-ut"/>
                                        <circle cx="1.55" cy="{{ $s * 1.1 - .3 }}" r=".3" fill="#FFFFFF"/>
                                        <ellipse cx=".2" cy="{{ $s * 1.75 }}" rx=".5" ry=".3" fill="#FF8FB3" opacity=".8"/>
                                    @else
                                        <circle cx="1.3" cy="{{ $s * 1.05 }}" r=".72" fill="{{ $mata === 'galak' ? '#FFE38A' : '#FFFEFA' }}" stroke="#1E1E1E" stroke-width=".3"/>
                                        <ellipse cx="1.55" cy="{{ $s * 1.05 }}" rx="{{ $mata === 'galak' ? .16 : .36 }}" ry=".36" fill="#1E1E1E" class="mata-ut"/>
                                        @if ($mata === 'galak')
                                            <path d="M.5 {{ $s * 1.95 }} L2.1 {{ $s * 1.25 }}" stroke="#1E1E1E" stroke-width=".4" stroke-linecap="round"/>
                                        @endif
                                    @endif
                                @endforeach
                            </g>
                        </g>
                    @endforeach
                </svg>

                {{-- Bidak (dikelola JS, jangan di-morph Livewire) --}}
                <div wire:ignore wire:key="ut-bidak-{{ $room->fase_at?->getTimestamp() }}-{{ count($urutan) }}" class="absolute inset-0 pointer-events-none"
                     x-data="ularTangga({ posisi: @js((object) $posisi), seq: {{ $seq }} })" @ut-kejadian.window="terima($event.detail)">
                    @foreach ($urutan as $id)
                        @php $p = $pemain->firstWhere('id', $id); @endphp
                        @if ($p)
                            <div class="bidak-ut" data-bidak="{{ $id }}" data-nama="{{ $id === $saya->id ? 'Kamu' : $p->nama }}" style="--warna: {{ $warnaBidak($id) }}">
                                <div class="bidak-isi @if ($id === $saya->id) bidak-saya @endif">
                                    @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-full h-full text-[clamp(10px,2.6vw,18px)]'])
                                </div>
                            </div>
                        @endif
                    @endforeach

                    {{-- Banner hasil (naik tangga / dipatok ular / dapat 6) --}}
                    <template x-for="i in [pesanKe]" :key="i">
                        <div x-show="pesan" class="absolute inset-0 flex items-center justify-center z-50">
                            <div class="banner-kejadian mx-4 text-center px-4 sm:px-6 py-2.5 sm:py-3 rounded-2xl border-2 border-charcoal-900 shadow-[5px_5px_0_#1E1E1E] font-display text-lg sm:text-2xl font-extrabold"
                                 :class="pesan?.kelas" x-text="pesan?.teks"></div>
                        </div>
                    </template>
                </div>
            </div>
            </div>
            {{-- Kejadian baru → semua HP memutar animasinya --}}
            @if ($kej)
                <span wire:key="ut-kej-{{ $seq }}" x-data x-init="$nextTick(() => window.dispatchEvent(new CustomEvent('ut-kejadian', { detail: @js(['seq' => $seq, 'kejadian' => $kej, 'posisi' => (object) $posisi]) })))"></span>
            @endif
        </div>

        {{-- ================= DADU & GILIRAN ================= --}}
        <div class="min-w-0 space-y-5">
            <div class="relative bg-[#2F5A3B] rounded-3xl p-5 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] text-center text-white overflow-hidden"
                 x-data="{ sibuk: false }" @ut-sibuk.window="sibuk = $event.detail">
                <div class="absolute inset-2 rounded-[1.1rem] border-2 border-dashed border-white/25 pointer-events-none"></div>

                <div wire:ignore class="flex justify-center py-3">
                    <div x-data="daduUT({ nilai: {{ $kej['dadu'] ?? 6 }} })" @ut-dadu.window="lempar($event.detail)" class="dadu-ut" :class="guling && 'guling'">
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
                </div>

                @if (! $selesai)
                    @if ($giliranku)
                        <button type="button" wire:click="aksi('lempar')" wire:loading.attr="disabled" wire:target="aksi" :disabled="sibuk"
                                class="tombol-denyut mt-1 px-6 sm:px-8 py-3.5 whitespace-nowrap rounded-2xl bg-mustard-400 text-charcoal-900 font-display font-extrabold text-xl border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] disabled:opacity-60 disabled:animate-none"
                                @click="window.suara?.('klik')">
                            <span x-show="! sibuk">🎲 Lempar dadu!</span><span x-show="sibuk" x-cloak>bidak lagi jalan…</span>
                        </button>
                        <p class="font-hand text-xl mt-2 text-mustard-300">giliranmu{{ ($kej['lagi'] ?? false) && ($kej['pemain'] ?? null) === $saya->id ? ', dapat 6 tadi!' : '' }}</p>
                    @elseif ($idGiliran)
                        <p class="font-display font-extrabold text-lg">⏳ Giliran {{ $namaDari($idGiliran) }}</p>
                        <p class="text-sm font-semibold text-white/70">lagi siap-siap lempar dadu…</p>
                    @endif
                    @if (! $ikut)
                        <p class="text-xs font-bold text-mustard-300 mt-2">👀 Kamu nonton dulu, ikut di game berikutnya.</p>
                    @endif
                    @if ($batas)
                        <div wire:key="ut-timer-{{ $idGiliran }}-{{ $room->isi('giliran_at') }}" class="mx-auto mt-4 max-w-[14rem] h-2 rounded-full bg-black/30 overflow-hidden"
                             x-data="{ sisa: {{ max(0, (int) now()->diffInMilliseconds($batas)) }}, total: {{ $U::WAKTU_GILIRAN * 1000 }}, t: null,
                                       init() { const akhir = Date.now() + this.sisa; this.t = setInterval(() => { this.sisa = Math.max(0, akhir - Date.now()); if (! this.sisa) { clearInterval(this.t); $wire.segarkan(); } }, 200); },
                                       destroy() { clearInterval(this.t); } }">
                            <div class="h-full rounded-full transition-[width] duration-200 ease-linear" :class="sisa < 6000 ? 'bg-sunset-500' : 'bg-mustard-400'" :style="`width: ${sisa / total * 100}%`"></div>
                        </div>
                        <p class="text-[11px] font-bold text-white/60 mt-1">kelamaan → dadunya dilempar otomatis</p>
                    @endif
                @endif
            </div>

            {{-- Chat (layar lebar; di HP pakai chat melayang) --}}
            <div class="hidden lg:block">
                <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
            </div>

            @if ($host && ! $selesai && $idGiliran && ! $giliranku)
                <div class="text-center">
                    <button type="button" wire:click="lanjut" class="px-4 py-2 rounded-xl bg-white text-xs font-extrabold border-2 border-charcoal-900">🎲 Lemparkan dadu buat {{ $namaDari($idGiliran) }}</button>
                </div>
            @endif

            {{-- Riwayat lemparan --}}
            @if ($riwayat)
                <div class="relative bg-cream-50 rounded-3xl p-4 sticker-box !transform-none">
                    <h3 class="font-display font-extrabold mb-2">📜 Lemparan terakhir</h3>
                    <ul class="space-y-1.5">
                        @foreach ($riwayat as $r)
                            <li wire:key="ut-riw-{{ $seq }}-{{ $loop->index }}" class="flex items-center gap-2 text-sm font-semibold bg-white rounded-xl border-2 border-charcoal-900/80 px-2.5 py-1.5 {{ $loop->first ? 'geser-masuk' : '' }}">
                                <span class="w-6 h-6 shrink-0 rounded-md bg-charcoal-900 text-white text-xs font-extrabold flex items-center justify-center">{{ $r['dadu'] }}</span>
                                <span class="flex-1 min-w-0 truncate"><b>{{ $namaDari($r['pemain']) }}</b>
                                    @switch($r['jenis'])
                                        @case('tangga') naik tangga 🪜 {{ $r['mendarat'] }}→{{ $r['ke'] }} @break
                                        @case('ular') dipatok ular 🐍 {{ $r['mendarat'] }}→{{ $r['ke'] }} @break
                                        @case('mantul') mantul ↩️ ke {{ $r['ke'] }} @break
                                        @case('menang') sampai 100 👑 @break
                                        @default jalan ke {{ $r['ke'] }}
                                    @endswitch
                                    @if (! empty($r['geser'])) · nyenggol {{ collect($r['geser'])->map($namaDari)->implode(' & ') }} 💥 @endif
                                    @if (($r['sebab'] ?? '') === 'waktu') <span class="text-stone-400 text-xs">(otomatis)</span> @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- ================= SELESAI ================= --}}
@if ($selesai)
    @php
        $juara = $pemain->firstWhere('id', $room->isi('pemenang_ids', [])[0] ?? null);
        $tunda = $kejBaru && ($kej['jenis'] ?? null) === 'menang' ? 2400 + count($kej['langkah']) * 250 : 250;
    @endphp
    <div wire:key="ut-juara-{{ $seq }}" class="relative rounded-3xl p-6 mt-8 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] text-center bg-charcoal-900 text-white -rotate-1 cap-masuk"
         x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + 20); setTimeout(() => window.tembakKonfeti?.(r.left + r.width * .2, r.top + 40), 350); setTimeout(() => window.tembakKonfeti?.(r.left + r.width * .8, r.top + 40), 700); }, {{ $tunda }})"
         style="animation-delay: {{ $tunda }}ms">
        @if ($juara)
            <div class="flex justify-center mb-2">@include('livewire.skd.partials.avatar', ['k' => $tokoh($juara), 'ukuran' => 'w-20 h-20 text-4xl'])</div>
            <div class="font-display text-3xl sm:text-4xl font-extrabold">👑 {{ $juara->id === $saya->id ? 'Kamu' : $juara->nama }} sampai 100 duluan!</div>
            <p class="font-semibold mt-1 opacity-80">Menang Ular Tangga 🎉</p>
        @else
            <div class="font-display text-3xl font-extrabold">Game selesai</div>
        @endif
    </div>
@endif
