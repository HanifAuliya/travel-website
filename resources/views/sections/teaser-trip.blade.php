{{-- ==================== TEASER NEXT TRIP (landing page) ==================== --}}
@if ($trip)
<section id="nexttrip" class="py-14 sm:py-16 px-4 sm:px-8 border-b-2 border-charcoal-900 bg-sage-600/10">
    <a href="{{ route('next-trip') }}"
       class="group max-w-5xl mx-auto tiket bg-cream-50 rounded-3xl sticker-box flex flex-col md:flex-row items-stretch overflow-visible reveal hover:-rotate-1 transition-transform">
        <div class="flex-1 p-6 sm:p-8 relative">
            <div class="washi-tape washi-tape-sage" style="left:15%"></div>
            <span class="inline-block px-3 py-1 rounded-full bg-charcoal-900 text-white font-display font-extrabold text-[11px] mb-3 -rotate-1">
                {{ $trip->emojiKendaraan() }} TRIP BERIKUTNYA • {{ strtoupper($trip->judul) }}
            </span>
            <div class="flex items-center gap-4">
                <div class="font-display font-extrabold text-4xl sm:text-5xl text-charcoal-900 leading-none">{{ $trip->kode_asal }}</div>
                <div class="flex-1 flex items-center gap-2 text-sunset-500">
                    <div class="flex-1 border-t-2 border-dashed border-charcoal-900/40"></div>
                    <i data-lucide="{{ $trip->ikonKendaraan() }}" class="w-6 h-6"></i>
                    <div class="flex-1 border-t-2 border-dashed border-charcoal-900/40"></div>
                </div>
                <div class="font-display font-extrabold text-4xl sm:text-5xl text-sunset-500 leading-none">{{ $trip->kode_tujuan }}</div>
            </div>
            <p class="font-hand text-2xl text-sage-700 font-bold mt-3">
                {{ $trip->asal }} → {{ $trip->tujuan }} • {{ $trip->berangkat_at->translatedFormat('j M Y') }}
            </p>
        </div>
        <div class="tiket-sobekan md:w-64 p-6 sm:p-8 bg-white/60 rounded-b-3xl md:rounded-b-none md:rounded-r-3xl flex flex-col items-center justify-center text-center gap-3">
            <div class="digit-box px-4 py-2">
                <span class="angka text-2xl" data-countdown-chip data-berangkat="{{ $trip->berangkat_at->toIso8601String() }}">segera</span>
            </div>
            <span class="px-4 py-2 rounded-xl bg-sunset-500 group-hover:bg-sunset-600 text-white text-sm font-extrabold border-2 border-charcoal-900 flex items-center gap-1.5">
                Boarding pass & rute <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </span>
        </div>
    </a>
</section>
@endif
