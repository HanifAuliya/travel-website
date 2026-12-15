{{-- Lobi: yang sudah masuk + tombol mulai (host) --}}
<div class="relative bg-cream-50 rounded-3xl p-6 sticker-box !transform-none">
    <div class="washi-tape washi-tape-sage"></div>
    <h2 class="font-display text-2xl font-extrabold">👋 Yang udah masuk ({{ $aktif->count() }})</h2>
    <div class="grid grid-cols-4 sm:grid-cols-8 gap-3 mt-5">
        @foreach ($aktif as $p)
            @php $k = $tokoh($p); @endphp
            <div wire:key="lobi-{{ $p->id }}" class="polaroid-card !p-1.5 !pb-2 text-center relative tempel-masuk {{ $miring[$loop->index % 5] }} {{ $p->online() ? '' : 'opacity-50 grayscale' }}" style="--i: {{ $loop->index }}">
                @if ($p->id === $room->host_id)<span class="absolute -top-3 -left-2 text-xl ayun" title="Host">👑</span>@endif
                @if ($k['foto'])
                    <img src="{{ $k['foto'] }}" alt="{{ $k['nama'] }}" class="w-full aspect-square object-cover rounded-sm">
                @else
                    <div class="w-full aspect-square rounded-sm bg-cream-200 flex items-center justify-center text-3xl">{{ $k['emoji'] }}</div>
                @endif
                <div class="font-hand text-lg leading-none mt-1 truncate">{{ $p->nama }}</div>
            </div>
        @endforeach
    </div>
    <div class="mt-7 text-center">
        @if ($host)
            <button type="button" wire:click="mulai" wire:loading.attr="disabled" @disabled($aktif->count() < $minPemain)
                    class="px-8 py-3.5 rounded-2xl bg-sunset-500 hover:bg-sunset-600 disabled:opacity-50 disabled:cursor-not-allowed text-white font-display font-extrabold text-lg sticker-box">
                🚀 Mulai {{ $namaGame }}
            </button>
            <p class="font-hand text-xl text-stone-500 mt-2">
                {{ $aktif->count() < $minPemain ? 'butuh ' . ($minPemain - $aktif->count()) . ' orang lagi' : 'udah bisa mulai, tunggu yang lain dulu kalau masih ada' }}
            </p>
        @else
            <p class="font-hand text-3xl text-charcoal-800 melayang">nunggu {{ $namaHost }} mulai… ⏳</p>
        @endif
    </div>
</div>
