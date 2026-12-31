// Petak Umpet Kantor: semua model 3D dirakit dari bentuk dasar di sini (nggak ada file aset yang diunduh).
// Tiap model digabung jadi SATU geometri berwarna per-titik, jadi satu benda = satu draw call (ringan di HP).
// Titik (0,0,0) model = tengah-bawah. Muka depan menghadap +z.
import { cetak } from './orang-aset';
import { badanHewan, cetakHewan, kakiHewan } from './hewan-aset';
import * as THREE from 'three';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { mergeGeometries } from 'three/examples/jsm/utils/BufferGeometryUtils.js';

const H = '#2B2D3A'; // hitam lembut
const P = '#FBF8F2'; // putih hangat

export class Rakit {
    constructor() { this.bagian = []; }

    tambah(geo, warna, x, y, z, rot = [0, 0, 0], skala = [1, 1, 1]) {
        const g = geo.index ? geo.toNonIndexed() : geo;
        g.deleteAttribute('uv');
        g.scale(...skala);
        g.rotateX(rot[0]); g.rotateY(rot[1]); g.rotateZ(rot[2]);
        g.translate(x, y, z);
        const c = new THREE.Color(warna);
        const n = g.attributes.position.count;
        const isi = new Float32Array(n * 3);
        for (let i = 0; i < n; i++) isi.set([c.r, c.g, c.b], i * 3);
        g.setAttribute('color', new THREE.BufferAttribute(isi, 3));
        this.bagian.push(g);
        return this;
    }

    /** Kotak bersudut tumpul; y = alasnya. */
    k(w, h, d, warna, x = 0, y = 0, z = 0, r = 0.04, rot) {
        return this.tambah(new RoundedBoxGeometry(w, h, d, 2, Math.min(r, w / 2.01, h / 2.01, d / 2.01)), warna, x, y + h / 2, z, rot);
    }

    /** Tabung (jari-jari atas, bawah); y = alasnya. */
    t(ra, rb, h, warna, x = 0, y = 0, z = 0, rot, sisi = 20) {
        return this.tambah(new THREE.CylinderGeometry(ra, rb, h, sisi), warna, x, y + h / 2, z, rot);
    }

    /** Bola; y = pusatnya. */
    b(r, warna, x = 0, y = 0, z = 0, skala, rot) {
        return this.tambah(new THREE.SphereGeometry(r, 18, 12), warna, x, y, z, rot, skala);
    }

    /** Cincin; y = pusatnya. */
    c(r, tebal, warna, x = 0, y = 0, z = 0, rot = [Math.PI / 2, 0, 0], busur = Math.PI * 2) {
        return this.tambah(new THREE.TorusGeometry(r, tebal, 10, 28, busur), warna, x, y, z, rot);
    }

    daun(warna, x, y, z, panjang, arah, miring) {
        return this.tambah(new THREE.SphereGeometry(0.5, 10, 8), warna, x + Math.sin(arah) * panjang * 0.35, y + panjang * 0.3, z + Math.cos(arah) * panjang * 0.35,
            [miring, arah, 0], [panjang * 0.36, panjang, panjang * 0.1]);
    }

    jadi() {
        const g = mergeGeometries(this.bagian);
        this.bagian.forEach((b) => b.dispose());
        g.computeBoundingSphere();
        return g;
    }
}

