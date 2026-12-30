// Bola Gelinding: bentuk lintasan, rintangan, dan fisika bola. Tanpa three.js, jadi bisa diuji di node.
// Lintasan = pita yang disampel tiap ±0,4 m. Satu sampel: tengah (x,y,z), arah h, setengah lebar w, miring m, pagar pg, licin ic, jarak s.
export const R = 0.5, GRAV = 20, PECAH = 17, FINIS = 0.945;
const JARAK = 0.4, TAU = Math.PI * 2, jepit = (v, a, b) => Math.max(a, Math.min(b, v)), halus = (t) => t * t * (3 - 2 * t);

class Rakit {
    constructor(w = 3) { this.p = { x: 0, y: 0, z: 0, h: 0 }; this.w = w; this.wm = w; this.m = 0; this.pg = false; this.ic = false; this.s = 0; this.utama = []; this.alat = []; this.cp = []; this.nama = {}; this.cabang = []; this.angkutan = []; this.goyangan = []; this.taruh(); }
    taruh(putus = false, gy = null, lereng = 0) { const { x, y, z, h } = this.p; this.utama.push({ x, y, z, h, w: this.w, m: this.m, pg: this.pg, ic: this.ic, s: this.s, putus, gy, k: lereng }); return this; }
    /** Maju sepanjang len (sambil belok sudut & naik dy), lebar & miring berubah halus */
    maju(len, dy, sudut, miring, gy = null, lontar = false) { const n = Math.max(2, Math.ceil(len / JARAK)), y0 = this.p.y, h0 = this.p.h, w0 = this.w, m0 = this.m; for (let i = 1; i <= n; i++) { const t = i / n, hm = h0 + sudut * ((i - 0.5) / n); this.p.x += (Math.sin(hm) * len) / n; this.p.z += (Math.cos(hm) * len) / n; this.p.h = h0 + sudut * t; this.p.y = y0 + dy * (lontar ? t * t : halus(t)); this.w = w0 + (this.wm - w0) * halus(Math.min(1, t * 1.5)); this.m = m0 + (miring - m0) * halus(Math.min(1, t * 3)); this.s += len / n; this.taruh(false, gy, (dy * (lontar ? 2 * t : 6 * t * (1 - t))) / len); } return this; }
    lurus(len, dy = 0, miring = 0) { return this.maju(len, dy, 0, miring); }
    belok(der, rad, dy = 0, miring = 0) { const a = (der * Math.PI) / 180; return this.maju(Math.abs(a) * rad, dy, a, -Math.sign(a) * miring); }
    /** Tanjakan yang melontarkan bola di ujungnya */
    lontar(len, dy) { return this.maju(len, dy, 0, 0, null, true); }
    lebar(w) { this.wm = w; return this; }
    pagar(y = true) { this.pg = y; return this; }
    licin(y = true) { this.ic = y; return this; }
    /** Lubang: lintasan putus sejauh jarak, lanjut di ketinggian y+dy */
    lompat(jarak, dy = 0) { this.p.x += Math.sin(this.p.h) * jarak; this.p.z += Math.cos(this.p.h) * jarak; this.p.y += dy; this.s += jarak; this.w = this.wm; this.m = 0; return this.taruh(true); }
    /** Papan yang bergoyang kiri-kanan */
    goyang(len, amp = 0.3, per = 4) { const g = { amp, per, i: this.goyangan.length, x: 0, y: this.p.y, z: 0, h: this.p.h, len, w: this.wm }; this.w = this.wm; g.x = this.p.x + (Math.sin(this.p.h) * len) / 2; g.z = this.p.z + (Math.cos(this.p.h) * len) / 2; this.goyangan.push(g); this.taruh(true, g); this.maju(len, 0, 0, 0, g); return this.taruh(true); }
    titik() { this.cp.push(this.utama.length - 1); return this; }
    tandai(n) { this.nama[n] = this.utama.length - 1; return this; }
    pasang(j, o = {}) { const { x, y, z, h } = this.p, d = o.d ?? 0, u = o.u ?? 0; this.alat.push({ j, ...o, h: h + (o.putar ?? 0), x: x + Math.sin(h) * d + Math.cos(h) * u, y: y + (o.y ?? 0), z: z + Math.cos(h) * d - Math.sin(h) * u, s: this.s + d }); return this; }
    /** Papan berjalan menyeberangi lubang sejauh jarak */
    angkut(jarak, { p = 2, per = 7, dy = 0 } = {}) { const { x, y, z, h } = this.p; this.angkutan.push({ x, y, z, h, w: this.wm, p, jarak, per, dy, s: this.s }); return this.lompat(jarak, dy); }
    pintas(a, b, w = 1.1, o = {}) { this.cabang.push([a, b, w, o]); return this; }
    jadi() {
        const U = this.utama, tot = this.s, pita = [U]; for (const q of U) q.l = q.s / tot;
        for (const [a, b, w, o] of this.cabang) { // jalan pintas: lengkung mulus antara dua titik lintasan utama
            const A = U[this.nama[a]], B = U[this.nama[b]], d = Math.hypot(B.x - A.x, B.z - A.z), k = d * (o.k ?? 1), n = Math.ceil((d * 1.15) / JARAK), P = [], ua = o.ua ?? 0, ub = o.ub ?? 0, ax = A.x + Math.cos(A.h) * ua, az = A.z - Math.sin(A.h) * ua, bx = B.x + Math.cos(B.h) * ub, bz = B.z - Math.sin(B.h) * ub;
            for (let i = 0; i <= n; i++) { const t = i / n, t2 = t * t, t3 = t2 * t, c = [2 * t3 - 3 * t2 + 1, t3 - 2 * t2 + t, -2 * t3 + 3 * t2, t3 - t2], g = [6 * t2 - 6 * t, 3 * t2 - 4 * t + 1, -6 * t2 + 6 * t, 3 * t2 - 2 * t], e = (p, m, q, r, f) => p * f[0] + m * f[1] + q * f[2] + r * f[3], ha = [Math.sin(A.h) * k, Math.cos(A.h) * k], hb = [Math.sin(B.h) * k, Math.cos(B.h) * k], gx = e(ax, ha[0], bx, hb[0], g), gz = e(az, ha[1], bz, hb[1], g); P.push({ x: e(ax, ha[0], bx, hb[0], c), z: e(az, ha[1], bz, hb[1], c), y: A.y + 0.01 + (B.y - A.y) * halus(t) + (o.naik ?? 0) * Math.sin(Math.PI * t) ** 2, h: Math.atan2(gx, gz), w, m: 0, pg: false, ic: false, s: i * JARAK, l: A.l + (B.l - A.l) * t, k: 0, cab: true }); }
            for (let i = 0; i <= n; i++) { const p = P[Math.max(0, i - 1)], q = P[Math.min(n, i + 1)]; P[i].k = (q.y - p.y) / (Math.hypot(q.x - p.x, q.z - p.z) || 1); } pita.push(P);
        }
        const petak = new Map(), seg = []; for (const P of pita) for (let i = 1; i < P.length; i++) { const a = P[i - 1], b = P[i]; if (b.putus) continue; const n = seg.push([a, b, P]) - 1, w = Math.max(a.w, b.w) + 0.6; for (let gx = Math.floor((Math.min(a.x, b.x) - w) / 4); gx <= Math.floor((Math.max(a.x, b.x) + w) / 4); gx++) for (let gz = Math.floor((Math.min(a.z, b.z) - w) / 4); gz <= Math.floor((Math.max(a.z, b.z) + w) / 4); gz++) { const k = gx * 4096 + gz; petak.has(k) ? petak.get(k).push(n) : petak.set(k, [n]); } }
        return { utama: U, pita, seg, petak, alat: this.alat, angkutan: this.angkutan, goyangan: this.goyangan, cp: this.cp.map((i) => U[i]), panjang: tot, akhir: U[U.length - 1] };
    }
}
/** Posisi papan berjalan 0..1 (berhenti sebentar di tiap ujung) & kecepatannya */
export const angkutDi = (a, t) => { const f = (((t / a.per) % 1) + 1) % 1, x = f < 0.5 ? jepit((f - 0.1) / 0.3, 0, 1) : 1 - jepit((f - 0.6) / 0.3, 0, 1), g = halus(x), u = -0.2 + (a.jarak - 2 * a.p + 0.4) * g + a.p; return { x: a.x + Math.sin(a.h) * u, y: a.y + a.dy * g, z: a.z + Math.cos(a.h) * u }; };
export const goyangDi = (g, t) => g.amp * Math.sin((t / g.per) * TAU);
export const paluDi = (o, t) => { const a = (o.amp ?? 1) * Math.sin((t / o.per) * TAU + (o.f ?? 0)), L = o.L ?? 4.5; return { a, L, x: o.x + Math.cos(o.h) * Math.sin(a) * L, y: o.y + 0.95 + L - Math.cos(a) * L, z: o.z - Math.sin(o.h) * Math.sin(a) * L }; };
export const pistonDi = (o, t) => { const f = (((t / o.per + (o.f ?? 0)) % 1) + 1) % 1, g = f < 0.18 ? halus(f / 0.18) : f < 0.45 ? 1 : f < 0.75 ? 1 - halus((f - 0.45) / 0.3) : 0, u = (o.dorong ?? 3) * g; return { u, x: o.x + Math.cos(o.h) * u, z: o.z - Math.sin(o.h) * u }; };
export const kipasDi = (o, t) => (o.per ? (((t / o.per + (o.f ?? 0)) % 1) + 1) % 1 < 0.6 : true);
export const cakramDi = (c, t) => ({ mx: c.goyang * Math.sin(t * 0.55), mz: c.goyang * Math.cos(t * 0.43) });

