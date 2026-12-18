{{-- Sandi Kata --}}
@php
    $S = \App\Support\Game\Sandi::class;
    $kartu = $room->isi('kartu', []);
    $giliran = $room->isi('giliran');
    $selesai = $room->status === 'selesai';
    $kunciSaya = $saya->peran === 'kunci';
    $lihatSemua = $kunciSaya || $selesai;
    $bisaBuka = ! $selesai && $room->fase === 'tebak' && $saya->tim === $giliran && $saya->peran === 'agen';
    $petunjuk = $room->isi('petunjuk');
    $W = [1 => ['bg' => 'bg-[#E5484D]', 'teks' => 'text-[#E5484D]', 'muda' => 'bg-[#FBD5D6]'], 2 => ['bg' => 'bg-[#3E63DD]', 'teks' => 'text-[#3E63DD]', 'muda' => 'bg-[#D3DCF8]']];
    $namaTim = fn ($t) => $S::TIM[$t] ?? '?';
    $orang = fn ($id) => $pemain->firstWhere('id', $id);
@endphp

<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_21rem] xl:grid-cols-[minmax(0,1fr)_23rem] lg:gap-6 lg:items-start">
<div class="min-w-0">
{{-- Skor & giliran --}}
<div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2 mb-3">
    @foreach ([1, 2] as $t)
        @if ($t === 2)
            <div class="text-center font-display font-extrabold text-sm px-2">
                @if ($selesai)
                    🏁
                @else
                    <span class="{{ $W[$giliran]['teks'] }}">giliran<br>{{ $namaTim($giliran) }}</span>
                @endif
            </div>
        @endif
        <div @class(['rounded-2xl border-2 border-charcoal-900 px-3 py-2 text-white', $W[$t]['bg'], 'ring-4 ring-mustard-300' => ! $selesai && $giliran === $t, 'opacity-70' => ! $selesai && $giliran !== $t, 'text-right' => $t === 2])>
            <div class="font-display font-extrabold text-lg leading-tight">Tim {{ $namaTim($t) }}</div>
            <div class="text-xs font-bold">sisa {{ $S::sisaKartu($room, $t) }} kartu</div>
            <div @class(['mt-1 flex flex-wrap gap-1', 'justify-end' => $t === 2])>
                @foreach ($pemain->where('tim', $t)->where('keluar', false) as $p)
                    <span wire:key="sd-tim-{{ $p->id }}" @class(['px-2 py-0.5 rounded-full text-[11px] font-extrabold', 'bg-white text-charcoal-900' => $p->peran === 'kunci', 'bg-white/25' => $p->peran !== 'kunci', 'underline' => $p->id === $saya->id])>{{ $p->peran === 'kunci' ? '🔑 ' : '' }}{{ $p->nama }}</span>
                @endforeach
            </div>
        </div>
    @endforeach
</div>

