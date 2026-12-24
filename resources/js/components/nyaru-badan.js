// Nyaru: badan bunglon yang bisa dilukis. Tiap bagian badan = permukaan f(u, v) yang punya petak sendiri di satu canvas 512 × 512.
// Posisi 3D tiap piksel dihitung di awal, jadi kuasnya bekerja di ruang 3D: sapuan nyambung antar bagian & nggak ada garis sambungan.
import * as THREE from 'three';
import { RINGAN, Rakit } from './kapal3d';

export const KULIT = 512;
const TAU = Math.PI * 2, jepit = (v, a, b) => Math.max(a, Math.min(b, v)), halus = (p) => { p = jepit(p, 0, 1); return p * p * (3 - 2 * p); };

/** Kapsul lentur dari (0, 0) turun sepanjang L */
const ruas = (r, L, ujung) => (u, v) => {
    const f = v * Math.PI, c = Math.cos(f), s = Math.sin(f), a = u * TAU, R = r * Math.pow(Math.max(s, 0), 0.55), y = -L / 2 + Math.sign(c) * Math.pow(Math.abs(c), 0.75) * (L / 2 + r * 0.9);
    const p = [Math.sin(a) * R, y, Math.cos(a) * R]; ujung?.(p, halus((-y - L * 0.55) / (L * 0.4)), a); return p;
};
const kepala = (u, v) => { // bulat, sedikit gepeng, dengan jambul bunglon ke belakang
    const f = v * Math.PI, a = u * TAU, s = Math.sin(f), x = Math.sin(a) * s, y = Math.cos(f), z = Math.cos(a) * s, jambul = Math.exp(-(x * x) / 0.16) * halus((y - z * 0.8 - 0.1) / 1.2);
    const mata = Math.exp(-((Math.abs(x) - 0.62) ** 2 + (y - 0.22) ** 2 + (z - 0.72) ** 2) / 0.05), moncong = halus((z - 0.55) / 0.45) * halus((0.35 - y) / 0.5);
    return [x * 0.25 * (1 + mata * 0.2), 0.2 + y * 0.225 + jambul * 0.085 + mata * 0.014, z * 0.24 - jambul * 0.095 + mata * 0.06 + moncong * 0.035];
};
const badanF = (u, v) => { const f = v * Math.PI, c = Math.cos(f), s = Math.pow(Math.max(0, Math.sin(f)), 0.42), a = u * TAU, t = (1 - c) / 2, R = 0.118 + 0.074 * halus(t * 1.25); return [Math.sin(a) * s * R, 0.47 - t * 0.55, Math.cos(a) * s * R * 0.92 + 0.02 * t]; };
const ekor = (u, v) => { // melingkar di ujung
    const jari = 0.062 * Math.pow(1 - v, 0.62) + 0.017, a = u * TAU, p = (q) => { const g = q * 5.4, R = 0.17 * (1 - q * 0.72); return [0, 0.17 - Math.cos(g) * R - 0.05, -0.1 - Math.sin(Math.min(g, 1.2)) * 0.1 - q * 0.06 - Math.sin(g) * R * 0.9]; }, A = p(v), Bb = p(Math.min(1, v + 0.01)), C = p(Math.max(0, v - 0.01)), dy = Bb[1] - C[1], dz = Bb[2] - C[2], j = Math.hypot(dy, dz) || 1, tutup = Math.min(1, (1 - v) * 14, v * 14 + 0.3);
    return [Math.sin(a) * jari * tutup, A[1] + Math.cos(a) * jari * tutup * dz / j, A[2] - Math.cos(a) * jari * tutup * dy / j];
};
const tangan = (p, h) => { p[0] *= 1 + h * 0.28; p[2] *= 1 + h * 0.28; }, kaki = (p, h, a) => { p[2] += h * (0.035 + Math.max(0, Math.cos(a)) * 0.075); p[0] *= 1 + h * 0.18; };

