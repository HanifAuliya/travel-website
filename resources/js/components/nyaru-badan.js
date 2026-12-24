// Nyaru: orang-orangan putih polos yang bisa dilukis. Bentuknya satu badan mulus (gabungan halus bola & kapsul) yang ditekuk pakai tulang.
// Tiap bagian punya petak sendiri di satu canvas 512 × 512, tapi permukaan & arah cahayanya sama persis di pertemuannya, jadi nggak ada sambungan.
// Kuasnya bekerja di badan posisi netral (tangan terentang), jadi sapuan nyambung antar bagian & nggak peduli lagi pose apa.
import * as THREE from 'three';
import { RINGAN, Rakit } from './kapal3d';

export const KULIT = 512;
const TAU = Math.PI * 2, jepit = (v, a, b) => Math.max(a, Math.min(b, v)), halus = (p) => { p = jepit(p, 0, 1); return p * p * (3 - 2 * p); };

// ---------------------------------------------------------------- bentuk (0, 0, 0 = pinggul, telapak kaki di y -0.43)
const KEPALA = [0, 0.615, 0], BAHU = [0.13, 0.365], SIKU = 0.32, UJUNG = 0.5, PAHA = [0.079, -0.03], LUTUT = -0.19, TUMIT = -0.355, R = { kepala: 0.152, badan: 0.098, lengan: 0.064, kaki: 0.072 };
const kapsul = (x, y, z, ax, ay, bx, by, r) => { const dx = bx - ax, dy = by - ay, t = jepit(((x - ax) * dx + (y - ay) * dy) / (dx * dx + dy * dy), 0, 1); return Math.hypot(x - ax - dx * t, y - ay - dy * t, z) - r; };
const gabung = (a, b, k) => { const h = Math.max(k - Math.abs(a - b), 0) / k; return Math.min(a, b) - h * h * k / 4; };
/** Jarak ke tiap bagian: kepala, badan, lengan kiri, kanan, kaki kiri, kanan */
const jarak = (x, y, z) => [
    Math.hypot(x, y - KEPALA[1], z) - R.kepala, kapsul(x * 0.65, y, z, 0, 0.06, 0, 0.35, R.badan),
    kapsul(x, y, z, -BAHU[0], BAHU[1], -UJUNG, BAHU[1], R.lengan), kapsul(x, y, z, BAHU[0], BAHU[1], UJUNG, BAHU[1], R.lengan),
    kapsul(x, y, z, -PAHA[0], PAHA[1], -PAHA[0], TUMIT, R.kaki), kapsul(x, y, z, PAHA[0], PAHA[1], PAHA[0], TUMIT, R.kaki),
];
const bentuk = (x, y, z) => { const [k, b, l1, l2, k1, k2] = jarak(x, y, z); return gabung(gabung(gabung(b, Math.min(l1, l2), 0.1), Math.min(k1, k2), 0.055), k, 0.045); };
const arahKeluar = (x, y, z) => { const e = 0.002, n = [bentuk(x + e, y, z) - bentuk(x - e, y, z), bentuk(x, y + e, z) - bentuk(x, y - e, z), bentuk(x, y, z + e) - bentuk(x, y, z - e)], j = Math.hypot(...n) || 1; return n.map((q) => q / j); };
/** Titik di kulit kapsul sendiri ditarik ke permukaan gabungan; yang jauh di dalam badan dibiarkan (nggak kelihatan) */
const keKulit = (p) => { for (let i = 0; i < 5; i++) { const d = bentuk(...p), q = halus((d + 0.062) / 0.024), n = arahKeluar(...p); p = p.map((v, k) => v - n[k] * d * q); } if (bentuk(...p) < -0.003) { const n = arahKeluar(...p); p = p.map((v, k) => v - n[k] * 0.012); } return p; };

/** Kapsul dari A ke B: u keliling, v memanjang (kedua ujung bulat). Sambungan u ada di sisi belakang */
const pipa = (A, B, r, lebar = 1) => { const L = Math.hypot(B[0] - A[0], B[1] - A[1]), dx = (B[0] - A[0]) / L, dy = (B[1] - A[1]) / L, busur = Math.PI / 2 * r, total = L + busur * 2;
    return (u, v) => { const s = v * total, f = s < busur ? s / r : s > busur + L ? Math.PI / 2 + (s - busur - L) / r : Math.PI / 2, t = jepit(s - busur, 0, L) - Math.cos(f) * r, q = Math.sin(f) * r, a = u * TAU + Math.PI; return [A[0] + dx * t - dy * Math.sin(a) * q * lebar, A[1] + dy * t + dx * Math.sin(a) * q * lebar, Math.cos(a) * q]; }; };
