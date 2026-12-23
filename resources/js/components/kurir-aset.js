// Kurir Angker: semua model (barang antik, hantu, kurir, perabot, bangunan) dirakit dari bentuk dasar, nggak ada file aset.
// Titik nol model = tengah-bawah, muka depan menghadap +z.
import * as THREE from 'three';
import { Rakit, bubut, kapsul, lempeng, tekstur, papanKayu, PERABOT as KAPAL, RINGAN } from './kapal3d';
import { PERABOT as KANTOR } from './umpet-aset';

const H = '#2B2D3A', P = '#F4ECDC', KAYU = '#8A5A34', TUA = '#4E301C', EMAS = '#F2B632', BESI = '#59606E', KACA = '#BFE3E8', MERAH = '#B5303A';
const TAU = Math.PI * 2, keliling = (n, f) => { for (let i = 0; i < n; i++) f(i * TAU / n, i); };
export const WARNA = ['#E5484D', '#3E8DE0', '#30A46C', '#F5B700', '#8E5BD6', '#F2789F', '#1FA8A0', '#F07B32'];

/** Barang antik. Ukurannya ngikutin jari-jari & tinggi di KurirPeta::BARANG */
export const BARANG = {
    cangkir: (r) => { bubut(r, [[0, 0], [0.09, 0], [0.09, 0.015], [0.03, 0.035], [0.022, 0.08], [0.05, 0.1], [0.1, 0.15], [0.115, 0.235], [0.1, 0.24], [0.085, 0.16], [0, 0.12]], EMAS); [-1, 1].forEach((s) => r.c(0.045, 0.011, '#D9971E', s * 0.115, 0.175, 0, [0, 0, 0])); keliling(6, (a) => r.b(0.014, MERAH, Math.sin(a) * 0.11, 0.2, Math.cos(a) * 0.11)); },
    jam: (r) => { r.k(0.32, 0.05, 0.18, TUA, 0, 0, 0, 0.015).k(0.24, 0.05, 0.14, KAYU, 0, 0.05, 0, 0.01).t(0.13, 0.13, 0.12, KAYU, 0, 0.13, 0, [Math.PI / 2, 0, 0], 28).t(0.105, 0.105, 0.125, P, 0, 0.13, 0.004, [Math.PI / 2, 0, 0], 28).c(0.112, 0.012, EMAS, 0, 0.19, 0.062, [0, 0, 0]).k(0.01, 0.075, 0.006, H, 0, 0.19, 0.068, 0.002).k(0.055, 0.01, 0.006, H, 0.025, 0.185, 0.068, 0.002).b(0.02, EMAS, 0, 0.33, 0); keliling(12, (a) => r.k(0.008, 0.016, 0.004, H, Math.sin(a) * 0.088, 0.182 + Math.cos(a) * 0.088, 0.067, 0.001)); },
    vas: (r) => { bubut(r, [[0, 0], [0.075, 0], [0.08, 0.02], [0.13, 0.12], [0.155, 0.22], [0.13, 0.32], [0.06, 0.38], [0.055, 0.42], [0.09, 0.46], [0.07, 0.455], [0.04, 0.4], [0, 0.38]], '#EAF2F6'); [[0.05, 0.103], [0.15, 0.142], [0.29, 0.143], [0.375, 0.068]].forEach(([y, j]) => r.c(j, 0.007, '#2F5FA8', 0, y, 0)); keliling(6, (a) => { const x = Math.sin(a), z = Math.cos(a); r.b(0.032, '#2F5FA8', x * 0.143, 0.22, z * 0.143, [1, 1, 0.5], [0, a, 0]).b(0.015, '#EAF2F6', x * 0.158, 0.22, z * 0.158); }); },
    radio: (r) => { r.k(0.42, 0.24, 0.18, KAYU, 0, 0.015, 0, 0.05).k(0.2, 0.17, 0.02, '#D9B77C', -0.085, 0.05, 0.085, 0.01); for (let i = 0; i < 6; i++) r.k(0.19, 0.008, 0.012, TUA, -0.085, 0.065 + i * 0.026, 0.095, 0.003); r.k(0.13, 0.05, 0.02, '#FFE7A6', 0.115, 0.155, 0.085, 0.006).k(0.004, 0.045, 0.024, MERAH, 0.13, 0.157, 0.087, 0.001); [0.08, 0.155].forEach((x) => r.t(0.027, 0.03, 0.03, EMAS, x, 0.075, 0.095, [Math.PI / 2, 0, 0], 16)); r.t(0.005, 0.005, 0.26, BESI, 0.16, 0.2, -0.05, [0, 0, -0.5], 6).k(0.2, 0.02, 0.03, TUA, 0, 0.265, 0, 0.01); },
    boneka: (r) => { bubut(r, [[0, 0], [0.13, 0], [0.14, 0.02], [0.1, 0.12], [0.06, 0.22], [0.045, 0.26], [0, 0.27]], '#A8476B'); bubut(r, [[0.135, 0], [0.155, 0.012], [0.135, 0.035]], P); r.b(0.085, '#F7DEC8', 0, 0.325, 0, [1, 1.05, 0.95]).b(0.09, '#5B3420', 0, 0.345, -0.022, [1.04, 1, 0.95]); [-1, 1].forEach((s) => { r.b(0.03, '#5B3420', s * 0.08, 0.27, 0, [0.8, 2, 0.8]).b(0.011, H, s * 0.032, 0.33, 0.078).b(0.014, '#F2A0A0', s * 0.048, 0.305, 0.066, [1, 0.7, 0.5]); kapsul(r, 0.018, 0.09, '#A8476B', s * 0.075, 0.2, 0.02, [0, 0, s * 0.6]); r.b(0.02, '#F7DEC8', s * 0.108, 0.155, 0.02); }); r.k(0.022, 0.006, 0.01, MERAH, 0, 0.292, 0.08, 0.002).b(0.028, EMAS, 0.03, 0.42, 0.01, [1.4, 0.8, 0.6]); },
    permata: (r) => { r.tambah(new THREE.CylinderGeometry(0.07, 0.125, 0.05, 8), '#6FE8F2', 0, 0.155, 0).tambah(new THREE.ConeGeometry(0.125, 0.13, 8), '#38BFD6', 0, 0.065, 0, [Math.PI, 0, 0]); keliling(8, (a) => r.tambah(new THREE.OctahedronGeometry(0.02), '#D8FBFF', Math.sin(a) * 0.09, 0.165, Math.cos(a) * 0.09)); },
    gramofon: (r) => { r.k(0.42, 0.16, 0.42, KAYU, 0, 0, 0, 0.025).k(0.46, 0.03, 0.46, TUA, 0, 0.155, 0, 0.012).t(0.17, 0.17, 0.015, H, 0, 0.185, 0, undefined, 28).t(0.05, 0.05, 0.018, MERAH, 0, 0.185, 0).k(0.02, 0.02, 0.17, EMAS, 0.12, 0.22, -0.02, 0.006, [0, 0.4, 0]).t(0.02, 0.024, 0.16, EMAS, 0.12, 0.17, -0.14); const t = new Rakit(); bubut(t, [[0.02, 0], [0.03, 0.12], [0.07, 0.22], [0.19, 0.32], [0.25, 0.34], [0.18, 0.31], [0.05, 0.2], [0.015, 0.1]], EMAS); const g = t.jadi(); g.rotateX(0.95); g.rotateY(-0.45); g.translate(0.1, 0.32, -0.14); r.bagian.push(g); r.c(0.035, 0.008, BESI, 0.23, 0.08, 0, [0, Math.PI / 2, 0]); },
    lilin: (r) => { bubut(r, [[0, 0], [0.1, 0], [0.1, 0.02], [0.03, 0.05], [0.02, 0.26], [0, 0.27]], EMAS); keliling(5, (a) => { const x = Math.sin(a) * 0.14, z = Math.cos(a) * 0.14; r.k(0.012, 0.012, 0.14, EMAS, x / 2, 0.22, z / 2, 0.004, [0, a, 0]).t(0.032, 0.02, 0.02, EMAS, x, 0.225, z, undefined, 12).t(0.014, 0.014, 0.08, P, x, 0.245, z, undefined, 10).b(0.013, '#FFC24A', x, 0.345, z, [0.8, 1.6, 0.8]).tambah(new THREE.OctahedronGeometry(0.022), KACA, x, 0.185, z, [0, a, 0], [0.7, 1.5, 0.7]); }); r.tambah(new THREE.OctahedronGeometry(0.04), KACA, 0, 0.4, 0, [0, 0, 0], [0.8, 1.4, 0.8]); },
    lukisan: (r) => { r.k(0.62, 0.56, 0.05, EMAS, 0, 0.02, 0, 0.02).k(0.52, 0.46, 0.055, '#D9971E', 0, 0.07, 0, 0.01).k(0.48, 0.42, 0.06, '#8FB9C9', 0, 0.09, 0, 0.004).k(0.48, 0.15, 0.062, '#4F8A4C', 0, 0.09, 0, 0.004).b(0.045, '#FFD65C', 0.13, 0.42, 0.026, [1, 1, 0.3]).tambah(new THREE.ConeGeometry(0.12, 0.2, 4), '#7B6A8F', -0.08, 0.32, 0.026, [0, 0.8, 0], [1, 1, 0.15]).tambah(new THREE.ConeGeometry(0.09, 0.14, 4), '#94839F', 0.06, 0.29, 0.028, [0, 0.8, 0], [1, 1, 0.15]); [[-1, 0.03], [1, 0.03], [-1, 0.55], [1, 0.55]].forEach(([x, y]) => r.b(0.035, '#FFD877', x * 0.29, y, 0.015, [1, 1, 0.7])); },
    mahkota: (r) => { bubut(r, [[0.12, 0], [0.135, 0], [0.14, 0.02], [0.135, 0.07], [0.12, 0.07]], EMAS); keliling(8, (a, i) => { r.tambah(new THREE.ConeGeometry(0.035, 0.11, 4), EMAS, Math.sin(a) * 0.13, 0.11, Math.cos(a) * 0.13, [0, a, 0], [1, 1, 0.5]).b(0.016, i % 2 ? '#3E8DE0' : MERAH, Math.sin(a) * 0.135, 0.17, Math.cos(a) * 0.135).b(0.014, i % 2 ? MERAH : '#30A46C', Math.sin(a + 0.39) * 0.14, 0.035, Math.cos(a + 0.39) * 0.14); }); r.b(0.115, '#7A1F3D', 0, 0.06, 0, [1, 0.8, 1]); },
    topeng: (r) => { r.b(0.17, '#A33B2A', 0, 0.22, 0, [1, 1.25, 0.55]).k(0.12, 0.03, 0.05, H, -0.075, 0.275, 0.075, 0.012, [0, 0, -0.35]).k(0.12, 0.03, 0.05, H, 0.075, 0.275, 0.075, 0.012, [0, 0, 0.35]); [-1, 1].forEach((s) => r.b(0.036, '#FFF6D8', s * 0.065, 0.235, 0.078, [1.1, 0.9, 0.5]).b(0.016, H, s * 0.065, 0.235, 0.098).b(0.04, EMAS, s * 0.16, 0.2, 0, [0.6, 1.4, 0.6]).tambah(new THREE.ConeGeometry(0.016, 0.05, 6), P, s * 0.045, 0.105, 0.09, [Math.PI, 0, 0])); r.b(0.03, '#C95A3C', 0, 0.185, 0.1, [0.8, 1.2, 1]).k(0.14, 0.035, 0.04, H, 0, 0.115, 0.07, 0.012); keliling(1, () => { for (let i = -3; i < 4; i++) r.tambah(new THREE.ConeGeometry(0.026, 0.1, 5), i % 2 ? EMAS : '#30A46C', i * 0.042, 0.43 - Math.abs(i) * 0.016, 0, [0, 0, -i * 0.12]); }); },
    telur: (r) => { bubut(r, [[0, 0], [0.13, 0], [0.12, 0.03], [0.09, 0.05], [0, 0.05]], TUA); bubut(r, [[0, 0.03], [0.09, 0.05], [0.15, 0.13], [0.16, 0.22], [0.12, 0.34], [0.05, 0.41], [0, 0.42]], '#D8D2B4', 0, 0.015, 0); for (let i = 0; i < 16; i++) { const a = i * 2.4, y = 0.09 + i * 0.018, j = Math.sin(Math.min(1, (y - 0.03) / 0.4) * Math.PI) * 0.155; r.b(0.016 + (i % 3) * 0.007, i % 2 ? '#7E9B6A' : '#A58B5C', Math.sin(a) * j, y + 0.02, Math.cos(a) * j, [1, 1, 1]); } },
    mikroskop: (r) => { r.k(0.2, 0.04, 0.26, H, 0, 0, 0, 0.018).k(0.05, 0.26, 0.05, '#E8EBEF', 0, 0.03, -0.09, 0.02, [0.12, 0, 0]).k(0.15, 0.015, 0.13, H, 0, 0.14, 0.02, 0.005).k(0.08, 0.006, 0.03, KACA, 0, 0.155, 0.03, 0.002).t(0.028, 0.028, 0.17, '#E8EBEF', 0, 0.21, 0.02, [0.3, 0, 0], 16).t(0.034, 0.03, 0.05, H, 0, 0.36, -0.02, [0.3, 0, 0], 16).t(0.014, 0.02, 0.05, EMAS, 0, 0.17, 0.045, [0.3, 0, 0], 12); [-1, 1].forEach((s) => r.t(0.026, 0.026, 0.025, H, s * 0.045, 0.09, -0.08, [0, 0, Math.PI / 2], 16)); },
    monitor: (r) => { r.k(0.44, 0.32, 0.2, '#DDE3E8', 0, 0.02, 0, 0.03).k(0.3, 0.2, 0.02, '#0E2A22', -0.045, 0.1, 0.095, 0.01); [[-0.17, 0.2, 0.05], [-0.115, 0.215, 0.03], [-0.08, 0.17, 0.1], [-0.04, 0.23, 0.12], [0.01, 0.2, 0.05], [0.06, 0.2, 0.05]].forEach(([x, y, l], i) => r.k(l, 0.009, 0.004, '#5CFF9A', x, y, 0.107, 0.002, [0, 0, [0, 0.8, -1.2, 1.25, 0, 0][i]])); [0.24, 0.17, 0.1].forEach((y, i) => r.t(0.02, 0.02, 0.02, [MERAH, EMAS, '#30A46C'][i], 0.16, y, 0.1, [Math.PI / 2, 0, 0], 12)); r.k(0.24, 0.025, 0.035, H, 0, 0.35, 0, 0.012).c(0.05, 0.008, H, 0.23, 0.12, 0, [0, Math.PI / 2, 0]); },
    toples: (r) => { bubut(r, [[0, 0], [0.12, 0], [0.13, 0.02], [0.13, 0.25], [0.1, 0.29], [0.1, 0.3], [0, 0.3]], '#7FD9A0'); r.t(0.11, 0.11, 0.045, BESI, 0, 0.3, 0, undefined, 24).b(0.062, '#F4ECDC', 0, 0.16, 0.075).b(0.03, '#3E8DE0', 0, 0.165, 0.125, [1, 1, 0.5]).b(0.014, H, 0, 0.165, 0.138, [1, 1, 0.5]); [[-0.09, 0.09], [0.1, 0.06], [0.08, 0.22]].forEach(([x, y]) => r.b(0.014, '#D6FFE4', x, y, 0.09)); r.k(0.12, 0.05, 0.01, P, 0, 0.04, 0.128, 0.004); },
    brankas: (r) => { r.k(0.68, 0.6, 0.58, '#3D4757', 0, 0.05, 0, 0.03).k(0.56, 0.48, 0.03, '#56627A', 0, 0.11, 0.285, 0.015).t(0.085, 0.085, 0.04, BESI, -0.06, 0.33, 0.31, [Math.PI / 2, 0, 0], 24).c(0.085, 0.012, EMAS, -0.06, 0.35, 0.335, [0, 0, 0]); keliling(4, (a) => r.k(0.018, 0.13, 0.018, EMAS, 0.16 + Math.sin(a) * 0.05, 0.285 + Math.cos(a) * 0.05, 0.325, 0.006, [0, 0, -a])); [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([x, z]) => r.t(0.05, 0.06, 0.06, H, x * 0.26, 0, z * 0.2, undefined, 12)); [-1, 1].forEach((y) => r.t(0.02, 0.02, 0.1, BESI, -0.29, 0.3 + y * 0.16, 0.3, undefined, 10)); },
    kepala: (r) => { r.k(0.5, 0.12, 0.44, '#8E958F', 0, 0, 0, 0.02).k(0.2, 0.14, 0.2, '#B6BDB6', 0, 0.1, -0.03, 0.05).b(0.27, '#C4CBC4', 0, 0.48, 0, [0.88, 1.15, 0.95]).b(0.05, '#B6BDB6', 0, 0.45, 0.25, [0.8, 1.5, 1]); [-1, 1].forEach((s) => r.b(0.05, '#8E958F', s * 0.09, 0.52, 0.215, [1.2, 0.7, 0.6]).k(0.11, 0.028, 0.05, '#C4CBC4', s * 0.09, 0.555, 0.22, 0.012, [0, 0, s * -0.12]).b(0.045, '#B6BDB6', s * 0.24, 0.46, 0, [0.5, 1.3, 1])); r.k(0.13, 0.025, 0.05, '#8E958F', 0, 0.325, 0.215, 0.01); keliling(11, (a) => r.b(0.075, '#A9B1A9', Math.sin(a) * 0.2, 0.68 - Math.cos(a) * 0.05, Math.cos(a) * 0.19 - 0.03)); r.b(0.17, '#A9B1A9', 0, 0.7, -0.02, [1, 0.6, 1]); },
    harpa: (r) => { r.k(0.5, 0.09, 0.34, TUA, 0, 0, 0, 0.03); bubut(r, [[0, 0], [0.045, 0], [0.03, 0.08], [0.028, 0.9], [0.05, 0.98], [0, 1.03]], EMAS, 0.2, 0.08, 0); r.k(0.09, 0.98, 0.13, KAYU, -0.1, 0.08, 0, 0.035, [0, 0, 0.24]); for (let i = 0; i < 6; i++) r.b(0.042, EMAS, 0.2 - i * 0.082, 1.08 - Math.sin(i * 0.75) * 0.1, 0); for (let i = 0; i < 9; i++) { const x = 0.15 - i * 0.034, b = 0.2 + i * 0.068; r.t(0.0035, 0.0035, Math.max(0.1, 1.02 - i * 0.022 - b), '#FFF4D0', x, b, 0, undefined, 5); } r.b(0.05, MERAH, 0.2, 1.12, 0); },
    helm: (r) => { r.b(0.2, '#F4ECDC', 0, 0.2, 0, [1, 1, 1.05]).k(0.4, 0.03, 0.44, H, 0, 0.1, 0.03, 0.015).t(0.06, 0.07, 0.06, H, 0, 0.27, 0.17, [Math.PI / 2, 0, 0], 16).b(0.05, '#FFE9A0', 0, 0.3, 0.235, [1, 1, 0.5]).k(0.05, 0.03, 0.4, MERAH, 0, 0.385, 0, 0.012); },
};