// ================================================================ barang yang bisa ditiru
export const BARANG = {
    kursi: (r) => {
        for (let i = 0; i < 5; i++) {
            const a = (i / 5) * Math.PI * 2;
            r.k(0.3, 0.045, 0.06, H, Math.sin(a) * 0.15, 0.06, Math.cos(a) * 0.15, 0.02, [0, a + Math.PI / 2, 0]);
            r.b(0.045, H, Math.sin(a) * 0.29, 0.045, Math.cos(a) * 0.29);
        }
        r.t(0.035, 0.035, 0.32, '#8A8FA3', 0, 0.1).k(0.52, 0.11, 0.5, '#FF7A59', 0, 0.42, 0, 0.05).k(0.48, 0.56, 0.09, '#FF7A59', 0, 0.62, -0.23, 0.045, [-0.1, 0, 0])
            .k(0.08, 0.24, 0.05, H, 0, 0.46, -0.24).k(0.05, 0.04, 0.3, H, -0.29, 0.68, 0.0).k(0.05, 0.04, 0.3, H, 0.29, 0.68, 0.0).k(0.04, 0.2, 0.05, H, -0.29, 0.5, -0.05).k(0.04, 0.2, 0.05, H, 0.29, 0.5, -0.05);
    },
    galon: (r) => {
        r.t(0.21, 0.21, 0.14, '#5CC1F2', 0, 0.02).t(0.19, 0.19, 0.06, '#3AA4DC', 0, 0.15).t(0.21, 0.21, 0.14, '#5CC1F2', 0, 0.2).t(0.19, 0.19, 0.05, '#3AA4DC', 0, 0.33)
            .t(0.09, 0.21, 0.13, '#7FD3F8', 0, 0.37).t(0.065, 0.075, 0.1, '#7FD3F8', 0, 0.48).t(0.075, 0.075, 0.06, '#1F6FEB', 0, 0.56)
            .k(0.2, 0.13, 0.02, P, 0, 0.2, 0.205, 0.01);
    },
    printer: (r) => {
        r.k(0.6, 0.5, 0.5, '#8A8FA3', 0, 0, 0, 0.03).k(0.5, 0.12, 0.02, '#9FA4B8', 0, 0.08, 0.25, 0.01).k(0.5, 0.12, 0.02, '#9FA4B8', 0, 0.26, 0.25, 0.01)
            .k(0.66, 0.3, 0.54, P, 0, 0.5, 0, 0.06).k(0.44, 0.05, 0.1, H, 0, 0.6, 0.24, 0.01).k(0.38, 0.015, 0.3, '#FFFFFF', 0, 0.6, 0.36, 0.005, [0.12, 0, 0])
            .k(0.58, 0.07, 0.42, '#D9DCE6', 0, 0.8, -0.03, 0.03).k(0.2, 0.03, 0.12, '#36E0C8', 0.18, 0.8, 0.2, 0.01).k(0.38, 0.28, 0.02, '#FFFFFF', 0, 0.82, -0.24, 0.005, [-0.35, 0, 0]);
    },
    tanaman: (r) => {
        r.t(0.2, 0.15, 0.3, '#E8734F').t(0.225, 0.225, 0.06, '#F08A66', 0, 0.27).t(0.19, 0.19, 0.02, '#5A3B2A', 0, 0.32);
        const hijau = ['#3FA35B', '#56BD6F', '#2F8A4B'];
        for (let i = 0; i < 9; i++) r.daun(hijau[i % 3], 0, 0.4, 0, 0.42 + (i % 3) * 0.09, i * 0.72, 0.35 + (i % 3) * 0.22);
        r.daun(hijau[1], 0, 0.5, 0, 0.6, 0, 0.02);
    },
    kardus: (r) => {
        r.k(0.6, 0.46, 0.5, '#D3A06A', 0, 0, 0, 0.02).k(0.1, 0.47, 0.51, '#EBCB9B', 0, 0, 0, 0.01).k(0.16, 0.1, 0.01, P, 0.18, 0.1, 0.25, 0.004)
            .k(0.62, 0.02, 0.24, '#C08D58', 0, 0.46, 0.13, 0.01, [0.1, 0, 0]).k(0.62, 0.02, 0.24, '#C08D58', 0, 0.46, -0.13, 0.01, [-0.1, 0, 0]);
    },
    sampah: (r) => {
        r.t(0.22, 0.17, 0.5, '#4FB286').c(0.22, 0.022, '#3B9A70', 0, 0.5).t(0.235, 0.235, 0.05, '#2F7D5B', 0, 0.5).b(0.2, '#2F7D5B', 0, 0.53, 0, [1, 0.4, 1]).k(0.12, 0.03, 0.04, P, 0, 0.61, 0, 0.012)
            .k(0.15, 0.15, 0.02, P, 0, 0.2, 0.195, 0.01, [-0.1, 0, 0]);
    },
    laci: (r) => {
        r.k(0.5, 0.72, 0.5, '#7C8DB5', 0, 0.04, 0, 0.03);
        for (let i = 0; i < 3; i++) r.k(0.43, 0.19, 0.03, '#93A4CC', 0, 0.09 + i * 0.22, 0.25, 0.015).k(0.16, 0.03, 0.035, P, 0, 0.18 + i * 0.22, 0.275, 0.012);
        [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([a, b]) => r.b(0.04, H, a * 0.2, 0.04, b * 0.2));
    },
    lampu: (r) => {
        r.t(0.17, 0.19, 0.04, H).t(0.018, 0.018, 1.05, '#C9A227', 0, 0.03).t(0.14, 0.25, 0.3, '#FFE08A', 0, 1.02).c(0.25, 0.014, '#F5C542', 0, 1.03).c(0.14, 0.012, '#F5C542', 0, 1.32).b(0.07, '#FFFBE0', 0, 1.05);
    },
    kipas: (r) => {
        r.t(0.2, 0.22, 0.05, '#5B8DEF').t(0.028, 0.028, 0.62, P, 0, 0.04).t(0.08, 0.08, 0.16, '#5B8DEF', 0, 0.72, -0.06, [Math.PI / 2, 0, 0]);
        r.c(0.27, 0.018, P, 0, 0.8, 0.06, [0, 0, 0]).c(0.18, 0.009, P, 0, 0.8, 0.08, [0, 0, 0]).c(0.1, 0.009, P, 0, 0.8, 0.09, [0, 0, 0]);
        for (let i = 0; i < 3; i++) {
            const a = (i / 3) * Math.PI * 2;
            r.b(0.12, '#9CC0FF', Math.sin(a) * 0.12, 0.8 + Math.cos(a) * 0.12, 0.04, [0.6, 1, 0.12], [0, 0, -a]);
        }
        r.b(0.045, '#5B8DEF', 0, 0.8, 0.08);
    },
    dispenser: (r) => {
        r.k(0.44, 0.86, 0.42, P, 0, 0, 0, 0.05).k(0.32, 0.24, 0.03, '#D9DCE6', 0, 0.5, 0.2, 0.02).k(0.05, 0.08, 0.07, '#EF5350', -0.08, 0.62, 0.23, 0.015).k(0.05, 0.08, 0.07, '#42A5F5', 0.08, 0.62, 0.23, 0.015).k(0.3, 0.03, 0.1, H, 0, 0.47, 0.23, 0.01)
            .t(0.08, 0.08, 0.05, '#3AA4DC', 0, 0.85).t(0.19, 0.09, 0.1, '#7FD3F8', 0, 0.89).t(0.19, 0.19, 0.28, '#5CC1F2', 0, 0.98).t(0.17, 0.19, 0.04, '#7FD3F8', 0, 1.26);
    },
    koper: (r) => {
        r.k(0.46, 0.62, 0.26, '#F2B134', 0, 0.07, 0, 0.07);
        for (let i = -1; i <= 1; i++) r.k(0.05, 0.56, 0.28, '#DE9C1E', i * 0.13, 0.1, 0, 0.02);
        r.t(0.014, 0.014, 0.3, '#8A8FA3', -0.1, 0.66, -0.08).t(0.014, 0.014, 0.3, '#8A8FA3', 0.1, 0.66, -0.08).k(0.26, 0.05, 0.05, H, 0, 0.94, -0.08, 0.02);
        [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([a, b]) => r.b(0.045, H, a * 0.17, 0.045, b * 0.08));
    },
    kerucut: (r) => {
        r.k(0.46, 0.05, 0.46, '#F26B21', 0, 0, 0, 0.02).t(0.135, 0.18, 0.18, '#FF7F32', 0, 0.05).t(0.095, 0.135, 0.15, P, 0, 0.23).t(0.065, 0.095, 0.13, '#FF7F32', 0, 0.38).t(0.045, 0.065, 0.08, P, 0, 0.51).t(0.025, 0.045, 0.09, '#FF7F32', 0, 0.59);
    },
    ember: (r) => {
        r.t(0.21, 0.15, 0.34, '#4C9BE8').c(0.21, 0.018, '#3A82CC', 0, 0.34).t(0.19, 0.19, 0.01, '#BFE6FF', 0, 0.3).c(0.2, 0.01, '#8A8FA3', 0, 0.35, 0, [-0.5, 0, 0], Math.PI)
            .t(0.016, 0.016, 0.95, '#D3A06A', 0.03, 0.12, -0.08, [-0.14, 0, -0.1]).b(0.12, P, 0.0, 0.36, 0.0, [1, 0.55, 1]);
    },
    ban: (r) => {
        r.c(0.25, 0.1, '#33363F', 0, 0.1).c(0.25, 0.1, '#3D414C', 0, 0.28).c(0.16, 0.03, '#AEB4C2', 0, 0.36).c(0.25, 0.025, '#F5C400', 0, 0.375);
    },
    apar: (r) => {
        r.t(0.12, 0.12, 0.44, '#E53935', 0, 0.03).b(0.12, '#E53935', 0, 0.47, 0, [1, 0.6, 1]).t(0.13, 0.13, 0.03, '#B71C1C').t(0.035, 0.04, 0.08, H, 0, 0.52).k(0.05, 0.03, 0.2, H, 0, 0.6, 0.04, 0.012).k(0.05, 0.03, 0.18, H, 0, 0.65, 0.05, 0.012, [-0.25, 0, 0])
            .c(0.1, 0.018, H, 0.1, 0.5, 0, [0, 0, 0], Math.PI).t(0.018, 0.018, 0.3, H, 0.2, 0.22, 0).t(0.035, 0.022, 0.09, H, 0.2, 0.15, 0).k(0.13, 0.16, 0.02, P, 0, 0.18, 0.115, 0.01);
    },
    beanbag: (r) => {
        r.b(0.46, '#8E6CEF', 0, 0.26, 0.02, [1, 0.6, 1]).b(0.34, '#9D7DF5', 0, 0.5, -0.14, [1, 0.75, 0.7]).b(0.26, '#7B58DE', 0, 0.45, 0.14, [1, 0.25, 0.9]).b(0.05, '#6A49C9', 0, 0.76, -0.16);
    },
    bola: (r) => {
        r.b(0.38, '#36B5E8', 0, 0.38).c(0.381, 0.012, '#1F93C4', 0, 0.38).c(0.345, 0.012, '#1F93C4', 0, 0.54).c(0.345, 0.012, '#1F93C4', 0, 0.22).c(0.22, 0.012, '#1F93C4', 0, 0.69);
    },
    payung: (r) => {
        r.t(0.17, 0.17, 0.42, '#6B7A99', 0, 0.02).c(0.17, 0.016, '#C9A227', 0, 0.44).c(0.17, 0.016, '#C9A227', 0, 0.05)
            .t(0.06, 0.02, 0.5, '#E5484D', -0.05, 0.3, 0.03, [0.08, 0, 0.12]).t(0.055, 0.02, 0.5, '#F5C542', 0.06, 0.3, -0.03, [-0.08, 0, -0.14]).t(0.013, 0.013, 0.2, H, -0.1, 0.75, 0.05, [0.08, 0, 0.12]).t(0.013, 0.013, 0.2, H, 0.12, 0.75, -0.05, [-0.08, 0, -0.14])
            .c(0.04, 0.013, '#7A4A22', -0.155, 0.95, 0.06, [0, 0, 0], Math.PI).c(0.04, 0.013, '#7A4A22', 0.18, 0.95, -0.06, [0, 0, 0], Math.PI);
    },
    speaker: (r) => {
        r.k(0.46, 0.86, 0.4, H, 0, 0, 0, 0.04).t(0.17, 0.17, 0.03, '#4A4E60', 0, 0.25, 0.195, [Math.PI / 2, 0, 0]).t(0.12, 0.07, 0.03, '#6F748A', 0, 0.25, 0.21, [Math.PI / 2, 0, 0]).b(0.05, '#FF5C8A', 0, 0.265, 0.22)
            .t(0.1, 0.1, 0.03, '#4A4E60', 0, 0.62, 0.195, [Math.PI / 2, 0, 0]).b(0.05, '#36E0C8', 0, 0.635, 0.21);
    },
    kucing: (r) => {
        const o = '#F2A65A';
        const t = '#D9863B';
        r.b(0.24, o, 0, 0.17, 0, [1.05, 0.72, 0.9]).c(0.21, 0.045, t, 0.02, 0.07, 0.03, [Math.PI / 2, 0, 0.4], Math.PI * 1.35).b(0.135, o, 0.12, 0.26, 0.15, [1.05, 0.9, 1])
            .t(0.0, 0.055, 0.1, o, 0.05, 0.34, 0.14, [0, 0, 0.25], 4).t(0.0, 0.055, 0.1, o, 0.2, 0.34, 0.14, [0, 0, -0.25], 4).b(0.018, '#F48FB1', 0.13, 0.25, 0.285)
            .k(0.045, 0.012, 0.01, H, 0.075, 0.275, 0.272, 0.004).k(0.045, 0.012, 0.01, H, 0.18, 0.275, 0.268, 0.004);
        [-0.12, -0.03, 0.06].forEach((x) => r.b(0.04, t, x - 0.03, 0.325, -0.05, [0.5, 0.35, 2.2]));
    },
    drum: (r) => {
        r.t(0.31, 0.31, 0.84, '#2E86C1').c(0.31, 0.022, '#1F6695', 0, 0.02).c(0.31, 0.022, '#1F6695', 0, 0.28).c(0.31, 0.022, '#1F6695', 0, 0.56).c(0.31, 0.022, '#1F6695', 0, 0.84).t(0.05, 0.05, 0.03, P, 0.15, 0.84, 0.05).k(0.26, 0.2, 0.02, '#F5C400', 0, 0.33, 0.305, 0.01);
    },
};

