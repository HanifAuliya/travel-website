// Struk trip: animasi cetak + coretan tangan sejajar baris
const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export default () => ({
    mencetak: false,

    init() {
        this.posisikan();
        window.addEventListener('resize', () => this.posisikan());
        window.addEventListener('load', () => this.posisikan());
        document.fonts?.ready.then(() => this.posisikan());

        const obs = new IntersectionObserver((entries) => {
            if (entries.some((e) => e.isIntersecting)) {
                this.cetak();
                obs.disconnect();
            }
        }, { threshold: 0.25 });
        obs.observe(this.$refs.printer);
    },

    cetak() {
        const kertas = this.$refs.kertas;
        if (reduceMotion()) {
            kertas.classList.add('instan');
            return;
        }
        kertas.classList.remove('tercetak', 'instan');
        void kertas.offsetWidth;
        this.mencetak = true;
        kertas.classList.add('tercetak');
        setTimeout(() => (this.mencetak = false), 3200);
    },

    posisikan() {
        const kertas = this.$refs.kertas;
        this.$root.querySelectorAll('.anotasi').forEach((el) => {
            const baris = kertas.querySelector(`[data-baris="${el.dataset.target}"]`);
            if (!baris) {
                el.style.display = 'none';
                return;
            }
            const wadah = el.parentElement.getBoundingClientRect();
            const b = baris.getBoundingClientRect();
            const dalamKertas = b.top - kertas.getBoundingClientRect().top;
            const wadahKertas = kertas.parentElement.getBoundingClientRect().top - wadah.top;
            el.style.top = `${wadahKertas + dalamKertas + b.height / 2 - el.offsetHeight / 2}px`;
        });
    },
});
