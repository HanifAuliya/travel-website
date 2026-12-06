// Malam Penghargaan: buka amplop + konfeti
const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export function tembakKonfeti(x, y) {
    if (reduceMotion()) return;
    const warna = ['#FF6B4A', '#F4B942', '#4A7C59', '#FAF7F2', '#F8CE73', '#FF856A'];
    for (let i = 0; i < 36; i++) {
        const k = document.createElement('span');
        k.className = 'konfeti';
        const sudut = Math.random() * Math.PI * 2;
        const jarak = 80 + Math.random() * 160;
        Object.assign(k.style, { left: `${x}px`, top: `${y}px`, background: warna[i % warna.length] });
        k.style.setProperty('--x', `${Math.cos(sudut) * jarak}px`);
        k.style.setProperty('--y', `${Math.sin(sudut) * jarak + 120 + Math.random() * 120}px`);
        k.style.setProperty('--r', `${Math.random() * 720 - 360}deg`);
        k.style.setProperty('--d', `${1 + Math.random() * 0.8}s`);
        document.body.appendChild(k);
        setTimeout(() => k.remove(), 2000);
    }
}

export default (jumlah) => ({
    opened: Array(jumlah).fill(false),

    get openCount() { return this.opened.filter(Boolean).length; },
    get allOpen() { return this.openCount === this.opened.length; },

    toggle(i, event) {
        this.opened[i] = !this.opened[i];
        if (this.opened[i]) {
            const r = event.currentTarget.getBoundingClientRect();
            const x = event.clientX || r.left + r.width / 2;
            const y = event.clientY || r.top + r.height / 3;
            tembakKonfeti(x, y);
        }
    },

    toggleAll() {
        const tutup = this.allOpen;
        const kartu = [...this.$root.querySelectorAll('.amplop')];
        this.opened.forEach((_, i) => setTimeout(() => {
            if (tutup) {
                this.opened[i] = false;
            } else if (!this.opened[i]) {
                this.opened[i] = true;
                const r = kartu[i].getBoundingClientRect();
                tembakKonfeti(r.left + r.width / 2, r.top + r.height / 3);
            }
        }, i * 160));
    },
});
