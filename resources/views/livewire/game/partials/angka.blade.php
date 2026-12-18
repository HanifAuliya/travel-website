{{-- Angka 0,8 --}}
@php
    $A = \App\Support\Game\Angka::class;
    $nyawa = $room->isi('nyawa', []);
    $hasil = $room->isi('hasil');
    // Pas animasi buka, bar nyawa masih nunjukin keadaan sebelum ronde ini (biar hasilnya nggak kebocoran duluan)
    if ($room->fase === 'buka' && $room->status === 'main' && $hasil) {
        foreach ($hasil['kurang'] as $id => $k) {
            $nyawa[$id] = min(0, ($nyawa[$id] ?? 0) + $k);
        }
    }
    // Pas animasi buka, aturan yang baru muncul jangan dibocorin duluan di daftar atas
    $aturan = array_values(array_diff($room->isi('aturan', []), $room->fase === 'buka' ? ($room->isi('hasil')['aturanBaru'] ?? []) : []));
    $selesai = $room->status === 'selesai';
    $orang = fn ($id) => $pemain->firstWhere('id', $id);
    $peserta = $A::peserta($room);
    $ikut = $peserta->contains('id', $saya->id);
    $pilihanku = $room->isi('pilihan', [])[$saya->id] ?? null;
    $sudahPilih = count(array_intersect_key($room->isi('pilihan', []), array_flip($peserta->pluck('id')->all())));
    $semua = collect(array_keys($nyawa))->map($orang)->filter();
@endphp

<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_21rem] xl:grid-cols-[minmax(0,1fr)_23rem] lg:gap-6 lg:items-start">
<div class="min-w-0">