/** Permukaan tertinggi yang masih di bawah bola: { h, nx, ny, nz, vx, vy, vz, u, w, pg, ic, l, utama, a } */
export function alas(M, x, y, z, t) {
    let b = null; const calon = (h, o) => { if (h <= y + 0.35 && (! b || h > b.h)) { o.h = h; b = o; } };
    if (M.cakram) { const c = M.cakram, d = Math.hypot(x, z); if (d < c.r && d > (c.lubang ?? 0)) { const { mx, mz } = cakramDi(c, t), k = 1 / Math.hypot(1, mx, mz); calon(x * mx + z * mz, { nx: -mx * k, ny: k, nz: -mz * k, vx: 0, vy: 0, vz: 0, u: 0, w: 99, pg: false, ic: !! c.licin, l: 0 }); } return b; }
    for (const n of M.petak.get(Math.floor(x / 4) * 4096 + Math.floor(z / 4)) ?? []) {
        const [p, q] = M.seg[n], sa = (x - p.x) * Math.sin(p.h) + (z - p.z) * Math.cos(p.h); if (sa < 0) continue; const sb = (x - q.x) * Math.sin(q.h) + (z - q.z) * Math.cos(q.h); if (sb >= 0) continue; const f = sa / (sa - sb), cx = p.x + (q.x - p.x) * f, cz = p.z + (q.z - p.z) * f, h = p.h + Math.atan2(Math.sin(q.h - p.h), Math.cos(q.h - p.h)) * f, u = (x - cx) * Math.cos(h) - (z - cz) * Math.sin(h), w = p.w + (q.w - p.w) * f; if (Math.abs(u) > w) continue;
        const m = q.gy ? goyangDi(q.gy, t) : p.m + (q.m - p.m) * f, k = p.k + (q.k - p.k) * f, nx = -k * Math.sin(h) - m * Math.cos(h), nz = -k * Math.cos(h) + m * Math.sin(h), g = 1 / Math.hypot(1, nx, nz); calon(p.y + (q.y - p.y) * f + u * m, { nx: nx * g, ny: g, nz: nz * g, vx: 0, vy: 0, vz: 0, u, w, pg: q.pg, ic: q.ic, l: p.l + (q.l - p.l) * f, a: p, h0: h });
    }
    for (const a of M.angkutan) { const o = angkutDi(a, t), dx = x - o.x, dz = z - o.z, s = dx * Math.sin(a.h) + dz * Math.cos(a.h), u = dx * Math.cos(a.h) - dz * Math.sin(a.h); if (Math.abs(s) < a.p && Math.abs(u) < a.w) { const o2 = angkutDi(a, t - 0.01); calon(o.y, { nx: 0, ny: 1, nz: 0, vx: (o.x - o2.x) * 100, vy: (o.y - o2.y) * 100, vz: (o.z - o2.z) * 100, u, w: a.w, pg: false, ic: false, l: a.s / M.panjang, angkut: true }); } }
    return b;
}

