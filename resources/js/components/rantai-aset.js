// Rantai Kaki: bentuk lantai, hiasan menara, pendaki, dan rantainya. Semua lantai: permukaan atas di y = 0, tengah di 0,0.
import * as THREE from 'three';
import { Rakit } from './umpet-aset';
export { Rakit };

const acak = (n) => { const s = Math.sin(n * 127.1 + 11.7) * 43758.5453; return s - Math.floor(s); };
const pilih = (n, a) => a[Math.floor(acak(n) * a.length)];

export const TEMA = {
    kantor: { langit: ['#F0A35E', '#FFE3B0'], kabut: '#F9CF97', matahari: '#FFE2B8', tanah: '#B98A5A', awan: '#FFF1DB' },
    dapur: { langit: ['#5FBFA8', '#DDF5E4'], kabut: '#BFE8D4', matahari: '#FFF6DC', tanah: '#D9C7A8', awan: '#FFFFFF' },
    awan: { langit: ['#4A9BE8', '#D6EEFF'], kabut: '#B9DDF8', matahari: '#FFF9E8', tanah: '#FFFFFF', awan: '#FFFFFF' },
};

const awanKecil = (r, w, d, t, n, warna = '#FFFFFF', bayang = '#DCEBFA') => {
    const b = Math.max(3, Math.round((w + d) * 1.3)); r.k(w * 0.96, t, d * 0.96, warna, 0, -t, 0, 0.24);
    for (let i = 0; i < b; i++) { const s = (i / b) * Math.PI * 2, q = 0.36 + acak(n + i) * 0.22; r.b(q, i % 3 ? warna : bayang, Math.cos(s) * w * 0.43, -q - 0.04, Math.sin(s) * d * 0.43, [1.15, 0.85, 1.15]); }
};
const pulau = (r, w, d, t, n) => {
    r.k(w, 0.22, d, '#7CC95B', 0, -0.22, 0, 0.1); r.k(w * 0.94, t, d * 0.94, '#9A6B43', 0, -t - 0.12, 0, 0.14);
    for (let i = 0; i < 5; i++) { const h = 0.7 + acak(n + i) * 1.1, s = Math.min(w, d) * (0.16 + acak(n * 2 + i) * 0.12); r.t(s, s * 0.2, h, i % 2 ? '#84583A' : '#A97A50', (acak(n + i * 3) - 0.5) * w * 0.55, -t - 0.1 - h, (acak(n + i * 5) - 0.5) * d * 0.55, undefined, 7); }
    for (let i = 0; i < 7; i++) { const s = acak(n + i * 7) * Math.PI * 2, x = Math.cos(s) * w * 0.44, z = Math.sin(s) * d * 0.44; r.t(0.012, 0.016, 0.16, '#3F8F3A', x, 0, z, undefined, 5); r.b(0.055, pilih(n + i, ['#FF7DA8', '#FFD34E', '#FFFFFF', '#B68CFF']), x, 0.18, z, [1, 0.6, 1]); }
};
const strip = (r, w, d, t, a, b) => { // pinggiran belang: tanda lantai yang bergerak
    const n = Math.round(w / 0.4), m = Math.round(d / 0.4);
    for (let i = 0; i < n; i++) for (const s of [-1, 1]) r.k(w / n, t * 0.56, 0.05, i % 2 ? a : b, (i + 0.5) * (w / n) - w / 2, -t * 0.82, s * d / 2, 0.01);
    for (let i = 0; i < m; i++) for (const s of [-1, 1]) r.k(0.05, t * 0.56, d / m, i % 2 ? a : b, s * w / 2, -t * 0.82, (i + 0.5) * (d / m) - d / 2, 0.01);
};
const buku = (r, w, d, t, n) => {
    const c = pilih(n, ['#D94F4F', '#3E7CB8', '#2F9C78', '#E0932F', '#7A59B5']);
    r.k(w, 0.09, d, c, 0, -0.09, 0, 0.04).k(w, 0.09, d, c, 0, -t - 0.09, 0, 0.04).k(w * 0.95, t - 0.06, d * 0.94, '#FBF4E2', w * 0.01, -t - 0.02, 0, 0.02).k(0.1, t + 0.09, d, c, -w / 2 + 0.05, -t - 0.09, 0, 0.04);
    for (let i = 1; i < 4; i++) r.k(w * 0.952, 0.012, d * 0.945, '#DCCFB0', w * 0.01, -t + (t * i) / 4 - 0.02, 0, 0.004);
    r.k(w * 0.1, 0.012, d * 0.5, '#FFE7A3', w * 0.3, 0, 0, 0.005);
};

