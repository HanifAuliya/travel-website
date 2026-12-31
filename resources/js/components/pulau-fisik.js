// Pulau Pasang: tanah, tembok, dan sinar (peluru, kamera, pandangan). Tanpa three.js, jadi bisa diuji langsung pakai node.
export const BADAN = 0.34, TINGGI = 1.55, NAIK = 0.45, G = 20, LONCAT = 7.2, NGAMBANG = 0.95, TEPI = 58;
const SEL = 4, jepit = (v, a, b) => Math.max(a, Math.min(b, v));

export function buatFisik(peta) {
    const { setengah: H, langkah: L, n: N, tinggi: T } = peta, sel = new Map(), kunci = (i, j) => i * 1000 + j, cap = [];
    // semua jadi [x, z, setengah x, setengah z, bawah, atas] atau bundar [x, z, jari-jari, , bawah, atas]
    const benda = [...peta.kotak.map((k) => ({ x: k[0], z: k[1], a: k[2], b: k[3], y0: k[4], y1: k[5], r: 0 })), ...peta.bulat.map((k) => ({ x: k[0], z: k[1], a: k[2], b: k[2], y0: k[3], y1: k[4], r: k[2] }))];
    benda.forEach((o, n) => { o.n = n; cap.push(0); for (let i = Math.floor((o.x - o.a - 0.6) / SEL); i <= Math.floor((o.x + o.a + 0.6) / SEL); i++) for (let j = Math.floor((o.z - o.b - 0.6) / SEL); j <= Math.floor((o.z + o.b + 0.6) / SEL); j++) { const k = kunci(i, j); sel.has(k) || sel.set(k, []); sel.get(k).push(o); } });
    const KOSONG = [], dekat = (x, z) => sel.get(kunci(Math.floor(x / SEL), Math.floor(z / SEL))) ?? KOSONG;

    const tinggi = (x, z) => {
        const u = jepit((x + H) / L, 0, N - 1.001), v = jepit((z + H) / L, 0, N - 1.001), i = Math.floor(u), j = Math.floor(v), f = u - i, g = v - j, k = j * N + i;
        return ((T[k] * (1 - f) + T[k + 1] * f) * (1 - g) + (T[k + N] * (1 - f) + T[k + N + 1] * f) * g) / 100;
    };
    const diAtas = (o, x, z, r) => (o.r ? Math.hypot(x - o.x, z - o.z) < o.r + r : Math.abs(x - o.x) < o.a + r && Math.abs(z - o.z) < o.b + r);
    /** Pijakan tertinggi yang masih bisa diinjak dari ketinggian y */
    const pijak = (x, z, y) => { let h = tinggi(x, z); for (const o of dekat(x, z)) if (o.y1 > h && o.y1 <= y + NAIK && diAtas(o, x, z, 0.14)) h = o.y1; return h; };
    const plafon = (x, z, y) => { let h = 1e3; for (const o of dekat(x, z)) if (o.y0 < h && o.y0 > y + 0.9 && diAtas(o, x, z, 0.1)) h = o.y0; return h; };
    /** Dorong keluar dari semua yang padat setinggi badan */
    const dorong = (q, r = BADAN) => {
        for (let n = 0; n < 3; n++) { let kena = false; for (const o of dekat(q.x, q.z)) {
            if (o.y0 >= q.y + TINGGI || o.y1 <= q.y + NAIK) continue; const dx = q.x - o.x, dz = q.z - o.z;
            if (o.r) { const d = Math.hypot(dx, dz), m = o.r + r; if (d < m) { const k = d > 1e-4 ? m / d : 0; q.x = o.x + (k ? dx * k : m); q.z = o.z + dz * k; kena = true; } continue; }
            const ax = o.a - Math.abs(dx), az = o.b - Math.abs(dz); if (ax <= -r || az <= -r) continue;
            if (ax > 0 || az > 0) { if (ax < az) q.x = o.x + (dx < 0 ? -1 : 1) * (o.a + r); else q.z = o.z + (dz < 0 ? -1 : 1) * (o.b + r); kena = true; }
            else { const d = Math.hypot(ax, az); if (d < r) { const k = (r - d) / (d || 1); q.x += (dx < 0 ? -1 : 1) * -ax * k; q.z += (dz < 0 ? -1 : 1) * -az * k; kena = true; } }
        } if (! kena) break; }
        const t = Math.hypot(q.x, q.z); if (t > TEPI) { q.x *= TEPI / t; q.z *= TEPI / t; } return q;
    };
    const kejepit = (x, y, z) => dekat(x, z).some((o) => o.y0 < y + TINGGI && o.y1 > y + NAIK && diAtas(o, x, z, 0));
    /** Geser mendatar sedikit-sedikit supaya tembok tipis nggak kelewat, sekecil apa pun fps-nya */
    const geser = (q, dx, dz) => { const n = Math.max(1, Math.ceil(Math.hypot(dx, dz) / 0.2)); for (let i = 0; i < n; i++) { const x = q.x, z = q.z; q.x += dx / n; q.z += dz / n; dorong(q); if (kejepit(q.x, q.y, q.z)) { q.x = x; q.z = z; break; } } return q; };
    /** Satu langkah badan. q: x y z vx vy vz tanah terjun; air = tinggi laut sekarang */
    const langkah = (q, dt, air = 0) => {
        geser(q, q.vx * dt, q.vz * dt); q.vy = q.terjun ? Math.max(-5.6, q.vy - G * dt) : Math.max(-22, q.vy - G * dt); let sisa = q.vy * dt; const renang = air - NGAMBANG;
        if (sisa > 0) { const p = plafon(q.x, q.z, q.y); if (q.y + sisa + TINGGI > p) { sisa = Math.max(0, p - TINGGI - q.y); q.vy = 0; } }
        q.tanah = false; while (true) { const d = Math.max(-0.4, sisa), h = pijak(q.x, q.z, q.y); q.y += d; sisa -= d; if (q.vy <= 0 && q.y <= h + 0.02) { q.y = h; q.vy = 0; q.tanah = true; break; } if (sisa >= -1e-6) break; }
        q.air = false; if (q.y < renang + 0.02 && air > -0.2) { if (q.y < renang) q.y = Math.min(renang, q.y + 3.2 * dt); if (q.vy < 0) q.vy = 0; q.air = true; q.tanah = true; } else if (air - q.y > 0.5) q.air = true;
        if (q.tanah) q.terjun = false; if (! q.air && q.y < tinggi(q.x, q.z)) q.y = tinggi(q.x, q.z);
        return q;
    };
    /** Jarak sampai kena sesuatu yang padat (atau L kalau bersih) */
    let ke = 0;
    const sinar = (x, y, z, dx, dy, dz, jauh) => {
        let t = jauh; ke++;
        for (let s = 0; ; s += 1.8) { const p = Math.min(s, jauh); for (const o of dekat(x + dx * p, z + dz * p)) {
            if (cap[o.n] === ke) continue; cap[o.n] = ke; let a = 0, b = t;
            if (Math.abs(dy) < 1e-7) { if (y < o.y0 || y > o.y1) continue; } else { let p0 = (o.y0 - y) / dy, p1 = (o.y1 - y) / dy; if (p0 > p1) [p0, p1] = [p1, p0]; a = Math.max(a, p0); b = Math.min(b, p1); if (a > b) continue; }
            if (o.r) { const ox = x - o.x, oz = z - o.z, A = dx * dx + dz * dz, B = ox * dx + oz * dz, C = ox * ox + oz * oz - o.r * o.r; if (A < 1e-9) { if (C > 0) continue; } else { const D = B * B - A * C; if (D < 0) continue; const w = Math.sqrt(D); a = Math.max(a, (-B - w) / A); b = Math.min(b, (-B + w) / A); } }
            else for (const [p0, d, c, h] of [[x, dx, o.x, o.a], [z, dz, o.z, o.b]]) { if (Math.abs(d) < 1e-7) { if (Math.abs(p0 - c) > h) { a = 1; b = 0; } } else { let q0 = (c - h - p0) / d, q1 = (c + h - p0) / d; if (q0 > q1) [q0, q1] = [q1, q0]; a = Math.max(a, q0); b = Math.min(b, q1); } }
            if (a <= b && a < t) t = a;
        } if (p >= t) break; }
        for (let s = 0.4, l = 0; ; s += 0.8) { const p = Math.min(s, t), h = y + dy * p - tinggi(x + dx * p, z + dz * p); if (h < 0) { let a = l, b = p; for (let i = 0; i < 6; i++) { const m = (a + b) / 2; if (y + dy * m < tinggi(x + dx * m, z + dz * m)) b = m; else a = m; } return Math.min(t, b); } if (p >= t) return t; l = p; }
    };
    const lihat = (a, b) => { const dx = b.x - a.x, dy = b.y - a.y, dz = b.z - a.z, d = Math.hypot(dx, dy, dz) || 1; return sinar(a.x, a.y, a.z, dx / d, dy / d, dz / d, d) >= d - 0.05; };
    return { tinggi, pijak, dorong, geser, langkah, sinar, lihat, kejepit, benda };
}

/** Tinggi air laut, sama dengan Pulau::air() */
export const tinggiAir = (daftar, d) => { let h = 0; for (const [a, b, t] of daftar) { if (d <= a) break; h += (t - h) * Math.min(1, (d - a) / (b - a)); } return h; };
