// Bola Gelinding: bentuk lintasan, rintangan, dan fisika bola. Tanpa three.js, jadi bisa diuji di node.
// Lintasan = pita yang disampel tiap ±0,4 m. Satu sampel: tengah (x,y,z), arah h, setengah lebar w, miring m, lengkung lk (perosotan), pagar pg, licin ic, jarak s.
// Rel = bagian 3D penuh (pipa kaca, jalan magnet, meriam): tiap sampel punya kerangka T (maju), B (samping), N (atas); bola menempel di sana, jadi bisa tegak lurus & terbalik.
export const R = 0.5, GRAV = 20, PECAH = 17, FINIS = 0.945, RP = 0.95;
const JARAK = 0.4, TAU = Math.PI * 2, jepit = (v, a, b) => Math.max(a, Math.min(b, v)), halus = (t) => t * t * (3 - 2 * t);

const JR = 0.3;
class Jalur {
    constructor(q, T, B, N, w, s, geser = 0) { this.q = q; this.T = T; this.B = B; this.N = N; this.w = w; this.s = s; this.geser = geser; this.P = []; this.catat(); }
    catat() { const { q, T, B, N } = this; this.P.push({ x: q[0], y: q[1], z: q[2], T: [...T], B: [...B], N: [...N], w: this.w, s: this.s }); }
    putar(a, u, v) { const c = Math.cos(a), s = Math.sin(a); for (let i = 0; i < 3; i++) { const p = u[i], q = v[i]; u[i] = p * c + q * s; v[i] = q * c - p * s; } }
    /** Maju len meter sambil mendongak (naik), belok (samping), dan berguling (guling), dalam derajat */
    maju(len, { naik = 0, samping = 0, guling = 0 } = {}) { const n = Math.max(1, Math.round(len / JR)), d = len / n, k = Math.PI / 180; for (let i = 1; i <= n; i++) { const g = halus(i / n) - halus((i - 1) / n); this.putar((naik * k) / n, this.T, this.N); this.putar((samping * k) / n, this.T, this.B); this.putar(guling * k * g, this.B, this.N); for (let j = 0; j < 3; j++) this.q[j] += this.T[j] * d + this.B[j] * this.geser * d; this.s += d; this.catat(); } return this; }
    /** Belok terhadap sumbu tegak dunia, kemiringan turunnya tetap */
    belokDatar(len, der) { const n = Math.max(1, Math.round(len / JR)), d = len / n, a = (der * Math.PI) / 180 / n, c = Math.cos(a), s = Math.sin(a); for (let i = 0; i < n; i++) { for (const v of [this.T, this.B, this.N]) { const x = v[0], z = v[2]; v[0] = x * c + z * s; v[2] = z * c - x * s; } for (let j = 0; j < 3; j++) this.q[j] += this.T[j] * d; this.s += d; this.catat(); } return this; }
}
class Rakit {
    constructor(w = 3) { this.p = { x: 0, y: 0, z: 0, h: 0 }; this.w = w; this.wm = w; this.m = 0; this.pg = false; this.ic = false; this.s = 0; this.utama = []; this.alat = []; this.cp = []; this.nama = {}; this.rel = []; this.corongan = []; this.lk = 0; this.lkm = 0; this.angkutan = []; this.goyangan = []; this.taruh(); }
    taruh(putus = false, gy = null, lereng = 0) { const { x, y, z, h } = this.p; this.utama.push({ x, y, z, h, w: this.w, m: this.m, lk: this.lk, pg: this.pg, ic: this.ic, s: this.s, putus, gy, k: lereng }); return this; }
    /** Maju sepanjang len (sambil belok sudut & naik dy), lebar & miring berubah halus */
    maju(len, dy, sudut, miring, gy = null, lontar = false) { const n = Math.max(2, Math.ceil(len / JARAK)), y0 = this.p.y, h0 = this.p.h, w0 = this.w, m0 = this.m, l0 = this.lk; for (let i = 1; i <= n; i++) { const t = i / n, hm = h0 + sudut * ((i - 0.5) / n); this.p.x += (Math.sin(hm) * len) / n; this.p.z += (Math.cos(hm) * len) / n; this.p.h = h0 + sudut * t; this.p.y = y0 + dy * (lontar ? t * t : halus(t)); this.w = w0 + (this.wm - w0) * halus(Math.min(1, t * 1.5)); this.lk = l0 + (this.lkm - l0) * halus(Math.min(1, t * 2)); this.m = m0 + (miring - m0) * halus(Math.min(1, t * 3)); this.s += len / n; this.taruh(false, gy, (dy * (lontar ? 2 * t : 6 * t * (1 - t))) / len); } return this; }
    lurus(len, dy = 0, miring = 0) { return this.maju(len, dy, 0, miring); }
    belok(der, rad, dy = 0, miring = 0) { const a = (der * Math.PI) / 180; return this.maju(Math.abs(a) * rad, dy, a, -Math.sign(a) * miring); }
    /** Tanjakan yang melontarkan bola di ujungnya */
    lontar(len, dy) { return this.maju(len, dy, 0, 0, null, true); }
    lebar(w) { this.wm = w; return this; }
    pagar(y = true) { this.pg = y; return this; }
    /** Perosotan: penampang jalan melengkung, bolanya bisa naik ke dinding di tikungan */
    perosot(y = true) { this.lkm = y ? 0.2 : 0; return this; }
    licin(y = true) { this.ic = y; return this; }
    /** Lubang: lintasan putus sejauh jarak, lanjut di ketinggian y+dy */
    lompat(jarak, dy = 0) { this.p.x += Math.sin(this.p.h) * jarak; this.p.z += Math.cos(this.p.h) * jarak; this.p.y += dy; this.s += jarak; this.w = this.wm; this.m = 0; return this.taruh(true); }
    /** Papan yang bergoyang kiri-kanan */
    goyang(len, amp = 0.3, per = 4) { const g = { amp, per, i: this.goyangan.length, x: 0, y: this.p.y, z: 0, h: this.p.h, len, w: this.wm }; this.w = this.wm; g.x = this.p.x + (Math.sin(this.p.h) * len) / 2; g.z = this.p.z + (Math.cos(this.p.h) * len) / 2; this.goyangan.push(g); this.taruh(true, g); this.maju(len, 0, 0, 0, g); return this.taruh(true); }
    titik() { this.cp.push(this.utama.length - 1); return this; }
    pasang(j, o = {}) { const { x, y, z, h } = this.p, d = o.d ?? 0, u = o.u ?? 0; this.alat.push({ j, ...o, h: h + (o.putar ?? 0), x: x + Math.sin(h) * d + Math.cos(h) * u, y: y + (o.y ?? 0), z: z + Math.cos(h) * d - Math.sin(h) * u, s: this.s + d }); return this; }
    /** Papan berjalan menyeberangi lubang sejauh jarak */
    angkut(jarak, { p = 2, per = 7, dy = 0 } = {}) { const { x, y, z, h } = this.p; this.angkutan.push({ x, y, z, h, w: this.wm, p, jarak, per, dy, s: this.s }); return this.lompat(jarak, dy); }
    kerangka() { const { x, y, z, h } = this.p; return [[x, y, z], [Math.sin(h), 0, Math.cos(h)], [Math.cos(h), 0, -Math.sin(h)], [0, 1, 0]]; }
    /** Tutup sebuah rel: catat sampelnya di lintasan utama, lalu lanjut dari ujungnya */
    rel_(j, J, o, tinggi, belok = 0, s0 = J.P[0].s, h0 = this.p.h) { const P = J.P, n = P.length - 1; P.forEach((q, i) => { q.h = h0 + belok * halus(i / n); this.utama.push({ x: q.x, y: q.y - tinggi, z: q.z, h: q.h, w: q.w, m: 0, pg: false, ic: false, s: q.s, putus: true, k: 0, lk: 0, rel: true }); }); const e = P[n]; this.rel.push({ j, P, s0, s1: e.s, ...o }); this.s = e.s; this.p = { x: e.x, y: e.y - tinggi, z: e.z, h: h0 + belok }; this.w = this.wm; this.m = 0; this.lk = this.lkm = 0; return this.taruh(true); }
    magnet(f, o = {}, geser = 0, belok = 0) { const J = new Jalur(...this.kerangka(), this.w, this.s, geser); f(J); return this.rel_('magnet', J, { g: 0.5, ...o }, 0, (belok * Math.PI) / 180); }
    pipa(f, o = {}, belok = 0) { const k = this.kerangka(); k[0][1] += RP; const J = new Jalur(...k, RP, this.s); f(J); return this.rel_('pipa', J, { g: 1, ...o }, RP, (belok * Math.PI) / 180); }
    /** Jalan magnet: lingkaran penuh / memanjat dinding / jalan miring tegak / ulir */
    lup(r = 3.2) { const n = TAU * r; return this.magnet((J) => J.maju(n, { naik: 360 }), {}, (this.w * 2 + 2) / n); }
    panjat(dy, r = 2) { return this.magnet((J) => J.maju((r * Math.PI) / 2, { naik: 90 }).maju(dy - 2 * r).maju((r * Math.PI) / 2, { naik: -90 }), { g: 0.4 }); }
    dinding(len, sisi = 1) { return this.magnet((J) => J.maju(6, { guling: 95 * sisi }).maju(len).maju(6, { guling: -95 * sisi }), { g: 0.35 }); }
    ulir(len = 16, putar = 1) { return this.magnet((J) => J.maju(len, { guling: 360 * putar }), { g: 0.3 }); }
    langit_(len = 12) { return this.magnet((J) => J.maju(6, { guling: 180 }).maju(len).maju(6, { guling: 180 }), { g: 0.3 }); }
    /** Pipa penyedot: masuk mendatar, tersedot tegak ke atas, keluar mendatar */
    sedot(dy, r = 2.2) { return this.pipa((J) => J.maju(1.5).maju((r * Math.PI) / 2, { naik: 90 }).maju(dy - 2 * r).maju((r * Math.PI) / 2, { naik: -90 }).maju(1.5), { g: 0.25, sedot: 13 }); }
    /** Pipa luncur berkelok: daftar belokan (derajat) sambil menurun */
    luncur(belokan, turun = 25, r = 4.5) { const tot = belokan.reduce((a, b) => a + b, 0); return this.pipa((J) => { J.maju(1.2).maju(2, { naik: -turun }); for (const b of belokan) J.belokDatar((Math.abs(b) * Math.PI * r) / 180 || 4, b); J.maju(2, { naik: turun }).maju(1.2); }, { g: 0.8 }, tot); }
    /** Corong: mangkuk berputar dengan lubang di tengah; jatuh ke pipa di bawahnya, keluar ke arah belok */
    corong(belok = 0, turun = 6, r = 4.2, d = 1.7) { const { x, y, z, h } = this.p, sx = Math.sin(h), sz = Math.cos(h), c = { x: x + sx * r * 0.97, y, z: z + sz * r * 0.97, r, d, h, bukaan: this.w, s0: this.s, s1: this.s + r }; for (let i = 1; i <= 8; i++) { const f = i / 8; this.utama.push({ x: x + (c.x - x) * f, y: y - d * (1 - (1 - f) ** 2), z: z + (c.z - z) * f, h, w: r, m: 0, lk: 0, pg: false, ic: false, s: this.s + r * f, putus: true, k: 0, rel: true }); } this.corongan.push(c); this.s += r; const b = (belok * Math.PI) / 180, e = [Math.sin(h + b), 0, Math.cos(h + b)], J = new Jalur([c.x, y - d, c.z], [0, -1, 0], [e[2], 0, -e[0]], [...e], RP, this.s); J.maju(turun - 1.8).maju(1.8 * 1.571, { naik: 90 }).maju(1.6); return this.rel_('pipa', J, { g: 0.7, tegak: true }, RP, b); }
    /** Meriam: masuk laras, ditahan sebentar, ditembakkan ke seberang sejauh jarak */
    meriam(jarak, dy = 0) { const k = this.kerangka(), a = 0.75; k[0][1] += RP; const J = new Jalur(...k, RP, this.s), y0 = this.p.y; J.maju(0.9).maju(0.9, { naik: 43 }).maju(1.6); const e = J.q, d = jarak + 4.5, turun = e[1] - (y0 + dy + R), v = Math.sqrt((GRAV * d * d) / (2 * Math.cos(a) ** 2 * (d * Math.tan(a) + turun))) * 1.02; this.rel_('meriam', J, { g: 0, tembak: v }, RP); this.utama.pop(); this.p.y = y0; return this.lompat(jarak, dy); }
    jadi() {
        const U = this.utama, tot = this.s, pita = [U]; for (const q of U) q.l = q.s / tot;
        const petak = new Map(), seg = []; for (const P of pita) for (let i = 1; i < P.length; i++) { const a = P[i - 1], b = P[i]; if (b.putus) continue; const n = seg.push([a, b, P]) - 1, w = Math.max(a.w, b.w) + 0.6; for (let gx = Math.floor((Math.min(a.x, b.x) - w) / 4); gx <= Math.floor((Math.max(a.x, b.x) + w) / 4); gx++) for (let gz = Math.floor((Math.min(a.z, b.z) - w) / 4); gz <= Math.floor((Math.max(a.z, b.z) + w) / 4); gz++) { const k = gx * 4096 + gz; petak.has(k) ? petak.get(k).push(n) : petak.set(k, [n]); } }
        return { utama: U, pita, seg, petak, alat: this.alat, angkutan: this.angkutan, goyangan: this.goyangan, rel: this.rel, corongan: this.corongan, cp: this.cp.map((i) => U[i]), panjang: tot, akhir: U[U.length - 1] };
    }
}
/** Posisi papan berjalan 0..1 (berhenti sebentar di tiap ujung) & kecepatannya */
export const angkutDi = (a, t) => { const f = (((t / a.per) % 1) + 1) % 1, x = f < 0.5 ? jepit((f - 0.1) / 0.3, 0, 1) : 1 - jepit((f - 0.6) / 0.3, 0, 1), g = halus(x), u = -0.2 + (a.jarak - 2 * a.p + 0.4) * g + a.p; return { x: a.x + Math.sin(a.h) * u, y: a.y + a.dy * g, z: a.z + Math.cos(a.h) * u }; };
export const goyangDi = (g, t) => g.amp * Math.sin((t / g.per) * TAU);
export const paluDi = (o, t) => { const a = (o.amp ?? 1) * Math.sin((t / o.per) * TAU + (o.f ?? 0)), L = o.L ?? 4.5; return { a, L, x: o.x + Math.cos(o.h) * Math.sin(a) * L, y: o.y + 0.95 + L - Math.cos(a) * L, z: o.z - Math.sin(o.h) * Math.sin(a) * L }; };
export const pistonDi = (o, t) => { const f = (((t / o.per + (o.f ?? 0)) % 1) + 1) % 1, g = f < 0.18 ? halus(f / 0.18) : f < 0.45 ? 1 : f < 0.75 ? 1 - halus((f - 0.45) / 0.3) : 0, u = (o.dorong ?? 3) * g; return { u, x: o.x + Math.cos(o.h) * u, z: o.z - Math.sin(o.h) * u }; };
export const kipasDi = (o, t) => (o.per ? (((t / o.per + (o.f ?? 0)) % 1) + 1) % 1 < 0.6 : true);
export const cakramDi = (c, t) => ({ mx: c.goyang * Math.sin(t * 0.55), mz: c.goyang * Math.cos(t * 0.43) });

