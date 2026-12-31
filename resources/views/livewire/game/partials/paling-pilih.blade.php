{{-- Siapa Paling: jumlah pertanyaan (host) & titip pertanyaan sendiri (semua orang) --}}
@php
    $P = \App\Support\Game\Paling::class;
    $simpan = $P::simpanan($room);
    $titipan = collect($simpan['titipan']);
    $punyaku = $titipan->where('oleh', $saya->id);
@endphp
<div class="bg-white rounded-2xl p-5 border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] mb-8">
    <h2 class="font-display text-xl font-extrabold">Berapa pertanyaan?</h2>
    @if ($host)
        <div class="grid grid-cols-3 gap-2 mt-3">
            @foreach ($P::RONDE as $n)
                <button type="button" wire:key="paling-ronde-{{ $n }}" wire:click="pilihRondePaling({{ $n }})" aria-pressed="{{ $simpan['ronde'] === $n ? 'true' : 'false' }}"
                        @class(['rounded-xl border-2 border-charcoal-900 px-2 py-2.5 text-center transition active:translate-y-0.5', 'bg-[#D5EFE3] ring-4 ring-[#2E8B74]' => $simpan['ronde'] === $n, 'bg-white' => $simpan['ronde'] !== $n])>
                    <span class="block font-display text-2xl font-extrabold leading-none">{{ $n }}</span>
                    <span class="block mt-1 text-xs font-semibold text-stone-600">sekitar {{ (int) ceil($n * .55) }} menit</span>
                </button>
            @endforeach
        </div>
    @else
        <p class="mt-1 font-bold">{{ $simpan['ronde'] }} pertanyaan</p>
    @endif

    <h2 class="mt-6 font-display text-xl font-extrabold">Titip pertanyaan sendiri</h2>
    <p class="text-sm font-semibold text-stone-600">Titipan didahulukan di permainan berikutnya, dan nama yang nitip nggak ditampilkan. Maksimal {{ $P::MAKS_TITIP }} per orang.</p>
    @if ($punyaku->count() < $P::MAKS_TITIP)
        <form class="mt-3" x-data="{ isi: '', kirim: false }" @submit.prevent="if (kirim || isi.trim().length < 3) return; kirim = true; try { if (await $wire.titipPaling(isi)) isi = '' } finally { kirim = false }">
            <label for="titip-paling" class="font-hand text-2xl font-bold">Siapa yang paling…</label>
            <div class="mt-1 flex gap-2">
                <input id="titip-paling" type="text" x-model="isi" maxlength="{{ $P::MAKS_HURUF }}" autocomplete="off" placeholder="sering minjem charger" class="min-w-0 flex-1 rounded-xl border-2 border-charcoal-900 px-3 py-2.5 font-semibold">
                <button type="submit" :disabled="kirim || isi.trim().length < 3" class="shrink-0 rounded-xl border-2 border-charcoal-900 bg-[#1F5E50] text-white px-4 font-extrabold disabled:opacity-50">Titip</button>
            </div>
        </form>
    @endif
    @if ($punyaku->isNotEmpty())
        <ul class="mt-3 space-y-1.5">
            @foreach ($punyaku as $q)
                <li wire:key="titip-{{ $q['id'] }}" class="flex items-center gap-2 rounded-xl bg-[#E8F4EE] px-3 py-1.5 text-sm font-semibold"><span class="flex-1 min-w-0 break-words">Siapa yang paling {{ $q['t'] }}?</span><button type="button" wire:click="hapusTitipan({{ $q['id'] }})" class="shrink-0 px-2 py-1 font-extrabold text-[#A32A1E]">Hapus</button></li>
            @endforeach
        </ul>
    @endif
    @if ($titipan->isNotEmpty())<p class="mt-3 text-sm font-bold">{{ $titipan->count() }} pertanyaan titipan sudah masuk 🤫</p>@endif
</div>
