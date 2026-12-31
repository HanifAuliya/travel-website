// Otak bot Pulau Pasang. Dijalankan di HP salah satu pemain; sengaja nggak terlalu jago.
const sudut = (a) => Math.atan2(Math.sin(a), Math.cos(a)), LIHAT = 25, DAMAI = 24;

export function buatBot(D) {
    const { F, N, SJ, orang, semua, barang, hidup, musuh, tas, pegang, tembak, lempar, tukar, minum } = D, otak = {};
    const nilaiBarang = (q, b) => { const [sj, teh, lm] = tas(q), kosong = sj.includes(null); if (SJ[b.j] && b.j !== 'petasan') return sj.includes(b.j) ? 0 : ! sj[0] && ! sj[1] ? 6 : kosong ? 2 : 0; return b.j === 'helm' ? ((N.hl[q.id] ?? 0) < 20 ? 2 : 0) : b.j === 'teh' ? (teh < 3 ? 1.5 : 0) : b.j === 'petasan' ? (lm < 2 ? 1 : 0) : 3; };
    const tujuan = (q, o) => {
        const nanti = D.airNanti(14) + 0.7; let baik = null, n0 = 0; for (const k in barang) { const b = barang[k], v = nilaiBarang(q, b); if (! v || b.y < nanti || (o.tolak[k] ?? 0) > D.jam() || b.y > F.tinggi(b.x, b.z) + 0.6) continue; const n = v / (5 + Math.hypot(b.x - q.x, b.z - q.z)); if (n > n0) { n0 = n; baik = { x: b.x, z: b.z, k }; } } if (baik && (n0 > 0.07 || Math.random() < 0.7)) return baik;
        for (let i = 0; i < 14; i++) { const a = Math.random() * 6.3, r = Math.sqrt(Math.random()) * (nanti > 5 ? 9 : nanti > 3 ? 18 : 28), x = Math.cos(a) * r, z = Math.sin(a) * r; if (F.tinggi(x, z) > nanti && F.pijak(x, z, 30) < F.tinggi(x, z) + 0.1) return { x, z }; } return { x: 4 * Math.cos(q.id * 2), z: 4 * Math.sin(q.id * 2) };
    };
    return (q, dt, t) => {
        const o = (otak[q.id] ??= { pikir: 0, tolak: {}, sisi: 1, macet: 0, sasar: null, kaget: 0, belok: 0, x: q.x, z: q.z }), m = { x: 0, z: 0, v: 4.9, lompat: false }; if (! hidup(q.id)) return m;
        if (t > o.pikir) { // cari lawan yang kelihatan
            o.pikir = t + 0.25 + Math.random() * 0.2; const mata = { x: q.x, y: q.y + 1.4, z: q.z }; let baik = null, jr = LIHAT; if (! q.terjun && t - D.cfg.hijau > DAMAI) for (const p of semua) { if (p === q || ! p.ada || ! hidup(p.id) || ! musuh(p.id, q.id)) continue; const d = Math.hypot(p.x - q.x, p.z - q.z) * (p === o.sasar ? 0.75 : 1); if (d < jr && (d < 9 || Math.abs(sudut(Math.atan2(p.x - q.x, p.z - q.z) - q.a)) < 1.7) && F.lihat(mata, { x: p.x, y: p.y + 1.1, z: p.z })) { jr = d; baik = p; } }
            if (baik !== o.sasar) { o.sasar = baik; o.kaget = t + 0.8 + Math.random() * 0.7; } if (Math.random() < 0.3) o.sisi = -o.sisi; if (! o.ke || Math.hypot(o.ke.x - q.x, o.ke.z - q.z) < 0.9 || F.tinggi(o.ke.x, o.ke.z) < D.airNanti(6) + 0.3 || (o.ke.k && ! barang[o.ke.k])) o.ke = tujuan(q, o);
        }
        const p = o.sasar, j = pegang(q), basah = q.y < D.air() - 0.3; if (p && j && ! q.terjun && ! basah) {
            const dx = p.x - q.x, dz = p.z - q.z, d = Math.hypot(dx, dz) || 1, mau = { busa: 11, jagung: 8, semangka: 13, jitu: 22 }[j] ?? 10, dekat = Math.max(-1, Math.min(1, (d - mau) / 4)); q.a += sudut(Math.atan2(dx, dz) - q.a) * Math.min(1, dt * 7); q.hp = Math.atan2(p.y - q.y - 0.1, d); m.x = (dx / d) * dekat + (dz / d) * o.sisi * 0.75; m.z = (dz / d) * dekat - (dx / d) * o.sisi * 0.75; m.v = 3.9;
            if (t > o.kaget && t > (o.tembak ?? 0) && Math.abs(sudut(Math.atan2(dx, dz) - q.a)) < 0.25) { const salah = 0.05 * d + 0.2, r = () => (Math.random() + Math.random() - 1) * salah * 1.5, u = d / SJ[j].laju; if (tembak(q, { x: p.x + p.vx * u * 0.7 + r(), y: p.y + 0.85 + r() * 0.6, z: p.z + p.vz * u * 0.7 + r() }, 1)) o.tembak = t + (j === 'jagung' ? (Math.random() < 0.2 ? 1.1 : 0.05) : SJ[j].jeda * (0.9 + Math.random() * 1.2)); if (tas(q)[2] > 0 && d > 6 && d < 15 && Math.random() < dt * 0.25) lempar(q, { x: p.x, y: p.y + 0.8, z: p.z }); }
            if (Math.random() < dt * 0.35) m.lompat = true;
        } else {
            const ke = q.terjun && ! o.ke ? { x: q.x * 0.4, z: q.z * 0.4 } : o.ke ?? { x: 0, z: 5 }, dx = ke.x - q.x, dz = ke.z - q.z, d = Math.hypot(dx, dz) || 1; let a = Math.atan2(dx, dz); if (t < o.belok) a += o.arah; m.x = Math.sin(a) * Math.min(1, d); m.z = Math.cos(a) * Math.min(1, d); q.a += sudut(a - q.a) * Math.min(1, dt * 6); q.hp += (-0.05 - q.hp) * dt * 4; if ((N.h[q.id] ?? 100) < 55 && tas(q)[1] > 0 && ! q.minum) minum(q);
            o.macet += dt; if (o.macet > 0.7) { if (! q.terjun && Math.hypot(q.x - o.x, q.z - o.z) < 0.9) { m.lompat = true; if (t > o.belok) { o.arah = (Math.random() < 0.5 ? -1 : 1) * (0.9 + Math.random() * 1.3); o.belok = t + 0.6 + Math.random() * 0.9; o.kali = (o.kali ?? 0) + 1; if (o.kali > 5) { if (o.ke?.k) o.tolak[o.ke.k] = t + 40; o.ke = null; o.kali = 0; } } } else o.kali = 0; o.macet = 0; o.x = q.x; o.z = q.z; }
        } return m;
    };
}