const pantul = (b, nx, ny, nz, dalam, vx, vy, vz, e, min = 0) => { b.x += nx * dalam; b.y += ny * dalam; b.z += nz * dalam; const v = (b.vx - vx) * nx + (b.vy - vy) * ny + (b.vz - vz) * nz; if (v < 0 || min) { const j = Math.max(-v * (1 + e), min - v); if (j > 0) { b.vx += nx * j; b.vy += ny * j; b.vz += nz * j; } } return -v; };
const lawanKapsul = (b, px, py, pz, r) => { const dx = b.x - px, dy = b.y - py, dz = b.z - pz, d = Math.hypot(dx, dy, dz); return d < r + R && d > 1e-4 ? [dx / d, dy / d, dz / d, r + R - d] : null; };
const lawanKotak = (b, o, x, y, z, a, tg, p) => { const s = Math.sin(o.h), c = Math.cos(o.h), dx = b.x - x, dz = b.z - z, lu = dx * c - dz * s, lp = dx * s + dz * c, ly = b.y - y, qu = jepit(lu, -a, a), qp = jepit(lp, -p, p), qy = jepit(ly, 0, tg); let eu = lu - qu, ep = lp - qp, ey = ly - qy, d = Math.hypot(eu, ep, ey); if (d >= R) return null; let dl = R - d; if (d < 1e-4) { eu = lu > 0 ? 1 : -1; ep = ey = 0; d = 1; dl = a - Math.abs(lu) + R; } eu /= d; ep /= d; ey /= d; return [eu * c + ep * s, ey, -eu * s + ep * c, dl]; };

