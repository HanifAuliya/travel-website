// Jangan Ketahuan Bos: tombol tahan, tirai bos, dan pesan di atas kantor 3D (mesinnya di bos3d.js, dimuat belakangan).
export default function ketahuanBos(cfg) {
    let dunia = null; // di luar data Alpine: objek three.js nggak boleh jadi reaktif
    let jam = null, tPesan = null, tKilat = null, selesai = false, mentah = '', akhir = 0, penting = 0;
    const kunci = Object.keys(cfg.sayaBos ? cfg.gerak : cfg.santai);
    const diKetik = (e) => e.target.closest?.('input, textarea, [contenteditable]');

    return {
        muat: true, gagal: false, fase: cfg.fase, sisa: 0, mode: 'aman', dekat: false, pesan: '', nada: 'info', aktif: null, kedip: false,
        bank: 0, tangkap: 0, berisik: 0, dimarahi: 0, tunggu: {},

        async init() {
            this._tekan = (e) => {
                if (! dunia || diKetik(e)) return;
                const i = ['1', '2', '3'].indexOf(e.key);
                if (i >= 0 && ! e.repeat) { e.preventDefault(); cfg.sayaBos ? this.gerak(kunci[i]) : this.mulai(kunci[i]); }
                if (e.key === ' ' && ! e.repeat && ! e.target.closest?.('.fixed.inset-0')) { e.preventDefault(); e.target.closest?.('button')?.blur(); if (! cfg.sayaBos) this.lempar(); else this.gerak('tengok'); }
            };
            this._lepas = (e) => { if (! cfg.sayaBos && ['1', '2', '3'].includes(e.key) && (kunci[Number(e.key) - 1] === this.aktif || ! this.aktif)) this.lepas(); };
            this._buyar = () => ! cfg.sayaBos && this.lepas();
            window.addEventListener('keydown', this._tekan);
            window.addEventListener('keyup', this._lepas);
            window.addEventListener('blur', this._buyar);
            jam = setInterval(() => this.detak(), 100);
            this.baca();
            // HP: geser biar panggungnya pas di layar & tombol chat nggak nutupin tombol main
            if (window.innerWidth < 1024) window.scrollTo({ top: this.$root.getBoundingClientRect().top + window.scrollY - 95 });
            try {
                const { buatDunia } = await import('./bos3d');
                if (selesai) return;
                dunia = buatDunia(this.$refs.kanvas, cfg, {
                    keadaan: (k) => { this.bank = k.bank; this.tangkap = k.tangkap; this.berisik = k.berisik; this._siap = k.siap; this._marah = k.marah; },
                    dekat: (d) => (this.dekat = d), // bos lagi di mejanya (kamera dekat)
                    tatap: (mode) => (this.mode = mode),
                    pesan: (teks, nada) => this.beri(teks, nada),
                    ketahuan: (saya) => { if (! saya) return; this.aktif = null; this.kedip = true; clearTimeout(tKilat); tKilat = setTimeout(() => (this.kedip = false), 700); },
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
            clearTimeout(tKilat);
            window.removeEventListener('keydown', this._tekan);
            window.removeEventListener('keyup', this._lepas);
            window.removeEventListener('blur', this._buyar);
            dunia?.tutup();
            dunia = null;
        },
        detak() {
            this.baca();
            this.sisa = Math.max(0, Math.ceil((akhir - performance.now()) / 1000));
            if (! dunia) return;
            const kini = dunia.kini(), tunggu = {};
            for (const [k, v] of Object.entries(this._siap ?? {})) tunggu[k] = Math.max(0, Math.ceil(v - kini));
            this.tunggu = tunggu;
            this.dimarahi = Math.max(0, Math.ceil((this._marah ?? 0) - kini));
        },
        baca() {
            const el = document.getElementById('bos-status');
            if (! el || el.dataset.s === mentah) return;
            mentah = el.dataset.s;
            const st = JSON.parse(mentah);
            akhir = performance.now() + st.sisa * 1000;
            if (this.fase === 'siap' && st.fase === 'kerja') this.beri(cfg.sayaBos ? 'Awasi mereka! 😤' : 'Jam kerja mulai… santai dulu 😎', 'bagus');
            this.fase = st.fase;
        },
        beri(teks, nada = 'info') {
            // Kabar buruk sendiri jangan ketimpa berita orang lain
            if (nada === 'info' && performance.now() < penting) return;
            penting = nada === 'jelek' ? performance.now() + 1800 : 0;
            this.pesan = '';
            clearTimeout(tPesan);
            this.$nextTick(() => { this.pesan = teks; this.nada = nada; });
            tPesan = setTimeout(() => (this.pesan = ''), 2200);
        },

        mulai(k, e) {
            if (e) e.target.setPointerCapture?.(e.pointerId);
            if (! dunia || this.fase !== 'kerja') return;
            dunia.santai(k);
            this.aktif = dunia.tahan();
        },
        lepas() { dunia?.lepasTombol(); this.aktif = null; },
        lempar() { if (dunia && this.fase === 'kerja' && ! this.tunggu.lempar && ! this.dimarahi) dunia.aksi('lempar'); },
        gerak(k) { if (dunia && this.fase === 'kerja' && ! this.tunggu[k]) dunia.aksi(k); },
    };
}
