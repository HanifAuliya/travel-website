{{-- Pratinjau soal di halaman Latihan SKD: kartu soal, pilihan (kunci/skor TKP), lalu pembahasan --}}
<div x-data="{
        get tkp() { return this.v('subtes') === 'TKP' },
        skor(h) { const m = this.v('skor_tkp').match(new RegExp(h + '\\s*:\\s*([1-5])', 'i')); return m ? +m[1] : null },
        benar(h) { return this.tkp ? this.skor(h) === 5 : this.v('kunci') === h },
     }">
    <div class="flex items-center justify-between gap-2 mb-3">
        <span class="px-2.5 py-1 rounded-lg bg-charcoal-900 text-white text-[11px] font-extrabold" x-text="v('subtes', '?') + ' • ' + v('kategori', 'Kategori')"></span>
        <span class="text-[11px] font-extrabold" :class="on('aktif') ? 'text-sage-700' : 'text-sunset-600'" x-text="on('aktif') ? '● aktif' : '○ nonaktif (tidak keluar)'"></span>
    </div>

    <div class="relative bg-white rounded-2xl p-5 border-2 border-charcoal-900 shadow-[5px_5px_0_#1E1E1E] -rotate-[0.4deg] mb-5">
        <div class="washi-tape washi-tape-sunset"></div>
        <p class="text-base font-semibold text-charcoal-900 leading-relaxed whitespace-pre-line" x-html="mat('pertanyaan') || 'Pertanyaan…'"></p>
    </div>

    <div class="space-y-2">
        <template x-for="h in ['A', 'B', 'C', 'D', 'E']" :key="h">
            <div class="flex items-start gap-3 px-3 py-2 rounded-xl border-2 border-charcoal-900 text-sm"
                 :class="benar(h) ? 'bg-sage-600 text-white' : 'bg-white'">
                <span class="w-7 h-7 shrink-0 rounded-lg border-2 border-charcoal-900 flex items-center justify-center font-extrabold bg-cream-100 text-charcoal-900" x-text="h"></span>
                <span class="flex-1 pt-0.5 whitespace-pre-line" x-html="mat('opsi_' + h.toLowerCase()) || '—'"></span>
                <span class="text-[11px] font-extrabold pt-1 whitespace-nowrap" x-show="tkp" x-text="skor(h) ? '+' + skor(h) : '?'"></span>
                <span class="text-[11px] font-extrabold pt-1" x-show="! tkp && benar(h)">✓ kunci</span>
            </div>
        </template>
    </div>

    <div class="mt-5 bg-cream-50 rounded-2xl p-4 sticker-box text-sm space-y-3" x-show="v('pembahasan') || v('trik')">
        <div x-show="v('pembahasan')">
            <div class="font-display font-extrabold mb-1">📝 Cara Ngerjain</div>
            <p class="leading-relaxed whitespace-pre-line" x-html="mat('pembahasan', true)"></p>
        </div>
        <div x-show="v('trik')">
            <div class="font-display font-extrabold mb-1">💡 Trik Cepat</div>
            <p class="leading-relaxed whitespace-pre-line" x-html="mat('trik', true)"></p>
        </div>
    </div>
</div>
