{{-- Pratinjau boarding pass (halaman Next Trip) --}}
@php $penumpang = \App\Models\Member::query()->count(); @endphp
<div class="bg-cream-50 rounded-3xl sticker-box p-5 relative">
    <div class="washi-tape washi-tape-sage" style="left:22%"></div>
    <div class="flex items-center justify-between gap-3 mb-5">
        <div class="flex items-center gap-2">
            <span class="w-8 h-8 rounded-xl bg-sunset-500 text-white border-2 border-charcoal-900 flex items-center justify-center font-display font-extrabold">8</span>
            <div>
                <div class="font-display font-extrabold text-sm leading-none" x-text="v('maskapai', 'Nama maskapai')"></div>
                <div class="text-[10px] font-bold text-stone-500 tracking-widest">BOARDING PASS</div>
            </div>
        </div>
        <span class="px-2.5 py-1 rounded-lg bg-mustard-400 border-2 border-charcoal-900 text-[11px] font-extrabold -rotate-2" x-text="on('is_next') ? 'ON SCHEDULE' : 'BUKAN TRIP BERIKUTNYA'"></span>
    </div>

    <div class="flex items-center justify-between gap-2">
        <div class="min-w-0">
            <div class="font-display font-extrabold text-4xl text-charcoal-900 leading-none" x-text="v('kode_asal', '???').toUpperCase()"></div>
            <div class="text-xs font-bold text-stone-500 mt-1 truncate" x-text="v('asal', 'Kota asal')"></div>
        </div>
        <div class="flex-1 flex items-center gap-1.5 px-1 text-sunset-500">
            <div class="flex-1 border-t-2 border-dashed border-charcoal-900/40"></div>✈️<div class="flex-1 border-t-2 border-dashed border-charcoal-900/40"></div>
        </div>
        <div class="text-right min-w-0">
            <div class="font-display font-extrabold text-4xl text-sunset-500 leading-none" x-text="v('kode_tujuan', '???').toUpperCase()"></div>
            <div class="text-xs font-bold text-stone-500 mt-1 truncate" x-text="v('tujuan', 'Tujuan')"></div>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 mt-5 pt-4 border-t-2 border-dashed border-charcoal-900/20">
        <div><div class="text-[10px] font-extrabold text-stone-400 tracking-widest">TANGGAL</div><div class="font-display font-extrabold text-sm" x-text="tanggal('berangkat_at')"></div></div>
        <div><div class="text-[10px] font-extrabold text-stone-400 tracking-widest">KUMPUL</div><div class="font-display font-extrabold text-sm" x-text="jam('berangkat_at') + ' WIB'"></div></div>
        <div><div class="text-[10px] font-extrabold text-stone-400 tracking-widest">GATE</div><div class="font-display font-extrabold text-sm" x-text="v('gate', '-')"></div></div>
        <div><div class="text-[10px] font-extrabold text-stone-400 tracking-widest">PENUMPANG</div><div class="font-display font-extrabold text-sm">{{ $penumpang }} orang</div></div>
    </div>

    <div class="mt-4 text-[11px] font-bold text-stone-500 flex flex-wrap gap-x-3">
        <span x-text="'🏁 Pulang: ' + tanggal('pulang_at')"></span>
        <span x-show="v('hitung_dari')" x-text="'⏳ Hitung mundur mulai ' + tanggal('hitung_dari')"></span>
    </div>
    <p class="font-hand text-xl leading-tight mt-2" x-show="v('catatan')" x-text="v('catatan')"></p>
    <div class="font-display font-extrabold text-xs mt-3 text-center text-charcoal-800/70" x-text="'“' + v('judul', 'Judul trip') + '”'"></div>
</div>
