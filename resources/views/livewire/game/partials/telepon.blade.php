{{-- Telepon Rusak Gambar --}}
@php
    $T = \App\Support\Game\Telepon::class;
    $urutan = $room->isi('urutan', []);
    $n = count($urutan);
    $buku = $room->isi('buku', []);
    $langkah = $room->isi('langkah', 0);
    $suka = $room->isi('suka', []);
    $orang = fn ($id) => $pemain->firstWhere('id', $id);
    $ikut = in_array($saya->id, $urutan, true);
    $urlGambar = fn ($nama) => route('game.telepon.gambar', ['room' => $room->id, 'nama' => $nama]);
@endphp

<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_21rem] xl:grid-cols-[minmax(0,1fr)_23rem] lg:gap-6 lg:items-start">
<div class="min-w-0">
@if ($room->fase === 'isi')
    @php
        $jenis = $T::jenisLangkah($langkah);
        $b = $ikut ? $T::bukuPemain($room, $saya->id) : null;
        $sebelum = $b !== null && $langkah > 0 ? ($buku[$b][$langkah - 1] ?? null) : null;
        $sudah = $b !== null && isset($buku[$b][$langkah]);
        $selesaiN = collect($buku)->filter(fn ($bk) => isset($bk[$langkah]))->count();
        $sisa = max(0, now()->diffInSeconds($T::batas($room), false));
    @endphp
    <div class="text-center text-xs font-extrabold text-stone-500 mb-2">LANGKAH {{ $langkah + 1 }} DARI {{ $n }} · {{ $selesaiN }}/{{ $n }} udah ngirim</div>

    <div class="relative bg-cream-50 rounded-3xl p-5 sm:p-6 sticker-box !transform-none">
        <div class="washi-tape washi-tape-sunset"></div>
        <div class="flex items-center justify-between gap-3 mb-3">
            <h2 class="font-display text-2xl font-extrabold">
                {{ ['tulis' => '✍️ Tulis kalimat ngawur', 'gambar' => '🎨 Gambar ini!', 'tebak' => '🤔 Ini gambar apa?'][$jenis] }}
            </h2>
            <span class="shrink-0 px-3 py-1 rounded-xl bg-charcoal-900 text-white font-display font-extrabold tabular-nums"
                  wire:key="tl-waktu-{{ $langkah }}" x-data="{ s: {{ (int) $sisa }}, t: null, init() { this.t = setInterval(() => { this.s = Math.max(0, this.s - 1) }, 1000) }, destroy() { clearInterval(this.t) } }"
                  :class="s <= 10 && 'bg-sunset-500'" x-text="'⏱️ ' + s + 's'">⏱️ {{ (int) $sisa }}s</span>
        </div>

        @if (! $ikut)
            <p class="font-hand text-2xl text-stone-500 text-center py-6">Kamu nonton dulu ya, rantainya dibuka di akhir 👀</p>
        @else
            @if ($sebelum)
                <div class="mb-4">
                    @if ($sebelum['jenis'] === 'teks')
                        <div class="rounded-2xl bg-white border-2 border-charcoal-900 px-4 py-3 text-center">
                            <div class="text-xs font-extrabold text-stone-500">kalimat dari temen:</div>
                            <div class="font-display text-2xl font-extrabold">“{{ $sebelum['isi'] }}”</div>
                        </div>
                    @elseif ($sebelum['jenis'] === 'gambar')
                        <img src="{{ $urlGambar($sebelum['isi']) }}" alt="Gambar dari temen" class="mx-auto w-full max-w-xl aspect-[4/3] rounded-2xl bg-white border-2 border-charcoal-900 object-contain">
                    @else
                        <div class="rounded-2xl bg-white border-2 border-dashed border-charcoal-900 px-4 py-10 text-center font-hand text-2xl text-stone-500">temenmu nggak sempat gambar 😅 tebak bebas aja!</div>
                    @endif
                </div>
            @endif

            @if ($sudah)
                <div class="text-center py-6">
                    <div class="text-5xl mb-2 melayang">📨</div>
                    <p class="font-display text-xl font-extrabold">Terkirim!</p>
                    <p class="font-hand text-xl text-stone-500">nunggu yang lain ({{ $selesaiN }}/{{ $n }})…</p>
                </div>
            @else
                <div wire:ignore wire:key="telepon-isi-{{ $room->ronde }}-{{ $langkah }}"
                     x-data="teleponIsi({ jenis: @js($jenis), sisa: {{ (int) $sisa }}, contoh: @js(\Illuminate\Support\Arr::random($T::CONTOH)) })">
                    @if ($jenis === 'gambar')
                        @include('livewire.game.partials.telepon.kanvas')
                    @else
                        <form @submit.prevent="kirim()" class="flex flex-col sm:flex-row gap-2">
                            <input x-ref="teks" x-model="teks" maxlength="80" autocomplete="off" :disabled="terkirim"
                                   :placeholder="jenis === 'tulis' ? 'mis. ' + contoh : 'Menurutku ini gambar…'"
                                   class="flex-1 rounded-xl border-2 border-charcoal-900 px-4 py-3 font-bold text-lg bg-white">
                            <button type="submit" :disabled="terkirim || ! teks.trim()" class="px-6 py-3 rounded-xl bg-sunset-500 text-white font-display font-extrabold text-lg border-2 border-charcoal-900 shadow-[3px_3px_0_#1E1E1E] disabled:opacity-50">Kirim ➜</button>
                        </form>
                        @if ($jenis === 'tulis')
                            <button type="button" @click="teks = contoh" class="mt-2 text-xs font-extrabold underline text-stone-500">🎲 bingung? pakai contoh</button>
                        @endif
                    @endif
                    <p x-show="terkirim" x-cloak class="mt-2 text-center font-hand text-xl text-stone-500">ngirim…</p>
                </div>
            @endif
        @endif

        @if ($host)
            <div class="text-center mt-4">
                <button type="button" wire:click="lanjut" wire:confirm="Lanjut sekarang? Yang belum ngirim diisi otomatis." class="px-4 py-2 rounded-xl bg-white text-xs font-extrabold border-2 border-charcoal-900">⏩ Kelamaan, lanjut</button>
            </div>
        @endif
    </div>

    <div class="mt-4 flex flex-wrap justify-center gap-2">
        @foreach ($urutan as $id)
            @php $p = $orang($id); $bk = $T::bukuPemain($room, $id); @endphp
            @if ($p)
                <span wire:key="tl-st-{{ $id }}" @class(['flex items-center gap-1.5 pl-1 pr-3 py-1 rounded-full border-2 border-charcoal-900 text-xs font-extrabold', 'bg-sage-600 text-white' => isset($buku[$bk][$langkah]), 'bg-white' => ! isset($buku[$bk][$langkah]), 'opacity-40' => $p->keluar])>
                    @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-6 h-6 text-xs'])
                    {{ $p->nama }} {{ isset($buku[$bk][$langkah]) ? '✓' : '…' }}
                </span>
            @endif
        @endforeach
    </div>