const kakiMeja = (r, x, z, t, w = TUA) => { [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([a, b]) => bubut(r, [[0, 0], [0.045, 0], [0.055, 0.05], [0.03, 0.12], [0.05, t * 0.5], [0.032, t * 0.75], [0.05, t * 0.92], [0.05, t], [0, t]], w, a * x, 0, b * z, undefined, undefined, 12)); };
const PERABOT = {
    // Empat perabot ini sengaja berkolong lega: kurir mini bisa masuk (KurirPeta::KOLONG)
    mejatulis: (r) => { r.k(1.5, 0.06, 0.7, KAYU, 0, 0.74, 0, 0.022).k(1.36, 0.12, 0.58, TUA, 0, 0.62, 0, 0.012); [-0.44, 0, 0.44].forEach((x) => r.k(0.4, 0.09, 0.02, '#9E6B40', x, 0.635, 0.295, 0.008).b(0.02, EMAS, x, 0.68, 0.315)); kakiMeja(r, 0.66, 0.27, 0.62); r.k(0.62, 0.004, 0.42, '#2F5D4A', 0, 0.8, 0.04, 0.001).t(0.035, 0.045, 0.06, H, -0.6, 0.8, -0.22, undefined, 12); lempeng(r, [[0, 0], [0.03, 0.12], [0.025, 0.24], [0, 0.29], [-0.012, 0.14]], 0.006, P, -0.6, 0.84, -0.22, [0, 0, -0.3]); ['#B5303A', '#2F6F9E', '#C98B2A'].forEach((w, i) => r.k(0.24, 0.04, 0.17, w, 0.58, 0.8 + i * 0.041, -0.2, 0.008, [0, i * 0.25 - 0.2, 0])); },
    mejapanjang: (r) => { [-0.27, 0, 0.27].forEach((z, i) => r.k(2, 0.06, 0.26, ['#A9713F', '#9E6B40', '#B07A48'][i], 0, 0.74, z, 0.014)); r.k(1.84, 0.09, 0.05, TUA, 0, 0.65, 0.33, 0.012).k(1.84, 0.09, 0.05, TUA, 0, 0.65, -0.33, 0.012); [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([x, z]) => r.k(0.1, 0.74, 0.1, TUA, x * 0.9, 0, z * 0.32, 0.018)); [-0.6, -0.2, 0.2, 0.6].forEach((x) => [-0.27, 0.27].forEach((z) => r.b(0.013, BESI, x, 0.802, z, [1, 0.4, 1]))); [-1, 1].forEach((s) => r.k(0.06, 0.06, 0.62, TUA, s * 0.9, 0.2, 0, 0.012)); },
    ranjang: (r) => { // ranjang pasien berkaki tinggi
        r.k(2.12, 0.035, 0.9, '#C9D2DA', 0, 0.47, 0, 0.012).k(2.02, 0.075, 0.84, '#F4F8F8', 0, 0.505, 0, 0.035).k(1.24, 0.03, 0.9, '#8CC7C0', 0.36, 0.56, 0, 0.014).k(0.16, 0.034, 0.91, '#F4F8F8', -0.24, 0.56, 0, 0.014); r.tambah(new THREE.SphereGeometry(0.2, 16, 10), '#FFFFFF', -0.76, 0.6, 0, undefined, [0.85, 0.32, 1.45]);
        [-1.07, 1.07].forEach((x, i) => { const t = i ? 0.8 : 0.98; [-0.42, 0.42].forEach((z) => r.t(0.02, 0.02, t - 0.06, '#8E99A5', x, 0.06, z, undefined, 10).t(0.055, 0.055, 0.035, H, x, 0.04, z, [Math.PI / 2, 0, 0], 14)); r.t(0.02, 0.02, 0.84, '#8E99A5', x, t - 0.42, 0, [Math.PI / 2, 0, 0], 10); [-0.21, 0, 0.21].forEach((z) => r.t(0.011, 0.011, t - 0.5, '#8E99A5', x, 0.5, z, undefined, 8)); }); r.k(0.02, 0.2, 0.26, P, 1.1, 0.58, 0, 0.006).k(0.024, 0.1, 0.2, '#D9484D', 1.1, 0.63, 0, 0.004);
    },
    ranjangbesar: (r) => { // ranjang kayu tua
        r.k(2.1, 0.09, 1.24, TUA, 0, 0.47, 0, 0.02).k(2.02, 0.09, 1.16, P, 0, 0.54, 0, 0.04).k(1.42, 0.05, 1.27, '#7A2636', 0.3, 0.59, 0, 0.022).k(0.2, 0.055, 1.275, '#E8D3A0', -0.4, 0.59, 0, 0.024); [-0.3, 0.3].forEach((z) => r.tambah(new THREE.SphereGeometry(0.24, 18, 12), '#FFFFFF', -0.74, 0.68, z, [0, 0, 0.12], [0.85, 0.38, 1.05]));
        [-1, 1].forEach((x) => [-1, 1].forEach((z) => bubut(r, [[0, 0], [0.05, 0], [0.065, 0.06], [0.035, 0.14], [0.06, 0.34], [0.06, 0.62], [0.035, 0.7], [0.055, x < 0 ? 1.25 : 0.82], [0.075, x < 0 ? 1.31 : 0.88], [0, x < 0 ? 1.38 : 0.95]], TUA, x * 1.03, 0, z * 0.58, undefined, undefined, 14)));
        r.k(0.06, 0.62, 1.1, KAYU, -1.03, 0.56, 0, 0.025).k(0.05, 0.2, 1.1, KAYU, 1.03, 0.56, 0, 0.02).b(0.09, EMAS, -0.99, 0.98, 0, [0.4, 1, 1.6]); for (let i = 0; i < 9; i++) [-1, 1].forEach((s) => r.b(0.022, '#E8D3A0', -0.3 + i * 0.16, 0.585, s * 0.64));
    },
    mejamakan: (r) => { r.k(2.2, 0.07, 1.1, KAYU, 0, 0.71, 0, 0.03).k(2, 0.09, 0.9, TUA, 0, 0.62, 0, 0.01).k(0.62, 0.006, 1.12, '#8E2F3C', 0, 0.779, 0, 0.002).k(0.62, 0.22, 0.008, '#8E2F3C', 0, 0.56, 0.556, 0.002).k(0.62, 0.22, 0.008, '#8E2F3C', 0, 0.56, -0.556, 0.002); [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([x, z]) => bubut(r, [[0, 0], [0.05, 0], [0.07, 0.08], [0.035, 0.2], [0.06, 0.4], [0.05, 0.63], [0, 0.63]], TUA, x * 0.92, 0, z * 0.4)); },
    perapian: (r) => { r.k(1.7, 1.06, 0.5, '#7A4A3C', 0, 0, -0.03, 0.02).k(1.9, 0.12, 0.6, P, 0, 1.08, 0, 0.03).k(1.78, 0.06, 0.54, '#D9CDB4', 0, 1.03, 0, 0.02).k(0.84, 0.66, 0.06, '#140E0C', 0, 0.06, 0.21, 0.02).k(1.08, 0.12, 0.1, P, 0, 0.72, 0.22, 0.02); [-1, 1].forEach((s) => r.k(0.14, 0.76, 0.1, P, s * 0.49, 0, 0.22, 0.02)); for (let y = 0; y < 6; y++) for (let x = 0; x < 2; x++) [-1, 1].forEach((s) => r.k(0.13, 0.1, 0.02, y % 2 ? '#93594A' : '#844F42', s * (0.63 + x * 0.14), 0.08 + y * 0.155, 0.22, 0.008)); [-0.14, 0.02, 0.16].forEach((x, i) => r.t(0.045, 0.045, 0.42, TUA, x * 0.5, -0.09 + (i % 2) * 0.07, 0.23, [0, 0.3 * i, -Math.PI / 2], 10)); r.b(0.09, '#FF8A3C', -0.05, 0.2, 0.24, [1, 1.3, 0.4]).b(0.05, '#FFD25E', 0.02, 0.2, 0.26, [1, 1.6, 0.4]); },
    jamtua: (r) => { r.k(0.58, 0.28, 0.42, TUA, 0, 0, 0, 0.025).k(0.42, 1.1, 0.32, KAYU, 0, 0.28, 0, 0.015).k(0.28, 0.86, 0.02, '#1B1512', 0, 0.38, 0.16, 0.01).k(0.56, 0.5, 0.42, KAYU, 0, 1.38, 0, 0.03).t(0.19, 0.19, 0.03, P, 0, 1.62, 0.21, [Math.PI / 2, 0, 0], 28).c(0.19, 0.02, EMAS, 0, 1.635, 0.225, [0, 0, 0]).k(0.012, 0.12, 0.01, H, 0, 1.635, 0.235, 0.003).k(0.09, 0.012, 0.01, H, 0.04, 1.63, 0.235, 0.003).k(0.02, 0.5, 0.012, EMAS, 0.02, 0.62, 0.175, 0.004).b(0.07, EMAS, 0.02, 0.6, 0.18, [1, 1, 0.3]); lempeng(r, [[-0.3, 0], [0.3, 0], [0.2, 0.14], [0, 0.22], [-0.2, 0.14]], 0.3, TUA, 0, 1.88, -0.15); },
    lemari: (r) => { r.k(1.5, 1.86, 0.6, KAYU, 0, 0.1, 0, 0.03).k(1.58, 0.09, 0.66, TUA, 0, 1.94, 0, 0.03).k(1.5, 0.1, 0.62, TUA, 0, 0, 0, 0.02).k(0.015, 1.7, 0.02, '#26170E', 0, 0.16, 0.3, 0.004); [-1, 1].forEach((s) => { r.k(0.56, 0.72, 0.025, '#9E6B40', s * 0.365, 1.1, 0.302, 0.02).k(0.56, 0.7, 0.025, '#9E6B40', s * 0.365, 0.24, 0.302, 0.02).b(0.026, EMAS, s * 0.055, 1, 0.33); }); r.b(0.09, EMAS, 0, 2.02, 0.28, [1.8, 0.7, 0.5]); },
    nakas: (r) => { r.k(0.56, 0.42, 0.44, KAYU, 0, 0.13, 0, 0.02).k(0.62, 0.05, 0.5, TUA, 0, 0.55, 0, 0.02); [0.17, 0.36].forEach((y) => r.k(0.46, 0.15, 0.02, '#9E6B40', 0, y, 0.22, 0.01).b(0.02, EMAS, 0, y + 0.075, 0.24)); [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([x, z]) => r.t(0.03, 0.02, 0.14, TUA, x * 0.23, 0, z * 0.17, undefined, 8)); },
    alas: (r) => { r.k(0.8, 0.1, 0.8, '#CFC8BA', 0, 0, 0, 0.02).k(0.62, 0.72, 0.62, '#E8E2D4', 0, 0.1, 0, 0.02).k(0.78, 0.08, 0.78, '#CFC8BA', 0, 0.82, 0, 0.02).k(0.3, 0.12, 0.02, EMAS, 0, 0.5, 0.31, 0.006); keliling(4, (a) => r.k(0.44, 0.5, 0.012, '#D9D2C2', Math.sin(a) * 0.312, 0.2, Math.cos(a) * 0.312, 0.005, [0, a, 0])); },
    etalase: (r) => { r.k(1.8, 0.5, 0.7, '#5A3A28', 0, 0, 0, 0.02).k(1.7, 0.06, 0.6, '#7A1F3D', 0, 0.5, 0, 0.02).k(1.8, 0.03, 0.7, KACA, 0, 0.92, 0, 0.006); [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([x, z]) => r.k(0.035, 0.45, 0.035, EMAS, x * 0.88, 0.5, z * 0.33, 0.006)); r.k(1.76, 0.03, 0.03, EMAS, 0, 0.9, 0.335, 0.005); [-0.5, 0, 0.5].forEach((x, i) => r.b(0.07, ['#D6B45C', '#8FA3B8', '#B07A4A'][i], x, 0.62, 0.05, [1.3, 0.8, 1])); },
    troli: (r) => { [0.24, 0.79].forEach((y) => r.k(0.88, 0.03, 0.53, '#C9D2DA', 0, y, 0, 0.012)); [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([x, z]) => r.t(0.014, 0.014, 0.72, '#8E99A5', x * 0.41, 0.08, z * 0.23, undefined, 8).b(0.045, H, x * 0.41, 0.045, z * 0.23)); r.k(0.03, 0.03, 0.5, '#8E99A5', 0.47, 0.88, 0, 0.012).t(0.05, 0.05, 0.16, '#7CCFC4', -0.2, 0.27, 0.05).t(0.045, 0.045, 0.12, '#F2A0A0', 0, 0.27, -0.08).k(0.2, 0.07, 0.14, P, 0.22, 0.27, 0.02, 0.01); },
    mobil: (r) => { // mobil boks kurir
        r.k(2.75, 1.32, 1.8, '#F5B700', -0.78, 0.46, 0, 0.09).k(2.5, 0.2, 1.84, '#2A1E3F', -0.78, 0.86, 0, 0.03).k(1.3, 0.78, 1.7, '#F5B700', 1.22, 0.4, 0, 0.12).k(0.98, 0.66, 1.58, '#F5B700', 1.06, 1.12, 0, 0.14).k(0.05, 0.46, 1.36, '#8FC4DE', 1.545, 1.22, 0, 0.02, [0, 0, 0.12]).k(0.6, 0.42, 1.62, '#8FC4DE', 1.12, 1.22, 0, 0.04).k(4.3, 0.14, 1.7, H, -0.05, 0.3, 0, 0.04).k(0.1, 0.18, 1.74, H, 2.13, 0.32, 0, 0.04);
        [-1.4, 1.25].forEach((x) => [-1, 1].forEach((z) => r.t(0.31, 0.31, 0.2, '#1C1D26', x, 0.21, z * 0.82, [Math.PI / 2, 0, 0], 24).t(0.16, 0.16, 0.22, '#C9D2DA', x, 0.2, z * 0.82, [Math.PI / 2, 0, 0], 16))); [-1, 1].forEach((z) => r.b(0.12, '#FFF3C4', 1.87, 0.72, z * 0.62, [0.5, 1, 1]).k(0.06, 0.16, 0.12, MERAH, -2.15, 0.6, z * 0.78, 0.02));
        r.k(0.62, 0.62, 0.02, P, -0.78, 0.68, -0.925, 0.03).k(0.4, 0.34, 0.03, '#C08A4E', -0.78, 0.8, -0.93, 0.02).k(0.06, 0.34, 0.035, '#E8CF9C', -0.78, 0.8, -0.932, 0.004); // logo paket, menghadap rumah
    },
};
const simpan = {};
export const buat = (kunci, f) => (simpan[kunci] ??= (() => { const r = new Rakit(); f(r); return r.jadi(); })());
/** Perabot dipaskan persis ke kotak tabrakannya. */
export function perabot([jenis, x1, z1, x2, z2, tinggi, putar], bahan) {
    const f = PERABOT[jenis] ?? KAPAL[jenis]?.[2] ?? KANTOR[jenis], g = buat(`p-${jenis}`, f), m = new THREE.Mesh(g, bahan), q = new THREE.Group();
    g.computeBoundingBox();
    const b = g.boundingBox, l = putar % 2 ? z2 - z1 : x2 - x1, d = putar % 2 ? x2 - x1 : z2 - z1, sx = l / (b.max.x - b.min.x), sz = d / (b.max.z - b.min.z);
    m.scale.set(sx, KAPAL[jenis] || KANTOR[jenis] ? THREE.MathUtils.clamp(tinggi / b.max.y, 0.75, 1.25) : 1, sz); m.position.set(-(b.min.x + b.max.x) / 2 * sx, 0, -(b.min.z + b.max.z) / 2 * sz);
    q.add(m); q.position.set((x1 + x2) / 2, 0, (z1 + z2) / 2); q.rotation.y = putar * Math.PI / 2; m.castShadow = m.receiveShadow = true;
    return q;
}

