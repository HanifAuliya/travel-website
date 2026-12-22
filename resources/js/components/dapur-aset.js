// Dapur Kacau: model dapur, bahan (mentah / terpotong / matang / gosong), koki, dan ruangannya.
// Perakitnya sama dengan Petak Umpet: satu benda = satu geometri berwarna = satu draw call.
import * as THREE from 'three';
import { Rakit, kakiKecil, teksturLantai } from './umpet-aset';

const H = '#2B2D3A';
const P = '#FFFDF7';
const BESI = '#C3CBD8';
export const TIM = { 1: { warna: '#E8483F', tua: '#B52F2A', muda: '#FFB4A8' }, 2: { warna: '#2F7DE1', tua: '#1F59A8', muda: '#AFD2FF' } };
export const TINGGI = 0.86; // permukaan meja

// ================================================================ meja kerja
const lemari = (r, warna, atas = '#F3DDBB') => {
    r.k(1.06, 0.76, 0.96, warna, 0, 0.05, 0, 0.05).k(1.0, 0.07, 0.86, H, 0, 0, 0, 0.02).k(1.1, 0.08, 1.04, atas, 0, TINGGI - 0.08, 0, 0.03)
        .k(0.88, 0.5, 0.03, new THREE.Color(warna).lerp(new THREE.Color('#FFFFFF'), 0.22), 0, 0.15, 0.48, 0.02).k(0.3, 0.04, 0.05, '#E9B949', 0, 0.55, 0.51, 0.02);
};
const peti = (r, warna, isi) => {
    r.k(1.02, 0.5, 0.94, '#B87A45', 0, 0, 0, 0.03).k(1.08, 0.13, 1.0, '#D89B5F', 0, 0.06, 0, 0.03).k(1.08, 0.13, 1.0, '#D89B5F', 0, 0.28, 0, 0.03)
        .k(1.1, 0.12, 0.09, '#E7B27A', 0, 0.5, 0.46, 0.03).k(1.1, 0.12, 0.09, '#E7B27A', 0, 0.5, -0.46, 0.03).k(0.09, 0.12, 1.0, '#E7B27A', 0.5, 0.5, 0, 0.03).k(0.09, 0.12, 1.0, '#E7B27A', -0.5, 0.5, 0, 0.03)
        .k(0.92, 0.04, 0.84, '#6E4526', 0, 0.46, 0, 0.01).k(0.4, 0.3, 0.03, warna, 0, 0.13, 0.52, 0.03).k(0.4, 0.3, 0.03, warna, 0, 0.13, -0.52, 0.03);
    isi(r);
};
const sebar = (n, f) => { for (let i = 0; i < n; i++) f(((i * 0.618) % 1 - 0.5) * 0.66, ((i * 0.381 + 0.2) % 1 - 0.5) * 0.6, i); };