const KULIT = {
    kantor: {
        lantai: [
            (r, w, d, t) => { r.k(w, 0.14, d, '#C98B50', 0, -0.14, 0, 0.05).k(w * 0.96, t - 0.12, d * 0.96, '#6B7587', 0, -t, 0, 0.04); for (const x of [-0.24, 0.24]) { r.k(w * 0.42, (t - 0.12) * 0.7, d * 0.98, '#8995A8', w * x, -t + 0.06, 0, 0.02); for (const z of [-1, 1]) r.k(w * 0.14, 0.05, 0.05, '#F0F3F7', w * x, -t * 0.55, z * d * 0.5, 0.02); } for (let i = 0; i < 3; i++) r.k(w * 0.96, 0.006, 0.02, '#B67840', 0, 0, (i - 1) * d * 0.28, 0.002); },
            buku,
            (r, w, d, t) => { r.k(w, t + 0.35, d, '#D5A467', 0, -t - 0.35, 0, 0.03).k(w * 1.004, 0.3, 0.34, '#EAD2A6', 0, -0.3, 0, 0.01).k(w, 0.014, 0.36, '#EAD2A6', 0, 0, 0, 0.005); for (const s of [-1, 1]) { r.k(w * 0.24, 0.24, 0.015, '#A87842', w * 0.28, -t - 0.1, s * d * 0.5, 0.01); r.k(0.03, 0.013, d, '#B98549', s * w * 0.49, 0, 0, 0.004); } },
        ],
        kecil: [
            (r, w, d, t, n) => { const c = pilih(n, ['#FFE066', '#FF9FB6', '#9BE3C3', '#8FCBF5']); r.k(w, t, d, c, 0, -t, 0, 0.03); for (let i = 1; i < 6; i++) r.k(w * 1.006, 0.01, d * 1.006, '#D9B64A', 0, -t + (t * i) / 6, 0, 0.004); for (let i = 0; i < 3; i++) r.k(w * (0.62 - i * 0.12), 0.012, 0.05, '#4A4A55', -w * 0.06 * i, 0, (i - 1) * d * 0.2, 0.004); },
            buku,
        ],
        titian: [(r, w, d, t) => { r.k(w, t, d, '#EDC46B', 0, -t, 0, 0.04); const x = w > d, p = Math.max(w, d), l = Math.min(w, d); for (let i = 1; i < p / 0.2; i++) { const q = -p / 2 + i * 0.2, b = i % 5 ? 0.16 : 0.34; r.k(x ? 0.025 : b, 0.012, x ? b : 0.025, '#5B3E1E', x ? q : l / 2 - b / 2 - 0.02, 0, x ? l / 2 - b / 2 - 0.02 : q, 0.004); } }],
        geser: [(r, w, d, t) => { r.k(w, t, d, '#3C4252', 0, -t, 0, 0.08); strip(r, w, d, t, '#FFC93C', '#2A2D38'); for (let i = 0; i < 6; i++) for (let j = 0; j < 5; j++) r.k(w / 7.4, 0.05, d / 6.4, (i + j * 3) % 11 === 0 ? '#F2734E' : '#F1F3F6', (i - 2.5) * (w / 6.5), -0.02, (j - 2) * (d / 5.5), 0.02); }],
        lift: [(r, w, d, t) => { r.k(w, 0.16, d, '#F2B53C', 0, -0.16, 0, 0.05); strip(r, w, d, t, '#FFC93C', '#2A2D38'); r.k(w * 0.9, t - 0.1, d * 0.9, '#4B5262', 0, -t, 0, 0.05).t(0.28, 0.34, 2.2, '#C3CBD6', 0, -t - 2.2, 0).t(0.44, 0.44, 0.3, '#4B5262', 0, -t - 0.3, 0); for (let i = 0; i < 4; i++) r.k(w * 0.7, 0.012, 0.09, '#C98A1C', 0, 0, (i - 1.5) * d * 0.2, 0.004); }],
        pojok: '#8B93A5', pagar: '#E4572E',
    },
    dapur: {
        lantai: [
            (r, w, d, t) => { r.k(w, 0.3, d, '#D9A066', 0, -0.3, 0, 0.12); for (let i = 0; i < 5; i++) r.k(w * 0.94, 0.008, 0.025, i % 2 ? '#C48A50' : '#E8B77E', 0, 0, (i - 2) * d * 0.17, 0.002); r.c(0.16, 0.05, '#8F5E2F', w * 0.38, 0, d * 0.32).k(w * 0.8, t - 0.2, d * 0.8, '#B87B42', 0, -t, 0, 0.1); },
            (r, w, d, t, n) => { const c = pilih(n, ['#FF9EB8', '#FFF6E5', '#7B4A2E']); r.k(w, 0.2, d, c, 0, -0.2, 0, 0.1).k(w * 0.97, t, d * 0.97, '#F0C77E', 0, -t - 0.15, 0, 0.08).k(w * 0.98, 0.1, d * 0.98, '#FFF6E5', 0, -t * 0.75, 0, 0.04); for (let i = 0; i < 10; i++) { const s = i / 10, x = (s < 0.5 ? s * 4 - 1 : 3 - s * 4) * w * 0.46, z = (i % 2 ? 1 : -1) * d * 0.49; r.b(0.12, c, x, -0.22 - acak(n + i) * 0.14, z, [1, 1.7, 0.6]); } for (const [x, z] of [[-1, -1], [1, 1], [1, -1], [-1, 1]]) { r.b(0.13, '#FFFFFF', x * w * 0.43, 0.03, z * d * 0.43, [1.2, 0.6, 1.2]); r.b(0.1, '#E5324B', x * w * 0.43, 0.13, z * d * 0.43, [1, 1.15, 1]); } },
            (r, w, d, t, n) => { r.k(w, t, d, '#D99B53', 0, -t, 0, 0.2); for (let i = 0; i < 12; i++) r.b(0.09 + acak(n + i) * 0.05, '#5B3420', (acak(n + i * 2) - 0.5) * w * 0.85, -0.01, (acak(n + i * 3) - 0.5) * d * 0.85, [1, 0.4, 1]); },
        ],
        kecil: [
            (r, w, d, t, n) => { r.k(w, t + 0.2, d, '#FFD257', 0, -t - 0.2, 0, 0.06); for (let i = 0; i < 8; i++) { const s = i % 4, x = (acak(n + i) - 0.5) * w * 0.8, y = -0.15 - acak(n + i * 2) * 0.4; r.b(0.1, '#E8AE2E', s < 2 ? x : (s === 2 ? 1 : -1) * w * 0.49, y, s < 2 ? (s ? 1 : -1) * d * 0.49 : x, s < 2 ? [1, 1, 0.3] : [0.3, 1, 1]); } },
            (r, w, d, t, n) => { const c = pilih(n, ['#E5533D', '#3FA66B', '#3E7CB8']); r.k(w, t + 0.4, d, '#C9D2DA', 0, -t - 0.4, 0, 0.3).k(w * 1.01, t + 0.05, d * 1.01, c, 0, -t - 0.2, 0, 0.3).k(w * 0.8, 0.02, d * 0.8, '#E9EEF2', 0, -0.005, 0, 0.01).c(0.2, 0.025, '#AEB9C3', w * 0.1, 0.02, 0); },
        ],
        titian: [(r, w, d, t) => { const x = w > d, p = Math.max(w, d), l = Math.min(w, d); r.k(w, t, d, '#C98E54', 0, -t, 0, 0.17); for (const s of [-1, 1]) r.k(x ? p * 0.96 : 0.03, 0.01, x ? 0.03 : p * 0.96, '#A86F38', x ? 0 : s * l * 0.22, 0, x ? s * l * 0.22 : 0, 0.004); for (const s of [-1, 1]) r.k(x ? 0.3 : l * 1.03, t * 1.03, x ? l * 1.03 : 0.3, '#E5533D', x ? s * p * 0.42 : 0, -t * 1.015 + 0.006, x ? 0 : s * p * 0.42, 0.1); }],
        geser: [(r, w, d, t) => { r.k(w, 0.18, d, '#E8EEF3', 0, -0.18, 0, 0.08).k(w * 0.9, 0.012, d * 0.9, '#F7A8A8', 0, 0, 0, 0.005); strip(r, w, d, t, '#FF8A5B', '#FFFFFF'); r.k(w * 0.86, t - 0.1, d * 0.86, '#AEBBC7', 0, -t, 0, 0.1); for (let i = 0; i < 4; i++) for (let j = 0; j < 4; j++) if ((i + j) % 2) r.k(w * 0.21, 0.012, d * 0.21, '#FFFFFF', (i - 1.5) * w * 0.22, 0.004, (j - 1.5) * d * 0.22, 0.004); }],
        lift: [(r, w, d, t) => { r.k(w, 0.2, d, '#4C5663', 0, -0.2, 0, 0.1).k(w * 0.84, 0.012, d * 0.84, '#697585', 0, 0, 0, 0.005); strip(r, w, d, t, '#FF8A5B', '#FFFFFF'); r.k(w * 0.8, t, d * 0.8, '#39414C', 0, -t - 0.1, 0, 0.15); for (let i = 0; i < 3; i++) for (let q = 0; q < 6; q++) r.b(0.14 - i * 0.03, ['#4FB8FF', '#8AD7FF', '#FFFFFF'][i], Math.cos(q * 1.047) * 0.5, -t - 0.3 - i * 0.18, Math.sin(q * 1.047) * 0.5, [0.8, 1.9, 0.8]); }],
        pojok: '#E9DCC4', pagar: '#E5533D',
    },
    awan: {
        lantai: [pulau, pulau, awanKecil],
        kecil: [awanKecil, pulau],
        titian: [(r, w, d, t) => { const x = w > d, p = Math.max(w, d), l = Math.min(w, d); ['#FF6B6B', '#FFA94D', '#FFE066', '#69DB7C', '#4DABF7', '#9775FA'].forEach((c, i) => r.k(x ? p : l / 6, t, x ? l / 6 : p, c, x ? 0 : (i - 2.5) * (l / 6), -t, x ? (i - 2.5) * (l / 6) : 0, 0.02)); for (const s of [-1, 1]) for (let i = 0; i < 4; i++) r.b(0.26, '#FFFFFF', x ? s * p * 0.48 : (i - 1.5) * 0.3, -0.3, x ? (i - 1.5) * 0.3 : s * p * 0.48); }],
        geser: [(r, w, d, t) => { r.k(w, 0.14, d, '#B2355F', 0, -0.14, 0, 0.05).k(w * 0.86, 0.012, d * 0.86, '#F2C14E', 0, 0, 0, 0.004).k(w * 0.76, 0.014, d * 0.76, '#7A2E8E', 0, 0.002, 0, 0.004).k(w * 0.4, 0.016, d * 0.4, '#F2C14E', 0, 0.004, 0, 0.004, [0, Math.PI / 4, 0]); for (let i = 0; i < 11; i++) for (const s of [-1, 1]) r.t(0.03, 0.06, 0.3, i % 2 ? '#F2C14E' : '#FFFFFF', (i - 5) * w * 0.092, -0.4, s * d * 0.49, undefined, 6); }],
        lift: [(r, w, d, t) => { r.k(w, t, d, '#B9803F', 0, -t, 0, 0.08); strip(r, w, d, t, '#F2C14E', '#8A5A28'); for (let i = 0; i < 4; i++) r.k(w * 0.96, 0.012, 0.03, '#94622C', 0, 0, (i - 1.5) * d * 0.23, 0.003); r.b(1.05, '#FF6F61', 0, -t - 1.3, 0, [1.1, 0.95, 1.1]).c(1.02, 0.09, '#FFFFFF', 0, -t - 1.3, 0, [0, 0, 0]).c(1.02, 0.09, '#FFFFFF', 0, -t - 1.3, 0, [0, Math.PI / 2, 0]); }],
        pojok: '#F4F8FF', pagar: '#FF9F43',
    },
};

