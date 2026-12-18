{{-- Panel chat di samping papan (layar lebar). Isinya digambar Alpine: resources/js/components/obrolan-panel.js --}}
<div wire:ignore data-obrolan-panel x-data="obrolanPanel({ sayaId: @js($sayaId), batas: {{ $batas }} })"
     class="relative bg-white rounded-3xl border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] flex flex-col h-[24rem] lg:h-full lg:min-h-[14rem] overflow-hidden">
    <div class="flex items-center justify-between px-4 pt-3 pb-2 border-b-2 border-charcoal-900/10">
        <h3 class="font-display font-extrabold">{{ $judul ?? '💬 Obrolan room' }}</h3>
        <span class="text-[11px] font-bold text-stone-400" x-text="pesan.length ? pesan.length + ' pesan' : ''"></span>
    </div>
    <div x-ref="daftar" class="flex-1 min-h-0 overflow-y-auto px-3 py-2 space-y-1.5" aria-live="polite">
        <p x-show="! pesan.length" class="text-sm font-semibold text-stone-400 text-center py-6">{{ $kosong ?? 'Belum ada obrolan.' }}</p>
        <template x-for="p in pesan" :key="p.id">
            <div class="flex items-end gap-1.5 chat-panel-masuk" :class="punyaSaya(p) && 'flex-row-reverse'">
                <span class="w-7 h-7 shrink-0 rounded-full border-2 border-charcoal-900 bg-cream-200 overflow-hidden inline-flex items-center justify-center text-sm">
                    <template x-if="p.foto"><img :src="p.foto" :alt="p.nama" class="w-full h-full object-cover"></template>
                    <template x-if="! p.foto"><span x-text="p.emoji"></span></template>
                </span>
                <div class="max-w-[78%] rounded-2xl px-2.5 py-1 border-2 border-charcoal-900 text-sm"
                     :class="punyaSaya(p) ? 'bg-sunset-500 text-white rounded-br-sm' : 'bg-cream-100 rounded-bl-sm'">
                    <div x-show="! punyaSaya(p)" class="text-[10px] font-extrabold text-sage-700 leading-tight" x-text="p.nama"></div>
                    <span class="font-semibold break-words" x-text="p.isi"></span>
                    <span class="text-[10px] font-bold ml-1" :class="punyaSaya(p) ? 'text-white/70' : 'text-stone-400'" x-text="p.jam"></span>
                </div>
            </div>
        </template>
    </div>
    @if ($sayaId && ! ($bolehTulis ?? true))
        <p class="mx-3 mb-3 mt-2 rounded-full bg-charcoal-900 text-white text-xs font-extrabold text-center px-3 py-2">🔑 Juru Kunci cuma boleh baca, nggak boleh ikut diskusi 🤐</p>
    @elseif ($sayaId)
        <div class="px-3 pb-3 pt-2 border-t-2 border-charcoal-900/10">
<div x-data="{ kunci: null, t: null, cek() { this.kunci = window.kunciChatKapal?.() ?? null }, init() { this.cek(); this.t = setInterval(() => this.cek(), 400) }, destroy() { clearInterval(this.t) } }">
            <p x-show="kunci" x-cloak class="rounded-full bg-charcoal-900 text-white text-xs font-extrabold text-center px-3 py-2" x-text="kunci"></p>
            <div x-show="! kunci">
            <div class="flex gap-1.5 overflow-x-auto pb-2 -mx-1 px-1 [scrollbar-width:none]">
                @foreach ($cepat as $tombolCepat)
                    <button type="button" @click="kirim(@js($tombolCepat))" class="shrink-0 px-2 py-0.5 rounded-full border-2 border-charcoal-900 bg-white hover:bg-mustard-300 text-xs font-bold">{{ $tombolCepat }}</button>
                @endforeach
            </div>
            <form @submit.prevent="kirim()" class="flex gap-2">
                <input x-model="teks" :maxlength="batas" type="text" placeholder="Ketik pesan…" aria-label="Pesan obrolan" autocomplete="off"
                       class="flex-1 min-w-0 rounded-full border-2 border-charcoal-900 bg-white px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sunset-500">
                <button type="submit" :disabled="! teks.trim()" class="w-10 shrink-0 rounded-full bg-charcoal-900 text-white font-extrabold border-2 border-charcoal-900 hover:bg-sage-600 disabled:opacity-40" aria-label="Kirim">➤</button>
            </form>
            </div>
            </div>
        </div>
    @endif
</div>
