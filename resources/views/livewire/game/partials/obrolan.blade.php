{{-- Obrolan room (mode online): buat debat siapa penyusupnya. Tersimpan, jadi bisa dibaca ulang. --}}
<div class="relative bg-white rounded-3xl p-5 border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] mt-8 lg:mt-0 lg:flex lg:flex-col lg:h-[calc(100vh-9rem)]">
    <div class="washi-tape washi-tape-sage"></div>
    <h3 class="font-display text-lg font-extrabold mb-3">💬 Obrolan room</h3>

    @php $terakhirId = $obrolan->last()?->id ?? 0; @endphp
    <div wire:key="obrolan-{{ $terakhirId }}" x-data x-init="$el.scrollTop = $el.scrollHeight"
         class="max-h-72 lg:max-h-none lg:flex-1 lg:min-h-0 overflow-y-auto space-y-2 pr-1" aria-live="polite">
        @forelse ($obrolan as $c)
            @php $p = $pemain->firstWhere('id', $c->pemain_id); $punyaku = $c->pemain_id === $saya->id; @endphp
            <div @class(['flex items-end gap-2', 'flex-row-reverse' => $punyaku])>
                @if ($p)@include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-7 h-7 text-sm'])@endif
                <div @class([
                    'max-w-[80%] rounded-2xl px-3 py-1.5 border-2 border-charcoal-900 text-sm',
                    'bg-sunset-500 text-white rounded-br-sm' => $punyaku,
                    'bg-cream-100 rounded-bl-sm' => ! $punyaku,
                ])>
                    @unless ($punyaku)<div class="text-[11px] font-extrabold text-sage-700">{{ $p?->nama }}</div>@endunless
                    <span class="font-semibold break-words">{{ $c->isi }}</span>
                    <span @class(['text-[10px] font-bold ml-1', 'text-white/70' => $punyaku, 'text-stone-400' => ! $punyaku])>{{ $c->created_at->format('H.i') }}</span>
                </div>
            </div>
        @empty
            <p class="text-sm font-semibold text-stone-500 text-center py-4">Belum ada obrolan. Mulai tuduh-tuduhan di sini 👀</p>
        @endforelse
    </div>

    <form x-data="{ teks: '', kirim: false }"
          @submit.prevent="if (! teks.trim() || kirim) return; kirim = true; $wire.kirimObrolan(teks).then(ok => { if (ok) teks = '' }).finally(() => kirim = false)"
          class="flex gap-2 mt-3">
        <input x-model="teks" type="text" maxlength="{{ \App\Models\GameObrolan::BATAS_HURUF }}" placeholder="Ketik pesan…" aria-label="Pesan obrolan" autocomplete="off"
               class="flex-1 min-w-0 rounded-full border-2 border-charcoal-900 bg-white px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-sunset-500">
        <button type="submit" :disabled="! teks.trim() || kirim" class="w-11 shrink-0 rounded-full bg-charcoal-900 text-white font-extrabold border-2 border-charcoal-900 hover:bg-sage-600 disabled:opacity-40" aria-label="Kirim">➤</button>
    </form>
</div>