/** nama => [petak x, y, w, h di canvas, permukaan] */
const BAGIAN = {
    kepala: [0, 0, 200, 200, kepala], badan: [200, 0, 212, 200, badanF], ekor: [412, 0, 100, 200, ekor],
    lenganL: [0, 200, 128, 156, ruas(0.066, 0.19)], sikuL: [128, 200, 128, 156, ruas(0.06, 0.18, tangan)], lenganR: [256, 200, 128, 156, ruas(0.066, 0.19)], sikuR: [384, 200, 128, 156, ruas(0.06, 0.18, tangan)],
    pahaL: [0, 356, 128, 156, ruas(0.084, 0.17)], lututL: [128, 356, 128, 156, ruas(0.076, 0.18, kaki)], pahaR: [256, 356, 128, 156, ruas(0.084, 0.17)], lututR: [384, 356, 128, 156, ruas(0.076, 0.18, kaki)],
};
const TEPI = 3;
let cetakan = null;
/** Geometri + posisi & arah tiap piksel; dihitung sekali, dipakai semua pemain */
const cetak = () => {
    if (cetakan) return cetakan;
    cetakan = {};
    for (const [nama, [px, py, w, h, f]] of Object.entries(BAGIAN)) {
        const n = RINGAN ? 18 : 28, m = RINGAN ? 14 : 22, pos = [], nor = [], uv = [], ix = [];
        const arah = (u, v) => { const e = 0.004, a = f(u - e, v), b = f(u + e, v), v1 = jepit(v - e, 0.002, 0.998), v2 = jepit(v + e, 0.002, 0.998), c = f(u, v1), d = f(u, v2), x = [b[0] - a[0], b[1] - a[1], b[2] - a[2]], y = [d[0] - c[0], d[1] - c[1], d[2] - c[2]], q = [y[1] * x[2] - y[2] * x[1], y[2] * x[0] - y[0] * x[2], y[0] * x[1] - y[1] * x[0]], j = Math.hypot(...q) || 1; return q.map((k) => k / j); };
        for (let j = 0; j <= m; j++) for (let i = 0; i <= n; i++) { const u = i / n, v = j / m; pos.push(...f(u, v)); nor.push(...arah(u, jepit(v, 0.012, 0.988))); uv.push((px + TEPI + u * (w - TEPI * 2)) / KULIT, 1 - (py + TEPI + v * (h - TEPI * 2)) / KULIT); if (i < n && j < m) { const a = j * (n + 1) + i, b = a + n + 1; ix.push(a, b, a + 1, b, b + 1, a + 1); } }
        const g = new THREE.BufferGeometry(); g.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3)); g.setAttribute('normal', new THREE.Float32BufferAttribute(nor, 3)); g.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2)); g.setIndex(ix); g.computeBoundingSphere();
        // Pastikan segitiganya menghadap keluar
        { const a = new THREE.Vector3(), b = new THREE.Vector3(), c = new THREE.Vector3(), q = ((m / 2) | 0) * n * 6, P = g.attributes.position; a.fromBufferAttribute(P, ix[q]); b.fromBufferAttribute(P, ix[q + 1]); c.fromBufferAttribute(P, ix[q + 2]); const nn = b.clone().sub(a).cross(c.clone().sub(a)); if (nn.dot(new THREE.Vector3().fromBufferAttribute(g.attributes.normal, ix[q])) < 0) { for (let i = 0; i < nor.length; i++) nor[i] = nor[i]; } const luar = a.clone().sub(g.boundingSphere.center); if (nama !== 'ekor' && nn.dot(luar) < 0) { for (let i = 0; i < ix.length; i += 3) [ix[i + 1], ix[i + 2]] = [ix[i + 2], ix[i + 1]]; g.setIndex(ix); } const N = g.attributes.normal; if (nama !== 'ekor' && new THREE.Vector3().fromBufferAttribute(N, ix[q]).dot(luar) < 0) for (let i = 0; i < N.array.length; i++) N.array[i] *= -1; }
        const titik = new Float32Array(w * h * 3), hadap = new Float32Array(w * h * 3);
        const balik = nama !== 'ekor' && (() => { const p = f(0.1, 0.5), q = arah(0.1, 0.5), c = g.boundingSphere.center; return (p[0] - c.x) * q[0] + (p[1] - c.y) * q[1] + (p[2] - c.z) * q[2] < 0; })() ? -1 : 1;
        for (let j = 0; j < h; j++) for (let i = 0; i < w; i++) { const u = (i + 0.5 - TEPI) / (w - TEPI * 2), v = jepit((j + 0.5 - TEPI) / (h - TEPI * 2), 0, 1), k = (j * w + i) * 3; titik.set(f(u, v), k); hadap.set(arah(u, jepit(v, 0.012, 0.988)).map((q) => q * balik), k); }
        cetakan[nama] = { g, px, py, w, h, titik, hadap };
    }
    return cetakan;
};