/** Titik & kerangka rel di jarak s */
export function relDi(r, s) { const P = r.P, f = jepit((s - r.s0) / (r.s1 - r.s0), 0, 1) * (P.length - 1), i = Math.min(P.length - 2, Math.floor(f)), k = f - i, a = P[i], b = P[i + 1], e = (p, q) => p + (q - p) * k, v = (p, q) => { const x = e(p[0], q[0]), y = e(p[1], q[1]), z = e(p[2], q[2]), d = Math.hypot(x, y, z) || 1; return [x / d, y / d, z / d]; }; return { x: e(a.x, b.x), y: e(a.y, b.y), z: e(a.z, b.z), T: v(a.T, b.T), B: v(a.B, b.B), N: v(a.N, b.N), w: e(a.w, b.w), h: e(a.h, b.h) }; }
export const relNo = (M, l) => (M.rel ?? []).find((r) => l * M.panjang >= r.s0 - 0.6 && l * M.panjang <= r.s1 + 0.6);
const kali = (a, b) => a[0] * b[0] + a[1] * b[1] + a[2] * b[2];

/** Permukaan tertinggi yang masih di bawah bola: { h, nx, ny, nz, vx, vy, vz, u, w, pg, ic, l, utama, a } */
export function alas(M, x, y, z, t) {
    let b = null; const calon = (h, o) => { if (h <= y + 0.35 && (! b || h > b.h)) { o.h = h; b = o; } };
    if (M.cakram) { const c = M.cakram, d = Math.hypot(x, z); if (d < c.r && d > (c.lubang ?? 0)) { const { mx, mz } = cakramDi(c, t), k = 1 / Math.hypot(1, mx, mz); calon(x * mx + z * mz, { nx: -mx * k, ny: k, nz: -mz * k, vx: 0, vy: 0, vz: 0, u: 0, w: 99, pg: false, ic: !! c.licin, l: 0 }); } return b; }
    for (const c of M.corongan) { const dx = x - c.x, dz = z - c.z, d = Math.hypot(dx, dz); if (d > c.r || d < RP) continue; const f = 1 - d / c.r, k = (2 * c.d * f) / c.r, g = 1 / Math.hypot(1, k); calon(c.y - c.d * f * f, { nx: (-dx / d) * k * g, ny: g, nz: (-dz / d) * k * g, vx: 0, vy: 0, vz: 0, u: 0, w: 99, pg: false, ic: true, l: (c.s0 + (c.s1 - c.s0) * f) / M.panjang, corong: c, d }); }
    for (const n of M.petak.get(Math.floor(x / 4) * 4096 + Math.floor(z / 4)) ?? []) {
        const [p, q] = M.seg[n], sa = (x - p.x) * Math.sin(p.h) + (z - p.z) * Math.cos(p.h); if (sa < 0) continue; const sb = (x - q.x) * Math.sin(q.h) + (z - q.z) * Math.cos(q.h); if (sb >= 0) continue; const f = sa / (sa - sb), cx = p.x + (q.x - p.x) * f, cz = p.z + (q.z - p.z) * f, h = p.h + Math.atan2(Math.sin(q.h - p.h), Math.cos(q.h - p.h)) * f, u = (x - cx) * Math.cos(h) - (z - cz) * Math.sin(h), w = p.w + (q.w - p.w) * f; if (Math.abs(u) > w) continue;
        const lk = p.lk + (q.lk - p.lk) * f, mu = q.gy ? goyangDi(q.gy, t) : p.m + (q.m - p.m) * f, m = mu + 2 * lk * u, k = p.k + (q.k - p.k) * f, nx = -k * Math.sin(h) - m * Math.cos(h), nz = -k * Math.cos(h) + m * Math.sin(h), g = 1 / Math.hypot(1, nx, nz); calon(p.y + (q.y - p.y) * f + u * mu + u * u * lk, { nx: nx * g, ny: g, nz: nz * g, vx: 0, vy: 0, vz: 0, u, w, pg: q.pg, ic: q.ic, l: p.l + (q.l - p.l) * f, a: p, h0: h });
    }
    for (const a of M.angkutan) { const o = angkutDi(a, t), dx = x - o.x, dz = z - o.z, s = dx * Math.sin(a.h) + dz * Math.cos(a.h), u = dx * Math.cos(a.h) - dz * Math.sin(a.h); if (Math.abs(s) < a.p && Math.abs(u) < a.w) { const o2 = angkutDi(a, t - 0.01); calon(o.y, { nx: 0, ny: 1, nz: 0, vx: (o.x - o2.x) * 100, vy: (o.y - o2.y) * 100, vz: (o.z - o2.z) * 100, u, w: a.w, pg: false, ic: false, l: a.s / M.panjang, angkut: true }); } }
    return b;
}

