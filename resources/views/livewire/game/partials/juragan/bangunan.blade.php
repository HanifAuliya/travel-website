{{--
    Bangunan isometrik di kota Juragan Nusantara.
    $level 0–4 (Kavling, Rumah, Vila, Gedung, Ikon Kota), $warna = warna pemilik, $kotak = indeks petak (buat ikon kota).
    Tiap balok digambar 3 sisi: kiri (terang), kanan (bayangan), atas — biar kelihatan timbul.
--}}
@php
    $w = $warna ?? '#FF6B4A';
    $L = 1.3; // tebal garis
    // Titik isometrik: dari titik dasar depan ($x, $y), lebar sisi $a, tinggi $h
    $balok = function (float $x, float $y, float $a, float $h, string $kiri, string $kanan, string $atas) use ($L): string {
        $p = fn (...$t) => implode(' ', array_map(fn ($v) => round($v, 2), $t));
        $b = $a / 2;
        return '<polygon points="' . $p($x - $a, $y - $b, $x, $y, $x, $y - $h, $x - $a, $y - $b - $h) . '" fill="' . $kiri . '"/>'
            . '<polygon points="' . $p($x, $y, $x + $a, $y - $b, $x + $a, $y - $b - $h, $x, $y - $h) . '" fill="' . $kanan . '"/>'
            . '<polygon points="' . $p($x, $y - $h, $x + $a, $y - $b - $h, $x, $y - $a - $h, $x - $a, $y - $b - $h) . '" fill="' . $atas . '"/>';
    };
    // Atap limas di atas balok
    $atap = function (float $x, float $y, float $a, float $h, float $t, string $warna, string $gelap): string {
        $p = fn (...$v) => implode(' ', array_map(fn ($n) => round($n, 2), $v));
        $b = $a / 2;
        $puncak = [$x, $y - $h - $b - $t];
        return '<polygon points="' . $p($x - $a - 1, $y - $b - $h + .5, $x, $y - $h + 1, ...$puncak) . '" fill="' . $warna . '"/>'
            . '<polygon points="' . $p($x, $y - $h + 1, $x + $a + 1, $y - $b - $h + .5, ...$puncak) . '" fill="' . $warna . '"/>'
            . '<polygon points="' . $p($x, $y - $h + 1, $x + $a + 1, $y - $b - $h + .5, ...$puncak) . '" fill="#1E1E1E" fill-opacity=".28" stroke="none"/>'
            . '<line x1="' . round($x - $a / 2, 2) . '" y1="' . round($y - $h - $b / 2 - $t / 2, 2) . '" x2="' . round($x - .5, 2) . '" y2="' . round($y - $h - $t * .2, 2) . '" stroke="#FFFEFA" stroke-opacity=".45" stroke-width="1"/>';
    };
    // Jendela di sisi kiri / kanan balok (u = posisi sepanjang sisi 0–1, v = tinggi dari dasar)
    $jendela = function (string $sisi, float $x, float $y, float $a, float $u0, float $u1, float $v0, float $v1, string $isi, string $kelas = '') : string {
        $b = $a / 2;
        $titik = $sisi === 'kiri'
            ? fn ($u, $v) => [$x - $a + $u * $a, $y - $b + $u * $b - $v]
            : fn ($u, $v) => [$x + $u * $a, $y - $u * $b - $v];
        $t = array_merge($titik($u0, $v0), $titik($u1, $v0), $titik($u1, $v1), $titik($u0, $v1));
        return '<polygon class="' . $kelas . '" points="' . implode(' ', array_map(fn ($n) => round($n, 2), $t)) . '" fill="' . $isi . '" stroke-width=".7"/>';
    };
    // Tanah: belah ketupat rumput
    $tanah = fn (float $a, string $isi = 'url(#jr-rumput)') => '<polygon points="' . implode(' ', [24 - $a, 46 - $a / 2, 24, 46, 24 + $a, 46 - $a / 2, 24, 46 - $a]) . '" fill="' . $isi . '"/>';