export const gerobak = () => buat('gerobak', (r) => {
    r.k(1, 0.06, 1.4, KAYU, 0, 0.36, 0, 0.02); for (let i = 0; i < 5; i++) r.k(0.18, 0.012, 1.38, i % 2 ? '#9E6B40' : '#8F5E37', -0.39 + i * 0.195, 0.415, 0, 0.003);
    [-1, 1].forEach((s) => { [0.5, 0.66].forEach((y) => r.k(0.04, 0.07, 1.4, '#F5B700', s * 0.49, y, 0, 0.012).k(0.98, 0.07, 0.04, '#F5B700', 0, y, s * 0.69, 0.012)); [-1, 1].forEach((z) => r.k(0.06, 0.36, 0.06, BESI, s * 0.48, 0.4, z * 0.67, 0.015).t(0.13, 0.13, 0.08, H, s * 0.42, 0.09, z * 0.5, [0, 0, Math.PI / 2], 18).t(0.05, 0.05, 0.1, EMAS, s * 0.42, 0.08, z * 0.5, [0, 0, Math.PI / 2], 10)); r.k(0.045, 0.5, 0.045, BESI, s * 0.36, 0.62, 0.78, 0.015, [0.35, 0, 0]); });
    r.t(0.028, 0.028, 0.8, H, 0, 0.68, 0.87, [0, 0, -Math.PI / 2], 12);
});

