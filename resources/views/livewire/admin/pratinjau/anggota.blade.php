{{-- Pratinjau "The Squad": semua kartu polaroid anggota --}}
<div class="grid grid-cols-2 gap-4">
    <template x-for="(it, i) in daftar" :key="it.id">
        <div class="polaroid-card text-left relative flex flex-col justify-between !p-2.5" :class="[['-rotate-2', 'rotate-1', '-rotate-1', 'rotate-2'][i % 4], sorot(it)]">
            <div class="washi-tape !w-14 !h-4" :class="['', 'washi-tape-sage', 'washi-tape-sunset'][i % 3]"></div>
            <div>
                <div class="relative rounded overflow-hidden aspect-square bg-cream-200 mb-2 border border-charcoal-900/10">
                    <template x-if="gbr(it, 'avatar')"><img :src="gbr(it, 'avatar')" alt="" class="w-full h-full object-cover"></template>
                    <span class="absolute top-1.5 right-1.5 px-1.5 rounded text-[10px] font-extrabold border border-charcoal-900 bg-mustard-400" x-text="'#' + dua(it, 'urutan')"></span>
                </div>
                <span class="inline-block px-2 rounded-full text-[10px] font-extrabold bg-cream-200 border border-charcoal-900 mb-1 max-w-full truncate" x-text="t(it, 'nickname', 'Julukan')"></span>
                <h3 class="font-display text-base font-extrabold text-charcoal-900 leading-tight" x-text="t(it, 'name', 'Nama')"></h3>
                <p class="text-[10px] text-stone-600 mt-0.5 mb-1.5 line-clamp-2" x-text="t(it, 'habit')"></p>
            </div>
            <p class="pt-1.5 border-t border-dashed border-stone-300 font-hand text-base text-charcoal-900 font-bold leading-tight line-clamp-3" x-text="t(it, 'quote')"></p>
        </div>
    </template>
</div>
