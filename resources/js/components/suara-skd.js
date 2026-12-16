// Efek suara Latihan SKD, disintesis langsung pakai Web Audio (tanpa file audio).
// Dipanggil dari Blade: suara('benar'), suara('salah'), dst. Bisa dimatikan lewat tombol 🔊/🔇
// (tersimpan di localStorage). Browser baru mengizinkan suara setelah ada klik/ketukan pertama.

const KUNCI = 'skd.suara';
let ctx = null;

const nyala = () => localStorage.getItem(KUNCI) !== 'mati';

function siapkan() {
    if (! ctx) {
        const AC = window.AudioContext || window.webkitAudioContext;
        if (! AC) return null;
        ctx = new AC();
    }
    if (ctx.state === 'suspended') ctx.resume();
    return ctx;
}

/** Satu nada: frekuensi (bisa meluncur ke `ke`), mulai `t` detik lagi, selama `lama` detik. */
function nada(frek, t = 0, lama = 0.15, { jenis = 'sine', keras = 0.25, ke = null } = {}) {
    const mulai = ctx.currentTime + t;
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.type = jenis;
    osc.frequency.setValueAtTime(frek, mulai);
    if (ke) osc.frequency.exponentialRampToValueAtTime(ke, mulai + lama);
    gain.gain.setValueAtTime(0.0001, mulai);
    gain.gain.exponentialRampToValueAtTime(keras, mulai + 0.012);
    gain.gain.exponentialRampToValueAtTime(0.0001, mulai + lama);
    osc.connect(gain).connect(ctx.destination);
    osc.start(mulai);
    osc.stop(mulai + lama + 0.02);
}

/** Desis (noise) tersaring — buat suara kertas/sobekan selotip. */
function desis(t = 0, lama = 0.25, { dari = 600, ke = 3000, keras = 0.18 } = {}) {
    const mulai = ctx.currentTime + t;
    const buf = ctx.createBuffer(1, Math.ceil(ctx.sampleRate * lama), ctx.sampleRate);
    const data = buf.getChannelData(0);
    for (let i = 0; i < data.length; i++) data[i] = Math.random() * 2 - 1;
    const src = ctx.createBufferSource();
    src.buffer = buf;
    const filter = ctx.createBiquadFilter();
    filter.type = 'bandpass';
    filter.Q.value = 1.2;
    filter.frequency.setValueAtTime(dari, mulai);
    filter.frequency.exponentialRampToValueAtTime(ke, mulai + lama);
    const gain = ctx.createGain();
    gain.gain.setValueAtTime(0.0001, mulai);
    gain.gain.exponentialRampToValueAtTime(keras, mulai + 0.03);
    gain.gain.exponentialRampToValueAtTime(0.0001, mulai + lama);
    src.connect(filter).connect(gain).connect(ctx.destination);
    src.start(mulai);
}

const EFEK = {
    // soal baru ditempel: srett kertas + "tuk"
    soal: () => { desis(0, 0.22, { dari: 800, ke: 4000 }); nada(520, 0.18, 0.08, { jenis: 'triangle', keras: 0.18 }); },
    // pencet jawaban
    klik: () => nada(660, 0, 0.07, { jenis: 'triangle', keras: 0.22, ke: 880 }),
    // benar: ding-ding naik + kilau
    benar: () => { [784, 988, 1319].forEach((f, i) => nada(f, i * 0.09, 0.28, { jenis: 'triangle', keras: 0.22 })); nada(2637, 0.3, 0.25, { keras: 0.06 }); },
    // TKP bukan yang terbaik tapi dapat poin
    lumayan: () => { nada(587, 0, 0.16, { jenis: 'triangle' }); nada(740, 0.12, 0.22, { jenis: 'triangle' }); },
    // salah: "bwomp" turun
    salah: () => { nada(220, 0, 0.18, { jenis: 'sawtooth', keras: 0.12, ke: 180 }); nada(165, 0.17, 0.35, { jenis: 'sawtooth', keras: 0.12, ke: 110 }); },
    // waktu habis / nggak sempat jawab
    habis: () => { nada(880, 0, 0.1, { jenis: 'square', keras: 0.08 }); nada(880, 0.15, 0.1, { jenis: 'square', keras: 0.08 }); nada(440, 0.3, 0.3, { jenis: 'square', keras: 0.08, ke: 330 }); },
    // detak 5 detik terakhir
    detak: () => nada(1200, 0, 0.04, { jenis: 'square', keras: 0.07 }),
    // ada yang pencet siap / masuk room
    pop: () => nada(440, 0, 0.09, { keras: 0.25, ke: 990 }),
    masuk: () => { nada(523, 0, 0.1, { jenis: 'triangle' }); nada(784, 0.08, 0.16, { jenis: 'triangle' }); },
    // live score: drumroll pendek + "ta-da"
    klasemen: () => {
        for (let i = 0; i < 10; i++) desis(i * 0.045, 0.05, { dari: 200, ke: 300, keras: 0.12 });
        [523, 659, 784].forEach((f) => nada(f, 0.5, 0.45, { jenis: 'triangle', keras: 0.14 }));
    },
    // Ular Tangga: dadu dikocok (kletak-kletuk), bidak melangkah, naik tangga, meluncur di ular
    dadu: () => { [0, 0.07, 0.15, 0.26, 0.4, 0.58].forEach((t, i) => { desis(t, 0.05, { dari: 1800, ke: 2600, keras: 0.16 }); nada(300 + i * 37, t, 0.04, { jenis: 'square', keras: 0.05 }); }); },
    langkah: () => nada(740, 0, 0.06, { jenis: 'triangle', keras: 0.14, ke: 990 }),
    naik: () => { [523, 587, 659, 784, 880, 1047, 1175].forEach((f, i) => nada(f, i * 0.12, 0.14, { jenis: 'triangle', keras: 0.15 })); },
    turun: () => { desis(0, 0.5, { dari: 300, ke: 2400, keras: 0.1 }); nada(880, 0.3, 1.1, { jenis: 'sawtooth', keras: 0.08, ke: 110 }); },
    // Juragan: koin berdenting
    koin: () => { [1568, 2093, 2637].forEach((f, i) => nada(f, i * 0.06, 0.18, { jenis: 'triangle', keras: 0.09 })); },
    // hasil akhir: fanfare
    menang: () => {
        [[523, 0], [659, 0.14], [784, 0.28], [1047, 0.42]].forEach(([f, t]) => nada(f, t, 0.22, { jenis: 'square', keras: 0.09 }));
        [523, 659, 784, 1047].forEach((f) => nada(f, 0.62, 0.8, { jenis: 'triangle', keras: 0.12 }));
    },
};

export function suara(nama) {
    if (! nyala() || ! EFEK[nama] || ! siapkan() || ctx.state !== 'running') return;
    try { EFEK[nama](); } catch (e) { /* suara cuma bumbu, jangan sampai bikin error */ }
}

export function setupSuaraSkd() {
    window.suara = suara;
    // Buka kunci audio di interaksi pertama (aturan autoplay browser)
    const buka = () => siapkan();
    window.addEventListener('pointerdown', buka, { passive: true });
    window.addEventListener('keydown', buka);

    window.suaraSkd = () => ({
        nyala: nyala(),
        ganti() {
            this.nyala = ! this.nyala;
            localStorage.setItem(KUNCI, this.nyala ? 'nyala' : 'mati');
            if (this.nyala) { siapkan(); setTimeout(() => suara('pop'), 30); }
        },
    });
}