{{-- Cara main: muncul sendiri sekali tiap game baru (disimpan di HP), bisa dibuka lagi lewat tombol ❓ --}}
<div wire:ignore wire:key="ak-cara-{{ $room->id }}" x-data="{ buka: false }"
     x-init="if (! localStorage.getItem('angka-cara-{{ $room->id }}') && {{ $selesai ? 'false' : 'true' }}) { buka = true }"
     @keydown.escape.window="buka = false">
    <div class="flex justify-end mb-2">
        <button type="button" @click="buka = true" class="px-3 py-1.5 rounded-xl bg-white text-sm font-extrabold border-2 border-charcoal-900 shadow-[2px_2px_0_#1E1E1E]">❓ Cara main</button>
    </div>
    <template x-teleport="body">
        <div x-show="buka" x-cloak x-transition.opacity class="fixed inset-0 z-[80] bg-black/70 backdrop-blur-sm grid place-items-center p-4" @click.self="buka = false; localStorage.setItem('angka-cara-{{ $room->id }}', 1)">
            <div x-show="buka" x-transition.scale.90 class="arena-angka relative w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-3xl border-2 border-[#F5C542]/60 text-white p-6 shadow-[0_0_60px_rgba(245,197,66,.25)]">
                <div class="text-center">
                    <div class="text-5xl mb-1">🎯</div>
                    <h2 class="font-display text-3xl font-extrabold teks-emas">Cara main Angka 0,8</h2>
                    <p class="text-sm text-white/60 font-semibold mt-1">Adu baca pikiran. Yang bisa nebak cara mikir temen, dia yang bertahan.</p>
                </div>
                <ol class="mt-5 space-y-3 text-sm font-semibold">
                    <li class="flex gap-3"><span class="shrink-0 w-7 h-7 rounded-full bg-[#F5C542] text-charcoal-900 grid place-items-center font-extrabold">1</span><span>Tiap ronde semua <b class="text-[#F5C542]">diam-diam pilih angka 0–100</b> dalam {{ $A::WAKTU_PILIH }} detik, lalu pencet <b>Kunci</b>. Masih boleh ganti sebelum semua ngunci.</span></li>
                    <li class="flex gap-3"><span class="shrink-0 w-7 h-7 rounded-full bg-[#F5C542] text-charcoal-900 grid place-items-center font-extrabold">2</span><span>Semua angka dibuka barengan. <b class="text-[#F5C542]">Target = rata-rata semua angka × 0,8.</b></span></li>
                    <li class="flex gap-3"><span class="shrink-0 w-7 h-7 rounded-full bg-[#F5C542] text-charcoal-900 grid place-items-center font-extrabold">3</span><span>Yang angkanya <b>paling dekat target</b> selamat 👑. Sisanya <b class="text-red-400">−1 nyawa</b>. Nggak milih sampai waktu habis = kalah.</span></li>
                    <li class="flex gap-3"><span class="shrink-0 w-7 h-7 rounded-full bg-[#F5C542] text-charcoal-900 grid place-items-center font-extrabold">4</span><span>Nyawa sampai <b class="text-red-400">−10 → tersingkir</b>. Yang terakhir bertahan menang.</span></li>
                </ol>
                <div class="mt-5 rounded-2xl border border-red-400/40 bg-red-500/10 p-4">
                    <div class="text-xs font-extrabold tracking-[0.25em] text-red-300 mb-2">⚠️ ATURAN TAMBAHAN (muncul tiap ada yang tersingkir)</div>
                    <ul class="space-y-1.5 text-sm font-semibold">
                        @foreach ($A::ATURAN as $k => $teks)
                            <li><span class="text-red-300 font-extrabold">{{ $k }}.</span> {{ $teks }}</li>
                        @endforeach
                    </ul>
                </div>
                <div class="mt-4 rounded-2xl bg-white/5 border border-white/15 p-4 text-sm font-semibold">
                    <div class="font-extrabold text-[#F5C542] mb-1">💡 Contoh</div>
                    Ada yang pilih 20, 40, 60 → rata-rata 40 × 0,8 = <b>target 32</b>. Yang pilih 40 paling dekat (selisih 8), dia selamat. Yang pilih 20 & 60 kena −1.
                    <div class="text-white/60 mt-1">Kalau semua mikir "yang lain pasti milih kecil", angkanya makin turun… tebak level pikiran temenmu!</div>
                </div>
                <button type="button" @click="buka = false; localStorage.setItem('angka-cara-{{ $room->id }}', 1)" class="tombol-kunci-angka mt-6 w-full py-3 rounded-2xl font-display font-extrabold text-lg text-charcoal-900">Ngerti, gas! 🎯</button>
            </div>
        </div>
    </template>
</div>

