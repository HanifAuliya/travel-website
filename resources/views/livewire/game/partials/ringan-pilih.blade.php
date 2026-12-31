{{-- Pilihan sebelum main buat Siapa Paling, Stop di 10 & Tebak Harga: jumlah ronde (host) & titipan (semua orang) --}}
@php
    $P = $room->info()[4];
    $jenis = $room->jenis;
    $simpan = $P::simpanan($room);
    $titipan = collect($simpan['titipan']);
    $punyaku = $titipan->where('oleh', $saya->id);
    [$sebutan, $menit] = ['paling' => ['pertanyaan', .55], 'stop' => ['ronde', .45], 'harga' => ['barang', .75]][$jenis];
    $penuh = $punyaku->count() >= $P::MAKS_TITIP;
@endphp
<div class="bg-white rounded-2xl p-5 border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] mb-8">
    <h2 class="font-display text-xl font-extrabold">Berapa {{ $sebutan }}?</h2>
    @if ($host)
        <div class="grid grid-cols-3 gap-2 mt-3">
            @foreach ($P::RONDE as $n)
                <button type="button" wire:key="{{ $jenis }}-ronde-{{ $n }}" wire:click="pilihRonde({{ $n }})" aria-pressed="{{ $simpan['ronde'] === $n ? 'true' : 'false' }}"
                        @class(['rounded-xl border-2 border-charcoal-900 px-2 py-2.5 text-center transition active:translate-y-0.5', 'bg-[#D5EFE3] ring-4 ring-[#2E8B74]' => $simpan['ronde'] === $n, 'bg-white' => $simpan['ronde'] !== $n])>
                    <span class="block font-display text-2xl font-extrabold leading-none">{{ $n }}</span>
                    <span class="block mt-1 text-xs font-semibold text-stone-600">sekitar {{ (int) ceil($n * $menit) }} menit</span>
                </button>
            @endforeach
        </div>
    @else
        <p class="mt-1 font-bold">{{ $simpan['ronde'] }} {{ $sebutan }}</p>
    @endif

    @if ($jenis === 'paling')
        <h2 class="mt-6 font-display text-xl font-extrabold">Titip pertanyaan sendiri</h2>
        <p class="text-sm font-semibold text-stone-600">Titipan didahulukan di permainan berikutnya, dan nama yang nitip nggak ditampilkan. Maksimal {{ $P::MAKS_TITIP }} per orang.</p>
        @if (! $penuh)
            <form wire:key="form-paling" class="mt-3" x-data="{ isi: '', kirim: false }" @submit.prevent="if (kirim || isi.trim().length < 3) return; kirim = true; try { if (await $wire.titipPaling(isi)) isi = '' } finally { kirim = false }">
                <label for="titip-paling" class="font-hand text-2xl font-bold">Siapa yang paling…</label>
                <div class="mt-1 flex gap-2">
                    <input id="titip-paling" type="text" x-model="isi" maxlength="{{ $P::MAKS_HURUF }}" autocomplete="off" placeholder="sering minjem charger" class="min-w-0 flex-1 rounded-xl border-2 border-charcoal-900 px-3 py-2.5 font-semibold">
                    <button type="submit" :disabled="kirim || isi.trim().length < 3" class="shrink-0 rounded-xl border-2 border-charcoal-900 bg-[#1F5E50] text-white px-4 font-extrabold disabled:opacity-50">Titip</button>
                </div>
            </form>
        @endif
    @elseif ($jenis === 'harga')
        <h2 class="mt-6 font-display text-xl font-extrabold">Titip barang sendiri</h2>
        <p class="text-sm font-semibold text-stone-600">Jajanan langganan atau barangmu sendiri. Kamu jadi penjualnya, jadi nggak ikut nebak barang itu. Maksimal {{ $P::MAKS_TITIP }} per orang.</p>
        @if (! $penuh)
            <form wire:key="form-harga" class="mt-3 space-y-2" x-data="{ isi: '', harga: '', emoji: '🍜', kirim: false, get siap() { return this.isi.trim().length > 1 && Number(this.harga.replace(/\D/g, '')) >= 100 } }"
                  @submit.prevent="if (kirim || ! siap) return; kirim = true; try { if (await $wire.titipHarga(isi, Number(harga.replace(/\D/g, '')), emoji)) { isi = ''; harga = '' } } finally { kirim = false }">
                <div class="flex flex-wrap gap-1.5" role="group" aria-label="Gambar barangnya">@foreach ($P::EMOJI as $e)<button type="button" @click="emoji = '{{ $e }}'" :aria-pressed="emoji === '{{ $e }}'" :class="emoji === '{{ $e }}' ? 'border-charcoal-900 bg-[#F3DCE8]' : 'border-stone-300'" class="w-10 h-10 rounded-xl border-2 text-xl">{{ $e }}</button>@endforeach</div>
                <div class="flex flex-wrap gap-2">
                    <input type="text" x-model="isi" maxlength="{{ $P::MAKS_HURUF }}" autocomplete="off" aria-label="Nama barang" placeholder="Seblak Teh Neng level 3" class="min-w-0 flex-[2_1_12rem] rounded-xl border-2 border-charcoal-900 px-3 py-2.5 font-semibold">
                    <div class="flex flex-[1_1_9rem] items-center rounded-xl border-2 border-charcoal-900 px-3 font-semibold"><span>Rp</span><input type="text" inputmode="numeric" :value="harga" @input="harga = $event.target.value = (Number($event.target.value.replace(/\D/g, '').slice(0, 9)) || '').toLocaleString('id-ID')" autocomplete="off" aria-label="Harga" placeholder="15.000" class="min-w-0 flex-1 border-0 bg-transparent py-2.5 pl-1.5 font-semibold focus:outline-none focus:ring-0"></div>
                    <button type="submit" :disabled="kirim || ! siap" class="flex-[1_1_5rem] rounded-xl border-2 border-charcoal-900 bg-[#7A2E58] text-white px-4 py-2.5 font-extrabold disabled:opacity-50">Titip</button>
                </div>
            </form>
        @endif
    @endif
    @if ($punyaku->isNotEmpty())
        <ul class="mt-3 space-y-1.5">
            @foreach ($punyaku as $q)
                <li wire:key="titip-{{ $q['id'] }}" class="flex items-center gap-2 rounded-xl bg-stone-100 px-3 py-1.5 text-sm font-semibold"><span class="flex-1 min-w-0 break-words">{{ $jenis === 'paling' ? "Siapa yang paling {$q['t']}?" : "{$q['e']} {$q['t']}, " . $P::rupiah($q['h']) }}</span><button type="button" wire:click="hapusTitipan({{ $q['id'] }})" class="shrink-0 px-2 py-1 font-extrabold text-[#A32A1E]">Hapus</button></li>
            @endforeach
        </ul>
    @endif
    @if ($titipan->isNotEmpty())<p class="mt-3 text-sm font-bold">{{ $titipan->count() }} {{ $sebutan }} titipan sudah masuk 🤫</p>@endif
</div>
