{{-- Pratinjau satu acara di itinerary jam per jam --}}
<div class="bg-white rounded-2xl sticker-box p-5">
    <div class="text-[10px] font-extrabold tracking-widest text-stone-500 mb-3" x-text="'HARI ' + tanggal('mulai_at').toUpperCase()"></div>
    <ol class="space-y-4">
        <li class="itin-item relative flex gap-3" data-status="berikutnya">
            <span class="itin-ikon relative z-[1] shrink-0 w-10 h-10 rounded-xl bg-cream-100 border-2 border-charcoal-900 flex items-center justify-center text-lg" x-text="v('ikon', '📍')"></span>
            <div class="min-w-0 pt-0.5">
                <div class="text-[11px] font-extrabold text-stone-500 font-mono" x-text="jam('mulai_at') + (v('selesai_at') ? '–' + jam('selesai_at') : '')"></div>
                <div class="font-bold text-sm text-charcoal-900 leading-snug" x-text="v('judul', 'Nama acara')"></div>
                <div class="text-[11px] font-bold text-sage-700" x-show="v('lokasi')" x-text="'📍 ' + v('lokasi')"></div>
                <div class="font-hand text-lg leading-tight text-charcoal-800" x-show="v('catatan')" x-text="v('catatan')"></div>
            </div>
        </li>
    </ol>
    <p class="text-[11px] text-stone-500 mt-4">Jam mengikuti zona waktu tujuan trip. Saat trip berjalan, acara yang sedang berlangsung disorot oranye.</p>
</div>
