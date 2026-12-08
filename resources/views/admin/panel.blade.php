<x-layouts.app title="Admin Geng — 8 Kepala, 1 Arah">
    <div x-data="{ menu: false }" @keydown.escape.window="menu = false" class="min-h-screen">
        {{-- Sidebar: tetap di kiri pada layar lebar, laci geser di HP/tablet --}}
        <div x-show="menu" x-cloak x-transition.opacity @click="menu = false" class="fixed inset-0 z-40 bg-charcoal-900/40 lg:hidden"></div>
        <aside :class="menu ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed inset-y-0 left-0 z-50 w-64 flex flex-col bg-charcoal-900 text-white border-r-2 border-charcoal-900 transition-transform duration-200">
            <div class="flex items-center justify-between gap-2 px-5 h-16 shrink-0 border-b border-white/10">
                <a href="{{ route('admin') }}" class="flex items-center gap-2 font-display font-extrabold">
                    <span class="w-8 h-8 rounded-lg bg-sunset-500 flex items-center justify-center">8</span> Admin Geng
                </a>
                <button type="button" @click="menu = false" class="lg:hidden w-8 h-8 rounded-lg bg-charcoal-800 font-extrabold" aria-label="Tutup menu">✕</button>
            </div>

            <nav class="flex-1 overflow-y-auto tanpa-scrollbar px-3 py-4 space-y-5" aria-label="Menu data">
                @foreach ($menu as $grup => $daftar)
                    <div>
                        <div class="text-[10px] font-extrabold tracking-widest text-white/45 mb-1.5 px-3">{{ strtoupper($grup) }}</div>
                        <div class="space-y-0.5">
                            @foreach ($daftar as $r)
                                <a href="{{ route('admin', $r['key']) }}" @if ($aktif === $r['key']) aria-current="page" @endif
                                   @class([
                                       'flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-bold transition-colors',
                                       'bg-mustard-400 text-charcoal-900 shadow-[2px_2px_0_#FF6B4A]' => $aktif === $r['key'],
                                       'text-white/80 hover:bg-white/10 hover:text-white' => $aktif !== $r['key'],
                                   ])>
                                    <span class="w-5 text-center">{{ $r['ikon'] }}</span> {{ $r['label'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            <div class="shrink-0 p-3 border-t border-white/10 grid grid-cols-2 gap-2 text-xs font-bold">
                <a href="{{ route('home') }}" target="_blank" class="px-3 py-2 rounded-lg bg-charcoal-800 hover:bg-sunset-500 text-center">Scrapbook ↗</a>
                <a href="{{ route('next-trip') }}" target="_blank" class="px-3 py-2 rounded-lg bg-charcoal-800 hover:bg-sunset-500 text-center">Next Trip ↗</a>
                <form method="POST" action="{{ route('logout') }}" class="col-span-2">
                    @csrf
                    <button type="submit" class="w-full px-3 py-2 rounded-lg bg-white/10 hover:bg-sunset-500">Keluar</button>
                </form>
            </div>
        </aside>

        {{-- Bilah atas khusus HP/tablet --}}
        <header class="lg:hidden sticky top-0 z-30 h-14 bg-charcoal-900 text-white flex items-center gap-3 px-4">
            <button type="button" @click="menu = true" class="w-9 h-9 rounded-lg bg-charcoal-800 font-extrabold" aria-label="Buka menu">☰</button>
            <span class="font-display font-extrabold">Admin Geng</span>
        </header>

        <main class="lg:pl-64 min-w-0">
            <div class="px-4 sm:px-6 xl:px-8 py-6 lg:py-8 max-w-[1920px]">
                @if ($komponen = \App\Admin\Resources::find($aktif)['komponen'])
                    <livewire:admin.struk-editor :mode="$komponen" :key="$aktif" />
                @else
                    <livewire:admin.kelola :resource="$aktif" :key="$aktif" />
                @endif
            </div>
        </main>
    </div>

    @include('sections.toast')
</x-layouts.app>
