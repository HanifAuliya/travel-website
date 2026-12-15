{{-- Habisin! — meja kartu --}}
@php
    $H = \App\Support\Game\Habisin::class;
    $selesai = $room->status === 'selesai';
    $semuaTangan = $room->isi('tangan', []);
    $ikut = array_key_exists($saya->id, $semuaTangan);
    $tanganku = $ikut ? $H::tangan($room, $saya->id) : [];
    $buangan = $room->isi('buang', []);
    $atas = end($buangan);
    $warna = $room->isi('warna');
    $idGiliran = $H::giliran($room);
    $giliranku = $idGiliran === $saya->id;
    $sudahAmbil = (bool) $room->isi('sudah_ambil');
    $lupa = $room->isi('lupa');
    $teriak = $room->isi('teriak', []);
    $kej = $room->isi('kejadian');
    $kejBaru = $kej && \Illuminate\Support\Carbon::parse($kej['at'])->gt(now()->subSeconds(4));
    $namaDari = fn ($id) => $id === $saya->id ? 'Kamu' : ($pemain->firstWhere('id', $id)?->nama ?? '?');
    $miringKartu = fn ($id) => (($id * 37) % 31) - 15; // miring acak tapi tetap tiap kartu
    $batas = $H::batas($room);

    // Urutan lawan dimulai dari orang setelahku, biar kerasa duduk melingkar
    $urutan = $room->isi('urutan', []);
    $posisiku = array_search($saya->id, $urutan, true);
    $lawan = $posisiku === false ? $urutan : array_merge(array_slice($urutan, $posisiku + 1), array_slice($urutan, 0, $posisiku));

    // Teks banner untuk kejadian terakhir
    $banner = null;
    if ($kejBaru && ! $selesai) {
        $kartuKej = isset($kej['kartu']) ? $H::kartu($kej['kartu']) : null;
        $w = isset($kej['warna']) ? $H::WARNA[$kej['warna']] : null;
        $banner = match (true) {
            $kej['jenis'] === 'buang' && $kartuKej['nilai'] === 'lompat' => ['⏭️', $namaDari($kej['target']) . ' dilompati!', 'bg-charcoal-900 text-white'],
            $kej['jenis'] === 'buang' && $kartuKej['nilai'] === 'balik' => ['🔁', 'Arah dibalik!', 'bg-mustard-400 text-charcoal-900'],
            $kej['jenis'] === 'buang' && $kartuKej['nilai'] === 'tambah2' => ['✌️', '+2 buat ' . $namaDari($kej['target']) . '!', 'bg-sunset-500 text-white'],
            $kej['jenis'] === 'buang' && $kartuKej['nilai'] === 'bebas4' => ['💥', '+4 buat ' . $namaDari($kej['target']) . '! Warna jadi ' . $w[1], 'bg-sunset-600 text-white'],
            $kej['jenis'] === 'buang' && $kartuKej['nilai'] === 'bebas' => ['🎨', $namaDari($kej['pemain']) . ' ganti warna ' . $w[1] . ' ' . $w[0], 'bg-white text-charcoal-900'],
            $kej['jenis'] === 'tangkap' => ['🚨', $namaDari($kej['target']) . ' lupa teriak! +2', 'bg-sunset-500 text-white'],
            $kej['jenis'] === 'teriak' => ['📣', $namaDari($kej['pemain']) . ': SISA SATU!', 'bg-mustard-400 text-charcoal-900'],
            $kej['jenis'] === 'waktu' => ['⏰', $namaDari($kej['pemain']) . ' kelamaan, dilewati', 'bg-white text-charcoal-900'],
            default => null,
        };
    }
    $bunyi = match (true) {
        ! $kejBaru => null,
        in_array($kej['jenis'], ['tangkap', 'waktu'], true) => 'salah',
        $kej['jenis'] === 'buang' && isset($kej['n']) => 'salah',
        $kej['jenis'] === 'teriak' => 'masuk',
        $kej['jenis'] === 'buang' => 'klik',
        default => null,
    };
@endphp