const bola = (u, v) => { const f = v * Math.PI, a = u * TAU + Math.PI, s = Math.sin(f) * R.kepala; return [Math.sin(a) * s, KEPALA[1] + Math.cos(f) * R.kepala, Math.cos(a) * s]; };

/** [petak x, y, w, h di canvas, permukaan] */
const BAGIAN = [
    [0, 0, 256, 232, bola], [256, 0, 256, 232, pipa([0, 0.35], [0, 0.06], R.badan, 1 / 0.65)],
    [0, 232, 128, 280, pipa([-BAHU[0] + 0.05, BAHU[1]], [-UJUNG, BAHU[1]], R.lengan)], [128, 232, 128, 280, pipa([BAHU[0] - 0.05, BAHU[1]], [UJUNG, BAHU[1]], R.lengan)],
    [256, 232, 128, 280, pipa([-PAHA[0], PAHA[1]], [-PAHA[0], TUMIT], R.kaki)], [384, 232, 128, 280, pipa([PAHA[0], PAHA[1]], [PAHA[0], TUMIT], R.kaki)],
];
// ---------------------------------------------------------------- tulang: pinggul, dada, kepala, lengan & siku kiri, kanan, paha & lutut kiri, kanan
const TULANG = [[0, 0, 0], [0, 0.13, 0], [0, 0.46, 0], [-BAHU[0], BAHU[1], 0], [-SIKU, BAHU[1], 0], [BAHU[0], BAHU[1], 0], [SIKU, BAHU[1], 0], [-PAHA[0], PAHA[1], 0], [-PAHA[0], LUTUT, 0], [PAHA[0], PAHA[1], 0], [PAHA[0], LUTUT, 0]];
const bobot = (x, y) => {
    const w = new Array(11).fill(0), ax = Math.abs(x), l = halus((ax - 0.06) / 0.15) * halus((y - 0.17) / 0.14) * (1 - halus((y - 0.45) / 0.02)), siku = halus((ax - SIKU + 0.07) / 0.14), k = halus((0.05 - y) / 0.14), kanan = halus(x / 0.05 + 0.5), lutut = halus((LUTUT + 0.075 - y) / 0.15), kpl = halus((y - 0.44) / 0.05), dada = halus((y - 0.02) / 0.22), s = (1 - l) * (1 - k);
    w[0] = s * (1 - kpl) * (1 - dada); w[1] = s * (1 - kpl) * dada; w[2] = s * kpl; w[x < 0 ? 3 : 5] = l * (1 - siku); w[x < 0 ? 4 : 6] = l * siku; w[7] = (1 - l) * k * (1 - kanan) * (1 - lutut); w[8] = (1 - l) * k * (1 - kanan) * lutut; w[9] = (1 - l) * k * kanan * (1 - lutut); w[10] = (1 - l) * k * kanan * lutut;
    const q = w.map((v, i) => [v, i]).sort((a, b) => b[0] - a[0]).slice(0, 4), j = q.reduce((a, b) => a + b[0], 0) || 1; return [q.map((a) => a[1]), q.map((a) => a[0] / j)];
};