const MEJA = {
    meja: (r, t) => lemari(r, t.warna),
    talenan: (r, t) => {
        lemari(r, t.warna);
        r.k(0.76, 0.05, 0.52, '#C98B52', -0.04, TINGGI, 0.02, 0.03).k(0.7, 0.012, 0.46, '#DDA56B', -0.04, TINGGI + 0.045, 0.02, 0.01).c(0.035, 0.012, '#8F5C36', 0.27, TINGGI + 0.055, -0.16);
    },
    kompor: (r) => {
        r.k(1.06, 0.8, 0.96, '#E6EAF1', 0, 0.02, 0, 0.05).k(1.1, 0.07, 1.04, H, 0, TINGGI - 0.07, 0, 0.03).k(0.78, 0.4, 0.03, '#3A3E50', 0, 0.12, 0.485, 0.03).k(0.6, 0.22, 0.02, '#FFB347', 0, 0.2, 0.5, 0.02).k(0.6, 0.04, 0.06, BESI, 0, 0.55, 0.52, 0.02);
        [-0.34, 0, 0.34].forEach((x, i) => r.t(0.055, 0.055, 0.05, i === 1 ? '#FF6B4A' : P, x, 0.64, 0.5, [Math.PI / 2, 0, 0], 14));
        r.c(0.27, 0.022, '#4A4F63', 0, TINGGI + 0.02).t(0.1, 0.13, 0.04, '#5A6076', 0, TINGGI);
        [0, 1, 2, 3].forEach((i) => r.k(0.05, 0.05, 0.22, '#4A4F63', Math.sin(i * Math.PI / 2) * 0.24, TINGGI + 0.02, Math.cos(i * Math.PI / 2) * 0.24, 0.015, [0, i * Math.PI / 2, 0]));
    },
    wastafel: (r, t) => {
        lemari(r, t.warna, BESI);
        r.k(0.78, 0.03, 0.62, '#8E99AD', 0, TINGGI - 0.012, 0.06, 0.02).k(0.7, 0.025, 0.54, '#8FDCF5', 0, TINGGI + 0.008, 0.06, 0.02).t(0.03, 0.035, 0.42, BESI, 0, TINGGI, -0.36).k(0.05, 0.05, 0.34, BESI, 0, TINGGI + 0.4, -0.22, 0.02).t(0.03, 0.03, 0.07, BESI, 0, TINGGI + 0.34, -0.07)
            .b(0.045, '#E8483F', -0.13, TINGGI + 0.05, -0.38).b(0.045, '#2F7DE1', 0.13, TINGGI + 0.05, -0.38).t(0.055, 0.06, 0.2, '#7BD88F', 0.43, TINGGI, -0.32).t(0.02, 0.02, 0.07, P, 0.43, TINGGI + 0.2, -0.32);
        sebar(7, (x, z, i) => r.b(0.045 + (i % 3) * 0.02, '#F4FCFF', x * 0.8, TINGGI + 0.03, z * 0.6 + 0.06));
    },
    piring: (r, t) => { lemari(r, t.warna); r.k(0.7, 0.05, 0.62, '#8F5C36', 0, TINGGI, 0, 0.02); [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([a, b]) => r.t(0.02, 0.02, 0.24, '#C98B52', a * 0.31, TINGGI, b * 0.27)); },
    sampah: (r) => {
        r.t(0.4, 0.33, 0.74, '#5B6478', 0, 0.02, 0, undefined, 26).c(0.4, 0.035, '#454C5E', 0, 0.76).t(0.36, 0.36, 0.02, '#23262F', 0, 0.72).c(0.37, 0.02, '#79849B', 0, 0.3).c(0.385, 0.02, '#79849B', 0, 0.52)
            .k(0.3, 0.24, 0.03, '#7BD88F', 0, 0.28, 0.36, 0.03, [-0.08, 0, 0]).daun('#F5C542', 0.1, 0.72, 0.05, 0.25, 0.6, 0.8).b(0.09, '#E8483F', -0.13, 0.76, 0.06).b(0.08, P, 0.06, 0.76, -0.14, [1, 0.6, 1]);
    },
    antar: (r, t) => {
        r.k(1.6, 0.78, 0.96, t.tua, 0, 0.02, 0, 0.05).k(1.7, 0.09, 1.06, '#F3DDBB', 0, TINGGI - 0.09, 0, 0.03).k(0.1, 1.5, 0.1, '#8F5C36', -0.78, TINGGI, -0.4, 0.02).k(0.1, 1.5, 0.1, '#8F5C36', 0.78, TINGGI, -0.4, 0.02);
        for (let i = 0; i < 6; i++) r.k(0.29, 0.06, 0.74, i % 2 ? P : t.warna, -0.725 + i * 0.29, 2.2, -0.06, 0.02, [0.42, 0, 0]).b(0.145, i % 2 ? P : t.warna, -0.725 + i * 0.29, 2.08, 0.28, [1, 0.7, 0.3]);
        r.t(0.13, 0.15, 0.03, '#E9B949', 0.55, TINGGI, 0.2).b(0.11, '#FFD66B', 0.55, TINGGI + 0.04, 0.2, [1, 0.8, 1]).b(0.03, H, 0.55, TINGGI + 0.14, 0.2).k(0.9, 0.02, 0.6, t.muda, -0.12, TINGGI, 0.02, 0.01);
    },
    nasi: (r) => peti(r, '#8FC8F0', () => { r.b(0.4, '#F7F1E3', 0, 0.48, 0, [1.05, 0.55, 0.95]); sebar(16, (x, z) => r.b(0.035, '#FFFFFF', x, 0.64 - (x * x + z * z) * 0.6, z, [1, 0.6, 1.5])); r.t(0.09, 0.07, 0.07, '#C98B52', 0.18, 0.66, 0.1).k(0.04, 0.03, 0.2, '#C98B52', 0.28, 0.7, 0.18, 0.01, [0.3, 0.7, 0]); }),
    mie: (r) => peti(r, '#FFC94D', () => sebar(5, (x, z, i) => r.k(0.34, 0.12, 0.3, i % 2 ? '#F9D77A' : '#F2C552', x, 0.5 + (i % 3) * 0.07, z, 0.04, [0, i * 0.7, 0]).k(0.3, 0.02, 0.05, '#DDA93A', x, 0.61 + (i % 3) * 0.07, z, 0.01, [0, i * 0.7, 0]))),
    telur: (r) => peti(r, '#FF9F68', () => { for (let a = 0; a < 3; a++) for (let b = 0; b < 3; b++) r.t(0.12, 0.08, 0.06, '#9AA3B8', (a - 1) * 0.28, 0.49, (b - 1) * 0.26).b(0.105, (a + b) % 2 ? '#FBE3CC' : '#F2C9A1', (a - 1) * 0.28, 0.62, (b - 1) * 0.26, [1, 1.3, 1]); }),
    ayam: (r) => peti(r, '#FF8E8E', () => { r.k(0.88, 0.08, 0.8, '#DDF3FB', 0, 0.48, 0, 0.03); sebar(5, (x, z, i) => paha(r, '#FFB9A3', x, 0.63, z, i * 1.3)); }),
    sayur: (r) => peti(r, '#7BD88F', () => sebar(4, (x, z, i) => kol(r, x, 0.6 + (i % 2) * 0.05, z, 0.2))),
    cabai: (r) => peti(r, '#E8483F', () => sebar(13, (x, z, i) => lombok(r, x, 0.53 + (i % 4) * 0.035, z, i * 1.1))),
    pisang: (r) => peti(r, '#F5C542', () => sebar(4, (x, z, i) => { for (let k = 0; k < 3; k++) r.c(0.17, 0.045, k % 2 ? '#FFD84D' : '#F7C92F', x + k * 0.06, 0.55 + k * 0.03, z, [Math.PI / 2 - 0.3, i + k * 0.15, 0], Math.PI * 0.8); })),
};
function paha(r, w, x, y, z, a) {
    const [s, c] = [Math.sin(a), Math.cos(a)];
    r.b(0.15, w, x, y, z, [1.15, 0.85, 1]).b(0.09, w, x + c * 0.14, y, z - s * 0.14).b(0.04, P, x + c * 0.26, y + 0.02, z - s * 0.26).b(0.04, P, x + c * 0.24, y - 0.02, z - s * 0.24).k(0.2, 0.05, 0.05, P, x + c * 0.17, y - 0.02, z - s * 0.17, 0.02, [0, a, 0]);
}
function kol(r, x, y, z, s) {
    r.b(s, '#8FDB7A', x, y, z).b(s * 0.8, '#C9F2A6', x, y + s * 0.38, z);
    for (let i = 0; i < 6; i++) r.b(s * 0.75, i % 2 ? '#5FBF62' : '#74CE70', x + Math.sin(i) * s * 0.55, y - s * 0.05, z + Math.cos(i) * s * 0.55, [0.95, 1, 0.3], [0.35, i, 0]);
}
function lombok(r, x, y, z, a) { r.t(0.045, 0.008, 0.28, '#E5322D', x, y - 0.14, z, [Math.PI / 2, a, 0], 10).t(0.018, 0.03, 0.07, '#4DAF62', x - Math.sin(a) * 0.17, y - 0.035, z - Math.cos(a) * 0.17, [Math.PI / 2, a, 0], 8); }

