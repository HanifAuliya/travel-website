// Suara Malam Tahun Baru, dibuat langsung di browser (tanpa file): piano, dentuman & siulan kembang api.
export function suara() {
    let k = null, induk, gema, mati = localStorage.getItem('pesta-bisu') === '1', derau;
    const siap = () => {
        if (k || mati) return k?.state === 'suspended' ? k.resume() : null;
        try { k = new (window.AudioContext || window.webkitAudioContext)(); } catch { return null; }
        induk = k.createGain(); induk.gain.value = 0.7; const tekan = k.createDynamicsCompressor(); induk.connect(tekan).connect(k.destination);
        derau = k.createBuffer(1, k.sampleRate * 2, k.sampleRate); const d = derau.getChannelData(0); for (let i = 0; i < d.length; i++) d[i] = Math.random() * 2 - 1;
        const ir = k.createBuffer(2, k.sampleRate * 1.8, k.sampleRate); for (let c = 0; c < 2; c++) { const q = ir.getChannelData(c); for (let i = 0; i < q.length; i++) q[i] = (Math.random() * 2 - 1) * Math.pow(1 - i / q.length, 3); } gema = k.createConvolver(); gema.buffer = ir; const g = k.createGain(); g.gain.value = 0.22; gema.connect(g).connect(induk);
    };
    const bunyi = () => k && ! mati && k.state === 'running';
    return {
        siap, get mati() { return mati; },
        bisu(y) { mati = y; localStorage.setItem('pesta-bisu', y ? '1' : '0'); if (y) k?.suspend(); else { siap(); k?.resume(); } },
        /** n: 0 = C4 … 23 = B5 */
        nada(n, keras = 1, jeda = 0) {
            if (! bunyi() || keras < 0.03) return; const t = k.currentTime + jeda, f = 261.626 * 2 ** (n / 12), g = k.createGain(), lp = k.createBiquadFilter(); lp.type = 'lowpass'; lp.frequency.setValueAtTime(f * 7, t); lp.frequency.exponentialRampToValueAtTime(f * 2, t + 1.2);
            g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(0.32 * keras, t + 0.006); g.gain.exponentialRampToValueAtTime(0.1 * keras, t + 0.35); g.gain.exponentialRampToValueAtTime(0.0001, t + 2.3);
            for (const [m, a, dt] of [[1, 0.6, 0], [1, 0.35, 4], [2, 0.28, -3], [3, 0.11, 0], [4, 0.05, 0]]) { const o = k.createOscillator(), q = k.createGain(); o.type = m === 1 && dt ? 'triangle' : 'sine'; o.frequency.value = f * m; o.detune.value = dt; q.gain.value = a; o.connect(q).connect(lp); o.start(t); o.stop(t + 2.4); } lp.connect(g); g.connect(induk); g.connect(gema);
        },
        dor(jauh, u = 1) {
            if (! bunyi()) return; const t = k.currentTime + Math.min(0.5, jauh / 340), v = Math.min(0.5, (0.42 * u * 45) / (45 + jauh)), s = k.createBufferSource(), f = k.createBiquadFilter(), g = k.createGain(); s.buffer = derau; f.type = 'lowpass'; f.frequency.setValueAtTime(900, t); f.frequency.exponentialRampToValueAtTime(70, t + 0.9); g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(v, t + 0.015); g.gain.exponentialRampToValueAtTime(0.0001, t + 1.3); s.connect(f).connect(g); g.connect(induk); g.connect(gema); s.start(t, Math.random() * 0.5, 1.4);
            const c = k.createBufferSource(), h = k.createBiquadFilter(), q = k.createGain(); c.buffer = derau; h.type = 'highpass'; h.frequency.value = 3800; q.gain.setValueAtTime(0.0001, t + 0.35); for (let i = 0; i < 12; i++) { const w = t + 0.4 + i * 0.075 + Math.random() * 0.05; q.gain.setValueAtTime(v * 0.13 * Math.random(), w); q.gain.exponentialRampToValueAtTime(0.0001, w + 0.03); } c.connect(h).connect(q).connect(induk); c.start(t, 0, 1.6);
        },
        siul(jauh) { if (! bunyi() || jauh > 110) return; const t = k.currentTime, o = k.createOscillator(), g = k.createGain(); o.frequency.setValueAtTime(700, t); o.frequency.exponentialRampToValueAtTime(1900, t + 1.2); g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(0.022, t + 0.2); g.gain.exponentialRampToValueAtTime(0.0001, t + 1.3); o.connect(g).connect(induk); o.start(t); o.stop(t + 1.35); },
        detik(akhir) { this.nada(akhir ? 12 : 7, 0.6); },
        tutup() { k?.close(); k = null; },
    };
}
