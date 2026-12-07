{{-- Pratinjau boarding pass (halaman Next Trip): semua trip, terbaru di atas --}}
<div class="space-y-6">
    <template x-for="(it, i) in daftar" :key="it.id">
        <div class="bg-cream-50 rounded-3xl sticker-box p-4 relative" :class="[! on(it, 'is_next') && 'opacity-80', sorot(it)]">
            <div class="washi-tape washi-tape-sage" style="left:22%"></div>
            <div class="flex items-center justify-between gap-3 mb-4">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-8 h-8 shrink-0 rounded-xl bg-sunset-500 text-white border-2 border-charcoal-900 flex items-center justify-center font-display font-extrabold">8</span>
                    <div class="min-w-0">
                        <div class="font-display font-extrabold text-sm leading-none truncate" x-text="t(it, 'maskapai', 'Nama maskapai')"></div>
                        <div class="text-[10px] font-bold text-stone-500 tracking-widest">BOARDING PASS</div>
                    </div>
                </div>
                <span class="px-2 py-1 rounded-lg border-2 border-charcoal-900 text-[10px] font-extrabold -rotate-2 whitespace-nowrap"
                      :class="on(it, 'is_next') ? 'bg-mustard-400' : 'bg-white'" x-text="on(it, 'is_next') ? 'ON SCHEDULE' : 'BUKAN TRIP BERIKUTNYA'"></span>
            </div>
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <div class="font-display font-extrabold text-3xl text-charcoal-900 leading-none" x-text="t(it, 'kode_asal', '???').toUpperCase()"></div>
                    <div class="text-xs font-bold text-stone-500 mt-1 truncate" x-text="t(it, 'asal', 'Kota asal')"></div>
                </div>
                <div class="flex-1 flex items-center gap-1.5 px-1 text-sunset-500">
                    <div class="flex-1 border-t-2 border-dashed border-charcoal-900/40"></div><span x-text="@js(array_map(fn ($k) => $k[1], \App\Models\Trip::KENDARAAN))[t(it, 'kendaraan', 'pesawat')] ?? '✈️'"></span><div class="flex-1 border-t-2 border-dashed border-charcoal-900/40"></div>
                </div>
                <div class="text-right min-w-0">
                    <div class="font-display font-extrabold text-3xl text-sunset-500 leading-none" x-text="t(it, 'kode_tujuan', '???').toUpperCase()"></div>
                    <div class="text-xs font-bold text-stone-500 mt-1 truncate" x-text="t(it, 'tujuan', 'Tujuan')"></div>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3 mt-4 pt-3 border-t-2 border-dashed border-charcoal-900/20">
                <div><div class="text-[10px] font-extrabold text-stone-400 tracking-widest">TANGGAL</div><div class="font-display font-extrabold text-sm" x-text="tgl(it, 'berangkat_at')"></div></div>
                <div><div class="text-[10px] font-extrabold text-stone-400 tracking-widest">KUMPUL</div><div class="font-display font-extrabold text-sm" x-text="jam(it, 'berangkat_at') + ' WIB'"></div></div>
                <div><div class="text-[10px] font-extrabold text-stone-400 tracking-widest">GATE</div><div class="font-display font-extrabold text-sm" x-text="t(it, 'gate', '-')"></div></div>
                <div><div class="text-[10px] font-extrabold text-stone-400 tracking-widest">PENUMPANG</div><div class="font-display font-extrabold text-sm" x-text="(konteks.penumpang ?? '?') + ' orang'"></div></div>
            </div>
            <div class="mt-3 text-[11px] font-bold text-stone-500 flex flex-wrap gap-x-3">
                <span x-text="'🏁 Pulang: ' + tgl(it, 'pulang_at')"></span>
                <span x-show="t(it, 'hitung_dari')" x-text="'⏳ Hitung mundur mulai ' + tgl(it, 'hitung_dari')"></span>
            </div>
            <p class="font-hand text-xl leading-tight mt-2" x-show="t(it, 'catatan')" x-text="t(it, 'catatan')"></p>
            <div class="font-display font-extrabold text-xs mt-2 text-center text-charcoal-800/70" x-text="'“' + t(it, 'judul', 'Judul trip') + '”'"></div>
        </div>
    </template>
</div>
