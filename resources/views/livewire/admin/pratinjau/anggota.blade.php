{{-- Pratinjau kartu polaroid anggota (bagian "The Squad") --}}
<div class="max-w-[260px] mx-auto">
    <div class="polaroid-card text-left -rotate-1 relative flex flex-col justify-between">
        <div class="washi-tape"></div>
        <div>
            <div class="relative rounded overflow-hidden aspect-square bg-cream-200 mb-3 border border-charcoal-900/10">
                @if ($gbr['avatar'] ?? null)
                    <img src="{{ $gbr['avatar'] }}" alt="" class="w-full h-full object-cover">
                @else
                    <div class="w-full h-full flex items-center justify-center text-5xl">🙂</div>
                @endif
                <span class="absolute top-2 right-2 px-2 py-0.5 rounded-md text-[11px] font-extrabold border border-charcoal-900 bg-mustard-400" x-text="'#' + dua('urutan')"></span>
            </div>
            <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-cream-200 text-charcoal-900 border border-charcoal-900 mb-1.5" x-text="v('nickname', 'Julukan')"></span>
            <h3 class="font-display text-xl font-extrabold text-charcoal-900" x-text="v('name', 'Nama')"></h3>
            <p class="text-xs text-stone-600 mt-0.5 mb-2.5" x-text="v('habit', 'Kebiasaan…')"></p>
        </div>
        <div class="pt-2 border-t border-dashed border-stone-300">
            <p class="font-hand text-xl text-charcoal-900 font-bold leading-tight" x-text="v('quote', '“quote andalan”')"></p>
        </div>
    </div>
</div>

<div class="mt-5 bg-white rounded-2xl p-4 sticker-box text-sm">
    <div class="text-[10px] font-extrabold tracking-widest text-stone-500 mb-1">SAAT KARTUNYA DIKLIK</div>
    <p class="text-charcoal-800 leading-relaxed whitespace-pre-line" x-text="v('bio', 'Bio belum diisi.')"></p>
    <p class="mt-2 text-xs"><span class="font-extrabold">💡 Fun fact:</span> <span x-text="v('fun_fact', '—')"></span></p>
</div>
