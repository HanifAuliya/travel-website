// Dapur Kacau: tombol, kartu pesanan, skor, dan pesan di atas dunia 3D (mesinnya di dapur3d.js, dimuat belakangan).
export default function dapurKacau(cfg) {
    let dunia = null; // di luar data Alpine: objek three.js nggak boleh jadi reaktif
    let jam = null, tPesan = null, kotakStik = null, selesai = false, aku = null, mentah = '', akhir = 0, selisih = 0, ngebutLagi = 0;
    const tekan = (e) => {
        if (! dunia || e.target.closest?.('input, textarea, [contenteditable]')) return;
        const k = e.key.toLowerCase();
        if (e.type === 'keydown' && k === ' ') { e.preventDefault(); if (! e.repeat) dunia.aksi(); return; }
        if (e.type === 'keydown' && k === 'shift' && ! e.repeat) aku.ngebut();
        if (['w', 'a', 's', 'd', 'arrowup', 'arrowdown', 'arrowleft', 'arrowright'].includes(k)) {
            dunia.tombol[k] = e.type === 'keydown';
            if (k.startsWith('arrow')) e.preventDefault();
        }
    };
    const lepasSemua = () => dunia && Object.keys(dunia.tombol).forEach((k) => (dunia.tombol[k] = false));

    return {
        muat: true, gagal: false, fase: cfg.fase, sisa: 0, sasaran: '', pesan: '', nada: 'info', stik: { x: 0, y: 0 }, jeda: 0,
        antri: [], skor: { 1: 0, 2: 0 }, tim: cfg.orang[cfg.saya].tim, detik: 0,

        async init() {
            aku = this;
            jam = setInterval(() => {
                this.baca();
                this.sisa = Math.max(0, Math.ceil((akhir - performance.now()) / 1000));
                this.jeda = Math.max(0, Math.ceil((ngebutLagi - performance.now()) / 1000));
                this.detik = performance.now() / 1000 + selisih;
            }, 200);
            this.baca();
            window.addEventListener('keydown', tekan);
            window.addEventListener('keyup', tekan);
            window.addEventListener('blur', lepasSemua);
            try {
                const { buatDunia } = await import('./dapur3d');
                if (selesai) return;
                dunia = buatDunia(this.$refs.kanvas, cfg, {
                    keadaan: (st, beda) => { selisih = beda; this.detik = performance.now() / 1000 + beda; this.antri = st.t[this.tim].antri; this.skor = { 1: st.t[1].skor, 2: st.t[2].skor }; },
                    pesan: (teks, nada) => this.beri(teks, nada),
                    sasaran: (teks) => (this.sasaran = teks),
                });
            } catch (e) {
                console.error(e);
                this.gagal = true;
            }
            this.muat = false;
        },
        destroy() {
            selesai = true;
            clearInterval(jam);
            clearTimeout(tPesan);
            window.removeEventListener('keydown', tekan);
            window.removeEventListener('keyup', tekan);
            window.removeEventListener('blur', lepasSemua);
            dunia?.tutup();
            dunia = null;
        },
        baca() {
            const el = document.getElementById('dapur-status');
            if (! el || el.dataset.s === mentah) return;
            mentah = el.dataset.s;
            const st = JSON.parse(mentah);
            akhir = performance.now() + st.sisa * 1000;
            if (this.fase === 'siap' && st.fase === 'masak') this.beri('Buka! Ayo masak! 🍳', 'bagus');
            this.fase = st.fase;
        },
        beri(teks, nada = 'info') {
            this.pesan = '';
            clearTimeout(tPesan);
            this.$nextTick(() => { this.pesan = teks; this.nada = nada; });
            tPesan = setTimeout(() => (this.pesan = ''), 2200);
        },
        menu(k) { return cfg.menu[k]; },
        cfgIkon(j) { return cfg.bahan[j][1]; },
        /** Cara menyiapkan satu bahan: 🔪 potong, 🔥 masak */
        cara(j) { return (cfg.bahan[j][2] ? '🔪' : '') + (cfg.bahan[j][3] ? '🔥' : ''); },
        umur(lahir) { return Math.max(0, Math.min(1, 1 - (this.detik - lahir) / cfg.lama)); },
        aksi() { dunia?.aksi(); },
        ngebut() { if (performance.now() >= ngebutLagi && dunia?.ngebut()) ngebutLagi = performance.now() + 2000; },

        stikMulai(e) { kotakStik = this.$refs.stik.getBoundingClientRect(); e.target.setPointerCapture?.(e.pointerId); this.stikGerak(e); },
        stikGerak(e) {
            if (! kotakStik) return;
            const r = kotakStik;
            let x = (e.clientX - r.left - r.width / 2) / (r.width / 2), y = (e.clientY - r.top - r.height / 2) / (r.height / 2);
            const p = Math.hypot(x, y);
            if (p > 1) { x /= p; y /= p; }
            this.stik = { x, y };
            if (dunia) { dunia.stik.x = p < 0.15 ? 0 : x; dunia.stik.y = p < 0.15 ? 0 : y; }
        },
        stikLepas() { kotakStik = null; this.stik = { x: 0, y: 0 }; if (dunia) dunia.stik.x = dunia.stik.y = 0; },
    };
}
