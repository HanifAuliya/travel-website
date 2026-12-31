@php
    $JENIS = \App\Models\GameRoom::JENIS;
    $KENALAN = \App\Models\GameRoom::KENALAN;
    $maks = \App\Models\GameRoom::MAKS_PEMAIN;
    // Warna kartu tiap game: [latar, teks sekunder]
    $gaya = [
        'penyusup' => ['bg-mustard-300', 'text-charcoal-800'],
        'desa' => ['bg-charcoal-900 text-white', 'text-white/75'],
        'gaya' => ['bg-[#FFE3DC]', 'text-charcoal-800'],
        'truthdare' => ['bg-sage-600 text-white', 'text-white/80'],
        'telepon' => ['bg-[#F2C14E]', 'text-charcoal-800'],
        'sandi' => ['bg-[#2B2D42] text-white', 'text-white/75'],
        'angka' => ['bg-[#14101F] text-[#F5C542]', 'text-white/70'],
        'pesta' => ['bg-[#2A2560] text-white', 'text-white/90'],
        'stop' => ['bg-[#B93220] text-white', 'text-white/90'],
        'harga' => ['bg-[#7A2E58] text-white', 'text-white/90'],
        'paling' => ['bg-[#1F5E50] text-white', 'text-white/90'],
        'minoritas' => ['bg-[#FF5C8A] text-white', 'text-white/80'],
        'wabah' => ['bg-[#7BC950] text-charcoal-900', 'text-charcoal-900/80'],
        'kurir' => ['bg-[#2A1E3F] text-[#FFD86B]', 'text-white/80'],
        'kursi' => ['bg-[#5B4A9E] text-white', 'text-white/85'],
        'gugur' => ['bg-[#E8483F] text-white', 'text-white/90'],
        'galon' => ['bg-[#1C6FB8] text-white', 'text-white/90'],
        'bos' => ['bg-[#FFD12E] text-charcoal-900', 'text-charcoal-900/80'],
        'pindahan' => ['bg-[#7A5AF8] text-white', 'text-white/90'],
        'dapur' => ['bg-[#FF7A3D] text-white', 'text-white/90'],
        'bola' => ['bg-[#1F7FBF] text-white', 'text-white/90'],
        'pulau' => ['bg-[#1E8FA8] text-white', 'text-white/90'],
        'genset' => ['bg-[#7E211C] text-white', 'text-white/90'],
        'senter' => ['bg-[#3B3A78] text-white', 'text-white/90'],
        'runtuh' => ['bg-[#C2416B] text-white', 'text-white/90'],
        'troli' => ['bg-[#0E8F8A] text-white', 'text-white/90'],
        'rantai' => ['bg-[#E4572E] text-white', 'text-white/90'],
        'nyaru' => ['bg-[#7C3AED] text-white', 'text-white/90'],
        'umpet' => ['bg-[#2BA6A0] text-white', 'text-white/85'],
        'habisin' => ['bg-[#DCE8F5]', 'text-charcoal-800'],
        'ulartangga' => ['bg-[#E3F0D8]', 'text-charcoal-800'],
        'juragan' => ['bg-[#1E1E1E] text-white', 'text-white/75'],
        'kapal' => ['bg-[#1B3A5C] text-white', 'text-white/75'],
    ];
    // Kelompok di halaman pilihan; di tiap kelompok yang baru duluan
    $TIM = \App\Models\GameRoom::TIM;
    $BARU = \App\Models\GameRoom::BARU;
    $urut = collect($JENIS)->sortBy(fn ($g, $kode) => ($i = array_search($kode, $BARU, true)) === false ? 99 : $i);
    $BARENG = \App\Models\GameRoom::BARENG;
    [$gameTim, $sisanya] = $urut->partition(fn ($g, $kode) => in_array($kode, $TIM, true));
    [$gameBareng, $gameSendiri] = $sisanya->partition(fn ($g, $kode) => in_array($kode, $BARENG, true));
    $kelompok = [
        ['bareng', '🫂', 'Kerja sama', 'semua satu tim, lawannya gamenya', $gameBareng],
        ['tim', '🤝', 'Main tim', 'dibagi dua tim, menang bareng kalah bareng', $gameTim],
        ['sendiri', '🙋', 'Main sendiri-sendiri', 'nggak ada pembagian tim, tiap orang buat dirinya sendiri', $gameSendiri],
    ];
    $miring = ['-rotate-1', 'rotate-1', 'rotate-[0.5deg]', '-rotate-[0.5deg]', 'rotate-1', '-rotate-1'];