/** Lantai biasa / bergerak (bukan kedip, ban, pantul: itu punya bahan sendiri di dunia). */
export function lantai(r, tema, jenis, w, t, d, n) {
    const K = KULIT[tema];
    if (jenis === 'pojok') {
        r.k(w, 0.24, d, K.pojok, 0, -0.24, 0, 0.1);
        if (tema === 'awan') awanKecil(r, w, d, t, n); else r.k(w * 0.92, t, d * 0.92, tema === 'kantor' ? '#5F6879' : '#C9A878', 0, -t - 0.1, 0, 0.1).k(w * 0.5, 1.2, d * 0.5, tema === 'kantor' ? '#4D5566' : '#B08D5B', 0, -t - 1.2, 0, 0.2);
        r.c(1.5, 0.05, K.pagar, 0, 0.0, 0).c(1.15, 0.025, K.pagar, 0, 0.0, 0);
        return;
    }
    const isi = (K[jenis] ?? K.lantai), f = isi[Math.floor(acak(n + 3) * isi.length)]; f(r, w, d, t, n);
}

/** Tiang tengah menara, tinggi h (jari-jari di bawah 7 m). */
export function tiang(tema, h) {
    const r = new Rakit();
    if (tema === 'kantor') {
        for (let y = -16, i = 0; y < h; i++) {
            const t = 5 + acak(i) * 1.5, s = 5.2 + acak(i + 9) * 1.4, c = pilih(i + 4, ['#7C8AA0', '#C46A4A', '#5F9C8E', '#C9A24E', '#8576A8']), g = (acak(i + 2) - 0.5) * 0.9;
            r.k(s * 2, t - 0.1, s * 2, c, g, y, -g, 0.18);
            for (let k = 0; k < 2; k++) for (const [ax, az] of [[0, 1], [0, -1], [1, 0], [-1, 0]]) { const th = (t - 0.7) / 2, yy = y + 0.25 + k * (th + 0.15), l = s * 1.82; r.k(ax ? 0.14 : l, th, ax ? l : 0.14, '#E9EDF2', g + ax * s, yy, -g + az * s, 0.05).k(ax ? 0.24 : 1.7, 0.2, ax ? 1.7 : 0.24, '#3C4252', g + ax * (s + 0.1), yy + th * 0.3, -g + az * (s + 0.1), 0.08).k(ax ? 0.17 : 1.5, 0.5, ax ? 1.5 : 0.17, '#FFFFFF', g + ax * (s + 0.02), yy + th * 0.62, -g + az * (s + 0.02), 0.03).k(ax ? 0.18 : 1, 0.08, ax ? 1 : 0.18, '#8A8F9C', g + ax * (s + 0.02), yy + th * 0.62 + 0.2, -g + az * (s + 0.02), 0.02); }
            y += t;
        }
    } else if (tema === 'dapur') {
        for (let y = -16, i = 0; y < h; i++) {
            const c = pilih(i + 1, ['#E5533D', '#3FA66B', '#3E7CB8', '#F2B53C', '#EADBC2']), j = i % 3;
            if (j === 0) { r.t(6, 5.6, 5, c, 0, y, 0, undefined, 40).c(6, 0.22, '#F4F6F8', 0, y + 5, 0).c(5.75, 0.14, '#F4F6F8', 0, y + 1, 0); for (const s of [-1, 1]) r.c(0.9, 0.26, '#39414C', s * 6.2, y + 3.4, 0, [Math.PI / 2, 0, 0]); y += 5.1; }
            if (j === 1) for (let q = 0; q < 6; q++) { const s = 6.4 - (q % 2) * 0.5; r.t(s, 3.6, 0.42, '#FFFFFF', 0, y, 0, undefined, 40).c(s * 0.97, 0.07, c, 0, y + 0.44, 0); y += 0.52; }
            if (j === 2) { r.t(5, 4.2, 5.6, '#FBF6EA', 0, y, 0, undefined, 40).t(5.03, 4.72, 1.6, c, 0, y + 2.6, 0, undefined, 40).c(1.5, 0.36, '#FBF6EA', 5.2, y + 2.9, 0, [0, 0, 0]); y += 5.7; }
        }
    } else {
        for (let i = 0; i < (h + 18) * 1.6; i++) { const y = -17 + i / 1.6, s = 2.7 + Math.sin(i * 0.7) * 0.35 - i * 0.012; r.t(s * 0.95, s, 0.75, i % 2 ? '#8A6242' : '#7B5638', Math.sin(i * 0.22) * 0.7, y, Math.cos(i * 0.22) * 0.7, [0, i * 0.4, 0], 9); }
        for (let i = 0; i < h / 1.9; i++) { const a = i * 2.4, y = -4 + i * 2.1, p = 3 + acak(i) * 1.4; r.k(p, 0.4, 0.4, '#7B5638', Math.cos(a) * (2 + p / 2), y - 0.2, -Math.sin(a) * (2 + p / 2), 0.15, [0, a, 0]); for (let q = 0; q < 5; q++) r.b(0.75 + acak(i + q) * 0.55, pilih(i * 5 + q, ['#5FB54C', '#79C95E', '#4A9E45', '#F59AB9']), Math.cos(a) * (2.6 + p) + (acak(i * 3 + q) - 0.5) * 1.8 - Math.cos(a) * 1.2, y + acak(i * 7 + q) * 0.9, -Math.sin(a) * (2.6 + p) + (acak(i * 9 + q) - 0.5) * 1.8 + Math.sin(a) * 1.2, [1, 0.8, 1]); }
    }
    return r.jadi();
}