{{-- Status / petunjuk --}}
<div class="relative bg-cream-50 rounded-2xl border-2 border-charcoal-900 shadow-[3px_3px_0_#1E1E1E] px-4 py-3 mb-3 text-center">
    @if ($selesai)
        @php $tm = $room->isi('tim_menang'); @endphp
        <div class="font-display text-2xl font-extrabold {{ $W[$tm]['teks'] ?? '' }}">🏆 Tim {{ $namaTim($tm) }} menang!</div>
        <div class="text-sm font-bold text-charcoal-800">{{ $room->isi('sebab') === 'bom' ? '💣 Tim ' . $namaTim(3 - $tm) . ' kena kartu bom!' : 'Semua kartunya kebuka duluan.' }}</div>
    @elseif ($room->fase === 'petunjuk')
        @if ($kunciSaya && $saya->tim === $giliran)
            <div class="font-display font-extrabold mb-2">🔑 Giliranmu kasih petunjuk!</div>
            <form x-data="{ kata: '', jumlah: 1, kirim() { if (! this.kata.trim()) return; $wire.aksi('petunjuk', null, { kata: this.kata.trim(), jumlah: this.jumlah }) } }" @submit.prevent="kirim()" class="flex flex-wrap justify-center gap-2">
                <input x-model="kata" maxlength="30" placeholder="satu kata, mis. Laut" autocomplete="off" @input="kata = kata.replace(/\s/g, '')"
                       class="w-44 rounded-xl border-2 border-charcoal-900 px-3 py-2 font-bold bg-white">
                <select x-model.number="jumlah" class="rounded-xl border-2 border-charcoal-900 px-2 py-2 font-extrabold bg-white">
                    @foreach (range(0, 9) as $j)<option value="{{ $j }}">{{ $j === 0 ? '0 (∞)' : $j }}</option>@endforeach
                </select>
                <button type="submit" class="px-5 py-2 rounded-xl {{ $W[$giliran]['bg'] }} text-white font-display font-extrabold border-2 border-charcoal-900">Kasih ➜</button>
            </form>
            <p class="text-xs font-bold text-stone-500 mt-2">Satu kata aja, nggak boleh kata yang ada di papan. Angka = berapa kartu yang nyambung.</p>
        @else
            <p class="font-hand text-2xl text-stone-500 melayang">nunggu Juru Kunci Tim {{ $namaTim($giliran) }} mikir petunjuk… 🤔</p>
        @endif
    @else
        <div class="text-xs font-extrabold text-stone-500">PETUNJUK TIM {{ strtoupper($namaTim($giliran)) }}</div>
        <div class="font-display text-3xl font-extrabold {{ $W[$giliran]['teks'] }}">{{ $petunjuk['kata'] ?? '' }} · {{ ($petunjuk['jumlah'] ?? 0) ?: '∞' }}</div>
        @if ($bisaBuka)
            <div class="text-sm font-bold">Pencet kartu yang menurut timmu cocok · sisa tebakan {{ $room->isi('sisa') > 20 ? '∞' : $room->isi('sisa') }}</div>
            <button type="button" wire:click="aksi('cukup')" class="mt-2 px-4 py-1.5 rounded-xl bg-white text-sm font-extrabold border-2 border-charcoal-900">✋ Udah, cukup</button>
        @elseif ($saya->tim === $giliran)
            <div class="text-sm font-bold text-stone-500">Timmu lagi nebak. Juru Kunci nggak boleh kasih kode tambahan ya 🤐</div>
        @else
            <div class="text-sm font-bold text-stone-500">Tim {{ $namaTim($giliran) }} lagi nebak…</div>
        @endif
    @endif
    @if ($host && ! $selesai)
        <button type="button" wire:click="lanjut" wire:confirm="Lewati giliran Tim {{ $namaTim($giliran) }}?" class="absolute right-2 top-2 px-2 py-1 rounded-lg bg-white text-[11px] font-extrabold border-2 border-charcoal-900">⏩ lewati</button>
    @endif
</div>

{{-- Papan 5×5 --}}
<div class="grid grid-cols-5 gap-1.5 sm:gap-2.5">
    @foreach ($kartu as $i => $k)
        @php
            $w = $k['warna'];
            $kebuka = $k['buka'];
            $tampak = $kebuka || $lihatSemua;
            $kelas = match (true) {
                ! $tampak => 'bg-[#FFF6E5] hover:bg-mustard-300',
                $w === 'bom' => 'bg-charcoal-900 text-white',
                $w === 0 => 'bg-[#E3D5B8]',
                default => ($kebuka ? $W[$w]['bg'] . ' text-white' : $W[$w]['muda'] . ' ' . $W[$w]['teks']),
            };
        @endphp
        <button type="button" wire:key="sd-k-{{ $i }}" @if ($bisaBuka && ! $kebuka) wire:click="aksi('buka', {{ $i }})" @else disabled @endif
                @class(['relative aspect-[4/3] sm:aspect-[3/2] rounded-xl border-2 border-charcoal-900 shadow-[2px_2px_0_#1E1E1E] px-1 grid place-items-center font-display font-extrabold text-[11px] sm:text-base leading-tight break-words transition', $kelas, 'cursor-pointer hover:-translate-y-0.5' => $bisaBuka && ! $kebuka, 'cursor-default' => ! ($bisaBuka && ! $kebuka), 'opacity-60' => $kebuka && ! $selesai, 'tempel-masuk' => $kebuka])>
            <span @class(['line-through decoration-2' => $kebuka && $lihatSemua && ! $selesai])>{{ $w === 'bom' && $tampak ? '💣 ' : '' }}{{ $k['kata'] }}</span>
            @if ($kebuka && ($o = $orang($k['oleh'] ?? 0)))
                <span class="absolute bottom-0.5 right-1 text-[9px] font-bold opacity-80 hidden sm:block">{{ $o->nama }}</span>
            @endif
        </button>
    @endforeach
