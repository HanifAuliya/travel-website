@use('App\Support\Skd\Matematika')
@php
    $input ='w-full rounded-xl bg-white border-2 border-charcoal-900 px-3 py-2.5 text-sm font-bold text-charcoal-900 focus:outline-none focus:ring-2 focus:ring-sunset-500';
    $warnaOpsi = ['bg-sunset-400', 'bg-mustard-300', 'bg-[#8DB89A]', 'bg-[#9CC5E8]', 'bg-[#FFB4A2]'];
    $miring = ['-rotate-1', 'rotate-1', '-rotate-[0.5deg]', 'rotate-[0.5deg]', '-rotate-1'];
    $miringOpsi = ['-rotate-[0.3deg]', 'rotate-[0.25deg]', '-rotate-[0.15deg]', 'rotate-[0.3deg]', '-rotate-[0.2deg]'];
    $tokoh = fn ($p) => $karakterList[$p->karakter] ?? ['nama' => $p->nama, 'emoji' => '🙂', 'foto' => null];
    $subtesInfo = \App\Models\SkdSoal::SUBTES;
    $jalan = $room->status !== 'selesai';
@endphp
<main class="px-4 sm:px-8 pt-8 pb-20" @if ($jalan) wire:poll.1500ms="segarkan" @endif>
    <div class="max-w-4xl mx-auto">
        {{-- Tiap ganti soal / fase, gulung ke atas biar langsung lihat soalnya --}}
        <span wire:key="gulung-{{ $room->status }}-{{ $room->nomor }}-{{ $room->fase }}" x-data x-init="window.scrollY > 200 && window.scrollTo({ top: 0, behavior: 'smooth' })"></span>

        @if ($saya)
            <div class="flex justify-end gap-2 mb-3">
                <button type="button" x-data="suaraSkd()" @click="ganti()" :title="nyala ? 'Matikan suara' : 'Nyalakan suara'"
                        class="px-3 py-1.5 rounded-xl bg-white hover:bg-mustard-300 text-xs font-extrabold border-2 border-charcoal-900 shadow-[2px_2px_0_#1E1E1E] -rotate-1">
                    <span x-text="nyala ? '🔊 Suara' : '🔇 Suara'">🔊 Suara</span>
                </button>
                <button type="button" wire:click="keluar"
                        wire:confirm="{{ $room->status === 'main' ? 'Keluar dari room? Skormu tetap disimpan, nanti bisa masuk lagi pakai karakter yang sama.' : ($room->status === 'lobi' ? 'Keluar dari room ini?' : 'Keluar dari room? Hasilnya masih bisa dilihat lagi nanti.') }}"
                        class="px-3 py-1.5 rounded-xl bg-white hover:bg-[#FFE3DC] text-xs font-extrabold border-2 border-charcoal-900 shadow-[2px_2px_0_#1E1E1E] rotate-1">
                    🚪 Keluar
                </button>
            </div>
        @endif

        {{-- ================= BELUM MASUK ================= --}}
        @if (! $saya)
            <div class="relative bg-cream-50 rounded-3xl p-6 sm:p-8 sticker-box !transform-none max-w-2xl mx-auto">
                <div class="washi-tape"></div>
                @if ($room->status === 'selesai' && ! $diRoom)
                    <h1 class="font-display text-3xl font-extrabold">Room {{ $room->kode }} udah selesai 🏁</h1>
                    <p class="text-charcoal-800/80 mt-2">Bikin room baru aja yuk.</p>
                    <a href="{{ route('skd') }}" class="inline-block mt-5 px-5 py-2.5 rounded-xl bg-sunset-500 text-white font-display font-bold sticker-box">📚 Ke Latihan SKD</a>
                @else
                    <span class="font-hand text-2xl text-sage-700 font-bold">{{ $room->status === 'selesai' ? 'room ini udah selesai…' : 'kamu diajak ke room…' }}</span>
                    <h1 class="font-display text-4xl font-extrabold text-charcoal-900 tracking-widest">{{ $room->kode }}</h1>
                    <p class="text-sm text-charcoal-800/75 mt-1 mb-5">
                        @if ($room->status === 'selesai')
                            Tadi ikut main? Pilih karakter yang sama buat lihat hasilmu.
                        @else
                            {{ $aktif->count() }} orang udah di sini{{ $room->status === 'main' ? ' & lagi ngerjain soal — kamu nyusul dari soal sekarang' : '' }}.
                        @endif
                        @if ($diRoom)
                            <br><b>Keluar atau putus jaringan?</b> Pilih karakter yang ada tanda <span class="px-1 rounded bg-sage-600 text-white text-[10px] font-extrabold">🔁 lanjut</span> — skor & jawabanmu masih aman.
                        @endif
                    </p>
                    <form wire:submit="masuk" class="space-y-4">
                        <div class="text-xs font-bold text-charcoal-800/70">Kamu yang mana?</div>
                        @include('livewire.skd.partials.pilih-karakter')
                        @error('karakter') <p class="text-xs font-bold text-sunset-600">{{ $message }}</p> @enderror
                        <button type="submit" class="px-6 py-3 rounded-2xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-extrabold sticker-box">
                            {{ $karakter && in_array($karakter, $diRoom, true) ? '🔁 Masuk Lagi →' : 'Masuk Room →' }}
                        </button>
                    </form>
                @endif
            </div>

        {{-- ================= LOBI ================= --}}
        @elseif ($room->status === 'lobi')
            <div class="text-center mb-8">
                <span class="font-hand text-2xl text-sage-700 font-bold">kode room-nya:</span>
                <div class="flex justify-center gap-2 sm:gap-3 mt-1" x-data>
                    @foreach (str_split($room->kode) as $i => $h)
                        <span class="w-14 h-16 sm:w-20 sm:h-24 rounded-xl bg-white border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] font-display font-extrabold text-4xl sm:text-6xl flex items-center justify-center jatuh-masuk {{ $miring[$i] }}" style="--i: {{ $i }}">{{ $h }}</span>
                    @endforeach
                </div>
                <div x-data="{ status: '', link: location.href }" class="mt-4">
                    <button type="button"
                            @click="salinTeks(link).then(ok => { status = ok ? 'ok' : 'gagal'; if (ok) setTimeout(() => status = '', 2000); if (! ok) $nextTick(() => $refs.link.select()) })"
                            class="px-4 py-2 rounded-xl bg-mustard-400 hover:bg-mustard-300 text-sm font-extrabold border-2 border-charcoal-900">
                        <span x-text="status === 'ok' ? '✅ Link disalin, tempel di grup!' : '🔗 Salin link buat diajak'">🔗 Salin link buat diajak</span>
                    </button>
                    <div x-show="status === 'gagal'" x-cloak class="mt-3 max-w-md mx-auto">
                        <p class="text-xs font-bold text-sunset-600 mb-1">HP-nya nggak ngizinin salin otomatis — tahan & salin link ini ya:</p>
                        <input x-ref="link" :value="link" readonly @focus="$el.select()"
                               class="w-full rounded-xl bg-white border-2 border-charcoal-900 px-3 py-2 text-sm font-bold text-center">
                    </div>
                </div>
            </div>

            @include('livewire.skd.partials.ringkasan-aturan')

            <div class="relative bg-cream-50 rounded-3xl p-6 sticker-box !transform-none mt-8">
                <div class="washi-tape washi-tape-sage"></div>
                <h2 class="font-display text-2xl font-extrabold">👋 Yang udah masuk ({{ $aktif->count() }})</h2>
                <div class="grid grid-cols-3 sm:grid-cols-6 gap-4 mt-5">
                    @foreach ($aktif as $p)
                        @php $k = $tokoh($p); @endphp
                        <div wire:key="lobi-{{ $p->id }}" x-data x-init="suara('masuk')" class="polaroid-card !p-2 !pb-3 text-center relative tempel-masuk {{ $miring[$loop->index % 5] }}" style="--i: {{ $loop->index }}">
                            @if ($p->id === $room->host_id)<span class="absolute -top-3 -left-2 text-2xl ayun" title="Host">👑</span>@endif
                            @if ($k['foto'])
                                <img src="{{ $k['foto'] }}" alt="{{ $k['nama'] }}" class="w-full aspect-square object-cover rounded-sm">
                            @else
                                <div class="w-full aspect-square rounded-sm bg-cream-200 flex items-center justify-center text-4xl">{{ $k['emoji'] }}</div>
                            @endif
                            <div class="font-hand text-xl leading-none mt-1 truncate">{{ $p->nama }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-7 text-center">
                    @if ($host)
                        <button type="button" wire:click="mulai" wire:loading.attr="disabled" class="px-8 py-3.5 rounded-2xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-extrabold text-lg sticker-box">
                            🚀 Mulai Sekarang
                        </button>
                        <p class="font-hand text-xl text-stone-500 mt-2">tunggu semua masuk dulu ya, baru gas</p>
                    @else
                        <p class="font-hand text-3xl text-charcoal-800 melayang">nunggu {{ $namaHost }} mulai… ⏳</p>
                    @endif
                    @include('livewire.skd.partials.putus')
                </div>
            </div>

        {{-- ================= SOAL & PEMBAHASAN ================= --}}
        @elseif ($room->status === 'main' && $room->fase !== 'klasemen' && $soal)
            @php
                $bahas = $room->fase === 'bahas';
                $jawabSaya = $jawabanSoal[$saya->id] ?? null;
                $peta = $soal->petaSkor();
                $terbaik = $soal->jawabanTerbaik();
                $tkp = $soal->subtes === 'TKP';
                $nomorTampil = $room->nomor + 1;
                $total = $room->jumlahSoal();
                $tiap = (int) $room->atur('klasemen_tiap');
            @endphp

            {{-- Strip atas: nomor, subtes, timer, yang sudah jawab --}}
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div class="flex items-center gap-2">
                    <span class="px-3 py-1 rounded-lg bg-charcoal-900 text-white font-display font-extrabold text-sm -rotate-1">SOAL {{ $nomorTampil }}/{{ $total }}</span>
                    <span class="px-2.5 py-1 rounded-lg bg-white border-2 border-charcoal-900 text-xs font-extrabold">{{ $subtesInfo[$soal->subtes][1] }} {{ $soal->subtes }} · {{ $soal->kategori }}</span>
                </div>
                <div class="flex items-center gap-2">
                    @if ($batas && ! $bahas)
                        <span wire:key="timer-{{ $room->nomor }}"
                              x-data="{ sisa: {{ max(0, (int) now()->diffInMilliseconds($batas)) }}, t: null,
                                        init() { const akhir = Date.now() + this.sisa; this.t = setInterval(() => { const lama = Math.ceil(this.sisa / 1000); this.sisa = Math.max(0, akhir - Date.now()); const kini = Math.ceil(this.sisa / 1000); if (kini < lama && kini > 0 && kini <= 5) suara('detak'); if (! this.sisa) { clearInterval(this.t); $wire.segarkan(); } }, 250); },
                                        destroy() { clearInterval(this.t); } }"
                              :class="sisa < 10000 ? 'bg-sunset-500 text-white animate-pulse' : 'bg-mustard-300'"
                              class="px-3 py-1 rounded-lg border-2 border-charcoal-900 font-mono font-extrabold text-sm">
                            ⏱️ <span x-text="(d => d >= 60 ? Math.floor(d / 60) + ':' + String(d % 60).padStart(2, '0') : d + ' dtk')(Math.ceil(sisa / 1000))"></span>
                        </span>
                    @endif
                    <span class="px-3 py-1 rounded-lg bg-white border-2 border-charcoal-900 text-xs font-extrabold">✍️ {{ $jawabanSoal->whereNotNull('pilihan')->whereIn('pemain_id', $aktif->pluck('id'))->count() }}/{{ $aktif->count() }} jawab</span>
                </div>
            </div>
            <div class="h-3 rounded-full bg-white border-2 border-charcoal-900 overflow-hidden mb-6">
                <div class="h-full bg-sage-600 transition-all" style="width: {{ round(($room->nomor + ($bahas ? 1 : 0)) / max(1, $total) * 100) }}%"></div>
            </div>

            {{-- Kartu soal --}}
            <div wire:key="kartu-{{ $room->nomor }}" x-data x-init="suara('soal')" class="relative bg-white rounded-2xl p-5 sm:p-7 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] -rotate-[0.4deg] mb-6 tempel-masuk">
                <div class="washi-tape selotip-tempel {{ $room->nomor % 2 ? 'washi-tape-sunset' : '' }}"></div>
                @php [$bacaanSoal, $teksSoal] = Matematika::pisahBacaan($soal->pertanyaan); @endphp
                @if ($soal->naskah)
                    {{-- TOEFL Listening: percakapan dibacakan suara (bahasa Inggris), maks. 3 kali putar per soal --}}
                    <div x-data="dengarSoal({ kunci: @js('skd-dengar-' . $room->id . '-' . $soal->id), baris: @js(\App\Models\SkdSoal::barisNaskah($soal->naskah)) })"
                         class="mb-4 rounded-xl border-2 border-charcoal-900/15 bg-cream-50 px-4 py-3 flex flex-wrap items-center gap-x-3 gap-y-2">
                        <span class="text-xs font-extrabold tracking-widest text-stone-500">🎧 LISTENING</span>
                        <template x-if="didukung">
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" x-show="! bicara" @click="putar()" :disabled="sisa <= 0"
                                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border-2 border-charcoal-900 text-sm font-extrabold shadow-[3px_3px_0_#1E1E1E] transition"
                                        :class="sisa > 0 ? 'bg-mustard-300 hover:bg-sunset-500 hover:text-white' : 'bg-stone-200 text-stone-500 shadow-none cursor-not-allowed'">
                                    <span>🔊</span><span x-text="sisa > 0 ? (dipakai ? 'Replay' : 'Play audio') : 'No plays left'"></span>
                                </button>
                                <button type="button" x-show="bicara" x-cloak @click="berhenti()"
                                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border-2 border-charcoal-900 bg-charcoal-900 text-white text-sm font-extrabold">
                                    <span class="animate-pulse">🔊</span> Playing… <span class="opacity-70">(stop)</span>
                                </button>
                                <span class="flex gap-1" :title="`${sisa} of ${maks} plays left`">
                                    <template x-for="n in maks" :key="n">
                                        <span class="w-2.5 h-2.5 rounded-full border-2 border-charcoal-900" :class="n <= sisa ? 'bg-sage-600' : 'bg-white'"></span>
                                    </template>
                                </span>
                                <span class="text-xs font-bold text-stone-500" x-text="`${sisa}/${maks} plays left`"></span>
                            </div>
                        </template>
                        <template x-if="! didukung">
                            <span class="text-xs font-bold text-stone-500">🔇 Browser ini belum bisa memutar suara, coba Chrome/Edge.</span>
                        </template>
                    </div>
                @endif
                @if ($bacaanSoal)
                    <details open class="group mb-4 rounded-xl border-2 border-charcoal-900/15 bg-cream-50">
                        <summary class="cursor-pointer list-none px-4 py-2 text-xs font-extrabold tracking-widest text-stone-500 flex justify-between">
                            <span>📖 {{ $soal->subtes === 'TOEFL' ? 'READING PASSAGE' : 'BACAAN' }}</span><span class="group-open:rotate-90 transition-transform">›</span>
                        </summary>
                        <div class="bacaan-soal px-4 pb-4 max-h-[45vh] overflow-y-auto text-sm sm:text-[15px] text-charcoal-800 leading-relaxed whitespace-pre-line">{{ Matematika::rapi($bacaanSoal) }}</div>
                    </details>
                @endif
                <p class="teks-soal text-base sm:text-lg font-semibold text-charcoal-900 leading-relaxed whitespace-pre-line">{{ Matematika::rapi($teksSoal) }}</p>
            </div>

            {{-- Hasil saya (saat pembahasan) --}}
            @if ($bahas)
                @php $skorSaya = $jawabSaya?->skor ?? 0; @endphp
                <div class="mb-5 flex justify-center relative" wire:key="cap-{{ $room->nomor }}"
                     x-data x-init="suara('{{ ! $jawabSaya?->pilihan ? 'habis' : ($skorSaya >= 5 ? 'benar' : ($skorSaya > 0 ? 'lumayan' : 'salah')) }}')">
                    @if ($skorSaya >= 5)
                        <span class="serpihan" aria-hidden="true">
                            @foreach (range(0, 17) as $n)
                                @php $sudut = $n / 18 * 6.283; $jarak = 90 + ($n * 37) % 70; @endphp
                                <i style="--x: {{ round(cos($sudut) * $jarak * 1.8) }}px; --y: {{ round(sin($sudut) * $jarak) }}px; --r: {{ ($n * 97) % 540 - 270 }}deg; --d: {{ ($n % 4) * 0.04 }}s; background: {{ ['#FF6B4A', '#F4B942', '#8DB89A', '#9CC5E8', '#FFB4A2'][$n % 5] }}"></i>
                            @endforeach
                        </span>
                    @endif
                    <div @class([
                        'px-5 py-2.5 rounded-2xl border-2 border-charcoal-900 font-display font-extrabold text-lg sm:text-xl shadow-[4px_4px_0_#1E1E1E] rotate-1 relative',
                        'cap-masuk' => $skorSaya > 0,
                        'goyang-salah' => $skorSaya === 0,
                        'bg-sage-600 text-white' => $skorSaya >= 5,
                        'bg-mustard-300' => $skorSaya > 0 && $skorSaya < 5,
                        'bg-sunset-500 text-white' => $skorSaya === 0,
                    ])>
                        @if (! $jawabSaya?->pilihan) ⏰ {{ $room->atur('waktu') ? 'Waktu habis, belum jawab' : 'Nggak sempat jawab' }}
                        @elseif ($skorSaya >= 5) 🎉 {{ $tkp ? 'Jawaban terbaik!' : 'BENAR!' }} +5 @if ($saya->beruntun >= 2) · 🔥 {{ $saya->beruntun }} beruntun @endif
                        @elseif ($tkp) 👍 +{{ $skorSaya }} poin (terbaik dapet 5)
                        @else 😅 Belum tepat, +0
                        @endif
                    </div>
                </div>
            @endif

            {{-- Pilihan jawaban. Simulasi CAT: klik opsi = tandai dulu, jawaban baru terkirim setelah "Yakin" --}}
            @php $konfirmasi = $room->simulasi() && ! $bahas && ! $jawabSaya; @endphp
            <div class="space-y-3" wire:key="wadah-opsi-{{ $room->nomor }}-{{ $jawabSaya ? 'sudah' : 'belum' }}"
                 @if (! $bahas && ! $jawabSaya) x-data="{ pilih: null, huruf: '' }" @keydown.window="if ($event.target.closest('input,textarea')) return; @if ($konfirmasi) if ($event.key === 'Enter' && pilih) { $event.preventDefault(); $refs.yakin.click(); return; } if ($event.key === 'Escape') { pilih = null; return; } @endif const i = 'abcde'.indexOf($event.key.toLowerCase()); const j = i >= 0 ? i : '12345'.indexOf($event.key); if (j >= 0) document.querySelector('[data-opsi=\'' + j + '\']')?.click()" @endif>
                @foreach ($urutan as $i => $asli)
                    @php
                        $tampil = chr(65 + $i);
                        $dipilihSaya = $jawabSaya?->pilihan === $asli;
                        $pemilih = $bahas ? $jawabanSoal->where('pilihan', $asli) : collect();
                        $benar = $bahas && ($tkp ? $peta[$asli] === 5 : $asli === $terbaik);
                        $salahSaya = $bahas && $dipilihSaya && ! $benar;
                    @endphp
                    <button type="button" data-opsi="{{ $i }}" wire:key="opsi-{{ $room->nomor }}-{{ $i }}" style="--i: {{ $i }}"
                            @if ($konfirmasi) @click="suara('klik'); pilih = '{{ $asli }}'; huruf = '{{ $tampil }}'" :class="pilih === '{{ $asli }}' && '!bg-cream-200 ring-4 ring-sunset-500/60 -translate-y-0.5'"
                            @elseif (! $bahas && ! $jawabSaya) wire:click="jawab('{{ $asli }}')" x-data @click="suara('klik')" @else disabled @endif
                            @class([
                                'w-full flex items-stretch text-left rounded-2xl border-2 border-charcoal-900 overflow-hidden transition-all bg-white geser-masuk',
                                $miringOpsi[$i],
                                'kunci-nyala' => $benar,
                                'goyang-salah' => $salahSaya,
                                'hover:-translate-y-0.5 hover:shadow-[5px_5px_0_#1E1E1E] shadow-[3px_3px_0_#1E1E1E]' => ! $bahas && ! $jawabSaya,
                                'ring-4 ring-sunset-500/60 shadow-[3px_3px_0_#1E1E1E]' => ! $bahas && $dipilihSaya,
                                'opacity-60' => ! $bahas && $jawabSaya && ! $dipilihSaya,
                                '!bg-[#E3F1E6] shadow-[4px_4px_0_#396145] !border-sage-700' => $benar,
                                '!bg-[#FFE3DC]' => $salahSaya,
                                'opacity-75' => $bahas && ! $benar && ! $salahSaya,
                            ])>
                        <span class="{{ $warnaOpsi[$i] }} w-12 sm:w-14 shrink-0 flex items-center justify-center font-display font-extrabold text-xl border-r-2 border-charcoal-900">{{ $tampil }}</span>
                        <span class="flex-1 px-4 py-3 text-sm sm:text-base font-semibold text-charcoal-900">{{ Matematika::rapi($soal->opsi()[$asli]) }}</span>
                        @if ($bahas)
                            <span class="shrink-0 flex items-center gap-1.5 pr-3 pl-1">
                                @foreach ($pemilih->take(4) as $j)
                                    @php $pp = $pemain->firstWhere('id', $j->pemain_id); @endphp
                                    @if ($pp) @include('livewire.skd.partials.avatar', ['k' => $tokoh($pp), 'ukuran' => 'w-7 h-7 text-sm -ml-2 first:ml-0']) @endif
                                @endforeach
                                @if ($pemilih->count() > 4)<span class="text-xs font-bold">+{{ $pemilih->count() - 4 }}</span>@endif
                                @if ($tkp)
                                    <span class="ml-1 px-2 py-0.5 rounded-md text-xs font-extrabold border-2 border-charcoal-900 {{ $peta[$asli] === 5 ? 'bg-sage-600 text-white' : 'bg-white' }}">{{ $peta[$asli] }} poin</span>
                                @elseif ($benar)
                                    <span class="ml-1 px-2 py-0.5 rounded-md text-xs font-extrabold bg-sage-600 text-white border-2 border-charcoal-900">✓ KUNCI</span>
                                @endif
                                @if ($salahSaya)<span class="ml-1 text-xs font-extrabold text-sunset-600">jawabanmu</span>@endif
                            </span>
                        @endif
                    </button>
                @endforeach

                @if ($konfirmasi)
                    <div x-show="pilih" x-cloak x-transition
                         class="sticky bottom-3 z-10 flex flex-wrap items-center justify-between gap-3 bg-charcoal-900 text-white rounded-2xl px-4 py-3 border-2 border-charcoal-900 shadow-[4px_4px_0_#E8A33D]">
                        <span class="font-display font-extrabold">Yakin dengan jawaban <span class="text-mustard-300" x-text="huruf"></span>? <span class="text-xs font-semibold opacity-75">nggak bisa diubah lagi</span></span>
                        <span class="flex gap-2">
                            <button type="button" @click="pilih = null" class="px-3 py-2 rounded-xl bg-white text-charcoal-900 text-sm font-extrabold border-2 border-charcoal-900">↩️ Ganti</button>
                            <button type="button" x-ref="yakin" @click="if (pilih) { $wire.jawab(pilih); pilih = null }" class="px-4 py-2 rounded-xl bg-sage-600 hover:bg-sage-700 text-white text-sm font-extrabold border-2 border-white">✅ Yakin, kunci</button>
                        </span>
                    </div>
                @endif
            </div>

            @if (! $bahas)
                <div class="mt-6 text-center">
                    @if ($jawabSaya)
                        <p class="font-hand text-2xl text-sage-700 font-bold">✅ Jawabanmu dikunci! Nunggu yang lain…</p>
                    @else
                        <p class="text-xs font-bold text-stone-500 hidden sm:block">{{ $room->simulasi() ? 'Tips: A–E buat milih, Enter buat ngunci, Esc buat batal' : 'Tips: bisa pencet tombol A–E di keyboard' }}</p>
                    @endif
                    <div class="flex justify-center flex-wrap gap-2 mt-3">
                        @foreach ($aktif as $p)
                            <span @class(['relative transition', 'opacity-30 grayscale' => ! $jawabanSoal->has($p->id)])>
                                @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-9 h-9 text-lg'])
                                @if ($jawabanSoal->has($p->id))<span class="absolute -bottom-1 -right-1 w-4 h-4 rounded-full bg-sage-600 text-white text-[9px] flex items-center justify-center border border-charcoal-900">✓</span>@endif
                            </span>
                        @endforeach
                    </div>
                    @if ($host && $jawabanSoal->whereIn('pemain_id', $aktif->pluck('id'))->count() < $aktif->count())
                        <button type="button" wire:click="tutupSoal" wire:confirm="Tutup soal sekarang? Yang belum jawab dapat nilai 0 ya." class="mt-5 px-4 py-2 rounded-xl bg-white hover:bg-mustard-300 text-sm font-extrabold border-2 border-charcoal-900">⏭️ Tutup soal & bahas</button>
                    @endif
                    @include('livewire.skd.partials.putus')
                </div>
            @else
                {{-- TOEFL Listening: naskah baru terlihat setelah soal ditutup --}}
                @if ($soal->naskah)
                    <div class="mt-8 relative bg-white p-5 pt-6 rounded-xl border-2 border-charcoal-900/15 kibar-masuk">
                        <h3 class="font-display font-extrabold text-lg text-charcoal-900 mb-2">🎧 Transcript</h3>
                        <div class="space-y-1.5 text-sm sm:text-base text-charcoal-800 leading-relaxed">
                            @foreach (\App\Models\SkdSoal::barisNaskah($soal->naskah) as [$siapa, $kalimat])
                                <p><b class="inline-block w-20 text-stone-500">{{ ['M' => 'Man', 'W' => 'Woman', 'N' => 'Narrator'][$siapa] }}:</b> {{ $kalimat }}</p>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Pembahasan & trik (soal TOEFL tanpa pembahasan tidak diberi teks pengganti berbahasa Indonesia) --}}
                @if ($room->atur('pembahasan') && ($soal->subtes !== 'TOEFL' || $soal->pembahasan || $soal->trik))
                    <div class="grid md:grid-cols-5 gap-5 mt-8">
                        <div class="md:col-span-3 relative bg-white p-5 pt-7 rounded-md -rotate-[0.6deg] shadow-[5px_5px_0_rgba(30,30,30,.15)] border border-charcoal-900/10 kibar-masuk" style="--tunda: .15s"
                             style="background-image: repeating-linear-gradient(#fff 0 27px, #E5DDD0 27px 28px);">
                            <div class="washi-tape washi-tape-sage"></div>
                            <h3 class="font-display font-extrabold text-lg text-charcoal-900 mb-1">📝 Cara Ngerjain</h3>
                            <p class="text-sm sm:text-base text-charcoal-800 leading-7 whitespace-pre-line">{{ Matematika::rapi($soal->pembahasan ?: 'Belum ada pembahasan untuk soal ini.', true) }}</p>
                        </div>
                        <div class="md:col-span-2 relative bg-mustard-300 p-5 pt-7 rotate-[1.2deg] shadow-[5px_5px_0_rgba(30,30,30,.2)] self-start kibar-masuk" style="--tunda: .4s; clip-path: polygon(0 0, 100% 0, 100% 92%, 92% 100%, 0 100%);"
