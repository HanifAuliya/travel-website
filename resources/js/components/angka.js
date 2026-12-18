// Angka 0,8: pemilih angka (pilih) & urutan animasi pembukaan hasil (buka).

const bunyi = (frek, lama = 0.12, jenis = 'sine', kuat = 0.06) => {
    try {
        const ac = (window.__acAngka ??= new (window.AudioContext || window.webkitAudioContext)());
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

export function angkaPilih({ sisa, total, awal }) {
    return {
        angka: awal ?? 50, sisa, total, terkunci: awal !== null, kirim: false, t: null,
        init() {
            this.t = setInterval(() => {
                this.sisa = Math.max(0, this.sisa - 1);
                if (this.sisa <= 10 && this.sisa > 0) bunyi(880, 0.06, 'square', 0.03);
            }, 1000);
        },
        destroy() { clearInterval(this.t); },
        geser(d) {
            this.angka = Math.max(0, Math.min(100, Number(this.angka) + d));
            this.terkunci = false;
            bunyi(500 + this.angka * 4, 0.04, 'triangle', 0.03);
        },
        get lingkar() { return 2 * Math.PI * 54 * (1 - this.sisa / this.total); },
        async kunci() {
            this.kirim = true;
            bunyi(220, 0.25, 'sawtooth', 0.05);
            await this.$wire.aksi('pilih', Number(this.angka));
            this.kirim = false;
            this.terkunci = true;
        },
    };
}

// Jadwal animasi (ms sejak fase buka mulai). Yang masuk telat langsung lompat ke bagian yang sedang jalan.
export function angkaBuka({ lewat, n, rata, target, adaKeluar, adaAturan }) {
    const buka = (i) => 700 + i * 550;
    const tRata = buka(n) + 300;
    const tTarget = tRata + 1500;
    const tVonis = tTarget + 1700;
    const tKeluar = tVonis + 1400;
    const tAturan = tKeluar + (adaKeluar ? 1500 : 0);
    return {
        t: lewat, mulai: performance.now() - lewat, raf: null, dibunyikan: {},
        init() {
            const jalan = () => {
                this.t = performance.now() - this.mulai;
                this.efek();
                if (this.t < tAturan + 2000) this.raf = requestAnimationFrame(jalan);
            };
            jalan();
        },
        destroy() { cancelAnimationFrame(this.raf); },
        sekali(k, fn) {
            if (this.dibunyikan[k] || this.t - this.tanda(k) > 400) {
                this.dibunyikan[k] = true;
                return;
            }
            this.dibunyikan[k] = true;
            fn();
        },
        tanda(k) { return { r: tRata, g: tTarget, v: tVonis, k: tKeluar, a: tAturan }[k] ?? buka(Number(k)); },
        efek() {
            for (let i = 0; i < n; i++) if (this.t >= buka(i)) this.sekali(String(i), () => bunyi(300 + i * 60, 0.15, 'triangle'));
            if (this.t >= tTarget) this.sekali('g', () => { bunyi(523, 0.2); setTimeout(() => bunyi(784, 0.35), 150); });
            if (this.t >= tVonis) this.sekali('v', () => {
                bunyi(1046, 0.4, 'triangle', 0.07);
                const m = this.$root.querySelector('[data-menang]');
                if (m && window.tembakKonfeti) { const r = m.getBoundingClientRect(); window.tembakKonfeti(r.left + r.width / 2, r.top + r.height / 2); }
            });
            if (adaKeluar && this.t >= tKeluar) this.sekali('k', () => bunyi(90, 0.6, 'sawtooth', 0.08));
            if (adaAturan && this.t >= tAturan) this.sekali('a', () => bunyi(150, 0.5, 'square', 0.05));
        },
        sudah(i) { return this.t >= buka(i); },
        get rataTampil() { return this.naik(rata, tRata, 1100); },
        get targetTampil() { return this.naik(target, tTarget, 1300); },
        naik(nilai, mulai, lama) {
            const p = Math.min(1, Math.max(0, (this.t - mulai) / lama));
            return (nilai * (1 - Math.pow(1 - p, 3))).toFixed(2).replace('.', ',');
        },
        get fRata() { return this.t >= tRata; },
        get fTarget() { return this.t >= tTarget; },
        get fVonis() { return this.t >= tVonis; },
        get fKeluar() { return this.t >= tKeluar; },
        get fAturan() { return this.t >= tAturan; },
    };
}
