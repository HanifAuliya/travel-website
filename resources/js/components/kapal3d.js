// Kapal Hantu, pandangan "mata sendiri": denah & aturannya sama persis dengan versi dari atas (kapal.js), cuma digambar 3D.
// Denah server pakai piksel; di sini 60 piksel = 1 meter. Arah hadap h: 0 = ke atas peta, positif = ke kiri.
import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { Rakit as RakitDasar } from './umpet-aset';
import { masuk } from './orang-aset';
import { ekorHewan, hewanUntuk, kepalaHewan } from './hewan-aset';
import { tekstur, papanKayu, BAHAN } from './kapal-tekstur';

// HP: bentuknya sama, segitiganya jauh lebih sedikit
const RINGAN = window.matchMedia('(pointer: coarse)').matches, sudut = (n) => (RINGAN ? Math.max(5, Math.round(n * 0.6)) : n);
class Rakit extends RakitDasar {
    jadi() { return this.bagian.length ? super.jadi() : new THREE.BufferGeometry(); } // peta tanpa jendela / hiasan
    k(w, h, d, warna, x = 0, y = 0, z = 0, r = 0.04, rot) {
        if (! RINGAN) return super.k(w, h, d, warna, x, y, z, r, rot);
        return this.tambah(Math.min(w, h, d) < 0.05 ? new THREE.BoxGeometry(w, h, d) : new RoundedBoxGeometry(w, h, d, 1, Math.min(r, w / 2.01, h / 2.01, d / 2.01)), warna, x, y + h / 2, z, rot);
    }
    t(ra, rb, h, warna, x = 0, y = 0, z = 0, rot, sisi = 20) { return super.t(ra, rb, h, warna, x, y, z, rot, sudut(sisi)); }
    b(r, warna, x = 0, y = 0, z = 0, skala, rot) { const n = r < 0.03 ? 6 : r < 0.09 ? 10 : 18; return this.tambah(new THREE.SphereGeometry(r, sudut(n), Math.max(4, sudut(n * 0.66 | 0))), warna, x, y, z, rot, skala); }
    c(r, tebal, warna, x = 0, y = 0, z = 0, rot = [Math.PI / 2, 0, 0], busur = Math.PI * 2) { return this.tambah(new THREE.TorusGeometry(r, tebal, sudut(tebal < 0.02 ? 6 : 10), sudut(28), busur), warna, x, y, z, rot); }
}

const U = 1 / 60, TEMBOK = 2.7, PINTU = 2.12, MATA = 1.36;
const H = '#2B2D3A', P = '#FBF1DC', KAYU = '#A9713F', TUA = '#6B4423', EMAS = '#F2B632', BESI = '#4A5160';
const jepit = (v, a, b) => Math.max(a, Math.min(b, v));
const putarDekat = (a, b) => Math.atan2(Math.sin(a - b), Math.cos(a - b));

const V2 = (a) => a.map(([x, y]) => new THREE.Vector2(x, y));
/** Bubut: bentuk putar dari garis samping [jari-jari, tinggi] — tong, botol, jas, topi. */
const bubut = (r, garis, warna, x = 0, y = 0, z = 0, rot, skala, sisi = 22) => r.tambah(new THREE.LatheGeometry(V2(garis), sudut(sisi)), warna, x, y, z, rot, skala);
const kapsul = (r, jari, panjang, warna, x, y, z, rot) => r.tambah(new THREE.CapsuleGeometry(jari, panjang, RINGAN || jari < 0.02 ? 2 : 4, sudut(jari < 0.02 ? 7 : 10)), warna, x, y, z, rot);
/** Pipih dari gambar 2D, bertepi tumpul */
const lempeng = (r, titik, tebal, warna, x, y, z, rot) => { const g = new THREE.ExtrudeGeometry(new THREE.Shape(V2(titik)), { depth: tebal, bevelEnabled: true, bevelSize: tebal * 0.35, bevelThickness: tebal * 0.35, bevelSegments: 1 }); return r.tambah(g, warna, x, y, z, rot); };
const tong = (r, w = KAYU, x = 0, z = 0, s = 1) => {
    bubut(r, [[0, 0.03], [0.24, 0.03], [0.25, 0], [0.265, 0], [0.31, 0.25], [0.325, 0.45], [0.31, 0.65], [0.265, 0.9], [0.245, 0.9], [0.24, 0.86], [0, 0.86]].map((q) => q.map((v) => v * s)), w, x, 0, z);
    [[0.12, 0.287], [0.3, 0.317], [0.6, 0.317], [0.78, 0.289]].forEach(([y, j]) => bubut(r, [[j, -0.025], [j + 0.014, -0.02], [j + 0.014, 0.02], [j, 0.025]].map((q) => q.map((v) => v * s)), BESI, x, y * s, z));
    for (let i = 0; i < 12; i++) { const a = i * Math.PI / 6; r.k(0.008 * s, 0.34 * s, 0.012 * s, TUA, x + Math.sin(a) * 0.322 * s, 0.28 * s, z + Math.cos(a) * 0.322 * s, 0.003, [0, a, 0]); }
};
const peti = (r, w, x, y, z, a, b, c) => { // peti papan + siku besi + gembok
    r.k(a, b, c, w, x, y, z, 0.015); [0.33, 0.66].forEach((q) => r.k(a + 0.006, 0.012, c + 0.006, TUA, x, y + b * q, z, 0.003));
    [-1, 1].forEach((m) => { r.k(0.07, b + 0.02, c + 0.03, TUA, x + m * (a / 2 - 0.05), y - 0.01, z, 0.012); [-1, 1].forEach((n) => [0.03, b - 0.1].forEach((h) => r.k(0.1, 0.07, 0.03, BESI, x + m * (a / 2 - 0.05), y + h, z + n * (c / 2 + 0.012), 0.008))); });
    r.k(0.11, 0.12, 0.035, EMAS, x, y + b * 0.55, z + c / 2 + 0.01, 0.02).c(0.035, 0.009, BESI, x, y + b * 0.55 + 0.13, z + c / 2 + 0.012, [0, 0, 0]);
};
const botol = (r, w, x, y, z, jenis) => (jenis % 2
    ? bubut(r, [[0, 0], [0.07, 0], [0.08, 0.02], [0.08, 0.15], [0.03, 0.21], [0.026, 0.28], [0.034, 0.285], [0.034, 0.3], [0, 0.3]], w, x, y, z, undefined, undefined, 14).t(0.02, 0.022, 0.035, '#C99C5E', x, y + 0.295, z, undefined, 10)
    : bubut(r, [[0, 0], [0.08, 0], [0.105, 0.05], [0.105, 0.14], [0.075, 0.19], [0.075, 0.205], [0, 0.205]], w, x, y, z, undefined, undefined, 14).t(0.082, 0.082, 0.03, TUA, x, y + 0.2, z, undefined, 14));
const kakiBubut = (r, x, z, t, w = TUA) => bubut(r, [[0, 0], [0.05, 0], [0.055, 0.04], [0.03, 0.09], [0.045, t * 0.3], [0.05, t * 0.5], [0.028, t * 0.75], [0.055, t * 0.88], [0.055, t], [0, t]], w, x, 0, z, undefined, undefined, 12);
const karung = (r, w, x, y, z, s = 1, putar = 0) => bubut(r, [[0, 0], [0.24, 0.01], [0.3, 0.1], [0.29, 0.26], [0.21, 0.4], [0.08, 0.47], [0.07, 0.5], [0.13, 0.58], [0.1, 0.59], [0, 0.55]].map((q) => q.map((v) => v * s)), w, x, y, z, [0, putar, 0], [1.05, 1, 0.88], 14).c(0.078 * s, 0.018 * s, '#8E5B2E', x, y + 0.485 * s, z);
const lampion = (r, x, y, z) => { // lentera kecil
    bubut(r, [[0, 0], [0.1, 0], [0.11, 0.025], [0.075, 0.05], [0, 0.05]], H, x, y, z, undefined, undefined, 12); bubut(r, [[0.06, 0], [0.085, 0.06], [0.085, 0.14], [0.055, 0.2]], '#FFE39A', x, y + 0.045, z, undefined, undefined, 12); bubut(r, [[0.1, 0], [0.05, 0.05], [0.03, 0.09], [0, 0.09]], H, x, y + 0.24, z, undefined, undefined, 12);
    [0, 1, 2, 3].forEach((i) => r.k(0.012, 0.2, 0.012, H, x + Math.sin(i * 1.571) * 0.088, y + 0.045, z + Math.cos(i * 1.571) * 0.088, 0.004)); r.c(0.05, 0.008, H, x, y + 0.36, z, [0, 0, 0]);
};
const buku = (r, x, y, z, w, n, d = 0.24) => { let q = x; for (let i = 0; i < n; i++) { const l = 0.035 + (i * 7 % 4) * 0.011, t = 0.2 + (i * 5 % 4) * 0.025; r.k(l, t, d * 0.75, ['#B5303A', '#2F6F5E', '#C98B2A', '#3B5B8C', '#6B4C86'][(i + w) % 5], q + l / 2, y, z, 0.006).k(l + 0.002, 0.016, d * 0.76, EMAS, q + l / 2, y + t * 0.72, z, 0.002); q += l + 0.004; } };

