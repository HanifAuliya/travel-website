@php
    // Layali selalu jadi naga kuning; yang lain dibagi di layar (hewan-aset.js) sesuai warna
    $hewan = fn ($p) => $p && str_starts_with(mb_strtolower($karakterList[$p->karakter]['nama'] ?? $p->nama), 'layali') ? 'naga' : null;
    $tokoh = fn ($p) => $karakterList[$p->karakter] ?? ['nama' => $p->nama, 'emoji' => '🙂', 'foto' => null];
    [$namaGame, $emojiGame, $minPemain, $ringkasan] = $room->info();
    $miring = ['-rotate-1', 'rotate-1', '-rotate-[0.5deg]', 'rotate-[0.5deg]', '-rotate-1'];
    $hidup = $aktif->where('hidup', true)->values();
@endphp
@php
    // Kolom chat di samping: game santai & semua lobi. Game layar penuh punya kolomnya sendiri di partial-nya.
    $kolomChat = $saya && ! $room->online && (in_array($room->status, ['lobi', 'baca'], true) || in_array($room->jenis, \App\Models\GameRoom::KOLOM_CHAT, true));
    $obrolanSamping = $saya && ($room->online || $kolomChat);
    // Kapal Hantu: lagi jalan-jalan nggak ada chat, baru muncul pas rapat
    $chatTutup = $room->jenis === 'kapal' && $room->status === 'main' && $room->fase !== 'rapat';
    // Game papan: halaman lebih lebar di layar besar & chat jadi panel di samping papan
    $gamePapan = in_array($room->jenis, \App\Models\GameRoom::GAME_PAPAN, true) && $saya && ! in_array($room->status, ['lobi', 'baca'], true);
