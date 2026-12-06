{{-- ==================== ITINERARY PER JAM (halaman next trip) ==================== --}}
@php
    $acara = $trip->itinerary->each->setRelation('trip', $trip);
    $perHari = $acara->groupBy(fn ($a) => $a->mulaiLokal()->toDateString());
    $acaraJson = $acara->values()->map(fn ($a, $i) => [
        'i' => $i,
        'judul' => $a->judul,
        'mulai' => $a->mulaiLokal()->toIso8601String(),
        'selesai' => ($a->selesaiLokal() ?? $a->mulaiLokal()->addHour())->toIso8601String(),
    ]);
    $zona = $trip->labelZona();
    $indeks = $acara->values()->pluck('id')->flip();
@endphp
@if ($acara->isNotEmpty())
<section id="jadwal" class="py-16 sm:py-24 px-4 sm:px-8 border-b-2 border-charcoal-900 bg-cream-200/60 scroll-mt-24"
         x-data="itinerary(@js($acaraJson))">
    <div class="max-w-6xl mx-auto">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8 reveal">
            <div>
                <span class="inline-block px-3 py-1 rounded-lg bg-mustard-400 text-charcoal-900 font-display font-extrabold text-xs border-2 border-charcoal-900 mb-2 -rotate-1">
                    🗓️ ITINERARY • JAM {{ $zona }}
                </span>
                <h2 class="font-display text-3xl sm:text-5xl font-extrabold text-charcoal-900">
                    Jadwal <span class="text-sunset-500">Jam per Jam</span>
                </h2>
                <p class="text-charcoal-800/80 text-sm sm:text-base mt-2 max-w-xl">
                    Pas trip berjalan, halaman ini nunjukin kita lagi di mana. Toleransi telat: 15 menit (kecuali Tari).
                </p>
            </div>
            <div class="self-start md:self-auto bg-charcoal-900 text-white rounded-2xl px-4 py-3 border-2 border-charcoal-900 rotate-1 max-w-xs">
                <div class="text-[10px] font-extrabold tracking-widest text-mustard-300" x-text="banner.label">STATUS</div>
                <div class="font-display font-extrabold text-lg leading-tight" x-text="banner.teks">Belum berangkat</div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 items-start">
            @foreach ($perHari->values() as $h => $daftar)
                @php $tgl = $daftar->first()->mulaiLokal(); @endphp
                <div class="bg-white rounded-2xl p-5 sticker-box {{ $h % 2 ? 'rotate-1' : '-rotate-1' }} reveal">
                    <div class="flex items-baseline justify-between mb-3 pb-2 border-b-2 border-dashed border-charcoal-900/20">
                        <h3 class="font-display font-extrabold text-xl text-charcoal-900">Hari {{ $h + 1 }}</h3>
                        <span class="text-xs font-bold text-stone-500">{{ $tgl->locale('id')->translatedFormat('l, j M') }}</span>
                    </div>
                    <ol class="relative space-y-3 before:absolute before:left-[19px] before:top-2 before:bottom-2 before:w-0.5 before:bg-charcoal-900/15">
                        @foreach ($daftar as $a)
                            @php $idx = $indeks[$a->id]; @endphp
                            <li class="itin-item relative flex gap-3" :data-status="status({{ $idx }})">
                                <span class="itin-ikon relative z-[1] shrink-0 w-10 h-10 rounded-xl bg-cream-100 border-2 border-charcoal-900 flex items-center justify-center text-lg">{{ $a->ikon }}</span>
                                <div class="min-w-0 pt-0.5">
                                    <div class="text-[11px] font-extrabold text-stone-500 font-mono">
                                        {{ $a->mulaiLokal()->format('H.i') }}@if ($a->selesai_at)–{{ $a->selesaiLokal()->format('H.i') }}@endif
                                    </div>
                                    <div class="font-bold text-sm text-charcoal-900 leading-snug">{{ $a->judul }}</div>
                                    @if ($a->lokasi)
                                        <div class="text-[11px] font-bold text-sage-700">📍 {{ $a->lokasi }}</div>
                                    @endif
                                    @if ($a->catatan)
                                        <div class="font-hand text-lg leading-tight text-charcoal-800">{{ $a->catatan }}</div>
                                    @endif
                                    <span x-cloak x-show="status({{ $idx }}) === 'sekarang'" class="inline-block mt-1 px-2 py-0.5 rounded-md bg-sunset-500 text-white text-[10px] font-extrabold border-2 border-charcoal-900 -rotate-2 animate-pulse">📍 SEKARANG DI SINI</span>
                                    <span x-cloak x-show="status({{ $idx }}) === 'berikutnya'" class="inline-block mt-1 px-2 py-0.5 rounded-md bg-mustard-400 text-charcoal-900 text-[10px] font-extrabold border-2 border-charcoal-900 rotate-1">⏭️ BERIKUTNYA</span>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
