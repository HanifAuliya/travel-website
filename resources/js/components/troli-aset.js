// Balap Troli: troli, barang jahil, dan isi tempat balapnya. Troli menghadap +z; hiasan pinggir lintasan juga menghadap +z (ke jalan).
import * as THREE from 'three';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { Rakit, pendaki, wajah, label, WARNA, PINGGUL } from './rantai-aset';
export { Rakit, pendaki, wajah, label, WARNA, PINGGUL };

/** Versi hemat buat hiasan yang diulang puluhan kali: benda kecil nggak perlu sudut membulat */
export class RakitHemat extends Rakit {
    k(w, h, d, c, x = 0, y = 0, z = 0, r = 0.05, rot) { return r >= 0.1 && w < 3 ? this.tambah(new RoundedBoxGeometry(w, h, d, 2, Math.min(r, w / 2.01, h / 2.01, d / 2.01)), c, x, y + h / 2, z, rot) : this.tambah(new THREE.BoxGeometry(w, h, d), c, x, y + h / 2, z, rot); }
    b(r, c, x = 0, y = 0, z = 0, s) { return this.tambah(new THREE.SphereGeometry(r, r > 0.5 ? 12 : r > 0.2 ? 9 : 7, r > 0.5 ? 9 : r > 0.2 ? 7 : 5), c, x, y, z, undefined, s); }
    t(a, b, h, c, x = 0, y = 0, z = 0, rot, n = 10) { return this.tambah(new THREE.CylinderGeometry(a, b, h, Math.min(n, a > 0.3 ? 14 : 8)), c, x, y + h / 2, z, rot); }
}
const acak = (n) => { const s = Math.sin(n * 91.7 + 3.1) * 43758.5453; return s - Math.floor(s); };
const ambil = (n, a) => a[Math.floor(acak(n) * a.length)], rakit = (f) => { const r = new Rakit(); f(r); return r.jadi(); };
const CERAH = ['#F2563E', '#F7B32B', '#3FA66B', '#3E7CB8', '#9466D4', '#EC6A9C', '#2FB3B0', '#FFF3DC'];
const batang = (r, a, b, t, w) => { const p = new THREE.Vector3(...a), q = new THREE.Vector3(...b), d = q.clone().sub(p), g = new THREE.CylinderGeometry(t, t, d.length(), 7); g.applyQuaternion(new THREE.Quaternion().setFromUnitVectors(new THREE.Vector3(0, 1, 0), d.normalize())); p.add(q).multiplyScalar(0.5); r.tambah(g, w, p.x, p.y, p.z); };

