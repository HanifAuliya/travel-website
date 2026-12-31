{{-- Stop di 10 --}}
@php
    $P = \App\Support\Game\Stop::class;
    $selesai = $room->status === 'selesai';
    $orang = fn ($id) => $pemain->firstWhere('id', $id);
    $peserta = $P::peserta($room);
    $soal = $P::soal($room);
    $jumlahSoal = $P::jumlahRonde($room);
    $hasil = $room->isi('hasil');
    $poin = $room->isi('poin', []);
    $pilihan = $room->isi('pilihan', []);
    $angka = fn ($n, $d = 2) => number_format($n, $d, ',', '.');
    $tulis = fn ($t) => $angka($t, $t == (int) $t ? 0 : 1);
@endphp
<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_21rem] xl:grid-cols-[minmax(0,1fr)_23rem] lg:gap-6 lg:items-start">
<div class="min-w-0 relative">
@include('livewire.game.partials.ringan-cara', ['game' => 'stop', 'judul' => 'Stop di 10', 'latar' => 'bg-[#B93220]', 'buka' => ! $selesai, 'isi' => [
    ['⏱️', 'Jamnya jalan, lalu angkanya hilang. Hitung sendiri di kepala.'],
    ['🛑', 'Pencet STOP pas di detik yang diminta. Cuma bisa sekali. Di laptop bisa pakai Spasi.'],
    ['🥴', 'Tiap ronde targetnya ganti dan ada gangguannya. Jam yang masih kelihatan belum tentu jujur!'],
    ['🎯', 'Paling dekat dapat +3, kedua +2, ketiga +1. Meleset maksimal 0,05 detik dapat bonus +1.'],
]])
<div class="rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden bg-[#B93220] text-white p-3 sm:p-6">
    @if ($selesai)
        @include('livewire.game.partials.ringan-juara', ['pujian' => 'jam di kepalanya paling akurat'])
        <h3 class="mt-7 font-display text-xl font-extrabold">Paling dekat tiap ronde</h3>
        <ul class="mt-2 grid sm:grid-cols-2 gap-x-6 gap-y-1 font-semibold">
            @foreach ($room->isi('riwayat', []) as $r)<li class="flex justify-between gap-3"><span>{{ $tulis($r['target']) }} detik</span><span class="text-right">{{ $r['id'] ? ($orang($r['id'])?->nama ?? 'Yang pergi') . ', meleset ' . $angka(abs($r['s']) / 1000) : 'nggak ada yang pencet' }}</span></li>@endforeach
        </ul>
    @elseif ($room->fase === 'pilih' && $soal)
        @php [$emoji, $nama, $ket, $hilang] = $P::GANGGUAN[$soal['gangguan']]; @endphp
        <div wire:ignore wire:key="st-pilih-{{ $room->ronde }}" class="text-center" x-data="stopMain(@js(['lewat' => max(0, (int) $room->fase_at->diffInMilliseconds(now())), 'jeda' => $P::jeda($room), 'target' => $soal['target'], 'gangguan' => $soal['gangguan'], 'hilang' => $hilang, 'batas' => $soal['target'] + $P::LEWAT, 'sudah' => isset($pilihan[$saya->id]), 'ikut' => $peserta->contains('id', $saya->id)]))">
            <div class="flex items-center min-h-8 font-extrabold tabular-nums">{{ $room->ronde }} / {{ $jumlahSoal }}</div>
            <h2 class="font-display text-2xl sm:text-3xl font-extrabold">Berhenti di <span class="rounded-xl bg-cream-50 text-[#B93220] px-3 tabular-nums">{{ $tulis($soal['target']) }}</span> detik</h2>
            <p class="mt-2 text-sm sm:text-base font-semibold">{{ $emoji }} <b>{{ $nama }}.</b> {{ $ket }}</p>
            <div class="relative mt-4 mx-auto w-full max-w-xl">
                <div class="jam-stop" :class="{ oleng: '{{ $soal['gangguan'] }}' === 'goyang' && ganggu, denyut }">
                    <div x-show="fase === 'siap'"><p class="font-bold">Mulai dalam</p><p class="angka-stop" x-text="Math.max(1, Math.ceil(-detik))"></p></div>
                    <div x-show="fase === 'jalan'" x-cloak><p class="angka-stop" x-text="angka"></p></div>
                    <div x-show="fase === 'kunci'" x-cloak><p class="text-5xl">🔒</p><p class="mt-2 font-display text-2xl font-extrabold">Terkunci!</p><p class="font-semibold" x-text="gagal ? 'Tapi gagal terkirim, cek sinyalmu' : 'Tunggu yang lain'"></p></div>
                    <div x-show="fase === 'telat'" x-cloak><p class="text-5xl">😴</p><p class="mt-2 font-display text-2xl font-extrabold">Kelewatan!</p></div>
                </div>
                <template x-for="o in lewatan" :key="o.i"><span x-show="lewatKah(o)" class="lewat-stop" :class="o.kiri && 'kiri'" :style="`top:${o.y}%;animation-duration:${o.d}s`" x-text="o.e" aria-hidden="true"></span></template>
            </div>
            <div class="mt-4 h-20">
                <button x-show="ikut" type="button" @pointerdown.prevent="stop()" @keydown.enter.prevent="stop()" :disabled="fase !== 'jalan'" class="tombol-stop" :style="`transform:translateX(${sx * 28}%)`">STOP</button>
                <p x-show="! ikut" x-cloak class="pt-4 font-semibold">Kamu masuk pas game sudah jalan, nonton dulu ya 👀</p>
            </div>
        </div>
    @elseif ($hasil && $soal)
        @php $nUrut = count($hasil['urut']); $diam = $peserta->whereNotIn('id', array_column($hasil['urut'], 'id'))->pluck('nama'); @endphp
        <div wire:ignore wire:key="st-buka-{{ $room->ronde }}" x-data="bukaUrut({ lewat: {{ max(0, (int) $room->fase_at->diffInMilliseconds(now())) }}, n: {{ $nUrut }} })">
            <div class="flex items-center min-h-8 font-extrabold tabular-nums">{{ $room->ronde }} / {{ $jumlahSoal }}</div>
            <h2 class="text-center font-display text-2xl sm:text-3xl font-extrabold">Targetnya {{ $tulis($soal['target']) }} detik</h2>
            <ol class="mt-4 mx-auto max-w-xl space-y-1.5">
                @foreach ($hasil['urut'] as $n => ['id' => $id, 's' => $s])
                    @php $o = $orang($id); $pas = abs($s) <= $P::PAS; @endphp
                    <li class="baris-ringan" :class="{ masuk: sudah({{ $n }}), juara: poin && {{ abs($s) === abs($hasil['urut'][0]['s']) ? 'true' : 'false' }} }" @if ($n === 0) data-juara @endif>
                        @if ($o)@include('livewire.skd.partials.avatar', ['k' => $tokoh($o), 'ukuran' => 'w-8 h-8 text-base'])@endif
                        <span class="flex-1 min-w-0 truncate font-extrabold">{{ $o?->nama ?? 'Yang pergi' }}</span>
                        <span class="text-right leading-tight tabular-nums"><b class="text-lg">{{ $angka($soal['target'] + $s / 1000) }}</b> <span class="text-xs sm:text-sm font-semibold">{{ $pas ? 'pas banget!' : ($s < 0 ? 'kecepetan ' : 'telat ') . $angka(abs($s) / 1000) }}</span></span>
                        <span class="w-9 text-right font-extrabold text-[#B93220]" :class="! poin && 'invisible'">{{ isset($hasil['dapat'][$id]) ? '+' . $hasil['dapat'][$id] : '' }}</span>
                    </li>
                @endforeach
            </ol>
            @if ($diam->isNotEmpty())<p class="mt-3 text-center font-semibold">Nggak pencet: {{ $diam->join(', ') }} 😴</p>@endif
        </div>
    @endif
    @if (! $selesai)@include('livewire.game.partials.ringan-bawah', ['penjawab' => $peserta, 'ket' => 'sudah pencet', 'akhir' => $room->ronde >= $jumlahSoal])@endif
</div>
</div>
<aside class="hidden lg:block lg:sticky lg:top-28 lg:h-[calc(100vh-11rem)]"><livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" /></aside>
</div>
