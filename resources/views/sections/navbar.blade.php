{{-- ==================== NAVBAR SANTAI ALA ZINE ==================== --}}
@php
    $diHome = request()->routeIs('home');
    $diSkd = request()->routeIs('skd*');
    $diGame = request()->routeIs('game*');
    $menu = $diSkd || $diGame
        ? [
            [route('home'), '← Scrapbook', '📒 Balik ke Scrapbook Geng'],
            [route('game'), 'Game', '🎮 Game Kumpul: Penyusup, Malam di Desa, Tebak Gaya, Truth or Dare, Habisin!'],
            [route('skd'), 'Latihan SKD', '📚 Latihan SKD: Buat / Gabung Room'],
            [route('next-trip'), 'Next Trip', '✈️ Next Trip: Hitung Mundur & Rute'],
        ]
        : ($diHome
        ? [
            ['#squad', 'Squad', '👋 Kenalan Sama Squad (8)'],
            ['#jejak', 'Peta', '🗺️ Peta Jejak Perjalanan'],
            ['#recap', 'Galeri', '📸 Recap Trip & Polaroid'],
            ['#struk', 'Struk', '🧾 Struk Trip (Statistik & Patungan)'],
            ['#momen', 'Momen', '🤣 Momen Receh'],
            ['#award', 'Award', '🏆 Malam Penghargaan Geng'],
            ['#bukutamu', 'Catatan', '✍️ Papan Catatan Geng'],
            ['#kuis', 'Kuis', '🧠 Kuis: Seberapa Kenal Sama Squad?'],
            [route('game'), null, '🎮 Game Kumpul: Penyusup, Malam di Desa, Tebak Gaya, Truth or Dare'],
            [route('next-trip'), null, '✈️ Next Trip: Hitung Mundur & Rute'],
        ]
        : [
            [route('home'), '← Scrapbook', '📒 Balik ke Scrapbook Geng'],
            ['#boarding', 'Tiket', '✈️ Boarding Pass & Hitung Mundur'],
            ['#checklist', null, '✅ Checklist Persiapan'],
            ['#rencana', 'Rute', '🗺️ Peta Rencana Rute'],
            ['#jadwal', 'Jadwal', '🗓️ Itinerary Jam per Jam'],
            ['#cuaca', 'Cuaca', '⛅ Prakiraan Cuaca'],
            ['#voting', 'Voting', '🗳️ Voting Geng'],
            ['#biaya', 'Biaya', '🧾 Struk Estimasi Biaya'],
            ['#kas', 'Kas', '💸 Tracker Setoran Kas'],
        ]);
@endphp
<header class="sticky top-3 z-40 px-3 sm:px-6" x-data="{ open: false }" @keydown.escape.window="open = false">
    <div class="max-w-6xl mx-auto bg-cream-50/95 backdrop-blur-md rounded-2xl px-3 sm:px-6 py-3 sticker-box flex items-center justify-between">
        <a href="{{ $diHome ? '#top' : route('home') }}" class="flex items-center gap-2 sm:gap-2.5 group min-w-0 mr-1.5 sm:mr-2">
            <div class="shrink-0 w-9 h-9 rounded-xl bg-sunset-500 text-white border-2 border-charcoal-900 flex items-center justify-center font-display font-extrabold text-lg -rotate-3 group-hover:rotate-3 transition-transform">8</div>
            <div class="min-w-0">
                <span class="truncate font-display font-extrabold text-sm sm:text-lg tracking-tight text-charcoal-900 block leading-none">{{ $settings['gang_name'] }}</span>
                <span class="block truncate font-hand text-sm sm:text-base text-sage-600 font-bold leading-none">{{ $settings['gang_tagline'] }}</span>
            </div>
        </a>

        <nav class="hidden xl:flex items-center gap-5 whitespace-nowrap text-sm font-bold text-charcoal-800">
            @foreach ($menu as [$href, $short])
                @if ($short)
                    <a href="{{ $href }}" class="hover:text-sunset-500 transition-colors">{{ $short }}</a>
                @endif
            @endforeach
        </nav>

        <div class="flex items-center gap-1 sm:gap-2 shrink-0">
            {{-- Game & Latihan SKD selalu ada berdampingan; yang sedang dibuka ditandai --}}
            <a href="{{ route('game') }}" @if ($diGame) aria-current="page" @endif @class([
                'flex whitespace-nowrap items-center gap-1.5 px-2 sm:px-3 py-2 rounded-xl bg-charcoal-900 hover:bg-charcoal-800 text-white text-xs font-extrabold border-2 border-charcoal-900 transition-transform',
                'ring-2 ring-sunset-500' => $diGame,
                'rotate-1 hover:rotate-0' => ! $diGame,
            ]) title="Game buat dimainin pas kumpul">
                <span>🎮</span><span class="hidden sm:inline">Game</span>
            </a>
            <a href="{{ route('skd') }}" @if ($diSkd) aria-current="page" @endif @class([
                'flex whitespace-nowrap items-center gap-1.5 px-2 sm:px-3 py-2 rounded-xl bg-mustard-400 hover:bg-mustard-300 text-charcoal-900 text-xs font-extrabold border-2 border-charcoal-900 transition-transform',
                'ring-2 ring-sunset-500' => $diSkd,
                '-rotate-1 hover:rotate-0' => ! $diSkd,
            ]) title="Latihan soal SKD CPNS bareng">
                <span>📚</span><span class="hidden md:inline">Latihan SKD</span><span class="md:hidden">SKD</span>
            </a>
            @if ($trip && ! $diSkd && ! $diGame)
                <a href="{{ $diHome ? route('next-trip') : '#boarding' }}" class="hidden sm:flex whitespace-nowrap items-center gap-1.5 px-3 py-2 rounded-xl bg-sage-600 hover:bg-sage-700 text-white text-xs font-extrabold border-2 border-charcoal-900 rotate-1 hover:rotate-0 transition-transform" title="Hitung mundur trip berikutnya">
                    <span>✈️</span><span data-countdown-chip data-berangkat="{{ $trip->berangkat_at->toIso8601String() }}">Next trip</span>
                </a>
            @endif
            <button type="button" @click="open = !open" class="xl:hidden p-2 rounded-xl bg-cream-200 border-2 border-charcoal-900 text-charcoal-900" aria-label="Menu" :aria-expanded="open">
                <i data-lucide="menu" class="w-5 h-5"></i>
            </button>
        </div>
    </div>

    <div x-cloak x-show="open" x-transition.origin.top @click.outside="open = false" class="xl:hidden max-w-6xl mx-auto mt-2 bg-cream-50 rounded-2xl p-4 sticker-box">
        <div class="flex flex-col gap-2 font-bold text-sm text-charcoal-900">
            @foreach ($menu as [$href, $short, $long])
                <a href="{{ $href }}" @click="open = false" class="px-3 py-2 rounded-xl hover:bg-mustard-300/40">{{ $long }}</a>
            @endforeach
        </div>
    </div>
</header>
