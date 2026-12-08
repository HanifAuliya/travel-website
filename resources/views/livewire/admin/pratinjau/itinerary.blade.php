{{-- Pratinjau itinerary: kartu per hari, persis seperti di halaman Next Trip.
     Tanpa jarak antar acara supaya kartu satu hari tetap utuh; jarak hanya antar hari (mt-5 di judul hari). --}}
<div>
    <template x-for="(it, i) in daftar" :key="it.id">
        <div>
            {{-- Kartu hari baru dimulai saat tanggalnya berganti --}}
            <template x-if="i === 0 || tanggalSaja(it, 'mulai_at') !== tanggalSaja(daftar[i - 1], 'mulai_at')">
                <div class="bg-white rounded-t-2xl border-2 border-b-0 border-charcoal-900 px-5 pt-4 pb-2 flex items-baseline justify-between gap-2"
                     :class="i > 0 && 'mt-5'">
                    <span class="font-display font-extrabold text-lg" x-text="hariKe(tanggalSaja(it, 'mulai_at')) || 'Tanggal belum diisi'"></span>
                    <span class="text-xs font-bold text-stone-500" x-text="tgl(it, 'mulai_at', '', { weekday: 'long', day: 'numeric', month: 'short' })"></span>
                </div>
            </template>
            <div class="bg-white border-x-2 border-charcoal-900 px-5 py-2"
                 :class="(i === daftar.length - 1 || tanggalSaja(it, 'mulai_at') !== tanggalSaja(daftar[i + 1], 'mulai_at')) && 'border-b-2 rounded-b-2xl pb-4 shadow-[5px_5px_0_#1E1E1E]'">
                <div class="itin-item relative flex gap-3 p-1" data-status="berikutnya" :class="sorot(it)">
                    <span class="itin-ikon relative z-[1] shrink-0 w-10 h-10 rounded-xl bg-cream-100 border-2 border-charcoal-900 flex items-center justify-center text-lg" x-text="t(it, 'ikon', '📍')"></span>
                    <div class="min-w-0 pt-0.5">
                        <div class="text-[11px] font-extrabold text-stone-500 font-mono" x-text="jam(it, 'mulai_at') + (t(it, 'selesai_at') ? '–' + jam(it, 'selesai_at') : '')"></div>
                        <div class="font-bold text-sm text-charcoal-900 leading-snug" x-text="t(it, 'judul', 'Nama acara')"></div>
                        <div class="text-[11px] font-bold text-sage-700" x-show="t(it, 'lokasi')" x-text="'📍 ' + t(it, 'lokasi')"></div>
                        <div class="font-hand text-lg leading-tight text-charcoal-800" x-show="t(it, 'catatan')" x-text="t(it, 'catatan')"></div>
                    </div>
                </div>
            </div>
        </div>
    </template>
    <p x-show="! daftar.length" class="text-sm text-stone-500 text-center">Belum ada acara.</p>
</div>
