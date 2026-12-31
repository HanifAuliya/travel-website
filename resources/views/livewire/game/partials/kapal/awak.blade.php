{{-- Tokoh awak kapal: hewan gembul berkerah pelaut. $w = [warna, warna gelap], $h = hewan, $k = karakter, $mati = pudar. Gambarnya di model/hewan2d.json, versi JS: awakHtml() di kapal.js --}}
@php
    $G = once(fn () => json_decode(file_get_contents(resource_path('js/components/model/hewan2d.json')), true));
    $h = isset($G['hewan'][$h ?? '']) ? $h : 'beruang';
@endphp
<span @class(['awak-kapal relative inline-block', $ukuran ?? 'w-12 h-14', 'awak-mati' => $mati ?? false]) style="--w: {{ $w[0] }}; --wg: {{ $w[1] }}; --h: {{ $h === 'naga' ? '#FFD02E' : $w[0] }}">
    <svg viewBox="0 0 100 115" class="absolute inset-0 w-full h-full overflow-visible" aria-hidden="true">{!! $G['badan'] . $G['hewan'][$h][0] . $G['tudung'] !!}</svg>
    <span class="kepala-awak absolute left-1/2 -translate-x-1/2 rounded-full overflow-hidden border-[2.5px] border-charcoal-900 bg-cream-200 grid place-items-center">
        @if ($k['foto'])<img src="{{ $k['foto'] }}" alt="" class="w-full h-full object-cover" draggable="false">@else<span class="emoji-awak">{{ $k['emoji'] }}</span>@endif
    </span>
    <svg viewBox="0 0 100 115" class="absolute inset-0 w-full h-full overflow-visible pointer-events-none" aria-hidden="true">{!! $G['hewan'][$h][1] !!}</svg>
</span>