@else
    {{-- BUKA & SELESAI: rantai dibuka satu-satu --}}
    @php
        [$bkTampil, $lTampil] = $room->isi('tampil', [0, 0]);
        $selesai = $room->status === 'selesai';
        $daftarBuku = $selesai ? array_keys($buku) : [$bkTampil];
    @endphp

    @if (! $selesai)
        <div class="text-center text-xs font-extrabold text-stone-500 mb-2">RANTAI {{ $bkTampil + 1 }} DARI {{ $n }} · kasih ❤️ ke yang kocak!</div>
    @else
        @php $poin = $room->isi('poin', []); arsort($poin); @endphp
        <div class="relative bg-cream-50 rounded-3xl p-6 sticker-box !transform-none text-center mb-6">
            <div class="washi-tape washi-tape-sage"></div>
            <div class="text-6xl mb-1">🏆</div>
            @if ($room->isi('pemenang_ids'))
                <h2 class="font-display text-3xl font-extrabold">Seniman terkocak: {{ collect($room->isi('pemenang_ids'))->map(fn ($id) => $orang($id)?->nama)->filter()->join(', ', ' & ') }}!</h2>
            @else
                <h2 class="font-display text-3xl font-extrabold">Semua sama kocaknya 😂</h2>
            @endif
            <div class="mt-3 flex flex-wrap justify-center gap-2">
                @foreach ($poin as $id => $jml)
                    @if ($p = $orang($id))
                        <span class="px-3 py-1 rounded-full bg-white border-2 border-charcoal-900 text-sm font-extrabold">{{ $p->nama }} ❤️ {{ $jml }}</span>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    @foreach ($daftarBuku as $b)
        @php $awal = $orang($urutan[$b] ?? 0); $batasL = $selesai ? $n - 1 : $lTampil; @endphp
        <div wire:key="tl-buku-{{ $b }}" class="relative bg-cream-50 rounded-3xl p-5 sticker-box !transform-none mb-6">
            <div class="washi-tape"></div>
            <h3 class="font-display text-xl font-extrabold mb-3">📞 Rantai {{ $awal?->nama ?? '?' }}</h3>
            <div class="space-y-3">
                @for ($l = 0; $l <= $batasL; $l++)
                    @if (isset($buku[$b][$l]))
                        @include('livewire.game.partials.telepon.entri', ['e' => $buku[$b][$l], 'kunci' => $b . '-' . $l, 'bisaSuka' => ! $selesai, 'baru' => ! $selesai && $l === $lTampil])
                    @endif
                @endfor
            </div>
            @if (! $selesai)
                <div class="text-center mt-5">
                    @if ($host)
                        <button type="button" wire:click="lanjut" class="px-7 py-3 rounded-2xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-extrabold text-lg sticker-box">
                            {{ $lTampil + 1 < $n ? 'Buka berikutnya ➜' : ($bkTampil + 1 < $n ? 'Rantai berikutnya 📞' : 'Lihat juara 🏆') }}
                        </button>
                    @else
                        <p class="font-hand text-xl text-stone-500 melayang">nunggu host buka berikutnya…</p>
                    @endif
                </div>
            @endif
        </div>
    @endforeach
@endif

</div>
{{-- Chat di samping (layar lebar; di HP pakai chat melayang) --}}
<aside class="hidden lg:block lg:sticky lg:top-28">
    <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
</aside>
</div>
