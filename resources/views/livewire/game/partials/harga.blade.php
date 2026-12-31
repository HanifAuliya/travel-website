{{-- Tebak Harga --}}
@php
    $P = \App\Support\Game\Harga::class;
    $selesai = $room->status === 'selesai';
    $orang = fn ($id) => $pemain->firstWhere('id', $id);
    $peserta = $P::peserta($room);
    $penjawab = $P::penjawab($room);
    $soal = $P::soal($room);
    $jumlahSoal = $P::jumlahRonde($room);
    $hasil = $room->isi('hasil');
    $poin = $room->isi('poin', []);
    $pilihan = $room->isi('pilihan', []);
    $penjual = isset($soal['oleh']) ? $orang($soal['oleh'])?->nama : null;
@endphp
<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_21rem] xl:grid-cols-[minmax(0,1fr)_23rem] lg:gap-6 lg:items-start">
<div class="min-w-0 relative">
@include('livewire.game.partials.ringan-cara', ['game' => 'harga', 'judul' => 'Tebak Harga', 'latar' => 'bg-[#7A2E58]', 'buka' => ! $selesai, 'isi' => [
    ['🏷️', 'Muncul satu barang. Semua nebak harganya diam-diam, dan masih boleh ganti sebelum semua jawab.'],
    ['🎯', 'Paling dekat dapat +2. Kalau penebaknya minimal 3, yang kedua dapat +1. Pas persis dapat bonus +1.'],
    ['🧺', 'Kalian bisa nitip barang sendiri di lobi. Yang nitip jadi penjualnya, jadi nggak ikut nebak.'],
    ['😏', 'Penjual dapat +1 kalau semua tebakan meleset lebih dari 10%.'],
]])
<div class="rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden bg-[#7A2E58] text-white p-3 sm:p-6">
    @if ($selesai)
        @include('livewire.game.partials.ringan-juara', ['pujian' => 'paling hafal harga pasar'])
        <h3 class="mt-7 font-display text-xl font-extrabold">Struk belanja hari ini</h3>
        <ul class="mt-2 rounded-2xl bg-cream-50 text-charcoal-900 px-4 py-2 divide-y divide-dashed divide-stone-300 font-semibold">
            @foreach ($room->isi('riwayat', []) as $r)<li class="py-1.5 flex justify-between gap-3"><span class="min-w-0 break-words">{{ $r['e'] }} {{ $r['t'] }}@if ($r['id'])<span class="block text-sm text-stone-600">Paling dekat: {{ $orang($r['id'])?->nama ?? 'yang pergi' }}, {{ $P::rupiah($r['tebak']) }}</span>@endif</span><b class="shrink-0 tabular-nums">{{ $P::rupiah($r['h']) }}</b></li>@endforeach
        </ul>
    @elseif ($room->fase === 'pilih' && $soal)
        <div wire:ignore wire:key="hg-pilih-{{ $room->ronde }}" x-data="hargaTebak({ sisa: {{ max(0, (int) now()->diffInSeconds($P::batas($room), false)) }}, total: {{ (int) $P::waktuPilih($room) }}, awal: @js($pilihan[$saya->id] ?? null) })">
            <div class="flex items-center justify-between min-h-8 pr-14 sm:pr-36 font-extrabold tabular-nums whitespace-nowrap"><span>{{ $room->ronde }} / {{ $jumlahSoal }}</span><span :class="sisa <= 5 && 'text-[#FFC2B5]'" x-text="sisa + ' detik'"></span></div>
            <div class="mt-1.5 h-2 rounded-full bg-black/25 overflow-hidden"><div class="h-full rounded-full transition-[width] duration-1000 ease-linear" :class="sisa <= 5 ? 'bg-[#FF8A73]' : 'bg-cream-50'" :style="`width:${lebar}%`"></div></div>
            <div class="label-harga mt-3 sm:mt-5 !py-3 sm:!py-4"><span class="text-5xl sm:text-7xl leading-none">{{ $soal['e'] }}</span><h2 class="mt-2 font-display text-2xl sm:text-3xl font-extrabold leading-tight text-balance break-words">{{ $soal['t'] }}</h2>@if ($penjual)<p class="mt-1 font-semibold text-[#7A2E58]">Titipan {{ $penjual }}</p>@endif</div>
            @if ($penjawab->contains('id', $saya->id))
                <form class="mt-3 sm:mt-5 mx-auto max-w-md" @submit.prevent="kirim()">
                    <label for="tebak-harga" class="block text-center font-bold">Berapa harganya?</label>
                    <div class="mt-1.5 flex items-center rounded-2xl border-2 border-charcoal-900 bg-white text-charcoal-900 px-4 focus-within:ring-4 focus-within:ring-white/50"><span class="font-display text-2xl font-extrabold">Rp</span><input id="tebak-harga" type="text" inputmode="numeric" autocomplete="off" :value="isi" @input="ketik($event)" :disabled="sisa === 0" class="min-w-0 flex-1 border-0 bg-transparent py-2.5 pl-2 font-display text-3xl font-extrabold tabular-nums focus:outline-none focus:ring-0" placeholder="0"></div>
                    <div class="mt-2 grid grid-cols-5 gap-1.5 text-sm font-extrabold">@foreach ([1000 => '+1 rb', 10000 => '+10 rb', 100000 => '+100 rb', 1000000 => '+1 jt'] as $n => $t)<button type="button" @click="tambah({{ $n }})" class="rounded-xl bg-white/15 border border-white/50 py-2 whitespace-nowrap">{{ $t }}</button>@endforeach<button type="button" @click="isi = ''" class="rounded-xl bg-white/15 border border-white/50 py-2">Hapus</button></div>
                    <button type="submit" :disabled="sibuk || ! nilai || sisa === 0 || nilai === terkunci" class="mt-2.5 w-full rounded-2xl border-2 border-charcoal-900 py-3 font-display text-lg font-extrabold text-charcoal-900 shadow-[0_4px_0_#1E1E1E] active:translate-y-1 active:shadow-none disabled:opacity-80" :class="nilai && nilai === terkunci ? 'bg-[#8FE3B4]' : 'bg-cream-50'" x-text="! nilai ? 'Isi tebakanmu' : nilai === terkunci ? '✓ Tersimpan, masih bisa ganti' : terkunci ? 'Ganti tebakan' : 'Kunci tebakan'"></button>
                </form>
            @else
                <p class="py-8 text-center font-semibold">{{ ($soal['oleh'] ?? null) === $saya->id ? 'Ini barang titipanmu. Diam-diam aja, jangan kasih tahu harganya 🤫' : 'Kamu masuk pas game sudah jalan, nonton dulu ya 👀' }}</p>
            @endif
        </div>
    @elseif ($hasil && $soal)
        @php $diam = $penjawab->whereNotIn('id', array_column($hasil['urut'], 'id'))->pluck('nama'); @endphp
        <div wire:ignore wire:key="hg-buka-{{ $room->ronde }}" x-data="bukaUrut({ lewat: {{ max(0, (int) $room->fase_at->diffInMilliseconds(now())) }}, n: {{ count($hasil['urut']) }}, tunda: 2600, harga: {{ $soal['h'] }} })">
            <div class="flex items-center min-h-8 font-extrabold tabular-nums">{{ $room->ronde }} / {{ $jumlahSoal }}</div>
            <div class="label-harga mt-1.5 !py-2 xl:-mt-8"><p class="font-bold break-words">{{ $soal['e'] }} {{ $soal['t'] }}</p><p class="font-display text-3xl sm:text-4xl font-extrabold tabular-nums" x-text="harga">{{ $P::rupiah($soal['h']) }}</p></div>
            <ol class="mt-3 mx-auto max-w-xl space-y-1.5">
                @foreach ($hasil['urut'] as $n => ['id' => $id, 'h' => $h])
                    @php $o = $orang($id); $d = $h - $soal['h']; @endphp
                    <li class="baris-ringan" :class="{ masuk: sudah({{ $n }}), juara: poin && {{ abs($d) === abs($hasil['urut'][0]['h'] - $soal['h']) ? 'true' : 'false' }} }" @if ($n === 0) data-juara @endif>
                        @if ($o)@include('livewire.skd.partials.avatar', ['k' => $tokoh($o), 'ukuran' => 'w-8 h-8 text-base'])@endif
                        <span class="flex-1 min-w-0 truncate font-extrabold">{{ $o?->nama ?? 'Yang pergi' }}</span>
                        <span class="text-right leading-tight tabular-nums"><b class="block sm:inline">{{ $P::rupiah($h) }}</b> <span class="block sm:inline text-xs font-semibold">{{ $d === 0 ? 'pas persis!' : ($d < 0 ? 'kemurahan ' : 'kemahalan ') . $P::rupiah(abs($d)) }}</span></span>
                        <span class="w-9 text-right font-extrabold text-[#7A2E58]" :class="! poin && 'invisible'">{{ isset($hasil['dapat'][$id]) ? '+' . $hasil['dapat'][$id] : '' }}</span>
                    </li>
                @endforeach
            </ol>
            @if ($hasil['penjual'] && isset($hasil['dapat'][$hasil['penjual']]))<p class="mt-2 text-center font-bold" :class="! poin && 'invisible'">Semua ketipu! {{ $penjual }} sebagai penjual dapat +1</p>@endif
            @if ($diam->isNotEmpty())<p class="mt-2 text-center font-semibold">Nggak nebak: {{ $diam->join(', ') }} 😴</p>@endif
        </div>
    @endif
    @if (! $selesai)@include('livewire.game.partials.ringan-bawah', ['ket' => 'sudah nebak', 'akhir' => $room->ronde >= $jumlahSoal])@endif
</div>
</div>
<aside class="hidden lg:block lg:sticky lg:top-28 lg:h-[calc(100vh-11rem)]"><livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" /></aside>
</div>
