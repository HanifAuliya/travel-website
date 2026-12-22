// Yang khas dari tiap game lari-larian. A = alat dari arena3d.js (scene, orang, sembur, popup, aksi, ...).
import * as THREE from 'three';
import { PESTA, campur, jepit, membal, selisihSudut } from './arena3d';

const H = '#2B2D3A', P = '#FFFDF7';
const tembokLuar = (A, warna, garis) => A.scene.add(A.rakit((r) => {
    const { L, D } = A;
    r.k(L + 0.8, 1.5, 0.3, warna, L / 2, 0, -0.2, 0.04).k(L + 0.9, 0.12, 0.38, garis, L / 2, 1.48, -0.2, 0.03).k(0.3, 1.0, D + 0.4, warna, -0.2, 0, D / 2, 0.04).k(0.38, 0.1, D + 0.5, garis, -0.2, 0.98, D / 2, 0.03).k(0.3, 1.0, D + 0.4, warna, L + 0.2, 0, D / 2, 0.04).k(0.38, 0.1, D + 0.5, garis, L + 0.2, 0.98, D / 2, 0.03).k(L + 0.8, 0.35, 0.3, warna, L / 2, 0, D + 0.2, 0.04).k(L + 0.9, 0.08, 0.38, garis, L / 2, 0.33, D + 0.2, 0.03);
}));
const hias = (A, j, x, z, a = 0) => { const m = A.model(j); m.position.set(x, 0, z); m.rotation.y = a; A.scene.add(m); return m; };