/** Isi tiap ruangan: ditempel ke dinding yang kosong. nama: [lebar, dalam, pembuat] dalam meter, muka menghadap +z */
const PERABOT = {
    peti: [0.95, 0.66, (r) => { peti(r, KAYU, 0, 0, 0, 0.92, 0.56, 0.6); peti(r, '#B98650', 0.08, 0.57, -0.03, 0.62, 0.4, 0.46); }],
    tong: [0.72, 0.68, (r) => { tong(r); r.t(0.03, 0.035, 0.1, EMAS, 0, 0.2, 0.34, [Math.PI / 2, 0, 0]).k(0.02, 0.09, 0.02, EMAS, 0, 0.24, 0.39, 0.006); }],
    rak: [1.5, 0.42, (r) => {
        [0.04, 0.58, 1.12, 1.68].forEach((y) => r.k(1.44, 0.045, 0.38, KAYU, 0, y, 0, 0.012)); r.k(1.42, 1.7, 0.025, '#7A4E2C', 0, 0.04, -0.18, 0.005); [-0.72, 0.72].forEach((x) => { r.k(0.07, 1.8, 0.4, TUA, x, 0, 0, 0.015); r.b(0.05, EMAS, x, 1.84, 0.1); }); r.k(1.5, 0.12, 0.04, TUA, 0, 1.72, 0.18, 0.02);
        ['#D6454B', '#2F9A6A', '#F0B429', '#4A6FDB', '#E07A3F', '#8757B8', '#EADFC8', '#24918A'].forEach((w, i) => botol(r, w, -0.52 + (i % 4) * 0.35, 0.625 + Math.floor(i / 4) * 0.54, 0.03, i)); karung(r, '#D9B77C', -0.42, 0.085, 0, 0.62); karung(r, '#C9A262', -0.02, 0.085, 0.02, 0.58, 1); peti(r, '#B98650', 0.42, 0.085, 0, 0.42, 0.26, 0.28);
    }],
    rakbuku: [1.4, 0.4, (r) => {
        [0.04, 0.5, 0.94, 1.38, 1.8].forEach((y) => r.k(1.34, 0.04, 0.36, TUA, 0, y, 0, 0.01)); r.k(1.32, 1.8, 0.025, '#4F3018', 0, 0.04, -0.17, 0.005); [-0.68, 0.68].forEach((x) => r.k(0.06, 1.86, 0.38, TUA, x, 0, 0, 0.015)); r.k(1.46, 0.07, 0.42, KAYU, 0, 1.84, 0, 0.03);
        buku(r, -0.62, 0.54, 0.02, 0, 13); buku(r, 0.2, 0.54, 0.02, 2, 6); buku(r, -0.3, 0.98, 0.02, 1, 15); buku(r, -0.62, 1.42, 0.02, 3, 9); botol(r, '#24918A', -0.5, 0.98, 0.02, 1); r.b(0.11, '#3E8DE0', 0.35, 1.58, 0.02).t(0.03, 0.07, 0.05, EMAS, 0.35, 1.42, 0.02); peti(r, KAYU, -0.3, 0.085, 0, 0.5, 0.3, 0.26); peti(r, '#B98650', 0.32, 0.085, 0, 0.44, 0.25, 0.26);
    }],
    ranjang: [1.95, 0.82, (r) => {
        [0.32, 1.32].forEach((y, i) => { const w = i ? '#C94A4A' : '#3F63B8'; r.k(1.88, 0.1, 0.76, TUA, 0, y, 0, 0.025).k(1.82, 0.13, 0.7, '#EFE6D2', 0, y + 0.09, 0, 0.06).k(1.18, 0.11, 0.75, w, 0.3, y + 0.165, 0.01, 0.055).k(0.2, 0.05, 0.76, '#F6EBD3', -0.32, y + 0.255, 0.01, 0.024).k(1.16, 0.16, 0.03, w, 0.31, y + 0.05, 0.385, 0.014); r.tambah(new THREE.SphereGeometry(0.2, 16, 12), '#FFFFFF', -0.66, y + 0.27, 0, undefined, [1, 0.42, 1.45]); r.k(1.88, 0.1, 0.04, KAYU, 0, y + 0.02, 0.4, 0.015); });
        [[-0.93, -0.37], [0.93, -0.37], [-0.93, 0.37], [0.93, 0.37]].forEach(([x, z]) => r.k(0.09, 1.95, 0.09, KAYU, x, 0, z, 0.02).b(0.065, EMAS, x, 1.99, z)); [0.55, 0.85, 1.15].forEach((y) => r.t(0.022, 0.022, 0.34, KAYU, 0.72, y - 0.17, 0.41, [0, 0, Math.PI / 2], 8)); [0.55, 0.89].forEach((x) => r.k(0.04, 1.3, 0.04, KAYU, x, 0, 0.41, 0.01));
    }],
    ranjangbesar: [2.1, 1.15, (r) => {
        r.k(2, 0.26, 1.1, TUA, 0, 0.12, 0, 0.04).k(1.94, 0.24, 1.02, '#FBF1DC', 0, 0.34, 0, 0.1).k(1.35, 0.16, 1.12, '#A5283A', 0.3, 0.49, 0, 0.075).k(0.22, 0.06, 1.13, '#F6EBD3', -0.38, 0.62, 0, 0.028).k(1.3, 0.3, 0.05, '#A5283A', 0.32, 0.27, 0.56, 0.024); for (let i = 0; i < 9; i++) r.b(0.026, EMAS, -0.28 + i * 0.15, 0.26, 0.585);
        [-0.27, 0.27].forEach((z) => r.tambah(new THREE.SphereGeometry(0.25, 18, 12), '#FFFFFF', -0.68, 0.66, z, [0, 0, 0.18], [0.85, 0.42, 1]));
        lempeng(r, [[-0.55, 0], [0.55, 0], [0.55, 0.85], [0.4, 0.98], [0.18, 1.02], [0, 1.16], [-0.18, 1.02], [-0.4, 0.98], [-0.55, 0.85]], 0.06, KAYU, -1, 0.1, 0, [0, Math.PI / 2, 0]); r.b(0.08, EMAS, -0.93, 1.08, 0, [0.5, 1, 1]); [[-0.95, -0.5], [0.95, -0.5], [-0.95, 0.5], [0.95, 0.5]].forEach(([x, z]) => kakiBubut(r, x, z, 0.16)); r.k(0.08, 0.55, 1.08, KAYU, 0.99, 0.1, 0, 0.035);
    }],
    mejatulis: [1.5, 0.68, (r) => {
        r.k(1.5, 0.06, 0.68, KAYU, 0, 0.74, 0, 0.025).k(1.4, 0.05, 0.6, TUA, 0, 0.695, 0, 0.01); [-0.56, 0.56].forEach((x) => { r.k(0.32, 0.6, 0.54, TUA, x, 0.09, 0, 0.02); [0.13, 0.32, 0.51].forEach((y) => r.k(0.26, 0.16, 0.02, KAYU, x, y, 0.275, 0.008).b(0.02, EMAS, x, y + 0.08, 0.3)); }); [[-0.7, -0.25], [0.7, -0.25], [-0.7, 0.25], [0.7, 0.25]].forEach(([x, z]) => r.b(0.05, TUA, x, 0.05, z));
        r.k(0.5, 0.008, 0.36, '#F3E3C3', -0.05, 0.802, 0.06, 0.003, [0, 0.12, 0]); [-0.2, 0.2].forEach((x) => r.t(0.018, 0.018, 0.36, '#E2CC9E', -0.05 + x * 1.25, 0.63, 0.06, [Math.PI / 2, 0, 0], 10)); r.b(0.15, '#3E8DE0', 0.52, 1.06, -0.05).c(0.18, 0.012, EMAS, 0.52, 1.06, -0.05, [0, 0.3, 0.4]); [[0.06, 0.1, 0.09], [-0.09, 0.02, 0.08], [0.02, -0.09, 0.09]].forEach(([x, y, z]) => r.b(0.065, '#4FAE6A', 0.52 + x, 1.06 + y, -0.05 + z)); bubut(r, [[0, 0], [0.09, 0], [0.085, 0.02], [0.02, 0.05], [0.02, 0.09], [0, 0.09]], EMAS, 0.52, 0.8, -0.05);
        r.t(0.035, 0.045, 0.06, H, -0.42, 0.8, -0.12, undefined, 12); lempeng(r, [[0, 0], [0.035, 0.12], [0.03, 0.26], [0, 0.32], [-0.012, 0.16]], 0.006, '#FFFFFF', -0.42, 0.85, -0.12, [0, 0, -0.35]); r.t(0.03, 0.035, 0.12, P, -0.6, 0.8, 0.1, undefined, 12).b(0.02, '#FFB547', -0.6, 0.95, 0.1, [1, 1.8, 1]);
    }],
    meriam: [0.98, 1.1, (r) => {
        [-0.24, 0.24].forEach((x) => lempeng(r, [[-0.42, 0], [0.42, 0], [0.42, 0.18], [0.22, 0.2], [0.18, 0.32], [-0.05, 0.36], [-0.1, 0.46], [-0.42, 0.46]], 0.07, TUA, x + 0.035, 0.13, 0.03, [0, -Math.PI / 2, 0])); r.k(0.42, 0.08, 0.7, KAYU, 0, 0.18, 0, 0.02);
        [[-0.34, -0.24], [0.34, -0.24], [-0.34, 0.28], [0.34, 0.28]].forEach(([x, z]) => r.t(0.15, 0.15, 0.08, KAYU, x, 0.11, z, [0, 0, Math.PI / 2], 18).t(0.055, 0.055, 0.1, BESI, x, 0.1, z, [0, 0, Math.PI / 2], 10));
        bubut(r, [[0, 0], [0.05, 0.01], [0.07, 0.05], [0.04, 0.09], [0.13, 0.12], [0.19, 0.16], [0.2, 0.22], [0.18, 0.24], [0.17, 0.48], [0.19, 0.5], [0.19, 0.54], [0.15, 0.56], [0.13, 0.9], [0.165, 0.95], [0.165, 1.02], [0.12, 1.04], [0.085, 1.04], [0.085, 0.8], [0, 0.8]], '#3A3F4C', 0, 0.55, -0.52, [Math.PI / 2, 0, 0], undefined, 26); r.t(0.035, 0.035, 0.6, BESI, 0, 0.25, 0.02, [0, 0, Math.PI / 2], 12);
    }],
    peluru: [0.75, 0.66, (r) => { r.k(0.7, 0.07, 0.6, TUA, 0, 0, 0, 0.02); [[-0.17, -0.12], [0.17, -0.12], [-0.17, 0.17], [0.17, 0.17]].forEach(([x, z]) => r.b(0.16, '#343845', x, 0.21, z)); r.b(0.16, '#3D4250', 0, 0.43, 0.02).t(0.02, 0.025, 0.05, KAYU, 0, 0.57, 0.02); }],
    karung: [1, 0.66, (r) => { karung(r, '#D9B77C', -0.24, 0, -0.02, 1, 0.4); karung(r, '#C9A262', 0.26, 0, 0.03, 0.95, 1.2); karung(r, '#E2C48C', 0.02, 0.4, -0.05, 0.8, 2.2); r.k(0.2, 0.14, 0.01, '#B5303A', -0.24, 0.14, 0.25, 0.004, [-0.1, 0, 0]); }],
    kemudi: [1.6, 0.66, (r) => {
        bubut(r, [[0, 0], [0.3, 0], [0.3, 0.06], [0.2, 0.12], [0.12, 0.3], [0.16, 0.6], [0.12, 0.95], [0.18, 1.1], [0.16, 1.16], [0, 1.18]], TUA, 0, 0, -0.1); r.t(0.05, 0.05, 0.34, BESI, 0, 1.13, 0.05, [Math.PI / 2, 0, 0], 12).c(0.5, 0.045, KAYU, 0, 1.3, 0.2, [0, 0, 0]).c(0.36, 0.022, TUA, 0, 1.3, 0.2, [0, 0, 0]).c(0.5, 0.012, EMAS, 0, 1.3, 0.245, [0, 0, 0]); bubut(r, [[0, 0], [0.13, 0], [0.13, 0.05], [0.07, 0.1], [0, 0.11]], EMAS, 0, 1.3, 0.17, [Math.PI / 2, 0, 0]);
        for (let i = 0; i < 8; i++) { const a = i * Math.PI / 4; bubut(r, [[0, 0], [0.022, 0], [0.03, 0.12], [0.02, 0.24], [0.03, 0.36], [0.022, 0.48], [0.022, 0.54], [0.04, 0.6], [0.038, 0.7], [0.02, 0.75], [0, 0.75]], KAYU, -Math.sin(a) * 0.0, 1.3, 0.2, [0, 0, a], undefined, 10); }
    }],
    tiang: [0.5, 0.42, (r) => { bubut(r, [[0, 0], [0.16, 0], [0.16, 0.06], [0.09, 0.12], [0.07, 1.8], [0.1, 1.9], [0.1, 1.96], [0, 2.02]], TUA); r.k(0.42, 0.055, 0.06, TUA, 0.14, 1.93, 0, 0.02).tambah(new THREE.TorusGeometry(0.16, 0.018, 8, 16, Math.PI / 2), BESI, 0.03, 1.78, 0, [0, 0, 0]); }],
    kristal: [1, 0.72, (r) => { [[0, 0, 1.25, 0.17, 0, '#B58CFF'], [-0.27, 0.05, 0.8, 0.13, 0.3, '#7FE3F2'], [0.27, 0.08, 0.9, 0.13, -0.28, '#F29BD8'], [0.1, 0.2, 0.5, 0.09, -0.15, '#7FE3F2'], [-0.13, 0.2, 0.42, 0.08, 0.2, '#D9C2FF']].forEach(([x, z, t, j, m, w]) => { r.tambah(new THREE.CylinderGeometry(j, j * 0.8, t * 0.72, 6), w, x, t * 0.36, z, [0, x * 5, m]).tambah(new THREE.ConeGeometry(j, t * 0.28, 6), w, x - Math.sin(m) * t * 0.5, t * 0.36 + Math.cos(m) * t * 0.5, z, [0, x * 5, m]); }); [[-0.35, 0.2], [0.36, -0.1], [0, -0.15]].forEach(([x, z]) => r.b(0.17, '#6A5F78', x, 0.03, z, [1.2, 0.6, 1])); }],
    emas: [1.15, 0.8, (r) => { r.b(0.42, EMAS, 0, 0, 0, [1.25, 0.75, 0.85]).b(0.26, '#FFD255', -0.3, 0.02, 0.14, [1.1, 0.7, 1]); for (let i = 0; i < 26; i++) { const a = i * 2.4, q = 0.14 + (i * 7 % 10) * 0.036; r.t(0.05, 0.05, 0.016, i % 3 ? '#FFD255' : '#E09E1E', Math.cos(a) * q * 1.15, Math.max(0.01, 0.31 - q * 0.62), Math.sin(a) * q * 0.75, [0.5 * Math.sin(a), 0, 0.5 * Math.cos(a)], 12); } [['#E5484D', -0.12, 0.3, 0.12], ['#30A46C', 0.2, 0.27, 0.12], ['#4A8DF0', 0.02, 0.24, 0.24]].forEach(([w, x, y, z]) => r.tambah(new THREE.OctahedronGeometry(0.06), w, x, y, z)); bubut(r, [[0, 0], [0.1, 0], [0.03, 0.05], [0.03, 0.14], [0.11, 0.2], [0.12, 0.34], [0.1, 0.34], [0.09, 0.22], [0, 0.2]], '#FFD978', 0.36, 0.1, -0.05, [0, 0, -0.25]); }],
    jamur: [0.95, 0.7, (r) => { [[-0.2, 0, 0.95, 0.36, '#C94A5C'], [0.24, 0.08, 0.6, 0.25, '#E08A3C'], [0.02, 0.2, 0.34, 0.16, '#5FB8A6'], [0.36, -0.16, 0.36, 0.15, '#8757B8']].forEach(([x, z, t, j, w]) => { bubut(r, [[0, 0], [j * 0.34, 0], [j * 0.24, t * 0.4], [j * 0.28, t * 0.8], [0, t * 0.8]], '#F3E6CC', x, 0, z, undefined, undefined, 12); bubut(r, [[j * 0.25, 0], [j, -0.02], [j * 1.03, j * 0.14], [j * 0.75, j * 0.55], [0, j * 0.78]], w, x, t * 0.78, z, undefined, undefined, 18); [0, 1.3, 2.6, 3.9, 5.2].forEach((a) => r.b(j * 0.13, P, x + Math.sin(a) * j * 0.68, t * 0.78 + j * 0.52, z + Math.cos(a) * j * 0.68, [1, 0.5, 1])); }); }],
    tombak: [1.4, 0.42, (r) => { [0.35, 1.2].forEach((y) => r.k(1.36, 0.08, 0.1, TUA, 0, y, -0.05, 0.02)); [-0.64, 0.64].forEach((x) => r.k(0.09, 1.45, 0.24, TUA, x, 0, -0.05, 0.02)); [-0.42, -0.2, 0.02, 0.24, 0.45].forEach((x, i) => { r.t(0.018, 0.018, 1.6, KAYU, x, 0.05, 0.05, [-0.06, 0, 0], 8); if (i % 2) lempeng(r, [[0, 0], [0.16, 0.06], [0.19, 0.22], [0.03, 0.16]], 0.015, '#C9D1DB', x, 1.45, -0.05); else r.tambah(new THREE.ConeGeometry(0.05, 0.24, 4), '#C9D1DB', x, 1.76, -0.05); r.t(0.03, 0.03, 0.06, '#B5303A', x, 1.58, -0.04, undefined, 8); }); bubut(r, [[0, 0.07], [0.1, 0.06], [0.24, 0.02], [0.27, 0], [0.27, -0.02], [0, -0.02]], '#B5303A', 0, 0.78, 0.13, [Math.PI / 2, 0, 0]); r.b(0.06, EMAS, 0, 0.78, 0.2, [1, 1, 0.6]).c(0.255, 0.018, EMAS, 0, 0.78, 0.14, [0, 0, 0]); }],
    tempayan: [1, 0.6, (r) => { [[-0.22, 0, 1, '#B5653E'], [0.27, 0.04, 0.78, '#8C5A3C']].forEach(([x, z, q, w]) => { bubut(r, [[0, 0], [0.15, 0], [0.26, 0.2], [0.27, 0.42], [0.18, 0.62], [0.15, 0.68], [0.2, 0.74], [0.17, 0.75], [0.12, 0.68], [0, 0.66]].map((v) => v.map((n) => n * q)), w, x, 0, z); [0.36, 0.42].forEach((y) => r.c(0.271 * q, 0.01, P, x, y * q, z)); }); }],
    perahu: [2.5, 0.95, (r) => { const n = 9; for (let i = 0; i < n; i++) { const u = (i + 0.5) / n * 2 - 1, l = 0.4 * (1 - u * u * 0.85), y = 0.1 + u * u * 0.26; r.k(2.3 / n + 0.02, 0.06, l * 1.5, TUA, u * 1.15, y, 0, 0.02); [-1, 1].forEach((m) => r.k(2.3 / n + 0.03, 0.34, 0.05, i % 2 ? '#2F8F8A' : '#37A39D', u * 1.15, y + 0.04, m * l, 0.02, [m * 0.28, -m * u * 0.5, 0]).k(2.3 / n + 0.03, 0.05, 0.08, P, u * 1.15, y + 0.36, m * (l + 0.05), 0.02, [0, -m * u * 0.5, 0])); } [-0.45, 0.4].forEach((x) => r.k(0.22, 0.05, 0.72, KAYU, x, 0.38, 0, 0.015)); [-1, 1].forEach((m) => r.b(0.08, EMAS, m * 1.18, 0.6, 0, [0.7, 1.3, 0.7])); r.t(0.02, 0.02, 1.7, KAYU, 0.1, 0.5, 0.1, [0, 0.15, Math.PI / 2 - 0.06], 8); }],
    kelapa: [0.62, 0.62, (r) => { for (let i = 0; i < 9; i++) r.t(0.085 - i * 0.004, 0.1 - i * 0.004, 0.36, i % 2 ? '#9C7A50' : '#8A6A44', Math.sin(i * 0.16) * 0.22, i * 0.33, 0, [0, 0, -0.08], 10); for (let i = 0; i < 9; i++) { const a = i * 0.698; for (let q = 0; q < 4; q++) r.tambah(new THREE.BoxGeometry(0.46 / Math.cos(Math.atan((0.12 - 0.24 * q) / 0.42)), 0.025, 0.3 - q * 0.06), q % 2 ? '#3F9A55' : '#4FB065', 0.22 + Math.cos(a) * (0.24 + q * 0.42), 3.08 + 0.12 * q - q * q * 0.12, -Math.sin(a) * (0.24 + q * 0.42), [0, a, Math.atan((0.12 - 0.24 * q) / 0.42)]); } [0, 2.1, 4.2].forEach((a) => r.b(0.1, '#6E4A26', 0.22 + Math.cos(a) * 0.14, 2.9, Math.sin(a) * 0.14)); }],
    jemuran: [1.6, 0.5, (r) => { [-0.72, 0.72].forEach((x) => { [-0.18, 0.18].forEach((z) => kapsul(r, 0.03, 1.5, KAYU, x, 0.76, z * 0.6, [z > 0 ? -0.14 : 0.14, 0, 0])); }); [1.42, 0.95].forEach((y, b) => { r.t(0.022, 0.022, 1.5, TUA, -0.75, y, 0, [0, 0, -Math.PI / 2], 8); [-0.55, -0.27, 0, 0.27, 0.55].forEach((x, i) => { r.b(0.13, ['#8FB6C9', '#E0A06A', '#B9C7CF'][(i + b) % 3], x, y - 0.19, 0, [0.6, 1.15, 0.25]).tambah(new THREE.ConeGeometry(0.07, 0.11, 4), '#7E9FB0', x, y - 0.38, 0, [0, 0, 0], [1, 1, 0.3]).b(0.014, H, x + 0.03, y - 0.1, 0.03); }); }); }],
    gerobak: [1.3, 0.85, (r) => { lempeng(r, [[-0.42, 0], [0.42, 0], [0.58, 0.5], [-0.58, 0.5]], 0.6, '#6E7686', 0, 0.27, -0.3); r.k(1.24, 0.06, 0.76, BESI, 0, 0.76, 0, 0.02).k(0.9, 0.07, 0.5, TUA, 0, 0.18, 0, 0.02); [[-0.3, -0.34], [0.3, -0.34], [-0.3, 0.34], [0.3, 0.34]].forEach(([x, z]) => r.t(0.15, 0.15, 0.06, H, x, 0.12, z, [Math.PI / 2, 0, 0], 16).t(0.05, 0.05, 0.08, EMAS, x, 0.11, z, [Math.PI / 2, 0, 0], 8)); for (let i = 0; i < 9; i++) r.tambah(new THREE.IcosahedronGeometry(0.15, 0), i % 3 ? '#8A8094' : EMAS, -0.42 + (i % 5) * 0.21, 0.82 + (i % 2) * 0.05, -0.16 + (i % 3) * 0.16, [i, i * 2, 0]); }],
    tenda: [1.9, 1.3, (r) => { [-1, 1].forEach((m) => { r.k(1.7, 0.04, 1.35, m > 0 ? '#D98E4A' : '#C97B3C', 0, 0.6, m * 0.31, 0.01, [m * 1.13, 0, 0]); }); r.t(0.03, 0.03, 1.9, TUA, -0.95, 1.22, 0, [0, 0, -Math.PI / 2], 8); [-0.86, 0.86].forEach((x) => r.t(0.03, 0.03, 1.25, KAYU, x, 0, 0, undefined, 8)); r.k(1.4, 0.1, 0.5, '#3F63B8', 0, 0, 0, 0.04); }],
    warung: [1.5, 0.95, (r) => { r.k(1.4, 0.06, 0.5, KAYU, 0, 0.72, -0.16, 0.02); [[-0.6, -0.34], [0.6, -0.34], [-0.6, 0.02], [0.6, 0.02]].forEach(([x, z]) => r.k(0.06, 0.72, 0.06, TUA, x, 0, z, 0.015)); r.k(1.3, 0.05, 0.24, KAYU, 0, 0.4, 0.33, 0.02); [-0.55, 0.55].forEach((x) => r.k(0.06, 0.4, 0.2, TUA, x, 0, 0.33, 0.015)); [[-0.45, '#E5484D'], [-0.15, '#FFFFFF'], [0.4, '#4A6FDB']].forEach(([x, w]) => { bubut(r, [[0, 0], [0.05, 0], [0.07, 0.11], [0.06, 0.11], [0.045, 0.08], [0, 0.08]], w, x, 0.78, -0.08, undefined, undefined, 14); r.c(0.03, 0.01, w, x + 0.075, 0.84, -0.08, [0, 0, 0]); }); bubut(r, [[0, 0], [0.12, 0], [0.14, 0.1], [0.08, 0.2], [0.04, 0.22], [0, 0.26]], '#C9D1DB', 0.14, 0.78, -0.24); botol(r, '#C98B2A', 0.6, 0.78, -0.26, 1); }],
    lapak: [1.6, 0.75, (r) => { r.k(1.5, 0.08, 0.66, KAYU, 0, 0.6, 0, 0.02, [0.14, 0, 0]).k(1.4, 0.58, 0.5, '#2F8F8A', 0, 0, 0, 0.02); [0, 1, 2, 3, 4, 5].forEach((i) => r.k(0.25, 0.04, 0.8, i % 2 ? '#F6EBD3' : '#D6454B', -0.63 + i * 0.252, 1.85, 0, 0.01, [0.2, 0, 0])); [-0.7, 0.7].forEach((x) => r.k(0.06, 1.85, 0.06, TUA, x, 0, -0.28, 0.015)); [-0.52, -0.26, 0, 0.26, 0.52].forEach((x, i) => { r.b(0.15, ['#8FB6C9', '#E07A5F', '#B9C7CF'][i % 3], x, 0.72, 0.02, [0.55, 0.3, 1.25]).tambah(new THREE.ConeGeometry(0.07, 0.1, 4), '#7E9FB0', x, 0.74, -0.2, [-Math.PI / 2, 0, 0], [1, 1, 0.3]); }); }],
    pilar: [0.62, 0.62, (r) => { r.k(0.6, 0.16, 0.6, '#9AA69F', 0, 0, 0, 0.03).k(0.5, 0.1, 0.5, '#B3BDB5', 0, 0.16, 0, 0.03); bubut(r, [[0, 0], [0.2, 0], [0.18, 0.1], [0.17, 1.5], [0.2, 1.62], [0, 1.62]], '#A8B3AB', 0, 0.26, 0, undefined, undefined, 12); r.k(0.52, 0.14, 0.52, '#B3BDB5', 0, 1.88, 0, 0.03); [0.7, 1.4].forEach((y) => r.c(0.185, 0.02, EMAS, 0, y, 0)); r.b(0.16, '#5FD0B8', 0, 2.17, 0); }],
    jeruji: [1.5, 0.5, (r) => { [0.05, 1.05, 1.95].forEach((y) => r.k(1.46, 0.07, 0.07, BESI, 0, y, 0.18, 0.015)); for (let i = 0; i < 9; i++) r.t(0.022, 0.022, 1.95, '#6E7686', -0.68 + i * 0.17, 0.05, 0.18, undefined, 8); r.k(1.2, 0.08, 0.34, KAYU, 0, 0.36, -0.06, 0.02).k(0.16, 0.2, 0.06, EMAS, 0.25, 0.92, 0.22, 0.03).c(0.05, 0.014, BESI, 0.25, 1.13, 0.22, [0, 0, 0]); }],
};
const ISI = {
    kemudi: ['kemudi', 'rakbuku', 'peti', 'mejatulis'], dapur: ['rak', 'tong', 'karung', 'rak'], gudang: ['karung', 'peti', 'tong', 'karung', 'peti'], geladak: ['tong', 'peti', 'tiang', 'tong', 'tiang', 'peti'],
    kapten: ['ranjangbesar', 'mejatulis', 'rakbuku', 'peti'], palka: ['peti', 'tong', 'peti', 'karung'], haluan: ['tiang', 'tong', 'peti', 'tiang'], awak: ['ranjang', 'ranjang', 'peti', 'ranjang'], meriam: ['meriam', 'peluru', 'meriam', 'meriam', 'peluru'],
};
/** Suasana tiap peta: tekstur, langit, warna kayu/batu, isi ruangan (yang nggak ditulis pakai ISI) */
const TEMA = {
    pinisi: { bahan: 'papan', langit: '#0A1526', sinar: '#BFD4F2', matahari: '#B4C8FF', bola: '#FFF6D8', bintang: true, lis: TUA, panel: '#9A6A40', garis: '#C79A63', kusen: KAYU, tiang: TUA, atap: '#5C3F27', terang: 1, isi: {} },
    benteng: { bahan: 'batu', langit: '#16233A', sinar: '#CFDCF2', matahari: '#B4C8FF', bola: '#FFF6D8', bintang: true, lis: '#5E6470', panel: '#8A8D92', garis: '#C9C2B0', kusen: '#8B8F98', tiang: '#5E6470', atap: '#55504C', terang: 1.05,
        isi: { menara: ['rakbuku', 'peti', 'tiang'], senjata: ['tombak', 'tombak', 'peluru', 'tombak', 'peti'], penjara: ['jeruji', 'jeruji', 'jeruji', 'tong', 'karung'], komandan: ['mejatulis', 'rakbuku', 'ranjangbesar', 'tombak'], gerbang: ['meriam', 'tiang', 'tong', 'tiang'], halaman: ['tiang', 'meriam', 'peti', 'tiang', 'meriam', 'tiang'], dermaga: ['perahu', 'tiang', 'tong', 'peti'], dapur: ['rak', 'tempayan', 'karung', 'tong'], mesiu: ['tong', 'peluru', 'peti', 'tong', 'peluru'], sumur: ['tempayan', 'tong', 'tempayan', 'pilar'], barak: ['ranjang', 'ranjang', 'tombak', 'peti'] } },
    dermaga: { bahan: 'papan', langit: '#F0A97F', puncak: '#4F6FA8', sinar: '#FFE3CC', matahari: '#FFC48A', bola: '#FFE9A8', bintang: false, lis: '#8A5F38', panel: '#B98A54', garis: '#E8CF9C', kusen: '#C08A4E', tiang: '#8A5F38', atap: '#8A5F38', terang: 1.35,
        isi: { rumah: ['ranjang', 'mejatulis', 'tempayan', 'tiang', 'peti'], warung: ['warung', 'warung', 'rak', 'tiang'], gudang: ['karung', 'peti', 'karung', 'tiang', 'tong'], mercusuar: ['rakbuku', 'tiang', 'peti'], perahu: ['perahu', 'kelapa', 'tiang', 'tong'], pasar: ['lapak', 'lapak', 'tiang', 'lapak', 'kelapa', 'tiang'], ujung: ['perahu', 'tiang', 'kelapa', 'peti'], bengkel: ['perahu', 'tombak', 'tiang', 'peti'], jemur: ['jemuran', 'jemuran', 'jemuran', 'tiang'], balai: ['rakbuku', 'mejatulis', 'tiang', 'tempayan'], pos: ['ranjang', 'tiang', 'tombak'] } },
    gua: { bahan: 'gua', langit: '#130E22', sinar: '#C9BEF5', matahari: '#D9C8FF', bola: '#EDE4FF', bintang: true, lis: '#544A60', garis: '#7F7390', kusen: '#8E6A4A', tiang: '#5C4433', atap: '#463C54', terang: 1.05,
        isi: { kolam: ['kristal', 'jamur', 'tempayan'], kristal: ['kristal', 'kristal', 'kristal', 'kristal'], harta: ['emas', 'peti', 'emas', 'peti', 'emas'], jurang: ['kristal', 'tiang', 'peti'], tambang: ['gerobak', 'gerobak', 'tiang', 'peti'], altar: ['pilar', 'pilar', 'kristal', 'pilar', 'pilar', 'tiang'], muara: ['tiang', 'tong', 'kelapa', 'peti'], kemah: ['tenda', 'peti', 'karung', 'tiang'], jamur: ['jamur', 'jamur', 'jamur', 'jamur'], karam: ['tong', 'peti', 'meriam', 'karung'] } },
};
/** Benda di titik tugas & perbaikan: berdiri sendiri, jari-jari ±0,45 m */
const ALAT = {
    kompas: (r) => { bubut(r, [[0, 0], [0.32, 0], [0.32, 0.05], [0.22, 0.12], [0.12, 0.3], [0.14, 0.55], [0.2, 0.8], [0.34, 0.86], [0.36, 0.92], [0.36, 0.99], [0.31, 1], [0.3, 0.96], [0, 0.96]], TUA); r.c(0.33, 0.022, EMAS, 0, 0.99, 0).t(0.3, 0.3, 0.02, P, 0, 0.95, 0); for (let i = 0; i < 8; i++) r.k(0.012, 0.006, i % 2 ? 0.05 : 0.09, H, Math.sin(i * 0.785) * 0.24, 0.97, Math.cos(i * 0.785) * 0.24, 0.002, [0, i * 0.785, 0]); lempeng(r, [[0, 0.22], [0.045, 0], [-0.045, 0]], 0.012, '#E5484D', 0, 0.99, 0, [-Math.PI / 2, 0, 0.6]); lempeng(r, [[0, -0.22], [-0.045, 0], [0.045, 0]], 0.012, '#4A6FDB', 0, 0.99, 0, [-Math.PI / 2, 0, 0.6]); r.b(0.03, EMAS, 0, 1.01, 0); },
    peta: (r) => { r.k(0.98, 0.06, 0.74, KAYU, 0, 0.78, 0, 0.025).k(0.86, 0.08, 0.62, TUA, 0, 0.71, 0, 0.01); [[-0.4, -0.28], [0.4, -0.28], [-0.4, 0.28], [0.4, 0.28]].forEach(([x, z]) => kakiBubut(r, x, z, 0.74)); r.k(0.76, 0.01, 0.52, '#F3E3C3', 0, 0.84, 0, 0.004); [-0.39, 0.39].forEach((x) => r.t(0.026, 0.026, 0.54, '#E2CC9E', x, 0.595, 0, [Math.PI / 2, 0, 0], 12)); [[-0.18, 0.05, 0.12], [0.12, -0.1, 0.14], [0.24, 0.12, 0.07]].forEach(([x, z, j]) => r.b(j, '#5DAE6B', x, 0.85, z, [1, 0.07, 0.7])); [0, 1, 2, 3, 4].forEach((i) => r.k(0.03, 0.006, 0.012, '#E5484D', -0.1 + i * 0.05, 0.852, 0.06 - i * 0.03, 0.002, [0, 0.5, 0])); r.t(0.012, 0.012, 0.3, H, 0.3, 0.86, -0.16, [Math.PI / 2, 0, 0.6], 8); },
    masak: (r) => { for (let y = 0; y < 4; y++) for (let x = 0; x < 4; x++) { const q = -0.33 + x * 0.22 + (y % 2) * 0.05 - 0.025; r.k(0.2, 0.13, 0.68, ['#9A5242', '#B0624E', '#8C4A3A'][(x + y) % 3], q, y * 0.142, 0, 0.018); } r.k(0.94, 0.05, 0.76, '#5A5F6E', 0, 0.565, 0, 0.015).k(0.36, 0.26, 0.04, '#1B1210', 0, 0.06, 0.335, 0.02); [-0.09, 0, 0.09].forEach((x, i) => r.tambah(new THREE.ConeGeometry(0.05, 0.16 + (i === 1 ? 0.06 : 0), 8), i === 1 ? '#FFD35A' : '#FF8A2B', x, 0.17, 0.36)); [-0.08, 0.08].forEach((x) => kapsul(r, 0.03, 0.2, TUA, x, 0.08, 0.36, [0, 0, 1.2 * Math.sign(x)])); bubut(r, [[0, 0], [0.16, 0.01], [0.29, 0.1], [0.33, 0.22], [0.31, 0.32], [0.35, 0.36], [0.35, 0.38], [0.31, 0.38], [0.29, 0.31], [0, 0.31]], '#343845', 0, 0.61, 0, undefined, undefined, 26); r.t(0.29, 0.29, 0.02, '#E8912D', 0, 0.91, 0); [[0.1, 0.08, '#C2553A'], [-0.12, 0.05, '#8DBB4E'], [0.02, -0.14, '#F6D77A'], [-0.05, 0.17, '#C2553A']].forEach(([x, z, w]) => r.b(0.05, w, x, 0.93, z, [1, 0.6, 1])); [-0.37, 0.37].forEach((x) => r.c(0.06, 0.014, BESI, x, 0.86, 0, [0, 0, 0])); r.t(0.016, 0.02, 0.55, KAYU, 0.14, 0.86, -0.02, [0.3, 0, -0.32], 10); },
    rempah: (r) => { r.k(0.88, 0.06, 0.56, KAYU, 0, 0.66, 0, 0.02).k(0.8, 0.6, 0.48, TUA, 0, 0.05, 0, 0.02); [-0.2, 0.2].forEach((x) => [0.1, 0.38].forEach((y) => r.k(0.35, 0.24, 0.02, KAYU, x, y, 0.245, 0.01).b(0.024, EMAS, x, y + 0.12, 0.27))); bubut(r, [[0, 0], [0.13, 0], [0.12, 0.03], [0.03, 0.06], [0.024, 0.3], [0.04, 0.4], [0.02, 0.5], [0.035, 0.54], [0, 0.57]], EMAS, 0, 0.72, 0); r.k(0.68, 0.025, 0.03, EMAS, 0, 1.2, 0, 0.01, [0, 0, 0.08]); [-0.32, 0.32].forEach((x, i) => { const y = 0.94 + x * 0.08; [-0.07, 0.07].forEach((q) => r.t(0.004, 0.004, 0.24, EMAS, x + q / 2, y, 0, [0, 0, q > 0 ? 0.28 : -0.28], 6)); bubut(r, [[0, 0], [0.08, 0.015], [0.13, 0.05], [0.135, 0.055], [0, 0.045]], EMAS, x, y - 0.05, 0); r.tambah(new THREE.ConeGeometry(0.09, 0.09, 14), i ? '#D65A31' : '#D9A02B', x, y + 0.03, 0); }); botol(r, '#8757B8', 0.3, 0.72, -0.17, 0); botol(r, '#2F9A6A', -0.3, 0.72, -0.17, 1); },
    tali: (r) => { bubut(r, [[0, 0], [0.24, 0], [0.24, 0.08], [0.15, 0.14], [0.13, 0.95], [0.19, 1.02], [0.19, 1.1], [0.1, 1.17], [0, 1.18]], TUA); r.k(0.6, 0.09, 0.1, KAYU, 0, 0.72, 0, 0.03); [0, 1, 2, 3].forEach((i) => r.c(0.37 - i * 0.045, 0.045, i % 2 ? '#E2C48C' : '#CFA868', 0, 0.045 + i * 0.075, 0)); [0.66, 0.74, 0.82, 0.9].forEach((y, i) => r.c(0.165, 0.036, i % 2 ? '#E2C48C' : '#CFA868', 0, y, 0, [Math.PI / 2 + 0.12, 0, 0])); kapsul(r, 0.03, 0.42, '#CFA868', 0.17, 0.42, 0.14, [0.2, 0, 0.25]); },
    lentera: (r) => { r.k(0.76, 0.06, 0.5, KAYU, 0, 0.72, 0, 0.02).k(0.66, 0.04, 0.42, KAYU, 0, 0.24, 0, 0.012); [[-0.3, -0.18], [0.3, -0.18], [-0.3, 0.18], [0.3, 0.18]].forEach(([x, z]) => kakiBubut(r, x, z, 0.72)); lampion(r, -0.2, 0.78, 0); lampion(r, 0.2, 0.78, 0.04); botol(r, '#C98B2A', -0.12, 0.28, 0, 1); botol(r, '#C98B2A', 0.12, 0.28, 0, 0); },
    pompa: (r) => { r.k(0.7, 0.1, 0.62, TUA, 0, 0, 0, 0.025); bubut(r, [[0, 0], [0.24, 0], [0.24, 0.05], [0.17, 0.09], [0.16, 0.7], [0.2, 0.74], [0.2, 0.8], [0.1, 0.86], [0.05, 0.9], [0, 0.9]], '#B84A3E', 0, 0.1, 0); [0.2, 0.7].forEach((y) => { for (let i = 0; i < 6; i++) r.b(0.018, EMAS, Math.sin(i * 1.047) * 0.185, y, Math.cos(i * 1.047) * 0.185); }); r.t(0.022, 0.022, 0.32, '#C9D1DB', 0, 0.95, 0, undefined, 10); kapsul(r, 0.03, 0.62, BESI, 0, 1.22, 0.12, [1.2, 0, 0]); kapsul(r, 0.045, 0.14, TUA, 0, 1.36, 0.46, [1.2, 0, 0]); r.tambah(new THREE.TorusGeometry(0.14, 0.05, 10, 16, Math.PI / 2), BESI, 0.17, 0.46, 0, [0, 0, 0]).t(0.075, 0.06, 0.1, BESI, 0.31, 0.38, 0, undefined, 14); },
    jangkar: (r) => { bubut(r, [[0, 0], [0.4, 0], [0.4, 0.06], [0.28, 0.12], [0.2, 0.2], [0.18, 0.55], [0.24, 0.68], [0.32, 0.74], [0.32, 0.9], [0.27, 0.95], [0, 0.97]], KAYU); for (let i = 0; i < 6; i++) { const a = i * Math.PI / 3; kapsul(r, 0.032, 0.42, TUA, Math.sin(a) * 0.32, 0.82, Math.cos(a) * 0.32, [Math.PI / 2, a, 0]); r.k(0.035, 0.42, 0.05, TUA, Math.sin(a) * 0.2, 0.16, Math.cos(a) * 0.2, 0.012, [0, a, 0]); } for (let k = 0; k < 3; k++) for (let i = 0; i < 10; i++) { const a = i * 0.628 + k * 0.3; r.tambah(new THREE.TorusGeometry(0.05, 0.016, 6, 10), '#7C8596', Math.sin(a) * 0.25, 0.26 + k * 0.1, Math.cos(a) * 0.25, [i % 2 ? 1.3 : 0.2, a, 0]); } },
    jaring: (r) => { [-0.44, 0.44].forEach((x) => { bubut(r, [[0, 0], [0.13, 0], [0.13, 0.05], [0.05, 0.09], [0.045, 1.3], [0.07, 1.34], [0, 1.42]], TUA, x, 0, 0, undefined, undefined, 12); }); r.t(0.03, 0.03, 0.96, KAYU, 0, 0.75, 0, [0, 0, Math.PI / 2], 10); for (let i = 0; i < 8; i++) for (let j = 0; j < 5; j++) { const x = -0.35 + i * 0.1, y = 1.1 - j * 0.17, z = Math.sin((j + 1) / 6 * Math.PI) * 0.1; [-1, 1].forEach((m) => r.t(0.007, 0.007, 0.19, '#EADDB8', x, y - 0.095, z, [0, 0, m * 0.53], 5)); } [-0.35, -0.12, 0.12, 0.35].forEach((x) => r.b(0.055, '#E07A3F', x, 0.2, 0.05).c(0.055, 0.01, P, x, 0.2, 0.05)); lempeng(r, [[-0.12, 0], [-0.02, 0.05], [0.08, 0], [0.14, 0.05], [0.13, 0], [0.14, -0.05], [0.08, 0], [-0.02, -0.05]], 0.03, '#7FB4D9', 0.08, 0.62, 0.12, [0, 0, 0.5]); },
    lipat: (r) => { bubut(r, [[0, 0], [0.33, 0], [0.4, 0.42], [0.42, 0.44], [0.4, 0.47], [0.36, 0.44], [0.3, 0.05], [0, 0.05]], '#C99C5E', 0, 0, 0, undefined, [1.1, 1, 0.85]); [0.12, 0.24, 0.36].forEach((y, i) => r.tambah(new THREE.TorusGeometry(0.345 + i * 0.026, 0.02, 8, 28), '#A87A42', 0, y, 0, [Math.PI / 2, 0, 0], [1.1, 1, 0.85])); [['#D6454B', -0.14, 0.02, 0.3], ['#4A6FDB', 0.16, 0.08, -0.4], ['#F0B429', 0.02, -0.12, 0.9], ['#FFFFFF', 0.03, 0.05, 0.1]].forEach(([w, x, z, a], i) => { r.k(0.4, 0.07, 0.28, w, x, 0.36 + i * 0.065, z, 0.034, [0, a, 0]).k(0.38, 0.05, 0.27, w, x, 0.4 + i * 0.065, z, 0.024, [0.06, a, 0.05]); }); kapsul(r, 0.045, 0.2, '#D6454B', -0.38, 0.4, 0.12, [0.3, 0, -0.5]); },
    mesiu: (r) => { tong(r, '#8E3B34', 0, 0, 0.85); lempeng(r, [[0, 0.13], [0.11, -0.06], [-0.11, -0.06]], 0.015, '#F0B429', 0, 0.4, 0.268); r.b(0.022, H, 0, 0.4, 0.285).t(0.24, 0.2, 0.02, H, 0, 0.735, 0); kapsul(r, 0.012, 0.16, P, 0.05, 0.82, 0, [0, 0, -0.5]); r.b(0.025, '#FF8A2B', 0.1, 0.9, 0); [[0.4, 0.2], [0.42, -0.08], [0.3, 0.4]].forEach(([x, z]) => r.b(0.11, '#343845', x, 0.11, z)); },
    bendera: (r) => { r.k(0.6, 0.1, 0.5, TUA, 0, 0, 0, 0.02); bubut(r, [[0, 0], [0.06, 0], [0.035, 0.1], [0.03, 2], [0.06, 2.05], [0, 2.1]], KAYU, -0.25, 0.1, 0, undefined, undefined, 12); [['#E5484D', '#FFFFFF'], ['#3E63DD', '#F5B700'], ['#30A46C', '#FFFFFF']].forEach(([a, b], i) => { const y = 1.72 - i * 0.36; r.k(0.27, 0.28, 0.02, a, -0.08, y, 0, 0.005, [0, 0.12, 0]).k(0.27, 0.28, 0.02, b, 0.18, y - 0.01, 0.015, 0.005, [0, -0.22, 0]); }); r.t(0.008, 0.008, 1.9, P, -0.2, 0.15, 0.03, undefined, 6).k(0.42, 0.3, 0.32, '#C99C5E', 0.12, 0.1, 0.02, 0.03).k(0.16, 0.1, 0.14, '#F5B700', 0.05, 0.38, 0.02, 0.02).k(0.16, 0.1, 0.14, '#3E63DD', 0.2, 0.38, 0.04, 0.02); },
    gembok: (r) => { peti(r, KAYU, 0, 0, 0, 0.9, 0.5, 0.58); r.tambah(new THREE.CylinderGeometry(0.29, 0.29, 0.9, sudut(20), 1, false, 0, Math.PI), '#B98650', 0, 0.5, 0, [0, 0, Math.PI / 2]); [-0.36, 0, 0.36].forEach((x) => r.tambah(new THREE.TorusGeometry(0.295, 0.022, 6, 16, Math.PI), EMAS, x, 0.5, 0, [0, Math.PI / 2, 0])); r.k(0.24, 0.24, 0.08, EMAS, 0, 0.26, 0.34, 0.03).c(0.08, 0.02, '#C9D1DB', 0, 0.52, 0.34, [0, 0, 0]).b(0.03, H, 0, 0.4, 0.385).k(0.025, 0.08, 0.02, H, 0, 0.31, 0.375, 0.004); },
    ikan: (r) => { tong(r, '#4F8FA8', -0.14, 0, 0.72); r.t(0.2, 0.2, 0.02, '#8FD3EE', -0.14, 0.58, 0); [[-0.22, 0.05], [-0.05, -0.06]].forEach(([x, z], i) => r.b(0.09, i ? '#E07A3F' : '#9FC0CF', x, 0.66, z, [0.5, 1.3, 0.8]).tambah(new THREE.ConeGeometry(0.07, 0.12, 4), i ? '#C9632E' : '#7E9FB0', x, 0.83, z, [Math.PI, 0, 0], [1, 1, 0.4])); r.k(0.09, 0.5, 0.09, TUA, 0.3, 0, 0, 0.02); kapsul(r, 0.016, 1.7, KAYU, 0.2, 1.1, 0.12, [0.3, 0, 0.18]); r.t(0.06, 0.06, 0.07, BESI, 0.29, 0.6, 0.02, [0, 0, Math.PI / 2], 12).t(0.004, 0.004, 0.8, P, 0.05, 1.12, 0.36, undefined, 5).b(0.045, '#E5484D', 0.05, 1.1, 0.36); },
    bidik: (r) => { [-0.3, 0.3].forEach((x) => kapsul(r, 0.03, 1.5, TUA, x * 0.8, 0.76, -0.05, [0, 0, x * 0.35])); kapsul(r, 0.03, 1.4, TUA, 0, 0.7, -0.28, [-0.32, 0, 0]); [['#E5484D', 0.42, 0], ['#FFFFFF', 0.33, 0.012], ['#E5484D', 0.24, 0.024], ['#FFFFFF', 0.15, 0.036], ['#F5B700', 0.07, 0.048]].forEach(([w, j, m]) => r.tambah(new THREE.CylinderGeometry(j, j, 0.08, sudut(28)), w, 0, 1.12, 0.04 + m, [Math.PI / 2, 0, 0])); r.t(0.01, 0.01, 0.4, KAYU, 0.09, 1.2, 0.12, [Math.PI / 2, 0, 0], 6).tambah(new THREE.ConeGeometry(0.035, 0.09, 4), '#3E63DD', 0.09, 1.2, 0.5, [Math.PI / 2, 0, 0]); },
    saklar: (r) => { r.k(0.84, 0.1, 0.32, TUA, 0, 0, 0, 0.02).k(0.76, 1.3, 0.2, BESI, 0, 0.1, 0, 0.04).k(0.64, 1.14, 0.03, '#2B2F3B', 0, 0.18, 0.1, 0.02); [[-0.33, 0.16], [0.33, 0.16], [-0.33, 1.32], [0.33, 1.32]].forEach(([x, y]) => r.b(0.025, EMAS, x, y, 0.11)); ['#E5484D', '#F0B429', '#30A46C'].forEach((w, i) => { const x = -0.2 + i * 0.2; r.k(0.09, 0.26, 0.03, '#596072', x, 0.62, 0.12, 0.014); kapsul(r, 0.018, 0.14, '#C9D1DB', x, 0.8, 0.18, [0.7, 0, 0]); r.b(0.04, w, x, 0.87, 0.24).b(0.035, w, x, 1.08, 0.13); }); [-0.2, 0, 0.2].forEach((x) => kapsul(r, 0.02, 0.3, '#C2653A', x, 0.4, 0.12, [0, 0, x * 0.8])); },
    tambal: (r) => { r.k(1.02, 0.95, 0.09, TUA, 0, 0.06, -0.02, 0.02); [[0.2, 0.1], [0.45, -0.13], [0.7, 0.07]].forEach(([y, m], i) => { r.k(1.06, 0.15, 0.05, ['#C9995E', '#B98650', '#D6A86C'][i], 0, y, 0.05, 0.015, [0, 0, m]); [-0.44, 0.44].forEach((x) => r.b(0.022, BESI, x, y + 0.075 + x * m, 0.08)); }); r.k(0.4, 0.16, 0.22, '#B5303A', 0.1, 0, 0.26, 0.02).t(0.012, 0.012, 0.3, BESI, 0.1, 0.06, 0.26, [0, 0, Math.PI / 2], 8); kapsul(r, 0.018, 0.26, KAYU, -0.28, 0.03, 0.28, [0, 0.4, Math.PI / 2]); r.k(0.06, 0.06, 0.14, BESI, -0.42, 0, 0.22, 0.012, [0, 0.4, 0]); },
};

