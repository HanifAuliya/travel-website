{{-- Pratinjau teks situs: semua teks, masing-masing dengan keterangan bagiannya --}}
<div class="space-y-4">
    <template x-for="(it, i) in daftar" :key="it.id">
        <div class="bg-white rounded-2xl sticker-box p-4 relative" :class="[['-rotate-[0.5deg]', 'rotate-[0.5deg]'][i % 2], sorot(it)]">
            <div class="text-[10px] font-extrabold tracking-widest text-stone-500 mb-1.5" x-text="(it._nama || t(it, 'key', 'Teks situs')).toUpperCase()"></div>
            <p class="font-display text-base font-extrabold text-charcoal-900 leading-snug whitespace-pre-line break-words" x-text="t(it, 'value', '(kosong, situs memakai teks bawaan)')"></p>
        </div>
    </template>
</div>
<p class="text-[11px] text-stone-500 mt-3">Kalau berupa path foto/video, file-nya harus ada di folder <code>public/</code>.</p>