export function awanBesar(n, warna) { const r = new Rakit(); for (let i = 0; i < 7; i++) r.b(1.6 + acak(n + i) * 1.6, warna, (i - 3) * 1.7, acak(n + i * 2) * 0.9, (acak(n + i * 3) - 0.5) * 2.6, [1.2, 0.7, 1]); return r.jadi(); }

export function bendera(warna) { const r = new Rakit(); r.t(0.05, 0.06, 2.6, '#F4F6F8').b(0.1, '#FFC93C', 0, 2.66, 0).t(0.3, 0.36, 0.14, '#3C4252'); const kain = new THREE.PlaneGeometry(1.2, 0.72, 10, 3); kain.translate(0.62, 2.2, 0); return [r.jadi(), kain, warna]; }

export function piala() { const r = new Rakit(); r.k(1.6, 0.4, 1.6, '#3C4252', 0, 0, 0, 0.08).k(1.2, 0.3, 1.2, '#E4572E', 0, 0.4, 0, 0.08).t(0.16, 0.42, 0.5, '#FFC93C', 0, 0.7, 0).t(0.78, 0.28, 1.05, '#FFC93C', 0, 1.15, 0, undefined, 32).c(0.78, 0.07, '#FFE08A', 0, 2.2, 0); for (const s of [-1, 1]) r.c(0.36, 0.08, '#FFC93C', s * 0.82, 1.75, 0, [0, 0, 0]); r.b(0.2, '#FFFFFF', 0, 1.75, 0.62, [1, 1, 0.3]); return r.jadi(); }