const TEPI = 3;
let cetakan = null;
/** Geometri + posisi, arah & pemilik tiap piksel; dihitung sekali, dipakai semua pemain */
const cetak = () => {
    if (cetakan) return cetakan;
    const pos = [], nor = [], uv = [], ix = [], si = [], sw = [], titik = new Float32Array(KULIT * KULIT * 3), hadap = new Float32Array(KULIT * KULIT * 3), milik = new Uint8Array(KULIT * KULIT), n = RINGAN ? 24 : 36, m = RINGAN ? 24 : 40;
    const lingkup = BAGIAN.map(([px, py, w, h, f]) => {
        const awal = pos.length / 3, P = [], N = [];
        for (let j = 0; j <= m; j++) for (let i = 0; i <= n; i++) {
            const u = i / n, v = j / m, p = keKulit(f(i === n ? 0 : u, v)), q = arahKeluar(...p), [a, b] = bobot(p[0], p[1]); P.push(p); N.push(q); pos.push(...p); nor.push(...q); si.push(...a); sw.push(...b);
            uv.push((px + TEPI + u * (w - TEPI * 2)) / KULIT, 1 - (py + TEPI + v * (h - TEPI * 2)) / KULIT);
            if (i < n && j < m) { const c = awal + j * (n + 1) + i, d = c + n + 1; ix.push(c, d, c + 1, d, d + 1, c + 1); }
        }
        for (let y = 0; y < h; y++) for (let x = 0; x < w; x++) { // sisipkan dari titik jaring terdekat
            const u = ((x + 0.5 - TEPI) / (w - TEPI * 2) + 1) % 1 * n, v = jepit((y + 0.5 - TEPI) / (h - TEPI * 2), 0, 1) * m, i = Math.min(n - 1, u | 0), j = Math.min(m - 1, v | 0), a = u - i, b = v - j, o = j * (n + 1) + i, k = (py + y) * KULIT + px + x;
            for (let c = 0; c < 3; c++) { const s = (Q) => (Q[o][c] * (1 - a) + Q[o + 1][c] * a) * (1 - b) + (Q[o + n + 1][c] * (1 - a) + Q[o + n + 2][c] * a) * b; titik[k * 3 + c] = s(P); hadap[k * 3 + c] = s(N); }
            const d = jarak(titik[k * 3], titik[k * 3 + 1], titik[k * 3 + 2]); milik[k] = d.indexOf(Math.min(...d));
        }
        const s = new THREE.Box3().setFromPoints(P.map((q) => new THREE.Vector3(...q))).getBoundingSphere(new THREE.Sphere()), petak = []; // tiap 16 baris: kotak pembatasnya, biar kuas cuma ngitung yang dekat
        for (let y = 0; y < h; y += 16) { const B = new THREE.Box3(), v = new THREE.Vector3(); for (let j = y; j < Math.min(h, y + 16); j++) for (let x = 0; x < w; x++) B.expandByPoint(v.fromArray(titik, ((py + j) * KULIT + px + x) * 3)); petak.push(B); } return { s, petak };
    });
    const dalam = (i) => bentuk(pos[i * 3], pos[i * 3 + 1], pos[i * 3 + 2]) < -0.01; // segitiga yang tersembunyi di dalam badan dibuang
    for (let i = ix.length - 3; i >= 0; i -= 3) if (dalam(ix[i]) && dalam(ix[i + 1]) && dalam(ix[i + 2])) ix.splice(i, 3);
    // Segitiga harus menghadap keluar
    for (let i = 0; i < ix.length; i += 3) { const [a, b, c] = [ix[i] * 3, ix[i + 1] * 3, ix[i + 2] * 3], s = [0, 1, 2].map((k) => pos[b + k] - pos[a + k]), t = [0, 1, 2].map((k) => pos[c + k] - pos[a + k]); if ((s[1] * t[2] - s[2] * t[1]) * nor[a] + (s[2] * t[0] - s[0] * t[2]) * nor[a + 1] + (s[0] * t[1] - s[1] * t[0]) * nor[a + 2] < 0) [ix[i + 1], ix[i + 2]] = [ix[i + 2], ix[i + 1]]; }
    const g = new THREE.BufferGeometry(); g.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3)); g.setAttribute('normal', new THREE.Float32BufferAttribute(nor, 3)); g.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2)); g.setAttribute('skinIndex', new THREE.Uint16BufferAttribute(si, 4)); g.setAttribute('skinWeight', new THREE.Float32BufferAttribute(sw, 4)); g.setIndex(ix);
    return (cetakan = { g, lingkup, titik, hadap, milik, balik: TULANG.map((p) => new THREE.Matrix4().makeTranslation(-p[0], -p[1], -p[2])) });
};

/**
 * Pose. y tinggi pinggul, x geser, rx/rz rebah, badan & kepala membungkuk; paha [ayun, buka], lutut.
 * lengan [ayun, buka (0 turun, π ke atas)], siku [tekuk ke depan, tekuk ke atas]; lengan2/siku2 = tangan kanan kalau beda.
 */
