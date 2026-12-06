@php
    $noteRotations = ['-rotate-1', 'rotate-1', 'rotate-2', '-rotate-2'];
    $input = 'w-full rounded-xl bg-white border-2 border-charcoal-900 px-3.5 py-2.5 text-sm text-charcoal-900 focus:outline-none focus:ring-2 focus:ring-sunset-500';
@endphp
<section id="bukutamu" class="py-16 sm:py-24 px-4 sm:px-8 scroll-mt-24" wire:poll.60s.visible>
    <div class="max-w-6xl mx-auto">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            {{-- Form sticky note --}}
            <div class="lg:col-span-5 bg-mustard-300/80 rounded-3xl p-6 sm:p-8 sticker-box reveal">
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white text-charcoal-900 font-display font-extrabold text-xs border-2 border-charcoal-900 mb-3 -rotate-1">
                    <span>✍️ CORET-CORET YUK</span>
                </div>
                <h2 class="font-display text-2xl sm:text-3xl font-extrabold text-charcoal-900 mb-2">Drop Pesan Kenangan</h2>
                <p class="text-charcoal-800 text-sm mb-5">
                    Tulis kesan paling pecah, quotes receh, atau kode buat next trip! Langsung nempel di papan ini, dan semua anggota bisa lihat.
                </p>

                <form wire:submit="simpan" class="space-y-4">
                    <div>
                        <label for="gb-author" class="block text-xs font-extrabold uppercase tracking-wider text-charcoal-900 mb-1">Siapa Nih?</label>
                        <select id="gb-author" wire:model="author" class="{{ $input }} font-bold">
                            @foreach ($this->penulis as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('author') <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="gb-title" class="block text-xs font-extrabold uppercase tracking-wider text-charcoal-900 mb-1">Judul / Momen Paling Inget</label>
                        <input id="gb-title" type="text" wire:model="title" maxlength="80" placeholder="Misal: Drama Ban Bocor & Gorengan" class="{{ $input }} font-medium">
                        @error('title') <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="gb-message" class="block text-xs font-extrabold uppercase tracking-wider text-charcoal-900 mb-1">Isi Catatan</label>
                        <textarea id="gb-message" rows="3" wire:model="message" maxlength="500" placeholder="Tulis pesan buat 7 orang lainnya..." class="{{ $input }} font-medium"></textarea>
                        @error('message') <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" wire:loading.attr="disabled" class="w-full py-3.5 px-5 rounded-xl bg-sunset-500 hover:bg-sunset-600 disabled:opacity-60 text-white font-display font-extrabold text-base sticker-box flex items-center justify-center gap-2">
                        <i data-lucide="sparkles" class="w-4 h-4"></i>
                        <span wire:loading.remove wire:target="simpan">Tempel Sticky Note!</span>
                        <span wire:loading wire:target="simpan">Menempel...</span>
                    </button>
                </form>
            </div>

            {{-- Papan sticky notes --}}
            <div class="lg:col-span-7">
                <div class="flex items-center justify-between mb-5">
                    <h3 class="font-display text-2xl font-extrabold text-charcoal-900 flex items-center gap-2">
                        <span>Papan Catatan Geng</span>
                        <span class="px-2.5 py-0.5 rounded-full text-sm bg-sunset-500 text-white border-2 border-charcoal-900">{{ $this->total }}</span>
                    </h3>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @forelse ($this->notes as $idx => $note)
                        <div wire:key="note-{{ $note->id }}" class="{{ $note->color }} rounded-2xl p-5 sticker-box {{ $noteRotations[$idx % 4] }} flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <span class="px-2.5 py-0.5 rounded-md text-[11px] font-extrabold bg-charcoal-900 text-white">{{ $note->title }}</span>
                                    <span class="text-[10px] font-bold text-charcoal-800/60 whitespace-nowrap" title="{{ $note->created_at->translatedFormat('j F Y H:i') }}">{{ $note->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="font-hand text-2xl text-charcoal-900 font-bold leading-snug mb-3">"{{ $note->message }}"</p>
                            </div>
                            <div class="pt-2 border-t border-charcoal-900/15 flex items-center justify-between text-xs font-extrabold text-charcoal-900">
                                <span>— {{ $note->author }}</span>
                                <span class="text-[10px] uppercase tracking-wider text-charcoal-800/60">Sticky Note</span>
                            </div>
                        </div>
                    @empty
                        <p class="font-hand text-2xl text-stone-500 sm:col-span-2">Papannya masih kosong, jadi yang pertama nempel yuk!</p>
                    @endforelse
                </div>

                @if ($this->total > $this->notes->count())
                    <div class="flex justify-center mt-6">
                        <button type="button" wire:click="lebihBanyak" class="px-4 py-2 rounded-xl bg-white hover:bg-mustard-300 text-charcoal-900 text-xs font-extrabold sticker-box">
                            Lihat catatan lainnya ({{ $this->total - $this->notes->count() }})
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
