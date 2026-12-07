{{-- Pratinjau Buku Tamu: semua sticky note --}}
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <template x-for="(it, i) in daftar" :key="it.id">
        <div class="rounded-2xl p-4 sticker-box flex flex-col justify-between"
             :class="[it._warna || 'bg-mustard-300', ['-rotate-1', 'rotate-1', 'rotate-2', '-rotate-2'][i % 4], sorot(it)]">
            <div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-charcoal-900 text-white truncate" x-text="t(it, 'title', 'Judul')"></span>
                    <span class="text-[9px] font-bold text-charcoal-800/60 whitespace-nowrap" x-text="it._waktu || 'baru saja'"></span>
                </div>
                <p class="font-hand text-xl text-charcoal-900 font-bold leading-snug mb-2 whitespace-pre-line line-clamp-5" x-text="'“' + t(it, 'message', 'Isi pesan…') + '”'"></p>
            </div>
            <div class="pt-1.5 border-t border-charcoal-900/15 text-[11px] font-extrabold text-charcoal-900" x-text="'— ' + t(it, 'author', '?')"></div>
        </div>
    </template>
</div>
