// Mayoritas Kalah: pilih salah satu dari 2 pilihan (pilih) & animasi pembukaan hasil (buka).

const bunyi = (frek, lama = 0.12, jenis = 'sine', kuat = 0.06) => {
    try {
        const ac = (window.__acMinor ??= new (window.AudioContext || window.webkitAudioContext)());
        const o = ac.createOscillator();
        const g = ac.createGain();
        o.type = jenis;
        o.frequency.value = frek;
        g.gain.setValueAtTime(kuat, ac.currentTime);
        g.gain.exponentialRampToValueAtTime(0.0001, ac.currentTime + lama);
        o.connect(g).connect(ac.destination);
        o.start();
        o.stop(ac.currentTime + lama);
    } catch { /* tanpa suara */ }
};

export function minorPilih({ sisa, total, awal }) {
    return {
        pilih: awal, sisa, total, kirim: false, t: null,
        init() {
            this.t = setInterval(() => {
                this.sisa = Math.max(0, this.sisa - 1);
                if (this.sisa <= 5 && this.sisa > 0) bunyi(880, 0.06, 'square', 0.03);
            }, 1000);
        },
        destroy() { clearInterval(this.t); },
        get lebar() { return Math.max(0, (this.sisa / this.total) * 100); },
        async ambil(i) {
            if (this.kirim || this.sisa === 0) return;
            this.pilih = i;
            this.kirim = true;
            bunyi(i === 0 ? 440 : 587, 0.15, 'triangle', 0.06);
            navigator.vibrate?.(20);
            await this.$wire.aksi('pilih', i);
            this.kirim = false;
        },
    };
}

// Jadwal animasi (ms sejak fase buka mulai). Yang masuk telat langsung lompat ke bagian yang sedang jalan.
export function minorBuka({ lewat, n, jumlah, adaMinor }) {
    const jatuh = (i) => 900 + i * 380;
    const tHitung = jatuh(n) + 200;
    const tVonis = tHitung + 1400;
    const tPoin = tVonis + 700;
    return {
        t: lewat, mulai: performance.now() - lewat, raf: null, dibunyikan: {},
        init() {
            const jalan = () => {
                this.t = performance.now() - this.mulai;
                this.efek();
                if (this.t < tPoin + 2000) this.raf = requestAnimationFrame(jalan);
            };
            jalan();
        },
        destroy() { cancelAnimationFrame(this.raf); },
        sekali(k, mulai, fn) {
            if (this.dibunyikan[k]) return;
            this.dibunyikan[k] = true;
            if (this.t - mulai < 400) fn();
        },
        efek() {
            for (let i = 0; i < n; i++) if (this.t >= jatuh(i)) this.sekali('j' + i, jatuh(i), () => bunyi(260 + i * 45, 0.12, 'triangle'));
            if (this.t >= tVonis) this.sekali('v', tVonis, () => {
                if (adaMinor) {
                    [523, 659, 784, 1046].forEach((f, k) => setTimeout(() => bunyi(f, 0.22, 'triangle', 0.06), k * 90));
                    const m = this.$root.querySelector('[data-minor]');
                    if (m && window.tembakKonfeti) { const r = m.getBoundingClientRect(); window.tembakKonfeti(r.left + r.width / 2, r.top + 40); }
                } else {
                    bunyi(196, 0.5, 'sawtooth', 0.05);
                }
            });
            if (this.t >= tPoin) this.sekali('p', tPoin, () => bunyi(1318, 0.18, 'sine', 0.05));
        },
        sudah(i) { return this.t >= jatuh(i); },
        angka(sisi) {
            const p = Math.min(1, Math.max(0, (this.t - tHitung) / 900));
            return Math.round(jumlah[sisi] * (1 - Math.pow(1 - p, 3)));
        },
        persen(sisi) {
            const total = jumlah[0] + jumlah[1];
            if (!total || this.t < tHitung) return 0;
            const p = Math.min(1, (this.t - tHitung) / 900);
            return (jumlah[sisi] / total) * 100 * (1 - Math.pow(1 - p, 3));
        },
        get fHitung() { return this.t >= tHitung; },
        get fVonis() { return this.t >= tVonis; },
        get fPoin() { return this.t >= tPoin; },
    };
}
