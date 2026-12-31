// Stop di 10 (stopMain), Tebak Harga (hargaTebak), dan pembukaan hasil keduanya (bukaUrut).

const acak = (a, b) => a + Math.random() * (b - a);

export function stopMain({ lewat, jeda, target, gangguan, hilang, batas, sudah, ikut }) {
    const mulai = performance.now() - lewat + jeda * 1000;
    let t = null, ngaco = '', nNgaco = 0, detak = 0;
    const tekan = (e) => { if (e.code === 'Space' && ! e.repeat && ! e.target.closest?.('input, textarea, button')) { e.preventDefault(); aku.stop(); } };
    let aku;
    return {
        detik: -jeda, sudah, ikut, gagal: false, kunci: null, sx: 0, denyut: false, lewatan: [],
        init() {
            aku = this;
            if (gangguan === 'ramai') this.lewatan = Array.from({ length: 16 }, (_, i) => ({ i, e: ['🐔', '🛵', '🎈', '🍜', '👻', '🐈', '🦆', '🍉'][i % 8], y: acak(2, 82), d: acak(2.4, 5), m: hilang + acak(-0.3, target - hilang), kiri: i % 2 }));
            t = setInterval(() => this.jalan(), 40);
            window.addEventListener('keydown', tekan);
        },
        destroy() { clearInterval(t); window.removeEventListener('keydown', tekan); },
        jalan() {
            this.detik = (performance.now() - mulai) / 1000;
            if (! this.ganggu) return;
            if (gangguan === 'lari' && ! this.sudah) this.sx = Math.sin(this.detik * 1.9) * 0.62 + Math.sin(this.detik * 3.1) * 0.38;
            if (gangguan === 'detak' && this.detik > detak) { this.denyut = ! this.denyut; detak = this.detik + acak(0.28, 0.95); }
        },
        get ganggu() { return this.detik >= hilang && ! this.sudah; },
        get fase() { return this.detik < 0 ? 'siap' : this.sudah ? 'kunci' : this.detik > batas ? 'telat' : 'jalan'; },
        get angka() {
            const d = this.detik;
            if (d < hilang) return Math.max(0, d).toFixed(1).replace('.', ',');
            const bohong = { cepat: hilang + (d - hilang) * 1.45, lambat: hilang + (d - hilang) * 0.62 }[gangguan];
            if (bohong) return bohong.toFixed(1).replace('.', ',');
            if (gangguan === 'acak') { if (d > nNgaco) { ngaco = acak(1, 19).toFixed(1).replace('.', ','); nNgaco = d + 0.3; } return ngaco; }
            return '?';
        },
        lewatKah(o) { return this.detik >= o.m && this.detik < o.m + o.d && ! this.sudah; },
        async stop() {
            const ms = Math.round(performance.now() - mulai);
            if (this.sudah || ! this.ikut || ms < 300 || ms > batas * 1000) return;
            this.sudah = true;
            navigator.vibrate?.(35);
            for (let i = 0; i < 4; i++) {
                try { await this.$wire.aksi('stop', ms); return; } catch { await new Promise((r) => setTimeout(r, 600)); }
            }
            this.gagal = true;
        },
    };
}

export function hargaTebak({ sisa, total, awal }) {
    let t = null;
    const rapi = (n) => (n ? Number(n).toLocaleString('id-ID') : '');
    return {
        sisa, total, isi: rapi(awal), terkunci: awal, sibuk: false,
        init() { t = setInterval(() => (this.sisa = Math.max(0, this.sisa - 1)), 1000); },
        destroy() { clearInterval(t); },
        get lebar() { return (this.sisa / this.total) * 100; },
        get nilai() { return Number(this.isi.replace(/\D/g, '')) || 0; },
        ketik(e) { this.isi = e.target.value = rapi(e.target.value.replace(/\D/g, '').slice(0, 9)); },
        tambah(n) { this.isi = rapi(Math.min(999999999, this.nilai + n)); },
        async kirim() {
            if (this.sibuk || ! this.nilai || this.sisa === 0 || this.nilai === this.terkunci) return;
            const n = this.nilai;
            this.sibuk = true;
            navigator.vibrate?.(20);
            try { await this.$wire.aksi('tebak', n); this.terkunci = n; } finally { this.sibuk = false; }
        },
    };
}

// Hasil dibuka dari yang paling jauh ke yang paling dekat. Yang telat buka langsung lompat ke bagian yang lagi jalan.
export function bukaUrut({ lewat, n, tunda = 700, harga = 0 }) {
    const mulai = performance.now() - lewat, buka = (i) => tunda + (n - 1 - i) * 450, tPoin = tunda + n * 450 + 250;
    let t = null, pesta = false;
    return {
        kini: lewat,
        init() {
            t = setInterval(() => {
                this.kini = performance.now() - mulai;
                if (! this.poin || pesta) return;
                pesta = true;
                clearInterval(t);
                const el = this.$root.querySelector('[data-juara]');
                if (el && this.kini < tPoin + 1500) { const r = el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + r.height / 2); }
            }, 50);
        },
        destroy() { clearInterval(t); },
        sudah(i) { return this.kini >= buka(i); },
        get poin() { return this.kini >= tPoin; },
        // angka harganya muter dulu, berhenti sebelum tebakan dibuka
        get harga() { const p = Math.min(1, Math.max(0, (this.kini - 300) / (tunda - 900))); return 'Rp' + Math.round(p < 1 ? harga * (1 - (1 - p) ** 3) : harga).toLocaleString('id-ID'); },
    };
}
