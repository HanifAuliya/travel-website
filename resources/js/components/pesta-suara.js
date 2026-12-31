// Suara Malam Tahun Baru, dibuat langsung di browser (tanpa file): piano, dentuman & siulan kembang api.
export function suara() {
    let k = null, induk, gema, mati = localStorage.getItem('pesta-bisu') === '1', derau, percik, senar, ramai = [];
    const siap = () => {
        if (k || mati) return k?.state === 'suspended' ? k.resume() : null;
        try { k = new (window.AudioContext || window.webkitAudioContext)(); } catch { return null; }
        induk = k.createGain(); induk.gain.value = 0.7; const tekan = k.createDynamicsCompressor(); induk.connect(tekan).connect(k.destination);
        derau = k.createBuffer(1, k.sampleRate * 2, k.sampleRate); const d = derau.getChannelData(0); for (let i = 0; i < d.length; i++) d[i] = Math.random() * 2 - 1;
        senar = k.createPeriodicWave(new Float32Array(9), new Float32Array([0, 1, 0.46, 0.3, 0.13, 0.09, 0.05, 0.03, 0.015]));
        percik = k.createBuffer(1, k.sampleRate * 2, k.sampleRate); const pd = percik.getChannelData(0); for (let i = 0; i < 230; i++) { const x = Math.pow(Math.random(), 1.4), a = Math.floor(x * 1.9 * k.sampleRate), kuat = (1 - x) * Math.min(1, x * 6 + 0.2) * (0.25 + Math.random() * 0.75), n = Math.floor(k.sampleRate * (0.002 + Math.random() * 0.006)); let l = 0; for (let j = 0; j < n && a + j < pd.length; j++) { const r = Math.random() * 2 - 1; pd[a + j] += (r - l) * 0.5 * kuat * (1 - j / n) ** 2; l = r; } }
        const ir = k.createBuffer(2, k.sampleRate * 1.8, k.sampleRate); for (let c = 0; c < 2; c++) { const q = ir.getChannelData(c); for (let i = 0; i < q.length; i++) q[i] = (Math.random() * 2 - 1) * Math.pow(1 - i / q.length, 3); } gema = k.createConvolver(); gema.buffer = ir; const g = k.createGain(); g.gain.value = 0.22; gema.connect(g).connect(induk);
    };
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
        /** Kembang api meledak: dentuman dalam + gemerisik percikan + denting lembut. b = bentuknya, p = kiri/kanan (-1…1) */
        dor(jauh, u = 1, b = 0, p = 0) {
            if (! bunyi()) return; const t = k.currentTime + Math.min(0.45, jauh / 340), v = Math.min(0.5, (0.46 * u * 50) / (50 + jauh)), kini = k.currentTime; ramai = ramai.filter((x) => kini - x < 1.2); ramai.push(kini); const sepi = 1 / Math.sqrt(ramai.length), keluar = k.createStereoPanner?.() ?? k.createGain(); if (keluar.pan) keluar.pan.value = p; keluar.connect(induk); keluar.connect(gema);
            const o = k.createOscillator(), og = k.createGain(); o.frequency.setValueAtTime(125, t); o.frequency.exponentialRampToValueAtTime(36, t + 0.45); og.gain.setValueAtTime(0.0001, t); og.gain.exponentialRampToValueAtTime(v * 1.15 * sepi, t + 0.012); og.gain.exponentialRampToValueAtTime(0.0001, t + 0.75); o.connect(og).connect(keluar); o.start(t); o.stop(t + 0.8);
            const s = k.createBufferSource(), f = k.createBiquadFilter(), g = k.createGain(); s.buffer = derau; f.type = 'lowpass'; f.frequency.setValueAtTime(1500, t); f.frequency.exponentialRampToValueAtTime(90, t + 1.1); g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(v * 0.75 * sepi, t + 0.01); g.gain.exponentialRampToValueAtTime(0.0001, t + 1.6); s.connect(f).connect(g).connect(keluar); s.start(t, Math.random() * 0.3, 1.65);
            if (ramai.length > 7) return; const lama = b >= 4 ? 1.35 : 1, c = k.createBufferSource(), q = k.createGain(); c.buffer = percik; c.playbackRate.value = (0.85 + Math.random() * 0.3) / lama; q.gain.value = v * (b >= 4 ? 0.7 : 0.45) * sepi; c.connect(q).connect(keluar); c.start(t + 0.22);
            // denting pentatonik: berapa pun yang meledak bareng, nadanya tetap serasi
            const D = [523.25, 587.33, 659.26, 783.99, 880, 1046.5, 1174.66, 1318.5, 1567.98], a = Math.floor(Math.random() * 4); for (let i = 0; i < 5; i++) { const w = t + 0.12 + i * 0.13 + Math.random() * 0.04, n = k.createOscillator(), h = k.createGain(); n.frequency.value = D[Math.max(0, a + 4 - i)] * (b === 2 || b === 3 ? 2 : 1); h.gain.setValueAtTime(0.0001, w); h.gain.exponentialRampToValueAtTime(v * 0.13 * sepi, w + 0.012); h.gain.exponentialRampToValueAtTime(0.0001, w + 1.1); n.connect(h).connect(keluar); n.start(w); n.stop(w + 1.15); }
        },
        /** Meluncur: siulan yang naik dan sedikit bergetar + desis ekornya */
        siul(jauh, l = 1.35, p = 0) {
            if (! bunyi() || jauh > 120) return; const t = k.currentTime, v = 1 / (1 + jauh / 60), keluar = k.createStereoPanner?.() ?? k.createGain(); if (keluar.pan) keluar.pan.value = p; keluar.connect(induk); keluar.connect(gema); const o = k.createOscillator(), g = k.createGain(), gt = k.createOscillator(), gg = k.createGain(), a = 560 + Math.random() * 160;
            o.frequency.setValueAtTime(a, t); o.frequency.exponentialRampToValueAtTime(a * 2.9, t + l); gt.frequency.value = 17; gg.gain.value = 26; gt.connect(gg).connect(o.frequency); g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(0.045 * v, t + l * 0.3); g.gain.exponentialRampToValueAtTime(0.0001, t + l); o.connect(g).connect(keluar);
            const s = k.createBufferSource(), f = k.createBiquadFilter(), q = k.createGain(); s.buffer = derau; f.type = 'bandpass'; f.Q.value = 0.8; f.frequency.setValueAtTime(900, t); f.frequency.exponentialRampToValueAtTime(3600, t + l); q.gain.setValueAtTime(0.09 * v, t); q.gain.exponentialRampToValueAtTime(0.0001, t + l); s.connect(f).connect(q).connect(keluar); s.start(t, Math.random() * 0.4, l); for (const x of [o, gt]) { x.start(t); x.stop(t + l + 0.05); }
        },
        detik(akhir) { this.nada(akhir ? 36 : 31, 0.6); },
        tutup() { k?.close(); k = null; },
    };
}