// ================================================================ yang dipegang. Alas di y = 0, lebar ±0,5
const BAHAN = {
    nasi: [
        (r) => { r.b(0.2, '#EFE6D2', 0, 0.17, 0, [1, 0.95, 0.8]).t(0.07, 0.12, 0.1, '#EFE6D2', 0, 0.32).c(0.08, 0.02, '#C98B52', 0, 0.35).k(0.2, 0.13, 0.02, '#8FC8F0', 0, 0.12, 0.155, 0.02); },
        null,
        (r) => { r.b(0.24, '#FFFFFF', 0, 0.05, 0, [1, 0.8, 1]); sebar(18, (x, z) => { const d = Math.hypot(x, z); if (d < 0.3) r.b(0.028, '#FFF8EA', x * 0.75, 0.24 - d * d * 2, z * 0.75, [1, 0.7, 1.7]); }); },
    ],
    mie: [
        (r) => { r.k(0.4, 0.13, 0.36, '#F2C552', 0, 0, 0, 0.05); for (let i = 0; i < 5; i++) r.c(0.05, 0.016, '#F9D77A', -0.14 + i * 0.07, 0.13, (i % 2 - 0.5) * 0.14, [Math.PI / 2, 0, 0]); },
        null,
        (r) => { for (let i = 0; i < 9; i++) r.c(0.08 + (i % 4) * 0.045, 0.022, i % 2 ? '#FFD977' : '#F6C04D', Math.sin(i * 2) * 0.05, 0.03 + i * 0.02, Math.cos(i * 2) * 0.05, [Math.PI / 2 + Math.sin(i) * 0.25, Math.cos(i) * 0.25, 0]); },
    ],
    telur: [
        (r) => r.b(0.15, '#F6D3AE', 0, 0.19, 0, [1, 1.28, 1]),
        null,
        (r) => { r.b(0.24, '#FFFFFF', 0, 0.03, 0, [1.1, 0.16, 0.95]).b(0.13, '#FFFFFF', 0.17, 0.03, 0.1, [1, 0.25, 1]).b(0.12, '#FFFFFF', -0.17, 0.03, -0.09, [1, 0.25, 1]).b(0.1, '#FFB52E', 0.01, 0.06, 0, [1, 0.7, 1]).b(0.025, '#FFF3C4', -0.03, 0.125, 0.03); },
    ],
    ayam: [
        (r) => paha(r, '#FFB9A3', -0.06, 0.13, 0, 0.3),
        (r) => sebar(8, (x, z, i) => r.k(0.13, 0.1, 0.12, i % 2 ? '#FFB9A3' : '#FFA58D', x * 0.6, (i % 3) * 0.05, z * 0.55, 0.035, [0, i, 0])),
        (r) => { sebar(9, (x, z, i) => r.b(0.09, ['#D98032', '#C56A22', '#E8984A'][i % 3], x * 0.55, 0.07 + (i % 3) * 0.055, z * 0.5, [1.1, 0.8, 1])); },
    ],
    sayur: [
        (r) => kol(r, 0, 0.2, 0, 0.19),
        (r) => sebar(14, (x, z, i) => r.k(0.17, 0.035, 0.06, ['#5FBF62', '#A6E58B', '#74CE70'][i % 3], x * 0.62, (i % 4) * 0.035, z * 0.6, 0.015, [0.15, i * 1.3, 0.1])),
    ],
    cabai: [
        (r) => [0.3, 1.1, -0.5].forEach((a, i) => lombok(r, (i - 1) * 0.09, 0.05 + i * 0.03, 0, a)),
        (r) => sebar(14, (x, z, i) => r.c(0.04, 0.018, i % 4 ? '#E5322D' : '#FF6A4D', x * 0.5, 0.025 + (i % 3) * 0.03, z * 0.5, [Math.PI / 2 + (i % 3) * 0.3, i, 0]).b(0.012, '#FFE9A8', x * 0.5, 0.03 + (i % 3) * 0.03, z * 0.5)),
    ],
};
const ALAT = {
    piring: (r) => r.t(0.3, 0.18, 0.05, P, 0, 0, 0, undefined, 32).c(0.29, 0.018, '#FFFFFF', 0, 0.05).c(0.24, 0.007, '#6FB7E9', 0, 0.056).t(0.19, 0.19, 0.012, '#F0F4F8', 0, 0.045, 0, undefined, 28),
    piringkotor: (r) => r.t(0.3, 0.18, 0.05, '#E7DFCF', 0, 0, 0, undefined, 32).c(0.29, 0.018, '#EFE8DA', 0, 0.05).b(0.1, '#B77B3F', 0.06, 0.05, 0.03, [1.2, 0.15, 0.8]).b(0.05, '#D9502F', -0.1, 0.055, -0.05, [1.2, 0.2, 1]).b(0.03, '#5FBF62', -0.02, 0.06, 0.13, [1, 0.4, 1]),
    pisang: (r) => { [0, 1].forEach((k) => r.c(0.19, 0.05, k ? '#FFD84D' : '#F7C92F', k * 0.07, 0.1 + k * 0.04, 0, [Math.PI / 2 - 0.4, 0, 0.6], Math.PI * 0.8)); },
    kulit: (r) => { r.b(0.08, '#F7C92F', 0, 0.06, 0, [1, 0.8, 1]).t(0.02, 0.03, 0.08, '#8A6A1F', 0, 0.1); for (let i = 0; i < 4; i++) r.b(0.16, i % 2 ? '#FFD84D' : '#FFE27A', Math.sin(i * 1.57 + 0.4) * 0.15, 0.03, Math.cos(i * 1.57 + 0.4) * 0.15, [0.42, 0.16, 1.05], [0, i * 1.57 + 0.4, 0]); },
    pisau: (r) => r.k(0.05, 0.3, 0.018, '#DDE4EE', 0, 0.02, 0.1, 0.008, [Math.PI / 2, 0, 0]).k(0.02, 0.13, 0.36, '#E7EDF5', 0, 0, 0.12, 0.008).k(0.045, 0.06, 0.2, '#7A4A22', 0, 0.09, -0.15, 0.02),
    wajan: (r) => r.t(0.33, 0.24, 0.09, '#363B4D', 0, 0, 0, undefined, 30).t(0.29, 0.29, 0.01, '#565D74', 0, 0.085, 0, undefined, 30).c(0.33, 0.02, '#4A5066', 0, 0.09).k(0.07, 0.05, 0.36, '#8F5C36', 0, 0.06, 0.47, 0.02),
    api: (r) => { for (let i = 0; i < 9; i++) { const a = (i / 9) * Math.PI * 2; r.t(0, 0.05, 0.13 + (i % 3) * 0.03, i % 2 ? '#4DB8FF' : '#FF9A3D', Math.sin(a) * 0.2, 0, Math.cos(a) * 0.2, [0, 0, 0], 7); } },
};