</div>
@if ($kunciSaya && ! $selesai)
    <p class="text-center text-xs font-bold text-stone-500 mt-2">🔑 Kamu Juru Kunci: cuma kamu (dan Juru Kunci lawan) yang lihat warna kartu. Jangan sampai kelihatan temen!</p>
@endif

{{-- Riwayat --}}
@if ($riwayat = $room->isi('riwayat'))
    <div class="mt-4 rounded-2xl bg-white border-2 border-charcoal-900 px-4 py-3 max-h-48 overflow-y-auto text-sm font-semibold space-y-1">
        @foreach (array_reverse($riwayat) as $r)
            <div class="{{ $W[$r['tim']]['teks'] ?? '' }}">
                @if ($r['jenis'] === 'petunjuk')
                    🔑 Petunjuk Tim {{ $namaTim($r['tim']) }}: <b>{{ $r['kata'] }} · {{ $r['jumlah'] ?: '∞' }}</b>
                @elseif ($r['jenis'] === 'buka')
                    👆 {{ $orang($r['oleh'])?->nama }} buka <b>{{ $r['kata'] }}</b> → {{ $r['warna'] === 'bom' ? '💣 BOM' : ($r['warna'] === 0 ? 'netral' : 'Tim ' . $namaTim($r['warna'])) }}
                @elseif ($r['jenis'] === 'cukup')
                    ✋ {{ $orang($r['oleh'])?->nama }}: cukup
                @else
                    ⏩ Giliran Tim {{ $namaTim($r['tim']) }} dilewati
                @endif
            </div>
        @endforeach
    </div>
@endif

</div>
{{-- Chat: tab Semua & Tim. Layar lebar di samping papan; di HP cuma chat Tim di bawah papan (chat Semua pakai gelembung) --}}
<aside class="mt-6 lg:mt-0 lg:sticky lg:top-28" x-data="{ tab: @js($saya->tim ? 'tim' : 'semua') }">
    @if ($saya->tim)
        <div class="hidden lg:flex gap-1.5 mb-2">
            <button type="button" @click="tab = 'tim'" :class="tab === 'tim' ? '{{ $W[$saya->tim]['bg'] }} text-white' : 'bg-white'" class="flex-1 px-3 py-1.5 rounded-xl border-2 border-charcoal-900 text-sm font-extrabold">🔒 Tim {{ $namaTim($saya->tim) }}</button>
            <button type="button" @click="tab = 'semua'" :class="tab === 'semua' ? 'bg-charcoal-900 text-white' : 'bg-white'" class="flex-1 px-3 py-1.5 rounded-xl border-2 border-charcoal-900 text-sm font-extrabold">💬 Semua</button>
        </div>
        <div x-show="tab === 'tim'" class="lg:h-[calc(100vh-13rem)]">
            <livewire:game.obrolan :room-id="$room->id" :panel="true" :tim="$saya->tim" :key="'obrolan-tim-' . $room->id . '-' . $saya->id . '-' . $saya->tim" />
        </div>
    @endif
    <div x-show="tab === 'semua'" @class(['lg:h-[calc(100vh-13rem)]', 'hidden lg:block' => true])>
        <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
    </div>
</aside>
</div>