<div x-data="{ pilihWarna: null, lepas: null }" class="relative">

    {{-- ================= LAWAN ================= --}}
    <div class="flex flex-wrap justify-center gap-2 sm:gap-3 mb-5">
        @foreach ($lawan as $id)
            @php
                $p = $pemain->firstWhere('id', $id);
                $n = count($semuaTangan[$id] ?? []);
                $kenaSekarang = $kejBaru && ($kej['target'] ?? null) === $id;
            @endphp
            @if ($p)
                <div wire:key="lawan-{{ $id }}" @class([
                    'relative flex items-center gap-2 rounded-2xl border-2 border-charcoal-900 px-2.5 py-2 bg-white',
                    'giliran-nyala bg-[#FFF3E0]' => $id === $idGiliran,
                    'shadow-[3px_3px_0_#1E1E1E]' => $id !== $idGiliran,
                    'opacity-40' => $p->keluar,
                ])>
                    <span @if ($kenaSekarang) wire:key="kena-{{ $id }}-{{ $kej['seq'] }}" class="goyang-salah" @endif>
                        @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-9 h-9 text-lg'])
                    </span>
                    <div>
                        <div class="text-xs font-extrabold leading-tight">{{ $p->nama }}</div>
                        <div class="flex items-center mt-0.5">
                            @for ($j = 0; $j < min($n, 6); $j++)
                                <div class="{{ $j ? '-ml-4' : '' }}" style="transform: rotate({{ ($j - min($n, 6) / 2) * 7 }}deg)">@include('livewire.game.partials.habisin.kartu', ['tutup' => true, 'ukuran' => 'mini'])</div>
                            @endfor
                            <span wire:key="jml-{{ $id }}-{{ $n }}" class="jumlah-kartu ml-1.5 min-w-6 h-6 px-1 rounded-full bg-charcoal-900 text-white text-xs font-extrabold flex items-center justify-center">{{ $n }}</span>
                        </div>
                    </div>
                    @if ($n === 1 && ! $selesai)
                        <span class="absolute -top-2.5 -right-2 px-1.5 py-0.5 rounded-md bg-sunset-500 text-white text-[10px] font-extrabold border-2 border-charcoal-900 rotate-6 tombol-denyut">SISA 1!</span>
                    @endif
                </div>
            @endif
        @endforeach
    </div>

    {{-- ================= MEJA ================= --}}
    <div class="relative rounded-[2rem] border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden"
         style="background: radial-gradient(circle at 50% 40%, #5E9470 0%, #4A7C59 55%, #3B6448 100%);">
        <div class="absolute inset-3 rounded-[1.5rem] border-2 border-dashed border-white/25 pointer-events-none"></div>

        <div class="relative flex items-center justify-center gap-4 sm:gap-12 px-3 sm:px-4 py-7 sm:py-10">
            {{-- Dek --}}
            <div class="flex flex-col items-center gap-2">
                <button type="button" @if ($giliranku && ! $sudahAmbil) @click="$el.classList.remove('dek-tarik'); void $el.offsetWidth; $el.classList.add('dek-tarik'); $wire.aksi('ambil')" @endif
                        @class(['relative block', 'dek-manggil cursor-pointer' => $giliranku && ! $sudahAmbil, 'cursor-default' => ! ($giliranku && ! $sudahAmbil)])
                        @disabled(! ($giliranku && ! $sudahAmbil)) aria-label="Ambil kartu dari dek">
                    <div class="absolute top-1.5 left-1.5">@include('livewire.game.partials.habisin.kartu', ['tutup' => true])</div>
                    <div class="absolute top-0.5 left-0.5">@include('livewire.game.partials.habisin.kartu', ['tutup' => true])</div>
                    <div class="relative">@include('livewire.game.partials.habisin.kartu', ['tutup' => true])</div>
                </button>
                <span class="text-[11px] font-extrabold text-white/90">🂠 {{ count($room->isi('dek', [])) }} kartu</span>
            </div>

            {{-- Tumpukan buangan --}}
            <div class="relative w-[6.4rem] h-[9rem] sm:w-[7.6rem] sm:h-[10.6rem]">
                @foreach (array_slice($buangan, -4) as $b)
                    @php $paling = $loop->last; @endphp
                    <div wire:key="buang-{{ $b }}" class="absolute inset-0 flex items-center justify-center">
                        <div style="--r: {{ $miringKartu($b) }}deg; transform: rotate({{ $miringKartu($b) }}deg)"
                             @if ($paling && $kejBaru && ($kej['kartu'] ?? null) === $b)
                                 class="kartu-mendarat {{ $kej['pemain'] === $saya->id ? 'dari-bawah' : 'dari-atas' }}"
                                 x-init="window.suara?.('klik')"
                             @endif>
                            @include('livewire.game.partials.habisin.kartu', ['id' => $b, 'ukuran' => 'besar'])
                        </div>
                        @if ($paling && $kejBaru && ($kej['kartu'] ?? null) === $b)<span class="riak-debu"></span>@endif
                    </div>
                @endforeach
            </div>

            {{-- Warna aktif & arah --}}
            <div class="flex flex-col items-center gap-3">
                @if ($warna)
                    <div wire:key="warna-{{ $warna }}" class="warna-aktif w-14 h-14 rounded-full {{ $H::WARNA[$warna][2] }} border-2 border-charcoal-900 shadow-[3px_3px_0_#1E1E1E] flex items-center justify-center text-2xl" title="Warna sekarang: {{ $H::WARNA[$warna][0] }}">{{ $H::WARNA[$warna][1] }}</div>
                @endif
                <span class="text-[11px] font-extrabold text-white/90 text-center leading-tight">warna<br>{{ $warna ? $H::WARNA[$warna][0] : '-' }}</span>
                <span class="w-10 h-10 rounded-full bg-white/90 border-2 border-charcoal-900 flex items-center justify-center text-xl" title="Arah giliran">
                    <span class="arah-putar {{ $room->isi('arah', 1) < 0 ? 'mundur' : '' }}">↻</span>
                </span>
            </div>
        </div>

        {{-- Status giliran + sisa waktu --}}
        @if ($room->status === 'main' && $idGiliran)
            <div class="relative px-4 pb-5 text-center">
                <div @class(['inline-flex items-center gap-2 px-4 py-2 rounded-full border-2 border-charcoal-900 font-display font-extrabold', 'bg-mustard-400 text-charcoal-900 tombol-denyut' => $giliranku, 'bg-white text-charcoal-900' => ! $giliranku])>
                    @if ($giliranku)
                        {{ $sudahAmbil ? '👉 Buang kartu yang baru diambil, atau lewat' : '👉 Giliranmu! Buang kartu atau ambil dari dek' }}
                    @else
                        ⏳ {{ $namaDari($idGiliran) }} lagi mikir…
                    @endif
                </div>
                @if ($batas)
                    <div wire:key="timer-{{ $idGiliran }}-{{ $room->isi('giliran_at') }}" class="mx-auto mt-3 max-w-xs h-2 rounded-full bg-black/25 overflow-hidden"
                         x-data="{ sisa: {{ max(0, (int) now()->diffInMilliseconds($batas)) }}, total: {{ $H::WAKTU_GILIRAN * 1000 }}, t: null,
                                   init() { const akhir = Date.now() + this.sisa; this.t = setInterval(() => { this.sisa = Math.max(0, akhir - Date.now()); if (! this.sisa) { clearInterval(this.t); $wire.segarkan(); } }, 200); },
                                   destroy() { clearInterval(this.t); } }">
                        <div class="h-full rounded-full transition-[width] duration-200 ease-linear" :class="sisa < 10000 ? 'bg-sunset-500' : 'bg-mustard-400'" :style="`width: ${sisa / total * 100}%`"></div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Banner kejadian --}}
        @if ($banner)
            <div wire:key="banner-{{ $kej['seq'] }}" class="absolute inset-0 flex items-center justify-center z-20 pointer-events-none" @if ($bunyi) x-init="window.suara?.('{{ $bunyi }}')" @endif>
                <div class="banner-kejadian mx-4 text-center px-5 sm:px-6 py-3 rounded-2xl border-2 border-charcoal-900 shadow-[5px_5px_0_#1E1E1E] font-display text-xl sm:text-3xl font-extrabold {{ $banner[2] }}">
                    <span class="mr-1">{{ $banner[0] }}</span>{{ $banner[1] }}
                </div>
            </div>
        @elseif ($bunyi && ! isset($kej['kartu']))
            <span wire:key="bunyi-{{ $kej['seq'] }}" x-init="window.suara?.('{{ $bunyi }}')"></span>
        @endif
    </div>

    {{-- ================= TANGANKU ================= --}}
    @if ($ikut && ! $selesai)
        <div class="mt-4">
            <div class="flex flex-wrap items-center justify-center gap-2 min-h-11">
                @if ($giliranku && $sudahAmbil)
                    <button type="button" wire:click="aksi('lewat')" class="px-5 py-2.5 rounded-xl bg-white font-extrabold text-sm border-2 border-charcoal-900 shadow-[3px_3px_0_#1E1E1E]">⏭️ Lewat</button>
                @endif
                @if ((count($tanganku) === 2 && empty($teriak[$saya->id])) || $lupa === $saya->id)
                    <button type="button" wire:click="aksi('sisa1')" class="tombol-denyut px-5 py-2.5 rounded-xl bg-sunset-500 text-white font-display font-extrabold border-2 border-charcoal-900 shadow-[3px_3px_0_#1E1E1E]">📣 SISA SATU!</button>
                @elseif (! empty($teriak[$saya->id]))
                    <span class="px-3 py-2 rounded-xl bg-mustard-300 text-xs font-extrabold border-2 border-charcoal-900">📣 Udah teriak, aman!</span>
                @endif
                @if ($lupa && $lupa !== $saya->id)
                    <button type="button" wire:click="aksi('tangkap')" class="tombol-denyut px-5 py-2.5 rounded-xl bg-charcoal-900 text-white font-display font-extrabold border-2 border-charcoal-900 shadow-[3px_3px_0_#FF6B4A]">🚨 Tangkap {{ $namaDari($lupa) }}! Lupa teriak</button>
                @endif
            </div>

            <div class="overflow-x-auto overflow-y-hidden -mx-4 px-4">
                <div class="tangan-kipas min-w-max mx-auto">
                    @php $n = count($tanganku); @endphp
                    @foreach ($tanganku as $i => $id)
                        @php
                            $bisa = $giliranku && $H::cocok($id, $atas, $warna);
                            $bebas = $H::kartu($id)['warna'] === null;
                            $tengah = $i - ($n - 1) / 2;
                        @endphp
                        <button type="button" wire:key="tangan-{{ $id }}"
                                @class(['kartu-tangan relative', 'bisa' => $bisa, 'redup' => $giliranku && ! $bisa])
                                :class="lepas === {{ $id }} && 'lepas'"
                                style="--i: {{ min($i, 8) }}; --rot: {{ round($tengah * min(4, 36 / max($n, 1)), 2) }}deg; --ty: {{ round(abs($tengah) ** 1.6 * 1.4, 1) }}px; z-index: {{ $i + 1 }}"
                                @if ($bisa)
                                    @click="{{ $bebas ? "pilihWarna = $id" : "lepas = $id; \$wire.aksi('main', $id).finally(() => lepas = null)" }}"
                                @else
                                    disabled
                                @endif
                                aria-label="Kartu {{ $loop->iteration }}">
                            @include('livewire.game.partials.habisin.kartu', ['id' => $id])
                        </button>
                    @endforeach
                </div>
            </div>
            <p class="text-center text-xs font-bold text-stone-500 mt-1">
                {{ $n }} kartu di tanganmu{{ $giliranku ? ' · kartu yang menyala bisa dibuang' : '' }}
            </p>
        </div>

        {{-- Pilih warna buat kartu Bebas --}}
        <div x-show="pilihWarna !== null" x-cloak x-transition.opacity class="fixed inset-0 z-50 bg-charcoal-900/60 flex items-center justify-center p-4" @click.self="pilihWarna = null" @keydown.escape.window="pilihWarna = null">
            <div class="bg-cream-50 rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] p-6 w-full max-w-sm text-center" x-show="pilihWarna !== null" x-transition.scale.80>
                <h3 class="font-display text-2xl font-extrabold">🎨 Ganti ke warna apa?</h3>
                <div class="grid grid-cols-2 gap-3 mt-4">
                    @foreach ($H::WARNA as $kode => [$nama, $emoji, $bg])
                        <button type="button" @click="lepas = pilihWarna; const id = pilihWarna; pilihWarna = null; $wire.aksi('main-{{ $kode }}', id).finally(() => lepas = null)"
                                class="{{ $bg }} rounded-2xl border-2 border-charcoal-900 shadow-[3px_3px_0_#1E1E1E] py-4 text-white font-display font-extrabold text-lg hover:-translate-y-1 hover:rotate-[-2deg] transition-transform">
                            <span class="block text-3xl">{{ $emoji }}</span>{{ $nama }}
                        </button>
                    @endforeach
                </div>
                <button type="button" @click="pilihWarna = null" class="mt-4 text-sm font-extrabold text-stone-500">Batal</button>
            </div>
        </div>
    @elseif (! $ikut && $room->status === 'main')
        <p class="text-center font-hand text-2xl text-stone-500 mt-5">kamu nonton dulu, ikut di game berikutnya 👀</p>
    @endif

    @if ($room->status === 'main' && $host && ! $giliranku && $idGiliran)
        <div class="text-center mt-4">
            <button type="button" wire:click="lanjut" wire:confirm="Lewati giliran {{ $namaDari($idGiliran) }}? Dia ambil 1 kartu." class="px-4 py-2 rounded-xl bg-white text-xs font-extrabold border-2 border-charcoal-900">⏭️ Lewati giliran yang kelamaan</button>
        </div>
    @endif
