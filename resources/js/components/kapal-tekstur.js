// Tekstur Kapal Hantu, digambar langsung di browser (nggak ada berkas gambar). Warnanya netral: dikali warna ruangan.
import * as THREE from 'three';

export function tekstur(lebar, tinggi, lukis, ulang = false) {
    const c = document.createElement('canvas'); c.width = lebar; c.height = tinggi; lukis(c.getContext('2d'));
    const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = 4;
    if (ulang) t.wrapS = t.wrapT = THREE.RepeatWrapping;
    return t;
}
export const papanKayu = () => tekstur(256, 256, (g) => {
    for (let i = 0; i < 4; i++) {
        g.fillStyle = ['#F4F0EA', '#E6E0D6', '#FFFFFF', '#EBE5DC'][i]; g.fillRect(0, i * 64, 256, 64);
        g.strokeStyle = 'rgba(70,45,25,.16)'; g.lineWidth = 2;
        for (let k = 0; k < 4; k++) { const y = i * 64 + 11 + k * 14; g.beginPath(); g.moveTo(0, y); g.bezierCurveTo(80, y + 6 - k * 3, 170, y - 6 + k * 2, 256, y); g.stroke(); }
        g.fillStyle = 'rgba(50,30,15,.6)'; g.fillRect(0, i * 64, 256, 4); g.fillRect((i * 97 + 30) % 256, i * 64, 4, 64);
        g.beginPath(); g.arc((i * 97 + 44) % 256, i * 64 + 18, 3, 0, 7); g.arc((i * 97 + 44) % 256, i * 64 + 48, 3, 0, 7); g.fill();
    }
}, true);

const N = 512, acak = (s) => () => { s = (s * 16807) % 2147483647; return s / 2147483647; };
const abu = (v, hangat = 0) => `rgb(${v},${v - hangat},${v - hangat * 2})`;
/** Serat kayu mendatar di kotak x,y,w,h; ujung kiri & kanan ketemu di garis yang sama */
const serat = (g, R, x, y, w, h, banyak) => {
    g.save(); g.beginPath(); g.rect(x, y, w, h); g.clip();
    for (let k = 0; k < banyak; k++) {
        const q = y + R() * h, a = (R() - 0.5) * 9; g.strokeStyle = `rgba(${R() < 0.3 ? '255,240,215' : '62,36,16'},${0.07 + R() * 0.17})`; g.lineWidth = 0.7 + R() * 1.8;
        g.beginPath(); g.moveTo(x, q); g.bezierCurveTo(x + w * 0.3, q + a, x + w * 0.7, q - a, x + w, q); g.stroke();
    }
    if (R() < 0.45) { const q = x + w * (0.2 + R() * 0.6), z = y + h * (0.35 + R() * 0.3); for (let k = 4; k; k--) { g.fillStyle = `rgba(62,34,14,${0.13})`; g.beginPath(); g.ellipse(q, z, k * 4.5, k * 2.2, 0, 0, 7); g.fill(); } } // mata kayu
    g.restore();
};
const paku = (g, x, y) => { g.fillStyle = 'rgba(30,20,14,.75)'; g.beginPath(); g.arc(x, y, 3.2, 0, 7); g.fill(); g.fillStyle = 'rgba(255,255,255,.35)'; g.beginPath(); g.arc(x - 1, y - 1, 1.1, 0, 7); g.fill(); };