export const POSE = [
    ['Berdiri', '🧍', {}],
    ['Bintang', '⭐', { y: 0.375, lengan: [0, 1.95], paha: [0, 0.6] }],
    ['Angkat', '🙆', { lengan: [0, 2.5], siku: [0, 0.75] }],
    ['Otot', '💪', { lengan: [0, 1.5], siku: [0, 1.5] }],
    ['Miring', '😴', { y: 0.195, x: 0.16, rz: Math.PI / 2 - 0.09, kepala: 0.1, lengan: [-0.5, 2.75], siku: [0.35, 0.95], lengan2: [0, 0.12], siku2: [0, 0] }],
    ['Meringkuk', '🐢', { y: 0.285, z: -0.14, rx: 1.3, badan: 0.25, kepala: 0.6, lengan: [-1.35, 0.1], siku: [1.6, 0], paha: [-2.05, 0.06], lutut: 2.35 }],
    ['Bungkuk', '🙇', { rx: 0.45, z: -0.1, y: 0.42, badan: 0.75, kepala: 0.25, lengan: [-1.9, 0.1], siku: [1.0, -0.9], paha: [-0.45, 0.02] }],
    ['Duduk', '🪑', { y: 0.105, badan: 0.05, lengan: [0.1, 0.3], siku: [0.35, 0], paha: [-1.5, 0.16], lutut: 0 }],
].map(([n, i, p]) => { const q = { y: 0.43, x: 0, z: 0, rx: 0, rz: 0, badan: 0, kepala: 0, lengan: [0, 0.17], siku: [0.08, 0], paha: [0, 0], lutut: 0, ...p }; return [n, i, { ...q, lengan2: q.lengan2 ?? q.lengan, siku2: q.siku2 ?? q.siku }]; });

const topi = (r) => {
    r.tambah(new THREE.SphereGeometry(0.166, 28, 12, 0, TAU, 0, Math.PI / 2), '#E5484D', 0, 0.025, -0.004, [-0.12, 0, 0]).c(0.164, 0.011, '#B5303A', 0, 0.027, -0.004, [Math.PI / 2 - 0.12, 0, 0]).b(0.02, '#FFD12E', 0, 0.19, -0.02);
    r.tambah(new THREE.CylinderGeometry(0.115, 0.115, 0.014, 28), '#B5303A', 0, 0.045, 0.125, [0.12, 0, 0], [1, 1, 0.95]);
    for (const x of [-0.058, 0.058]) r.b(0.043, '#22242E', x, -0.018, 0.135, [1, 1, 0.5]).b(0.036, '#8FE3FF', x, -0.018, 0.145, [1, 1, 0.45]).b(0.009, '#FFFFFF', x + 0.012, -0.004, 0.16);
};