// ---------------------------------------------------------------- kurir (pemain)
export const badanKurir = (w) => (r) => { // titik nol di pinggul
    bubut(r, [[0, -0.12], [0.235, -0.13], [0.245, -0.1], [0.225, 0], [0.215, 0.12], [0.225, 0.3], [0.2, 0.42], [0.12, 0.48], [0, 0.5]], w, 0, 0, 0, undefined, [1, 1, 0.86], 24);
    [0.06, 0.24].forEach((y) => r.tambah(new THREE.TorusGeometry(0.222, 0.022, 6, 24), '#F2F7C8', 0, y, 0, [Math.PI / 2, 0, 0], [1, 1, 0.87])); [-1, 1].forEach((s) => r.k(0.05, 0.34, 0.03, '#F2F7C8', s * 0.11, 0.1, 0.17, 0.01, [-0.06, 0, 0]));
    r.k(0.34, 0.36, 0.22, '#C08A4E', 0, 0.04, -0.28, 0.02).k(0.07, 0.365, 0.225, '#E8CF9C', 0, 0.04, -0.281, 0.006).k(0.345, 0.04, 0.225, '#A5713B', 0, 0.2, -0.281, 0.006); // paket di punggung
    r.tambah(new THREE.TorusGeometry(0.12, 0.04, 8, 20), H, 0, 0.455, 0, [Math.PI / 2 - 0.1, 0, 0]);
};
export const kepalaKurir = (w) => (r) => {
    r.b(0.3, w, 0, 0, -0.02, [1, 1.02, 0.95]).c(0.285, 0.028, H, 0, -0.01, 0.13, [0, 0, 0]);
    r.tambah(new THREE.SphereGeometry(0.335, RINGAN ? 14 : 24, 10, 0, TAU, 0, Math.PI / 2), w, 0, 0.06, -0.03, [-0.22, 0, 0], [1, 0.9, 1.02]).tambah(new THREE.TorusGeometry(0.335, 0.022, 6, 28), P, 0, 0.06, -0.03, [Math.PI / 2 - 0.22, 0, 0]).k(0.07, 0.03, 0.5, P, 0, 0.32, -0.08, 0.014, [-0.22, 0, 0]);
    r.t(0.06, 0.07, 0.07, H, 0, 0.19, 0.27, [Math.PI / 2 - 0.1, 0, 0], 16).t(0.05, 0.05, 0.075, '#FFF3C4', 0, 0.19, 0.275, [Math.PI / 2 - 0.1, 0, 0], 16);
};

