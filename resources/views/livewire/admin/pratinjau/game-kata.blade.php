{{-- Pratinjau bank kata game: Penyusup tampil berpasangan, Tebak Gaya satu kata --}}
<div class="bg-white/80 rounded-2xl sticker-box p-5">
    <div class="text-[10px] font-extrabold tracking-widest text-stone-500 mb-3">🎮 BANK KATA GAME</div>
    <div class="flex flex-wrap gap-2">
        <template x-for="(it, i) in daftar" :key="it.id">
            <span class="px-3 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-sm font-bold" :class="[sorot(it), ! on(it, 'aktif') && 'opacity-40 line-through']">
                <span x-text="t(it, 'jenis', 'penyusup') === 'gaya' ? '🎭' : '🕵️'"></span>
                <span x-text="t(it, 'kata', 'Kata')"></span>
                <template x-if="t(it, 'jenis', 'penyusup') !== 'gaya'">
                    <span class="text-stone-500">vs <span x-text="t(it, 'kata_lain', 'pasangannya')"></span></span>
                </template>
            </span>
        </template>
    </div>
    <p x-show="! daftar.length" class="text-sm text-stone-500 text-center">Belum ada kata.</p>
</div>
