{{-- Avatar karakter kecil berbingkai stiker. $k = ['nama','emoji','foto'], $ukuran = kelas ukuran --}}
<span class="inline-flex shrink-0 items-center justify-center rounded-full bg-cream-200 border-2 border-charcoal-900 overflow-hidden {{ $ukuran ?? 'w-10 h-10 text-xl' }}" title="{{ $k['nama'] }}">
    @if ($k['foto'])
        <img src="{{ $k['foto'] }}" alt="{{ $k['nama'] }}" class="w-full h-full object-cover">
    @else
        <span>{{ $k['emoji'] }}</span>
    @endif
</span>
