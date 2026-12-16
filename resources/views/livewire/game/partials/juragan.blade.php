{{-- Juragan Nusantara — papan 3D, bidak, dadu, uang. Animasi di resources/js/components/juragan.js --}}
@php
    $J = \App\Support\Game\Juragan::class;
    $data = $room->data ?? [];
    $selesai = $room->status === 'selesai';
    $urutan = $data['urutan'] ?? [];
    $posisi = $data['posisi'] ?? [];
    $uang = $data['uang'] ?? [];
    $milik = $data['milik'] ?? [];
    $bangkrut = $data['bangkrut'] ?? [];
    $ikut = in_array($saya->id, $urutan, true);
    $idGiliran = $J::giliran($room);
    $giliranku = $idGiliran === $saya->id;
    $tahap = $data['tahap'] ?? 'lempar';
    $tawaran = $J::tawaran($data);
    $batas = $J::batas($room);
    $kej = $data['kejadian'] ?? null;
    $seq = $data['seq'] ?? 0;
    $namaDari = fn ($id) => $id === $saya->id ? 'Kamu' : ($pemain->firstWhere('id', $id)?->nama ?? '?');
    $WARNA = ['#FF6B4A', '#4A7FB5', '#4A7C59', '#E8A33D', '#8E5BB5', '#C2185B', '#2BB5B0', '#1E1E1E'];
    $warnaDari = fn ($id) => $WARNA[array_search($id, $urutan, true) % 8] ?? '#1E1E1E';
    $rupiah = fn ($n) => number_format($n, 0, ',', '.');
    $bisaTerbang = $giliranku && $tahap === 'terbang' && ! $selesai;
    $peringkat = collect($urutan)->sortByDesc(fn ($id) => (empty($bangkrut[$id]) ? 1e9 : 0) + $J::kekayaan($data, $id))->values();
@endphp