// ================================================================ Wabah Bersin
function wabah(A) {
    const { me, cfg, orang, L, D } = A, HIJAU = '#7BC950', INGUS = ['#B9E769', '#8BD450', '#E6F7B8'];
    A.scene.background = new THREE.Color('#CFEFE6');
    A.lantai(-20, -20, L + 20, D + 20, -0.03, ['rumput', '#BFE3D0', '#A9D6C0'], 5);
    A.lantai(0, 0, L, D, 0.005, ['ubin', '#FFFFFF', '#D8F1EA'], 4);
    tembokLuar(A, '#F4FBF8', '#36B5A8');
    A.scene.add(A.rakit((r) => { for (let i = 0; i < 5; i++) { const x = 3 + i * 5.5; r.k(1.5, 0.8, 0.08, P, x, 0.45, -0.02, 0.03); i % 2 ? r.k(0.5, 0.16, 0.04, '#E5484D', x, 0.78, 0.03, 0.02).k(0.16, 0.5, 0.04, '#E5484D', x, 0.61, 0.03, 0.02) : r.k(1.3, 0.62, 0.04, '#BFEAFF', x, 0.54, 0.02, 0.02); } }));
    [[0.9, 0.9], [L - 0.9, 0.9], [0.9, D - 0.9], [L - 0.9, D - 0.9]].forEach(([x, z]) => hias(A, 'tanaman', x, z));
    const buatMasker = () => A.rakit((r) => { r.k(0.5, 0.32, 0.06, '#8FDCF5', 0, 0, 0, 0.05); [0.08, 0.16, 0.24].forEach((y) => r.k(0.46, 0.015, 0.02, '#5CC1F2', 0, y, 0.035, 0.004)); [-1, 1].forEach((s) => r.c(0.12, 0.014, P, s * 0.27, 0.16, 0, [0, 0, 0])); });
    const masker = cfg.masker.map(([x, z]) => { const g = new THREE.Group(), m = buatMasker(); m.position.y = 0.7; m.scale.setScalar(1.35); g.add(m, A.rakit((r) => r.t(0.42, 0.5, 0.14, '#36B5A8', 0, 0, 0))); g.position.set(x, 0, z); g.visible = false; A.scene.add(g); return { g, m, ada: 0 }; });
    Object.values(orang).forEach((o) => {
        o.masker = buatMasker(); o.masker.visible = false; A.scene.add(o.masker);
        o.hidung = A.rakit((r) => r.b(0.1, '#FF5A4F', 0, 0, 0).b(0.045, '#B9E769', 0.02, -0.12, 0.02, [0.8, 1.6, 0.8])); o.hidung.visible = false; A.scene.add(o.hidung);
        o.awan = 0; o.hah = 0;
    });
    const kipas = A.datar(new THREE.CircleGeometry(cfg.jarak, 24, -Math.PI / 2 - 0.77, 1.54), HIJAU, 0.22, 0.05);
    const sakit = (o) => o.isi?.[0] === 1, diam = (o) => sakit(o) && A.kini() < o.isi[1];
    const terdekat = (mau) => Object.values(orang).filter((o) => o !== me && sakit(o) === mau).map((o) => ({ o, j: Math.hypot(o.x - me.x, o.z - me.z) })).sort((a, b) => a.j - b.j)[0];
    const panah = A.rakit((r) => r.tambah(new THREE.CylinderGeometry(0, 0.2, 0.34, 3), '#FFFFFF', 0, 0, 0, [Math.PI / 2, 0, 0], [1, 1, 0.2])); panah.castShadow = false; panah.material = new THREE.MeshBasicMaterial({ color: '#FF4D4D', toneMapped: false, transparent: true, depthTest: false }); panah.renderOrder = 4; A.scene.add(panah);
    let ngebut = 0;
    return {
        latarPeta: '#E4F5EF',
        kecepatan: () => (! A.st?.mulai || A.st.tamat || diam(me) ? 0 : me.hah > 0 ? 1.6 : sakit(me) ? 4.75 : A.t < ngebut ? 7 : 4.4),
        tombol: () => (sakit(me)
            ? [{ teks: 'HACHOO!', ikon: '🤧', warna: '#7BC950', aktif: A.st?.mulai && ! diam(me) && A.siap('bersin'), sisa: A.sisa('bersin'), klik: () => { me.hah = 0.45; A.aksi('bersin'); } }]
            : [{ teks: 'Ngebut', ikon: '💨', warna: '#5CC1F2', aktif: A.st?.mulai && A.siap('ngebut') && A.t > ngebut, sisa: A.sisa('ngebut'), klik: () => { ngebut = A.t + cfg.ngebut; A.aksi('ngebut'); } }]),
        info: () => ({ kiri: sakit(me) ? '🤧 Kamu pilek, tularin!' : me.isi?.[2] ? '😷 Pakai masker' : '😊 Kamu sehat', bahaya: ! sakit(me) && (terdekat(true)?.j ?? 99) < 5, angka: `😊 ${A.st?.x.sehat ?? '–'}` }),
        terima: (x) => masker.forEach((m, i) => (m.g.visible = x.masker.includes(i))),
        kejadian: (k, p, o) => {
            if (k.j === 'hah') { p.hah = 0.45; A.terbang(A.emoji('😫', 0.7), p.x, 2.4, p.z, 0.5, 0.4); }
            if (k.j === 'choo') {
                p.hah = 0; p.muncrat = 1;
                A.sembur(34, k.x, 1.15, k.z, { warna: INGUS, kec: 9, naik: 1.2, umur: 0.75, besar: 0.26, arah: k.a, lebar: 0.75 });
                A.popup('HACHOO!', '#5AA832', p, 2.5);
                if (Math.hypot(p.x - me.x, p.z - me.z) < 6) A.guncang(0.2);
            }
            if (k.j === 'masker') { A.sembur(10, p.x, 1.1, p.z, { warna: ['#8FDCF5', P], kec: 1.8, naik: 2 }); if (p === me) A.hook.pesan('Dapat masker! Kebal 1 bersin 😷', 'bagus'); }
            if (k.j === 'selamat') { A.sembur(18, p.x, 1.2, p.z, { warna: ['#8FDCF5', P], kec: 3, naik: 3, berat: 6, pipih: true }); A.popup('Kebal!', '#2F9BD6', p); if (p === me) A.hook.pesan('Maskermu kepakai, kabur! 😷', 'info'); }
            if (k.j === 'tular') { p.awan = 2.2; A.guncang(p === me ? 0.4 : 0.1); if (p === me) { A.getar([60, 40, 120]); A.hook.pesan(`Ketularan${o ? ' ' + o.nama : ''}! Sekarang giliranmu ngejar 🤧`, 'jelek'); } else A.hook.pesan(`${p.nama} ketularan${o ? (o === me ? ' kamu 😈' : ' ' + o.nama) : ''}!`, o === me ? 'bagus' : 'info'); }
        },
        hias: (o, dt) => {
            const s = sakit(o), dx = Math.sin(o.a), dz = Math.cos(o.a), depan = dz > -0.2;
            o.hah = Math.max(0, o.hah - dt); o.muncrat = Math.max(0, (o.muncrat ?? 0) - dt * 3); o.awan = Math.max(0, o.awan - dt);
            o.titik = s ? HIJAU : '#FF8FB1';
            o.muka.material.color.set(s ? '#C9F0A0' : '#FFFFFF');
            const tarik = o.hah > 0 ? (0.45 - o.hah) / 0.45 : 0;
            o.g.rotation.x += -tarik * 0.35 + o.muncrat * 0.5; o.muka.scale.multiplyScalar(1 + tarik * 0.22 - o.muncrat * 0.1); o.muka.position.y += tarik * 0.1 - o.muncrat * 0.12; o.muka.position.x += dx * (o.muncrat * 0.2 - tarik * 0.12); o.muka.position.z += dz * (o.muncrat * 0.2 - tarik * 0.12);
            o.hidung.visible = s && depan; o.hidung.position.set(o.kepala.x + dx * 0.12, o.muka.position.y - 0.03, o.kepala.z + 0.32);
            o.masker.visible = ! s && o.isi?.[2] === 1 && depan; o.masker.position.set(o.kepala.x + dx * 0.05, o.kepala.y - 0.34, o.kepala.z + 0.3); o.masker.rotation.x = -0.35;
            if (o.awan > 0) { o.g.position.x += Math.sin(A.t * 50) * 0.05; if (Math.random() < dt * 30) A.sembur(1, o.x, 1, o.z, { warna: INGUS, kec: 1.6, naik: 1.6, umur: 0.8, besar: 0.4 }); } else if (s && Math.random() < dt * 3) A.sembur(1, o.x, 1.5, o.z, { warna: INGUS, kec: 0.4, naik: 0.7, umur: 1, besar: 0.18 });
        },
        bingkai: () => {
            masker.forEach(({ m }, i) => { m.rotation.y = A.t * 1.6 + i; m.position.y = 0.72 + Math.sin(A.t * 3 + i) * 0.1; });
            kipas.visible = sakit(me) && ! diam(me); kipas.position.set(me.x, 0.05, me.z); kipas.rotation.set(-Math.PI / 2, 0, me.a); kipas.material.opacity = A.siap('bersin') ? 0.26 : 0.09;
            const q = A.st?.mulai ? terdekat(! sakit(me)) : null; panah.visible = Boolean(q) && q.j > 2.5;
            if (q) { const a = Math.atan2(q.o.x - me.x, q.o.z - me.z); panah.position.set(me.x + Math.sin(a) * 0.95, 0.08, me.z + Math.cos(a) * 0.95); panah.rotation.y = a; panah.scale.setScalar(1 + Math.sin(A.t * 9) * 0.12); panah.material.color.set(sakit(me) ? '#FFE14D' : '#FF4D4D'); }
        },
        peta: (g, s) => { g.fillStyle = '#2F9BD6'; (A.st?.x.masker ?? []).forEach((i) => g.fillRect(cfg.masker[i][0] * s - 4, cfg.masker[i][1] * s - 4, 8, 8)); },
    };
}

