{{-- Pratinjau "Riwayat Setoran" di tracker kas: terbaru di atas --}}
<div class="struk-kertas instan px-5 pt-6 pb-9 max-w-sm mx-auto rounded-t-lg">
    <div class="text-center text-xs font-bold tracking-[.3em] mb-2">RIWAYAT SETORAN</div>
    <template x-for="(it, i) in daftar" :key="it.id">
        <div class="py-1.5 border-b border-dashed border-charcoal-900/20 text-[12px] -mx-1 px-1" :class="sorot(it)">
            <div class="struk-baris !my-0">
                <span class="font-bold" x-text="it.member_id ? pil(it, 'member_id') : 'Saldo awal'"></span>
                <span x-text="rupiah(it, 'jumlah')"></span>
            </div>
            <div class="opacity-70 text-[11px]" x-text="tgl(it, 'disetor_at') + (t(it, 'catatan') ? ' • ' + t(it, 'catatan') : '')"></div>
        </div>
    </template>
    <p x-show="! daftar.length" class="text-center text-[11px] opacity-60">Belum ada setoran.</p>
</div>
