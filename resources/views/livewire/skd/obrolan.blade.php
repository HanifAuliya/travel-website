{{-- Chat room gaya komentar live (Latihan SKD & ruangan Game): pesan mengapung di layar lalu hilang sendiri, tanpa panel.
     Isinya digambar Alpine (lihat resources/js/components/obrolan-skd.js). --}}
<div wire:ignore x-data="obrolanSkd({ sayaId: @js($sayaId), batas: {{ $batas ?? \App\Livewire\Skd\Obrolan::BATAS_HURUF }} })"
     @keydown.escape.window="ketik && bukaTutup()">

    {{-- Pesan yang mengapung --}}
    <div class="fixed left-3 sm:left-6 top-24 sm:top-28 z-40 flex flex-col items-start gap-2 pointer-events-none w-[min(20rem,calc(100vw-1.5rem))]" aria-live="polite">
        <template x-for="p in apung" :key="p.id">
            <div class="chat-apung flex items-center gap-2 max-w-full" :style="`--miring:${p.miring}deg; margin-left:${p.geser}px`">
                <span class="w-8 h-8 shrink-0 rounded-full border-2 border-charcoal-900 bg-cream-200 overflow-hidden inline-flex items-center justify-center text-base shadow-[2px_2px_0_#1E1E1E]">
                    <template x-if="p.foto"><img :src="p.foto" :alt="p.nama" class="w-full h-full object-cover"></template>
                    <template x-if="! p.foto"><span x-text="p.emoji"></span></template>
                </span>
                <p class="min-w-0 text-sm font-semibold text-charcoal-900 break-words chat-apung-teks">
                    <b class="font-extrabold" :class="punyaSaya(p) ? 'text-sunset-600' : 'text-sage-700'" x-text="(punyaSaya(p) ? 'Kamu' : p.nama) + ' '"></b><span x-text="p.isi"></span>
                </p>
            </div>
        </template>
    </div>

    {{-- Kolom ketik --}}
    @if ($sayaId)
        <div x-show="ketik" x-cloak x-transition.opacity
             class="fixed right-20 sm:right-24 bottom-4 sm:bottom-6 z-40 w-[min(22rem,calc(100vw-6rem))]">
<div x-data="{ kunci: null, t: null, cek() { this.kunci = window.kunciChatKapal?.() ?? null }, init() { this.cek(); this.t = setInterval(() => this.cek(), 400) }, destroy() { clearInterval(this.t) } }">
            <p x-show="kunci" x-cloak class="rounded-full bg-charcoal-900 text-white text-xs font-extrabold text-center px-3 py-2" x-text="kunci"></p>
            <div x-show="! kunci">
            <div class="flex flex-wrap gap-1.5 pb-2 justify-end">
                @foreach ($cepat ?? ['😂', '🔥', '😭', 'Gas! 🚀', 'Bentar…', 'Susah woy', 'GG 🏆'] as $tombolCepat)
                    <button type="button" @click="kirim(@js($tombolCepat))" class="shrink-0 px-2.5 py-1 rounded-full border-2 border-charcoal-900 bg-white/90 hover:bg-mustard-300 text-xs font-bold shadow-[2px_2px_0_#1E1E1E]">{{ $tombolCepat }}</button>
                @endforeach
            </div>
            <form @submit.prevent="kirim()" class="flex gap-2">
                <input x-ref="ketik" x-model="teks" :maxlength="batas" type="text" placeholder="Ketik, langsung nongol di layar…" aria-label="Pesan chat" autocomplete="off"
                       class="flex-1 min-w-0 rounded-full border-2 border-charcoal-900 bg-white px-4 py-2.5 text-sm shadow-[3px_3px_0_#1E1E1E] focus:outline-none focus:ring-2 focus:ring-sunset-500">
                <button type="submit" :disabled="! teks.trim()" class="w-11 shrink-0 rounded-full bg-charcoal-900 text-white font-extrabold border-2 border-charcoal-900 hover:bg-sage-600 disabled:opacity-40" aria-label="Kirim">➤</button>
            </form>
            </div>
            </div>
        </div>
    @endif

    {{-- Tombol chat --}}
    <button type="button" @click="bukaTutup()" :aria-expanded="ketik"
            class="fixed right-4 bottom-4 sm:right-6 sm:bottom-6 z-40 w-14 h-14 rounded-full bg-sunset-500 hover:bg-sunset-600 text-white text-2xl border-2 border-charcoal-900 shadow-[3px_3px_0_#1E1E1E] -rotate-3 transition-transform hover:rotate-0"
            :aria-label="ketik ? 'Tutup kolom chat' : 'Ketik chat'">
        <span x-text="ketik ? '✕' : '💬'">💬</span>
    </button>
</div>
