// Mesin 3D bersama game lari-larian: Wabah Bersin, Rebutan Kursi, Rebut Galon. Yang khas tiap game ada di arena-game.js.
import { longgar, santai } from './laju';
import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { Rakit, badan, kakiKecil, model, teksturLantai } from './umpet-aset';
import { pasangLengan, pasangTudung } from './orang-aset';
import { cetakHewan, hewanUntuk, warnaHewan, warnaPemain } from './hewan-aset';
import { GAME } from './arena-game';

export const jepit = (v, a, b) => Math.max(a, Math.min(b, v));
export const campur = (a, b, f) => a + (b - a) * f;
export const membal = (p) => (p <= 0 ? 0 : p >= 1 ? 1 : 1 + 2.2 * Math.pow(p - 1, 3) + 1.2 * Math.pow(p - 1, 2));
export const selisihSudut = (a, b) => Math.atan2(Math.sin(a - b), Math.cos(a - b));
export const PESTA = ['#FF7A59', '#FFD666', '#36E0C8', '#8E6CEF', '#FF5C8A', '#5CC1F2'];
const WARNA = ['#FF7A59', '#36B5A8', '#8E6CEF', '#F6EFE4', '#FF5C8A', '#3E8DE0', '#5FAE4B', '#B5794A'];

