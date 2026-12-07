<x-layouts.app title="Login Admin — 8 Kepala, 1 Arah">
    <main class="min-h-screen flex items-center justify-center px-4 py-16">
        <form method="POST" action="{{ route('login.kirim') }}" class="w-full max-w-sm bg-cream-50 rounded-3xl p-7 sticker-box relative">
            @csrf
            <div class="washi-tape washi-tape-sage"></div>
            <div class="text-center mb-6">
                <div class="w-12 h-12 mx-auto rounded-xl bg-sunset-500 text-white border-2 border-charcoal-900 flex items-center justify-center font-display font-extrabold text-2xl -rotate-3">8</div>
                <h1 class="font-display font-extrabold text-2xl mt-3">Admin Geng</h1>
                <p class="font-hand text-xl text-sage-700 font-bold">khusus yang pegang kunci~</p>
            </div>
            @php $input = 'w-full rounded-xl bg-white border-2 border-charcoal-900 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-sunset-500'; @endphp
            <label class="block text-xs font-extrabold mb-1" for="username">Email atau username</label>
            <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus autocomplete="username" autocapitalize="none" class="{{ $input }}">
            @error('username') <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror

            <label class="block text-xs font-extrabold mb-1 mt-4" for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" class="{{ $input }}">

            <label class="flex items-center gap-2 text-sm font-bold mt-4">
                <input type="checkbox" name="ingat" value="1" class="accent-sunset-500"> Ingat saya
            </label>

            <button type="submit" class="w-full mt-6 px-4 py-3 rounded-xl bg-charcoal-900 hover:bg-sunset-500 text-white font-display font-bold border-2 border-charcoal-900">Masuk</button>
            <a href="{{ route('home') }}" class="block text-center text-xs font-bold text-stone-500 mt-4 hover:text-sunset-600">← Balik ke scrapbook</a>
        </form>
    </main>
</x-layouts.app>