// ---------------------------------------------------------------- hantu: tiap bagian terpisah biar bisa bergerak
export const HANTU = {
    kuping: { // gempal, nggak punya mata, telinganya sebesar badan
        badan: (r) => { r.b(0.5, '#8C7BA6', 0, 0.78, 0, [1, 1.15, 0.92]).b(0.36, '#A796BF', 0, 0.62, 0.17, [1, 1, 0.8]).k(0.5, 0.05, 0.12, '#3A2A48', 0, 0.86, 0.4, 0.02).b(0.075, '#7A6A94', 0, 1, 0.45, [1.2, 0.8, 1]); [-0.18, -0.06, 0.06, 0.18].forEach((x) => r.tambah(new THREE.ConeGeometry(0.03, 0.09, 5), P, x, 0.865, 0.46, [Math.PI, 0, 0])); [-1, 1].forEach((s) => { r.k(0.17, 0.018, 0.03, '#5E4F78', s * 0.17, 1.1, 0.41, 0.006, [0, 0, s * -0.25]); kapsul(r, 0.085, 0.34, '#8C7BA6', s * 0.5, 0.66, 0.12, [-0.5, 0, s * 0.35]); r.b(0.1, '#A796BF', s * 0.57, 0.46, 0.24); }); for (let i = 0; i < 5; i++) kapsul(r, 0.007, 0.13, '#3A2A48', (i - 2) * 0.05, 1.38, 0, [0, 0, (2 - i) * 0.25]); },
        telinga: (r) => { r.b(0.42, '#8C7BA6', 0.3, 0.16, 0, [0.95, 1.2, 0.16]).b(0.32, '#D7A6B8', 0.3, 0.14, 0.05, [0.85, 1.15, 0.12]).b(0.12, '#B77F96', 0.16, 0.05, 0.09, [0.8, 1.2, 0.3]); },
        kaki: (r) => { r.t(0.11, 0.13, 0.26, '#7A6A94', 0, 0, 0).b(0.15, '#7A6A94', 0, 0.05, 0.07, [1, 0.5, 1.4]); },
    },
    manekin: { // boneka etalase bersendi, wajahnya kancing
        badan: (r) => { bubut(r, [[0, 0], [0.17, 0], [0.19, 0.08], [0.12, 0.26], [0.13, 0.4], [0.2, 0.58], [0.17, 0.68], [0.06, 0.74], [0.055, 0.8], [0, 0.8]], '#E9D9C3', 0, 0.86, 0, undefined, [1, 1, 0.72]); r.k(0.3, 0.02, 0.24, '#9C8468', 0, 1.13, 0, 0.008).k(0.012, 0.42, 0.012, '#9C8468', 0, 1.16, 0.125, 0.003); lempeng(r, [[-0.03, 0], [0.03, 0], [0.06, 0.3], [0, 0.36], [-0.06, 0.3]], 0.015, MERAH, 0, 1.2, 0.13); },
        kepala: (r) => { r.b(0.17, '#F2E5D2', 0, 0.16, 0, [0.88, 1.2, 0.95]); [-1, 1].forEach((s) => r.t(0.035, 0.035, 0.02, H, s * 0.062, 0.18, 0.15, [Math.PI / 2, 0, 0], 14).b(0.006, P, s * 0.055, 0.19, 0.172).b(0.006, P, s * 0.07, 0.19, 0.172)); for (let i = -3; i < 4; i++) r.k(0.005, 0.026, 0.01, MERAH, i * 0.022, 0.05 + Math.abs(i) * 0.012, 0.15 - Math.abs(i) * 0.008, 0.001); r.c(0.075, 0.004, MERAH, 0, 0.13, 0.142, [0.12, 0, Math.PI], Math.PI); bubut(r, [[0.15, 0], [0.24, 0], [0.24, 0.012], [0.15, 0.02], [0.14, 0.15], [0, 0.16]], '#5B2A3C', 0, 0.28, -0.01); r.tambah(new THREE.TorusGeometry(0.146, 0.014, 6, 22), EMAS, 0, 0.32, -0.01, [Math.PI / 2, 0, 0]); },
        lengan: (r) => { r.b(0.06, '#9C8468', 0, 0, 0); kapsul(r, 0.045, 0.24, '#E9D9C3', 0, -0.17, 0); r.b(0.05, '#9C8468', 0, -0.33, 0); kapsul(r, 0.038, 0.24, '#E9D9C3', 0, -0.49, 0); [-0.03, -0.01, 0.01, 0.03].forEach((x) => kapsul(r, 0.009, 0.09, '#E9D9C3', x, -0.7, 0)); },
        kaki: (r) => { r.b(0.075, '#9C8468', 0, 0, 0); kapsul(r, 0.065, 0.28, '#E9D9C3', 0, -0.2, 0); r.b(0.06, '#9C8468', 0, -0.41, 0); kapsul(r, 0.05, 0.28, '#E9D9C3', 0, -0.6, 0); r.k(0.09, 0.05, 0.2, H, 0, -0.86, 0.04, 0.02); },
    },
    tuyul: { // bocah iseng bercelana kolor, bawa karung
        badan: (r) => { r.b(0.19, '#A9C98C', 0, 0.42, 0, [1, 1.1, 0.9]).b(0.2, P, 0, 0.3, 0, [1.02, 0.6, 0.95]).c(0.17, 0.014, MERAH, 0, 0.37, 0).b(0.012, '#7E9B6A', 0, 0.44, 0.172); },
        kepala: (r) => { r.b(0.25, '#B9D69C', 0, 0.2, 0, [1.05, 1, 0.98]); [-1, 1].forEach((s) => r.b(0.068, '#FFF8E0', s * 0.095, 0.22, 0.2, [1, 1.1, 0.6]).b(0.034, MERAH, s * 0.088, 0.215, 0.24, [1, 1, 0.5]).b(0.014, H, s * 0.088, 0.215, 0.256).k(0.12, 0.025, 0.04, '#7E9B6A', s * 0.1, 0.285, 0.2, 0.01, [0, 0, s * 0.3]).tambah(new THREE.ConeGeometry(0.06, 0.2, 8), '#A9C98C', s * 0.29, 0.22, 0, [0, 0, s * -1.25], [1, 1, 0.5])); r.k(0.2, 0.055, 0.04, '#3A2A28', 0, 0.075, 0.215, 0.02); [-0.05, 0.02, 0.07].forEach((x) => r.k(0.025, 0.028, 0.02, P, x, 0.1, 0.235, 0.005)); kapsul(r, 0.012, 0.07, H, 0, 0.48, 0, [0, 0, 0.4]); },
        lengan: (r) => { kapsul(r, 0.035, 0.16, '#A9C98C', 0, -0.1, 0); r.b(0.045, '#B9D69C', 0, -0.22, 0); },
        kaki: (r) => { kapsul(r, 0.045, 0.1, '#A9C98C', 0, -0.07, 0); r.b(0.06, '#B9D69C', 0, -0.17, 0.03, [0.9, 0.6, 1.4]); },
    },
    lentera: { // jangkung bermantel, kepalanya lentera menyala
        badan: (r) => { bubut(r, [[0, 0.16], [0.34, 0.12], [0.36, 0.16], [0.25, 0.7], [0.19, 1.15], [0.25, 1.52], [0.21, 1.66], [0.07, 1.74], [0.05, 1.86], [0, 1.86]], '#23202E', 0, 0, 0, undefined, [1, 1, 0.75]); [-1, 1].forEach((s) => { lempeng(r, [[0, 0], [s * 0.16, 0.3], [s * 0.1, 0.5], [0, 0.42]], 0.02, '#3A3548', s * 0.015, 1.18, 0.15, [-0.1, 0, 0]); }); [0.6, 0.8, 1, 1.2].forEach((y) => r.b(0.02, EMAS, 0, y, 0.205 - (y - 0.6) * 0.05)); r.k(0.2, 0.05, 0.05, MERAH, 0, 1.66, 0.13, 0.02); keliling(9, (a) => r.tambah(new THREE.ConeGeometry(0.09, 0.22, 4), '#1A1822', Math.sin(a) * 0.3, 0.08, Math.cos(a) * 0.22, [Math.PI, a, 0], [1, 1, 0.4])); },
        kepala: (r) => { bubut(r, [[0, 0], [0.13, 0], [0.16, 0.03], [0.14, 0.05], [0, 0.05]], '#1C1D26'); bubut(r, [[0.14, 0], [0.09, 0.07], [0.05, 0.09], [0, 0.1]], '#1C1D26', 0, 0.38, 0); keliling(6, (a) => r.k(0.018, 0.35, 0.018, '#1C1D26', Math.sin(a) * 0.14, 0.04, Math.cos(a) * 0.14, 0.005)); r.c(0.05, 0.012, '#1C1D26', 0, 0.52, 0, [0, 0, 0]); },
        api: (r) => { r.b(0.12, '#FFB53C', 0, 0.21, 0, [0.95, 1.25, 0.95]); }, mata: (r) => { [-1, 1].forEach((s) => r.b(0.028, '#5B1408', s * 0.05, 0.24, 0.112, [0.8, 1.3, 0.5])); r.k(0.09, 0.02, 0.02, '#5B1408', 0, 0.14, 0.11, 0.006); },
        lengan: (r) => { kapsul(r, 0.055, 0.5, '#23202E', 0, -0.28, 0); kapsul(r, 0.04, 0.46, '#23202E', 0, -0.78, 0.02); r.b(0.055, P, 0, -1.06, 0.03); [-0.035, -0.012, 0.012, 0.035].forEach((x) => kapsul(r, 0.01, 0.16, P, x, -1.18, 0.04, [-0.15, 0, 0])); },
    },
};

