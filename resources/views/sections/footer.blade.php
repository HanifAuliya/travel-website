{{-- ==================== FOOTER SANTAI ==================== --}}
<footer class="bg-charcoal-900 text-cream-100 py-12 px-4 sm:px-8 border-t-2 border-charcoal-900">
    <div class="max-w-6xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-6 text-center sm:text-left">
        <div>
            <div class="flex items-center justify-center sm:justify-start gap-2 mb-1.5">
                <span class="w-7 h-7 rounded-lg bg-sunset-500 text-white font-display font-extrabold flex items-center justify-center text-sm">8</span>
                <span class="font-display font-extrabold text-lg tracking-tight text-white">{{ $settings['gang_name'] }}</span>
            </div>
            <p class="font-hand text-xl text-mustard-300">"{{ $settings['footer_quote'] }}"</p>
        </div>

        @php($h = request()->routeIs('home') ? '' : route('home'))
        <div class="flex flex-wrap items-center justify-center gap-4 text-xs font-bold">
            <a href="#top" class="px-3 py-1.5 rounded-lg bg-charcoal-800 hover:bg-sunset-500 transition-colors">↑ Ke Atas</a>
            <a href="{{ $h }}#squad" class="px-3 py-1.5 rounded-lg bg-charcoal-800 hover:bg-sunset-500 transition-colors">Squad ({{ $members->count() }})</a>
            <a href="{{ $h }}#recap" class="px-3 py-1.5 rounded-lg bg-charcoal-800 hover:bg-sunset-500 transition-colors">Galeri</a>
            <a href="{{ route('next-trip') }}" class="px-3 py-1.5 rounded-lg bg-charcoal-800 hover:bg-sunset-500 transition-colors">✈️ Next Trip</a>
            <a href="{{ route('admin') }}" class="px-3 py-1.5 rounded-lg bg-charcoal-800 hover:bg-sunset-500 transition-colors" title="Halaman admin geng">🛠️ Admin</a>
            <a href="{{ $h }}#bukutamu" class="px-3 py-1.5 rounded-lg bg-mustard-400 text-charcoal-900 hover:bg-mustard-300 transition-colors">✍️ Tulis Kenangan</a>
        </div>
    </div>
</footer>
