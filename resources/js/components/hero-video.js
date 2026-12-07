// Video landing: poster (frame dari video) tampil seketika, videonya mulai dimuat begitu terlihat
// tanpa menghalangi halaman. Layar kecil memakai versi HP (480p) bila ada. Dijeda saat tidak terlihat.
export default () => ({
    ready: false,
    muted: true,

    init() {
        const v = this.$refs.video;
        if (!v) return;

        // Mode hemat data: cukup posternya saja.
        if (navigator.connection?.saveData) return;

        const sumber = () => (window.matchMedia('(max-width: 767px)').matches && v.dataset.srcHp) || v.dataset.src;

        const amati = new IntersectionObserver(([e]) => {
            if (e.isIntersecting) {
                if (!v.getAttribute('src')) {
                    v.src = sumber();
                    v.preload = 'auto';
                }
                v.play().catch(() => {});
            } else if (!v.paused) {
                v.pause();
            }
        }, { threshold: 0.25 });

        // Beri jeda sebentar supaya CSS, skrip & foto di atas layar dimuat duluan.
        const mulai = () => amati.observe(v);
        if ('requestIdleCallback' in window) requestIdleCallback(mulai, { timeout: 1200 });
        else setTimeout(mulai, 400);

        document.addEventListener('fullscreenchange', () => {
            if (!document.fullscreenElement && v.isConnected) v.controls = false;
        });
    },

    toggleSound() {
        const v = this.$refs.video;
        v.muted = !v.muted;
        this.muted = v.muted;
        if (!v.muted) v.play();
    },

    fullscreen() {
        const v = this.$refs.video;
        v.muted = false;
        this.muted = false;
        v.controls = true;
        (v.requestFullscreen || v.webkitRequestFullscreen || v.webkitEnterFullscreen)?.call(v);
    },
});