// ---------------------------------------------------------------- bangunan
const TEMA = {
    1: { langit: '#101427', tembok: '#A8785A', bawah: '#5B3A26', lis: '#3B2415', corak: '#8F6248', lantai: '#A47A52', atap: '#3A2B24', karpet: '#7A2636' },
    2: { langit: '#0E1524', tembok: '#8D98A6', bawah: '#5F6B7B', lis: '#D9C38A', corak: '#7F8A99', lantai: '#B9B4AC', atap: '#3A424E', karpet: '#3C2A5E' },
    3: { langit: '#0B1A1C', tembok: '#A9C0B6', bawah: '#6F9A90', lis: '#E4EDE8', corak: '#9DB5AB', lantai: '#A9BDB6', atap: '#43524E', karpet: null },
};
const temboknya = (T, malam) => tekstur(256, 256, (g) => {
    g.fillStyle = T.tembok; g.fillRect(0, 0, 256, 256);
    g.fillStyle = T.corak;
    if (malam === 1) for (let i = 0; i < 4; i++) for (let j = 0; j < 3; j++) { const x = i * 64 + 32 + (j % 2 ? 32 : 0), y = j * 54 + 24; [0, 256].forEach((o) => { g.beginPath(); g.ellipse(x - o, y, 9, 17, 0, 0, 7); g.fill(); g.beginPath(); g.ellipse(x - o - 14, y + 7, 5, 9, 0.7, 0, 7); g.ellipse(x - o + 14, y + 7, 5, 9, -0.7, 0, 7); g.fill(); }); }
    else if (malam === 2) for (let i = 0; i < 40; i++) { g.globalAlpha = 0.35; g.fillRect((i * 83) % 256, (i * 47) % 170, 26, 5); }
    else for (let y = 0; y < 160; y += 26) g.fillRect(0, y, 256, 2);
    g.globalAlpha = 1; g.fillStyle = T.bawah; g.fillRect(0, 164, 256, 92);
    if (malam === 3) { g.fillStyle = 'rgba(255,255,255,.22)'; for (let i = 0; i < 8; i++) g.fillRect(i * 32, 164, 2, 92); for (let i = 0; i < 3; i++) g.fillRect(0, 164 + i * 31, 256, 2); }
    else for (let i = 0; i < 4; i++) { g.strokeStyle = 'rgba(0,0,0,.35)'; g.lineWidth = 3; g.strokeRect(i * 64 + 9, 180, 46, 52); g.strokeStyle = 'rgba(255,255,255,.14)'; g.strokeRect(i * 64 + 12, 183, 46, 52); }
    g.fillStyle = T.lis; g.fillRect(0, 158, 256, 9); g.fillRect(0, 242, 256, 14); g.fillRect(0, 0, 256, 10);
    const b = g.createLinearGradient(0, 0, 0, 256); b.addColorStop(0, 'rgba(0,0,0,.45)'); b.addColorStop(0.3, 'rgba(0,0,0,0)'); b.addColorStop(0.8, 'rgba(0,0,0,0)'); b.addColorStop(1, 'rgba(0,0,0,.5)'); g.fillStyle = b; g.fillRect(0, 0, 256, 256);
    g.strokeStyle = 'rgba(0,0,0,.3)'; g.lineWidth = 1.5; [[40, 20], [180, 60]].forEach(([x, y]) => { g.beginPath(); g.moveTo(x, y); g.lineTo(x + 12, y + 22); g.lineTo(x + 4, y + 38); g.lineTo(x + 16, y + 60); g.stroke(); });
}, true);
const ubin = (a, b) => tekstur(256, 256, (g) => { [[0, 0], [1, 1]].forEach(([x, y]) => { g.fillStyle = a; g.fillRect(x * 128, y * 128, 128, 128); g.fillStyle = b; g.fillRect((1 - x) * 128, y * 128, 128, 128); }); g.strokeStyle = 'rgba(0,0,0,.28)'; g.lineWidth = 3; g.strokeRect(0, 0, 128, 128); g.strokeRect(128, 128, 128, 128); g.strokeStyle = 'rgba(255,255,255,.12)'; for (let i = 0; i < 7; i++) { g.beginPath(); g.moveTo((i * 71) % 256, 0); g.bezierCurveTo((i * 90) % 256, 80, (i * 40) % 256, 160, (i * 110) % 256, 256); g.stroke(); } }, true);