/** Satu langkah bola. b: {x,y,z,vx,vy,vz}, (ax,az) arah tombol maks 1. Kejadian dilaporkan lewat kabar(jenis, data). */
export function langkahBola(M, b, ax, az, dt, t, kabar) {
    const napak = b.napak > 0, ic = b.ic; b.napak = Math.max(0, (b.napak ?? 0) - dt); const A = napak ? (ic ? 5.5 : 11) : 3.5, D = napak ? (ic ? 0.42 : 0.95) : 0.08;
    b.vx += (ax * A - b.vx * D) * dt; b.vz += (az * A - b.vz * D) * dt; b.vy -= GRAV * dt;
    for (const o of M.alat) if (o.j === 'kipas' && kipasDi(o, t)) { const dx = b.x - o.x, dz = b.z - o.z, u = dx * Math.cos(o.h) - dz * Math.sin(o.h), s = dx * Math.sin(o.h) + dz * Math.cos(o.h), jr = o.jauh ?? 7; if (u > 0 && u < jr && Math.abs(s) < (o.p ?? 1.5) && Math.abs(b.y - o.y - 0.8) < 2) { const f = (o.kuat ?? 13) * (1 - (u / jr) * 0.5) * dt; b.vx += Math.cos(o.h) * f; b.vz -= Math.sin(o.h) * f; } }
    const v = Math.hypot(b.vx, b.vy, b.vz); if (v > 32) { const k = 32 / v; b.vx *= k; b.vy *= k; b.vz *= k; }
    b.x += b.vx * dt; b.y += b.vy * dt; b.z += b.vz * dt;
    const s = alas(M, b.x, b.y, b.z, t);
    if (s) {
        const dalam = R - (b.y - s.h) * s.ny; if (dalam > 0) { const vn = pantul(b, s.nx, s.ny, s.nz, dalam, s.vx, s.vy, s.vz, 0); if (vn > 5) { const e = vn * 0.28; b.vx += s.nx * e; b.vy += s.ny * e; b.vz += s.nz * e; } if (vn > 3) kabar?.('jatuh', vn); if (vn > PECAH) kabar?.('pecah'); b.napak = 0.09; b.ic = s.ic; b.u = s.u; b.alas = s; if (s.angkut) { const k = 1 - Math.exp(-6 * dt); b.vx += (s.vx - b.vx) * k * 0.6; b.vz += (s.vz - b.vz) * k * 0.6; } }
        if (s.pg && b.y - s.h < 1.1 && Math.abs(s.u) > s.w - R) { const k = -Math.sign(s.u); pantul(b, Math.cos(s.h0) * k, 0, -Math.sin(s.h0) * k, Math.abs(s.u) - s.w + R, 0, 0, 0, 0.45); }
    }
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
export const LINTASAN = {
    kamar: () => new Rakit(3.4).pagar().lurus(10).lurus(14, -2.5).belok(90, 7, -1).lebar(2.8).lurus(8).titik().pagar(false).pasang('kotak', { d: 5, u: -1.4 }).pasang('kotak', { d: 11, u: 1.4 }).lurus(16, -0.5).pasang('putar', { d: 5, len: 2.1, laju: 1.3 }).lurus(11).pagar().belok(-90, 6, -1, 0.18).tandai('a').lebar(2.2).lurus(12, -2).belok(-90, 7, -0.5).belok(90, 7, -0.5).titik().lurus(8).pagar(false).tandai('b')
        .lebar(2.6).lurus(9).pasang('palu', { d: 5, per: 3.2 }).pasang('palu', { d: 11, per: 3.2, f: 1.6 }).lurus(16).pasang('loncat', { d: 5, naik: 9.5, maju: 10 }).lurus(7).lompat(5, -0.5).lebar(3.4).pagar().lurus(9).titik().belok(180, 7, -3, 0.25).lebar(2.4).lurus(9).pagar(false).goyang(9, 0.22, 4.5).pagar().lurus(6).titik().pasang('turbo', { d: 3 }).lurus(10).lurus(12, 1.6).lurus(8, -1.6).lebar(3.6).lurus(14).pintas('a', 'b', 0.95, { ua: -0.6, ub: 0.8, k: 0.9 }),
    dapur: () => new Rakit(3.2).pagar().lurus(10).lurus(12, -3).pagar(false).lebar(2.6).lurus(8).pasang('piston', { d: 3, u: -4.2, dorong: 2.6, per: 3.4 }).pasang('piston', { d: 9, u: 4.2, dorong: -2.6, per: 3.4, f: 0.5 }).lurus(14).titik().pagar().belok(-120, 7, -2, 0.25).licin().lebar(3).lurus(14, -2).licin(false).pagar(false).lurus(6).tandai('a').lebar(2.2).belok(60, 8).pasang('kipas', { d: 5, u: -4.4, per: 4 }).lurus(11).titik().belok(60, 8).lurus(7).tandai('b')
        .lebar(2.4).goyang(8, 0.3, 4).lurus(4).goyang(8, 0.34, 3.6).pagar().lurus(6).belok(90, 6, -1.5, 0.2).titik().pagar(false).lebar(2).angkut(11, { p: 2.1, per: 7 }).lurus(8).lebar(3).pasang('tiang', { d: 4, u: -1.3 }).pasang('tiang', { d: 7, u: 1.2 }).pasang('tiang', { d: 10, u: -0.4 }).lurus(15).titik().pagar().belok(90, 6, -2, 0.25).lebar(2.6).lurus(10, -2).pagar(false).pasang('putar', { d: 6, len: 2.2, laju: -1.7, n: 3 }).lurus(12).lebar(3.6).pagar().lurus(14).pintas('a', 'b', 0.9, { ua: 0.8, ub: 0.8, k: 0.8 }),
    pabrik: () => new Rakit(3).pagar().lurus(10).lurus(10, -2).pagar(false).lebar(2.6).lurus(5).pasang('palu', { d: 4, per: 2.8 }).pasang('palu', { d: 9, per: 2.8, f: 1.2 }).pasang('palu', { d: 14, per: 2.8, f: 2.4 }).lurus(19).titik().pagar().belok(90, 6, -1, 0.2).pagar(false).lurus(5).pasang('piston', { d: 3, u: -4, dorong: 2.4, per: 2.8 }).pasang('piston', { d: 7, u: 4, dorong: -2.4, per: 2.8, f: 0.35 }).pasang('piston', { d: 11, u: -4, dorong: 2.4, per: 2.8, f: 0.7 }).lurus(16).titik().tandai('a').belok(90, 7).lebar(2.1).angkut(12, { p: 2.1, per: 7 }).lurus(6).belok(-90, 7).titik().tandai('b')
        .lurus(5).pasang('turbo', { d: 2 }).lebar(2.6).lurus(9).lontar(9, 1.5).lompat(4.5, -1.2).lebar(3.4).pagar().lurus(10).belok(-180, 7, -3, 0.3).titik().pagar(false).lebar(2.8).lurus(5).pasang('putar', { d: 4, len: 2.3, laju: 1.8 }).pasang('putar', { d: 11, len: 2.3, laju: -1.8 }).lurus(16).pagar().belok(90, 6, -1.5, 0.2).titik().pagar(false).lebar(2.2).pasang('palu', { d: 5, per: 2.4 }).lurus(9).goyang(9, 0.3, 3.6).pagar().lurus(6, -1).lebar(3.6).lurus(14).pintas('a', 'b', 0.85, { ua: -0.9, ub: -0.6, k: 1 }),
    salju: () => new Rakit(3.6).licin().pagar().lurus(10).lurus(20, -6).belok(80, 11, -2, 0.35).belok(-140, 10, -3, 0.35).titik().lebar(3).pagar(false).lurus(12, -1).pasang('kotak', { d: 3, u: 0, a: 0.8 }).pasang('kotak', { d: 9, u: -1.7 }).pasang('kotak', { d: 9, u: 1.7 }).lurus(14, -1).titik().pagar().belok(120, 9, -2, 0.3).licin(false).lebar(2.4).lurus(8).pagar(false).tandai('a').pasang('loncat', { d: 5, naik: 10, maju: 12 }).lurus(7).lompat(8, -1).lebar(3.4).pagar().licin().lurus(12).titik()
        .belok(-90, 9, -2, 0.3).lebar(2.6).lurus(14, -4).belok(-90, 9, -1, 0.3).titik().pagar(false).licin(false).lebar(2.3).lurus(6).pasang('kipas', { d: 3, u: 4.4, putar: Math.PI, per: 4.4 }).pasang('kipas', { d: 10, u: -4.4, per: 4.4, f: 0.5 }).lurus(14).licin().pagar().lebar(3.2).belok(180, 8, -4, 0.35).titik().lurus(8).lebar(3.6).pagar(false).pasang('tiang', { d: 3, u: 1.8 }).pasang('tiang', { d: 7, u: -1.8 }).pasang('tiang', { d: 11, u: 1.4 }).lurus(14).licin(false).pagar().lebar(3.8).lurus(16),
    neon: () => new Rakit(3).pagar().lurus(9).pasang('turbo', { d: 2 }).lurus(12).lontar(9, 1.6).lompat(5, -1.2).lebar(3.6).lurus(10).belok(-180, 8, -4, 0.35).titik().pagar(false).lebar(2.2).lurus(6).goyang(8, 0.34, 3.4).lurus(3).tandai('a').lebar(2.7).belok(90, 6).pasang('putar', { d: 5, len: 1.35, laju: 1.7, n: 2 }).lurus(11).belok(-90, 6).titik().tandai('b').lebar(1.7).lurus(10).pasang('palu', { d: 5, per: 2.6 }).lurus(10).lebar(2.8).pagar().belok(90, 7, -2, 0.25).titik()
        .pagar(false).lebar(2.2).angkut(12, { p: 2, per: 8, dy: 1.2 }).lurus(6).pasang('turbo', { d: 2 }).lurus(8).lontar(8, 1.4).lompat(4.5, -1).lebar(3.4).pagar().lurus(10).belok(90, 7, -2, 0.25).titik().pagar(false).lebar(2.6).lurus(4).pasang('piston', { d: 3, u: -4, dorong: 2.4, per: 2.4 }).pasang('piston', { d: 7, u: 4, dorong: -2.4, per: 2.4, f: 0.5 }).pasang('piston', { d: 11, u: -4, dorong: 2.4, per: 2.4 }).lurus(16).pagar().belok(90, 6, -1.5, 0.2).titik().lebar(2.4).lurus(6).pagar(false).pasang('tiang', { d: 3, u: -1 }).pasang('tiang', { d: 7, u: 1 }).lurus(12).lebar(3.6).pagar().lurus(14).pintas('a', 'b', 0.8, { ua: 0.8, ub: -0.6, k: 0.8 }),
    langit: () => new Rakit(2.8).pagar().lurus(9).pagar(false).lurus(8, -1).lebar(1.8).belok(70, 7).belok(-70, 7).titik().lebar(2).lurus(5).pasang('loncat', { d: 4, naik: 9.5, maju: 10 }).lurus(6).lompat(5.5, 0.5).lebar(2.6).lurus(7).pasang('loncat', { d: 4, naik: 9.5, maju: 10 }).lurus(6).lompat(5.5, 0.5).lebar(2.8).pagar().lurus(8).titik().belok(180, 6, -3, 0.25).pagar(false).lebar(1.9).lurus(6).tandai('a').goyang(8, 0.32, 3.8).lurus(3).belok(-90, 6).lurus(4).belok(90, 6).titik().tandai('b')
        .lebar(2).angkut(11, { p: 2, per: 7.2 }).lurus(5).angkut(11, { p: 2, per: 7.6, dy: 1.2 }).lebar(2.6).lurus(8).titik().pagar().belok(90, 6, -1.5, 0.2).pagar(false).lebar(2.1).lurus(4).pasang('kipas', { d: 3, u: -4.2, per: 3.8 }).pasang('palu', { d: 9, per: 2.6 }).lurus(14).titik().pagar().belok(180, 8, -5, 0.35).pagar(false).lebar(1.5).lurus(12).titik().lebar(2.6).pasang('putar', { d: 6, len: 1.6, laju: 1.6, n: 2 }).lurus(12).pasang('turbo', { d: 2 }).lurus(8).lontar(8, 1.5).lompat(5, -1.2).lebar(3.8).pagar().lurus(16),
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
