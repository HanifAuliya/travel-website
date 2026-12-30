// Bola Gelinding: tombol, HUD, pesan. Dunia & fisikanya di bola3d.js.
export default function bola(cfg) {
    let D = null, aku, tPesan, detak, mentah = '', kotakStik = null, selesai = false; const tahan = {}, kunciCara = 'bola-cara', S = { input: { x: 0, y: 0 }, tahan: false };
    const arah = () => { S.input.x = (tahan.d || tahan.arrowright ? 1 : 0) - (tahan.a || tahan.arrowleft ? 1 : 0); S.input.y = (tahan.s || tahan.arrowdown ? 1 : 0) - (tahan.w || tahan.arrowup ? 1 : 0); };
    const tekan = (e) => {
        if (! D || e.target.closest?.('input, textarea, [contenteditable]')) return; const k = e.key.toLowerCase(), turun = e.type === 'keydown'; if (turun && k !== 'shift' && (e.ctrlKey || e.metaKey || e.altKey)) return;
        if (['w', 'a', 's', 'd', 'arrowup', 'arrowdown', 'arrowleft', 'arrowright'].includes(k)) { if (k.startsWith('arrow')) e.preventDefault(); tahan[k] = turun; arah(); return; }
        if (k === ' ') e.preventDefault(); if (! turun || e.repeat) return; if (aku.panduan) { if (['escape', 'enter', 'h', ' '].includes(k)) aku.tutupPanduan(); return; } if (aku.h.nonton && (k === ' ')) D.pilihTonton(1); else if (k === ' ' || k === 'shift') D.ngebut(); else if (k === 'h') aku.bukaPanduan();
    };
    const lepas = () => { Object.keys(tahan).forEach((k) => (tahan[k] = false)); arah(); };
    return {
        muat: true, gagal: false, fase: cfg.fase, sentuh: window.matchMedia('(pointer: coarse)').matches, h: { mulai: 99, jalan: 0, sisa: cfg.lama, jatah: 99, no: 1, dari: cfg.urutan.length, laju: 0, ngebut: 1, cp: 0, l: 0, nonton: '', daftar: [] }, pesan: '', nada: 'info', aba: '', panduan: false, putus: false, stik: { x: 0, y: 0 }, usai: '', ket: '', juara: false, mode: cfg.mode, berpacu: cfg.jatah[0] < 900,
        async init() {
            aku = this; this.panduan = S.tahan = ! localStorage.getItem(kunciCara);
            Object.assign(S, {
                pesan: (t, n, l) => this.beri(t, n, l), sambung: (y) => (this.putus = ! y),
                hud: (h) => { this.h = h; const m = h.mulai, a = m > 3 ? (m < 11 ? 'siap' : '') : m > 2 ? '3' : m > 1 ? '2' : m > 0 ? '1' : m > -1 ? 'MULAI!' : ''; if (a !== this.aba) this.aba = a; },
                finis: (n, d) => { this.usai = `Finis ke-${n}!`; this.ket = `Waktumu ${this.detik(d)}`; this.juara = n === 1; this.konfeti(n === 1 ? 4 : 1); setTimeout(() => (this.usai = ''), 3800); },
                habis: () => { this.usai = 'Waktunya habis!'; this.ket = 'Tenang, jarakmu tetap dihitung'; setTimeout(() => (this.usai = ''), 3800); },
                tamat: () => { this.pesan = ''; if (cfg.mode === 'arena') { this.usai = 'Selesai!'; this.ket = 'Ngitung skornya…'; } },
            });
            detak = setInterval(() => this.baca(), 250); window.addEventListener('keydown', tekan); window.addEventListener('keyup', tekan); window.addEventListener('blur', lepas);
            try { const { buatBola3D } = await import('./bola3d'); if (selesai) return; D = buatBola3D(this.$refs.kanvas, cfg, S); if (window.__uji) window.__bola = { D, S, aku: this, cfg }; } catch (e) { console.error(e); this.gagal = true; } this.muat = false;
        },
        destroy() { selesai = true; clearInterval(detak); clearTimeout(tPesan); window.removeEventListener('keydown', tekan); window.removeEventListener('keyup', tekan); window.removeEventListener('blur', lepas); D?.tutup(); D = null; },
        baca() { const el = document.getElementById('bola-status'); if (! el || el.dataset.s === mentah) return; mentah = el.dataset.s; const s = JSON.parse(mentah); if (s.main === cfg.main) this.fase = s.fase; },
        beri(t, n = 'info', l = 1800) { this.pesan = ''; clearTimeout(tPesan); this.$nextTick(() => { this.pesan = t; this.nada = n; }); tPesan = setTimeout(() => (this.pesan = ''), l); },
        konfeti(n) { for (let i = 0; i < n; i++) setTimeout(() => { const r = this.$root.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width * (0.25 + Math.random() * 0.5), r.top + r.height * 0.3); }, i * 600); },
        detik(d) { return `${Math.floor(d / 60)}:${(d % 60).toFixed(1).padStart(4, '0')}`; },
        waktu(d) { return `${Math.floor(d / 60)}:${String(Math.floor(d % 60)).padStart(2, '0')}`; },
        bukaPanduan() { this.panduan = S.tahan = true; lepas(); }, tutupPanduan() { this.panduan = S.tahan = false; localStorage.setItem(kunciCara, 1); },
        ngebut() { D?.ngebut(); }, tonton(n) { D?.pilihTonton(n); },
        stikMulai(e) { kotakStik = this.$refs.stik.getBoundingClientRect(); e.target.setPointerCapture?.(e.pointerId); this.stikGerak(e); },
        stikGerak(e) { if (! kotakStik) return; const r = kotakStik; let x = (e.clientX - r.left - r.width / 2) / (r.width / 2), y = (e.clientY - r.top - r.height / 2) / (r.height / 2); const p = Math.hypot(x, y); if (p > 1) { x /= p; y /= p; } this.stik = { x, y }; S.input.x = p < 0.15 ? 0 : x; S.input.y = p < 0.15 ? 0 : y; },
        stikLepas() { kotakStik = null; this.stik = { x: 0, y: 0 }; S.input.x = S.input.y = 0; },
    };
}
