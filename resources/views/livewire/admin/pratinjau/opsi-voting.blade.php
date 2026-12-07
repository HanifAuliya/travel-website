{{-- Pratinjau pilihan di kartu voting: pilihan lain tetap, pilihan ini disorot --}}
@php
    $semuaOpsi = \App\Models\PollOption::query()->withCount('votes')->orderBy('urutan')->get()
        ->groupBy('poll_id')
        ->map(fn ($g) => $g->map(fn ($o) => ['id' => $o->id, 'label' => $o->label, 'suara' => $o->votes_count])->values());
    $idIni = $editId !== 'baru' ? $editId : null;
@endphp
<div class="bg-cream-50 rounded-2xl p-5 sticker-box -rotate-1"
     x-data="{ semua: @js($semuaOpsi), idIni: @js($idIni) }">
    <h3 class="font-display text-xl font-extrabold text-charcoal-900 leading-tight" x-text="pilihan('poll_id', 'Pilih voting dulu')"></h3>
    <div class="space-y-2.5 mt-4">
        <template x-for="o in (semua[isi('poll_id')] || []).filter((o) => o.id != idIni)" :key="o.id">
            <div class="rounded-xl border-2 border-charcoal-900/30 bg-white px-3 py-2 flex justify-between gap-2 text-sm font-bold text-stone-500">
                <span x-text="o.label"></span><span x-text="o.suara + ' suara'"></span>
            </div>
        </template>
        <div class="rounded-xl border-2 border-charcoal-900 bg-mustard-300 px-3 py-2 shadow-[3px_3px_0_#1E1E1E]">
            <div class="flex justify-between gap-2 text-sm font-extrabold">
                <span x-text="v('label', 'Pilihan baru')"></span><span>✨ ini</span>
            </div>
            <div class="text-[11px] text-charcoal-800/80" x-show="v('keterangan')" x-text="v('keterangan')"></div>
        </div>
    </div>
    <p class="text-[11px] text-stone-500 mt-3">Posisi asli mengikuti angka urutan.</p>
</div>