>
                            <span class="absolute top-2 left-1/2 -translate-x-1/2 text-xl">📌</span>
                            <h3 class="font-hand text-3xl font-bold text-charcoal-900 leading-none mb-2">💡 Trik cepat</h3>
                            <p class="font-hand text-xl text-charcoal-900 leading-6">{{ Matematika::rapi($soal->trik ?: 'Baca pelan-pelan, coret opsi yang jelas salah dulu.') }}</p>
                        </div>
                    </div>
                @endif

                <div class="mt-8 text-center">
                    @php
                        $terakhir = $room->nomor >= $total - 1;
                        $keKlasemen = ! $terakhir && $tiap > 0 && ($room->nomor + 1) % $tiap === 0;
                    @endphp
                    @include('livewire.skd.partials.jeda', ['label' => $terakhir ? '🏁 Lihat Hasil Akhir' : ($keKlasemen ? '📊 Lihat Live Score' : 'Soal Berikutnya →')])
                </div>
            @endif

        {{-- ================= LIVE SCORE / HASIL AKHIR ================= --}}
        @elseif ($room->fase === 'klasemen' || $room->status === 'selesai')
            @php $selesai = $room->status === 'selesai'; @endphp
            <div class="text-center mb-6">
                <span class="inline-block px-3 py-1 rounded-lg {{ $selesai ? 'bg-sunset-500' : 'bg-sage-600' }} text-white font-display font-extrabold text-xs border-2 border-charcoal-900 -rotate-1">
                    {{ $selesai ? '🏁 HASIL AKHIR' : '📊 LIVE SCORE' }}
                </span>
                <h2 wire:key="judul-klasemen-{{ $room->nomor }}-{{ $room->status }}" x-data x-init="suara('{{ $selesai ? 'menang' : 'klasemen' }}')" class="font-display text-3xl sm:text-5xl font-extrabold text-charcoal-900 mt-2 tempel-masuk">
                    {{ $selesai ? 'Klasemen Akhir' : 'Setelah ' . ($room->nomor + 1) . ' dari ' . $room->jumlahSoal() . ' soal' }}
                </h2>
            </div>

            {{-- Podium tiga besar --}}
            @if ($klasemen->count() > 1)
                @php $podium = [1 => $klasemen->get(1), 0 => $klasemen->get(0), 2 => $klasemen->get(2)]; @endphp
                <div class="flex items-end justify-center gap-3 sm:gap-5 mb-8">
                    @foreach ($podium as $idx => $b)
                        @continue(! $b)
                        @php $k = $tokoh($b['pemain']); $tinggi = [0 => 'h-28 sm:h-36', 1 => 'h-20 sm:h-24', 2 => 'h-14 sm:h-16'][$idx]; @endphp
                        <div class="flex flex-col items-center w-24 sm:w-32">
                            <div class="polaroid-card !p-1.5 !pb-2 w-full {{ $miring[$idx] }} relative jatuh-masuk" style="--i: {{ [0 => 6, 1 => 4, 2 => 2][$idx] }}">
                                <span class="absolute -top-4 left-1/2 -translate-x-1/2 text-3xl ayun">{{ ['🥇', '🥈', '🥉'][$idx] }}</span>
                                @if ($k['foto'])
                                    <img src="{{ $k['foto'] }}" alt="{{ $k['nama'] }}" class="w-full aspect-square object-cover rounded-sm">
                                @else
                                    <div class="w-full aspect-square rounded-sm bg-cream-200 flex items-center justify-center text-4xl">{{ $k['emoji'] }}</div>
                                @endif
                                <div class="font-hand text-lg leading-none mt-1 text-center truncate">{{ $b['pemain']->nama }}</div>
                            </div>
                            <div style="--i: {{ [0 => 2, 1 => 1, 2 => 0][$idx] }}" class="naik-masuk w-full {{ $tinggi }} mt-2 rounded-t-xl border-2 border-charcoal-900 {{ [$warnaOpsi[1], $warnaOpsi[3], $warnaOpsi[4]][$idx] }} flex items-start justify-center pt-2 font-display font-extrabold text-xl">
                                {{ $b['skor'] }}
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Tabel klasemen --}}
            <div class="relative bg-cream-50 rounded-3xl p-4 sm:p-6 sticker-box !transform-none">
                <div class="washi-tape"></div>
                <div class="space-y-2.5">
                    @foreach ($klasemen as $b)
                        @php $k = $tokoh($b['pemain']); $gerak = $naikTurun[$b['pemain']->id] ?? 0; $ini = $b['pemain']->id === $saya->id; @endphp
                        <div wire:key="baris-{{ $room->nomor }}-{{ $b['pemain']->id }}" style="--i: {{ $loop->index }}" @class([
                            'flex items-center gap-3 rounded-2xl border-2 border-charcoal-900 px-3 py-2.5 bg-white geser-masuk',
                            '!bg-mustard-300 shadow-[3px_3px_0_#1E1E1E] -rotate-[0.4deg]' => $ini,
                        ])>
                            <span class="w-8 text-center font-display font-extrabold text-xl">{{ $b['posisi'] }}</span>
                            @include('livewire.skd.partials.avatar', ['k' => $k, 'ukuran' => 'w-10 h-10 text-xl'])
                            <div class="flex-1 min-w-0">
                                <div class="font-bold text-charcoal-900 truncate">{{ $b['pemain']->nama }} @if ($ini)<span class="font-hand text-lg text-sunset-600">(kamu)</span>@endif @if ($b['pemain']->keluar)<span class="text-[11px] font-bold text-stone-500">🚪 keluar</span>@endif @if ($b['pemain']->mulai_nomor > 0)<span class="text-[11px] font-bold text-stone-500">⏱️ nyusul dari soal {{ $b['pemain']->mulai_nomor + 1 }}</span>@endif</div>
                                <div class="text-[11px] font-bold text-stone-500">{{ $b['benar'] }} jawaban terbaik · {{ number_format($b['waktu'] / 1000, 0) }} dtk</div>
                            </div>
                            @if ($gerak > 0)<span class="text-sage-700 font-extrabold text-sm">▲{{ $gerak }}</span>
                            @elseif ($gerak < 0)<span class="text-sunset-600 font-extrabold text-sm">▼{{ abs($gerak) }}</span>@endif
                            <span class="font-display font-extrabold text-2xl w-14 text-right">{{ $b['skor'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            @if (! $selesai)
                <div class="mt-8 text-center">
                    @include('livewire.skd.partials.jeda', ['label' => 'Lanjut Soal Berikutnya →'])
                </div>
            @elseif (isset($rekap))
                @include('livewire.skd.partials.rekap')
            @endif
        @endif
    </div>

    {{-- Chat room (komponen terpisah, polling ringan sendiri) --}}
    @if ($saya)
        <livewire:skd.obrolan :room-id="$room->id" :key="'obrolan-' . $room->id . '-' . $saya->id" />
    @endif
</main>
