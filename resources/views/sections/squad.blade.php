{{-- ==================== SQUAD (8 ANGGOTA) ==================== --}}
@php
    $rotations = ['-rotate-1', 'rotate-1', '-rotate-2', 'rotate-2', 'rotate-1', '-rotate-1', 'rotate-2', '-rotate-2'];
    $badgeColors = ['bg-sunset-500 text-white', 'bg-mustard-400 text-charcoal-900', 'bg-sage-600 text-white', 'bg-charcoal-900 text-white'];
    $tapes = ['', 'washi-tape-sage', 'washi-tape-sunset'];
@endphp
<section id="squad" x-data class="py-16 sm:py-24 px-4 sm:px-8 bg-cream-200/75 border-y-2 border-charcoal-900">
    <div class="max-w-6xl mx-auto">
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-12 gap-4 reveal">
            <div>
                <span class="inline-block px-3 py-1 rounded-lg bg-mustard-400 text-charcoal-900 font-display font-extrabold text-xs border-2 border-charcoal-900 mb-2 rotate-1">
                    THE SQUAD • {{ $members->count() }} PERSONEL
                </span>
                <h2 class="font-display text-3xl sm:text-5xl font-extrabold text-charcoal-900">
                    Kenalan Sama <span class="text-sage-600 underline decoration-wavy decoration-sunset-500">Geng Kita</span>
                </h2>
                <p class="text-charcoal-800/80 text-sm sm:text-base mt-2 max-w-xl">
                    Setiap orang punya "jobdesk" masing-masing biar trip jalan (walaupun kadang malah bikin tambah ribet). Klik kartu mereka buat ngintip kebiasaan aneh pas liburan!
                </p>
            </div>
            <div class="font-hand text-2xl text-sunset-600 font-bold bg-white px-4 py-2 rounded-xl border-2 border-charcoal-900 -rotate-2 self-start md:self-auto">
                👈 Klik kartunya buat kepoin!
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 sm:gap-7">
            @foreach ($members as $i => $person)
                <button type="button" @click="$dispatch('buka-anggota', { id: {{ $person->id }} })"
                        class="polaroid-card text-left cursor-pointer {{ $rotations[$i % 8] }} relative flex flex-col justify-between group">
                    <div class="washi-tape {{ $tapes[$i % 3] }}"></div>
                    <div>
                        <div class="relative rounded overflow-hidden aspect-square bg-cream-200 mb-3 border border-charcoal-900/10">
                            <img src="{{ $person->avatarUrl() }}" alt="{{ $person->name }}" loading="lazy"
                                 onerror="this.onerror=null;this.src='https://placehold.co/500x500/F4B942/1E1E1E?text={{ urlencode($person->name) }}'"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            <span class="absolute top-2 right-2 px-2 py-0.5 rounded-md text-[11px] font-extrabold border border-charcoal-900 {{ $badgeColors[$i % 4] }}">
                                #{{ str_pad($person->urutan, 2, '0', STR_PAD_LEFT) }}
                            </span>
                        </div>
                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-cream-200 text-charcoal-900 border border-charcoal-900 mb-1.5">
                            {{ $person->nickname }}
                        </span>
                        <h3 class="font-display text-xl font-extrabold text-charcoal-900 group-hover:text-sunset-500 transition-colors">{{ $person->name }}</h3>
                        <p class="text-xs text-stone-600 mt-0.5 mb-2.5">{{ $person->habit }}</p>
                    </div>
                    <div class="pt-2 border-t border-dashed border-stone-300">
                        <p class="font-hand text-xl text-charcoal-900 font-bold leading-tight">{{ $person->quote }}</p>
                    </div>
                </button>
            @endforeach
        </div>
    </div>
</section>
