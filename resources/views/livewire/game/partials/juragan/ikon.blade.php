{{--
    Ilustrasi landmark tiap petak Juragan Nusantara ($i = indeks petak 0–27). Gambar sendiri, gaya stiker:
    garis tepi charcoal, warna hangat, sedikit bayangan. Gradien (#jr-…) ada di <defs> papan.
--}}
<svg viewBox="0 0 48 48" class="w-full h-full overflow-visible" aria-hidden="true">
    <g stroke="#1E1E1E" stroke-width="1.3" stroke-linejoin="round" stroke-linecap="round">
    @switch($i)
        @case(0) {{-- MULAI: gapura kotak-kotak + panah --}}
            <path d="M8 42 V18 Q24 4 40 18 V42 H34 V22 Q24 12 14 22 V42 Z" fill="url(#jr-merah)"/>
            <path d="M14 22 Q24 12 34 22" fill="none" stroke="#FFFEFA" stroke-width="1.4" stroke-dasharray="2 2"/>
            <rect x="15" y="6" width="18" height="7" rx="1.5" fill="#FFFEFA"/>
            <path d="M15 6 h3 v3.5 h-3z M21 6 h3 v3.5 h-3z M27 6 h3 v3.5 h-3z M18 9.5 h3 v3.5 h-3z M24 9.5 h3 v3.5 h-3z M30 9.5 h3 v3.5 h-3z" fill="#1E1E1E" stroke="none"/>
            <path d="M30 34 H18 M22 30 L18 34 L22 38" fill="none" stroke="#FFFEFA" stroke-width="2.4"/>
            @break
        @case(1) {{-- Medan: Istana Maimun --}}
            <rect x="5" y="27" width="38" height="14" fill="#F4D06F"/>
            <rect x="18" y="20" width="12" height="21" fill="url(#jr-emas)"/>
            <path d="M18 20 Q24 6 30 20 Z" fill="#2F5A3B"/><line x1="24" y1="9" x2="24" y2="5"/>
            <path d="M6 27 Q10.5 18 15 27 Z M33 27 Q37.5 18 42 27 Z" fill="#2F5A3B"/>
            <path d="M21.5 41 V33 a2.5 2.5 0 0 1 5 0 V41" fill="#1E1E1E"/>
            <path d="M8 38 V33 a1.5 1.5 0 0 1 3 0 V38 Z M37 38 V33 a1.5 1.5 0 0 1 3 0 V38 Z" fill="#4A7FB5"/>
            <line x1="5" y1="30" x2="43" y2="30" stroke-width=".8"/>
            @break
        @case(2) {{-- Padang: Rumah Gadang --}}
            <path d="M11 41 V44 M37 41 V44 M24 41 V44" stroke-width="1.6"/>
            <rect x="10" y="26" width="28" height="15" fill="#B5452F"/>
            <path d="M12 29 h24 M12 37 h24" stroke="#F4B942" stroke-width="1.2"/>
            <path d="M14 31.5 l2 2 l2 -2 l2 2 l2 -2 l2 2 l2 -2 l2 2 l2 -2 l2 2 l2 -2 l2 2" fill="none" stroke="#F4B942" stroke-width=".9"/>
            <path d="M3 9 C8 22 13 22 16.5 15 C19 23 29 23 31.5 15 C35 22 40 22 45 9 L39 27 L9 27 Z" fill="#3B2A20"/>
            <path d="M8 17 C12 22 14 20 16.5 15 M31.5 15 C34 20 36 22 40 17" fill="none" stroke="#6B4A33" stroke-width=".9"/>
            <rect x="21" y="32" width="6" height="9" fill="#F4B942"/>
            @break
        @case(3) @case(10) @case(17) {{-- Kejutan: kado 3D --}}
            <path d="M24 22 L40 14 L40 34 L24 42 Z" fill="#C2185B"/>
            <path d="M24 22 L8 14 L8 34 L24 42 Z" fill="url(#jr-pink)"/>
            <path d="M8 14 L24 6 L40 14 L24 22 Z" fill="#F48FB1"/>
            <path d="M16 10 L32 18 V38 M32 10 L16 18 V38" fill="none" stroke="#F4B942" stroke-width="2.6"/>
            <path d="M24 6 C18 -1 13 4 20 7 M24 6 C30 -1 35 4 28 7" fill="#F4B942"/>
            <text x="15" y="33" font-size="10" font-weight="800" fill="#FFFEFA" stroke="none" font-family="Bricolage Grotesque, sans-serif" transform="skewY(26) translate(0 -7)">?</text>
            @break
        @case(4) {{-- Palembang: Jembatan Ampera --}}
            <rect x="1" y="36" width="46" height="9" rx="2" fill="url(#jr-laut)"/>
            <path d="M5 41 q3 -2 6 0 M30 42 q3 -2 6 0" fill="none" stroke="#FFFEFA" stroke-width=".9"/>
            <rect x="11" y="8" width="6" height="28" fill="url(#jr-merah)"/><rect x="31" y="8" width="6" height="28" fill="url(#jr-merah)"/>
            <rect x="11" y="8" width="26" height="4" fill="#D9483B"/>
            <rect x="2" y="29" width="44" height="4" fill="#D9483B"/>
            <path d="M14 12 L3 29 M14 12 L24 29 M34 12 L24 29 M34 12 L45 29" fill="none" stroke-width=".9"/>
            <rect x="13" y="15" width="2" height="3" fill="#FFFEFA" stroke="none"/><rect x="33" y="15" width="2" height="3" fill="#FFFEFA" stroke="none"/>
            @break
        @case(5) {{-- Lampung: mahkota Siger --}}
            <path d="M6 38 L8.5 24 L12.5 32 L15.5 17 L19.5 30 L24 10 L28.5 30 L32.5 17 L35.5 32 L39.5 24 L42 38 Q24 30 6 38 Z" fill="url(#jr-emas)"/>
            <path d="M6 38 Q24 30 42 38 L41 42 Q24 35 7 42 Z" fill="#B7791F"/>
            @foreach ([[8.5, 24], [15.5, 17], [24, 10], [32.5, 17], [39.5, 24]] as [$x, $y])
                <circle cx="{{ $x }}" cy="{{ $y - 1.6 }}" r="1.6" fill="#FF6B4A"/>
            @endforeach
            <circle cx="24" cy="33" r="2.2" fill="#D9483B"/>
            @break
        @case(6) {{-- Pekanbaru: masjid kubah hijau --}}
            <rect x="5" y="14" width="4" height="27" fill="#FFFEFA"/><rect x="39" y="14" width="4" height="27" fill="#FFFEFA"/>
            <path d="M5 14 Q7 8 9 14 Z M39 14 Q41 8 43 14 Z" fill="#2BB5B0"/>
            <rect x="11" y="27" width="26" height="14" fill="#FFFEFA"/>
            <path d="M13 27 Q24 4 35 27 Z" fill="url(#jr-toska)"/>
            <path d="M24 9 V5" /><path d="M25.5 3.5 a2 2 0 1 1 -1.5 -1.5 a1.6 1.6 0 1 0 1.5 1.5 Z" fill="#F4B942" stroke-width=".8"/>
            <path d="M15 41 V34 a2 2 0 0 1 4 0 V41 M22 41 V33 a2 2 0 0 1 4 0 V41 M29 41 V34 a2 2 0 0 1 4 0 V41" fill="#2F5A3B"/>
            @break
        @case(7) {{-- Macet: mobil antre + kerucut --}}
            <rect x="2" y="38" width="44" height="6" rx="1" fill="#6B6B6B"/>
            <path d="M8 40 h6 M20 40 h6 M32 40 h6" stroke="#FFFEFA" stroke-width="1"/>
            <path d="M3 34 V28 Q4 24 8 24 L11 19 H20 L23 24 Q26 24 26 28 V34 Z" fill="#4A7FB5"/>
            <path d="M12 20.5 H19 L21 24 H11 Z" fill="#BFE3F7" stroke-width=".9"/>
            <circle cx="8" cy="34" r="3" fill="#1E1E1E"/><circle cx="21" cy="34" r="3" fill="#1E1E1E"/>
            <path d="M24 30 V25 Q25 21 28 21 L30 17 H37 L39 21 Q42 21 43 25 V30 Z" fill="#FF6B4A"/>
            <circle cx="28" cy="31" r="2.6" fill="#1E1E1E"/><circle cx="39" cy="31" r="2.6" fill="#1E1E1E"/>
            <path d="M40 38 L43 26 L46 38 Z" fill="#FF6B4A"/><path d="M41.2 33 h3.6" stroke="#FFFEFA" stroke-width="1.4"/>
            <text x="27" y="12" font-size="8" fill="#D9483B" stroke="none" font-weight="800">!!</text>
            @break
        @case(8) {{-- Pontianak: Tugu Khatulistiwa --}}
            <rect x="8" y="38" width="32" height="5" fill="#B9B2A6"/>
            <rect x="13" y="16" width="3.5" height="22" fill="url(#jr-kayu)"/><rect x="31.5" y="16" width="3.5" height="22" fill="url(#jr-kayu)"/>
            <rect x="19" y="20" width="3" height="18" fill="url(#jr-kayu)"/><rect x="26" y="20" width="3" height="18" fill="url(#jr-kayu)"/>
            <circle cx="24" cy="12" r="8" fill="none" stroke-width="2.6" stroke="#4A7FB5"/>
            <circle cx="24" cy="12" r="8" fill="none" stroke-width="1"/>
            <path d="M12 12 H38 L35 10 M38 12 L35 14" fill="none" stroke-width="1.6"/>
            <path d="M24 4 V20" stroke-width="1"/>
            @break
        @case(9) {{-- Banjarmasin: pasar terapung --}}
            <rect x="1" y="33" width="46" height="12" rx="2" fill="url(#jr-laut)"/>
            <path d="M4 36 Q24 46 44 36 L40 41 Q24 47 8 41 Z" fill="url(#jr-kayu)"/>
            <path d="M19 37 V27 a5 5 0 0 1 10 0 V37" fill="#FF6B4A"/>
            <path d="M14 23 L24 16 L34 23 Z" fill="#F4D06F"/>
            <circle cx="24" cy="25" r="3" fill="#E8B88A"/>
            <circle cx="9" cy="37" r="2.4" fill="#F4B942"/><circle cx="13" cy="38" r="2.4" fill="#4A7C59"/>
            <circle cx="35" cy="38" r="2.4" fill="#D9483B"/><circle cx="39" cy="37" r="2.4" fill="#F4B942"/>
            <line x1="40" y1="30" x2="46" y2="44" stroke-width="1.5"/>
            @break
        @case(11) {{-- Balikpapan: tangki & menara api --}}
            <rect x="2" y="40" width="44" height="4" fill="#B9B2A6"/>
            <path d="M4 40 V28 a8 3 0 0 1 16 0 V40 Z" fill="url(#jr-perak)"/><ellipse cx="12" cy="28" rx="8" ry="3" fill="#E6E6E6"/>
            <path d="M22 40 V32 a6 2.4 0 0 1 12 0 V40 Z" fill="url(#jr-perak)"/><ellipse cx="28" cy="32" rx="6" ry="2.4" fill="#E6E6E6"/>
            <rect x="38" y="12" width="4" height="28" fill="url(#jr-merah)"/>
            <path d="M38 18 h4 M38 26 h4 M38 34 h4" stroke="#FFFEFA" stroke-width="1.2"/>
            <path class="api-jr" d="M40 12 C35 8 39 4 40 0 C41 4 45 7 40 12 Z" fill="#F4B942" stroke="#D9483B"/>
            @break
        @case(12) {{-- Makassar: kapal pinisi --}}
            <rect x="1" y="36" width="46" height="9" rx="2" fill="url(#jr-laut)"/>
            <path d="M3 33 H45 L40 40 H9 Z" fill="url(#jr-kayu)"/>
            <line x1="17" y1="33" x2="17" y2="6"/><line x1="31" y1="33" x2="31" y2="8"/>
            <path d="M17 8 L6 30 H17 Z M17 8 L27 30 H17 Z" fill="#FFF6E3"/>
            <path d="M31 10 L22 30 H31 Z M31 10 L41 30 H31 Z" fill="#FFFEFA"/>
            <path d="M17 6 l5 1.5 -5 1.5" fill="#D9483B"/>
            @break
        @case(13) {{-- Manado: taman laut Bunaken --}}
            <rect x="1" y="4" width="46" height="40" rx="4" fill="url(#jr-laut)"/>
            <path d="M6 44 C6 36 2 32 5 28 M6 36 C9 33 11 34 12 30 M14 44 C13 36 17 33 15 27" fill="none" stroke="#FF8A80" stroke-width="2.6"/>
            <path d="M34 44 C34 38 40 37 38 30 M38 36 C42 35 44 33 43 29" fill="none" stroke="#F4B942" stroke-width="2.6"/>
            <g class="ikan-jr"><ellipse cx="25" cy="20" rx="8" ry="5" fill="#FF6B4A"/><path d="M17 20 L11 15 L11 25 Z" fill="#FF6B4A"/>
            <path d="M22 15.5 V24.5 M27 15.3 V24.7" stroke="#FFFEFA" stroke-width="1.8"/><circle cx="30" cy="19" r="1" fill="#1E1E1E" stroke="none"/></g>
            <circle cx="36" cy="10" r="1.6" fill="#FFFEFA" stroke-width=".8"/><circle cx="39" cy="6" r="1" fill="#FFFEFA" stroke-width=".7"/>
            @break
        @case(14) {{-- Pesta Rakyat: tumpeng + bendera segitiga --}}
            <path d="M2 8 Q24 18 46 8" fill="none" stroke-width="1"/>
            @foreach ([[6, '#FF6B4A'], [13, '#F4B942'], [20, '#4A7C59'], [27, '#4A7FB5'], [34, '#FF6B4A'], [41, '#F4B942']] as [$x, $c])
                <path d="M{{ $x - 2.5 }} {{ 9 + (1 - abs($x - 24) / 22) * 4 }} h5 l-2.5 5 Z" fill="{{ $c }}" stroke-width=".8"/>
            @endforeach
            <ellipse cx="24" cy="41" rx="17" ry="4" fill="url(#jr-kayu)"/>
            <path d="M14 40 L24 17 L34 40 Z" fill="url(#jr-emas)"/>
            <path d="M18 31 h12 M16.5 35 h15" stroke="#B7791F" stroke-width=".8"/>
            <circle cx="11" cy="38" r="2.4" fill="#4A7C59"/><circle cx="37" cy="38" r="2.4" fill="#D9483B"/><circle cx="24" cy="16" r="1.6" fill="#D9483B"/>
            @break
        @case(15) {{-- Lombok: pulau Gili + kelapa --}}
            <circle cx="38" cy="10" r="5" fill="#F4B942"/>
            <rect x="1" y="34" width="46" height="11" rx="2" fill="url(#jr-laut)"/>
            <ellipse cx="22" cy="36" rx="16" ry="4.5" fill="#F4D06F"/>
            <path d="M22 35 C21 26 24 19 28 14" fill="none" stroke="#8B5A2B" stroke-width="2.6"/>
            <path d="M28 14 C22 9 15 11 13 15 C18 12 23 13 28 14 C27 7 33 5 37 7 C33 8 30 11 28 14 C35 11 40 14 41 19 C36 15 32 14 28 14 Z" fill="#4A7C59"/>
            <circle cx="27" cy="16" r="1.4" fill="#8B5A2B"/>
            @break
        @case(16) {{-- Labuan Bajo: komodo --}}
            <path d="M2 42 Q24 34 46 42 V45 H2 Z" fill="#B9B2A6"/>
            <path d="M6 33 C10 28 18 27 26 29 C31 30 35 28 38 26 C42 25 45 27 44 29 C42 31 38 31 35 32 C30 35 22 36 14 35 C10 37 6 38 3 37 C5 36 5 34 6 33 Z" fill="url(#jr-komodo)"/>
            <path d="M12 35 l-2 5 M20 35.5 l1 5 M28 34 l-1 5 M34 32.5 l2 4.5" stroke-width="2"/>
            <circle cx="40" cy="27" r=".9" fill="#1E1E1E" stroke="none"/>
            <path d="M44.5 29 l2.5 .5 l-1 -1.3 M47 29.5 l-1 1" fill="none" stroke="#D9483B" stroke-width=".9" class="lidah-jr"/>
            <path d="M14 31 q3 -1.5 6 0 q3 -1.5 6 0" fill="none" stroke="#3B4A2A" stroke-width=".7"/>
            @break
        @case(18) {{-- Bali: candi bentar --}}
            <rect x="4" y="38" width="40" height="5" fill="#B9B2A6"/>
            <rect x="18" y="35" width="12" height="3" fill="#B9B2A6"/>
            <path d="M5 38 V30 H7 V24 H9 V18 H11 V12 H13 V6 H17 L19 38 Z" fill="url(#jr-bata)"/>
            <path d="M43 38 V30 H41 V24 H39 V18 H37 V12 H35 V6 H31 L29 38 Z" fill="url(#jr-bata)"/>
            <path d="M7 30 H18.5 M9 24 H18 M11 18 H17.8 M41 30 H29.5 M39 24 H30 M37 18 H30.2" stroke-width=".8"/>
            <circle cx="24" cy="26" r="3" fill="#FFFEFA" stroke-width=".9"/><circle cx="24" cy="26" r="1.1" fill="#F4B942" stroke="none"/>
            @break
        @case(19) {{-- Surabaya: Suramadu --}}
            <rect x="1" y="36" width="46" height="9" rx="2" fill="url(#jr-laut)"/>
            <rect x="1" y="30" width="46" height="3" fill="#F4B942"/>
            <path d="M14 33 L17 8 L20 33 M28 33 L31 8 L34 33" fill="url(#jr-perak)"/>
            <path d="M15.5 20 h3 M29.5 20 h3" stroke-width="1"/>
            @foreach ([2, 6, 10, 24, 28, 38, 42, 46] as $x)
                <line x1="{{ $x < 17 || ($x > 20 && $x < 28) ? 17 : 31 }}" y1="10" x2="{{ $x }}" y2="30" stroke-width=".55"/>
            @endforeach
            @break
        @case(20) {{-- Semarang: Lawang Sewu --}}
            <rect x="3" y="24" width="42" height="17" fill="#FFF6E3"/>
            <path d="M3 24 L6 20 H42 L45 24 Z" fill="#B5452F"/>
            <rect x="17" y="12" width="5" height="29" fill="#FFF6E3"/><rect x="26" y="12" width="5" height="29" fill="#FFF6E3"/>
            <path d="M16.5 12 Q19.5 5 22.5 12 Z M25.5 12 Q28.5 5 31.5 12 Z" fill="#4A7C59"/>
            @foreach ([5, 9, 13, 34, 38, 42] as $x)
                <path d="M{{ $x }} 40 V30 a1.5 1.5 0 0 1 3 0 V40" fill="#4A7FB5" stroke-width=".8" transform="translate(-1.5 0)"/>
            @endforeach
            <path d="M22 41 V33 a2 2 0 0 1 4 0 V41" fill="#1E1E1E"/>
            @break
        @case(21) {{-- Bandara: menara kontrol + pesawat --}}
            <rect x="8" y="22" width="5" height="20" fill="#FFFEFA"/>
            <path d="M5 22 L7 14 H14 L16 22 Z" fill="url(#jr-kaca)"/>
            <rect x="6" y="11" width="9" height="3" fill="#D9483B"/>
            <rect x="2" y="41" width="44" height="3" fill="#6B6B6B"/>
            <g class="pesawat-ikon-jr"><path d="M18 26 L44 18 Q47 17.5 46 20 L22 30 Z" fill="#FFFEFA"/>
            <path d="M30 22 L24 13 L28 13 L36 20 Z M30 25 L28 33 L32 32 L35 24 Z" fill="#4A7FB5"/>
            <path d="M20 27 L17 21 L20 21 L23 26 Z" fill="#FF6B4A"/></g>
            @break
        @case(22) {{-- Yogyakarta: Tugu --}}
            <rect x="12" y="38" width="24" height="5" fill="#B9B2A6"/>
            <rect x="16" y="33" width="16" height="5" fill="#FFF6E3"/>
            <path d="M19 33 L21 14 H27 L29 33 Z" fill="#FFFEFA"/>
            <path d="M19.8 26 h8.4 M20.6 20 h6.8" stroke-width=".8"/>
            <path d="M21 14 Q24 2 27 14 Z" fill="url(#jr-emas)"/>
            <path d="M22 12 Q24 10.5 26 11.5 M22.6 9 Q24 7.5 25.4 8.5" fill="none" stroke-width=".7"/>
            @break
        @case(23) {{-- Bandung: Gedung Sate --}}
            <rect x="3" y="26" width="42" height="15" fill="#FFFEFA"/>
            <path d="M3 26 L7 21 H41 L45 26 Z" fill="#B5452F"/>
            <rect x="18" y="16" width="12" height="25" fill="#FFFEFA"/>
            <path d="M17 16 L24 9 L31 16 Z" fill="#B5452F"/>
            <line x1="24" y1="9" x2="24" y2="1"/>
            @foreach ([2.2, 3.7, 5.2, 6.7] as $y)<circle cx="24" cy="{{ $y }}" r=".9" fill="#F4B942" stroke-width=".6"/>@endforeach
            @foreach ([6, 10, 14, 32, 36, 40] as $x)<rect x="{{ $x }}" y="30" width="2.4" height="6" fill="#4A7FB5" stroke-width=".8"/>@endforeach
            <path d="M22 41 V34 a2 2 0 0 1 4 0 V41" fill="#1E1E1E"/>
            @break
        @case(24) {{-- Bogor: istana putih + rusa --}}
            <path d="M2 42 Q24 37 46 42 V45 H2 Z" fill="#4A7C59"/>
            <rect x="9" y="22" width="30" height="18" fill="#FFFEFA"/>
            <path d="M7 22 L24 12 L41 22 Z" fill="#FFFEFA"/>
            @foreach ([13, 18, 23, 28, 33] as $x)<rect x="{{ $x }}" y="24" width="2" height="16" fill="#E6E6E6" stroke-width=".8"/>@endforeach
            <circle cx="24" cy="18" r="1.8" fill="#F4B942" stroke-width=".7"/>
            <path d="M40 41 L41 35 Q39 33 41 31 L44 31 L45 28 M44 31 L46 29 M41 35 L44 35 L45 41" fill="none" stroke="#8B5A2B" stroke-width="1.6"/>
            @break
        @case(25) {{-- Pajak: kantong uang --}}
            <path d="M15 16 Q24 22 33 16 L36 11 Q30 13 27 9 Q24 12 21 9 Q18 13 12 11 Z" fill="#C98B4E"/>
            <path d="M15 17 Q4 28 9 38 Q14 44 24 44 Q34 44 39 38 Q44 28 33 17 Z" fill="url(#jr-kantong)"/>
            <path d="M14 17 H34" stroke-width="2"/>
            <text x="15.5" y="36" font-size="11" font-weight="800" fill="#2F5A3B" stroke="none" font-family="Bricolage Grotesque, sans-serif">Rp</text>
            <circle cx="40" cy="38" r="5" fill="url(#jr-emas)"/><circle cx="43" cy="30" r="3.6" fill="url(#jr-emas)"/>
            @break
        @case(26) {{-- Raja Ampat: pulau karst --}}
            <rect x="1" y="4" width="46" height="40" rx="4" fill="url(#jr-toska-laut)"/>
            <path d="M5 38 Q4 28 9 24 Q14 20 18 25 Q21 30 18 38 Z" fill="url(#jr-hutan)"/>
            <path d="M20 39 Q18 22 26 16 Q34 12 37 22 Q39 30 35 39 Z" fill="url(#jr-hutan)"/>
            <path d="M37 38 Q37 31 41 30 Q45 30 45 38 Z" fill="url(#jr-hutan)"/>
            <path d="M3 41 q3 -2 6 0 q3 -2 6 0 M24 42 q3 -2 6 0 q3 -2 6 0" fill="none" stroke="#FFFEFA" stroke-width=".9"/>
            @break
        @case(27) {{-- Jakarta: Monas --}}
            <path d="M6 42 L10 32 H38 L42 42 Z" fill="#FFFEFA"/>
            <path d="M10 32 L14 29 H34 L38 32" fill="#E6E6E6"/>
            <path d="M21 29 L22.5 9 H25.5 L27 29 Z" fill="#FFFEFA"/>
            <path d="M22.5 13 h3 M22 20 h4" stroke-width=".7"/>
            <path d="M20.5 9 H27.5 L26 6.5 H22 Z" fill="url(#jr-emas)"/>
            <path class="api-jr" d="M24 6.5 C20 3 23 1 24 -2 C25 1 28 3 24 6.5 Z" fill="url(#jr-emas)"/>
            @break
    @endswitch
    </g>
</svg>
