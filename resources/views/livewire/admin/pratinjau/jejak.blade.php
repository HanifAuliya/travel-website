{{-- Pratinjau popup pin di peta (Peta Jejak & Rencana Tujuan) --}}
<div class="relative rounded-xl overflow-hidden border-2 border-charcoal-900 bg-[#EFE6D6] p-6 pb-14"
     style="background-image: radial-gradient(circle at 20% 30%, rgba(74,124,89,.18) 0 18%, transparent 19%), radial-gradient(circle at 80% 70%, rgba(74,124,89,.15) 0 22%, transparent 23%), repeating-linear-gradient(45deg, rgba(30,30,30,.04) 0 2px, transparent 2px 14px)">
    <div class="max-w-[240px] mx-auto bg-white rounded-xl shadow-[4px_5px_0_rgba(30,30,30,.25)] border-2 border-charcoal-900 overflow-hidden relative">
        <div class="p-2 pb-3">
            @if ($gbr['foto'] ?? null)
                <img src="{{ $gbr['foto'] }}" alt="" class="w-full h-32 object-cover rounded">
            @else
                <div class="w-full h-32 rounded bg-mustard-400 flex items-center justify-center font-display font-extrabold text-sm px-3 text-center" x-text="v('nama', 'Nama tempat')"></div>
            @endif
            <div class="px-1 pt-2">
                <div class="text-[10px] font-extrabold uppercase tracking-wider text-sage-600" x-text="v('daerah', 'Daerah')"></div>
                <div class="font-display font-extrabold text-base text-charcoal-900 leading-tight" x-text="v('nama', 'Nama tempat')"></div>
                <p class="font-hand text-lg leading-tight text-charcoal-900 mt-1" x-show="v('catatan')" x-text="v('catatan')"></p>
                <div class="text-[10px] font-mono text-stone-400 mt-1" x-text="v('tanggal_label')"></div>
            </div>
        </div>
    </div>
    <div class="absolute left-1/2 bottom-3 -translate-x-1/2 flex flex-col items-center">
        <span class="w-9 h-9 rounded-full border-2 border-charcoal-900 flex items-center justify-center text-base shadow-[2px_2px_0_#1E1E1E]"
              :class="on('titik_awal') ? 'bg-mustard-400' : 'bg-sunset-500 text-white'" x-text="on('titik_awal') ? '★' : '📍'"></span>
        <span class="text-[10px] font-mono text-charcoal-800/70 mt-1" x-text="v('lat', '?') + ', ' + v('lng', '?')"></span>
    </div>
</div>
