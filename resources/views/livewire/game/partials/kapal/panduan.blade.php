{{-- Tombol & cara main Kapal Hantu: dipakai di lobi & di dalam game. $mata = pandangan 3D --}}
@php
    $tuts = fn (string $t) => '<kbd class="inline-grid place-items-center min-w-[1.9rem] h-[1.9rem] px-1.5 rounded-lg bg-white border-2 border-charcoal-900 shadow-[0_3px_0_#1E1E1E] text-xs font-extrabold text-charcoal-900">' . $t . '</kbd>';
    $KOMPUTER = array_filter([
        [['W', 'A', 'S', 'D'], 'Jalan'],
        $mata ? [['🖱️', '←', '→'], 'Nengok (klik layar dulu)'] : null,
        [['Spasi', 'E'], 'Kerjain misi / perbaiki / pukul gong'],
        [['Spasi'], 'Di dalam misi: tekan atau tahan tombolnya'],
        [['R'], 'Lapor kalau nemu korban'], [['M'], 'Buka peta'], [['H'], 'Buka panduan ini'],
        [['Esc'], $mata ? 'Tutup jendela / lepas mouse' : 'Tutup jendela'],
    ]);
    $PENYUSUP = [[['Q'], 'Singkirkan yang ' . ($mata ? 'ada di depanmu' : 'paling dekat')], [['F'], 'Masuk / keluar jalan rahasia'], [['X'], 'Sabotase, lalu 1 atau 2']];
    $HP = array_filter([['🕹️', 'Lingkaran kiri bawah: jalan'], $mata ? ['👆', 'Geser layar: nengok'] : null, ['✋', 'Pakai: kerjain misi / perbaiki / gong'], ['📢', 'Lapor kalau nemu korban'], ['🗺️', 'Pojok kanan atas: peta'], ['🗡️', 'Penyusup: singkirkan, jalan rahasia 🕳️, sabotase 💥']]);
@endphp
<div class="grid gap-4 lg:grid-cols-2 text-left text-charcoal-900">
    <div>
        <div class="font-display font-extrabold text-base mb-2">🎯 Tujuannya</div>
        <ul class="space-y-1.5 text-sm font-semibold leading-snug">
            <li>⚓ <b>Awak:</b> beresin semua misi (tanda kuning), atau buang semua penyusup lewat voting.</li>
            <li>🗡️ <b>Penyusup:</b> singkirkan awak tanpa ketahuan. Misimu cuma pura-pura.</li>
            <li>📢 <b>Nemu korban?</b> Lapor, diskusi {{ \App\Support\Game\Kapal::WAKTU_DISKUSI }} detik di chat, baru voting dibuka.</li>
            <li>🌊 <b>Air bocor:</b> tambal dua tempat dalam 45 detik, atau penyusup menang.</li>
            @if ($mata)<li>👣 <b>Tepi layar menyala:</b> ada orang dekat yang nggak kelihatan.</li>@endif
        </ul>
    </div>
    <div class="hidden lg:block">
        <div class="font-display font-extrabold text-base mb-2">⌨️ Tombol</div>
        <div class="space-y-1.5">
            @foreach ($KOMPUTER as [$t, $arti])<div class="flex items-center gap-2 text-sm font-semibold"><span class="flex gap-1 w-36 shrink-0">{!! collect($t)->map($tuts)->join('') !!}</span><span>{{ $arti }}</span></div>@endforeach
            <div class="pt-1 text-xs font-extrabold text-[#B32D33]">Khusus penyusup</div>
            @foreach ($PENYUSUP as [$t, $arti])<div class="flex items-center gap-2 text-sm font-semibold"><span class="flex gap-1 w-36 shrink-0">{!! collect($t)->map($tuts)->join('') !!}</span><span>{{ $arti }}</span></div>@endforeach
        </div>
    </div>
    <div class="lg:hidden">
        <div class="font-display font-extrabold text-base mb-2">📱 Tombol</div>
        <div class="space-y-1.5">@foreach ($HP as [$i, $arti])<div class="flex items-center gap-2 text-sm font-semibold"><span class="w-9 h-9 shrink-0 rounded-xl bg-white border-2 border-charcoal-900 grid place-items-center text-lg">{{ $i }}</span><span>{{ $arti }}</span></div>@endforeach</div>
    </div>
</div>