// ---------------------------------------------------------------- awak: jas pelaut, lengan bersiku, kaki berlutut, topi beda-beda
const KULIT = '#F2C29B', CELANA = '#3A4058', BOT = '#3A2618', PINGGUL = 0.55;
const TOPI = [
    (r, a, b) => { bubut(r, [[0.325, 0], [0.33, 0.04], [0.3, 0.14], [0.2, 0.25], [0, 0.3]], a); bubut(r, [[0.325, -0.02], [0.345, 0], [0.345, 0.05], [0.325, 0.07]], b); r.b(0.06, b, 0, 0.03, -0.35).tambah(new THREE.ConeGeometry(0.07, 0.24, 8), b, -0.07, -0.08, -0.38, [0.35, 0, -0.35], [1, 1, 0.35]).tambah(new THREE.ConeGeometry(0.07, 0.24, 8), b, 0.07, -0.09, -0.38, [0.35, 0, 0.35], [1, 1, 0.35]); [[0.15, 0.2, 0.17], [-0.18, 0.17, 0.12], [0, 0.29, 0.04], [0.2, 0.16, -0.12]].forEach(([x, y, z]) => r.b(0.028, P, x, y, z)); }, // bandana
    (r, a, b) => { bubut(r, [[0.32, 0], [0.3, 0.16], [0.24, 0.23], [0, 0.25]], '#4A2F1C'); bubut(r, [[0.3, 0.01], [0.38, 0], [0.43, 0.06], [0.435, 0.14], [0.415, 0.15], [0.4, 0.08], [0.37, 0.04], [0.31, 0.05]], '#5C3B24', 0, 0, 0, undefined, [1, 1, 0.92], 28); bubut(r, [[0.322, 0.04], [0.332, 0.05], [0.328, 0.1], [0.315, 0.11]], EMAS); lempeng(r, [[0, 0], [0.07, 0.12], [0.08, 0.28], [0.02, 0.4], [-0.03, 0.26], [-0.02, 0.1]], 0.012, b, -0.3, 0.08, -0.08, [0.4, 0.5, 0.45]); }, // topi lebar berbulu
    (r, a, b) => { bubut(r, [[0.325, 0], [0.32, 0.1], [0.27, 0.21], [0.15, 0.29], [0, 0.31]], b); bubut(r, [[0.32, -0.02], [0.355, 0], [0.36, 0.05], [0.345, 0.09], [0.32, 0.09]], P); for (let i = 0; i < 16; i++) { const q = i * Math.PI / 8; r.k(0.016, 0.08, 0.016, '#D9CDB4', Math.sin(q) * 0.352, 0, Math.cos(q) * 0.352, 0.006, [0, q, 0]); } r.b(0.085, P, 0, 0.35, 0); }, // kupluk
    (r, a, b) => { bubut(r, [[0.315, 0], [0.325, 0.08], [0.4, 0.14], [0.41, 0.17], [0.36, 0.22], [0, 0.25]], '#F6F1E4'); bubut(r, [[0.32, 0], [0.332, 0.01], [0.334, 0.075], [0.32, 0.085]], '#22314F'); r.tambah(new THREE.SphereGeometry(0.27, 18, 8, 0, Math.PI * 2, 0, Math.PI / 2), '#1C2233', 0, -0.015, 0.22, [0.2, 0, 0], [1, 0.14, 0.85]).b(0.05, EMAS, 0, 0.13, 0.36, [1, 1, 0.5]); }, // topi kapten
];
const kepala = (a, b, jenis, hewan) => (r) => {
    r.bagian.push(kepalaHewan(hewan, a).scale(1.15, 1.15, 1.15).toNonIndexed());
    const t = new Rakit(); TOPI[jenis % TOPI.length](t, a, b); const g = t.jadi(); g.scale(0.62, 0.62, 0.62); g.rotateX(-0.25); g.translate(0, 0.38, -0.06); r.bagian.push(g);
};
// Badan & anggota geraknya dari Blender (blender/orang.py); sendinya: pinggul, lutut, pundak, siku
const jas = (a, b, hewan) => (r) => masuk(r, 'jaspelaut', a, b).bagian.push(ekorHewan(hewan, a).translate(0, 0.02, 0).toNonIndexed());
const lenganAtas = (a) => (r) => masuk(r, 'lenganatas', a);
const lenganBawah = (a, b) => (r) => masuk(r, 'lenganbawah', a, b);
const paha = (r) => masuk(r, 'paha');
const betis = (r) => masuk(r, 'betis');
const bilah = (r) => { const t = []; for (let i = 0; i <= 14; i++) { const y = i / 14; t.push([Math.sin(y * 13) * 0.018 * (1 - y * 0.6) + 0.032 * (1 - y), y * 0.42]); } for (let i = 14; i >= 0; i--) { const y = i / 14; t.push([Math.sin(y * 13) * 0.018 * (1 - y * 0.6) - 0.032 * (1 - y), y * 0.42]); } lempeng(r, t, 0.01, '#DCE6EF', 0, 0.05, -0.005); r.k(0.13, 0.024, 0.035, EMAS, 0, 0.03, 0, 0.01); bubut(r, [[0, -0.13], [0.026, -0.12], [0.03, -0.1], [0.018, -0.06], [0.024, 0], [0.018, 0.035], [0, 0.035]], TUA, 0, 0, 0, undefined, undefined, 12); };
/** Cahaya "dipanggang" ke warna titik: buat tangan sendiri, biar bentuknya kebaca tapi nggak silau kena lentera */
const panggang = (g) => { const n = g.attributes.normal, c = g.attributes.color, L = new THREE.Vector3(0.45, 0.65, 0.6).normalize(); for (let i = 0; i < n.count; i++) { const q = 0.42 + 0.62 * Math.max(0, n.getX(i) * L.x + n.getY(i) * L.y + n.getZ(i) * L.z); c.setXYZ(i, c.getX(i) * q, c.getY(i) * q * 0.94, c.getZ(i) * q * 0.86); } return g; };