// ================================================================ Rebutan Kursi
function kursi(A) {
    const { me, cfg, orang } = A, C = cfg.tengah, WARNA = ['#FF7A59', '#36B5A8', '#8E6CEF', '#F2A900', '#FF5C8A', '#3E8DE0', '#5FAE4B'];
    A.scene.background = new THREE.Color('#2E2550');
    A.langit.intensity = 0.8; A.matahari.intensity = 1.7;
    const bundar = (r, warna, y) => { const m = new THREE.Mesh(new THREE.CircleGeometry(r, 64), new THREE.MeshStandardMaterial({ color: warna, roughness: 0.55 })); m.rotation.x = -Math.PI / 2; m.position.set(C, y, C); m.receiveShadow = true; A.scene.add(m); return m; };
    bundar(26, '#3C3166', -0.05); bundar(cfg.luar + 0.35, '#FFD12E', 0); bundar(cfg.luar + 0.1, '#5B4A9E', 0.01); const jalur = bundar(cfg.lintas + 0.55, '#8E78D8', 0.02); bundar(cfg.lintas - 0.55, '#6A57B5', 0.03);
    const ubin = Array.from({ length: 24 }, (_, i) => { const m = A.datar(new THREE.CircleGeometry(0.28, 20), '#FFFFFF', 0.9, 0.05), a = i / 24 * Math.PI * 2; m.position.set(C + Math.sin(a) * (cfg.luar + 0.02), 0.05, C + Math.cos(a) * (cfg.luar + 0.02)); return m; });
    // Lampu lalu lintas besar di belakang
    const lampu = {};
    A.scene.add(A.rakit((r) => { r.t(0.16, 0.2, 2.2, H, C, 0, 0.2).k(3.6, 1.35, 0.5, H, C, 2.1, 0.2, 0.2).k(5, 0.3, 1.2, '#4B3E85', C, 0, 0.2, 0.1); [-1, 1].forEach((s) => r.k(1.0, 1.9, 0.9, H, C + s * 4.2, 0, 0.4, 0.08).t(0.34, 0.34, 0.1, '#5B5E70', C + s * 4.2, 0.55, 0.86, [Math.PI / 2, 0, 0]).t(0.22, 0.22, 0.1, '#5B5E70', C + s * 4.2, 1.35, 0.86, [Math.PI / 2, 0, 0])); }));
    [['merah', '#FF3B30', -1.1], ['kuning', '#FFD12E', 0], ['hijau', '#3DDC6A', 1.1]].forEach(([n, w, x]) => { const m = new THREE.Mesh(new THREE.SphereGeometry(0.44, 24, 16), new THREE.MeshBasicMaterial({ color: w, toneMapped: false })); m.position.set(C + x, 2.78, 0.5); m.scale.z = 0.4; m.userData.w = new THREE.Color(w); A.scene.add(m); lampu[n] = m; });
    const tali = A.rakit((r) => { for (let i = 0; i < 28; i++) { const a = i / 28 * Math.PI * 2, R = cfg.lintas - 0.75; r.t(0.05, 0.06, 0.7, '#F5C542', Math.sin(a) * R, 0, Math.cos(a) * R).b(0.08, '#FFE08A', Math.sin(a) * R, 0.74, Math.cos(a) * R); } r.tambah(new THREE.TorusGeometry(cfg.lintas - 0.75, 0.035, 8, 80), '#E8483F', 0, 0.62, 0, [Math.PI / 2, 0, 0]); });
    tali.position.set(C, 0, C); A.scene.add(tali);
    const bangku = [];
    const buatKursi = (i) => { const g = new THREE.Group(), w = WARNA[i % 7], m = A.rakit((r) => { r.t(0.05, 0.05, 0.34, '#8A8FA3', 0, 0.1).k(0.68, 0.14, 0.62, w, 0, 0.42, 0, 0.07).k(0.6, 0.62, 0.13, w, 0, 0.62, -0.3, 0.07, [-0.12, 0, 0]); for (let j = 0; j < 5; j++) { const a = j * 1.257; r.k(0.07, 0.05, 0.34, H, Math.sin(a) * 0.16, 0.08, Math.cos(a) * 0.16, 0.015, [0, a, 0]).b(0.06, H, Math.sin(a) * 0.32, 0.05, Math.cos(a) * 0.32); } }); g.add(m); A.scene.add(g); return { g, m, x: C, z: C, lahir: A.t + i * 0.08, putar: 0 }; };
    const x = () => A.st?.x, pos = (k, jam) => { const f = (1 - Math.exp(-3 * Math.max(0, jam - k[4]))) / 3; let dx = k[0] + k[2] * f - C, dz = k[1] + k[3] * f - C; const r = Math.max(1, Math.hypot(dx, dz) / (cfg.luar - 0.5)); return [C + dx / r, C + dz / r]; };
    const dudukDi = (o) => (x()?.kursi ?? []).findIndex((k) => k[5] === o.id), hidup = (o) => (x() ? x().hidup.includes(o.id) : true);
    const kosong = () => bangku.map((b, i) => ({ i, b, j: Math.hypot(b.x - me.x, b.z - me.z) })).filter(({ i }) => x()?.kursi[i] && ! x().kursi[i][5]).sort((a, b) => a.j - b.j)[0];
    const sorot = A.datar(new THREE.RingGeometry(0.55, 0.68, 32), '#FFE14D', 0.95, 0.06);
    let babak = 0, mode = '', kedip = 0, kuning = 0;
    const muter = (o, jam) => {
        const n = cfg.urutan.length, daftar = x()?.hidup ?? cfg.urutan, i = daftar.indexOf(o.id);
        if (i < 0) return false;
        const a = Math.PI * 2 * i / Math.max(1, x() ? daftar.length : n) + (x()?.mode === 'putar' ? Math.max(0, jam - x().sejak) : 0) * cfg.putar;
        const tx = C + Math.sin(a) * cfg.lintas, tz = C + Math.cos(a) * cfg.lintas, jauh = Math.hypot(tx - o.x, tz - o.z);
        o.x += (tx - o.x) * (jauh > 0.6 ? 0.12 : 1); o.z += (tz - o.z) * (jauh > 0.6 ? 0.12 : 1);
        o.jalan = x()?.mode === 'putar' || jauh > 0.6 ? 1 : 0; o.a += selisihSudut(o.jalan ? a + Math.PI / 2 : a + Math.PI, o.a) * 0.2;
        return true;
    };
    return {
        kecepatan: () => { if (! A.st?.mulai || A.st.tamat) return null; if (! hidup(me)) return null; return x().mode === 'rebut' && dudukDi(me) < 0 ? 5 : null; },
        batas: (a, b) => { const dx = a - C, dz = b - C, j = Math.hypot(dx, dz), m = cfg.luar - 0.2; return j > m ? [C + dx / j * m, C + dz / j * m] : [a, b]; },
        atur: (o, jam) => {
            const i = dudukDi(o); o.duduk = i >= 0;
            if (i >= 0 && bangku[i]) { const b = bangku[i]; o.x += (b.x - o.x) * 0.35; o.z += (b.z - o.z) * 0.35; o.y += (0.32 - o.y) * 0.3; o.jalan = 0; o.a += selisihSudut(b.putar, o.a) * 0.2; return true; }
            o.y += (0 - o.y) * 0.3;
            if (! hidup(o)) { // yang gugur nonton dari pinggir belakang
                const k = cfg.urutan.indexOf(o.id), a = Math.PI + (k - (cfg.urutan.length - 1) / 2) * 0.22, tx = C + Math.sin(a) * (cfg.luar + 1.2), tz = C + Math.cos(a) * (cfg.luar + 1.2);
                const jauh = Math.hypot(tx - o.x, tz - o.z), l = Math.min(1, 0.07); o.x += (tx - o.x) * l; o.z += (tz - o.z) * l; o.jalan = jauh > 0.4 ? 1 : 0; o.a = jauh > 0.4 ? Math.atan2(tx - o.x, tz - o.z) : 0; o.titik = '#9A9AA8';
                return true;
            }
            return x()?.mode === 'rebut' ? false : muter(o, jam);
        },
        dipindah: (o) => { o.vx = o.vz = 0; },
        tombol: () => {
            const k = kosong(), bisa = A.st?.mulai && x()?.mode === 'rebut' && hidup(me) && dudukDi(me) < 0;
            return [{ teks: bisa ? (k?.j < 1.45 ? 'DUDUK!' : 'Dekati kursi') : 'Duduk', ikon: '🪑', warna: '#3DDC6A', aktif: bisa && k?.j < 1.45, sisa: 0, klik: () => A.aksi('duduk') }, { teks: 'Tendang', ikon: '🦵', warna: '#FF8A5B', aktif: bisa && k?.j < 1.85 && A.siap('tendang'), sisa: A.sisa('tendang'), klik: () => { me.sepak = 1; A.aksi('tendang'); } }];
        },
        info: () => { const m = x()?.mode; return { kiri: ! x() || ! x().babak ? '🎵 Siap-siap' : ! hidup(me) ? '👻 Kamu gugur, nonton dulu' : m === 'putar' ? '🟢 Muter… tunggu MERAH' : m === 'rebut' ? (dudukDi(me) >= 0 ? '😌 Aman!' : '🔴 REBUTAN!') : '🎵 Babak berikutnya…', bahaya: m === 'rebut' && hidup(me) && dudukDi(me) < 0, angka: `🪑 ${x()?.kursi.filter((k) => ! k[5]).length ?? 0}` }; },
        terima: (d) => {
            if (d.babak !== babak) { babak = d.babak; bangku.splice(0).forEach((b) => { A.scene.remove(b.g); b.m.geometry.dispose(); }); d.kursi.forEach((_, i) => bangku.push(buatKursi(i))); if (d.babak) A.hook.pesan(`Babak ${d.babak}: ${d.hidup.length} orang, ${d.kursi.length} kursi`, 'info'); }
            if (d.mode !== mode) { mode = d.mode; kuning = A.t + 1.5 + Math.random() * 3; }
        },
        kejadian: (k, p, _) => {
            if (k.j === 'merah') { kedip = 1; A.guncang(0.35); A.getar(60); if (hidup(me)) A.hook.pesan('MERAH! REBUT KURSI!', 'jelek'); }
            if (k.j === 'duduk') { A.sembur(16, p.x, 0.7, p.z, { warna: PESTA, kec: 2.6, naik: 4, berat: 9, umur: 1, besar: 0.16, pipih: true }); A.popup('Dapat!', '#2FAE66', p); }
            if (k.j === 'tendang') { const b = bangku[k.k]; p.sepak = 1; if (b) { b.guncang = 1; A.sembur(12, b.x, 0.2, b.z, { kec: 3, naik: 1.6 }); } A.popup('Tendang!', '#E8713B', p); if (Math.hypot(p.x - me.x, p.z - me.z) < 3) A.guncang(0.2); }
            if (k.j === 'gugur') { p.rebah = 1; A.popup('Nggak kebagian!', '#E8483F', p); A.sembur(14, p.x, 0.4, p.z, { kec: 2.4, naik: 1.4, besar: 0.3 }); A.hook.pesan(p === me ? 'Kamu nggak kebagian kursi 😭' : `${p.nama} nggak kebagian kursi! 😂`, p === me ? 'jelek' : 'info'); }
        },
        hias: (o, dt) => { o.rebah *= Math.exp(-dt * 0.9); o.sepak = Math.max(0, (o.sepak ?? 0) - dt * 3.5); if (o.sepak > 0) { o.kaki[1].position.z = 0.45 * o.sepak; o.kaki[1].position.y = 0.3 * o.sepak; o.g.rotation.x -= o.sepak * 0.25; } if (hidup(o)) o.titik = null; else o.muka.material.color.set('#A9A9B8'); },
        kamera: (potret) => (potret ? [C + (me.x - C) * 0.45, C + (me.z - C) * 0.25 + 0.6, 2.35] : [C, C - 0.9, 1.78]),
        bingkai: (dt) => {
            const m = x()?.mode, jam = A.kini(), putar = m === 'putar', tipu = putar && A.t > kuning && A.t < kuning + 0.45;
            if (putar && A.t > kuning + 0.6) kuning = A.t + 1.5 + Math.random() * 3.5; // lampu kuning cuma tipuan
            const nyala = { merah: m === 'rebut', kuning: tipu || (m === 'jeda' && babak > 0), hijau: putar && ! tipu };
            Object.entries(lampu).forEach(([n, l]) => l.material.color.copy(l.userData.w).multiplyScalar(nyala[n] ? 1 : 0.18));
            jalur.material.color.set(m === 'rebut' ? '#E8483F' : tipu ? '#FFD12E' : '#8E78D8');
            ubin.forEach((u, i) => u.material.color.set(m === 'rebut' ? (Math.floor(A.t * 8 + i) % 2 ? '#FF3B30' : '#FFFFFF') : PESTA[Math.floor(A.t * 3 + i) % 6]));
            kedip *= Math.exp(-dt * 4); A.langit.color.setRGB(1, 1 - kedip * 0.6, 1 - kedip * 0.6);
            tali.position.y += ((m === 'rebut' ? -1.1 : 0) - tali.position.y) * (1 - Math.exp(-dt * 14));
            bangku.forEach((b, i) => {
                const k = x()?.kursi[i]; if (! k) return;
                const [px, pz] = pos(k, jam), v = Math.hypot(px - b.x, pz - b.z) / dt, h = 1 - Math.exp(-dt * 25);
                b.x += (px - b.x) * h; b.z += (pz - b.z) * h; b.putar += k[5] ? 0 : Math.min(14, v * 2.4) * dt; b.guncang = (b.guncang ?? 0) * Math.exp(-dt * 6);
                b.g.position.set(b.x, (1 - membal((A.t - b.lahir) / 0.5)) * 5 + b.guncang * 0.25, b.z); b.g.rotation.y = b.putar; b.m.rotation.z = Math.sin(A.t * 30) * b.guncang * 0.3; b.m.scale.y = k[5] ? 0.92 : 1;
                if (v > 3 && Math.random() < dt * 20) A.sembur(1, b.x, 0.08, b.z, { kec: 0.6, naik: 0.6, umur: 0.4, besar: 0.17 });
            });
            const q = m === 'rebut' && hidup(me) && dudukDi(me) < 0 ? kosong() : null; sorot.visible = Boolean(q);
            if (q) { sorot.position.set(q.b.x, 0.06, q.b.z); sorot.material.color.set(q.j < 1.45 ? '#3DDC6A' : '#FFE14D'); sorot.scale.setScalar(1 + Math.sin(A.t * 9) * 0.1); }
        },
    };
}

