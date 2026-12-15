{{-- Satu kartu Habisin! ($id; $ukuran: kecil|sedang|besar; $tutup = tampak belakang) --}}
@php
    $ukuranKelas = ['mini' => 'kartu-mini', 'kecil' => 'kartu-kecil', 'besar' => 'kartu-besar'][$ukuran ?? 'sedang'] ?? '';
@endphp
@if ($tutup ?? false)
    <div class="kartu kartu-belakang {{ $ukuranKelas }}" aria-hidden="true"></div>
@else
    @php
        $k = \App\Support\Game\Habisin::kartu($id);
        $aksiKartu = \App\Support\Game\Habisin::AKSI[$k['nilai']] ?? null;
        $warnaKartu = $k['warna'] ? \App\Support\Game\Habisin::WARNA[$k['warna']] : null;
        $label = $aksiKartu[0] ?? $k['nilai'];
        $teksWarna = ['sambal' => 'text-sunset-600', 'daun' => 'text-sage-700', 'mentari' => 'text-[#B7791F]', 'ombak' => 'text-[#2F5F8F]'][$k['warna']] ?? 'text-charcoal-900';
    @endphp
    <div class="kartu {{ $ukuranKelas }} {{ $warnaKartu ? $warnaKartu[2] : 'kartu-bebas' }}"
         role="img" aria-label="{{ $warnaKartu ? $warnaKartu[0] . ' ' : '' }}{{ $aksiKartu[2] ?? $k['nilai'] }}">
        <span class="kartu-selotip"></span>
        <span class="kartu-pojok atas">{{ $label }}</span>
        <div class="kartu-stiker">
            <span class="simbol">{{ $warnaKartu[1] ?? '🎨' }}</span>
            <span class="nilai {{ $teksWarna }}">{{ $label }}</span>
            @if ($aksiKartu)<span class="simbol">{{ $aksiKartu[1] }}</span>@endif
        </div>
        <span class="kartu-pojok bawah">{{ $label }}</span>
    </div>
@endif
