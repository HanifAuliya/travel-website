{{-- Pratinjau baris di "Riwayat Setoran" tracker kas --}}
<div class="struk-kertas instan px-5 pt-6 pb-9 max-w-sm mx-auto rounded-t-lg">
    <div class="text-center text-xs font-bold tracking-[.3em] mb-2">RIWAYAT SETORAN</div>
    <div class="py-1.5 border-b border-dashed border-charcoal-900/20 text-[12px] bg-mustard-300/70 -mx-1 px-1 rounded">
        <div class="struk-baris !my-0">
            <span class="font-bold" x-text="isi('member_id') ? pilihan('member_id') : 'Saldo awal'"></span>
            <span x-text="rupiah('jumlah')"></span>
        </div>
        <div class="opacity-70 text-[11px]" x-text="tanggal('disetor_at') + (v('catatan') ? ' • ' + v('catatan') : '')"></div>
    </div>
    <div class="text-center text-[11px] opacity-60 mt-2">… setoran lainnya …</div>
</div>
