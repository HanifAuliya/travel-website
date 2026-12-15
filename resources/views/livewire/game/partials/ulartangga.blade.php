{{-- Ular Tangga — papan, bidak, dadu. Animasi bidak & dadu di resources/js/components/ular-tangga.js --}}
@php
    $U = \App\Support\Game\UlarTangga::class;
    $selesai = $room->status === 'selesai';
    $posisi = $room->isi('posisi', []);
    $urutan = $room->isi('urutan', []);
    $ikut = array_key_exists($saya->id, $posisi);
    $idGiliran = $U::giliran($room);
    $giliranku = $idGiliran === $saya->id;
    $batas = $U::batas($room);
    $kej = $room->isi('kejadian');
    $seq = $room->isi('seq', 0);
    $kejBaru = $kej && \Illuminate\Support\Carbon::parse($kej['at'])->gt(now()->subSeconds(6));
    $namaDari = fn ($id) => $id === $saya->id ? 'Kamu' : ($pemain->firstWhere('id', $id)?->nama ?? '?');
    $WARNA = ['#FF6B4A', '#4A7FB5', '#4A7C59', '#E8A33D', '#8E5BB5', '#C2185B', '#2BB5B0', '#1E1E1E'];
    $warnaBidak = fn ($id) => $WARNA[array_search($id, $urutan, true) % 8] ?? '#1E1E1E';
    // Warna kotak: tiap baris punya nada sendiri, kotak selang-seling terang/gelap
    $NADA = [['#E3F0D8', '#C9E2B8'], ['#FFF1CF', '#FBDD95'], ['#FFE3DC', '#FFC2B2'], ['#DCE8F5', '#B9D2EC'], ['#EFE3F7', '#D9C3EC']];
    $daftarUlar = array_keys($U::ULAR);
    $riwayat = $room->isi('riwayat', []);
@endphp

