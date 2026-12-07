{{-- Pratinjau kartu voting: semua voting beserta pilihannya --}}
<div class="space-y-5">
    <template x-for="(it, i) in daftar" :key="it.id">
        <div class="bg-cream-50 rounded-2xl p-4 sticker-box relative" :class="[['-rotate-1', 'rotate-1'][i % 2], sorot(it)]">
            <span x-show="on(it, 'ditutup')" class="absolute -top-3 right-4 px-2 py-0.5 rounded-lg text-[10px] font-extrabold bg-charcoal-900 text-white rotate-3">🔒 DITUTUP</span>
            <span x-show="! on(it, 'ditutup') && ! it.trip_id" class="absolute -top-3 right-4 px-2 py-0.5 rounded-lg text-[10px] font-extrabold bg-mustard-400 border-2 border-charcoal-900 rotate-3">UMUM</span>
            <h3 class="font-display text-lg font-extrabold text-charcoal-900 leading-tight" x-text="t(it, 'pertanyaan', 'Pertanyaannya apa?')"></h3>
            <p class="text-xs text-charcoal-800/75 mt-1" x-show="t(it, 'deskripsi')" x-text="t(it, 'deskripsi')"></p>
            <div class="space-y-2 mt-3" x-data="{ get opsi() { return this.konteks.opsi?.[this.it.id] ?? [] }, get total() { return this.opsi.reduce((s, o) => s + o.suara, 0) } }">
                <template x-for="(o, j) in opsi" :key="j">
                    <div class="relative rounded-xl border-2 border-charcoal-900 bg-white overflow-hidden px-3 py-1.5">
                        <div class="absolute inset-y-0 left-0 bg-mustard-300/70" :style="'width:' + (total ? Math.round(o.suara / total * 100) : 0) + '%'"></div>
                        <div class="relative flex justify-between gap-2 text-sm font-bold"><span x-text="o.label"></span><span x-text="o.suara + ' suara'"></span></div>
                    </div>
                </template>
                <p x-show="! opsi.length" class="text-xs text-stone-500 italic">Pilihan jawabannya ditambah dari menu <b>Pilihan Voting</b>.</p>
            </div>
        </div>
    </template>
</div>
