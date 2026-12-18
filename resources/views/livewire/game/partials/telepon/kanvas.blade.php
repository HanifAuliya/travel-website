{{-- Kanvas gambar Telepon Rusak (dikelola Alpine teleponIsi) --}}
<div class="select-none">
    <canvas x-ref="kanvas" width="800" height="600"
            class="block w-full max-w-xl mx-auto aspect-[4/3] rounded-2xl bg-white border-2 border-charcoal-900 touch-none cursor-crosshair"
            @pointerdown="mulaiGores($event)" @pointermove="gores($event)" @pointerup="akhiriGores()" @pointercancel="akhiriGores()" @pointerleave="akhiriGores()"></canvas>
    <div class="max-w-xl mx-auto mt-3 flex flex-wrap items-center justify-center gap-2">
        <template x-for="w in warnaList" :key="w">
            <button type="button" @click="warna = w; hapus = false" :style="'background:' + w" :aria-label="'Warna ' + w"
                    :class="warna === w && ! hapus ? 'ring-4 ring-sunset-500 scale-110' : ''" class="w-8 h-8 rounded-full border-2 border-charcoal-900 transition"></button>
        </template>
        <span class="w-px h-7 bg-charcoal-900/30 mx-1"></span>
        <template x-for="u in [4, 10, 22]" :key="u">
            <button type="button" @click="tebal = u" :class="tebal === u ? 'bg-mustard-300' : 'bg-white'" class="w-9 h-9 rounded-xl border-2 border-charcoal-900 grid place-items-center" :aria-label="'Tebal ' + u">
                <span class="rounded-full bg-charcoal-900" :style="`width:${u / 1.6 + 2}px;height:${u / 1.6 + 2}px`"></span>
            </button>
        </template>
        <button type="button" @click="hapus = ! hapus" :class="hapus ? 'bg-mustard-300' : 'bg-white'" class="px-3 h-9 rounded-xl border-2 border-charcoal-900 text-sm font-extrabold">🧽 Hapus</button>
        <button type="button" @click="urung()" class="px-3 h-9 rounded-xl bg-white border-2 border-charcoal-900 text-sm font-extrabold">↩️</button>
        <button type="button" @click="bersihkan()" class="px-3 h-9 rounded-xl bg-white border-2 border-charcoal-900 text-sm font-extrabold">🗑️</button>
    </div>
    <div class="text-center mt-3">
        <button type="button" @click="kirim()" :disabled="terkirim" class="px-8 py-3 rounded-2xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-extrabold text-lg sticker-box disabled:opacity-50">Kirim gambar ➜</button>
        <p class="font-hand text-lg text-stone-500 mt-1">nggak perlu bagus, yang penting nyampe 😆 · dikirim otomatis pas waktu habis</p>
    </div>
</div>
