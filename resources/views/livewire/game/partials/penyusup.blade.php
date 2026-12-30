{{-- Penyusup --}}
@php
    $sudahVote = $suara->where('fase', 'vote')->pluck('pemain_id')->all();
    $terakhir = $room->isi('terakhir');
    $selesai = $room->status === 'selesai';
    $penyusup = $pemain->firstWhere('peran', 'penyusup');
    $semuaPetunjuk = collect($room->isi('petunjuk', []));
    $petunjukRonde = $semuaPetunjuk->where('ronde', $room->ronde)->keyBy('pemain');
    $idPenulis = \App\Support\Game\Penyusup::penulis($room);
    $batasTulis = \App\Support\Game\Penyusup::batasTulis($room);
@endphp

{{-- Kartu kata rahasia (ketuk buat lihat, biar nggak keintip) --}}
@if ($saya->kata && ! $selesai)
    <div wire:key="kata-{{ last($room->isi('kata_dipakai', [0])) }}" x-data="{ lihat: false }" @click="lihat = ! lihat" class="cursor-pointer select-none relative bg-white rounded-3xl p-6 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] -rotate-1 text-center mb-6">
        <div class="washi-tape washi-tape-sunset"></div>
        <div class="text-[11px] font-extrabold tracking-widest text-stone-500">KATA RAHASIAMU @if ($room->isi('kategori'))· {{ strtoupper($room->isi('kategori')) }}@endif</div>
        <div x-show="lihat" x-cloak class="font-display text-4xl sm:text-5xl font-extrabold text-charcoal-900 my-3">{{ $saya->kata }}</div>
        <div x-show="! lihat" class="font-display text-4xl font-extrabold text-stone-300 my-3">• • • •</div>
        <div class="text-xs font-bold text-stone-500" x-text="lihat ? 'ketuk lagi buat nutup' : 'ketuk buat lihat (jangan sampai keintip!)'"></div>
        @if ($saya->hidup && \App\Support\Game\Penyusup::bisaGantiKata($room))
            <div x-data="{ yakin: false }" @click.stop class="mt-4 pt-3 border-t-2 border-dashed border-stone-200">
                @if ($room->isi('ganti_oleh'))<p class="mb-2 text-xs font-bold text-sunset-600">{{ $room->isi('ganti_oleh') }} minta ganti, ini kata barunya</p>@endif
                <button type="button" x-show="! yakin" @click="yakin = true" class="px-4 py-2 rounded-xl bg-cream-50 border-2 border-charcoal-900 text-sm font-extrabold">⏭️ Udah pernah kata ini? Ganti</button>
                <div x-show="yakin" x-cloak class="flex flex-wrap justify-center items-center gap-2"><span class="text-sm font-bold">Kata semua orang diganti &amp; penyusup diacak lagi.</span>
                    <button type="button" wire:click="aksi('ganti_kata')" class="px-4 py-2 rounded-xl bg-sunset-500 text-white border-2 border-charcoal-900 text-sm font-extrabold">Ya, ganti</button><button type="button" @click="yakin = false" class="px-4 py-2 rounded-xl bg-white border-2 border-charcoal-900 text-sm font-extrabold">Batal</button></div>
            </div>
        @endif
        @unless ($saya->hidup)<div class="mt-2 text-sm font-extrabold text-sunset-600">👻 Kamu udah tersingkir. Nonton aja, jangan bocorin ya!</div>@endunless
    </div>
@endif

