@php
    $input = 'w-full rounded-xl bg-white border-2 border-charcoal-900 px-3 py-2.5 text-sm font-bold text-charcoal-900 focus:outline-none focus:ring-2 focus:ring-sunset-500';
    $chip = fn (bool $aktif) => 'px-3 py-1.5 rounded-xl text-xs sm:text-sm font-extrabold border-2 border-charcoal-900 transition-all '
        . ($aktif ? 'bg-charcoal-900 text-white -rotate-1' : 'bg-white text-charcoal-900 hover:bg-mustard-300');
    $warnaSubtes = ['TWK' => 'bg-sunset-400', 'TIU' => 'bg-mustard-300', 'TKP' => 'bg-[#8DB89A]', 'TOEFL' => 'bg-[#9CC5E8]'];
    $miring = ['-rotate-2', 'rotate-1', '-rotate-1', 'rotate-2'];
@endphp
<main class="px-4 sm:px-8 pt-10 pb-20">
    <div class="max-w-6xl mx-auto">
        {{-- Judul ala tempelan zine --}}
        <div class="grid lg:grid-cols-12 gap-8 items-center mb-10">
            <div class="lg:col-span-8 tempel-masuk">
                <span class="inline-block px-3 py-1 rounded-lg bg-sage-600 text-white font-display font-extrabold text-xs border-2 border-charcoal-900 -rotate-1 mb-3">
                    📚 LATIHAN SKD CPNS • KHUSUS GENG
                </span>
                <h1 class="font-display text-4xl sm:text-6xl font-extrabold text-charcoal-900 leading-[1.02]">
                    Belajar Bareng,<br><span class="text-sunset-500 relative">Lolos Bareng!
                        <svg class="absolute -bottom-2 left-0 w-full" height="10" viewBox="0 0 200 10" preserveAspectRatio="none" aria-hidden="true"><path d="M2 7 Q50 1 100 6 T198 4" stroke="#F4B942" stroke-width="4" fill="none" stroke-linecap="round"/></svg>
                    </span>
                </h1>
                <p class="text-charcoal-800/80 mt-4 max-w-xl">
                    Bikin room, ajak geng, kerjain soal TWK · TIU · TKP · TOEFL bareng. Habis tiap soal langsung keluar
                    <b>kunci jawaban, cara ngerjain, dan trik cepatnya</b>. Tiap beberapa soal ada <b>live score</b> biar makin panas 🔥
                </p>
            </div>
            {{-- Struk passing grade --}}
            <div class="lg:col-span-4">
                <div class="relative bg-white rounded-md p-5 pt-6 rotate-2 jatuh-masuk shadow-[6px_6px_0_#1E1E1E] border-2 border-charcoal-900 font-mono text-sm max-w-xs mx-auto">
                    <div class="washi-tape washi-tape-sage"></div>
                    <div class="text-center font-display font-extrabold tracking-wide">PASSING GRADE SKD</div>
                    <div class="text-center text-[11px] text-stone-500 mb-3">-------- target kita --------</div>
                    @foreach (\App\Models\SkdSoal::subtesSkd() as $kode => [$namaSubtes, $emoji, $pg])
                        <div class="flex justify-between"><span>{{ $emoji }} {{ $kode }}</span><span class="font-bold">≥ {{ $pg }}</span></div>
                    @endforeach
                    <div class="border-t-2 border-dashed border-charcoal-900 my-2"></div>
                    <div class="flex justify-between font-bold"><span>TOTAL</span><span>{{ collect(\App\Models\SkdSoal::subtesSkd())->sum(fn ($s) => $s[2]) }}</span></div>
                    <p class="font-hand text-xl text-sage-700 text-center mt-2 leading-none">semangat, calon ASN! ✨</p>
                </div>
            </div>
        </div>

        <div class="grid lg:grid-cols-12 gap-8 items-start">
            {{-- ============ BIKIN ROOM ============ --}}
            <form wire:submit="buat" style="--i: 2" class="tempel-masuk lg:col-span-8 relative bg-cream-50 rounded-3xl p-5 sm:p-7 sticker-box !transform-none">
                <div class="washi-tape"></div>
                <h2 class="font-display text-2xl sm:text-3xl font-extrabold text-charcoal-900">🎲 Bikin Room</h2>
                <p class="font-hand text-xl text-sage-700 leading-none mb-5">atur sesukamu, nanti tinggal share kodenya</p>

                {{-- 1. Siapa kamu --}}
                <div class="mb-6">
                    <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-2">1 · KAMU SIAPA?</div>
                    <div class="text-xs font-bold text-charcoal-800/70 mb-2">Pilih diri kamu — kita berdelapan:</div>
                    @include('livewire.skd.partials.pilih-karakter', ['dipakai' => []])
                    @error('karakter') <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Mode: latihan bebas atau simulasi CAT (aturan dikunci) --}}
                <div class="mb-6">
                    <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-2">MODE</div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        @foreach ([false => ['🎲', 'Latihan Bebas', 'atur subtes, jumlah, waktu & pembahasan sendiri'], true => ['🎯', 'Simulasi CAT CPNS', 'kayak tes beneran, nggak bisa diatur']] as $mode => [$emoji, $judul, $ket])
                            <button type="button" wire:click="$set('simulasi', {{ $mode ? 'true' : 'false' }})" @class([
                                'text-left rounded-2xl p-3 border-2 border-charcoal-900 transition',
                                'bg-charcoal-900 text-white shadow-[4px_4px_0_#E8A33D]' => $simulasi === (bool) $mode,
                                'bg-white hover:bg-cream-100' => $simulasi !== (bool) $mode,
                            ])>
                                <div class="font-display font-extrabold">{{ $emoji }} {{ $judul }}</div>
                                <div class="text-xs font-semibold opacity-75">{{ $ket }}</div>
                            </button>
                        @endforeach
                    </div>
                </div>

                @if ($simulasi)
                    <div class="mb-7 relative bg-white rounded-2xl p-5 border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] -rotate-[0.3deg]">
                        <div class="washi-tape washi-tape-sunset"></div>
                        <div class="font-display text-xl font-extrabold mb-2">🎯 Aturan simulasi (sama kayak CAT BKN)</div>
                        <ul class="text-sm font-semibold text-charcoal-800 space-y-1.5">
                            <li>📚 <b>110 soal</b>, urut: TWK {{ \App\Models\SkdSoal::SOAL_SKD['TWK'] }} → TIU {{ \App\Models\SkdSoal::SOAL_SKD['TIU'] }} → TKP {{ \App\Models\SkdSoal::SOAL_SKD['TKP'] }}</li>
                            <li>⏱️ <b>100 menit</b> untuk semua soal. Waktu habis = tes selesai, soal yang belum dikerjakan nilainya 0</li>
                            <li>🔒 Nggak ada pembahasan & live score di tengah tes, langsung lanjut ke soal berikutnya</li>
                            <li>✅ Nilai: TWK/TIU benar 5 · salah 0, TKP 1–5. Lulus kalau ketiganya tembus passing grade: TWK ≥ 65 · TIU ≥ 80 · TKP ≥ 166</li>
                            <li>📝 Pembahasan semua soal keluar setelah tes selesai</li>
                        </ul>
                    </div>
                @else
                {{-- 2. Subtes --}}
                <div class="mb-6">
                    <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-2">2 · MAU LATIHAN APA? <span class="normal-case tracking-normal font-bold">(TWK/TIU/TKP boleh digabung · TOEFL sendiri)</span></div>
                    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3">
                        @foreach ($subtesInfo as $kode => [$namaSubtes, $emoji, $pg])
                            @php $aktif = in_array($kode, $subtes, true); $n = array_sum($this->jumlahSoal[$kode] ?? []); @endphp
                            <button type="button" wire:click="pilihSubtes('{{ $kode }}')" @class([
                                'relative text-left rounded-2xl p-4 border-2 border-charcoal-900 transition-all',
                                $warnaSubtes[$kode] . ' shadow-[4px_4px_0_#1E1E1E] ' . $miring[$loop->index] => $aktif,
                                'bg-white opacity-70 hover:opacity-100' => ! $aktif,
                            ])>
                                @if ($aktif)<span class="absolute -top-2 -right-2 w-7 h-7 rounded-full bg-charcoal-900 text-white text-sm flex items-center justify-center">✓</span>@endif
                                <div class="text-2xl">{{ $emoji }}</div>
                                <div class="font-display font-extrabold text-xl text-charcoal-900">{{ $kode }}</div>
                                <div class="text-[11px] font-bold text-charcoal-800 leading-tight">{{ $namaSubtes }}</div>
                                <div class="font-hand text-lg leading-none mt-1">{{ number_format($n, 0, ',', '.') }} soal</div>
                                @if (($u = $this->jumlahUnik[$kode] ?? $n) < $n)
                                    <div class="text-[10px] font-bold text-charcoal-800/60 leading-tight">{{ number_format($u, 0, ',', '.') }} variasi soal</div>
                                @endif
                            </button>
                        @endforeach
                    </div>
                    @error('subtes') <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror

                    @if (count($subtes) === 1 && $jumlah !== \App\Models\SkdRoom::JUMLAH_TRYOUT)
                        <div class="mt-3 max-w-sm">
                            <select wire:model="kategori" class="{{ $input }}" aria-label="Kategori soal">
                                <option value="">Semua kategori {{ $subtes[0] }} (acak)</option>
                                @foreach ($this->jumlahSoal[$subtes[0]] ?? [] as $kat => $n)
                                    <option value="{{ $kat }}">{{ $kat }} ({{ $n }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>

                {{-- 3. Aturan main --}}
                <div class="mb-7 grid sm:grid-cols-2 gap-x-6 gap-y-5">
                    <div>
                        <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-2">3 · JUMLAH SOAL</div>
                        <div class="flex flex-wrap gap-2">
                            @foreach (\App\Livewire\Skd\Lobi::PILIHAN_JUMLAH as $n)
                                <button type="button" wire:click="$set('jumlah', {{ $n }})" class="{{ $chip($jumlah === $n) }}">{{ $n }}</button>
                            @endforeach
                            @if ($subtes === ['TOEFL'])
                                <button type="button" wire:click="$set('jumlah', {{ \App\Models\SkdRoom::JUMLAH_TRYOUT }})" class="{{ $chip($jumlah === \App\Models\SkdRoom::JUMLAH_TRYOUT) }}">🎯 Try Out ({{ \App\Models\SkdRoom::JUMLAH_TRYOUT }})</button>
                            @endif
                        </div>
                        @if ($subtes === ['TOEFL'] && $jumlah === \App\Models\SkdRoom::JUMLAH_TRYOUT)
                            <p class="text-[11px] font-semibold text-charcoal-800/70 mt-2 leading-snug">
                                Susunan TOEFL ITP resmi, urut per bagian:
                                @foreach (\App\Models\SkdRoom::TRYOUT_TOEFL as $bagian => $n)<b>{{ $bagian }} {{ $n }}</b>{{ $loop->last ? '.' : ' → ' }}@endforeach
                                Waktu resminya ±115 menit, pilih <b>1 menit</b> per soal biar mirip. Listening pakai suara, tiap soal maks. 3 kali putar.
                            </p>
                        @endif
                    </div>
                    <div>
                        <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-2">⏱️ WAKTU PER SOAL</div>
                        <div class="flex flex-wrap gap-2">
                            @foreach (\App\Livewire\Skd\Lobi::PILIHAN_WAKTU as $detik => $label)
                                <button type="button" wire:click="$set('waktu', {{ $detik }})" class="{{ $chip($waktu === $detik) }}">{{ $label }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-2">📊 LIVE SCORE</div>
                        <div class="flex flex-wrap gap-2">
                            @foreach (\App\Livewire\Skd\Lobi::PILIHAN_KLASEMEN as $tiap => $label)
                                <button type="button" wire:click="$set('klasemenTiap', {{ $tiap }})" class="{{ $chip($klasemenTiap === $tiap) }}">{{ $label }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-2">📝 PEMBAHASAN</div>
                        <label class="inline-flex items-center gap-2 cursor-pointer text-sm font-bold">
                            <input type="checkbox" wire:model="pembahasan" class="w-5 h-5 accent-sage-600">
                            Tampilkan cara ngerjain & trik tiap habis soal
                        </label>
                    </div>
                </div>
                @endif

                <div class="flex flex-wrap gap-3">
                    <button type="submit" wire:loading.attr="disabled" class="px-6 py-3 rounded-2xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-extrabold sticker-box">
                        👥 Buat Room Bareng
                    </button>
                    <button type="button" wire:click="buat(true)" wire:loading.attr="disabled" class="px-6 py-3 rounded-2xl bg-sage-600 hover:bg-sage-700 text-white font-display font-extrabold sticker-box">
                        🎯 Latihan Sendiri
                    </button>
                </div>
            </form>

            {{-- ============ GABUNG + CARA MAIN ============ --}}
            <div class="lg:col-span-4 space-y-8">
                <form wire:submit="gabung" style="--i: 4" class="tempel-masuk relative bg-mustard-300 rounded-3xl p-6 sticker-box !transform-none rotate-1">
                    <div class="washi-tape washi-tape-sunset"></div>
                    <h2 class="font-display text-2xl font-extrabold text-charcoal-900">🔑 Gabung Room</h2>
                    <p class="text-sm font-bold text-charcoal-800/80 mb-3">Punya kode dari temen? Masukin sini.</p>
                    <input type="text" wire:model="kodeGabung" maxlength="4" placeholder="ABCD" autocomplete="off"
                           class="w-full rounded-xl bg-white border-2 border-charcoal-900 px-3 py-3 text-center font-mono text-3xl font-extrabold tracking-[0.4em] uppercase focus:outline-none focus:ring-2 focus:ring-sunset-500" aria-label="Kode room">
                    @error('kodeGabung') <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror
                    <button type="submit" class="w-full mt-3 px-4 py-2.5 rounded-xl bg-charcoal-900 hover:bg-sunset-500 text-white font-display font-bold border-2 border-charcoal-900">Masuk →</button>
                </form>

                <div style="--tunda: .5s" class="kibar-masuk relative bg-white p-5 pt-7 rounded-md -rotate-1 shadow-[5px_5px_0_rgba(30,30,30,.15)] border border-charcoal-900/10"
                     style="background-image: repeating-linear-gradient(#fff 0 27px, #E5DDD0 27px 28px);">
                    <div class="washi-tape washi-tape-sage"></div>
                    <h3 class="font-hand text-3xl font-bold text-charcoal-900 leading-none mb-2">Cara mainnya gini…</h3>
                    <ol class="font-hand text-xl leading-[28px] text-charcoal-800 list-decimal pl-5">
                        <li>Host bikin room, share kode 4 huruf ke grup.</li>
                        <li>Semua masuk, pilih diri sendiri (kita berdelapan), host pencet mulai.</li>
                        <li>Jawab soal. Habis itu muncul <b>kunci + cara + trik</b>, lalu pencet <b>✋ Siap</b> — semua siap, langsung lanjut.</li>
                        <li>Tiap beberapa soal: <b>live score</b>! 📊</li>
                        <li>Akhir: rekap nilai & daftar soal yang masih salah.</li>
                        <li>Putus jaringan? Buka lagi link room-nya, pilih karakter yang sama 🔁</li>
                    </ol>
                    <p class="text-[11px] font-bold text-stone-500 mt-3">Nilai ala SKD: TWK & TIU benar = 5, salah = 0. TKP tiap pilihan bernilai 1–5.</p>
                </div>
            </div>
        </div>
    </div>
</main>
