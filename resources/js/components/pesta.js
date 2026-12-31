// Malam Tahun Baru: tombol, panel, piano di layar. Dunianya di pesta3d.js.
import { jamTeks, jamWita } from './pesta-jam';
import { MUSIK } from './pesta-musik';
import { bacaNot, dariTombol, hitam, HURUF, LAGU, urutPutih } from './pesta-piano';

const TAMPAK = 15; // tuts putih yang kelihatan sekaligus di HP
export default function pesta(cfg) {
    let D = null, aku, tPesan, detak, papanLama = cfg.papan, kotakStik = null, selesai = false; const tahan = {}, kunciCara = 'pesta-cara', S = { input: { x: 0, y: 0 }, tahan: false, foto: false };
    const arah = () => { S.input.x = (tahan.d || tahan.arrowright ? 1 : 0) - (tahan.a || tahan.arrowleft ? 1 : 0); S.input.y = (tahan.s || tahan.arrowdown ? 1 : 0) - (tahan.w || tahan.arrowup ? 1 : 0); };
    const lepas = () => { Object.keys(tahan).forEach((k) => (tahan[k] = false)); arah(); };
    const tekan = (e) => {
        if (! D) return; const k = e.key.toLowerCase(), turun = e.type === 'keydown'; if (k === 'escape' && turun && (aku.panel || aku.foto)) { aku.foto ? aku.modeFoto(false) : aku.tutup(); return; }
        if (e.target.closest?.('input, textarea, [contenteditable]') || turun && (e.ctrlKey || e.metaKey || e.altKey)) return;
        if (aku.panel === 'piano') { const n = dariTombol(e); if (n !== null || k === ' ') e.preventDefault(); if (n !== null && turun && ! e.repeat) aku.main(n); return; }
        if (['w', 'a', 's', 'd', 'arrowup', 'arrowdown', 'arrowleft', 'arrowright'].includes(k)) { if (k.startsWith('arrow')) e.preventDefault(); tahan[k] = turun; arah(); return; } if (k === ' ') e.preventDefault(); if (! turun || e.repeat) return;
        if (aku.panel === 'cara') { if (['enter', 'h', ' '].includes(k)) aku.tutup(); return; } if (aku.panel && ! (aku.panel === 'api' && k === 'f')) return;
        if (k === ' ') D.loncat(); else if (k === 'e') D.pakai(); else if (k === 'f') aku.luncur(); else if (k === 'l') aku.buka('lampion'); else if (k === 'g') D.tetes(); else if (k === 'c') aku.modeFoto(! aku.foto); else if (k === 'h') aku.buka('cara'); else if (k === 'm') aku.buka('musik'); else if ('1234'.includes(k)) D.joget(Number(k));
    };
    return {
        muat: true, gagal: false, sentuh: window.matchMedia('(pointer: coarse)').matches, h: { sisa: 1e9, tampil: false, ulang: false, dekat: '', k: 0, tetes: false, joget: 0, di: [], jam: '', puncak: '' }, aturM: 0, pesanJam: '', kirimJam: false, pesan: '', nada: 'info', panel: null, terkunci: false, putus: false, stik: { x: 0, y: 0 }, rayakan: false, bisu: localStorage.getItem('pesta-bisu') === '1',
        harapan: cfg.harapan, tulisan: '', kirimTulis: false, pesanPapan: '', yakinHapus: null, isiLampion: '', bentuk: 0, warna: 0, nyala: {}, lagu: '', langkah: 0, not: [], kena: {}, oktaf: 14, daftarMusik: MUSIK, musik: localStorage.getItem('pesta-musik') || '', volMusik: Number(localStorage.getItem('pesta-vol') ?? 60), tempelNot: false, notKu: localStorage.getItem('pesta-not') ?? '', foto: false, hitungFoto: 0, blitz: false, joget: false, daftarLagu: Object.keys(LAGU),
        async init() {
            aku = this; if (! localStorage.getItem(kunciCara)) this.buka('cara');
            Object.assign(S, { pesan: (t, n) => this.beri(t, n), terkunci: (y) => (this.terkunci = y), sambung: (y) => (this.putus = ! y), hud: (h) => (this.h = h), buka: (p) => (p ? this.buka(p) : (this.panel = null, S.tahan = false)), nada: (n, w) => { this.nyala[n] = w; setTimeout(() => delete this.nyala[n], 260); },
                tahunBaru: () => { this.rayakan = true; setTimeout(() => (this.rayakan = false), 9000); for (let i = 0; i < 5; i++) setTimeout(() => { const r = this.$root.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width * (0.2 + Math.random() * 0.6), r.top + r.height * 0.35); }, i * 700); } });
            detak = setInterval(() => this.baca(), 400); for (const n of ['keydown', 'keyup']) window.addEventListener(n, tekan); window.addEventListener('blur', lepas);
            try { const { buatPesta3D } = await import('./pesta3d'); if (selesai) return; D = buatPesta3D(this.$refs.kanvas, cfg, S); if (sessionStorage.getItem('uji')) window.__pesta = { D, S, aku: this, cfg }; } catch (e) { console.error(e); this.gagal = true; } this.muat = false;
            // Browser baru boleh bunyi setelah disentuh: lagu yang dipilih sebelumnya lanjut di sentuhan pertama
            for (const e of ['pointerdown', 'keydown']) window.addEventListener(e, () => ! selesai && this.lanjutMusik(), { once: true });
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
        diam() { this.bisu = ! this.bisu; D?.bunyi.bisu(this.bisu); this.lanjutMusik(); }, lanjutMusik() { if (this.musik && ! this.bisu) D?.musik(this.musik, this.volMusik / 100); },
        luncur() { const t = performance.now(); if (t - (this.tL ?? 0) < 750) return; this.tL = t; D?.kembang(this.bentuk, this.warna); },
        lepasLampion() { D?.lampion(this.isiLampion.trim().slice(0, 60)); this.isiLampion = ''; this.tutup(); },
        async tempel() { if (this.kirimTulis || this.tulisan.trim().length < 2) return; this.kirimTulis = true; this.pesanPapan = ''; const g = await this.$wire.tulisHarapan(this.tulisan).catch(() => 'Gagal terkirim, coba lagi ya.'); this.kirimTulis = false; if (g) this.pesanPapan = g; else { this.tulisan = ''; this.pesanPapan = 'Sudah ditempel 🤍'; this.baca(); } },
        async hapus(id) { if (this.yakinHapus !== id) { this.yakinHapus = id; return; } this.yakinHapus = null; await this.$wire.hapusHarapan(id); this.baca(); },
        // musik latar: pilihan dan volumenya milik masing-masing
        pilihMusik(id) { this.musik = this.musik === id ? '' : id; try { localStorage.setItem('pesta-musik', this.musik); } catch { /* nggak apa-apa */ } if (this.musik && this.bisu) this.diam(); D?.musik(this.musik || null, this.volMusik / 100); }, aturVol() { try { localStorage.setItem('pesta-vol', this.volMusik); } catch { /* nggak apa-apa */ } D?.bunyi.volumeMusik(this.volMusik / 100); },
        // piano
        hitam, huruf: (n) => HURUF[n], kiri: (n) => ((urutPutih(n) + (hitam(n) ? 1 : 0)) / 36) * 100,
        // Di HP jari nggak sampai: cukup pencet nada teratasnya, chord-nya ikut bunyi. Di laptop semua hurufnya dipencet, urutannya bebas.
        main(n) { const L = this.not[this.langkah]; if (! L) return D?.nada(n); if (this.sentuh && n === Math.max(...L.n)) { L.n.forEach((x) => D?.nada(x)); return this.maju(); } D?.nada(n); if (! this.sentuh && L.n.includes(n)) { this.kena[n] = true; if (L.n.every((x) => this.kena[x])) this.maju(); } },
        maju() { this.kena = {}; this.langkah++; if (this.langkah >= this.not.length) { this.langkah = 0; this.beri('Wah, lagunya selesai! 👏', 'bagus'); } this.susul(); },
        giliran(n) { const L = this.not[this.langkah]; return !! L && (this.sentuh ? n === Math.max(...L.n) : L.n.includes(n) && ! this.kena[n]); },
        susul() { const L = this.not[this.langkah]; if (! L) return; const u = urutPutih(Math.max(...L.n)); if (u < this.oktaf || u > this.oktaf + TAMPAK - 2) this.oktaf = Math.max(0, Math.min(36 - TAMPAK, u - 7)); },
        geserPiano(d) { this.oktaf = Math.max(0, Math.min(36 - TAMPAK, this.oktaf + d * 7)); }, barisNot() { const a = Math.max(0, this.langkah - 3); return this.not.slice(a, a + 26).map((x, i) => ({ t: x.t, i: a + i })); },
        pasangLagu(l, teks) { this.lagu = l; this.not = l ? bacaNot(teks) : []; this.langkah = 0; this.kena = {}; this.susul(); }, pilihLagu(l) { this.tempelNot = false; this.pasangLagu(this.lagu === l ? '' : l, LAGU[l]); },
        pakaiNot() { if (! bacaNot(this.notKu).length) return this.beri('Notnya belum kebaca. Contoh: t [8wt] o p', 'jelek'); try { localStorage.setItem('pesta-not', this.notKu.slice(0, 6000)); } catch { /* penuh */ } this.tempelNot = false; this.pasangLagu('Not sendiri', this.notKu); },
        // foto
        modeFoto(y) { this.foto = S.foto = y; this.panel = null; S.tahan = false; lepas(); D?.foto(y); },
        async jepret() { if (this.hitungFoto) return; D.ajakFoto(); for (let i = 3; i > 0; i--) { this.hitungFoto = i; await new Promise((r) => setTimeout(r, 900)); } this.hitungFoto = 0; const b = await D.jepret(); this.blitz = true; setTimeout(() => (this.blitz = false), 350); if (! b) return this.beri('Fotonya gagal disimpan', 'jelek'); const a = document.createElement('a'); a.href = URL.createObjectURL(b); a.download = `manggatar-tahun-baru-${cfg.tahun}.jpg`; a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 5000); this.beri('Fotonya tersimpan 📸', 'bagus'); },
        stikMulai(e) { kotakStik = this.$refs.stik.getBoundingClientRect(); e.target.setPointerCapture?.(e.pointerId); this.stikGerak(e); },
        stikGerak(e) { if (! kotakStik) return; const r = kotakStik; let x = (e.clientX - r.left - r.width / 2) / (r.width / 2), y = (e.clientY - r.top - r.height / 2) / (r.height / 2); const p = Math.hypot(x, y); if (p > 1) { x /= p; y /= p; } this.stik = { x, y }; S.input.x = p < 0.15 ? 0 : x; S.input.y = p < 0.15 ? 0 : y; },
        stikLepas() { kotakStik = null; this.stik = { x: 0, y: 0 }; S.input.x = S.input.y = 0; },
    };
}
