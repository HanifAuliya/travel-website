@php
    $rotations = ['-rotate-1', 'rotate-2', '-rotate-2', 'rotate-1'];
    $lightboxData = $this->photos->map(fn ($p) => [
        'image' => $p->url(), 'tab' => $p->tab, 'title' => $p->title, 'story' => $p->story,
        'handnote' => $p->handnote, 'meta' => $p->date_label . ' • Difoto oleh ' . $p->credit,
    ])->values();
@endphp
<section id="recap" class="py-16 sm:py-24 px-4 sm:px-8 border-b-2 border-charcoal-900">
    {{-- wire:key berubah per tab & saat ada foto baru, jadi data lightbox (Alpine) ikut diperbarui --}}
    <div class="max-w-6xl mx-auto" x-data="lightbox(@js($lightboxData))" wire:key="galeri-{{ \Illuminate\Support\Str::slug($tab) }}-{{ \Illuminate\Support\Str::slug($tempat) }}-{{ $this->photos->count() }}-{{ $this->photos->max('id') }}">
        <div class="text-center max-w-2xl mx-auto mb-10 reveal">
            <span class="inline-block px-3 py-1 rounded-lg bg-sunset-500 text-white font-display font-extrabold text-xs border-2 border-charcoal-900 mb-2 -rotate-1">
                📸 DISPOSABLE CAM DUMP
            </span>
            <h2 class="font-display text-3xl sm:text-5xl font-extrabold text-charcoal-900">Recap Trip & Galeri Polaroid</h2>
            <p class="text-charcoal-800/80 text-sm sm:text-base mt-2">
                Filter berdasarkan tempat atau momen. Klik fotonya buat lihat ukuran penuh + cerita receh di balik layar!
            </p>

            <div class="flex flex-wrap items-center justify-center gap-2.5 mt-6">
                @foreach (['all' => null] + $tabs as $key => $emoji)
                    <button type="button" wire:click="pilihTab(@js($key))"
                            @class([
                                'px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold border-2 border-charcoal-900 transition-all',
                                'bg-charcoal-900 text-white' => $tab === $key,
                                'bg-white text-charcoal-900 hover:bg-mustard-300' => $tab !== $key,
                            ])>
                        {{ $key === 'all' ? 'Semua Jepretan' : $emoji . ' ' . $key }}
                    </button>
                @endforeach
            </div>

            @if ($this->daftarTempat)
                <div class="flex flex-wrap items-center justify-center gap-2 mt-3" aria-label="Filter tempat">
                    <span class="font-hand text-xl text-charcoal-800 mr-1">📍 di mana?</span>
                    @foreach (['' => array_sum($this->daftarTempat)] + $this->daftarTempat as $nama => $jumlah)
                        <button type="button" wire:click="pilihTempat(@js($nama))"
                                @class([
                                    'px-3 py-1.5 rounded-full text-xs font-bold border-2 border-dashed border-charcoal-900 transition-all',
                                    'bg-sage-600 text-white border-solid' => $tempat === $nama,
                                    'bg-cream-100 text-charcoal-900 hover:bg-mustard-300' => $tempat !== $nama,
                                ])>
                            {{ $nama === '' ? 'Semua tempat' : $nama }}
                            <span class="opacity-60 font-mono">{{ $jumlah }}</span>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Upload foto dari HP --}}
        <div x-data="{ buka: false }" @foto-terupload.window="buka = false" class="max-w-xl mx-auto mb-10">
            <div class="text-center">
                <button type="button" @click="buka = !buka" class="px-5 py-2.5 rounded-xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-bold text-sm sticker-box inline-flex items-center gap-2">
                    <span x-text="buka ? '✕ Batal' : '📤 Tambah Foto dari HP'">📤 Tambah Foto dari HP</span>
                </button>
            </div>
            @php $input = 'w-full rounded-xl bg-white border-2 border-charcoal-900 px-3 py-2 text-sm text-charcoal-900 focus:outline-none focus:ring-2 focus:ring-sunset-500'; @endphp
            <form x-cloak x-show="buka" x-transition wire:submit="upload" class="mt-5 bg-mustard-300/70 rounded-2xl p-5 sticker-box space-y-3 text-left">
                <label class="block">
                    <span class="flex items-center justify-center gap-3 rounded-xl border-2 border-dashed border-charcoal-900 bg-white/70 hover:bg-white p-4 cursor-pointer text-sm font-bold">
                        @if ($foto && ! $errors->has('foto') && method_exists($foto, 'isPreviewable') && $foto->isPreviewable())
                            <img src="{{ $foto->temporaryUrl() }}" alt="Pratinjau" class="w-20 h-20 object-cover rounded-lg border-2 border-charcoal-900">
                            <span>Ganti foto</span>
                        @else
                            <span wire:loading.remove wire:target="foto">📷 Pilih / ambil foto</span>
                        @endif
                        <span wire:loading wire:target="foto">⏳ Lagi upload…</span>
                    </span>
                    <input type="file" wire:model="foto" accept="image/jpeg,image/png,image/webp" class="sr-only">
                </label>
                @error('foto') <p class="text-xs font-bold text-sunset-600">{{ $message }}</p> @enderror

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <select wire:model="pengirim" class="{{ $input }} font-bold" aria-label="Nama pengirim">
                            <option value="">Kamu siapa?</option>
                            @foreach ($this->anggota as $nama)
                                <option value="{{ $nama }}">{{ $nama }}</option>
                            @endforeach
                        </select>
                        @error('pengirim') <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <select wire:model="kategori" class="{{ $input }} font-bold" aria-label="Kategori">
                            @foreach ($tabs as $nama => $emoji)
                                <option value="{{ $nama }}">{{ $emoji }} {{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <input type="text" wire:model="judul" maxlength="60" placeholder="Judul foto, mis. Sunset di Merese" class="{{ $input }}" aria-label="Judul foto">
                    @error('judul') <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <input type="text" wire:model="tempatFoto" maxlength="80" list="daftar-tempat-foto" placeholder="📍 Tempatnya di mana? (opsional)" class="{{ $input }}" aria-label="Tempat foto">
                    <datalist id="daftar-tempat-foto">
                        @foreach (array_keys($this->daftarTempat) as $nama)
                            <option value="{{ $nama }}">
                        @endforeach
                    </datalist>
                    @error('tempatFoto') <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <input type="text" wire:model="catatan" maxlength="80" placeholder="Catatan tangan (opsional)" class="{{ $input }} font-hand text-lg" aria-label="Catatan tangan">
                    @error('catatan') <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled" wire:target="foto,upload" class="w-full px-4 py-2.5 rounded-xl bg-charcoal-900 hover:bg-sunset-500 text-white font-display font-bold border-2 border-charcoal-900 disabled:opacity-60">
                    <span wire:loading.remove wire:target="upload">📌 Tempel ke Galeri</span>
                    <span wire:loading wire:target="upload">Menempel…</span>
                </button>
                <p class="text-[11px] text-charcoal-800/70 text-center">JPG/PNG/WEBP, maks. 10 MB. Foto langsung tampil untuk semua orang.</p>
            </form>
        </div>

        <div class="masonry-grid transition-opacity" wire:loading.class="opacity-50">
            @forelse ($this->photos as $i => $photo)
                <div class="masonry-item" wire:key="foto-{{ $photo->id }}">
                    <button type="button" @click="buka({{ $i }})" class="polaroid-card w-full text-left cursor-pointer {{ $rotations[$i % 4] }} relative group">
                        <div class="washi-tape {{ $i % 2 === 0 ? 'washi-tape-sage' : 'washi-tape-sunset' }}"></div>
                        <div class="relative rounded overflow-hidden bg-cream-200">
                            <img src="{{ $photo->url() }}" alt="{{ $photo->title }}" loading="lazy" decoding="async"
                                 onerror="this.onerror=null;this.src='https://placehold.co/700x600/E5DDD0/1E1E1E?text={{ urlencode($photo->title) }}'"
                                 class="w-full h-auto object-cover group-hover:scale-105 transition-transform duration-500">
                            <span class="absolute bottom-2 left-2 px-2.5 py-0.5 rounded-md text-[10px] font-extrabold bg-charcoal-900/85 text-white">{{ $photo->tab }}</span>
                        </div>
                        <div class="pt-3 px-1">
                            <p class="font-hand text-2xl text-charcoal-900 font-bold leading-none mb-1">{{ $photo->handnote }}</p>
                            <div class="flex items-center justify-between text-[11px] font-bold text-stone-500 mt-1.5">
                                <span>{{ $photo->title }}</span>
                                <span>📸 {{ $photo->credit }}</span>
                            </div>
                        </div>
                    </button>
                </div>
            @empty
                <p class="text-center font-hand text-2xl text-stone-500">Belum ada foto {{ $tempat !== '' ? 'di ' . $tempat . ($tab !== 'all' ? ' untuk kategori ini' : '') : 'di kategori ini' }}~</p>
            @endforelse
        </div>

    {{-- Lightbox --}}
    <template x-teleport="body">
        <div x-cloak x-show="open" x-transition.opacity @keydown.escape.window="open = false"
             @keydown.arrow-right.window="open && geser(1)" @keydown.arrow-left.window="open && geser(-1)"
             @click.self="open = false"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-charcoal-950/85 backdrop-blur-md">
            <button type="button" @click="open = false" class="absolute top-4 right-4 z-30 w-10 h-10 rounded-full bg-white hover:bg-sunset-500 hover:text-white border-2 border-charcoal-900 flex items-center justify-center transition-colors" aria-label="Tutup">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
            <button type="button" @click="geser(-1)" class="absolute left-2 sm:left-6 z-30 w-10 h-10 rounded-full bg-mustard-400 hover:bg-mustard-300 text-charcoal-900 border-2 border-charcoal-900 flex items-center justify-center" aria-label="Sebelumnya">
                <i data-lucide="chevron-left" class="w-6 h-6"></i>
            </button>
            <button type="button" @click="geser(1)" class="absolute right-2 sm:right-6 z-30 w-10 h-10 rounded-full bg-mustard-400 hover:bg-mustard-300 text-charcoal-900 border-2 border-charcoal-900 flex items-center justify-center" aria-label="Berikutnya">
                <i data-lucide="chevron-right" class="w-6 h-6"></i>
            </button>

            <div class="bg-white p-4 sm:p-5 rounded-2xl max-w-2xl w-full sticker-box relative" x-show="item">
                <div class="washi-tape"></div>
                <div class="rounded-xl overflow-hidden bg-charcoal-900 max-h-[55vh] flex items-center justify-center">
                    <img :src="item?.image" :alt="item?.title" class="w-full h-full object-contain max-h-[55vh]">
                </div>
                <div class="pt-4 px-1">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                        <span class="px-2.5 py-0.5 rounded-md text-xs font-extrabold bg-sage-600 text-white border border-charcoal-900" x-text="item?.tab"></span>
                        <span class="text-xs font-bold text-stone-500" x-text="item?.meta"></span>
                    </div>
                    <h4 class="font-display text-xl sm:text-2xl font-extrabold text-charcoal-900 mt-1" x-text="item?.title"></h4>
                    <p class="text-sm text-charcoal-800 mt-1.5 leading-relaxed" x-text="item?.story"></p>
                    <p class="font-hand text-2xl text-sunset-600 font-bold mt-2" x-text="item ? `&quot;${item.handnote}&quot;` : ''"></p>
                </div>
            </div>
        </div>
    </template>
    </div>
</section>