export function bola() { const r = new Rakit(); r.b(0.62, '#39404E').c(0.62, 0.07, '#E4572E', 0, 0, 0).c(0.16, 0.05, '#C3CBD6', 0, 0.66, 0, [0, 0, 0]); for (let i = 0; i < 6; i++) { const a = i * 1.047; r.b(0.1, '#C3CBD6', Math.cos(a) * 0.52, 0.34, Math.sin(a) * 0.52).b(0.1, '#C3CBD6', Math.cos(a) * 0.52, -0.34, Math.sin(a) * 0.52); } return r.jadi(); }

export function palang(p) { const r = new Rakit(); r.t(0.34, 0.42, 0.62, '#3C4252').b(0.3, '#E4572E', 0, 0.66, 0, [1, 0.6, 1]); const n = 8; for (const s of [-1, 1]) for (let i = 0; i < n; i++) r.t(0.17, 0.17, p / n, i % 2 ? '#FFFFFF' : '#E4572E', s * (0.3 + (i + 0.5) * ((p - 0.3) / n)), 0.42 - p / n / 2, 0, [0, 0, Math.PI / 2], 16); for (const s of [-1, 1]) r.b(0.24, '#FFC93C', s * p, 0.42, 0); return r.jadi(); }

export function pantul(w, d, tema) { const r = new Rakit(), c = tema === 'dapur' ? ['#7DE39B', '#B9F5C9'] : tema === 'awan' ? ['#FF9ECF', '#FFD3EA'] : ['#E4572E', '#FFB59E']; r.k(w, 0.22, d, c[0], 0, -0.22, 0, 0.1).k(w * 0.8, 0.03, d * 0.8, c[1], 0, -0.012, 0, 0.012); for (let i = 0; i < 3; i++) r.k(0.5 - i * 0.12, 0.012, 0.12, '#FFFFFF', 0, 0.018, 0.3 - i * 0.3, 0.004); return r.jadi(); }
export function pegas(w, d) { const r = new Rakit(); for (const x of [-1, 1]) for (const z of [-1, 1]) for (let i = 0; i < 5; i++) r.c(0.2, 0.045, '#C3CBD6', x * w * 0.32, -0.3 - i * 0.12, z * d * 0.32, [Math.PI / 2 + 0.12, 0, 0]); r.k(w * 0.95, 0.12, d * 0.95, '#3C4252', 0, -1, 0, 0.05); return r.jadi(); }