/** Keranjang kawat (dipakai semua troli) */
export const kawat = () => rakit((r) => {
    const K = '#C9D2DC', T = '#8E99A8', titik = (s, u, v) => { const y = 0.52 + v * 0.55, w = 0.33 + v * 0.13, z0 = -0.52 - v * 0.06, z1 = 0.6 + v * 0.26; return [s * w, y, z0 + (z1 - z0) * u]; };
    for (const s of [-1, 1]) { for (let i = 0; i <= 9; i++) batang(r, titik(s, i / 9, 0), titik(s, i / 9, 1), 0.011, K); for (let v = 0; v <= 4; v++) batang(r, titik(s, 0, v / 4), titik(s, 1, v / 4), v % 4 ? 0.011 : 0.024, K); }
    for (const u of [0, 1]) { for (let i = 1; i < 6; i++) { const a = titik(-1, u, 0), b = titik(1, u, 0), c = titik(-1, u, 1), d = titik(1, u, 1), k = i / 6; batang(r, [a[0] + (b[0] - a[0]) * k, a[1], a[2]], [c[0] + (d[0] - c[0]) * k, c[1], c[2]], 0.011, K); } for (let v = 0; v <= 4; v++) batang(r, titik(-1, u, v / 4), titik(1, u, v / 4), v % 4 ? 0.011 : 0.024, K); }
    for (let i = 1; i < 7; i++) { const a = titik(-1, i / 7, 0), b = titik(1, i / 7, 0); batang(r, a, b, 0.012, K); }
    for (const s of [-1, 1]) { batang(r, [s * 0.36, 0.24, -0.62], [s * 0.36, 0.24, 0.62], 0.03, T); batang(r, [s * 0.36, 0.24, -0.6], [s * 0.45, 1.12, -0.66], 0.028, T); batang(r, [s * 0.36, 0.24, 0.55], [s * 0.34, 0.52, 0.5], 0.026, T); batang(r, [s * 0.45, 1.12, -0.66], [s * 0.4, 1.2, -0.82], 0.026, T); for (const z of [-0.58, 0.58]) batang(r, [s * 0.36, 0.25, z], [s * 0.36, 0.14, z - 0.05], 0.032, T); }
    batang(r, [-0.36, 0.24, -0.62], [0.36, 0.24, -0.62], 0.035, T); batang(r, [-0.36, 0.24, 0.62], [0.36, 0.24, 0.62], 0.03, T);
});
/** Bagian berwarna + belanjaan */
export const cat = (w, n) => rakit((r) => {
    batang(r, [-0.42, 1.2, -0.82], [0.42, 1.2, -0.82], 0.045, w); r.k(0.5, 0.2, 0.05, w, 0, 0.72, 0.9, 0.03).k(0.36, 0.03, 0.02, '#FFFFFF', 0, 0.83, 0.925, 0.01).k(0.76, 0.05, 0.34, w, 0, 0.27, -0.78, 0.02);
    for (const s of [-1, 1]) r.b(0.07, '#3A3F4D', s * 0.44, 1.2, -0.82).k(0.05, 0.12, 0.62, w, s * 0.45, 0.94, 0.1, 0.02).b(0.055, '#FFE38A', s * 0.3, 0.66, 0.83, [1, 1, 0.5]);
    r.k(0.42, 0.42, 0.3, ambil(n, CERAH), -0.1, 0.56, 0.42, 0.04).k(0.43, 0.12, 0.31, '#FFFFFF', -0.1, 0.72, 0.42, 0.02).t(0.1, 0.1, 0.42, ambil(n + 3, CERAH), 0.24, 0.56, 0.44).c(0.1, 0.012, '#D9DFE6', 0.24, 0.98, 0.44).k(0.26, 0.5, 0.18, '#FFF3DC', 0.14, 0.56, 0.05, 0.05).b(0.16, '#7CC95B', -0.2, 0.75, 0.02).b(0.1, '#F2563E', -0.02, 1.0, 0.36).b(0.1, '#F7B32B', -0.2, 1.02, 0.46);
    r.tambah(new THREE.CapsuleGeometry(0.05, 0.46, 4, 10), '#E0A458', 0.1, 1.1, 0.12, [0.4, 0, 0.3]).tambah(new THREE.CapsuleGeometry(0.05, 0.46, 4, 10), '#D29145', 0.2, 1.08, 0.14, [0.3, 0, -0.15]);
});
export const roda = () => rakit((r) => r.t(0.13, 0.13, 0.09, '#2F333E', 0, -0.045, 0, [0, 0, Math.PI / 2], 18).t(0.06, 0.06, 0.1, '#F7B32B', 0, -0.05, 0, [0, 0, Math.PI / 2], 10));

