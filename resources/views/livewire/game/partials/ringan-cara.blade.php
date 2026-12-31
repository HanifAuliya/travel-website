{{-- Tombol ❓ di pojok papan & popup cara main. $game, $judul, $isi = [[ikon, teks]], $latar = kelas tombol, $buka = boleh muncul sendiri --}}
<div wire:ignore wire:key="{{ $game }}-cara-{{ $room->id }}" x-data="{ buka: false, tutup() { this.buka = false; localStorage.setItem('{{ $game }}-cara', 1) } }"
     x-init="buka = ! localStorage.getItem('{{ $game }}-cara') && {{ $buka ? 'true' : 'false' }}" @keydown.escape.window="buka && tutup()">
    <button type="button" @click="buka = true" class="absolute z-10 top-3 right-3 sm:top-5 sm:right-6 px-3 py-1.5 rounded-xl bg-cream-50 text-charcoal-900 text-sm font-extrabold border-2 border-charcoal-900" aria-label="Cara main">❓<span class="hidden sm:inline"> Cara main</span></button>
    <template x-teleport="body">
        <div x-show="buka" x-cloak x-transition.opacity class="fixed inset-0 z-[80] bg-black/60 grid place-items-center p-4" @click.self="tutup()">
            <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-3xl bg-cream-50 text-charcoal-900 border-2 border-charcoal-900 p-6">
                <h2 class="font-display text-2xl font-extrabold text-center">Cara main {{ $judul }}</h2>
                <ul class="mt-5 space-y-3 font-semibold">@foreach ($isi as [$ikon, $teks])<li class="flex gap-3"><span class="text-2xl leading-none">{{ $ikon }}</span><span>{{ $teks }}</span></li>@endforeach</ul>
                <button type="button" @click="tutup()" class="mt-5 w-full py-3 rounded-2xl font-display font-extrabold text-lg text-white border-2 border-charcoal-900 shadow-[0_5px_0_#1E1E1E] active:translate-y-1 active:shadow-[0_1px_0_#1E1E1E] {{ $latar }}">Siap!</button>
            </div>
        </div>
    </template>
</div>