const pantul = (b, nx, ny, nz, dalam, vx, vy, vz, e, min = 0) => { b.x += nx * dalam; b.y += ny * dalam; b.z += nz * dalam; const v = (b.vx - vx) * nx + (b.vy - vy) * ny + (b.vz - vz) * nz; if (v < 0 || min) { const j = Math.max(-v * (1 + e), min - v); if (j > 0) { b.vx += nx * j; b.vy += ny * j; b.vz += nz * j; } } return -v; };
const lawanKapsul = (b, px, py, pz, r) => { const dx = b.x - px, dy = b.y - py, dz = b.z - pz, d = Math.hypot(dx, dy, dz); return d < r + R && d > 1e-4 ? [dx / d, dy / d, dz / d, r + R - d] : null; };
const lawanKotak = (b, o, x, y, z, a, tg, p) => { const s = Math.sin(o.h), c = Math.cos(o.h), dx = b.x - x, dz = b.z - z, lu = dx * c - dz * s, lp = dx * s + dz * c, ly = b.y - y, qu = jepit(lu, -a, a), qp = jepit(lp, -p, p), qy = jepit(ly, 0, tg); let eu = lu - qu, ep = lp - qp, ey = ly - qy, d = Math.hypot(eu, ep, ey); if (d >= R) return null; let dl = R - d; if (d < 1e-4) { eu = lu > 0 ? 1 : -1; ep = ey = 0; d = 1; dl = a - Math.abs(lu) + R; } eu /= d; ep /= d; ey /= d; return [eu * c + ep * s, ey, -eu * s + ep * c, dl]; };