export const pisang = () => rakit((r) => { r.b(0.12, '#FFE066', 0, 0.14, 0, [1, 0.8, 1]).t(0.03, 0.045, 0.16, '#8A6A1E', 0, 0.2, 0, undefined, 8); for (let i = 0; i < 4; i++) { const a = i * 1.57 + 0.4; r.tambah(new THREE.SphereGeometry(0.2, 10, 8), '#FFD43B', Math.sin(a) * 0.24, 0.07, Math.cos(a) * 0.24, [0.3, a, 0], [0.5, 0.18, 1.35]).b(0.035, '#8A6A1E', Math.sin(a) * 0.5, 0.03, Math.cos(a) * 0.5); } });
export const sabun = () => { const g = new THREE.CircleGeometry(1.5, 40), p = g.attributes.position; for (let i = 1; i < p.count; i++) { const a = ((i - 1) / 40) * Math.PI * 2, k = 1 + Math.sin(a * 5) * 0.12 + Math.sin(a * 3 + 1) * 0.1; p.setXY(i, p.getX(i) * k, p.getY(i) * k); } g.rotateX(-Math.PI / 2); return g; };
export const busa = () => rakit((r) => { for (let i = 0; i < 13; i++) { const a = i * 2.4, j = 0.3 + acak(i) * 1; r.b(0.07 + acak(i + 5) * 0.12, i % 3 ? '#FFFFFF' : '#D9F3FF', Math.cos(a) * j, 0.06, Math.sin(a) * j); } r.k(0.34, 0.16, 0.22, '#FF9EC4', 0.1, 0.02, 0, 0.06, [0, 0.5, 0]); });
export const balon = (w = '#3EB5F1') => rakit((r) => r.b(0.34, w, 0, 0, 0, [1, 1.15, 1]).t(0.02, 0.07, 0.1, w, 0, -0.47, 0).b(0.08, '#FFFFFF', -0.13, 0.16, 0.24, [1, 1.4, 0.5]));
export const payung = () => rakit((r) => { for (let i = 0; i < 8; i++) r.tambah(new THREE.SphereGeometry(1.15, 5, 7, (i * Math.PI) / 4, Math.PI / 4, 0, 1.15), i % 2 ? '#FFFFFF' : '#F2563E', 0, 0, 0, undefined, [1, 0.62, 1]); r.t(0.03, 0.03, 1.3, '#6B4423', 0, -0.62, 0).b(0.06, '#F7B32B', 0, 0.74, 0); });
export function kotakKejutan() { // kardus dengan tanda tanya
    const c = document.createElement('canvas'); c.width = c.height = 256; const g = c.getContext('2d'); g.fillStyle = '#E3AE66'; g.fillRect(0, 0, 256, 256); g.fillStyle = '#C98B45'; g.fillRect(0, 0, 256, 12); g.fillRect(0, 244, 256, 12); g.fillStyle = '#FBE3B5'; g.fillRect(104, 0, 48, 256); g.font = '800 190px "Plus Jakarta Sans", sans-serif'; g.textAlign = 'center'; g.textBaseline = 'middle'; g.lineWidth = 22; g.strokeStyle = '#22242E'; g.strokeText('?', 128, 138); g.fillStyle = '#FFFFFF'; g.fillText('?', 128, 138);
    const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; return [new THREE.BoxGeometry(1, 1, 1), new THREE.MeshStandardMaterial({ map: t, roughness: 0.8, emissive: '#FFB347', emissiveIntensity: 0.16 })];
}

