{{-- Kabar room SKD (pojok kanan atas): siapa keluar / masuk / putus / nyambung lagi, plus pita kalau koneksi sendiri putus. --}}
<div x-data="kabarSkd()" @kabar-skd.window="tambah($event.detail.daftar)" @skd-koneksi.window="koneksi($event.detail.ok)">
    <div x-show="putus" x-cloak x-transition.opacity
         class="fixed top-0 inset-x-0 z-[60] bg-sunset-500 text-white text-center text-sm font-extrabold py-2 border-b-2 border-charcoal-900">
        📵 Koneksimu putus… nyoba nyambung lagi, jangan tutup halamannya ya
    </div>
    <div class="fixed top-24 right-3 sm:right-5 z-50 w-[min(18rem,calc(100vw-1.5rem))] space-y-2 pointer-events-none" aria-live="polite">
        <template x-for="k in daftar" :key="k.id">
            <div x-transition:enter="transition duration-300" x-transition:enter-start="opacity-0 translate-x-8 rotate-3"
                 x-transition:leave="transition duration-200" x-transition:leave-end="opacity-0 translate-x-8"
                 @click="buang(k.id)"
                 :class="{ 'bg-[#E3F0E6]': k.jenis === 'datang', 'bg-[#FFE3DC]': k.jenis === 'pergi', 'bg-mustard-300': k.jenis === 'info' }"
                 class="pointer-events-auto cursor-pointer px-3.5 py-2.5 rounded-xl border-2 border-charcoal-900 shadow-[3px_3px_0_#1E1E1E] text-sm font-extrabold text-charcoal-900 -rotate-1">
                <span x-text="k.teks"></span>
            </div>
        </template>
    </div>
</div>
