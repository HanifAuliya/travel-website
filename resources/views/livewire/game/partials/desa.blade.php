{{-- Malam di Desa --}}
@php
    $PERAN = \App\Support\Game\Desa::PERAN;
    $ket = [
        'pengkhianat' => 'Tiap malam pilih satu warga buat disingkirkan. Siang hari pura-pura jadi warga biasa.',
        'peramal' => 'Tiap malam terawang satu orang: pengkhianat atau bukan. Bantu warga tanpa ketahuan.',
        'penjaga' => 'Tiap malam lindungi satu orang (boleh diri sendiri). Kalau dia diincar, dia selamat.',
        'warga' => 'Nggak punya aksi malam. Siang hari perhatiin gelagat semua orang & voting dengan bijak.',
    ];
    $selesai = $room->status === 'selesai';
    $peranSaya = isset($PERAN[$saya->peran]) ? $saya->peran : null;
    $aksiSaya = $peranSaya ? $PERAN[$peranSaya][2] : null;
    $tahuSemua = $selesai || ($peranSaya && ! $saya->hidup); // yang sudah tersingkir boleh lihat semua peran
    $temanJahat = $peranSaya === 'pengkhianat' ? $pemain->where('peran', 'pengkhianat')->where('id', '!=', $saya->id) : collect();
    $malam = $room->isi('malam');
    $terakhir = $room->isi('terakhir');
    $sudahVote = $suara->where('fase', 'vote')->pluck('pemain_id')->all();
@endphp

{{-- Kartu peran rahasia --}}
@if ($peranSaya && ! $selesai)
    <div x-data="{ lihat: false }" @click="lihat = ! lihat" class="cursor-pointer select-none relative bg-white rounded-3xl p-6 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] -rotate-1 text-center mb-6">
        <div class="washi-tape washi-tape-sunset"></div>
        <div class="text-[11px] font-extrabold tracking-widest text-stone-500">PERAN RAHASIAMU</div>
        <div x-show="lihat" x-cloak>
            <div class="font-display text-4xl sm:text-5xl font-extrabold text-charcoal-900 my-2">{{ $PERAN[$peranSaya][1] }} {{ $PERAN[$peranSaya][0] }}</div>
            <p class="text-sm font-semibold text-charcoal-800 max-w-md mx-auto">{{ $ket[$peranSaya] }}</p>
            @if ($temanJahat->isNotEmpty())<p class="text-sm font-extrabold text-sunset-600 mt-2">Temanmu sesama pengkhianat: {{ $temanJahat->pluck('nama')->implode(', ') }}</p>@endif
            @if ($peranSaya === 'peramal')
                @foreach (collect($room->isi('terawang', []))->where('peramal', $saya->id) as $t)
                    @php $p = $pemain->firstWhere('id', $t['target']); @endphp
                    <p class="text-sm font-bold mt-1">🔮 Malam {{ $t['ronde'] }}: {{ $p?->nama }} {{ $t['pengkhianat'] ? 'ADALAH PENGKHIANAT 🗡️' : 'bukan pengkhianat ✅' }}</p>
                @endforeach
            @endif
        </div>
        <div x-show="! lihat" class="font-display text-4xl font-extrabold text-stone-300 my-3">• • • •</div>
        <div class="text-xs font-bold text-stone-500" x-text="lihat ? 'ketuk lagi buat nutup' : 'ketuk buat lihat (jangan sampai keintip!)'"></div>
        @unless ($saya->hidup)<div class="mt-2 text-sm font-extrabold text-sunset-600">👻 Kamu udah tersingkir. Nonton aja, jangan bocorin ya!</div>@endunless
    </div>
@endif

