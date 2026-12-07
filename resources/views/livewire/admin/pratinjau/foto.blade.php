{{-- Pratinjau galeri "Recap": semua polaroid sesuai urutannya --}}
<div class="columns-2 gap-4 [&>*]:mb-5">
    <template x-for="(it, i) in daftar" :key="it.id">
        <div class="polaroid-card w-full text-left relative break-inside-avoid !p-2" :class="[['rotate-1', '-rotate-1', 'rotate-2', '-rotate-2'][i % 4], sorot(it)]">
            <div class="washi-tape !w-14 !h-4" :class="i % 2 === 0 ? 'washi-tape-sage' : 'washi-tape-sunset'"></div>
            <div class="relative rounded overflow-hidden bg-cream-200 min-h-[70px]">
                <template x-if="gbr(it, 'image')"><img :src="gbr(it, 'image')" alt="" class="w-full h-auto object-cover"></template>
                <template x-if="! gbr(it, 'image')"><div class="h-24 flex items-center justify-center text-3xl">📷</div></template>
                <span class="absolute bottom-1 left-1 px-1.5 rounded text-[9px] font-extrabold bg-charcoal-900/85 text-white" x-text="pil(it, 'tab', 'Kategori')"></span>
            </div>
            <p class="font-hand text-lg text-charcoal-900 font-bold leading-none mt-2" x-text="t(it, 'handnote', 'catatan tangan')"></p>
            <div class="flex justify-between gap-1 text-[9px] font-bold text-stone-500 mt-1">
                <span class="truncate" x-text="t(it, 'title', 'Judul')"></span><span class="truncate" x-text="'📸 ' + t(it, 'credit', '?')"></span>
            </div>
        </div>
    </template>
</div>