</div>

{{-- ================= SELESAI ================= --}}
@if ($selesai)
    @php $juara = $pemain->firstWhere('id', $room->isi('pemenang_ids', [])[0] ?? null); @endphp
    <div class="relative rounded-3xl p-6 mt-6 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] text-center bg-charcoal-900 text-white -rotate-1 cap-masuk"
         x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + 20); setTimeout(() => window.tembakKonfeti?.(r.left + r.width * .2, r.top + 40), 350); setTimeout(() => window.tembakKonfeti?.(r.left + r.width * .8, r.top + 40), 700); window.suara?.('benar'); }, 250)">
        @if ($juara)
            <div class="flex justify-center mb-2">@include('livewire.skd.partials.avatar', ['k' => $tokoh($juara), 'ukuran' => 'w-20 h-20 text-4xl'])</div>
            <div class="font-display text-3xl sm:text-4xl font-extrabold">🃏 {{ $juara->id === $saya->id ? 'Kamu' : $juara->nama }} habis duluan!</div>
            <p class="font-semibold mt-1 opacity-80">Menang ronde ini 🎉</p>
        @else
            <div class="font-display text-3xl font-extrabold">Game selesai</div>
        @endif
    </div>

    {{-- Sisa kartu semua orang dibuka --}}
    <div class="relative bg-cream-50 rounded-3xl p-5 sticker-box !transform-none mt-6">
        <h3 class="font-display text-lg font-extrabold mb-3">🂠 Sisa kartu masing-masing</h3>
        <div class="space-y-3">
            @foreach (collect($semuaTangan)->sortBy(fn ($k) => count($k)) as $id => $kartu)
                @php $p = $pemain->firstWhere('id', $id); @endphp
                @if ($p)
                    <div class="flex items-center gap-3 bg-white rounded-xl border-2 border-charcoal-900 px-3 py-2">
                        @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-8 h-8 text-base'])
                        <span class="font-bold text-sm w-20 shrink-0">{{ $p->nama }}</span>
                        <div class="flex flex-wrap gap-1">
                            @forelse ($kartu as $k)
                                @include('livewire.game.partials.habisin.kartu', ['id' => $k, 'ukuran' => 'kecil'])
                            @empty
                                <span class="font-extrabold text-sage-700">🏆 habis!</span>
                            @endforelse
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
@endif
