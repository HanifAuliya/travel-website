// Malam Tahun Baru: tombol, panel, piano di layar. Dunianya di pesta3d.js.
import { jamTeks, jamWita } from './pesta-jam';

const TUTS = 'awsedftgyhujkolp', HITAM = [1, 3, 6, 8, 10], NAMA = ['Do', '', 'Re', '', 'Mi', 'Fa', '', 'Sol', '', 'La', '', 'Si'];
const LAGU = {
    'Auld Lang Syne': [0, 5, 5, 5, 9, 7, 5, 7, 9, 5, 5, 9, 12, 14, 14, 12, 9, 9, 5, 7, 5, 7, 9, 5, 2, 2, 0, 5],
    'Bintang Kecil (Twinkle)': [0, 0, 7, 7, 9, 9, 7, 5, 5, 4, 4, 2, 2, 0, 7, 7, 5, 5, 4, 4, 2, 7, 7, 5, 5, 4, 4, 2, 0, 0, 7, 7, 9, 9, 7, 5, 5, 4, 4, 2, 2, 0],
    'Ode to Joy': [4, 4, 5, 7, 7, 5, 4, 2, 0, 0, 2, 4, 4, 2, 2, 4, 4, 5, 7, 7, 5, 4, 2, 0, 0, 2, 4, 2, 0, 0],
};
export default function pesta(cfg) {
    let D = null, aku, tPesan, detak, papanLama = cfg.papan, kotakStik = null, selesai = false; const tahan = {}, kunciCara = 'pesta-cara', S = { input: { x: 0, y: 0 }, tahan: false, foto: false };
    const arah = () => { S.input.x = (tahan.d || tahan.arrowright ? 1 : 0) - (tahan.a || tahan.arrowleft ? 1 : 0); S.input.y = (tahan.s || tahan.arrowdown ? 1 : 0) - (tahan.w || tahan.arrowup ? 1 : 0); };
    const lepas = () => { Object.keys(tahan).forEach((k) => (tahan[k] = false)); arah(); };
    const tekan = (e) => {
        if (! D) return; const k = e.key.toLowerCase(), turun = e.type === 'keydown'; if (k === 'escape' && turun && (aku.panel || aku.foto)) { aku.foto ? aku.modeFoto(false) : aku.tutup(); return; }
        if (e.target.closest?.('input, textarea, [contenteditable]') || turun && (e.ctrlKey || e.metaKey || e.altKey)) return;
        if (aku.panel === 'piano') { const n = TUTS.indexOf(k); if (n >= 0) { if (turun && ! e.repeat) aku.main(n); e.preventDefault(); } return; }
        if (['w', 'a', 's', 'd', 'arrowup', 'arrowdown', 'arrowleft', 'arrowright'].includes(k)) { if (k.startsWith('arrow')) e.preventDefault(); tahan[k] = turun; arah(); return; } if (k === ' ') e.preventDefault(); if (! turun || e.repeat) return;
        if (aku.panel === 'cara') { if (['enter', 'h', ' '].includes(k)) aku.tutup(); return; } if (aku.panel && ! (aku.panel === 'api' && k === 'f')) return;
        if (k === ' ') D.loncat(); else if (k === 'e') D.pakai(); else if (k === 'f') aku.luncur(); else if (k === 'l') aku.buka('lampion'); else if (k === 'g') D.tetes(); else if (k === 'c') aku.modeFoto(! aku.foto); else if (k === 'h') aku.buka('cara'); else if ('1234'.includes(k)) D.joget(Number(k));
    };
    return {
        muat: true, gagal: false, sentuh: window.matchMedia('(pointer: coarse)').matches, h: { sisa: 1e9, tampil: false, ulang: false, dekat: '', k: 0, tetes: false, joget: 0, di: [], jam: '', puncak: '' }, aturM: 0, pesanJam: '', kirimJam: false, pesan: '', nada: 'info', panel: null, terkunci: false, putus: false, stik: { x: 0, y: 0 }, rayakan: false, bisu: localStorage.getItem('pesta-bisu') === '1',
        harapan: cfg.harapan, tulisan: '', kirimTulis: false, pesanPapan: '', yakinHapus: null, isiLampion: '', bentuk: 0, warna: 0, nyala: {}, lagu: '', langkah: 0, foto: false, hitungFoto: 0, blitz: false, joget: false, daftarLagu: Object.keys(LAGU),
        async init() {
            aku = this; if (! localStorage.getItem(kunciCara)) this.buka('cara');
            Object.assign(S, { pesan: (t, n) => this.beri(t, n), terkunci: (y) => (this.terkunci = y), sambung: (y) => (this.putus = ! y), hud: (h) => (this.h = h), buka: (p) => (p ? this.buka(p) : (this.panel = null, S.tahan = false)), nada: (n, w) => { this.nyala[n] = w; setTimeout(() => delete this.nyala[n], 260); },
                tahunBaru: () => { this.rayakan = true; setTimeout(() => (this.rayakan = false), 9000); for (let i = 0; i < 5; i++) setTimeout(() => { const r = this.$root.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width * (0.2 + Math.random() * 0.6), r.top + r.height * 0.35); }, i * 700); } });
            detak = setInterval(() => this.baca(), 400); for (const n of ['keydown', 'keyup']) window.addEventListener(n, tekan); window.addEventListener('blur', lepas);
            try { const { buatPesta3D } = await import('./pesta3d'); if (selesai) return; D = buatPesta3D(this.$refs.kanvas, cfg, S); if (sessionStorage.getItem('uji')) window.__pesta = { D, S, aku: this, cfg }; } catch (e) { console.error(e); this.gagal = true; } this.muat = false;
        },
        destroy() { selesai = true; clearInterval(detak); clearTimeout(tPesan); for (const n of ['keydown', 'keyup']) window.removeEventListener(n, tekan); window.removeEventListener('blur', lepas); D?.tutup(); D = null; },
        async baca() { const k = document.getElementById('pesta-status')?.dataset.papan; if (k === undefined || k === papanLama) return; papanLama = k; const d = await this.$wire.daftarHarapan(); if (d) { this.harapan = d; D?.papan(JSON.parse(JSON.stringify(d))); } },
        beri(t, n = 'info', l = 2400) { this.pesan = ''; clearTimeout(tPesan); this.$nextTick(() => { this.pesan = t; this.nada = n; }); tPesan = setTimeout(() => (this.pesan = ''), l); },
        buka(p) { this.panel = p; S.tahan = p !== 'api'; this.pesanPapan = ''; this.yakinHapus = null; this.joget = false; lepas(); document.exitPointerLock?.(); if (['papan', 'lampion'].includes(p) && ! this.sentuh) this.$nextTick(() => this.$root.querySelector(`[data-isian="${p}"]`)?.focus()); },
        tutup() { const p = this.panel; if (p === 'cara') localStorage.setItem(kunciCara, 1); this.panel = null; S.tahan = false; if (p === 'piano') D?.pakai(); D?.kunci(); }, pakai() { D?.pakai(); }, loncat() { D?.loncat(); }, tetes() { D?.tetes(); }, jogetin(n) { D?.joget(n); this.joget = false; },
        jamT() { return jamTeks(this.h.sisa); }, dekatJam() { return this.h.sisa > 0 && this.h.sisa <= 10; },
        // host: jam kembang api, disimpan sebagai menit sejak 00.00 WITA
        bukaJam() { const [j, m] = jamWita(cfg.puncak).split('.').map(Number); this.aturM = j * 60 + m; this.pesanJam = ''; this.buka('jam'); }, geserJam(n) { this.pesanJam = ''; this.aturM = (this.aturM + n + 1440) % 1440; }, aturT() { return [Math.floor(this.aturM / 60), this.aturM % 60].map((n) => String(n).padStart(2, '0')); },
        async simpanJam() { if (this.kirimJam) return; this.kirimJam = true; const g = await this.$wire.aturJam(this.aturM).catch(() => 'Gagal tersimpan, coba lagi ya.'); this.kirimJam = false; if (g) this.pesanJam = g; else this.tutup(); },
        diam() { this.bisu = ! this.bisu; D?.bunyi.bisu(this.bisu); },
        luncur() { const t = performance.now(); if (t - (this.tL ?? 0) < 750) return; this.tL = t; D?.kembang(this.bentuk, this.warna); },
        lepasLampion() { D?.lampion(this.isiLampion.trim().slice(0, 60)); this.isiLampion = ''; this.tutup(); },
        async tempel() { if (this.kirimTulis || this.tulisan.trim().length < 2) return; this.kirimTulis = true; this.pesanPapan = ''; const g = await this.$wire.tulisHarapan(this.tulisan).catch(() => 'Gagal terkirim, coba lagi ya.'); this.kirimTulis = false; if (g) this.pesanPapan = g; else { this.tulisan = ''; this.pesanPapan = 'Sudah ditempel 🤍'; this.baca(); } },
        async hapus(id) { if (this.yakinHapus !== id) { this.yakinHapus = id; return; } this.yakinHapus = null; await this.$wire.hapusHarapan(id); this.baca(); },
        // piano
        hitam: (n) => HITAM.includes(n % 12), huruf: (n) => (TUTS[n] ?? '').toUpperCase(), namaNada: (n) => NAMA[n % 12], kiri: (n) => ([0, 0, 1, 1, 2, 3, 3, 4, 4, 5, 5, 6][n % 12] + Math.floor(n / 12) * 7 + (HITAM.includes(n % 12) ? 1 : 0)) / 14 * 100,
        main(n) { D?.nada(n); const l = LAGU[this.lagu]; if (l && n === l[this.langkah]) { this.langkah++; if (this.langkah >= l.length) { this.langkah = 0; this.beri('Wah, lagunya selesai! 👏', 'bagus'); } } }, giliran(n) { return this.lagu && LAGU[this.lagu][this.langkah] === n; }, pilihLagu(l) { this.lagu = this.lagu === l ? '' : l; this.langkah = 0; },
        // foto
        modeFoto(y) { this.foto = S.foto = y; this.panel = null; S.tahan = false; lepas(); D?.foto(y); },
        async jepret() { if (this.hitungFoto) return; D.ajakFoto(); for (let i = 3; i > 0; i--) { this.hitungFoto = i; await new Promise((r) => setTimeout(r, 900)); } this.hitungFoto = 0; const b = await D.jepret(); this.blitz = true; setTimeout(() => (this.blitz = false), 350); if (! b) return this.beri('Fotonya gagal disimpan', 'jelek'); const a = document.createElement('a'); a.href = URL.createObjectURL(b); a.download = `manggatar-tahun-baru-${cfg.tahun}.jpg`; a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 5000); this.beri('Fotonya tersimpan 📸', 'bagus'); },
        stikMulai(e) { kotakStik = this.$refs.stik.getBoundingClientRect(); e.target.setPointerCapture?.(e.pointerId); this.stikGerak(e); },
        stikGerak(e) { if (! kotakStik) return; const r = kotakStik; let x = (e.clientX - r.left - r.width / 2) / (r.width / 2), y = (e.clientY - r.top - r.height / 2) / (r.height / 2); const p = Math.hypot(x, y); if (p > 1) { x /= p; y /= p; } this.stik = { x, y }; S.input.x = p < 0.15 ? 0 : x; S.input.y = p < 0.15 ? 0 : y; },
        stikLepas() { kotakStik = null; this.stik = { x: 0, y: 0 }; S.input.x = S.input.y = 0; },
    };
}