// ================================================================ perabot besar
const kaki = (r, w, d, h, warna) => [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([a, b]) => r.t(0.035, 0.028, h, warna, a * (w / 2 - 0.1), 0, b * (d / 2 - 0.1)));
const BUKU = ['#E5484D', '#F5B700', '#3FA796', '#5B8DEF', '#8E6CEF', '#FF8A5B', P];

export const PERABOT = {
    ranjang: (r) => { // ranjang pasien
        r.k(2.3, 0.1, 0.95, '#AEB9C9', 0, 0.34, 0, 0.03).k(2.2, 0.2, 0.88, P, 0, 0.43, 0, 0.08).k(1.35, 0.1, 0.94, '#7CCFC4', 0.4, 0.56, 0, 0.05).k(0.16, 0.12, 0.95, '#FFFFFF', -0.3, 0.56, 0, 0.05).k(0.5, 0.16, 0.66, '#FFFFFF', -0.78, 0.6, 0, 0.07)
            .k(0.08, 0.85, 0.95, '#DDE6EE', -1.16, 0.2, 0, 0.04).k(0.08, 0.6, 0.95, '#DDE6EE', 1.16, 0.2, 0, 0.04).k(0.03, 0.07, 0.3, '#E5484D', 1.21, 0.55, 0, 0.01).k(0.03, 0.3, 0.07, '#E5484D', 1.21, 0.435, 0, 0.01);
        [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([a, b]) => r.t(0.03, 0.03, 0.3, '#8A93A6', a * 1.0, 0.08, b * 0.38).b(0.08, H, a * 1.0, 0.08, b * 0.38));
        r.t(0.025, 0.025, 1.7, '#AEB9C9', -1.0, 0.1, -0.4).k(0.3, 0.03, 0.03, '#AEB9C9', -0.9, 1.78, -0.4, 0.01).k(0.17, 0.28, 0.07, '#BFEAFF', -0.8, 1.46, -0.4, 0.03).k(0.13, 0.14, 0.08, '#5CC1F2', -0.8, 1.48, -0.4, 0.02);
    },
    lemariobat: (r) => {
        r.k(2, 1.9, 0.46, '#F4FAFA', 0, 0, 0, 0.05).k(1.86, 1.62, 0.04, '#CDEBE6', 0, 0.2, 0.215, 0.02).k(2.04, 0.1, 0.5, '#36B5A8', 0, 1.86, 0, 0.03).k(2.04, 0.12, 0.5, '#36B5A8', 0, 0, 0, 0.03)
            .k(0.44, 0.44, 0.05, P, 0, 1.93, 0.18, 0.08).k(0.3, 0.1, 0.03, '#E5484D', 0, 2.1, 0.21, 0.02).k(0.1, 0.3, 0.03, '#E5484D', 0, 2.0, 0.21, 0.02);
        for (let b = 0; b < 3; b++) {
            const y = 0.24 + b * 0.54;
            r.k(1.84, 0.04, 0.3, '#FFFFFF', 0, y - 0.04, 0.2, 0.01);
            for (let i = 0; i < 9; i++) {
                const x = -0.8 + i * 0.2, w = ['#FF7A59', '#5CC1F2', '#FFD666', '#8E6CEF', '#7BC950', '#FF8FB1'][(i * 5 + b * 2) % 6];
                (i + b) % 3 ? r.t(0.065, 0.065, 0.22, w, x, y, 0.26).t(0.04, 0.04, 0.07, '#FFFFFF', x, y + 0.22, 0.26).k(0.1, 0.09, 0.03, '#FFFFFF', x, y + 0.06, 0.315, 0.01) : r.k(0.15, 0.27, 0.13, w, x, y, 0.26, 0.015).k(0.09, 0.03, 0.01, '#FFFFFF', x, y + 0.13, 0.328, 0.004);
            }
        }
    },
    meja: (r) => { // orangnya duduk di sisi −z
        r.k(1.78, 0.06, 0.88, '#E9C79B', 0, 0.7, 0, 0.025); kaki(r, 1.78, 0.88, 0.7, P);
        r.k(1.6, 0.3, 0.03, '#D9B586', 0, 0.38, 0.36).k(0.74, 0.44, 0.04, H, 0, 0.94, 0.22, 0.02).k(0.68, 0.38, 0.01, '#7FD3F8', 0, 0.97, 0.197, 0.004).k(0.3, 0.04, 0.01, P, -0.12, 1.24, 0.19, 0.004).k(0.42, 0.04, 0.01, '#FFE08A', -0.06, 1.15, 0.19, 0.004)
            .t(0.03, 0.03, 0.2, '#8A8FA3', 0, 0.76, 0.25).t(0.13, 0.14, 0.02, '#8A8FA3', 0, 0.76, 0.24).k(0.52, 0.025, 0.17, P, 0, 0.76, -0.12, 0.01).k(0.08, 0.03, 0.11, P, 0.38, 0.76, -0.12, 0.02)
            .t(0.05, 0.045, 0.11, '#FF7A59', -0.55, 0.76, -0.05).t(0.042, 0.042, 0.005, '#5A3B2A', -0.55, 0.866, -0.05).k(0.24, 0.05, 0.32, '#5B8DEF', 0.66, 0.76, 0.1, 0.01, [0, 0.2, 0]).k(0.22, 0.04, 0.3, '#F5C542', 0.65, 0.81, 0.1, 0.01, [0, -0.1, 0]);
    },
    mejapanjang: (r) => {
        r.k(4.2, 0.09, 1.5, '#B5794A', 0, 0.7, 0, 0.04).k(0.9, 0.7, 0.7, '#8F5C36', -1.2, 0, 0, 0.04).k(0.9, 0.7, 0.7, '#8F5C36', 1.2, 0, 0, 0.04).k(0.5, 0.06, 0.24, H, 0, 0.79, 0, 0.03);
        [-1.5, -0.6, 0.6, 1.5].forEach((x, i) => {
            const s = i % 2 ? 1 : -1;
            r.k(0.42, 0.02, 0.28, '#C6CBD8', x, 0.79, s * 0.42, 0.008).k(0.42, 0.28, 0.02, H, x, 0.8, s * 0.27, 0.01, [s * 0.25, 0, 0]).k(0.24, 0.01, 0.32, '#FFFFFF', x + 0.36, 0.79, -s * 0.4, 0.004, [0, 0.3 * s, 0]).t(0.045, 0.04, 0.1, ['#FF7A59', '#36B5E8'][i % 2], x - 0.34, 0.79, s * 0.45);
        });
    },
    mejabulat: (r) => {
        r.t(0.68, 0.68, 0.06, '#FFF3DF', 0, 0.68, 0, undefined, 36).t(0.66, 0.6, 0.04, '#E9C79B', 0, 0.64, 0, undefined, 36).t(0.05, 0.05, 0.64, '#8A8FA3').t(0.3, 0.34, 0.05, '#8A8FA3')
            .t(0.09, 0.06, 0.16, '#FF8FB1', 0, 0.74).b(0.07, '#56BD6F', 0.03, 0.97, 0).b(0.06, '#FFD666', -0.05, 1.0, 0.03).b(0.06, '#FF7BA5', 0.03, 1.04, -0.03).t(0.05, 0.045, 0.1, P, 0.38, 0.74, 0.12).t(0.12, 0.09, 0.02, '#7FD3F8', -0.34, 0.74, 0.2).b(0.06, '#D3A06A', -0.34, 0.78, 0.2, [1, 0.6, 1]);
    },
    rak: (r) => {
        r.k(2, 0.06, 0.46, '#A9713F').k(2, 0.06, 0.46, '#A9713F', 0, 1.9).k(0.06, 1.96, 0.46, '#A9713F', -0.97).k(0.06, 1.96, 0.46, '#A9713F', 0.97).k(1.9, 1.9, 0.03, '#8F5C36', 0, 0.03, -0.2);
        for (let b = 0; b < 4; b++) {
            const y = 0.06 + b * 0.47;
            if (b) r.k(1.9, 0.04, 0.42, '#A9713F', 0, y - 0.04);
            let x = -0.86;
            for (let i = 0; x < 0.8; i++) {
                const t = 0.06 + ((i * 7 + b * 5) % 4) * 0.018;
                if ((i + b * 3) % 9 === 5) { r.b(0.1, ['#FFD666', '#FF7BA5', '#7FD3F8'][b % 3], x + 0.1, y + 0.1, 0.02); x += 0.26; continue; }
                r.k(t, 0.27 + ((i * 3 + b) % 4) * 0.03, 0.28, BUKU[(i * 3 + b * 2) % 7], x + t / 2, y, 0.02, 0.008);
                x += t + 0.012;
            }
        }
    },
    sofa: (r) => {
        const a = '#3FA796';
        r.k(2.2, 0.28, 0.9, '#328A7C', 0, 0.1, 0, 0.08).k(2.2, 0.62, 0.26, a, 0, 0.28, -0.34, 0.11).k(0.26, 0.46, 0.92, a, -0.98, 0.14, 0, 0.11).k(0.26, 0.46, 0.92, a, 0.98, 0.14, 0, 0.11).k(0.84, 0.17, 0.62, '#4FBFAE', -0.43, 0.34, 0.1, 0.075).k(0.84, 0.17, 0.62, '#4FBFAE', 0.43, 0.34, 0.1, 0.075)
            .k(0.38, 0.36, 0.13, '#FFD666', -0.62, 0.5, -0.12, 0.06, [-0.3, 0.25, 0]).k(0.38, 0.36, 0.13, '#FF8A5B', 0.6, 0.5, -0.12, 0.06, [-0.3, -0.25, 0]);
    },
    sekat: (r) => {
        r.k(2.6, 1.25, 0.09, '#6F86B8', 0, 0.08, 0, 0.03).k(2.6, 0.05, 0.13, P, 0, 1.32, 0, 0.02).k(0.4, 0.05, 0.16, H, -1, 0.03, 0).k(0.4, 0.05, 0.16, H, 1, 0.03, 0);
        [-1, 1].forEach((s) => r.k(0.2, 0.2, 0.01, '#FFE08A', -0.7, 0.85, s * 0.05, 0.004, [0, 0, 0.08]).k(0.2, 0.2, 0.01, '#FF9EBB', -0.42, 0.9, s * 0.05, 0.004, [0, 0, -0.1]).k(0.34, 0.26, 0.01, P, 0.6, 0.82, s * 0.05, 0.004));
    },
    pantry: (r) => {
        r.k(3, 0.84, 0.74, P, 0, 0.04, 0, 0.03).k(3.04, 0.07, 0.8, '#6B7A99', 0, 0.86, 0, 0.025);
        for (let i = 0; i < 4; i++) r.k(0.68, 0.7, 0.03, '#BFE0D8', -1.11 + i * 0.74, 0.1, 0.37, 0.02).k(0.03, 0.18, 0.03, '#8A8FA3', -0.85 + i * 0.74, 0.5, 0.4, 0.01);
        r.k(0.62, 0.02, 0.42, '#AEB4C2', 0.7, 0.925, 0.02, 0.01).t(0.02, 0.02, 0.3, '#AEB4C2', 0.7, 0.93, -0.24).k(0.03, 0.03, 0.2, '#AEB4C2', 0.7, 1.21, -0.16)
            .k(0.42, 0.5, 0.42, '#E5484D', -1.1, 0.93, -0.04, 0.05).k(0.3, 0.2, 0.06, H, -1.1, 1.0, 0.17, 0.02).t(0.05, 0.04, 0.1, P, -1.1, 0.98, 0.14).k(0.6, 0.36, 0.4, H, -0.3, 0.93, -0.08, 0.03).k(0.38, 0.24, 0.02, '#7FD3F8', -0.38, 0.99, 0.125, 0.01)
            .t(0.13, 0.09, 0.09, '#F5C542', 1.25, 0.93, 0.02).b(0.055, '#E5484D', 1.21, 1.05, 0.02).b(0.055, '#7BC47F', 1.3, 1.05, 0.05).b(0.055, '#FF8A5B', 1.26, 1.06, -0.05);
    },
    kulkas: (r) => {
        r.k(0.86, 1.86, 0.74, '#E3E8F0', 0, 0.04, 0, 0.07).k(0.8, 1.1, 0.04, P, 0, 0.1, 0.37, 0.03).k(0.8, 0.6, 0.04, P, 0, 1.25, 0.37, 0.03).k(0.04, 0.4, 0.05, '#8A8FA3', -0.32, 0.7, 0.41).k(0.04, 0.3, 0.05, '#8A8FA3', -0.32, 1.33, 0.41)
            .k(0.12, 0.12, 0.02, '#FFE08A', 0.1, 1.5, 0.395, 0.005, [0, 0, 0.1]).k(0.1, 0.1, 0.02, '#FF9EBB', 0.24, 1.42, 0.395, 0.005).b(0.03, '#E5484D', 0.0, 1.45, 0.4);
    },
    resepsionis: (r) => {
        r.k(3.4, 1.0, 0.5, '#B5794A', 0, 0, 0.18, 0.05).k(3.4, 0.07, 0.64, P, 0, 1.0, 0.14, 0.03).k(3.2, 0.7, 0.4, '#E9C79B', 0, 0, -0.22, 0.03);
        for (let i = 0; i < 9; i++) r.k(0.05, 0.86, 0.03, '#D9A872', -1.44 + i * 0.36, 0.07, 0.435, 0.01);
        r.k(1.1, 0.26, 0.03, '#C9A227', 0, 0.45, 0.45, 0.02).k(0.6, 0.38, 0.04, H, -0.7, 1.1, -0.1, 0.02).t(0.07, 0.09, 0.05, '#F5C542', 0.5, 1.07, 0.25).b(0.055, '#F5C542', 0.5, 1.13, 0.25, [1, 0.7, 1]).t(0.1, 0.07, 0.18, P, 1.3, 1.07, 0.15);
        for (let i = 0; i < 6; i++) r.daun(i % 2 ? '#56BD6F' : '#3FA35B', 1.3, 1.25, 0.15, 0.28, i, 0.5);
    },
    rakgudang: (r) => {
        [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([a, b]) => r.k(0.07, 1.9, 0.07, '#2E6FB5', a * 1.45, 0, b * 0.4, 0.01));
        [0.12, 0.78, 1.44].forEach((y, b) => {
            r.k(2.96, 0.06, 0.88, '#F26B21', 0, y, 0, 0.015);
            const isi = [[-1.08, 0.56, 0.42], [-0.42, 0.5, 0.34], [0.22, 0.62, 0.46], [0.98, 0.7, 0.38]];
            isi.forEach(([x, w, h], i) => {
                if ((i + b) % 5 === 3) { r.t(0.2, 0.2, 0.36, '#3FA796', x - 0.1, y + 0.06, 0).t(0.21, 0.21, 0.04, '#2F7D5B', x - 0.1, y + 0.42, 0); return; }
                r.k(w, h, 0.62, ['#D3A06A', '#C9935B', '#DDB07E'][(i + b) % 3], x, y + 0.06, 0, 0.02).k(0.09, h + 0.005, 0.63, '#EBCB9B', x, y + 0.06, 0, 0.008).k(0.16, 0.1, 0.01, P, x + w * 0.28, y + 0.14, 0.31, 0.004);
            });
        });
    },
    pilar: (r) => { r.k(0.62, 2.7, 0.62, '#EDE6DA', 0, 0, 0, 0.05).k(0.7, 0.24, 0.7, '#CDBFA8', 0, 0, 0, 0.03).k(0.64, 0.12, 0.64, '#F5C400', 0, 0.9, 0, 0.02).k(0.64, 0.12, 0.64, H, 0, 1.02, 0, 0.02); },
    mobil: (r) => {
        const w = '#E5484D';
        r.k(1.86, 0.5, 4.1, w, 0, 0.3, 0, 0.2).k(1.62, 0.56, 2.1, '#BFE6FF', 0, 0.74, -0.2, 0.2).k(1.5, 0.12, 1.7, w, 0, 1.22, -0.2, 0.06);
        [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([a, b]) => r.t(0.34, 0.34, 0.24, H, a * 0.84, 0.22, b * 1.3, [0, 0, Math.PI / 2]).t(0.18, 0.18, 0.26, '#C6CBD8', a * 0.84, 0.21, b * 1.3, [0, 0, Math.PI / 2]).k(0.09, 0.56, 0.1, w, a * 0.74, 0.74, b * 0.92 - 0.2, 0.03));
        r.b(0.14, '#FFF7C2', -0.62, 0.58, 2.0, [1, 0.8, 0.4]).b(0.14, '#FFF7C2', 0.62, 0.58, 2.0, [1, 0.8, 0.4]).k(0.7, 0.12, 0.04, H, 0, 0.5, 2.04).k(0.4, 0.12, 0.03, P, 0, 0.36, 2.05).k(0.3, 0.1, 0.04, '#B71C1C', -0.6, 0.6, -2.04).k(0.3, 0.1, 0.04, '#B71C1C', 0.6, 0.6, -2.04).k(0.16, 0.1, 0.08, w, -0.98, 0.85, 0.7, 0.03).k(0.16, 0.1, 0.08, w, 0.98, 0.85, 0.7, 0.03);
    },
    pigura: (r) => { // papan pajangan miring; fotonya ditempel di ruangan()
        r.k(0.07, 1.5, 0.07, '#8A5A34', -0.45, 0, -0.12, 0.02, [-0.16, 0, 0]).k(0.07, 1.5, 0.07, '#8A5A34', 0.45, 0, -0.12, 0.02, [-0.16, 0, 0]).k(0.07, 1.3, 0.07, '#75492A', 0, 0, -0.24, 0.02, [0.18, 0, 0])
            .k(1.36, 1.36, 0.07, '#75492A', 0, 0.3, 0, 0.03, [-0.2, 0, 0]).k(1.1, 0.07, 0.2, '#8A5A34', 0, 0.26, 0.17, 0.02);
    },
    papan: (r) => {
        r.k(2.1, 1.1, 0.05, '#AEB4C2', 0, 0.75, 0, 0.02).k(2.0, 1.0, 0.03, '#FFFFFF', 0, 0.8, 0.02, 0.01).k(0.05, 0.8, 0.05, '#8A8FA3', -0.95).k(0.05, 0.8, 0.05, '#8A8FA3', 0.95).k(0.06, 0.04, 0.4, H, -0.95).k(0.06, 0.04, 0.4, H, 0.95).k(0.8, 0.03, 0.08, '#8A8FA3', 0, 0.76, 0.06)
            .k(0.6, 0.03, 0.01, '#5B8DEF', -0.55, 1.62, 0.04, 0.004).k(0.8, 0.03, 0.01, '#E5484D', -0.45, 1.5, 0.04, 0.004).k(0.5, 0.03, 0.01, '#5B8DEF', -0.6, 1.38, 0.04, 0.004);
        [0.18, 0.34, 0.26, 0.5].forEach((h, i) => r.k(0.13, h, 0.01, ['#3FA796', '#F5B700', '#FF8A5B', '#8E6CEF'][i], 0.25 + i * 0.18, 0.95, 0.04, 0.004));
    },
    server: (r) => {
        r.k(0.88, 2.0, 0.86, '#2A3047', 0, 0, 0, 0.04).k(0.76, 1.86, 0.03, '#1B2033', 0, 0.07, 0.43, 0.01);
        for (let i = 0; i < 9; i++) {
            r.k(0.7, 0.15, 0.02, '#3C4566', 0, 0.12 + i * 0.2, 0.445, 0.01);
            for (let k = 0; k < 4; k++) r.k(0.035, 0.035, 0.02, ['#36E0C8', '#7CFFB2', '#FFD666', '#FF5C8A'][(i * 3 + k * k) % 4], -0.28 + k * 0.08, 0.18 + i * 0.2, 0.455, 0.005);
            r.k(0.24, 0.02, 0.02, '#5B8DEF', 0.18, 0.19 + i * 0.2, 0.455, 0.005);
        }
    },
    bangku: (r) => {
        for (let i = 0; i < 3; i++) r.k(2, 0.06, 0.15, '#C98B52', 0, 0.42, -0.14 + i * 0.18, 0.02);
        for (let i = 0; i < 2; i++) r.k(2, 0.14, 0.05, '#C98B52', 0, 0.6 + i * 0.19, -0.26, 0.02);
        [-0.8, 0.8].forEach((x) => r.k(0.07, 0.42, 0.44, H, x, 0, 0.02, 0.02).k(0.07, 0.5, 0.06, H, x, 0.42, -0.28, 0.02));
    },
    pohon: (r) => {
        r.k(1.16, 0.44, 1.16, '#EFE4D2', 0, 0, 0, 0.06).k(1.02, 0.04, 1.02, '#6B4630', 0, 0.42).t(0.07, 0.1, 0.9, '#8F5C36', 0, 0.44)
            .b(0.52, '#4DAF62', 0, 1.6, 0).b(0.38, '#63C578', 0.32, 1.42, 0.2).b(0.36, '#3F9B54', -0.34, 1.46, 0.1).b(0.34, '#74D088', 0.05, 1.9, 0.06).b(0.3, '#4DAF62', 0, 1.36, -0.34);
        [[0.35, 0.35], [-0.38, 0.3], [0.38, -0.32], [-0.34, -0.36]].forEach(([x, z], i) => r.b(0.13, '#56BD6F', x, 0.5, z).b(0.05, ['#FF7BA5', '#FFD666', '#FFFFFF', '#FF8A5B'][i], x, 0.64, z + 0.04));
    },
    akuarium: (r) => {
        r.k(2, 0.6, 0.68, '#5A4636', 0, 0, 0, 0.03).k(1.92, 0.62, 0.6, '#6FD0F2', 0, 0.62, 0, 0.03).k(1.98, 0.06, 0.66, H, 0, 0.6).k(1.98, 0.07, 0.66, H, 0, 1.22).k(1.88, 0.1, 0.62, '#F3DDA8', 0, 0.66, 0, 0.02);
        [['#FF7F32', -0.6, 0.95], ['#FFD666', 0.1, 1.05], ['#FF5C8A', 0.6, 0.88], ['#FF7F32', -0.15, 0.83]].forEach(([w, x, y]) => r.b(0.08, w, x, y, 0.3, [1.3, 0.8, 0.35]).t(0, 0.06, 0.08, w, x - 0.13, y - 0.04, 0.3, [0, 0, -Math.PI / 2], 4));
        [-0.8, -0.35, 0.4, 0.8].forEach((x, i) => r.b(0.05, i % 2 ? '#3FA35B' : '#56BD6F', x, 0.86, 0.29, [0.6, 3 + i * 0.4, 0.4]));
    },
    pingpong: (r) => {
        r.k(2.7, 0.06, 1.5, '#1F7FB8', 0, 0.7, 0, 0.015).k(2.7, 0.005, 0.03, P, 0, 0.76, 0, 0.002).k(0.03, 0.16, 1.62, P, 0, 0.76, 0, 0.01).k(2.66, 0.006, 0.03, P, 0, 0.76, 0.72, 0.002).k(2.66, 0.006, 0.03, P, 0, 0.76, -0.72, 0.002);
        kaki(r, 2.5, 1.3, 0.7, H);
        r.t(0.13, 0.13, 0.02, '#E5484D', -0.9, 0.77, 0.3).k(0.05, 0.025, 0.14, '#C98B52', -0.9, 0.765, 0.48, 0.01).t(0.13, 0.13, 0.02, '#2B2D3A', 0.85, 0.77, -0.25).k(0.05, 0.025, 0.14, '#C98B52', 0.85, 0.765, -0.43, 0.01).b(0.035, '#FFFFFF', 0.3, 0.8, 0.2);
    },
};

