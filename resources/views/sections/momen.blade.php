{{-- ==================== MOMEN RECEH (arsip kejadian konyol) ==================== --}}
@php
    $miring = ['-rotate-2', 'rotate-1', '-rotate-1', 'rotate-2'];
    $kertas = ['bg-cream-50', 'bg-mustard-300', 'bg-white', 'bg-sunset-400/30'];
    $selotip = ['washi-tape', 'washi-tape washi-tape-sage', 'washi-tape washi-tape-sunset'];
@endphp
<section id="momen" class="scroll-mt-24 py-16 sm:py-24 px-4 sm:px-8 bg-sage-600 border-y-2 border-charcoal-900 -mt-[2px] relative overflow-hidden">
    <div class="max-w-6xl mx-auto relative z-10">
        <div class="text-center mb-14 reveal">
            <span class="inline-block px-3.5 py-1 rounded-full bg-mustard-400 text-charcoal-900 font-display font-extrabold text-xs border-2 border-charcoal-900 mb-3 rotate-1">
                🤣 ARSIP AIB • DILARANG DIHAPUS
            </span>
            <h2 class="font-display text-3xl sm:text-5xl font-extrabold text-white">
                Momen <span class="text-mustard-300">Receh</span>
            </h2>
            <p class="text-cream-100/90 text-sm sm:text-base mt-2 max-w-xl mx-auto">
                Kejadian konyol yang bakal terus diungkit setiap kali kita kumpul. Tersangkanya tercatat, buktinya ada.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-7 gap-y-10">
            @foreach ($momen as $i => $m)
                <article class="{{ $kertas[$i % 4] }} text-charcoal-900 rounded-2xl p-5 pt-7 sticker-box relative {{ $miring[$i % 4] }} hover:rotate-0 hover:-translate-y-1 transition-transform reveal">
                    <div class="{{ $selotip[$i % 3] }}"></div>
                    <div class="absolute -top-5 -right-3 w-14 h-14 rounded-full bg-white border-2 border-charcoal-900 flex items-center justify-center text-3xl shadow-[3px_3px_0_#1E1E1E] rotate-6">{{ $m->ikon }}</div>
                    <span class="inline-block px-2.5 py-0.5 rounded-md bg-charcoal-900 text-white text-[10px] font-extrabold tracking-wider">{{ $m->day_label }}</span>
                    <h3 class="font-display text-xl font-extrabold leading-tight mt-2.5 pr-6">{{ $m->title }}</h3>
                    <p class="text-sm text-charcoal-800/90 mt-2 leading-relaxed">{{ $m->description }}</p>
                    <div class="flex items-center gap-2 mt-4 pt-3 border-t-2 border-dashed border-charcoal-900/20">
                        @if ($m->member)
                            <img src="{{ $m->member->avatarUrl() }}" alt="{{ $m->member->name }}" class="w-8 h-8 rounded-full object-cover border-2 border-charcoal-900" loading="lazy">
                            <span class="font-hand text-xl font-bold leading-none">Tersangka: {{ $m->member->name }}</span>
                        @else
                            <span class="w-8 h-8 rounded-full bg-charcoal-900 text-white border-2 border-charcoal-900 flex items-center justify-center font-bold">?</span>
                            <span class="font-hand text-xl font-bold leading-none">Tersangka: belum ada yang ngaku</span>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
