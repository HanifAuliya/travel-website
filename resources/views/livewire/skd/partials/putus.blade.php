{{-- Pemain yang masih di room tapi HP-nya nggak nyambung. Host bisa "Lepas" karakternya kalau orangnya pindah HP/browser. --}}
@if ($putus->isNotEmpty())
    <div class="mt-5 mx-auto max-w-md rounded-2xl bg-[#FFE3DC] border-2 border-dashed border-charcoal-900 px-4 py-3 text-left">
        <div class="text-xs font-extrabold mb-2">📵 Lagi putus koneksi</div>
        <div class="space-y-1.5">
            @foreach ($putus as $p)
                <div wire:key="putus-{{ $p->id }}" class="flex items-center gap-2">
                    @include('livewire.skd.partials.avatar', ['k' => $tokoh($p), 'ukuran' => 'w-7 h-7 text-sm opacity-60 grayscale'])
                    <span class="flex-1 text-sm font-bold truncate">{{ $p->nama }}</span>
                    @if ($host)
                        <button type="button" wire:click="lepas({{ $p->id }})"
                                wire:confirm="Lepas karakter {{ $p->nama }}? Pakai ini kalau dia ganti HP/browser dan nggak bisa masuk lagi. Skornya tetap aman."
                                class="px-2.5 py-1 rounded-lg bg-white hover:bg-mustard-300 text-[11px] font-extrabold border-2 border-charcoal-900">🔓 Lepas</button>
                    @endif
                </div>
            @endforeach
        </div>
        <p class="text-[11px] font-bold text-stone-500 mt-2">
            {{ $host ? 'Nanti dia bisa masuk lagi pakai karakter yang sama.' : 'Kalau dia ganti HP, host bisa lepas karakternya.' }}
        </p>
    </div>
@endif
