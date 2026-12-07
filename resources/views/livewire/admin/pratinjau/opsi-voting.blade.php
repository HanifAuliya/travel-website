{{-- Pratinjau pilihan voting: dikelompokkan per voting, seperti kartu voting di situs --}}
<div class="space-y-5">
    <template x-for="(it, i) in daftar" :key="it.id">
        <div>
            <template x-if="i === 0 || String(it.poll_id ?? '') !== String(daftar[i - 1].poll_id ?? '')">
                <h3 class="font-display text-base font-extrabold text-charcoal-900 leading-tight bg-cream-50 rounded-t-2xl border-2 border-b-0 border-charcoal-900 px-4 pt-3 pb-1" :class="i > 0 && 'mt-5'" x-text="pil(it, 'poll_id', 'Pilih voting dulu')"></h3>
            </template>
            <div class="bg-cream-50 border-x-2 border-charcoal-900 px-4 py-1.5"
                 :class="(i === daftar.length - 1 || String(it.poll_id ?? '') !== String(daftar[i + 1].poll_id ?? '')) && 'border-b-2 rounded-b-2xl pb-4 shadow-[5px_5px_0_#1E1E1E]'">
                <div class="rounded-xl border-2 border-charcoal-900 bg-white px-3 py-2" :class="sorot(it)">
                    <div class="flex justify-between gap-2 text-sm font-bold">
                        <span x-text="t(it, 'label', 'Pilihan baru')"></span><span class="text-stone-500 whitespace-nowrap" x-text="(it._suara ?? 0) + ' suara'"></span>
                    </div>
                    <div class="text-[11px] text-charcoal-800/80" x-show="t(it, 'keterangan')" x-text="t(it, 'keterangan')"></div>
                </div>
            </div>
        </div>
    </template>
</div>