/** Pose: [tinggi pinggul, miring depan, badan, kepala, lengan [ayun, buka], siku, paha [ayun, buka], lutut, ekor buka] */
export const POSE = [
    ['Berdiri', '🧍', { y: 0.43, lengan: [0, 0.2], siku: -0.15 }],
    ['Bintang', '⭐', { y: 0.38, lengan: [0, 1.75], siku: 0, paha: [0, 0.62] }],
    ['Jongkok', '🐸', { y: 0.2, badan: 0.35, kepala: -0.35, lengan: [-0.9, 0.35], siku: -0.5, paha: [-1.75, 0.5], lutut: 2.1 }],
    ['Bola', '🫘', { y: 0.2, badan: 0.85, kepala: 0.55, lengan: [-1.1, 0.15], siku: -1.5, paha: [-2.2, 0.12], lutut: 2.3 }],
    ['Rebah', '😴', { y: 0.17, rx: -Math.PI / 2, lengan: [0, 0.35], siku: 0, paha: [0, 0.14] }],
    ['Duduk', '🪑', { y: 0.12, badan: -0.05, lengan: [0.35, 0.35], siku: -0.2, paha: [-1.5, 0.22], lutut: 0.1 }],
    ['Jungkir', '🙃', { y: 0.93, rx: Math.PI, lengan: [0, 2.5], siku: 0, paha: [0, 0.35] }],
    ['Tiang', '🕯️', { y: 0.43, lengan: [0, 3.02], siku: 0, paha: [0, 0] }],
].map(([n, i, p]) => [n, i, { rx: 0, badan: 0, kepala: 0, lengan: [0, 0.2], siku: 0, paha: [0, 0.05], lutut: 0, ...p }]);

const topi = (r) => { r.b(0.262, '#E5484D', 0, 0.26, -0.02, [1, 0.82, 1]).k(0.36, 0.03, 0.24, '#B5303A', 0, 0.27, 0.22, 0.015).b(0.035, '#FFD12E', 0, 0.475, -0.02).c(0.075, 0.022, '#2B2D3A', -0.1, 0.36, 0.17, [-0.5, 0, 0]).c(0.075, 0.022, '#2B2D3A', 0.1, 0.36, 0.17, [-0.5, 0, 0]).b(0.066, '#8FE3FF', -0.1, 0.36, 0.17, [1, 1, 0.4]).b(0.066, '#8FE3FF', 0.1, 0.36, 0.17, [1, 1, 0.4]); };

