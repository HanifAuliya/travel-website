{{-- ==================== STRUK TRIP ==================== --}}
@php
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
    $kode = collect(str_split(str_pad(strtoupper(preg_replace('/[^A-Z0-9]/i', '', $receipt->nomor)), 12, '8'), 4))->implode('-');
    $anotasi = collect($receipt->anotasi ?? []);
    $estimasi = $receipt->isEstimasi();
@endphp
<section id="{{ $estimasi ? 'biaya' : 'struk' }}" class="py-16 sm:py-24 px-4 sm:px-8 border-b-2 border-charcoal-900 overflow-hidden" x-data="struk">
    <div class="max-w-6xl mx-auto">
        <div class="text-center mb-10 reveal">
            <span class="inline-block px-3.5 py-1 rounded-full bg-mustard-400 text-charcoal-900 font-display font-extrabold text-xs border-2 border-charcoal-900 mb-3 rotate-1">
                {{ $estimasi ? '🧾 DRAF BENDAHARA • BELUM FINAL' : '🧾 JEJAK TERAKHIR KITA • STRUK RESMI' }}
            </span>
            <h2 class="font-display text-3xl sm:text-5xl font-extrabold text-charcoal-900">
                {{ $estimasi ? 'Estimasi Biaya' : 'Struk Trip' }} <span class="text-sunset-500">{{ $receipt->judul }}</span>
            </h2>
            <p class="text-charcoal-800/80 text-sm sm:text-base mt-2 max-w-xl mx-auto">
                @if ($estimasi)
                    Hitungan kasar biaya trip berikutnya, biar nabungnya kebayang dari sekarang. Angka bisa berubah, semangat nabungnya jangan.
                @else
                    Ini dia catatan perjalanan terakhir kita bareng-bareng. Dari bensin, tiket, sampai jajan yang nggak penting, semua tercatat di sini. Plus hitungan patungannya, biar nggak ada yang ngutang diam-diam.
                @endif
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch">
            @foreach (['kiri', 'kanan'] as $sisi)
                @if ($sisi === 'kanan')
                    @include('sections.partials.struk-kertas')
                @endif
                <div class="hidden lg:block lg:col-span-3 relative {{ $sisi === 'kiri' ? 'order-first' : '' }}" x-ref="anotasi_{{ $sisi }}">
                    @foreach ($anotasi->values() as $i => $a)
                        @continue(($a['sisi'] ?? 'kiri') !== $sisi)
                        <p class="anotasi absolute {{ $sisi === 'kiri' ? 'right-0 text-right' : 'left-0' }} {{ ['-rotate-2', 'rotate-2', '-rotate-1', 'rotate-1'][$i % 4] }}"
                           style="color: {{ ['#E85332', '#396145'][$i % 2] }}; max-width: 100%" data-target="{{ $a['baris'] }}">
                            {{ $sisi === 'kiri' ? $a['teks'] . ' →' : '← ' . $a['teks'] }}
                        </p>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
</section>