/** Badan pemain (tanpa kaki & kepala foto). */
/** lengan = true: lengan & sarung tangan ikut nempel (buat game yang tangannya nggak digerakkan sendiri). */
export function badan(hewan, warna, pencari, lengan = false) {
    const r = new Rakit(); r.bagian.push(badanHewan(hewan, warna).toNonIndexed());
    if (lengan) [-1, 1].forEach((s) => { const pegang = pencari && s > 0, l = cetak('lengan', warna).toNonIndexed(), t = cetakHewan('cakar', warna).toNonIndexed(); if (s < 0) t.rotateZ(Math.PI); t.rotateX(1.2); l.rotateX(pegang ? -0.55 : 0).rotateZ(s * (pegang ? 0.4 : 0.46)).translate(s * 0.2, 0.77, 0); t.translate(s * (pegang ? 0.36 : 0.36), pegang ? 0.5 : 0.47, pegang ? 0.17 : 0.03); r.bagian.push(l, t); });
    if (pencari) r.c(0.15, 0.025, '#C9A227', 0.42, 0.78, 0.2, [0, 0, 0]).t(0.13, 0.13, 0.012, '#CFF1FF', 0.42, 0.774, 0.2, [Math.PI / 2, 0, 0]).t(0.022, 0.028, 0.24, '#7A4A22', 0.36, 0.43, 0.18, [0, 0, -0.25]);
    return r.jadi();
}
export const kakiKecil = kakiHewan;