// ---------------------------------------------------------------- pendaki (menghadap +z, titik nol di telapak kaki)
export const WARNA = ['#F2734E', '#3E8FD6', '#35A66F', '#F2B53C', '#9466D4', '#EC6A9C', '#2FB3B0', '#8C6A4A'];
const rakit = (f) => { const r = new Rakit(); f(r); return r.jadi(); };
export const pendaki = (w) => {
    const tua = '#' + new THREE.Color(w).multiplyScalar(0.62).getHexString(), KREM = '#F6D3B3';
    return {
        badan: rakit((r) => { // pusat di pinggul
            r.b(0.27, w, 0, 0.27, 0, [1.05, 1.22, 0.9]).b(0.245, tua, 0, 0.03, 0, [1.05, 0.62, 0.9]).c(0.245, 0.035, '#3A3F4D', 0, 0.08, 0).k(0.1, 0.09, 0.05, '#FFC93C', 0, 0.035, 0.225, 0.02);
            r.k(0.035, 0.34, 0.02, '#FFFFFF', 0, 0.14, 0.232, 0.01).k(0.36, 0.4, 0.2, '#C98B50', 0, 0.12, -0.29, 0.09).k(0.26, 0.17, 0.09, '#B0733B', 0, 0.14, -0.41, 0.04).t(0.085, 0.085, 0.46, '#5F9C8E', 0, 0.52, -0.3, [0, 0, Math.PI / 2], 14);
            for (const s of [-1, 1]) r.c(0.17, 0.028, '#7A4E27', s * 0.14, 0.3, 0.02, [0, Math.PI / 2, 0]).k(0.03, 0.09, 0.03, '#7A4E27', s * 0.14, 0.5, -0.3, 0.01);
            r.c(0.15, 0.06, '#FFFFFF', 0, 0.56, 0, [Math.PI / 2, 0, 0]);
        }),
        kepala: rakit((r) => { // pusat di leher
            r.b(0.3, KREM, 0, 0.29, 0, [1, 1, 0.96]).b(0.318, w, 0, 0.36, -0.035, [1, 0.88, 1]).c(0.285, 0.055, '#FFFFFF', 0, 0.44, 0.02, [Math.PI / 2 - 0.28, 0, 0]).b(0.09, '#FFFFFF', 0, 0.67, -0.05);
            for (const s of [-1, 1]) r.b(0.065, KREM, s * 0.295, 0.27, 0.03).b(0.1, w, s * 0.285, 0.33, -0.02, [0.5, 1.2, 1]);
        }),
        lengan: rakit((r) => r.tambah(new THREE.CapsuleGeometry(0.075, 0.24, 6, 14), w, 0, -0.15, 0).c(0.078, 0.022, '#FFFFFF', 0, -0.29, 0).b(0.088, '#3A3F4D', 0, -0.37, 0.01, [1, 1.1, 1]).b(0.035, '#3A3F4D', 0.06, -0.35, 0.05)),
        kaki: rakit((r) => r.tambah(new THREE.CapsuleGeometry(0.095, 0.2, 6, 14), tua, 0, -0.14, 0).c(0.1, 0.03, '#C9D0DA', 0, -0.29, 0).k(0.2, 0.13, 0.31, '#7A4E27', 0, -0.45, 0.045, 0.06).k(0.21, 0.045, 0.33, '#2F2B2A', 0, -0.47, 0.045, 0.02).k(0.09, 0.02, 0.05, '#FFE3B0', 0, -0.33, 0.1, 0.008)),
    };
};
export const PINGGUL = 0.47;

