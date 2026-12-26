// Rantai Kaki: tombol, HUD, pesan. Dunia & gerakannya di rantai3d.js.
export default function rantai(cfg) {
    let D = null, aku, akhir = performance.now() + cfg.sisa * 1000, tPesan, tHitung = [], detak, mentah = '', kotakStik = null, selesai = false; const tahan = {}, kunciCara = 'rantai-cara', S = { input: { x: 0, y: 0 }, tahan: false, tekanTahan: false, tekanLompat: false };
    const nama = (id) => (Number(id) === cfg.saya ? 'Kamu' : cfg.orang[id]?.nama ?? '?');
    const arah = () => { S.input.x = (tahan.d || tahan.arrowright ? 1 : 0) - (tahan.a || tahan.arrowleft ? 1 : 0); S.input.y = (tahan.s || tahan.arrowdown ? 1 : 0) - (tahan.w || tahan.arrowup ? 1 : 0); };
    const tekan = (e) => {
        if (! D || e.target.closest?.('input, textarea, [contenteditable]')) return; const k = e.key.toLowerCase(), turun = e.type === 'keydown'; if (k === 'shift') { S.tekanTahan = turun; return; } if (turun && (e.ctrlKey || e.metaKey || e.altKey)) return;
        if (['w', 'a', 's', 'd', 'arrowup', 'arrowdown', 'arrowleft', 'arrowright'].includes(k)) { tahan[k] = turun; arah(); if (k.startsWith('arrow')) e.preventDefault(); return; }
        if (k === ' ') { e.preventDefault(); if (aku.panduan) { if (turun && ! e.repeat) aku.tutupPanduan(); return; } S.tekanLompat = turun; if (turun && ! e.repeat) D.lompat(); return; }
        if (! turun || e.repeat) return; if (aku.panduan) { if (['escape', 'enter', 'h'].includes(k)) aku.tutupPanduan(); return; } if (k === 'h') aku.bukaPanduan(); else if (k >= '1' && k <= '4') aku.teriak(Number(k));
    };
    const lepas = () => { Object.keys(tahan).forEach((k) => (tahan[k] = false)); S.tekanTahan = S.tekanLompat = false; arah(); };
    return {
        muat: true, gagal: false, sisa: cfg.sisa, fase: cfg.fase, sentuh: window.matchMedia('(pointer: coarse)').matches, h: { y: 0, gantung: false, beban: 0, tegang: 0, titik: [], sebelah: [], gelap: 0 }, cp: cfg.cp, pesan: '', nada: 'info', hitung: '', panduan: false, terkunci: false, putus: false, stik: { x: 0, y: 0 }, tinggi: cfg.tinggi, menang: false,
        async init() {
            aku = this; this.panduan = S.tahan = ! localStorage.getItem(kunciCara);
            const hitungLalu = {};
            Object.assign(S, {
                pesan: (t, n, l) => this.beri(t, n, l), terkunci: (y) => (this.terkunci = y), sambung: (y) => (this.putus = ! y),
                titik: (n) => { this.cp = n; this.beri(n >= cfg.puncak ? 'Puncak! Tunggu semuanya naik' : `Titik simpan ${n} dari ${cfg.puncak} nyala!`, 'bagus', 2600); },
                jatuh: (id) => this.beri(id ? `${nama(id)} ${Number(id) === cfg.saya ? 'jatuh paling bawah' : 'jatuh paling duluan'} 😂 Balik ke titik simpan` : 'Balik ke titik simpan', 'jelek', 3200),
                tamat: () => { this.menang = true; document.exitPointerLock?.(); this.beri('SAMPAI PUNCAK! 🏆', 'bagus', 9000); for (let i = 0; i < 4; i++) setTimeout(() => { const r = this.$root.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width * (0.25 + Math.random() * 0.5), r.top + r.height * 0.3); }, i * 700); },
                hud: (h) => { this.h = h; for (const id in D?.orang ?? {}) { const e = D.orang[id].e; if (e === 1 && hitungLalu[id] !== 1 && Number(id) !== cfg.saya) this.mulaiHitung(); hitungLalu[id] = e; } },
            });
            detak = setInterval(() => { this.baca(); this.sisa = Math.max(0, Math.ceil((akhir - performance.now()) / 1000)); }, 200);
            window.addEventListener('keydown', tekan); window.addEventListener('keyup', tekan); window.addEventListener('blur', lepas);
            try { const { buatRantai3D } = await import('./rantai3d'); if (selesai) return; D = buatRantai3D(this.$refs.kanvas, cfg, S); if (window.__uji) window.__rantai = { D, S, aku: this, cfg }; } catch (e) { console.error(e); this.gagal = true; }
            this.muat = false;
        },
        destroy() { selesai = true; clearInterval(detak); clearTimeout(tPesan); tHitung.forEach(clearTimeout); window.removeEventListener('keydown', tekan); window.removeEventListener('keyup', tekan); window.removeEventListener('blur', lepas); D?.tutup(); D = null; },
        baca() { const el = document.getElementById('rantai-status'); if (! el || el.dataset.s === mentah) return; mentah = el.dataset.s; const s = JSON.parse(mentah); if (s.main !== cfg.main) return; akhir = performance.now() + s.sisa * 1000; if (s.fase !== this.fase) { this.fase = s.fase; if (s.fase === 'hasil' && ! this.menang) { S.tahan = true; document.exitPointerLock?.(); this.beri('Waktunya habis!', 'jelek', 6000); } } },
        beri(t, n = 'info', lama = 2200) { this.pesan = ''; clearTimeout(tPesan); this.$nextTick(() => { this.pesan = t; this.nada = n; }); tPesan = setTimeout(() => (this.pesan = ''), lama); },
        mulaiHitung() { tHitung.forEach(clearTimeout); tHitung = ['3', '2', '1', 'LOMPAT!', ''].map((t, i) => setTimeout(() => (this.hitung = t), i * 750)); },
        teriak(n) { D?.teriak(n); if (n === 1) this.mulaiHitung(); else this.beri(['', '', 'Kamu teriak: Tunggu!', 'Kamu teriak: Tahan!', 'Kamu teriak: Jalan!'][n], 'info', 1300); },
        waktu() { return `${Math.floor(this.sisa / 60)}:${String(this.sisa % 60).padStart(2, '0')}`; },
        bukaPanduan() { this.panduan = S.tahan = true; lepas(); document.exitPointerLock?.(); }, tutupPanduan() { this.panduan = false; S.tahan = this.fase === 'hasil'; localStorage.setItem(kunciCara, 1); D?.kunci(); },
        lompat(y) { S.tekanLompat = y; if (y) D?.lompat(); }, pegang(y) { S.tekanTahan = y; },
        stikMulai(e) { kotakStik = this.$refs.stik.getBoundingClientRect(); e.target.setPointerCapture?.(e.pointerId); this.stikGerak(e); },
        stikGerak(e) { if (! kotakStik) return; const r = kotakStik; let x = (e.clientX - r.left - r.width / 2) / (r.width / 2), y = (e.clientY - r.top - r.height / 2) / (r.height / 2); const p = Math.hypot(x, y); if (p > 1) { x /= p; y /= p; } this.stik = { x, y }; S.input.x = p < 0.15 ? 0 : x; S.input.y = p < 0.15 ? 0 : y; },
        stikLepas() { kotakStik = null; this.stik = { x: 0, y: 0 }; S.input.x = S.input.y = 0; },
    };
}