const simpanan = {};
export function model(jenis) {
    if (! simpanan[jenis]) {
        const r = new Rakit();
        (BARANG[jenis] ?? PERABOT[jenis])(r);
        simpanan[jenis] = r.jadi();
    }
    return simpanan[jenis];
}

// ================================================================ ruangan
export function teksturLantai([jenis, a, b], renderer) {
    const c = document.createElement('canvas');
    c.width = c.height = 512;
    const g = c.getContext('2d');
    g.fillStyle = a;
    g.fillRect(0, 0, 512, 512);
    let s = 7;
    const acak = () => (s = (s * 16807) % 2147483647) / 2147483647;
    if (jenis === 'kayu') {
        for (let y = 0; y < 8; y++) for (let x = -1; x < 3; x++) {
            g.fillStyle = acak() > 0.5 ? a : b; g.globalAlpha = 0.55 + acak() * 0.45;
            g.fillRect(x * 256 + (y % 2) * 128, y * 64, 254, 62);
        }
        g.globalAlpha = 0.18; g.fillStyle = '#5A3010';
        for (let y = 0; y <= 8; y++) g.fillRect(0, y * 64 - 2, 512, 2);
    } else if (jenis === 'ubin') {
        g.fillStyle = b;
        g.fillRect(0, 0, 256, 256); g.fillRect(256, 256, 256, 256);
        g.globalAlpha = 0.35; g.strokeStyle = '#FFFFFF'; g.lineWidth = 4;
        [0, 256, 512].forEach((p) => { g.strokeRect(p, -4, 0, 520); g.strokeRect(-4, p, 520, 0); });
    } else {
        const n = jenis === 'rumput' ? 2600 : 1800;
        for (let i = 0; i < n; i++) {
            g.globalAlpha = 0.25 + acak() * 0.35;
            g.fillStyle = acak() > 0.5 ? b : (jenis === 'rumput' ? '#A5DB86' : '#FFFFFF');
            if (jenis !== 'rumput') g.globalAlpha *= g.fillStyle === '#ffffff' ? 0.3 : 1;
            const x = acak() * 512, y = acak() * 512;
            jenis === 'rumput' ? g.fillRect(x, y, 3, 9) : g.fillRect(x, y, 4, 4);
        }
        if (jenis !== 'rumput') { g.globalAlpha = 0.3; g.strokeStyle = b; g.lineWidth = 5; g.strokeRect(0, 0, 512, 512); }
    }
    const t = new THREE.CanvasTexture(c);
    t.wrapS = t.wrapT = THREE.RepeatWrapping;
    t.colorSpace = THREE.SRGBColorSpace;
    t.anisotropy = Math.min(8, renderer.capabilities.getMaxAnisotropy());
    return t;
}