const simpanan = {};
const buat = (kunci, f) => (simpanan[kunci] ??= (() => { const r = new Rakit(); f(r); const g = r.jadi(); g.computeBoundingBox(); return g; })());
export const modelMeja = (jenis, tim) => buat(`m-${jenis}-${tim}`, (r) => MEJA[jenis](r, TIM[tim]));
export const modelAlat = (jenis) => buat(`a-${jenis}`, ALAT[jenis]);
export const modelBahan = (jenis, wujud) => buat(`b-${jenis}-${Math.min(wujud, 2)}`, BAHAN[jenis][Math.min(wujud, 2)] ?? BAHAN[jenis][2] ?? BAHAN[jenis][1] ?? BAHAN[jenis][0]);

/** Koki: badan berwarna tim, celemek, dan topi koki (dipasang terpisah di atas foto). */
export function koki(warna) {
    const r = new Rakit();
    r.tambah(new THREE.CapsuleGeometry(0.25, 0.32, 6, 18), warna, 0, 0.52, 0).k(0.36, 0.4, 0.08, P, 0, 0.3, 0.2, 0.04, [-0.05, 0, 0]).k(0.16, 0.1, 0.02, warna, 0, 0.38, 0.25, 0.01).c(0.24, 0.022, P, 0, 0.52).b(0.05, '#FFD66B', 0, 0.72, 0.22);
    return r.jadi();
}
export const topi = () => buat('topi', (r) => { r.t(0.21, 0.19, 0.17, P, 0, 0); [[0, 0.3, 0, 0.2], [0.13, 0.25, 0.04, 0.14], [-0.13, 0.25, 0.04, 0.14], [0.02, 0.25, 0.14, 0.14], [0, 0.25, -0.13, 0.14]].forEach(([x, y, z, s]) => r.b(s, '#FFFFFF', x, y, z)); r.c(0.205, 0.014, '#E3E8F0', 0, 0.03); });
export const tangan = (warna) => buat(`t-${warna}`, (r) => r.b(0.085, warna, 0, 0, 0));
export { kakiKecil };