<div class="arena-angka relative rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden text-white p-4 sm:p-6">
    <div class="absolute inset-0 pointer-events-none grid-angka"></div>

    {{-- Nyawa semua pemain --}}
    <div class="relative grid grid-cols-2 sm:grid-cols-3 gap-2 mb-5">
        @foreach ($semua as $p)
            @php $nv = $nyawa[$p->id]; $tumbang = $nv <= $A::BATAS; @endphp
            <div wire:key="ak-ny-{{ $p->id }}" @class(['rounded-xl px-2.5 py-2 border flex items-center gap-2', 'border-white/15 bg-white/5' => ! $tumbang, 'border-red-500/40 bg-red-950/40 grayscale opacity-60' => $tumbang, 'ring-2 ring-[#F5C542]' => $p->id === $saya->id])>
                @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-8 h-8 text-sm'])
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-1 text-xs font-extrabold">
                        <span class="truncate">{{ $p->nama }}</span>
                        <span @class(['tabular-nums', 'text-red-400' => $nv <= -7, 'text-[#F5C542]' => $nv > -7])>{{ $tumbang ? '✖' : $nv }}</span>
                    </div>
                    <div class="mt-1 grid grid-cols-10 gap-[2px]">
                        @for ($i = 0; $i < 10; $i++)
                            <span @class(['h-1.5 rounded-sm', 'bg-[#F5C542]' => $i < 10 + $nv && $nv > -7, 'bg-red-500' => $i < 10 + $nv && $nv <= -7, 'bg-white/10' => $i >= 10 + $nv])></span>
                        @endfor
                    </div>
                    @if (! $selesai && $room->fase === 'pilih' && ! $tumbang)
                        <div class="text-[10px] font-bold mt-0.5 {{ isset($room->isi('pilihan', [])[$p->id]) ? 'text-emerald-300' : 'text-white/40' }}">{{ isset($room->isi('pilihan', [])[$p->id]) ? '🔒 udah milih' : 'mikir…' }}</div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- Aturan yang berlaku --}}
    @if ($aturan && ! $selesai)
        <div class="relative mb-5 space-y-1">
            @foreach ($aturan as $k)
                <div class="text-xs font-bold rounded-lg bg-red-500/15 border border-red-400/30 px-3 py-1.5"><span class="text-red-300">ATURAN {{ $k }}</span> · {{ $A::ATURAN[$k] }}</div>
            @endforeach
        </div>
    @endif

    @if ($selesai)
        {{-- ================= SELESAI ================= --}}
        @php $juara = collect($room->isi('pemenang_ids', []))->map($orang)->filter(); @endphp
        <div class="relative text-center py-6" x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + 80) }, 300)">
            <div class="text-xs font-extrabold tracking-[0.3em] text-white/50">GAME SELESAI</div>
            @if ($juara->isNotEmpty())
                <div class="flex justify-center gap-3 my-4">
                    @foreach ($juara as $j)
                        <div class="mahkota-angka">@include('livewire.skd.partials.avatar', ['k' => $tokoh($j), 'ukuran' => 'w-24 h-24 text-5xl'])</div>
                    @endforeach
                </div>
                <h2 class="font-display text-4xl font-extrabold teks-emas">{{ $juara->pluck('nama')->join(' & ') }} bertahan!</h2>
            @else
                <h2 class="font-display text-4xl font-extrabold teks-emas my-6">Semua tumbang 💀</h2>
            @endif
            <p class="text-white/60 font-semibold mt-2">{{ count($room->isi('riwayat', [])) }} ronde · target terakhir {{ str_replace('.', ',', (string) (collect($room->isi('riwayat', []))->last()['target'] ?? 0)) }}</p>
        </div>

    @elseif ($room->fase === 'pilih')
        {{-- ================= PILIH ANGKA ================= --}}
        <div class="relative text-center">
            <div class="text-xs font-extrabold tracking-[0.3em] text-white/50">RONDE {{ $room->ronde }}</div>
            <h2 class="font-display text-2xl sm:text-3xl font-extrabold mb-1">Pilih angka <span class="teks-emas">0–100</span></h2>
            <p class="text-sm text-white/60 font-semibold">Target = rata-rata semua angka × 0,8 · {{ $sudahPilih }}/{{ $peserta->count() }} udah milih</p>
        </div>

        @if ($ikut)
            <div wire:ignore wire:key="ak-pilih-{{ $room->ronde }}" class="relative mt-5"
                 x-data="angkaPilih({ sisa: {{ max(0, (int) now()->diffInSeconds($A::batas($room), false)) }}, total: {{ $A::waktuPilih($room) }}, awal: @js($pilihanku) })">
                <div class="relative mx-auto w-56 h-56 sm:w-64 sm:h-64">
                    <svg viewBox="0 0 120 120" class="absolute inset-0 -rotate-90">
                        <circle cx="60" cy="60" r="54" fill="none" stroke="rgba(255,255,255,.08)" stroke-width="5"/>
                        <circle cx="60" cy="60" r="54" fill="none" :stroke="sisa <= 10 ? '#EF4444' : '#F5C542'" stroke-width="5" stroke-linecap="round"
                                :stroke-dasharray="2 * Math.PI * 54" :stroke-dashoffset="lingkar" class="transition-[stroke-dashoffset] duration-1000 ease-linear"/>
                    </svg>
                    <div class="absolute inset-0 grid place-items-center">
                        <div class="text-center">
                            <div class="font-display font-extrabold text-7xl sm:text-8xl tabular-nums angka-besar" :class="terkunci && 'terkunci'" x-text="angka"></div>
                            <div class="text-xs font-extrabold tabular-nums" :class="sisa <= 10 ? 'text-red-400 animate-pulse' : 'text-white/50'" x-text="'⏱ ' + sisa + ' detik'"></div>
                        </div>
                    </div>
                </div>
                <input type="range" min="0" max="100" x-model.number="angka" @input="terkunci = false" class="slider-angka mt-4 w-full max-w-md mx-auto block" aria-label="Pilih angka">
                <div class="mt-3 flex justify-center gap-2">
                    @foreach ([-10, -1, 1, 10] as $d)
                        <button type="button" @click="geser({{ $d }})" class="w-14 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 font-display font-extrabold">{{ $d > 0 ? '+' . $d : $d }}</button>
                    @endforeach
                </div>
                <div class="mt-4 text-center">
                    <button type="button" @click="kunci()" :disabled="kirim || sisa === 0" class="tombol-kunci-angka px-10 py-3.5 rounded-2xl font-display font-extrabold text-xl text-charcoal-900 disabled:opacity-50"
                            x-text="terkunci ? '🔒 Terkunci · ganti?' : '🔒 Kunci angka'"></button>
                    <p class="text-xs text-white/50 font-semibold mt-2">Masih boleh ganti sebelum semua ngunci / waktu habis</p>
                </div>
            </div>
        @else
            <p class="relative text-center font-hand text-2xl text-white/60 py-10">💀 Kamu udah tersingkir, tonton aja yang lain adu pikiran…</p>
        @endif

    @elseif ($hasil)
        {{-- ================= BUKA HASIL (animasi) ================= --}}
        @php
            $daftar = collect($hasil['pilihan']);
            $lewat = max(0, (int) round($room->fase_at->diffInMilliseconds(now())));
        @endphp
        <div wire:ignore wire:key="ak-buka-{{ $room->ronde }}" class="relative"
             x-data="angkaBuka({ lewat: {{ $lewat }}, n: {{ $daftar->count() }}, rata: {{ $hasil['rata'] }}, target: {{ $hasil['target'] }}, adaKeluar: {{ $hasil['keluar'] ? 'true' : 'false' }}, adaAturan: {{ $hasil['aturanBaru'] ? 'true' : 'false' }} })">
            <div class="text-center text-xs font-extrabold tracking-[0.3em] text-white/50">RONDE {{ $room->ronde }} · ANGKA DIBUKA</div>

            <div class="mt-4 grid gap-3" style="grid-template-columns: repeat({{ min(5, max(2, $daftar->count())) }}, minmax(0, 1fr))">
                @foreach ($daftar as $id => $a)
                    @php
                        $p = $orang($id);
                        $sah = in_array($id, $hasil['sah'], true);
                        $menang = in_array($id, $hasil['menang'], true);
                        $keluar = in_array($id, $hasil['keluar'], true);
                    @endphp
                    <div class="kartu-angka" :class="{ 'terbuka': sudah({{ $loop->index }}), 'menang': fVonis && {{ $menang ? 'true' : 'false' }}, 'kalah': fVonis && {{ $menang ? 'false' : 'true' }}, 'retak': fKeluar && {{ $keluar ? 'true' : 'false' }} }" @if ($menang) data-menang @endif>
                        <div class="kartu-angka-dalam">
                            <div class="kartu-angka-muka belakang"><span class="text-3xl">?</span></div>
                            <div class="kartu-angka-muka depan">
                                <span @class(['font-display font-extrabold text-4xl sm:text-5xl tabular-nums', 'line-through decoration-red-500 decoration-4 text-white/40' => ! $sah])>{{ $a ?? '—' }}</span>
                                @if (! $sah)
                                    <span class="text-[10px] font-extrabold text-red-400">{{ $a === null ? 'NGGAK MILIH' : 'KEMBAR · NGGAK SAH' }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="mt-1.5 flex items-center justify-center gap-1.5 text-xs font-extrabold">
                            @if ($p)@include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-6 h-6 text-xs'])@endif
                            <span class="truncate">{{ $p?->nama }}</span>
                        </div>
                        @if ($menang)
                            <div x-show="fVonis" x-cloak class="mahkota-pop text-2xl text-center">👑</div>
                        @else
                            <div x-show="fVonis" x-cloak class="minus-naik text-center font-display font-extrabold text-xl text-red-400">−{{ $hasil['kurang'][$id] ?? 1 }}</div>
                        @endif
                        @if ($keluar)
                            <div x-show="fKeluar" x-cloak class="cap-tersingkir">TERSINGKIR</div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Hitungan --}}
            <div class="mt-6 flex flex-wrap items-end justify-center gap-x-4 gap-y-2 text-center">
                <div x-show="fRata" x-cloak x-transition.opacity.duration.500ms>
                    <div class="text-[11px] font-extrabold tracking-widest text-white/50">RATA-RATA</div>
                    <div class="font-display font-extrabold text-3xl tabular-nums" x-text="rataTampil"></div>
                </div>
                <div x-show="fTarget" x-cloak x-transition.opacity.duration.500ms class="font-display font-extrabold text-2xl text-white/60 pb-1">× 0,8 =</div>
                <div x-show="fTarget" x-cloak x-transition.scale.origin.bottom.duration.500ms>
                    <div class="text-[11px] font-extrabold tracking-widest text-[#F5C542]">TARGET</div>
                    <div class="font-display font-extrabold text-6xl tabular-nums teks-emas target-angka" x-text="targetTampil"></div>
                </div>
            </div>

            <div x-show="fVonis" x-cloak x-transition.duration.500ms class="mt-4 text-center">
                @if ($hasil['sebab'] === 'nol-seratus')
                    <div class="spanduk-angka">💯 Ada yang milih 0 → yang milih 100 menang!</div>
                @elseif ($hasil['tepat'])
                    <div class="spanduk-angka">🎯 TEPAT SASARAN! Yang kalah kena −2</div>
                @elseif (! $hasil['menang'])
                    <div class="spanduk-angka">😶 Nggak ada angka sah, semua kena hukuman</div>
                @endif
            </div>

            @foreach ($hasil['aturanBaru'] as $k)
                <div x-show="fAturan" x-cloak class="aturan-baru mt-4 rounded-2xl border-2 border-red-500 bg-red-600/20 px-4 py-3 text-center">
                    <div class="text-xs font-extrabold tracking-[0.3em] text-red-300">⚠️ ATURAN BARU {{ $k }}</div>
                    <div class="font-display font-extrabold text-lg">{{ $A::ATURAN[$k] }}</div>
                </div>
            @endforeach
        </div>

        @if ($host)
            <div class="relative text-center mt-5">
                <button type="button" wire:click="lanjut" class="px-5 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/25 text-sm font-extrabold">Ronde berikutnya ➜</button>
            </div>
        @endif
    @endif

    @if ($host && ! $selesai && $room->fase === 'pilih')
        <div class="relative text-center mt-4">
            <button type="button" wire:click="lanjut" wire:confirm="Buka angka sekarang? Yang belum milih kena hukuman." class="px-4 py-1.5 rounded-xl bg-white/10 border border-white/25 text-xs font-extrabold">⏩ Buka sekarang</button>
        </div>
    @endif
</div>

</div>
{{-- Chat di samping (layar lebar; di HP pakai chat melayang) --}}
<aside class="hidden lg:block lg:sticky lg:top-28 lg:h-[calc(100vh-11rem)]">
    <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
</aside>
</div>
