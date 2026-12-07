{{-- Pratinjau "Momen Receh": semua kartu momen di latar gelap --}}
<div class="bg-charcoal-900 rounded-2xl p-4 pt-6 space-y-7">
    <template x-for="(it, i) in daftar" :key="it.id">
        <article class="text-charcoal-900 rounded-2xl p-4 pt-6 sticker-box relative"
                 :class="[['bg-cream-50', 'bg-mustard-300', 'bg-white', 'bg-sunset-400/30'][i % 4], ['-rotate-2', 'rotate-1', '-rotate-1', 'rotate-2'][i % 4], sorot(it)]">
            <div class="washi-tape" :class="['', 'washi-tape-sage', 'washi-tape-sunset'][i % 3]"></div>
            <div class="absolute -top-4 -right-2 w-11 h-11 rounded-full bg-white border-2 border-charcoal-900 flex items-center justify-center text-2xl shadow-[2px_2px_0_#1E1E1E] rotate-6" x-text="t(it, 'ikon', '🤣')"></div>
            <span class="inline-block px-2 py-0.5 rounded-md bg-charcoal-900 text-white text-[10px] font-extrabold tracking-wider" x-text="t(it, 'day_label', 'HARI KE-?')"></span>
            <h3 class="font-display text-lg font-extrabold leading-tight mt-2 pr-6" x-text="t(it, 'title', 'Judul momen')"></h3>
            <p class="text-xs text-charcoal-800/90 mt-1.5 leading-relaxed line-clamp-4" x-text="t(it, 'description')"></p>
            <div class="flex items-center gap-2 mt-3 pt-2 border-t-2 border-dashed border-charcoal-900/20">
                <template x-if="konteks.avatar?.[it.member_id]"><img :src="konteks.avatar[it.member_id]" alt="" class="w-7 h-7 rounded-full object-cover border-2 border-charcoal-900"></template>
                <template x-if="! konteks.avatar?.[it.member_id]"><span class="w-7 h-7 rounded-full bg-charcoal-900 text-white flex items-center justify-center font-bold text-sm">?</span></template>
                <span class="font-hand text-lg font-bold leading-none" x-text="'Tersangka: ' + (konteks.avatar?.[it.member_id] ? pil(it, 'member_id') : 'belum ada yang ngaku')"></span>
            </div>
        </article>
    </template>
</div>
