<main class="px-4 sm:px-8 pt-8 pb-20">
    <div class="max-w-6xl mx-auto">
        <div class="text-center mb-10">
            <span class="font-hand text-3xl text-sage-700 font-bold">pas kumpul, buka di HP masing-masing</span>
            <h1 class="font-display text-4xl sm:text-6xl font-extrabold text-charcoal-900 mt-1">🎮 Game Kumpul</h1>
            <p class="text-charcoal-800/75 font-semibold mt-3 max-w-xl mx-auto">HP cuma buat lihat peran / kata rahasia & voting. Serunya ngobrol, nuduh, dan ketawa bareng langsung.</p>
        </div>

        <div class="grid lg:grid-cols-12 gap-8 items-start">
            <form wire:submit="buat" class="lg:col-span-8 relative bg-cream-50 rounded-3xl p-5 sm:p-7 sticker-box !transform-none">
                <div class="washi-tape"></div>
                <h2 class="font-display text-2xl sm:text-3xl font-extrabold text-charcoal-900">🎲 Bikin Room</h2>
                <p class="font-hand text-xl text-sage-700 leading-none mb-5">pilih game, nanti tinggal share kodenya</p>

                <div class="mb-6">
                    <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-2">1 · MAU MAIN APA?</div>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach (\App\Models\GameRoom::JENIS as $kode => [$nama, $emoji, $min, $ringkasan])
                            <button type="button" wire:click="$set('jenis', '{{ $kode }}')" wire:key="jenis-{{ $kode }}" @class([
                                'text-left rounded-2xl p-4 border-2 border-charcoal-900 transition h-full',
                                'bg-charcoal-900 text-white shadow-[4px_4px_0_#E8A33D] -rotate-1' => $jenis === $kode,
                                'bg-white hover:bg-cream-100' => $jenis !== $kode,
                            ])>
                                <div class="text-3xl">{{ $emoji }}</div>
                                <div class="font-display text-lg font-extrabold mt-1">{{ $nama }}</div>
                                <div class="text-[11px] font-extrabold opacity-70 mb-1">min. {{ $min }} orang</div>
                                <div class="text-xs font-semibold opacity-80 leading-snug">{{ $ringkasan }}</div>
                            </button>
                        @endforeach
                    </div>
                    @if (in_array($jenis, \App\Models\GameRoom::BISA_ONLINE, true))
                        <div class="mt-4 rounded-2xl bg-cream-100 border-2 border-charcoal-900 p-3">
                            <div class="text-xs font-extrabold mb-2">Mainnya gimana?</div>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach ([false => ['🗣️ Main bareng', 'Kumpul di satu tempat, jelasin kata pakai ngomong'], true => ['💻 Online', 'Nggak perlu ketemu: petunjuk diketik, ada obrolan di room']] as $mode => [$judul, $ket])
                                    <button type="button" wire:click="$set('online', {{ $mode ? 'true' : 'false' }})" @class([
                                        'text-left rounded-xl px-3 py-2 border-2 border-charcoal-900 transition',
                                        'bg-sage-600 text-white shadow-[3px_3px_0_#1E1E1E]' => $online === (bool) $mode,
                                        'bg-white hover:bg-cream-50' => $online !== (bool) $mode,
                                    ])>
                                        <div class="font-display font-extrabold text-sm">{{ $judul }}</div>
                                        <div class="text-[11px] font-semibold opacity-80 leading-snug">{{ $ket }}</div>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    @error('jenis') <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-6">
                    <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-2">2 · KAMU SIAPA?</div>
                    @include('livewire.skd.partials.pilih-karakter')
                    @error('karakter') <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <button type="submit" wire:loading.attr="disabled" class="px-6 py-3 rounded-2xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-extrabold sticker-box">
                    👥 Buat Room
                </button>
            </form>

            <div class="lg:col-span-4 space-y-8">
                <form wire:submit="gabung" class="relative bg-mustard-300 rounded-3xl p-6 sticker-box !transform-none rotate-1">
                    <div class="washi-tape washi-tape-sage"></div>
                    <h2 class="font-display text-2xl font-extrabold">🔑 Gabung Room</h2>
                    <p class="text-sm font-semibold mb-3">Punya kode dari temen? Masukin sini.</p>
                    <input type="text" wire:model="kodeGabung" maxlength="4" placeholder="ABCD" autocomplete="off"
                           class="w-full rounded-xl bg-white border-2 border-charcoal-900 px-3 py-3 text-2xl font-display font-extrabold tracking-[0.4em] text-center uppercase">
                    @error('kodeGabung') <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror
                    <button type="submit" class="w-full mt-3 px-5 py-2.5 rounded-xl bg-charcoal-900 text-white font-display font-extrabold">Masuk →</button>
                </form>

                <div class="relative bg-white rounded-3xl p-6 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] -rotate-1">
                    <h3 class="font-display text-xl font-extrabold mb-2">Cara mainnya gini…</h3>
                    <ol class="font-hand text-xl leading-snug list-decimal pl-5 space-y-1">
                        <li>Satu orang bikin room, share kodenya.</li>
                        <li>Semua buka web ini di HP sendiri, masuk pakai kodenya.</li>
                        <li>Host pencet mulai, tiap HP dapat peran / kata rahasia.</li>
                        <li>Jangan intip HP orang lain ya 🙈</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</main>
