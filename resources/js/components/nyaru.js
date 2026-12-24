// Nyaru: tombol, papan cat, hitung mundur & pesan di atas dunia 3D (nyaru3d.js, dimuat belakangan).
const keHsl = (hex) => { const [r, g, b] = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255), a = Math.max(r, g, b), k = Math.min(r, g, b), l = (a + k) / 2, d = a - k; if (! d) return [0, 0, Math.round(l * 100)]; const s = d / (1 - Math.abs(2 * l - 1)), h = a === r ? ((g - b) / d + 6) % 6 : a === g ? (b - r) / d + 2 : (r - g) / d + 4; return [Math.round(h * 60), Math.round(s * 100), Math.round(l * 100)]; };
const keHex = (h, s, l) => { s /= 100; l /= 100; const a = s * Math.min(l, 1 - l), f = (n) => { const k = (n + h / 30) % 12; return Math.round(255 * (l - a * Math.max(-1, Math.min(k - 3, 9 - k, 1)))).toString(16).padStart(2, '0'); }; return `#${f(0)}${f(8)}${f(4)}`; };

export default function nyaru(cfg) {
    let D = null, mentah = '', akhir = 0, jam = null, tPesan = null, kotakStik = null, selesai = false, aku = null;
    const S = { input: { x: 0, y: 0 }, fase: cfg.fase, sisa: cfg.sisa, cat: false, warna: '#FFD12E', alat: 'kuas', ukuran: 1, tahan: false }, tahan = {}, kunciCara = 'nyaru-cara';
    const pencari = cfg.pencari.includes(cfg.saya);
    const arah = () => { S.input.x = (tahan.d || tahan.arrowright ? 1 : 0) - (tahan.a || tahan.arrowleft ? 1 : 0); S.input.y = (tahan.s || tahan.arrowdown ? 1 : 0) - (tahan.w || tahan.arrowup ? 1 : 0); };
    const TOMBOL = { f: () => aku.gantiCat(), e: () => D.nempel(), r: () => D.muter(1), ' ': () => D.lompat(), b: () => aku.pilihAlat('kuas'), i: () => aku.pilihAlat('pipet'), g: () => aku.pilihAlat('ember'), x: () => aku.pilihAlat('hapus'), z: () => D.batal(), h: () => aku.bukaPanduan(), '[': () => aku.pilihUkuran(Math.max(0, S.ukuran - 1)), ']': () => aku.pilihUkuran(Math.min(3, S.ukuran + 1)) };
    const tekan = (e) => {
        if (! D || e.target.closest?.('input:not([type=range]), textarea, [contenteditable]') || e.ctrlKey || e.metaKey || e.altKey) return; const k = e.key.toLowerCase(), turun = e.type === 'keydown';
        if (['w', 'a', 's', 'd', 'arrowup', 'arrowdown', 'arrowleft', 'arrowright'].includes(k)) { tahan[k] = turun; arah(); if (k.startsWith('arrow')) e.preventDefault(); return; }
        if (! turun || e.repeat) { if (k === ' ') e.preventDefault(); return; } if (aku.panduan) { if (['escape', 'enter', 'h'].includes(k)) aku.tutupPanduan(); return; }
        if (TOMBOL[k]) { e.preventDefault(); TOMBOL[k](); } else if (! pencari && k >= '1' && k <= '8') D.pose(Number(k) - 1);
    };
    const lepasSemua = () => { Object.keys(tahan).forEach((k) => (tahan[k] = false)); arah(); };

    return {
        muat: true, gagal: false, fase: cfg.fase, sisa: cfg.sisa, pencari, ketemu: cfg.ketemu.includes(cfg.saya), tersisa: 0, siap: 0, sudahSiap: false, sentuh: window.matchMedia('(pointer: coarse)').matches,
        cat: false, warna: S.warna, hsl: keHsl(S.warna), riwayat: ['#FFFFFF', '#22242E'], alat: 'kuas', ukuran: 1, pose: cfg.awal[cfg.saya][5], bukaPose: false, aturWarna: false, undo: false, tersimpan: true,
        air: cfg.tangki, bahaya: 0, nempel: 0, dekat: false, pesan: '', nada: 'info', stik: { x: 0, y: 0 }, panduan: false, terkunci: false, putus: false, tur: null,

        async init() {
            aku = this; this.panduan = ! localStorage.getItem(kunciCara); S.tahan = this.panduan;
            Object.assign(S, {
                aksi: (a, t) => this.$wire.aksi(a, t), pesan: (t, n) => this.beri(t, n), terkunci: (y) => (this.terkunci = y), sambung: (y) => (this.putus = ! y), pose: (p) => (this.pose = p), tersimpan: (y) => (this.tersimpan = y), bisaUndo: (y) => (this.undo = y),
                terimaFase: (f, n) => { this.siap = n; if (f !== this.fase && ! (this.fase === 'hasil')) this.keFase(f); },
                sedot: (w) => { this.pakaiWarna(w); this.pilihAlat('kuas'); }, modeCat: (y) => { this.cat = y; this.bukaPose = false; },
                ketahuan: (saya, nama) => { if (saya) { this.ketemu = true; this.beri('Yah, ketahuan! Catmu luntur 💦', 'jelek', 3500); } else if (! pencari) this.beri(`${nama} ketahuan!`, 'jelek'); this.tersisa = Math.max(0, this.tersisa - 1); },
                hud: (h) => { this.air = h.air; this.bahaya = h.bahaya; this.nempel = h.n; this.dekat = h.dekat; },
                tur: (id) => { const o = cfg.orang[id], s = this.status?.ketemuInfo?.[id]; this.tur = { nama: o.nama === 'Kamu' ? 'Lukisanmu' : `Lukisan ${o.nama}`, ket: s ? `Ketahuan ${s[0]} di detik ${s[1]}` : 'Selamat sampai akhir!', selamat: ! s, n: id }; },
            });
            jam = setInterval(() => { this.baca(); this.sisa = S.sisa = Math.max(0, Math.ceil((akhir - performance.now()) / 1000)); }, 150); this.baca();
            window.addEventListener('keydown', tekan); window.addEventListener('keyup', tekan); window.addEventListener('blur', lepasSemua);
            try { const { buatNyaru3D } = await import('./nyaru3d'); if (selesai) return; D = buatNyaru3D(this.$refs.kanvas, cfg, S); if (window.__uji) window.__nyaru = { D, S, aku: this }; } catch (e) { console.error(e); this.gagal = true; }
            this.muat = false;
        },
        destroy() { selesai = true; clearInterval(jam); clearTimeout(tPesan); window.removeEventListener('keydown', tekan); window.removeEventListener('keyup', tekan); window.removeEventListener('blur', lepasSemua); D?.tutup(); D = null; },

        baca() {
            const el = document.getElementById('nyaru-status'); if (! el || el.dataset.s === mentah) return; const st = JSON.parse(el.dataset.s); if (st.main !== cfg.main) return;
            mentah = el.dataset.s; this.status = st; this.tersisa = st.tersisa; this.siap = st.siap.length; this.sudahSiap = st.siap.includes(cfg.saya); if (st.fase !== this.fase) this.keFase(st.fase); akhir = performance.now() + st.sisa * 1000;
        },
        keFase(f) {
            this.fase = S.fase = f; akhir = performance.now() + (f === 'cari' ? cfg.waktuCari : cfg.waktuHasil) * 1000; S.sisa = this.sisa = Math.ceil((akhir - performance.now()) / 1000);
            if (f === 'cari') this.beri(pencari ? 'Mulai cari! Semprot yang mencurigakan' : 'Pencari datang! Diam…', 'bagus', 3200); if (f === 'hasil') { D?.modeCat(false); document.exitPointerLock?.(); this.bukaPose = false; }
        },
        beri(teks, nada = 'info', lama = 2400) { this.pesan = ''; clearTimeout(tPesan); this.$nextTick(() => { this.pesan = teks; this.nada = nada; }); tPesan = setTimeout(() => (this.pesan = ''), lama); },
        waktu() { return `${Math.floor(this.sisa / 60)}:${String(this.sisa % 60).padStart(2, '0')}`; },
        bukaPanduan() { this.panduan = S.tahan = true; document.exitPointerLock?.(); }, tutupPanduan() { this.panduan = S.tahan = false; localStorage.setItem(kunciCara, 1); D?.kunci(); },

        gantiCat() { if (D?.modeCat(! this.cat) && ! this.cat) D.kunci(); },
        pilihAlat(a) { this.alat = S.alat = a; if (a === 'pipet') this.beri('Pencet dinding atau benda buat nyedot warnanya', 'info'); },
        pilihUkuran(n) { this.ukuran = S.ukuran = n; if (this.alat === 'ember' || this.alat === 'pipet') this.pilihAlat('kuas'); },
        pakaiWarna(w, catat = true) { this.warna = S.warna = w; this.hsl = keHsl(w); if (catat) this.riwayat = [w, ...this.riwayat.filter((q) => q !== w)].slice(0, this.sentuh ? 7 : 10); if (this.alat === 'hapus' || this.alat === 'pipet') this.alat = S.alat = 'kuas'; },
        ubahHsl(i, v) { this.hsl = this.hsl.map((q, k) => (k === i ? Number(v) : q)); this.warna = S.warna = keHex(...this.hsl); if (this.alat === 'hapus') this.alat = S.alat = 'kuas'; },
        pilihPose(i) { D?.pose(i); this.bukaPose = false; }, putar() { D?.muter(1); }, tempelDinding() { D?.nempel(); }, lompat() { D?.lompat(); }, batal() { D?.batal(); }, semua() { D?.catSemua(); }, tembak() { D?.semprot(); },
        tekanSiap() { this.sudahSiap = ! this.sudahSiap; this.$wire.aksi('siap'); },

        stikMulai(e) { kotakStik = this.$refs.stik.getBoundingClientRect(); e.target.setPointerCapture?.(e.pointerId); this.stikGerak(e); },
        stikGerak(e) { if (! kotakStik) return; const r = kotakStik; let x = (e.clientX - r.left - r.width / 2) / (r.width / 2), y = (e.clientY - r.top - r.height / 2) / (r.height / 2); const p = Math.hypot(x, y); if (p > 1) { x /= p; y /= p; } this.stik = { x, y }; S.input.x = p < 0.15 ? 0 : x; S.input.y = p < 0.15 ? 0 : y; },
        stikLepas() { kotakStik = null; this.stik = { x: 0, y: 0 }; S.input.x = S.input.y = 0; },
    };
}
