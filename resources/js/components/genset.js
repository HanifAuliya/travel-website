// Mati Lampu: tombol, HUD, tes ketepatan, pesan. Dunianya di genset3d.js.
export default function genset(cfg) {
    let D = null, aku, tPesan, tCek, detak, mentah = '', kotakStik = null, selesai = false; const tahan = {}, kunciCara = 'genset-cara', S = { input: { x: 0, y: 0 }, tahan: false, pelan: false };
    const arah = () => { S.input.x = (tahan.d || tahan.arrowright ? 1 : 0) - (tahan.a || tahan.arrowleft ? 1 : 0); S.input.y = (tahan.s || tahan.arrowdown ? 1 : 0) - (tahan.w || tahan.arrowup ? 1 : 0); };
    const buru = cfg.pemburu === cfg.saya;
    const tekan = (e) => {
        if (! D || e.target.closest?.('input, textarea, [contenteditable]')) return; const k = e.key.toLowerCase(), turun = e.type === 'keydown'; if (turun && k !== 'shift' && (e.ctrlKey || e.metaKey || e.altKey)) return;
        if (['w', 'a', 's', 'd', 'arrowup', 'arrowdown', 'arrowleft', 'arrowright'].includes(k)) { if (k.startsWith('arrow')) e.preventDefault(); tahan[k] = turun; arah(); return; }
        if (k === ' ') e.preventDefault(); if (k === 'shift' || k === 'c') { if (! buru) S.pelan = turun; else if (turun && ! e.repeat) D.lolong(); return; } if (k === 'e' && ! e.repeat && ! aku.panduan) { D.kerja(turun); return; }
        if (! turun || e.repeat) return; if (aku.panduan) { if (['escape', 'enter', 'h', ' '].includes(k)) aku.tutupPanduan(); return; } if (k === ' ') D.spasi(); else if (k === 'h') aku.bukaPanduan();
    };
    const lepas = () => { Object.keys(tahan).forEach((k) => (tahan[k] = false)); S.pelan = false; D?.kerja(false); arah(); };
    return {
        muat: true, gagal: false, fase: cfg.fase, sentuh: window.matchMedia('(pointer: coarse)').matches, pesan: '', nada: 'info', aba: '', panduan: false, terkunci: false, putus: false, stik: { x: 0, y: 0 }, usai: null, akhir: 0, buru, pelan: false, cek: null, nilai: null,
        h: { mulai: 99, sisa: cfg.waktu, listrik: false, jadi: 0, kondisi: 0, dekat: 0, noda: 0, loker: false, bidik: '', tahan: false, maju: 0, kerja: false, cepat: '', pulih: 0, gotong: '', kurung: 0, tahap: 0, lolong: 1, pusing: false, tonton: '', daftar: [] },
        async init() {
            aku = this; this.panduan = S.tahan = ! localStorage.getItem(kunciCara);
            Object.assign(S, {
                pesan: (t, n, l) => this.beri(t, n, l), terkunci: (y) => (this.terkunci = y), sambung: (y) => (this.putus = ! y),
                cek: (c, n = null) => { this.cek = c; if (n !== null) { this.nilai = n; clearTimeout(tCek); tCek = setTimeout(() => (this.nilai = null), 500); } },
                hud: (h) => { this.h = h; const m = h.mulai, a = m > 3 ? (m < 12 ? 'siap' : '') : m > 2 ? '3' : m > 1 ? '2' : m > 0 ? '1' : m > -1 ? 'MULAI!' : ''; if (a !== this.aba) this.aba = a; },
                tamat: (u, k) => { this.usai = u; this.akhir = k; this.pesan = ''; document.exitPointerLock?.(); if (buru ? u === 'pemburu' : k === 6) for (let i = 0; i < 4; i++) setTimeout(() => { const r = this.$root.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width * (0.25 + Math.random() * 0.5), r.top + r.height * 0.3); }, i * 600); },
            });
            detak = setInterval(() => this.baca(), 250); window.addEventListener('keydown', tekan); window.addEventListener('keyup', tekan); window.addEventListener('blur', lepas);
            try { const { buatGenset3D } = await import('./genset3d'); if (selesai) return; D = buatGenset3D(this.$refs.kanvas, cfg, S); if (window.__uji) window.__genset = { D, S, aku: this, cfg }; } catch (e) { console.error(e); this.gagal = true; } this.muat = false;
        },
        destroy() { selesai = true; clearInterval(detak); clearTimeout(tPesan); clearTimeout(tCek); window.removeEventListener('keydown', tekan); window.removeEventListener('keyup', tekan); window.removeEventListener('blur', lepas); D?.tutup(); D = null; },
        baca() { const el = document.getElementById('genset-status'); if (! el || el.dataset.s === mentah) return; mentah = el.dataset.s; const s = JSON.parse(mentah); if (s.main === cfg.main) this.fase = s.fase; },
        beri(t, n = 'info', l = 1900) { this.pesan = ''; clearTimeout(tPesan); this.$nextTick(() => { this.pesan = t; this.nada = n; }); tPesan = setTimeout(() => (this.pesan = ''), l); },
        waktu(d) { return `${Math.floor(d / 60)}:${String(Math.floor(d % 60)).padStart(2, '0')}`; },
        bukaPanduan() { this.panduan = S.tahan = true; lepas(); document.exitPointerLock?.(); }, tutupPanduan() { this.panduan = S.tahan = false; localStorage.setItem(kunciCara, 1); if (! this.usai) D?.kunci(); },
        spasi() { D?.spasi(); }, kerja(y) { D?.kerja(y); }, lolong() { D?.lolong(); }, gantiPelan() { S.pelan = this.pelan = ! this.pelan; },
        stikMulai(e) { kotakStik = this.$refs.stik.getBoundingClientRect(); e.target.setPointerCapture?.(e.pointerId); this.stikGerak(e); },
        stikGerak(e) { if (! kotakStik) return; const r = kotakStik; let x = (e.clientX - r.left - r.width / 2) / (r.width / 2), y = (e.clientY - r.top - r.height / 2) / (r.height / 2); const p = Math.hypot(x, y); if (p > 1) { x /= p; y /= p; } this.stik = { x, y }; S.input.x = p < 0.15 ? 0 : x; S.input.y = p < 0.15 ? 0 : y; },
        stikLepas() { kotakStik = null; this.stik = { x: 0, y: 0 }; S.input.x = S.input.y = 0; },
    };
}
