{{-- Wabah Bersin, Rebutan Kursi, Rebut Galon & Babak Gugur — dunia 3D di resources/js/components/arena*.js (wire:ignore selama satu permainan); hasil & chat dirender di sini --}}
@php
    $U = \App\Models\GameRoom::JENIS[$room->jenis][4];
    $game = $room->jenis;
    $data = $room->data ?? [];
    $selesai = $room->status === 'selesai';
    $fase = $room->fase;
    $ids = $data['ikut'] ?? [];
    $tim = $game === 'galon' ? ($data['tim'] ?? []) : [];
    $ikut = in_array($saya->id, $ids, true);
    $orang = fn ($id) => $pemain->firstWhere('id', $id);
    $hasil = $data['hasil'] ?? null;
    $isiSekarang = $U::keadaan($room->id);
    $warnaTim = [1 => '#E8483F', 2 => '#2F7DE1'];
    $sayaTim = $tim[$saya->id] ?? null;
    $sayaPilek = ($data['pilek'] ?? null) === $saya->id;

    if ($ikut && ! $selesai) {
        $status = ['fase' => $fase, 'sisa' => max(0, round(now()->diffInMilliseconds($U::batas($room), false) / 1000, 1))];
        $config = [
            'game' => $game, 'saya' => $saya->id, 'token' => $U::token($room, $saya->id), 'url' => route('game.arena.gerak'), 'fase' => $fase,
            'ukuran' => $U::UKURAN, 'halangan' => $U::HALANGAN,
            'awal' => (object) collect($ids)->mapWithKeys(fn ($id) => [$id => [$isiSekarang['p'][$id]['x'] ?? 5, $isiSekarang['p'][$id]['z'] ?? 5, $isiSekarang['p'][$id]['a'] ?? 0]])->all(),
            'orang' => (object) collect($ids)->mapWithKeys(function ($id) use ($hewan, $orang, $tokoh, $tim, $warnaTim) {
                $k = $orang($id) ? $tokoh($orang($id)) : ['foto' => null, 'emoji' => '🙂'];

                return [$id => ['nama' => $orang($id)?->nama ?? '?', 'hewan' => $hewan($orang($id)), 'foto' => $k['foto'], 'emoji' => $k['emoji'], 'tim' => $tim[$id] ?? 0, 'warna' => $warnaTim[$tim[$id] ?? 0] ?? null]];
            })->all(),
        ] + match ($game) {
            'wabah' => ['masker' => $U::MASKER, 'jarak' => $U::JARAK, 'ngebut' => $U::NGEBUT],
            'kursi' => ['tengah' => $U::TENGAH, 'luar' => $U::LUAR, 'lintas' => $U::LINTAS, 'putar' => $U::PUTAR, 'urutan' => $ids],
            'gugur' => ['babak' => $U::BABAK, 'jumlah' => count($ids), 'tengah' => $U::TENGAH, 'garis' => $U::GARIS, 'baris' => $U::BARIS, 'ujung' => $U::UJUNG, 'noleh' => $U::NOLEH, 'jembatan' => $U::JEMBATAN, 'lantaiKotak' => $U::LANTAI,
                'petakWarna' => $U::PETAK_WARNA, 'bolong' => $U::LAMA_BOLONG, 'petakRuntuh' => $U::PETAK_RUNTUH, 'retak' => $U::RETAK, 'dorong' => $U::DORONG],
            'galon' => ['rak' => $U::RAK, 'kurungan' => $U::KURUNGAN, 'zona' => $U::ZONA, 'ngebut' => $U::NGEBUT],
        };
    }
    $caraMain = [
        'wabah' => [
            ['🤧', 'Satu orang pilek. Dekati yang sehat, hadap ke dia, lalu pencet HACHOO! Semburannya ke arah depan dan ada ancang-ancang sebentar.'],
            ['🏃', 'Yang kena langsung ikut pilek dan ikut ngejar. Makin lama makin ramai!'],
            ['💨', 'Yang sehat punya Ngebut 1,2 detik, bisa dipakai lagi tiap 8 detik. Bersin nggak nembus lemari, jadi ngumpet di baliknya.'],
            ['😷', 'Ambil masker: kebal satu kali bersin. Kotak biru di peta kecil = masker.'],
            ['🏆', 'Sehat terakhir menang. Kalau 3 menit habis, semua yang masih sehat menang. Kalau semua ketularan, si pilek pertama yang menang.'],
        ],
        'kursi' => [
            ['🟢', 'Lampu hijau: semua muter otomatis mengelilingi kursi. Kursinya selalu kurang satu.'],
            ['🟡', 'Lampu kuning cuma tipuan. Jangan kecele!'],
            ['🔴', 'Lampu MERAH: talinya turun, lari ke kursi kosong dan pencet DUDUK.'],
            ['🦵', 'Kursinya beroda! Tendang kursi kosong biar meluncur menjauh dari temanmu.'],
            ['🏆', 'Yang nggak kebagian gugur. Lanjut terus sampai sisa satu juara.'],
        ],
        'gugur' => [
            ['🐱', 'Kucing Melek: lari ke garis akhir selagi kucingnya tidur (hijau). Begitu dia noleh (merah), lepas stikmu dan DIAM. Yang gerak terpental!'],
            ['🍪', 'Jembatan Biskuit: tiap baris ada satu biskuit rapuh. Kalau retak, cepat mundur atau pindah. Telat berarti jatuh dan ulang dari awal, nyawamu 3. Biskuit yang terbukti aman ditandai hijau, dan harus sampai garis akhir di seberang.'],
            ['🎨', 'Lantai Warna: lari ke warna yang disebut sebelum lantai lainnya jatuh. Makin lama makin cepat.'],
            ['🧱', 'Lantai Runtuh: ubin yang kamu injak ambruk sebentar lagi. Jalan terus!'],
            ['🥊', 'Final Dorong: ringnya makin kecil. Dekati lawan, pencet Dorong. Bisa juga dipakai di Lantai Warna & Lantai Runtuh.'],
            ['🍿', 'Kalah = gugur dan nonton dari tribun. Tetap bisa Sorak dan chat.'],
            ['🏆', 'Sisa satu orang = juara. Kalau tinggal berdua, langsung final.'],
        ],
        'galon' => [
            ['💧', 'Tiap tim punya 3 galon. Lari ke rak lawan, sentuh galonnya, lalu bawa pulang ke rakmu. Galon di rakmu juga bisa dicuri balik, jadi tetap dijaga!'],
            ['😈', 'Yang bawa galon nggak bisa ditangkap, tapi bisa direbut: dekati, pencet Rebut! Galonnya langsung pindah ke tanganmu. Habis ngerebut, sebentar kamu nggak bisa direbut balik.'],
            ['🥴', 'Bawa galon jalannya lambat dan oleng. Kalau ada teman yang mengawal di dekatmu, jadi lebih cepat dan stabil.'],
            ['🫴', 'Lawan yang masuk wilayahmu tanpa bawa galon bisa ditangkap: dekati, pencet Tangkap. Dia dikurung!'],
            ['🔓', 'Teman dikurung? Datangi kurungannya di wilayah lawan buat bebasin. Kalau nggak, bebas sendiri setelah 25 detik.'],
            ['🏆', 'Bikin galon lawan HABIS = langsung menang. Kalau 5 menit habis duluan, tim yang galonnya paling banyak menang.'],
        ],
    ][$game];
    $kontrol = ['wabah' => 'Spasi buat bersin / ngebut', 'kursi' => 'Spasi buat duduk, Shift buat nendang', 'galon' => 'Spasi buat nangkep / ngerebut, Shift buat ngebut', 'gugur' => 'Spasi buat dorong, Shift buat joget'][$game];
    [$latar, $ajakan] = ['wabah' => ['bg-[#4E8F2E]', 'Siap, jaga jarak!'], 'kursi' => ['bg-[#5B4A9E]', 'Siap rebutan!'], 'galon' => ['bg-[#1C6FB8]', 'Siap nyolong galon!'], 'gugur' => ['bg-[#C23A32]', 'Siap, jangan gugur!']][$game];
    $siap = match ($game) {
        'wabah' => $sayaPilek ? ['Kamu yang pilek! 🤧', 'Kejar mereka dan bersinin semuanya'] : ['Kamu sehat 😊', ($orang($data['pilek'] ?? 0)?->nama ?? 'Seseorang') . ' lagi pilek. Jauh-jauh!'],
        'gugur' => ['Siap-siap, 5 babak! 🏆', 'Yang kalah gugur jadi penonton'],
        'kursi' => ['Siap-siap muter 🪑', 'Tunggu lampu MERAH, baru rebutan'],
        'galon' => ['Kamu Tim ' . ($U::TIM[$sayaTim] ?? '') . ' 💧', 'Curi galon lawan, jaga galon sendiri'],
    };
    $avatar = fn ($p) => ['k' => $tokoh($p), 'ukuran' => 'w-7 h-7 text-sm'];
