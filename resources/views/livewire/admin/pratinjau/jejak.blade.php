{{-- Pratinjau popup pin di peta (Peta Jejak & Rencana Tujuan): semua tempat sesuai urutannya --}}
<div class="rounded-xl border-2 border-charcoal-900 bg-[#EFE6D6] p-4 grid grid-cols-2 gap-4"
     style="background-image: radial-gradient(circle at 20% 30%, rgba(74,124,89,.18) 0 18%, transparent 19%), radial-gradient(circle at 80% 70%, rgba(74,124,89,.15) 0 22%, transparent 23%), repeating-linear-gradient(45deg, rgba(30,30,30,.04) 0 2px, transparent 2px 14px)">
    <template x-for="(it, i) in daftar" :key="it.id">
        <div class="bg-white rounded-xl shadow-[3px_4px_0_rgba(30,30,30,.25)] border-2 border-charcoal-900 overflow-hidden relative" :class="sorot(it)">
            <span class="absolute top-1.5 left-1.5 z-[1] w-7 h-7 rounded-full border-2 border-charcoal-900 flex items-center justify-center text-xs shadow-[1px_1px_0_#1E1E1E]"
                  :class="on(it, 'titik_awal') ? 'bg-mustard-400' : 'bg-sunset-500 text-white'" x-text="on(it, 'titik_awal') ? '★' : (i + 1)"></span>
            <div class="p-1.5 pb-2">
                <template x-if="gbr(it, 'foto')"><img :src="gbr(it, 'foto')" alt="" class="w-full h-20 object-cover rounded"></template>
                <template x-if="! gbr(it, 'foto')"><div class="w-full h-20 rounded bg-mustard-400 flex items-center justify-center font-display font-extrabold text-xs px-2 text-center" x-text="t(it, 'nama', 'Nama tempat')"></div></template>
                <div class="px-1 pt-1.5">
                    <div class="text-[9px] font-extrabold uppercase tracking-wider text-sage-600 truncate" x-text="t(it, 'daerah', 'Daerah')"></div>
                    <div class="font-display font-extrabold text-sm text-charcoal-900 leading-tight" x-text="t(it, 'nama', 'Nama tempat')"></div>
                    <p class="font-hand text-base leading-tight text-charcoal-900 mt-0.5 line-clamp-3" x-show="t(it, 'catatan')" x-text="t(it, 'catatan')"></p>
                    <div class="text-[9px] font-mono text-stone-400 mt-0.5" x-text="t(it, 'tanggal_label')"></div>
                </div>
            </div>
        </div>
    </template>
    <p x-show="! daftar.length" class="col-span-2 text-sm text-stone-500 text-center">Belum ada tempat.</p>
</div>