@if ($room->status === 'main' && $room->fase === 'jelaskan' && $room->online)
    {{-- Mode online: gantian ngetik petunjuk --}}
    <div class="relative bg-cream-50 rounded-3xl p-6 sticker-box !transform-none">
        <div class="washi-tape washi-tape-sage"></div>
        <h2 class="font-display text-2xl font-extrabold">✍️ Gantian tulis petunjuk</h2>
        <p class="text-sm font-semibold text-charcoal-800 mb-4">Satu kata atau satu kalimat pendek, <b>jangan sebut katanya langsung</b>. Penyusup nggak tahu kata warga, jadi dia harus pinter nyamar. Tiap orang punya {{ \App\Support\Game\Penyusup::WAKTU_PETUNJUK }} detik.</p>
        <ol class="space-y-2">
            @foreach ($room->isi('urutan', []) as $id)
                @php $p = $pemain->firstWhere('id', $id); $tulisan = $petunjukRonde->get($id); @endphp
                @if ($p)
                    <li wire:key="urut-{{ $id }}" @class([
                        'flex items-center gap-3 rounded-xl border-2 border-charcoal-900 px-3 py-2',
                        'bg-mustard-300 shadow-[3px_3px_0_#1E1E1E]' => $id === $idPenulis,
                        'bg-white' => $id !== $idPenulis,
                        'opacity-40' => ! $p->hidup || $p->keluar,
                    ])>
                        @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-9 h-9 text-lg'])
                        <div class="flex-1 min-w-0">
                            <div class="text-xs font-extrabold text-stone-500">{{ $p->nama }}{{ $p->id === $saya->id ? ' (kamu)' : '' }}</div>
                            @if ($tulisan)
                                <div class="font-display font-extrabold text-lg break-words {{ $tulisan['isi'] === null ? 'text-stone-400 italic !font-semibold !text-sm' : '' }}">{{ $tulisan['isi'] ?? 'nggak nulis (dilewati)' }}</div>
                            @elseif ($id === $idPenulis)
                                <div class="font-hand text-xl text-charcoal-800">{{ $id === $saya->id ? 'giliranmu!' : 'lagi ngetik…' }} ✍️</div>
                            @else
                                <div class="text-sm font-semibold text-stone-400">nunggu giliran</div>
                            @endif
                        </div>
                        @if ($id === $idPenulis && $batasTulis)
                            <span wire:key="timer-tulis-{{ $room->isi('giliran') }}"
                                  x-data="{ sisa: {{ max(0, (int) now()->diffInMilliseconds($batasTulis)) }}, t: null,
                                            init() { const akhir = Date.now() + this.sisa; this.t = setInterval(() => { this.sisa = Math.max(0, akhir - Date.now()); if (! this.sisa) { clearInterval(this.t); $wire.segarkan(); } }, 250); },
                                            destroy() { clearInterval(this.t); } }"
                                  :class="sisa < 10000 ? 'bg-sunset-500 text-white' : 'bg-white'"
                                  class="shrink-0 px-2 py-1 rounded-lg border-2 border-charcoal-900 font-mono font-extrabold text-sm">⏱️ <span x-text="Math.ceil(sisa / 1000)"></span></span>
                        @endif
                    </li>
                @endif
            @endforeach
        </ol>

        @if ($idPenulis === $saya->id)
            <form wire:key="form-petunjuk-{{ $room->ronde }}" x-data="{ teks: '', kirim: false }"
                  @submit.prevent="if (! teks.trim() || kirim) return; kirim = true; $wire.tulisPetunjuk(teks).then(ok => { if (ok) teks = '' }).finally(() => kirim = false)"
                  class="mt-5 flex gap-2">
                <input x-model="teks" x-init="$nextTick(() => $el.focus({ preventScroll: true }))" type="text" maxlength="{{ \App\Support\Game\Penyusup::BATAS_PETUNJUK }}" placeholder="Petunjuk buat katamu…" aria-label="Petunjuk" autocomplete="off"
                       class="flex-1 min-w-0 rounded-xl border-2 border-charcoal-900 bg-white px-4 py-3 font-semibold focus:outline-none focus:ring-2 focus:ring-sunset-500">
                <button type="submit" :disabled="! teks.trim() || kirim" class="px-5 rounded-xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-extrabold border-2 border-charcoal-900 disabled:opacity-40">Kirim</button>
            </form>
        @elseif ($host && $idPenulis)
            <div class="mt-5 text-center">
                <button type="button" wire:click="lanjut" wire:confirm="Lewati giliran {{ $pemain->firstWhere('id', $idPenulis)?->nama }}?" class="px-4 py-2 rounded-xl bg-white text-xs font-extrabold border-2 border-charcoal-900">⏭️ Lewati giliran ini</button>
            </div>
        @endif
        <p class="text-xs font-bold text-stone-500 text-center mt-4">Kalau semua udah nulis, voting kebuka sendiri.</p>
    </div>

@elseif ($room->status === 'main' && $room->fase === 'jelaskan')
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
        <p class="text-sm font-semibold text-charcoal-800 mb-4">Suara terbanyak tersingkir. Kalau seri, nggak ada yang keluar.@if ($room->online) Debat dulu di obrolan di bawah, pilihan masih bisa diganti sampai semua milih.@endif</p>
        @if ($room->online && $petunjukRonde->isNotEmpty())
            <div class="flex flex-wrap gap-2 mb-4">
                @foreach ($petunjukRonde as $id => $t)
                    @php $p = $pemain->firstWhere('id', $id); @endphp
                    <span class="px-3 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-sm"><b class="text-xs text-stone-500">{{ $p?->nama }}:</b> <span class="font-bold {{ $t['isi'] === null ? 'text-stone-400 italic' : '' }}">{{ $t['isi'] ?? 'dilewati' }}</span></span>
                @endforeach
            </div>
        @endif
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

{{-- Mode online: petunjuk ronde-ronde yang sudah lewat, buat dibandingin --}}
@php
    $sampaiRonde = $selesai || $room->fase === 'hasil' ? $room->ronde : $room->ronde - 1;
    $riwayatPetunjuk = $semuaPetunjuk->where('ronde', '<=', $sampaiRonde);
@endphp
@if ($room->online && $riwayatPetunjuk->isNotEmpty())
    <div class="relative bg-cream-50 rounded-3xl p-5 sticker-box !transform-none mt-6">
        <h3 class="font-display text-lg font-extrabold mb-3">📝 Petunjuk sejauh ini</h3>
        @foreach ($riwayatPetunjuk->groupBy('ronde')->sortKeysDesc() as $ronde => $daftar)
            <div class="mb-3">
                <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-1">RONDE {{ $ronde }}</div>
                <div class="flex flex-wrap gap-2">
                    @foreach ($daftar as $t)
                        @php $p = $pemain->firstWhere('id', $t['pemain']); $ketahuan = $selesai && $p?->peran === 'penyusup'; @endphp
                        <span @class(['px-3 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-sm', 'ring-2 ring-sunset-500' => $ketahuan])><b class="text-xs text-stone-500">{{ $p?->nama }}{{ $ketahuan ? ' 🕵️' : '' }}:</b> <span class="font-bold {{ $t['isi'] === null ? 'text-stone-400 italic' : '' }}">{{ $t['isi'] ?? 'dilewati' }}</span></span>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
@endif