/** Lantai, dinding, jendela, poster, plus perabot besar. Mengembalikan daftar perabot buat dianimasikan masuk. */
/**
 * Pajang foto di semua tempat sekaligus. Semua foto digambar ke SATU tekstur (kotak-kotak), jadi puluhan pigura = satu draw call.
 * tempat: [x, y, z, sisi, putar, miring]. Muncul pelan-pelan setelah fotonya siap (opacity diatur dari umpet3d.js).
 */
function pajang(scene, tempat, foto, renderer) {
    const n = Math.min(foto.length, tempat.length);
    const kolom = Math.ceil(Math.sqrt(n));
    const S = 384;
    const kanvas = document.createElement('canvas');
    kanvas.width = kanvas.height = kolom * S;
    const g = kanvas.getContext('2d');
    const tex = new THREE.CanvasTexture(kanvas);
    tex.colorSpace = THREE.SRGBColorSpace;
    tex.anisotropy = Math.min(8, renderer.capabilities.getMaxAnisotropy());
    const bagian = tempat.slice(0, n).map(([x, y, z, sisi, putar, miring = 0], k) => {
        const p = new THREE.PlaneGeometry(sisi, sisi);
        const uv = p.attributes.uv;
        for (let j = 0; j < uv.count; j++) uv.setXY(j, ((k % kolom) + uv.getX(j)) / kolom, 1 - (Math.floor(k / kolom) + 1 - uv.getY(j)) / kolom);
        p.rotateX(miring);
        p.rotateY(putar);
        p.translate(x, y, z);
        return p;
    });
    const m = new THREE.Mesh(mergeGeometries(bagian), new THREE.MeshBasicMaterial({ map: tex, transparent: true, opacity: 0, toneMapped: false }));
    bagian.forEach((b) => b.dispose());
    m.userData.siap = false;
    scene.add(m);
    Promise.allSettled(foto.slice(0, n).map((url, k) => new Promise((ok) => {
        const [x, y] = [(k % kolom) * S, Math.floor(k / kolom) * S];
        const bingkai = (isi) => {
            g.fillStyle = H; g.fillRect(x, y, S, S);
            g.fillStyle = P; g.fillRect(x + 12, y + 12, S - 24, S - 24);
            isi();
            ok();
        };
        const img = new Image();
        img.onload = () => bingkai(() => g.drawImage(img, x + 34, y + 34, S - 68, S - 68));
        img.onerror = () => bingkai(() => { g.fillStyle = '#F2C9B8'; g.fillRect(x + 34, y + 34, S - 68, S - 68); });
        img.src = url;
    }))).then(() => { tex.needsUpdate = true; m.userData.siap = true; });
    return m;
}

