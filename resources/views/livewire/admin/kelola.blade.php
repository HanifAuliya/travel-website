@php
    $input = 'w-full rounded-xl bg-white border-2 border-charcoal-900 px-3 py-2 text-sm text-charcoal-900 focus:outline-none focus:ring-2 focus:ring-sunset-500';
@endphp
<div>
    <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
        <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-charcoal-900">{{ $def['ikon'] }} {{ $def['label'] }}</h1>
        @if ($def['bisa_tambah'] && $adaTrip && $editId === null)
            <button type="button" wire:click="tambah" class="px-4 py-2 rounded-xl bg-sunset-500 hover:bg-sunset-600 text-white text-sm font-bold border-2 border-charcoal-900">+ Tambah</button>
        @endif
    </div>
    @if ($def['catatan'])
        <p class="text-sm text-charcoal-800/75 mb-5">{{ $def['catatan'] }}</p>
    @endif
    @if ($def['cari'] && $editId === null)
        <div class="mb-4 max-w-md">
            <input type="search" wire:model.live.debounce.400ms="cari" placeholder="🔎 Cari {{ strtolower($def['label']) }}…" class="{{ $input }}" aria-label="Cari">
        </div>
    @endif

    @if (! $adaTrip)
        <div class="bg-white rounded-2xl p-6 sticker-box text-center">
            <p class="font-bold">Belum ada trip berikutnya.</p>
            <p class="text-sm text-charcoal-800/75 mt-1">Buat dulu di menu <a href="{{ route('admin', 'trip') }}" class="underline font-bold">✈️ Trip</a> dan centang "Trip berikutnya".</p>
        </div>
    @else
        {{-- Form tambah / ubah --}}
        @if ($editId !== null)
            @php
                $infoField = collect($def['field'])->map(fn ($f, $k) => [
                    'k' => $k, 'label' => $f['label'], 'tipe' => $f['tipe'],
                    'opsi' => $f['tipe'] === 'select' ? ($f['opsi'])() : null,
                ])->values();
            @endphp
            <div wire:key="form-{{ $editId }}" x-data="strukPerubahan(@js($asli), @js($infoField), @js($editId === 'baru'))"
                 class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start mb-6">
            <form wire:submit="simpan" class="lg:col-span-7 min-w-0 bg-mustard-300/60 rounded-2xl p-5 sticker-box">
                <h2 class="font-display font-extrabold text-lg mb-4">{{ $editId === 'baru' ? 'Tambah data' : 'Ubah data' }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($def['field'] as $k => $f)
                        <div @class(['md:col-span-2' => in_array($f['tipe'], ['textarea', 'gambar'])]) wire:key="field-{{ $k }}">
                            @if ($f['tipe'] === 'checkbox')
                                <label class="flex items-center gap-2.5 font-bold text-sm mt-6">
                                    <input type="checkbox" wire:model="data.{{ $k }}" class="w-5 h-5 accent-sunset-500">
                                    {{ $f['label'] }}
                                </label>
                            @else
                                <label for="f-{{ $k }}" class="block text-xs font-extrabold text-charcoal-800 mb-1">
                                    {{ $f['label'] }} @if (in_array('required', $f['aturan'], true))<span class="text-sunset-600">*</span>@endif
                                </label>
                                @switch($f['tipe'])
                                    @case('textarea')
                                        <textarea id="f-{{ $k }}" wire:model="data.{{ $k }}" rows="3" class="{{ $input }}"></textarea>
                                        @break
                                    @case('select')
                                        <select id="f-{{ $k }}" wire:model="data.{{ $k }}" class="{{ $input }}">
                                            @unless (array_key_exists('', ($f['opsi'])()))
                                                <option value="">— pilih —</option>
                                            @endunless
                                            @foreach (($f['opsi'])() as $nilai => $label)
                                                <option value="{{ $nilai }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        @break
                                    @case('number')
                                    @case('rupiah')
                                        <input id="f-{{ $k }}" type="number" step="{{ $f['step'] ?? ($f['tipe'] === 'rupiah' ? 1000 : 1) }}" wire:model="data.{{ $k }}" class="{{ $input }}" inputmode="decimal">
                                        @break
                                    @case('date')
                                        <input id="f-{{ $k }}" type="date" wire:model="data.{{ $k }}" class="{{ $input }}">
                                        @break
                                    @case('datetime')
                                        <input id="f-{{ $k }}" type="datetime-local" wire:model="data.{{ $k }}" class="{{ $input }}">
                                        @break
                                    @case('gambar')
                                        @php $fileBaru = $unggah[$k] ?? null; @endphp
                                        <div class="flex items-start gap-3">
                                            @if ($fileBaru && method_exists($fileBaru, 'temporaryUrl') && $fileBaru->isPreviewable())
                                                <img src="{{ $fileBaru->temporaryUrl() }}" alt="" class="w-16 h-16 rounded-lg object-cover border-2 border-sunset-500 shrink-0">
                                            @elseif (filled($data[$k] ?? null))
                                                <img src="{{ \App\Models\Member::resolveImage($data[$k], null, '?') }}" alt="" class="w-16 h-16 rounded-lg object-cover border-2 border-charcoal-900 shrink-0">
                                            @endif
                                            <div class="flex-1 min-w-0 space-y-2">
                                                <label class="flex items-center gap-2 px-3 py-2 rounded-xl border-2 border-dashed border-charcoal-900 bg-cream-50 hover:bg-mustard-300/40 cursor-pointer text-sm font-bold">
                                                    📤 <span wire:loading.remove wire:target="unggah.{{ $k }}">{{ $fileBaru ? 'Ganti file…' : 'Upload foto dari perangkat' }}</span>
                                                    <span wire:loading wire:target="unggah.{{ $k }}">Mengunggah…</span>
                                                    <input type="file" accept="image/*" wire:model="unggah.{{ $k }}" class="sr-only">
                                                </label>
                                                <input id="f-{{ $k }}" type="text" wire:model.blur="data.{{ $k }}" placeholder="…atau tempel URL / path" class="{{ $input }}">
                                            </div>
                                        </div>
                                        @error('unggah.' . $k) <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror
                                        @break
                                    @default
                                        <input id="f-{{ $k }}" type="text" wire:model="data.{{ $k }}" class="{{ $input }}">
                                @endswitch
                            @endif
                            @if (! empty($f['bantuan']))
                                <p class="text-[11px] text-charcoal-800/60 mt-1">{{ $f['bantuan'] }}</p>
                            @endif
                            @error("data.$k") <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>
                <div class="flex gap-2 mt-5">
                    <button type="submit" wire:loading.attr="disabled" class="px-5 py-2 rounded-xl bg-charcoal-900 hover:bg-sage-600 text-white text-sm font-bold border-2 border-charcoal-900"
                            x-text="! baru && jumlah ? `Simpan ${jumlah} perubahan` : 'Simpan'">Simpan</button>
                    <button type="button" wire:click="batal" class="px-5 py-2 rounded-xl bg-white text-sm font-bold border-2 border-charcoal-900">Batal</button>
                </div>
            </form>

            {{-- Pratinjau: tampilan di situs + struk perubahan --}}
            @php
                $adaPratinjau = view()->exists("livewire.admin.pratinjau.{$resource}");
                // URL foto untuk pratinjau: file yang baru diunggah, atau path/URL yang terisi.
                $gbr = collect($def['field'])->filter(fn ($f) => $f['tipe'] === 'gambar')->map(function ($f, $k) use ($data, $unggah) {
                    $baru = $unggah[$k] ?? null;
                    if ($baru && method_exists($baru, 'temporaryUrl') && $baru->isPreviewable()) {
                        return $baru->temporaryUrl();
                    }

                    return filled($data[$k] ?? null) ? \App\Models\Member::resolveImage($data[$k], null, '?') : null;
                })->all();
            @endphp
            <aside class="lg:col-span-5 lg:sticky lg:top-20">
                @if ($adaPratinjau)
                    <div class="flex justify-center gap-2 mb-3" role="tablist">
                        <button type="button" role="tab" @click="tab = 'tampilan'" :aria-selected="tab === 'tampilan'"
                                :class="tab === 'tampilan' ? 'bg-charcoal-900 text-white -rotate-1' : 'bg-white hover:bg-mustard-300'"
                                class="px-3.5 py-1.5 rounded-xl border-2 border-charcoal-900 text-xs font-extrabold transition">👀 Tampilan di situs</button>
                        <button type="button" role="tab" @click="tab = 'struk'" :aria-selected="tab === 'struk'"
                                :class="tab === 'struk' ? 'bg-charcoal-900 text-white rotate-1' : 'bg-white hover:bg-mustard-300'"
                                class="px-3.5 py-1.5 rounded-xl border-2 border-charcoal-900 text-xs font-extrabold transition">
                            🧾 Struk perubahan <span x-show="jumlah" x-text="jumlah" class="ml-1 px-1.5 rounded-md bg-sunset-500 text-white"></span>
                        </button>
                    </div>
                    <div x-show="tab === 'tampilan'">
                        <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-3 text-center">👀 BEGINI NANTI TAMPIL DI SITUS • IKUT BERUBAH SELAGI NGETIK</div>
                        <div class="pratinjau-situs bg-cream-100 rounded-2xl border-2 border-dashed border-charcoal-900/30 p-5 sm:p-6 overflow-hidden">
                            @include("livewire.admin.pratinjau.{$resource}")
                        </div>
                        <p class="text-[11px] text-center text-charcoal-800/60 mt-2">Belum tersimpan — pencet Simpan kalau udah oke.</p>
                    </div>
                @endif
                <div @if ($adaPratinjau) x-show="tab === 'struk'" x-cloak @endif>
                <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-2 text-center">🧾 PRATINJAU PERUBAHAN • CEK DULU SEBELUM SIMPAN</div>
                <div class="struk-kertas instan px-5 pt-6 pb-9 max-w-sm mx-auto rounded-t-lg">
                    <div class="text-center">
                        <div class="text-lg font-bold tracking-widest">ADMIN GENG</div>
                        <div class="text-[11px] leading-snug opacity-80">{{ $def['ikon'] }} {{ strtoupper($def['label']) }}</div>
                        <div class="text-[11px] opacity-80 overflow-hidden whitespace-nowrap">=====================================</div>
                    </div>
                    <div class="struk-baris mt-2"><span>Transaksi</span><span>{{ $editId === 'baru' ? 'DATA BARU' : 'UBAH DATA' }}</span></div>
                    @if ($editId !== 'baru')
                        <div class="struk-baris"><span>No. Data</span><span>#{{ $editId }}</span></div>
                    @endif
                    <div class="struk-baris"><span>Tanggal</span><span>{{ now()->locale('id')->translatedFormat('j M Y H.i') }}</span></div>
                    <div class="struk-baris"><span>Kasir</span><span>{{ auth()->user()?->name ?? 'admin' }}</span></div>

                    <div class="struk-garis"></div>
                    <div class="text-center text-xs font-bold tracking-[.3em] mb-1">RINCIAN</div>
                    <template x-for="f in field" :key="f.k">
                        <div class="py-1 border-b border-dotted border-charcoal-900/25 last:border-0" :class="! berubah(f) && 'opacity-45'">
                            <div class="struk-baris">
                                <span class="nama font-bold" x-text="(berubah(f) ? (baru ? '＋ ' : '✎ ') : '') + f.label"></span>
                                <span class="text-[11px] whitespace-nowrap" x-text="berubah(f) ? (baru ? 'isi' : 'diubah') : 'tetap'"></span>
                            </div>
                            <template x-if="berubah(f) && ! baru">
                                <div class="text-[12px] leading-snug line-through text-stone-500 break-words line-clamp-3" x-text="teks(f, asli[f.k])"></div>
                            </template>
                            <div class="text-[12px] leading-snug break-words whitespace-pre-line" :class="berubah(f) ? 'bg-mustard-300/80 font-bold px-1 -mx-1 rounded' : 'line-clamp-2'" x-text="(berubah(f) && ! baru ? '→ ' : '') + nilaiBaru(f)"></div>
                        </div>
                    </template>

                    <div class="struk-garis"></div>
                    <div class="struk-baris font-bold text-[15px]"><span x-text="baru ? 'KOLOM TERISI' : 'TOTAL PERUBAHAN'"></span><span x-text="jumlah + ' item'"></span></div>
                    <div class="struk-garis"></div>
                    <div class="text-center text-[12px] leading-relaxed">
                        <div class="font-bold" x-text="jumlah ? '*** BELUM DISIMPAN ***' : '*** BELUM ADA YANG DIUBAH ***'"></div>
                        <div>Cek lagi ya, kalau udah oke pencet Simpan.</div>
                        <div class="barcode h-8 w-4/5 mx-auto mt-3"></div>
                    </div>
                </div>
                </div>
            </aside>
            </div>
        @endif

        {{-- Tabel --}}
        <div class="bg-white rounded-2xl sticker-box overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[11px] font-extrabold tracking-wider text-stone-500 border-b-2 border-charcoal-900/10">
                        @foreach ($judulKolom as $judul)
                            <th class="px-4 py-3 whitespace-nowrap">{{ strtoupper($judul) }}</th>
                        @endforeach
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($baris as $model)
                        <tr wire:key="baris-{{ $model->getKey() }}" @class(['border-b border-charcoal-900/5 hover:bg-cream-50', 'bg-mustard-300/30' => $editId == $model->getKey() && $editId !== 'baru'])>
                            @foreach ($def['kolom'] as $kolom)
                                @php [$jenis, $isi] = $sel($model, $kolom); @endphp
                                <td class="px-4 py-2.5 align-middle">
                                    @if ($jenis === 'gambar')
                                        <img src="{{ $isi }}" alt="" class="w-10 h-10 rounded-lg object-cover border border-charcoal-900/20" loading="lazy">
                                    @else
                                        {{ $isi }}
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                @if ($def['bisa_ubah'])
                                    <button type="button" wire:click="ubah(@js($model->getKey()))" class="px-2.5 py-1 rounded-lg text-xs font-bold border-2 border-charcoal-900 hover:bg-mustard-300">Ubah</button>
                                @endif
                                @if ($def['bisa_hapus'])
                                    <button type="button" wire:click="hapus(@js($model->getKey()))" wire:confirm="Yakin hapus data ini? Tidak bisa dibatalkan."
                                            class="px-2.5 py-1 rounded-lg text-xs font-bold border-2 border-sunset-500 text-sunset-600 hover:bg-sunset-500 hover:text-white">Hapus</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($def['kolom']) + 1 }}" class="px-4 py-8 text-center text-stone-500">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($baris->hasPages())
            <div class="flex items-center justify-between mt-4 text-sm font-bold">
                <button type="button" wire:click="previousPage" @disabled($baris->onFirstPage()) class="px-3 py-1.5 rounded-lg border-2 border-charcoal-900 bg-white disabled:opacity-40">← Sebelumnya</button>
                <span class="text-stone-500">Halaman {{ $baris->currentPage() }} / {{ $baris->lastPage() }}</span>
                <button type="button" wire:click="nextPage" @disabled(! $baris->hasMorePages()) class="px-3 py-1.5 rounded-lg border-2 border-charcoal-900 bg-white disabled:opacity-40">Berikutnya →</button>
            </div>
        @endif
    @endif
</div>
