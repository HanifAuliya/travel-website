{{-- Siapa yang sudah memilih + tombol host buat menutup paksa. $sudah = id pemain, $wajib = pemain yang ditunggu --}}
@php $n = $wajib->whereIn('id', $sudah)->count(); @endphp
<div class="mt-6 text-center">
    <div class="text-xs font-extrabold text-stone-500 mb-2">{{ $n }}/{{ $wajib->count() }} udah milih</div>
    <div class="flex justify-center flex-wrap gap-1.5">
        @foreach ($wajib as $p)
            <span wire:key="progres-{{ $p->id }}" @class(['transition', 'opacity-30 grayscale' => ! in_array($p->id, $sudah, true)])>
                @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-8 h-8 text-sm'])
            </span>
        @endforeach
    </div>
    @if ($host)
        <button type="button" wire:click="lanjut" wire:confirm="{{ $tombol }}? Yang belum milih nggak dihitung." class="mt-4 px-4 py-2 rounded-xl bg-white text-xs font-extrabold border-2 border-charcoal-900">⏭️ {{ $tombol }}</button>
    @endif
</div>