@endphp
<svg viewBox="0 0 48 52" class="w-full h-full overflow-visible" aria-hidden="true">
    <ellipse cx="24" cy="47" rx="{{ [13, 15, 18, 14, 17][$level] }}" ry="3.2" fill="#1E1E1E" opacity=".25"/>
    <g stroke="#1E1E1E" stroke-width="{{ $L }}" stroke-linejoin="round" stroke-linecap="round">
    @switch($level)
        @case(0)
            {{-- Kavling: tanah berpagar + papan & bendera pemilik --}}
            {!! $tanah(15, 'url(#jr-tanah)') !!}
            @foreach ([[12, 40], [17, 42.5], [31, 42.5], [36, 40]] as [$x, $y])
                <line x1="{{ $x }}" y1="{{ $y }}" x2="{{ $x }}" y2="{{ $y - 4 }}" stroke-width="1.1"/>
            @endforeach
            <path d="M12 37.5 L17 40 M31 40 L36 37.5" stroke-width=".9"/>
            <line x1="24" y1="40" x2="24" y2="12" stroke-width="1.8"/>
            <path class="bendera-jr" d="M24.6 12.5 C29 10.5 32 15 37 13 L37 22 C32 24 29 19.5 24.6 21.5 Z" fill="{{ $w }}"/>
            <circle cx="24" cy="11.5" r="1.5" fill="url(#jr-emas)" stroke-width=".9"/>
            <rect x="14" y="27" width="8" height="5.5" rx=".8" fill="#FFFEFA" stroke-width=".9" transform="skewY(26) translate(0 -8)"/>
            <path d="M18 33 V39" stroke-width="1"/>
            @break
        @case(1)
            {{-- Rumah: balok krem, atap limas warna pemilik, cerobong berasap --}}
            {!! $tanah(16) !!}
            {!! $balok(24, 44, 11, 10, '#FFF6E3', '#E8D9BC', '#FFFEFA') !!}
            {!! $jendela('kiri', 24, 44, 11, .2, .5, 3.5, 7, '#8FD3F4', 'jendela-jr') !!}
            {!! $jendela('kanan', 24, 44, 11, .2, .45, 0, 6.5, '#8B5A2B') !!}
            {!! $jendela('kanan', 24, 44, 11, .6, .85, 3.5, 7, '#8FD3F4') !!}
            {!! $balok(29.5, 25.5, 1.8, 7, '#B9B2A6', '#8F887D', '#D9D2C6') !!}
            {!! $atap(24, 44, 11, 10, 7, $w, 'url(#jr-atap-gelap)') !!}
            <g class="asap-jr" stroke="none"><circle cx="30" cy="12" r="2.2" fill="#FFFEFA" opacity=".9"/><circle cx="32.5" cy="7.5" r="1.6" fill="#FFFEFA" opacity=".7"/></g>
            <circle cx="11" cy="39" r="3.4" fill="url(#jr-pohon)" class="pohon-jr"/>
            @break
        @case(2)
            {{-- Vila: dua lantai + kolam + pohon --}}
            {!! $tanah(19) !!}
            <polygon points="30,42 36,39 40,41 34,44" fill="url(#jr-laut)" stroke-width=".9"/>
            {!! $balok(21, 43, 12, 17, '#FFF6E3', '#E8D9BC', '#FFFEFA') !!}
            <polygon points="9,37 21,43 21,42 9,36" fill="{{ $w }}" stroke-width=".7"/>
            @foreach ([[.15, .45], [.55, .85]] as [$u0, $u1])
                {!! $jendela('kiri', 21, 43, 12, $u0, $u1, 3, 7.5, '#8FD3F4', 'jendela-jr') !!}
                {!! $jendela('kiri', 21, 43, 12, $u0, $u1, 10, 14.5, '#8FD3F4') !!}
            @endforeach
            {!! $jendela('kanan', 21, 43, 12, .15, .4, 0, 7, '#8B5A2B') !!}
            {!! $jendela('kanan', 21, 43, 12, .55, .85, 10, 14.5, '#8FD3F4', 'jendela-jr') !!}
            {!! $atap(21, 43, 12, 17, 8, $w, 'url(#jr-atap-gelap)') !!}
            <circle cx="38" cy="30" r="4.2" fill="url(#jr-pohon)" class="pohon-jr"/>
            <line x1="38" y1="34" x2="38" y2="38" stroke-width="1.4"/>
            @break
        @case(3)
            {{-- Gedung: menara kaca + gedung pendamping, jendela kelap-kelip, antena --}}
            {!! $tanah(18, 'url(#jr-aspal)') !!}
            {!! $balok(33, 44, 7, 12, '#FFF6E3', '#E8D9BC', '#FFFEFA') !!}
            {!! $balok(22, 45, 9, 32, 'url(#jr-kaca)', 'url(#jr-kaca-gelap)', '#DCE8F5') !!}
            @for ($b = 0; $b < 6; $b++)
                @foreach ([[.12, .42], [.58, .88]] as $k => [$u0, $u1])
                    {!! $jendela('kiri', 22, 45, 9, $u0, $u1, 3 + $b * 4.6, 6 + $b * 4.6, '#F4D06F', $b % 2 === $k ? 'jendela-jr' : '') !!}
                    {!! $jendela('kanan', 22, 45, 9, $u0, $u1, 3 + $b * 4.6, 6 + $b * 4.6, $b % 3 === $k ? '#F4D06F' : '#2F5F8F') !!}
                @endforeach
            @endfor
            <polygon points="13,8.5 22,13 22,10 13,5.5" fill="{{ $w }}" stroke-width=".9"/>
            <polygon points="22,13 31,8.5 31,5.5 22,10" fill="{{ $w }}" stroke-width=".9" opacity=".8"/>
            <line x1="22" y1="4.5" x2="22" y2="-3" stroke-width="1.2"/>
            <circle cx="22" cy="-3.5" r="1.6" fill="#FF6B4A" class="lampu-jr"/>
            @break
        @case(4)
            {{-- Ikon Kota: landmark kota di atas alas emas, sinar berputar --}}
            <g class="sinar-jr" stroke="none" opacity=".45">
                @for ($s = 0; $s < 8; $s++)
                    <path d="M24 22 L{{ 24 + 30 * cos(deg2rad($s * 45)) }} {{ 22 + 30 * sin(deg2rad($s * 45)) }} L{{ 24 + 30 * cos(deg2rad($s * 45 + 14)) }} {{ 22 + 30 * sin(deg2rad($s * 45 + 14)) }} Z" fill="#FFE9A8"/>
                @endfor
            </g>
            {!! $balok(24, 47, 16, 5, 'url(#jr-emas)', '#B7791F', '#F4D06F') !!}
            <polygon points="12,36 24,42 36,36 24,30" fill="{{ $w }}" stroke-width=".9" opacity=".9"/>
            <svg x="1" y="-10" width="46" height="48" viewBox="0 0 48 48" overflow="visible">
                @include('livewire.game.partials.juragan.ikon', ['i' => $kotak ?? 27])
            </svg>
            <g class="kilau-jr" stroke="none"><path d="M40 4 l1.2 3.6 3.6 1.2 -3.6 1.2 -1.2 3.6 -1.2 -3.6 -3.6 -1.2 3.6 -1.2 Z" fill="#FFFEFA"/></g>
            <g class="kilau-jr" stroke="none" style="animation-delay: -1.2s"><path d="M8 14 l1 3 3 1 -3 1 -1 3 -1 -3 -3 -1 3 -1 Z" fill="#FFF3C4"/></g>
            @break
    @endswitch
    </g>
</svg>
