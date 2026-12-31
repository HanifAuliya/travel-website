// Musik latar Malam Tahun Baru: piano lembut + dawai, disusun dari not (tanpa file lagu). Karya klasik yang sudah bebas dipakai + dua lagu buatan sendiri.
const NADA = { C: 0, D: 2, E: 4, F: 5, G: 7, A: 9, B: 11 };
/** "F#4" → nomor MIDI */
export const midi = (s) => { const [, h, t, o] = s.match(/^([A-G])([#b]?)(-?\d)$/); return NADA[h] + (t === '#' ? 1 : t === 'b' ? -1 : 0) + (Number(o) + 1) * 12; };
const M = (s) => s.trim().split(/\s+/).map(midi);
/** "E5:2 D5 -:1" → [[nada, mulai, lama]…] dalam ketukan; tanpa angka = 1 ketuk, - = diam */
const melodi = (s, mulai = 0) => { const N = []; let t = mulai; for (const x of s.replace(/\|/g, ' ').trim().split(/\s+/)) { const [n, l = '1'] = x.split(':'); if (n !== '-') N.push([midi(n), t, Number(l)]); t += Number(l); } return N; };

function susun(bpm, ketuk, isi) {
    const N = [], d = 60 / bpm; isi((m, t, l, v = 0.5, j = 'p') => N.push({ t: t * d, m, l: l * d, v, j })); N.sort((a, b) => a.t - b.t); return { N, lama: ketuk * d };
}
/** Iringan petikan 4/4 per birama: akar–kwint–oktaf–terts, plus dawai tipis */
const petik = (p, i, akar, isi, v = 0.24) => { const [a, b, c] = M(isi), r = midi(akar); [r, b - 12 > r ? b - 12 : a, a, b, c, b, a, b].forEach((m, k) => p(m, i * 4 + k * 0.5, 1.4, k ? v : v + 0.1)); [a, b, c].forEach((m) => p(m, i * 4, 4.1, 0.16, 's')); };

const RESEP = {
    danau: () => susun(68, 64, (p) => {
        const A = [['F2', 'F3 A3 C4'], ['D2', 'F3 A3 D4'], ['Bb2', 'F3 Bb3 D4'], ['C2', 'E3 G3 C4'], ['F2', 'F3 A3 C4'], ['A2', 'E3 A3 C4'], ['Bb2', 'F3 Bb3 D4'], ['C2', 'E3 G3 Bb3'], ['D2', 'F3 A3 D4'], ['A2', 'E3 A3 C4'], ['Bb2', 'F3 Bb3 D4'], ['F2', 'F3 A3 C4'], ['G2', 'D3 G3 Bb3'], ['Bb2', 'F3 Bb3 D4'], ['C2', 'E3 G3 Bb3'], ['C2', 'E3 G3 C4']]; A.forEach(([a, c], i) => petik(p, i, a, c));
        melodi('A4:1.5 C5:.5 F5:2 | E5:.5 F5:.5 D5:1 A4:2 | Bb4:1.5 D5:.5 F5 D5 | C5:3 -:1 | A4:1.5 C5:.5 F5:2 | E5 C5 E5:2 | D5:1.5 C5:.5 Bb4 D5 | C5:3 C5 | F5:2 E5 D5 | C5:2 A4:2 | Bb4 C5 D5 F5 | C5:3 A4 | Bb4:1.5 D5:.5 G5:2 | F5:1.5 D5:.5 Bb4:2 | C5:2 Bb4 G4 | C5 D5 E5:2').forEach(([m, t, l]) => p(m, t, l * 1.15, 0.52));
    }),
    jumpa: () => susun(62, 64, (p) => {
        const A = [['A2', 'E3 A3 C4'], ['F2', 'F3 A3 C4'], ['C2', 'E3 G3 C4'], ['G2', 'D3 G3 B3'], ['A2', 'E3 A3 C4'], ['F2', 'F3 A3 C4'], ['C2', 'E3 G3 C4'], ['E2', 'E3 G#3 B3'], ['F2', 'F3 A3 C4'], ['G2', 'D3 G3 B3'], ['E2', 'E3 G3 B3'], ['A2', 'E3 A3 C4'], ['F2', 'F3 A3 C4'], ['G2', 'D3 G3 B3'], ['C2', 'E3 G3 C4'], ['E2', 'E3 G#3 B3']]; A.forEach(([a, c], i) => petik(p, i, a, c));
        melodi('E5:2 D5 C5 | A4:3 C5 | G4:2 C5 E5 | D5:4 | E5:2 D5 C5 | A4:2 F5 E5 | E5 D5 C5 D5 | B4:3 G#4 | A4 C5 F5:2 | E5:.5 D5:1.5 B4:2 | G4 B4 E5:2 | C5:3 B4 | A4:1.5 C5:.5 F5 E5 | D5:2 E5 D5 | C5:4 | B4:3 -:1').forEach(([m, t, l]) => p(m, t, l * 1.15, 0.52));
    }),
    peluk: () => susun(74, 64, (p) => {
        const A = [['Eb2', 'G3 Bb3 D4'], ['C2', 'G3 Bb3 Eb4'], ['Ab2', 'G3 C4 Eb4'], ['Bb2', 'F3 Ab3 D4'], ['Eb2', 'G3 Bb3 D4'], ['G2', 'F3 Bb3 D4'], ['Ab2', 'G3 C4 Eb4'], ['Ab2', 'F3 B3 Eb4'], ['C2', 'G3 Bb3 Eb4'], ['G2', 'F3 Bb3 D4'], ['Ab2', 'G3 C4 Eb4'], ['Eb2', 'G3 Bb3 D4'], ['F2', 'Ab3 C4 Eb4'], ['Bb2', 'F3 Ab3 D4'], ['Eb2', 'G3 Bb3 D4'], ['Bb2', 'F3 Ab3 C4']]; A.forEach(([a, c], i) => petik(p, i, a, c, 0.21));
        melodi('-:1 G4:.5 Bb4:.5 D5:2 | C5:1.5 Bb4:.5 G4:2 | -:1 Ab4:.5 C5:.5 Eb5 D5 | Bb4:3 -:1 | -:1 G4:.5 Bb4:.5 F5:2 | D5:1.5 C5:.5 Bb4:2 | C5 Eb5 G5:1.5 F5:.5 | Eb5:3 D5 | Eb5:1.5 D5:.5 C5 G4 | Bb4:3 G4:.5 Bb4:.5 | C5:1.5 D5:.5 Eb5 C5 | D5:2 Bb4:2 | Ab4 C5 Eb5:1.5 F5:.5 | D5:2 C5 Ab4 | G4:3 -:1 | -:2 F4 Ab4').forEach(([m, t, l]) => p(m, t, l * 1.2, 0.48));
    }),
    satie: () => susun(66, 96, (p) => { // Erik Satie, 1888
        for (let i = 0; i < 32; i++) { const g = i % 2 === 0, t = i * 3; p(midi(g ? 'G2' : 'D2'), t, 3.2, 0.36); M(g ? 'B3 D4 F#4' : 'A3 C#4 F#4').forEach((m) => { p(m, t + 1, 2.3, 0.2); p(m, t, 3, 0.09, 's'); }); }
        const L = '-:1 F#5 A5 | G5 F#5 C#5 | B4 C#5 D5 | A4:3 | F#4:9'; for (const [b, o, v] of [[4, 0, 0.5], [12, 0, 0.44], [20, -12, 0.46]]) melodi(L, b * 3).forEach(([m, t, l]) => p(m + o, t, l * 1.1, v));
    }),
    bulan: () => susun(52, 36, (p) => { // Ludwig van Beethoven, op. 27 no. 2, 1801
        const B = [['C#2 C#3', 4, 'G#3 C#4 E4', 4], ['B1 B2', 4, 'G#3 C#4 E4', 4], ['A1 A2', 2, 'A3 C#4 E4', 2], ['F#1 F#2', 2, 'A3 D4 F#4', 2], ['G#1 G#2', 2, 'G#3 C4 F#4', 1], [null, 0, 'G#3 C#4 E4', 1], ['G#1 G#2', 2, 'G#3 C#4 D#4', 1], [null, 0, 'F#3 C4 D#4', 1], ['C#2 G#2', 4, 'E3 G#3 C#4', 1], [null, 0, 'G#3 C#4 E4', 3], ['C2 G#2', 4, 'G#3 D#4 F#4', 4], ['C#2 C#3', 2, 'G#3 C#4 E4', 2], ['F#1 F#2', 2, 'A3 C#4 F#4', 2], ['B1 B2', 2, 'G#3 B3 E4', 2], ['B1 B2', 2, 'A3 B3 D#4', 2], ['E2 B2', 4, 'G#3 B3 E4', 4]];
        let t = 0; for (const [bas, l, c, n] of B) { if (bas) M(bas).forEach((m) => p(m, t, l * 1.05, 0.3)); const C = M(c); for (let i = 0; i < n * 3; i++) p(C[i % 3], t + i / 3, 0.9, i % 3 ? 0.19 : 0.24); t += n; }
        [['G#4', 19, 0.75], ['G#4', 19.75, 0.3], ['G#4', 20, 3], ['G#4', 23, 0.75], ['G#4', 23.75, 0.3], ['G#4', 24, 2], ['A4', 26, 2], ['G#4', 28, 2], ['F#4', 30, 1], ['B4', 31, 1], ['E4', 32, 4]].forEach(([n, a, l]) => p(midi(n), a, l * 1.1, 0.5));
    }),
    canon: () => susun(56, 96, (p) => { // Johann Pachelbel, ±1680
        const C = [['D2', 'F#3 A3 D4'], ['A2', 'E3 A3 C#4'], ['B2', 'F#3 B3 D4'], ['F#2', 'F#3 A3 C#4'], ['G2', 'G3 B3 D4'], ['D2', 'F#3 A3 D4'], ['G2', 'G3 B3 D4'], ['A2', 'E3 A3 C#4']]; for (let i = 0; i < 48; i++) { const [a, c] = C[i % 8], K = M(c), t = i * 2; p(midi(a), t, 2.3, 0.32); [0, 1, 2, 1].forEach((k, x) => p(K[k], t + x * 0.5, 1, 0.18)); K.forEach((m) => p(m, t, 2.1, 0.15, 's')); }
        melodi('F#5:2 E5:2 D5:2 C#5:2 B4:2 A4:2 B4:2 C#5:2', 16).forEach(([m, t, l]) => { p(m, t, l * 1.1, 0.46); }); melodi('D5:2 C#5:2 B4:2 A4:2 G4:2 F#4:2 G4:2 E4:2', 32).forEach(([m, t, l]) => { p(m, t, l * 1.1, 0.46); }); melodi('F#5:2 E5:2 D5:2 C#5:2 B4:2 A4:2 B4:2 C#5:2', 32).forEach(([m, t, l]) => p(m, t, l * 1.1, 0.34));
        for (const b of [48, 64]) melodi('D5 C#5 D5 D4 C#4 A4 E4 F#4 D4 D5 C#5 B4 C#5 F#5 A5 B5', b).forEach(([m, t, l]) => p(m, t, l * 1.3, 0.44)); melodi('G5 F#5 E5 G5 F#5 E5 D5 C#5 B4 A4 G4 F#4 E4 G4 F#4 E4', 80).forEach(([m, t, l]) => p(m, t, l * 1.3, 0.44));
    }),
    lama: () => susun(64, 68, (p) => { // Auld Lang Syne, lagu rakyat Skotlandia, dimainkan pelan
        const A = [['F2', 'F3 A3 C4'], ['C2', 'E3 G3 Bb3'], ['F2', 'F3 A3 C4'], ['Bb2', 'F3 Bb3 D4'], ['F2', 'F3 A3 C4'], ['C2', 'E3 G3 Bb3'], ['D2', 'F3 Bb3 D4'], ['F2', 'F3 A3 C4']]; for (let i = 0; i < 16; i++) { const [a, c] = A[i % 8]; petik(p, i + 0.25, a, c, 0.2); }
        melodi('C4 | F4:1.5 F4:.5 F4 A4 | G4:1.5 F4:.5 G4 A4 | F4:1.5 F4:.5 A4 C5 | D5:3 D5 | C5:1.5 A4:.5 A4 F4 | G4:1.5 F4:.5 G4 A4 | F4:1.5 D4:.5 D4 C4 | F4:3 D5 | C5:1.5 A4:.5 A4 F4 | G4:1.5 F4:.5 G4 D5 | C5:1.5 A4:.5 A4 C5 | D5:3 F5 | C5:1.5 A4:.5 A4 F4 | G4:1.5 F4:.5 G4 A4 | F4:1.5 D4:.5 D4 C4 | F4:3').forEach(([m, t, l]) => p(m, t, l * 1.15, 0.5));
    }),
};
export const MUSIK = [['danau', 'Lampu di Danau', 'Romantis, buatan sendiri'], ['jumpa', 'Sampai Jumpa 2026', 'Sedih, buatan sendiri'], ['peluk', 'Peluk Malam', 'Hangat, buatan sendiri'], ['satie', 'Gymnopédie No. 1', 'Tenang dan sendu, Satie'], ['bulan', 'Moonlight Sonata', 'Sedih dan dalam, Beethoven'], ['canon', 'Canon in D', 'Romantis, Pachelbel'], ['lama', 'Auld Lang Syne', 'Perpisahan tahun lama']];
const jadi = {}; export const lagu = (id) => RESEP[id] && (jadi[id] ??= RESEP[id]());

/** Pemutar: menjadwalkan not 2,5 detik ke depan, jadi tetap mulus walau layarnya lagi berat. posisi = detik ke berapa lagunya mulai. */
export function putar(k, tujuan, gema, id, posisi, keras) {
    const L = lagu(id), bus = k.createGain(), kirim = k.createGain(); kirim.gain.value = 0.55; bus.gain.setValueAtTime(0.0001, k.currentTime); bus.gain.exponentialRampToValueAtTime(Math.max(0.0002, keras), k.currentTime + 1.5); bus.connect(tujuan); bus.connect(kirim).connect(gema);
    const p0 = ((posisi % L.lama) + L.lama) % L.lama, t0 = k.currentTime + 0.1 - p0; let putaran = 0, i = L.N.findIndex((n) => n.t >= p0); if (i < 0) { i = 0; putaran = 1; }
    const senar = k.createPeriodicWave(new Float32Array(7), new Float32Array([0, 1, 0.32, 0.16, 0.06, 0.03, 0.015]));
    const bunyi = ({ m, l, v, j }, t) => {
        const f = 440 * 2 ** ((m - 69) / 12), g = k.createGain(), lp = k.createBiquadFilter(); lp.type = 'lowpass'; g.connect(bus); lp.connect(g);
        if (j === 's') { lp.frequency.value = 750; g.gain.setValueAtTime(0.0001, t); g.gain.linearRampToValueAtTime(v * 0.2, t + l * 0.35); g.gain.linearRampToValueAtTime(0.0001, t + l * 1.12); for (const d of [-6, 6]) { const o = k.createOscillator(); o.type = 'triangle'; o.frequency.value = f; o.detune.value = d; o.connect(lp); o.start(t); o.stop(t + l * 1.15); } return; }
        const a = Math.max(l, 0.6) + 1.1; lp.frequency.setValueAtTime(Math.min(6000, f * 5 + 300), t); lp.frequency.exponentialRampToValueAtTime(Math.min(3000, f * 1.8 + 200), t + a * 0.6); g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(v * 0.42, t + 0.012); g.gain.exponentialRampToValueAtTime(v * 0.15, t + 0.55); g.gain.exponentialRampToValueAtTime(0.0001, t + a);
        const o = k.createOscillator(); o.setPeriodicWave(senar); o.frequency.value = f; o.connect(lp); o.start(t); o.stop(t + a + 0.05);
    };
    const isi = () => { for (;;) { const n = L.N[i], t = t0 + putaran * L.lama + n.t; if (t > k.currentTime + 2.5) return; if (t > k.currentTime - 0.05) bunyi(n, Math.max(t, k.currentTime)); if (++i >= L.N.length) { i = 0; putaran++; } } };
    isi(); const jam = setInterval(isi, 500);
    return { id, keras(v, s = 0.6) { bus.gain.cancelScheduledValues(k.currentTime); bus.gain.setTargetAtTime(Math.max(0.0001, v), k.currentTime, s / 3); }, berhenti() { clearInterval(jam); this.keras(0, 0.6); setTimeout(() => { bus.disconnect(); kirim.disconnect(); }, 1500); } };
}
