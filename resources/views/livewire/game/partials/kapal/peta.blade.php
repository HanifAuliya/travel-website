{{-- Dunia kapal pinisi (2400×1000) + HUD. Digerakkan resources/js/components/kapal.js --}}
@php
    $K = \App\Support\Game\Kapal::class;
    $kunciPeta = $K::kunciPeta($room);
    $D = \App\Support\Game\KapalPeta::DAFTAR[$kunciPeta]; // ukuran dasar
    $semua = [...array_map(fn ($r) => array_slice($r, 1), $D['ruang']), ...$D['lorong']];
    $P = $K::peta($kunciPeta);
    $IKON = ['kompas' => '🧭', 'peta' => '🗺️', 'masak' => '🍲', 'rempah' => '⚖️', 'tali' => '🪢', 'lentera' => '🏮', 'pompa' => '💧', 'jangkar' => '⚓', 'jaring' => '🕸️', 'lipat' => '👕', 'mesiu' => '💣', 'bidik' => '🎯', 'gembok' => '🔒', 'ikan' => '🎣', 'bendera' => '🚩'];
    $mata = $K::pandang($room) === 'mata';
@endphp
<div class="absolute inset-0 overflow-clip select-none touch-none laut-kapal" x-ref="layar">
    {{-- ===== DUNIA ===== --}}
    <div @class(['dunia-kapal absolute left-0 top-0 origin-top-left will-change-transform', 'hidden' => $mata]) x-ref="dunia" style="width: {{ $P['lebar'] }}px; height: {{ $P['tinggi'] }}px">
        @if ($kunciPeta !== 'pinisi')
            @include('livewire.game.partials.kapal.dunia')
        @else
        {{-- Digambar pakai ukuran dasar, lalu diperbesar SKALA --}}
        <svg viewBox="0 0 {{ $D['lebar'] }} {{ $D['tinggi'] }}" width="{{ $P['lebar'] }}" height="{{ $P['tinggi'] }}" class="absolute inset-0" aria-hidden="true">
            <defs>
                <pattern id="kp-papan" width="120" height="40" patternUnits="userSpaceOnUse">
                    <rect width="120" height="40" fill="#C08A55"/>
                    <path d="M0 39.5 H120 M60 0 V20 M0 20 H120 M20 20 V40 M100 20 V40" stroke="#8E5E33" stroke-width="2" opacity=".55"/>
                    <circle cx="8" cy="10" r="1.6" fill="#6B4423" opacity=".5"/><circle cx="68" cy="30" r="1.6" fill="#6B4423" opacity=".5"/>
                </pattern>
                <pattern id="kp-papan-gelap" width="120" height="40" patternUnits="userSpaceOnUse">
                    <rect width="120" height="40" fill="#8E5E33"/>
                    <path d="M0 39.5 H120 M60 0 V20 M0 20 H120 M20 20 V40 M100 20 V40" stroke="#5C3A1C" stroke-width="2" opacity=".6"/>
                </pattern>
                <pattern id="kp-ubin" width="60" height="60" patternUnits="userSpaceOnUse">
                    <rect width="60" height="60" fill="#F3E3C3"/><rect width="30" height="30" fill="#E2C99A"/><rect x="30" y="30" width="30" height="30" fill="#E2C99A"/>
                </pattern>
                <pattern id="kp-karpet" width="50" height="50" patternUnits="userSpaceOnUse">
                    <rect width="50" height="50" fill="#9C2F35"/><path d="M25 6 L44 25 L25 44 L6 25 Z" fill="none" stroke="#E8B04A" stroke-width="2.5" opacity=".7"/><circle cx="25" cy="25" r="4" fill="#E8B04A" opacity=".7"/>
                </pattern>
                <linearGradient id="kp-lambung" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7A4A25"/><stop offset=".5" stop-color="#5C3519"/><stop offset="1" stop-color="#3E220F"/></linearGradient>
                <radialGradient id="kp-cahaya"><stop offset="0" stop-color="#FFE7A3" stop-opacity=".55"/><stop offset="1" stop-color="#FFE7A3" stop-opacity="0"/></radialGradient>
            </defs>

            {{-- Lambung kapal pinisi (haluan lancip ke kanan) --}}
            <path d="M70 250 C70 140 160 70 300 60 L1950 60 C2150 60 2300 250 2385 500 C2300 750 2150 940 1950 940 L300 940 C160 930 70 860 70 750 Z" fill="url(#kp-lambung)" stroke="#1E1E1E" stroke-width="8"/>
            <path d="M100 255 C100 160 180 95 305 88 L1945 88 C2130 88 2265 270 2345 500 C2265 730 2130 912 1945 912 L305 912 C180 905 100 840 100 745 Z" fill="none" stroke="#C08A55" stroke-width="5" stroke-dasharray="26 14" opacity=".6"/>

            {{-- Dinding: semua lantai digambar tebal dulu, lalu lantainya ditimpa → garis luarnya jadi dinding --}}
            @foreach ($semua as [$x, $y, $w, $h])
                <rect x="{{ $x - 14 }}" y="{{ $y - 14 }}" width="{{ $w + 28 }}" height="{{ $h + 28 }}" rx="22" fill="#2B1709"/>
            @endforeach
            @foreach ($semua as [$x, $y, $w, $h])
                <rect x="{{ $x - 6 }}" y="{{ $y - 6 }}" width="{{ $w + 12 }}" height="{{ $h + 12 }}" rx="16" fill="#4A2C14"/>
            @endforeach
            @foreach ($D['lorong'] as [$x, $y, $w, $h])
                <rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="{{ $h }}" rx="12" fill="url(#kp-papan-gelap)"/>
            @endforeach
            @php $lantai = ['kemudi' => 'url(#kp-papan-gelap)', 'dapur' => 'url(#kp-ubin)', 'gudang' => 'url(#kp-papan-gelap)', 'geladak' => 'url(#kp-papan)', 'kapten' => 'url(#kp-karpet)', 'palka' => '#5A3A22', 'haluan' => 'url(#kp-papan)', 'awak' => 'url(#kp-papan-gelap)', 'meriam' => '#4A4A4A']; @endphp
            @foreach ($D['ruang'] as $kunci => [$nama, $x, $y, $w, $h])
                <rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="{{ $h }}" rx="14" fill="{{ $lantai[$kunci] }}"/>
                <rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="{{ $h }}" rx="14" fill="none" stroke="#000" stroke-opacity=".18" stroke-width="10"/>
            @endforeach
            @foreach ($D['lorong'] as [$x, $y, $w, $h])
                <rect x="{{ $x + 6 }}" y="{{ $y + 6 }}" width="{{ $w - 12 }}" height="{{ $h - 12 }}" rx="10" fill="url(#kp-papan-gelap)"/>
            @endforeach

            {{-- ===== Perabot ===== --}}
            {{-- Ruang Kemudi: roda kemudi, meja peta, kompas --}}
            <g transform="translate(170 500)">
                <circle r="58" fill="none" stroke="#6B4423" stroke-width="12"/><circle r="58" fill="none" stroke="#1E1E1E" stroke-width="3"/>
                @for ($i = 0; $i < 8; $i++)<rect x="-5" y="-82" width="10" height="34" rx="4" fill="#A9743F" stroke="#1E1E1E" stroke-width="2.5" transform="rotate({{ $i * 45 }})"/>@endfor
                <circle r="16" fill="#E8B04A" stroke="#1E1E1E" stroke-width="3"/>
            </g>
            <g transform="translate(380 620)"><rect x="-55" y="-34" width="110" height="68" rx="6" fill="#8E5E33" stroke="#1E1E1E" stroke-width="3"/><rect x="-46" y="-26" width="92" height="52" rx="3" fill="#F1DFB0" stroke="#1E1E1E" stroke-width="2"/><path d="M-36 10 C-20 -20 0 20 20 -6 S 36 -10 38 -16" fill="none" stroke="#C2410C" stroke-width="2.5" stroke-dasharray="5 4"/><circle cx="-20" cy="-8" r="7" fill="#7FB77E"/><circle cx="16" cy="8" r="9" fill="#7FB77E"/></g>
            <g transform="translate(200 420)"><rect x="-22" y="-6" width="44" height="40" rx="5" fill="#6B4423" stroke="#1E1E1E" stroke-width="3"/><circle r="26" fill="#F6EBD3" stroke="#1E1E1E" stroke-width="3.5"/><path d="M0 -20 L5 0 L0 20 L-5 0 Z" fill="#E5484D" stroke="#1E1E1E" stroke-width="1.5"/></g>
            {{-- Dapur: tungku & kuali, rak bumbu --}}
            <g transform="translate(720 170)"><rect x="-60" y="-34" width="120" height="60" rx="8" fill="#7A6B5D" stroke="#1E1E1E" stroke-width="3"/><circle r="30" fill="#2B2B2B" stroke="#1E1E1E" stroke-width="3"/><circle r="22" fill="#E8B04A"/><circle cx="-6" cy="-4" r="5" fill="#C2410C"/><circle cx="8" cy="5" r="4" fill="#7FB77E"/><path d="M-10 -40 C-14 -52 -4 -56 -8 -68 M8 -40 C4 -52 14 -56 10 -68" stroke="#fff" stroke-width="3" fill="none" opacity=".7" class="uap-kapal"/></g>
            <g transform="translate(820 330)">@for ($i = 0; $i < 3; $i++)<circle cx="{{ $i * 22 - 22 }}" cy="0" r="9" fill="{{ ['#C2410C', '#E8B04A', '#4A7C59'][$i] }}" stroke="#1E1E1E" stroke-width="2.5"/>@endfor</g>
            <g transform="translate(610 340)"><rect x="-30" y="-20" width="60" height="40" rx="6" fill="#A9743F" stroke="#1E1E1E" stroke-width="3"/><path d="M-20 -6 H20 M-20 6 H20" stroke="#6B4423" stroke-width="3"/></g>
            {{-- Gudang Rempah: karung & peti, timbangan --}}
            @foreach ([[620, 700], [660, 740], [840, 680]] as [$x, $y])
                <g transform="translate({{ $x }} {{ $y }})"><rect x="-26" y="-26" width="52" height="52" rx="4" fill="#B07A43" stroke="#1E1E1E" stroke-width="3"/><path d="M-26 -26 L26 26 M26 -26 L-26 26" stroke="#7A4A25" stroke-width="3"/></g>
            @endforeach
            @foreach ([[800, 760, '#C2410C'], [840, 790, '#E8B04A'], [780, 800, '#7A9A3A']] as [$x, $y, $c])
                <g transform="translate({{ $x }} {{ $y }})"><path d="M-20 18 C-26 -4 -18 -20 0 -22 C18 -20 26 -4 20 18 Z" fill="#E6CFA0" stroke="#1E1E1E" stroke-width="3"/><ellipse cy="-18" rx="12" ry="5" fill="{{ $c }}" stroke="#1E1E1E" stroke-width="2"/></g>
            @endforeach
            <g transform="translate(720 840)"><rect x="-4" y="-30" width="8" height="40" fill="#6B4423" stroke="#1E1E1E" stroke-width="2"/><path d="M-44 -28 H44" stroke="#1E1E1E" stroke-width="5"/><path d="M-56 -10 Q-44 4 -32 -10 Z M32 -10 Q44 4 56 -10 Z" fill="#E8B04A" stroke="#1E1E1E" stroke-width="2.5"/><path d="M-44 -28 L-50 -10 M-44 -28 L-38 -10 M44 -28 L38 -10 M44 -28 L50 -10" stroke="#1E1E1E" stroke-width="1.5"/></g>
            {{-- Geladak Utama: tiang layar + gong rapat di tengah, gulungan tali --}}
            <g transform="translate({{ $D['meja'][0] }} {{ $D['meja'][1] }})">
                <circle r="78" fill="url(#kp-cahaya)"/>
                <circle r="56" fill="#7A4A25" stroke="#1E1E1E" stroke-width="4"/><circle r="46" fill="#A9743F" stroke="#5C3519" stroke-width="3"/>
                <circle r="26" fill="#E8B04A" stroke="#1E1E1E" stroke-width="4"/><circle r="14" fill="#C99227" stroke="#8A6116" stroke-width="2"/><circle r="5" fill="#FFE7A3"/>
            </g>
            <g transform="translate(1020 340)"><circle r="24" fill="#D9B77E" stroke="#1E1E1E" stroke-width="3"/><circle r="15" fill="none" stroke="#A9743F" stroke-width="4"/><circle r="6" fill="none" stroke="#A9743F" stroke-width="3"/></g>
            <g transform="translate(1420 660)"><circle r="22" fill="#D9B77E" stroke="#1E1E1E" stroke-width="3"/><circle r="12" fill="none" stroke="#A9743F" stroke-width="4"/></g>
            @foreach ([[1010, 650], [1430, 330]] as [$x, $y])<g transform="translate({{ $x }} {{ $y }})"><ellipse rx="22" ry="26" fill="#8E5E33" stroke="#1E1E1E" stroke-width="3"/><path d="M-21 -8 H21 M-21 8 H21" stroke="#4A2C14" stroke-width="3"/></g>@endforeach
            {{-- Kamar Kapten: ranjang, meja, rak lentera --}}
            <g transform="translate(1800 200)"><rect x="-70" y="-60" width="140" height="110" rx="10" fill="#6B4423" stroke="#1E1E1E" stroke-width="3"/><rect x="-60" y="-50" width="120" height="90" rx="8" fill="#F6EBD3"/><rect x="-60" y="-50" width="120" height="30" rx="8" fill="#FFFFFF" stroke="#D9C7A5" stroke-width="2"/><rect x="-60" y="0" width="120" height="40" fill="#3E63DD" opacity=".8"/></g>
            <g transform="translate(1720 170)">@for ($i = 0; $i < 5; $i++)<g transform="translate({{ $i * 22 - 44 }} 0)"><rect x="-7" y="-12" width="14" height="22" rx="3" fill="#F5D37A" stroke="#1E1E1E" stroke-width="2"/><path d="M-5 -14 H5" stroke="#1E1E1E" stroke-width="2"/></g>@endfor</g>
            <g transform="translate(1640 320)"><rect x="-44" y="-26" width="88" height="52" rx="6" fill="#8E5E33" stroke="#1E1E1E" stroke-width="3"/><rect x="-30" y="-16" width="34" height="24" fill="#F1DFB0" stroke="#1E1E1E" stroke-width="1.5" transform="rotate(-8)"/><circle cx="24" cy="-2" r="8" fill="#E8B04A" stroke="#1E1E1E" stroke-width="2"/></g>
            {{-- Palka: tong air, pompa --}}
            @foreach ([[1610, 680], [1660, 680], [1610, 740]] as [$x, $y])<g transform="translate({{ $x }} {{ $y }})"><circle r="24" fill="#8E5E33" stroke="#1E1E1E" stroke-width="3"/><circle r="16" fill="none" stroke="#3E220F" stroke-width="3"/><circle r="6" fill="#3E220F"/></g>@endforeach
            <g transform="translate(1720 840)"><rect x="-18" y="-30" width="36" height="50" rx="5" fill="#5F7C8A" stroke="#1E1E1E" stroke-width="3"/><rect x="-4" y="-56" width="8" height="30" fill="#5F7C8A" stroke="#1E1E1E" stroke-width="2.5"/><path d="M0 -56 L34 -66" stroke="#1E1E1E" stroke-width="6" stroke-linecap="round"/></g>
            <path d="M1600 880 C1640 860 1680 900 1720 878 C1760 858 1800 896 1880 870" stroke="#3E8FB0" stroke-width="10" fill="none" opacity=".35" stroke-linecap="round"/>
            {{-- Haluan: kerekan jangkar, tumpukan jaring, patung haluan --}}
            <g transform="translate(2200 500)"><rect x="-40" y="-26" width="80" height="52" rx="10" fill="#6B4423" stroke="#1E1E1E" stroke-width="3"/><circle r="20" fill="#5F7C8A" stroke="#1E1E1E" stroke-width="3"/><path d="M0 -20 V20 M-20 0 H20" stroke="#1E1E1E" stroke-width="3"/><path d="M40 0 C70 0 80 -20 100 -10" stroke="#5F7C8A" stroke-width="6" fill="none" stroke-dasharray="8 4"/></g>
            <g transform="translate(2050 620)"><ellipse rx="44" ry="26" fill="#C9B48A" stroke="#1E1E1E" stroke-width="3"/><path d="M-36 -8 L36 8 M-30 10 L30 -12 M-10 -22 L-4 22 M14 -22 L8 22" stroke="#7A6B5D" stroke-width="2.5"/></g>
            <g transform="translate(2250 390)"><path d="M-30 30 L0 -30 L30 30 Z" fill="#E5484D" stroke="#1E1E1E" stroke-width="3" stroke-linejoin="round"/><path d="M-14 14 L0 -12 L14 14" fill="#FFF8EC"/></g>

            {{-- Kamar Awak: ranjang gantung & jemuran --}}
            @foreach ([1060, 1160, 1260, 1360] as $i => $x)
                <g transform="translate({{ $x }} {{ $i % 2 ? 215 : 205 }})"><path d="M-38 -10 Q0 18 38 -10" fill="#E6CFA0" stroke="#1E1E1E" stroke-width="3"/><path d="M-38 -10 L-44 -18 M38 -10 L44 -18" stroke="#6B4423" stroke-width="3"/><circle cx="-18" cy="-2" r="7" fill="{{ ['#3E63DD', '#E5484D', '#30A46C', '#F5B700'][$i] }}" opacity=".8"/></g>
            @endforeach
            <path d="M1030 132 H1240" stroke="#6B4423" stroke-width="3"/>
            @foreach ([[1060, '#E5484D'], [1110, '#FFF8EC'], [1160, '#3E63DD'], [1210, '#F5B700']] as [$x, $c])<path d="M{{ $x - 12 }} 132 h24 l4 20 h-32 z" fill="{{ $c }}" stroke="#1E1E1E" stroke-width="2"/>@endforeach
            {{-- Ruang Meriam: meriam & tumpukan peluru --}}
            @foreach ([1080, 1220] as $x)
                <g transform="translate({{ $x }} 860)"><rect x="-34" y="-8" width="68" height="20" rx="6" fill="#6B4423" stroke="#1E1E1E" stroke-width="3"/><circle cx="-22" cy="14" r="9" fill="#3E220F" stroke="#1E1E1E" stroke-width="2"/><circle cx="22" cy="14" r="9" fill="#3E220F" stroke="#1E1E1E" stroke-width="2"/><rect x="-16" y="-40" width="32" height="44" rx="14" fill="#2B2B2B" stroke="#1E1E1E" stroke-width="3"/><circle cy="-38" r="10" fill="#111"/></g>
            @endforeach
            <g transform="translate(1340 840)">@foreach ([[-14, 6], [0, 6], [14, 6], [-7, -6], [7, -6], [0, -18]] as [$x, $y])<circle cx="{{ $x }}" cy="{{ $y }}" r="8" fill="#2B2B2B" stroke="#1E1E1E" stroke-width="2"/>@endforeach</g>
            <g transform="translate(1400 790)"><rect x="-18" y="-14" width="36" height="28" rx="4" fill="#8E5E33" stroke="#1E1E1E" stroke-width="3"/><text y="6" text-anchor="middle" font-size="14" font-weight="900" fill="#FFF8EC">💥</text></g>

            {{-- Lorong rahasia (penutup kisi) --}}
            @foreach ($D['lubang'] as [$x, $y])
                <g transform="translate({{ $x }} {{ $y }})"><rect x="-24" y="-18" width="48" height="36" rx="5" fill="#2B1709" stroke="#1E1E1E" stroke-width="3"/>@for ($i = -1; $i <= 1; $i++)<path d="M{{ $i * 12 }} -14 V14" stroke="#6B4423" stroke-width="4"/>@endfor</g>
            @endforeach

            {{-- Titik perbaikan sabotase --}}
            <g transform="translate(600 660)"><rect x="-22" y="-26" width="44" height="52" rx="5" fill="#5F7C8A" stroke="#1E1E1E" stroke-width="3"/>@for ($i = 0; $i < 3; $i++)<rect x="-14" y="{{ -18 + $i * 13 }}" width="28" height="8" rx="2" fill="#1E1E1E"/>@endfor</g>
            @foreach ([[1850, 860], [860, 860]] as [$x, $y])<g transform="translate({{ $x }} {{ $y }})"><rect x="-26" y="-14" width="52" height="28" rx="4" fill="#A9743F" stroke="#1E1E1E" stroke-width="3"/><circle cx="-12" r="4" fill="#1E1E1E"/><circle cx="12" r="4" fill="#1E1E1E"/></g>@endforeach

            {{-- Nama ruangan --}}
            @foreach ($D['ruang'] as $kunci => [$nama, $x, $y, $w, $h])
                <text x="{{ $x + $w / 2 }}" y="{{ $y + 36 }}" text-anchor="middle" class="nama-ruang-kapal" fill="#FFF8EC" stroke="#1E1E1E" stroke-width="5" paint-order="stroke">{{ $nama }}</text>
            @endforeach
            {{-- Misi tambahan --}}
            @foreach (['bendera', 'gembok', 'ikan', 'bidik'] as $k)
                <g transform="translate({{ $D['tugas'][$k][2] }} {{ $D['tugas'][$k][3] }})"><circle r="24" fill="#F6EBD3" stroke="#1E1E1E" stroke-width="3"/><text y="10" text-anchor="middle" font-size="28">{{ $IKON[$k] }}</text></g>
            @endforeach
        </svg>
        @endif
        <div class="absolute inset-0" x-ref="titik"></div>
        <div class="absolute inset-0" x-ref="mayat"></div>
        <div class="absolute inset-0" x-ref="orang"></div>
    </div>

    {{-- ===== GELAP (jarak pandang) ===== --}}
    <div class="pandang-kapal absolute inset-0 pointer-events-none" x-ref="pandang"></div>

    {{-- ===== MATA SENDIRI (3D): resources/js/components/kapal3d.js ===== --}}
    @if ($mata)
        <canvas x-ref="kanvas3d" class="absolute inset-0 w-full h-full block"></canvas>
        <div x-show="! siap3d" class="absolute inset-0 grid place-items-center bg-[#0A1526] text-white font-display font-extrabold pointer-events-none">⛵ Naik ke kapal…</div>
        {{-- Tepi menyala: ada langkah kaki dekat yang nggak kelihatan --}}
        <div x-ref="dekat_kiri" class="absolute inset-y-0 left-0 w-20 pointer-events-none flex items-center pl-2 text-2xl transition-opacity" style="opacity: 0; background: linear-gradient(90deg, rgba(255,214,90,.55), transparent)">👣</div>
        <div x-ref="dekat_kanan" class="absolute inset-y-0 right-0 w-20 pointer-events-none flex items-center justify-end pr-2 text-2xl transition-opacity" style="opacity: 0; background: linear-gradient(270deg, rgba(255,214,90,.55), transparent)">👣</div>
        <div x-ref="dekat_belakang" class="absolute inset-x-0 bottom-0 h-20 pointer-events-none flex items-end justify-center pb-1 text-2xl transition-opacity" style="opacity: 0; background: linear-gradient(0deg, rgba(255,214,90,.55), transparent)">👣</div>
        <div class="absolute left-1/2 top-1/2 w-2 h-2 -ml-1 -mt-1 rounded-full pointer-events-none border border-black/50" :class="targetBunuh && ! jedaBunuh ? 'bg-[#FF4D4D] scale-150' : (bisaPakai || mayatDekat ? 'bg-[#F5B700] scale-150' : 'bg-white/80')" x-show="hidup && fase === 'jalan'"></div>
        <div class="absolute right-2 top-16 z-10 pointer-events-none text-right" x-show="fase === 'jalan' && ! peta">
            <canvas x-ref="petaKecil" width="240" height="200" class="w-[7.5rem] h-[6.25rem] sm:w-40 sm:h-[8.35rem] rounded-xl bg-[#0E2A47]/75 border-2 border-white/40"></canvas>
            <div class="mt-1 inline-block rounded-lg bg-black/60 text-white text-[11px] font-extrabold px-2 py-0.5" x-text="'📍 ' + ruangKini"></div>
        </div>
        <div class="absolute left-1/2 -translate-x-1/2 bottom-[9.5rem] lg:bottom-5 z-10 pointer-events-none" x-show="tujuan && fase === 'jalan' && ! mini">
            <div class="flex items-center gap-2 rounded-full pl-1.5 pr-3 py-1 text-white text-xs font-extrabold whitespace-nowrap" :class="tujuan?.bahaya ? 'bg-[#E5484D]' : 'bg-black/60'">
                <span class="w-7 h-7 rounded-full bg-[#F5B700] text-charcoal-900 grid place-items-center text-base leading-none" :style="`transform: rotate(${tujuan?.putar ?? 0}deg)`">⬆</span>
                <span x-text="(tujuan?.nama ?? '') + ' · ' + (tujuan?.jauh ?? 0) + ' m'"></span>
            </div>
        </div>
        <div class="absolute left-1/2 -translate-x-1/2 top-[45%] z-10 lg:hidden pointer-events-none rounded-full bg-black/70 text-white text-sm font-extrabold px-4 py-2 whitespace-nowrap animate-pulse" x-show="! sudahNengok && siap3d && fase === 'jalan' && ! mini && ! peta && ! spanduk">👆 Geser layar buat nengok</div>
        <div class="absolute left-1/2 -translate-x-1/2 top-3 z-10 hidden lg:block pointer-events-none rounded-full bg-black/60 text-white text-xs font-extrabold px-3 py-1.5" x-show="! terkunci && siap3d && fase === 'jalan' && ! mini && ! peta && ! pilihLubang">🖱️ Klik layar atau jalan (WASD) buat nengok pakai mouse</div>
    @endif

    {{-- ===== HUD ===== --}}
    <div class="absolute left-2 top-2 z-10 {{ $mata ? 'max-w-[11rem] sm:max-w-[13rem]' : 'max-w-[13rem]' }} rounded-2xl bg-black/55 backdrop-blur-sm text-white px-3 py-2 text-[11px] font-bold leading-snug" x-show="! peta">
        <div class="font-display font-extrabold text-xs mb-1" x-text="! hidup ? '👻 Kamu hantu' : (penyusup ? '🗡️ Misi palsu (pura-pura aja)' : '📋 Misimu (' + daftarTugas.filter((t) => t.beres).length + '/' + daftarTugas.length + ')')"></div>
        @if ($mata && $sayaPenyusup && ($temanku = collect($data['penyusup'])->reject(fn ($i) => $i === $saya->id))->isNotEmpty())
            <p class="text-[#FF8A8A]">Temen penyusup: {{ $temanku->map($namaDari)->join(', ') }}</p>
        @endif
        <p x-show="! hidup" class="text-white/80">Tinggal mantau aja: jalan tembus dinding & lihat semua kejadian. Jangan bocorin ke yang masih hidup ya 🤫</p>
        <template x-for="t in hidup ? daftarTugas : []" :key="t.k">
            <div :class="t.beres ? 'text-[#7EE0A6] line-through opacity-80' : ''"><span x-text="t.ruang"></span>: <span x-text="t.nama"></span></div>
        </template>
        <template x-if="sabotase">
            <div class="mt-1.5 rounded-lg bg-[#E5484D] px-2 py-1 text-white kedip-bahaya" x-text="sabotase.jenis === 'gelap' ? '🕯️ Lentera padam! Perbaiki di {{ $P['tempat']['gelap'] }}' : '🌊 Air bocor! Tambal di {{ $P['tempat']['bocor'] }} · ' + sisaBocor + ' dtk'"></div>
        </template>
    </div>

    <button type="button" class="absolute right-2 top-2 z-10 w-11 h-11 rounded-xl bg-black/55 text-white text-xl grid place-items-center border-2 border-white/30" @click="peta = ! peta" title="Peta (M)">🗺️</button>
    <button type="button" class="absolute right-[3.75rem] top-2 z-10 h-11 px-3 rounded-xl bg-[#F5B700] text-charcoal-900 text-sm font-extrabold border-2 border-white/60" @click="panduan = true; bukaKunci()" title="Cara main & tombol (H)">❓<span class="hidden sm:inline"> Cara main</span></button>

    {{-- Panduan: muncul sendiri waktu pertama kali main di HP/komputer ini --}}
    <div x-show="panduan && fase === 'jalan'" x-transition.opacity class="absolute inset-0 z-[45] overflow-y-auto bg-black/70 p-3 sm:p-5 touch-auto" @click.self="tutupPanduan()">
        <div class="mx-auto max-w-3xl rounded-3xl bg-[#FFF8EC] border-4 border-charcoal-900 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-3 mb-3">
                <h2 class="font-display font-extrabold text-lg sm:text-xl leading-tight">❓ Cara main & tombol</h2>
                <button type="button" class="shrink-0 whitespace-nowrap px-4 py-2 rounded-xl bg-[#30A46C] text-white font-extrabold border-2 border-charcoal-900 shadow-[2px_2px_0_#1E1E1E]" @click="tutupPanduan()">Siap, main! ▶</button>
            </div>
            @include('livewire.game.partials.kapal.panduan')
        </div>
    </div>

    {{-- Peta kecil --}}
    <div x-show="peta" x-transition.opacity class="absolute inset-0 z-20 grid place-items-center bg-black/60 p-4" @click.self="peta = false">
        <div class="relative w-full max-w-3xl">
            <svg viewBox="0 0 {{ $P['lebar'] }} {{ $P['tinggi'] }}" class="w-full"><g transform="scale({{ $K::SKALA }})">
                @if ($kunciPeta === 'pinisi')
                <path d="M70 250 C70 140 160 70 300 60 L1950 60 C2150 60 2300 250 2385 500 C2300 750 2150 940 1950 940 L300 940 C160 930 70 860 70 750 Z" fill="#5C3519" stroke="#FFF8EC" stroke-width="8"/>
                @else
                <rect width="{{ $D['lebar'] }}" height="{{ $D['tinggi'] }}" rx="70" fill="{{ $D['latar'] }}" stroke="#FFF8EC" stroke-width="8"/>
                @endif
                @foreach ($semua as [$x, $y, $w, $h])<rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="{{ $h }}" rx="12" fill="#C08A55"/>@endforeach
                @foreach ($D['ruang'] as [$nama, $x, $y, $w, $h])<text x="{{ $x + $w / 2 }}" y="{{ $y + $h / 2 }}" text-anchor="middle" font-size="44" font-weight="800" fill="#2B1709">{{ $nama }}</text>@endforeach
                </g><g x-html="penandaPeta()"></g>
            </svg>
            <p class="text-center text-white font-bold text-sm mt-2">Kuning = tugasmu · Merah = perbaiki sabotase · klik di luar buat nutup</p>
        </div>
    </div>

    {{-- Spanduk kejadian (rapat, sabotase, peran) --}}
    <div x-show="spanduk" x-transition.opacity.duration.300ms class="absolute inset-0 z-40 grid place-items-center pointer-events-none" :class="spanduk?.latar">
        <div class="text-center px-6 spanduk-kapal" :key="spanduk?.n">
            <div class="font-display font-extrabold text-4xl sm:text-6xl drop-shadow-[0_4px_0_rgba(0,0,0,.6)]" :class="spanduk?.warna" x-text="spanduk?.judul"></div>
            <p class="mt-2 text-white font-bold text-base sm:text-lg drop-shadow" x-text="spanduk?.isi"></p>
            <div class="mt-4 flex justify-center gap-3" x-html="spanduk?.tokoh"></div>
        </div>
    </div>

    {{-- Kamu disingkirkan --}}
    <div x-show="tumbang" x-transition.opacity class="absolute inset-0 z-40 grid place-items-center bg-[#2A0508]/85 pointer-events-none">
        <div class="text-center text-white">
            <div class="text-7xl tebas-kapal">🗡️</div>
            <div class="font-display font-extrabold text-3xl mt-2">Kamu disingkirkan!</div>
            <p class="font-bold text-white/80">Sekarang kamu hantu 👻 dan jadi penonton.</p>
        </div>
    </div>

    {{-- Joystick (HP) --}}
    <div class="absolute left-3 bottom-3 z-10 w-32 h-32 rounded-full bg-white/10 border-2 border-white/25 lg:hidden" x-ref="stik"
         @pointerdown.prevent="stikMulai($event)" @pointermove.prevent="stikGerak($event)" @pointerup="stikLepas()" @pointercancel="stikLepas()" @pointerleave="stikLepas()">
        <div class="absolute left-1/2 top-1/2 w-14 h-14 -ml-7 -mt-7 rounded-full bg-white/70 border-2 border-charcoal-900 shadow" :style="`transform: translate(${stik.x * 36}px, ${stik.y * 36}px)`"></div>
    </div>

    {{-- Tombol aksi --}}
    <div class="absolute right-3 bottom-3 z-10 flex flex-wrap-reverse justify-end gap-2 max-w-[60%]">
        <template x-if="penyusup && hidup">
            <button type="button" class="tombol-kapal bg-[#5B1A1F]" @click="menuSabotase = ! menuSabotase" :disabled="jedaSabotase > 0 || !! sabotase">
                <kbd class="hidden lg:grid absolute -top-2 -left-2 min-w-[1.4rem] h-[1.4rem] px-1 place-items-center rounded-md bg-white text-charcoal-900 text-[10px] font-extrabold border-2 border-charcoal-900">X</kbd><span class="text-2xl">💥</span><span>Sabotase</span><span x-show="jedaSabotase > 0" class="jeda-kapal" x-text="jedaSabotase"></span>
            </button>
        </template>
        <template x-if="penyusup && hidup && lubangDekat !== null">
            <button type="button" class="tombol-kapal bg-[#2B1709]" @click="lewatLubang()"><kbd class="hidden lg:grid absolute -top-2 -left-2 min-w-[1.4rem] h-[1.4rem] px-1 place-items-center rounded-md bg-white text-charcoal-900 text-[10px] font-extrabold border-2 border-charcoal-900">F</kbd><span class="text-2xl" x-text="pilihLubang ? '⬆️' : '🕳️'"></span><span x-text="pilihLubang ? 'Keluar' : 'Lorong'"></span></button>
        </template>
        <template x-if="penyusup && hidup">
            <button type="button" class="tombol-kapal bg-[#B32D33]" @click="bunuh()" :disabled="! targetBunuh || jedaBunuh > 0">
                <kbd class="hidden lg:grid absolute -top-2 -left-2 min-w-[1.4rem] h-[1.4rem] px-1 place-items-center rounded-md bg-white text-charcoal-900 text-[10px] font-extrabold border-2 border-charcoal-900">Q</kbd><span class="text-2xl">🗡️</span><span>Singkirkan</span><span x-show="jedaBunuh > 0" class="jeda-kapal" x-text="jedaBunuh"></span>
            </button>
        </template>
        <template x-if="hidup">
            <button type="button" class="tombol-kapal bg-[#C2410C]" @click="lapor()" :disabled="! mayatDekat"><kbd class="hidden lg:grid absolute -top-2 -left-2 min-w-[1.4rem] h-[1.4rem] px-1 place-items-center rounded-md bg-white text-charcoal-900 text-[10px] font-extrabold border-2 border-charcoal-900">R</kbd><span class="text-2xl">📢</span><span>Lapor</span></button>
        </template>
        <button type="button" x-show="hidup" class="tombol-kapal bg-[#1E5C8A]" @click="pakai()" :disabled="! bisaPakai"><kbd class="hidden lg:grid absolute -top-2 -left-2 min-w-[1.4rem] h-[1.4rem] px-1 place-items-center rounded-md bg-white text-charcoal-900 text-[10px] font-extrabold border-2 border-charcoal-900">Spasi</kbd><span class="text-2xl" x-text="ikonPakai"></span><span x-text="labelPakai"></span></button>
    </div>
    {{-- Di dalam lorong rahasia: pilih keluar di mana --}}
    <div x-show="pilihLubang" x-transition.opacity class="absolute inset-x-0 top-3 mx-auto z-20 w-[min(22rem,90%)] rounded-2xl bg-[#1A0E05]/95 border-2 border-white/20 p-3 text-white">
        <div class="font-display font-extrabold text-sm mb-2 text-center">🕳️ Di dalam lorong rahasia — keluar di mana?</div>
        <div class="grid grid-cols-2 gap-1.5">
            <template x-for="(l, n) in pilihLubang ?? []" :key="'lb' + l.j">
                <button type="button" class="rounded-xl bg-white/10 hover:bg-white/25 px-2 py-2 text-xs font-extrabold" @click="keLubang(l.j)" x-text="(n + 1) + ' · ' + l.nama"></button>
            </template>
        </div>
        <button type="button" class="mt-2 w-full rounded-xl bg-[#B32D33] px-3 py-2 text-sm font-extrabold" @click="keluarLubang()">⬆️ Keluar di sini</button>
    </div>

    <div x-show="menuSabotase" x-transition class="absolute right-3 bottom-28 z-20 rounded-2xl bg-[#2A0508]/95 border-2 border-white/20 p-2 space-y-2 text-white">
        <button type="button" class="block w-full text-left rounded-xl bg-white/10 hover:bg-white/20 px-3 py-2 text-sm font-extrabold" @click="sabot('gelap')"><span class="hidden lg:inline">1 ·</span> 🕯️ Padamkan lentera <span class="block text-[11px] font-semibold text-white/70">pandangan awak menyempit</span></button>
        <button type="button" class="block w-full text-left rounded-xl bg-white/10 hover:bg-white/20 px-3 py-2 text-sm font-extrabold" @click="sabot('bocor')"><span class="hidden lg:inline">2 ·</span> 🌊 Bocorkan air <span class="block text-[11px] font-semibold text-white/70">45 detik nggak ditambal → penyusup menang</span></button>
    </div>

    {{-- Gong rapat darurat: tanya di dalam game (mouse tetap terkunci) --}}
    <div x-show="gong && fase === 'jalan'" x-transition class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 z-30 w-[min(20rem,88%)] rounded-3xl bg-[#F6EBD3] border-4 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] p-4 text-center text-charcoal-900">
        <div class="text-5xl !leading-normal">🔔</div>
        <div class="font-display font-extrabold text-lg">Pukul gong rapat darurat?</div>
        <p class="text-xs font-bold text-stone-600">Cuma bisa sekali selama permainan.</p>
        <div class="mt-3 grid grid-cols-2 gap-2">
            <button type="button" class="rounded-xl bg-white px-3 py-2.5 text-sm font-extrabold border-2 border-charcoal-900" @click="gong = false">Batal</button>
            <button type="button" class="rounded-xl bg-[#E5484D] px-3 py-2.5 text-sm font-extrabold text-white border-2 border-charcoal-900" @click="pukulGong()">Pukul!</button>
        </div>
        <p class="mt-2 hidden lg:block text-xs font-bold text-stone-600">⌨️ <b>Spasi</b> = pukul · jalan lagi = batal</p>
    </div>

    {{-- ===== MINI GAME ===== --}}
    <div x-show="mini" x-transition.opacity class="absolute inset-0 z-30 grid place-items-center bg-black/65 p-3" @click.self="tutupMini()">
        <div class="relative w-full max-w-md rounded-3xl bg-[#F6EBD3] border-4 border-charcoal-900 shadow-[8px_8px_0_#1E1E1E] p-4 mini-kapal">
            <button type="button" class="absolute -top-3 -right-3 w-10 h-10 rounded-full bg-[#E5484D] text-white font-extrabold border-2 border-charcoal-900" @click="tutupMini()">✕</button>
            <div class="font-display font-extrabold text-lg text-center" x-text="mini?.judul"></div>
            <p class="text-xs font-bold text-stone-600 text-center mb-3" x-text="mini?.petunjuk"></p>
            <div x-ref="arenaMini" class="relative"></div>
            <p class="mt-3 text-center text-xs font-bold text-stone-600 hidden lg:block" x-show="mini?.spasi">⌨️ Bisa juga pakai <b>Spasi</b></p>
            <div x-show="mini?.beres" class="absolute inset-0 grid place-items-center rounded-3xl bg-[#30A46C]/90 text-white font-display font-extrabold text-3xl beres-kapal">✔ Beres!</div>
        </div>
    </div>
</div>
