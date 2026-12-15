{{-- Penyusup --}}
@php
    $sudahVote = $suara->where('fase', 'vote')->pluck('pemain_id')->all();
    $terakhir = $room->isi('terakhir');
    $selesai = $room->status === 'selesai';
    $penyusup = $pemain->firstWhere('peran', 'penyusup');
@endphp

{{-- Kartu kata rahasia (ketuk buat lihat, biar nggak keintip) --}}
@if ($saya->kata && ! $selesai)
    <div x-data="{ lihat: false }" @click="lihat = ! lihat" class="cursor-pointer select-none relative bg-white rounded-3xl p-6 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] -rotate-1 text-center mb-6">
        <div class="washi-tape washi-tape-sunset"></div>
        <div class="text-[11px] font-extrabold tracking-widest text-stone-500">KATA RAHASIAMU @if ($room->isi('kategori'))· {{ strtoupper($room->isi('kategori')) }}@endif</div>
        <div x-show="lihat" x-cloak class="font-display text-4xl sm:text-5xl font-extrabold text-charcoal-900 my-3">{{ $saya->kata }}</div>
        <div x-show="! lihat" class="font-display text-4xl font-extrabold text-stone-300 my-3">• • • •</div>
        <div class="text-xs font-bold text-stone-500" x-text="lihat ? 'ketuk lagi buat nutup' : 'ketuk buat lihat (jangan sampai keintip!)'"></div>
        @unless ($saya->hidup)<div class="mt-2 text-sm font-extrabold text-sunset-600">👻 Kamu udah tersingkir. Nonton aja, jangan bocorin ya!</div>@endunless
    </div>
@endif

@if ($room->status === 'main' && $room->fase === 'jelaskan')
    <div class="relative bg-cream-50 rounded-3xl p-6 sticker-box !transform-none">
        <div class="washi-tape washi-tape-sage"></div>
        <h2 class="font-display text-2xl font-extrabold">🗣️ Gantian jelasin katamu</h2>
        <p class="text-sm font-semibold text-charcoal-800 mb-4">Satu kata atau satu kalimat, <b>jangan sebut katanya langsung</b>. Penyusup nggak tahu kata warga, jadi dia harus pinter nyamar. Urutannya:</p>
        <ol class="space-y-2">
            @foreach ($room->isi('urutan', []) as $id)
                @php $p = $pemain->firstWhere('id', $id); @endphp
                @if ($p && $p->hidup && ! $p->keluar)
                    <li wire:key="urut-{{ $id }}" class="flex items-center gap-3 bg-white rounded-xl border-2 border-charcoal-900 px-3 py-2">
                        <span class="font-display font-extrabold w-6">{{ $loop->iteration }}</span>
                        @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-9 h-9 text-lg'])
                        <span class="font-bold">{{ $p->nama }}{{ $p->id === $saya->id ? ' (kamu)' : '' }}</span>
                    </li>
                @endif
            @endforeach
        </ol>
        <div class="mt-6 text-center">
            @if ($host)
                <button type="button" wire:click="lanjut" class="px-7 py-3 rounded-2xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-extrabold sticker-box">🗳️ Udah semua, mulai voting</button>
            @else
                <p class="font-hand text-2xl text-stone-500">kalau semua udah ngomong, {{ $namaHost }} buka voting</p>
            @endif
        </div>
    </div>

@elseif ($room->status === 'main' && $room->fase === 'vote')
    <div class="relative bg-cream-50 rounded-3xl p-6 sticker-box !transform-none">
        <div class="washi-tape"></div>
        <h2 class="font-display text-2xl font-extrabold">🗳️ Siapa penyusupnya?</h2>
        <p class="text-sm font-semibold text-charcoal-800 mb-4">Suara terbanyak tersingkir. Kalau seri, nggak ada yang keluar.</p>
        @if ($saya->hidup)
            @include('livewire.game.partials.pilih-orang', ['calon' => $hidup->where('id', '!=', $saya->id), 'aksi' => 'vote'])
        @else
            <p class="font-hand text-2xl text-stone-500">kamu udah tersingkir, tinggal nonton 👻</p>
        @endif
        @include('livewire.game.partials.progres', ['sudah' => $sudahVote, 'wajib' => $hidup, 'tombol' => 'Tutup voting sekarang'])
    </div>

@elseif ($terakhir && ($room->fase === 'hasil' || $selesai))
    @php $korban = $terakhir['id'] ? $pemain->firstWhere('id', $terakhir['id']) : null; @endphp
    <div class="relative bg-white rounded-3xl p-6 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] text-center mb-6">
        <div class="washi-tape washi-tape-sage"></div>
        @if ($korban)
            <div class="flex justify-center mb-2">@include('livewire.skd.partials.avatar', ['k' => $tokoh($korban), 'ukuran' => 'w-20 h-20 text-4xl'])</div>
            <h2 class="font-display text-3xl font-extrabold">{{ $korban->nama }} tersingkir!</h2>
            <p @class(['font-display text-xl font-extrabold mt-1', 'text-sage-700' => $korban->peran === 'penyusup', 'text-sunset-600' => $korban->peran !== 'penyusup'])>
                {{ $korban->peran === 'penyusup' ? '🎯 Dan dia memang PENYUSUP!' : '😱 Padahal dia BUKAN penyusup…' }}
            </p>
        @else
            <h2 class="font-display text-3xl font-extrabold">🤝 Seri! Nggak ada yang tersingkir</h2>
        @endif
        @if ($terakhir['rekap'])
            <div class="flex flex-wrap justify-center gap-2 mt-4">
                @foreach ($terakhir['rekap'] as $id => $n)
                    @php $p = $pemain->firstWhere('id', (int) $id); @endphp
                    @if ($p)<span class="px-2.5 py-1 rounded-lg bg-cream-100 border-2 border-charcoal-900 text-xs font-extrabold">{{ $p->nama }}: {{ $n }} suara</span>@endif
                @endforeach
            </div>
        @endif
        @if (! $selesai)
            <div class="mt-6">
                @if ($host)
                    <button type="button" wire:click="lanjut" class="px-7 py-3 rounded-2xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-extrabold sticker-box">➡️ Ronde berikutnya</button>
                @else
                    <p class="font-hand text-2xl text-stone-500">nunggu {{ $namaHost }} lanjut ronde berikutnya…</p>
                @endif
            </div>
        @endif
    </div>
@endif

@if ($selesai)
    @php $wargaMenang = $room->isi('pemenang') === 'warga'; @endphp
    <div class="relative rounded-3xl p-6 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] text-center {{ $wargaMenang ? 'bg-sage-600' : 'bg-sunset-500' }} text-white -rotate-1">
        <div class="font-display text-3xl sm:text-4xl font-extrabold">{{ $wargaMenang ? '🎉 Warga menang!' : '🕵️ Penyusup menang!' }}</div>
        <p class="font-semibold mt-2">
            Penyusupnya <b>{{ $penyusup?->nama ?? '?' }}</b>.
            Kata warga: <b>{{ $room->isi('warga') }}</b> · kata penyusup: <b>{{ $room->isi('penyusup') }}</b>
        </p>
    </div>
@endif
