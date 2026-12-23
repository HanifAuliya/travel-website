// Kapal Hantu, pandangan "mata sendiri": denah & aturannya sama persis dengan versi dari atas (kapal.js), cuma digambar 3D.
// Denah server pakai piksel; di sini 60 piksel = 1 meter. Arah hadap h: 0 = ke atas peta, positif = ke kiri.
import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { Rakit as RakitDasar } from './umpet-aset';

// HP: bentuknya sama, segitiganya jauh lebih sedikit
const RINGAN = window.matchMedia('(pointer: coarse)').matches, sudut = (n) => (RINGAN ? Math.max(5, Math.round(n * 0.6)) : n);
class Rakit extends RakitDasar {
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
const TERBUKA = ['geladak', 'haluan']; // tanpa atap: kelihatan langit malam
const CORAK = { // [dinding, lantai]
    kemudi: ['#7FA6B8', '#B98650'], dapur: ['#E0A458', '#D9C19A'], gudang: ['#9C6B45', '#8E6239'], geladak: ['#8F6A45', '#C08F5C'], kapten: ['#A6474B', '#8B5A34'],
    palka: ['#5F7480', '#7C5B3B'], haluan: ['#6D8C7A', '#BC8A57'], awak: ['#6A86B5', '#A87746'], meriam: ['#7C5A6B', '#86603D'], lorong: ['#94683F', '#9A6B3E'],
};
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
};
const ISI = {
    kemudi: ['kemudi', 'rakbuku', 'peti', 'mejatulis'], dapur: ['rak', 'tong', 'karung', 'rak'], gudang: ['karung', 'peti', 'tong', 'karung', 'peti'], geladak: ['tong', 'peti', 'tiang', 'tong', 'tiang', 'peti'],
    kapten: ['ranjangbesar', 'mejatulis', 'rakbuku', 'peti'], palka: ['peti', 'tong', 'peti', 'karung'], haluan: ['tiang', 'tong', 'peti', 'tiang'], awak: ['ranjang', 'ranjang', 'peti', 'ranjang'], meriam: ['meriam', 'peluru', 'meriam', 'meriam', 'peluru'],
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
const kepala = (a, b, jenis) => (r) => {
    r.b(0.315, a, 0, 0, -0.02, [1, 1.02, 0.95]).c(0.287, 0.032, b, 0, -0.01, 0.13, [0, 0, 0]);
    const t = new Rakit(); TOPI[jenis % TOPI.length](t, a, b); const g = t.jadi(); g.rotateX(-0.42); g.translate(0, 0.115, -0.055); r.bagian.push(g);
};
const jas = (a, b) => (r) => { // titik nol di pinggul
    bubut(r, [[0, -0.12], [0.255, -0.13], [0.262, -0.11], [0.235, 0], [0.205, 0.1], [0.212, 0.22], [0.225, 0.33], [0.2, 0.42], [0.12, 0.48], [0, 0.5]], a, 0, 0, 0, undefined, [1, 1, 0.86], 26);
    lempeng(r, [[-0.055, 0.1], [0.055, 0.1], [0.085, 0.42], [-0.085, 0.42]], 0.02, P, 0, 0, 0.165, [0, 0, 0]); [-1, 1].forEach((m) => { lempeng(r, [[m * 0.045, 0.12], [m * 0.13, 0.4], [m * 0.075, 0.45], [m * 0.05, 0.3]], 0.018, b, 0, 0, 0.178); [0.17, 0.25, 0.33].forEach((y) => r.b(0.017, EMAS, m * 0.115, y, 0.183)); r.b(0.075, b, m * 0.215, 0.385, 0, [1, 0.5, 1]).c(0.07, 0.012, EMAS, m * 0.215, 0.37, 0); r.k(0.09, 0.07, 0.02, b, m * 0.15, -0.04, 0.17, 0.01, [0, m * 0.6, 0]); });
    r.tambah(new THREE.TorusGeometry(0.212, 0.03, 8, 26), TUA, 0, 0.08, 0, [Math.PI / 2, 0, 0], [1, 1, 0.88]).k(0.1, 0.085, 0.025, EMAS, 0, 0.038, 0.19, 0.012).k(0.055, 0.04, 0.03, TUA, 0, 0.06, 0.193, 0.006); r.tambah(new THREE.TorusGeometry(0.125, 0.045, 8, 20), b, 0, 0.455, 0, [Math.PI / 2 - 0.12, 0, 0]);
};
const lenganAtas = (a) => (r) => bubut(r, [[0, 0.055], [0.05, 0.04], [0.078, -0.01], [0.07, -0.12], [0.062, -0.21], [0.03, -0.25], [0, -0.255]], a, 0, 0, 0, undefined, undefined, 14);
const lenganBawah = (a, b, kanan) => (r) => { bubut(r, [[0, 0.04], [0.045, 0.025], [0.062, 0], [0.064, -0.13]], a, 0, 0, 0, undefined, undefined, 14); bubut(r, [[0.06, -0.12], [0.084, -0.125], [0.09, -0.19], [0.06, -0.195]], b, 0, 0, 0, undefined, undefined, 14); r.b(0.058, KULIT, 0, -0.235, 0, [0.85, 1, 1.05]); [-0.034, -0.011, 0.012, 0.035].forEach((z) => kapsul(r, 0.0155, 0.035, KULIT, 0, -0.285, z)); kapsul(r, 0.017, 0.035, KULIT, kanan * -0.03, -0.245, 0.055, [-0.7, 0, 0]); };
const paha = (r) => bubut(r, [[0, 0.06], [0.07, 0.04], [0.095, -0.02], [0.085, -0.14], [0.07, -0.22], [0.03, -0.26], [0, -0.265]], CELANA, 0, 0, 0, undefined, undefined, 14);
const betis = (r) => { bubut(r, [[0, 0.05], [0.05, 0.035], [0.07, 0], [0.066, -0.06]], CELANA, 0, 0, 0, undefined, undefined, 14); bubut(r, [[0.066, -0.05], [0.09, -0.045], [0.092, -0.09], [0.074, -0.12], [0.07, -0.2], [0.075, -0.26]], BOT, 0, 0, 0, undefined, undefined, 14); r.b(0.085, BOT, 0, -0.225, 0.045, [0.92, 0.62, 1.5]).b(0.085, '#1E130B', 0, -0.268, 0.045, [0.95, 0.2, 1.52]).k(0.05, 0.035, 0.012, EMAS, 0, -0.085, 0.09, 0.005); };
const bilah = (r) => { const t = []; for (let i = 0; i <= 14; i++) { const y = i / 14; t.push([Math.sin(y * 13) * 0.018 * (1 - y * 0.6) + 0.032 * (1 - y), y * 0.42]); } for (let i = 14; i >= 0; i--) { const y = i / 14; t.push([Math.sin(y * 13) * 0.018 * (1 - y * 0.6) - 0.032 * (1 - y), y * 0.42]); } lempeng(r, t, 0.01, '#DCE6EF', 0, 0.05, -0.005); r.k(0.13, 0.024, 0.035, EMAS, 0, 0.03, 0, 0.01); bubut(r, [[0, -0.13], [0.026, -0.12], [0.03, -0.1], [0.018, -0.06], [0.024, 0], [0.018, 0.035], [0, 0.035]], TUA, 0, 0, 0, undefined, undefined, 12); };
/** Cahaya "dipanggang" ke warna titik: buat tangan sendiri, biar bentuknya kebaca tapi nggak silau kena lentera */
const panggang = (g) => { const n = g.attributes.normal, c = g.attributes.color, L = new THREE.Vector3(0.45, 0.65, 0.6).normalize(); for (let i = 0; i < n.count; i++) { const q = 0.42 + 0.62 * Math.max(0, n.getX(i) * L.x + n.getY(i) * L.y + n.getZ(i) * L.z); c.setXYZ(i, c.getX(i) * q, c.getY(i) * q * 0.94, c.getZ(i) * q * 0.86); } return g; };

function tekstur(lebar, tinggi, lukis, ulang = false) {
    const c = document.createElement('canvas'); c.width = lebar; c.height = tinggi; lukis(c.getContext('2d'));
    const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = 4;
    if (ulang) t.wrapS = t.wrapT = THREE.RepeatWrapping;
    return t;
}
const papanKayu = () => tekstur(256, 256, (g) => {
    for (let i = 0; i < 4; i++) {
        g.fillStyle = ['#F4F0EA', '#E6E0D6', '#FFFFFF', '#EBE5DC'][i]; g.fillRect(0, i * 64, 256, 64);
        g.strokeStyle = 'rgba(70,45,25,.16)'; g.lineWidth = 2;
        for (let k = 0; k < 4; k++) { const y = i * 64 + 11 + k * 14; g.beginPath(); g.moveTo(0, y); g.bezierCurveTo(80, y + 6 - k * 3, 170, y - 6 + k * 2, 256, y); g.stroke(); }
        g.fillStyle = 'rgba(50,30,15,.6)'; g.fillRect(0, i * 64, 256, 4); g.fillRect((i * 97 + 30) % 256, i * 64, 4, 64);
        g.beginPath(); g.arc((i * 97 + 44) % 256, i * 64 + 18, 3, 0, 7); g.arc((i * 97 + 44) % 256, i * 64 + 48, 3, 0, 7); g.fill();
    }
}, true);

export function buatKapal3D(kanvas, cfg, S) {
    const induk = kanvas.parentElement, tenang = window.matchMedia('(prefers-reduced-motion: reduce)').matches, sentuh = RINGAN;
    const renderer = new THREE.WebGLRenderer({ canvas: kanvas, antialias: true, powerPreference: 'high-performance' });
    let rasio = Math.min(window.devicePixelRatio || 1, sentuh ? 1.5 : 1.75); renderer.setPixelRatio(rasio);
    renderer.toneMapping = THREE.NeutralToneMapping; renderer.toneMappingExposure = 1.1;
    const scene = new THREE.Scene(); scene.background = new THREE.Color('#0A1526'); scene.fog = new THREE.Fog('#0A1526', 3, 12);
    const kamera = new THREE.PerspectiveCamera(72, 1, 0.05, 120); kamera.rotation.order = 'YXZ'; scene.add(kamera);
    const umum = new THREE.HemisphereLight('#BFD4F2', '#8A6547', 1.5), obor = new THREE.PointLight('#FFD9A3', 5, 11, 1.4), bulanSinar = new THREE.DirectionalLight('#FFE7C4', 1.1);
    bulanSinar.position.set(3, 7, -4); scene.add(bulanSinar);
    const pm = new THREE.PMREMGenerator(renderer); scene.environment = pm.fromScene(new RoomEnvironment(), 0.04).texture; scene.environmentIntensity = 0.35; pm.dispose();
    obor.position.set(0.3, -0.15, -0.35); kamera.add(obor); scene.add(umum);
    const bahan = new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 0.62, metalness: 0.05 }), rakit = (f) => { const r = new Rakit(); f(r); return r.jadi(); };

    // ---------------------------------------------------------------- denah → kotak-kotak kecil, dinding di tiap batas dalam/luar
    const ruang = Object.entries(cfg.ruang).map(([k, r]) => ({ k, nama: r[0], x: r[1] * U, y: r[2] * U, w: r[3] * U, h: r[4] * U }));
    const lorong = cfg.lorong.map(([x, y, w, h]) => ({ x: x * U, y: y * U, w: w * U, h: h * U })), semua = [...ruang, ...lorong];
    const unik = (v) => [...new Set(v.map((q) => q.toFixed(4)))].map(Number).sort((a, b) => a - b);
    const xs = unik(semua.flatMap((r) => [r.x, r.x + r.w])), ys = unik(semua.flatMap((r) => [r.y, r.y + r.h]));
    const milik = (x, y) => { const q = (r) => x > r.x && x < r.x + r.w && y > r.y && y < r.y + r.h; return ruang.find(q)?.k ?? (lorong.some(q) ? 'lorong' : null); };
    const sel = (i, j) => (i < 0 || j < 0 || i >= xs.length - 1 || j >= ys.length - 1 ? null : milik((xs[i] + xs[i + 1]) / 2, (ys[j] + ys[j + 1]) / 2));
    const papan = papanKayu(), pos = [], nor = [], uv = [], wrn = [], wc = new THREE.Color();
    const muka = (a, b, c, d, n, warna, u, v) => { wc.set(warna); [[a, 0, 0], [b, u, 0], [c, u, v], [a, 0, 0], [c, u, v], [d, 0, v]].forEach(([p, s, t]) => { pos.push(...p); nor.push(...n); uv.push(s / 1.6, t / 1.6); wrn.push(wc.r, wc.g, wc.b); }); };
    const aoP = [], aoW = [], dindingLuar = [];
    const pudarkan = (a, b, c, d, kuat) => [[a, kuat], [b, kuat], [c, 0], [a, kuat], [c, 0], [d, 0]].forEach(([p, w]) => { aoP.push(...p); aoW.push(0.05, 0.02, 0, w); });
    const dinding = (x1, y1, x2, y2, nx, ny, k) => { // dinding dari kiri ke kanan dilihat dari dalam
        const p = Math.hypot(x2 - x1, y2 - y1), w = CORAK[k][0], lis = (t1, t2, warna, maju) => muka([x1 + nx * maju, t1, y1 + ny * maju], [x2 + nx * maju, t1, y2 + ny * maju], [x2 + nx * maju, t2, y2 + ny * maju], [x1 + nx * maju, t2, y1 + ny * maju], [nx, 0, ny], warna, p, t2 - t1);
        pudarkan([x1, 0.012, y1], [x2, 0.012, y2], [x2 + nx * 0.6, 0.012, y2 + ny * 0.6], [x1 + nx * 0.6, 0.012, y1 + ny * 0.6], 0.55);
        pudarkan([x1 + nx * 0.012, TEMBOK - 0.16, y1 + ny * 0.012], [x2 + nx * 0.012, TEMBOK - 0.16, y2 + ny * 0.012], [x2 + nx * 0.012, TEMBOK - 0.75, y2 + ny * 0.012], [x1 + nx * 0.012, TEMBOK - 0.75, y1 + ny * 0.012], 0.4);
        if (k !== 'lorong') dindingLuar.push([x1, y1, x2, y2, nx, ny, k]);
        lis(0, TEMBOK, w, 0); lis(0, 0.85, TUA, 0.03); lis(0.85, 0.95, '#C79A63', 0.05); lis(TEMBOK - 0.16, TEMBOK, TUA, 0.05);
    };
    const pintu = new Map(), catatPintu = (kunci, a, b) => { if (! pintu.has(kunci)) pintu.set(kunci, []); pintu.get(kunci).push([a, b]); };
    for (let i = 0; i < xs.length; i++) for (let j = 0; j < ys.length; j++) {
        const k = sel(i, j), kiri = sel(i - 1, j), atas = sel(i, j - 1), [x1, x2, y1, y2] = [xs[i], xs[i + 1], ys[j], ys[j + 1]];
        if (k) {
            muka([x1, 0, y2], [x2, 0, y2], [x2, 0, y1], [x1, 0, y1], [0, 1, 0], CORAK[k][1], x2 - x1, y2 - y1);
            if (! TERBUKA.includes(k)) muka([x1, TEMBOK, y1], [x2, TEMBOK, y1], [x2, TEMBOK, y2], [x1, TEMBOK, y2], [0, -1, 0], '#5C3F27', x2 - x1, y2 - y1);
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
    const gKapal = new THREE.BufferGeometry();
    [['position', pos, 3], ['normal', nor, 3], ['uv', uv, 2], ['color', wrn, 3]].forEach(([n, d, u]) => gKapal.setAttribute(n, new THREE.Float32BufferAttribute(d, u)));
    scene.add(new THREE.Mesh(gKapal, new THREE.MeshLambertMaterial({ map: papan, vertexColors: true })));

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
            [a, b].forEach((v) => (tegak ? kusen.k(0.22, TEMBOK, 0.16, TUA, g, 0, v, 0.03) : kusen.k(0.16, TEMBOK, 0.22, TUA, v, 0, g, 0.03)));
            tegak ? kusen.k(0.2, TEMBOK - PINTU, p, KAYU, g, PINTU, t, 0.03) : kusen.k(p, TEMBOK - PINTU, 0.2, KAYU, t, PINTU, g, 0.03);
            zona.push(tegak ? [g - 1.1, a - 0.2, g + 1.1, b + 0.2] : [a - 0.2, g - 1.1, b + 0.2, g + 1.1]);
            const nama = cfg.ruang[r][0], m = new THREE.Mesh(new THREE.PlaneGeometry(1.7, 0.36), new THREE.MeshBasicMaterial({ map: tekstur(512, 108, (c) => { c.fillStyle = '#F3E3C3'; c.beginPath(); c.roundRect(4, 4, 504, 100, 26); c.fill(); c.lineWidth = 8; c.strokeStyle = '#4A2C14'; c.stroke(); c.fillStyle = '#3A2110'; huruf(c, 54); c.fillText(nama, 256, 57, 470); }), transparent: true }));
            const s = Number(luar) * 0.12; m.position.set(tegak ? g + s : t, 2.42, tegak ? t : g + s); m.rotation.y = tegak ? (luar > 0 ? Math.PI / 2 : -Math.PI / 2) : (luar > 0 ? 0 : Math.PI); scene.add(m);
        });
    });
    scene.add(new THREE.Mesh(kusen.jadi(), bahan));

    // ---------------------------------------------------------------- perabot nempel dinding (otomatis nyari tempat kosong), alat tugas, lubang, meja gong
    const rintang = [], lentera = [], perRuang = [];
    const titik = [...Object.values(cfg.tugas).map((t) => [t[2] * U, t[3] * U, 1.5]), ...Object.values(cfg.perbaiki).map((t) => [t[2] * U, t[3] * U, 1.5]), ...cfg.lubang.map((l) => [l[0] * U, l[1] * U, 1])];
    const bebas = ([a, b, c, d], r) => a > r.x - 0.01 && b > r.y - 0.01 && c < r.x + r.w + 0.01 && d < r.y + r.h + 0.01
        && ! zona.some((q) => a < q[2] && c > q[0] && b < q[3] && d > q[1]) && ! rintang.some((q) => a < q[2] + 0.12 && c > q[0] - 0.12 && b < q[3] + 0.12 && d > q[1] - 0.12)
        && ! titik.some(([x, y, j]) => Math.hypot(jepit(x, a, c) - x, jepit(y, b, d) - y) < j * 0.75);
    const taruh = (induk3, geo, x, y, putar) => { const m = new THREE.Mesh(geo, bahan); m.position.set(x, 0, y); m.rotation.y = putar; m.matrixAutoUpdate = false; m.updateMatrix(); induk3.add(m); return m; };
    const simpanGeo = {}, geoPerabot = (n) => (simpanGeo[n] ??= rakit(PERABOT[n][2]));
    ruang.forEach((r) => {
        const g = new THREE.Group(); scene.add(g); perRuang.push({ g, r });
        ISI[r.k].forEach((n, i) => {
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
        const datar = r.w > r.h, p = datar ? r.w : r.h, n = Math.max(2, Math.round(p / 1.5)); // balok melintang
        for (let i = 1; i < n; i++) datar ? hias.k(0.15, 0.15, r.h, TUA, r.x + p * i / n, TEMBOK - 0.17, r.y + r.h / 2, 0.02) : hias.k(r.w, 0.15, 0.15, TUA, r.x + r.w / 2, TEMBOK - 0.17, r.y + p * i / n, 0.02);
    });
    dindingLuar.forEach(([x1, y1, x2, y2, nx, ny]) => { // jendela bundar di dinding yang nggak ketutup lemari
        const p = Math.hypot(x2 - x1, y2 - y1), n = Math.floor(p / 1.7);
        for (let i = 0; i < n; i++) {
            const q = (i + 0.5) / n, x = x1 + (x2 - x1) * q, y = y1 + (y2 - y1) * q, a = Math.atan2(nx, ny);
            if (rintang.some((k) => x > k[0] - 0.35 && x < k[2] + 0.35 && y > k[1] - 0.35 && y < k[3] + 0.35) || zona.some((k) => x > k[0] - 0.1 && x < k[2] + 0.1 && y > k[1] - 0.1 && y < k[3] + 0.1)) continue;
            hias.c(0.27, 0.045, EMAS, x + nx * 0.04, 1.62, y + ny * 0.04, [0, a, 0]).c(0.225, 0.018, TUA, x + nx * 0.05, 1.62, y + ny * 0.05, [0, a, 0]);
            for (let b = 0; b < 8; b++) { const c = b * Math.PI / 4, m = Math.cos(c) * 0.27; hias.b(0.02, '#FFE09A', x + nx * 0.085 + Math.cos(a) * m, 1.62 + Math.sin(c) * 0.27, y + ny * 0.085 - Math.sin(a) * m); }
            kacaJ.tambah(new THREE.CircleGeometry(0.25, 28), '#173A63', x + nx * 0.03, 1.62, y + ny * 0.03, [0, a, 0]).tambah(new THREE.CircleGeometry(0.06, 16), '#FFF3CF', x + nx * 0.034 + Math.cos(a) * 0.09, 1.71, y + ny * 0.034 - Math.sin(a) * 0.09, [0, a, 0]).k(0.3, 0.012, 0.004, '#3E78B5', x + nx * 0.034, 1.53, y + ny * 0.034, 0.001, [0, a, 0]).k(0.2, 0.01, 0.004, '#3E78B5', x + nx * 0.034, 1.48, y + ny * 0.034, 0.001, [0, a, 0]);
        }
    });
    scene.add(new THREE.Mesh(hias.jadi(), bahan)); scene.add(new THREE.Mesh(kacaJ.jadi(), new THREE.MeshBasicMaterial({ vertexColors: true })));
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
    taruh(scene, rakit((r) => r.t(0.75, 0.75, 0.09, KAYU, 0, 0.74, 0).t(0.14, 0.3, 0.74, TUA).c(0.75, 0.04, TUA, 0, 0.79, 0)), MX, MY, 0);
    const gong = taruh(scene, rakit((r) => { [-0.42, 0.42].forEach((x) => r.t(0.035, 0.045, 0.85, '#B5303A', x, 0.83, 0)); r.k(1.05, 0.07, 0.08, '#B5303A', 0, 1.66, 0, 0.03).tambah(new THREE.CylinderGeometry(0.3, 0.3, 0.05, 28), EMAS, 0, 1.3, 0, [Math.PI / 2, 0, 0]).b(0.09, '#FFD978', 0, 1.3, 0.03, [1, 1, 0.6]); }), MX, MY, 0); gong.matrixAutoUpdate = true; // selalu menghadap kita, biar kebaca dari sisi mana pun
    rintang.push([MX - 0.6, MY - 0.6, MX + 0.6, MY + 0.6]);
    // Tiang layar di geladak
    const gel = ruang.find((r) => r.k === 'geladak'), TX = gel.x + gel.w * 0.78, TY = gel.y + gel.h * 0.68;
    taruh(scene, rakit((r) => { r.t(0.16, 0.24, 11, TUA).c(0.26, 0.05, '#D9B77C', 0, 0.9, 0).c(0.26, 0.05, '#D9B77C', 0, 1.02, 0).t(0.06, 0.08, 6.4, KAYU, 0, 5.6, 0, [0, 0, 0]); r.k(6.2, 0.14, 0.14, TUA, 0, 4.6, 0, 0.05).k(5.2, 0.12, 0.12, TUA, 0, 8.6, 0, 0.05); for (let i = 0; i < 6; i++) r.k(5.7 - i * 0.14, 0.64, 0.05, i % 2 ? '#E9DCC0' : '#F6EBD3', 0, 4.75 + i * 0.63, 0.12 + Math.sin((i + 0.5) / 6 * Math.PI) * 0.4, 0.02); }), TX, TY, Math.PI / 2 - 0.3);
    rintang.push([TX - 0.24, TY - 0.24, TX + 0.24, TY + 0.24]);

    // Bayangan lembut di bawah semua barang
    const teduh = new THREE.InstancedMesh(new THREE.PlaneGeometry(1, 1), new THREE.MeshBasicMaterial({ map: tekstur(128, 128, (g) => { g.filter = 'blur(11px)'; g.fillStyle = 'rgba(12,5,0,.85)'; g.fillRect(24, 24, 80, 80); }), transparent: true, depthWrite: false }), rintang.length), bt = new THREE.Object3D(); bt.rotation.x = -Math.PI / 2;
    rintang.forEach(([a, b, c, d], i) => { bt.position.set((a + c) / 2, 0.02, (b + d) / 2); bt.scale.set((c - a) * 1.6, (d - b) * 1.6, 1); bt.updateMatrix(); teduh.setMatrixAt(i, bt.matrix); }); teduh.frustumCulled = false; scene.add(teduh);
    // Bendera & tali layar di geladak
    const kain = new THREE.PlaneGeometry(1.7, 0.95, 14, 4), kainAwal = kain.attributes.position.array.slice(), bendera = new THREE.Mesh(kain, new THREE.MeshStandardMaterial({ map: tekstur(256, 144, (g) => { g.fillStyle = '#B5303A'; g.fillRect(0, 0, 256, 144); g.fillStyle = '#F6EBD3'; g.fillRect(0, 62, 256, 20); huruf(g, 84); g.beginPath(); g.arc(128, 72, 50, 0, 7); g.fill(); g.fillText('👻', 128, 78); }), side: THREE.DoubleSide, roughness: 0.9 }));
    bendera.position.set(TX + 0.9, 5.35, TY - 1.2); scene.add(bendera);
    const talian = new Rakit(), pucuk = new THREE.Vector3(TX, 9.4, TY); // dari pucuk tiang ke empat pojok geladak
    [[gel.x, gel.y], [gel.x + gel.w, gel.y], [gel.x, gel.y + gel.h], [gel.x + gel.w, gel.y + gel.h]].forEach(([x, y]) => { const u = new THREE.Vector3(x, TEMBOK, y), g = new THREE.TubeGeometry(new THREE.LineCurve3(pucuk, u), 1, 0.02, 6); talian.tambah(g, '#CFA868', 0, 0, 0); });
    scene.add(new THREE.Mesh(talian.jadi(), bahan));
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
    bintang.geometry.setAttribute('position', new THREE.Float32BufferAttribute(Array.from({ length: 420 }, (_, i) => { const a = i * 2.39996, t = 0.12 + (i / 420) * 0.88, j = Math.sqrt(1 - t * t) * 90; return [Math.cos(a) * j, t * 90, Math.sin(a) * j]; }).flat(), 3)); scene.add(bintang);
    const bulan = new THREE.Mesh(new THREE.SphereGeometry(4.5, 24, 16), new THREE.MeshBasicMaterial({ color: '#FFF6D8', fog: false })); scene.add(bulan);
    const air = new THREE.Mesh(new THREE.PlaneGeometry(cfg.lebar * U, cfg.tinggi * U), new THREE.MeshLambertMaterial({ color: '#2E8FD0', emissive: '#0E3E66', transparent: true, opacity: 0.72 })); air.rotation.x = -Math.PI / 2; air.position.set(cfg.lebar * U / 2, -0.1, cfg.tinggi * U / 2); air.visible = false; scene.add(air);

    // ---------------------------------------------------------------- penanda tugas (cuma yang belum beres)
    const IKON = { kompas: '🧭', peta: '🗺️', masak: '🍲', rempah: '⚖️', tali: '🪢', lentera: '🏮', pompa: '💧', jangkar: '⚓', jaring: '🕸️', lipat: '👕', mesiu: '💣' }, penanda = {};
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
    const buatTokoh = (o, id) => {
        const [warna, dua] = o.warna, g = new THREE.Group(), bdn = new THREE.Group(), kpl = new THREE.Group(), mat = bahan.clone(); g.rotation.order = 'YXZ';
        const m = (f, i) => { const q = new THREE.Mesh(rakit(f), mat); i.add(q); return q; }, sendi = (i, x, y, z) => { const q = new THREE.Group(); q.position.set(x, y, z); i.add(q); return q; };
        m(jas(warna, dua), bdn); m(kepala(warna, dua, Object.keys(S.status.orang).indexOf(String(id))), kpl); kpl.position.set(0, 0.79, 0.01); bdn.add(kpl);
        const kaki = [-1, 1].map((s) => { const a = sendi(bdn, s * 0.1, -0.03, 0), b = sendi(a, 0, -0.23, 0); m(paha, a); m(betis, b); return [a, b]; });
        const tangan = [-1, 1].map((s) => { const a = sendi(bdn, s * 0.245, 0.35, 0), b = sendi(a, 0, -0.22, 0); m(lenganAtas(warna), a); m(lenganBawah(warna, dua, s), b); return [a, b, s]; });
        const keris = m(bilah, tangan[1][1]); keris.position.set(0, -0.25, 0.03); keris.rotation.x = Math.PI / 2; keris.visible = false;
        const lukis = (img) => (c) => { c.save(); c.beginPath(); c.arc(96, 96, 90, 0, 7); c.fillStyle = warna; c.fill(); c.clip(); if (img) { const s = Math.min(img.width, img.height); c.drawImage(img, (img.width - s) / 2, (img.height - s) / 2, s, s, 6, 6, 180, 180); } else { huruf(c, 110); c.fillText(o.emoji || '🙂', 96, 104); } c.restore(); };
        const tm = tekstur(192, 192, lukis()), wajah = new THREE.Mesh(gWajah, new THREE.MeshBasicMaterial({ map: tm, transparent: true }));
        if (o.foto) { const img = new Image(); img.onload = () => { const c = tm.image.getContext('2d'); c.clearRect(0, 0, 192, 192); lukis(img)(c); tm.needsUpdate = true; }; img.src = o.foto; }
        wajah.position.set(0, -0.01, 0.312); wajah.scale.setScalar(0.96); kpl.add(wajah);
        const label = new THREE.Sprite(new THREE.SpriteMaterial({ map: tekstur(384, 96, (c) => { huruf(c, 48); const w = Math.min(376, c.measureText(o.nama).width + 44); c.fillStyle = 'rgba(16,16,20,.78)'; c.beginPath(); c.roundRect(192 - w / 2, 12, w, 72, 36); c.fill(); c.fillStyle = o.teman ? '#FF8A8A' : '#FFFFFF'; c.fillText(o.nama, 192, 50, 330); }), transparent: true, depthWrite: false }));
        label.scale.set(1.1, 0.275, 1); label.position.y = 2.02; g.add(label);
        const by = new THREE.Mesh(gBayang, bayang); by.rotation.x = -Math.PI / 2; by.position.y = 0.025; g.add(by); g.add(bdn); scene.add(g);
        return { g, bdn, kpl, mat, wajah, kaki, tangan, keris, label, by, langkah: Math.random() * 6, h: 0, jl: 0 };
    };
    /** Pose jalan / diam: jl 0 = diam, 1 = lari. Lutut & siku ikut nekuk, kepala melirik. */
    const pose = (q, id, lirik) => {
        const w = q.langkah, jl = q.jl, s = Math.sin(w), n = Math.sin(t * 2.2 + id);
        q.bdn.position.y = PINGGUL - 0.05 * jl * Math.abs(s) + (1 - jl) * n * 0.006; q.bdn.rotation.set(0.1 * jl, s * 0.13 * jl, 0);
        q.kaki.forEach(([a, b], i) => { const f = w + i * Math.PI; a.rotation.x = -Math.sin(f) * 0.68 * jl; b.rotation.x = Math.max(0.04, Math.cos(f)) * 1.05 * jl; });
        q.tangan.forEach(([a, b, m], i) => { const f = w + i * Math.PI; a.rotation.set(Math.sin(f) * 0.62 * jl + (1 - jl) * n * 0.04, 0, m * (0.2 - 0.06 * jl + (1 - jl) * n * 0.02)); b.rotation.x = -(0.28 + 0.62 * jl + Math.sin(f) * -0.2 * jl); });
        q.kpl.rotation.set(-0.08 * jl + (1 - jl) * Math.sin(t * 0.9 + id * 2) * 0.05, lirik - s * 0.08 * jl, (1 - jl) * Math.sin(t * 0.7 + id) * 0.04); q.bdn.scale.set(1, 1, 1);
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
            const terang = gelap ? (st.penyusup || ! st.hidup ? 1.1 : 0.12) : 2.4; umum.intensity += (terang * 0.8 - umum.intensity) * halus(3); bulanSinar.intensity = umum.intensity * 0.55; scene.environmentIntensity = umum.intensity * 0.2; umum.color.lerp(wc.set(bocor ? '#FF9C8F' : '#BFD4F2'), halus(3));
            obor.intensity = (gelap && ! st.penyusup ? 3 : 4) * (0.94 + Math.sin(t * 11) * 0.03 + Math.sin(t * 17.3) * 0.03);
            kaca.material.color.set(gelap ? '#3A342A' : '#FFD98A'); genang.visible = ! gelap;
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
            bintang.position.set(mx, 0, my); bulan.position.set(mx + 38, 46, my - 52);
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

            renderer.render(scene, kamera);
            // HP kewalahan → turunkan ketajaman pelan-pelan
            if (t > 2 && asli < 0.2) { lambat += asli; if (++hitung === 50) { if (lambat / 50 > 0.024 && rasio > 0.8) { rasio = rasio > 1.25 ? 1.25 : rasio > 1 ? 1 : lambat / 50 > 0.036 ? 0.8 : rasio; renderer.setPixelRatio(rasio); ukur(); } lambat = hitung = 0; } }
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