<div class="relative">
    <div class="grid lg:grid-cols-12 gap-6 items-start">
        {{-- ================= PAPAN ================= --}}
        <div class="lg:col-span-8">
            <div class="panggung-jr">
                <div class="papan-jr relative mx-auto w-full max-w-[680px] aspect-square">
                    {{-- Petak-petak --}}
                    <div class="absolute inset-0 grid grid-cols-8 grid-rows-8 gap-[0.5cqw] p-[1cqw] rounded-[2.2cqw] bg-[#2F5A3B] border-[3px] border-charcoal-900 shadow-[0_1.4cqw_0_#1E1E1E] papan-alas">
                        @foreach ($J::PAPAN as $i => $_)
                            @php
                                $k = $J::kotak($i);
                                [$baris, $kolom] = $J::letak($i);
                                $m = $milik[$i] ?? null;
                                $pojok = in_array($i, [0, 7, 14, 21], true);
                                $pemilik = $m ? $warnaDari($m['pemain']) : null;
                            @endphp
                            <div wire:key="petak-{{ $i }}"
                                 @if ($bisaTerbang && $i !== 21) role="button" wire:click="aksi('terbang', {{ $i }})" @endif
                                 @class([
                                    'petak-jr relative rounded-[1cqw] border-2 border-charcoal-900',
                                    'petak-pojok' => $pojok,
                                    'petak-tujuan' => $bisaTerbang && $i !== 21,
                                 ])
                                 style="grid-row: {{ $baris }}; grid-column: {{ $kolom }}; {{ $pemilik ? "--pemilik: {$pemilik};" : '' }}"
                                 data-petak="{{ $i }}">
                                @if ($k['jenis'] === 'kota')
                                    @php $warnaPulau = $J::PULAU[$k['pulau']][1]; @endphp
                                    <div @class(['absolute inset-0 rounded-[0.8cqw] overflow-hidden', 'bg-white' => ! $m, 'petak-dimiliki' => $m])>
                                        <div class="h-[26%] flex items-center justify-center px-[0.4cqw]" style="background: {{ $warnaPulau }}">
                                            <span class="nama-petak">{{ $k['nama'] }}</span>
                                        </div>
                                        <div class="absolute inset-x-0 bottom-0 h-[24%] flex items-center justify-center">
                                            <span class="harga-petak">{{ $m ? '💸' . $rupiah($J::sewa($data, $i)) : '💰' . $rupiah($k['harga']) }}</span>
                                        </div>
                                    </div>
                                    @if ($m)
                                        <div wire:key="bangunan-{{ $i }}-{{ $m['level'] }}-{{ $m['pemain'] }}" class="bangunan-jr">
                                            @include('livewire.game.partials.juragan.bangunan', ['level' => $m['level'], 'warna' => $pemilik])
                                        </div>
                                        @if ($m['level'] === 4)<span class="absolute -top-[1.4cqw] -right-[1cqw] text-[2.4cqw] z-10">⭐</span>@endif
                                    @else
                                        <span class="emoji-petak">{{ $k['emoji'] }}</span>
                                    @endif
                                @else
                                    <div @class(['absolute inset-0 rounded-[0.8cqw] overflow-hidden flex flex-col items-center justify-center text-center',
                                        'bg-sage-600 text-white' => $k['jenis'] === 'mulai',
                                        'petak-macet text-charcoal-900' => $k['jenis'] === 'macet',
                                        'bg-[#8E5BB5] text-white' => $k['jenis'] === 'pesta',
                                        'petak-langit text-charcoal-900' => $k['jenis'] === 'bandara',
                                        'bg-mustard-300 text-charcoal-900' => $k['jenis'] === 'kejutan',
                                        'bg-[#FFE3DC] text-charcoal-900' => $k['jenis'] === 'pajak',
                                    ])>
                                        <span @class(['emoji-khusus', 'kado-jr' => $k['jenis'] === 'kejutan', 'pesawat-jr' => $k['jenis'] === 'bandara', 'putar-pelan' => $k['jenis'] === 'mulai'])>{{ $k['emoji'] }}</span>
                                        <span class="nama-khusus">{{ $k['nama'] }}</span>
                                        @if ($k['jenis'] === 'mulai')<span class="ket-khusus">+{{ $J::GAJI }} gaji</span>@endif
                                        @if ($k['jenis'] === 'pesta')<span class="ket-khusus">kas 💰{{ $rupiah($data['kas'] ?? 0) }}</span>@endif
                                        @if ($k['jenis'] === 'macet')<span class="ket-khusus">diam 1 giliran</span>@endif
                                        @if ($k['jenis'] === 'bandara')<span class="ket-khusus">terbang ke mana aja</span>@endif
                                    </div>
                                @endif
                            </div>
                        @endforeach

                        {{-- Tengah papan: pemandangan + dadu --}}
                        <div class="tengah-jr relative rounded-[1.6cqw] border-2 border-charcoal-900 overflow-hidden" style="grid-row: 2 / 8; grid-column: 2 / 8;">
                            <div class="absolute inset-0 laut-jr"></div>
                            <span class="awan-jr" style="--y: 10%; --d: 0s">☁️</span>
                            <span class="awan-jr" style="--y: 30%; --d: -9s; --s: .7">☁️</span>
                            <span class="awan-jr" style="--y: 62%; --d: -17s; --s: .85">☁️</span>
                            <span class="pesawat-lintas">✈️</span>
                            <span class="absolute left-[6%] bottom-[8%] text-[5cqw] pulau-jr">🏝️</span>
                            <span class="absolute right-[7%] bottom-[10%] text-[3.6cqw] pulau-jr" style="animation-delay: -1.3s">⛵</span>

                            <div class="relative h-full flex flex-col items-center justify-center text-center px-[3cqw]">
                                <div class="font-hand text-[3.2cqw] leading-none text-charcoal-900/70">keliling nusantara, jadi</div>
                                <div class="font-display font-extrabold text-[6.2cqw] leading-[0.95] text-charcoal-900 judul-jr">Juragan<br>Nusantara</div>

                                <div wire:ignore class="flex gap-[3cqw] my-[2.6cqw]">
                                    @foreach ([0, 1] as $d)
                                        <div x-data="daduUT({ nilai: {{ $kej['dadu'][$d] ?? [3, 4][$d] }} })" @jr-dadu.window="lempar($event.detail[{{ $d }}])" class="dadu-ut dadu-jr" :class="guling && 'guling'" style="animation-delay: {{ $d * 90 }}ms">
                                            <div class="kubus" x-ref="kubus">
                                                @php $TITIK = [1 => [5], 2 => [1, 9], 3 => [1, 5, 9], 4 => [1, 3, 7, 9], 5 => [1, 3, 5, 7, 9], 6 => [1, 3, 4, 6, 7, 9]]; @endphp
                                                @foreach ($TITIK as $angka => $titik)
                                                    <div class="sisi sisi-{{ $angka }}">
                                                        @foreach ($titik as $t)
                                                            <span class="titik @if ($angka === 1) titik-satu @endif" style="grid-area: {{ intdiv($t - 1, 3) + 1 }} / {{ ($t - 1) % 3 + 1 }}"></span>
                                                        @endforeach
                                                    </div>
                                                @endforeach
                                            </div>
                                            <div class="bayang-dadu"></div>
                                        </div>
                                    @endforeach
                                </div>

                                @if (! $selesai)
                                    <div class="inline-flex items-center gap-[1cqw] rounded-full bg-white/90 border-2 border-charcoal-900 px-[2cqw] py-[0.8cqw] text-[2.3cqw] font-extrabold">
                                        @if ($idGiliran)
                                            <span class="w-[1.8cqw] h-[1.8cqw] rounded-full border border-charcoal-900" style="background: {{ $warnaDari($idGiliran) }}"></span>
                                            {{ $giliranku ? 'Giliranmu!' : 'Giliran ' . $namaDari($idGiliran) }}
                                        @endif
                                        <span class="text-stone-500">· putaran {{ min($data['putaran'] ?? 1, $J::BATAS_PUTARAN) }}/{{ $J::BATAS_PUTARAN }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Bidak & efek uang (dikelola JS) --}}
                    <div wire:ignore wire:key="jr-bidak-{{ $room->fase_at?->getTimestamp() }}" class="lapisan-bidak-jr"
                         x-data="juragan({ posisi: @js((object) $posisi), seq: {{ $seq }}, id: {{ $kej['id'] ?? 0 }}, jumlah: @js($kej ? ['jalan' => count($kej['jalan'] ?? []), 'uang' => count($kej['uang'] ?? []), 'info' => count($kej['info'] ?? []), 'jual' => count($kej['jual'] ?? [])] : null), letak: @js(collect(range(0, 27))->map(fn ($i) => $J::letak($i))->all()) })"
                         @jr-kejadian.window="terima($event.detail)">
                        @foreach ($urutan as $id)
                            @php $p = $pemain->firstWhere('id', $id); @endphp
                            @if ($p)
                                <div class="bidak-jr @if (! empty($bangkrut[$id])) bidak-bangkrut @endif" data-bidak="{{ $id }}" data-nama="{{ $id === $saya->id ? 'Kamu' : $p->nama }}" style="--warna: {{ $warnaDari($id) }}">
                                    <div class="bidak-badan">
                                        <div class="bidak-kepala @if ($id === $saya->id) bidak-saya @endif">
                                            @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-full h-full text-[2.4cqw]'])
                                        </div>
                                        <div class="bidak-alas"></div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                        <template x-for="i in [pesanKe]" :key="i">
                            <div x-show="pesan" class="absolute inset-0 flex items-center justify-center z-[60] pointer-events-none">
                                <div class="banner-kejadian banner-jr mx-[6cqw] text-center px-[3cqw] py-[2cqw] rounded-[2cqw] border-2 border-charcoal-900 shadow-[5px_5px_0_#1E1E1E] font-display font-extrabold"
                                     :class="pesan?.kelas">
                                    <div class="text-[6cqw] leading-none" x-text="pesan?.ikon"></div>
                                    <div class="text-[3.4cqw] leading-tight mt-[0.6cqw]" x-text="pesan?.teks"></div>
                                    <div x-show="pesan?.sub" class="text-[2.4cqw] font-semibold opacity-80 mt-[0.4cqw]" x-text="pesan?.sub"></div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
            @if ($kej)
                <span wire:key="jr-kej-{{ $seq }}" x-data x-init="$nextTick(() => window.dispatchEvent(new CustomEvent('jr-kejadian', { detail: @js(['seq' => $seq, 'kejadian' => $kej, 'posisi' => (object) $posisi]) })))"></span>
            @endif
        </div>

        {{-- ================= PANEL ================= --}}
        <div class="lg:col-span-4 space-y-5">
            {{-- Aksi --}}
            @if (! $selesai)
                <div class="relative rounded-3xl p-5 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] bg-charcoal-900 text-white text-center"
                     x-data="{ sibuk: false }" @jr-sibuk.window="sibuk = $event.detail">
                    @if ($giliranku && $tahap === 'lempar')
                        <p class="font-hand text-2xl text-mustard-300 leading-none mb-3">{{ ($kej['lagi'] ?? false) && ($kej['pemain'] ?? null) === $saya->id ? 'dobel! lempar lagi 🎉' : 'giliranmu, juragan!' }}</p>
                        <button type="button" wire:click="aksi('lempar')" wire:loading.attr="disabled" wire:target="aksi" :disabled="sibuk" @click="window.suara?.('klik')"
                                class="tombol-denyut whitespace-nowrap px-8 py-3.5 rounded-2xl bg-mustard-400 text-charcoal-900 font-display font-extrabold text-xl border-2 border-charcoal-900 shadow-[4px_4px_0_#FF6B4A] disabled:opacity-60 disabled:animate-none">
                            <span x-show="! sibuk">🎲🎲 Lempar dadu!</span><span x-show="sibuk" x-cloak>tunggu bidaknya…</span>
                        </button>
                    @elseif ($bisaTerbang)
                        <div class="text-4xl pesawat-jr inline-block">✈️</div>
                        <p class="font-display font-extrabold text-xl mt-1">Mau terbang ke mana?</p>
                        <p class="text-sm font-semibold text-white/70 mb-3">Ketuk kota tujuan di papan (yang berkedip), atau lempar dadu biasa.</p>
                        <button type="button" wire:click="aksi('lempar')" class="px-5 py-2.5 rounded-xl bg-white text-charcoal-900 font-extrabold text-sm border-2 border-charcoal-900">🎲 Lempar biasa aja</button>
                    @elseif ($giliranku && $tawaran)
                        @php
                            $i = $tawaran['kotak'];
                            $kt = $J::kotak($i);
                            $levelBaru = match ($tawaran['jenis']) { 'beli' => 0, 'bangun' => $tawaran['level'], default => $milik[$i]['level'] ?? 0 };
                            $calon = $data;
                            $calon['milik'][$i] = ['pemain' => $saya->id, 'level' => $levelBaru];
                        @endphp
                        <div wire:key="tawar-{{ $i }}-{{ $tawaran['jenis'] }}-{{ $levelBaru }}" class="tawaran-jr">
                            <div class="mx-auto w-28 h-28 rounded-2xl border-2 border-charcoal-900 overflow-hidden relative" style="background: linear-gradient(#BFE3F7, #FFF6E3 70%)">
                                <div class="absolute inset-x-0 top-0 py-0.5 text-[11px] font-extrabold" style="background: {{ $J::PULAU[$kt['pulau']][1] }}">{{ $kt['emoji'] }} {{ $kt['nama'] }}</div>
                                <div class="absolute left-1/2 -translate-x-1/2 bottom-1 w-20 h-24 bangunan-pratinjau">
                                    @include('livewire.game.partials.juragan.bangunan', ['level' => $levelBaru, 'warna' => $warnaDari($saya->id)])
                                </div>
                            </div>
                            <p class="font-display font-extrabold text-xl mt-3">
                                @switch($tawaran['jenis'])
                                    @case('beli') Beli {{ $kt['nama'] }}? @break
                                    @case('bangun') Bangun {{ $J::LEVEL[$levelBaru] }} di {{ $kt['nama'] }}? @break
                                    @default 😈 Ambil alih {{ $kt['nama'] }} dari {{ $namaDari($milik[$i]['pemain']) }}?
                                @endswitch
                            </p>
                            <p class="text-sm font-semibold text-white/75 mt-1">Bayar <b class="text-mustard-300">💰{{ $rupiah($tawaran['ongkos']) }}</b> · sewa jadi <b class="text-mustard-300">💸{{ $rupiah($J::sewa($calon, $i)) }}</b></p>
                            <p class="text-xs font-bold text-white/50">uangmu 💰{{ $rupiah($uang[$saya->id] ?? 0) }}</p>
                            <div class="flex justify-center gap-2 mt-3">
                                <button type="button" wire:click="aksi('ya')" wire:loading.attr="disabled" @click="window.suara?.('klik')" class="px-6 py-3 rounded-2xl bg-sunset-500 text-white font-display font-extrabold border-2 border-white/80 shadow-[3px_3px_0_#F4B942]">
                                    {{ ['beli' => '🏷️ Beli!', 'bangun' => '🏗️ Bangun!', 'ambil' => '😈 Ambil!'][$tawaran['jenis']] }}
                                </button>
                                <button type="button" wire:click="aksi('tidak')" class="px-5 py-3 rounded-2xl bg-white/10 text-white font-extrabold border-2 border-white/40">Nggak dulu</button>
                            </div>
                        </div>
                    @elseif ($idGiliran)
                        <p class="font-display font-extrabold text-lg">⏳ Giliran {{ $namaDari($idGiliran) }}</p>
                        <p class="text-sm font-semibold text-white/70">{{ ['lempar' => 'lagi siap-siap lempar dadu…', 'tawar' => 'lagi mikir mau beli atau nggak… 🤔', 'terbang' => 'lagi milih mau terbang ke mana ✈️'][$tahap] ?? '' }}</p>
                    @endif
                    @if (! $ikut)
                        <p class="text-xs font-bold text-mustard-300 mt-2">👀 Kamu nonton dulu, ikut di game berikutnya.</p>
                    @endif
                    @if ($batas)
                        <div wire:key="jr-timer-{{ $idGiliran }}-{{ $data['giliran_at'] ?? '' }}" class="mx-auto mt-4 max-w-[14rem] h-2 rounded-full bg-white/20 overflow-hidden"
                             x-data="{ sisa: {{ max(0, (int) now()->diffInMilliseconds($batas)) }}, total: {{ $J::WAKTU * 1000 }}, t: null,
                                       init() { const akhir = Date.now() + this.sisa; this.t = setInterval(() => { this.sisa = Math.max(0, akhir - Date.now()); if (! this.sisa) { clearInterval(this.t); $wire.segarkan(); } }, 200); },
                                       destroy() { clearInterval(this.t); } }">
                            <div class="h-full rounded-full transition-[width] duration-200 ease-linear" :class="sisa < 8000 ? 'bg-sunset-500' : 'bg-mustard-400'" :style="`width: ${sisa / total * 100}%`"></div>
                        </div>
                    @endif
                </div>
                @if ($host && $idGiliran && ! $giliranku)
                    <div class="text-center -mt-2">
                        <button type="button" wire:click="lanjut" class="px-4 py-2 rounded-xl bg-white text-xs font-extrabold border-2 border-charcoal-900">⏭️ Jalankan giliran {{ $namaDari($idGiliran) }}</button>
                    </div>
                @endif
            @endif

            {{-- Dompet semua juragan --}}
            <div class="relative bg-cream-50 rounded-3xl p-4 sticker-box !transform-none">
                <h3 class="font-display font-extrabold mb-2">💼 Dompet para juragan</h3>
                <div class="space-y-2">
                    @foreach ($peringkat as $id)
                        @php
                            $p = $pemain->firstWhere('id', $id);
                            $kota = collect($milik)->filter(fn ($m) => $m['pemain'] === $id);
                        @endphp
                        @if ($p)
                            <div wire:key="dompet-{{ $id }}" data-dompet="{{ $id }}" @class([
                                'relative flex items-center gap-2.5 rounded-2xl border-2 border-charcoal-900 bg-white px-2.5 py-2',
                                'giliran-nyala' => $id === $idGiliran,
                                'opacity-45 grayscale' => ! empty($bangkrut[$id]) || $p->keluar,
                            ])>
                                <span class="rounded-full p-0.5 shrink-0" style="background: {{ $warnaDari($id) }}">@include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-9 h-9 text-lg'])</span>
                                <div class="flex-1 min-w-0">
                                    <div class="text-sm font-extrabold truncate">{{ $id === $saya->id ? $p->nama . ' (kamu)' : $p->nama }} @if (! empty($bangkrut[$id]))<span class="text-[10px] text-sunset-600">BANGKRUT</span>@endif</div>
                                    <div class="text-[11px] font-bold text-stone-500 truncate">🏙️ {{ $kota->count() }} kota · aset 💰{{ $rupiah($J::kekayaan($data, $id)) }}</div>
                                </div>
                                <span wire:key="uang-{{ $id }}-{{ $uang[$id] ?? 0 }}" class="angka-uang font-display font-extrabold text-lg">💰{{ $rupiah($uang[$id] ?? 0) }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>
                <p class="text-[11px] font-semibold text-stone-500 mt-2">Kas Pesta Rakyat: 💰{{ $rupiah($data['kas'] ?? 0) }} · kuasai satu pulau → sewa 2×</p>
            </div>

            {{-- Riwayat --}}
            @if (! empty($data['riwayat']))
                <div class="relative bg-white rounded-3xl p-4 border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E]">
                    <h3 class="font-display font-extrabold mb-2">📜 Kabar terbaru</h3>
                    <ul class="space-y-1 text-sm font-semibold">
                        @foreach ($data['riwayat'] as $r)
                            <li wire:key="jr-riw-{{ $seq }}-{{ $loop->index }}" class="flex gap-2 items-start {{ $loop->first ? 'geser-masuk' : '' }}">
                                <span class="w-2.5 h-2.5 mt-1.5 shrink-0 rounded-full border border-charcoal-900" style="background: {{ $warnaDari($r['pemain']) }}"></span>
                                <span><b>{{ $namaDari($r['pemain']) }}</b>
                                    @switch($r['jenis'])
                                        @case('lempar') lempar 🎲{{ $r['dadu'][0] }}+{{ $r['dadu'][1] }}{{ $r['dadu'][0] === $r['dadu'][1] ? ' (dobel!)' : '' }}{{ ($r['sebab'] ?? '') === 'waktu' ? ' (otomatis)' : '' }} @break
                                        @case('terbang') terbang naik pesawat ✈️ @break
                                        @case('kejutan') dapat kejutan: {{ $r['teks'] }} @break
                                        @case('beli') beli {{ $J::PAPAN[$r['kotak']][1] }} 🏷️ @break
                                        @case('bangun') bangun {{ $J::LEVEL[$r['level']] }} di {{ $J::PAPAN[$r['kotak']][1] }} 🏗️ @break
                                        @case('ambil') ambil alih {{ $J::PAPAN[$r['kotak']][1] }} 😈 @break
                                        @case('macet') kejebak macet, giliran hangus 🚧 @break
                                    @endswitch
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- ================= SELESAI ================= --}}
@if ($selesai)
    @php $juara = $pemain->firstWhere('id', $room->isi('pemenang_ids', [])[0] ?? null); @endphp
    <div wire:key="jr-juara-{{ $seq }}" class="relative rounded-3xl p-6 mt-8 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] text-center bg-charcoal-900 text-white -rotate-1 cap-masuk"
         x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + 20); setTimeout(() => window.tembakKonfeti?.(r.left + r.width * .2, r.top + 40), 350); setTimeout(() => window.tembakKonfeti?.(r.left + r.width * .8, r.top + 40), 700); window.suara?.('menang'); }, 1500)">
        @if ($juara)
            <div class="flex justify-center mb-2">@include('livewire.skd.partials.avatar', ['k' => $tokoh($juara), 'ukuran' => 'w-20 h-20 text-4xl'])</div>
            <div class="font-display text-3xl sm:text-4xl font-extrabold">👑 {{ $juara->id === $saya->id ? 'Kamu' : $juara->nama }} jadi Juragan Nusantara!</div>
            <p class="font-semibold mt-1 opacity-80">Total kekayaan 💰{{ $rupiah($J::kekayaan($data, $juara->id)) }}</p>
        @else
            <div class="font-display text-3xl font-extrabold">Game selesai</div>
        @endif
    </div>
@endif