/** Bola menyentuh mulut rel? (ujung akhir juga bisa, kalau bolanya mundur) */
function masukRel(M, b, kabar) {
    for (const r of M.rel) for (const q of r.j === 'meriam' || r.tegak ? [r.P[0]] : [r.P[0], r.P[r.P.length - 1]]) {
        const d = [b.x - q.x, b.y - q.y, b.z - q.z]; if (Math.abs(d[0]) + Math.abs(d[1]) + Math.abs(d[2]) > 5) continue; const awal = q === r.P[0], a = awal ? 1 : -1, maju = kali(d, q.T) * a, v = [b.vx, b.vy, b.vz]; if (maju < 0 || maju > 1.1 || kali(v, q.T) * a < 0) continue;
        const u = kali(d, q.B), n = kali(d, q.N); if (r.j === 'magnet' ? Math.abs(u) > q.w || n < 0 || n > 1.4 : Math.hypot(u, n) > RP) continue;
        b.rel = r; b.rs = (awal ? r.s0 : r.s1) + a * maju; b.ru = r.j === 'magnet' ? u : Math.atan2(u, -n); b.rp = null; b.tahan = 0; b.l = b.rs / M.panjang; kabar?.('masuk', r.j); return;
    }
}
/** Satu langkah di rel: laju dipecah jadi maju (T) & samping, gaya beratnya dilemahkan sebesar g */
function langkahRel(M, b, ax, az, dt, t, kabar) {
    const r = b.rel, mag = r.j === 'magnet', q = relDi(r, b.rs), c = Math.cos(b.ru), n = Math.sin(b.ru), L = mag ? q.B : q.B.map((v, i) => v * c + q.N[i] * n), v = [b.vx, b.vy, b.vz];
    let vs = kali(v, q.T), vu = kali(v, L); if (b.rp) { const d = [b.x - b.rp[0], b.y - b.rp[1], b.z - b.rp[2]]; b.rs += kali(d, q.T); b.ru += kali(d, L) / (mag ? 1 : RP - R); }
    const f = ax * Math.sin(q.h) + az * Math.cos(q.h), lat = ax * Math.cos(q.h) - az * Math.sin(q.h); b.napak = 0.09; b.ic = false; b.tembak = false;
    if (r.tembak) { b.ru *= 1 - Math.min(1, 6 * dt); if (b.rs < r.s0 + 1.5) vs = 5; else { b.tahan += dt; vs = b.tahan < 0.8 ? 0 : r.tembak; } vu = 0; }
    else { vs += (f * 11 - vs * (mag ? 0.8 : 0.3) - GRAV * r.g * q.T[1] + (r.sedot ? (r.sedot - vs) * 2.4 : 0)) * dt; vu += (lat * 9 - vu * 1.1 - GRAV * r.g * L[1]) * dt; vs = jepit(vs, -20, 24); }
    b.rs += vs * dt; b.ru += (vu * dt) / (mag ? 1 : RP - R); if (mag && Math.abs(b.ru) > q.w - R) { b.ru = Math.sign(b.ru) * (q.w - R); vu *= -0.4; }
    const e = relDi(r, b.rs), c2 = Math.cos(b.ru), n2 = Math.sin(b.ru), o = mag ? [b.ru, R] : [(RP - R) * n2, -(RP - R) * c2], K = (i) => e.B[i] * o[0] + e.N[i] * o[1], L2 = mag ? e.B : e.B.map((k, i) => k * c2 + e.N[i] * n2);
    b.x = e.x + K(0); b.y = e.y + K(1); b.z = e.z + K(2); [b.vx, b.vy, b.vz] = [0, 1, 2].map((i) => e.T[i] * vs + L2[i] * vu); b.rp = [b.x, b.y, b.z]; b.l = b.rs / M.panjang; b.rn = mag ? e.N : e.N.map((k, i) => k * c2 - e.B[i] * n2); b.u = b.ru;
    if (b.rs >= r.s1 || b.rs <= r.s0) { const keluar = b.rs >= r.s1; b.rel = null; b.alas = null; b.jedaRel = t + 0.35; if (r.tembak) { b.tembak = true; b.napak = 0; kabar?.('tembak'); } else if (keluar) kabar?.('keluar', r.j); }
}

