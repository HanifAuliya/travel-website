{{-- Siapa Paling --}}
@php
    $P = \App\Support\Game\Paling::class;
    $selesai = $room->status === 'selesai';
    $orang = fn ($id) => $pemain->firstWhere('id', $id);
    $peserta = $P::peserta($room);
    $ikut = $peserta->contains('id', $saya->id);
    $soal = $P::soal($room);
    $jumlahSoal = $P::jumlahRonde($room);
    $hasil = $room->isi('hasil');
    $poin = $room->isi('poin', []);
    $pilihan = $room->isi('pilihan', []);
    $sudah = $peserta->filter(fn ($p) => isset($pilihan[$p->id]))->count();
    $kol = in_array($peserta->count(), [3, 5, 6], true) ? 3 : 4;
    $ukuran = "--kol: $kol; --brs: " . max(1, (int) ceil($peserta->count() / $kol));
    $miring = [-2, 1.5, -1, 2, 1, -1.5, 2, -2];
    $kunciCara = 'paling-cara';
@endphp

<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_21rem] xl:grid-cols-[minmax(0,1fr)_23rem] lg:gap-6 lg:items-start">
<div class="min-w-0 relative">

<div wire:ignore wire:key="pl-cara-{{ $room->id }}" x-data="{ buka: false, tutup() { this.buka = false; localStorage.setItem('{{ $kunciCara }}', 1) } }"
     x-init="buka = ! localStorage.getItem('{{ $kunciCara }}') && {{ $selesai ? 'false' : 'true' }}" @keydown.escape.window="buka && tutup()">
    <button type="button" @click="buka = true" class="absolute z-10 top-3 right-3 sm:top-5 sm:right-6 px-3 py-1.5 rounded-xl bg-cream-50 text-charcoal-900 text-sm font-extrabold border-2 border-charcoal-900" aria-label="Cara main">❓<span class="hidden sm:inline"> Cara main</span></button>
    <template x-teleport="body">
        <div x-show="buka" x-cloak x-transition.opacity class="fixed inset-0 z-[80] bg-black/60 grid place-items-center p-4" @click.self="tutup()">
            <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-3xl bg-cream-50 text-charcoal-900 border-2 border-charcoal-900 p-6">
                <h2 class="font-display text-2xl font-extrabold text-center">Cara main Siapa Paling</h2>
                <ul class="mt-5 space-y-3 font-semibold">
                    @foreach ([['👀', 'Muncul pertanyaan soal kalian. Ketuk foto orang yang paling cocok, boleh diri sendiri.'], ['🗳️', 'Pilihan dibuka barengan. Sama dengan suara terbanyak? Kamu dapat +1.'], ['🤝', 'Semua kompak milih orang yang sama? Semua dapat +2.'], ['🏷️', 'Yang kepilih dapat gelar. Di akhir semua gelar dipajang, dan poin terbanyak menang.']] as [$ikon, $teks])
                        <li class="flex gap-3"><span class="text-2xl leading-none">{{ $ikon }}</span><span>{{ $teks }}</span></li>
                    @endforeach
                </ul>
                <p class="mt-4 font-semibold text-stone-600">Jadi jangan cuma pilih yang menurutmu cocok. Tebak juga pilihan teman-temanmu.</p>
                <button type="button" @click="tutup()" class="mt-5 w-full py-3 rounded-2xl font-display font-extrabold text-lg bg-[#1F5E50] text-white border-2 border-charcoal-900 shadow-[0_5px_0_#1E1E1E] active:translate-y-1 active:shadow-[0_1px_0_#1E1E1E]">Siap!</button>
            </div>
        </div>
    </template>
</div>

