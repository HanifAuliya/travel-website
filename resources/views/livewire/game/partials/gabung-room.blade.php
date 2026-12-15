{{-- Kotak gabung ruangan pakai kode (dipakai di menu Game) --}}
<form wire:submit="gabung" class="relative bg-mustard-300 rounded-3xl p-6 sticker-box !transform-none rotate-1">
    <div class="washi-tape washi-tape-sage"></div>
    <h2 class="font-display text-2xl font-extrabold">🔑 Gabung Ruangan</h2>
    <p class="text-sm font-semibold mb-3">Punya kode dari temen? Masukin sini, gamenya ngikut ruangan.</p>
    <input type="text" wire:model="kodeGabung" maxlength="4" placeholder="ABCD" autocomplete="off" aria-label="Kode ruangan"
           class="w-full rounded-xl bg-white border-2 border-charcoal-900 px-3 py-3 text-2xl font-display font-extrabold tracking-[0.4em] text-center uppercase">
    @error('kodeGabung') <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror
    <button type="submit" class="w-full mt-3 px-5 py-2.5 rounded-xl bg-charcoal-900 text-white font-display font-extrabold">Masuk →</button>
</form>
