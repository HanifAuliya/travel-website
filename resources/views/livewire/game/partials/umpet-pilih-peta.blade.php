{{-- Host milih peta Petak Umpet / Nyaru / Rantai Kaki / Balap Troli / Lantai Runtuh / Senter Terakhir / Bola Gelinding (di lobi & setelah selesai); yang lain cuma lihat pilihannya --}}
@php
    $PETA = ['nyaru' => \App\Support\Game\NyaruPeta::PETA, 'rantai' => \App\Support\Game\RantaiPeta::PETA, 'troli' => \App\Support\Game\TroliPeta::PETA, 'runtuh' => \App\Support\Game\RuntuhPeta::PETA, 'senter' => \App\Support\Game\SenterPeta::PETA, 'bola' => \App\Support\Game\BolaPeta::untuk($room->isi('bola', [])['mode'] ?? 'petualangan')][$room->jenis] ?? \App\Support\Game\UmpetPeta::PETA;
    $dipilih = $room->isi($room->jenis, [])['pilih'] ?? null;
    $daftar = ['' => ['nama' => 'Acak', 'emoji' => '🎲', 'latar' => '#FFFFFF']] + $PETA;
    if ($room->jenis === 'bola' && ($room->isi('bola', [])['mode'] ?? 'petualangan') === 'petualangan') {
        unset($daftar['']); // selalu mulai dari sebuah level, bawaannya level 1
        $dipilih ??= array_key_first($daftar);
    }
    $noLevel = fn ($k) => $room->jenis === 'bola' && ($n = \App\Support\Game\BolaPeta::level($k)) ? "$n. " : '';
    $modeBola = $room->jenis === 'bola' ? ($room->isi('bola', [])['mode'] ?? 'petualangan') : null;
@endphp
@if ($modeBola)
    <div class="bg-white rounded-2xl p-5 border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] mb-5">
        <h2 class="font-display text-xl font-extrabold">🎮 {{ $host ? 'Pilih mode' : 'Mode berikutnya' }}</h2>
        @php $MODE = \App\Support\Game\Bola::MODE; @endphp
        @if ($host)
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-2 mt-3">
                @foreach ($MODE as $kunci => $m)
                    <button type="button" wire:key="mode-{{ $kunci }}" wire:click="pilihModeBola('{{ $kunci }}')" aria-pressed="{{ $modeBola === $kunci ? 'true' : 'false' }}"
                            @class(['rounded-xl border-2 border-charcoal-900 px-2 py-3 text-center transition active:translate-y-0.5', 'bg-[#D8EEFA] ring-4 ring-[#2BA6A0]' => $modeBola === $kunci, 'bg-white' => $modeBola !== $kunci])>
                        <span class="block text-3xl leading-none">{{ $m['emoji'] }}</span>
                        <span class="block mt-1.5 text-sm font-extrabold leading-tight">{{ $m['nama'] }}</span>
                        <span class="block mt-1 text-xs font-semibold leading-snug text-stone-600">{{ $m['ket'] }}</span>
                    </button>
                @endforeach
            </div>
        @else
            <p class="mt-1 font-bold">{{ $MODE[$modeBola]['emoji'] }} {{ $MODE[$modeBola]['nama'] }} <span class="text-sm font-semibold text-stone-500">{{ $MODE[$modeBola]['ket'] }}</span></p>
        @endif
    </div>
@endif
<div class="bg-white rounded-2xl p-5 border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] mb-8">
    <h2 class="font-display text-xl font-extrabold">🗺️ {{ $modeBola === 'petualangan' ? 'Mulai dari level' : ($host ? 'Pilih peta' : 'Peta berikutnya') }}</h2>
    @if ($host)
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2 mt-3">
            @foreach ($daftar as $kunci => $p)
                <button type="button" wire:key="peta-{{ $kunci ?: 'acak' }}" wire:click="pilihPeta('{{ $kunci }}')" aria-pressed="{{ (string) $dipilih === (string) $kunci ? 'true' : 'false' }}"
                        @class(['rounded-xl border-2 border-charcoal-900 px-2 py-3 text-center transition active:translate-y-0.5', 'ring-4 ring-[#2BA6A0]' => (string) $dipilih === (string) $kunci]) style="background: {{ $p['latar'] }}">
                    <span class="block text-3xl leading-none">{{ $p['emoji'] }}</span>
                    <span @class(['block mt-1.5 text-sm font-extrabold leading-tight', 'text-white' => $kunci !== '' && hexdec(substr($p['latar'], 1, 2)) < 128])>{{ $noLevel($kunci) }}{{ $p['nama'] }}</span>
                </button>
            @endforeach
        </div>
    @else
        <p class="mt-1 font-bold">{{ $daftar[$dipilih ?? '']['emoji'] }} {{ $daftar[$dipilih ?? '']['nama'] }} <span class="text-sm font-semibold text-stone-500">dipilih {{ $namaHost }}</span></p>
    @endif
</div>
