{{-- Pratinjau satu tugas di checklist persiapan (sobekan tiket) --}}
<div class="bg-white/80 rounded-2xl sticker-box p-5">
    <div class="text-[10px] font-extrabold tracking-widest text-stone-500 mb-3">✅ CHECKLIST PERSIAPAN</div>
    <label class="cek-item flex items-center gap-2.5 px-3 py-2 rounded-xl bg-white border-2 border-charcoal-900 text-sm font-semibold">
        <input type="checkbox" :checked="on('done')" disabled class="accent-sunset-500">
        <span :class="on('done') && 'line-through text-stone-400'" x-text="v('label', 'Tugasnya apa?')"></span>
    </label>
    <p class="text-[11px] text-stone-500 mt-3" x-text="'Urutan ke-' + v('urutan', '?') + '. Semua anggota bisa mencentang dari halaman Next Trip.'"></p>
</div>