@endphp

<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_19rem] lg:gap-5 lg:items-start">
<div class="min-w-0">

<div class="flex flex-wrap items-center gap-2 mb-3">
    @foreach ($tim ? [1, 2] : [0] as $t)
        <div class="{{ $t ? 'text-white' : 'bg-white' }} rounded-xl border-2 border-charcoal-900 pl-2.5 pr-1.5 py-1 flex items-center gap-1.5" @if ($t) style="background: {{ $warnaTim[$t] }}" @endif>
            <span class="text-xs font-extrabold">{{ $t ? $U::TIM[$t] : '🏃' }}</span>
            @foreach (collect($ids)->filter(fn ($id) => ! $t || ($tim[$id] ?? 0) === $t)->map($orang)->filter() as $p)
                <span title="{{ $p->nama }}" @class(['rounded-full', 'ring-2 ring-[#E0A100]' => $p->id === $saya->id, 'opacity-40' => $p->keluar])>@include('livewire.skd.partials.avatar', $avatar($p))</span>
            @endforeach
        </div>
    @endforeach
    <div wire:ignore wire:key="ar-cara-{{ $data['mulai_at'] ?? '' }}" class="ml-auto" x-data="{ buka: false, kunci: '{{ $game }}-cara-{{ $room->id }}', tutup() { this.buka = false; localStorage.setItem(this.kunci, 1) } }"
         x-init="buka = ! localStorage.getItem(kunci) && {{ $selesai ? 'false' : 'true' }}" @keydown.escape.window="tutup()">
        <button type="button" @click="buka = true" class="px-3 py-1.5 rounded-xl bg-white text-sm font-extrabold border-2 border-charcoal-900 shadow-[2px_2px_0_#1E1E1E]">❓ Cara main</button>
        <template x-teleport="body">
            <div x-show="buka" x-cloak x-transition.opacity class="fixed inset-0 z-[80] bg-black/60 grid place-items-center p-4" @click.self="tutup()">
                <div x-show="buka" x-transition.scale.90 class="w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-3xl bg-cream-50 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] p-6">
                    <h2 class="font-display text-3xl font-extrabold text-center">Cara main {{ $namaGame }}</h2>
                    <ul class="mt-5 space-y-3 text-sm font-semibold">
                        @foreach ($caraMain as [$ikon, $teks])
                            <li class="flex gap-3 items-start"><span class="shrink-0 text-2xl leading-none">{{ $ikon }}</span><span>{{ $teks }}</span></li>
                        @endforeach
                    </ul>
                    <p class="mt-4 text-xs font-bold text-stone-600">Komputer: WASD / panah buat jalan, {{ $kontrol }}. HP: stik di kiri bawah, tombol di kanan bawah.</p>
                    <button type="button" @click="tutup()" class="mt-5 w-full py-3 rounded-2xl {{ $latar }} text-white font-display font-extrabold text-lg border-2 border-charcoal-900 shadow-[0_5px_0_#1E1E1E] active:translate-y-1 active:shadow-[0_1px_0_#1E1E1E]">{{ $ajakan }}</button>
                </div>
            </div>
        </template>
    </div>