<div class="relative">
    {{-- ================= PEMAIN ================= --}}
    <div class="flex flex-wrap justify-center gap-2 sm:gap-3 mb-5">
        @foreach ($urutan as $id)
            @php $p = $pemain->firstWhere('id', $id); @endphp
            @if ($p)
                <div wire:key="ut-pemain-{{ $id }}" @class([
                    'relative flex items-center gap-2 rounded-2xl border-2 border-charcoal-900 pl-1.5 pr-3 py-1.5 bg-white',
                    'giliran-nyala bg-[#FFF3E0]' => $id === $idGiliran,
                    'shadow-[3px_3px_0_#1E1E1E]' => $id !== $idGiliran,
                    'opacity-40' => $p->keluar,
                ])>
                    <span class="rounded-full p-0.5" style="background: {{ $warnaBidak($id) }}">
                        @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-8 h-8 text-base'])
                    </span>
                    <div class="leading-tight">
                        <div class="text-xs font-extrabold">{{ $id === $saya->id ? $p->nama . ' (kamu)' : $p->nama }}</div>
                        <div class="text-[11px] font-bold text-stone-500">kotak <span class="font-display font-extrabold text-charcoal-900 text-sm">{{ $posisi[$id] ?? 1 }}</span></div>
                    </div>
                </div>
            @endif
        @endforeach
    </div>

    <div class="grid lg:grid-cols-12 gap-6 items-start">
        {{-- ================= PAPAN ================= --}}
        <div class="lg:col-span-8">
            <div class="papan-ut relative mx-auto w-full max-w-[640px] aspect-square rounded-[1.4rem] border-[3px] border-charcoal-900 shadow-[7px_7px_0_#1E1E1E] overflow-hidden bg-cream-50">
                {{-- Kotak-kotak --}}
                <div class="absolute inset-0 grid grid-cols-10 grid-rows-10">
                    @for ($baris = 9; $baris >= 0; $baris--)
                        @for ($k = 0; $k < 10; $k++)
                            @php
                                $n = $baris * 10 + ($baris % 2 === 0 ? $k : 9 - $k) + 1;
                                $nada = $NADA[$baris % 5][($n + $baris) % 2];
                                $khusus = isset($U::TANGGA[$n]) ? 'tangga' : (isset($U::ULAR[$n]) ? 'ular' : null);
                            @endphp
                            <div class="kotak-ut relative border-[0.5px] border-charcoal-900/15" style="background: {{ $n === 100 ? '#F4B942' : $nada }}">
                                <span @class(['absolute top-[6%] left-[8%] font-display font-extrabold leading-none text-[clamp(7px,1.9vw,13px)]', 'text-charcoal-900/55' => $n !== 100])>{{ $n }}</span>
                                @if ($n === 100)
                                    <span class="absolute inset-0 flex flex-col items-center justify-center pt-[18%]"><span class="text-[clamp(14px,4vw,26px)] mahkota-ut">👑</span><span class="font-display font-extrabold text-[clamp(5px,1.3vw,9px)]">FINIS</span></span>
                                @elseif ($n === 1)
                                    <span class="absolute bottom-[8%] inset-x-0 text-center font-display font-extrabold text-[clamp(5px,1.3vw,9px)] text-sage-700">MULAI</span>
                                @endif
                            </div>
                        @endfor
                    @endfor
                </div>

                {{-- Tangga & ular --}}
                <svg viewBox="0 0 100 100" class="absolute inset-0 w-full h-full pointer-events-none" aria-hidden="true">
                    <defs>
                        <filter id="ut-bayang" x="-20%" y="-20%" width="140%" height="140%"><feDropShadow dx=".5" dy=".7" stdDeviation=".25" flood-color="#1E1E1E" flood-opacity=".35"/></filter>
                    </defs>
                    @foreach ($U::TANGGA as $kaki => $puncak)
                        @php
                            [$x1, $y1] = $U::titik($kaki);
                            [$x2, $y2] = $U::titik($puncak);
                            $dx = $x2 - $x1; $dy = $y2 - $y1; $pj = sqrt($dx * $dx + $dy * $dy);
                            [$nx, $ny] = [-$dy / $pj * 1.9, $dx / $pj * 1.9];
                            $anak = (int) floor($pj / 3.4);
                        @endphp
                        <g filter="url(#ut-bayang)">
                            @for ($i = 1; $i < $anak; $i++)
                                @php $t = $i / $anak; @endphp
                                <line x1="{{ $x1 + $dx * $t + $nx }}" y1="{{ $y1 + $dy * $t + $ny }}" x2="{{ $x1 + $dx * $t - $nx }}" y2="{{ $y1 + $dy * $t - $ny }}" stroke="#1E1E1E" stroke-width="1.5" stroke-linecap="round"/>
                                <line x1="{{ $x1 + $dx * $t + $nx }}" y1="{{ $y1 + $dy * $t + $ny }}" x2="{{ $x1 + $dx * $t - $nx }}" y2="{{ $y1 + $dy * $t - $ny }}" stroke="#E8B86D" stroke-width=".8" stroke-linecap="round"/>
                            @endfor
                            @foreach ([1, -1] as $sisi)
                                <line x1="{{ $x1 + $nx * $sisi }}" y1="{{ $y1 + $ny * $sisi }}" x2="{{ $x2 + $nx * $sisi }}" y2="{{ $y2 + $ny * $sisi }}" stroke="#1E1E1E" stroke-width="2" stroke-linecap="round"/>
                                <line x1="{{ $x1 + $nx * $sisi }}" y1="{{ $y1 + $ny * $sisi }}" x2="{{ $x2 + $nx * $sisi }}" y2="{{ $y2 + $ny * $sisi }}" stroke="#B7791F" stroke-width="1.15" stroke-linecap="round"/>
                            @endforeach
                        </g>
                        <path id="ut-jalur-{{ $kaki }}" d="M{{ $x1 }} {{ $y1 }} L{{ $x2 }} {{ $y2 }}" fill="none" stroke="none"/>
                    @endforeach

                    @foreach ($U::ULAR as $kepala => $ekor)
                        @php
                            [$warnaBadan, $warnaBelang] = $U::WARNA_ULAR[$loop->index % count($U::WARNA_ULAR)];
                            $jalur = $U::jalurUlar($kepala, $ekor);
                            [$hx, $hy] = $U::titik($kepala);
                            [$ex, $ey] = $U::titik($ekor);
                            $sudut = rad2deg(atan2($hy - $ey, $hx - $ex));
                        @endphp
                        <g filter="url(#ut-bayang)" class="ular-ut" style="--d: {{ $loop->index * 0.37 }}s">
                            <path id="ut-jalur-{{ $kepala }}" d="{{ $jalur }}" fill="none" stroke="#1E1E1E" stroke-width="4.2" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="{{ $jalur }}" fill="none" stroke="{{ $warnaBadan }}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="{{ $jalur }}" fill="none" stroke="{{ $warnaBelang }}" stroke-width="3" stroke-dasharray="1.1 2.3" stroke-linejoin="round"/>
                            <path d="{{ $jalur }}" fill="none" stroke="#FFFFFF" stroke-opacity=".3" stroke-width=".6" stroke-linecap="round" transform="translate(-.5 -.5)"/>
                            <g transform="translate({{ $hx }} {{ $hy }}) rotate({{ round($sudut, 1) }})">
                                <path class="lidah-ut" d="M2.6 0 L4.6 0 L5.5 -.7 M4.6 0 L5.5 .7" fill="none" stroke="#D9483B" stroke-width=".55" stroke-linecap="round"/>
                                <ellipse cx=".4" cy="0" rx="3" ry="2.4" fill="{{ $warnaBadan }}" stroke="#1E1E1E" stroke-width=".7"/>
                                @foreach ([-1, 1] as $s)
                                    <circle cx="1.3" cy="{{ $s * 1.05 }}" r=".72" fill="#FFFEFA" stroke="#1E1E1E" stroke-width=".3"/>
                                    <circle cx="1.55" cy="{{ $s * 1.05 }}" r=".36" fill="#1E1E1E" class="mata-ut"/>
                                @endforeach
                            </g>
                        </g>
                    @endforeach
                </svg>

                {{-- Bidak (dikelola JS, jangan di-morph Livewire) --}}
                <div wire:ignore wire:key="ut-bidak-{{ $room->fase_at?->getTimestamp() }}-{{ count($urutan) }}" class="absolute inset-0 pointer-events-none"
                     x-data="ularTangga({ posisi: @js((object) $posisi), seq: {{ $seq }} })" @ut-kejadian.window="terima($event.detail)">
                    @foreach ($urutan as $id)
                        @php $p = $pemain->firstWhere('id', $id); @endphp
                        @if ($p)
                            <div class="bidak-ut" data-bidak="{{ $id }}" data-nama="{{ $id === $saya->id ? 'Kamu' : $p->nama }}" style="--warna: {{ $warnaBidak($id) }}">
                                <div class="bidak-isi @if ($id === $saya->id) bidak-saya @endif">
                                    @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-full h-full text-[clamp(10px,2.6vw,18px)]'])
                                </div>
                            </div>
                        @endif
                    @endforeach

                    {{-- Banner hasil (naik tangga / dipatok ular / dapat 6) --}}
                    <template x-for="i in [pesanKe]" :key="i">
                        <div x-show="pesan" class="absolute inset-0 flex items-center justify-center z-50">
                            <div class="banner-kejadian mx-4 text-center px-4 sm:px-6 py-2.5 sm:py-3 rounded-2xl border-2 border-charcoal-900 shadow-[5px_5px_0_#1E1E1E] font-display text-lg sm:text-2xl font-extrabold"
                                 :class="pesan?.kelas" x-text="pesan?.teks"></div>
                        </div>
                    </template>
                </div>
            </div>
            {{-- Kejadian baru → semua HP memutar animasinya --}}
            @if ($kej)
                <span wire:key="ut-kej-{{ $seq }}" x-data x-init="$nextTick(() => window.dispatchEvent(new CustomEvent('ut-kejadian', { detail: @js(['seq' => $seq, 'kejadian' => $kej, 'posisi' => (object) $posisi]) })))"></span>
            @endif
        </div>

        {{-- ================= DADU & GILIRAN ================= --}}
        <div class="lg:col-span-4 space-y-5">
            <div class="relative bg-[#2F5A3B] rounded-3xl p-5 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] text-center text-white overflow-hidden"
                 x-data="{ sibuk: false }" @ut-sibuk.window="sibuk = $event.detail">
                <div class="absolute inset-2 rounded-[1.1rem] border-2 border-dashed border-white/25 pointer-events-none"></div>

                <div wire:ignore class="flex justify-center py-3">
                    <div x-data="daduUT({ nilai: {{ $kej['dadu'] ?? 6 }} })" @ut-dadu.window="lempar($event.detail)" class="dadu-ut" :class="guling && 'guling'">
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
                </div>

                @if (! $selesai)
                    @if ($giliranku)
                        <button type="button" wire:click="aksi('lempar')" wire:loading.attr="disabled" wire:target="aksi" :disabled="sibuk"
                                class="tombol-denyut mt-1 px-6 sm:px-8 py-3.5 whitespace-nowrap rounded-2xl bg-mustard-400 text-charcoal-900 font-display font-extrabold text-xl border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] disabled:opacity-60 disabled:animate-none"
                                @click="window.suara?.('klik')">
                            <span x-show="! sibuk">🎲 Lempar dadu!</span><span x-show="sibuk" x-cloak>bidak lagi jalan…</span>
                        </button>
                        <p class="font-hand text-xl mt-2 text-mustard-300">giliranmu{{ ($kej['lagi'] ?? false) && ($kej['pemain'] ?? null) === $saya->id ? ', dapat 6 tadi!' : '' }}</p>
                    @elseif ($idGiliran)
                        <p class="font-display font-extrabold text-lg">⏳ Giliran {{ $namaDari($idGiliran) }}</p>
                        <p class="text-sm font-semibold text-white/70">lagi siap-siap lempar dadu…</p>
                    @endif
                    @if (! $ikut)
                        <p class="text-xs font-bold text-mustard-300 mt-2">👀 Kamu nonton dulu, ikut di game berikutnya.</p>
                    @endif
                    @if ($batas)
                        <div wire:key="ut-timer-{{ $idGiliran }}-{{ $room->isi('giliran_at') }}" class="mx-auto mt-4 max-w-[14rem] h-2 rounded-full bg-black/30 overflow-hidden"
                             x-data="{ sisa: {{ max(0, (int) now()->diffInMilliseconds($batas)) }}, total: {{ $U::WAKTU_GILIRAN * 1000 }}, t: null,
                                       init() { const akhir = Date.now() + this.sisa; this.t = setInterval(() => { this.sisa = Math.max(0, akhir - Date.now()); if (! this.sisa) { clearInterval(this.t); $wire.segarkan(); } }, 200); },
                                       destroy() { clearInterval(this.t); } }">
                            <div class="h-full rounded-full transition-[width] duration-200 ease-linear" :class="sisa < 6000 ? 'bg-sunset-500' : 'bg-mustard-400'" :style="`width: ${sisa / total * 100}%`"></div>
                        </div>
                        <p class="text-[11px] font-bold text-white/60 mt-1">kelamaan → dadunya dilempar otomatis</p>
                    @endif
                @endif
            </div>

            @if ($host && ! $selesai && $idGiliran && ! $giliranku)
                <div class="text-center">
                    <button type="button" wire:click="lanjut" class="px-4 py-2 rounded-xl bg-white text-xs font-extrabold border-2 border-charcoal-900">🎲 Lemparkan dadu buat {{ $namaDari($idGiliran) }}</button>
                </div>
            @endif

            {{-- Riwayat lemparan --}}
            @if ($riwayat)
                <div class="relative bg-cream-50 rounded-3xl p-4 sticker-box !transform-none">
                    <h3 class="font-display font-extrabold mb-2">📜 Lemparan terakhir</h3>
                    <ul class="space-y-1.5">
                        @foreach ($riwayat as $r)
                            <li wire:key="ut-riw-{{ $seq }}-{{ $loop->index }}" class="flex items-center gap-2 text-sm font-semibold bg-white rounded-xl border-2 border-charcoal-900/80 px-2.5 py-1.5 {{ $loop->first ? 'geser-masuk' : '' }}">
                                <span class="w-6 h-6 shrink-0 rounded-md bg-charcoal-900 text-white text-xs font-extrabold flex items-center justify-center">{{ $r['dadu'] }}</span>
                                <span class="flex-1 min-w-0 truncate"><b>{{ $namaDari($r['pemain']) }}</b>
                                    @switch($r['jenis'])
                                        @case('tangga') naik tangga 🪜 {{ $r['mendarat'] }}→{{ $r['ke'] }} @break
                                        @case('ular') dipatok ular 🐍 {{ $r['mendarat'] }}→{{ $r['ke'] }} @break
                                        @case('mantul') mantul ↩️ ke {{ $r['ke'] }} @break
                                        @case('menang') sampai 100 👑 @break
                                        @default jalan ke {{ $r['ke'] }}
                                    @endswitch
                                    @if (($r['sebab'] ?? '') === 'waktu') <span class="text-stone-400 text-xs">(otomatis)</span> @endif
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
    @php
        $juara = $pemain->firstWhere('id', $room->isi('pemenang_ids', [])[0] ?? null);
        $tunda = $kejBaru && ($kej['jenis'] ?? null) === 'menang' ? 2400 + count($kej['langkah']) * 250 : 250;
    @endphp
    <div wire:key="ut-juara-{{ $seq }}" class="relative rounded-3xl p-6 mt-8 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] text-center bg-charcoal-900 text-white -rotate-1 cap-masuk"
         x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + 20); setTimeout(() => window.tembakKonfeti?.(r.left + r.width * .2, r.top + 40), 350); setTimeout(() => window.tembakKonfeti?.(r.left + r.width * .8, r.top + 40), 700); }, {{ $tunda }})"
         style="animation-delay: {{ $tunda }}ms">
        @if ($juara)
            <div class="flex justify-center mb-2">@include('livewire.skd.partials.avatar', ['k' => $tokoh($juara), 'ukuran' => 'w-20 h-20 text-4xl'])</div>
            <div class="font-display text-3xl sm:text-4xl font-extrabold">👑 {{ $juara->id === $saya->id ? 'Kamu' : $juara->nama }} sampai 100 duluan!</div>
            <p class="font-semibold mt-1 opacity-80">Menang Ular Tangga 🎉</p>
        @else
            <div class="font-display text-3xl font-extrabold">Game selesai</div>
        @endif
    </div>
@endif
