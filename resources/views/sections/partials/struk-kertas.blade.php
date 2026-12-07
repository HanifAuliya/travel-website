<div class="lg:col-span-6 max-w-md w-full mx-auto">
    <div class="printer px-5 pt-4 pb-3" x-ref="printer" :class="{ 'mencetak': mencetak }">
        <div class="flex items-center justify-between mb-3">
            <span class="font-display font-extrabold text-xs text-cream-100 tracking-widest">KASIR-8 • THERMAL</span>
            <span class="lampu"></span>
        </div>
        <div class="slot"></div>
    </div>
    <div class="struk-wadah">
        <div class="struk-kertas px-6 pt-7 pb-10" x-ref="kertas">
            <div class="text-center">
                <div class="text-lg font-bold tracking-widest">{{ $receipt->toko }}</div>
                <div class="text-[11px] leading-snug opacity-80">{{ $receipt->alamat }}</div>
                <div class="text-[11px] opacity-80">=====================================</div>
            </div>
            <div class="struk-baris mt-2"><span>No. Struk</span><span>{{ $receipt->nomor }}</span></div>
            <div class="struk-baris"><span>Periode</span><span>{{ $receipt->periode }}</span></div>
            <div class="struk-baris"><span>Kasir</span><span>{{ $receipt->kasir }}</span></div>
            <div class="struk-baris"><span>Pelanggan</span><span>{{ $receipt->jumlah_orang }} orang</span></div>

            <div class="struk-garis"></div>
            <div class="text-center text-xs font-bold tracking-[.3em] mb-1">{{ $estimasi ? 'RENCANA' : 'STATISTIK' }}</div>
            @foreach ($receipt->baris('statistik') as $i => $line)
                <div class="struk-baris" data-baris="statistik-{{ $i + 1 }}"><span class="nama">{{ $line->item }}</span><span class="whitespace-nowrap">{{ $line->qty }} {{ $line->satuan }}</span></div>
            @endforeach

            <div class="struk-garis"></div>
            <div class="text-center text-xs font-bold tracking-[.3em] mb-1">{{ $estimasi ? 'ESTIMASI BIAYA' : 'PENGELUARAN' }}</div>
            @foreach ($receipt->baris('pengeluaran') as $i => $line)
                <div class="struk-baris" data-baris="pengeluaran-{{ $i + 1 }}"><span class="nama">{{ $line->item }}</span><span>{{ $rp($line->harga) }}</span></div>
            @endforeach

            <div class="struk-garis"></div>
            <div class="struk-baris font-bold text-[15px]" data-baris="total"><span>{{ $estimasi ? 'TOTAL ESTIMASI' : 'TOTAL' }}</span><span>{{ $rp($receipt->total()) }}</span></div>
            <div class="struk-baris"><span>Patungan / orang (÷{{ $receipt->jumlah_orang }})</span><span>{{ $rp($receipt->perOrang()) }}</span></div>
            <div class="struk-baris"><span>Kas terkumpul</span><span>{{ $rp($receipt->kasTerkumpul()) }}</span></div>
            @php($sisa = $receipt->sisaKas())
            <div class="struk-baris font-bold" data-baris="sisa"><span>{{ $sisa < 0 ? 'KAS KURANG' : 'SISA KAS' }}</span><span>{{ $rp(abs($sisa)) }}</span></div>
            @if ($nabung = $receipt->nabungPerBulan())
                <div class="struk-baris"><span>Nabung / orang / bulan</span><span>± {{ $rp(ceil($nabung / 1000) * 1000) }}</span></div>
            @endif

            <div class="struk-garis"></div>
            <div class="text-center text-[12px] leading-relaxed">
                <div class="font-bold">{{ $estimasi ? '*** BELUM LUNAS ***' : '*** LUNAS ***' }}</div>
                <div>{!! nl2br(e($receipt->pesan)) !!}</div>
                <div class="barcode h-10 w-4/5 mx-auto mt-3"></div>
                <div class="text-[10px] tracking-[.35em] mt-1">{{ $kode }}</div>
            </div>
        </div>
    </div>
    <div class="flex justify-center mt-5">
        <button type="button" @click="cetak" class="px-4 py-2 rounded-xl bg-white hover:bg-mustard-300 text-charcoal-900 text-xs font-extrabold sticker-box flex items-center gap-1.5">
            <i data-lucide="printer" class="w-4 h-4"></i> Cetak Ulang
        </button>
    </div>
</div>
