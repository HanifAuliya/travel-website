{{-- Pratinjau "8 Kepala Awards": semua amplop, ditampilkan sisi pemenangnya --}}
<div class="grid grid-cols-2 gap-4">
    <template x-for="(it, i) in daftar" :key="it.id">
        <div class="rounded-2xl sticker-box p-3 text-center flex flex-col items-center"
             :class="[['bg-mustard-300', 'bg-sunset-400/40', 'bg-sage-500 text-white', 'bg-cream-50'][i % 4], ['-rotate-1', 'rotate-1'][i % 2], sorot(it)]">
            <div class="self-stretch flex justify-between text-[9px] font-extrabold tracking-[.15em] opacity-70">
                <span x-text="'#' + dua(it, 'urutan')"></span><span x-text="t(it, 'ikon', '🏆')" class="text-base leading-none"></span>
            </div>
            <div class="w-14 h-14 rounded-full overflow-hidden border-2 border-charcoal-900 bg-white mt-1 shadow-[2px_2px_0_#1E1E1E] shrink-0">
                <template x-if="konteks.avatar?.[it.member_id]"><img :src="konteks.avatar[it.member_id]" alt="" class="w-full h-full object-cover"></template>
            </div>
            <div class="font-display font-extrabold text-base mt-1.5 leading-none" x-text="pil(it, 'member_id', 'Pemenang?')"></div>
            <div class="mt-1 px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-charcoal-900 text-white max-w-full truncate" x-text="'🏆 ' + t(it, 'kategori', 'Kategori')"></div>
            <p class="font-hand text-base leading-tight font-bold mt-1.5 line-clamp-3" x-text="'“' + t(it, 'alasan', '…') + '”'"></p>
        </div>
    </template>
</div>
