// Balap Troli: tombol, HUD, pesan. Dunia & fisikanya di troli3d.js.
export default function troli(cfg) {
    let D = null, aku, akhir = performance.now() + cfg.sisa * 1000, tPesan, detak, mentah = '', selesai = false, tUndi; const tahan = {}, kunciCara = 'troli-cara', S = { input: { gas: 0, belok: 0, drift: false }, tahan: false };
    const arah = () => { const I = S.input; I.belok = (tahan.d || tahan.arrowright || tahan.kanan ? 1 : 0) - (tahan.a || tahan.arrowleft || tahan.kiri ? 1 : 0); I.gas = tahan.s || tahan.arrowdown || tahan.rem ? -1 : tahan.w || tahan.arrowup || aku.sentuh ? 1 : 0; I.drift = !! (tahan.shift || tahan.ngepot); };
    const tekan = (e) => {
        if (! D || e.target.closest?.('input, textarea, [contenteditable]')) return; const k = e.key.toLowerCase(), turun = e.type === 'keydown'; if (k !== 'shift' && turun && (e.ctrlKey || e.metaKey || e.altKey)) return;
        if (['w', 'a', 's', 'd', 'arrowup', 'arrowdown', 'arrowleft', 'arrowright', 'shift'].includes(k)) { tahan[k] = turun; arah(); if (k.startsWith('arrow')) e.preventDefault(); return; }
        if (k === ' ') e.preventDefault(); if (! turun || e.repeat) return; if (aku.panduan) { if (['escape', 'enter', 'h', ' '].includes(k)) aku.tutupPanduan(); return; } if (k === ' ' || k === 'e') D.pakai(); else if (k === 'h') aku.bukaPanduan();
    };
    const lepas = () => { Object.keys(tahan).forEach((k) => (tahan[k] = false)); arah(); };
    return {
        muat: true, gagal: false, sisa: cfg.sisa, fase: cfg.fase, sentuh: window.matchMedia('(pointer: coarse)').matches, h: { mulai: 99, lap: 1, urut: 1, dari: 1, laju: 0, titik: [], daftar: [], drift: 0 }, item: 0, gambar: 0, pesan: '', nada: 'info', aba: '', panduan: false, putus: false, juara: 0, waktuku: 0,
        async init() {
            aku = this; this.panduan = S.tahan = ! localStorage.getItem(kunciCara); arah();
            Object.assign(S, {
                pesan: (t, n, l) => this.beri(t, n, l), sambung: (y) => (this.putus = ! y),
                item: (n) => { clearInterval(tUndi); if (n < 0) { this.item = -1; tUndi = setInterval(() => (this.gambar = 1 + (this.gambar % 6)), 90); } else { this.item = this.gambar = n; } },
                hud: (h) => { this.h = h; const m = h.mulai, a = m > 3 ? (m < 13 ? 'siap' : '') : m > 2 ? '3' : m > 1 ? '2' : m > 0 ? '1' : m > -1 ? 'GAS!' : ''; if (a !== this.aba) this.aba = a; },
                finis: (n, d) => { this.juara = n; this.waktuku = d; for (let i = 0; i < (n === 1 ? 4 : 1); i++) setTimeout(() => { const r = this.$root.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width * (0.3 + Math.random() * 0.4), r.top + r.height * 0.3); }, i * 600); },
            });
            detak = setInterval(() => { this.baca(); this.sisa = Math.max(0, Math.ceil((akhir - performance.now()) / 1000)); }, 200); window.addEventListener('keydown', tekan); window.addEventListener('keyup', tekan); window.addEventListener('blur', lepas);
            try { const { buatTroli3D } = await import('./troli3d'); if (selesai) return; D = buatTroli3D(this.$refs.kanvas, cfg, S); if (window.__uji) window.__troli = { D, S, aku: this, cfg }; } catch (e) { console.error(e); this.gagal = true; } this.muat = false;
        },
        destroy() { selesai = true; clearInterval(detak); clearInterval(tUndi); clearTimeout(tPesan); window.removeEventListener('keydown', tekan); window.removeEventListener('keyup', tekan); window.removeEventListener('blur', lepas); D?.tutup(); D = null; },
        baca() { const el = document.getElementById('troli-status'); if (! el || el.dataset.s === mentah) return; mentah = el.dataset.s; const s = JSON.parse(mentah); if (s.main !== cfg.main) return; akhir = performance.now() + s.sisa * 1000; if (s.fase !== this.fase) { this.fase = s.fase; if (s.fase === 'hasil') S.tahan = true; } },
        beri(t, n = 'info', l = 1600) { this.pesan = ''; clearTimeout(tPesan); this.$nextTick(() => { this.pesan = t; this.nada = n; }); tPesan = setTimeout(() => (this.pesan = ''), l); },
        waktu(d) { return `${Math.floor(d / 60)}:${String(Math.floor(d % 60)).padStart(2, '0')}`; }, barang(n) { const b = { 1: ['🍌', 'Kulit pisang', 'Taruh di belakang'], 2: ['🧼', 'Sabun', 'Taruh di belakang'], 3: ['🎈', 'Balon air', 'Lempar ke depan'], 4: ['🥤', 'Soda', 'Ngebut'], 5: ['☂️', 'Payung', 'Nahan 1 serangan'], 6: ['🚀', 'Roket diskon', 'Ngebut & kebal'] }; return b[n] ?? ['', '', '']; },
        bukaPanduan() { this.panduan = S.tahan = true; lepas(); }, tutupPanduan() { this.panduan = false; S.tahan = this.fase === 'hasil'; localStorage.setItem(kunciCara, 1); arah(); }, pakai() { D?.pakai(); }, pencet(k, y) { tahan[k] = y; arah(); },
    };
}
