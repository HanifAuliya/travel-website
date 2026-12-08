{{-- Ringkasan pengaturan room, gaya label tempel --}}
@php
    $waktu = (int) $room->atur('waktu');
    $tiap = (int) $room->atur('klasemen_tiap');
    $label = [
        ['📚', implode(' + ', (array) $room->atur('subtes')) . ($room->atur('kategori') ? ' · ' . $room->atur('kategori') : '')],
        ['🔢', $room->tryout() ? 'Try Out TOEFL · ' . $room->atur('jumlah') . ' soal (' . collect(\App\Models\SkdRoom::TRYOUT_TOEFL)->map(fn ($n, $k) => "$k $n")->implode(' · ') . ')' : $room->atur('jumlah') . ' soal'],
        ['⏱️', $waktu ? $waktu . ' detik/soal' : 'tanpa batas waktu'],
        ['📊', $tiap ? 'live score tiap ' . $tiap . ' soal' : 'skor di akhir'],
        ['📝', $room->atur('pembahasan') ? 'pakai pembahasan' : 'tanpa pembahasan'],
    ];
@endphp
<div class="flex flex-wrap justify-center gap-2">
    @foreach ($label as $i => [$ikon, $teks])
        <span class="px-3 py-1.5 rounded-lg bg-white border-2 border-charcoal-900 text-xs sm:text-sm font-extrabold {{ $i % 2 ? 'rotate-1' : '-rotate-1' }}">{{ $ikon }} {{ $teks }}</span>
    @endforeach
</div>
