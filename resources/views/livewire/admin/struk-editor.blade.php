@php
    $input = 'w-full rounded-xl bg-white border-2 border-charcoal-900 px-3 py-2 text-sm text-charcoal-900 focus:outline-none focus:ring-2 focus:ring-sunset-500';
    $kecil = 'w-full rounded-lg bg-white border-2 border-charcoal-900/70 px-2.5 py-1.5 text-sm text-charcoal-900 focus:outline-none focus:ring-2 focus:ring-sunset-500 focus:border-charcoal-900';
    $rp = fn ($n) => 'Rp' . number_format((int) $n, 0, ',', '.');
    $estimasi = $mode === 'estimasi';
    $judulJenis = [
        'pengeluaran' => [$estimasi ? '💰 Estimasi Biaya' : '💰 Pengeluaran', 'Biaya-biaya trip. Dijumlah otomatis jadi TOTAL & patungan per orang.'],
        'statistik' => [$estimasi ? '📊 Baris Rencana' : '📊 Statistik Seru', 'Angka-angka lucu (mis. "Kali nyasar — 7 kali"). Tidak ikut dijumlah.'],
    ];
@endphp
<div x-data="{ fokus: null }">
    {{-- Judul halaman --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
        <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-charcoal-900">
            🧾 {{ $estimasi ? 'Struk Estimasi' : 'Struk Trip' }}
        </h1>
        <div class="flex items-center gap-2">
            <span wire:loading.delay class="text-xs font-bold text-stone-500">menyimpan…</span>
            <span wire:loading.remove class="text-xs font-bold text-sage-700">✓ tersimpan otomatis</span>
            @if ($struk)
                <a href="{{ $estimasi ? route('next-trip') . '#biaya' : route('home') . '#struk' }}" target="_blank"
                   class="px-3 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-bold hover:bg-mustard-300">Lihat di situs ↗</a>
            @endif
        </div>
    </div>
    <p class="text-sm text-charcoal-800/75 mb-5">
        @if ($estimasi)
            Struk rencana biaya di halaman Next Trip. <b>Kas terkumpul</b> dihitung otomatis dari menu <a href="{{ route('admin', 'setoran') }}" class="underline font-bold">💸 Setoran Kas</a>.
        @else
            Struk perjalanan yang sudah lewat. Landing page menampilkan <b>struk paling baru</b>.
        @endif
        Ketik langsung, struk di kanan ikut berubah.
    </p>

    @if (! $adaTrip)
        <div class="bg-white rounded-2xl p-6 sticker-box text-center">
            <p class="font-bold">Belum ada trip berikutnya.</p>
            <p class="text-sm text-charcoal-800/75 mt-1">Buat dulu di menu <a href="{{ route('admin', 'trip') }}" class="underline font-bold">✈️ Trip</a> dan centang "Trip berikutnya".</p>
        </div>
    @else
        {{-- Pilih struk (struk trip bisa lebih dari satu) --}}
        @if (! $estimasi)
            <div class="flex flex-wrap items-center gap-2 mb-6">
                @foreach ($daftarStruk as $s)
                    <button type="button" wire:click="pilih({{ $s->id }})" wire:key="pilih-{{ $s->id }}"
                            @class([
                                'px-3.5 py-1.5 rounded-xl text-sm font-bold border-2 border-charcoal-900',
                                'bg-charcoal-900 text-white' => $s->id === $receiptId,
                                'bg-white hover:bg-mustard-300' => $s->id !== $receiptId,
                            ])>
                        {{ $s->judul }} @if ($loop->first)<span class="text-[10px] font-extrabold opacity-70">• TAMPIL</span>@endif
                    </button>
                @endforeach
                <button type="button" wire:click="buatBaru" class="px-3.5 py-1.5 rounded-xl text-sm font-bold border-2 border-dashed border-charcoal-900 hover:bg-mustard-300">+ Struk trip baru</button>
            </div>
        @endif

        @if (! $struk)
            <div class="bg-white rounded-2xl p-6 sticker-box text-center">
                <p class="font-bold">Belum ada struk.</p>
                <p class="text-sm text-charcoal-800/75 mt-1">Klik "+ Struk trip baru" buat mulai.</p>
            </div>
        @else
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                {{-- ==================== KIRI: EDITOR ==================== --}}
                <div class="xl:col-span-7 space-y-6 min-w-0">

                    {{-- Langkah 1: kepala struk --}}
                    <section class="bg-white rounded-2xl p-5 sticker-box">
                        <h2 class="font-display font-extrabold text-lg mb-1"><span class="inline-flex w-7 h-7 rounded-lg bg-sunset-500 text-white items-center justify-center text-sm mr-1">1</span> Kepala & penutup struk</h2>
                        <p class="text-xs text-stone-500 mb-4">Bagian paling atas & paling bawah kertas struk.</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($field as $k => [$label, $aturan])
                                <div @class(['sm:col-span-2' => $k === 'pesan']) wire:key="kepala-{{ $k }}">
                                    <label for="k-{{ $k }}" class="block text-xs font-extrabold text-charcoal-800 mb-1">{{ $label }}</label>
                                    @if ($k === 'pesan')
                                        <textarea id="k-{{ $k }}" rows="2" wire:model.live.debounce.600ms="kepala.{{ $k }}" @focus="fokus = 'k-{{ $k }}'" @blur="fokus = null" class="{{ $input }}"></textarea>
                                    @else
                                        <input id="k-{{ $k }}" type="{{ in_array($k, ['jumlah_orang', 'kas_terkumpul']) ? 'number' : 'text' }}"
                                               @if ($k === 'kas_terkumpul') step="1000" min="0" @endif
                                               wire:model.live.debounce.600ms="kepala.{{ $k }}" @focus="fokus = 'k-{{ $k }}'" @blur="fokus = null" class="{{ $input }}">
                                    @endif
                                    @error("kepala.$k") <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            @endforeach
                        </div>
                    </section>

                    {{-- Langkah 2 & 3: baris pengeluaran & statistik --}}
                    @foreach (['pengeluaran', 'statistik'] as $n => $jenis)
                        @php $daftar = $struk->lines->where('jenis', $jenis)->values(); @endphp
                        <section class="bg-white rounded-2xl p-5 sticker-box" wire:key="seksi-{{ $jenis }}">
                            <h2 class="font-display font-extrabold text-lg mb-1"><span class="inline-flex w-7 h-7 rounded-lg bg-sunset-500 text-white items-center justify-center text-sm mr-1">{{ $n + 2 }}</span> {{ $judulJenis[$jenis][0] }}</h2>
                            <p class="text-xs text-stone-500 mb-4">{{ $judulJenis[$jenis][1] }}</p>

                            <div class="space-y-2">
                                @forelse ($daftar as $i => $line)
                                    <div wire:key="baris-{{ $line->id }}" @focusin="fokus = 'l-{{ $line->id }}'" @focusout="fokus = null"
                                         class="flex items-start gap-2 rounded-xl p-1.5 -mx-1.5 transition-colors"
                                         :class="fokus === 'l-{{ $line->id }}' && 'bg-mustard-300/50'">
                                        <span class="shrink-0 w-6 text-center text-xs font-extrabold text-stone-400 pt-2">{{ $i + 1 }}</span>
                                        <div class="flex-1 min-w-0">
                                            <input type="text" wire:model.live.debounce.600ms="baris.{{ $line->id }}.item" aria-label="Nama baris" class="{{ $kecil }}">
                                            @error("baris.{$line->id}.item") <p class="text-xs font-bold text-sunset-600 mt-0.5">{{ $message }}</p> @enderror
                                        </div>
                                        @if ($jenis === 'pengeluaran')
                                            <div class="w-36 shrink-0">
                                                <input type="number" min="0" step="1000" wire:model.live.debounce.600ms="baris.{{ $line->id }}.harga" aria-label="Harga" class="{{ $kecil }} text-right">
                                                @error("baris.{$line->id}.harga") <p class="text-xs font-bold text-sunset-600 mt-0.5">{{ $message }}</p> @enderror
                                            </div>
                                        @else
                                            <div class="w-20 shrink-0">
                                                <input type="text" wire:model.live.debounce.600ms="baris.{{ $line->id }}.qty" aria-label="Angka" placeholder="angka" class="{{ $kecil }} text-right">
                                            </div>
                                            <div class="w-24 shrink-0">
                                                <input type="text" wire:model.live.debounce.600ms="baris.{{ $line->id }}.satuan" aria-label="Satuan" placeholder="satuan" class="{{ $kecil }}">
                                            </div>
                                        @endif
                                        <div class="shrink-0 flex items-center gap-0.5 pt-0.5">
                                            <button type="button" wire:click="geser({{ $line->id }}, -1)" @disabled($loop->first) title="Naikkan" class="w-7 h-7 rounded-lg hover:bg-cream-200 disabled:opacity-25 font-bold">↑</button>
                                            <button type="button" wire:click="geser({{ $line->id }}, 1)" @disabled($loop->last) title="Turunkan" class="w-7 h-7 rounded-lg hover:bg-cream-200 disabled:opacity-25 font-bold">↓</button>
                                            <button type="button" wire:click="hapus({{ $line->id }})" wire:confirm="Hapus baris &quot;{{ $line->item }}&quot;?" title="Hapus" class="w-7 h-7 rounded-lg hover:bg-sunset-500 hover:text-white">🗑</button>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-sm text-stone-500 italic">Belum ada baris.</p>
                                @endforelse
                            </div>

                            {{-- Tambah baris baru --}}
                            <form wire:submit="tambah('{{ $jenis }}')" @focusin="fokus = 'baru-{{ $jenis }}'" @focusout="fokus = null"
                                  class="mt-4 pt-4 border-t-2 border-dashed border-charcoal-900/25">
                                <div class="text-xs font-extrabold text-sage-700 mb-2">+ Tambah baris baru <span class="font-bold text-stone-500">(muncul di bagian bawah {{ strtolower(strip_tags($judulJenis[$jenis][0])) }} — lihat struk di kanan)</span></div>
                                <div class="flex flex-wrap sm:flex-nowrap items-start gap-2">
                                    <div class="flex-1 min-w-[10rem]">
                                        <input type="text" wire:model="baru.{{ $jenis }}.item" placeholder="{{ $jenis === 'pengeluaran' ? 'mis. Bensin & tol' : 'mis. Kali nyasar' }}" aria-label="Nama baris baru" class="{{ $kecil }}">
                                        @error("baru.$jenis.item") <p class="text-xs font-bold text-sunset-600 mt-0.5">{{ $message }}</p> @enderror
                                    </div>
                                    @if ($jenis === 'pengeluaran')
                                        <div class="w-36 shrink-0">
                                            <input type="number" min="0" step="1000" wire:model="baru.pengeluaran.harga" placeholder="harga (Rp)" aria-label="Harga baris baru" class="{{ $kecil }} text-right">
                                            @error('baru.pengeluaran.harga') <p class="text-xs font-bold text-sunset-600 mt-0.5">{{ $message }}</p> @enderror
                                        </div>
                                    @else
                                        <div class="w-20 shrink-0">
                                            <input type="text" wire:model="baru.statistik.qty" placeholder="angka" aria-label="Angka baris baru" class="{{ $kecil }} text-right">
                                            @error('baru.statistik.qty') <p class="text-xs font-bold text-sunset-600 mt-0.5">{{ $message }}</p> @enderror
                                        </div>
                                        <div class="w-24 shrink-0">
                                            <input type="text" wire:model="baru.statistik.satuan" placeholder="satuan" aria-label="Satuan baris baru" class="{{ $kecil }}">
                                        </div>
                                    @endif
                                    <button type="submit" class="shrink-0 px-4 py-1.5 rounded-lg bg-sunset-500 hover:bg-sunset-600 text-white text-sm font-bold border-2 border-charcoal-900">Tambah</button>
                                </div>
                            </form>
                        </section>
                    @endforeach

                    {{-- Langkah 4: coretan tangan --}}
                    <section class="bg-white rounded-2xl p-5 sticker-box">
                        <h2 class="font-display font-extrabold text-lg mb-1"><span class="inline-flex w-7 h-7 rounded-lg bg-sunset-500 text-white items-center justify-center text-sm mr-1">4</span> ✏️ Coretan tangan</h2>
                        <p class="text-xs text-stone-500 mb-4">Tulisan tangan merah di samping struk, nempel ke baris tertentu. Opsional.</p>
                        <div class="space-y-2">
                            @foreach ($coretan as $i => $c)
                                <div wire:key="coretan-{{ $i }}" class="grid grid-cols-[6rem_minmax(0,1fr)_1.75rem] sm:grid-cols-[6rem_minmax(0,11rem)_minmax(0,1fr)_1.75rem] items-center gap-2"
                                     @focusin="fokus = 'c-{{ $i }}'" @focusout="fokus = null">
                                    <select wire:model.live="coretan.{{ $i }}.sisi" aria-label="Sisi" class="{{ $kecil }}">
                                        <option value="kiri">⬅ kiri</option>
                                        <option value="kanan">kanan ➡</option>
                                    </select>
                                    <select wire:model.live="coretan.{{ $i }}.baris" aria-label="Nempel di baris" class="{{ $kecil }}">
                                        @foreach ($tujuan as $nilai => $label)
                                            <option value="{{ $nilai }}">{{ \Illuminate\Support\Str::limit($label, 32) }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" wire:model.live.debounce.600ms="coretan.{{ $i }}.teks" placeholder="mis. gara-gara Salsa nambah terus" aria-label="Isi coretan" class="{{ $kecil }} col-span-3 sm:col-span-1 order-last sm:order-none font-hand text-lg !py-0.5">
                                    <button type="button" wire:click="hapusCoretan({{ $i }})" title="Hapus coretan" class="w-7 h-7 rounded-lg hover:bg-sunset-500 hover:text-white">🗑</button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" wire:click="tambahCoretan" class="mt-3 px-3.5 py-1.5 rounded-lg text-sm font-bold border-2 border-dashed border-charcoal-900 hover:bg-mustard-300">+ Tambah coretan</button>
                    </section>

                    @if (! $estimasi)
                        <div class="text-right">
                            <button type="button" wire:click="hapusStruk" wire:confirm="Hapus struk &quot;{{ $struk->judul }}&quot; beserta semua barisnya? Ini tidak bisa dibatalkan."
                                    class="text-xs font-bold text-sunset-600 hover:underline">Hapus struk ini</button>
                        </div>
                    @endif
                </div>

                {{-- ==================== KANAN: PRATINJAU STRUK ==================== --}}
                <aside class="xl:col-span-5 xl:sticky xl:top-20">
                    <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-2 text-center">👀 PRATINJAU • BEGINI TAMPILANNYA DI SITUS</div>
                    @php
                        $k = fn ($key) => "fokus === 'k-$key' && 'pratinjau-aktif'";
                        $coretanDi = collect($coretan)->filter(fn ($c) => trim($c['teks'] ?? '') !== '')->groupBy('baris');
                        $tulisCoretan = function ($kunci) use ($coretanDi) {
                            return $coretanDi->get($kunci, collect())->map(fn ($c) =>
                                '<div class="anotasi !text-lg ' . ($c['sisi'] === 'kanan' ? 'text-right' : 'text-left') . '">' . ($c['sisi'] === 'kanan' ? '' : '↖ ') . e($c['teks']) . ($c['sisi'] === 'kanan' ? ' ↗' : '') . '</div>'
                            )->implode('');
                        };
                    @endphp
                    <div class="struk-kertas instan pratinjau px-5 pt-6 pb-9 max-w-sm mx-auto rounded-t-lg">
                        <div class="text-center">
                            <div class="text-lg font-bold tracking-widest" :class="{{ $k('toko') }}">{{ $struk->toko }}</div>
                            <div class="text-[11px] leading-snug opacity-80" :class="{{ $k('alamat') }}">{{ $struk->alamat }}</div>
                            <div class="text-[11px] opacity-80 overflow-hidden whitespace-nowrap">=====================================</div>
                        </div>
                        <div class="struk-baris mt-2" :class="{{ $k('nomor') }}"><span>No. Struk</span><span>{{ $struk->nomor }}</span></div>
                        <div class="struk-baris" :class="{{ $k('periode') }}"><span>Periode</span><span>{{ $struk->periode }}</span></div>
                        <div class="struk-baris" :class="{{ $k('kasir') }}"><span>Kasir</span><span>{{ $struk->kasir }}</span></div>
                        <div class="struk-baris" :class="{{ $k('jumlah_orang') }}"><span>Pelanggan</span><span>{{ $struk->jumlah_orang }} orang</span></div>

                        @foreach (['statistik', 'pengeluaran'] as $jenis)
                            @php $daftar = $struk->lines->where('jenis', $jenis)->values(); @endphp
                            <div class="struk-garis"></div>
                            <div class="text-center text-xs font-bold tracking-[.3em] mb-1">
                                {{ $jenis === 'statistik' ? ($estimasi ? 'RENCANA' : 'STATISTIK') : ($estimasi ? 'ESTIMASI BIAYA' : 'PENGELUARAN') }}
                            </div>
                            @foreach ($daftar as $i => $line)
                                <div wire:key="pratinjau-{{ $line->id }}" @class(['struk-baris', 'baris-baru' => $sorot === (string) $line->id])
                                     :class="fokus === 'l-{{ $line->id }}' && 'pratinjau-aktif'">
                                    <span class="nama">{{ $line->item }}</span>
                                    <span class="whitespace-nowrap">{{ $jenis === 'statistik' ? trim($line->qty . ' ' . $line->satuan) : $rp($line->harga) }}</span>
                                </div>
                                {!! $tulisCoretan("$jenis-" . ($i + 1)) !!}
                            @endforeach
                            {{-- Bayangan baris baru saat sedang diisi --}}
                            <div x-show="fokus === 'baru-{{ $jenis }}'" x-cloak class="struk-baris pratinjau-aktif border border-dashed border-sunset-500">
                                <span class="nama" x-text="$wire.baru.{{ $jenis }}.item || '＋ baris baru di sini'"></span>
                                @if ($jenis === 'statistik')
                                    <span class="whitespace-nowrap" x-text="[$wire.baru.statistik.qty, $wire.baru.statistik.satuan].join(' ').trim()"></span>
                                @else
                                    <span class="whitespace-nowrap" x-text="$wire.baru.pengeluaran.harga ? 'Rp' + Number($wire.baru.pengeluaran.harga).toLocaleString('id-ID') : 'Rp…'"></span>
                                @endif
                            </div>
                        @endforeach

                        <div class="struk-garis"></div>
                        <div class="struk-baris font-bold text-[15px]"><span>{{ $estimasi ? 'TOTAL ESTIMASI' : 'TOTAL' }}</span><span>{{ $rp($struk->total()) }}</span></div>
                        {!! $tulisCoretan('total') !!}
                        <div class="struk-baris"><span>Patungan / orang (÷{{ $struk->jumlah_orang }})</span><span>{{ $rp($struk->perOrang()) }}</span></div>
                        <div class="struk-baris" :class="{{ $k('kas_terkumpul') }}"><span>Kas terkumpul</span><span>{{ $rp($struk->kasTerkumpul()) }}</span></div>
                        @php $sisa = $struk->sisaKas(); @endphp
                        <div class="struk-baris font-bold"><span>{{ $sisa < 0 ? 'KAS KURANG' : 'SISA KAS' }}</span><span>{{ $rp(abs($sisa)) }}</span></div>
                        {!! $tulisCoretan('sisa') !!}

                        <div class="struk-garis"></div>
                        <div class="text-center text-[12px] leading-relaxed" :class="{{ $k('pesan') }}">
                            <div class="font-bold">{{ $estimasi ? '*** BELUM LUNAS ***' : '*** LUNAS ***' }}</div>
                            <div>{!! nl2br(e($struk->pesan)) !!}</div>
                            <div class="barcode h-8 w-4/5 mx-auto mt-3"></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 mt-4 max-w-sm mx-auto text-center">
                        <div class="bg-white rounded-xl border-2 border-charcoal-900 p-2">
                            <div class="font-display font-extrabold text-sunset-500">{{ $rp($struk->total()) }}</div>
                            <div class="text-[11px] font-bold">total</div>
                        </div>
                        <div class="bg-mustard-300/70 rounded-xl border-2 border-charcoal-900 p-2">
                            <div class="font-display font-extrabold">{{ $rp($struk->perOrang()) }}</div>
                            <div class="text-[11px] font-bold">patungan / orang</div>
                        </div>
                    </div>
                </aside>
            </div>
        @endif
    @endif
</div>