export class Badan {
    constructor(pencari = false, geoPistol = null) {
        const C = cetak(), s = (induk) => { const g = new THREE.Group(); induk.add(g); return g; };
        this.canvas = document.createElement('canvas'); this.canvas.width = this.canvas.height = KULIT; this.ctx = this.canvas.getContext('2d', { willReadFrequently: true });
        this.ctx.fillStyle = pencari ? '#FF9D4D' : '#FFFFFF'; this.ctx.fillRect(0, 0, KULIT, KULIT);
        this.map = new THREE.CanvasTexture(this.canvas); this.map.colorSpace = THREE.SRGBColorSpace; this.map.anisotropy = 4;
        this.bahan = new THREE.MeshStandardMaterial({ map: this.map, roughness: 0.82, emissive: '#FFFFFF', emissiveIntensity: 0 });
        this.g = new THREE.Group(); this.pipih = s(this.g); this.akar = s(this.pipih); this.akar.rotation.order = 'ZXY';
        const t = TULANG.map(() => new THREE.Bone()); t.forEach((b, i) => { const k = [-1, 0, 1, 1, 3, 1, 5, 0, 7, 0, 9][i], a = TULANG[i], c = TULANG[Math.max(0, k)]; (k < 0 ? this.akar : t[k]).add(b); b.position.set(a[0] - c[0], a[1] - c[1], 0); });
        this.dada = t[1]; this.kpl = t[2]; this.lengan = [[t[3], t[4], -1], [t[5], t[6], 1]]; this.paha = [[t[7], t[8], -1], [t[9], t[10], 1]];
        const q = new THREE.SkinnedMesh(C.g, this.bahan); q.castShadow = q.receiveShadow = true; q.userData.badan = this; q.boundingSphere = new THREE.Sphere(new THREE.Vector3(0, 0.15, 0), 1.15); q.boundingBox = new THREE.Box3(new THREE.Vector3(-1.1, -1.1, -1.1), new THREE.Vector3(1.1, 1.1, 1.1));
        this.akar.add(q); this.tulang = new THREE.Skeleton(t, C.balik); q.bind(this.tulang, new THREE.Matrix4()); this.mesh = [q];
        if (pencari) {
            const r = new Rakit(); topi(r); const h = new THREE.Mesh(r.jadi(), new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 0.5 })); h.position.y = KEPALA[1] - TULANG[2][1]; h.castShadow = true; this.kpl.add(h);
            if (geoPistol) { const p = new THREE.Mesh(geoPistol, h.material); p.quaternion.setFromRotationMatrix(new THREE.Matrix4().makeBasis(new THREE.Vector3(0, -1, 0), new THREE.Vector3(0, 0, 1), new THREE.Vector3(-1, 0, 0))); p.position.set(0.2, 0, 0.135); p.scale.setScalar(0.7); p.castShadow = true; this.lengan[1][1].add(p); } // larasnya searah tangan
        }
        this.pencari = pencari; this.kini = structuredClone(POSE[0][2]); this.nempel = 0; this.jl = 0; this.w = Math.random() * 6; this.p = 0;
    }

    /** s pose, n nempel, g jalan (0–2), p: roll kalau nempel / arah pandang pencari */
    gerak(dt, t, { s = 0, n = 0, g = 0, p = 0, udara = 0 }) {
        const k = 1 - Math.exp(-dt * 11), T = POSE[s][2], q = this.kini, a = (x, y) => x + (y - x) * k; for (const j in T) q[j] = Array.isArray(T[j]) ? q[j].map((v, i) => a(v, T[j][i])) : a(q[j], T[j]);
        this.nempel = a(this.nempel, n); this.jl = a(this.jl, g ? 1 : 0); this.w += dt * (g === 2 ? 15 : 11); this.p = a(this.p, p);
        const w = this.w, jl = this.jl * (1 - this.nempel * 0.55), f = Math.sin(w), kecil = s === 0 ? 1 : 0.45, napas = Math.sin(t * 1.9) * 0.005 * (1 - this.jl);
        this.pipih.scale.z = 1 - this.nempel * 0.5; this.akar.position.set(q.x, q.y + Math.abs(f) * 0.03 * jl, q.z); this.akar.rotation.set(q.rx, 0, q.rz + f * 0.06 * jl);
        if (this.nempel > 0.01 && ! this.pencari) { this.pipih.position.y = 0.62 * (1 - Math.cos(this.p * this.nempel)); this.pipih.position.x = 0.62 * Math.sin(this.p * this.nempel); this.pipih.rotation.z = this.p * this.nempel; } else { this.pipih.position.set(0, 0, 0); this.pipih.rotation.z = 0; }
        this.dada.rotation.set(q.badan + jl * 0.1, f * 0.14 * jl, 0); this.dada.scale.setScalar(1 + napas); this.kpl.rotation.set(q.kepala - jl * 0.06 + (this.pencari ? -this.p * 0.8 : 0), 0, -f * 0.05 * jl);
        this.lengan.forEach(([A, B, m], i) => { const L = i ? q.lengan2 : q.lengan, S = i ? q.siku2 : q.siku, y = Math.sin(w + i * Math.PI) * 0.7 * jl * kecil; if (this.pencari && i) { A.rotation.set(-1.4 - this.p * 0.9, 0, 0.05 - Math.PI / 2); B.rotation.set(0, 0, 0); } else { A.rotation.set(L[0] + y - udara * 0.4, 0, m * (L[1] + udara * 1.1 - Math.PI / 2)); B.rotation.set(0, -m * (S[0] + 0.5 * jl * kecil), m * S[1]); } });
        this.paha.forEach(([A, B, m], i) => { const y = Math.sin(w + i * Math.PI + Math.PI) * 0.75 * jl * kecil; A.rotation.set(q.paha[0] + y - udara * 0.5, 0, m * q.paha[1]); B.rotation.x = q.lutut + Math.max(0, -Math.cos(w + i * Math.PI)) * 0.9 * jl * kecil + udara * 0.8; });
    }

    // ---------------------------------------------------------------- melukis
    /** Piksel canvas di titik yang kena sinar */
    piksel(h) { return jepit(Math.floor((1 - h.uv.y) * KULIT), 0, KULIT - 1) * KULIT + jepit(Math.floor(h.uv.x * KULIT), 0, KULIT - 1); }
    /** Sapuan bulat di titik kena `h`; hanya sisi yang menghadap ke arah yang sama, dan nggak nyasar ke kaki / tangan sebelahnya */
    kuas(h, jari, warna) {
        const { titik, hadap, milik, lingkup } = cetak(), pusat = new THREE.Vector3(), srgb = new THREE.Color(warna).getHex(THREE.SRGBColorSpace), cr = (srgb >> 16) & 255, cg = (srgb >> 8) & 255, cb = srgb & 255, o = this.piksel(h) * 3, X = titik[o], Y = titik[o + 1], Z = titik[o + 2], nx = hadap[o], ny = hadap[o + 1], nz = hadap[o + 2], M = milik[o / 3], lawan = M > 1 ? M ^ 1 : 99, lembut = 0.006, R2 = (jari + lembut) ** 2;
        pusat.set(X, Y, Z); for (const [c, [px, py, w, t]] of BAGIAN.entries()) {
            if (lingkup[c].s.distanceToPoint(pusat) > jari + lembut) continue;
            let x1 = w, y1 = t, x2 = -1, y2 = -1, D = null, gambar = null;
            for (let j = 0; j < t; j++) { if (j % 16 === 0 && lingkup[c].petak[j >> 4].distanceToPoint(pusat) > jari + lembut) { j += 15; continue; } for (let i = 0, k = ((py + j) * KULIT + px) * 3; i < w; i++, k += 3) {
                const dx = titik[k] - X, dy = titik[k + 1] - Y, dz = titik[k + 2] - Z, d2 = dx * dx + dy * dy + dz * dz; if (d2 > R2 || milik[k / 3] === lawan || hadap[k] * nx + hadap[k + 1] * ny + hadap[k + 2] * nz < -0.25) continue;
                if (! gambar) { gambar = this.ctx.getImageData(px, py, w, t); D = gambar.data; } const q = (j * w + i) * 4, al = Math.min(1, (jari + lembut - Math.sqrt(d2)) / (lembut * 2));
                D[q] += (cr - D[q]) * al; D[q + 1] += (cg - D[q + 1]) * al; D[q + 2] += (cb - D[q + 2]) * al; D[q + 3] = 255; if (i < x1) x1 = i; if (i > x2) x2 = i; if (j < y1) y1 = j; if (j > y2) y2 = j;
            } }
            if (gambar) { this.ctx.putImageData(gambar, px, py, x1, y1, x2 - x1 + 1, y2 - y1 + 1); this.map.needsUpdate = true; }
        }
    }
    /** Warnai satu bagian (yang kena `h`), atau seluruh badan */
    ember(h, warna) {
        if (h) { const { milik } = cetak(), M = milik[this.piksel(h)], c = new THREE.Color(warna).getHex(THREE.SRGBColorSpace), g = this.simpan(), D = g.data; for (let i = 0; i < milik.length; i++) if (milik[i] === M) { D[i * 4] = (c >> 16) & 255; D[i * 4 + 1] = (c >> 8) & 255; D[i * 4 + 2] = c & 255; } this.ctx.putImageData(g, 0, 0); }
        else { this.ctx.fillStyle = warna; this.ctx.fillRect(0, 0, KULIT, KULIT); } this.map.needsUpdate = true;
    }
    simpan() { return this.ctx.getImageData(0, 0, KULIT, KULIT); }
    pulihkan(d) { this.ctx.putImageData(d, 0, 0); this.bersih = false; this.map.needsUpdate = true; }
    tempel(img) { this.ctx.drawImage(img, 0, 0, KULIT, KULIT); this.bersih = false; this.map.needsUpdate = true; }
    /** Catnya luntur dari kepala ke kaki, meleleh nggak rata: q 0..1 */
    luntur(q) {
        if (this.bersih) return; if (q < this.lunturQ) this.lunturQ = -1; if (q >= 1) { this.ember(null, '#FFFFFF'); this.bersih = true; return; } if (q - (this.lunturQ ?? -1) < 0.05) return; this.lunturQ = q;
        const { titik } = cetak(), g = this.simpan(), D = g.data; for (let i = 0, k = 0; i < D.length; i += 4, k += 3) { const x = titik[k], z = titik[k + 2]; if (titik[k + 1] > 0.8 - q * 1.5 + Math.sin(x * 41 + z * 23) * 0.09 + Math.sin(x * 97 - z * 61) * 0.05) D[i] = D[i + 1] = D[i + 2] = 255; } this.ctx.putImageData(g, 0, 0); this.map.needsUpdate = true;
    }
    buang() { this.map.dispose(); this.bahan.dispose(); this.tulang.dispose(); }
}