@if ($room->status === 'main' && $room->fase === 'malam')
    <div class="relative bg-charcoal-900 text-white rounded-3xl p-6 border-2 border-charcoal-900 shadow-[6px_6px_0_#E8A33D]">
        <h2 class="font-display text-2xl font-extrabold">🌙 Malam ke-{{ $room->ronde }}</h2>
        <p class="text-sm font-semibold opacity-80 mb-5">Semua pura-pura tidur ya. Yang punya peran beraksi diam-diam di HP masing-masing (semua tetap pegang HP biar nggak ketahuan).</p>
        @if ($saya->hidup && $aksiSaya)
            <div class="bg-cream-50 text-charcoal-900 rounded-2xl p-4">
                <div class="font-display text-lg font-extrabold mb-3">
                    {{ ['bunuh' => '🗡️ Pilih siapa yang disingkirkan malam ini', 'terawang' => '🔮 Pilih siapa yang mau diterawang', 'jaga' => '🛡️ Pilih siapa yang dilindungi malam ini'][$aksiSaya] }}
                </div>
                @php
                    $calon = match ($aksiSaya) {
                        'bunuh' => $hidup->where('peran', '!=', 'pengkhianat'),
                        'terawang' => $hidup->where('id', '!=', $saya->id),
                        default => $hidup,
                    };
                @endphp
                @include('livewire.game.partials.pilih-orang', ['calon' => $calon, 'aksi' => $aksiSaya])
                @if ($aksiSaya === 'bunuh' && $temanJahat->isNotEmpty())
                    @foreach ($suara->where('fase', 'bunuh')->where('pemain_id', '!=', $saya->id) as $s)
                        <p class="text-xs font-bold text-sunset-600 mt-1">{{ $pemain->firstWhere('id', $s->pemain_id)?->nama }} milih {{ $pemain->firstWhere('id', $s->target_id)?->nama }}</p>
                    @endforeach
                @endif
            </div>
        @elseif ($saya->hidup)
            <p class="font-hand text-3xl text-center melayang">kamu warga… tidur nyenyak dulu 😴</p>
        @else
            <p class="font-hand text-2xl text-center opacity-80">👻 nonton dari alam lain…</p>
        @endif
        @if ($host)
            <div class="text-center mt-5">
                <button type="button" wire:click="lanjut" wire:confirm="Paksa pagi sekarang? Peran yang belum beraksi dianggap nggak beraksi." class="px-4 py-2 rounded-xl bg-white text-charcoal-900 text-xs font-extrabold border-2 border-charcoal-900">⏭️ Paksa pagi (kalau ada yang kelamaan)</button>
            </div>
        @endif
    </div>