const lantaiPapan = () => tekstur(N, N, (g) => {
    const R = acak(11), n = 8, t = N / n;
    for (let i = 0; i < n; i++) {
        const y = i * t, potong = Math.floor(R() * N);
        [[potong - N, potong], [potong, potong + N]].forEach(([a, b], k) => { g.fillStyle = abu(214 + ((i * 37 + k * 19) % 36), 7); g.fillRect(a, y, b - a, t); });
        serat(g, R, 0, y, N, t, 16);
        g.fillStyle = 'rgba(255,245,225,.3)'; g.fillRect(0, y + 3, N, 2); g.fillStyle = 'rgba(28,15,6,.72)'; g.fillRect(0, y, N, 3); g.fillStyle = 'rgba(28,15,6,.2)'; g.fillRect(0, y + t - 5, N, 5); g.fillStyle = 'rgba(28,15,6,.72)'; g.fillRect(potong, y, 3, t);
        [-12, 14].forEach((d) => [16, t - 14].forEach((q) => paku(g, (potong + d + N) % N, y + q)));
    }
}, true);
const dindingPapan = () => tekstur(N, N, (g) => { // papan tegak berlidah
    const R = acak(23), n = 8, t = N / n; g.translate(N, 0); g.rotate(Math.PI / 2);
    for (let i = 0; i < n; i++) {
        const y = i * t; g.fillStyle = abu(218 + (i * 29 % 32), 6); g.fillRect(0, y, N, t); serat(g, R, 0, y, N, t, 14);
        const b = g.createLinearGradient(0, y, 0, y + t); b.addColorStop(0, 'rgba(25,14,6,.75)'); b.addColorStop(0.07, 'rgba(25,14,6,.2)'); b.addColorStop(0.13, 'rgba(255,245,225,.3)'); b.addColorStop(0.24, 'rgba(255,245,225,0)'); b.addColorStop(0.86, 'rgba(25,14,6,0)'); b.addColorStop(1, 'rgba(25,14,6,.4)'); g.fillStyle = b; g.fillRect(0, y, N, t);
    }
}, true);
const panelKayu = () => tekstur(N, N, (g) => { // panel berbingkai
    const R = acak(31); g.fillStyle = abu(205, 7); g.fillRect(0, 0, N, N); serat(g, R, 0, 0, N, N, 60);
    [0, N / 2].forEach((x) => {
        const [a, b, w, h] = [x + 34, 62, N / 2 - 68, N - 128];
        g.fillStyle = 'rgba(20,10,4,.5)'; g.fillRect(a - 9, b - 9, w + 18, h + 18); g.fillStyle = 'rgba(255,240,215,.35)'; g.fillRect(a - 9, b + h + 3, w + 18, 6); g.fillRect(a + w + 3, b - 9, 6, h + 18);
        g.fillStyle = abu(228, 7); g.fillRect(a, b, w, h); serat(g, R, a, b, w, h, 34); g.strokeStyle = 'rgba(255,245,225,.5)'; g.lineWidth = 5; g.strokeRect(a + 24, b + 24, w - 48, h - 48); g.strokeStyle = 'rgba(28,15,6,.45)'; g.lineWidth = 4; g.strokeRect(a + 29, b + 29, w - 58, h - 58);
        g.fillStyle = 'rgba(28,15,6,.5)'; g.fillRect(x, 0, 3, N);
    });
}, true);
const batuan = (benih, baris, lebar, lumut) => tekstur(N, N, (g) => { // bongkah batu nggak seragam
    const R = acak(benih), t = N / baris; g.fillStyle = '#8C857B'; g.fillRect(0, 0, N, N);
    for (let i = 0; i < baris; i++) {
        const geser = R() * 90, batas = [0]; while (batas.at(-1) < N) batas.push(batas.at(-1) + lebar * (0.65 + R() * 0.7)); if (N - batas.at(-2) < lebar * 0.45) batas.splice(-2, 1); batas[batas.length - 1] = N;
        for (let k = 0; k < batas.length - 1; k++) {
            const w = batas[k + 1] - batas[k] - 8, h = t - 8, v = 196 + R() * 50 | 0, bintik = Array.from({ length: 16 }, () => [R(), R(), 2 + R() * 9, R()]);
            [0, -N].forEach((o) => {
                const x = batas[k] + geser + 4 + o, y = i * t + 4; g.save(); g.beginPath(); g.roundRect(x, y, w, h, 11); g.clip(); g.fillStyle = abu(v, 4); g.fillRect(x, y, w, h);
                bintik.forEach(([a, b, j, s]) => { g.fillStyle = s < 0.5 ? 'rgba(255,255,255,.16)' : 'rgba(50,44,40,.15)'; g.beginPath(); g.ellipse(x + a * w, y + b * h, j * 1.7, j, s * 6, 0, 7); g.fill(); });
                g.fillStyle = 'rgba(255,255,255,.36)'; g.fillRect(x, y, w, 5); g.fillRect(x, y, 4, h); g.fillStyle = 'rgba(35,30,28,.34)'; g.fillRect(x, y + h - 7, w, 7); g.fillRect(x + w - 5, y, 5, h); g.restore();
            });
        }
    }
    for (let i = 0; i < lumut; i++) { const x = R() * N, y = R() * N; g.fillStyle = `rgba(96,132,72,${0.1 + R() * 0.16})`; g.beginPath(); g.ellipse(x, y, 10 + R() * 30, 5 + R() * 9, 0, 0, 7); g.fill(); }
}, true);
const anyaman = () => tekstur(N, N, (g) => { // dinding gedek bambu
    const n = 16, t = N / n, R = acak(47);
    for (let i = 0; i < n; i++) for (let j = 0; j < n; j++) {
        const x = i * t, y = j * t, tidur = ((i + j) % 4) < 2, v = 208 + R() * 42 | 0; g.fillStyle = abu(v, 10); g.fillRect(x, y, t, t);
        const b = tidur ? g.createLinearGradient(0, y, 0, y + t) : g.createLinearGradient(x, 0, x + t, 0); b.addColorStop(0, 'rgba(55,34,12,.62)'); b.addColorStop(0.2, 'rgba(255,248,225,.24)'); b.addColorStop(0.7, 'rgba(55,34,12,.03)'); b.addColorStop(1, 'rgba(55,34,12,.5)'); g.fillStyle = b; g.fillRect(x, y, t, t);
        g.fillStyle = 'rgba(70,44,18,.15)'; for (let k = 1; k < 4; k++) tidur ? g.fillRect(x, y + k * 8, t, 1.5) : g.fillRect(x + k * 8, y, 1.5, t);
    }
}, true);
const karang = (benih, kerikil) => tekstur(N, N, (g) => { // dinding / lantai gua
    const R = acak(benih); g.fillStyle = '#D6D0DA'; g.fillRect(0, 0, N, N);
    const keliling = (f) => [-N, 0, N].forEach((a) => [-N, 0, N].forEach((b) => { g.save(); g.translate(a, b); f(); g.restore(); }));
    for (let i = 0; i < 130; i++) { const x = R() * N, y = R() * N, j = 14 + R() * 62, p = R() * 6, w = R() < 0.5 ? 'rgba(255,255,255,.14)' : 'rgba(58,44,74,.13)'; keliling(() => { g.fillStyle = w; g.beginPath(); g.ellipse(x, y, j, j * 0.5, p, 0, 7); g.fill(); }); }
    for (let i = 0; i < 7; i++) { let x = R() * N, y = R() * N; const t = [[x, y]]; for (let k = 0; k < 6; k++) { x += (R() - 0.5) * 46; y += 10 + R() * 22; t.push([x, y]); } keliling(() => { [['rgba(28,18,40,.34)', 2.4, 0], ['rgba(255,255,255,.22)', 1.4, 2.5]].forEach(([w, l, o]) => { g.strokeStyle = w; g.lineWidth = l; g.beginPath(); t.forEach(([a, b], k) => g[k ? 'lineTo' : 'moveTo'](a + o, b)); g.stroke(); }); }); }
    for (let i = 0; i < kerikil; i++) { const x = R() * N, y = R() * N, j = 4 + R() * 12, v = 190 + R() * 60 | 0; keliling(() => { g.fillStyle = 'rgba(28,18,40,.4)'; g.beginPath(); g.ellipse(x + 2, y + 3, j, j * 0.8, 0, 0, 7); g.fill(); g.fillStyle = abu(v, 2); g.beginPath(); g.ellipse(x, y, j, j * 0.75, 0, 0, 7); g.fill(); g.fillStyle = 'rgba(255,255,255,.35)'; g.beginPath(); g.ellipse(x - j * 0.25, y - j * 0.25, j * 0.4, j * 0.25, 0, 0, 7); g.fill(); }); }
}, true);

/** Bahan tiap peta: [pembuat, meter per ulangan] buat dinding, panel bawah, lantai, atap */
export const BAHAN = {
    pinisi: { dinding: [dindingPapan, 2], panel: [panelKayu, 1.3], lantai: [lantaiPapan, 2.2], atap: [lantaiPapan, 2.6] },
    benteng: { dinding: [() => batuan(5, 6, 130, 5), 2.4], panel: [() => batuan(9, 2, 240, 9), 1.5], lantai: [() => batuan(17, 4, 150, 7), 2.6], atap: [lantaiPapan, 2.6] },
    dermaga: { dinding: [anyaman, 1.7], panel: [dindingPapan, 1.8], lantai: [lantaiPapan, 2.2], atap: [lantaiPapan, 2.6] },
    gua: { dinding: [() => karang(7, 0), 3], panel: [() => karang(7, 0), 3], lantai: [() => karang(13, 60), 2.8], atap: [() => karang(7, 0), 3.4] },
};
