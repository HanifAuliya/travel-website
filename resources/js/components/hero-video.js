// Video landing: tombol suara & layar penuh
export default () => ({
    ready: false,
    muted: true,

    init() {
        const v = this.$refs.video;
        if (!v) return;
        // Video bisa sudah mulai main sebelum Alpine siap
        if (!v.paused && v.readyState >= 2) this.ready = true;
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
