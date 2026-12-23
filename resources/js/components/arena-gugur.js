// Babak Gugur: lima panggung di pulau melayang, dipasang bergantian. Aturannya di app/Support/Game/Gugur.php.
// Status orang (isi[0]): 0 nonton di tribun, 1 main, 2 lagi jatuh, 3 lagi terpental, 4 sudah sampai garis.
import * as THREE from 'three';
import { PESTA, jepit, membal } from './arena3d';

const H = '#2B2D3A', P = '#FFFDF7';
const WARNA = [['MERAH', '#F2473F', '🔴'], ['KUNING', '#FFC61A', '🟡'], ['BIRU', '#2F86F2', '🔵'], ['HIJAU', '#2FB765', '🟢']];
const JOGET = ['🕺', '💃', '😎', '🎉', '🤪'];

export function gugur(A) {
    const { me, cfg, orang, scene } = A, [CX, CZ] = cfg.tengah, [LX, LZ, LS] = cfg.lantaiKotak, [JZ, JP] = cfg.jembatan;
    scene.background = new THREE.Color('#8ED6F7'); scene.fog = new THREE.Fog('#BFE9FB', 38, 85);
    const x = () => A.st?.x, st = (o) => o.isi?.[0] ?? 1, main = () => x()?.mode === 'main' && ! A.st.tamat, jenis = () => x()?.jenis ?? 'kucing';
    const grup = Object.fromEntries(Object.keys(cfg.babak).map((k) => { const g = new THREE.Group(); g.visible = false; scene.add(g); return [k, g]; }));
    const taruh = (g, f) => { const m = A.rakit(f); g.add(m); return m; };
    const pindahKe = (g, m) => { g.add(m); return m; }; // A.lantai & A.datar langsung nempel ke scene

    // ---------------------------------------------------------------- langit, awan, tribun: selalu ada
    const awan = Array.from({ length: 16 }, (_, i) => {
        const m = A.rakit((r) => [[0, 0, 1.5], [1.4, -0.2, 1.1], [-1.5, -0.25, 1.2], [0.5, 0.5, 1]].forEach(([ax, ay, ar]) => r.b(ar, '#FFFFFF', ax, ay, 0, [1.25, 0.7, 1])));
        m.castShadow = false; m.position.set((i * 7.3) % 52 - 13, -6 - (i % 4) * 1.1, (i * 11.7) % 46 - 8); m.scale.setScalar(1 + (i % 3) * 0.45); scene.add(m); return m;
    });
    scene.add(A.rakit((r) => [1.4, 24.6].forEach((sx, s) => {
        const w = s ? '#FF7A59' : '#36B5A8', luar = s ? 1 : -1;
        r.k(2.2, 0.5, 11.5, '#C98B52', sx, 0.05, 14.6, 0.08).k(2.3, 0.12, 11.6, w, sx, 0.53, 14.6, 0.05).k(0.16, 1.1, 11.5, P, sx + luar * 1.1, 0.6, 14.6, 0.05).k(1.6, 1.1, 8, '#A9713F', sx, -1, 14.6, 0.3);
        for (let i = 0; i < 9; i++) r.b(0.13, PESTA[i % 6], sx + luar * 1.1, 1.78, 9.6 + i * 1.25);
        [9, 20.2].forEach((z) => r.t(0.07, 0.07, 3.2, P, sx, 0.6, z).b(0.16, '#FFD12E', sx, 3.85, z));
        for (let i = 0; i < 12; i++) r.tambah(new THREE.ConeGeometry(0.2, 0.42, 3), PESTA[i % 6], sx, 3.55 - Math.sin((i + 0.5) / 12 * Math.PI) * 0.6, 9.4 + i * 0.95, [Math.PI, 0, 0]);
    })));

    // ---------------------------------------------------------------- 1. Kucing Melek
    const g1 = grup.kucing;
    taruh(g1, (r) => {
        r.k(18.4, 1.1, 29.4, '#B27B45', CX, -1.16, 14.6, 0.3).k(18.6, 0.24, 29.6, '#6DB84F', CX, -0.28, 14.6, 0.1);
        for (let i = 0; i < 18; i++) for (let j = 0; j < 2; j++) r.k(0.98, 0.02, 0.44, (i + j) % 2 ? P : H, 4.5 + i, 0.012, cfg.garis - 0.25 + j * 0.45, 0.005);
        r.k(17, 0.02, 0.16, P, CX, 0.012, 26.6, 0.005);
        for (let i = 0; i < 9; i++) [4.2, 21.8].forEach((px) => r.k(0.14, 0.75, 0.14, P, px, 0, 5 + i * 2.7, 0.03).k(0.08, 0.1, 2.7, P, px, 0.45, 6.3 + i * 2.7, 0.02));
        for (let i = 0; i < 26; i++) { const px = 5 + (i * 6.7) % 16, pz = 6 + (i * 4.9) % 20; r.t(0.02, 0.02, 0.16, '#3E8E3A', px, 0, pz).b(0.07, PESTA[i % 6], px, 0.19, pz); }
    });
    pindahKe(g1, A.lantai(4, 0, 22, 29.2, 0.004, ['rumput', '#8CD46A', '#6FBE50'], 4));
    const sinyal = pindahKe(g1, A.datar(new THREE.PlaneGeometry(17, 21.6), '#3DDC6A', 0.14, 0.02)); sinyal.position.set(CX, 0.02, 15.6);
    const bohlam = [4.2, 21.8].flatMap((px) => Array.from({ length: 5 }, (_, i) => { const m = new THREE.Mesh(new THREE.SphereGeometry(0.24, 16, 12), new THREE.MeshBasicMaterial({ color: '#3DDC6A', toneMapped: false })); m.position.set(px, 0.95, 5 + i * 5.4); g1.add(m); return m; }));
    // Kucing oren raksasa: badan & kepala muter terpisah, matanya ganti merem / melek
    const kucing = new THREE.Group(), kepala = new THREE.Group(), OR = '#F59A3C', TUA = '#D9772A';
    kucing.position.set(CX, 0, 1.7); g1.add(kucing);
    taruh(kucing, (r) => {
        r.k(5.2, 0.4, 3, '#E8483F', 0, 0, 0, 0.18).k(4.8, 0.14, 2.7, '#FF8A7A', 0, 0.38, 0, 0.07);
        r.b(1.25, OR, 0, 1.5, 0, [1.15, 1, 0.92]).b(0.85, '#FFE7C9', 0, 1.4, 0.55, [0.95, 1, 0.75]);
        [-1, 1].forEach((s) => r.b(0.42, OR, s * 0.75, 0.72, 0.85, [1, 0.7, 1.3]).b(0.3, P, s * 0.75, 0.68, 1.2, [1, 0.7, 1]));
        [0.2, 0.75, -0.35].forEach((q) => r.k(1.5 - Math.abs(q) * 0.5, 0.2, 0.2, TUA, 0, 1.75 + q, -1.06 + Math.abs(q) * 0.2, 0.08));
    });
    const ekor = taruh(kucing, (r) => { for (let i = 0; i < 9; i++) r.b(0.24, i % 3 === 2 ? TUA : OR, 1.2 + Math.sin(i * 0.33) * 1.1, i * 0.13, -i * 0.05); });
    ekor.position.set(0, 0.75, -0.5);
    kepala.position.set(0, 2.95, 0.15); kucing.add(kepala);
    taruh(kepala, (r) => {
        r.b(1.05, OR, 0, 0, 0, [1.18, 0.95, 0.95]);
        [-1, 1].forEach((s) => r.tambah(new THREE.ConeGeometry(0.42, 0.8, 4), OR, s * 0.72, 0.95, 0, [0, Math.PI / 4, -s * 0.28]).tambah(new THREE.ConeGeometry(0.24, 0.5, 4), '#FFB8A8', s * 0.7, 0.92, 0.16, [0, Math.PI / 4, -s * 0.28]).b(0.34, P, s * 0.27, -0.33, 0.85, [1, 0.8, 0.7]).k(0.85, 0.03, 0.03, P, s * 1.15, -0.22, 0.75, 0.01, [0, 0, s * 0.12]).k(0.85, 0.03, 0.03, P, s * 1.15, -0.42, 0.75, 0.01, [0, 0, -s * 0.12]));
        r.b(0.13, '#FF6F7D', 0, -0.13, 1.08, [1.3, 0.8, 0.7]); [-0.3, 0, 0.3].forEach((q) => r.k(0.13, 0.42, 0.1, TUA, q, 0.55, 0.72, 0.05, [-0.7, 0, 0]));
    });
    const merem = taruh(kepala, (r) => [-1, 1].forEach((s) => r.c(0.2, 0.045, H, s * 0.46, 0.16, 0.95, [Math.PI, 0, 0], Math.PI)));
    const melek = new THREE.Group(); kepala.add(melek);
    [-1, 1].forEach((s) => { const a = new THREE.Mesh(new THREE.SphereGeometry(0.3, 20, 14), new THREE.MeshBasicMaterial({ color: '#FFF04D', toneMapped: false })), b = new THREE.Mesh(new THREE.SphereGeometry(0.16, 14, 10), new THREE.MeshBasicMaterial({ color: '#1B1020' })); a.position.set(s * 0.46, 0.15, 0.86); a.scale.z = 0.5; b.position.set(s * 0.46, 0.15, 1.0); b.scale.set(0.55, 1.3, 0.4); melek.add(a, b); });
    let hadap = Math.PI, zzz = 0;

    // ---------------------------------------------------------------- 2. Jembatan Biskuit
    const g2 = grup.jembatan, akhirJ = JZ - cfg.baris * JP;
    taruh(g2, (r) => {
        [[JZ + 3.3, 6.6], [akhirJ - 2.4, 4.8]].forEach(([z, d], i) => { r.k(9.8, 1, d, '#B27B45', CX, -1.1, z, 0.25).k(10, 0.3, d + 0.1, i ? '#FFD666' : '#FFF1D6', CX, -0.29, z, 0.12); for (let k = 0; k < 10; k++) r.b(0.22, i ? '#FF7A59' : '#FF9EB5', CX - 4.7 + k * 1.04, -0.12, z + (i ? 1 : -1) * d / 2, [1, 1.3, 0.6]); });
        [-2.75, 2.75].forEach((dx) => r.k(0.22, 0.22, cfg.baris * JP, '#FF5C8A', CX + dx, -0.32, JZ - cfg.baris * JP / 2, 0.08));
        for (let i = 0; i <= cfg.baris; i++) r.t(0.07, 0.07, 5.5, P, CX, -3.1, JZ - i * JP, [0, 0, Math.PI / 2]);
        [-1, 1].forEach((s) => r.t(0.12, 0.12, 2.6, P, CX + s * 4.3, 0, akhirJ - 0.6).b(0.3, '#FFD12E', CX + s * 4.3, 2.7, akhirJ - 0.6));
    });
    const susu = new THREE.Mesh(new THREE.CircleGeometry(15, 48), new THREE.MeshStandardMaterial({ color: '#7A4527', roughness: 0.25 })); susu.rotation.x = -Math.PI / 2; susu.position.set(CX, -3.4, 14); g2.add(susu);
    taruh(g2, (r) => { r.c(15, 0.7, '#FFFDF7', CX, -3.3, 14); for (let i = 0; i < 9; i++) r.b(0.6, '#FFFFFF', CX + Math.sin(i * 2.4) * (6 + i * 0.7), -3.35, 14 + Math.cos(i * 2.4) * (5 + i * 0.7), [1.2, 0.6, 1]); });
    const biskuit = Array.from({ length: cfg.baris * 2 }, (_, i) => {
        const m = taruh(g2, (r) => { r.k(2.45, 0.24, JP - 0.22, '#E3A857', 0, -0.24, 0, 0.1).k(2.1, 0.06, JP - 0.55, '#F0BE72', 0, -0.05, 0, 0.03); for (let k = 0; k < 8; k++) r.b(0.06, '#A9702F', -0.75 + (k % 4) * 0.5, 0.0, k < 4 ? -0.35 : 0.35, [1, 0.4, 1]); });
        m.userData = { baris: i >> 1, kolom: i % 2, vy: 0 }; m.position.set(CX + (i % 2 ? 1.33 : -1.33), 0, JZ - ((i >> 1) + 0.5) * JP); return m;
    });

    // ---------------------------------------------------------------- 3. Lantai Warna
    const g3 = grup.warna, NW = cfg.petakWarna, UW = LS / NW;
    const ubinW = WARNA.map(([, w], i) => { const m = A.rakit((r) => { r.k(UW - 0.08, 0.4, UW - 0.08, w, 0, -0.4, 0, 0.1); const y = -0.005; if (i === 0) r.t(0.36, 0.36, 0.02, P, 0, y); if (i === 1) r.t(0.44, 0.44, 0.02, P, 0, y, 0, undefined, 3); if (i === 2) r.k(0.62, 0.02, 0.62, P, 0, y, 0, 0.005); if (i === 3) r.k(0.8, 0.02, 0.26, P, 0, y, 0, 0.005).k(0.26, 0.02, 0.8, P, 0, y, 0, 0.005); }); return m.geometry; });
    const bahanUbin = new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 0.5 });
    const petakW = Array.from({ length: NW * NW }, (_, i) => { const m = A.mesh(ubinW[0], bahanUbin); m.position.set(LX + (i % NW + 0.5) * UW, 0, LZ + (Math.floor(i / NW) + 0.5) * UW); g3.add(m); return m; });
    const papan = new THREE.Group(); papan.position.set(CX, 0, 5.4); g3.add(papan);
    taruh(papan, (r) => r.k(7.4, 2.1, 0.4, H, 0, 1.7, 0, 0.25).t(0.14, 0.14, 1.9, P, -2.6, 0, 0).t(0.14, 0.14, 1.9, P, 2.6, 0, 0).k(7.4, 0.4, 1.8, '#C98B52', 0, -0.4, 0, 0.1));
    const layar = new THREE.Mesh(new THREE.PlaneGeometry(6.9, 1.65), new THREE.MeshBasicMaterial({ color: '#555870', toneMapped: false })); layar.position.set(0, 2.75, 0.22); papan.add(layar);

    // ---------------------------------------------------------------- 4. Lantai Runtuh
    const g4 = grup.runtuh, NR = cfg.petakRuntuh, UR = LS / NR, bata = new THREE.InstancedMesh(A.rakit((r) => r.k(UR - 0.07, 0.4, UR - 0.07, '#FFFFFF', 0, -0.4, 0, 0.09)).geometry, new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 0.55 }), NR * NR);
    bata.castShadow = bata.receiveShadow = true; bata.frustumCulled = false; g4.add(bata);
    const benda = new THREE.Object3D(), wr = new THREE.Color(), yBata = new Float32Array(NR * NR);
    for (let i = 0; i < NR * NR; i++) bata.setColorAt(i, wr.set('#FFF'));

    // ---------------------------------------------------------------- 5. Final Dorong
    const g5 = grup.ring, piring = new THREE.Group(); piring.position.set(CX, 0, CZ); g5.add(piring);
    const alas = A.mesh(new THREE.CylinderGeometry(1, 0.86, 0.9, 64), new THREE.MeshStandardMaterial({ color: '#7B3FE4', roughness: 0.5 })); alas.position.y = -0.46; piring.add(alas);
    [[1, '#FFD12E'], [0.93, '#8E5BF0'], [0.62, '#A67BF7'], [0.58, '#8E5BF0'], [0.22, '#FFD12E']].forEach(([r, w], i) => { const m = new THREE.Mesh(new THREE.CircleGeometry(r, 64), new THREE.MeshStandardMaterial({ color: w, roughness: 0.5 })); m.rotation.x = -Math.PI / 2; m.position.y = 0.002 + i * 0.004; m.receiveShadow = true; piring.add(m); });
    const pinggir = pindahKe(g5, A.datar(new THREE.RingGeometry(0.94, 1.0, 64), '#FF3B30', 0.8, 0.04)); pinggir.position.set(CX, 0.04, CZ);
    const jari = () => (jenis() === 'ring' && x()?.mode === 'main' ? Math.max(1, 6.5 - Math.max(0, A.kini() - x().sejak) * 0.07) : 6.5);

    // ---------------------------------------------------------------- keadaan & bantuan
    const sorot = A.datar(new THREE.RingGeometry(0.55, 0.7, 32), '#FFE14D', 0.95, 0.06);
    let babak = -1, tunjuk = '', lampu = 'hijau', kx = 0, kz = 0, muncul = 0;
    const bisaDorong = () => ['warna', 'runtuh', 'ring'].includes(jenis());
    const dekat = () => Object.values(orang).filter((o) => o !== me && st(o) === 1).map((o) => ({ o, j: Math.hypot(o.x - me.x, o.z - me.z) })).sort((a, b) => a.j - b.j)[0];
    const pasang = (k) => { if (tunjuk === k) return; tunjuk = k; Object.entries(grup).forEach(([n, g]) => (g.visible = n === k)); muncul = A.t; kx = kz = 0; biskuit.forEach((b) => { b.userData.vy = 0; b.position.y = 0; b.rotation.set(0, 0, 0); b.visible = true; b.userData.jatuh = false; }); };
    pasang('kucing');
    const pesta = (o, n = 30) => A.sembur(n, o.x, 1.2, o.z, { warna: PESTA, kec: 3.6, naik: 5, berat: 9, umur: 1.4, besar: 0.19, pipih: true });

    return {
        latarPeta: '#CDEBF8',
        kecepatan: () => (main() && st(me) === 1 ? { kucing: 2.7, jembatan: 3.4, warna: 4.6, runtuh: 3.7, ring: 4.2 }[jenis()] : 0),
        batas: (a, b) => {
            if (st(me) !== 1) return [me.x, me.z];
            const j = jenis();
            if (j === 'kucing') return [jepit(a, 4.7, 21.3), jepit(b, 3.4, 28.4)];
            if (j === 'jembatan') {
                if (b >= JZ || b <= akhirJ) return [jepit(a, 8.5, 17.5), jepit(b, 2.4, 28.2)];
                if (me.z >= JZ && Math.abs(a - CX) > 2.6) return [a, JZ];
                return [jepit(a, CX - 2.45, CX + 2.45), b];
            }
            return j === 'ring' ? [a, b] : [jepit(a, LX + 0.1, LX + LS - 0.1), jepit(b, LZ + 0.1, LZ + LS - 0.1)];
        },
        dipindah: (o) => {
            if (o === me) kx = kz = 0;
            Object.assign(o, { y: 0, vy: null, rebah: 0, jalan: 0 });
            if (st(o) === 0) o.a = o.isi && A.st.p[o.id][0] < CX ? Math.PI / 2 : -Math.PI / 2; else o.a = Math.PI;
        },
        tombol: () => {
            const s = st(me), q = bisaDorong() ? dekat() : null, main1 = main() && s === 1;
            const utama = s === 0 ? { teks: 'Nonton', ikon: '🍿' } : bisaDorong() ? { teks: 'Dorong!', ikon: '🫸' } : jenis() === 'kucing' ? { teks: lampu === 'hijau' ? 'LARI!' : 'DIAM!', ikon: lampu === 'hijau' ? '🏃' : '🛑' } : { teks: 'Pilih biskuit', ikon: '🍪' };
            return [{ ...utama, warna: '#FFD12E', aktif: main1 && Boolean(q) && A.siap('dorong'), sisa: 0, klik: () => { me.raih = 1; A.aksi('dorong'); } }, { teks: s === 0 ? 'Sorak' : 'Joget', ikon: s === 0 ? '📣' : '🕺', warna: '#FF9EB5', aktif: A.st?.mulai && A.siap('joget'), sisa: 0, klik: () => A.aksi('joget') }];
        },
        info: () => {
            const d = x(), s = st(me), jam = A.kini(), i = d?.isi, sisa = d ? Math.max(0, Math.ceil(d.sampai - jam)) : 0, w = main() && d.jenis === 'warna' ? WARNA[i.target] : null, nyawa = me.isi?.[1] ?? 2;
            const b = cfg.babak[jenis()];
            return {
                kiri: ! d || d.mode === 'awal' ? '🎪 Siap-siap' : s === 0 ? '🍿 Kamu nonton' : s === 4 ? '😌 Aman, sudah sampai!' : d.mode !== 'main' ? `${b[1]} ${b[0]}` : s > 1 ? '😱 Aaaa!' : d.jenis === 'kucing' ? (lampu === 'hijau' ? '😴 Kucingnya tidur, LARI!' : '🙀 MELEK! DIAM!') : d.jenis === 'jembatan' ? `${'❤️'.repeat(nyawa)} Hati-hati biskuit rapuh` : w ? `${w[2]} Cari ${w[0]}!` : d.jenis === 'runtuh' ? '🧱 Jalan terus!' : '🥊 Dorong semuanya!',
                bahaya: main() && s === 1 && ((d.jenis === 'kucing' && lampu !== 'hijau') || (d.jenis === 'warna' && i.sub === 'jatuh') || (d.jenis === 'ring' && Math.hypot(me.x - CX, me.z - CZ) > jari() - 0.9)),
                angka: `🧍 ${d?.hidup ?? cfg.jumlah}`, waktu: main() ? `0:${String(Math.min(59, sisa)).padStart(2, '0')}`.replace(/^0:59$/, sisa > 59 ? `${Math.floor(sisa / 60)}:${String(sisa % 60).padStart(2, '0')}` : '0:59') : '–',
                kartu: d?.mode === 'jeda' ? { no: d.jenis === 'ring' ? 'BABAK TERAKHIR' : `BABAK ${d.babak}`, nama: b[0], ikon: b[1], ket: b[2], sisa } : null,
                target: w ? { nama: w[0], warna: w[1], sisa: i.sub === 'cari' ? Math.max(0, Math.ceil(i.t - jam)) : 0 } : null,
            };
        },
        terima: (d) => {
            if (d.babak !== babak || d.jenis !== tunjuk) { babak = d.babak; pasang(d.jenis); }
            if (d.jenis === 'kucing') lampu = d.isi.lampu;
            if (d.jenis === 'jembatan') biskuit.forEach((b) => { const u = b.userData; if (! u.jatuh && d.isi.pecah[u.baris] === u.kolom) { u.jatuh = true; u.vy = 1; A.sembur(26, b.position.x, 0, b.position.z, { warna: ['#E3A857', '#F0BE72', '#A9702F'], kec: 2.6, naik: 2.6, berat: 10, umur: 1, besar: 0.26 }); } });
            if (d.jenis === 'warna') petakW.forEach((m, i) => { const g = ubinW[Number(d.isi.pola[i] ?? 0)]; if (m.geometry !== g) { m.geometry = g; m.userData.lahir = A.t + (i % NW + Math.floor(i / NW)) * 0.018; } });
        },
        kejadian: (k, p, o) => {
            const aku = p === me;
            if (k.j === 'main') { A.guncang(0.2); A.hook.pesan('MULAI! 🏁', 'bagus'); }
            if (k.j === 'noleh' && st(me) === 1) { A.getar(80); A.hook.pesan('DIAM! 🙀', 'jelek'); }
            if (k.j === 'sampai') { pesta(p); A.popup('Sampai!', '#2FAE66', p); if (aku) A.hook.pesan('Kamu lolos! 🎉', 'bagus'); }
            if (k.j === 'pecah') { A.popup('KRAK!', '#A9702F', p, 2); if (aku) { A.guncang(0.45); A.getar([60, 40, 120]); } }
            if (k.j === 'jatuh') { A.popup('Aaaa!', '#E8483F', p); if (aku) { A.guncang(0.4); A.getar(120); } }
            if (k.j === 'ulang') A.hook.pesan('Semua jatuh barengan! Diulang 😂', 'info');
            if (k.j === 'luput') p.raih = 1;
            if (k.j === 'dorong') {
                p.raih = 1; o.oleng = 1.6; A.sembur(14, o.x, 0.7, o.z, { warna: [P, '#FFD666'], kec: 3.4, naik: 1.6, arah: Math.atan2(k.x, k.z), lebar: 0.6 }); A.popup('DUAGH!', '#E8713B', o);
                if (o === me) { kx = k.x * 13; kz = k.z * 13; A.guncang(0.35); A.getar(70); }
            }
            if (k.j === 'gugur') {
                A.popup('GUGUR!', '#E8483F', p, 2.6); A.sembur(22, p.x, 0.8, p.z, { warna: ['#FF9D92', P, '#FFD666'], kec: 3.4, naik: 3 });
                if (aku) { A.guncang(0.6); A.getar([100, 50, 200]); A.hook.pesan(o ? `Didorong ${o.nama}! Kamu gugur, nonton yuk 🍿` : 'Kamu gugur! Nonton dulu yuk 🍿', 'jelek'); } else A.hook.pesan(o ? `${o.nama} ngejatuhin ${p.nama}! 😂` : `${p.nama} gugur! 👋`, 'info');
            }
            if (k.j === 'usai') { if ([1, 4].includes(st(me))) { pesta(me, 40); A.hook.pesan('Lolos ke babak berikutnya! 🎉', 'bagus'); } else A.hook.pesan('Babak selesai!', 'info'); }
            if (k.j === 'juara') { pesta(p, 80); A.popup('JUARA!', '#F2A900', p, 2.8); A.hook.pesan(aku ? 'KAMU JUARANYA! 🏆' : `${p.nama} juaranya! 🏆`, 'bagus'); }
            if (k.j === 'joget') { p.joget = 1.6; A.terbang(A.emoji(st(p) === 0 ? '📣' : JOGET[k.n % 5], 0.8), p.x, p.y + 2.1, p.z, 1.5, 0.7); }
        },
        hias: (o, dt) => {
            const s = st(o);
            o.oleng *= Math.exp(-dt * 2.4); o.raih = Math.max(0, (o.raih ?? 0) - dt * 3.2); o.joget = Math.max(0, (o.joget ?? 0) - dt);
            if (s === 2) { o.vy = (o.vy ?? 1.5) - 22 * dt; o.y = Math.max(-9, o.y + o.vy * dt); o.rebah += dt * 1.6; if (o.y < -3.2 && o.y > -4 && jenis() === 'jembatan') A.sembur(3, o.x, -3.2, o.z, { warna: ['#7A4527', '#9A6038'], kec: 3, naik: 4, berat: 9, besar: 0.35 }); }
            else if (s === 3) { o.vy = (o.vy ?? 13) - 15 * dt; o.y += o.vy * dt; o.rebah += dt * 7; if (o.y < -9) o.y = -9; }
            else { o.rebah *= Math.exp(-dt * 8); o.vy = null; o.y = s === 0 ? 0.66 + Math.abs(Math.sin(A.t * 4 + o.id * 1.7)) * 0.1 : 0; }
            if (o.raih > 0) { o.g.rotation.x += o.raih * 0.35; o.tgn.forEach((m) => m.position.set(m.userData.s * 0.17, 0.78, 0.3 + o.raih * 0.35)); }
            if (o.joget > 0) { o.g.rotation.y += Math.sin(A.t * 9) * 0.9; o.g.position.y += Math.abs(Math.sin(A.t * 9)) * 0.22; o.tgn.forEach((m) => m.position.set(m.userData.s * 0.34, 0.95 + Math.sin(A.t * 14 + m.userData.s) * 0.2, 0.1)); }
            o.titik = s === 0 ? '#9A9AA8' : null;
        },
        kamera: (potret) => {
            const j = jenis(), hidup = Object.values(orang).filter((o) => [1, 4].includes(st(o))), n = hidup.length || 1, nonton = st(me) === 0;
            const f = nonton ? { x: hidup.reduce((t, o) => t + o.x, 0) / n || CX, z: hidup.reduce((t, o) => t + o.z, 0) / n || CZ } : [2, 3].includes(st(me)) ? { x: jepit(me.x, 6, 20), z: me.z } : me, q = (nonton ? 0.2 : 0) + (potret ? 0.4 : 0);
            // Kartu aturan lagi tampil: kenalin dulu kucing & garis akhirnya, baru balik ke orangnya
            if (j === 'kucing' && x()?.mode === 'jeda' && x().sampai - A.kini() > 2.2) return [CX, 6.5, 1.45 + q];
            if (j === 'kucing') return [CX + (f.x - CX) * (potret ? 0.75 : 0.35), jepit(f.z - 4.2, 6.5, 24), 1.6 + q];
            if (j === 'jembatan') return [CX, jepit(f.z - 2.6, 6.5, 24), 1.35 + q];
            if (j === 'ring') return [CX + (f.x - CX) * (potret ? 0.8 : 0.35), CZ + (f.z - CZ) * 0.3 + 0.2, 1.25 + q];
            return [CX + (f.x - CX) * (potret ? 0.8 : 0.3), CZ - 0.6 + (f.z - CZ) * 0.35, 1.7 + q];
        },
        bingkai: (dt) => {
            const d = x(), j = jenis(), jam = A.kini(), naik = membal((A.t - muncul) / 0.8), halus = (n) => 1 - Math.exp(-dt * n);
            awan.forEach((m, i) => { m.position.x += dt * (0.25 + (i % 3) * 0.12); if (m.position.x > 42) m.position.x = -16; });
            grup[j].position.y = (1 - naik) * -6;
            if (kx || kz) { me.x += kx * dt; me.z += kz * dt; const r = Math.exp(-dt * 5.5); kx *= r; kz *= r; if (Math.hypot(kx, kz) < 0.2) kx = kz = 0; }
            if (j === 'kucing') {
                const aktif = d?.mode === 'main', bangun = aktif && lampu !== 'hijau';
                hadap += ((bangun ? 0 : Math.PI) - hadap) * halus(bangun ? 9 : 5); kepala.rotation.y = hadap; kepala.rotation.x = bangun ? 0.18 : -0.12 + Math.sin(A.t * 1.6) * 0.05;
                kepala.position.y = 2.95 + (bangun ? 0.12 : Math.sin(A.t * 1.6) * 0.06); merem.visible = ! bangun; melek.visible = bangun; melek.scale.setScalar(bangun ? 1 + Math.sin(A.t * 16) * 0.04 : 1); ekor.rotation.z = Math.sin(A.t * (bangun ? 9 : 1.4)) * (bangun ? 0.25 : 0.12);
                const w = ! aktif ? '#FFD12E' : bangun ? '#FF3B30' : '#3DDC6A'; bohlam.forEach((b) => b.material.color.set(w)); sinyal.material.color.set(w); sinyal.material.opacity = bangun ? 0.3 + Math.sin(A.t * 12) * 0.06 : 0.13;
                if (! bangun && A.t > zzz) { zzz = A.t + 1.1; A.terbang(A.tulisan('Zzz', '#6C7BD9', 1.3), CX + 1.5, 4, 1.7, 1.8, 0.7); }
            }
            if (j === 'jembatan') { biskuit.forEach((b, i) => { const u = b.userData; if (u.jatuh) { u.vy -= 16 * dt; b.position.y += u.vy * dt; b.rotation.x += dt * 2.5; b.rotation.z += dt * (i % 2 ? 2 : -2); if (b.position.y < -7) b.visible = false; } else b.position.y = Math.sin(A.t * 1.8 + i) * 0.025; }); }
            if (j === 'warna' && d) {
                const i = d.isi, jatuh = d.mode === 'main' && i.sub === 'jatuh' && jam >= i.t - cfg.bolong, goyang = d.mode === 'main' && i.sub === 'cari' && i.t - jam < 0.9;
                petakW.forEach((m, n) => { const aman = Number(i.pola[n]) === i.target, turun = jatuh && ! aman; m.position.y += ((turun ? -9 : 0) - m.position.y) * halus(turun ? 5 : 10); m.rotation.z = turun ? m.rotation.z + dt * (n % 2 ? 1 : -1) : goyang && ! aman ? Math.sin(A.t * 45 + n) * 0.03 : 0; m.scale.setScalar(0.4 + 0.6 * membal((A.t - (m.userData.lahir ?? 0)) / 0.35)); });
                layar.material.color.set(d.mode === 'main' ? WARNA[i.target][1] : '#555870'); papan.scale.setScalar(goyang ? 1 + Math.sin(A.t * 20) * 0.02 : 1);
            }
            if (j === 'runtuh') {
                const peta = new Map((d?.isi.ubin ?? []).map((u) => [u[0], u]));
                for (let n = 0; n < NR * NR; n++) {
                    const u = peta.get(n), retak = u && jam < u[2] ? jam - u[1] : -1 /* u = [nomor, diinjak, balik] */, bolong = retak >= cfg.retak, gx = n % NR, gz = Math.floor(n / NR);
                    yBata[n] += ((bolong ? -10 : 0) - yBata[n]) * halus(bolong ? 4 : 9);
                    benda.position.set(LX + (gx + 0.5) * UR + (retak >= 0 && ! bolong ? Math.sin(A.t * 50 + n) * 0.035 : 0), yBata[n] - (retak >= 0 && ! bolong ? 0.07 : 0), LZ + (gz + 0.5) * UR); benda.rotation.set(bolong ? yBata[n] * 0.12 : 0, 0, bolong ? yBata[n] * 0.08 : 0); benda.scale.setScalar(yBata[n] < -9 ? 0.001 : 1); benda.updateMatrix(); bata.setMatrixAt(n, benda.matrix);
                    bata.setColorAt(n, wr.set(retak >= 0 ? '#FF5A3C' : (gx + gz) % 2 ? '#FFD98A' : '#FFB757'));
                }
                bata.instanceMatrix.needsUpdate = bata.instanceColor.needsUpdate = true;
            }
            if (j === 'ring') { const r = jari(); piring.scale.set(r, 1, r); pinggir.scale.setScalar(r); pinggir.material.opacity = 0.55 + Math.sin(A.t * 7) * 0.35; }
            const q = main() && st(me) === 1 && bisaDorong() ? dekat() : null; sorot.visible = Boolean(q) && q.j < 4;
            if (sorot.visible) { sorot.position.set(q.o.x, 0.06, q.o.z); sorot.material.color.set(q.j < cfg.dorong ? '#3DDC6A' : '#FFE14D'); sorot.scale.setScalar(1 + Math.sin(A.t * 9) * 0.1); }
        },
        peta: (g, s) => { g.fillStyle = '#FFE9B8'; const j = jenis(); if (j === 'kucing') g.fillRect(4 * s, 0, 18 * s, 29 * s); else if (j === 'jembatan') { g.fillRect(8 * s, JZ * s, 10 * s, 6 * s); g.fillRect(8 * s, 0, 10 * s, akhirJ * s); g.fillRect((CX - 2.6) * s, akhirJ * s, 5.2 * s, (JZ - akhirJ) * s); } else if (j === 'ring') { g.beginPath(); g.arc(CX * s, CZ * s, jari() * s, 0, 7); g.fill(); } else g.fillRect(LX * s, LZ * s, LS * s, LS * s); },
    };
}