export function buatDunia(kanvas, cfg, hook) {
    const [L, D] = cfg.ukuran, induk = kanvas.parentElement;
    const tenang = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const renderer = new THREE.WebGLRenderer({ canvas: kanvas, antialias: true, powerPreference: 'high-performance' });
    let rasio = Math.min(window.devicePixelRatio || 1, window.matchMedia('(pointer: coarse)').matches ? 1.5 : 1.75);
    renderer.setPixelRatio(rasio);
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.shadowMap.autoUpdate = false; renderer.shadowMap.needsUpdate = true; // bayangan digambar selang-seling biar enteng
    renderer.toneMapping = THREE.NeutralToneMapping;
    renderer.toneMappingExposure = 1.05;
    const scene = new THREE.Scene();
    const pmrem = new THREE.PMREMGenerator(renderer), suasana = pmrem.fromScene(new RoomEnvironment(), 0.04);
    scene.environment = suasana.texture;
    scene.environmentIntensity = 0.42;
    const langit = new THREE.HemisphereLight('#FFFFFF', '#D8C09A', 0.95), matahari = new THREE.DirectionalLight('#FFF0D8', 2.1);
    matahari.castShadow = true;
    matahari.shadow.mapSize.set(1024, 1024);
    Object.assign(matahari.shadow.camera, { left: -13, right: 13, top: 13, bottom: -13, near: 1, far: 45 });
    matahari.shadow.bias = -0.0006; matahari.shadow.normalBias = 0.03;
    scene.add(langit, matahari, matahari.target);
    const kamera = new THREE.PerspectiveCamera(42, 1, 0.1, 90);
    const bahan = new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 0.55, metalness: 0.04 });

    // ---------------------------------------------------------------- alat bantu yang dipakai semua game
    const A = { THREE, scene, cfg, L, D, langit, matahari, hook, t: 0, st: null };
    A.mesh = (geo, mat = bahan) => { const m = new THREE.Mesh(geo, mat); m.castShadow = m.receiveShadow = true; return m; };
    A.rakit = (f) => { const r = new Rakit(); f(r); return A.mesh(r.jadi()); };
    A.model = (j) => A.mesh(model(j));
    A.lantai = (x1, z1, x2, z2, y, corak, ulang = 3) => {
        const tex = teksturLantai(corak, renderer);
        tex.repeat.set((x2 - x1) / ulang, (z2 - z1) / ulang);
        const m = new THREE.Mesh(new THREE.PlaneGeometry(x2 - x1, z2 - z1), new THREE.MeshStandardMaterial({ map: tex, roughness: 0.65 }));
        m.rotation.x = -Math.PI / 2; m.position.set((x1 + x2) / 2, y, (z1 + z2) / 2); m.receiveShadow = true;
        scene.add(m);
        return m;
    };
    A.datar = (geo, warna, opacity, y = 0.04) => { const m = new THREE.Mesh(geo, new THREE.MeshBasicMaterial({ color: warna, transparent: true, opacity, depthWrite: false, toneMapped: false })); m.rotation.x = -Math.PI / 2; m.position.y = y; scene.add(m); return m; };
    const kartu = (w, h, lukis, lebar, depan = true) => {
        const c = document.createElement('canvas'); c.width = w; c.height = h;
        const g = c.getContext('2d'), tex = new THREE.CanvasTexture(c);
        tex.colorSpace = THREE.SRGBColorSpace; lukis(g);
        const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: tex, transparent: true, depthTest: ! depan, depthWrite: false, toneMapped: false }));
        s.scale.set(lebar, lebar * h / w, 1); s.renderOrder = depan ? 5 : 1;
        s.ulang = (f) => { g.clearRect(0, 0, w, h); f(g); tex.needsUpdate = true; };
        return s;
    };
    const huruf = (g, px) => { g.font = `800 ${px}px "Plus Jakarta Sans", sans-serif`; g.textAlign = 'center'; g.textBaseline = 'middle'; };
    A.pil = (teks, warna) => (g) => {
        huruf(g, 46);
        const w = Math.min(376, g.measureText(teks).width + 48);
        g.fillStyle = '#1E1E1E'; g.beginPath(); g.roundRect(192 - w / 2, 10, w, 76, 38); g.fill();
        g.fillStyle = warna; g.beginPath(); g.roundRect(192 - w / 2 + 6, 16, w - 12, 64, 32); g.fill();
        g.fillStyle = '#FFFFFF'; g.fillText(teks, 192, 50, 330);
    };
    A.tulisan = (teks, warna, lebar = 1.6) => kartu(384, 96, A.pil(teks, warna), lebar);
    // Tulisan & emoji yang sering muncul: gambarnya disimpan, jadi nggak bikin tekstur baru tiap kali
    const simpanan = new Map();
    A.tempel = (teks, warna, lebar, emoji = false) => {
        const k = `${teks}|${warna}`;
        if (! simpanan.has(k)) { const s = emoji ? A.emoji(teks, 1) : A.tulisan(teks, warna, 1); simpanan.set(k, { map: s.material.map, h: s.scale.y }); s.material.dispose(); }
        const { map, h } = simpanan.get(k), s = new THREE.Sprite(new THREE.SpriteMaterial({ map, transparent: true, depthTest: false, depthWrite: false, toneMapped: false }));
        s.scale.set(lebar, lebar * h, 1); s.renderOrder = 5; s.bersama = true;
        return s;
    };
    A.emoji = (e, lebar) => kartu(128, 128, (g) => { huruf(g, 92); g.fillText(e, 64, 70); }, lebar);

    const N = 260, butir = new THREE.InstancedMesh(new THREE.IcosahedronGeometry(0.5, 1), new THREE.MeshLambertMaterial({ emissive: '#FFFFFF', emissiveIntensity: 0.12 }), N);
    butir.frustumCulled = false;
    const isiButir = Array.from({ length: N }, () => ({ hidup: 0 })), bantu = new THREE.Object3D(), wb = new THREE.Color();
    bantu.scale.setScalar(0); bantu.updateMatrix();
    for (let i = 0; i < N; i++) { butir.setMatrixAt(i, bantu.matrix); butir.setColorAt(i, wb.set('#FFF')); }
    scene.add(butir);
    let giliran = 0;
    A.sembur = (k, x, y, z, { warna = ['#FFFFFF', '#F1E8DC'], kec = 2, naik = 1.5, berat = 0, umur = 0.7, besar = 0.25, pipih = false, arah = null, lebar = 0.8 } = {}) => {
        for (let i = 0; i < k; i++) {
            const a = arah === null ? Math.random() * 6.3 : arah + (Math.random() - 0.5) * 2 * lebar, v = kec * (0.4 + Math.random() * 0.6);
            isiButir[giliran] = { hidup: umur * (0.7 + Math.random() * 0.5), umur, x, y, z, vx: Math.sin(a) * v, vy: naik * (0.4 + Math.random()), vz: Math.cos(a) * v, berat, besar: besar * (0.6 + Math.random() * 0.7), pipih, p: Math.random() * 6 };
            butir.setColorAt(giliran, wb.set(warna[Math.floor(Math.random() * warna.length)])); giliran = (giliran + 1) % N;
        }
        butir.instanceColor.needsUpdate = true;
    };
    const gerakButir = (dt) => {
        const ada = isiButir.some((b) => b.hidup > 0);
        if (! ada && ! butir.visible) return;
        butir.visible = ada;
        isiButir.forEach((b, i) => {
            if (b.hidup <= 0) return;
            b.hidup -= dt; b.vy -= b.berat * dt;
            const rem = Math.pow(b.pipih ? 0.35 : 0.12, dt); b.vx *= rem; b.vz *= rem; if (! b.berat) b.vy *= rem;
            b.x += b.vx * dt; b.y = Math.max(0.04, b.y + b.vy * dt); b.z += b.vz * dt;
            const s = b.hidup <= 0 ? 0 : b.besar * Math.min(1, (b.hidup / b.umur) * 2.5);
            bantu.position.set(b.x, b.y, b.z); bantu.rotation.set(b.p + b.hidup * 9, b.p, b.hidup * 7); bantu.scale.set(s, b.pipih ? s * 0.15 : s, s); bantu.updateMatrix(); butir.setMatrixAt(i, bantu.matrix);
        });
        butir.instanceMatrix.needsUpdate = true;
    };
    const layang = [];
    A.terbang = (s, x, y, z, lama = 1.6, vy = 0.8) => { s.position.set(x, y, z); scene.add(s); layang.push({ s, vy, lama, umur: 0, w: s.scale.x, h: s.scale.y }); };
    A.popup = (teks, warna, o, y = 2.3) => A.terbang(A.tempel(teks, warna, 1.9), o.x, y, o.z);
    A.guncang = (n) => { if (! tenang) guncang = Math.max(guncang, n); };
    A.getar = (p) => { if (navigator.userActivation?.hasBeenActive) navigator.vibrate?.(p); };

    // ---------------------------------------------------------------- perabot: dipasin ke kotak tabrakannya
    cfg.halangan.forEach(([x1, z1, x2, z2, jenis, putar]) => {
        const m = A.model(jenis), kotak = new THREE.Box3(), u = new THREE.Vector3();
        m.geometry.computeBoundingBox(); kotak.copy(m.geometry.boundingBox).getSize(u);
        const lebar = putar % 2 ? z2 - z1 : x2 - x1, dalam = putar % 2 ? x2 - x1 : z2 - z1, sx = lebar / u.x, sz = dalam / u.z, c = kotak.getCenter(new THREE.Vector3());
        const g = new THREE.Group();
        m.scale.set(sx, jepit((sx + sz) / 2, 0.8, 1.25), sz); m.position.set(-c.x * sx, 0, -c.z * sz); g.add(m);
        g.position.set((x1 + x2) / 2, 0, (z1 + z2) / 2); g.rotation.y = putar * Math.PI / 2; scene.add(g);
    });

    // ---------------------------------------------------------------- orang
    const orang = {};
    A.orang = orang;
    Object.entries(cfg.orang).forEach(([idT, o], i) => {
        const id = Number(idT), [x, z, a] = cfg.awal[id], warna = o.warna ?? warnaPemain(o, WARNA[i % 8]), g = new THREE.Group(), bdn = new THREE.Group(), hewan = hewanUntuk(cfg.orang, id, warna), kulit = o.tim ? warna : warnaHewan(hewan, warna);
        g.rotation.order = 'YXZ'; bdn.add(A.mesh(badan(hewan, kulit, false)));
        const kaki = [-0.12, 0.12].map((kx) => { const k = A.mesh(kakiKecil(kulit)); k.position.x = kx; g.add(k); return k; });
        const tgn = [-1, 1].map((s) => { const m = A.mesh(cetakHewan('cakar', kulit)); m.scale.x = s; m.userData.s = s; bdn.add(m); pasangLengan(bdn, m, s, kulit, bdn.children[0].material); return m; });
        const lukis = (img) => (c) => {
            c.save(); c.beginPath(); c.arc(96, 96, 86, 0, 7); c.fillStyle = warna; c.fill(); c.clip();
            if (img) { const s = Math.min(img.width, img.height); c.drawImage(img, (img.width - s) / 2, (img.height - s) / 2, s, s, 10, 10, 172, 172); } else { huruf(c, 110); c.fillText(o.emoji || '🙂', 96, 104); }
            c.restore(); c.lineWidth = 10; c.strokeStyle = '#FFFFFF'; c.beginPath(); c.arc(96, 96, 86, 0, 7); c.stroke();
        };
        const muka = kartu(192, 192, lukis(), 0.76, false);
        if (o.foto) { const img = new Image(); img.onload = () => muka.ulang(lukis(img)); img.src = o.foto; }
        pasangTudung(muka, warna, hewan);
        const nama = A.tulisan(id === cfg.saya ? 'Kamu' : o.nama, warna, 1.4);
        g.add(bdn); scene.add(g, muka, nama);
        orang[id] = { id, nama: id === cfg.saya ? 'Kamu' : o.nama, tim: o.tim, warna, g, bdn, kaki, tgn, muka, label: nama, x, z, a, y: 0, jalan: 0, langkah: Math.random() * 6, buf: [], telat: 0.25, tunda: 0.3, x_: null, tp: 0, oleng: 0, rebah: 0, tembus: 1, kepala: new THREE.Vector3(), ukuranMuka: 0.76 };
    });
    const me = orang[cfg.saya];
    Object.assign(me, { vx: 0, vz: 0 });
    A.me = me;
    const cincin = A.datar(new THREE.RingGeometry(0.42, 0.52, 32), '#FFFFFF', 0.95);

    // ---------------------------------------------------------------- jam, jaringan, kejadian
    let selisihJam, no = 0, noPakai = 0, diJalan = 0, terakhir = 0, mati = false, tKirim, nomor = null, guncang = 0;
    A.kini = () => performance.now() / 1000 + (selisihJam ?? 0);
    const main = GAME[cfg.game](A);
    const terima = ({ k, n }) => {
        A.st = k;
        for (const [id, [x, z, a, g, w, tp, isi]] of Object.entries(k.p)) {
            const o = orang[id];
            if (! o) continue;
            o.isi = isi;
            if (tp !== o.tp) { o.tp = tp; o.buf = []; main.dipindah?.(o); Object.assign(o, { x, z }); if (o === me) me.vx = me.vz = 0; continue; }
            const q = o.buf.at(-1);
            if (o !== me && (! q || w > q.t)) { o.buf.push({ t: w, x, z, a, g }); if (o.buf.length > 12) o.buf.shift(); const l = jepit(n - w, 0.05, 0.8); o.telat += (l - o.telat) * (l > o.telat ? 0.4 : 0.12); }
        }
        main.terima?.(k.x);
        const akhir = k.kejadian.at(-1)?.n ?? 0;
        if (nomor !== null) k.kejadian.filter((q) => q.n > nomor).forEach((q) => main.kejadian(q, orang[q.p], orang[q.k ?? q.d]));
        nomor = Math.max(nomor ?? 0, akhir);
    };
    const kirim = async (aksi) => {
        const n = ++no, q = (v) => Math.round(v * 100) / 100;
        if (! aksi) diJalan++;
        terakhir = performance.now();
        try {
            const r = await fetch(cfg.url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ t: cfg.token, x: q(me.x), z: q(me.z), a: q(me.a), g: me.jalan, tp: me.tp, w: selisihJam === undefined ? undefined : Math.round(A.kini() * 1000) / 1000, ...(aksi ? { aksi } : {}) }) });
            if (r.ok && ! mati) {
                const j = await r.json(), beda = j.n - performance.now() / 1000;
                selisihJam = selisihJam === undefined || Math.abs(beda - selisihJam) > 1 ? beda : selisihJam * 0.9 + beda * 0.1;
                if (n > noPakai) { noPakai = n; terima(j); }
            }
        } catch { /* coba lagi */ }
        if (! aksi) diJalan--;
    };
    const jadwal = () => { if (mati) return; if (diJalan < 3 && performance.now() - terakhir >= (santai() ? 700 : (me.jalan ? 130 : 165) * longgar(Object.keys(orang).length))) kirim(); tKirim = setTimeout(jadwal, 30); };
    A.siap = (nama) => (A.st?.jeda?.[nama] ?? 0) <= A.kini();
    A.sisa = (nama) => Math.max(0, Math.ceil((A.st?.jeda?.[nama] ?? 0) - A.kini()));
    A.aksi = kirim;

    // ---------------------------------------------------------------- gerak sendiri
    const tombol = {}, stik = { x: 0, y: 0 }, R = 0.32;
    const dorong = (x, z) => {
        for (let k = 0; k < 2; k++) for (const [a, b, c, d] of cfg.halangan) {
            const px = jepit(x, a, c), pz = jepit(z, b, d), dx = x - px, dz = z - pz, j = Math.hypot(dx, dz);
            if (j >= R) continue;
            if (j > 0.0001) { x = px + (dx / j) * R; z = pz + (dz / j) * R; continue; }
            const q = [[x - a, a - R, z], [c - x, c + R, z], [z - b, x, b - R], [d - z, x, d + R]].sort((m, n) => m[0] - n[0])[0];
            x = q[1]; z = q[2];
        }
        x = jepit(x, R, L - R); z = jepit(z, R, D - R);
        return main.batas ? main.batas(x, z) : [x, z];
    };
    const gerakSaya = (dt) => {
        let ix = (tombol.d || tombol.arrowright ? 1 : 0) - (tombol.a || tombol.arrowleft ? 1 : 0) + stik.x, iz = (tombol.s || tombol.arrowdown ? 1 : 0) - (tombol.w || tombol.arrowup ? 1 : 0) + stik.y;
        const p = Math.hypot(ix, iz), kec = A.t < 1.2 ? 0 : main.kecepatan();
        if (kec === null) return; // digerakkan gamenya sendiri
        if (p > 1) { ix /= p; iz /= p; }
        [ix, iz] = main.belok?.(ix, iz) ?? [ix, iz];
        const f = 1 - Math.exp(-dt * 13);
        me.vx += (ix * kec - me.vx) * f; me.vz += (iz * kec - me.vz) * f;
        [me.x, me.z] = dorong(me.x + me.vx * dt, me.z + me.vz * dt);
        const v = Math.hypot(me.vx, me.vz);
        me.jalan = v > 0.3 ? (v > 5 ? 2 : 1) : 0;
        if (p > 0.1 && v > 0.3) me.a += selisihSudut(Math.atan2(me.vx, me.vz), me.a) * (1 - Math.exp(-dt * 14));
    };
    const gambarOrang = (o, jam, dt) => {
        if (o !== me && ! main.atur?.(o, jam) && o.buf.length) {
            const b = o.buf; let i = b.length - 1;
            while (i > 0 && b[i - 1].t > jam) i--;
            const q = b[i], p = b[i - 1], f = p ? jepit((jam - p.t) / Math.max(0.001, q.t - p.t), 0, 1) : 1;
            // Kabar terbarunya belum datang: teruskan arah larinya sebentar, jangan berhenti mendadak
            const lebih = p && q.g && i === b.length - 1 ? jepit(jam - q.t, 0, 0.22) / Math.max(0.08, q.t - p.t) : 0;
            let x = p ? campur(p.x, q.x, f + lebih) : q.x, z = p ? campur(p.z, q.z, f + lebih) : q.z; if (q.g) { const n = lebih ? 4 : 0, dx = x - q.x, dz = z - q.z; if (n) { x = q.x; z = q.z; for (let i = 0; i < n; i++) [x, z] = dorong(x + dx / n, z + dz / n); } else [x, z] = dorong(x, z); } /* tebakannya jangan nembus tembok */ const h = Math.hypot(x - o.x, z - o.z) > 4 ? 1 : 1 - Math.exp(-dt * 24);
            o.x += (x - o.x) * h; o.z += (z - o.z) * h; o.a += selisihSudut(q.a, o.a) * h; o.jalan = q.g;
        } else if (o === me) main.atur?.(o, A.kini());
        const lari = o.jalan > 0, rb = o.rebah;
        o.langkah += dt * (o.jalan === 2 ? 17 : lari ? 12 : 0);
        const ayun = lari ? Math.abs(Math.sin(o.langkah)) : 0, muncul = membal(A.t / 0.7);
        if (lari && Math.floor(o.langkah / Math.PI) !== o.ketuk) { o.ketuk = Math.floor(o.langkah / Math.PI); A.sembur(o.jalan === 2 ? 3 : 1, o.x, 0.08, o.z, { kec: 0.9, naik: 0.6, umur: 0.45, besar: o.jalan === 2 ? 0.24 : 0.14 }); }
        o.g.position.set(o.x, o.y + ayun * 0.08 + rb * 0.12, o.z);
        o.g.rotation.set(-rb * 1.45, o.a, 0);
        o.g.scale.setScalar(muncul);
        const miring = o.oleng * Math.sin(A.t * 5) * 0.28;
        o.bdn.rotation.set(lari ? (o.jalan === 2 ? 0.28 : 0.12) : 0, 0, miring + (lari ? Math.sin(o.langkah) * 0.08 : 0));
        o.bdn.scale.set(1 - ayun * 0.03, 1 + ayun * 0.05 + (lari ? 0 : Math.sin(A.t * 2.6 + o.id) * 0.015), 1);
        o.kaki.forEach((k, i) => { const q = o.langkah + i * Math.PI; k.position.z = lari ? Math.sin(q) * 0.2 : 0; k.position.y = lari ? Math.max(0, Math.cos(q)) * 0.12 : 0; k.visible = ! o.duduk; });
        o.tgn.forEach((m) => { const s = m.userData.s, q = Math.sin(o.langkah + (s > 0 ? 0 : Math.PI)); o.angkat ? m.position.set(s * 0.24, 1.0, 0.28) : m.position.set(s * 0.33, 0.5 + q * 0.06, lari ? q * 0.18 : 0); });
        o.kepala.set(-miring * 0.9, 1.24 + ayun * 0.03, lari ? 0.12 : 0).applyEuler(o.g.rotation).multiplyScalar(muncul).add(o.g.position);
        o.muka.position.copy(o.kepala); o.muka.scale.setScalar(o.ukuranMuka * muncul); o.muka.material.rotation = -miring;
        o.label.position.set(o.x, o.y + 2.16 - rb * 0.8, o.z);
        o.muka.material.opacity = o.label.material.opacity = o.tembus; o.g.visible = o.tembus > 0.3;
        main.hias?.(o, dt);
    };

    // ---------------------------------------------------------------- kamera, peta kecil, perulangan
    const lihat = new THREE.Vector3(me.x, 0, me.z), lensa = [9.8, 7.2, 0, 0.4, 0]; // tinggi, mundur, menatap ke depan sejauh, tinggi tatapan, geser tatapan ke samping
    const gerakKamera = (dt) => {
        const potret = kamera.aspect < 0.9, f = 1 - Math.exp(-dt * 5), [tx, tz, jauh, sudut = [9.8, 7.2, 0, 0.4, 0]] = main.kamera?.(potret) ?? [jepit(me.x, potret ? 1.8 : 3.2, L - (potret ? 1.8 : 3.2)), jepit(me.z, 2, D - 3), potret ? 1.75 : 1.5] /* ikut sampai mentok tembok */;
        lihat.x += (tx - lihat.x) * f; lihat.z += (tz - lihat.z) * f;
        guncang *= Math.exp(-dt * 6); lensa.forEach((v, i) => (lensa[i] += (sudut[i] - v) * f));
        const m = jauh * (1 + 0.7 * Math.pow(1 - jepit((A.t - 0.2) / 1.5, 0, 1), 3));
        kamera.position.set(lihat.x + Math.sin(A.t * 71) * guncang * 0.4, lensa[0] * m, lihat.z + lensa[1] * m); kamera.lookAt(lihat.x + lensa[4], lensa[3], lihat.z - lensa[2]);
        matahari.target.position.set(lihat.x, 0, lihat.z); matahari.position.set(lihat.x - 6, 16, lihat.z + 6);
    };
    const peta = hook.peta?.getContext('2d');
    const gambarPeta = () => {
        const s = hook.peta.width / L;
        peta.fillStyle = main.latarPeta ?? '#F4E7D0'; peta.fillRect(0, 0, 999, 999); main.peta?.(peta, s);
        peta.fillStyle = '#B9A58A'; cfg.halangan.forEach(([a, b, c, d]) => peta.fillRect(a * s, b * s, (c - a) * s, (d - b) * s));
        Object.values(orang).forEach((o) => { if (o.tembus < 0.3) return; peta.beginPath(); peta.arc(o.x * s, o.z * s, o === me ? 7 : 5.5, 0, 7); peta.fillStyle = o.titik ?? o.warna; peta.fill(); peta.lineWidth = o === me ? 4 : 1.5; peta.strokeStyle = o === me ? '#FFFFFF' : '#1E1E1E'; peta.stroke(); });
    };
    let lalu = performance.now(), raf = 0, lambat = 0, hitung = 0, tPeta = 0, bingkaiKe = 0;
    const langkah = (jamKini) => {
        if (mati) return;
        raf = requestAnimationFrame(langkah);
        const asli = (jamKini - lalu) / 1000, dt = Math.min(0.05, Math.max(0.001, asli));
        lalu = jamKini; A.t += dt;
        gerakSaya(dt);
        // Tiap orang punya jedanya sendiri: satu HP yang sinyalnya jelek nggak bikin semuanya ikut telat
        Object.values(orang).forEach((o) => { o.tunda += jepit(jepit(o.telat + 0.05, 0.12, 0.7) - o.tunda, -0.25 * dt, 0.4 * dt); gambarOrang(o, A.kini() - o.tunda, dt); });
        main.bingkai?.(dt);
        cincin.position.set(me.x, 0.04, me.z); cincin.visible = me.tembus > 0.3; cincin.scale.setScalar(1 + Math.sin(A.t * 5) * 0.05);
        for (let i = layang.length - 1; i >= 0; i--) { const q = layang[i]; q.umur += dt; q.s.position.y += dt * q.vy; const m = membal(q.umur / 0.3); q.s.scale.set(q.w * m, q.h * m, 1); q.s.material.opacity = jepit((q.lama - q.umur) * 3, 0, 1); if (q.umur > q.lama) { scene.remove(q.s); if (! q.s.bersama) q.s.material.map.dispose(); q.s.material.dispose(); layang.splice(i, 1); } }
        gerakButir(dt); gerakKamera(dt);
        if (++bingkaiKe % 2 === 0) renderer.shadowMap.needsUpdate = true;
        renderer.render(scene, kamera);
        if (peta && A.t - tPeta > 0.15) { tPeta = A.t; gambarPeta(); }
        // HP-nya kewalahan? Turunkan mutu gambar sedikit demi sedikit
        if (A.t > 2 && asli < 0.2) { lambat += asli; if (++hitung === 50) { const rata = lambat / 50; if (rata > 0.024 && rasio > 1) { rasio = rasio > 1.25 ? 1.25 : 1; renderer.setPixelRatio(rasio); ukur(); } else if (rata > 0.036 && matahari.castShadow) matahari.castShadow = false; else if (rata > 0.036 && rasio > 0.8) { rasio = 0.8; renderer.setPixelRatio(rasio); ukur(); } lambat = hitung = 0; } }
    };
    const ukur = () => {
        const w = induk.clientWidth, h = induk.clientHeight;
        if (! w || ! h) return;
        renderer.setSize(w, h, false); kamera.aspect = w / h; kamera.updateProjectionMatrix(); renderer.render(scene, kamera);
    };
    const pengukur = new ResizeObserver(ukur);
    main.panaskan?.(() => renderer.render(scene, kamera)); // siapin semua panggung di awal, biar ganti babak nggak tersendat
    pengukur.observe(induk); ukur();
    raf = requestAnimationFrame(langkah); jadwal();

    return {
        stik, tombol, pencet: (i) => { const b = main.tombol()[i]; if (b?.aktif) b.klik(); }, daftarTombol: () => main.tombol(), info: () => main.info?.() ?? {},
        tutup() {
            mati = true; cancelAnimationFrame(raf); clearTimeout(tKirim); pengukur.disconnect();
            scene.traverse((o) => { o.geometry?.dispose(); [o.material].flat().forEach((m) => { m?.map?.dispose(); m?.dispose(); }); });
            simpanan.forEach((q) => q.map.dispose());
            suasana.dispose(); pmrem.dispose(); renderer.dispose(); renderer.forceContextLoss();
        },
    };
}