export function wajah(o, renderer) { // foto di muka, atau muka gambar kalau nggak ada
    const c = document.createElement('canvas'); c.width = c.height = 256; const g = c.getContext('2d'), t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = renderer.capabilities.getMaxAnisotropy();
    const polos = () => { g.fillStyle = '#F6D3B3'; g.beginPath(); g.arc(128, 128, 126, 0, 7); g.fill(); g.fillStyle = '#2B2D3A'; for (const x of [84, 172]) { g.beginPath(); g.ellipse(x, 116, 13, 19, 0, 0, 7); g.fill(); } g.strokeStyle = '#2B2D3A'; g.lineWidth = 9; g.lineCap = 'round'; g.beginPath(); g.arc(128, 142, 34, 0.35, 2.8); g.stroke(); }; polos();
    if (o.foto) { const i = new Image(); i.onload = () => { g.clearRect(0, 0, 256, 256); g.save(); g.beginPath(); g.arc(128, 128, 124, 0, 7); g.clip(); const s = Math.min(i.width, i.height); g.drawImage(i, (i.width - s) / 2, (i.height - s) * 0.2, s, s, 0, 0, 256, 256); g.restore(); g.strokeStyle = '#FFFFFF'; g.lineWidth = 8; g.beginPath(); g.arc(128, 128, 122, 0, 7); g.stroke(); t.needsUpdate = true; }; i.src = o.foto; }
    const lebar = 1.75, geo = new THREE.SphereGeometry(0.33, 24, 18, Math.PI / 2 - lebar / 2, lebar, Math.PI / 2 - lebar / 2 + 0.02, lebar); geo.scale(1, 1, 0.98); geo.translate(0, 0.28, 0.0);
    const m = new THREE.Mesh(geo, new THREE.MeshStandardMaterial({ map: t, transparent: true, roughness: 0.7 })); return m;
}

