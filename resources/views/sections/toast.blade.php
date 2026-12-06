{{-- ==================== TOAST NOTIFIKASI ==================== --}}
<div x-data="{ show: false, pesan: '', t: null }"
     @toast.window="pesan = $event.detail.pesan; show = true; clearTimeout(t); t = setTimeout(() => show = false, 2800)"
     x-cloak x-show="show" x-transition:enter-start="opacity-0 translate-y-6" x-transition:leave-end="opacity-0 translate-y-6"
     class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 transition-all duration-300 bg-charcoal-900 text-white px-5 py-3 rounded-2xl border-2 border-mustard-400 shadow-xl text-xs sm:text-sm font-bold flex items-center gap-2"
     role="status" aria-live="polite">
    <span>✨</span><span x-text="pesan"></span>
</div>
