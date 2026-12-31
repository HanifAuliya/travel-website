// Kurir Angker: dunia 3D, fisika barang, dan jaringan. Barang & gerobak yang kupegang dihitung di sini 60×/detik
// lalu dilaporkan; punya orang lain & hantu cuma digambar dari laporan server (Kurir.php).
import { longgar, santai } from './laju';
import * as THREE from 'three';
import { tekstur, lenganAtas, lenganBawah, paha, betis, panggang, Rakit, bubut, kapsul, PINGGUL, RINGAN } from './kapal3d';
import { hewanUntuk, warnaHewan, warnaPemain } from './hewan-aset';
import { BARANG, HANTU, WARNA, buat, gerobak, badanKurir, kepalaKurir, bangunan } from './kurir-aset';

const jepit = (v, a, b) => Math.max(a, Math.min(b, v)), putar = (a, b) => Math.atan2(Math.sin(a - b), Math.cos(a - b)), bulat = (v) => Math.round(v * 100) / 100;
const LANTAI_GEROBAK = 0.43;
export const JANGKAU = 2.7;

export function buatKurir3D(kanvas, cfg, S) {
    const induk = kanvas.parentElement, tenang = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const renderer = new THREE.WebGLRenderer({ canvas: kanvas, antialias: ! RINGAN, powerPreference: 'high-performance' });
    let rasio = Math.min(window.devicePixelRatio || 1, RINGAN ? 1.25 : 1.6); renderer.setPixelRatio(rasio);
    renderer.toneMapping = THREE.ACESFilmicToneMapping; renderer.toneMappingExposure = 1.35;
    renderer.shadowMap.enabled = ! RINGAN; renderer.shadowMap.type = THREE.PCFShadowMap;
    const scene = new THREE.Scene(), kamera = new THREE.PerspectiveCamera(72, 1, 0.05, 130); kamera.rotation.order = 'YXZ'; scene.add(kamera);
    const bahan = new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 0.6, metalness: 0.05 }), kilau = new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 0.28, metalness: 0.25, emissive: '#FFFFFF', emissiveIntensity: 0 });
    const { lampu } = bangunan(scene, cfg, bahan);
    scene.add(new THREE.HemisphereLight('#AFC3FF', '#5A4634', RINGAN ? 0.85 : 0.6));

    // Senter sendiri + dua senter teman terdekat + empat lampu ruangan terdekat (jumlah lampu tetap, biar shader nggak dibikin ulang)
    const senter = new THREE.SpotLight('#FFF1CF', 11, 22, 0.55, 0.6, 0.85); senter.position.set(0.18, -0.16, 0.05); senter.target.position.set(0, -0.05, -5); kamera.add(senter, senter.target);
    if (! RINGAN) { senter.castShadow = true; senter.shadow.mapSize.set(1024, 1024); senter.shadow.camera.near = 0.35; senter.shadow.bias = -0.0015; senter.shadow.normalBias = 0.03; }
    const senterTeman = Array.from({ length: RINGAN ? 1 : 2 }, () => { const l = new THREE.SpotLight('#FFE9BE', 0, 16, 0.5, 0.6, 0.9); scene.add(l, l.target); return l; });
    const titik = Array.from({ length: RINGAN ? 2 : 4 }, () => { const l = new THREE.PointLight('#FFB768', 0, 9, 1.4); scene.add(l); return l; }), apiHantu = new THREE.PointLight('#FF8A2E', 0, 9, 1.4); scene.add(apiHantu);

    const huruf = (c, n) => { c.font = `800 ${n}px "Baloo 2", system-ui, sans-serif`; c.textAlign = 'center'; c.textBaseline = 'middle'; };
    const pudar = tekstur(64, 64, (c) => { const g = c.createRadialGradient(32, 32, 0, 32, 32, 32); g.addColorStop(0, 'rgba(255,255,255,1)'); g.addColorStop(0.4, 'rgba(255,255,255,.45)'); g.addColorStop(1, 'rgba(255,255,255,0)'); c.fillStyle = g; c.fillRect(0, 0, 64, 64); });
    const gumpal = (warna, besar, op = 0.6) => { const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: pudar, color: warna, transparent: true, depthWrite: false, blending: THREE.AdditiveBlending, opacity: op, fog: false })); s.scale.setScalar(besar); return s; };

    // ---------------------------------------------------------------- tabrakan
    const kotak = [...cfg.tembok.map((k) => [...k, 9]), ...cfg.perabot.map((p) => [...p.slice(1, 6), (cfg.kolong ?? []).includes(p[0])])];
    /** Dorong lingkaran keluar dari semua kotak. Mengembalikan arah dorongan [nx, nz] atau null. */
    const dorong = (p, R, bawah = 0, mini = false) => {
        let nx = 0, nz = 0, kena = false;
        for (let k = 0; k < 2; k++) for (const [x1, z1, x2, z2, h, kolong] of kotak) {
            if (mini && kolong || bawah > h - 0.06 || p.x + R <= x1 || p.x - R >= x2 || p.z + R <= z1 || p.z - R >= z2) continue;
            const px = jepit(p.x, x1, x2), pz = jepit(p.z, z1, z2), dx = p.x - px, dz = p.z - pz, j = Math.hypot(dx, dz); let mx, mz, d;
            if (j >= R) continue;
            if (j > 0.0001) { mx = dx / j; mz = dz / j; d = R - j; }
            else { const q = [[p.x - x1, -1, 0], [x2 - p.x, 1, 0], [p.z - z1, 0, -1], [z2 - p.z, 0, 1]].sort((a, b) => a[0] - b[0])[0]; mx = q[1]; mz = q[2]; d = q[0] + R; }
            p.x += mx * d; p.z += mz * d; nx += mx; nz += mz; kena = true;
        }
        if (! kena) return null;
        const j = Math.hypot(nx, nz) || 1; return [nx / j, nz / j];
    };
    /** Garis dari a ke b kehalang tembok? */
    const terhalang = (ax, az, bx, bz) => cfg.tembok.some(([x1, z1, x2, z2]) => {
        let a = 0, b = 1; const dx = bx - ax, dz = bz - az;
        for (const [o, d, p, q] of [[ax, dx, x1, x2], [az, dz, z1, z2]]) { if (Math.abs(d) < 1e-6) { if (o < p || o > q) return false; continue; } const t1 = (p - o) / d, t2 = (q - o) / d; a = Math.max(a, Math.min(t1, t2)); b = Math.min(b, Math.max(t1, t2)); if (a > b) return false; }
        return true;
    });
    const alasDi = (x, z, y) => { let h = 0; for (const [x1, z1, x2, z2, t] of kotak) if (t < 2.5 && t > h && x > x1 && x < x2 && z > z1 && z < z2 && y >= t - 0.16) h = t; return h; };

    // ---------------------------------------------------------------- partikel & tulisan melayang
    const NP = RINGAN ? 90 : 220, partikel = Array.from({ length: NP }, () => ({ u: 0 })), gP = new THREE.InstancedMesh(new THREE.TetrahedronGeometry(0.05), new THREE.MeshBasicMaterial(), NP), mt = new THREE.Object3D(), wr = new THREE.Color(); gP.frustumCulled = false; scene.add(gP); let iP = 0;
    const sembur = (n, x, y, z, warna, kec = 2.5) => { for (let i = 0; i < (tenang ? n / 3 : n); i++) { const p = partikel[iP], a = Math.random() * 6.28, k = kec * (0.4 + Math.random()); Object.assign(p, { x, y, z, vx: Math.cos(a) * k, vz: Math.sin(a) * k, vy: Math.random() * kec * 1.2, u: 0.6 + Math.random() * 0.7, b: 0.5 + Math.random() }); gP.setColorAt(iP, wr.set(warna[i % warna.length])); iP = (iP + 1) % NP; } if (gP.instanceColor) gP.instanceColor.needsUpdate = true; };
    const tulisan = [];
    const melayang = (teks, warna, x, y, z, b = 0.75) => {
        const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: tekstur(384, 96, (c) => { huruf(c, 58); c.lineWidth = 12; c.lineJoin = 'round'; c.strokeStyle = '#14121C'; c.strokeText(teks, 192, 50, 370); c.fillStyle = warna; c.fillText(teks, 192, 50, 370); }), transparent: true, depthTest: false, fog: false }));
        s.position.set(x, y, z); s.userData = { u: 1.5, b }; s.renderOrder = 9; scene.add(s); tulisan.push(s);
    };

    // ---------------------------------------------------------------- barang
    const barang = [], sinar = gumpal('#FFE29A', 0.9, 0); scene.add(sinar);
    const buatBarang = (i, j, pemilik) => {
        const d = cfg.jenis[j] ?? ['Helm ' + (cfg.orang[pemilik]?.nama ?? 'teman'), '⛑️', 0.2, 0.4, 0.8, 0, 0, 0, 0], m = new THREE.Mesh(buat(`b-${j}`, BARANG[j]), kilau); m.castShadow = true; m.rotation.order = 'YXZ'; scene.add(m);
        const b = { i, j, m, nama: d[0], ikon: d[1], R: d[2], T: d[3], berat: d[4], rapuh: d[5], x: 0, y: 0, z: 0, a: 0, n: 0, p: 0, g: -1, buf: [], sim: null, ada: true, gx: 0, gz: 0 };
        if (j === 'helm') { b.pilar = gumpal('#7CFFB0', 1.1, 0.5); b.pilar.position.y = 0.35; m.add(b.pilar); }
        return (barang[i] = b);
    };
    const kereta = cfg.awal.g.map(() => { const m = new THREE.Mesh(gerobak(), bahan); m.castShadow = true; scene.add(m); return { m, x: 0, z: 0, a: 0, p: 0, buf: [] }; });
    const keDunia = (g, x, z) => [g.x + x * Math.cos(g.a) + z * Math.sin(g.a), g.z - x * Math.sin(g.a) + z * Math.cos(g.a)];
    const keGerobak = (g, x, z) => { const dx = x - g.x, dz = z - g.z; return [dx * Math.cos(g.a) - dz * Math.sin(g.a), dx * Math.sin(g.a) + dz * Math.cos(g.a)]; };

    // ---------------------------------------------------------------- lingkaran setor
    const zona = cfg.setor.map((q) => {
        const g = new THREE.Group(); g.position.set(q.x, 0, q.z); const Z = cfg.zona;
        const mt2 = new THREE.MeshBasicMaterial({ color: '#7CFFA8', transparent: true, opacity: 0.8, fog: false }), r = new Rakit();
        [-1, 1].forEach((s) => r.k(Z * 2, 0.03, 0.09, '#FFFFFF', 0, 0, s * Z, 0.01).k(0.09, 0.03, Z * 2, '#FFFFFF', s * Z, 0, 0, 0.01)); g.add(new THREE.Mesh(r.jadi(), mt2));
        const alas = new THREE.Mesh(new THREE.PlaneGeometry(Z * 2, Z * 2).rotateX(-Math.PI / 2), new THREE.MeshBasicMaterial({ color: '#7CFFA8', transparent: true, opacity: 0.12, depthWrite: false })); alas.position.y = 0.02; g.add(alas);
        const tiang = new THREE.Mesh(buat('tombol-setor', (t) => { t.k(0.34, 0.06, 0.34, '#2B2D3A', 0, 0, 0, 0.02).t(0.06, 0.09, 0.86, '#59606E', 0, 0.05).k(0.34, 0.07, 0.3, '#F5B700', 0, 0.9, 0, 0.03, [0.35, 0, 0]); }), bahan); tiang.position.set(Z + 0.35, 0, Z + 0.35); tiang.rotation.y = -0.8; g.add(tiang);
        const knop = new THREE.Mesh(new THREE.CylinderGeometry(0.09, 0.1, 0.06, 18), new THREE.MeshStandardMaterial({ color: '#E5484D', emissive: '#E5484D', emissiveIntensity: 0.4 })); knop.position.set(Z + 0.35, 1.0, Z + 0.35); g.add(knop);
        const c = document.createElement('canvas'); c.width = 512; c.height = 192; const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace;
        const papan = new THREE.Sprite(new THREE.SpriteMaterial({ map: t, transparent: true, fog: false, depthWrite: false })); papan.scale.set(2.3, 0.86, 1); papan.position.y = 2.15; g.add(papan); scene.add(g);
        return { ...q, g, mt2, alas, knop, c, t, papan, kunci: '' };
    });
    const lukisZona = (z, i, isi, beres) => {
        const aktif = i === S.k.ke, cukup = isi >= z.butuh, k = [isi, beres, aktif].join(); if (k === z.kunci) return; z.kunci = k;
        const w = beres ? '#8E93A6' : ! aktif ? '#FF9D92' : cukup ? '#7CFFA8' : '#FFD86B', c = z.c.getContext('2d'); c.clearRect(0, 0, 512, 192);
        c.fillStyle = 'rgba(16,14,24,.86)'; c.beginPath(); c.roundRect(6, 6, 500, 180, 34); c.fill(); c.strokeStyle = w; c.lineWidth = 7; c.stroke(); c.fillStyle = w; huruf(c, 58);
        c.fillText(beres ? '✓ Beres' : aktif ? `Rp ${isi} / ${z.butuh} jt` : '🔒 Titik ke-2', 256, 66, 470); huruf(c, 34); c.fillStyle = '#FFFFFF'; c.fillText(beres ? 'Barang sudah diangkut' : ! aktif ? 'Bereskan titik pertama dulu' : cukup ? 'Pencet tombolnya!' : 'Taruh barang di dalam kotak', 256, 134, 470); z.t.needsUpdate = true;
        z.mt2.color.set(w); z.alas.material.color.set(w); z.knop.material.color.set(cukup && aktif ? '#30E07A' : '#E5484D'); z.knop.material.emissive.set(cukup && aktif ? '#30E07A' : '#E5484D');
    };

    // ---------------------------------------------------------------- kurir lain
    const gWajah = new THREE.RingGeometry(0.001, 0.27, 28, 4), lw = gWajah.attributes.position; for (let i = 0; i < lw.count; i++) lw.setZ(i, Math.sqrt(0.36 ** 2 - lw.getX(i) ** 2 - lw.getY(i) ** 2) - 0.36); gWajah.computeVertexNormals();
    const kerucut = new THREE.ConeGeometry(0.9, 3.4, 20, 1, true); kerucut.translate(0, -1.7, 0); kerucut.rotateX(-Math.PI / 2);
    const tokoh = {}, nomor = Object.keys(cfg.orang).map(Number);
    nomor.forEach((id, urut) => {
        const o = cfg.orang[id], warna = warnaPemain(o, WARNA[urut % WARNA.length]), hewan = hewanUntuk(cfg.orang, id, warna), kulit = warnaHewan(hewan, warna); o.warna = warna; if (id === cfg.saya) return;
        const g = new THREE.Group(), bdn = new THREE.Group(), kpl = new THREE.Group(), m = (k, f, i) => { const q = new THREE.Mesh(buat(k, f), bahan); q.castShadow = true; i.add(q); return q; }, sendi = (i, x, y, z) => { const q = new THREE.Group(); q.position.set(x, y, z); i.add(q); return q; };
        m(`badan-${warna}${hewan}`, badanKurir(kulit, hewan), bdn); m(`kepala-${warna}${hewan}`, kepalaKurir(warna, hewan), kpl); g.add(kpl);
        const kaki = [-1, 1].map((s) => { const a = sendi(bdn, s * 0.125, -0.03, 0), b = sendi(a, 0, -0.23, 0); m(`ph-${kulit}`, paha(kulit), a); m(`bt-${kulit}`, betis(kulit), b); return [a, b]; });
        const tangan = [-1, 1].map((s) => { const a = sendi(bdn, s * 0.27, 0.37, 0), b = sendi(a, 0, -0.22, 0); m(`la-${kulit}`, lenganAtas(kulit), a); m(`lb-${kulit}`, lenganBawah(kulit), b); return [a, b, s]; });
        const lukis = (img) => (c) => { c.save(); c.beginPath(); c.arc(96, 96, 90, 0, 7); c.fillStyle = '#F2C29B'; c.fill(); c.clip(); if (img) { const s = Math.min(img.width, img.height); c.drawImage(img, (img.width - s) / 2, (img.height - s) / 2, s, s, 6, 6, 180, 180); } else { huruf(c, 110); c.fillText(o.emoji || '🙂', 96, 104); } c.restore(); };
        const tm = tekstur(192, 192, lukis()), wajah = new THREE.Mesh(gWajah, new THREE.MeshStandardMaterial({ map: tm, transparent: true, emissive: '#FFFFFF', emissiveMap: tm, emissiveIntensity: 0.35 })); wajah.position.set(0, -0.012, 0.335); wajah.scale.setScalar(1.07); kpl.add(wajah);
        if (o.foto) { const img = new Image(); img.onload = () => { const c = tm.image.getContext('2d'); c.clearRect(0, 0, 192, 192); lukis(img)(c); tm.needsUpdate = true; }; img.src = o.foto; }
        const label = new THREE.Sprite(new THREE.SpriteMaterial({ map: tekstur(384, 96, (c) => { huruf(c, 48); const w = Math.min(376, c.measureText(o.nama).width + 44); c.fillStyle = 'rgba(16,14,24,.8)'; c.beginPath(); c.roundRect(192 - w / 2, 12, w, 72, 36); c.fill(); c.fillStyle = warna; c.beginPath(); c.arc(192 - w / 2 + 6, 48, 9, 0, 7); c.fill(); c.fillStyle = '#FFF'; c.fillText(o.nama, 192, 50, 330); }), transparent: true, depthWrite: false, fog: false })); label.scale.set(1, 0.25, 1); label.position.y = 2.2; g.add(label);
        const sorot = new THREE.Mesh(kerucut, new THREE.MeshBasicMaterial({ color: '#FFE9BE', transparent: true, opacity: 0.07, depthWrite: false, side: THREE.DoubleSide, blending: THREE.AdditiveBlending })); sorot.position.set(0, 1.5, 0.2); sorot.rotation.y = Math.PI; g.add(sorot);
        bdn.position.y = PINGGUL; g.add(bdn); scene.add(g);
        tokoh[id] = { id, g, bdn, kpl, kaki, tangan, label, sorot, buf: [], telat: 0.25, tunda: 0.3, x: 0, z: 0, a: 0, pt: 0, y: 0, gn: 0, di: 0, gd: 0, jt: 1.2, tt: 1.2, gr: 0, jl: 0, langkah: Math.random() * 6, jongkok: 0, vj: 0, tj: new THREE.Vector3() };
    });
    const poseKurir = (q, dt, t) => {
        const jl = (q.jl += ((q.gr ? (q.gr === 2 ? 1 : q.gr === 3 ? 0.45 : 0.65) : 0) - q.jl) * (1 - Math.exp(-dt * 10))), tuju = q.diamJongkok ? 1 : 0;
        // Mengecil & membesar pakai pegas: mental-mental kayak jeli
        q.vj += ((tuju - q.jongkok) * 210 - q.vj * 13) * dt; q.jongkok = jepit(q.jongkok + q.vj * dt, -0.12, 1.14); const j = q.jongkok, jm = jepit(j, 0, 1), goyang = Math.sin(q.langkah);
        q.langkah += dt * (q.gr === 2 ? 13 : q.gr === 3 ? 15 : 9); const w = q.langkah, n = Math.sin(t * 2.2 + q.id), pegang = q.pg >= 0 || q.dr >= 0 || q.gn > 0; q.gd += ((q.di ? 1 : 0) - q.gd) * (1 - Math.exp(-dt * 9)); const gd = q.gd, ronta = Math.sin(t * 15 + q.id);
        q.bdn.position.y = PINGGUL - 0.05 * jl * Math.abs(Math.sin(w)) * (1 - jm) - j * 0.47 + jm * jl * Math.abs(goyang) * 0.035 + (1 - jl) * n * 0.006; q.bdn.rotation.set(0.12 * jl * (1 - jm), Math.sin(w) * 0.1 * jl, jm * jl * goyang * 0.24);
        q.bdn.scale.set(1 - j * 0.4, 1 - j * 0.74 + jm * n * 0.012, 1 - j * 0.4);
        q.kaki.forEach(([a, b], i) => { const f = w + i * Math.PI; a.rotation.x = -Math.sin(f) * 0.68 * jl * (1 - jm * 0.4) - jm * 1.4; b.rotation.x = Math.max(0.04, Math.cos(f)) * 1.05 * jl * (1 - jm) + jm * 0.1; if (gd > 0.01) a.rotation.x += (1.1 + (i ? ronta : -ronta) * 0.6) * gd; });
        q.tangan.forEach(([a, b, m], i) => { const f = w + i * Math.PI; if (pegang) { a.rotation.set(-1.25 + q.pt * -0.7, 0, m * 0.12); b.rotation.x = -0.3; } else { a.rotation.set(Math.sin(f) * 0.62 * jl + (i ? -0.5 : 0), 0, m * 0.25); b.rotation.x = -(0.28 + 0.62 * jl); } if (jm > 0.01) a.rotation.z += m * jm * (0.75 + Math.sin(w * 2 + i) * 0.35 * jl + n * 0.08); if (gd > 0.01) a.rotation.z += m * gd * (0.7 + (i ? ronta : -ronta) * 0.4); });
        // Kepala nggak ikut gepeng: besar sebelah badannya yang mungil, manggut-manggut sambil jalan
        q.bdn.updateMatrix(); q.kpl.position.set(0, 0.85, 0.01).applyMatrix4(q.bdn.matrix); q.kpl.scale.setScalar(1 - j * 0.5); q.kpl.rotation.set(-q.pt * 0.8 + q.bdn.rotation.x, q.bdn.rotation.y, -jm * jl * goyang * 0.3 + jm * (1 - jl) * Math.sin(t * 1.7 + q.id) * 0.1);
        q.g.rotation.x = Math.sin(t * 2.3 + q.id) * 0.1 * gd; q.g.rotation.z = Math.sin(t * 3.1 + q.id) * 0.2 * gd;
        q.label.position.y = 2.25 - jm * 1.12; q.sorot.position.y = 1.5 - jm * 1.22;
    };

    // ---------------------------------------------------------------- hantu
    const hantu = cfg.hantu.map((j, i) => {
        const B = HANTU[j], g = new THREE.Group(), isi = new THREE.Group(), m = (n, p, x = 0, y = 0, z = 0, s = 1) => { const q = new THREE.Group(), w = new THREE.Mesh(buat(`h-${j}-${n}`, B[n]), n === 'api' ? new THREE.MeshBasicMaterial({ vertexColors: true, fog: false }) : bahan); w.scale.x = s; w.castShadow = n !== 'api'; q.position.set(x, y, z); q.add(w); p.add(q); return q; };
        g.add(isi); scene.add(g); const h = { j, i, g, isi, x: 0, z: 0, a: 0, m: 'ronda', buf: [], w: i * 2 };
        h.badan = m('badan', isi);
        if (j === 'kuping') { h.telinga = [-1, 1].map((s) => m('telinga', isi, s * 0.3, 1.05, 0, s)); h.kaki = [-1, 1].map((s) => m('kaki', isi, s * 0.2, 0, 0)); }
        if (j === 'manekin') { h.kepala = m('kepala', isi, 0, 1.64, 0); h.lengan = [-1, 1].map((s) => m('lengan', isi, s * 0.24, 1.5, 0)); h.kaki = [-1, 1].map((s) => m('kaki', isi, s * 0.1, 0.88, 0)); }
        if (j === 'tuyul') { h.kepala = m('kepala', isi, 0, 0.58, 0); h.lengan = [-1, 1].map((s) => m('lengan', isi, s * 0.2, 0.52, 0)); h.kaki = [-1, 1].map((s) => m('kaki', isi, s * 0.09, 0.22, 0)); }
        if (j === 'lentera') { h.kepala = m('kepala', isi, 0, 1.82, 0); m('api', h.kepala); m('mata', h.kepala); h.nyala = gumpal('#FF9A3C', 1.7, 0.5); h.nyala.position.y = 0.21; h.kepala.add(h.nyala); h.lengan = [-1, 1].map((s) => m('lengan', isi, s * 0.24, 1.58, 0)); }
        h.bintang = gumpal('#FFF07A', 0.55, 0); h.bintang.position.y = { kuping: 1.6, manekin: 2.2, tuyul: 1.25, lentera: 2.6 }[j]; g.add(h.bintang);
        return h;
    });
    const poseHantu = (h, dt, t) => {
        const kejar = h.m === 'kejar' || h.m === 'kabur', pingsan = h.m === 'pingsan', jl = Math.min(1, (h.laju ?? 0) / 2), beku = h.m === 'beku';
        if (! pingsan && ! beku) h.w += dt * (4 + (h.laju ?? 0) * 2.6);
        const s = Math.sin(h.w), l = 1 - Math.exp(-dt * 8); h.isi.rotation.z += ((pingsan ? 0.35 + Math.sin(t * 5) * 0.06 : 0) - h.isi.rotation.z) * l; h.isi.rotation.x += ((pingsan ? 0.3 : kejar && h.j !== 'manekin' ? 0.22 : 0) - h.isi.rotation.x) * l;
        h.bintang.material.opacity = pingsan ? 0.6 + Math.sin(t * 9) * 0.3 : 0;
        if (h.j === 'kuping') { h.isi.position.y = Math.abs(s) * 0.09 * jl; h.badan.scale.set(1 + s * 0.02, 1 - s * 0.03, 1); h.telinga.forEach((q, i) => { const m = i ? 1 : -1; q.rotation.set(0, m * (kejar ? -0.5 : 0.1 + Math.sin(t * 1.7 + i) * 0.18), m * (kejar ? 0.5 : 0.12 + Math.sin(t * 2.3 + i * 2) * 0.13)); }); h.kaki.forEach((q, i) => { q.position.z = (i ? s : -s) * 0.2 * jl; q.position.y = Math.max(0, i ? Math.cos(h.w) : -Math.cos(h.w)) * 0.1 * jl; }); }
        else if (h.j === 'manekin') { h.lengan.forEach((q, i) => { q.rotation.x = kejar || beku && h.pernah ? -1.5 + (i ? s : -s) * 0.25 : i ? -0.9 : 0.05; q.rotation.z = (i ? 1 : -1) * (i && ! h.pernah ? 0.4 : 0.1); }); h.kaki.forEach((q, i) => (q.rotation.x = (i ? s : -s) * 0.6 * jl)); h.kepala.rotation.z = h.pernah ? 0.32 : 0.08; if (kejar) h.pernah = true; }
        else if (h.j === 'tuyul') { h.isi.position.y = Math.abs(s) * 0.07 * jl; h.kepala.rotation.z = Math.sin(t * 2.1 + h.i) * 0.12; h.kaki.forEach((q, i) => (q.rotation.x = (i ? s : -s) * 0.9 * jl)); h.lengan.forEach((q, i) => (q.rotation.x = h.bawa ? -2.8 : (i ? -s : s) * 0.8 * jl)); }
        else { h.isi.position.y = 0.12 + Math.sin(t * 1.6) * 0.07; h.badan.rotation.y = Math.sin(t * 0.9) * 0.06; h.kepala.rotation.z = Math.sin(t * 1.3) * 0.1; h.lengan.forEach((q, i) => { q.rotation.x += ((kejar ? -1.35 + (i ? s : -s) * 0.18 : -0.12 + Math.sin(t * 1.4 + i) * 0.08) - q.rotation.x) * l; q.rotation.z = (i ? 1 : -1) * 0.12; }); h.nyala.material.opacity = 0.45 + Math.sin(t * 11) * 0.07 + (kejar ? 0.25 : 0); }
    };

    // Tali cahaya dari tangan ke barang (semua orang), butiran kecil yang mengalir
    const NT = 14, tali = new THREE.InstancedMesh(new THREE.SphereGeometry(0.018, 6, 5), new THREE.MeshBasicMaterial({ fog: false }), NT * 8); tali.frustumCulled = false; scene.add(tali);

    // ---------------------------------------------------------------- tangan sendiri: senter
    const warnaku = cfg.orang[cfg.saya].warna, tanganku = new THREE.Group(), lenganku = (r) => {
        bubut(r, [[0, 0], [0.036, 0], [0.04, 0.03], [0.026, 0.07], [0.024, 0.2], [0, 0.2]], '#8B93AD'); r.t(0.033, 0.033, 0.006, '#FFF6D8', 0, -0.002, 0, undefined, 18).k(0.012, 0.03, 0.01, '#E5484D', 0, 0.1, 0.024, 0.004);
        r.b(0.036, '#F2C29B', 0, 0.145, -0.012, [1, 1.3, 0.9]); [0.112, 0.133, 0.154, 0.175].forEach((y) => kapsul(r, 0.0115, 0.034, '#F2C29B', 0.004, y, 0.024, [0, 0, Math.PI / 2])); bubut(r, [[0.03, 0.19], [0.046, 0.195], [0.05, 0.25], [0.04, 0.255]], '#F2F7C8'); bubut(r, [[0.038, 0.24], [0.05, 0.3], [0.062, 0.62]], warnaku);
    };
    const senterku = new THREE.Mesh(panggang(buat('senterku', lenganku)), new THREE.MeshBasicMaterial({ vertexColors: true, fog: false })); senterku.rotation.set(Math.PI / 2 + 0.12, 0, 0.12); senterku.position.set(0.3, -0.27, -0.55); tanganku.add(senterku); kamera.add(tanganku);

    const ukur = () => { const w = induk.clientWidth, h = induk.clientHeight; if (! w || ! h) return; renderer.setSize(w, h, false); kamera.aspect = w / h; kamera.fov = w < h ? 84 : 72; kamera.updateProjectionMatrix(); };
    const pengukur = new ResizeObserver(ukur); pengukur.observe(induk); ukur();

    // ---------------------------------------------------------------- jaringan
    const awal = cfg.awal.o[cfg.saya], me = (S.me = { x: awal[0], z: awal[1], a: awal[2] || 0, p: 0, vx: 0, vz: 0, g: 0, tinggi: 1.52, pg: -1, dr: -1, jarak: 1.7, tenaga: 1, lelah: false, mati: !! awal[9], jx: 0, jz: 0, y: awal[15] ?? 0, vy: 0, gn: 0, di: 0, tolak: 0, terbang: false });
    const beli = cfg.beli[cfg.saya] ?? {}, jangkau = JANGKAU + 0.7 * (beli.jangkau ?? 0), tenagaOrang = (id) => 1 + 0.5 * (cfg.beli[id]?.kuat ?? 0);
    S.k = cfg.awal; S.hud = {}; S.petaku = new Set(['2,0']); S.kereta = kereta; S.tokoh = tokoh;
    let beda, diJalan = 0, terakhir = 0, noKirim = 0, noTerima = 0, mati = false, tKirim, aksi = null, lontar = null, rusak = [], noKejadian = cfg.awal.kejadian.at(-1)?.n ?? 0, gagalBeruntun = 0;
    const kini = () => performance.now() / 1000 + (beda ?? 0);
    const terima = (k, n) => {
        S.k = k; const lok = kini();
        for (const [id, o] of Object.entries(k.o)) {
            if (Number(id) === cfg.saya) { if (me.mati && ! o[9]) { me.x = o[0]; me.z = o[1]; me.vx = me.vz = 0; S.bangkit?.(); } if (! me.mati && o[9]) { me.pg = me.dr = -1; me.tinggi = 1.7; S.tumbang?.(); } me.mati = !! o[9]; if (me.gn) { if (o[16] === me.gn) me.gnPasti = true; else if (me.gnPasti || lok - me.gnAt > 1.2) { S.pesan?.(`${cfg.orang[me.gn].nama} turun`, 'info', 1500); me.gn = 0; } } continue; }
            const q = tokoh[id]; if (! q) continue; const akhir = q.buf.at(-1);
            if (! akhir || o[6] > akhir.t || q.mati && ! o[9]) { if (q.mati && ! o[9]) q.buf = []; q.buf.push({ t: o[6], x: o[0], z: o[1], a: o[2], p: o[3], g: o[4], y: o[15] ?? 0 }); if (q.buf.length > 14) q.buf.shift(); if (o[6]) { const l = jepit(lok - o[6], 0.05, 0.8); q.telat += (l - q.telat) * (l > q.telat ? 0.4 : 0.12); } }
            q.mati = !! o[9]; q.kolong = !! o[14]; q.s = o[5]; q.pg = o[10]; q.dr = o[12]; q.tj.set(...o[11]); q.gn = o[16] ?? 0; if (q.gn) { q.jt = Math.hypot(o[11][0] - o[0], o[11][2] - o[1]); q.tt = o[11][1]; }
        }
        for (const q of Object.values(tokoh)) q.di = 0; let di = 0; for (const [id, o] of Object.entries(k.o)) { if (! o[16] || o[9]) continue; if (o[16] === cfg.saya) di = Number(id); else if (tokoh[o[16]] && Number(id) !== cfg.saya) tokoh[o[16]].di = Number(id); }
        if (di && lok < me.tolak) di = 0; if (di !== me.di) { if (di) { me.vy = 0; S.guncang?.(0.5); S.pesan?.(`${cfg.orang[di].nama} menggendong kamu!`, 'bagus'); } else me.vy = 0; me.di = di; }
        k.b.forEach((d, i) => {
            const b = barang[i] ?? buatBarang(i, cfg.barang[i] ?? 'helm', d ? d[7] : 0);
            if (! d) { if (b.ada) { b.ada = false; b.m.visible = false; b.sim = null; if (me.pg === i) me.pg = -1; } return; }
            b.n = d[4]; b.p = d[5]; const baru = b.g !== d[6];
            if (b.sim && b.p !== cfg.saya && lok - b.sim.sejak > 0.7) b.sim = null; // sudah dipegang orang lain
            if (b.sim) return;
            b.g = d[6]; if (baru || b.g >= 0) b.buf = [];
            if (b.g >= 0) { b.gx = d[0]; b.gz = d[2]; b.y = d[1]; b.a = d[3]; } else { b.buf.push({ t: n, x: d[0], y: d[1], z: d[2], a: d[3] }); if (b.buf.length > 8) b.buf.shift(); if (b.buf.length === 1) { b.x = d[0]; b.y = d[1]; b.z = d[2]; b.a = d[3]; } }
        });
        k.g.forEach((d, i) => { const g = kereta[i]; g.p = d[3]; if (me.dr === i && d[3] && d[3] !== cfg.saya) { me.dr = -1; S.pesan?.('Gerobaknya lagi didorong orang lain', 'info'); } if (me.dr !== i) { g.buf.push({ t: n, x: d[0], z: d[1], a: d[2] }); if (g.buf.length > 8) g.buf.shift(); } });
        k.h.forEach((d, i) => { const h = hantu[i]; h.m = d[3]; h.kejar = d[4]; h.buf.push({ t: n, x: d[0], z: d[1], a: d[2] }); if (h.buf.length > 10) h.buf.shift(); h.bawa = k.b.some((b) => b && b[5] === -1 - i); });
        k.s.forEach(([isi, beres], i) => lukisZona(zona[i], i, isi, beres));
        k.kejadian.filter((e) => e.n > noKejadian).forEach((e) => { noKejadian = e.n; kejadian(e); });
    };
    const kejadian = (e) => {
        if (e.j === 'lempar' && e.k === cfg.saya && ! me.mati) { me.di = 0; me.tolak = kini() + 0.8; [me.vx, me.vy, me.vz] = e.v; me.terbang = true; S.pesan?.('WUUUSSS!', 'bagus', 1200); }
        const d = e.b !== undefined && e.b >= 0 ? barang[e.b] : null;
        if (e.j === 'retak' || e.j === 'hancur') { melayang(`−Rp ${e.v} jt`, e.j === 'hancur' ? '#FF5A4E' : '#FFB03C', e.x, e.y + 0.7, e.z, e.j === 'hancur' ? 1.1 : 0.75); sembur(e.j === 'hancur' ? 46 : 12, e.x, e.y + 0.3, e.z, ['#F4ECDC', '#F2B632', '#BFE3E8'], e.j === 'hancur' ? 3.4 : 2); }
        if (e.j === 'setor') { sembur(90, e.x, 0.5, e.z, ['#7CFFA8', '#F2B632', '#FFFFFF'], 4.5); melayang(`+Rp ${e.v} jt`, '#7CFFA8', e.x, 1.7, e.z, 1.7); }
        if (e.j === 'garam') sembur(70, e.x, 0.8, e.z, ['#FFFFFF', '#DCEBFF'], 5); if (e.j === 'hantam') { sembur(26, e.x, 1.1, e.z, ['#FFF07A', '#FFFFFF'], 3.5); melayang('PLETAK!', '#FFF07A', e.x, 1.9, e.z, 1.2); }
        if (e.j === 'kena') sembur(16, e.x, 1.1, e.z, ['#FF5A4E'], 3); if (e.j === 'bangkit') sembur(50, e.x, 0.6, e.z, ['#7CFFB0', '#FFFFFF'], 3.5); if (e.j === 'kaget') melayang('HAH?!', '#B9D69C', e.x, 1.6, e.z);
        S.kejadian?.(e, d);
    };
    const kirim = async () => {
        const no = ++noKirim, q = { t: cfg.token, pg: me.pg, dr: me.dr, gn: me.gn }, R = rusak.splice(0, 6), A = aksi, L = lontar; aksi = lontar = null; if (L) q.lt = L; terakhir = performance.now(); diJalan++;
        if (! me.mati) Object.assign(q, { x: bulat(me.x), z: bulat(me.z), a: bulat(me.a), p: bulat(me.p), g: me.g, y: bulat(me.y), s: S.senter ? 1 : 0 });
        if (beda !== undefined) q.w = Math.round(kini() * 1000) / 1000;
        if (me.pg >= 0 || me.gn) q.tj = [me.tx, me.ty, me.tz].map(bulat);
        if (me.dr >= 0) { const g = kereta[me.dr]; q.gr = [g.x, g.z, g.a].map(bulat); }
        q.b = barang.filter((b) => b?.sim).map((b) => (b.g >= 0 ? [b.i, bulat(b.gx), bulat(b.y), bulat(b.gz), bulat(b.a), b.g, true] : [b.i, bulat(b.x), bulat(b.y), bulat(b.z), bulat(b.a), -1, !! b.sim.diam])).slice(0, 6);
        if (R.length) q.rusak = R; if (A) q.aksi = A;
        try {
            const t0 = performance.now(), r = await fetch(cfg.url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(q) }), t1 = performance.now();
            if (r.status === 403 || r.status === 404) { gagalBeruntun = 2; S.basi?.(); return; }
            if (! r.ok) throw new Error(r.status);
            const j = await r.json(), b = j.n - (t0 + t1) / 2000; beda = beda === undefined || Math.abs(b - beda) > 1 ? b : beda * 0.9 + b * 0.1; gagalBeruntun = 0; S.putus = false;
            // Barang yang sudah kutaruh & sudah dicatat server: selesai kuurus
            for (const [i] of q.b) { const s = barang[i]?.sim; if (s && me.pg !== i && (s.diam || barang[i].g >= 0) && no > (s.noDiam ??= noKirim)) barang[i].sim = null; }
            if (no > noTerima && ! mati) { noTerima = no; terima(j.k, j.n); }
        } catch { rusak = [...R, ...rusak].slice(0, 6); aksi ??= A; lontar ??= L; if (++gagalBeruntun > 4) S.putus = true; } finally { diJalan--; }
    };
    const jadwal = () => { if (mati) return; if (diJalan < 3 && performance.now() - terakhir >= longgar(Object.keys(cfg.orang).length) * (santai() ? 600 : gagalBeruntun ? 700 : me.g || me.pg >= 0 || me.dr >= 0 || me.gn || me.y > 0 ? (nomor.length > 5 ? 150 : 125) : 190)) kirim(); tKirim = setTimeout(jadwal, 30); };
    cfg.barang.forEach((j, i) => buatBarang(i, j, cfg.awal.b[i]?.[7])); terima(cfg.awal, 0);
    kereta.forEach((g) => Object.assign(g, g.buf[0])); hantu.forEach((h) => Object.assign(h, { x: h.buf[0].x, z: h.buf[0].z, a: h.buf[0].a }));
    jadwal();

    /** Posisi halus dari laporan bertanggal (t server), sedikit di masa lalu */
    const sisip = (o, jam, dt, kunci = ['x', 'z'], laju = 18) => {
        const b = o.buf; if (! b.length) return null; let i = b.length - 1; while (i > 0 && b[i].t > jam) i--;
        const p = b[i], q = b[i + 1] ?? p, f = q === p ? 0 : jepit((jam - p.t) / (q.t - p.t), 0, 1), h = 1 - Math.exp(-dt * laju); let d = 0;
        for (const k of kunci) { const v = p[k] + (q[k] - p[k]) * f; if (Math.abs(v - o[k]) > 5) o[k] = v; const l = o[k]; o[k] += (v - o[k]) * h; d += (o[k] - l) ** 2; }
        o.a += putar(p.a + putar(q.a, p.a) * f, o.a) * h; o.laju = (o.laju ?? 0) * 0.85 + (Math.sqrt(d) / Math.max(dt, 0.001)) * 0.15; return q;
    };

    // ---------------------------------------------------------------- pegang, lepas, lempar
    const mata = new THREE.Vector3(), arah = new THREE.Vector3(), v1 = new THREE.Vector3(), v2 = new THREE.Vector3(), v3 = new THREE.Vector3();
    const cari = () => {
        let pilih = null, skor = 9;
        for (const b of barang) {
            if (! b.ada || b.p < 0) continue; v1.set(b.x, b.y + b.T / 2, b.z).sub(mata); const maju = v1.dot(arah), j = v1.length(); if (j > jangkau + b.R || maju < 0) continue;
            const samping = Math.sqrt(Math.max(0, j * j - maju * maju)), lebar = Math.max(b.R, b.T / 2) + 0.16 + j * 0.03; if (samping > lebar || samping / lebar + j * 0.12 > skor || terhalang(mata.x, mata.z, b.x, b.z)) continue; pilih = b; skor = samping / lebar + j * 0.12;
        }
        // Teman yang lagi mini juga bisa dipegang (kalau aku sendiri nggak mini)
        if (! S.input.jongkok) for (const q of Object.values(tokoh)) {
            if (! q.diamJongkok || q.di || q.mati || ! q.g.visible || q.lontar) continue; v1.set(q.x, q.y + 0.4, q.z).sub(mata); const maju = v1.dot(arah), j = v1.length(); if (j > jangkau + 0.2 || maju < 0) continue;
            const s = Math.sqrt(Math.max(0, j * j - maju * maju)) / (0.52 + j * 0.03); if (s > 1 || s + j * 0.12 > skor || terhalang(mata.x, mata.z, q.x, q.z)) continue; pilih = { orang: q, nama: cfg.orang[q.id].nama, ikon: '🐭', x: q.x, y: q.y, z: q.z, R: 0.3, T: 0.8, berat: 1 }; skor = s + j * 0.12;
        }
        return pilih;
    };
    /** Tempat teman yang digendong: di depan penggendongnya, nggak boleh nembus tembok */
    const gendongan = (x, z, a, r, ty) => {
        const y = jepit(ty - 0.42, 0.02, cfg.tinggi - 0.9); for (const f of [1, 0.85, 0.7, 0.55, 0.4, 0.25]) { const p = { x: x - Math.sin(a) * r * f, z: z - Math.cos(a) * r * f }; if (terhalang(x, z, p.x, p.z)) continue; dorong(p, 0.2, y); if (! terhalang(x, z, p.x, p.z)) return [p.x, y, p.z]; }
        return [x, y, z];
    };
    const lepasTeman = (lempar) => {
        const q = tokoh[me.gn]; me.gn = 0; if (! q) return; q.lontar = { vx: 0, vy: 0, vz: 0, u: 0.5 };
        if (lempar) { const k = 6.5, v = [arah.x * k + me.vx, jepit(arah.y * k + 2.8, -4, 8), arah.z * k + me.vz]; lontar = [q.id, ...v.map(bulat)]; Object.assign(q.lontar, { vx: v[0], vy: v[1], vz: v[2], u: 0.75 }); }
        kirim();
    };
    const lepas = (lempar) => {
        const b = barang[me.pg]; me.pg = -1; if (! b?.sim) return; b.sim.diam = false; b.sim.noDiam = undefined;
        if (lempar) { const k = 7.5 / Math.sqrt(Math.max(0.6, b.berat)) * Math.min(1, tenagaOrang(cfg.saya) / (b.berat / 1.8)); b.sim.vx = arah.x * k + me.vx; b.sim.vy = arah.y * k + 1.6; b.sim.vz = arah.z * k + me.vz; b.sim.lempar = true; }
    };
    const kontrol = {
        pegang() { if (me.mati || S.k.tamat) return false; if (me.gn) { lepasTeman(false); return false; } if (me.pg >= 0) { lepas(false); return false; } if (me.dr >= 0) return false; const b = cari(); if (! b) return false; if (b.orang) { const q = b.orang; me.gn = q.id; me.gnAt = kini(); me.gnPasti = false; me.jarak = 1.35; q.vj += 5; sembur(14, q.x, q.y + 0.4, q.z, ['#FFFFFF', '#FFE29A', cfg.orang[q.id].warna], 2); kirim(); return true; } me.pg = b.i; me.jarak = jepit(Math.hypot(b.x - mata.x, b.y + b.T / 2 - mata.y, b.z - mata.z), 1.1, jangkau - 0.2); if (! b.p || b.p === cfg.saya) ambilAlih(b); return true; },
        lepas: () => (me.gn ? lepasTeman(false) : me.pg >= 0 && lepas(false)), lempar: () => (me.gn ? lepasTeman(true) : me.pg >= 0 && lepas(true)), jarak: (d) => (me.jarak = jepit(me.jarak + d, 0.9, jangkau)),
        /** Cukup ruang buat balik besar? (nggak lagi di kolong) */
        bisaBesar: () => me.di || me.y > 0.3 || ! kotak.some(([x1, z1, x2, z2, , kolong]) => kolong && me.x > x1 && me.x < x2 && me.z > z1 && me.z < z2),
        kerja() { if (me.mati) return; if (me.dr >= 0) { me.dr = -1; return; } const s = sekitar(); if (s === 'setor') aksi = 'setor'; else if (typeof s === 'number') { if (me.gn) lepasTeman(false); if (me.pg >= 0) lepas(false); me.dr = s; const g = kereta[s]; g.buf = []; } },
        garam() { if (! me.mati && S.k.o[cfg.saya][13] > 0) aksi = 'garam'; },
    };
    const ambilAlih = (b) => { if (b.g >= 0) b.g = -1; b.buf = []; b.sim = { vx: 0, vy: 0, vz: 0, va: 0, sejak: kini(), jeda: 0 }; };
    /** Yang bisa dikerjakan dengan E di sini: 'setor', nomor gerobak, atau null */
    const sekitar = () => {
        const z = zona[S.k.ke]; if (z && S.k.s[S.k.ke][0] >= z.butuh && Math.hypot(me.x - z.x, me.z - z.z) < 3.8) return 'setor';
        let p = null, j = 1.9; kereta.forEach((g, i) => { const [x, y] = keDunia(g, 0, 0.6), d = Math.hypot(me.x - x, me.z - y); if (! g.p && d < j && ! terhalang(me.x, me.z, g.x, g.z)) { p = i; j = d; } }); return p;
    };

    const bentur = (b, k, minimal) => { // k = kecepatan tabrakan
        const s = b.sim, t = kini(); if (k < minimal || t < s.jeda) return; s.jeda = t + 0.35; rusak.push([b.i, Math.round(Math.min(0.75, (k - minimal + 0.25) * 0.055 * b.rapuh) * 1000) / 1000, bulat(k)]); S.ribut = 1;
    };
    const fisika = (b, dt) => {
        const s = b.sim, punyaku = me.pg === b.i; if (b.g >= 0 || s.diam) return;
        let tx = 0, ty = 0, tz = 0, n = 0, kuat = 0; if (punyaku) { tx = me.tx; ty = me.ty; tz = me.tz; n = 1; kuat = tenagaOrang(cfg.saya); }
        for (const q of Object.values(tokoh)) if (q.pg === b.i && ! q.mati) { tx += q.tj.x; ty += q.tj.y; tz += q.tj.z; n++; kuat += tenagaOrang(q.id); }
        const cukup = kuat / (b.berat / 1.8); b.cukup = n ? cukup : 1;
        if (n) {
            const l = Math.min(1, cukup), dx = tx / n - b.x, dy = ty / n - b.T / 2 - b.y, dz = tz / n - b.z, maks = cukup < 1 ? 1.1 * l : 7 / Math.max(1, Math.sqrt(b.berat) * 0.8), f = 1 - Math.exp(-dt * (cukup < 1 ? 4 : 13 / Math.max(1, b.berat * 0.55))), j = Math.hypot(dx, dy, dz) || 1, k = Math.min(maks, j * 9) / j;
            s.vx += (dx * k - s.vx) * f; s.vz += (dz * k - s.vz) * f; if (cukup < 1) s.vy -= 9.8 * dt; else s.vy += (dy * k - s.vy) * f; if (punyaku) b.a += putar(me.a + (s.putar ??= putar(b.a, me.a)), b.a) * f * 0.6;
        } else { s.vy -= 9.8 * dt; const g = b.y < 0.02 || s.napak ? Math.exp(-dt * 6) : 1; s.vx *= g; s.vz *= g; }
        b.x += s.vx * dt; b.z += s.vz * dt; b.y += s.vy * dt; if (b.y + b.T > cfg.tinggi) { b.y = cfg.tinggi - b.T; s.vy = Math.min(0, s.vy); }
        const nm = dorong(b, b.R, b.y);
        if (nm) { const vn = s.vx * nm[0] + s.vz * nm[1]; if (vn < 0) { bentur(b, -vn, 2.4); const r = n ? 1 : 1.35; s.vx -= nm[0] * vn * r; s.vz -= nm[1] * vn * r; } }
        if (s.lempar) for (const h of hantu) if (h.m !== 'pingsan' && Math.hypot(h.x - b.x, h.z - b.z) < 0.75 && Math.hypot(s.vx, s.vz) > 3.5) { rusak.push([b.i, 0.05, Math.max(4.5, bulat(Math.hypot(s.vx, s.vz)))]); s.vx *= -0.3; s.vz *= -0.3; s.lempar = false; }
        // Mendarat di gerobak: aman, langsung nempel
        if (! n && s.vy <= 0 && b.j) for (const [i, g] of kereta.entries()) {
            const [x, z] = keGerobak(g, b.x, b.z); if (Math.abs(x) > 0.52 || Math.abs(z) > 0.72 || b.y > 1.2) continue;
            let y = LANTAI_GEROBAK; const X = jepit(x, -0.46 + b.R, 0.46 - b.R), Z = jepit(z, -0.64 + b.R, 0.64 - b.R); for (const q of barang) if (q !== b && q.ada && q.g === i && Math.hypot(q.gx - X, q.gz - Z) < (q.R + b.R) * 0.75) y = Math.max(y, q.y + q.T * 0.92);
            if (b.y > y + 0.02 && b.y + s.vy * dt > y) continue; b.g = i; b.gx = X; b.gz = Z; b.y = Math.min(y, 1.5); b.a = b.a - g.a; s.diam = true; S.taruh?.(); return;
        }
        const alas = alasDi(b.x, b.z, b.y - s.vy * dt + 0.02); s.napak = false;
        if (b.y <= alas) { b.y = alas; s.napak = true; if (s.vy < 0) { bentur(b, -s.vy, 2.7); s.vy = ! n && s.vy < -2 ? -s.vy * 0.22 : 0; } if (! n && Math.hypot(s.vx, s.vz) < 0.12 && Math.abs(s.vy) < 0.3) { s.diam = true; s.lempar = false; } }
    };

    // ---------------------------------------------------------------- putaran gambar
    let t = 0, lalu = performance.now(), raf, goyang = 0, guncang = 0, lambat = 0, hitung = 0, tHud = 0; S.guncang = (n) => (guncang = n);
    const langkah = (dt) => {
        const I = S.input, diam = S.k.tamat || S.berhenti; let ix = diam ? 0 : I.x, iy = diam ? 0 : I.y; const p = Math.hypot(ix, iy); if (p > 1) { ix /= p; iy /= p; }
        const s = Math.sin(me.a), c = Math.cos(me.a), maju = -iy, dx = ix * c - maju * s, dz = -ix * s - maju * c, berat = me.pg >= 0 && barang[me.pg]?.berat > 2 ? 0.62 : 1;
        if (me.mati) { me.x = jepit(me.x + dx * 5 * dt, -6, 40); me.z = jepit(me.z + dz * 5 * dt, -46, 6); me.g = me.y = me.vy = me.gn = me.di = 0; return; }
        if (me.gn && I.jongkok) lepasTeman(false);
        if (me.di) { // digendong: ikut tangan yang gendong, kecuali aku membesar
            const q = tokoh[me.di]; if (! I.jongkok || ! q) { me.di = 0; me.tolak = kini() + 1; me.vy = 1.2; } else { const [x, y, z] = gendongan(q.x, q.z, q.a, Math.min(q.jt, 1.7), q.tt), f = 1 - Math.exp(-dt * 13); me.vx = (x - me.x) * 13; me.vz = (z - me.z) * 13; me.x += (x - me.x) * f; me.z += (z - me.z) * f; me.y += (y - me.y) * f; me.vy = 0; me.g = 3; me.laju = 0; return; }
        }
        const lantai = alasDi(me.x, me.z, me.y); if (me.y > lantai + 0.001 || me.vy > 0) {
            me.vy -= 11 * dt; me.y += me.vy * dt; if (me.y > cfg.tinggi - 0.8) { me.y = cfg.tinggi - 0.8; me.vy = Math.min(0, me.vy); }
            if (me.y <= lantai) { me.y = lantai; if (me.vy < -2.6) { sembur(10, me.x, me.y + 0.1, me.z, ['#FFFFFF', '#CFC6EA'], 1.6); S.guncang?.(0.5); } me.vy = me.terbang && me.vy < -2.6 ? -me.vy * 0.4 : 0; if (! me.vy) me.terbang = false; }
        } else { me.y = lantai; me.terbang = false; }
        const jongkok = I.jongkok, lari = I.lari && p > 0.3 && ! jongkok && ! me.lelah; me.tenaga = jepit(me.tenaga + (lari ? -dt / (5 * (1 + 0.4 * (beli.lari ?? 0))) : dt / (p > 0.2 ? 7 : 4)), 0, 1); if (me.tenaga <= 0) me.lelah = true; if (me.tenaga > 0.3) me.lelah = false;
        const v = (jongkok ? 1.7 : lari ? 4.5 : 2.7) * berat * (me.dr >= 0 ? 0.82 : me.gn ? 0.92 : 1), h = 1 - Math.exp(-dt * (me.terbang ? 0.6 : 13)); me.vx += (dx * v - me.vx) * h; me.vz += (dz * v - me.vz) * h; me.x += me.vx * dt; me.z += me.vz * dt; const nm = dorong(me, jongkok ? 0.2 : 0.3, me.y, jongkok); if (nm) { const vn = me.vx * nm[0] + me.vz * nm[1], r = me.terbang ? 1.5 : 1; if (vn < 0) { me.vx -= nm[0] * vn * r; me.vz -= nm[1] * vn * r; } }
        const laju = Math.hypot(me.vx, me.vz); me.g = laju < 0.35 ? (jongkok ? 3 : 0) : jongkok ? 3 : lari ? 2 : 1; me.laju = laju;
        if (me.dr >= 0) { // gerobak ditarik ikut arah pandang, agak telat biar berasa berat
            const g = kereta[me.dr], d = jepit(putar(me.a, g.a), -2.4 * dt, 2.4 * dt); g.a += d; const X = me.x - Math.sin(g.a) * 1.4, Z = me.z - Math.cos(g.a) * 1.4, C = { x: X, z: Z };
            for (const o of [-0.38, 0.38]) { const q = { x: C.x + Math.sin(g.a) * o, z: C.z + Math.cos(g.a) * o }, ax = q.x, az = q.z; if (dorong(q, 0.5)) { C.x += q.x - ax; C.z += q.z - az; } }
            me.x += C.x - X; me.z += C.z - Z; dorong(me, 0.3); const f = 1 - Math.exp(-dt * 16); g.x += (C.x - g.x) * f; g.z += (C.z - g.z) * f; if (Math.hypot(g.x - me.x, g.z - me.z) > 2.6) me.dr = -1;
        }
    };
    const putaran = () => {
        if (mati) return; raf = requestAnimationFrame(putaran); const sk = performance.now(), asli = Math.min(0.25, (sk - lalu) / 1000), dt = Math.min(asli, 0.05); lalu = sk; t += dt;
        for (let sisa = dt; sisa > 0.0001; sisa -= 0.0167) langkah(Math.min(sisa, 0.0167));
        // Kamera
        const jongkok = S.input.jongkok && ! me.mati; me.tinggi += ((me.mati ? 1.9 : jongkok ? 0.33 : 1.52) - me.tinggi) * (1 - Math.exp(-dt * 11)); goyang += dt * (me.laju ?? 0) * 2.9; guncang = Math.max(0, guncang - dt * 2.4); const jl = tenang || me.mati ? 0 : jepit((me.laju ?? 0) / 4.5, 0, 1), gc = tenang ? 0 : guncang * guncang * 0.09;
        kamera.position.set(me.x + (Math.random() - 0.5) * gc, me.tinggi + me.y + Math.sin(goyang * 2) * (jongkok ? 0.014 : 0.026) * jl + (Math.random() - 0.5) * gc, me.z + (Math.random() - 0.5) * gc); kamera.rotation.set(me.p, me.a, Math.cos(goyang) * (jongkok ? 0.045 : 0.005) * jl + (me.di && ! tenang ? Math.sin(t * 3.1) * 0.06 : 0));
        if (jongkok !== !! me.mini) { me.mini = jongkok; if (! me.mati) sembur(12, me.x - Math.sin(me.a) * 0.6, 0.25, me.z - Math.cos(me.a) * 0.6, ['#FFFFFF', '#FFE29A'], 1.6); } kamera.updateMatrixWorld(); mata.copy(kamera.position); kamera.getWorldDirection(arah);
        tanganku.position.set(Math.cos(goyang) * 0.014 * jl, Math.sin(goyang * 2) * 0.012 * jl + (me.pg >= 0 || me.dr >= 0 || me.gn ? -0.05 : 0), 0); tanganku.visible = ! me.mati;
        senter.intensity = S.senter && ! me.mati ? 11 * (Math.sin(t * 31) * Math.sin(t * 7.3) > 0.93 ? 0.7 : 1) : 0;
        me.tx = mata.x + arah.x * me.jarak; me.ty = jepit(mata.y + arah.y * me.jarak, 0.1, 2.6); me.tz = mata.z + arah.z * me.jarak;

        const jam = kini();
        // Barang: punyaku dihitung, sisanya dihaluskan
        for (const g of kereta) { if (kereta[me.dr] !== g) sisip(g, jam - 0.24, dt); g.m.position.set(g.x, 0, g.z); g.m.rotation.y = g.a; }
        for (const b of barang) {
            if (! b.ada) continue;
            if (b.p === cfg.saya && ! b.sim && me.pg === b.i) ambilAlih(b);
            if (me.pg === b.i && ! b.sim && ! b.p) ambilAlih(b);
            if (b.sim) for (let sisa = dt; sisa > 0.0001 && b.sim && b.g < 0; sisa -= 0.0125) fisika(b, Math.min(sisa, 0.0125)); else if (b.g < 0) sisip(b, jam - 0.24, dt, ['x', 'y', 'z']);
            let a = b.a; if (b.g >= 0) { const g = kereta[b.g]; [b.x, b.z] = keDunia(g, b.gx, b.gz); a += g.a; }
            b.m.position.set(b.x, b.y, b.z); const q = b.sim && me.pg === b.i ? b.sim : null; b.m.rotation.set(q ? jepit((q.vz * Math.cos(a) + q.vx * Math.sin(a)) * 0.05, -0.35, 0.35) : 0, a, q ? jepit(-(q.vx * Math.cos(a) - q.vz * Math.sin(a)) * 0.05, -0.35, 0.35) : 0); b.m.castShadow = me.pg !== b.i;
            if (b.pilar) b.pilar.material.opacity = 0.4 + Math.sin(t * 3) * 0.2;
        }
        if (me.pg >= 0) { const b = barang[me.pg]; if (Math.hypot(b.x - mata.x, b.z - mata.z) > jangkau + 1.4) { S.pesan?.('Kelepas! Kejauhan', 'jelek'); lepas(false); } }
        // Orang
        for (const q of Object.values(tokoh)) {
            q.tunda += jepit(jepit(q.telat + 0.05, 0.12, 0.7) - q.tunda, -0.25 * dt, 0.4 * dt); const L = q.lontar, u = sisip(q, jam - q.tunda, dt, L ? [] : ['x', 'z', 'y']); q.g.visible = ! q.mati && ! cfg.orang[q.id].keluar; if (! u) continue; if (! L && (u.g === 1 || u.g === 2)) dorong(q, 0.24, q.y, true); q.pt += (u.p - q.pt) * 0.2; q.gr = u.g === 3 ? ((q.laju ?? 0) > 0.3 ? 3 : 0) : u.g; if (q.diamJongkok !== undefined && q.diamJongkok !== (u.g === 3)) sembur(12, q.x, 0.3, q.z, ['#FFFFFF', '#FFE29A', cfg.orang[q.id].warna], 1.8); q.diamJongkok = u.g === 3;
            if (L) { // baru kulepas / kulempar: tebak dulu lintasannya sampai laporannya datang
                L.vy -= 11 * dt; q.x += L.vx * dt; q.z += L.vz * dt; q.y += L.vy * dt; const nm = dorong(q, 0.2, q.y, true), al = alasDi(q.x, q.z, q.y - L.vy * dt); if (nm) { const vn = L.vx * nm[0] + L.vz * nm[1]; if (vn < 0) { L.vx -= nm[0] * vn * 1.5; L.vz -= nm[1] * vn * 1.5; } } if (q.y < al) { q.y = al; L.vy = L.vy < -2.6 ? -L.vy * 0.4 : 0; } if ((L.u -= dt) <= 0) q.lontar = null;
            }
            const gen = me.gn === q.id ? cfg.saya : q.di; if (gen) {
                q.di = gen; const c = tokoh[gen], p = gen === cfg.saya ? gendongan(me.x, me.z, me.a, Math.min(Math.hypot(me.tx - me.x, me.tz - me.z), 1.6), me.ty) : c && gendongan(c.x, c.z, c.a, Math.min(c.jt, 1.7), c.tt), f = 1 - Math.exp(-dt * 16); if (p) { q.x += (p[0] - q.x) * f; q.y += (p[1] - q.y) * f; q.z += (p[2] - q.z) * f; }
            }
            q.ringkuk = (q.ringkuk ?? 1) + ((q.kolong ? 0.74 : 1) - (q.ringkuk ?? 1)) * (1 - Math.exp(-dt * 9)); q.g.scale.setScalar(q.ringkuk); q.label.visible = me.gn !== q.id; q.g.position.set(q.x, q.y, q.z); q.g.rotation.y = q.a + Math.PI; q.sorot.visible = !! q.s; q.sorot.material.opacity = 0.05 * jepit((Math.hypot(q.x - me.x, q.z - me.z) - 2.5) / 3, 0, 1); q.sorot.rotation.x = q.pt; poseKurir(q, dt, t); const sl = `${Math.round(q.x / cfg.K)},${Math.round(q.z / cfg.K)}`; if (cfg.sel[sl] && ! q.mati) S.petaku.add(sl);
        }
        const dekatku = `${Math.round(me.x / cfg.K)},${Math.round(me.z / cfg.K)}`; if (cfg.sel[dekatku] && ! me.mati) S.petaku.add(dekatku);
        const teman = Object.values(tokoh).filter((q) => q.g.visible && q.s).sort((a, b) => Math.hypot(a.x - me.x, a.z - me.z) - Math.hypot(b.x - me.x, b.z - me.z)); senterTeman.forEach((l, i) => { const q = teman[i]; l.intensity = q ? 6 : 0; if (! q) return; const s = Math.sin(q.a), c = Math.cos(q.a); const ty = q.y + (q.diamJongkok ? 0.32 : 1.45); l.position.set(q.x - s * 0.35, ty, q.z - c * 0.35); l.target.position.set(q.x - s * 5, ty + Math.tan(q.pt) * 5, q.z - c * 5); });
        // Tali cahaya
        let it = 0; const seutas = (ax, ay, az, b, w) => { v1.set(ax, ay, az); v2.set(b.x, b.y + b.T / 2, b.z); v3.copy(v1).lerp(v2, 0.5); v3.y -= 0.22; for (let i = 0; i < NT; i++) { const f = ((i + t * 5) % NT) / NT, g = 1 - f; mt.position.set(0, 0, 0).addScaledVector(v1, g * g).addScaledVector(v3, 2 * g * f).addScaledVector(v2, f * f); mt.scale.setScalar(0.5 + Math.sin(f * Math.PI) * 0.7); mt.rotation.set(0, 0, 0); mt.updateMatrix(); tali.setMatrixAt(it, mt.matrix); tali.setColorAt(it++, wr.set(w)); } };
        if (me.pg >= 0) { v1.set(0.24, -0.25, -0.65).applyMatrix4(kamera.matrixWorld); seutas(v1.x, v1.y, v1.z, barang[me.pg], warnaku); } for (const q of Object.values(tokoh)) if (q.g.visible && q.pg >= 0 && barang[q.pg]?.ada) seutas(q.x - Math.sin(q.a) * 0.4, q.diamJongkok ? 0.22 : 1.15, q.z - Math.cos(q.a) * 0.4, barang[q.pg], cfg.orang[q.id].warna);
        const badan = (q) => ({ x: q.x, y: q.y, z: q.z, T: 0.7 }); if (me.gn && tokoh[me.gn]) { v1.set(0.24, -0.25, -0.65).applyMatrix4(kamera.matrixWorld); seutas(v1.x, v1.y, v1.z, badan(tokoh[me.gn]), warnaku); } for (const q of Object.values(tokoh)) if (q.g.visible && q.gn && q.gn !== cfg.saya && tokoh[q.gn]) seutas(q.x - Math.sin(q.a) * 0.4, 1.15, q.z - Math.cos(q.a) * 0.4, badan(tokoh[q.gn]), cfg.orang[q.id].warna);
        tali.count = it; tali.instanceMatrix.needsUpdate = true; if (tali.instanceColor) tali.instanceColor.needsUpdate = true;
        // Hantu
        let bahaya = 0, dikejar = null; apiHantu.intensity = 0;
        for (const h of hantu) { sisip(h, jam - 0.26, dt, ['x', 'z'], 14); h.g.position.set(h.x, 0, h.z); h.g.rotation.y = h.a + Math.PI; poseHantu(h, dt, t); const d = Math.hypot(h.x - me.x, h.z - me.z); if (h.j === 'lentera') { apiHantu.position.set(h.x, 2.1, h.z); apiHantu.intensity = h.m === 'kejar' ? 16 : 8; } if (h.j !== 'tuyul' && h.m !== 'pingsan' && ! me.mati) { bahaya = Math.max(bahaya, jepit(1 - (d - 2) / 7, 0, 1) * (h.m === 'kejar' ? 1 : 0.6)); if (h.m === 'kejar' && (h.kejar === cfg.saya || (h.j === 'kuping' && d < 7))) dikejar = h; } }
        // Lampu ruangan terdekat
        const L = lampu.map((l) => [Math.hypot(l[0] - me.x, l[2] - me.z), l]).sort((a, b) => a[0] - b[0]); titik.forEach((p, i) => { const l = L[i]?.[1]; if (! l) { p.intensity = 0; return; } p.position.set(l[0], l[1], l[2]); p.color.set(l[3]); const kedip = Math.sin(t * 3 + l[0]) * Math.sin(t * 17 + l[2]) > 0.8 ? 0.35 : 1; p.intensity = l[4] * kedip * jepit((22 - L[i][0]) / 6, 0, 1); });
        zona.forEach((z, i) => { z.alas.material.opacity = i === S.k.ke ? 0.12 + Math.sin(t * 3) * 0.05 : 0.04; z.papan.position.y = 2.15 + Math.sin(t * 1.5) * 0.04; z.papan.material.opacity = jepit((Math.hypot(z.x - me.x, z.z - me.z) - 1.9) / 1.2, 0, 1); z.knop.material.emissiveIntensity = 0.5 + Math.sin(t * 6) * 0.4; });
        // Sorotan barang yang dibidik
        const bidik = me.pg >= 0 || me.dr >= 0 || me.gn || me.mati ? null : cari(); sinar.material.opacity += ((bidik ? 0.42 + Math.sin(t * 5) * 0.12 : 0) - sinar.material.opacity) * 0.25; if (bidik) { sinar.position.set(bidik.x, bidik.y + bidik.T / 2, bidik.z); sinar.scale.setScalar(Math.max(bidik.R * 2, bidik.T) * 2.1); }
        // Partikel & tulisan
        partikel.forEach((p, i) => { if (p.u > 0) { p.u -= dt; p.vy -= 8 * dt; p.x += p.vx * dt; p.y += p.vy * dt; p.z += p.vz * dt; if (p.y < 0.03) { p.y = 0.03; p.vy *= -0.3; p.vx *= 0.7; p.vz *= 0.7; } } mt.position.set(p.x || 0, p.y || 0, p.z || 0); mt.rotation.set(p.u * 7, p.u * 9, 0); mt.scale.setScalar(p.u > 0 ? Math.min(1, p.u * 2) * p.b : 0); mt.updateMatrix(); gP.setMatrixAt(i, mt.matrix); }); gP.instanceMatrix.needsUpdate = true;
        for (let i = tulisan.length - 1; i >= 0; i--) { const s = tulisan[i], u = (s.userData.u -= dt); s.position.y += dt * 0.55; const q = s.userData.b * Math.min(1, (1.5 - u) * 7) * (1 + Math.max(0, 0.25 - (1.5 - u)) * 1.4); s.scale.set(q * 1.6, q * 0.4, 1); s.material.opacity = Math.min(1, u * 2); if (u <= 0) { scene.remove(s); s.material.map.dispose(); s.material.dispose(); tulisan.splice(i, 1); } }

        S.ribut = Math.max(0, (S.ribut ?? 0) - dt * 1.2);
        if (sk - tHud > 90) { tHud = sk; const b = barang[me.pg] ?? (me.gn ? { orang: 1, nama: cfg.orang[me.gn].nama, ikon: '🐭', berat: 1 } : bidik), d = S.k.o[cfg.saya]; S.hud = { bidik: b ? { nama: b.nama, ikon: b.ikon, orang: !! b.orang, nilai: b.j === 'helm' || b.orang ? null : b.n, helm: b.j === 'helm', berat: b.berat > 2, kurang: me.pg >= 0 && (b.sim ? b.cukup < 1 : false) } : null, pegang: me.pg >= 0 || !! me.gn, digendong: me.di ? cfg.orang[me.di].nama : '', dorong: me.dr >= 0, dekat: me.mati || me.dr >= 0 || me.di ? null : sekitar(), hp: d[7], maks: d[8], garam: d[13], kolong: d[14] ?? 0, mati: me.mati, tenaga: Math.round(me.tenaga * 100), lelah: me.lelah, suara: Math.max([0, 1, 2, 0][me.g] + (me.dr >= 0 && me.g === 1 ? 0.5 : 0), S.ribut * 3), bahaya: Math.round(bahaya * 10) / 10, dikejar: dikejar ? dikejar.j : null, ruang: cfg.ruang[cfg.sel[dekatku]?.j] ?? '' }; S.gambarPeta?.(); }
        renderer.render(scene, kamera);
        // Gambar terlalu berat? turunkan ketajaman pelan-pelan
        hitung++; lambat += asli > 0.03 ? 1 : 0; if (hitung >= 90) { if (lambat > 50 && rasio > 0.7) { rasio = Math.max(0.7, rasio * 0.82); renderer.setPixelRatio(rasio); ukur(); if (rasio < 0.95 && senter.castShadow) senter.castShadow = false; } hitung = lambat = 0; }
    };
    renderer.compile(scene, kamera); putaran();
    return { ...kontrol, S, cfg, barang, hantu, kirim, bersih() { mati = true; cancelAnimationFrame(raf); clearTimeout(tKirim); pengukur.disconnect(); scene.traverse((o) => { if (o.isMesh || o.isSprite || o.isPoints) [o.material].flat().forEach((m) => { m.map?.dispose(); m.dispose(); }); }); renderer.dispose(); } };
}