/** Lantai, dinding, hiasan, sekat tengah. */
export function ruangan(scene, [L, D], sekat, bahan, renderer) {
    [[1, 0, '#FFE3CF', '#F9C9AE'], [2, L / 2, '#DCEBFF', '#BBD6F8']].forEach(([, x, a, b]) => {
        const tex = teksturLantai(['ubin', a, b], renderer);
        tex.repeat.set(L / 2 / 2, D / 2);
        const m = new THREE.Mesh(new THREE.PlaneGeometry(L / 2, D), new THREE.MeshStandardMaterial({ map: tex, roughness: 0.4 }));
        m.rotation.x = -Math.PI / 2;
        m.position.set(x + L / 4, 0, D / 2);
        m.receiveShadow = true;
        scene.add(m);
    });
    const r = new Rakit();
    r.k(L + 0.7, 0.6, D + 0.7, '#8A5A44', L / 2, -0.62, D / 2, 0.15).k(L + 0.6, 0.3, 0.3, '#F0D3B0', L / 2, 0, D + 0.15, 0.06);
    [[1, 0], [2, L / 2]].forEach(([t, x0]) => {
        const w = TIM[t];
        const c = x0 + L / 4;
        const X = (x) => (t === 1 ? x : L - x);
        r.k(L / 2 + 0.3, 2.9, 0.3, '#FFF6E6', c, 0, -0.15, 0.05).k(L / 2, 0.9, 0.04, w.muda, c, 0, 0.02, 0.01).k(L / 2, 0.07, 0.07, w.warna, c, 0.9, 0.03, 0.02).k(L / 2 + 0.3, 0.12, 0.38, w.warna, c, 2.85, -0.15, 0.05);
        for (let i = 0; i < 9; i++) r.k(0.02, 0.88, 0.02, '#FFFFFF', x0 + 0.6 + i * 1.22, 0, 0.045, 0.005);
        r.k(0.3, 2.3, D + 0.3, '#FFF1DA', X(-0.15), 0, D / 2, 0.05).k(0.38, 0.12, D + 0.35, w.warna, X(-0.15), 2.26, D / 2, 0.05).k(0.04, 0.9, D, w.muda, X(0.02), 0, D / 2, 0.01);
        // Jendela, rak bumbu, wajan gantung, cerobong
        r.k(1.7, 1.05, 0.06, P, X(2.2), 1.35, 0.02, 0.03).k(1.52, 0.88, 0.04, '#BFEAFF', X(2.2), 1.43, 0.04, 0.02).k(0.06, 0.9, 0.05, P, X(2.2), 1.42, 0.05, 0.01).k(1.52, 0.05, 0.05, P, X(2.2), 1.84, 0.05, 0.01);
        for (let i = 0; i < 7; i++) r.b(0.13, i % 2 ? P : w.warna, X(1.45 + i * 0.25), 2.34, 0.1, [1, 0.8, 0.4]);
        r.k(3.5, 0.32, 0.72, BESI, X(5.3), 1.95, 0.36, 0.06).k(1.5, 0.75, 0.5, '#AEB8C9', X(5.3), 2.2, 0.26, 0.05).k(3.5, 0.06, 0.04, w.warna, X(5.3), 2.0, 0.73, 0.02);
        r.k(2.1, 0.07, 0.3, '#A9713F', X(8.7), 1.5, 0.16, 0.02);
        ['#E8483F', '#7BD88F', '#F5C542', '#8E6CEF', '#FF9F68', '#5CC1F2'].forEach((k, i) => r.t(0.085, 0.085, 0.2 + (i % 3) * 0.05, k, X(7.9 + i * 0.32), 1.57, 0.17).t(0.06, 0.06, 0.05, P, X(7.9 + i * 0.32), 1.77 + (i % 3) * 0.05, 0.17));
        r.k(1.9, 0.04, 0.04, H, X(8.7), 1.28, 0.14, 0.01);
        [0, 1, 2].forEach((i) => r.k(0.03, 0.22, 0.03, '#8F5C36', X(8.1 + i * 0.6), 1.07, 0.15, 0.01).t(0.17, 0.15, 0.06, ['#4A5066', '#C98B52', '#6B7A99'][i], X(8.1 + i * 0.6), 0.96, 0.15, [Math.PI / 2, 0, 0]));
        // Keset di jendela antar
        r.k(0.9, 0.02, 1.7, w.warna, X(1.6), 0, 3.6, 0.008).k(0.74, 0.025, 1.54, w.muda, X(1.6), 0, 3.6, 0.008);
    });
    sekat.forEach(([a, b, c, d]) => {
        const [x, z, p] = [(a + c) / 2, (b + d) / 2, d - b];
        r.k(c - a, 0.95, p, '#FFF1DA', x, 0, z, 0.05).k(c - a + 0.1, 0.1, p + 0.06, '#C98B52', x, 0.93, z, 0.04);
        for (let i = 0; i < Math.floor(p / 0.5); i++) r.b(0.14, i % 2 ? '#62B568' : '#7BD08A', x, 1.08, b + 0.3 + i * 0.5).b(0.05, ['#FF7BA5', '#FFD666', P][i % 3], x, 1.22, b + 0.3 + i * 0.5);
    });
    const m = new THREE.Mesh(r.jadi(), bahan);
    m.receiveShadow = true;
    scene.add(m);
}