/** Satu langkah bola. b: {x,y,z,vx,vy,vz}, (ax,az) arah tombol maks 1. Kejadian dilaporkan lewat kabar(jenis, data). */
export function langkahBola(M, b, ax, az, dt, t, kabar) {
    if (b.rel) return langkahRel(M, b, ax, az, dt, t, kabar);
    const napak = b.napak > 0, ic = b.ic; b.napak = Math.max(0, (b.napak ?? 0) - dt); const A = napak ? (ic ? 5.5 : 11) : b.tembak ? 1 : 3.5, D = napak ? (ic ? 0.42 : 0.95) : 0.08;
    b.vx += (ax * A - b.vx * D) * dt; b.vz += (az * A - b.vz * D) * dt; b.vy -= GRAV * dt;
    for (const o of M.alat) if (o.j === 'kipas' && kipasDi(o, t)) { const dx = b.x - o.x, dz = b.z - o.z, u = dx * Math.cos(o.h) - dz * Math.sin(o.h), s = dx * Math.sin(o.h) + dz * Math.cos(o.h), jr = o.jauh ?? 7; if (u > 0 && u < jr && Math.abs(s) < (o.p ?? 1.5) && Math.abs(b.y - o.y - 0.8) < 2) { const f = (o.kuat ?? 13) * (1 - (u / jr) * 0.5) * dt; b.vx += Math.cos(o.h) * f; b.vz -= Math.sin(o.h) * f; } }
    const v = Math.hypot(b.vx, b.vy, b.vz); if (v > 32) { const k = 32 / v; b.vx *= k; b.vy *= k; b.vz *= k; }
    b.x += b.vx * dt; b.y += b.vy * dt; b.z += b.vz * dt;
    const s = alas(M, b.x, b.y, b.z, t);
    if (s) {
        const dalam = R - (b.y - s.h) * s.ny; if (dalam > 0) { const vn = pantul(b, s.nx, s.ny, s.nz, dalam, s.vx, s.vy, s.vz, 0); if (vn > 5) { const e = vn * 0.28; b.vx += s.nx * e; b.vy += s.ny * e; b.vz += s.nz * e; } if (vn > 3) kabar?.('jatuh', vn); if (vn > PECAH && ! b.tembak) kabar?.('pecah'); b.napak = 0.09; b.tembak = false; b.ic = s.ic; b.u = s.u; b.alas = s; if (s.angkut) { const k = 1 - Math.exp(-6 * dt); b.vx += (s.vx - b.vx) * k * 0.6; b.vz += (s.vz - b.vz) * k * 0.6; } }
        if (s.pg && b.y - s.h < 1.1 && Math.abs(s.u) > s.w - R) { const k = -Math.sign(s.u); pantul(b, Math.cos(s.h0) * k, 0, -Math.sin(s.h0) * k, Math.abs(s.u) - s.w + R, 0, 0, 0, 0.45); }
    }
    if (s?.corong && b.napak > 0 && s.d > s.corong.r - R) { const c = s.corong, dx = (b.x - c.x) / s.d, dz = (b.z - c.z) / s.d, lat = (dx * Math.cos(c.h) - dz * Math.sin(c.h)) * c.r, blk = dx * Math.sin(c.h) + dz * Math.cos(c.h) < 0; if (! blk || Math.abs(lat) > c.bukaan - 0.2) pantul(b, -dx, 0, -dz, s.d - c.r + R, 0, 0, 0, 0.3); }
    if (M.rel && t > (b.jedaRel ?? 0)) masukRel(M, b, kabar);
    if (b.rel) return;
    for (const o of M.alat) {
        const dx = b.x - o.x, dz = b.z - o.z; if (dx * dx + dz * dz > 80) continue; let k = null, kv = [0, 0, 0], e = 0.4, min = 0;
        if (o.j === 'palu') { const q = paluDi(o, t), l = paluDi(o, t - 0.01); k = lawanKapsul(b, q.x, q.y, q.z, 0.85); kv = [(q.x - l.x) * 100, (q.y - l.y) * 100, (q.z - l.z) * 100]; e = 0.5; }
        else if (o.j === 'putar') { const n = o.n ?? 2, P = o.len ?? 2.4, a = o.h + t * (o.laju ?? 1.6); for (let i = 0; i < n && ! k; i++) { const g = a + (i * TAU) / n, sx = Math.sin(g), sz = Math.cos(g), q = jepit(dx * sx + dz * sz, 0, P); k = lawanKapsul(b, o.x + sx * q, o.y + 0.5, o.z + sz * q, 0.24); const w = (o.laju ?? 1.6) * q; kv = [sz * w, 0, -sx * w]; } k ??= lawanKapsul(b, o.x, jepit(b.y, o.y, o.y + 1.2), o.z, 0.45); }
        else if (o.j === 'piston') { const q = pistonDi(o, t), l = pistonDi(o, t - 0.01); k = lawanKotak(b, o, q.x, o.y, q.z, 0.9, 1.4, o.p ?? 1); kv = [(q.x - l.x) * 100, 0, (q.z - l.z) * 100]; }
        else if (o.j === 'kotak') k = lawanKotak(b, o, o.x, o.y, o.z, o.a ?? 0.7, o.t ?? 1.1, o.p ?? 0.7);
        else if (o.j === 'tiang') { k = lawanKapsul(b, o.x, jepit(b.y, o.y, o.y + 1.1), o.z, o.r ?? 0.55); min = 7.5; }
        else if ((o.j === 'loncat' || o.j === 'turbo') && b.napak > 0 && Math.abs(b.y - o.y - R) < 0.8 && Math.hypot(dx, dz) < 1.25 && t > (b.jeda ?? 0)) { b.jeda = t + 0.5; const sx = Math.sin(o.h), sz = Math.cos(o.h), f = b.vx * sx + b.vz * sz, d = Math.max(f, o.maju ?? (o.j === 'turbo' ? 17 : 9)) - f; b.vx += sx * d; b.vz += sz * d; if (o.j === 'loncat') { const u = -dx * Math.cos(o.h) + dz * Math.sin(o.h); b.vx = sx * (o.maju ?? 9) + Math.cos(o.h) * u * 0.4; b.vz = sz * (o.maju ?? 9) - Math.sin(o.h) * u * 0.4; b.vy = o.naik ?? 9; b.napak = 0; } kabar?.(o.j); }
        if (k) { const f = pantul(b, ...k, ...kv, e, min); if (f > 2.5 || min) kabar?.(o.j, f); }
    }
}