// ================================================================ Rebut Galon
function galon(A) {
    const { me, cfg, orang, L, D } = A, T = { 1: { w: '#E8483F', m: '#FFD5CE' }, 2: { w: '#2F7DE1', m: '#D3E5FF' } }, sisi = ([x, z], t) => [t === 1 ? x : L - x, z];
    A.scene.background = new THREE.Color('#BFE8F5');
    A.lantai(-20, -20, L + 20, D + 20, -0.03, ['rumput', '#8CCB6E', '#6FB555'], 5);
    A.lantai(0, 0, L / 2, D, 0.005, ['karpet', '#F9C9C0', '#F1B4A9'], 4); A.lantai(L / 2, 0, L, D, 0.005, ['karpet', '#BFD8F8', '#A7C7F0'], 4);
    tembokLuar(A, '#FFF3E0', '#8F5C36');
    A.scene.add(A.rakit((r) => {
        for (let i = 0; i < 18; i++) r.k(0.16, 0.02, 0.6, i % 2 ? P : H, L / 2, 0.005, i + 0.5, 0.005);
        [1, 2].forEach((t) => {
            const [x, z] = sisi(cfg.rak, t), [kx, kz] = sisi(cfg.kurungan, t);
            r.k(1.0, 0.24, 3.4, '#A9713F', x, 0, z, 0.05).k(0.9, 0.05, 3.3, T[t].w, x, 0.23, z, 0.02);
            const bx = t === 1 ? 0.6 : L - 0.6; r.t(0.05, 0.06, 2.8, '#8F5C36', bx, 0, z).k(0.9, 0.55, 0.05, T[t].w, bx + 0.48, 2.15, z, 0.02);
            r.k(3.0, 0.06, 3.0, '#5B5E70', kx, 0, kz, 0.03);
            for (let i = 0; i < 9; i++) { const p = -1.5 + i * 0.375; r.t(0.035, 0.035, 1.3, '#AEB4C2', kx + p, 0, kz - 1.5).t(0.035, 0.035, 1.3, '#AEB4C2', kx - 1.5, 0, kz + p).t(0.035, 0.035, 1.3, '#AEB4C2', kx + 1.5, 0, kz + p).t(0.035, 0.035, 0.55, '#AEB4C2', kx + p, 0, kz + 1.5); }
            [[0, -1.5, 3.1, 0.1, 1.3], [-1.5, 0, 0.1, 3.1, 1.3], [1.5, 0, 0.1, 3.1, 1.3], [0, 1.5, 3.1, 0.1, 0.55]].forEach(([dx, dz, w, d, y]) => r.k(w, 0.08, d, T[t].w, kx + dx, y, kz + dz, 0.02));
        });
    }));
    [1, 2].forEach((t) => { const [x, z] = sisi(cfg.rak, t), m = A.datar(new THREE.RingGeometry(cfg.zona - 0.1, cfg.zona, 48), T[t].w, 0.8, 0.03); m.position.set(x, 0.03, z); });
    const buatGalon = () => A.rakit((r) => r.t(0.27, 0.27, 0.5, '#5CC1F2', 0, 0).t(0.28, 0.28, 0.04, '#3AA4DC', 0, 0.12).t(0.28, 0.28, 0.04, '#3AA4DC', 0, 0.32).t(0.1, 0.26, 0.14, '#7FD3F8', 0, 0.5).t(0.09, 0.09, 0.12, P, 0, 0.62).k(0.02, 0.2, 0.3, P, 0.265, 0.16, 0, 0.01));
    const benda = [];
    const kurung = (o) => (o.isi?.[0] ?? 0) > A.kini(), bawa = (o) => o.isi?.[1] === 1, nyelonong = (o) => (o.tim === 1 ? o.x > L / 2 : o.x < L / 2);
    Object.values(orang).forEach((o) => { o.bandul = A.rakit((r) => r.k(0.5, 0.12, 0.12, T[o.tim].w, 0, 0, 0, 0.05).b(0.09, P, 0, 0.12, 0)); A.scene.add(o.bandul); });
    const target = () => Object.values(orang).filter((o) => o.tim !== me.tim && ! kurung(o) && nyelonong(o) && Math.hypot(o.x - sisi(cfg.rak, me.tim)[0], o.z - cfg.rak[1]) > cfg.zona).map((o) => ({ o, j: Math.hypot(o.x - me.x, o.z - me.z) })).sort((a, b) => a.j - b.j)[0];
    const kawal = (o) => Object.values(orang).some((q) => q !== o && q.tim === o.tim && ! kurung(q) && Math.hypot(q.x - o.x, q.z - o.z) < 2.4);
    const sorot = A.datar(new THREE.RingGeometry(0.55, 0.7, 32), '#FFE14D', 0.95, 0.06);
    let ngebut = 0;
    return {
        latarPeta: '#F6E6DA',
        kecepatan: () => (! A.st?.mulai || A.st.tamat ? 0 : kurung(me) ? 2 : bawa(me) ? (kawal(me) ? 3.7 : 2.7) : A.t < ngebut ? 7 : 4.5),
        belok: (x, z) => { if (! bawa(me) || (! x && ! z)) return [x, z]; const a = Math.sin(A.t * 2.7) * (kawal(me) ? 0.2 : 0.55); return [x * Math.cos(a) - z * Math.sin(a), x * Math.sin(a) + z * Math.cos(a)]; },
        batas: (x, z) => {
            if (kurung(me)) { const [kx, kz] = sisi(cfg.kurungan, 3 - me.tim); return [jepit(x, kx - 1.1, kx + 1.1), jepit(z, kz - 1.1, kz + 1.1)]; }
            const [rx, rz] = sisi(cfg.rak, me.tim), j = Math.hypot(x - rx, z - rz);
            if (! bawa(me) && j < cfg.zona && j > 0.01) { x = rx + (x - rx) / j * cfg.zona; z = rz + (z - rz) / j * cfg.zona; }
            return [x, z];
        },
        tombol: () => { const q = target(), bisa = A.st?.mulai && ! kurung(me) && ! bawa(me); return [{ teks: kurung(me) ? 'Dikurung' : bawa(me) ? 'Bawa pulang!' : nyelonong(me) ? 'Cari galon!' : 'Tangkap!', ikon: '🫴', warna: '#FFD12E', aktif: bisa && ! nyelonong(me) && A.siap('tangkap') && q?.j < 2.2, sisa: 0, klik: () => { me.raih = 1; A.aksi('tangkap'); } }, { teks: 'Ngebut', ikon: '💨', warna: '#5CC1F2', aktif: bisa && A.siap('ngebut') && A.t > ngebut, sisa: A.sisa('ngebut'), klik: () => { ngebut = A.t + cfg.ngebut; A.aksi('ngebut'); } }]; },
        info: () => ({ kiri: kurung(me) ? `🔒 Dikurung ${Math.ceil(me.isi[0] - A.kini())} dtk` : bawa(me) ? (kawal(me) ? '🫂 Dikawal, lebih cepat!' : '🥴 Berat! Minta dikawal') : nyelonong(me) ? '⚠️ Di wilayah lawan' : '🛡️ Di wilayah sendiri', bahaya: nyelonong(me) && ! kurung(me), skor: A.st?.x.skor }),
        terima: (d) => d.galon.forEach((g, i) => { benda[i] ??= (() => { const m = buatGalon(); m.rotation.order = 'YXZ'; A.scene.add(m); return { m, x: g[1], z: g[2], y: 0.28 }; })(); benda[i].d = g; }),
        dipindah: (o) => A.sembur(14, o.x, 0.6, o.z, { kec: 2.4, naik: 2, besar: 0.35 }),
        kejadian: (k, p, o) => {
            const kita = p?.tim === me.tim;
            if (k.j === 'curi') { A.popup('Dapat galon!', T[p.tim].w, p); A.hook.pesan(p === me ? 'Bawa pulang galonnya! 🥴' : kita ? `${p.nama} bawa galon, kawal!` : `${p.nama} nyuri galon kita!`, kita ? 'bagus' : 'jelek'); }
            if (k.j === 'tangkap') { A.sembur(24, o.x, 0.8, o.z, { warna: ['#FFD666', P, '#FF9D92'], kec: 3.6, naik: 3 }); A.popup('KETANGKAP!', '#E8483F', p, 2.5); p.raih = 1; if (o === me) { A.guncang(0.45); A.getar([80, 40, 140]); A.hook.pesan(`Ketangkap ${p.nama}! Tunggu dibebasin teman 🔒`, 'jelek'); } else A.hook.pesan(`${p.nama} nangkep ${o.nama}! 🔒`, kita ? 'bagus' : 'info'); }
            if (k.j === 'luput') { p.raih = 1; A.popup('Luput', '#8A8FA3', p); }
            if (k.j === 'bebas') { A.sembur(20, p.x, 1, p.z, { warna: PESTA, kec: 3, naik: 4, berat: 8, pipih: true, besar: 0.17 }); A.hook.pesan(o ? `${o.nama} bebasin ${p.nama}! 🔓` : `${p.nama} bebas 🔓`, kita ? 'bagus' : 'info'); }
            if (k.j === 'balik') A.hook.pesan(k.t === me.tim ? 'Galon kita balik ke rak 👍' : 'Galon lawan balik ke rak', 'info');
            if (k.j === 'dapat') { const b = benda[k.k]; A.sembur(44, b.x, 1.2, b.z, { warna: PESTA, kec: 4, naik: 6, berat: 9, umur: 1.5, besar: 0.2, pipih: true }); A.popup('+1 galon!', T[p.tim].w, p, 2.6); A.guncang(0.2); A.hook.pesan(kita ? `+1 galon dari ${p.nama}! 🎉` : `${p.nama} dapat galon kita 😭`, kita ? 'bagus' : 'jelek'); }
        },
        hias: (o, dt) => {
            o.angkat = bawa(o); o.oleng += ((bawa(o) ? 1 : 0) - o.oleng) * (1 - Math.exp(-dt * 6)); o.raih = Math.max(0, (o.raih ?? 0) - dt * 3);
            if (o.raih > 0) { o.g.rotation.x += o.raih * 0.5; o.tgn.forEach((m) => m.position.set(m.userData.s * 0.15, 0.75, 0.5)); }
            o.bandul.position.set(o.kepala.x, o.kepala.y + 0.17, o.kepala.z - 0.28); o.bandul.rotation.set(-0.9, 0, 0); o.bandul.visible = ! bawa(o); // di atas foto, jangan nutupin wajah
            if (kurung(o)) { o.muka.material.color.set('#C5C7D6'); o.g.position.y += Math.abs(Math.sin(A.t * 5 + o.id)) * 0.06; } else o.muka.material.color.set('#FFFFFF');
        },
        bingkai: (dt) => {
            const dapat = { 1: 0, 2: 0 };
            benda.forEach((b, i) => {
                const [tim, gx, gz, pemegang, masuk, jatuh] = b.d, f = 1 - Math.exp(-dt * 16);
                let tx = gx, tz = gz, ty = 0.28, rz = 0;
                if (pemegang && orang[pemegang]) { const o = orang[pemegang]; const s = o.oleng * Math.sin(A.t * 5) * 0.28; tx = o.kepala.x - s * 0.9; tz = o.kepala.z - 0.3; ty = o.kepala.y + 0.3; rz = s * 1.6; if (Math.random() < dt * 6) A.sembur(1, tx, ty + 0.6, tz, { warna: ['#8FDCF5', '#BFEFFF'], kec: 1, naik: 1.6, berat: 7, umur: 0.6, besar: 0.12 }); }
                else if (masuk) { const t = 3 - tim, k = dapat[t]++; [tx, tz] = [t === 1 ? 1.35 : L - 1.35, cfg.rak[1] - 1 + k]; ty = 0.02; }
                else if (jatuh) { ty = 0.27; rz = Math.PI / 2; }
                b.x += (tx - b.x) * f; b.z += (tz - b.z) * f; b.y += (ty - b.y) * f; b.r = campur(b.r ?? 0, rz, f);
                b.m.position.set(b.x, b.y + (jatuh ? Math.abs(Math.sin(A.t * 6)) * 0.06 : 0), b.z); b.m.rotation.set(0, i, b.r); b.m.scale.setScalar(membal((A.t - 0.4 - i * 0.08) / 0.5));
            });
            const q = ! bawa(me) && ! kurung(me) && ! nyelonong(me) ? target() : null; sorot.visible = Boolean(q) && q.j < 6;
            if (q) { sorot.position.set(q.o.x, 0.06, q.o.z); sorot.material.color.set(q.j < 1.7 ? '#3DDC6A' : '#FFE14D'); sorot.scale.setScalar(1 + Math.sin(A.t * 9) * 0.1); }
        },
        peta: (g, s) => { g.fillStyle = T[1].m; g.fillRect(0, 0, L / 2 * s, D * s); g.fillStyle = T[2].m; g.fillRect(L / 2 * s, 0, L / 2 * s, D * s); [1, 2].forEach((t) => { const [x, z] = sisi(cfg.kurungan, t); g.fillStyle = '#8A8FA3'; g.fillRect((x - 1.5) * s, (z - 1.5) * s, 3 * s, 3 * s); }); benda.forEach((b) => { if (! b.d[4]) { g.fillStyle = '#0B84C6'; g.fillRect(b.x * s - 5, b.z * s - 5, 10, 10); } }); },
    };
}

export const GAME = { wabah, kursi, galon };