@endphp
<main class="px-4 sm:px-8 pt-8 pb-20">
    <div class="max-w-6xl mx-auto">
        {{-- Ganti langkah (pilih game ↔ bikin ruangan) → balik ke atas --}}
        <span wire:key="gulung-{{ $jenis ?: 'daftar' }}" x-data x-init="window.scrollY > 120 && window.scrollTo({ top: 0, behavior: 'smooth' })"></span>

        {{-- ================= LANGKAH 1: PILIH GAME ================= --}}
        @if ($jenis === '')
            <div class="text-center mb-10">
                <span class="font-hand text-3xl text-sage-700 font-bold">pas kumpul atau lagi jauhan, buka di HP masing-masing</span>
                <h1 class="font-display text-4xl sm:text-6xl font-extrabold text-charcoal-900 mt-1">🎮 Game Kumpul</h1>
                <p class="text-charcoal-800/75 font-semibold mt-3 max-w-xl mx-auto">Pilih dulu mau main apa, nanti tinggal bikin ruangan dan share kodenya ke geng.</p>
            </div>

            <div class="grid lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-8">
                    <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-3">1 · MAU MAIN APA?</div>

                    {{-- Game baru: daftar ringkas, langsung bisa dipilih --}}
                    <section aria-labelledby="judul-baru" class="rounded-3xl bg-white border-2 border-charcoal-900 shadow-[5px_5px_0_#1E1E1E] p-4 sm:p-5">
                        <h2 id="judul-baru" class="font-display text-2xl font-extrabold">✨ Game baru</h2>
                        <ul class="mt-3 grid sm:grid-cols-2 gap-2">
                            @foreach ($BARU as $kode)
                                <li>
                                    <button type="button" wire:click="pilihJenis('{{ $kode }}')" wire:key="baru-{{ $kode }}" class="w-full flex items-center gap-3 text-left rounded-xl border-2 border-charcoal-900 bg-cream-50 hover:bg-mustard-300 px-3 py-2 transition-colors">
                                        <span class="shrink-0 w-10 h-10 rounded-lg border-2 border-charcoal-900 grid place-items-center text-2xl {{ $gaya[$kode][0] }}">{{ $JENIS[$kode][1] }}</span>
                                        <span class="flex-1 min-w-0 font-display font-extrabold leading-tight">{{ $JENIS[$kode][0] }}</span>
                                        <span class="shrink-0 text-xs font-extrabold text-stone-600">{{ in_array($kode, $BARENG, true) ? '🫂 Bareng' : (in_array($kode, $TIM, true) ? '🤝 Tim' : '🙋 Sendiri') }}</span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    </section>

                    @foreach ($kelompok as [$idKelompok, $ikonKelompok, $judulKelompok, $ketKelompok, $isiKelompok])
                    <section aria-labelledby="judul-{{ $idKelompok }}" class="mt-10">
                    <h2 id="judul-{{ $idKelompok }}" class="font-display text-3xl font-extrabold">{{ $ikonKelompok }} {{ $judulKelompok }}</h2>
                    <p class="text-sm font-semibold text-stone-600 mb-4">{{ $isiKelompok->count() }} game · {{ $ketKelompok }}</p>
                    <div class="grid sm:grid-cols-2 gap-5">
                        @foreach ($isiKelompok as $kode => [$nama, $emoji, $min, $ringkasan])
                            @php [$mirip, $kategori, $durasi] = $KENALAN[$kode]; @endphp
                            <button type="button" wire:click="pilihJenis('{{ $kode }}')" wire:key="pilih-{{ $kode }}"
                                    class="group tempel-masuk text-left rounded-3xl p-5 border-2 border-charcoal-900 shadow-[5px_5px_0_#1E1E1E] transition-transform hover:-translate-y-1.5 hover:rotate-0 hover:shadow-[7px_9px_0_#1E1E1E] {{ $gaya[$kode][0] }} {{ $miring[$loop->index % 6] }}"
                                    style="--i: {{ $loop->index }}">
                                <div class="flex items-start justify-between gap-3">
                                    <span class="text-5xl inline-block transition-transform group-hover:scale-110 group-hover:-rotate-6">{{ $emoji }}</span>
                                    <span class="flex flex-col items-end gap-1.5">
                                        @if (in_array($kode, $BARU, true))<span class="px-2.5 py-1 rounded-lg bg-[#D93A2B] text-white text-[11px] font-extrabold border-2 border-charcoal-900 -rotate-2">✨ BARU</span>@endif
                                        <span class="px-2.5 py-1 rounded-lg bg-white text-charcoal-900 text-[11px] font-extrabold border-2 border-charcoal-900 rotate-2">mirip {{ $mirip }}</span>
                                    </span>
                                </div>
                                <div class="font-display text-2xl font-extrabold mt-2">{{ $nama }}</div>
                                <div class="flex flex-wrap gap-1.5 mt-1.5">
                                    <span class="px-2 py-0.5 rounded-md bg-white/70 text-charcoal-900 text-[11px] font-extrabold border border-charcoal-900/40">🏷️ {{ $kategori }}</span>
                                    <span class="px-2 py-0.5 rounded-md bg-white/70 text-charcoal-900 text-[11px] font-extrabold border border-charcoal-900/40">👥 {{ $min }}–{{ $maks }} orang</span>
                                    <span class="px-2 py-0.5 rounded-md bg-white/70 text-charcoal-900 text-[11px] font-extrabold border border-charcoal-900/40">⏱️ {{ $durasi }}</span>
                                    @if (in_array($kode, \App\Models\GameRoom::BISA_ONLINE, true))
                                        <span class="px-2 py-0.5 rounded-md bg-white text-sage-700 text-[11px] font-extrabold border border-charcoal-900/40">💻 bisa online</span>
                                    @endif
                                </div>
                                <p class="text-sm font-semibold leading-snug mt-3 {{ $gaya[$kode][1] }}">{{ $ringkasan }}</p>
                                <div class="mt-4 font-display font-extrabold text-sm inline-flex items-center gap-1 group-hover:gap-2 transition-all">Pilih game ini <span>→</span></div>
                            </button>
                        @endforeach
                    </div>
                    </section>
                    @endforeach
                </div>

                <div class="lg:col-span-4 space-y-8">
                    @include('livewire.game.partials.gabung-room')
                    <div class="relative bg-white rounded-3xl p-6 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] -rotate-1">
                        <h3 class="font-display text-xl font-extrabold mb-2">Cara mainnya gini…</h3>
                        <ol class="font-hand text-xl leading-snug list-decimal pl-5 space-y-1">
                            <li>Pilih game, lalu bikin ruangan.</li>
                            <li>Share kode atau link ruangannya ke grup.</li>
                            <li>Semua buka web ini di HP sendiri, masuk pakai kodenya.</li>
                            <li>Host pencet mulai. Jangan intip HP orang lain ya 🙈</li>
                        </ol>
                    </div>
                </div>
            </div>

        {{-- ================= LANGKAH 2: BIKIN RUANGAN ================= --}}
        @else
            @php
                [$nama, $emoji, $min, $ringkasan] = $JENIS[$jenis];
                [$mirip, $kategori, $durasi, $langkah] = $KENALAN[$jenis];
            @endphp
            <button type="button" wire:click="gantiGame" class="mb-6 px-4 py-2 rounded-xl bg-white text-sm font-extrabold border-2 border-charcoal-900 shadow-[3px_3px_0_#1E1E1E] hover:-translate-x-0.5 transition-transform">← Ganti game</button>

            <div class="grid lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-8 space-y-8">
                    {{-- Kenalan sama gamenya --}}
                    <div wire:key="kenalan-{{ $jenis }}" class="relative rounded-3xl p-6 sm:p-7 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] tempel-masuk {{ $gaya[$jenis][0] }}">
                        <div class="washi-tape"></div>
                        <div class="flex flex-wrap items-center gap-4">
                            <span class="text-6xl ayun inline-block">{{ $emoji }}</span>
                            <div>
                                <span class="inline-block px-2.5 py-1 rounded-lg bg-white text-charcoal-900 text-xs font-extrabold border-2 border-charcoal-900 -rotate-1">mirip {{ $mirip }}</span>
                                <h1 class="font-display text-4xl sm:text-5xl font-extrabold mt-1">{{ $nama }}</h1>
                                <p class="text-sm font-bold {{ $gaya[$jenis][1] }}">🏷️ {{ $kategori }} · 👥 {{ $min }}–{{ $maks }} orang · ⏱️ {{ $durasi }}</p>
                            </div>
                        </div>
                        <ol class="mt-5 space-y-2">
                            @foreach ($langkah as $l)
                                <li class="flex gap-3 items-start rounded-xl bg-white/80 text-charcoal-900 border-2 border-charcoal-900 px-3 py-2 geser-masuk" style="--i: {{ $loop->index }}">
                                    <span class="shrink-0 w-6 h-6 rounded-full bg-charcoal-900 text-white text-xs font-extrabold flex items-center justify-center">{{ $loop->iteration }}</span>
                                    <span class="text-sm font-semibold leading-snug">{{ $l }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>

                    {{-- Form bikin ruangan --}}
                    <form wire:submit="buat" class="relative bg-cream-50 rounded-3xl p-5 sm:p-7 sticker-box !transform-none">
                        <div class="washi-tape washi-tape-sage"></div>
                        <h2 class="font-display text-2xl sm:text-3xl font-extrabold text-charcoal-900">🎲 Bikin Ruangan {{ $nama }}</h2>
                        <p class="font-hand text-xl text-sage-700 leading-none mb-5">nanti tinggal share kodenya</p>

                        @if (in_array($jenis, \App\Models\GameRoom::BISA_ONLINE, true))
                            <div class="mb-6">
                                <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-2">MAINNYA GIMANA?</div>
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach ([false => ['🗣️ Main bareng', 'Kumpul di satu tempat, jelasin kata pakai ngomong'], true => ['💻 Online', 'Nggak perlu ketemu: petunjuk diketik, ada obrolan di ruangan']] as $mode => [$judul, $ket])
                                        <button type="button" wire:click="$set('online', {{ $mode ? 'true' : 'false' }})" @class([
                                            'text-left rounded-xl px-3 py-2 border-2 border-charcoal-900 transition',
                                            'bg-sage-600 text-white shadow-[3px_3px_0_#1E1E1E]' => $online === (bool) $mode,
                                            'bg-white hover:bg-cream-100' => $online !== (bool) $mode,
                                        ])>
                                            <div class="font-display font-extrabold text-sm">{{ $judul }}</div>
                                            <div class="text-[11px] font-semibold opacity-80 leading-snug">{{ $ket }}</div>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="mb-6">
                            <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-2">KAMU SIAPA?</div>
                            @include('livewire.skd.partials.pilih-karakter')
                            @error('karakter') <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        @error('jenis') <p class="text-xs font-bold text-sunset-600 mb-2">{{ $message }}</p> @enderror

                        <button type="submit" wire:loading.attr="disabled" class="px-7 py-3.5 rounded-2xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-extrabold text-lg sticker-box">
                            <span wire:loading.remove wire:target="buat">👥 Buat Ruangan</span>
                            <span wire:loading wire:target="buat">Bikin ruangan…</span>
                        </button>
                    </form>
                </div>

                <div class="lg:col-span-4 space-y-8">
                    @include('livewire.game.partials.gabung-room')
                </div>
            </div>
        @endif
    </div>
</main>
