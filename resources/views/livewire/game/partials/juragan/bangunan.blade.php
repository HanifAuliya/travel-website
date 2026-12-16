{{-- Bangunan di kota Juragan Nusantara. $level 0–4 (Kavling, Rumah, Vila, Gedung, Ikon Kota), $warna = warna pemilik. --}}
@php $w = $warna ?? '#FF6B4A'; @endphp
<svg viewBox="0 0 40 46" class="w-full h-full overflow-visible" aria-hidden="true">
    {{-- bayangan tanah --}}
    <ellipse cx="20" cy="43.5" rx="{{ [9, 13, 16, 12, 15][$level] }}" ry="2.2" fill="#1E1E1E" opacity=".22"/>
    @switch($level)
        @case(0)
            {{-- Kavling: gundukan tanah + bendera pemilik berkibar --}}
            <path d="M8 43 Q20 36 32 43 Z" fill="#C98B4E" stroke="#1E1E1E" stroke-width="1.2" stroke-linejoin="round"/>
            <path d="M12 41 l2 -1 M24 40 l2 1" stroke="#8B5A2B" stroke-width="1" stroke-linecap="round"/>
            <line x1="19" y1="40" x2="19" y2="16" stroke="#1E1E1E" stroke-width="1.6" stroke-linecap="round"/>
            <path class="bendera-jr" d="M19.5 16.5 C24 14.5 27 19 32 17 L32 26 C27 28 24 23.5 19.5 25.5 Z" fill="{{ $w }}" stroke="#1E1E1E" stroke-width="1.1" stroke-linejoin="round"/>
            <circle cx="19" cy="15.5" r="1.3" fill="#F4B942" stroke="#1E1E1E" stroke-width=".8"/>
            @break
        @case(1)
            {{-- Rumah: atap warna pemilik, cerobong berasap --}}
            <rect x="26" y="15" width="3.6" height="8" fill="#B9B2A6" stroke="#1E1E1E" stroke-width="1.1"/>
            <g class="asap-jr"><circle cx="28" cy="11" r="1.8" fill="#FFFEFA" opacity=".9"/><circle cx="30" cy="7.5" r="1.3" fill="#FFFEFA" opacity=".7"/></g>
            <rect x="10" y="26" width="20" height="17" rx="1" fill="#FFF6E3" stroke="#1E1E1E" stroke-width="1.2"/>
            <path d="M7 27.5 L20 15.5 L33 27.5 Z" fill="{{ $w }}" stroke="#1E1E1E" stroke-width="1.2" stroke-linejoin="round"/>
            <rect x="17" y="33" width="6" height="10" rx="1" fill="#8B5A2B" stroke="#1E1E1E" stroke-width="1"/>
            <rect x="11.8" y="29.5" width="4" height="4" fill="#8FD3F4" stroke="#1E1E1E" stroke-width=".9" class="jendela-jr"/>
            <rect x="24.2" y="29.5" width="4" height="4" fill="#8FD3F4" stroke="#1E1E1E" stroke-width=".9"/>
            @break
        @case(2)
            {{-- Vila: rumah dua lantai + rumah kecil + pohon --}}
            <circle cx="6" cy="33" r="4.5" fill="#4A7C59" stroke="#1E1E1E" stroke-width="1.1" class="pohon-jr"/>
            <rect x="5.3" y="36" width="1.4" height="7" fill="#8B5A2B"/>
            <rect x="11" y="20" width="16" height="23" rx="1" fill="#FFF6E3" stroke="#1E1E1E" stroke-width="1.2"/>
            <path d="M8.5 21.5 L19 11 L29.5 21.5 Z" fill="{{ $w }}" stroke="#1E1E1E" stroke-width="1.2" stroke-linejoin="round"/>
            <rect x="13.5" y="24" width="4" height="4" fill="#8FD3F4" stroke="#1E1E1E" stroke-width=".9" class="jendela-jr"/>
            <rect x="20.5" y="24" width="4" height="4" fill="#8FD3F4" stroke="#1E1E1E" stroke-width=".9"/>
            <rect x="16" y="34" width="6" height="9" rx="1" fill="#8B5A2B" stroke="#1E1E1E" stroke-width="1"/>
            <line x1="11" y1="31" x2="27" y2="31" stroke="#1E1E1E" stroke-width=".8"/>
            <rect x="27" y="31" width="10" height="12" rx="1" fill="#FFF6E3" stroke="#1E1E1E" stroke-width="1.1"/>
            <path d="M25.5 32 L32 26.5 L38.5 32 Z" fill="{{ $w }}" stroke="#1E1E1E" stroke-width="1.1" stroke-linejoin="round" opacity=".85"/>
            <rect x="30" y="35" width="4" height="4" fill="#8FD3F4" stroke="#1E1E1E" stroke-width=".8"/>
            @break
        @case(3)
            {{-- Gedung: menara kaca, jendela kelap-kelip, antena berkedip --}}
            <line x1="20" y1="2" x2="20" y2="7" stroke="#1E1E1E" stroke-width="1.2"/>
            <circle cx="20" cy="2" r="1.4" fill="#FF6B4A" class="lampu-jr"/>
            <rect x="11" y="7" width="18" height="36" rx="1.5" fill="#DCE8F5" stroke="#1E1E1E" stroke-width="1.2"/>
            <rect x="11" y="7" width="18" height="4.5" fill="{{ $w }}" stroke="#1E1E1E" stroke-width="1.2"/>
            @for ($b = 0; $b < 5; $b++)
                @for ($k = 0; $k < 3; $k++)
                    <rect x="{{ 13 + $k * 5.3 }}" y="{{ 14 + $b * 5.4 }}" width="3.4" height="3.4" rx=".4" fill="#4A7FB5" class="jendela-jr" style="animation-delay: {{ (($b * 3 + $k) * 0.53) % 3 }}s"/>
                @endfor
            @endfor
            <rect x="17" y="38" width="6" height="5" fill="#1E1E1E"/>
            <rect x="5" y="32" width="6" height="11" fill="#FFF6E3" stroke="#1E1E1E" stroke-width="1"/>
            <rect x="29" y="28" width="6" height="15" fill="#FFF6E3" stroke="#1E1E1E" stroke-width="1"/>
            @break
        @case(4)
            {{-- Ikon Kota: menara emas berkubah, panji pemilik, kilau berputar --}}
            <g class="kilau-jr"><path d="M20 -6 L21.2 -1 L26 0 L21.2 1 L20 6 L18.8 1 L14 0 L18.8 -1 Z" fill="#FFF3C4" transform="translate(0 10)"/></g>
            <rect x="6" y="37" width="28" height="6" rx="1" fill="#F4B942" stroke="#1E1E1E" stroke-width="1.2"/>
            <rect x="10" y="22" width="20" height="15" fill="#FFF6E3" stroke="#1E1E1E" stroke-width="1.2"/>
            @foreach ([12.5, 18, 23.5] as $x)
                <path d="M{{ $x }} 37 V28 a2 2 0 0 1 4 0 V37" fill="#8FD3F4" stroke="#1E1E1E" stroke-width=".9"/>
            @endforeach
            <path d="M13 22 Q20 8 27 22 Z" fill="#F4B942" stroke="#1E1E1E" stroke-width="1.2" stroke-linejoin="round"/>
            <rect x="18.6" y="4" width="2.8" height="9" fill="#F4B942" stroke="#1E1E1E" stroke-width="1"/>
            <circle cx="20" cy="3.5" r="2" fill="#FF6B4A" stroke="#1E1E1E" stroke-width=".9" class="lampu-jr"/>
            <path class="bendera-jr" d="M30 22 V12 M30 12.5 C33 11.5 35 14 38 13 V18 C35 19 33 16.5 30 17.5" fill="{{ $w }}" stroke="#1E1E1E" stroke-width="1" stroke-linejoin="round"/>
            <path class="bendera-jr" d="M10 22 V12 M10 12.5 C7 11.5 5 14 2 13 V18 C5 19 7 16.5 10 17.5" fill="{{ $w }}" stroke="#1E1E1E" stroke-width="1" stroke-linejoin="round"/>
            @break
    @endswitch
</svg>