@elseif (in_array($room->fase, ['pagi', 'vote', 'hasil'], true) || $selesai)
    {{-- Pengumuman pagi --}}
    @if ($malam && ($room->fase === 'pagi' || ($selesai && $room->isi('kejadian') === 'malam')))
        @php $korban = $malam['korban'] ? $pemain->firstWhere('id', $malam['korban']) : null; @endphp
        <div class="relative bg-mustard-300 rounded-3xl p-6 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] text-center mb-6">
            <div class="text-[11px] font-extrabold tracking-widest">☀️ PAGI HARI KE-{{ $room->ronde }}</div>
            @if ($korban)
                <div class="flex justify-center my-2">@include('livewire.skd.partials.avatar', ['k' => $tokoh($korban), 'ukuran' => 'w-20 h-20 text-4xl'])</div>
                <h2 class="font-display text-3xl font-extrabold">{{ $korban->nama }} disingkirkan semalam 😢</h2>
                <p class="font-bold mt-1">Dia ternyata {{ $PERAN[$korban->peran][1] }} {{ $PERAN[$korban->peran][0] }}</p>
            @else
                <h2 class="font-display text-3xl font-extrabold mt-2">{{ $malam['selamat'] ? '🛡️ Ada yang diincar, tapi berhasil diselamatkan penjaga!' : '😌 Malam ini aman, nggak ada korban' }}</h2>
            @endif
            @if ($room->fase === 'pagi')
                <p class="text-sm font-semibold mt-3">Sekarang debat: siapa yang mencurigakan?</p>
                <div class="mt-5">
                    @if ($host)
                        <button type="button" wire:click="lanjut" class="px-7 py-3 rounded-2xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-extrabold sticker-box">🗳️ Mulai voting siang</button>
                    @else
                        <p class="font-hand text-2xl">kalau udah selesai debat, {{ $namaHost }} buka voting</p>
                    @endif
                </div>
            @endif
        </div>
    @endif

    @if ($room->status === 'main' && $room->fase === 'vote')
        <div class="relative bg-cream-50 rounded-3xl p-6 sticker-box !transform-none">
            <div class="washi-tape"></div>
            <h2 class="font-display text-2xl font-extrabold">🗳️ Siapa yang diusir dari desa?</h2>
            <p class="text-sm font-semibold text-charcoal-800 mb-4">Suara terbanyak diusir. Seri, atau kebanyakan pilih "lewati", berarti nggak ada yang diusir.</p>
            @if ($saya->hidup)
                @include('livewire.game.partials.pilih-orang', ['calon' => $hidup->where('id', '!=', $saya->id), 'aksi' => 'vote', 'lewat' => true])
            @else
                <p class="font-hand text-2xl text-stone-500">kamu udah tersingkir, tinggal nonton 👻</p>
            @endif
            @include('livewire.game.partials.progres', ['sudah' => $sudahVote, 'wajib' => $hidup, 'tombol' => 'Tutup voting sekarang'])
        </div>
    @endif

    @if ($terakhir && ($room->fase === 'hasil' || ($selesai && $room->isi('kejadian') === 'vote')))
        @php $diusir = $terakhir['id'] ? $pemain->firstWhere('id', $terakhir['id']) : null; @endphp
        <div class="relative bg-white rounded-3xl p-6 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] text-center mb-6">
            <div class="washi-tape washi-tape-sage"></div>
            @if ($diusir)
                <div class="flex justify-center mb-2">@include('livewire.skd.partials.avatar', ['k' => $tokoh($diusir), 'ukuran' => 'w-20 h-20 text-4xl'])</div>
                <h2 class="font-display text-3xl font-extrabold">{{ $diusir->nama }} diusir dari desa!</h2>
                <p class="font-display text-xl font-extrabold mt-1 {{ $diusir->peran === 'pengkhianat' ? 'text-sage-700' : 'text-sunset-600' }}">
                    Dia {{ $PERAN[$diusir->peran][1] }} {{ $PERAN[$diusir->peran][0] }}{{ $diusir->peran === 'pengkhianat' ? ' 🎯' : '… salah usir 😱' }}
                </p>
            @else
                <h2 class="font-display text-3xl font-extrabold">🤝 Nggak ada yang diusir</h2>
            @endif
            @if (! $selesai)
                <div class="mt-6">
                    @if ($host)
                        <button type="button" wire:click="lanjut" class="px-7 py-3 rounded-2xl bg-charcoal-900 text-white font-display font-extrabold sticker-box">🌙 Lanjut ke malam berikutnya</button>
                    @else
                        <p class="font-hand text-2xl text-stone-500">nunggu {{ $namaHost }} lanjut ke malam…</p>
                    @endif
                </div>
            @endif
        </div>
    @endif
@endif

{{-- Yang masih hidup / sudah tersingkir (peran kebuka kalau kamu sudah tersingkir atau game selesai) --}}
@if ($room->status === 'main' || $selesai)
    @if ($selesai)
        @php $wargaMenang = $room->isi('pemenang') === 'warga'; @endphp
        <div class="relative rounded-3xl p-6 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] text-center {{ $wargaMenang ? 'bg-sage-600' : 'bg-sunset-500' }} text-white -rotate-1 my-6">
            <div class="font-display text-3xl sm:text-4xl font-extrabold">{{ $wargaMenang ? '🎉 Warga menang! Desa aman lagi' : '🗡️ Pengkhianat menang! Desa jatuh' }}</div>
        </div>
    @endif
    <div class="mt-6 grid grid-cols-4 sm:grid-cols-8 gap-2">
        @foreach ($pemain->whereIn('peran', array_keys($PERAN)) as $p)
            <div wire:key="warga-{{ $p->id }}" @class(['text-center', 'opacity-40 grayscale' => ! $p->hidup])>
                <div class="flex justify-center">@include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-12 h-12 text-xl'])</div>
                <div class="text-[11px] font-extrabold truncate">{{ $p->hidup ? '' : '💀 ' }}{{ $p->nama }}</div>
                @if ($tahuSemua || $p->id === $saya->id || ($peranSaya === 'pengkhianat' && $p->peran === 'pengkhianat') || ! $p->hidup)
                    <div class="text-[10px] font-bold text-stone-500">{{ $PERAN[$p->peran][1] }} {{ $PERAN[$p->peran][0] }}</div>
                @endif
            </div>
        @endforeach
    </div>
@endif