// ------------------------------------------------------------------ lintasan
const mulai = (w = 3.2) => new Rakit(w).pagar().lurus(11), akhir = (R) => R.pagar().lebar(3.6).lurus(18);
export const LINTASAN = {
    // 1. Kenalan: perosotan, corong, satu lingkaran magnet, pipa penyedot
    kamar: () => akhir(mulai().perosot().lurus(14, -4).belok(90, 9, -2).perosot(false).lebar(2.6).lurus(9).titik().lurus(3).corong(90, 6).lebar(2.8).lurus(9).pasang('kotak', { d: 3, u: -1.3 }).pasang('kotak', { d: 8, u: 1.3 }).lurus(12).titik().lebar(1.6).pasang('turbo', { d: 2 }).lurus(7).lup().lebar(2.8).lurus(8).belok(90, 7).titik().lebar(1.4).lurus(5).sedot(7).lebar(3).lurus(7).titik().pagar(false).pasang('putar', { d: 5, len: 1.6, laju: 1.3 }).lurus(10).pagar().belok(-90, 7, -1)),
    // 2. Dapur: jalan nempel di dinding, piston, meriam
    dapur: () => akhir(mulai().lurus(10, -2.5).pagar(false).lebar(2.6).lurus(6).pasang('piston', { d: 3, u: -4.2, dorong: 2.6, per: 3.6 }).pasang('piston', { d: 9, u: 4.2, dorong: -2.6, per: 3.6, f: 0.5 }).lurus(13).titik().pagar().lebar(1.7).lurus(6).dinding(12, 1).lebar(2.6).lurus(7).titik().lebar(1.3).lurus(6).meriam(20, 2).lebar(3.6).lurus(14).belok(-120, 7, -2, 0.2).titik().lebar(2.6).lurus(4).goyang(8, 0.28, 4).pagar().lurus(6).perosot().belok(-90, 8, -3).lurus(8, -2).perosot(false).titik().lurus(4).pasang('tiang', { d: 2, u: -1.2 }).pasang('tiang', { d: 6, u: 1.1 }).lurus(10)),
    // 3. Taman air: seluncuran panjang, pipa berkelok, dua corong
    air: () => akhir(mulai().licin().perosot().lurus(16, -5).belok(100, 9, -3).belok(-140, 9, -4).perosot(false).licin(false).lebar(2.6).lurus(8).titik().lebar(1.3).lurus(5).luncur([90, -120, 60], 16).lebar(2.8).lurus(9).titik().corong(-90, 6).lebar(2.6).lurus(7).pagar(false).pasang('kipas', { d: 3, u: -4.4, per: 4.2 }).lurus(9).titik().pagar().corong(-60, 7).lebar(1.4).lurus(8).sedot(9).lebar(2.8).lurus(8).titik().licin().perosot().belok(-120, 9, -4).lurus(10, -3).perosot(false).licin(false)),
    // 4. Pabrik: palu, panjat dinding magnet, papan jalan, corong
    pabrik: () => akhir(mulai(3).lurus(8, -1.5).pagar(false).lebar(2.6).lurus(4).pasang('palu', { d: 4, per: 3 }).pasang('palu', { d: 10, per: 3, f: 1.5 }).lurus(15).titik().pagar().lebar(1.7).lurus(5).panjat(8).lebar(2.6).lurus(7).belok(90, 6).titik().pagar(false).lebar(2.1).angkut(12, { p: 2.1, per: 7 }).pagar().lurus(7).titik().corong(90, 8).lebar(2.6).lurus(6).pagar(false).pasang('piston', { d: 3, u: -4, dorong: 2.4, per: 3 }).pasang('piston', { d: 8, u: 4, dorong: -2.4, per: 3, f: 0.4 }).lurus(13).titik().pagar().lebar(1.6).pasang('turbo', { d: 2 }).lurus(6).lup(3.4).lebar(2.6).lurus(8).belok(90, 7, -1.5).pasang('palu', { d: 5, per: 2.8 }).lurus(9)),
    // 5. Es: perosotan es, ulir, lompat, kipas
    salju: () => akhir(mulai(3.4).licin().perosot().lurus(18, -6).belok(90, 10, -3).belok(-150, 10, -5).perosot(false).licin(false).lebar(2.8).lurus(9).titik().lebar(1.7).lurus(5).ulir(17).lebar(2.6).lurus(8).titik().pagar(false).pasang('loncat', { d: 5, naik: 10, maju: 12 }).lurus(7).lompat(8, -1).lebar(3.4).pagar().licin().lurus(13).titik().belok(-100, 9, -2, 0.3).licin(false).lebar(1.4).lurus(6).luncur([-70, 90], 20).lebar(2.4).lurus(6).titik().pagar(false).pasang('kipas', { d: 3, u: 4.4, putar: Math.PI, per: 4.4 }).pasang('kipas', { d: 10, u: -4.4, per: 4.4, f: 0.5 }).lurus(13).licin().pagar().lebar(3).perosot().belok(120, 9, -4).perosot(false).licin(false)),
    // 6. Neon: jalan di langit-langit, dua lingkaran beruntun, meriam
    neon: () => akhir(mulai(3).pasang('turbo', { d: 1 }).lebar(1.6).lurus(8).lup(3).lebar(1.6).lurus(4).pasang('turbo', { d: 1 }).lurus(4).lup(3.6).lebar(2.6).lurus(8).titik().belok(-90, 7).lebar(1.3).lurus(5).meriam(22, 0).lebar(3.6).lurus(14).titik().belok(-90, 7, -1.5).lebar(1.7).lurus(5).langit_(12).lebar(2.4).lurus(7).titik().pagar(false).goyang(8, 0.32, 3.6).lebar(2.8).lurus(4).pasang('putar', { d: 5, len: 1.4, laju: 1.6 }).lurus(10).titik().pagar().lebar(2.6).lurus(3).corong(-90, 7).lebar(1.4).lurus(7).sedot(8).lebar(2.4).lurus(7).titik().pagar(false).pasang('piston', { d: 4, u: -4, dorong: 2.4, per: 2.8 }).lurus(9)),
    // 7. Langit: pipa penyedot tinggi, jalan sempit, dua dinding
    langit: () => akhir(mulai(2.8).lebar(1.4).lurus(4).sedot(12).lebar(2.4).lurus(8).titik().pagar(false).lebar(1.8).belok(70, 7).belok(-70, 7).titik().pagar().lebar(1.7).lurus(4).dinding(10, -1).lebar(1.7).lurus(5).dinding(10, 1).lebar(2.4).lurus(7).titik().pagar(false).lebar(2).angkut(11, { p: 2, per: 7.2 }).pagar().lurus(6).lebar(1.3).lurus(4).meriam(22, -2).lebar(3.6).lurus(14).titik().corong(100, 8).lebar(2.6).lurus(8).pagar(false).pasang('palu', { d: 5, per: 2.8 }).lurus(10).titik().pagar().perosot().belok(150, 9, -6).perosot(false).lurus(6)),
    // 8. Antariksa: semuanya
    luar: () => akhir(mulai(3).lebar(1.7).pasang('turbo', { d: 1 }).lurus(6).ulir(18, -1).lebar(1.7).lurus(6).panjat(9).lebar(2.6).lurus(8).titik().corong(-90, 6).lebar(1.6).lurus(5).pasang('turbo', { d: 1 }).lurus(5).lup(4).lebar(2.4).lurus(8).titik().pagar(false).goyang(8, 0.34, 3.4).lurus(5).pagar().lebar(1.3).lurus(4).meriam(24, 1).lebar(3.6).lurus(14).titik().belok(-90, 7, -1.5).lebar(1.4).lurus(5).luncur([80, -160, 80], 18).lebar(2.8).lurus(7).titik().pagar(false).lurus(3).pasang('palu', { d: 4, per: 3 }).pasang('putar', { d: 11, len: 1.4, laju: 1.6 }).lurus(15).titik().pagar().lebar(1.4).lurus(5).sedot(11).lebar(1.7).lurus(5).langit_(10).lebar(2.6).lurus(7).titik().licin().perosot().belok(-150, 10, -6).perosot(false).licin(false)),
};
const lingkar = (n, r, f) => Array.from({ length: n }, (_, i) => { const a = (i / n) * TAU; return { x: Math.sin(a) * r, z: Math.cos(a) * r, y: 0, h: a, ...f(i) }; });
export const ARENA = {
    piring: () => ({ cakram: { r: 10, goyang: 0.13 }, alat: lingkar(4, 5.2, () => ({ j: 'tiang', r: 0.6 })), angkutan: [], goyangan: [], cp: [] }),
    donat: () => ({ cakram: { r: 11, lubang: 3.4, goyang: 0.05, licin: true }, alat: [...lingkar(3, 7.2, (i) => ({ j: 'putar', len: 2.2, laju: i % 2 ? 1.3 : -1.3 })), ...lingkar(3, 9.2, () => ({ j: 'tiang', r: 0.5 })).map((o) => ({ ...o, x: o.x * 0.5 + o.z * 0.866, z: o.z * 0.5 - o.x * 0.866 }))], angkutan: [], goyangan: [], cp: [] }),
};
export const buatPeta = (k) => (LINTASAN[k] ? LINTASAN[k]().jadi() : ARENA[k]());
/** Tempat muncul: titik simpan ke-c (0 = start), pemain ke-n, atau pinggir arena */
export function muncul(M, c, n) {
    if (M.cakram) { const a = (n / 8) * TAU + 0.39, r = M.cakram.lubang ? 8.2 : 7.4; return { x: Math.sin(a) * r, y: 2, z: Math.cos(a) * r, h: a + Math.PI }; }
    const q = c ? M.cp[c - 1] : M.utama[Math.max(4, 19 - Math.floor(n / 4) * 5)], u = c ? ((n % 3) - 1) * 0.9 : ((n % 4) - 1.5) * 1.45; return { x: q.x + Math.cos(q.h) * u, y: q.y + (c ? 1.6 : R + 0.02), z: q.z - Math.sin(q.h) * u, h: q.h };
}