</div>

<div class="panggung-umpet relative -mx-3 sm:-mx-5 lg:mx-0 rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden {{ $latar }}">
    @if ($selesai)
        @php
            $menang = $room->isi('pemenang');
            $juara = collect($data['pemenang_ids'] ?? [])->map($orang)->filter();
            $catatan = collect($hasil['catatan'] ?? []);
            $nama = $juara->pluck('nama')->join(', ', ' & ');
            $judul = $juara->isEmpty() ? ($menang === 'seri' ? 'Seri!' : 'Nggak ada yang menang') : match (true) {
                $game === 'galon' => 'Tim ' . $U::TIM[(int) $menang] . ' menang!',
                $menang === 'pilek' => "Semua ketularan! $nama menang 🤧",
                $menang === 'sehat' => "$nama tetap sehat!",
                default => "$nama juaranya!",
            };
            $ket = match ($game) {
                'galon' => 'Galon: Merah ' . ($hasil['skor'][1] ?? 0) . ' – ' . ($hasil['skor'][2] ?? 0) . ' Biru',
                'gugur' => 'Bertahan dari ' . count($ids) . ' orang, ' . ($hasil['babak'] ?? 1) . ' babak',
                'kursi' => ($hasil['babak'] ?? 0) . ' babak rebutan',
                default => ($orang($hasil['awal'] ?? 0)?->nama ?? '?') . ' yang pertama pilek',
            };
            $daftar = [
                'wabah' => [['tular', '🤧', 'Paling banyak nularin', ' orang'], ['tahan', '🏃', 'Paling lama sehat', ' dtk'], ['masker', '😷', 'Kolektor masker', '×'], ['bersin', '💦', 'Paling sering bersin', '×']],
                'kursi' => [['tendang', '🦵', 'Tukang tendang kursi', '×'], ['duduk', '🪑', 'Paling sering dapat kursi', '×']],
                'gugur' => [['jatuhin', '😈', 'Paling tega', ' orang dijatuhin'], ['dorong', '🫸', 'Tukang dorong', '×'], ['basah', '🍪', 'Langganan biskuit rapuh', '×'], ['joget', '🕺', 'Paling banyak gaya', '×']],
                'galon' => [['curi', '💧', 'Maling galon terbaik', ' galon'], ['rebut', '😈', 'Tukang rebut', '× ngerebut'], ['tangkap', '🫴', 'Penjaga paling galak', ' tangkapan'], ['bebas', '🔓', 'Pahlawan pembebas', '×']],
            ][$game];
            $gelar = collect($daftar)->map(function ($g) use ($catatan, $orang) {
                $n = $catatan->max($g[0]);

                return $n > 0 ? [$g[1], $g[2], $orang($catatan->search(fn ($c) => $c[$g[0]] === $n))?->nama, $n . $g[3]] : null;
            })->filter(fn ($g) => $g && $g[2]);
            if ($game === 'kursi' && ($cepat = $catatan->pluck('cepat')->filter(fn ($n) => $n !== null)->min()) !== null) {
                $gelar->push(['⚡', 'Duduk paling cepat', $orang($catatan->search(fn ($c) => $c['cepat'] === $cepat))?->nama, $cepat . ' dtk']);
            }
        @endphp
        <div class="absolute inset-0 overflow-y-auto text-white" @if ($game === 'galon') style="background: {{ ['1' => '#C23A32', '2' => '#1C6FB8'][$menang] ?? '#2B2D3A' }}" @endif @if ($juara->isNotEmpty()) x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + r.height / 3) }, 300)" @endif>
            <div class="min-h-full grid place-items-center text-center p-5">
                <div class="w-full max-w-lg">
                    <div class="flex flex-wrap justify-center gap-3 mb-3">
                        @foreach ($juara as $j)
                            <div class="juara-umpet">@include('livewire.skd.partials.avatar', ['k' => $tokoh($j), 'ukuran' => 'w-16 h-16 sm:w-20 sm:h-20 text-3xl'])</div>
                        @endforeach
                    </div>
                    <h2 class="font-display text-3xl sm:text-4xl font-extrabold">{{ $judul }}</h2>
                    <p class="mt-1 text-sm font-bold">{{ $ket }}</p>
                    @if (in_array($game, ['kursi', 'gugur'], true))
                        <ol class="mt-4 space-y-1.5 text-left">
                            @foreach (collect($hasil['urutan'] ?? [])->map($orang)->filter() as $p)
                                <li class="flex items-center gap-3 rounded-xl bg-white text-charcoal-900 border-2 border-charcoal-900 px-3 py-1.5">
                                    <span class="font-display font-extrabold w-5">{{ $loop->iteration }}</span>
                                    @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-8 h-8 text-base'])
                                    <span class="flex-1 font-bold">{{ $p->nama }}</span>
                                    <span class="text-xs font-bold text-stone-600">{{ $game === 'kursi' ? 'dapat ' . ($catatan[$p->id]['duduk'] ?? 0) . ' kursi' : (($b = $catatan[$p->id]['gugur'] ?? null) ? 'gugur di ' . (array_column($U::BABAK, 0)[$b - 1] ?? '?') : 'bertahan 🏆') }}</span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                    <ul class="mt-3 space-y-1.5 text-sm font-bold text-left">
                        @foreach ($gelar as [$ikon, $judulGelar, $siapa, $n])
                            <li class="flex items-center gap-2 rounded-xl bg-black/30 px-3 py-1.5"><span>{{ $ikon }}</span><span class="flex-1">{{ $judulGelar }}</span><span>{{ $siapa }} ({{ $n }})</span></li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @elseif (! $ikut)
        <div class="absolute inset-0 grid place-items-center text-center p-6 text-white">
            <p class="font-display text-2xl font-extrabold">Lagi seru, tunggu permainan berikutnya ya 🍿</p>
        </div>
    @else
        <div id="arena-status" hidden data-s="{{ json_encode($status) }}"></div>
        <div wire:ignore wire:key="ar-dunia-{{ $data['mulai_at'] }}" class="absolute inset-0 select-none" x-data="arenaLari(@js($config))">
            <div class="absolute inset-0"><canvas x-ref="kanvas" class="block w-full h-full touch-none" aria-label="Arena 3D {{ $namaGame }}"></canvas></div>
            <div class="bingkai-bos" :class="fase === 'main' && info.bahaya && 'lihat'"></div>

            <div class="absolute top-2 sm:top-3 inset-x-2 sm:inset-x-3 flex items-start justify-between gap-2 pointer-events-none">
                <div>
                    <div class="inline-block rounded-2xl border-2 border-charcoal-900 px-2.5 sm:px-3 py-1.5 font-display font-extrabold text-sm sm:text-lg transition-colors" :class="info.bahaya ? 'bg-[#FFD12E] text-charcoal-900' : 'bg-white text-charcoal-900'" x-text="info.kiri || '…'"></div>
                    @if ($game !== 'kursi')
                        <canvas x-ref="peta" width="{{ $U::UKURAN[0] * 10 }}" height="{{ $U::UKURAN[1] * 10 }}" class="mt-2 block w-28 sm:w-44 rounded-xl border-2 border-charcoal-900" aria-label="Peta kecil"></canvas>
                    @endif
                </div>
                <div class="flex items-stretch rounded-2xl border-2 border-charcoal-900 overflow-hidden text-white font-display font-extrabold tabular-nums shrink-0 text-base sm:text-xl">
                    @if ($game === 'galon')
                        <div class="px-2.5 sm:px-3 py-1.5" style="background: {{ $warnaTim[1] }}" aria-label="Galon Tim Merah">💧<span x-text="info.skor?.[1] ?? 0"></span></div>
                    @endif
                    @if ($game === 'gugur')
                        <div class="px-2.5 sm:px-3 py-1.5 bg-charcoal-900" x-text="info.waktu ?? '–'" aria-label="Sisa waktu babak"></div>
                    @elseif ($game !== 'kursi')
                        <div class="px-2.5 sm:px-3 py-1.5" :class="sisa <= 20 && fase === 'main' ? 'bg-[#FFD666] text-charcoal-900' : 'bg-charcoal-900'" x-text="`${Math.floor(sisa / 60)}:${String(sisa % 60).padStart(2, '0')}`" aria-label="Sisa waktu"></div>
                    @endif
                    @if ($game === 'galon')
                        <div class="px-2.5 sm:px-3 py-1.5" style="background: {{ $warnaTim[2] }}" aria-label="Galon Tim Biru">💧<span x-text="info.skor?.[2] ?? 0"></span></div>
                    @else
                        <div class="px-2.5 sm:px-3 py-1.5 bg-[#1F7F78]" aria-label="{{ ['kursi' => 'Kursi kosong', 'gugur' => 'Masih bertahan'][$game] ?? 'Masih sehat' }}" x-text="info.angka"></div>
                    @endif
                </div>
            </div>

            <div class="absolute top-28 sm:top-16 inset-x-3 {{ $game === 'kursi' ? '' : 'pl-28 sm:pl-0' }} text-center pointer-events-none">
                <template x-if="pesan"><div class="pesan-umpet inline-block rounded-2xl border-2 border-charcoal-900 px-3 sm:px-4 py-2 font-display font-extrabold text-sm sm:text-lg text-charcoal-900" :class="{ 'bg-[#8CE99A]': nada === 'bagus', 'bg-[#FF9D92]': nada === 'jelek', 'bg-white': nada === 'info' }" x-text="pesan"></div></template>
            </div>

            @if ($game === 'gugur')
                <template x-if="fase === 'main' && info.kartu">
                    <div class="absolute inset-x-0 top-[22%] text-center pointer-events-none px-4">
                        <div class="pesan-umpet inline-block max-w-md rounded-3xl bg-white text-charcoal-900 border-2 border-charcoal-900 shadow-[5px_5px_0_#1E1E1E] px-6 py-4">
                            <p class="inline-block rounded-lg bg-[#C23A32] text-white px-3 py-0.5 text-xs font-extrabold tracking-wide" x-text="info.kartu.no"></p>
                            <p class="mt-1 font-display font-extrabold text-2xl sm:text-3xl"><span x-text="info.kartu.ikon"></span> <span x-text="info.kartu.nama"></span></p>
                            <p class="mt-1 text-sm font-bold" x-text="info.kartu.ket"></p>
                            <p class="mt-1 font-display font-extrabold text-4xl tabular-nums" x-text="info.kartu.sisa"></p>
                        </div>
                    </div>
                </template>
                <template x-if="fase === 'main' && info.target">
                    <div class="absolute inset-x-0 bottom-36 sm:bottom-6 text-center pointer-events-none">
                        <span class="inline-block rounded-2xl border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] px-5 py-2 font-display font-extrabold text-2xl sm:text-3xl text-charcoal-900" :style="`background: ${info.target.warna}`" x-text="info.target.nama + (info.target.sisa ? ' ' + info.target.sisa : '!')"></span>
                    </div>
                </template>
            @endif

            <div x-show="fase === 'siap'" x-transition.opacity.duration.400ms class="absolute inset-x-0 top-1/3 text-center pointer-events-none">
                <div class="inline-block mx-4 rounded-3xl text-white border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] px-6 py-4 {{ $sayaTim ? '' : $latar }}" @if ($sayaTim) style="background: {{ $warnaTim[$sayaTim] }}" @endif>
                    <p class="font-display font-extrabold text-xl">{{ $siap[0] }}</p>
                    <p class="font-display font-extrabold text-5xl tabular-nums" x-text="sisa"></p>
                    <p class="text-sm font-bold">{{ $siap[1] }}</p>
                </div>
            </div>

            <div x-ref="stik" @pointerdown.prevent="stikMulai($event)" @pointermove="stikGerak($event)" @pointerup="stikLepas()" @pointercancel="stikLepas()"
                 class="absolute left-4 bottom-4 w-28 h-28 rounded-full bg-charcoal-900/30 border-2 border-white/60 touch-none lg:opacity-60">
                <div class="absolute left-1/2 top-1/2 w-12 h-12 -ml-6 -mt-6 rounded-full bg-white border-2 border-charcoal-900 pointer-events-none" :style="`transform: translate(${stik.x * 34}px, ${stik.y * 34}px)`"></div>
            </div>
            <div class="absolute right-3 sm:right-4 bottom-4 flex flex-row-reverse items-end gap-2 sm:gap-3">
                <template x-for="(t, i) in tombol" :key="i">
                    <button type="button" @pointerdown.prevent="pencet(i)" :disabled="fase !== 'main' || ! t.aktif" class="tombol-umpet touch-none relative rounded-full text-charcoal-900 px-1" :class="i ? 'w-20 h-20' : 'w-28 h-28'" :style="`background: ${fase === 'main' && t.aktif ? t.warna : '#B9B4AC'}`">
                        <span class="block leading-none" :class="i ? 'text-2xl' : 'text-4xl'" x-text="t.ikon"></span>
                        <span class="block mt-1 font-display font-extrabold leading-tight" :class="i ? 'text-xs' : 'text-sm'" x-text="t.sisa ? t.sisa + ' dtk' : t.teks"></span>
                        <span class="hidden lg:block absolute -top-2.5 left-1/2 -translate-x-1/2 px-2 py-0.5 rounded-md bg-white border-2 border-charcoal-900 text-[10px] font-extrabold leading-none" x-text="i ? 'SHIFT' : 'SPASI'"></span>
                    </button>
                </template>
            </div>

            <div x-show="muat" class="absolute inset-0 grid place-items-center text-center {{ $latar }}"><p class="font-display font-extrabold text-xl text-white">Nyiapin arena…</p></div>
            <div x-show="gagal" x-cloak class="absolute inset-0 grid place-items-center text-center p-6 bg-cream-50"><p class="font-bold">Browser ini nggak bisa nampilin 3D. Coba buka di Chrome / Safari terbaru, atau nyalain akselerasi hardware.</p></div>
        </div>
    @endif
</div>

@if ($host && ! $selesai)
    <div class="text-center mt-4">
        <button type="button" wire:click="lanjut" @if ($fase !== 'siap') wire:confirm="Akhiri permainan sekarang?" @endif class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">{{ $fase === 'siap' ? 'Mulai sekarang' : 'Akhiri permainan' }}</button>
    </div>
@endif

</div>
{{-- Satu chat untuk semua orang; di HP pakai tombol chat melayang dari main.blade --}}
<aside class="hidden lg:block lg:sticky lg:top-28 lg:h-[calc(100vh-10rem)]">
    <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
</aside>
</div>
