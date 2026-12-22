// Pindahan Rumah: tombol, daftar barang, skor, dan pesan di atas dunia 3D (mesinnya di pindahan3d.js, dimuat belakangan).
export default function pindahanRumah(cfg) {
    let dunia = null; // di luar data Alpine: objek three.js nggak boleh jadi reaktif
    let jam = null, tPesan = null, kotakStik = null, selesai = false, mentah = '', akhir = 0;
    const tekan = (e) => {
        if (! dunia || e.target.closest?.('input, textarea, [contenteditable]')) return;
        const k = e.key.toLowerCase();
        if (e.type === 'keydown' && k === ' ') { e.preventDefault(); if (! e.repeat) dunia.aksi(); return; }
        if (['w', 'a', 's', 'd', 'arrowup', 'arrowdown', 'arrowleft', 'arrowright'].includes(k)) {
            dunia.tombol[k] = e.type === 'keydown';
            if (k.startsWith('arrow')) e.preventDefault();
        }
    };
    const lepasSemua = () => dunia && Object.keys(dunia.tombol).forEach((k) => (dunia.tombol[k] = false));

    return {
        muat: true, gagal: false, fase: cfg.fase, sisa: 0, sasaran: '', bawa: false, kurang: 0, pesan: '', nada: 'info', stik: { x: 0, y: 0 },
        skor: { 1: 0, 2: 0 }, tim: cfg.tim, barang: {}, lawan: 0,

        async init() {
            jam = setInterval(() => { this.baca(); this.sisa = Math.max(0, Math.ceil((akhir - performance.now()) / 1000)); }, 200);
            this.baca();
            window.addEventListener('keydown', tekan);
            window.addEventListener('keyup', tekan);
            window.addEventListener('blur', lepasSemua);
            try {
                const { buatDunia } = await import('./pindahan3d');
                if (selesai) return;
                dunia = buatDunia(this.$refs.kanvas, cfg, {
                    keadaan: (st) => { this.skor = { 1: st[1].skor, 2: st[2].skor }; this.barang = st[this.tim].b; this.lawan = Object.values(st[3 - this.tim].b).filter((b) => b[5]).length; },
                    pesan: (teks, nada) => this.beri(teks, nada),
                    sasaran: (teks, bawa, kurang) => { this.sasaran = teks; this.bawa = bawa; this.kurang = kurang; },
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
            const el = document.getElementById('pindahan-status');
            if (! el || el.dataset.s === mentah) return;
            mentah = el.dataset.s;
            const st = JSON.parse(mentah), baru = performance.now() + st.sisa * 1000;
            if (this.fase === 'angkut' && akhir - baru > 5000) this.beri('Satu tim udah beres, buruan! ⏰', 'info');
            akhir = baru;
            if (this.fase === 'siap' && st.fase === 'angkut') this.beri('Mulai angkut! 💪', 'bagus');
            this.fase = st.fase;
        },
        beri(teks, nada = 'info') {
            this.pesan = '';
            clearTimeout(tPesan);
            this.$nextTick(() => { this.pesan = teks; this.nada = nada; });
            tPesan = setTimeout(() => (this.pesan = ''), 2400);
        },
        utuh(j) { return this.barang[j]?.[3] ?? 100; },
        terkirim(j) { return Boolean(this.barang[j]?.[5]); },
        aksi() { dunia?.aksi(); },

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
