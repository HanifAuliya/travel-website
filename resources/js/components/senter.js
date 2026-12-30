// Senter Terakhir: tombol, HUD, pesan. Dunia & fisikanya di senter3d.js.
export default function senter(cfg) {
    let D = null, aku, tPesan, detak, mentah = '', kotakStik = null, selesai = false; const tahan = {}, kunciCara = 'senter-cara', S = { input: { x: 0, y: 0 }, tahan: false };
    const arah = () => { S.input.x = (tahan.d || tahan.arrowright ? 1 : 0) - (tahan.a || tahan.arrowleft ? 1 : 0); S.input.y = (tahan.s || tahan.arrowdown ? 1 : 0) - (tahan.w || tahan.arrowup ? 1 : 0); };
    const tekan = (e) => {
        if (! D || e.target.closest?.('input, textarea, [contenteditable]')) return; const k = e.key.toLowerCase(), turun = e.type === 'keydown'; if (turun && k !== 'shift' && (e.ctrlKey || e.metaKey || e.altKey)) return;
        if (['w', 'a', 's', 'd', 'arrowup', 'arrowdown', 'arrowleft', 'arrowright'].includes(k)) { if (k.startsWith('arrow')) e.preventDefault(); tahan[k] = turun; arah(); return; }
        if (k === ' ') e.preventDefault(); if (! turun || e.repeat) return; if (aku.panduan) { if (['escape', 'enter', 'h', ' '].includes(k)) aku.tutupPanduan(); return; } if (k === ' ' || k === 'f') D.pakai(); else if (k === 'shift' || k === 'e') D.kabur(); else if (k === 'h') aku.bukaPanduan();
    };
    const lepas = () => { Object.keys(tahan).forEach((k) => (tahan[k] = false)); arah(); };
    return {
        muat: true, gagal: false, fase: cfg.fase, sentuh: window.matchMedia('(pointer: coarse)').matches, h: { mulai: 99, sisa: cfg.waktu, nyawa: 100, bat: 100, nyala: true, dekat: 0, jatuh: false, tolong: 0, nolong: 0, tersorot: false, terkam: 1, kabur: 1, daftar: [] }, pesan: '', nada: 'info', aba: '', panduan: false, terkunci: false, putus: false, stik: { x: 0, y: 0 }, usai: null, hantu: cfg.hantu === cfg.saya,
        async init() {
            aku = this; this.panduan = S.tahan = ! localStorage.getItem(kunciCara);
            Object.assign(S, {
                pesan: (t, n, l) => this.beri(t, n, l), terkunci: (y) => (this.terkunci = y), sambung: (y) => (this.putus = ! y),
                hud: (h) => { this.h = h; const m = h.mulai, a = m > 3 ? (m < 11 ? 'siap' : '') : m > 2 ? '3' : m > 1 ? '2' : m > 0 ? '1' : m > -1 ? 'MULAI!' : ''; if (a !== this.aba) this.aba = a; },
                tamat: (u) => { this.usai = u; this.pesan = ''; document.exitPointerLock?.(); if ((u === 'hantu') === this.hantu) for (let i = 0; i < 4; i++) setTimeout(() => { const r = this.$root.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width * (0.25 + Math.random() * 0.5), r.top + r.height * 0.3); }, i * 600); },
            });
            detak = setInterval(() => this.baca(), 250); window.addEventListener('keydown', tekan); window.addEventListener('keyup', tekan); window.addEventListener('blur', lepas);
            try { const { buatSenter3D } = await import('./senter3d'); if (selesai) return; D = buatSenter3D(this.$refs.kanvas, cfg, S); if (window.__uji) window.__senter = { D, S, aku: this, cfg }; } catch (e) { console.error(e); this.gagal = true; } this.muat = false;
        },
        destroy() { selesai = true; clearInterval(detak); clearTimeout(tPesan); window.removeEventListener('keydown', tekan); window.removeEventListener('keyup', tekan); window.removeEventListener('blur', lepas); D?.tutup(); D = null; },
        baca() { const el = document.getElementById('senter-status'); if (! el || el.dataset.s === mentah) return; mentah = el.dataset.s; const s = JSON.parse(mentah); if (s.main === cfg.main) this.fase = s.fase; },
        beri(t, n = 'info', l = 1800) { this.pesan = ''; clearTimeout(tPesan); this.$nextTick(() => { this.pesan = t; this.nada = n; }); tPesan = setTimeout(() => (this.pesan = ''), l); },
        waktu(d) { return `${Math.floor(d / 60)}:${String(Math.floor(d % 60)).padStart(2, '0')}`; },
        bukaPanduan() { this.panduan = S.tahan = true; lepas(); document.exitPointerLock?.(); }, tutupPanduan() { this.panduan = S.tahan = false; localStorage.setItem(kunciCara, 1); if (! this.usai) D?.kunci(); },
        pakai() { D?.pakai(); }, kabur() { D?.kabur(); },
        stikMulai(e) { kotakStik = this.$refs.stik.getBoundingClientRect(); e.target.setPointerCapture?.(e.pointerId); this.stikGerak(e); },
        stikGerak(e) { if (! kotakStik) return; const r = kotakStik; let x = (e.clientX - r.left - r.width / 2) / (r.width / 2), y = (e.clientY - r.top - r.height / 2) / (r.height / 2); const p = Math.hypot(x, y); if (p > 1) { x /= p; y /= p; } this.stik = { x, y }; S.input.x = p < 0.15 ? 0 : x; S.input.y = p < 0.15 ? 0 : y; },
        stikLepas() { kotakStik = null; this.stik = { x: 0, y: 0 }; S.input.x = S.input.y = 0; },
    };
}
