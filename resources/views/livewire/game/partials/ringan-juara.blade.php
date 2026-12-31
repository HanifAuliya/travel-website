{{-- Papan akhir game ringan. $poin, $peserta, $orang, $pujian --}}
@php $juara = collect($room->isi('pemenang_ids', []))->map($orang)->filter(); @endphp
<div class="text-center pt-8" x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + 80) }, 300)">
    @if ($juara->isNotEmpty())
        <div class="flex flex-wrap justify-center gap-3">@foreach ($juara as $o)<div class="polaroid-paling w-24 sm:w-32" style="--m: {{ [-2, 2, -1, 1][$loop->index % 4] }}deg">@include('livewire.game.partials.paling-foto')</div>@endforeach</div>
        <h2 class="mt-5 font-display text-3xl sm:text-4xl font-extrabold">{{ $juara->pluck('nama')->join(', ', ' & ') }} menang!</h2>
        <p class="mt-1 font-semibold">{{ $poin[$juara->first()->id] ?? 0 }} poin, {{ $pujian }}</p>
    @else
        <h2 class="py-6 font-display text-3xl font-extrabold">Nggak ada yang dapat poin 😭</h2>
    @endif
</div>
<ol class="mt-5 mx-auto max-w-xl grid sm:grid-cols-2 gap-2">
    @foreach ($peserta->sortByDesc(fn ($p) => $poin[$p->id] ?? 0)->values() as $o)
        <li wire:key="rg-akhir-{{ $o->id }}" class="flex items-center gap-2.5 rounded-2xl bg-cream-50 text-charcoal-900 px-3 py-2">@include('livewire.skd.partials.avatar', ['k' => $tokoh($o), 'ukuran' => 'w-9 h-9 text-lg'])<span class="flex-1 min-w-0 truncate font-extrabold">{{ $o->nama }}</span><span class="font-extrabold tabular-nums">{{ $poin[$o->id] ?? 0 }} poin</span></li>
    @endforeach
</ol>
