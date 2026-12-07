// Video landing: dimuat setelah halaman selesai terbuka (tidak berebut dengan foto & skrip),
// hanya diputar saat terlihat di layar, plus tombol suara & layar penuh.
export default () => ({
    ready: false,
    muted: true,

    init() {
        const v = this.$refs.video;
        if (!v) return;

        // Mode hemat data: cukup foto saja.
        if (navigator.connection?.saveData) return;

        const mulai = () => {
            const amati = new IntersectionObserver(([e]) => {
                if (e.isIntersecting) {
                    if (!v.src) v.src = v.dataset.src;
                    v.play().catch(() => {});
                } else if (!v.paused) {
                    v.pause();
                }
            }, { threshold: 0.25 });
            amati.observe(v);
        };

        if (document.readyState === 'complete') setTimeout(mulai, 300);
        else window.addEventListener('load', () => setTimeout(mulai, 300), { once: true });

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
