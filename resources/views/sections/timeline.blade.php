{{-- ==================== TIMELINE PERJALANAN ==================== --}}
    <section id="timeline" class="scroll-mt-24 py-16 sm:py-24 px-4 sm:px-8 bg-sage-600 text-white border-y-2 border-charcoal-900 relative overflow-hidden">
        <div class="max-w-5xl mx-auto relative z-10">
            <div class="text-center mb-12 reveal">
                <span class="inline-block px-3.5 py-1 rounded-full bg-mustard-400 text-charcoal-900 font-display font-extrabold text-xs border-2 border-charcoal-900 mb-3 rotate-1">
                    🗓️ LOGBOOK PERJALANAN
                </span>
                <h2 class="font-display text-3xl sm:text-5xl font-extrabold text-white">
                    Timeline Perjalanan
                </h2>
                <p class="text-cream-100/90 text-sm sm:text-base mt-2 max-w-xl mx-auto">
                    Dari wacana bulanan di grup WA sampai akhirnya beneran berangkat, hari demi hari.
                </p>
            </div>

            <div class="space-y-6">
                @foreach ($timeline as $i => $item)
                    <div class="bg-cream-50 text-charcoal-900 rounded-2xl p-5 sm:p-6 sticker-box flex flex-col sm:flex-row sm:items-center gap-4 reveal {{ $i % 2 === 0 ? '-rotate-[0.5deg]' : 'rotate-[0.5deg]' }}">
                        <div class="shrink-0">
                            <span class="inline-block px-3.5 py-1.5 rounded-xl bg-mustard-400 text-charcoal-900 font-display font-extrabold text-xs border-2 border-charcoal-900">{{ $item->day_label }}</span>
                        </div>
                        <div>
                            <h3 class="font-display text-lg sm:text-xl font-extrabold text-charcoal-900">{{ $item->title }}</h3>
                            <p class="text-sm text-charcoal-800/85 mt-1 leading-relaxed">{{ $item->description }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
