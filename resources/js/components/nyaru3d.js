// Nyaru: dunia 3D, gerakan, kuas, pistol air & jaringan. Aturan menang-kalah ada di server (Nyaru.php).
import { longgar, santai } from './laju';
import * as THREE from 'three';
import { RINGAN } from './kapal3d';
import { ruangan, buat, pistol } from './nyaru-aset';
import { buangMotif } from './nyaru-motif';
import { Badan } from './nyaru-badan';

const jepit = (v, a, b) => Math.max(a, Math.min(b, v)), beda = (a, b) => Math.atan2(Math.sin(a - b), Math.cos(a - b)), bulat = (v) => Math.round(v * 100) / 100, TAU = Math.PI * 2;

export function buatNyaru3D(kanvas, cfg, S) {
    const { peta } = cfg, T = peta.tinggi, [L, D] = peta.ukuran, induk = kanvas.parentElement, tenang = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const renderer = new THREE.WebGLRenderer({ canvas: kanvas, antialias: true, powerPreference: 'high-performance' });
    let rasio = Math.min(window.devicePixelRatio || 1, RINGAN ? 1.5 : 1.75); renderer.setPixelRatio(rasio);
    renderer.toneMapping = THREE.NeutralToneMapping; renderer.toneMappingExposure = 1; renderer.shadowMap.enabled = ! RINGAN; renderer.shadowMap.type = THREE.PCFShadowMap;
    const scene = new THREE.Scene(); scene.background = new THREE.Color(peta.langit);
    const kamera = new THREE.PerspectiveCamera(62, 1, 0.04, 60); kamera.rotation.order = 'YXZ'; scene.add(kamera);
    const padat = ruangan(scene, peta);
    scene.add(new THREE.HemisphereLight('#FFFFFF', '#FFF3E8', RINGAN ? 2.95 : 2.75)); const matahari = new THREE.DirectionalLight('#FFF3DE', 1.05); matahari.position.set(L / 2 + 3.2, 14, D / 2 + 4.5); matahari.target.position.set(L / 2, 0, D / 2); scene.add(matahari, matahari.target);
    if (! RINGAN) { matahari.castShadow = true; matahari.shadow.mapSize.set(2048, 2048); Object.assign(matahari.shadow.camera, { left: -13, right: 13, top: 11, bottom: -11, near: 5, far: 22 }); matahari.shadow.bias = -0.0008; matahari.shadow.normalBias = 0.03; matahari.shadow.radius = 5; }

    // ---------------------------------------------------------------- tabrakan
    const tembok = peta.tembok.map((k) => [...k, 9]), kotak = [...tembok, ...peta.benda.map((b) => [b[4], b[5], b[6], b[7], b[8]])];
    const jarakKe = ([x1, z1, x2, z2], x, z) => Math.hypot(x - jepit(x, x1, x2), z - jepit(z, z1, z2));
    const dorong = (p, R) => { for (let k = 0; k < 2; k++) for (const [x1, z1, x2, z2, h] of kotak) {
        if (p.y > h - 0.05 || p.x + R <= x1 || p.x - R >= x2 || p.z + R <= z1 || p.z - R >= z2) continue;
        const px = jepit(p.x, x1, x2), pz = jepit(p.z, z1, z2), dx = p.x - px, dz = p.z - pz, j = Math.hypot(dx, dz); if (j >= R) continue;
        if (j > 0.0001) { p.x += dx / j * (R - j); p.z += dz / j * (R - j); } else { const q = [[p.x - x1, -1, 0], [x2 - p.x, 1, 0], [p.z - z1, 0, -1], [z2 - p.z, 0, 1]].sort((a, b) => a[0] - b[0])[0]; p.x += q[1] * (q[0] + R); p.z += q[2] * (q[0] + R); }
    } };
    const alas = (x, z, y) => { let h = 0; for (const [x1, z1, x2, z2, t] of kotak) if (t < 3 && t > h && x > x1 - 0.1 && x < x2 + 0.1 && z > z1 - 0.1 && z < z2 + 0.1 && y >= t - 0.12) h = t; return h; };

    // ---------------------------------------------------------------- partikel
    const NP = RINGAN ? 160 : 420, partikel = Array.from({ length: NP }, () => ({ u: 0 })), gP = new THREE.InstancedMesh(new THREE.SphereGeometry(0.035, 7, 5), new THREE.MeshStandardMaterial({ roughness: 0.25 }), NP), mt = new THREE.Object3D(), wr = new THREE.Color(); gP.frustumCulled = false; scene.add(gP); let iP = 0;
    const titis = (x, y, z, vx, vy, vz, warna, u = 0.8, b = 1) => { Object.assign(partikel[iP], { x, y, z, vx, vy, vz, u, b }); gP.setColorAt(iP, wr.set(warna)); iP = (iP + 1) % NP; };
    const sembur = (n, x, y, z, warna, kec = 2.4) => { for (let i = 0; i < (tenang ? n / 3 : n); i++) { const a = Math.random() * TAU, k = kec * (0.3 + Math.random()); titis(x, y, z, Math.cos(a) * k, Math.random() * kec * 1.1, Math.sin(a) * k, warna[i % warna.length], 0.5 + Math.random() * 0.6, 0.6 + Math.random()); } if (gP.instanceColor) gP.instanceColor.needsUpdate = true; };
    const lingkaran = (() => { const c = document.createElement('canvas'); c.width = c.height = 128; const g = c.getContext('2d'); g.fillStyle = '#FFF'; g.beginPath(); g.arc(64, 64, 34, 0, 7); g.fill(); for (let i = 0; i < 12; i++) { const a = i * 0.55, r = 38 + (i * 7 % 5) * 4; g.beginPath(); g.arc(64 + Math.cos(a) * r, 64 + Math.sin(a) * r, 4 + (i * 5 % 4) * 2.4, 0, 7); g.fill(); } return new THREE.CanvasTexture(c); })();
    const basah = Array.from({ length: 18 }, () => { const m = new THREE.Mesh(new THREE.PlaneGeometry(1, 1), new THREE.MeshBasicMaterial({ map: lingkaran, color: '#56C8F5', transparent: true, opacity: 0, depthWrite: false, polygonOffset: true, polygonOffsetFactor: -4 })); m.visible = false; scene.add(m); return { m, u: 0 }; }); let iB = 0;
    const semprotKe = (ax, ay, az, x, y, z, nx, ny, nz) => { const d = Math.hypot(x - ax, y - ay, z - az), w = Math.max(0.1, d / 17), n = tenang ? 8 : 22; for (let i = 0; i < n; i++) { const f = i / n * 0.85, s = 0.35; titis(ax + (x - ax) * f, ay + (y - ay) * f + Math.sin(f * Math.PI) * d * 0.012, az + (z - az) * f, (x - ax) / w * 0.85 + (Math.random() - 0.5) * s, (y - ay) / w * 0.85 + (Math.random() - 0.5) * s, (z - az) / w * 0.85 + (Math.random() - 0.5) * s, i % 3 ? '#56C8F5' : '#D8F5FF', w * (1 - f) + 0.05, 1.1); } setTimeout(() => sembur(16, x + (nx || 0) * 0.08, y, z + (nz || 0) * 0.08, ['#56C8F5', '#FFFFFF', '#A5E6FF'], 1.9), w * 600); if (nx !== undefined) { const b = basah[iB = (iB + 1) % basah.length]; b.m.position.set(x + nx * 0.012, y + ny * 0.012, z + nz * 0.012); b.m.lookAt(x + nx, y + ny, z + nz); b.m.rotateZ(Math.random() * TAU); b.m.scale.setScalar(0.55 + Math.random() * 0.25); b.u = 6; b.m.visible = true; } };

    // ---------------------------------------------------------------- orang
    const geoPistol = buat('pistol', pistol), huruf = (c, n) => { c.font = `800 ${n}px "Baloo 2", system-ui, sans-serif`; c.textAlign = 'center'; c.textBaseline = 'middle'; };
    const label = (o, pencari) => { const c = document.createElement('canvas'); c.width = 384; c.height = 96; const g = c.getContext('2d'); huruf(g, 46); const w = Math.min(370, g.measureText(o.nama).width + 60); g.fillStyle = pencari ? '#E5484D' : '#22242E'; g.beginPath(); g.roundRect(192 - w / 2, 12, w, 72, 36); g.fill(); g.fillStyle = '#FFF'; g.fillText(o.nama, 192, 51, 320); const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: t, transparent: true, depthWrite: false, toneMapped: false })); s.scale.set(0.9, 0.225, 1); s.renderOrder = 8; return s; };
    const awal = cfg.awal[cfg.saya], sayaPencari = cfg.pencari.includes(cfg.saya), orang = {};
    Object.entries(cfg.orang).forEach(([id, o]) => { id = Number(id); const p = cfg.pencari.includes(id), b = new Badan(p, geoPistol), l = label(o, p); scene.add(b.g, l); b.g.visible = l.visible = false; orang[id] = { id, o, b, l, pencari: p, buf: [], v: 0, tb: 0, x: 0, y: 0, z: 0, a: 0, p: 0, s: 0, n: 0, g: 0, ketemu: cfg.ketemu.includes(id), hilang: 0, ada: false }; });
    const aku = orang[cfg.saya];
    const me = (S.me = { x: awal[0], y: awal[1], z: awal[2], a: awal[3], p: sayaPencari ? 0 : awal[4], s: awal[5], n: awal[6], g: 0, vx: 0, vy: 0, vz: 0, nx: 0, nz: 0, udara: 0, ka: awal[3] + (sayaPencari ? 0 : 0.5), kp: sayaPencari ? 0 : -0.18, jarak: 2.6, air: cfg.tangki, tb: null, noTb: 0, jeda: 0 });
    if (me.n) { me.nx = -Math.sin(me.a); me.nz = -Math.cos(me.a); }
    const tanganku = new THREE.Mesh(geoPistol, new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 0.45 })); tanganku.position.set(0.27, -0.23, -0.42); tanganku.scale.setScalar(0.62); tanganku.visible = false; kamera.add(tanganku);
    const cincin = new THREE.Mesh(new THREE.RingGeometry(0.88, 1, 36), new THREE.MeshBasicMaterial({ color: '#FFFFFF', transparent: true, opacity: 0.95, depthTest: false, side: THREE.DoubleSide, toneMapped: false })); cincin.renderOrder = 9; cincin.visible = false; scene.add(cincin);
    const petunjuk = Array.from({ length: 8 }, () => { const m = new THREE.Mesh(new THREE.RingGeometry(1.35, 1.6, 56), new THREE.MeshBasicMaterial({ color: '#FF3D9A', transparent: true, opacity: 0, side: THREE.DoubleSide, depthWrite: false, toneMapped: false })); m.rotation.x = -Math.PI / 2; m.position.y = 0.05; m.visible = false; scene.add(m); return m; });

    // ---------------------------------------------------------------- jaringan
    let geser = null, tKirim, mati = false, kirimKulit = 0, tKulit, kulitJalan = false; const jam = () => Date.now() / 1000 + (geser ?? 0);
    const ambilKulit = async (q, v) => { if (q.muat || q === aku && q.v) return; q.muat = true; try { const r = await fetch(`${cfg.urlKulit.replace('0000', q.id)}?t=${cfg.token}&v=${v}`); if (r.ok) { const b = await createImageBitmap(await r.blob()); if (! mati) { q.b.tempel(b); q.v = v; q.asli = q.b.simpan(); if (q.ketemu && S.fase !== 'hasil') q.b.luntur(1); } } } catch { /* dicoba lagi di laporan berikutnya */ } q.muat = false; };
    const terima = (d) => {
        const g = d.n - Date.now() / 1000; geser = geser === null ? g : geser + (g - geser) * 0.15; if (d.m !== cfg.main) return;
        S.terimaFase?.(d.f, d.siap);
        for (const [i, p] of Object.entries(d.s)) { const q = orang[i]; if (! q) continue; if (q !== aku) { const u = q.buf.at(-1); if (! u || p[8] > u.w) { q.buf.push({ x: p[0], y: p[1], z: p[2], a: p[3], p: p[4], s: p[5], n: p[6], g: p[7], w: p[8] }); if (q.buf.length > 12) q.buf.shift(); } q.ada = true; if (p[10] && p[10][0] !== q.tb) { if (q.tb) semprotKe(q.x - Math.sin(q.a) * 0.4, 0.75, q.z - Math.cos(q.a) * 0.4, p[10][1], p[10][2], p[10][3]); q.tb = p[10][0]; } } if (p[9] > q.v && ! q.pencari) ambilKulit(q, p[9]); }
        d.k.forEach((i) => { if (orang[i] && ! orang[i].ketemu) ketahuan(orang[i]); });
    };
    const kirim = async () => {
        if (mati) return; const b = { t: cfg.token, x: bulat(me.x), y: bulat(me.y), z: bulat(me.z), a: bulat(me.a), p: bulat(me.p), s: me.s, n: me.n, g: me.g, w: jam(), tb: me.tb };
        try { const r = await fetch(cfg.url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(b) }); if (r.ok) { terima(await r.json()); S.sambung?.(true); } else S.sambung?.(false); } catch { S.sambung?.(false); }
        if (! mati) tKirim = setTimeout(kirim, santai() ? 700 : (S.fase === 'cat' ? 260 : 150) * longgar(Object.keys(orang).length));
    };
    const unggah = () => { clearTimeout(tKulit); tKulit = setTimeout(async () => { if (kulitJalan) return unggah(); kulitJalan = true; const n = kirimKulit; let g = aku.b.canvas.toDataURL('image/png'); if (g.length > cfg.maksKulit * 1.3) g = aku.b.canvas.toDataURL('image/webp', 0.86); try { const r = await fetch(cfg.urlSimpan, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ t: cfg.token, g }) }); if (r.ok) { aku.v = (await r.json()).v; if (n === kirimKulit) S.tersimpan?.(true); } else if (r.status !== 409) unggah(); } catch { unggah(); } kulitJalan = false; }, 700); };
    const berubah = () => { kirimKulit++; aku.v ||= 1; S.tersimpan?.(false); unggah(); };

    const ketahuan = (q) => { q.ketemu = true; q.asli ??= q.b.simpan(); q.kena = 0.001; sembur(40, q.x, q.y + 0.6, q.z, ['#56C8F5', '#FFFFFF', '#FFD12E', '#FF7FAE'], 3.2); if (q === aku) { S.ketahuan?.(true); modeCat(false); me.lx = me.x; me.lz = me.z; me.n = 0; me.g = 0; me.kp = -0.2; } else S.ketahuan?.(false, q.o.nama); };

    // ---------------------------------------------------------------- melukis
    const ray = new THREE.Raycaster(), v2 = new THREE.Vector2(), v3 = new THREE.Vector3(), nm = new THREE.Vector3(), undo = []; let sapu = null, orbit = null;
    const bidik = (e) => { const r = kanvas.getBoundingClientRect(); v2.set((e.clientX - r.left) / r.width * 2 - 1, 1 - (e.clientY - r.top) / r.height * 2); ray.setFromCamera(v2, kamera); ray.far = 30; };
    const kenaBadan = () => ray.intersectObjects(aku.b.mesh, false)[0];
    const arahKena = (h) => nm.copy(h.face.normal).transformDirection(h.object.matrixWorld);
    const warnaDi = (h) => {
        const o = h.object, m = o.material, px = (c, u, w) => { const x = Math.floor(((u % 1) + 1) % 1 * c.width), y = Math.floor((1 - ((w % 1) + 1) % 1) * c.height) % c.height, d = c.getContext('2d').getImageData(x, y, 1, 1).data; return '#' + [d[0], d[1], d[2]].map((q) => q.toString(16).padStart(2, '0')).join(''); };
        if (m.map) return px(m.map.image, h.uv.x, h.uv.y); if (o.geometry.attributes.color) { const c = o.geometry.attributes.color; return '#' + wr.setRGB(c.getX(h.face.a), c.getY(h.face.a), c.getZ(h.face.a)).getHexString(); } return '#' + m.color.getHexString();
    };
    const sedot = () => { const h = ray.intersectObjects([...aku.b.mesh, ...padat], false)[0]; if (h) { const w = warnaDi(h); S.warna = w; S.sedot?.(w); sembur(8, h.point.x, h.point.y, h.point.z, [w], 0.9); } };
    const JARI = [0.018, 0.04, 0.075, 0.13];
    const oles = (h) => aku.b.kuas(h, JARI[S.ukuran], S.alat === 'hapus' ? '#FFFFFF' : S.warna);
    const ingat = () => { undo.push(aku.b.simpan()); if (undo.length > 10) undo.shift(); S.bisaUndo?.(true); };
    const modeCat = (y) => { if (y && (sayaPencari || aku.ketemu || S.fase === 'hasil')) return false; S.cat = y; sapu = orbit = null; cincin.visible = false; if (y) { document.exitPointerLock?.(); me.jarak = 1.9; me.vx = me.vz = 0; if (me.n) { me.ka = me.a + Math.PI; me.kp = -0.05; } } else me.jarak = 2.6; ukur(); S.modeCat?.(y); return true; };

    // ---------------------------------------------------------------- semprot
    const semprot = () => {
        if (! sayaPencari || S.fase !== 'cari' || me.jeda > 0) return; if (me.air < 1) { S.pesan?.('Airnya habis, tunggu keisi', 'jelek'); me.jeda = 0.4; return; }
        me.air--; me.jeda = 0.32; tanganku.userData.tendang = 1; const bdn = Object.values(orang).filter((q) => ! q.pencari && ! q.ketemu && q.b.g.visible).flatMap((q) => q.b.mesh.map((m) => ((m.userData.q = q), m)));
        let kena = null, tembus = null; for (const [x, y] of [[0, 0], [0.018, 0], [-0.018, 0], [0, 0.03], [0, -0.03]]) { v2.set(x, y); ray.setFromCamera(v2, kamera); ray.far = cfg.jarak; const a = ray.intersectObjects(padat, false)[0], b = ray.intersectObjects(bdn, false)[0]; if (! tembus) tembus = a ?? { point: ray.ray.at(cfg.jarak, new THREE.Vector3()).clone() }; if (b && (! a || b.distance < a.distance + 0.04)) { kena = b; break; } }
        const h = kena ?? tembus, p = h.point; v3.set(0.24, -0.2, -0.95).applyMatrix4(kamera.matrixWorld); const n = h.face ? arahKena(h) : null; semprotKe(v3.x, v3.y, v3.z, p.x, p.y, p.z, ...(n && ! kena ? [n.x, n.y, n.z] : [])); me.tb = [++me.noTb, bulat(p.x), bulat(p.y), bulat(p.z)];
        if (kena) { const q = kena.object.userData.q; S.aksi('kena', q.id); S.pesan?.(`Kena! Itu ${q.o.nama}!`, 'bagus'); ketahuan(q); }
    };

    // ---------------------------------------------------------------- kontrol
    const nempel = () => {
        if (sayaPencari || aku.ketemu || S.cat) return; if (me.n) { me.n = 0; me.x += me.nx * 0.2; me.z += me.nz * 0.2; me.p = 0; me.vy = 0; return; }
        const dekat = tembok.map((k) => [jarakKe(k, me.x, me.z), k]).sort((a, b) => a[0] - b[0])[0]; if (! dekat || dekat[0] > 0.95) return S.pesan?.('Dekati dinding dulu', 'info');
        const [, [x1, z1, x2, z2]] = dekat, px = jepit(me.x, x1, x2), pz = jepit(me.z, z1, z2), dx = me.x - px, dz = me.z - pz, sx = Math.abs(dx) > Math.abs(dz); if (Math.min(Math.abs(dx), Math.abs(dz)) > 0.2) return S.pesan?.('Geser dikit, itu ujung dinding', 'info');
        me.nx = sx ? Math.sign(dx) : 0; me.nz = sx ? 0 : Math.sign(dz); me.x = sx ? px + me.nx * 0.11 : me.x; me.z = sx ? me.z : pz + me.nz * 0.11; me.n = 1; me.a = Math.atan2(-me.nx, -me.nz); me.p = 0; me.vy = 0; me.ka = me.a + Math.PI + 0.35; me.kp = -0.1; sembur(10, me.x, me.y + 0.5, me.z, ['#FFFFFF'], 1.2);
    };
    const muter = (d = 1) => { if (sayaPencari || aku.ketemu) return; if (me.n) me.p = beda(me.p + d * Math.PI / 8, 0); else me.a = beda(me.a + d * Math.PI / 8, 0); };
    const lompat = () => { if (sayaPencari) return semprot(); if (aku.ketemu || S.cat) return; if (me.n) return nempel(); if (! me.udara) { me.vy = 5.1; me.udara = 1; if (me.s > 3) { me.s = 0; S.pose?.(0); } } };
    const toleh = (dx, dy, k = 0.0024) => { me.ka = beda(me.ka - dx * k, 0); me.kp = jepit(me.kp - dy * k, -1.35, sayaPencari || aku.ketemu ? 1.35 : 0.75); };
    const jari = new Map(); let cubit = 0;
    const turun = (e) => {
        if (S.tahan) return; kanvas.setPointerCapture?.(e.pointerId); jari.set(e.pointerId, { x: e.clientX, y: e.clientY, x0: e.clientX, y0: e.clientY, t: performance.now() });
        if (S.cat) { bidik(e); if (jari.size > 1) { sapu = null; orbit = e.pointerId; cubit = 0; return; } if (e.button === 2) return sedot(); if (S.alat === 'pipet') return sedot(); const h = kenaBadan(); if (! h) { orbit = e.pointerId; return; } ingat(); if (S.alat === 'ember') { aku.b.ember(h, S.warna); sembur(14, h.point.x, h.point.y, h.point.z, [S.warna], 1.4); berubah(); } else { oles(h); sapu = e.pointerId; } return; }
        if (e.pointerType === 'mouse') { if (document.pointerLockElement !== kanvas) { try { kanvas.requestPointerLock()?.catch?.(() => {}); } catch { /* browser menolak: seret buat menengok */ } if (! S.kunciGagal) return; } if (e.button === 0) semprot(); }
    };
    const geserP = (e) => {
        if (document.pointerLockElement === kanvas) return toleh(e.movementX, e.movementY); const j = jari.get(e.pointerId);
        if (S.cat) { bidik(e); if (jari.size > 1) { const [a, b] = [...jari.values()], d0 = cubit || Math.hypot(a.x - b.x, a.y - b.y); if (j) { j.x = e.clientX; j.y = e.clientY; } const d = Math.hypot(a.x - b.x, a.y - b.y); if (d0) me.jarak = jepit(me.jarak * d0 / d, 0.9, 3); cubit = d; return; }
            const h = kenaBadan(); if (h && S.alat !== 'pipet' && e.pointerType === 'mouse') { cincin.visible = true; cincin.position.copy(h.point).addScaledVector(arahKena(h), 0.006); cincin.lookAt(v3.copy(h.point).add(nm)); cincin.scale.setScalar(S.alat === 'ember' ? 0.03 : JARI[S.ukuran]); cincin.material.color.set(S.alat === 'hapus' ? '#FFFFFF' : S.warna); } else cincin.visible = false;
            if (j && sapu === e.pointerId) { const n = Math.min(14, Math.ceil(Math.hypot(e.clientX - j.x, e.clientY - j.y) / 5)) || 1; for (let i = 1; i <= n; i++) { bidik({ clientX: j.x + (e.clientX - j.x) * i / n, clientY: j.y + (e.clientY - j.y) * i / n }); const q = kenaBadan(); if (q) oles(q); } }
            else if (j && orbit === e.pointerId) toleh(e.clientX - j.x, e.clientY - j.y, 0.008); }
        else if (j) toleh(e.clientX - j.x, e.clientY - j.y, 0.0055); if (j) { j.x = e.clientX; j.y = e.clientY; }
    };
    const angkat = (e) => { jari.delete(e.pointerId); if (sapu === e.pointerId) { sapu = null; berubah(); } if (orbit === e.pointerId) orbit = null; cubit = 0; };
    const roda = (e) => { e.preventDefault(); if (! sayaPencari) me.jarak = jepit(me.jarak * (e.deltaY > 0 ? 1.1 : 0.9), 0.9, 4); }, tolak = (e) => e.preventDefault(), terkunci = () => S.terkunci?.(document.pointerLockElement === kanvas), gagalKunci = () => { S.kunciGagal = true; S.terkunci?.(true); };
    kanvas.addEventListener('pointerdown', turun); kanvas.addEventListener('pointermove', geserP); kanvas.addEventListener('pointerup', angkat); kanvas.addEventListener('pointercancel', angkat); kanvas.addEventListener('wheel', roda, { passive: false }); kanvas.addEventListener('contextmenu', tolak); document.addEventListener('pointerlockchange', terkunci); document.addEventListener('pointerlockerror', gagalKunci);

    // ---------------------------------------------------------------- putaran
    const langkah = (dt) => {
        const I = S.input, diam = S.cat || S.tahan || S.fase === 'hasil'; let ix = diam ? 0 : I.x, iy = diam ? 0 : I.y; const p = Math.hypot(ix, iy); if (p > 1) { ix /= p; iy /= p; }
        const s = Math.sin(me.ka), c = Math.cos(me.ka), dx = ix * c + iy * s, dz = -ix * s + iy * c, h = 1 - Math.exp(-dt * 13);
        if (aku.ketemu) { me.x = jepit(me.x + dx * 5 * dt, 0.3, L - 0.3); me.z = jepit(me.z + dz * 5 * dt, 0.3, D - 0.3); return; }
        if (me.n) { // merayap di dinding
            const tx = me.nz, tz = -me.nx, sisi = Math.sign(tx * c - tz * s) || 1, k = ix * sisi * 1.7 * dt, bisa = (x, z, y) => tembok.some((q) => jarakKe(q, x - me.nx * 0.2, z - me.nz * 0.2) < 0.001) && ! tembok.some((q) => jarakKe(q, x + me.nx * 0.16, z + me.nz * 0.16) < 0.25) && ! kotak.some((q) => q[4] < 3 && y < q[4] - 0.05 && jarakKe(q, x + me.nx * 0.12, z + me.nz * 0.12) < 0.2);
            const X = me.x + tx * k, Z = me.z + tz * k, Y = jepit(me.y - iy * 1.7 * dt, 0, T - 1.25); if (bisa(X, Z, me.y)) { me.x = X; me.z = Z; } if (Y > me.y || bisa(me.x, me.z, Y)) me.y = Y; me.g = p > 0.1 ? 1 : 0; return;
        }
        const v = sayaPencari ? 3.5 : S.fase === 'cat' ? 3.9 : 3.1; me.vx += (dx * v - me.vx) * h; me.vz += (dz * v - me.vz) * h; me.x += me.vx * dt; me.z += me.vz * dt; dorong(me, 0.24);
        const a = alas(me.x, me.z, me.y); me.vy -= 14 * dt; me.y += me.vy * dt; if (me.y <= a) { me.y = a; me.vy = 0; me.udara = 0; } else if (me.y > a + 0.06) me.udara = 1;
        const laju = Math.hypot(me.vx, me.vz); me.g = laju > 0.4 ? 1 : 0; if (sayaPencari) { me.a = me.ka; me.p = me.kp; } else { if (laju > 0.5) { me.a += beda(Math.atan2(-me.vx, -me.vz), me.a) * (1 - Math.exp(-dt * 12)); if (me.s !== 0) { me.s = 0; S.pose?.(0); } } me.p = 0; }
    };
    const sisip = (q, w, dt) => { const B = q.buf; if (! B.length) return false; let i = B.length - 1; while (i > 0 && B[i - 1].w > w) i--; const b = B[i], a = B[i - 1] ?? b, f = b.w > a.w ? jepit((w - a.w) / (b.w - a.w), 0, 1) : 1, k = 1 - Math.exp(-dt * 16), jauh = Math.hypot(b.x - q.x, b.z - q.z) > 3; for (const j of ['x', 'y', 'z']) { const t = a[j] + (b[j] - a[j]) * f; q[j] = jauh ? t : q[j] + (t - q[j]) * k; } q.a += beda(a.a + beda(b.a, a.a) * f, q.a) * (jauh ? 1 : k); q.p = a.p + beda(b.p, a.p) * f; q.s = b.s; q.n = b.n; q.g = Math.hypot(b.x - a.x, b.z - a.z, b.y - a.y) > 0.02 ? b.g : 0; return true; };
    const kamKe = new THREE.Vector3(), pusat = new THREE.Vector3(); let mulus = false;
    const pasang = (q) => { q.b.g.position.set(q.x, q.y, q.z); q.b.g.rotation.y = q.a + Math.PI; };
    let raf, lalu = performance.now(), t = 0, tHud = 0, hitung = 0, lambat = 0, tur = null;
    const turKamera = (dt) => { // pameran: keliling ke tiap yang sembunyi
        if (! tur) { const isi = Object.values(orang).filter((q) => ! q.pencari && (q.ada || q === aku)); isi.forEach((q) => { if (q.asli) q.b.pulihkan(q.asli); q.kena = 0; }); tur = { isi, i: -1, t: 0, lama: jepit((cfg.waktuHasil - 3) / Math.max(1, isi.length), 1.8, 4) }; }
        tur.t -= dt; if (tur.t <= 0 && tur.isi.length) { tur.i = (tur.i + 1) % tur.isi.length; tur.t = tur.lama; const q = tur.isi[tur.i]; S.tur?.(q.id); mulus = false; }
        const q = tur.isi[tur.i]; if (! q) return; tur.isi.forEach((x) => (x.b.bahan.emissiveIntensity = x === q ? Math.max(0, Math.sin((tur.lama - tur.t) * 5) * 0.22) * (tur.t > tur.lama * 0.35 ? 1 : 0) : 0));
        const u = (tur.lama - tur.t) / tur.lama, a = q.a + Math.PI + 0.55 - u * 0.75; me.ka = a; me.kp = -0.12; kamKe.set(q.x, q.y + (q.n ? 0.6 : 0.5), q.z); lihatDari(kamKe, 2.9 - u * 0.9);
    };
    const lihatDari = (p, jarak) => { // kamera di belakang arah pandang, nggak nembus tembok
        const cx = Math.sin(me.ka) * Math.cos(me.kp), cy = -Math.sin(me.kp), cz = Math.cos(me.ka) * Math.cos(me.kp); let j = 0.25; for (let i = 1; i <= 26; i++) { const q = jarak * i / 26, x = p.x + cx * q, y = p.y + cy * q, z = p.z + cz * q; if (y < 0.12 || y > T - 0.12 || tembok.some((k) => jarakKe(k, x, z) < 0.12) || (! S.cat && kotak.some((k) => k[4] < 3 && y < k[4] && q > 0.5 && jarakKe(k, x, z) < 0.04))) break; j = q; }
        kamera.position.set(p.x + cx * j, p.y + cy * j, p.z + cz * j); kamera.rotation.set(me.kp, me.ka, 0);
    };
    const putaran = () => {
        if (mati) return; raf = requestAnimationFrame(putaran); const sk = performance.now(), asli = Math.min(0.25, (sk - lalu) / 1000), dt = Math.min(asli, 0.05); lalu = sk; t += dt;
        for (let sisa = dt; sisa > 0.0001; sisa -= 0.0167) langkah(Math.min(sisa, 0.0167)); me.jeda = Math.max(0, me.jeda - dt); me.air = Math.min(cfg.tangki, me.air + dt / 3.2);
        // Badan semua orang
        for (const q of Object.values(orang)) {
            if (q === aku) { if (! q.ketemu) Object.assign(q, { x: me.x, y: me.y, z: me.z, a: me.a, p: me.p, s: me.s, n: me.n, g: me.g }); q.ada = true; } else if (! sisip(q, jam() - 0.3, dt)) { q.b.g.visible = q.l.visible = false; continue; }
            if (q.kena) { q.kena += dt; q.b.luntur(Math.min(1, q.kena / 0.9)); if (q.kena < 1.6) { q.b.g.scale.setScalar(1 + Math.sin(q.kena * 16) * 0.09 * (1.6 - q.kena)); } else if (q.kena < 3) q.b.g.scale.setScalar(Math.max(0.001, 1 - (q.kena - 1.6) / 0.4)); if (q.kena > 2 && ! q.hilang) { q.hilang = 1; sembur(18, q.x, q.y + 0.4, q.z, ['#FFFFFF', '#56C8F5'], 1.6); } }
            if (S.fase === 'hasil' && q.hilang) { q.hilang = 0; q.kena = 0; } if (S.fase === 'hasil') q.b.g.scale.setScalar(1);
            q.b.g.visible = ! (q === aku && sayaPencari) && ! (q.ketemu && ! q.kena && S.fase !== 'hasil') && ! q.hilang; pasang(q); q.b.gerak(dt, t, { ...q, udara: q === aku && ! me.n && me.udara && me.y > 0.08 ? 1 : 0 });
            q.l.position.set(q.x, q.y + (q.pencari ? 1.44 : 1.36), q.z); q.l.visible = q !== aku && q.b.g.visible && S.fase !== 'hasil' && (q.pencari || ! sayaPencari || !! q.kena);
        }
        // Kamera
        if (S.fase === 'hasil') turKamera(dt);
        else if (sayaPencari || aku.ketemu) { const goy = me.g && ! tenang ? Math.sin(t * 11) * 0.018 : 0; kamera.position.set(me.x, aku.ketemu ? 1.7 : 1.12 + goy, me.z); kamera.rotation.set(me.kp, me.ka, 0); }
        else { pusat.set(me.x + me.nx * me.n * 0.15, me.y + (S.cat ? 0.58 : 0.8), me.z + me.nz * me.n * 0.15); if (mulus) kamKe.lerp(pusat, 1 - Math.exp(-dt * 16)); else { kamKe.copy(pusat); mulus = true; } lihatDari(kamKe, me.jarak); if (! S.cat && ! aku.kena && kamera.position.distanceTo(kamKe) < 0.75) aku.b.g.visible = false; /* mepet tembok: badan sendiri jangan nutupin */ }
        kamera.updateMatrixWorld(); const td = (tanganku.userData.tendang = Math.max(0, (tanganku.userData.tendang ?? 0) - dt * 5)); tanganku.visible = sayaPencari && S.fase !== 'hasil'; tanganku.position.set(0.27 + (me.g ? Math.sin(t * 5.5) * 0.008 : 0), -0.23 + (me.g ? Math.abs(Math.cos(t * 5.5)) * 0.012 : 0), -0.52 + td * 0.09); tanganku.rotation.set(td * 0.25, 0.06, 0);
        // Tetesan cat petunjuk
        const lewat = cfg.waktuCari - S.sisa, ke = Math.floor(lewat / cfg.jedaTetes), aktif = S.fase === 'cari' && ke >= 1 && lewat % cfg.jedaTetes < 6, target = aktif ? Object.values(orang).filter((q) => ! q.pencari && ! q.ketemu && q.ada) : []; petunjuk.forEach((m, i) => { const q = target[i]; m.visible = !! q; if (! q) return; const a = (q.id * 7.3 + ke * 2.9) % TAU, d = 0.5 + ((q.id * 13 + ke * 7) % 10) / 14; m.position.set(q.x + Math.cos(a) * d, 0.05, q.z + Math.sin(a) * d); const f = lewat % cfg.jedaTetes; m.scale.setScalar(0.85 + (f * 0.9 % 1) * 0.3); m.material.opacity = Math.min(1, (6 - f) * 0.7) * (1 - (f * 0.9 % 1) * 0.7); if (Math.random() < dt * 9) { titis(m.position.x + (Math.random() - 0.5) * 2, T - 0.2, m.position.z + (Math.random() - 0.5) * 2, 0, -1, 0, ['#FF3D9A', '#FFD12E', '#3EC1D3', '#30A46C'][ke % 4], 1.1, 1.5); gP.instanceColor.needsUpdate = true; } }); if (aktif && S.keTetes !== ke) { S.keTetes = ke; S.pesan?.(sayaPencari ? 'Tetesan cat! Ada yang ngumpet di dekat lingkaran pink' : 'Tetesan cat nunjukin daerahmu!', 'info'); }
        partikel.forEach((p, i) => { if (p.u > 0) { p.u -= dt; p.vy -= 7 * dt; p.x += p.vx * dt; p.y += p.vy * dt; p.z += p.vz * dt; if (p.y < 0.03) { p.y = 0.03; p.vy *= -0.25; p.vx *= 0.6; p.vz *= 0.6; } } mt.position.set(p.x || 0, p.y || 0, p.z || 0); mt.rotation.set(0, 0, 0); mt.scale.setScalar(p.u > 0 ? Math.min(1, p.u * 3) * p.b : 0); mt.updateMatrix(); gP.setMatrixAt(i, mt.matrix); }); gP.instanceMatrix.needsUpdate = true;
        basah.forEach((b) => { if (b.u > 0) { b.u -= dt; b.m.material.opacity = Math.min(0.55, b.u * 0.2); if (b.u <= 0) b.m.visible = false; } });
        if (sk - tHud > 120) { tHud = sk; let bahaya = 0; if (! sayaPencari && ! aku.ketemu && S.fase === 'cari') for (const q of Object.values(orang)) if (q.pencari && q.ada) { const d = Math.hypot(q.x - me.x, q.z - me.z), h = ((me.x - q.x) * -Math.sin(q.a) + (me.z - q.z) * -Math.cos(q.a)) / (d || 1); if (d < 7 && h > 0.6) bahaya = Math.max(bahaya, 1 - d / 7); } S.hud?.({ air: me.air, bahaya, n: me.n, dekat: ! me.n && ! sayaPencari && tembok.some((k) => jarakKe(k, me.x, me.z) < 0.95) }); }
        renderer.render(scene, kamera);
        hitung++; lambat += asli > 0.03 ? 1 : 0; if (hitung >= 90) { if (lambat > 50 && rasio > 0.75) { rasio = Math.max(0.75, rasio * 0.82); renderer.setPixelRatio(rasio); ukur(); if (rasio < 1) matahari.castShadow = false; } hitung = lambat = 0; }
    };
    const ukur = () => { const w = induk.clientWidth || 1, h = induk.clientHeight || 1; renderer.setSize(w, h, false); kamera.aspect = w / h; kamera.fov = w < h ? 74 : 62; if (S.cat) kamera.setViewOffset(w, h, 0, h * 0.13, w, h); else kamera.clearViewOffset(); kamera.updateProjectionMatrix(); }, pengukur = new ResizeObserver(ukur); pengukur.observe(induk); ukur();
    renderer.compile(scene, kamera); putaran(); kirim();

    return {
        S, me, orang, kamera, padat, modeCat, nempel, muter, lompat, semprot, scene, renderer,
        pose(s) { if (! sayaPencari && ! aku.ketemu) { me.s = s; me.vx = me.vz = 0; S.pose?.(s); } },
        batal() { const d = undo.pop(); if (d) { aku.b.pulihkan(d); berubah(); } S.bisaUndo?.(undo.length > 0); },
        catSemua() { ingat(); aku.b.ember(null, S.alat === 'hapus' ? '#FFFFFF' : S.warna); sembur(26, me.x, me.y + 0.6, me.z, [S.warna], 1.8); berubah(); },
        kunci() { if (! S.cat && ! RINGAN) try { kanvas.requestPointerLock()?.catch?.(() => {}); } catch { /* biarin */ } },
        tutup() { mati = true; cancelAnimationFrame(raf); clearTimeout(tKirim); clearTimeout(tKulit); pengukur.disconnect(); document.removeEventListener('pointerlockchange', terkunci); document.removeEventListener('pointerlockerror', gagalKunci); if (document.pointerLockElement === kanvas) document.exitPointerLock(); Object.values(orang).forEach((q) => { q.b.buang(); q.l.material.map.dispose(); }); buangMotif(); renderer.dispose(); },
    };
}
