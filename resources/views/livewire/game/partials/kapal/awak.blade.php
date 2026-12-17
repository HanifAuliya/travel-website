{{-- Tokoh awak kapal: badan bulat + kerah pelaut + kepala foto + topi. $w = [warna, warna gelap], $k = karakter, $mati = pudar. Versi JS: awakHtml() di kapal.js --}}
<span @class(['awak-kapal relative inline-block', $ukuran ?? 'w-12 h-14', 'awak-mati' => $mati ?? false]) style="--w: {{ $w[0] }}; --wg: {{ $w[1] }}">
    <svg viewBox="0 0 100 115" class="absolute inset-0 w-full h-full overflow-visible" aria-hidden="true">
        <ellipse cx="50" cy="109" rx="30" ry="5" fill="rgba(0,0,0,.25)"/>
        <rect class="kaki kaki-a" x="29" y="84" width="16" height="24" rx="7" fill="var(--wg)" stroke="#1E1E1E" stroke-width="3"/>
        <rect class="kaki kaki-b" x="55" y="84" width="16" height="24" rx="7" fill="var(--wg)" stroke="#1E1E1E" stroke-width="3"/>
        <ellipse cx="16" cy="66" rx="8" ry="12" fill="var(--wg)" stroke="#1E1E1E" stroke-width="3"/>
        <ellipse cx="84" cy="66" rx="8" ry="12" fill="var(--wg)" stroke="#1E1E1E" stroke-width="3"/>
        <path d="M20 62 C20 44 32 40 50 40 C68 40 80 44 80 62 L80 82 C80 94 70 98 50 98 C30 98 20 94 20 82 Z" fill="var(--w)" stroke="#1E1E1E" stroke-width="3.5"/>
        <path d="M66 46 C76 50 78 58 78 66 L78 82 C78 90 72 94 64 96 C70 88 71 70 66 46 Z" fill="var(--wg)" opacity=".55"/>
        <path d="M33 42 L50 64 L67 42 Z" fill="#FFF8EC" stroke="#1E1E1E" stroke-width="3" stroke-linejoin="round"/>
        <path d="M44 58 L50 66 L56 58 L52 74 L48 74 Z" fill="#E5484D" stroke="#1E1E1E" stroke-width="2.5" stroke-linejoin="round"/>
        <circle cx="50" cy="82" r="2.6" fill="#1E1E1E" opacity=".6"/>
    </svg>
    <span class="kepala-awak absolute left-1/2 -translate-x-1/2 rounded-full overflow-hidden border-[2.5px] border-charcoal-900 bg-cream-200 grid place-items-center">
        @if ($k['foto'])<img src="{{ $k['foto'] }}" alt="" class="w-full h-full object-cover" draggable="false">@else<span class="emoji-awak">{{ $k['emoji'] }}</span>@endif
    </span>
    <svg viewBox="0 0 100 115" class="absolute inset-0 w-full h-full overflow-visible pointer-events-none" aria-hidden="true">
        <path d="M28 14 C30 2 70 2 72 14 Z" fill="#FFF8EC" stroke="#1E1E1E" stroke-width="3" stroke-linejoin="round"/>
        <rect x="26" y="12" width="48" height="7" rx="3.5" fill="var(--w)" stroke="#1E1E1E" stroke-width="3"/>
        <circle cx="50" cy="3.5" r="4" fill="var(--w)" stroke="#1E1E1E" stroke-width="2.5"/>
    </svg>
</span>
