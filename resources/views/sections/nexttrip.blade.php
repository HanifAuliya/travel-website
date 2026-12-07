{{-- ==================== HITUNG MUNDUR TRIP BERIKUTNYA ==================== --}}
@if ($trip)
@php($b = $trip->berangkat_at)
<section id="boarding" class="pt-10 pb-16 sm:pt-14 sm:pb-24 scroll-mt-24 px-4 sm:px-8 border-b-2 border-charcoal-900 bg-sunset-400/15"
         x-data="hitungMundur({ berangkat: @js($b->toIso8601String()), mulai: @js($trip->hitung_dari->toIso8601String()), judul: @js($trip->judul) })">
    <div class="max-w-6xl mx-auto">
        <div class="text-center mb-10 reveal">
            <span class="inline-block px-3.5 py-1 rounded-full bg-charcoal-900 text-white font-display font-extrabold text-xs border-2 border-charcoal-900 mb-3 -rotate-1">
                ✈️ BOARDING PASS • JANGAN SAMPAI WACANA
            </span>
            <h2 class="font-display text-3xl sm:text-5xl font-extrabold text-charcoal-900">
                Hitung Mundur <span class="text-sunset-500">{{ $trip->judul }}</span>
            </h2>
            <p class="font-hand text-2xl sm:text-3xl text-sage-700 font-bold mt-2 rotate-1" x-text="ejekan">"Kali ini beneran berangkat, kan?"</p>
        </div>

        <div class="tiket bg-cream-50 rounded-3xl sticker-box grid grid-cols-1 lg:grid-cols-12 overflow-visible reveal">
            {{-- Bagian utama tiket --}}
            <div class="lg:col-span-7 p-6 sm:p-8 relative">
                <div class="washi-tape washi-tape-sage" style="left:20%"></div>
                <div class="flex items-center justify-between gap-3 mb-6">
                    <div class="flex items-center gap-2">
                        <span class="w-9 h-9 rounded-xl bg-sunset-500 text-white border-2 border-charcoal-900 flex items-center justify-center font-display font-extrabold">8</span>
                        <div>
                            <div class="font-display font-extrabold text-sm leading-none">{{ $trip->maskapai }}</div>
                            <div class="text-[10px] font-bold text-stone-500 tracking-widest">BOARDING PASS</div>
                        </div>
                    </div>
                    <span class="px-3 py-1 rounded-lg bg-mustard-400 border-2 border-charcoal-900 text-xs font-extrabold -rotate-2" x-text="status">ON SCHEDULE</span>
                </div>

                <div class="flex items-center justify-between gap-3">
                    <div>
                        <div class="font-display font-extrabold text-5xl sm:text-6xl text-charcoal-900 leading-none">{{ $trip->kode_asal }}</div>
                        <div class="text-xs font-bold text-stone-500 mt-1">{{ $trip->asal }}</div>
                    </div>
                    <div class="flex-1 flex items-center gap-2 px-2 text-sunset-500">
                        <div class="flex-1 border-t-2 border-dashed border-charcoal-900/40"></div>
                        <i data-lucide="{{ $trip->ikonKendaraan() }}" class="w-7 h-7"></i>
                        <div class="flex-1 border-t-2 border-dashed border-charcoal-900/40"></div>
                    </div>
                    <div class="text-right">
                        <div class="font-display font-extrabold text-5xl sm:text-6xl text-sunset-500 leading-none">{{ $trip->kode_tujuan }}</div>
                        <div class="text-xs font-bold text-stone-500 mt-1">{{ $trip->tujuan }}</div>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-7 pt-5 border-t-2 border-dashed border-charcoal-900/20">
                    <div><div class="text-[10px] font-extrabold text-stone-400 tracking-widest">TANGGAL</div><div class="font-display font-extrabold text-sm">{{ $b->translatedFormat('j M Y') }}</div></div>
                    <div><div class="text-[10px] font-extrabold text-stone-400 tracking-widest">KUMPUL</div><div class="font-display font-extrabold text-sm">{{ $b->copy()->setTimezone($trip->zona_waktu)->format('H.i') }} {{ $trip->labelZona() }}</div></div>
                    <div><div class="text-[10px] font-extrabold text-stone-400 tracking-widest">GATE</div><div class="font-display font-extrabold text-sm">{{ $trip->gate ?? '-' }}</div></div>
                    <div><div class="text-[10px] font-extrabold text-stone-400 tracking-widest">PENUMPANG</div><div class="font-display font-extrabold text-sm">{{ $members->count() }} orang</div></div>
                </div>

                <div class="mt-6">
                    <div class="flex justify-between text-[11px] font-extrabold text-charcoal-800 mb-1.5">
                        <span>Perjalanan menuju hari H</span>
                        <span x-text="Math.floor(persen) + '%'">0%</span>
                    </div>
                    <div class="h-4 rounded-full bg-white border-2 border-charcoal-900 overflow-hidden">
                        <div class="h-full bg-sage-600 transition-all duration-1000" :style="`width:${persen.toFixed(1)}%`"
                             style="width:0%; background-image: repeating-linear-gradient(45deg, rgba(255,255,255,.18) 0 8px, transparent 8px 16px)"></div>
                    </div>
                </div>

                <div class="flex items-end justify-between gap-4 mt-6">
                    <p class="text-sm text-charcoal-800/85 max-w-sm">{{ $trip->catatan }}</p>
                    <div class="barcode w-28 h-10 shrink-0 opacity-80"></div>
                </div>
            </div>

            {{-- Sobekan tiket: hitung mundur + checklist --}}
            <div id="checklist" class="scroll-mt-24 tiket-sobekan lg:col-span-5 p-6 sm:p-8 bg-white/60 rounded-b-3xl lg:rounded-b-none lg:rounded-r-3xl">
                <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-3" x-text="selesai ? 'STATUS' : 'BERANGKAT DALAM'">BERANGKAT DALAM</div>
                <div class="grid grid-cols-4 gap-2.5" x-show="!selesai">
                    <template x-for="unit in units" :key="unit.key">
                        <div class="digit-box text-center py-3">
                            <div class="angka text-3xl sm:text-4xl" x-text="unit.value"></div>
                            <div class="text-[10px] font-bold opacity-70 mt-1" x-text="unit.label"></div>
                        </div>
                    </template>
                </div>
                <div x-cloak x-show="selesai" class="text-center py-4">
                    <div class="text-5xl mb-1">🎉</div>
                    <div class="font-display font-extrabold text-2xl" x-text="selesaiJudul"></div>
                    <p class="font-hand text-2xl text-sunset-600 font-bold" x-text="selesaiSub"></p>
                </div>

                <livewire:checklist-persiapan :trip="$trip" />
            </div>
        </div>
    </div>
</section>
@endif