// ---------------------------------------------------------------- tempat balap
const rak = (n) => (r) => {
    const w = ambil(n, ['#D94F3D', '#2F8F83', '#3E6FB0', '#E09A2B']); r.k(4, 0.22, 1, '#4B5262', 0, 0, 0, 0.03).k(4, 2.5, 0.1, '#E7EBF0', 0, 0.1, -0.45, 0.02).k(4.02, 0.32, 0.16, w, 0, 2.5, 0.36, 0.04).k(1.3, 0.12, 0.02, '#FFFFFF', 0, 2.6, 0.45, 0.01); for (const s of [-1, 1]) r.k(0.08, 2.7, 1, '#C3CBD6', s * 1.98, 0, 0, 0.02);
    for (let b = 0; b < 4; b++) { const y = 0.22 + b * 0.6; if (b) r.k(3.9, 0.05, 0.86, '#F4F6F8', 0, y - 0.05, 0, 0.01).k(3.9, 0.07, 0.02, b % 2 ? '#FFD666' : '#FFFFFF', 0, y - 0.06, 0.43, 0.005); for (let x = -1.75, i = 0; x < 1.7; i++) { const j = Math.floor(acak(n + b * 9 + Math.floor(i / 3)) * 3), c = ambil(n + b * 5 + Math.floor(i / 3), CERAH); if (j === 0) { r.t(0.12, 0.12, 0.34, c, x + 0.13, y, 0.2, undefined, 12).t(0.122, 0.122, 0.12, '#FFFFFF', x + 0.13, y + 0.1, 0.2, undefined, 12); x += 0.27; } else if (j === 1) { r.k(0.3, 0.42, 0.2, c, x + 0.16, y, 0.22, 0.02).k(0.2, 0.14, 0.01, '#FFFFFF', x + 0.16, y + 0.17, 0.325, 0.004); x += 0.34; } else { r.t(0.09, 0.11, 0.28, c, x + 0.12, y, 0.2, undefined, 10).t(0.04, 0.06, 0.12, '#FFFFFF', x + 0.12, y + 0.28, 0.2, undefined, 8); x += 0.25; } } }
};
const kulkas = (r) => { r.k(4, 2.7, 1, '#EDF2F6', 0, 0, -0.05, 0.06).k(3.7, 2, 0.05, '#7FC4E8', 0, 0.35, 0.44, 0.02).k(4.02, 0.3, 0.1, '#2F8FC4', 0, 2.42, 0.45, 0.03); for (let i = 0; i < 4; i++) { r.k(0.06, 2.05, 0.09, '#C3CBD6', -1.85 + i * 1.23, 0.33, 0.45, 0.02).k(0.04, 0.6, 0.06, '#4B5262', -1.65 + i * 1.23, 1, 0.52, 0.02); } for (let b = 0; b < 3; b++) for (let i = 0; i < 12; i++) r.t(0.08, 0.1, 0.36, ambil(b * 7 + i, CERAH), -1.62 + i * 0.295, 0.5 + b * 0.62, 0.47, undefined, 8); };
const buah = (n) => (r) => { r.k(3, 0.8, 1.2, '#8A5A34', 0, 0, 0, 0.05).k(3.1, 0.08, 1.3, '#A9713F', 0, 0.8, 0, 0.03); for (let k = 0; k < 3; k++) { const c = ambil(n + k, ['#F2563E', '#F7B32B', '#7CC95B', '#F28C28', '#9A4FB0']); r.k(0.92, 0.2, 1.1, '#C98E54', (k - 1) * 1, 0.86, 0, 0.03); for (let i = 0; i < 18; i++) r.b(0.13, c, (k - 1) * 1 + ((i % 4) - 1.5) * 0.21, 1.08 + (i > 11 ? 0.17 : 0), ((Math.floor(i / 4) % 3) - 1) * 0.28); } };
const lapak = (n) => (r) => {
    buah(n)(r); const a = ambil(n + 7, ['#E5533D', '#2F9C78', '#3E7CB8', '#E09A2B']); for (const x of [-1, 1]) for (const z of [-0.8, 0.75]) r.k(0.09, z < 0 ? 2.75 : 2.4, 0.09, '#7A5230', x * 1.75, 0, z, 0.02);
    for (let i = 0; i < 9; i++) r.k(0.43, 0.06, 2, i % 2 ? '#FFFFFF' : a, (i - 4) * 0.43, 2.52, 0.05, 0.02, [0.2, 0, 0]).k(0.43, 0.26, 0.04, i % 2 ? '#FFFFFF' : a, (i - 4) * 0.43, 2.12, 1.04, 0.02); r.b(0.12, '#FFE9A8', 0, 2.2, 0.3);
};
const pohon = (r) => { r.t(0.16, 0.26, 2.2, '#7B5638', 0, 0, 0, undefined, 9); for (let i = 0; i < 6; i++) r.b(0.85 + acak(i) * 0.4, i % 2 ? '#5FAE4C' : '#7CC05B', Math.cos(i * 1.05) * 0.8, 2.6 + acak(i + 4) * 1, Math.sin(i * 1.05) * 0.8, [1, 0.85, 1]); r.b(1.05, '#8CD06A', 0, 3.6, 0); };
const ruko = (n) => (r) => { const w = ambil(n, ['#F2D0A4', '#E8A598', '#A9CDB8', '#B7C6E0', '#F0E2B6']), t = 5 + acak(n) * 2.5; r.k(5, t, 3, w, 0, 0, -1.2, 0.05).k(5.2, 0.3, 3.3, '#8C5B45', 0, t, -1.2, 0.05).k(4.2, 2.1, 0.1, '#7D8798', 0, 0, 0.32, 0.03); for (let i = 1; i < 9; i++) r.k(4.2, 0.03, 0.12, '#5F6879', 0, i * 0.24, 0.33, 0.01); r.k(4.6, 0.6, 0.18, ambil(n + 2, CERAH), 0, 2.25, 0.38, 0.05).k(2.6, 0.2, 0.02, '#FFFFFF', 0, 2.45, 0.48, 0.01); for (const x of [-1.4, 1.4]) r.k(1.1, 1.2, 0.1, '#FFFFFF', x, 3.4, 0.3, 0.03).k(0.9, 1, 0.12, '#6FA8C9', x, 3.5, 0.31, 0.02).k(1.2, 0.08, 0.3, '#FFFFFF', x, 3.32, 0.4, 0.02); };
export const mobil = (w) => (r) => { r.k(1.9, 0.62, 4.1, w, 0, 0.32, 0, 0.24).k(1.62, 0.62, 2.2, w, 0, 0.85, -0.2, 0.26).k(1.5, 0.44, 2.26, '#2B3444', 0, 0.92, -0.2, 0.14).k(1.66, 0.4, 1.7, '#2B3444', 0, 0.94, -0.2, 0.12).k(1.92, 0.12, 4.12, '#3A3F4D', 0, 0.3, 0, 0.05); for (const s of [-1, 1]) { for (const z of [-1.3, 1.3]) r.t(0.36, 0.36, 0.24, '#22252E', s * 0.86, 0.24, z, [0, 0, Math.PI / 2], 18).t(0.18, 0.18, 0.26, '#C9D2DC', s * 0.86, 0.23, z, [0, 0, Math.PI / 2], 12); r.b(0.14, '#FFF3C4', s * 0.66, 0.68, 2, [1.2, 0.8, 0.5]).b(0.12, '#F2413A', s * 0.7, 0.7, -2, [1.2, 0.8, 0.5]); } };
const lampu = (r) => { r.t(0.07, 0.11, 5, '#4B5262', 0, 0, -0.3).k(0.12, 0.1, 1.6, '#4B5262', 0, 4.95, 0.4, 0.03).k(0.4, 0.1, 0.8, '#FFE9A8', 0, 4.85, 1, 0.04).k(0.6, 0.4, 0.6, '#8A93A3', 0, 0, -0.3, 0.06); };
const papanP = (r) => { r.t(0.05, 0.05, 2.2, '#C3CBD6').k(1, 1, 0.1, '#2F6FD6', 0, 2.1, 0, 0.08).k(0.14, 0.62, 0.04, '#FFFFFF', -0.17, 2.29, 0.06, 0.02).c(0.16, 0.06, '#FFFFFF', 0, 2.74, 0.06, [0, 0, 0]); };
const gedung = (n) => (r) => { const t = 14 + acak(n) * 22, w = 8 + acak(n + 1) * 5; r.k(w, t, 8, ambil(n, ['#38406E', '#454C80', '#2F3763']), 0, -4, -4, 0.1); for (let y = 0; y < t - 6; y += 1.8) for (let x = -w / 2 + 1; x < w / 2 - 0.5; x += 1.5) if (acak(n + x * 3 + y * 7) > 0.45) r.k(0.8, 0.9, 0.06, acak(x + y + n) > 0.4 ? '#FFD98A' : '#8FC7E8', x, y, 0.03, 0.01); };

