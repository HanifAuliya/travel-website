// Petak Umpet Kantor: tombol, hitung mundur, dan pesan di atas dunia 3D. Mesin 3D-nya di umpet3d.js (dimuat belakangan).
// Keadaan ronde dibaca dari #umpet-status yang dirender ulang Livewire.

export default function petakUmpet(cfg) {
    let dunia = null; // di luar data Alpine: objek three.js nggak boleh jadi reaktif
    let mentah = '';
    let akhir = 0;
    let jam = null;
    let tPesan = null;
    let kotakStik = null;
    let selesai = false;
    let aku = null;
    let batasUbah = 0; // detik ke berapa (sejak mulai dicari) samaran berikutnya berubah
    let kaburLagi = 0;
    let tebakLagi = 0;
    const tekan = (e) => {
        if (! dunia || e.target.closest?.('input, textarea, [contenteditable]')) return;
        const k = e.key.toLowerCase();
        if (e.type === 'keydown' && k === ' ') { e.preventDefault(); if (! e.repeat) aku.pencari ? aku.tebak() : aku.kabur(); return; }
        if (e.type === 'keydown' && k === 'r' && ! e.repeat) dunia.putar();
        if (['w', 'a', 's', 'd', 'arrowup', 'arrowdown', 'arrowleft', 'arrowright'].includes(k)) {
            dunia.tombol[k] = e.type === 'keydown';
            if (k.startsWith('arrow')) e.preventDefault();
        }
    };
    const lepasSemua = () => dunia && Object.keys(dunia.tombol).forEach((k) => (dunia.tombol[k] = false));

    return {
        muat: true, gagal: false, fase: cfg.fase, sisa: 0, samar: cfg.samar, jedaTebak: 0, berikut: '', ubah: 0, jedaKabur: 0, ketemu: false, tersisa: 0,
        sasaran: null, pesan: '', nadaPesan: 'info', stik: { x: 0, y: 0 }, pencari: cfg.pencari.includes(cfg.saya),

        async init() {
            aku = this;
            jam = setInterval(() => {
                this.baca();
                const sisa = (akhir - performance.now()) / 1000;
                this.sisa = Math.max(0, Math.ceil(sisa));
                this.ubah = batasUbah && batasUbah < cfg.waktuCari ? Math.max(0, Math.ceil(sisa - (cfg.waktuCari - batasUbah))) : 0;
                this.jedaTebak = Math.max(0, Math.ceil((tebakLagi - performance.now()) / 1000));
                this.jedaKabur = Math.max(0, Math.ceil((kaburLagi - performance.now()) / 1000));
            }, 150);
            this.baca();
            window.addEventListener('keydown', tekan);
            window.addEventListener('keyup', tekan);
            window.addEventListener('blur', lepasSemua);
            try {
                const { buatDunia } = await import('./umpet3d');
                if (selesai) return;
                dunia = buatDunia(this.$refs.kanvas, cfg, {
                    aksi: (a, target, isi) => this.$wire.aksi(a, target, isi),
                    pesan: (teks, nada) => this.beri(teks, nada),
                    sasaran: (nama) => (this.sasaran = nama),
                });
                mentah = '';
                this.baca();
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
            const el = document.getElementById('umpet-status');
            if (! el || el.dataset.s === mentah) return;
            const st = JSON.parse(el.dataset.s);
            if (st.ronde !== cfg.ronde) return; // sudah ronde baru: komponen ini sebentar lagi diganti
            mentah = el.dataset.s;
            akhir = performance.now() + st.sisa * 1000;
            this.fase = st.fase;
            tebakLagi = performance.now() + st.jedaTebak * 1000;
            this.berikut = st.berikut ?? '';
            batasUbah = st.ubah;
            this.ketemu = st.ketemu.includes(cfg.saya);
            this.tersisa = st.tersisa;
            if (st.samar) this.samar = st.samar;
            dunia?.status(st);
        },
        beri(teks, nada = 'info') {
            this.pesan = '';
            clearTimeout(tPesan);
            this.$nextTick(() => { this.pesan = teks; this.nadaPesan = nada; });
            tPesan = setTimeout(() => (this.pesan = ''), 2400);
        },

        namaBarang(j) { const b = cfg.peta.jenis[j]; return b ? `${b[1]} ${b[0]}` : ''; },
        cocok(j) { return cfg.peta.cocok[j] ? `Cocoknya ${cfg.peta.cocok[j]}` : ''; },
        nyamar(jenis) {
            if (! dunia || jenis === this.samar || this.fase !== 'sembunyi') return;
            this.samar = jenis;
            dunia.samar(jenis);
            this.$wire.aksi('samar', null, { jenis });
        },
        tebak() { if (performance.now() >= tebakLagi) dunia?.tebak(); },
        putar() { dunia?.putar(); },
        kabur() {
            if (this.fase !== 'cari' || this.ketemu || performance.now() < kaburLagi || ! dunia?.kabur()) return;
            kaburLagi = performance.now() + cfg.jedaKabur * 1000;
        },

        stikMulai(e) {
            kotakStik = this.$refs.stik.getBoundingClientRect();
            e.target.setPointerCapture?.(e.pointerId);
            this.stikGerak(e);
        },
        stikGerak(e) {
            if (! kotakStik) return;
            const r = kotakStik;
            let x = (e.clientX - r.left - r.width / 2) / (r.width / 2);
            let y = (e.clientY - r.top - r.height / 2) / (r.height / 2);
            const p = Math.hypot(x, y);
            if (p > 1) { x /= p; y /= p; }
            this.stik = { x, y };
            if (dunia) { dunia.stik.x = p < 0.15 ? 0 : x; dunia.stik.y = p < 0.15 ? 0 : y; }
        },
        stikLepas() {
            kotakStik = null;
            this.stik = { x: 0, y: 0 };
            if (dunia) dunia.stik.x = dunia.stik.y = 0;
        },
    };
}
