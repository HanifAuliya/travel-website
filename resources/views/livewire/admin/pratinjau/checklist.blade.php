{{-- Pratinjau checklist persiapan: semua tugas sesuai urutannya --}}
<div class="bg-white/80 rounded-2xl sticker-box p-5">
    <div class="text-[10px] font-extrabold tracking-widest text-stone-500 mb-3">✅ CHECKLIST PERSIAPAN</div>
    <div class="space-y-2">
        <template x-for="(it, i) in daftar" :key="it.id">
            <label class="cek-item flex items-center gap-2.5 px-3 py-2 rounded-xl bg-white border-2 border-charcoal-900 text-sm font-semibold" :class="sorot(it)">
                <input type="checkbox" :checked="on(it, 'done')" disabled class="accent-sunset-500">
                <span :class="on(it, 'done') && 'line-through text-stone-400'" x-text="t(it, 'label', 'Tugasnya apa?')"></span>
            </label>
        </template>
    </div>
    <p x-show="! daftar.length" class="text-sm text-stone-500 text-center">Belum ada tugas.</p>
</div>
