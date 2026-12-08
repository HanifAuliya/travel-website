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
        @php
            $infoField = collect($def['field'])->map(fn ($f, $k) => [
                'k' => $k, 'label' => $f['label'], 'tipe' => $f['tipe'],
                'opsi' => $f['tipe'] === 'select' ? ($f['opsi'])() : null,
            ])->values();
            $adaPratinjau = view()->exists("livewire.admin.pratinjau.{$resource}");
        @endphp
        <div x-data="pratinjauAdmin(@js($infoField), @js($def['urut_pratinjau']), @js($def['pratinjau_konteks'] ? ($def['pratinjau_konteks'])() : []))"
             @class(['grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_22rem] 2xl:grid-cols-[minmax(0,1fr)_26rem] gap-6 items-start' => $adaPratinjau])>
        <div class="min-w-0">
        {{-- Form tambah / ubah --}}
        @if ($editId !== null)
            <form wire:key="form-{{ $editId }}" wire:submit="simpan" class="min-w-0 bg-mustard-300/60 rounded-2xl p-5 sticker-box mb-6">
                <h2 class="font-display font-extrabold text-lg mb-4">{{ $editId === 'baru' ? 'Tambah data' : 'Ubah data' }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($def['field'] as $k => $f)
                        @if ($k === 'lat' && isset($def['field']['lng']))
                            <div class="md:col-span-2" wire:key="pilih-lokasi">@include('livewire.admin.partials.pilih-lokasi')</div>
                        @endif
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
                    @php $grupSebelum = null; @endphp
                    @forelse ($baris as $model)
                        @if ($def['grup_baris'])
                            @php $grup = ($def['grup_baris'])($model); @endphp
                            @if ($grup !== $grupSebelum)
                                <tr wire:key="grup-{{ md5($grup) }}" class="bg-mustard-300/50 border-y-2 border-charcoal-900/15">
                                    <td colspan="{{ count($def['kolom']) + 1 }}" class="px-4 py-2 font-display font-extrabold text-sm text-charcoal-900">🗓️ {{ $grup }}</td>
                                </tr>
                                @php $grupSebelum = $grup; @endphp
                            @endif
                        @endif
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
        </div>

        {{-- Pratinjau: semua item seperti di situs; yang sedang diubah/ditambah disorot --}}
        @if ($adaPratinjau)
            <aside class="xl:sticky xl:top-6">
                <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-2 text-center">👀 BEGINI TAMPILANNYA DI SITUS</div>
                <div class="text-xs font-bold text-center mb-3 min-h-[1.25rem]">
                    <span x-show="editId == null" class="text-charcoal-800/60">Klik <b>Ubah</b> atau <b>+ Tambah</b>, nanti bagiannya disorot di sini.</span>
                    <span x-show="editId != null && ! baru" x-cloak class="px-2 py-0.5 rounded-md bg-mustard-300 border border-charcoal-900">✏️ Yang disorot kuning lagi diubah<span x-show="jumlah" x-text="` • ${jumlah} kolom berubah`"></span></span>
                    <span x-show="baru" x-cloak class="px-2 py-0.5 rounded-md bg-sage-500 text-white border border-charcoal-900">➕ Data baru disorot hijau di posisinya</span>
                </div>
                <div x-ref="panel" x-effect="ikutiSorotan()"
                     class="pratinjau-situs bg-cream-100 rounded-2xl border-2 border-dashed border-charcoal-900/30 p-4 sm:p-5 xl:max-h-[calc(100vh-7rem)] overflow-y-auto overflow-x-hidden">
                    @include("livewire.admin.pratinjau.{$resource}")
                </div>
                <p x-show="editId != null" x-cloak class="text-[11px] text-center text-charcoal-800/60 mt-2">Belum tersimpan — pencet Simpan kalau udah oke.</p>
            </aside>
        @endif
        </div>
    @endif
</div>