export function label(nama, warna) {
    const c = document.createElement('canvas'); c.width = 384; c.height = 128; const g = c.getContext('2d'), t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace;
    const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: t, depthTest: false, transparent: true })); s.scale.set(1.5, 0.5, 1); s.renderOrder = 9; let kini;
    s.tulis = (teriak) => { const k = teriak || nama; if (k === kini) return; kini = k; g.clearRect(0, 0, 384, 128); g.font = `800 ${teriak ? 56 : 44}px "Plus Jakarta Sans", sans-serif`; const l = Math.min(370, g.measureText(k).width + 48); g.fillStyle = teriak ? '#FFE066' : 'rgba(34,36,46,.88)'; g.strokeStyle = teriak ? '#22242E' : warna; g.lineWidth = 7; g.beginPath(); g.roundRect(192 - l / 2, 24, l, 80, 26); g.fill(); g.stroke(); g.fillStyle = teriak ? '#22242E' : '#FFFFFF'; g.textAlign = 'center'; g.textBaseline = 'middle'; g.fillText(k, 192, 66, 340); t.needsUpdate = true; }; s.tulis(); return s;
}

export function mataRantai() { const g = new THREE.TorusGeometry(0.062, 0.021, 7, 14); g.scale(0.8, 1.35, 1); return g; }
