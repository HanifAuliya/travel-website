// Suara Malam Tahun Baru, dibuat langsung di browser (tanpa file): piano, dentuman & siulan kembang api.
import { lagu, putar } from './pesta-musik';

const TAU = Math.PI * 2;
export function suara() {
    let k = null, induk, gema, mati = localStorage.getItem('pesta-bisu') === '1', derau, percik, senar, ramai = [], naikan = [], main = null, volume = 0.6, redam = false;
    const siap = () => {
        if (k || mati) return k?.state === 'suspended' ? k.resume() : null;
        try { k = new (window.AudioContext || window.webkitAudioContext)(); } catch { return null; }
        induk = k.createGain(); induk.gain.value = 0.7; const tekan = k.createDynamicsCompressor(); induk.connect(tekan).connect(k.destination);
        derau = k.createBuffer(1, k.sampleRate * 2, k.sampleRate); const d = derau.getChannelData(0); for (let i = 0; i < d.length; i++) d[i] = Math.random() * 2 - 1;
        senar = k.createPeriodicWave(new Float32Array(9), new Float32Array([0, 1, 0.46, 0.3, 0.13, 0.09, 0.05, 0.03, 0.015]));
        percik = k.createBuffer(1, k.sampleRate * 2, k.sampleRate); const pd = percik.getChannelData(0); for (let i = 0; i < 85; i++) { const x = Math.pow(Math.random(), 1.3), a = Math.floor(x * 1.85 * k.sampleRate), kuat = (1 - x) * Math.min(1, x * 5 + 0.15) * (0.3 + Math.random() * 0.7), f = (1100 + Math.random() * 1700) * TAU / k.sampleRate, n = Math.floor(k.sampleRate * 0.014); for (let j = 0; j < n && a + j < pd.length; j++) pd[a + j] += Math.sin(j * f) * kuat * Math.min(1, j / 20) * (1 - j / n) ** 3; }
        const ir = k.createBuffer(2, k.sampleRate * 1.8, k.sampleRate); for (let c = 0; c < 2; c++) { const q = ir.getChannelData(c); for (let i = 0; i < q.length; i++) q[i] = (Math.random() * 2 - 1) * Math.pow(1 - i / q.length, 3); } gema = k.createConvolver(); gema.buffer = ir; const g = k.createGain(); g.gain.value = 0.22; gema.connect(g).connect(induk);
    };
    const jalur = (p) => { const q = k.createStereoPanner?.() ?? k.createGain(); if (q.pan) q.pan.value = p; q.connect(induk); q.connect(gema); return q; };
    const bunyi = () => k && ! mati && k.state === 'running';
    return {
        siap, get mati() { return mati; },
        bisu(y) { mati = y; localStorage.setItem('pesta-bisu', y ? '1' : '0'); if (y) k?.suspend(); else { siap(); k?.resume(); } },
        /** n: 0 = C2 … 60 = C7, sama dengan 61 tuts di layar */
        nada(n, keras = 1, jeda = 0) {
            if (! bunyi() || keras < 0.03) return; const t = k.currentTime + jeda, f = 65.4064 * 2 ** (n / 12), l = 3.6 - n * 0.033, g = k.createGain(), lp = k.createBiquadFilter(), v = 0.3 * keras * (n < 20 ? 1.2 : n > 44 ? 0.8 : 1); lp.type = 'lowpass'; lp.frequency.setValueAtTime(Math.min(12000, f * 9 + 400), t); lp.frequency.exponentialRampToValueAtTime(Math.min(9000, f * 2.2 + 200), t + l * 0.5);
            g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(v, t + 0.005); g.gain.exponentialRampToValueAtTime(v * 0.38, t + 0.3); g.gain.exponentialRampToValueAtTime(0.0001, t + l);
            for (const d of [-2.5, 2.5]) { const o = k.createOscillator(); o.setPeriodicWave(senar); o.frequency.value = f; o.detune.value = d; o.connect(lp); o.start(t); o.stop(t + l + 0.05); } lp.connect(g); g.connect(induk); g.connect(gema);
            const s = k.createBufferSource(), q = k.createGain(), b = k.createBiquadFilter(); s.buffer = derau; b.type = 'bandpass'; b.frequency.value = 1400 + n * 45; q.gain.setValueAtTime(0.05 * keras, t); q.gain.exponentialRampToValueAtTime(0.0001, t + 0.03); s.connect(b).connect(q).connect(induk); s.start(t, Math.random(), 0.04); // ketukan palu
        },
        /** Kembang api meledak: "bum" empuk + percikan halus + denting lembut. Sengaja minim desis biar nggak berisik. b = bentuknya, p = kiri/kanan (-1…1) */
        dor(jauh, u = 1, b = 0, p = 0) {
            if (! bunyi()) return; const kini = k.currentTime; ramai = ramai.filter((x) => kini - x < 1.5); if (ramai.length > 5) return; ramai.push(kini); const t = kini + Math.min(0.45, jauh / 340), v = Math.min(0.8, (0.8 * u * 50) / (50 + jauh)) / Math.sqrt(ramai.length), keluar = jalur(p);
            const o = k.createOscillator(), og = k.createGain(); o.frequency.setValueAtTime(105, t); o.frequency.exponentialRampToValueAtTime(42, t + 0.5); og.gain.setValueAtTime(0.0001, t); og.gain.exponentialRampToValueAtTime(v * 0.8, t + 0.03); og.gain.exponentialRampToValueAtTime(0.0001, t + 0.9); o.connect(og).connect(keluar); o.start(t); o.stop(t + 0.95);
            const s = k.createBufferSource(), f = k.createBiquadFilter(), g = k.createGain(); s.buffer = derau; f.type = 'lowpass'; f.frequency.setValueAtTime(420, t); f.frequency.exponentialRampToValueAtTime(70, t + 0.9); g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(v * 0.4, t + 0.03); g.gain.exponentialRampToValueAtTime(0.0001, t + 1.3); s.connect(f).connect(g).connect(keluar); s.start(t, Math.random() * 0.3, 1.35);
            if (ramai.length > 3) return; const c = k.createBufferSource(), q = k.createGain(); c.buffer = percik; c.playbackRate.value = b >= 4 ? 0.7 : 0.95; q.gain.value = v * (b >= 4 ? 0.22 : 0.13); c.connect(q).connect(keluar); c.start(t + 0.3);
            // denting pentatonik: berapa pun yang meledak bareng, nadanya tetap serasi
            const D = [523.25, 587.33, 659.26, 783.99, 880, 1046.5, 1174.66, 1318.5], a = Math.floor(Math.random() * 4); for (let i = 0; i < 5; i++) { const w = t + 0.15 + i * 0.16 + Math.random() * 0.04, n = k.createOscillator(), h = k.createGain(); n.frequency.value = D[a + 4 - i]; h.gain.setValueAtTime(0.0001, w); h.gain.exponentialRampToValueAtTime(v * 0.17, w + 0.02); h.gain.exponentialRampToValueAtTime(0.0001, w + 1.5); n.connect(h).connect(keluar); n.start(w); n.stop(w + 1.55); }
        },
        /** Meluncur: tiupan pelan yang naik, bukan siulan melengking */
        siul(jauh, l = 1.35, p = 0) {
            if (! bunyi() || jauh > 120) return; const kini = k.currentTime; naikan = naikan.filter((x) => kini - x < 1.2); if (naikan.length > 2) return; naikan.push(kini); const t = kini, v = 1 / (1 + jauh / 60), keluar = jalur(p), o = k.createOscillator(), g = k.createGain(), a = 330 + Math.random() * 90;
            o.frequency.setValueAtTime(a, t); o.frequency.exponentialRampToValueAtTime(a * 2, t + l); g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(0.022 * v, t + l * 0.45); g.gain.exponentialRampToValueAtTime(0.0001, t + l); o.connect(g).connect(keluar); o.start(t); o.stop(t + l + 0.05);
        },
        /** Musik latar. id null = berhenti. Posisinya dari jam server, jadi yang milih lagu sama mendengar bagian yang sama. */
        musik(id, jam, v = volume) {
            volume = v; if (main?.id === id) return; main?.berhenti(); main = null; if (! id || ! lagu(id)) return; siap(); if (k) main = putar(k, induk, gema, id, jam % lagu(id).lama, volume * (redam ? 0.25 : 1));
        },
        volumeMusik(v) { volume = v; main?.keras(volume * (redam ? 0.25 : 1), 0.2); },
        /** Musik dikecilkan waktu ada yang main piano atau kembang api utama */
        redam(y) { if (y === redam) return; redam = y; main?.keras(volume * (redam ? 0.25 : 1), 1.2); },
        detik(akhir) { this.nada(akhir ? 36 : 31, 0.6); },
        tutup() { main?.berhenti(); main = null; k?.close(); k = null; },
    };
}