export function buatKapal3D(kanvas, cfg, S) {
    const induk = kanvas.parentElement, tenang = window.matchMedia('(prefers-reduced-motion: reduce)').matches, sentuh = RINGAN;
    const renderer = new THREE.WebGLRenderer({ canvas: kanvas, antialias: true, powerPreference: 'high-performance' });
    let rasio = Math.min(window.devicePixelRatio || 1, sentuh ? 1.5 : 1.75); renderer.setPixelRatio(rasio);
    renderer.toneMapping = THREE.NeutralToneMapping; renderer.toneMappingExposure = 1.08;
    renderer.shadowMap.enabled = ! sentuh; renderer.shadowMap.type = THREE.PCFShadowMap; renderer.shadowMap.autoUpdate = false;
    const T = TEMA[cfg.kunci] ?? TEMA.pinisi, CORAK = cfg.warna, TERBUKA = cfg.terbuka, pinisi = T === TEMA.pinisi, gua = T.bahan === 'gua';
    const scene = new THREE.Scene(); scene.background = new THREE.Color(T.langit); scene.fog = new THREE.Fog(T.langit, 3, 12);
    const kamera = new THREE.PerspectiveCamera(72, 1, 0.05, 120); kamera.rotation.order = 'YXZ'; scene.add(kamera);
    const umum = new THREE.HemisphereLight(T.sinar, '#8A6547', 1.5), obor = new THREE.PointLight('#FFD09A', 3, 9, 1.4), bulanSinar = new THREE.DirectionalLight(T.matahari, 1.1);
    scene.add(bulanSinar, bulanSinar.target);
    if (! sentuh) { const s = bulanSinar.shadow, q = s.camera; bulanSinar.castShadow = true; s.mapSize.set(2048, 2048); q.left = q.bottom = -11; q.right = q.top = 11; q.near = 1; q.far = 40; s.bias = -0.0008; s.normalBias = 0.03; s.radius = 3; }
    // Lentera terdekat beneran nyinarin sekitarnya (jumlah lampu tetap, biar shader nggak dibikin ulang)
    const lampu = Array.from({ length: sentuh ? 2 : 4 }, () => { const l = new THREE.PointLight('#FFB45E', 0, 7.5, 1.3); l.userData.i = -1; scene.add(l); return l; });
    const pm = new THREE.PMREMGenerator(renderer); scene.environment = pm.fromScene(new RoomEnvironment(), 0.04).texture; scene.environmentIntensity = 0.35; pm.dispose();
    obor.position.set(0.3, -0.15, -0.35); kamera.add(obor); scene.add(umum);
    const bahan = new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 0.62, metalness: 0.05 }), rakit = (f) => { const r = new Rakit(); f(r); return r.jadi(); };
    // Bagian berwarna emas & besi ikut mengilap kayak logam
    const logam = (m) => { m.onBeforeCompile = (s) => { s.fragmentShader = s.fragmentShader.replace('#include <metalness_fragment>', `#include <metalness_fragment>
        float emas = 1.0 - smoothstep(0.05, 0.2, distance(vColor.rgb, vec3(0.888, 0.468, 0.032))), besi = 1.0 - smoothstep(0.01, 0.05, distance(vColor.rgb, vec3(0.069, 0.082, 0.117)));
        metalnessFactor = mix(metalnessFactor, 0.65, max(emas, besi)); roughnessFactor = mix(roughnessFactor, 0.27, max(emas, besi * 0.8));`); }; m.customProgramCacheKey = () => 'logam'; return m; };
    logam(bahan);

    // ---------------------------------------------------------------- denah → kotak-kotak kecil, dinding di tiap batas dalam/luar
    const ruang = Object.entries(cfg.ruang).map(([k, r]) => ({ k, nama: r[0], x: r[1] * U, y: r[2] * U, w: r[3] * U, h: r[4] * U }));
    const lorong = cfg.lorong.map(([x, y, w, h]) => ({ x: x * U, y: y * U, w: w * U, h: h * U })), semua = [...ruang, ...lorong];
    const unik = (v) => [...new Set(v.map((q) => q.toFixed(4)))].map(Number).sort((a, b) => a - b);
    const xs = unik(semua.flatMap((r) => [r.x, r.x + r.w])), ys = unik(semua.flatMap((r) => [r.y, r.y + r.h]));
    const milik = (x, y) => { const q = (r) => x > r.x && x < r.x + r.w && y > r.y && y < r.y + r.h; return ruang.find(q)?.k ?? (lorong.some(q) ? 'lorong' : null); };
    const sel = (i, j) => (i < 0 || j < 0 || i >= xs.length - 1 || j >= ys.length - 1 ? null : milik((xs[i] + xs[i + 1]) / 2, (ys[j] + ys[j + 1]) / 2));
    const ember = Object.fromEntries(['dinding', 'panel', 'lantai', 'atap'].map((k) => [k, { pos: [], nor: [], uv: [], wrn: [] }])), wc = new THREE.Color(), profil = new Rakit();
    const muka = (a, b, c, d, n, warna, u, v, ke, u0 = 0, v0 = 0) => { const { pos, nor, uv, wrn } = ember[ke]; wc.set(warna); [[a, 0, 0], [b, u, 0], [c, u, v], [a, 0, 0], [c, u, v], [d, 0, v]].forEach(([p, s, t]) => { pos.push(...p); nor.push(...n); uv.push(u0 + s, v0 + t); wrn.push(wc.r, wc.g, wc.b); }); };
    const aoP = [], aoW = [], dindingLuar = [];
    const pudarkan = (a, b, c, d, kuat) => [[a, kuat], [b, kuat], [c, 0], [a, kuat], [c, 0], [d, 0]].forEach(([p, w]) => { aoP.push(...p); aoW.push(0.05, 0.02, 0, w); });
    const dinding = (x1, y1, x2, y2, nx, ny, k) => { // dinding dari kiri ke kanan dilihat dari dalam
        const p = Math.hypot(x2 - x1, y2 - y1), w = CORAK[k][0], lis = (t1, t2, warna, maju, ke) => muka([x1 + nx * maju, t1, y1 + ny * maju], [x2 + nx * maju, t1, y2 + ny * maju], [x2 + nx * maju, t2, y2 + ny * maju], [x1 + nx * maju, t2, y1 + ny * maju], [nx, 0, ny], warna, p, t2 - t1, ke, x1 + y1, t1);
        // Lis timbul: papan kaki, sabuk tengah, mahkota
        const batang = (t, h, d, warna) => profil.k(nx ? d : p, h, nx ? p : d, warna, (x1 + x2) / 2 + nx * d / 2, t, (y1 + y2) / 2 + ny * d / 2, 0.015);
        pudarkan([x1, 0.012, y1], [x2, 0.012, y2], [x2 + nx * 0.6, 0.012, y2 + ny * 0.6], [x1 + nx * 0.6, 0.012, y1 + ny * 0.6], 0.55);
        pudarkan([x1 + nx * 0.012, TEMBOK - 0.16, y1 + ny * 0.012], [x2 + nx * 0.012, TEMBOK - 0.16, y2 + ny * 0.012], [x2 + nx * 0.012, TEMBOK - 0.75, y2 + ny * 0.012], [x1 + nx * 0.012, TEMBOK - 0.75, y1 + ny * 0.012], 0.4);
        if (k !== 'lorong') dindingLuar.push([x1, y1, x2, y2, nx, ny, k]);
        if (gua) { lis(0, TEMBOK, w, 0, 'dinding'); return; }
        lis(0.8, TEMBOK, w, 0, 'dinding'); lis(0, 0.86, T.panel ?? T.lis, 0.02, 'panel');
        batang(0, 0.13, 0.055, T.lis); batang(0.83, 0.05, 0.05, T.lis); batang(0.88, 0.055, 0.085, T.garis); batang(TEMBOK - 0.2, 0.05, 0.05, T.garis); batang(TEMBOK - 0.15, 0.15, 0.09, T.lis);
    };
    const pintu = new Map(), catatPintu = (kunci, a, b) => { if (! pintu.has(kunci)) pintu.set(kunci, []); pintu.get(kunci).push([a, b]); };
    for (let i = 0; i < xs.length; i++) for (let j = 0; j < ys.length; j++) {
        const k = sel(i, j), kiri = sel(i - 1, j), atas = sel(i, j - 1), [x1, x2, y1, y2] = [xs[i], xs[i + 1], ys[j], ys[j + 1]];
        if (k) {
            muka([x1, 0, y2], [x2, 0, y2], [x2, 0, y1], [x1, 0, y1], [0, 1, 0], CORAK[k][1], x2 - x1, y2 - y1, 'lantai', x1, -y2);
            if (! TERBUKA.includes(k)) muka([x1, TEMBOK, y1], [x2, TEMBOK, y1], [x2, TEMBOK, y2], [x1, TEMBOK, y2], [0, -1, 0], T.atap, x2 - x1, y2 - y1, 'atap', x1, y1);
        }
        if (j < ys.length - 1) {
            if (k && ! kiri) dinding(x1, y2, x1, y1, 1, 0, k); else if (! k && kiri) dinding(x1, y1, x1, y2, -1, 0, kiri);
            else if (k && kiri && k !== kiri) { const r = k === 'lorong' ? kiri : k; catatPintu(`v|${x1}|${r}|${k === 'lorong' ? 1 : -1}`, y1, y2); }
        }
        if (i < xs.length - 1) {
            if (k && ! atas) dinding(x1, y1, x2, y1, 0, 1, k); else if (! k && atas) dinding(x2, y1, x1, y1, 0, -1, atas);
            else if (k && atas && k !== atas) { const r = k === 'lorong' ? atas : k; catatPintu(`h|${y1}|${r}|${k === 'lorong' ? 1 : -1}`, x1, x2); }
        }
    }
    Object.entries(ember).forEach(([k, { pos, nor, uv, wrn }]) => {
        if (! pos.length) return;
        const g = new THREE.BufferGeometry(), [buat, m] = BAHAN[cfg.kunci in BAHAN ? cfg.kunci : 'pinisi'][k], map = buat(), kasar = k === 'lantai' ? (T.bahan === 'papan' ? 0.55 : 0.7) : 0.85; map.repeat.set(1 / m, k === 'panel' && ! gua ? 1 / 0.86 : 1 / m);
        [['position', pos, 3], ['normal', nor, 3], ['uv', uv, 2], ['color', wrn, 3]].forEach(([n, d, u]) => g.setAttribute(n, new THREE.Float32BufferAttribute(d, u)));
        const q = new THREE.Mesh(g, sentuh ? new THREE.MeshLambertMaterial({ map, vertexColors: true }) : new THREE.MeshStandardMaterial({ map, bumpMap: map, bumpScale: gua ? 5 : 2.2, vertexColors: true, roughness: kasar })); q.receiveShadow = k !== 'atap'; scene.add(q);
    });

    const gAo = new THREE.BufferGeometry(); gAo.setAttribute('position', new THREE.Float32BufferAttribute(aoP, 3)); gAo.setAttribute('color', new THREE.Float32BufferAttribute(aoW, 4));
    const ao = new THREE.Mesh(gAo, new THREE.MeshBasicMaterial({ vertexColors: true, transparent: true, depthWrite: false, side: THREE.DoubleSide, fog: false })); ao.renderOrder = 1; scene.add(ao);

    // Kusen pintu + papan nama ruangan
    const huruf = (g, px) => { g.font = `800 ${px}px "Plus Jakarta Sans", sans-serif`; g.textAlign = 'center'; g.textBaseline = 'middle'; };
    const zona = []; // daerah pintu: jangan ditaruh barang
    const kusen = new Rakit();
    pintu.forEach((potong, kunci) => {
        const [arah, garis, r, luar] = kunci.split('|'), g = Number(garis), tegak = arah === 'v', gabung = [];
        potong.sort((a, b) => a[0] - b[0]).forEach(([a, b]) => { const q = gabung.at(-1); if (q && Math.abs(q[1] - a) < 0.01) q[1] = b; else gabung.push([a, b]); });
        gabung.forEach(([a, b]) => {
            const t = (a + b) / 2, p = b - a;
            [a, b].forEach((v) => (tegak ? kusen.k(0.22, TEMBOK, 0.16, T.tiang, g, 0, v, 0.03) : kusen.k(0.16, TEMBOK, 0.22, T.tiang, v, 0, g, 0.03)));
            tegak ? kusen.k(0.2, TEMBOK - PINTU, p, T.kusen, g, PINTU, t, 0.03) : kusen.k(p, TEMBOK - PINTU, 0.2, T.kusen, t, PINTU, g, 0.03);
            zona.push(tegak ? [g - 1.1, a - 0.2, g + 1.1, b + 0.2] : [a - 0.2, g - 1.1, b + 0.2, g + 1.1]);
            const nama = cfg.ruang[r][0], m = new THREE.Mesh(new THREE.PlaneGeometry(1.7, 0.36), new THREE.MeshBasicMaterial({ map: tekstur(512, 108, (c) => { c.fillStyle = '#F3E3C3'; c.beginPath(); c.roundRect(4, 4, 504, 100, 26); c.fill(); c.lineWidth = 8; c.strokeStyle = '#4A2C14'; c.stroke(); c.fillStyle = '#3A2110'; huruf(c, 54); c.fillText(nama, 256, 57, 470); }), transparent: true }));
            const s = Number(luar) * 0.12; m.position.set(tegak ? g + s : t, 2.42, tegak ? t : g + s); m.rotation.y = tegak ? (luar > 0 ? Math.PI / 2 : -Math.PI / 2) : (luar > 0 ? 0 : Math.PI); scene.add(m);
        });
    });
    const pasang = (r) => { const q = new THREE.Mesh(r.jadi(), bahan); q.receiveShadow = true; scene.add(q); return q; };
    pasang(kusen);

    // ---------------------------------------------------------------- perabot nempel dinding (otomatis nyari tempat kosong), alat tugas, lubang, meja gong
    const rintang = [], lentera = [], perRuang = [];
    const titik = [...Object.values(cfg.tugas).map((t) => [t[2] * U, t[3] * U, 1.5]), ...Object.values(cfg.perbaiki).map((t) => [t[2] * U, t[3] * U, 1.5]), ...cfg.lubang.map((l) => [l[0] * U, l[1] * U, 1])];
    const bebas = ([a, b, c, d], r) => a > r.x - 0.01 && b > r.y - 0.01 && c < r.x + r.w + 0.01 && d < r.y + r.h + 0.01
        && ! zona.some((q) => a < q[2] && c > q[0] && b < q[3] && d > q[1]) && ! rintang.some((q) => a < q[2] + 0.12 && c > q[0] - 0.12 && b < q[3] + 0.12 && d > q[1] - 0.12)
        && ! titik.some(([x, y, j]) => Math.hypot(jepit(x, a, c) - x, jepit(y, b, d) - y) < j * 0.75);
    const taruh = (induk3, geo, x, y, putar) => { const m = new THREE.Mesh(geo, bahan); m.position.set(x, 0, y); m.rotation.y = putar; m.castShadow = m.receiveShadow = true; m.matrixAutoUpdate = false; m.updateMatrix(); induk3.add(m); return m; };
    const simpanGeo = {}, geoPerabot = (n) => (simpanGeo[n] ??= rakit(PERABOT[n][2]));
    ruang.forEach((r) => {
        const g = new THREE.Group(); scene.add(g); perRuang.push({ g, r });
        (T.isi[r.k] ?? ISI[r.k] ?? ['peti', 'tong']).forEach((n, i) => {
            const [w, d] = PERABOT[n];
            // empat dinding, mulai dari dinding yang beda-beda biar nyebar
            for (let s = 0; s < 4; s++) {
                const sisi = (i + s) % 4, mendatar = sisi < 2, panjang = mendatar ? r.w : r.h, langkah = Math.floor((panjang - w) / 0.2);
                let dapat = null;
                for (let q = 0; q <= langkah && ! dapat; q++) {
                    const t = w / 2 + 0.05 + ((q * 7 + i * 5) % (langkah + 1)) * 0.2;
                    if (t > panjang - w / 2) continue;
                    const kotak = [[r.x + t - w / 2, r.y + 0.05, r.x + t + w / 2, r.y + d + 0.05], [r.x + t - w / 2, r.y + r.h - d - 0.05, r.x + t + w / 2, r.y + r.h - 0.05], [r.x + 0.05, r.y + t - w / 2, r.x + d + 0.05, r.y + t + w / 2], [r.x + r.w - d - 0.05, r.y + t - w / 2, r.x + r.w - 0.05, r.y + t + w / 2]][sisi];
                    if (bebas(kotak, r)) dapat = kotak;
                }
                if (dapat) {
                    const x = (dapat[0] + dapat[2]) / 2, y = (dapat[1] + dapat[3]) / 2, putar = [0, Math.PI, Math.PI / 2, -Math.PI / 2][sisi];
                    taruh(g, geoPerabot(n), x, y, n === 'meriam' ? putar + Math.PI : putar); rintang.push(dapat);
                    if (n === 'tiang') lentera.push([x + Math.cos(putar) * 0.3, 1.72, y - Math.sin(putar) * 0.3]);
                    break;
                }
            }
        });
        if (! TERBUKA.includes(r.k)) for (let q = 0, n = r.w > 5.5 && r.w > r.h * 1.5 ? 2 : 1; q < n; q++) lentera.push([r.x + r.w * (q + 1) / (n + 1), 2.2, r.y + r.h / 2]);
    });
    lorong.forEach((l) => { if (Math.max(l.w, l.h) > 3) { const x = l.x + l.w / 2, y = l.y + l.h / 2; if (milik(x, y) === 'lorong' && ! lentera.some((q) => Math.hypot(q[0] - x, q[2] - y) < 3)) lentera.push([x, 2.2, y]); } });
    const hias = new Rakit(), kacaJ = new Rakit();
    ruang.forEach((r) => {
        if (TERBUKA.includes(r.k)) return;
        if (gua) { // batu runcing di langit-langit
            for (let i = 0; i < Math.round(r.w * r.h / 2.2); i++) { const q = 0.18 + (i * 7 % 5) * 0.09; hias.tambah(new THREE.ConeGeometry(0.07 + q * 0.16, q, 6), i % 3 ? CORAK[r.k][0] : '#5B506B', r.x + ((i * 0.618) % 1) * r.w, TEMBOK - q / 2, r.y + ((i * 0.383 + 0.2) % 1) * r.h, [Math.PI, i, 0]); }
            return;
        }
        const datar = r.w > r.h, p = datar ? r.w : r.h, n = Math.max(2, Math.round(p / 1.5)); // balok melintang
        for (let i = 1; i < n; i++) datar ? hias.k(0.15, 0.15, r.h, TUA, r.x + p * i / n, TEMBOK - 0.17, r.y + r.h / 2, 0.02) : hias.k(r.w, 0.15, 0.15, TUA, r.x + r.w / 2, TEMBOK - 0.17, r.y + p * i / n, 0.02);
    });
    if (cfg.terbuka.includes('lorong')) lorong.forEach((l) => lentera.forEach(([x, , y]) => { if (Math.abs(x - l.x - l.w / 2) < 0.01 && Math.abs(y - l.y - l.h / 2) < 0.01) l.w > l.h ? hias.k(0.02, 0.02, l.h, T.lis, x, 2.62, y, 0.005) : hias.k(l.w, 0.02, 0.02, T.lis, x, 2.62, y, 0.005); })); // tali buat lentera gang terbuka
    dindingLuar.forEach(([x1, y1, x2, y2, nx, ny]) => { // jendela bundar di dinding yang nggak ketutup lemari
        const p = Math.hypot(x2 - x1, y2 - y1), n = Math.floor(p / 1.7);
        for (let i = 0; i < n; i++) {
            const q = (i + 0.5) / n, x = x1 + (x2 - x1) * q, y = y1 + (y2 - y1) * q, a = Math.atan2(nx, ny);
            if (rintang.some((k) => x > k[0] - 0.35 && x < k[2] + 0.35 && y > k[1] - 0.35 && y < k[3] + 0.35) || zona.some((k) => x > k[0] - 0.1 && x < k[2] + 0.1 && y > k[1] - 0.1 && y < k[3] + 0.1)) continue;
            if (gua) { // batu di kaki dinding & kristal menyala
                hias.tambah(new THREE.IcosahedronGeometry(0.2 + (i % 3) * 0.05, 0), '#6A5F78', x + nx * 0.06, 0.06, y + ny * 0.06, [i, i * 2, 1]);
                if (i % 2 === 0) ['#B58CFF', '#7FE3F2', '#F29BD8'].forEach((w, q) => kacaJ.tambah(new THREE.ConeGeometry(0.05, 0.3 + q * 0.07, 5), w, x + nx * 0.12 + Math.cos(a) * (q - 1) * 0.1, 1.5 + q * 0.06, y + ny * 0.12 - Math.sin(a) * (q - 1) * 0.1, [ny * 0.7, 0, -nx * 0.7]));
                continue;
            }
            if (T.bahan === 'batu') { // panji & perisai bergantian
                const s = Math.cos(a), k = -Math.sin(a), w = ['#B5303A', '#2F6F9E', '#C98B2A'][i % 3];
                if (i % 2 === 0) { hias.k(0.5, 0.05, 0.05, TUA, x + nx * 0.07, 2.2, y + ny * 0.07, 0.01, [0, a, 0]).k(0.42, 0.95, 0.025, w, x + nx * 0.07, 1.25, y + ny * 0.07, 0.008, [0, a, 0]).k(0.42, 0.06, 0.03, EMAS, x + nx * 0.07, 1.32, y + ny * 0.07, 0.008, [0, a, 0]).tambah(new THREE.OctahedronGeometry(0.1), EMAS, x + nx * 0.09, 1.75, y + ny * 0.09, [0, a, 0], [1, 1.3, 0.2]); } else { hias.tambah(new THREE.CylinderGeometry(0.26, 0.26, 0.05, sudut(24)), w, x + nx * 0.06, 1.65, y + ny * 0.06, [Math.PI / 2, 0, -a]).c(0.25, 0.025, EMAS, x + nx * 0.09, 1.65, y + ny * 0.09, [0, a, 0]).b(0.07, EMAS, x + nx * 0.09, 1.65, y + ny * 0.09); [-1, 1].forEach((m) => hias.k(0.03, 0.95, 0.02, '#C9D1DB', x + nx * 0.05 + s * 0, 1.18, y + ny * 0.05 + k * 0, 0.005, [0, a, m * 0.8])); }
                continue;
            }
            if (cfg.kunci === 'dermaga') { // bendera kecil warna-warni di atas pagar
                for (let q = 0; q < 6; q++) { const m = (q - 2.5) * 0.28, w = ['#E5484D', '#F5B700', '#30A46C', '#3E8DE0', '#F6EBD3', '#E07A3F'][q]; hias.tambah(new THREE.ConeGeometry(0.1, 0.22, 3), w, x + nx * 0.1 + Math.cos(a) * m, 2.3 - Math.cos(m) * 0.1, y + ny * 0.1 - Math.sin(a) * m, [Math.PI, a, 0], [1, 1, 0.15]); }
                hias.k(1.7, 0.015, 0.015, P, x + nx * 0.1, 2.31, y + ny * 0.1, 0.004, [0, a, 0]);
                continue;
            }
            hias.c(0.27, 0.045, EMAS, x + nx * 0.04, 1.62, y + ny * 0.04, [0, a, 0]).c(0.225, 0.018, TUA, x + nx * 0.05, 1.62, y + ny * 0.05, [0, a, 0]);
            for (let b = 0; b < 8; b++) { const c = b * Math.PI / 4, m = Math.cos(c) * 0.27; hias.b(0.02, '#FFE09A', x + nx * 0.085 + Math.cos(a) * m, 1.62 + Math.sin(c) * 0.27, y + ny * 0.085 - Math.sin(a) * m); }
            kacaJ.tambah(new THREE.CircleGeometry(0.25, 28), '#173A63', x + nx * 0.03, 1.62, y + ny * 0.03, [0, a, 0]).tambah(new THREE.CircleGeometry(0.06, 16), '#FFF3CF', x + nx * 0.034 + Math.cos(a) * 0.09, 1.71, y + ny * 0.034 - Math.sin(a) * 0.09, [0, a, 0]).k(0.3, 0.012, 0.004, '#3E78B5', x + nx * 0.034, 1.53, y + ny * 0.034, 0.001, [0, a, 0]).k(0.2, 0.01, 0.004, '#3E78B5', x + nx * 0.034, 1.48, y + ny * 0.034, 0.001, [0, a, 0]);
        }
    });
    // Tiang dinding di sela jendela; di gua jadi tonjolan batu
    dindingLuar.forEach(([x1, y1, x2, y2, nx, ny, k], d) => {
        const p = Math.hypot(x2 - x1, y2 - y1), n = Math.max(1, Math.floor(p / 1.7));
        for (let i = 0; i <= n * (gua ? 2 : 1); i++) {
            const q = i / (n * (gua ? 2 : 1)), x = x1 + (x2 - x1) * q, y = y1 + (y2 - y1) * q;
            if (gua) { // bongkah bersudut di kaki & atas dinding, bagian tengahnya tetap dinding batu
                if (zona.some((r) => x > r[0] - 0.2 && x < r[2] + 0.2 && y > r[1] - 0.2 && y < r[3] + 0.2)) continue;
                const h = (i * 7 + d * 3) % 5, warna = wc.set(CORAK[k][0]).lerp(new THREE.Color('#5B506B'), 0.3 + h * 0.09).clone();
                [[0.12, 0.34], [TEMBOK - 0.12, 0.4]].forEach(([t, j], b) => { if ((i + b) % 3) hias.tambah(new THREE.DodecahedronGeometry(j + h * 0.05, 0), warna, x, t, y, [0, 0, 0], [nx ? 0.5 : 1.25, 0.8, ny ? 0.5 : 1.25]); });
                if (h === 2) hias.tambah(new THREE.DodecahedronGeometry(0.42, 0), warna, x, 1.35, y, [0, 0, 0], [nx ? 0.3 : 0.9, 2.6, ny ? 0.3 : 0.9]);
                continue;
            }
            const [w, m] = T.bahan === 'batu' ? [0.26, 0.13] : [0.13, 0.08];
            if ([...rintang, ...zona].some((r) => x > r[0] - w / 2 && x < r[2] + w / 2 && y > r[1] - 0.12 && y < r[3] + 0.12)) continue;
            const a = x + nx * m / 2, b = y + ny * m / 2, kotak = (l, t, h, tb, warna) => profil.k(nx ? tb : l, h, nx ? l : tb, warna, a, t, b, 0.018);
            if (cfg.kunci === 'dermaga') { profil.t(0.055, 0.06, TEMBOK - 0.12, '#C9A45C', x + nx * 0.05, 0, y + ny * 0.05, undefined, 10); [0.5, 1.15, 1.8].forEach((t) => profil.c(0.06, 0.012, '#8A6A34', x + nx * 0.05, t, y + ny * 0.05)); continue; }
            kotak(w, 0, TEMBOK - 0.12, m, T.tiang); kotak(w + 0.07, 0, 0.17, m + 0.05, T.lis); kotak(w + 0.07, TEMBOK - 0.36, 0.09, m + 0.06, T.garis);
        }
    });
    // Karpet di ruangan yang rapi
    ({ pinisi: ['kapten', 'kemudi', 'awak'], benteng: ['komandan', 'menara'], dermaga: ['rumah', 'balai', 'mercusuar'], gua: ['altar'] }[cfg.kunci] ?? []).forEach((k, i) => {
        const r = ruang.find((q) => q.k === k); if (! r) return;
        const w = Math.min(r.w - 1.7, 3.4), d = Math.min(r.h - 1.7, 2.3), x = r.x + r.w / 2, y = r.y + r.h / 2, a = ['#8E2A3A', '#2F4F7A', '#3F6B4F'][i % 3]; if (w < 1 || d < 0.8) return;
        profil.k(w, 0.006, d, a, x, 0, y, 0.002).k(w - 0.18, 0.008, d - 0.18, '#D9A441', x, 0, y, 0.002).k(w - 0.26, 0.01, d - 0.26, a, x, 0, y, 0.002);
        [[0.62, '#E8D3A0'], [0.5, a], [0.3, '#D9A441']].forEach(([s, c], q) => profil.tambah(new THREE.CylinderGeometry(d * s * 0.5, d * s * 0.5, 0.004, 4), c, x, 0.012 + q * 0.0015, y, [0, 0, 0], [1.25, 1, 1]));
        for (let q = 0; q < d / 0.09; q++) [-1, 1].forEach((m) => profil.k(0.07, 0.006, 0.02, '#E8D3A0', x + m * (w / 2 + 0.03), 0, y - d / 2 + 0.05 + q * 0.09, 0.002));
    });
    pasang(profil); pasang(hias); scene.add(new THREE.Mesh(kacaJ.jadi(), new THREE.MeshBasicMaterial({ vertexColors: true })));
    const ruangDi = (x, y) => ruang.find((r) => x > r.x && x < r.x + r.w && y > r.y && y < r.y + r.h);
    const alat = {};
    [...Object.entries(cfg.tugas), ...Object.entries(cfg.perbaiki)].forEach(([k, t]) => {
        const x = t[2] * U, y = t[3] * U, r = ruangDi(x, y), jenis = ALAT[k] ? k : 'tambal';
        // menghadap ke tengah ruangan
        const dx = r ? r.x + r.w / 2 - x : 0, dy = r ? r.y + r.h / 2 - y : 1, putar = Math.abs(dx) / (r?.w ?? 1) > Math.abs(dy) / (r?.h ?? 1) ? (dx > 0 ? Math.PI / 2 : -Math.PI / 2) : (dy > 0 ? 0 : Math.PI);
        const m = taruh(perRuang.find((q) => q.r === r)?.g ?? scene, rakit(ALAT[jenis]), x, y, putar); alat[k] = { m, x, y };
        rintang.push([x - 0.4, y - 0.35, x + 0.4, y + 0.35]);
    });
    const lubangGeo = rakit((r) => { r.k(0.95, 0.05, 0.95, TUA, 0, 0, 0, 0.02).k(0.78, 0.02, 0.78, '#0B0705', 0, 0.045, 0, 0.005); for (let i = 0; i < 5; i++) r.k(0.05, 0.03, 0.8, BESI, -0.3 + i * 0.15, 0.06, 0, 0.01); });
    cfg.lubang.forEach(([x, y]) => taruh(scene, lubangGeo, x * U, y * U, 0));
    const MX = cfg.meja[0] * U, MY = cfg.meja[1] * U;
    taruh(scene, rakit((r) => { bubut(r, [[0, 0], [0.42, 0], [0.42, 0.06], [0.3, 0.12], [0.16, 0.2], [0.12, 0.34], [0.2, 0.46], [0.13, 0.6], [0.24, 0.72], [0, 0.72]], TUA); bubut(r, [[0, 0], [0.68, 0], [0.76, 0.02], [0.78, 0.06], [0.74, 0.1], [0, 0.1]], KAYU, 0, 0.72, 0, undefined, undefined, 36); r.c(0.62, 0.012, EMAS, 0, 0.822, 0).c(0.3, 0.009, EMAS, 0, 0.822, 0); for (let i = 0; i < 12; i++) { const a = i * Math.PI / 6; r.k(0.012, 0.004, 0.3, TUA, Math.sin(a) * 0.46, 0.819, Math.cos(a) * 0.46, 0.002, [0, a, 0]).b(0.022, EMAS, Math.sin(a) * 0.77, 0.775, Math.cos(a) * 0.77); } }), MX, MY, 0);
    const gong = taruh(scene, rakit((r) => { [-0.44, 0.44].forEach((x) => { bubut(r, [[0, 0], [0.09, 0], [0.09, 0.04], [0.045, 0.08], [0.035, 0.3], [0.05, 0.36], [0.035, 0.42], [0.035, 0.78], [0.055, 0.84], [0, 0.86]], '#A32834', x, 0.82, 0, undefined, undefined, 14); r.b(0.055, EMAS, x * 1.24, 1.79, 0); });
        lempeng(r, [[-0.58, 0.05], [-0.5, 0], [0.5, 0], [0.58, 0.05], [0.56, 0.11], [0.2, 0.09], [0, 0.17], [-0.2, 0.09], [-0.56, 0.11]], 0.06, '#A32834', 0, 1.66, -0.03); r.b(0.035, EMAS, 0, 1.75, 0.045, [1, 1, 0.5]); [-0.17, 0.17].forEach((x) => r.t(0.007, 0.007, 0.14, P, x, 1.53, 0, undefined, 6));
        bubut(r, [[0, 0.055], [0.05, 0.05], [0.08, 0.02], [0.13, 0.008], [0.2, 0.02], [0.25, 0.012], [0.29, -0.01], [0.31, -0.05], [0.29, -0.055], [0, -0.03]], EMAS, 0, 1.3, 0, [Math.PI / 2, 0, 0], undefined, 40); r.c(0.2, 0.006, '#A8701A', 0, 1.3, 0.021, [0, 0, 0]); kapsul(r, 0.013, 0.3, KAYU, 0.6, 0.86, 0.12, [0, 0.5, Math.PI / 2]); r.b(0.045, '#E8D3A0', 0.46, 0.87, 0.2); }), MX, MY, 0); gong.matrixAutoUpdate = true; // selalu menghadap kita, biar kebaca dari sisi mana pun
    rintang.push([MX - 0.6, MY - 0.6, MX + 0.6, MY + 0.6]);
    // Penanda besar di tempat kumpul: tiang layar / tiang panji / kelapa / kristal raksasa
    const gel = ruang.find((r) => r.x < MX && r.x + r.w > MX && r.y < MY && r.y + r.h > MY), TX = gel.x + gel.w * 0.78, TY = gel.y + gel.h * 0.68;
    if (pinisi) taruh(scene, rakit((r) => { r.t(0.16, 0.24, 11, TUA).c(0.26, 0.05, '#D9B77C', 0, 0.9, 0).c(0.26, 0.05, '#D9B77C', 0, 1.02, 0).t(0.06, 0.08, 6.4, KAYU, 0, 5.6, 0, [0, 0, 0]); r.k(6.2, 0.14, 0.14, TUA, 0, 4.6, 0, 0.05).k(5.2, 0.12, 0.12, TUA, 0, 8.6, 0, 0.05); for (let i = 0; i < 6; i++) r.k(5.7 - i * 0.14, 0.64, 0.05, i % 2 ? '#E9DCC0' : '#F6EBD3', 0, 4.75 + i * 0.63, 0.12 + Math.sin((i + 0.5) / 6 * Math.PI) * 0.4, 0.02); }), TX, TY, Math.PI / 2 - 0.3);
    else if (gua) taruh(scene, rakit((r) => { [[0, 0, 2.5, 0.24, 0.05, '#B58CFF'], [-0.16, 0.1, 1.5, 0.14, 0.32, '#7FE3F2'], [0.15, 0.08, 1.7, 0.15, -0.28, '#F29BD8'], [0.02, -0.16, 1.2, 0.12, 0.1, '#D9C2FF']].forEach(([x, z, h, q, m, w]) => r.tambah(new THREE.CylinderGeometry(q, q * 0.75, h * 0.8, 6), w, x - Math.sin(m) * h * 0.4, h * 0.4, z, [0, 0, m]).tambah(new THREE.ConeGeometry(q, h * 0.2, 6), w, x - Math.sin(m) * h * 0.9, Math.cos(m) * h * 0.9, z, [0, 0, m])); }), TX, TY, 0);
    else taruh(scene, cfg.kunci === 'dermaga' ? rakit(PERABOT.kelapa[2]) : rakit((r) => { bubut(r, [[0, 0], [0.3, 0], [0.3, 0.2], [0.16, 0.3], [0.09, 0.5], [0.06, 6], [0, 6.1]], TUA); r.b(0.14, EMAS, 0, 6.15, 0); }), TX, TY, 0.6);
    rintang.push([TX - 0.24, TY - 0.24, TX + 0.24, TY + 0.24]);

    // Bayangan lembut di bawah semua barang
    const teduh = new THREE.InstancedMesh(new THREE.PlaneGeometry(1, 1), new THREE.MeshBasicMaterial({ map: tekstur(128, 128, (g) => { g.filter = 'blur(11px)'; g.fillStyle = 'rgba(12,5,0,.85)'; g.fillRect(24, 24, 80, 80); }), transparent: true, depthWrite: false, opacity: sentuh ? 1 : 0.55 }), rintang.length), bt = new THREE.Object3D(); bt.rotation.x = -Math.PI / 2;
    rintang.forEach(([a, b, c, d], i) => { bt.position.set((a + c) / 2, 0.02, (b + d) / 2); bt.scale.set((c - a) * 1.6, (d - b) * 1.6, 1); bt.updateMatrix(); teduh.setMatrixAt(i, bt.matrix); }); teduh.frustumCulled = false; scene.add(teduh);
    // Bendera & tali layar di geladak
    const kain = new THREE.PlaneGeometry(1.7, 0.95, 14, 4), kainAwal = kain.attributes.position.array.slice(), bendera = new THREE.Mesh(kain, new THREE.MeshStandardMaterial({ map: tekstur(256, 144, (g) => { g.fillStyle = '#B5303A'; g.fillRect(0, 0, 256, 144); g.fillStyle = '#F6EBD3'; g.fillRect(0, 62, 256, 20); huruf(g, 84); g.beginPath(); g.arc(128, 72, 50, 0, 7); g.fill(); g.fillText('👻', 128, 78); }), side: THREE.DoubleSide, roughness: 0.9 }));
    bendera.position.set(TX + 0.9, 5.35, TY - 1.2); bendera.visible = pinisi || T.bahan === 'batu'; scene.add(bendera);
    if (pinisi) { const talian = new Rakit(), pucuk = new THREE.Vector3(TX, 9.4, TY); // dari pucuk tiang ke empat pojok geladak
    [[gel.x, gel.y], [gel.x + gel.w, gel.y], [gel.x, gel.y + gel.h], [gel.x + gel.w, gel.y + gel.h]].forEach(([x, y]) => { const u = new THREE.Vector3(x, TEMBOK, y), g = new THREE.TubeGeometry(new THREE.LineCurve3(pucuk, u), 1, 0.02, 6); talian.tambah(g, '#CFA868', 0, 0, 0); });
    scene.add(new THREE.Mesh(talian.jadi(), bahan)); }
    if (cfg.kunci === 'dermaga') { // kebun kelapa di luar pagar
        const kebun = [], geo = geoPerabot('kelapa'), b = new THREE.Object3D();
        for (let x = 1; x < cfg.lebar * U; x += 3.2) for (let y = 1; y < cfg.tinggi * U; y += 3.2) if ([[0, 0], [0.9, 0], [-0.9, 0], [0, 0.9], [0, -0.9]].every(([a, c]) => ! milik(x + a, y + c))) kebun.push([x, y]);
        const m = new THREE.InstancedMesh(geo, bahan, kebun.length); kebun.forEach(([x, y], i) => { b.position.set(x, 0, y); b.rotation.y = i * 2.4; b.scale.setScalar(1.15 + (i % 4) * 0.12); b.updateMatrix(); m.setMatrixAt(i, b.matrix); }); m.frustumCulled = false; scene.add(m);
    }
    // Uap masakan & percikan waktu tugas beres
    const asap = tekstur(64, 64, (g) => { const q = g.createRadialGradient(32, 32, 2, 32, 32, 32); q.addColorStop(0, 'rgba(255,250,240,.7)'); q.addColorStop(1, 'rgba(255,250,240,0)'); g.fillStyle = q; g.fillRect(0, 0, 64, 64); });
    const uap = Array.from({ length: 6 }, (_, i) => { const q = new THREE.Sprite(new THREE.SpriteMaterial({ map: asap, transparent: true, depthWrite: false })); q.userData.f = i / 6; scene.add(q); return q; }), percik = [];
    const tBintang = tekstur(64, 64, (g) => { g.fillStyle = '#FFE27A'; g.translate(32, 32); g.beginPath(); for (let i = 0; i < 10; i++) { const a = i * Math.PI / 5, j = i % 2 ? 12 : 29; g.lineTo(Math.sin(a) * j, -Math.cos(a) * j); } g.fill(); });
    const rayakan = (x, y) => { for (let i = 0; i < 14; i++) { const q = new THREE.Sprite(new THREE.SpriteMaterial({ map: tBintang, transparent: true, depthWrite: false })); q.position.set(x, 1.3, y); q.userData = { u: 0, v: [Math.sin(i * 0.449) * 1.3, 2 + (i * 7 % 5) * 0.35, Math.cos(i * 0.449) * 1.3] }; scene.add(q); percik.push(q); } };

    // ---------------------------------------------------------------- lentera gantung: kaca menyala + lingkaran cahaya di lantai
    const pudar = tekstur(128, 128, (g) => { const q = g.createRadialGradient(64, 64, 4, 64, 64, 64); q.addColorStop(0, 'rgba(255,196,110,.85)'); q.addColorStop(0.5, 'rgba(255,170,80,.28)'); q.addColorStop(1, 'rgba(255,150,60,0)'); g.fillStyle = q; g.fillRect(0, 0, 128, 128); });
    const NL = lentera.length, kaca = new THREE.InstancedMesh(new THREE.LatheGeometry(V2([[0, -0.13], [0.06, -0.13], [0.1, -0.05], [0.1, 0.03], [0.06, 0.11], [0, 0.11]]), 14), new THREE.MeshBasicMaterial({ color: '#FFD98A' }), NL), genang = new THREE.InstancedMesh(new THREE.PlaneGeometry(4.6, 4.6), new THREE.MeshBasicMaterial({ map: pudar, transparent: true, depthWrite: false, blending: THREE.AdditiveBlending, opacity: 0.5 }), NL);
    const rangka = new THREE.InstancedMesh(rakit((r) => { bubut(r, [[0, 0], [0.09, 0], [0.14, 0.03], [0.14, 0.05], [0, 0.05]], BESI, 0, -0.19, 0); bubut(r, [[0.15, 0], [0.13, 0.03], [0.07, 0.08], [0.05, 0.13], [0, 0.14]], BESI, 0, 0.11, 0); r.c(0.035, 0.009, BESI, 0, 0.28, 0, [0, 0, 0]).t(0.008, 0.008, 0.22, BESI, 0, 0.3, 0).c(0.115, 0.007, BESI, 0, -0.02, 0); [0, 1, 2, 3, 4, 5].forEach((i) => r.k(0.012, 0.27, 0.012, BESI, Math.sin(i * Math.PI / 3) * 0.12, -0.15, Math.cos(i * Math.PI / 3) * 0.12, 0.004)); }), bahan, NL);
    const bantu = new THREE.Object3D();
    lentera.forEach(([x, t, y], i) => { bantu.rotation.set(0, 0, 0); bantu.position.set(x, t, y); bantu.updateMatrix(); kaca.setMatrixAt(i, bantu.matrix); rangka.setMatrixAt(i, bantu.matrix); bantu.position.y = 0.03; bantu.rotation.x = -Math.PI / 2; bantu.updateMatrix(); genang.setMatrixAt(i, bantu.matrix); });
    const sinar = lentera.map(([x, t, y]) => { const q = new THREE.Sprite(new THREE.SpriteMaterial({ map: pudar, transparent: true, depthWrite: false, blending: THREE.AdditiveBlending, opacity: 0.55 })); q.scale.setScalar(0.95); q.position.set(x, t, y); scene.add(q); return q; });
    [kaca, genang, rangka].forEach((m) => { m.frustumCulled = false; scene.add(m); });

    // ---------------------------------------------------------------- langit malam & air bocor
    const bintang = new THREE.Points(new THREE.BufferGeometry(), new THREE.PointsMaterial({ color: '#FFF3CF', size: 1.6, sizeAttenuation: false, fog: false }));
    bintang.geometry.setAttribute('position', new THREE.Float32BufferAttribute(Array.from({ length: 420 }, (_, i) => { const a = i * 2.39996, t = 0.12 + (i / 420) * 0.88, j = Math.sqrt(1 - t * t) * 90; return [Math.cos(a) * j, t * 90, Math.sin(a) * j]; }).flat(), 3)); bintang.visible = T.bintang; scene.add(bintang);
    let kubah = null;
    if (T.puncak) { // langit bergradasi dari kaki langit ke atas
        const q = new THREE.SphereGeometry(95, 24, 12), n = q.attributes.position, w = [], a = new THREE.Color(T.langit), b = new THREE.Color(T.puncak), m = new THREE.Color();
        for (let i = 0; i < n.count; i++) { m.copy(a).lerp(b, jepit((n.getY(i) / 95 - 0.12) * 1.7, 0, 1)); w.push(m.r, m.g, m.b); }
        q.setAttribute('color', new THREE.Float32BufferAttribute(w, 3)); kubah = new THREE.Mesh(q, new THREE.MeshBasicMaterial({ vertexColors: true, side: THREE.BackSide, fog: false, depthWrite: false, toneMapped: false })); kubah.renderOrder = -1; scene.add(kubah);
    }
    const bulan = new THREE.Mesh(new THREE.SphereGeometry(4.5, 24, 16), new THREE.MeshBasicMaterial({ color: T.bola, fog: false })); scene.add(bulan);
    const air = new THREE.Mesh(new THREE.PlaneGeometry(cfg.lebar * U, cfg.tinggi * U), new THREE.MeshLambertMaterial({ color: '#2E8FD0', emissive: '#0E3E66', transparent: true, opacity: 0.72 })); air.rotation.x = -Math.PI / 2; air.position.set(cfg.lebar * U / 2, -0.1, cfg.tinggi * U / 2); air.visible = false; scene.add(air);

    // ---------------------------------------------------------------- penanda tugas (cuma yang belum beres)
    const IKON = { kompas: '🧭', peta: '🗺️', masak: '🍲', rempah: '⚖️', tali: '🪢', lentera: '🏮', pompa: '💧', jangkar: '⚓', jaring: '🕸️', lipat: '👕', mesiu: '💣', bidik: '🎯', gembok: '🔒', ikan: '🎣', bendera: '🚩' }, penanda = {};
    const buatPenanda = (k) => {
        const bahaya = k in cfg.perbaiki, s = new THREE.Sprite(new THREE.SpriteMaterial({ map: tekstur(128, 128, (g) => { g.fillStyle = bahaya ? '#E5484D' : '#F5B700'; g.beginPath(); g.arc(64, 64, 54, 0, 7); g.fill(); g.lineWidth = 8; g.strokeStyle = '#FFFFFF'; g.stroke(); huruf(g, 60); g.fillText(bahaya ? (cfg.perbaiki[k][1] === 'gelap' ? '🕯️' : '🔧') : IKON[k] ?? '❗', 64, 69); }), transparent: true, fog: ! bahaya }));
        s.scale.setScalar(0.46); s.position.set(alat[k].x, 1.75, alat[k].y); scene.add(s); return s;
    };

    // ---------------------------------------------------------------- tokoh
    const tokoh = {}, bayang = new THREE.MeshBasicMaterial({ color: '#000', transparent: true, opacity: 0.3, depthWrite: false }), gBayang = new THREE.CircleGeometry(0.36, 20);
    // Wajah melengkung ngikutin kepala, biar dari samping nggak kelihatan kayak piring
    const gWajah = new THREE.RingGeometry(0.001, 0.29, 32, 5), lw = gWajah.attributes.position;
    for (let i = 0; i < lw.count; i++) lw.setZ(i, Math.sqrt(0.36 ** 2 - lw.getX(i) ** 2 - lw.getY(i) ** 2) - 0.36);
    gWajah.computeVertexNormals();
    const kilapKaca = new THREE.MeshBasicMaterial({ transparent: true, depthWrite: false, toneMapped: false, map: tekstur(192, 192, (c) => { // pantulan di kaca helm
        const q = c.createRadialGradient(96, 96, 62, 96, 96, 92); q.addColorStop(0, 'rgba(10,14,30,0)'); q.addColorStop(1, 'rgba(10,14,30,.6)'); c.fillStyle = q; c.beginPath(); c.arc(96, 96, 91, 0, 7); c.fill();
        c.strokeStyle = 'rgba(255,255,255,.6)'; c.lineCap = 'round'; c.lineWidth = 9; c.beginPath(); c.arc(96, 96, 72, Math.PI * 1.08, Math.PI * 1.36); c.stroke(); c.lineWidth = 7; c.beginPath(); c.arc(96, 96, 72, Math.PI * 1.43, Math.PI * 1.47); c.stroke();
    }) });
    Object.entries(S.status.orang).forEach(([id, o]) => hewanUntuk(cfg, id, o.warna[0]));
    const buatTokoh = (o, id) => {
        const [warna, dua] = o.warna, hewan = hewanUntuk(cfg, id, o.warna[0]), g = new THREE.Group(), bdn = new THREE.Group(), kpl = new THREE.Group(), mat = new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 0.78, metalness: 0 }); g.rotation.order = 'YXZ';
        const m = (f, i) => { const q = new THREE.Mesh(rakit(f), mat); q.castShadow = q.receiveShadow = true; i.add(q); return q; }, sendi = (i, x, y, z) => { const q = new THREE.Group(); q.position.set(x, y, z); i.add(q); return q; };
        m(jas(warna, dua, hewan), bdn); m(kepala(warna, dua, Object.keys(S.status.orang).indexOf(String(id)), hewan), kpl); kpl.position.set(0, 0.85, 0.01); bdn.add(kpl);
        const kaki = [-1, 1].map((s) => { const a = sendi(bdn, s * 0.1, -0.03, 0), b = sendi(a, 0, -0.23, 0); m(paha, a); m(betis, b); return [a, b]; });
        const tangan = [-1, 1].map((s) => { const a = sendi(bdn, s * 0.245, 0.35, 0), b = sendi(a, 0, -0.22, 0); m(lenganAtas(warna), a); m(lenganBawah(warna, dua, s), b); return [a, b, s]; });
        // Ekor jas belah dua (ikut melambai) & tas selempang
        const ekor = [-1, 1].map((s) => { const a = sendi(bdn, s * 0.095, -0.08, -0.15); m((r) => { lempeng(r, [[-0.09, 0.03], [0.09, 0.03], [0.115, -0.24], [0.05, -0.29], [-0.085, -0.25]].map(([x, y]) => [x * s, y]), 0.016, warna, 0, 0, 0); r.k(0.17, 0.03, 0.03, dua, 0.012 * s, -0.255, 0.008, 0.01, [0, 0, -0.12 * s]).b(0.016, EMAS, 0, -0.02, -0.012); }, a); return a; });
        m((r) => { r.tambah(new THREE.TorusGeometry(0.29, 0.019, 6, 30), '#5C3B24', 0, 0.17, 0, [0, 0, 0], [0.62, 1, 1]); const g2 = r.bagian.at(-1); g2.rotateY(Math.PI / 2); g2.scale(0.86, 1, 1); g2.rotateZ(0.62); g2.translate(0.1, 0.03, 0); r.k(0.09, 0.17, 0.2, '#7A4E2C', 0.275, -0.13, 0, 0.03).k(0.1, 0.09, 0.21, '#5C3B24', 0.277, -0.035, 0, 0.025).k(0.02, 0.05, 0.04, EMAS, 0.33, -0.05, 0, 0.006); }, bdn);
        const keris = m(bilah, tangan[1][1]); keris.position.set(0, -0.25, 0.03); keris.rotation.x = Math.PI / 2; keris.visible = false;
        const lukis = (img) => (c) => { c.save(); c.beginPath(); c.arc(96, 96, 90, 0, 7); c.fillStyle = warna; c.fill(); c.clip(); if (img) { const s = Math.min(img.width, img.height); c.drawImage(img, (img.width - s) / 2, (img.height - s) / 2, s, s, 6, 6, 180, 180); } else { huruf(c, 110); c.fillText(o.emoji || '🙂', 96, 104); } c.restore(); };
        const tm = tekstur(192, 192, lukis()), wajah = new THREE.Mesh(gWajah, new THREE.MeshBasicMaterial({ map: tm, transparent: true, toneMapped: false }));
        const kilap = new THREE.Mesh(gWajah, kilapKaca); kilap.position.z = 0.006; kilap.scale.setScalar(1.01); kilap.renderOrder = 2; wajah.add(kilap);
        if (o.foto) { const img = new Image(); img.onload = () => { const c = tm.image.getContext('2d'); c.clearRect(0, 0, 192, 192); lukis(img)(c); tm.needsUpdate = true; }; img.src = o.foto; }
        wajah.position.set(0, -0.012, 0.335); kpl.add(wajah);
        const label = new THREE.Sprite(new THREE.SpriteMaterial({ map: tekstur(384, 96, (c) => { huruf(c, 48); const w = Math.min(376, c.measureText(o.nama).width + 44); c.fillStyle = 'rgba(16,16,20,.78)'; c.beginPath(); c.roundRect(192 - w / 2, 12, w, 72, 36); c.fill(); c.fillStyle = o.teman ? '#FF8A8A' : '#FFFFFF'; c.fillText(o.nama, 192, 50, 330); }), transparent: true, depthWrite: false }));
        label.scale.set(1.1, 0.275, 1); label.position.y = 2.25; g.add(label);
        const by = new THREE.Mesh(gBayang, bayang); by.rotation.x = -Math.PI / 2; by.position.y = 0.025; g.add(by); g.add(bdn); scene.add(g);
        return { g, bdn, kpl, mat, wajah, kaki, tangan, ekor, keris, label, by, langkah: Math.random() * 6, h: 0, jl: 0 };
    };
    /** Pose jalan / diam: jl 0 = diam, 1 = lari. Lutut & siku ikut nekuk, kepala melirik. */
    const pose = (q, id, lirik) => {
        const w = q.langkah, jl = q.jl, s = Math.sin(w), n = Math.sin(t * 2.2 + id);
        q.bdn.position.y = PINGGUL - 0.05 * jl * Math.abs(s) + (1 - jl) * n * 0.006; q.bdn.rotation.set(0.1 * jl, s * 0.13 * jl, 0);
        q.kaki.forEach(([a, b], i) => { const f = w + i * Math.PI; a.rotation.x = -Math.sin(f) * 0.68 * jl; b.rotation.x = Math.max(0.04, Math.cos(f)) * 1.05 * jl; });
        q.tangan.forEach(([a, b, m], i) => { const f = w + i * Math.PI; a.rotation.set(Math.sin(f) * 0.62 * jl + (1 - jl) * n * 0.04, 0, m * (0.2 - 0.06 * jl + (1 - jl) * n * 0.02)); b.rotation.x = -(0.28 + 0.62 * jl + Math.sin(f) * -0.2 * jl); });
        q.kpl.rotation.set(-0.08 * jl + (1 - jl) * Math.sin(t * 0.9 + id * 2) * 0.05, lirik - s * 0.08 * jl, (1 - jl) * Math.sin(t * 0.7 + id) * 0.04); q.bdn.scale.set(1, 1, 1);
        q.ekor.forEach((a, i) => { a.rotation.x = 0.1 + jl * (0.42 + Math.sin(w * 2 + i) * 0.16) + (1 - jl) * n * 0.03; a.rotation.z = (i ? 1 : -1) * (0.04 + jl * 0.06); });
    };
    const mayat = {};

    // ---------------------------------------------------------------- tangan sendiri: lentera & keris
    const tanganku = new THREE.Group(); kamera.add(tanganku);
    const warnaku = S.status?.orang[cfg.saya]?.warna ?? ['#3E63DD', '#F5B700'], bahanku = new THREE.MeshBasicMaterial({ vertexColors: true, fog: false });
    const lampuku = new THREE.Mesh(panggang(rakit((r) => {
        bubut(r, [[0, 0], [0.05, 0], [0.068, 0.012], [0.066, 0.026], [0.045, 0.034], [0, 0.034]], '#6B5A3E', 0, -0.1, 0); bubut(r, [[0.066, 0], [0.058, 0.014], [0.034, 0.036], [0.022, 0.058], [0, 0.062]], '#6B5A3E', 0, 0.045, 0); r.c(0.052, 0.0035, '#8A7450', 0, -0.012, 0); [0, 1, 2, 3, 4, 5].forEach((i) => r.t(0.0035, 0.0035, 0.115, '#8A7450', Math.sin(i * 1.047) * 0.055, -0.068, Math.cos(i * 1.047) * 0.055, undefined, 6)); r.c(0.042, 0.0045, '#8A7450', 0, 0.138, 0, [0, 0, 0]);
        // kepalan menggenggam gagang: telapak, empat jari melingkar, jempol
        r.b(0.036, KULIT, 0.002, 0.2, 0.012, [1.15, 0.8, 0.95]); [-0.03, -0.01, 0.01, 0.03].forEach((x, i) => { kapsul(r, 0.0112, 0.024, KULIT, x, 0.186, -0.02 + Math.abs(i - 1.5) * 0.003, [0.25, 0, 0]); kapsul(r, 0.0105, 0.018, KULIT, x, 0.167, -0.004, [1.35, 0, 0]); }); kapsul(r, 0.012, 0.03, KULIT, 0.034, 0.182, 0.014, [0.3, 0, 0.75]);
        // manset & lengan jas ke arah badan
        const arah = [Math.PI / 2 + 0.5, 0, 0.3], a = new Rakit(); bubut(a, [[0.03, 0.03], [0.046, 0.034], [0.05, 0.085], [0.038, 0.09]], warnaku[1], 0, 0, 0, undefined, undefined, 18); bubut(a, [[0.036, 0.08], [0.044, 0.1], [0.05, 0.2], [0.047, 0.24], [0.058, 0.36], [0.072, 0.62]], warnaku[0], 0, 0, 0, undefined, undefined, 18); [0.05, 0.068].forEach((y) => a.b(0.007, EMAS, 0.03, y, -0.04)); const g = a.jadi(); g.rotateX(arah[0]); g.rotateY(-arah[2]); g.translate(0, 0.2, 0.012); r.bagian.push(g);
    })), bahanku); lampuku.scale.setScalar(0.82);
    const apiku = new THREE.Mesh(new THREE.LatheGeometry(V2([[0, -0.066], [0.03, -0.06], [0.046, -0.02], [0.044, 0.01], [0.026, 0.044], [0, 0.046]]), 16), new THREE.MeshBasicMaterial({ color: '#FFE39A', fog: false })), cahayaku = new THREE.Sprite(new THREE.SpriteMaterial({ map: pudar, transparent: true, depthWrite: false, fog: false, blending: THREE.AdditiveBlending, opacity: 0.6 })); cahayaku.scale.setScalar(0.34); lampuku.add(apiku, cahayaku); tanganku.add(lampuku);
    const kerisku = new THREE.Mesh(panggang(rakit((r) => { bilah(r); r.b(0.034, KULIT, 0, -0.045, 0.012, [0.9, 1.25, 0.95]); [-0.075, -0.053, -0.031, -0.009].forEach((y) => kapsul(r, 0.0115, 0.03, KULIT, -0.004, y, -0.022, [0, 0, Math.PI / 2])); kapsul(r, 0.012, 0.03, KULIT, -0.018, 0.004, 0.016, [0, 0, 0.5]); const a = new Rakit(); bubut(a, [[0.03, 0.03], [0.046, 0.034], [0.05, 0.085], [0.038, 0.09]], warnaku[1], 0, 0, 0, undefined, undefined, 18); bubut(a, [[0.036, 0.08], [0.05, 0.2], [0.058, 0.36], [0.072, 0.6]], warnaku[0], 0, 0, 0, undefined, undefined, 18); const g = a.jadi(); g.rotateX(Math.PI / 2 + 0.55); g.rotateY(0.3); g.translate(0, -0.05, 0.012); r.bagian.push(g); })), bahanku); kerisku.visible = false; tanganku.add(kerisku);

    const ukur = () => { const w = induk.clientWidth, h = induk.clientHeight; if (! w || ! h) return; renderer.setSize(w, h, false); kamera.aspect = w / h; kamera.fov = w < h ? 82 : 70; kamera.updateProjectionMatrix(); };
    const pengukur = new ResizeObserver(ukur); pengukur.observe(induk); ukur();

    // ---------------------------------------------------------------- pandangan: nggak tembus dinding
    const kotakPx = [...Object.values(cfg.ruang).map((r) => r.slice(1)), ...cfg.lorong], diDalam = (x, y) => kotakPx.some(([a, b, w, h]) => x >= a && x <= a + w && y >= b && y <= b + h);
    const kelihatan = (a, b) => { const j = Math.hypot(b.x - a.x, b.y - a.y), n = Math.ceil(j / 18); for (let i = 1; i < n; i++) if (! diDalam(a.x + (b.x - a.x) * i / n, a.y + (b.y - a.y) * i / n)) return false; return true; };

    // Debu melayang di sinar lentera
    const debu = new THREE.Points(new THREE.BufferGeometry(), new THREE.PointsMaterial({ map: pudar, color: gua ? '#C9B8FF' : '#FFE0AE', size: 0.035, transparent: true, depthWrite: false, blending: THREE.AdditiveBlending })); debu.geometry.setAttribute('position', new THREE.Float32BufferAttribute(new Float32Array((tenang ? 0 : sentuh ? 30 : 70) * 3), 3)); debu.frustumCulled = false; scene.add(debu);

    let dekatku = [], tLampu = 0, bingkai = 0;
    let t = 0, goyang = 0, sapa = 0, tebas = 0, tumbang = 0, pembunuh = null, lambat = 0, hitung = 0, tPeta = 0;
    return {
        /** Geser keluar dari barang & meja (dalam piksel); hantu bebas lewat. */
        tabrak(x, y) {
            const R = 0.3; let a = x * U, b = y * U;
            for (let k = 0; k < 2; k++) for (const [x1, y1, x2, y2] of rintang) {
                const px = jepit(a, x1, x2), py = jepit(b, y1, y2), dx = a - px, dy = b - py, j = Math.hypot(dx, dy);
                if (j >= R) continue;
                if (j > 0.0001) { a = px + dx / j * R; b = py + dy / j * R; continue; }
                const q = [[a - x1, x1 - R, b], [x2 - a, x2 + R, b], [b - y1, a, y1 - R], [y2 - b, a, y2 + R]].sort((m, n) => m[0] - n[0])[0]; a = q[1]; b = q[2];
            }
            return [a / U, b / U];
        },
        kelihatan,
        /** Sudut orang di titik itu dari arah pandang kita (0 = tepat di depan, + = kiri) */
        sudut: (n) => putarDekat(Math.atan2(-(n.x - S.me.x), -(n.y - S.me.y)), S.me.h),
        tebas: () => (tebas = 1),
        tumbang: () => { tumbang = 1.3; pembunuh = Object.entries(S.node).filter(([id, n]) => Number(id) !== cfg.saya && n.o.hidup && ! n.o.keluar && ! n.v).sort(([, a], [, b]) => Math.hypot(a.x - S.me.x, a.y - S.me.y) - Math.hypot(b.x - S.me.x, b.y - S.me.y))[0]?.[0] ?? null; },
        gambar(dt, asli, k) { // k = komponen Alpine
            const st = S.status, me = S.me, halus = (n) => 1 - Math.exp(-dt * n), gelap = st.sabotase?.jenis === 'gelap', bocor = st.sabotase?.jenis === 'bocor';
            t += dt; tebas = Math.max(0, tebas - dt * 3); tumbang = Math.max(0, tumbang - dt);
            // Jarak pandang: awak < penyusup < hantu; lentera padam bikin awak nyaris buta
            const jauh = ! st.hidup ? 60 : st.penyusup ? 17 : gelap ? 3.6 : 14, dekat = jauh > 50 ? 20 : jauh * (gelap ? 0.2 : 0.42);
            scene.fog.far += (jauh - scene.fog.far) * halus(3); scene.fog.near += (dekat - scene.fog.near) * halus(3);
            const terang = gelap ? (st.penyusup || ! st.hidup ? 1 : 0.12) : (sentuh ? 1.15 : 0.78) * T.terang; umum.intensity += (terang - umum.intensity) * halus(3); bulanSinar.intensity = umum.intensity * 1.7; scene.environmentIntensity = umum.intensity * 0.35; umum.color.lerp(wc.set(bocor ? '#FF9C8F' : T.sinar), halus(3));
            obor.intensity = (gelap && ! st.penyusup ? 3 : 2.6) * (0.94 + Math.sin(t * 11) * 0.03 + Math.sin(t * 17.3) * 0.03);
            kaca.material.color.set(gelap ? '#3A342A' : '#FFD98A'); genang.visible = ! gelap;
            // Lentera terdekat menyala; ganti lentera pelan-pelan biar nggak kedip
            if ((tLampu -= dt) < 0) { tLampu = 0.3; dekatku = lentera.map((q, i) => [Math.hypot(q[0] - me.x * U, q[2] - me.y * U), i]).sort((a, b) => a[0] - b[0]).slice(0, lampu.length).map((q) => q[1]); }
            lampu.forEach((l) => {
                const u = l.userData, masih = dekatku.includes(u.i); if (! masih && l.intensity < 0.05) { u.i = dekatku.find((i) => ! lampu.some((q) => q.userData.i === i)) ?? -1; if (u.i >= 0) { const [x, y, z] = lentera[u.i]; l.position.set(x, y - 0.25, z); } }
                const mau = u.i >= 0 && dekatku.includes(u.i) && ! gelap ? 7 * (0.95 + Math.sin(t * 9 + u.i * 2) * 0.05) : 0; l.intensity += (mau - l.intensity) * halus(6);
            });
            // Bayangan ngikutin kita, digeser per petak biar tepinya nggak bergetar
            { const x = Math.round(me.x * U * 4) / 4, z = Math.round(me.y * U * 4) / 4; bulanSinar.target.position.set(x, 0, z); bulanSinar.position.set(x + 6, 17, z - 8); }
            { const p = debu.geometry.attributes.position, bx = me.x * U, by = me.y * U; for (let i = 0; i < p.count; i++) { const a = i * 1.618, m = (v, c) => c + ((((v - c) % 8) + 12) % 8) - 4; p.setXYZ(i, m(i * 2.71 + Math.sin(t * 0.2 + a) * 0.6 + t * 0.05, bx), 0.3 + (i * 0.37 + t * 0.03) % 2.2, m(i * 4.13 + Math.cos(t * 0.17 + a) * 0.6, by)); } p.needsUpdate = true; debu.material.opacity = gelap ? 0.1 : 0.5; }
            // Lentera berayun ikut ombak, bendera berkibar, uap naik
            lentera.forEach(([x, y0, z], i) => { const a = tenang ? 0 : Math.sin(t * 1.25 + x * 0.6) * 0.1, b = tenang ? 0 : Math.sin(t * 0.95 + z) * 0.06; bantu.position.set(x + Math.sin(a) * 0.5, y0 + (1 - Math.cos(a)) * 0.5, z - Math.sin(b) * 0.5); bantu.rotation.set(b, 0, a); bantu.updateMatrix(); kaca.setMatrixAt(i, bantu.matrix); rangka.setMatrixAt(i, bantu.matrix); sinar[i].position.copy(bantu.position); sinar[i].visible = ! gelap; }); kaca.instanceMatrix.needsUpdate = rangka.instanceMatrix.needsUpdate = true;
            if (hitung % 2 === 0) { const p = kain.attributes.position; for (let i = 0; i < p.count; i++) { const u = (kainAwal[i * 3] + 0.85) / 1.7; p.setZ(i, Math.sin(u * 7 - t * 5) * 0.13 * u); p.setY(i, kainAwal[i * 3 + 1] - u * 0.1 + Math.sin(u * 5 - t * 4) * 0.03 * u); } p.needsUpdate = true; kain.computeVertexNormals(); }
            if (alat.masak) uap.forEach((q) => { const f = (q.userData.f + t * 0.28) % 1; q.position.set(alat.masak.x + Math.sin(f * 5 + q.userData.f * 9) * 0.1, 1 + f * 0.95, alat.masak.y + Math.cos(f * 4) * 0.06); q.scale.setScalar(0.16 + f * 0.42); q.material.opacity = Math.sin(f * Math.PI) * 0.4; });
            for (let i = percik.length - 1; i >= 0; i--) { const q = percik[i], d = q.userData; d.u += dt; d.v[1] -= dt * 5; q.position.x += d.v[0] * dt; q.position.y += d.v[1] * dt; q.position.z += d.v[2] * dt; q.scale.setScalar(0.17 * Math.max(0, 1 - d.u)); q.material.rotation += dt * 5; if (d.u >= 1) { scene.remove(q); q.material.dispose(); percik.splice(i, 1); } }
            air.visible = bocor || air.position.y > -0.05; air.position.y += ((bocor ? 0.12 + (1 - jepit(k.sisaBocor / 45, 0, 1)) * 0.4 : -0.1) - air.position.y) * halus(0.8);
            if (bocor) air.position.y += Math.sin(t * 2.2) * 0.0015;

            // Kamera = mata sendiri
            const jalan = me.g && st.hidup; goyang += dt * (jalan ? 9 : 0); sapa += ((jalan ? 1 : 0) - sapa) * halus(8);
            const ayun = tenang ? 0 : sapa, mx = me.x * U, my = me.y * U, mati = tumbang > 0 ? Math.pow(1 - jepit(tumbang / 1.3, 0, 1), 3) : 0;
            kamera.position.set(mx, (me.v ? 0.32 : st.hidup ? MATA : 1.7) + Math.abs(Math.sin(goyang)) * 0.035 * ayun - mati * 0.95, my);
            kamera.rotation.set(me.t + mati * 0.25, me.h, mati * 0.9 + Math.sin(goyang) * 0.004 * ayun);
            gong.rotation.y = Math.atan2(mx - MX, my - MY);
            bintang.position.set(mx, 0, my); kubah?.position.set(mx, 0, my); bulan.position.set(mx + 38, 46, my - 52);
            tanganku.visible = st.hidup && ! me.v && st.fase === 'jalan' && ! tumbang;
            const lb = kamera.aspect < 0.8 ? 0.16 : 0.4;
            lampuku.position.set(-lb + Math.sin(goyang) * 0.012 * ayun, (kamera.aspect < 0.8 ? -0.37 : -0.28) + Math.abs(Math.cos(goyang)) * 0.014 * ayun + Math.sin(t * 1.7) * 0.004, -0.62); lampuku.rotation.z = Math.sin(goyang) * 0.09 * ayun + Math.sin(t * 1.3) * 0.02;
            kerisku.visible = st.penyusup && (k.targetBunuh !== null && ! k.jedaBunuh || tebas > 0);
            const ay = Math.sin(tebas * Math.PI); kerisku.position.set(lb - ay * lb * 1.4, -0.24 + ay * 0.14, -0.52 - ay * 0.16); kerisku.rotation.set(-0.35 - ay * 1.1, 0, 0.25 + ay * 1.1);

            // Orang lain
            for (const [idT, n] of Object.entries(S.node)) {
                const id = Number(idT), o = n.o; if (id === cfg.saya) continue;
                const q = (tokoh[id] ??= buatTokoh(o, id)), j = Math.hypot(n.x - me.x, n.y - me.y) * U;
                n.tampil = ! o.keluar && ! n.v && (o.hidup || ! st.hidup) && j < jauh + 1; q.g.visible = n.tampil; if (! n.tampil) continue;
                q.h += putarDekat(n.h ?? q.h, q.h) * halus(14); q.langkah += dt * (n.g ? 11 : 0);
                const hantu = ! o.hidup; let x = n.x * U, y = n.y * U;
                if (tumbang > 0 && pembunuh === idT) { x = mx - Math.sin(me.h) * 0.95; y = my - Math.cos(me.h) * 0.95; q.h = me.h + Math.PI; q.keris.visible = true; } else q.keris.visible = false;
                q.g.position.set(x, hantu ? 0.25 + Math.sin(t * 2 + id) * 0.08 : 0, y); q.g.rotation.y = q.h + Math.PI;
                q.jl += ((n.g ? 1 : 0) - q.jl) * halus(10);
                const lirik = j < 3.2 && st.hidup ? jepit(putarDekat(Math.atan2(-(mx - x), -(my - y)), q.h), -0.75, 0.75) : Math.sin(t * 0.5 + id * 1.7) * 0.3 * (1 - q.jl); q.lirik = (q.lirik ?? 0) + (lirik - (q.lirik ?? 0)) * halus(5);
                pose(q, id, q.lirik); q.kaki.forEach(([a]) => (a.visible = ! hantu));
                if (q.keris.visible) { const f = jepit((1.3 - tumbang) / 0.55, 0, 1); q.tangan[1][0].rotation.set(-2.7 + f * f * 1.7, 0, 0.25); q.tangan[1][1].rotation.x = -0.5; q.bdn.rotation.x = 0.08 + f * 0.14; q.kpl.rotation.set(0, 0, 0); }
                if (q.mat.transparent !== hantu) { q.mat.transparent = hantu; q.mat.opacity = hantu ? 0.4 : 1; q.wajah.material.opacity = hantu ? 0.55 : 1; q.mat.needsUpdate = true; }
                q.by.visible = ! hantu; q.label.material.opacity = jepit((5.5 - j) / 1.2, 0, 1); q.label.visible = j < 5.5;
                q.mat.emissive.set(k.targetBunuh === id && ! k.jedaBunuh ? '#7A1016' : '#000000');
            }
            // Mayat
            const ada = new Set(st.mayat.map((m) => String(m.id)));
            st.mayat.forEach((m) => { if (mayat[m.id] || ! st.orang[m.id]) return; const q = buatTokoh(st.orang[m.id], m.id); q.jatuh = 0; q.g.position.set(m.x * U, 0, m.y * U); q.g.rotation.y = m.id * 1.7; q.label.visible = q.by.visible = false; mayat[m.id] = q; q.pusing = new THREE.Sprite(new THREE.SpriteMaterial({ map: tekstur(128, 128, (g) => { huruf(g, 90); g.fillText('💫', 64, 70); }), transparent: true })); q.pusing.scale.setScalar(0.5); scene.add(q.pusing); });
            Object.entries(mayat).forEach(([id, q]) => {
                if (q.jatuh < 1) { // ambruk ke belakang, mantul dikit, tangan kebuka
                    q.jatuh = Math.min(1, q.jatuh + dt / 0.85); const f = q.jatuh, e = f < 0.7 ? (f / 0.7) ** 2 : 1 - Math.sin((f - 0.7) / 0.3 * Math.PI) * 0.09;
                    pose(q, Number(id), 0); q.g.rotation.x = -e * Math.PI / 2; q.g.position.y = e * 0.24; q.bdn.position.y = PINGGUL; q.tangan.forEach(([a, b, m]) => { a.rotation.set(0.15 * e, 0, m * (0.2 + e * 1.15)); b.rotation.x = -0.3 * (1 - e); }); q.kaki.forEach(([a, b], i) => { a.rotation.set((i ? -0.35 : 0) * e, 0, (i ? 0.2 : -0.22) * e); b.rotation.x = (i ? 0.6 : 0.05) * e; }); q.kpl.rotation.set(-0.1 * e, 0.45 * e, 0.12 * e);
                } q.pusing.position.set(q.g.position.x + Math.sin(t * 3) * 0.15, 0.85, q.g.position.z + Math.cos(t * 3) * 0.15); if (! ada.has(id)) { scene.remove(q.g, q.pusing); delete mayat[id]; } });

            // Penanda tugas & perbaikan
            const mau = new Set([...(! st.penyusup && st.hidup ? k.daftarTugas.filter((q) => ! q.beres).map((q) => q.k) : []), ...k.titikPerbaiki.map((q) => q.k)]);
            mau.forEach((q) => (penanda[q] ??= buatPenanda(q)));
            Object.entries(penanda).forEach(([q, s]) => { if (s.visible && ! mau.has(q) && S.status.hidup) rayakan(alat[q].x, alat[q].y); s.visible = mau.has(q); s.position.y = 1.75 + Math.sin(t * 3 + s.position.x) * 0.07; });
            perRuang.forEach(({ g, r }) => { g.visible = Math.hypot(jepit(mx, r.x, r.x + r.w) - mx, jepit(my, r.y, r.y + r.h) - my) < jauh; });

            renderer.shadowMap.needsUpdate = (bingkai = 1 - bingkai) === 1; // bayangan cukup tiap dua gambar
            renderer.render(scene, kamera);
            // HP kewalahan → turunkan ketajaman pelan-pelan
            if (t > 2 && asli < 0.2) { lambat += asli; if (++hitung === 50) { if (lambat / 50 > 0.024 && rasio > 0.8) { rasio = rasio > 1.25 ? 1.25 : rasio > 1 ? 1 : lambat / 50 > 0.036 ? 0.8 : rasio; renderer.setPixelRatio(rasio); ukur(); } else if (lambat / 50 > 0.03 && bulanSinar.castShadow) { bulanSinar.castShadow = false; teduh.material.opacity = 1; } lambat = hitung = 0; } }
        },
        /** Peta kecil: denah, tugas, perbaikan & kita sendiri. Orang lain sengaja nggak digambar. */
        petaKecil(kanvas2, k) {
            if (t - tPeta < 0.12) return; tPeta = t;
            const g = kanvas2.getContext('2d'), w = kanvas2.width, h = kanvas2.height, s = 0.115, me = S.me;
            g.clearRect(0, 0, w, h); g.save(); g.translate(w / 2 - me.x * s, h / 2 - me.y * s); g.fillStyle = '#D6A86C'; kotakPx.forEach(([a, b, c, d]) => g.fillRect(a * s, b * s, c * s, d * s));
            const bulat = (x, y, r, w1) => { g.beginPath(); g.arc(x * s, y * s, r, 0, 7); g.fillStyle = w1; g.fill(); g.lineWidth = 2; g.strokeStyle = '#FFFFFF'; g.stroke(); };
            if (! S.status.penyusup && S.status.hidup) k.daftarTugas.filter((q) => ! q.beres).forEach((q) => bulat(q.x, q.y, 6, '#F5B700'));
            k.titikPerbaiki.forEach((q) => bulat(q.x, q.y, 8, '#E5484D')); g.restore();
            g.save(); g.translate(w / 2, h / 2); g.rotate(-me.h); g.beginPath(); g.moveTo(0, -11); g.lineTo(8, 9); g.lineTo(0, 4); g.lineTo(-8, 9); g.closePath(); g.fillStyle = k.warnaSaya; g.fill(); g.lineWidth = 2.5; g.strokeStyle = '#FFFFFF'; g.stroke(); g.restore();
        },
        tutup() { pengukur.disconnect(); scene.environment?.dispose(); scene.traverse((o) => { o.geometry?.dispose(); [o.material].flat().forEach((m) => { m?.map?.dispose(); m?.dispose(); }); }); renderer.dispose(); renderer.forceContextLoss(); },
        rintang,
    };
}

export { Rakit, bubut, kapsul, lempeng, tekstur, papanKayu, lenganAtas, lenganBawah, paha, betis, panggang, PERABOT, PINGGUL, RINGAN };