export class Badan {
    constructor(pencari = false, geoPistol = null) {
        const C = cetak(), s = (x, y, z, induk) => { const g = new THREE.Group(); g.position.set(x, y, z); induk.add(g); return g; };
        this.canvas = document.createElement('canvas'); this.canvas.width = this.canvas.height = KULIT; this.ctx = this.canvas.getContext('2d', { willReadFrequently: true });
        this.ctx.fillStyle = pencari ? '#FF9D4D' : '#FFFFFF'; this.ctx.fillRect(0, 0, KULIT, KULIT);
        this.map = new THREE.CanvasTexture(this.canvas); this.map.colorSpace = THREE.SRGBColorSpace; this.map.anisotropy = 4;
        this.bahan = new THREE.MeshStandardMaterial({ map: this.map, roughness: 0.82, emissive: '#FFFFFF', emissiveIntensity: 0 });
        this.g = new THREE.Group(); this.pipih = s(0, 0, 0, this.g); this.akar = s(0, 0.43, 0, this.pipih); this.mesh = [];
        const m = (nama, induk) => { const q = new THREE.Mesh(C[nama].g, this.bahan); q.castShadow = q.receiveShadow = true; q.userData.bagian = nama; q.userData.badan = this; induk.add(q); this.mesh.push(q); return q; };
        this.bdn = s(0, 0, 0, this.akar); m('badan', this.bdn); this.kpl = s(0, 0.41, 0.01, this.bdn); m('kepala', this.kpl); this.ekr = s(0, -0.02, -0.02, this.akar); m('ekor', this.ekr);
        this.lengan = [-1, 1].map((k) => { const a = s(k * 0.155, 0.35, 0, this.bdn), b = s(0, -0.2, 0, a); m(k < 0 ? 'lenganL' : 'lenganR', a); m(k < 0 ? 'sikuL' : 'sikuR', b); return [a, b, k]; });
        this.paha = [-1, 1].map((k) => { const a = s(k * 0.085, -0.03, 0, this.akar), b = s(0, -0.18, 0, a); m(k < 0 ? 'pahaL' : 'pahaR', a); m(k < 0 ? 'lututL' : 'lututR', b); return [a, b, k]; });
        const hitam = new THREE.MeshStandardMaterial({ color: '#1B1C26', roughness: 0.25 }), putih = new THREE.MeshBasicMaterial({ color: '#FFFFFF' });
        this.mata = [-1, 1].map((k) => { const g = s(k * 0.176, 0.262, 0.212, this.kpl), b = new THREE.Mesh(new THREE.SphereGeometry(0.041, 16, 12), hitam), c = new THREE.Mesh(new THREE.SphereGeometry(0.012, 8, 6), putih); c.position.set(0.012, 0.016, 0.032); g.add(b, c); return g; });
        if (pencari) { const r = new Rakit(); topi(r); const q = new THREE.Mesh(r.jadi(), new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 0.5 })); q.castShadow = true; this.kpl.add(q); if (geoPistol) { const p = new THREE.Mesh(geoPistol, q.material); p.position.set(0, -0.22, 0.04); p.rotation.set(Math.PI / 2, Math.PI, 0, 'YXZ'); p.scale.setScalar(0.85); p.castShadow = true; this.lengan[1][1].add(p); } }
        this.pencari = pencari; this.kini = structuredClone(POSE[0][2]); this.nempel = 0; this.jl = 0; this.w = Math.random() * 6; this.diam = 0; this.p = 0;
    }

    /** s pose, n nempel, g jalan (0–2), p: roll kalau nempel / arah pandang pencari */
    gerak(dt, t, { s = 0, n = 0, g = 0, p = 0, udara = 0 }) {
        const k = 1 - Math.exp(-dt * 11), T = POSE[s][2], q = this.kini, a = (x, y) => x + (y - x) * k; q.y = a(q.y, T.y); q.rx = a(q.rx, T.rx); for (const j of ['badan', 'kepala', 'siku', 'lutut']) q[j] = a(q[j], T[j]); for (const j of ['lengan', 'paha']) q[j] = [a(q[j][0], T[j][0]), a(q[j][1], T[j][1])];
        this.nempel = a(this.nempel, n); this.jl = a(this.jl, g ? 1 : 0); this.w += dt * (g === 2 ? 15 : 11); this.p = a(this.p, p); this.diam = g ? 0 : this.diam + dt;
        const w = this.w, jl = this.jl * (1 - this.nempel * 0.55), f = Math.sin(w), kecil = s === 0 ? 1 : 0.45, napas = Math.sin(t * 1.9) * 0.006 * (1 - this.jl);
        this.pipih.scale.z = 1 - this.nempel * 0.5; this.akar.position.y = q.y + Math.abs(f) * 0.035 * jl; this.akar.rotation.set(q.rx, 0, f * 0.07 * jl);
        if (this.nempel > 0.01 && ! this.pencari) { this.pipih.position.y = 0.62 * (1 - Math.cos(this.p * this.nempel)); this.pipih.position.x = 0.62 * Math.sin(this.p * this.nempel); this.pipih.rotation.z = this.p * this.nempel; } else { this.pipih.position.set(0, 0, 0); this.pipih.rotation.z = 0; }
        this.bdn.rotation.set(q.badan + jl * 0.12, f * 0.12 * jl, 0); this.bdn.scale.setScalar(1 + napas); this.kpl.rotation.set(q.kepala - jl * 0.08 + (this.pencari ? -this.p * 0.8 : 0), 0, -f * 0.06 * jl);
        this.lengan.forEach(([A, Bb, m], i) => { const y = Math.sin(w + i * Math.PI) * 0.75 * jl * kecil; if (this.pencari && i) { A.rotation.set(-1.35 - this.p * 0.9, 0, 0.05); Bb.rotation.x = -0.15; } else { A.rotation.set(q.lengan[0] + y - udara * 0.4, 0, m * (q.lengan[1] + udara * 1.1)); Bb.rotation.x = q.siku - 0.5 * jl * kecil; } });
        this.paha.forEach(([A, Bb, m], i) => { const y = Math.sin(w + i * Math.PI + Math.PI) * 0.8 * jl * kecil; A.rotation.set(q.paha[0] + y - udara * 0.5, 0, m * q.paha[1]); Bb.rotation.x = q.lutut + Math.max(0, -Math.cos(w + i * Math.PI)) * 0.9 * jl * kecil + udara * 0.8; });
        this.ekr.rotation.set(0, this.nempel * 1.35, Math.sin(t * 1.3) * 0.05 * (1 - this.nempel) + f * 0.2 * jl);
        const merem = this.diam > 4 && ! this.pencari ? 0.22 : Math.sin(t * 0.9 + this.w) > 0.992 ? 0.15 : 1; this.mata.forEach((m) => (m.scale.y += (merem - m.scale.y) * k));
    }

    // ---------------------------------------------------------------- melukis
    /** Sapuan bulat di titik dunia; hanya sisi yang menghadap ke arah yang sama dengan titik kena */
    kuas(titik, arah, jari, warna) {
        const C = cetak(), c = new THREE.Color(warna), v = new THREE.Vector3(), n = new THREE.Vector3(), inv = new THREE.Matrix4(), srgb = c.getHex(THREE.SRGBColorSpace), cr = (srgb >> 16) & 255, cg = (srgb >> 8) & 255, cb = srgb & 255;
        for (const q of this.mesh) {
            const b = C[q.userData.bagian]; inv.copy(q.matrixWorld).invert(); v.copy(titik).applyMatrix4(inv); if (v.distanceTo(b.g.boundingSphere.center) > b.g.boundingSphere.radius + jari) continue;
            n.copy(arah).transformDirection(inv); const lembut = 0.009, R2 = (jari + lembut) ** 2, sz = this.nempelSkala(); let x1 = b.w, y1 = b.h, x2 = -1, y2 = -1, gambar = null;
            for (let j = 0, k = 0; j < b.h; j++) for (let i = 0; i < b.w; i++, k += 3) {
                const dx = b.titik[k] - v.x, dy = b.titik[k + 1] - v.y, dz = (b.titik[k + 2] - v.z) * sz, d2 = dx * dx + dy * dy + dz * dz; if (d2 > R2 || b.hadap[k] * n.x + b.hadap[k + 1] * n.y + b.hadap[k + 2] * n.z < -0.25) continue;
                gambar ??= this.ctx.getImageData(b.px, b.py, b.w, b.h); const o = (j * b.w + i) * 4, al = Math.min(1, (jari + lembut - Math.sqrt(d2)) / (lembut * 2)), D = gambar.data;
                D[o] += (cr - D[o]) * al; D[o + 1] += (cg - D[o + 1]) * al; D[o + 2] += (cb - D[o + 2]) * al; D[o + 3] = 255; if (i < x1) x1 = i; if (i > x2) x2 = i; if (j < y1) y1 = j; if (j > y2) y2 = j;
            }
            if (gambar) { this.ctx.putImageData(gambar, b.px, b.py, x1, y1, x2 - x1 + 1, y2 - y1 + 1); this.map.needsUpdate = true; }
        }
    }
    nempelSkala() { return this.pipih.scale.z; }
    ember(bagian, warna) { this.ctx.fillStyle = warna; if (bagian) { const [x, y, w, h] = BAGIAN[bagian]; this.ctx.fillRect(x, y, w, h); } else this.ctx.fillRect(0, 0, KULIT, KULIT); this.map.needsUpdate = true; }
    simpan() { return this.ctx.getImageData(0, 0, KULIT, KULIT); }
    pulihkan(d) { this.ctx.putImageData(d, 0, 0); this.map.needsUpdate = true; }
    tempel(img) { this.ctx.drawImage(img, 0, 0, KULIT, KULIT); this.map.needsUpdate = true; }
    /** Catnya luntur dari atas ke bawah: q 0..1 */
    luntur(q) { this.ctx.fillStyle = '#FFFFFF'; for (let i = 0; i < 26; i++) { const h = (0.3 + 0.7 * Math.abs(Math.sin(i * 12.9))) * q * 1.6; for (const y of [0, 200, 356]) this.ctx.fillRect(i * 20, y, 21, Math.min(y ? 156 : 200, h * 200)); } this.map.needsUpdate = true; }
    buang() { this.map.dispose(); this.bahan.dispose(); }
}