export function ruangan(scene, peta, bahan, renderer, foto = []) {
    const [L, D] = peta.ukuran;
    const tex = teksturLantai(peta.lantai, renderer);
    const petak = peta.lantai[0] === 'ubin' ? 2 : 3;
    tex.repeat.set(L / petak, D / petak);
    const lantai = new THREE.Mesh(new THREE.PlaneGeometry(L, D), new THREE.MeshStandardMaterial({ map: tex, roughness: peta.lantai[0] === 'ubin' ? 0.35 : 0.9 }));
    lantai.rotation.x = -Math.PI / 2;
    lantai.position.set(L / 2, 0, D / 2);
    lantai.receiveShadow = true;
    scene.add(lantai);

    const r = new Rakit();
    const adaFoto = foto.length > 0;
    const galeri = peta.kunci === 'galeri' && adaFoto;
    // Tempat pajang foto: [x, y, z, sisi, putar, miring]. Sengaja sedikit, dan tiap foto cuma dipajang sekali.
    const tempat = peta.perabot.filter((p) => p[0] === 'pigura').map(([, x, z]) => [x, 0.99, z + 0.05, 1.24, 0, -0.2]);
    const susun = (x) => {
        if (tempat.length >= foto.length) return; // fotonya habis: dindingnya biar polos
        tempat.push([x, 1.62, 0.05, galeri ? 1.75 : 1.5, 0]);
        if (! galeri) [-1.4, 1.4].forEach((dx) => tempat.push([x + dx, 1.62, 0.05, 0.95, 0]));
        r.k(1.1, 0.05, 0.05, '#C9A227', x, 2.6, 0.2, 0.02).k(0.05, 0.05, 0.2, '#C9A227', x, 2.6, 0.1, 0.02);
    };
    const T = peta.atap ? 2.8 : 1.1; // rooftop: pagar rendah
    const w = peta.dinding;
    r.k(L + 0.6, 0.5, D + 0.6, new THREE.Color(w).multiplyScalar(0.72), L / 2, -0.52, D / 2, 0.12); // alas, kayak rumah boneka
    r.k(L + 0.6, T, 0.3, w, L / 2, 0, -0.15, 0.06).k(0.3, T, D + 0.3, w, -0.15, 0, D / 2, 0.06).k(0.3, T, D + 0.3, w, L + 0.15, 0, D / 2, 0.06).k(L + 0.6, 0.28, 0.3, w, L / 2, 0, D + 0.15, 0.06);
    r.k(L, 0.16, 0.05, peta.aksen, L / 2, 0, 0.02, 0.015).k(0.05, 0.16, D, peta.aksen, 0.02, 0, D / 2, 0.015).k(0.05, 0.16, D, peta.aksen, L - 0.02, 0, D / 2, 0.015);
    if (peta.atap) {
        r.k(L + 0.6, 0.1, 0.36, peta.aksen, L / 2, T - 0.03, -0.15, 0.04).k(0.36, 0.1, D + 0.3, peta.aksen, -0.15, T - 0.03, D / 2, 0.04).k(0.36, 0.1, D + 0.3, peta.aksen, L + 0.15, T - 0.03, D / 2, 0.04);
        const kaca = peta.kunci === 'parkir' || peta.kunci === 'server' ? '#36485E' : '#BFE9FF';
        const n = Math.floor(L / 4);
        for (let i = 0; i < n; i++) {
            const x = (L / n) * (i + 0.5);
            if (adaFoto && peta.foto.some((f) => Math.abs(f - x) < 2.8)) continue; // dindingnya dipakai foto
            if (i % 3 === 1) {
                r.k(0.95, 0.7, 0.04, ['#FF8A5B', '#8E6CEF', '#3FA796', '#F5B700'][i % 4], x, 1.45, 0.02, 0.02).k(0.6, 0.07, 0.02, P, x, 1.9, 0.045, 0.01).k(0.4, 0.07, 0.02, P, x, 1.75, 0.045, 0.01);
            } else {
                r.k(2.1, 1.2, 0.06, P, x, 1.15, 0.01, 0.03).k(1.92, 1.02, 0.04, kaca, x, 1.24, 0.03, 0.02).k(0.06, 1.05, 0.05, P, x, 1.22, 0.04, 0.01).k(2.2, 0.06, 0.18, P, x, 1.1, 0.08, 0.02);
            }
        }
        if (! galeri) r.t(0.32, 0.32, 0.05, H, 0.03, 1.8, D * 0.35, [0, 0, Math.PI / 2], 28).t(0.28, 0.28, 0.06, P, 0.03, 1.795, D * 0.35, [0, 0, Math.PI / 2], 28).k(0.02, 0.18, 0.03, H, 0.07, 1.82, D * 0.35).k(0.02, 0.03, 0.14, H, 0.07, 1.81, D * 0.35 + 0.06);
        if (! galeri) r.k(0.06, 2.1, 1.1, '#A9713F', L - 0.02, 0, D * 0.55, 0.02).b(0.05, '#F5C542', L - 0.07, 1.05, D * 0.55 - 0.42).k(0.03, 0.16, 0.5, '#3FA35B', L - 0.03, 2.25, D * 0.55, 0.01);
        if (adaFoto) peta.foto.forEach(susun);
    } else {
        if (adaFoto) { // jemuran foto di pagar
            const x = peta.foto[0];
            r.k(2.9, 0.025, 0.025, '#8A5A34', x, 0.98, 0.07, 0.01);
            for (let i = -1; i <= 1; i++) {
                tempat.push([x + i * 0.9, 0.6, 0.06, 0.68, 0]);
                r.k(0.05, 0.12, 0.05, '#F5C542', x + i * 0.9, 0.92, 0.08, 0.01);
            }
        }
        // Rooftop: gedung-gedung kota di kejauhan
        const kota = ['#F6B79B', '#E89BA8', '#B99BD0', '#F3CFA0'];
        for (let i = 0; i < 16; i++) {
            const t = 3 + ((i * 37) % 7);
            r.k(2.4, t, 2, kota[i % 4], -8 + i * 2.7, -6 + t * 0.2, -6 - ((i * 13) % 5), 0.05);
            for (let k = 0; k < 6; k++) r.k(0.3, 0.3, 0.05, '#FFF1B8', -8.6 + i * 2.7 + (k % 3) * 0.6, -6 + t * 1.2 - 0.8 - Math.floor(k / 3) * 0.7, -4.98 - ((i * 13) % 5), 0.01);
        }
    }
    if (peta.kunci === 'parkir') {
        for (let i = 0; i <= 6; i++) [3, 13].forEach((z) => r.k(0.09, 0.012, 4.4, P, 0.8 + i * 3.6, 0, z, 0.004));
        for (let i = 0; i < 6; i++) r.k(1.1, 0.012, 0.12, '#F5C400', 3 + i * 3.6, 0, 8, 0.004);
    }
    // Keset di tiap pintu, biar jalan keluarnya gampang kelihatan
    for (const [x, z, lebar = 1.6] of peta.pintu) {
        const tegak = peta.ruang.some((q) => Math.abs(q[0] - x) < 0.01 && z > q[1] && z < q[3]);
        r.k(tegak ? 0.7 : lebar - 0.3, 0.02, tegak ? lebar - 0.3 : 0.7, peta.aksen, x, 0, z, 0.008);
    }
    const kulit = new THREE.Mesh(r.jadi(), bahan);
    kulit.receiveShadow = true;
    scene.add(kulit);

    // Dinding antar-ruangan: rendah, biar dari kamera atas isinya tetap kelihatan. Di rooftop jadi pagar tanaman.
    const tembok = peta.tembok.map(([a, b, c, d]) => {
        const [l, t] = [c - a, d - b];
        const q = new Rakit();
        if (peta.atap) {
            q.k(l, 0.95, t, w, 0, 0, 0, 0.03).k(l + 0.06, 0.09, t + 0.06, peta.aksen, 0, 0.93, 0, 0.03).k(l + 0.03, 0.12, t + 0.03, peta.aksen, 0, 0, 0, 0.01);
        } else {
            q.k(l, 0.85, t + (l > t ? 0.12 : 0), '#4E9E55', 0, 0.06, 0, 0.05).k(l + 0.04, 0.14, t + 0.04, '#C98F5E', 0, 0, 0, 0.02);
            const n = Math.max(1, Math.round(Math.max(l, t) / 0.55));
            for (let i = 0; i < n; i++) {
                const s = ((i + 0.5) / n - 0.5) * Math.max(l, t);
                q.b(0.2, i % 2 ? '#62B568' : '#57A95E', l > t ? s : 0, 0.88, l > t ? 0 : s);
            }
        }
        const m = new THREE.Mesh(q.jadi(), bahan);
        m.position.set((a + c) / 2, 0, (b + d) / 2);
        m.castShadow = m.receiveShadow = true;
        m.userData.tembok = true;
        scene.add(m);
        return m;
    });

    if (adaFoto) scene.userData.foto = pajang(scene, tempat, foto, renderer);

    return tembok.concat(peta.perabot.map(([jenis, x, z, putar]) => {
        const m = new THREE.Mesh(model(jenis), bahan);
        m.position.set(x, 0, z);
        m.rotation.y = putar * Math.PI / 2;
        m.castShadow = m.receiveShadow = true;
        scene.add(m);
        return m;
    }));
}
