{{-- Pratinjau polaroid di galeri "Recap" --}}
<div class="max-w-[280px] mx-auto">
    <div class="polaroid-card w-full text-left -rotate-1 relative">
        <div class="washi-tape washi-tape-sage"></div>
        <div class="relative rounded overflow-hidden bg-cream-200 min-h-[160px]">
            @if ($gbr['image'] ?? null)
                <img src="{{ $gbr['image'] }}" alt="" class="w-full h-auto object-cover">
            @else
                <div class="h-40 flex items-center justify-center text-4xl">📷</div>
            @endif
            <span class="absolute bottom-2 left-2 px-2.5 py-0.5 rounded-md text-[10px] font-extrabold bg-charcoal-900/85 text-white" x-text="pilihan('tab', 'Kategori')"></span>
        </div>
        <div class="pt-3 px-1">
            <p class="font-hand text-2xl text-charcoal-900 font-bold leading-none mb-1" x-text="v('handnote', 'catatan tangan')"></p>
            <div class="flex items-center justify-between gap-2 text-[11px] font-bold text-stone-500 mt-1.5">
                <span x-text="v('title', 'Judul foto')"></span>
                <span x-text="'📸 ' + v('credit', '?')"></span>
            </div>
        </div>
    </div>
</div>

<div class="mt-5 bg-white rounded-2xl p-4 sticker-box text-sm">
    <div class="text-[10px] font-extrabold tracking-widest text-stone-500 mb-1">SAAT FOTONYA DIBUKA</div>
    <div class="flex flex-wrap gap-x-3 text-[11px] font-bold text-stone-500 mb-1">
        <span x-show="v('tempat')" x-text="'📍 ' + v('tempat')"></span>
        <span x-text="'🗓️ ' + v('date_label', '—')"></span>
    </div>
    <p class="text-charcoal-800 leading-relaxed whitespace-pre-line" x-text="v('story', 'Ceritanya belum diisi.')"></p>
</div>
