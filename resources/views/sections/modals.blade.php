{{-- ==================== MODAL DETAIL ANGGOTA ==================== --}}
@php
    $membersJson = $members->mapWithKeys(fn ($m) => [$m->id => [
        'no' => str_pad($m->urutan, 2, '0', STR_PAD_LEFT),
        'name' => $m->name, 'nickname' => $m->nickname, 'habit' => $m->habit, 'bio' => $m->bio,
        'quote' => $m->quote, 'funFact' => $m->fun_fact, 'avatar' => $m->avatarUrl(),
    ]]);
@endphp
<div x-data="memberModal(@js($membersJson))" @buka-anggota.window="buka($event.detail.id)" @keydown.escape.window="tutup">
    <div x-cloak x-show="open" x-transition.opacity @click.self="tutup"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-charcoal-950/75 backdrop-blur-sm" role="dialog" aria-modal="true">
        <div class="bg-cream-50 rounded-3xl max-w-md w-full overflow-hidden sticker-box relative" x-show="open" x-transition.scale.95>
            <button type="button" @click="tutup" class="absolute top-3 right-3 z-20 w-9 h-9 rounded-full bg-white hover:bg-sunset-500 hover:text-white border-2 border-charcoal-900 flex items-center justify-center transition-colors" aria-label="Tutup">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>

            <div class="bg-sage-600 h-24 border-b-2 border-charcoal-900 relative">
                <span class="absolute bottom-2 right-4 font-hand text-xl text-mustard-300 font-bold" x-text="m && `Personel #${m.no}`"></span>
            </div>

            <div class="px-6 pb-7 -mt-12 relative">
                <div class="w-24 h-24 rounded-2xl overflow-hidden border-2 border-charcoal-900 shadow-md bg-white mb-3 -rotate-2">
                    <img :src="m?.avatar" :alt="m?.name" class="w-full h-full object-cover">
                </div>
                <span class="inline-block px-3 py-1 rounded-full text-xs font-extrabold bg-mustard-400 text-charcoal-900 border-2 border-charcoal-900 mb-2" x-text="m?.nickname"></span>
                <h3 class="font-display text-2xl sm:text-3xl font-extrabold text-charcoal-900" x-text="m?.name"></h3>
                <p class="text-xs font-bold text-sunset-600 mt-0.5 mb-3" x-text="m && `✨ Kebiasaan: ${m.habit}`"></p>
                <p class="text-sm text-charcoal-800 leading-relaxed mb-4" x-text="m?.bio"></p>
                <div class="bg-white rounded-2xl p-4 border-2 border-charcoal-900 space-y-2">
                    <div class="text-[11px] font-extrabold uppercase tracking-wider text-stone-400">Quotes Khas Pas Trip:</div>
                    <p class="font-hand text-2xl text-charcoal-900 font-bold leading-snug" x-text="m?.quote"></p>
                    <div class="pt-2 border-t border-cream-300 text-xs text-charcoal-800">
                        <span class="font-extrabold text-sage-700">Fun Fact:</span> <span x-text="m?.funFact"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ==================== TOAST NOTIFIKASI ==================== --}}
<div x-data="{ show: false, pesan: '', t: null }"
     @toast.window="pesan = $event.detail.pesan; show = true; clearTimeout(t); t = setTimeout(() => show = false, 2800)"
     x-cloak x-show="show" x-transition:enter-start="opacity-0 translate-y-6" x-transition:leave-end="opacity-0 translate-y-6"
     class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 transition-all duration-300 bg-charcoal-900 text-white px-5 py-3 rounded-2xl border-2 border-mustard-400 shadow-xl text-xs sm:text-sm font-bold flex items-center gap-2"
     role="status" aria-live="polite">
    <span>✨</span><span x-text="pesan"></span>
</div>
