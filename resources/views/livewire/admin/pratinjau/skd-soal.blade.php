{{-- Pratinjau soal di halaman Latihan SKD: semua soal di halaman ini, masing-masing dengan pilihan (kunci/skor TKP) dan pembahasan --}}
<div class="space-y-8">
    <template x-for="(it, i) in daftar" :key="it.id">
        <div class="rounded-2xl p-1" :class="sorot(it)"
             x-data="{
                get tkp() { return this.t(this.it, 'subtes') === 'TKP' },
                skor(h) { const m = this.t(this.it, 'skor_tkp').match(new RegExp(h + '\\s*:\\s*([1-5])', 'i')); return m ? +m[1] : null },
                benar(h) { return this.tkp ? this.skor(h) === 5 : this.t(this.it, 'kunci') === h },
             }">
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="px-2.5 py-1 rounded-lg bg-charcoal-900 text-white text-[11px] font-extrabold" x-text="t(it, 'subtes', '?') + ' • ' + t(it, 'kategori', 'Kategori')"></span>
                <span class="text-[11px] font-extrabold" :class="on(it, 'aktif') ? 'text-sage-700' : 'text-sunset-600'" x-text="on(it, 'aktif') ? '● aktif' : '○ nonaktif (tidak keluar)'"></span>
            </div>
            <div class="relative bg-white rounded-2xl p-4 border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] mb-3">
                <p class="text-sm font-semibold text-charcoal-900 leading-relaxed whitespace-pre-line max-h-96 overflow-y-auto" x-html="mat(it, 'pertanyaan') || 'Pertanyaan…'"></p>
            </div>
            <div class="space-y-1.5">
                <template x-for="h in ['A', 'B', 'C', 'D', 'E']" :key="h">
                    <div class="flex items-start gap-2.5 px-2.5 py-1.5 rounded-xl border-2 border-charcoal-900 text-sm"
                         x-show="t(it, 'subtes') !== 'TOEFL' || h < 'D' || t(it, 'opsi_' + h.toLowerCase())"
                         :class="benar(h) ? 'bg-sage-600 text-white' : 'bg-white'">
                        <span class="w-6 h-6 shrink-0 rounded-lg border-2 border-charcoal-900 flex items-center justify-center font-extrabold text-xs bg-cream-100 text-charcoal-900" x-text="h"></span>
                        <span class="flex-1 whitespace-pre-line" x-html="mat(it, 'opsi_' + h.toLowerCase()) || '—'"></span>
                        <span class="text-[11px] font-extrabold whitespace-nowrap" x-show="tkp" x-text="skor(h) ? '+' + skor(h) : '?'"></span>
                        <span class="text-[11px] font-extrabold" x-show="! tkp && benar(h)">✓ kunci</span>
                    </div>
                </template>
            </div>
            <div class="mt-3 bg-cream-50 rounded-2xl p-3 sticker-box text-sm space-y-2" x-show="t(it, 'pembahasan') || t(it, 'trik')">
                <div x-show="t(it, 'pembahasan')">
                    <div class="font-display font-extrabold mb-1">📝 Cara Ngerjain</div>
                    <p class="leading-relaxed whitespace-pre-line" x-html="mat(it, 'pembahasan', true)"></p>
                </div>
                <div x-show="t(it, 'trik')">
                    <div class="font-display font-extrabold mb-1">💡 Trik Cepat</div>
                    <p class="leading-relaxed whitespace-pre-line" x-html="mat(it, 'trik', true)"></p>
                </div>
            </div>
        </div>
    </template>
</div>
