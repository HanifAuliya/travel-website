// Pulau Pasang: tombol, HUD, pesan. Dunianya di pulau3d.js.
export default function pulau(cfg) {
    let D = null, aku, tPesan, tKena, tArah, detak, mentah = '', kotakStik = null, selesai = false, jari = null, noG = 0; const tahan = {}, kunciCara = 'pulau-cara', S = { input: { x: 0, y: 0 }, tahan: false };
    const arah = () => { S.input.x = (tahan.d || tahan.arrowright ? 1 : 0) - (tahan.a || tahan.arrowleft ? 1 : 0); S.input.y = (tahan.s || tahan.arrowdown ? 1 : 0) - (tahan.w || tahan.arrowup ? 1 : 0); };
    const tekan = (e) => {
        if (! D || e.target.closest?.('input, textarea, [contenteditable]')) return; const k = e.key.toLowerCase(), turun = e.type === 'keydown'; if (turun && (e.ctrlKey || e.metaKey || e.altKey)) return;
        if (['w', 'a', 's', 'd', 'arrowup', 'arrowdown', 'arrowleft', 'arrowright'].includes(k)) { if (k.startsWith('arrow')) e.preventDefault(); tahan[k] = turun; arah(); return; }
        if (k === ' ') e.preventDefault(); if (! turun || e.repeat) return; if (aku.panduan) { if (['escape', 'enter', 'h', ' '].includes(k)) aku.tutupPanduan(); return; }
        ({ ' ': () => D.loncat(), r: () => D.isi(), e: () => D.pakai(), q: () => D.minum(), f: () => D.petasan(), 1: () => D.ganti(0), 2: () => D.ganti(1), h: () => aku.bukaPanduan() })[k]?.();
    };
    const lepas = () => { Object.keys(tahan).forEach((k) => (tahan[k] = false)); D?.tembak(false); arah(); };
    return {
        muat: true, gagal: false, fase: cfg.fase, sentuh: window.matchMedia('(pointer: coarse)').matches, pesan: '', nada: 'info', aba: '', panduan: false, terkunci: false, putus: false, stik: { x: 0, y: 0 }, menang: null, juara: '', kena: 0, arahLuka: null, teropong: false, gugur: [],
        h: { mulai: 99, h: 100, helm: 0, sj: [null, null], slot: 0, teh: 0, lempar: 0, isi: 0, minum: 0, sisa: cfg.urutan.length, bunuh: 0, hidup: true, terjun: true, tukar: '', bidik: false, tonton: '', kado: false, air: '', naik: false, basah: false, incar: false, merah: 0 },
        async init() {
            aku = this; this.panduan = S.tahan = ! localStorage.getItem(kunciCara); S.peta = this.$refs.peta;
            Object.assign(S, {
                pesan: (t, n, l) => this.beri(t, n, l), terkunci: (y) => (this.terkunci = y), sambung: (y) => (this.putus = ! y), teropong: (y) => (this.teropong = y),
                kena: (kepala) => { this.kena = 0; this.$nextTick(() => (this.kena = kepala ? 2 : 1)); clearTimeout(tKena); tKena = setTimeout(() => (this.kena = 0), 170); },
                arah: (a) => { this.arahLuka = (-a * 180) / Math.PI; clearTimeout(tArah); tArah = setTimeout(() => (this.arahLuka = null), 1100); },
                gugur: (oleh, siapa, j, penting) => { const n = ++noG; this.gugur = [...this.gugur, { n, oleh, siapa, j: { busa: '🔫', jagung: '🌽', semangka: '🍉', jitu: '🎯', petasan: '🧨', air: '🌊', pergi: '👋' }[j] ?? '💥', penting }].slice(-4); setTimeout(() => (this.gugur = this.gugur.filter((g) => g.n !== n)), 6000); },
                hud: (h) => { this.h = h; const m = h.mulai, a = m > 3 ? 'siap' : m > 2 ? '3' : m > 1 ? '2' : m > 0 ? '1' : m > -1 ? 'TERJUN!' : ''; if (a !== this.aba) this.aba = a; },
                tamat: (y, siapa) => { this.menang = y; this.juara = siapa; this.pesan = ''; document.exitPointerLock?.(); if (y) for (let i = 0; i < 4; i++) setTimeout(() => { const r = this.$root.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width * (0.25 + Math.random() * 0.5), r.top + r.height * 0.3); }, i * 600); },
            });
            detak = setInterval(() => this.baca(), 250); window.addEventListener('keydown', tekan); window.addEventListener('keyup', tekan); window.addEventListener('blur', lepas);
            try { const { buatPulau3D } = await import('./pulau3d'); if (selesai) return; D = buatPulau3D(this.$refs.kanvas, cfg, S); if (window.__uji) window.__pulau = { D, S, aku: this, cfg }; } catch (e) { console.error(e); this.gagal = true; } this.muat = false;
        },
        destroy() { selesai = true; clearInterval(detak); [tPesan, tKena, tArah].forEach(clearTimeout); window.removeEventListener('keydown', tekan); window.removeEventListener('keyup', tekan); window.removeEventListener('blur', lepas); D?.tutup(); D = null; },
        baca() { const el = document.getElementById('pulau-status'); if (! el || el.dataset.s === mentah) return; mentah = el.dataset.s; const s = JSON.parse(mentah); if (s.main === cfg.main) this.fase = s.fase; },
        beri(t, n = 'info', l = 1700) { this.pesan = ''; clearTimeout(tPesan); this.$nextTick(() => { this.pesan = t; this.nada = n; }); tPesan = setTimeout(() => (this.pesan = ''), l); },
        bukaPanduan() { this.panduan = S.tahan = true; lepas(); document.exitPointerLock?.(); }, tutupPanduan() { this.panduan = S.tahan = false; localStorage.setItem(kunciCara, 1); if (this.menang === null) D?.kunci(); },
        loncat() { D?.loncat(); }, pakai() { D?.pakai(); }, isi() { D?.isi(); }, minum() { D?.minum(); }, petasan() { D?.petasan(); }, ganti(n) { D?.ganti(n); }, bidik() { D?.bidik(); },
        // tombol tembak di HP: sambil ditahan bisa digeser buat membidik
        apiMulai(e) { jari = { id: e.pointerId, x: e.clientX, y: e.clientY }; e.currentTarget.setPointerCapture?.(e.pointerId); D?.tembak(true); }, apiGerak(e) { if (jari?.id !== e.pointerId) return; D?.lihat((e.clientX - jari.x) * 0.0055, (e.clientY - jari.y) * 0.0045); jari.x = e.clientX; jari.y = e.clientY; }, apiLepas() { jari = null; D?.tembak(false); },
        stikMulai(e) { kotakStik = this.$refs.stik.getBoundingClientRect(); e.target.setPointerCapture?.(e.pointerId); this.stikGerak(e); },
        stikGerak(e) { if (! kotakStik) return; const r = kotakStik; let x = (e.clientX - r.left - r.width / 2) / (r.width / 2), y = (e.clientY - r.top - r.height / 2) / (r.height / 2); const p = Math.hypot(x, y); if (p > 1) { x /= p; y /= p; } this.stik = { x, y }; S.input.x = p < 0.15 ? 0 : x; S.input.y = p < 0.15 ? 0 : y; },
        stikLepas() { kotakStik = null; this.stik = { x: 0, y: 0 }; S.input.x = S.input.y = 0; },
    };
}
