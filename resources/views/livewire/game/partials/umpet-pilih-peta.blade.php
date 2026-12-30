{{-- Host milih peta Petak Umpet / Nyaru / Rantai Kaki / Balap Troli / Lantai Runtuh / Senter Terakhir (di lobi & setelah selesai); yang lain cuma lihat pilihannya --}}
@php
    $PETA = ['nyaru' => \App\Support\Game\NyaruPeta::PETA, 'rantai' => \App\Support\Game\RantaiPeta::PETA, 'troli' => \App\Support\Game\TroliPeta::PETA, 'runtuh' => \App\Support\Game\RuntuhPeta::PETA, 'senter' => \App\Support\Game\SenterPeta::PETA][$room->jenis] ?? \App\Support\Game\UmpetPeta::PETA;
    $dipilih = $room->isi($room->jenis, [])['pilih'] ?? null;
    $daftar = ['' => ['nama' => 'Acak', 'emoji' => '🎲', 'latar' => '#FFFFFF']] + $PETA;
@endphp
<div class="bg-white rounded-2xl p-5 border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] mb-8">
    <h2 class="font-display text-xl font-extrabold">🗺️ {{ $host ? 'Pilih peta' : 'Peta berikutnya' }}</h2>
    @if ($host)
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2 mt-3">
            @foreach ($daftar as $kunci => $p)
                <button type="button" wire:key="peta-{{ $kunci ?: 'acak' }}" wire:click="pilihPeta('{{ $kunci }}')" aria-pressed="{{ (string) $dipilih === (string) $kunci ? 'true' : 'false' }}"
                        @class(['rounded-xl border-2 border-charcoal-900 px-2 py-3 text-center transition active:translate-y-0.5', 'ring-4 ring-[#2BA6A0]' => (string) $dipilih === (string) $kunci]) style="background: {{ $p['latar'] }}">
                    <span class="block text-3xl leading-none">{{ $p['emoji'] }}</span>
                    <span @class(['block mt-1.5 text-sm font-extrabold leading-tight', 'text-white' => $kunci !== '' && hexdec(substr($p['latar'], 1, 2)) < 128])>{{ $p['nama'] }}</span>
                </button>
            @endforeach
        </div>
    @else
        <p class="mt-1 font-bold">{{ $daftar[$dipilih ?? '']['emoji'] }} {{ $daftar[$dipilih ?? '']['nama'] }} <span class="text-sm font-semibold text-stone-500">dipilih {{ $namaHost }}</span></p>
    @endif
</div>
