{{-- Chat room: tombol mengambang + panel. Isinya digambar Alpine (lihat resources/js/components/obrolan-skd.js). --}}
<div wire:ignore x-data="obrolanSkd({ sayaId: @js($sayaId), batas: {{ \App\Livewire\Skd\Obrolan::BATAS_HURUF }} })"
     @keydown.escape.window="buka && bukaTutup()"
     class="fixed right-4 bottom-4 sm:right-6 sm:bottom-6 z-40 flex flex-col items-end gap-3">

    {{-- Panel chat --}}
    <section x-show="buka" x-cloak x-transition.origin.bottom.right
             class="w-[min(22rem,calc(100vw-2rem))] h-[min(28rem,70vh)] flex flex-col bg-cream-50 rounded-2xl border-2 border-charcoal-900 shadow-[5px_5px_0_#1E1E1E] overflow-hidden"
             aria-label="Chat room">
        <header class="flex items-center justify-between px-4 py-2.5 bg-mustard-300 border-b-2 border-charcoal-900">
            <div class="font-display font-extrabold text-charcoal-900">💬 Chat Room</div>
            <button type="button" @click="bukaTutup()" class="w-8 h-8 rounded-lg border-2 border-charcoal-900 bg-white font-extrabold hover:bg-cream-200" aria-label="Tutup chat">✕</button>
        </header>

        <div x-ref="daftar" class="flex-1 overflow-y-auto px-3 py-3 space-y-2.5">
            <p x-show="! pesan.length" class="text-center font-hand text-xl text-stone-500 mt-10">Belum ada obrolan.<br>Sapa yang lain dulu 👋</p>
            <template x-for="p in pesan" :key="p.id">
                <div class="flex items-end gap-2" :class="punyaSaya(p) && 'flex-row-reverse'">
                    <span class="w-8 h-8 shrink-0 rounded-full border-2 border-charcoal-900 bg-cream-200 overflow-hidden inline-flex items-center justify-center text-base">
                        <template x-if="p.foto"><img :src="p.foto" :alt="p.nama" class="w-full h-full object-cover"></template>
                        <template x-if="! p.foto"><span x-text="p.emoji"></span></template>
                    </span>
                    <div class="max-w-[75%]">
                        <div class="text-[10px] font-extrabold text-stone-500 mb-0.5" :class="punyaSaya(p) && 'text-right'">
                            <span x-text="punyaSaya(p) ? 'Kamu' : p.nama"></span> · <span x-text="p.jam"></span>
                        </div>
                        <div class="px-3 py-2 rounded-2xl border-2 border-charcoal-900 text-sm font-semibold text-charcoal-900 break-words"
                             :class="punyaSaya(p) ? 'bg-sunset-400 rounded-br-md' : 'bg-white rounded-bl-md'" x-text="p.isi"></div>
                    </div>
                </div>
            </template>
        </div>

        <div class="border-t-2 border-charcoal-900 bg-white px-3 pt-2 pb-3">
            @if ($sayaId)
                <div class="flex gap-1.5 overflow-x-auto pb-2 -mx-1 px-1">
                    @foreach (['😂', '🔥', '😭', 'Gas! 🚀', 'Bentar…', 'Susah woy', 'GG 🏆'] as $cepat)
                        <button type="button" @click="kirim(@js($cepat))" class="shrink-0 px-2.5 py-1 rounded-full border-2 border-charcoal-900 bg-cream-100 hover:bg-mustard-300 text-xs font-bold">{{ $cepat }}</button>
                    @endforeach
                </div>
                <form @submit.prevent="kirim()" class="flex gap-2">
                    <input x-ref="ketik" x-model="teks" :maxlength="batas" type="text" placeholder="Ketik pesan…" aria-label="Pesan chat" autocomplete="off"
                           class="flex-1 min-w-0 rounded-xl border-2 border-charcoal-900 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sunset-500">
                    <button type="submit" :disabled="! teks.trim()" class="px-3.5 rounded-xl bg-charcoal-900 text-white font-extrabold border-2 border-charcoal-900 hover:bg-sage-600 disabled:opacity-40" aria-label="Kirim">➤</button>
                </form>
            @else
                <p class="text-xs font-bold text-stone-500 text-center py-2">Masuk room dulu buat ikut ngobrol.</p>
            @endif
        </div>
    </section>

    {{-- Intip pesan baru saat chat tertutup --}}
    <button type="button" x-show="intip && ! buka" x-cloak x-transition @click="bukaTutup()"
            class="max-w-[16rem] text-left px-3 py-2 rounded-2xl rounded-br-md bg-white border-2 border-charcoal-900 shadow-[3px_3px_0_#1E1E1E] text-sm">
        <span class="font-extrabold" x-text="intip?.nama"></span>: <span class="font-semibold" x-text="intip?.isi"></span>
    </button>

    {{-- Tombol buka chat --}}
    <button type="button" @click="bukaTutup()" :aria-expanded="buka"
            class="relative w-14 h-14 rounded-full bg-sunset-500 hover:bg-sunset-600 text-white text-2xl border-2 border-charcoal-900 shadow-[3px_3px_0_#1E1E1E] -rotate-3 transition-transform hover:rotate-0"
            :aria-label="buka ? 'Tutup chat' : 'Buka chat'">
        <span x-text="buka ? '✕' : '💬'">💬</span>
        <span x-show="belumDibaca > 0" x-cloak x-text="belumDibaca > 9 ? '9+' : belumDibaca"
              class="absolute -top-1.5 -right-1.5 min-w-6 h-6 px-1 rounded-full bg-mustard-400 text-charcoal-900 text-xs font-extrabold border-2 border-charcoal-900 flex items-center justify-center"></span>
    </button>
</div>
