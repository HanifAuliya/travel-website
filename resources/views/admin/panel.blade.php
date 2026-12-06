<x-layouts.app title="Admin Geng — 8 Kepala, 1 Arah">
    <header class="sticky top-0 z-40 bg-charcoal-900 text-white border-b-2 border-charcoal-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
            <a href="{{ route('admin') }}" class="flex items-center gap-2 font-display font-extrabold">
                <span class="w-8 h-8 rounded-lg bg-sunset-500 flex items-center justify-center">8</span> Admin Geng
            </a>
            <div class="flex items-center gap-2 text-xs font-bold">
                <a href="{{ route('home') }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-charcoal-800 hover:bg-sunset-500">Scrapbook ↗</a>
                <a href="{{ route('next-trip') }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-charcoal-800 hover:bg-sunset-500">Next Trip ↗</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-mustard-400 text-charcoal-900 hover:bg-mustard-300">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <nav class="lg:col-span-3 lg:sticky lg:top-20 space-y-5" x-data="{ buka: false }">
            <button type="button" @click="buka = !buka" class="lg:hidden w-full px-4 py-2.5 rounded-xl bg-white border-2 border-charcoal-900 font-bold text-sm text-left">☰ Menu data</button>
            <div :class="buka ? 'block' : 'hidden lg:block'" class="space-y-5">
                @foreach ($menu as $grup => $daftar)
                    <div>
                        <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-2 px-1">{{ strtoupper($grup) }}</div>
                        <div class="space-y-1">
                            @foreach ($daftar as $r)
                                <a href="{{ route('admin', $r['key']) }}"
                                   @class([
                                       'flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-bold border-2',
                                       'bg-charcoal-900 text-white border-charcoal-900' => $aktif === $r['key'],
                                       'border-transparent hover:border-charcoal-900 hover:bg-white' => $aktif !== $r['key'],
                                   ])>
                                    <span>{{ $r['ikon'] }}</span> {{ $r['label'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </nav>

        <main class="lg:col-span-9 min-w-0">
            @if ($komponen = \App\Admin\Resources::find($aktif)['komponen'])
                <livewire:admin.struk-editor :mode="$komponen" :key="$aktif" />
            @else
                <livewire:admin.kelola :resource="$aktif" :key="$aktif" />
            @endif
        </main>
    </div>

    @include('sections.toast')
</x-layouts.app>
