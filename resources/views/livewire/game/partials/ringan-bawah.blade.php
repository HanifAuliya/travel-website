{{-- Baris bawah game ringan: siapa yang sudah jawab & tombol host. $penjawab, $pilihan, $ket, $akhir --}}
<div class="mt-3 flex flex-wrap items-center justify-center gap-x-5 gap-y-2.5">
    @if ($room->fase === 'pilih')
        <div class="flex flex-wrap items-center justify-center gap-1 sm:gap-1.5">
            @foreach ($penjawab as $o)<span wire:key="rg-siap-{{ $o->id }}" @class(['rounded-full transition', 'opacity-40 grayscale' => ! isset($pilihan[$o->id]), 'ring-2 ring-white' => isset($pilihan[$o->id])])>@include('livewire.skd.partials.avatar', ['k' => $tokoh($o), 'ukuran' => 'w-6 h-6 sm:w-7 sm:h-7 text-sm'])</span>@endforeach
            <span class="ml-1.5 text-sm font-extrabold tabular-nums">{{ $penjawab->filter(fn ($o) => isset($pilihan[$o->id]))->count() }}/{{ $penjawab->count() }} {{ $ket }}</span>
        </div>
    @endif
    @if ($host)
        <div wire:key="rg-host-{{ $room->ronde }}-{{ $room->fase }}" x-data="{ yakin: false }">
            @if ($room->fase === 'pilih')
                <button type="button" x-show="! yakin" @click="yakin = true" class="px-4 py-2 rounded-xl bg-white/15 border border-white/50 text-sm font-extrabold">Buka sekarang</button>
                <span x-show="yakin" x-cloak class="inline-flex flex-wrap items-center justify-center gap-2 text-sm font-extrabold">Yang belum dilewati <button type="button" wire:click="lanjut" class="px-4 py-2 rounded-xl bg-cream-50 text-charcoal-900">Buka</button><button type="button" @click="yakin = false" class="px-4 py-2 rounded-xl bg-white/15 border border-white/50">Batal</button></span>
            @else
                <button type="button" wire:click="lanjut" class="px-5 py-2 rounded-xl bg-cream-50 text-charcoal-900 font-extrabold">{{ $akhir ? 'Lihat juaranya' : 'Ronde berikutnya' }}</button>
            @endif
        </div>
    @endif
</div>
