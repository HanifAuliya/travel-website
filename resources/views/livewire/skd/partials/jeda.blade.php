{{-- Jeda antar soal (pembahasan / live score): tiap anggota pencet "Siap", kalau semua siap otomatis lanjut.
     Host punya "Lanjut duluan" kalau ada yang kendala. $label = langkah berikutnya. --}}
@php
    $siapId = $aktif->where('siap_di', $tandaJeda)->pluck('id');
    $sayaSiap = $siapId->contains($saya->id);
    $sendiri = $aktif->count() <= 1;
@endphp
<div wire:key="jeda-{{ $tandaJeda }}">
    @if ($sendiri)
        <button type="button" wire:click="siap" wire:loading.attr="disabled" class="px-7 py-3 rounded-2xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-extrabold sticker-box">
            {{ $label }}
        </button>
    @else
        @if ($sayaSiap)
            <div class="inline-block px-6 py-3 rounded-2xl bg-sage-600 text-white font-display font-extrabold border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] -rotate-1 cap-masuk">
                ✅ Kamu udah siap!
            </div>
            <p class="font-hand text-2xl text-charcoal-800 melayang mt-3">nunggu yang lain siap… ⏳</p>
        @else
            <button type="button" wire:click="siap" wire:loading.attr="disabled" class="px-8 py-3.5 rounded-2xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-extrabold text-lg sticker-box">
                ✋ Siap lanjut!
            </button>
            <p class="font-hand text-xl text-stone-500 mt-2">kalau semua udah siap, langsung lanjut sendiri</p>
        @endif

        <div class="mt-4 inline-flex flex-col items-center gap-2 px-4 py-3 rounded-2xl bg-white border-2 border-charcoal-900 shadow-[3px_3px_0_#1E1E1E] rotate-[0.4deg]">
            <span class="text-xs font-extrabold">🙋 {{ $siapId->count() }}/{{ $aktif->count() }} siap</span>
            <div class="flex justify-center flex-wrap gap-2">
                @foreach ($aktif as $p)
                    @php $sudah = $siapId->contains($p->id); @endphp
                    <span wire:key="siap-{{ $tandaJeda }}-{{ $p->id }}-{{ $sudah ? 1 : 0 }}" @if ($sudah) x-data x-init="suara('pop')" @endif title="{{ $p->nama }}{{ $sudah ? ' — siap' : ' — belum' }}" @class(['relative transition', 'opacity-30 grayscale' => ! $sudah, 'tempel-masuk' => $sudah])>
                        @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-9 h-9 text-lg'])
                        @if ($sudah)<span class="absolute -bottom-1 -right-1 w-4 h-4 rounded-full bg-sage-600 text-white text-[9px] flex items-center justify-center border border-charcoal-900">✓</span>@endif
                    </span>
                @endforeach
            </div>
        </div>

        @if ($host)
            <div class="mt-4">
                <button type="button" wire:click="lanjut('{{ $tandaJeda }}')" wire:loading.attr="disabled"
                        @if ($siapId->count() < $aktif->count()) wire:confirm="Lanjut duluan? {{ $aktif->count() - $siapId->count() }} orang belum pencet siap." @endif
                        class="px-4 py-2 rounded-xl bg-mustard-300 hover:bg-mustard-400 text-sm font-extrabold border-2 border-charcoal-900">
                    ⏩ Lanjut duluan <span class="font-normal">({{ $label }})</span>
                </button>
                <p class="text-[11px] font-bold text-stone-500 mt-1">khusus host — kalau ada yang kendala / kelamaan</p>
            </div>
        @else
            <p class="text-[11px] font-bold text-stone-500 mt-3">{{ $namaHost }} (host) bisa lanjut duluan kalau ada yang kendala</p>
        @endif
    @endif
    @include('livewire.skd.partials.putus')
</div>