/** jenis hiasan: [pembuat, lebar, dalam, jarak dari pinggir] ; seling = urutan dipasang di pinggir lintasan */
export const TEMPAT = {
    supermarket: { langit: ['#A9D6EC', '#F4FAFD'], lantai: ['#C3CCD6', '#AEBAC7'], jalan: '#CFC6B2', garis: '#F2563E', pinggir: ['#F2563E', '#FFFFFF'], cahaya: 1.9, ruang: 0.85, sinar: '#FFFFFF', dekat: [[rak(1), 4.1, 1], [rak(22), 4.1, 1], [kulkas, 4.1, 1], [rak(43), 4.1, 1], [buah(5), 3.3, 1.3], [rak(64), 4.1, 1]], jauh: [[rak(7), 4.1, 1], [rak(35), 4.1, 1], [kulkas, 4.1, 1], [rak(58), 4.1, 1]] },
    pasar: { langit: ['#5FB4E6', '#FFE9BF'], lantai: ['#D9B27C', '#C99F68'], jalan: '#A89C90', garis: '#FFF3DC', pinggir: ['#2F9C78', '#FFF3DC'], cahaya: 2.9, ruang: 1.05, sinar: '#FFE7BD', dekat: [[lapak(3), 4.1, 2.1], [lapak(14), 4.1, 2.1], [pohon, 2.4, 2.2], [lapak(31), 4.1, 2.1], [lapak(47), 4.1, 2.1]], jauh: [[ruko(2), 5.3, 4], [ruko(13), 5.3, 4], [ruko(29), 5.3, 4], [ruko(41), 5.3, 4]] },
    parkiran: { langit: ['#141A3F', '#7A4F9A'], lantai: ['#474D66', '#3D4259'], jalan: '#5B627E', garis: '#FFD666', pinggir: ['#FFC93C', '#22252E'], cahaya: 1.7, ruang: 1.25, sinar: '#C9D4FF', dekat: [[mobil('#E5533D'), 2.6, 4.3], [mobil('#F4F6F8'), 2.6, 4.3], [lampu, 2.2, 1], [mobil('#3EA6C9'), 2.6, 4.3], [mobil('#F2B53C'), 2.6, 4.3], [papanP, 1.6, 0.6], [mobil('#5FAE6C'), 2.6, 4.3]], jauh: [[gedung(3), 13, 8], [gedung(11), 13, 8], [gedung(24), 13, 8]] },
};
export const HALANG = {
    supermarket: (r) => { let n = 0; for (let b = 0; b < 4; b++) for (let i = 0; i < 4 - b; i++) for (let j = 0; j < (b < 2 ? 2 : 1); j++) r.t(0.2, 0.2, 0.42, CERAH[n++ % 5], (i - (3 - b) / 2) * 0.42, b * 0.42, (j - (b < 2 ? 0.5 : 0)) * 0.42, undefined, 14).c(0.2, 0.016, '#E7EBF0', (i - (3 - b) / 2) * 0.42, b * 0.42 + 0.41, (j - (b < 2 ? 0.5 : 0)) * 0.42); },
    pasar: (r) => { for (const [x, y, z, c] of [[-0.45, 0, 0, '#F2563E'], [0.45, 0, 0.1, '#F28C28'], [0, 0.62, 0, '#7CC95B']]) { r.k(0.84, 0.5, 0.7, '#B9804A', x, y, z, 0.03); for (let i = 0; i < 3; i++) r.k(0.86, 0.07, 0.72, '#D6A469', x, y + 0.05 + i * 0.17, z, 0.01); for (let i = 0; i < 8; i++) r.b(0.13, c, x + ((i % 4) - 1.5) * 0.19, y + 0.53, z + (i > 3 ? 0.15 : -0.15)); } },
    parkiran: (r) => { for (const [x, z] of [[-0.5, 0], [0.5, 0.1], [0, -0.5]]) r.k(0.5, 0.06, 0.5, '#F2663A', x, 0, z, 0.02).t(0.05, 0.2, 0.75, '#F2663A', x, 0.05, z, undefined, 16).t(0.105, 0.145, 0.17, '#FFFFFF', x, 0.38, z, undefined, 16); },
};
export const LEWAT = {
    supermarket: (r) => r.t(0.62, 0.7, 0.34, '#F4F6F8', 0, 0.12, 0, undefined, 28).t(0.72, 0.72, 0.1, '#2F8FC4', 0, 0.06, 0, undefined, 28).b(0.36, '#5AC8F0', 0, 0.46, 0, [1, 0.6, 1]).b(0.07, '#22242E', -0.14, 0.56, 0.3).b(0.07, '#22242E', 0.14, 0.56, 0.3).t(0.02, 0.02, 0.5, '#8E99A8', 0, 0.6, -0.1).b(0.07, '#F2413A', 0, 1.12, -0.1),
    pasar: (r) => { r.b(0.4, '#FFF7E8', 0, 0.55, 0, [0.85, 0.85, 1.1]).b(0.2, '#FFF7E8', 0, 1.02, 0.34).t(0.001, 0.08, 0.2, '#F28C28', 0, 0.92, 0.6, [Math.PI / 2, 0, 0], 10).b(0.09, '#E5324B', 0, 1.24, 0.34, [0.5, 1, 1.4]).b(0.07, '#E5324B', 0, 0.86, 0.52); for (const s of [-1, 1]) r.b(0.035, '#22242E', s * 0.12, 1.08, 0.48).b(0.26, '#F0DFC0', s * 0.32, 0.58, -0.05, [0.35, 0.8, 1.2]).t(0.03, 0.03, 0.28, '#F28C28', s * 0.13, 0, 0.02).k(0.12, 0.03, 0.2, '#F28C28', s * 0.13, 0, 0.08, 0.01); for (let i = 0; i < 3; i++) r.b(0.18, ['#C46A3A', '#8A4B2A', '#F2B53C'][i], (i - 1) * 0.13, 0.85, -0.48, [0.4, 1.4, 0.5]); },
    parkiran: mobil('#9466D4'),
};
export const gerbang = (l, w) => rakit((r) => { for (const s of [-1, 1]) { for (let i = 0; i < 8; i++) r.t(0.24, 0.24, 0.7, i % 2 ? '#FFFFFF' : w, (s * l) / 2, i * 0.7, 0); r.b(0.36, '#FFC93C', (s * l) / 2, 5.8, 0); } r.k(l, 1.3, 0.3, '#22242E', 0, 4.1, 0, 0.12); const n = Math.round(l / 0.55); for (let i = 0; i < n; i++) for (let j = 0; j < 2; j++) r.k(l / n, 0.3, 0.34, (i + j) % 2 ? '#FFFFFF' : '#22242E', (i + 0.5) * (l / n) - l / 2, 3.5 + j * 0.3, 0, 0.01); });
