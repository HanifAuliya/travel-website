{{-- Satu kartu Habisin! ($id; $ukuran: mini|kecil|sedang|besar; $tutup = tampak belakang). Gaya ada di app.css (.kartu…). --}}
@php
    $ukuranKelas = ['mini' => 'kartu-mini', 'kecil' => 'kartu-kecil', 'besar' => 'kartu-besar'][$ukuran ?? 'sedang'] ?? '';
@endphp
@if ($tutup ?? false)
    <div class="kartu kartu-belakang {{ $ukuranKelas }}" aria-hidden="true">
        <div class="belakang-stiker"><span>🃏</span><b>Habisin!</b></div>
    </div>
@else
    @php
        $k = \App\Support\Game\Habisin::kartu($id);
        $aksiKartu = \App\Support\Game\Habisin::AKSI[$k['nilai']] ?? null;
        $warnaKartu = $k['warna'] ? \App\Support\Game\Habisin::WARNA[$k['warna']] : null;
        $label = $aksiKartu[0] ?? $k['nilai'];
        $lencana = $warnaKartu[1] ?? '🎨';
        // Di stiker: angka besar; kartu aksi pakai ikon/nilai + nama aksinya
        [$besar, $ikon, $nama] = match ($k['nilai']) {
            'lompat' => [null, '⏭️', 'LOMPAT'],
            'balik' => [null, '🔁', 'BALIK'],
            'tambah2' => ['+2', null, 'AMBIL 2'],
            'bebas' => [null, '🌈', 'BEBAS'],
            'bebas4' => ['+4', null, 'BEBAS'],
            default => [$k['nilai'], null, null],
        };
    @endphp
    <div class="kartu {{ $ukuranKelas }} {{ $k['warna'] ? 'kw-' . $k['warna'] : 'kartu-bebas' }}"
         role="img" aria-label="{{ $warnaKartu ? $warnaKartu[0] . ' ' : '' }}{{ $aksiKartu[2] ?? $k['nilai'] }}">
        <span class="kartu-pojok atas">{{ $label }}<i>{{ $lencana }}</i></span>
        <div class="kartu-stiker">
            <span class="kartu-lencana">{{ $lencana }}</span>
            @if ($besar !== null)<span class="nilai">{{ $besar }}</span>@endif
            @if ($ikon)<span class="ikon">{{ $ikon }}</span>@endif
            @if ($nama)<span class="nama-aksi">{{ $nama }}</span>@endif
        </div>
        <span class="kartu-pojok bawah">{{ $label }}<i>{{ $lencana }}</i></span>
    </div>
@endif