@endphp
<main @class(['px-4 sm:px-8 pt-8 pb-20', 'lg:pt-4 lg:pb-4' => $gamePapan && in_array($room->jenis, ['juragan', 'kapal', 'umpet', 'dapur', 'pindahan', 'bos', 'wabah', 'kursi', 'galon', 'gugur', 'kurir', 'nyaru', 'rantai', 'troli', 'runtuh', 'senter', 'bola', 'genset', 'pulau', 'paling', 'stop', 'harga', 'pesta'], true)]) wire:poll.1500ms="segarkan">
    <div @class(['mx-auto', 'max-w-3xl' => ! $obrolanSamping && ! $gamePapan, 'max-w-3xl lg:max-w-6xl' => ($obrolanSamping || $gamePapan) && ! ($gamePapan && in_array($room->jenis, ['juragan', 'kapal', 'umpet', 'dapur', 'pindahan', 'bos', 'wabah', 'kursi', 'galon', 'gugur', 'kurir', 'nyaru', 'rantai', 'troli', 'runtuh', 'senter', 'bola', 'genset', 'pulau', 'pesta'], true)), 'max-w-3xl lg:max-w-[96rem]' => $gamePapan && in_array($room->jenis, ['juragan', 'kapal', 'umpet', 'dapur', 'pindahan', 'bos', 'wabah', 'kursi', 'galon', 'gugur', 'kurir', 'nyaru', 'rantai', 'troli', 'runtuh', 'senter', 'bola', 'genset', 'pulau', 'pesta'], true)])>
    {{-- Mode online: obrolan di kanan (layar lebar) biar nggak perlu scroll ke bawah --}}
    <div @class(['lg:grid lg:grid-cols-[minmax(0,1fr)_22rem] lg:gap-8 lg:items-start' => $obrolanSamping])>
    <div class="min-w-0">
        <span wire:key="gulung-{{ $room->status }}-{{ $room->ronde }}-{{ $room->fase }}" x-data x-init="window.scrollY > 200 && window.scrollTo({ top: 0, behavior: 'smooth' })"></span>

        @if ($saya)
            <div class="flex items-center justify-between gap-2 mb-4">
                <span class="px-3 py-1.5 rounded-xl bg-charcoal-900 text-white text-xs font-extrabold -rotate-1">{{ $emojiGame }} {{ $namaGame }} · {{ $room->kode }}@if ($room->status === 'main' && ! in_array($room->jenis, ['gaya', 'truthdare', 'habisin', 'ulartangga', 'juragan', 'kapal', 'umpet', 'dapur', 'pindahan', 'bos', 'wabah', 'kursi', 'galon', 'gugur', 'kurir', 'nyaru', 'rantai', 'troli', 'runtuh', 'senter', 'bola', 'genset', 'pulau', 'paling', 'stop', 'harga', 'pesta'], true)) · Ronde {{ $room->ronde }}@endif</span>
                <button type="button" wire:click="keluar" wire:confirm="Keluar dari room? Nanti bisa masuk lagi pakai karakter yang sama."
                        class="px-3 py-1.5 rounded-xl bg-white hover:bg-[#FFE3DC] text-xs font-extrabold border-2 border-charcoal-900 shadow-[2px_2px_0_#1E1E1E] rotate-1">🚪 Keluar</button>
            </div>
        @endif

        {{-- ================= BELUM MASUK ================= --}}
        @if (! $saya)
            <div class="relative bg-cream-50 rounded-3xl p-6 sm:p-8 sticker-box !transform-none max-w-2xl mx-auto">
                <div class="washi-tape"></div>
                <span class="font-hand text-2xl text-sage-700 font-bold">kamu diajak main {{ $emojiGame }} {{ $namaGame }}…</span>
                <h1 class="font-display text-4xl font-extrabold text-charcoal-900 tracking-widest">{{ $room->kode }}</h1>
                <p class="text-sm text-charcoal-800/75 mt-1 mb-5">
                    {{ $aktif->count() }} orang udah di sini.
                    @if ($room->status === 'main' && $room->jenis === 'pesta') Tamannya sudah buka, langsung masuk aja. @elseif ($room->status === 'main') Game-nya lagi jalan: kamu nonton dulu, ikut di game berikutnya (kalau tadi udah ikut, pilih karakter yang sama buat lanjut). @endif
                </p>
                <form wire:submit="masuk" class="space-y-4">
                    <div class="text-xs font-bold text-charcoal-800/70">Kamu yang mana?</div>
                    @include('livewire.skd.partials.pilih-karakter')
                    @error('karakter') <p class="text-xs font-bold text-sunset-600">{{ $message }}</p> @enderror
                    <button type="submit" class="px-6 py-3 rounded-2xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-extrabold sticker-box">Masuk Room →</button>
                </form>
            </div>

        {{-- ================= LOBI ================= --}}
        @elseif ($room->status === 'lobi')
            <div class="text-center mb-8">
                <span class="font-hand text-2xl text-sage-700 font-bold">kode room-nya:</span>
                <div class="flex justify-center gap-2 sm:gap-3 mt-1">
                    @foreach (str_split($room->kode) as $i => $h)
                        <span class="w-14 h-16 sm:w-20 sm:h-24 rounded-xl bg-white border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] font-display font-extrabold text-4xl sm:text-6xl flex items-center justify-center jatuh-masuk {{ $miring[$i] }}" style="--i: {{ $i }}">{{ $h }}</span>
                    @endforeach
                </div>
                <div x-data="{ status: '', link: location.href }" class="mt-4">
                    <button type="button" @click="salinTeks(link).then(ok => { status = ok ? 'ok' : 'gagal'; if (ok) setTimeout(() => status = '', 2000) })"
                            class="px-4 py-2 rounded-xl bg-mustard-400 hover:bg-mustard-300 text-sm font-extrabold border-2 border-charcoal-900">
                        <span x-text="status === 'ok' ? '✅ Link disalin, tempel di grup!' : (status === 'gagal' ? 'Salin manual dari address bar ya' : '🔗 Salin link buat diajak')">🔗 Salin link buat diajak</span>
                    </button>
                </div>
            </div>

            <div wire:key="game-{{ $room->jenis }}" x-data x-init="document.title = @js("Room {$room->kode} — $namaGame")" class="relative bg-white rounded-2xl p-5 border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] mb-8">
                <div class="flex flex-wrap items-start justify-between gap-2 mb-1">
                    <div class="font-display text-xl font-extrabold">{{ $emojiGame }} {{ $namaGame }}</div>
                    @includeWhen($host, 'livewire.game.partials.ganti-game')
                </div>
                <p class="text-sm font-semibold text-charcoal-800">{{ $ringkasan }}</p>
                <p class="text-xs font-bold text-stone-500 mt-2">Minimal {{ $minPemain }} orang · maksimal {{ \App\Models\GameRoom::MAKS_PEMAIN }}</p>
                @if (in_array($room->jenis, \App\Models\GameRoom::BISA_ONLINE, true))
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <span @class(['px-3 py-1 rounded-lg text-xs font-extrabold border-2 border-charcoal-900', 'bg-sage-600 text-white' => $room->online, 'bg-mustard-300' => ! $room->online])>
                            {{ $room->online ? '💻 Mode online: petunjuk diketik, nggak perlu ketemu' : '🗣️ Main bareng: jelasin kata pakai ngomong' }}
                        </span>
                        @if ($host)
                            <button type="button" wire:click="gantiMode" class="px-3 py-1 rounded-lg bg-white text-xs font-extrabold border-2 border-charcoal-900">🔁 Ganti ke {{ $room->online ? 'main bareng' : 'online' }}</button>
                        @endif
                    </div>
                @endif
            </div>

            @includeWhen(in_array($room->jenis, ['umpet', 'nyaru', 'rantai', 'troli', 'runtuh', 'senter', 'bola'], true), 'livewire.game.partials.umpet-pilih-peta')
            @includeWhen($room->jenis === 'pulau', 'livewire.game.partials.pulau-pilih')
            @includeWhen(in_array($room->jenis, ['paling', 'stop', 'harga'], true), 'livewire.game.partials.ringan-pilih')
            @includeWhen($room->jenis === 'bos', 'livewire.game.partials.bos-pilih')
            @includeWhen($room->jenis === 'kapal', 'livewire.game.partials.kapal-pilih')

            @include('livewire.game.partials.daftar-pemain')

        {{-- ================= BACA ATURAN DULU ================= --}}
        @elseif ($room->status === 'baca')
            @include('livewire.game.partials.aturan-dulu')

        {{-- ================= MAIN & HASIL ================= --}}
        @else
            @if ($room->status === 'main' && $room->jenis !== 'pesta' && ! $saya->hidup && ! $saya->peran && ! $saya->tim)
                <div class="mb-6 rounded-2xl bg-mustard-300 border-2 border-charcoal-900 px-4 py-3 text-sm font-bold">👀 Kamu masuk pas game lagi jalan, jadi nonton dulu ya. Ikut di game berikutnya!</div>
            @endif

            @include('livewire.game.partials.' . (in_array($room->jenis, ['wabah', 'kursi', 'galon', 'gugur'], true) ? 'arena' : $room->jenis))

            @if ($room->status === 'selesai')
                @if (in_array($room->jenis, ['umpet', 'nyaru', 'rantai', 'troli', 'runtuh', 'senter', 'bola'], true))
                    <div class="mt-10">@include('livewire.game.partials.umpet-pilih-peta')</div>
                @elseif ($room->jenis === 'pulau')
                    <div class="mt-10">@include('livewire.game.partials.pulau-pilih')</div>
                @elseif (in_array($room->jenis, ['paling', 'stop', 'harga'], true))
                    <div class="mt-10">@include('livewire.game.partials.ringan-pilih')</div>
                @elseif ($room->jenis === 'kapal')
                    <div class="mt-10">@include('livewire.game.partials.kapal-pilih')</div>
                @elseif ($room->jenis === 'bos')
                    <div class="mt-10">@include('livewire.game.partials.bos-pilih')</div>
                @endif
                <div class="relative bg-cream-50 rounded-3xl p-6 sticker-box !transform-none mt-10">
                    <div class="washi-tape washi-tape-sage"></div>
                    <h2 class="font-display text-2xl font-extrabold mb-4">🏆 Klasemen room ini</h2>
                    <div class="space-y-2">
                        @foreach ($aktif->sortByDesc('skor')->values() as $p)
                            <div wire:key="skor-{{ $p->id }}" class="flex items-center gap-3 bg-white rounded-xl border-2 border-charcoal-900 px-3 py-2">
                                <span class="font-display font-extrabold w-6">{{ $loop->iteration }}</span>
                                @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-9 h-9 text-lg'])
                                <span class="flex-1 font-bold">{{ $p->nama }} @if (in_array($p->id, $room->isi('pemenang_ids', []), true))<span class="text-xs">🎉 menang</span>@endif</span>
                                <span class="font-display font-extrabold">{{ $p->skor }} <span class="text-xs text-stone-500">menang</span></span>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-6 text-center">
                        @if ($host)
                            <button type="button" wire:click="mulai" class="px-7 py-3 rounded-2xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-extrabold text-lg sticker-box">🔁 Main Lagi</button>
                            <button type="button" wire:click="keLobi" class="ml-2 px-4 py-3 rounded-2xl bg-white text-sm font-extrabold border-2 border-charcoal-900">👥 Balik ke lobi</button>
                            <div class="mt-3">@include('livewire.game.partials.ganti-game', ['besar' => true])</div>
                            <p class="font-hand text-lg text-stone-500 mt-2">{{ ['rantai' => 'urutan rantainya diacak ulang', 'troli' => 'posisi startnya diacak ulang', 'runtuh' => 'lantainya utuh lagi', 'senter' => 'hantunya gantian', 'genset' => 'pemburunya gantian', 'pulau' => 'barangnya disebar ulang', 'paling' => 'pertanyaannya baru semua', 'pesta' => 'tempatnya masih buka, balik lagi yuk', 'stop' => 'target dan gangguannya diacak ulang', 'harga' => 'barangnya baru semua', 'bola' => 'posisi startnya diacak ulang'][$room->jenis] ?? (in_array($room->jenis, ['umpet', 'nyaru'], true) ? 'pencarinya gantian' : ($room->jenis === 'bos' ? 'siap pura-pura kerja lagi?' : ($room->jenis === 'wabah' ? 'yang pilek gantian' : ($room->jenis === 'kurir' ? 'rumahnya diacak ulang' : ($room->jenis === 'gugur' ? 'balas dendam yuk' : ($room->jenis === 'kursi' ? 'kali ini jangan kecele' : (in_array($room->jenis, ['dapur', 'pindahan', 'galon'], true) ? 'timnya diacak ulang' : 'peran & kata diacak ulang'))))))) }}</p>
                        @else
                            <p class="font-hand text-2xl text-charcoal-800 melayang">nunggu {{ $namaHost }} mulai lagi atau ganti game… ⏳</p>
                        @endif
                    </div>
                </div>
            @endif
        @endif

    </div>
        @if ($obrolanSamping)
            <aside @class(['lg:sticky lg:top-28', 'mt-6 lg:mt-0 lg:h-[calc(100vh-9rem)] lg:max-h-[44rem]' => $kolomChat])>
                @if ($kolomChat)
                    <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-kolom-' . $room->id . '-' . $saya->id" />
                @else
                    @include('livewire.game.partials.obrolan')
                @endif
            </aside>
        @endif
    </div>
        @if ($saya && ! $obrolanSamping)
            <div @class(['lg:hidden', 'hidden' => $chatTutup])>
                <livewire:game.obrolan :room-id="$room->id" :key="'obrolan-' . $room->id . '-' . $saya->id" />
            </div>
        @endif
    </div>
</main>
