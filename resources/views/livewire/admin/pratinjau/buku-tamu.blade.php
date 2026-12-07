{{-- Pratinjau sticky note di Buku Tamu --}}
<div class="max-w-sm mx-auto bg-mustard-300 rounded-2xl p-5 sticker-box -rotate-1 flex flex-col justify-between">
    <div>
        <div class="flex items-center justify-between gap-2 mb-2">
            <span class="px-2.5 py-0.5 rounded-md text-[11px] font-extrabold bg-charcoal-900 text-white" x-text="v('title', 'Judul')"></span>
            <span class="text-[10px] font-bold text-charcoal-800/60 whitespace-nowrap">baru saja</span>
        </div>
        <p class="font-hand text-2xl text-charcoal-900 font-bold leading-snug mb-3 whitespace-pre-line" x-text="'“' + v('message', 'Isi pesan…') + '”'"></p>
    </div>
    <div class="pt-2 border-t border-charcoal-900/15 flex items-center justify-between text-xs font-extrabold text-charcoal-900">
        <span x-text="'— ' + v('author', '?')"></span>
        <span class="text-[10px] uppercase tracking-wider text-charcoal-800/60">Sticky Note</span>
    </div>
</div>
