{{-- Peta selain kapal pinisi, dilihat dari atas: digambar dari datanya (KapalPeta) --}}
@php
    $HIAS = ['benteng' => ['🛡️', '🪵', '📦', '🛢️'], 'dermaga' => ['🌴', '🐚', '🛶', '📦'], 'gua' => ['💎', '🍄', '🪨', '🦇']][$kunciPeta];
    $sibuk = [...collect($D['tugas'])->map(fn ($t) => [$t[2], $t[3]])->values(), ...collect($D['perbaiki'])->map(fn ($t) => [$t[2], $t[3]])->values(), ...array_map(fn ($l) => [$l[0], $l[1]], $D['lubang']), $D['meja']];
@endphp
<svg viewBox="0 0 {{ $D['lebar'] }} {{ $D['tinggi'] }}" width="{{ $P['lebar'] }}" height="{{ $P['tinggi'] }}" class="absolute inset-0" aria-hidden="true">
    <defs>
        <pattern id="kd-tekstur" width="80" height="50" patternUnits="userSpaceOnUse">
            @if ($kunciPeta === 'dermaga')<path d="M0 0 H80 M0 25 H80 M30 0 V25 M65 25 V50" stroke="#000" stroke-opacity=".16" stroke-width="3" fill="none"/>
            @elseif ($kunciPeta === 'benteng')<path d="M0 0 H80 M0 25 H80 M20 0 V25 M60 0 V25 M40 25 V50 M0 25 V50" stroke="#000" stroke-opacity=".14" stroke-width="3" fill="none"/>
            @else<path d="M5 12 q8 -8 16 0 M45 32 q10 -8 20 0 M58 8 q5 -5 11 0 M12 40 q6 -5 12 0" stroke="#000" stroke-opacity=".2" stroke-width="4" fill="none" stroke-linecap="round"/>@endif
        </pattern>
    </defs>
    <rect width="{{ $D['lebar'] }}" height="{{ $D['tinggi'] }}" rx="70" fill="{{ $D['latar'] }}" stroke="#FFF8EC" stroke-opacity=".35" stroke-width="8"/>
    @foreach ([[16, '#14100E'], [8, '#FFFFFF']] as [$t, $w])
        @foreach ($semua as [$x, $y, $a, $b])<rect x="{{ $x - $t }}" y="{{ $y - $t }}" width="{{ $a + 2 * $t }}" height="{{ $b + 2 * $t }}" rx="20" fill="{{ $t === 16 ? $w : $D['warna']['lorong'][0] }}"/>@endforeach
    @endforeach
    @foreach ($D['lorong'] as [$x, $y, $a, $b])<rect x="{{ $x }}" y="{{ $y }}" width="{{ $a }}" height="{{ $b }}" rx="10" fill="{{ $D['warna']['lorong'][1] }}"/>@endforeach
    @foreach ($D['ruang'] as $k => [$nama, $x, $y, $a, $b])<rect x="{{ $x }}" y="{{ $y }}" width="{{ $a }}" height="{{ $b }}" rx="14" fill="{{ $D['warna'][$k][1] }}" stroke="{{ $D['warna'][$k][0] }}" stroke-width="10"/>@endforeach
    @foreach ($D['lorong'] as [$x, $y, $a, $b])<rect x="{{ $x + 6 }}" y="{{ $y + 6 }}" width="{{ $a - 12 }}" height="{{ $b - 12 }}" rx="8" fill="{{ $D['warna']['lorong'][1] }}"/>@endforeach
    @foreach ($semua as [$x, $y, $a, $b])<rect x="{{ $x }}" y="{{ $y }}" width="{{ $a }}" height="{{ $b }}" fill="url(#kd-tekstur)"/>@endforeach
    @foreach ($D['ruang'] as $k => [$nama, $x, $y, $a, $b])
        @foreach ([[40, 40], [$a - 40, 40], [40, $b - 40], [$a - 40, $b - 40], [$a * .5, $b - 34]] as $i => [$dx, $dy])
            @if (collect($sibuk)->every(fn ($s) => hypot($s[0] - $x - $dx, $s[1] - $y - $dy) > 62) && collect($D['lorong'])->every(fn ($l) => $x + $dx < $l[0] - 10 || $x + $dx > $l[0] + $l[2] + 10 || $y + $dy < $l[1] - 10 || $y + $dy > $l[1] + $l[3] + 10))
                <text x="{{ $x + $dx }}" y="{{ $y + $dy + 14 }}" text-anchor="middle" font-size="42">{{ $HIAS[($loop->parent->index + $i) % 4] }}</text>
            @endif
        @endforeach
    @endforeach
    <g transform="translate({{ $D['meja'][0] }} {{ $D['meja'][1] }})"><circle r="56" fill="#7A4A25" stroke="#1E1E1E" stroke-width="4"/><circle r="46" fill="#A9743F"/><circle r="26" fill="#E8B04A" stroke="#1E1E1E" stroke-width="4"/><circle r="5" fill="#FFE7A3"/></g>
    @foreach ($D['lubang'] as [$x, $y])<g transform="translate({{ $x }} {{ $y }})"><rect x="-24" y="-18" width="48" height="36" rx="5" fill="#1B1210" stroke="#1E1E1E" stroke-width="3"/>@for ($i = -1; $i <= 1; $i++)<path d="M{{ $i * 12 }} -14 V14" stroke="#8B8F98" stroke-width="4"/>@endfor</g>@endforeach
    @foreach ($D['tugas'] as $k => [$nama, , $x, $y])<g transform="translate({{ $x }} {{ $y }})"><circle r="26" fill="#F6EBD3" stroke="#1E1E1E" stroke-width="3"/><text y="11" text-anchor="middle" font-size="30">{{ $IKON[$k] }}</text></g>@endforeach
    @foreach ($D['perbaiki'] as [$nama, $jenis, $x, $y])<g transform="translate({{ $x }} {{ $y }})"><rect x="-25" y="-25" width="50" height="50" rx="8" fill="#5F7C8A" stroke="#1E1E1E" stroke-width="3"/><text y="11" text-anchor="middle" font-size="28">{{ $jenis === 'gelap' ? '🔌' : '🪵' }}</text></g>@endforeach
    @foreach ($D['ruang'] as [$nama, $x, $y, $a, $b])<text x="{{ $x + $a / 2 }}" y="{{ $y + 38 }}" text-anchor="middle" class="nama-ruang-kapal" fill="#FFF8EC" stroke="#1E1E1E" stroke-width="5" paint-order="stroke">{{ $nama }}</text>@endforeach
</svg>