export function bangunan(scene, cfg, bahan) {
    const T = TEMA[cfg.malam], K = cfg.K, TINGGI = cfg.tinggi, lampu = [];
    scene.background = new THREE.Color(T.langit); scene.fog = new THREE.Fog(T.langit, 5, 24);
    const sel = Object.values(cfg.sel), kotakDi = (x, z) => cfg.sel[`${Math.round(x / K)},${Math.round(z / K)}`];
    const mat = (map, warna = '#FFFFFF', kasar = 0.85) => new THREE.MeshStandardMaterial({ map, color: warna, roughness: kasar, metalness: 0 });

    // Tembok: satu mesh, uv-nya ikut panjang tembok
    const pos = [], nor = [], uv = [], muka = (a, b, c, d, n, u1, u2, v1 = 0, v2 = 1) => { [[a, u1, v1], [b, u2, v1], [c, u2, v2], [a, u1, v1], [c, u2, v2], [d, u1, v2]].forEach(([p, u, v]) => { pos.push(...p); uv.push(u, v); nor.push(...n); }); };
    const balok = ([x1, z1, x2, z2], b, t) => {
        const v1 = b / TINGGI, v2 = t / TINGGI, s = 1 / 2.4;
        muka([x1, b, z2], [x2, b, z2], [x2, t, z2], [x1, t, z2], [0, 0, 1], x1 * s, x2 * s, v1, v2); muka([x2, b, z1], [x1, b, z1], [x1, t, z1], [x2, t, z1], [0, 0, -1], -x2 * s, -x1 * s, v1, v2);
        muka([x2, b, z2], [x2, b, z1], [x2, t, z1], [x2, t, z2], [1, 0, 0], -z2 * s, -z1 * s, v1, v2); muka([x1, b, z1], [x1, b, z2], [x1, t, z2], [x1, t, z1], [-1, 0, 0], z1 * s, z2 * s, v1, v2);
        if (b > 0) muka([x1, b, z1], [x2, b, z1], [x2, b, z2], [x1, b, z2], [0, -1, 0], 0, 0.1, 0.02, 0.04);
    };
    cfg.tembok.forEach((k) => balok(k, 0, TINGGI));
    const kusen = new Rakit();
    Object.entries(cfg.pintu).forEach(([k, l]) => {
        const [a, b] = k.slice(0, -1).split(',').map(Number), datar = k.endsWith('x'), x = a * K + (datar ? K / 2 : 0), z = b * K + (datar ? 0 : K / 2), t = 2.3;
        balok(datar ? [x - 0.1, z - l, x + 0.1, z + l] : [x - l, z - 0.1, x + l, z + 0.1], t, TINGGI);
        [-1, 1].forEach((s) => (datar ? kusen.k(0.28, t, 0.12, T.lis, x, 0, z + s * (l + 0.02), 0.02) : kusen.k(0.12, t, 0.28, T.lis, x + s * (l + 0.02), 0, z, 0.02)));
        datar ? kusen.k(0.28, 0.12, l * 2 + 0.26, T.lis, x, t - 0.05, z, 0.02) : kusen.k(l * 2 + 0.26, 0.12, 0.28, T.lis, x, t - 0.05, z, 0.02);
    });
    const g = new THREE.BufferGeometry(); [['position', pos, 3], ['normal', nor, 3], ['uv', uv, 2]].forEach(([n, d, u]) => g.setAttribute(n, new THREE.Float32BufferAttribute(d, u)));
    const tembok = new THREE.Mesh(g, mat(temboknya(T, cfg.malam))); tembok.castShadow = tembok.receiveShadow = true; scene.add(tembok);
    const bidang = (x, z, w, d, y, m, ulang, hadapBawah) => { const q = new THREE.PlaneGeometry(w, d), a = q.attributes.uv; for (let i = 0; i < a.count; i++) a.setXY(i, a.getX(i) * w * ulang, a.getY(i) * d * ulang); q.rotateX(hadapBawah ? Math.PI / 2 : -Math.PI / 2); const p = new THREE.Mesh(q, m); p.position.set(x, y, z); p.receiveShadow = true; scene.add(p); return p; };
    const lantai = mat(cfg.malam === 1 ? papanKayu() : cfg.malam === 2 ? ubin('#E9E4DA', '#6E7480') : ubin('#DDEAE4', '#C6D8D0'), T.lantai, cfg.malam === 2 ? 0.35 : 0.7), atap = mat(null, T.atap), tanah = mat(tekstur(256, 256, (c) => { c.fillStyle = '#3E4A3A'; c.fillRect(0, 0, 256, 256); for (let i = 0; i < 500; i++) { c.fillStyle = ['#4B5A44', '#35402F', '#57664B'][i % 3]; c.fillRect((i * 97) % 256, (i * 61) % 256, 3, 7); } }, true), '#8FA08A', 1);
    const hias = new Rakit(), nyala = new Rakit();
    sel.forEach((s, i) => {
        const x = s.x * K, z = s.z * K;
        if (s.j === 'mobil') {
            bidang(x, z, K, K, 0, tanah, 0.4);
            for (let q = 0; q < 7; q++) hias.tambah(new THREE.CylinderGeometry(0.34, 0.38, 0.05, 9), q % 2 ? '#8C8F98' : '#7A7E88', x + (q % 2 ? 0.25 : -0.2), 0.02, z - 3.6 + q * 0.72, [0, q, 0], [1.2, 1, 0.8]);
            [-1, 1].forEach((m) => { hias.t(0.05, 0.07, 1.9, H, x + m * 2, 0, z - 3.2).k(0.24, 0.3, 0.24, H, x + m * 2, 1.9, z - 3.2, 0.03); nyala.k(0.17, 0.22, 0.25, '#FFD98A', x + m * 2, 1.94, z - 3.2, 0.03); }); lampu.push([x, 2.1, z - 2.6, '#FFC98A', 9]);
            return;
        }
        bidang(x, z, K, K, 0, lantai, cfg.malam === 1 ? 0.5 : 0.62); bidang(x, z, K, K, TINGGI, atap, 1, true);
        const setor = cfg.setor.some((q) => q.x === x && q.z === z);
        if (T.karpet && ! setor && i % 3 !== 0) { const w = 3.4, d = 2.6; hias.k(w, 0.012, d, T.karpet, x, 0, z, 0.004).k(w - 0.3, 0.014, d - 0.3, EMAS, x, 0, z, 0.004).k(w - 0.4, 0.016, d - 0.4, T.karpet, x, 0, z, 0.004); }
        // Lampu gantung redup, di sebagian ruangan
        if (setor || i % 2) { if (! setor) hias.t(0.01, 0.01, 0.55, H, x, TINGGI - 0.55, z, undefined, 6); if (! setor) bubut(hias, [[0.02, 0.16], [0.08, 0.13], [0.24, 0], [0.22, 0], [0.06, 0.11]], cfg.malam === 3 ? '#DDE6EE' : H, x, TINGGI - 0.72, z); if (! setor) nyala.b(0.07, '#FFD98A', x, TINGGI - 0.7, z); lampu.push([x, TINGGI - 0.85, z, setor ? '#7CFFA8' : cfg.malam === 3 ? '#CFF5E6' : '#FFB768', setor ? 7 : 5]); }
        // Hiasan tembok: pigura / rambu, cuma di tembok yang nggak berpintu
        [[0, -1, 0], [1, 0, -Math.PI / 2], [-1, 0, Math.PI / 2], [0, 1, Math.PI]].forEach(([dx, dz, a], q) => {
            if ((i + q) % 2 || cfg.pintu[`${Math.min(s.x, s.x + dx)},${Math.min(s.z, s.z + dz)}${dx ? 'x' : 'z'}`]) return;
            const t = new Rakit();
            if (cfg.malam === 3) t.k(0.7, 0.7, 0.03, P, 0, 1.5, 0, 0.02).k(0.42, 0.13, 0.04, '#D9484D', 0, 1.785, 0, 0.01).k(0.13, 0.42, 0.04, '#D9484D', 0, 1.64, 0, 0.01);
            else { t.k(0.86, 1.02, 0.05, EMAS, 0, 1.3, 0, 0.025).k(0.7, 0.86, 0.055, '#2E2A33', 0, 1.38, 0, 0.01).b(0.15, '#D9BFA3', 0, 1.88, 0.02, [0.85, 1.1, 0.15]).b(0.26, ['#5B2A3C', '#2F4A5E', '#3E5A3A'][(i + q) % 3], 0, 1.5, 0.018, [1, 0.8, 0.12]); [-1, 1].forEach((m) => t.b(0.014, '#FFE66B', m * 0.05, 1.9, 0.045)); }
            const g2 = t.jadi(); g2.rotateY(a); g2.translate(x + dx * (K / 2 - 0.13), 0, z + dz * (K / 2 - 0.13)); hias.bagian.push(g2);
        });
    });
    // Sarang laba-laba di pojok atap
    const sarang = new THREE.MeshBasicMaterial({ map: tekstur(128, 128, (c) => { c.strokeStyle = 'rgba(235,240,250,.6)'; c.lineWidth = 1.5; for (let i = 0; i < 6; i++) { const a = i * Math.PI / 10; c.beginPath(); c.moveTo(0, 0); c.lineTo(Math.cos(a) * 126, Math.sin(a) * 126); c.stroke(); } for (let j = 1; j < 6; j++) { c.beginPath(); for (let i = 0; i < 6; i++) { const a = i * Math.PI / 10, q = j * 22 * (1 - (i % 2) * 0.08); c[i ? 'lineTo' : 'moveTo'](Math.cos(a) * q, Math.sin(a) * q); } c.stroke(); } }), transparent: true, depthWrite: false, side: THREE.DoubleSide, opacity: 0.5 }), gS = new THREE.PlaneGeometry(1.1, 1.1); gS.translate(0.55, -0.55, 0);
    sel.forEach((s, i) => { if (s.j === 'mobil' || i % 2) return; const m = new THREE.Mesh(gS, sarang); m.position.set(s.x * K - K / 2 + 0.12, TINGGI - 0.02, s.z * K - K / 2 + 0.12); m.rotation.y = -Math.PI / 4; scene.add(m); });
    [[hias, bahan], [kusen, bahan]].forEach(([r, b]) => { const m = new THREE.Mesh(r.jadi(), b); m.receiveShadow = true; scene.add(m); });
    scene.add(new THREE.Mesh(nyala.jadi(), new THREE.MeshBasicMaterial({ vertexColors: true })));
    cfg.perabot.forEach((p) => scene.add(perabot(p, bahan)));
    // Bulan & bintang di atas halaman
    const bulan = new THREE.Mesh(new THREE.SphereGeometry(2.4, 24, 16), new THREE.MeshBasicMaterial({ color: '#FFF3CF', fog: false })); bulan.position.set(30, 38, -58); scene.add(bulan);
    const bt = []; for (let i = 0; i < 260; i++) { const a = i * 2.4, y = 0.25 + (i % 17) / 24, q = Math.sqrt(1 - y * y); bt.push(Math.cos(a) * q * 85 + 16, y * 85, Math.sin(a) * q * 85 - 12); }
    const gB = new THREE.BufferGeometry(); gB.setAttribute('position', new THREE.Float32BufferAttribute(bt, 3)); scene.add(new THREE.Points(gB, new THREE.PointsMaterial({ color: '#CFDCFF', size: 0.5, fog: false })));
    return { lampu, kotakDi, T };
}
