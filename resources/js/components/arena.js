// Tombol, stik, jam & pesan buat game lari-larian 3D (Wabah Bersin, Rebutan Kursi, Rebut Galon). Mesinnya arena3d.js, dimuat belakangan.
export default function arenaLari(cfg) {
    let dunia = null; // di luar data Alpine: objek three.js nggak boleh jadi reaktif
    let jam = null, tPesan = null, kotak = null, selesai = false, mentah = '', akhir = 0, penting = 0;
    const lepasSemua = () => dunia && Object.keys(dunia.tombol).forEach((k) => (dunia.tombol[k] = false));

    return {
        muat: true, gagal: false, fase: cfg.fase, sisa: 0, tombol: [], info: {}, pesan: '', nada: 'info', stik: { x: 0, y: 0 },

        async init() {
            this._tekan = (e) => {
                if (! dunia || e.target.closest?.('input, textarea, [contenteditable]')) return;
                const k = e.key.toLowerCase(), turun = e.type === 'keydown';
                if (turun && (k === ' ' || k === 'shift' || k === 'e')) {
                    // Habis ngeklik tombol lain ("Siap", 💬), fokusnya nyangkut di situ: lepas biar spasi tetap buat main. Popup yang kebuka dikecualikan.
                    if (k === ' ' && e.target.closest?.('button')) {
                        if (e.target.closest('.fixed.inset-0')) return;
                        e.target.closest('button').blur();
                    }
                    e.preventDefault();
                    if (! e.repeat) this.pencet(k === ' ' ? 0 : 1);
                }
                if (['w', 'a', 's', 'd', 'arrowup', 'arrowdown', 'arrowleft', 'arrowright'].includes(k)) {
                    dunia.tombol[k] = turun;
                    if (k.startsWith('arrow')) e.preventDefault();
                }
            };
            window.addEventListener('keydown', this._tekan);
            window.addEventListener('keyup', this._tekan);
            window.addEventListener('blur', lepasSemua);
            jam = setInterval(() => this.detak(), 100);
            this.baca();
            if (window.innerWidth < 1024) window.scrollTo({ top: this.$root.getBoundingClientRect().top + window.scrollY - 95 });
            try {
                const { buatDunia } = await import('./arena3d');
                if (selesai) return;
                dunia = buatDunia(this.$refs.kanvas, cfg, { pesan: (teks, nada) => this.beri(teks, nada), peta: this.$refs.peta });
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
            window.removeEventListener('keydown', this._tekan);
            window.removeEventListener('keyup', this._tekan);
            window.removeEventListener('blur', lepasSemua);
            dunia?.tutup();
            dunia = null;
        },
        detak() {
            this.baca();
            this.sisa = Math.max(0, Math.ceil((akhir - performance.now()) / 1000));
            if (! dunia) return;
            this.tombol = dunia.daftarTombol().map(({ teks, ikon, warna, aktif, sisa }) => ({ teks, ikon, warna, aktif: Boolean(aktif), sisa }));
            this.info = dunia.info();
        },
        baca() {
            const el = document.getElementById('arena-status');
            if (! el || el.dataset.s === mentah) return;
            mentah = el.dataset.s;
            const st = JSON.parse(mentah);
            akhir = performance.now() + st.sisa * 1000;
            this.fase = st.fase;
        },
        beri(teks, nada = 'info') {
            if (nada === 'info' && performance.now() < penting) return; // kabar buruk sendiri jangan ketimpa
            penting = nada === 'jelek' ? performance.now() + 1800 : 0;
            this.pesan = '';
            clearTimeout(tPesan);
            this.$nextTick(() => { this.pesan = teks; this.nada = nada; });
            tPesan = setTimeout(() => (this.pesan = ''), 2400);
        },
        pencet(i) { if (this.fase === 'main') dunia?.pencet(i); },

        stikMulai(e) {
            kotak = this.$refs.stik.getBoundingClientRect();
            e.target.setPointerCapture?.(e.pointerId);
            this.stikGerak(e);
        },
        stikGerak(e) {
            if (! kotak) return;
            let x = (e.clientX - kotak.left - kotak.width / 2) / (kotak.width / 2), y = (e.clientY - kotak.top - kotak.height / 2) / (kotak.height / 2);
            const p = Math.hypot(x, y);
            if (p > 1) { x /= p; y /= p; }
            this.stik = { x, y };
            if (dunia) { dunia.stik.x = p < 0.15 ? 0 : x; dunia.stik.y = p < 0.15 ? 0 : y; }
        },
        stikLepas() {
            kotak = null;
            this.stik = { x: 0, y: 0 };
            if (dunia) dunia.stik.x = dunia.stik.y = 0;
        },
    };
}