<div class="papan-paling rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] text-white p-3 sm:p-6">
    @if ($selesai)
        @php
            $juara = collect($room->isi('pemenang_ids', []))->map($orang)->filter();
            $gelar = collect($room->isi('riwayat', []))->flatMap(fn ($r) => collect($r['terpilih'])->map(fn ($id) => [$id, $r['t']]))->groupBy(0);
            $urut = $peserta->sortByDesc(fn ($p) => $poin[$p->id] ?? 0)->values();
        @endphp
        <div class="text-center pt-8" x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + 80) }, 300)">
            @if ($juara->isNotEmpty())
                <div class="flex justify-center gap-3 sm:gap-5 mt-2">@foreach ($juara as $o)<div class="polaroid-paling w-24 sm:w-36" style="--m: {{ $miring[$loop->index % 8] }}deg">@include('livewire.game.partials.paling-foto')</div>@endforeach</div>
                <h2 class="mt-5 font-display text-3xl sm:text-4xl font-extrabold">{{ $juara->pluck('nama')->join(', ', ' & ') }} menang!</h2>
                <p class="mt-1 font-semibold">{{ $poin[$juara->first()->id] ?? 0 }} poin, paling hafal isi kepala teman-temannya</p>
            @else
                <h2 class="py-6 font-display text-3xl font-extrabold">Nggak ada yang dapat poin 😭</h2>
            @endif
        </div>
        <h3 class="mt-7 font-hand text-3xl font-bold">Gelar kalian hari ini</h3>
        <div class="mt-2 grid sm:grid-cols-2 gap-3">
            @foreach ($urut as $o)
                <div wire:key="pl-gelar-{{ $o->id }}" class="rounded-2xl bg-cream-50 text-charcoal-900 p-3">
                    <div class="flex items-center gap-2.5">@include('livewire.skd.partials.avatar', ['k' => $tokoh($o), 'ukuran' => 'w-10 h-10 text-xl'])<span class="flex-1 min-w-0 truncate font-display text-lg font-extrabold">{{ $o->nama }}</span><span class="font-extrabold tabular-nums">{{ $poin[$o->id] ?? 0 }} poin</span></div>
                    @if ($gelar->has($o->id))
                        <ul class="mt-2 space-y-1 text-sm font-semibold">@foreach ($gelar[$o->id] as [, $t])<li class="flex gap-1.5"><span>🏷️</span><span class="min-w-0 break-words">Paling {{ $t }}</span></li>@endforeach</ul>
                    @else
                        <p class="mt-2 text-sm font-semibold text-stone-500">Nggak dapat gelar, aman dari tuduhan</p>
                    @endif
                </div>
            @endforeach
        </div>

    @elseif ($room->fase === 'pilih' && $soal)
        <div wire:ignore wire:key="pl-pilih-{{ $room->ronde }}" x-data="palingPilih({ sisa: {{ max(0, (int) now()->diffInSeconds($P::batas($room), false)) }}, total: {{ $P::waktuPilih($room) }}, awal: @js($pilihan[$saya->id] ?? null) })">
            <div class="flex items-center justify-between min-h-8 pr-14 sm:pr-36 font-extrabold tabular-nums whitespace-nowrap"><span>{{ $room->ronde }} / {{ $jumlahSoal }}@if ($soal['titipan']) <span class="ml-1.5 rounded-lg bg-[#F6A6B8] text-charcoal-900 px-2 py-0.5 text-xs">Titipan 🤫</span>@endif</span><span :class="sisa <= 5 && 'text-[#FFB4A6]'" x-text="sisa + ' detik'"></span></div>
            <div class="mt-1.5 h-2 rounded-full bg-black/25 overflow-hidden"><div class="h-full rounded-full transition-[width] duration-1000 ease-linear" :class="sisa <= 5 ? 'bg-[#FF8A73]' : 'bg-cream-50'" :style="`width:${lebar}%`"></div></div>
            <h2 class="mt-4 text-center font-hand font-bold text-3xl sm:text-4xl xl:text-5xl leading-[1.05] text-balance break-words">Siapa yang paling {{ $soal['t'] }}?</h2>
            @if ($ikut)
                <div class="kisi-paling mt-4 sm:mt-6" style="{{ $ukuran }}">
                    @foreach ($peserta as $o)
                        <button type="button" @click="ambil({{ $o->id }})" :disabled="sisa === 0" :aria-pressed="pilih === {{ $o->id }}" aria-label="Pilih {{ $o->nama }}" class="polaroid-paling bisa" :class="{ terpilih: pilih === {{ $o->id }}, redup: pilih !== null && pilih !== {{ $o->id }} }" style="--m: {{ $miring[$loop->index % 8] }}deg; --i: {{ $loop->index }}">
                            @include('livewire.game.partials.paling-foto')
                            <span x-show="pilih === {{ $o->id }}" x-cloak class="centang-paling" aria-hidden="true">✓</span>
                        </button>
                    @endforeach
                </div>
            @else
                <p class="py-10 text-center font-hand text-2xl font-bold">Kamu masuk pas game sudah jalan, nonton dulu ya 👀</p>
            @endif
        </div>
    @elseif ($hasil && $soal)
        @php
            // Urutan suara dibuka: yang milih suara terbanyak belakangan, biar tegang
            $pemilih = collect($hasil['suara'])->sortBy(fn ($t, $id) => [$hasil['jumlah'][$t] ?? 0, $t])->keys()->values();
            $nama = collect($hasil['terpilih'])->map(fn ($id) => $orang($id)?->nama)->filter()->join(', ', ' & ');
        @endphp
        <div wire:ignore wire:key="pl-buka-{{ $room->ronde }}" x-data="palingBuka({ lewat: {{ max(0, (int) $room->fase_at->diffInMilliseconds(now())) }}, n: {{ $pemilih->count() }}, meriah: {{ $hasil['terpilih'] ? 'true' : 'false' }} })">
            <div class="flex items-center min-h-8 font-extrabold tabular-nums">{{ $room->ronde }} / {{ $jumlahSoal }}</div>
            <h2 class="text-center font-hand font-bold text-2xl sm:text-3xl leading-[1.05] text-balance break-words">Siapa yang paling {{ $soal['t'] }}?</h2>
            <div class="kisi-paling buka mt-4" style="{{ $ukuran }}">
                @foreach ($peserta as $o)
                    @php $menang = in_array($o->id, $hasil['terpilih'], true); $dari = $pemilih->filter(fn ($id) => $hasil['suara'][$id] === $o->id); @endphp
                    <div class="min-w-0">
                        <div class="polaroid-paling" @if ($menang) data-terpilih @endif style="--m: {{ $miring[$loop->index % 8] }}deg" :class="vonis && '{{ $menang ? 'juara' : 'redup' }}'">
                            @include('livewire.game.partials.paling-foto')
                            @if ($dari->isNotEmpty())<span x-show="hitung(@js($dari->keys()->all()))" x-cloak class="hitung-paling" x-text="hitung(@js($dari->keys()->all()))"></span>@endif
                        </div>
                        <div @class(['mt-2 h-8 flex justify-center', 'gap-1' => $dari->count() <= 2, 'tumpuk-paling' => $dari->count() > 2])>
                            @foreach ($dari as $k => $id)@if ($p = $orang($id))<span class="suara-paling" :class="sudah({{ $k }}) && 'masuk'">@include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-7 h-7 sm:w-8 sm:h-8 text-sm'])</span>@endif @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="min-h-[4rem] grid place-items-center text-center"><div x-show="vonis" x-cloak class="vonis-paling">
                <p class="font-display text-2xl font-extrabold">{{ match ($hasil['sebab']) { 'kosong' => 'Nggak ada yang milih 😴', 'pecah' => 'Suaranya pecah, nggak ada yang kepilih', default => "Yang paling itu… $nama!" } }}</p>
                <p class="font-semibold">{{ match ($hasil['sebab']) { 'kosong' => 'Ayo, jangan ketiduran', 'pecah' => 'Nggak ada yang dapat poin', 'kompak' => 'Semua kompak! Masing-masing dapat +2', default => 'Dapat +1: ' . collect($hasil['dapat'])->keys()->map(fn ($id) => $orang($id)?->nama)->filter()->join(', ', ' & ') } }}</p>
                @if ($hasil['diam'] && $hasil['sebab'] !== 'kosong')<p class="mt-0.5 text-sm font-semibold text-white/80">Nggak milih: {{ collect($hasil['diam'])->map(fn ($id) => $orang($id)?->nama)->filter()->join(', ') }}</p>@endif
            </div></div>
        </div>
    @endif

    @if (! $selesai)
    <div class="mt-2 flex flex-wrap items-center justify-center gap-x-5 gap-y-2.5">
        @if ($room->fase === 'pilih')
        <div class="flex flex-wrap items-center justify-center gap-1 sm:gap-1.5">
            @foreach ($peserta as $o)<span wire:key="pl-siap-{{ $o->id }}" @class(['rounded-full transition', 'opacity-35 grayscale' => ! isset($pilihan[$o->id]), 'ring-2 ring-[#8FE3B4]' => isset($pilihan[$o->id])])>@include('livewire.skd.partials.avatar', ['k' => $tokoh($o), 'ukuran' => 'w-6 h-6 sm:w-7 sm:h-7 text-sm'])</span>@endforeach
            <span class="ml-1.5 text-sm font-extrabold tabular-nums">{{ $sudah }}/{{ $peserta->count() }}</span>
            @if ($ikut)<span class="ml-1.5 text-sm font-semibold">{{ isset($pilihan[$saya->id]) ? 'Masih bisa ganti' : 'Ketuk fotonya' }}</span>@endif
        </div>
        @endif
    @if ($host)
        <div wire:key="pl-host-{{ $room->ronde }}-{{ $room->fase }}" x-data="{ yakin: false }">
            @if ($room->fase === 'pilih')
                <button type="button" x-show="! yakin" @click="yakin = true" class="px-4 py-2 rounded-xl bg-white/15 border border-white/40 text-sm font-extrabold">Buka sekarang</button>
                <span x-show="yakin" x-cloak class="inline-flex flex-wrap items-center justify-center gap-2 text-sm font-extrabold">Yang belum milih dilewati <button type="button" wire:click="lanjut" class="px-4 py-2 rounded-xl bg-cream-50 text-charcoal-900">Buka</button><button type="button" @click="yakin = false" class="px-4 py-2 rounded-xl bg-white/15 border border-white/40">Batal</button></span>
            @else
                <button type="button" wire:click="lanjut" class="px-5 py-2 rounded-xl bg-cream-50 text-charcoal-900 font-extrabold">{{ $room->ronde >= $jumlahSoal ? 'Lihat gelar kalian' : 'Pertanyaan berikutnya' }}</button>
            @endif
        </div>
    @endif
    </div>
    @endif
</div>
</div>
<aside class="hidden lg:block lg:sticky lg:top-28 lg:h-[calc(100vh-11rem)]">
    <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
</aside>
</div>
