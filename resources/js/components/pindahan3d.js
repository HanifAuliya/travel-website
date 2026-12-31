// Pindahan Rumah: dunia 3D. Gerak perabot dihitung server; di sini diputar ulang dengan halus, ditambah animasi & kirim arah dorong.
import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { pasangLengan, pasangTudung } from './orang-aset';
import { cetakHewan, hewanUntuk } from './hewan-aset';
import { TIM, badan, kakiKecil, modelAlat, modelBarang, modelTruk, rumah } from './pindahan-aset';

const PESTA = ['#FF7A59', '#FFD666', '#36E0C8', '#8E6CEF', '#FF5C8A', '#5CC1F2'];
let ac = null;
function bunyi(f, lama = 0.12, jenis = 'sine', keras = 0.08, jeda = 0, ke = null) {
    try {
        ac ??= new (window.AudioContext || window.webkitAudioContext)();
        const t = ac.currentTime + jeda, o = ac.createOscillator(), g = ac.createGain();
        o.type = jenis;
        o.frequency.setValueAtTime(f, t);
        if (ke) o.frequency.exponentialRampToValueAtTime(ke, t + lama);
        g.gain.setValueAtTime(keras, t);
        g.gain.exponentialRampToValueAtTime(0.0001, t + lama);
        o.connect(g).connect(ac.destination);
        o.start(t);
        o.stop(t + lama);
    } catch { /* tanpa suara */ }
}
const jepit = (v, a, b) => Math.max(a, Math.min(b, v));
const membal = (p) => (p <= 0 ? 0 : p >= 1 ? 1 : 1 + 2.2 * Math.pow(p - 1, 3) + 1.2 * Math.pow(p - 1, 2));
const halus = (p) => p * p * (3 - 2 * p);
const selisihSudut = (a, b) => Math.atan2(Math.sin(a - b), Math.cos(a - b));
const campur = (a, b, f) => a + (b - a) * f;

export function buatDunia(kanvas, cfg, hook) {
    const [L, D] = cfg.ukuran;
    const B = cfg.barang; // jenis → [nama, emoji, lebar, dalam, nilai]
    const tenang = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const renderer = new THREE.WebGLRenderer({ canvas: kanvas, antialias: true, powerPreference: 'high-performance' });
    let rasio = Math.min(window.devicePixelRatio || 1, 1.75);
    renderer.setPixelRatio(rasio);
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.toneMapping = THREE.NeutralToneMapping;
    renderer.toneMappingExposure = 1.05;
    const scene = new THREE.Scene();
    scene.background = new THREE.Color('#A9DDF5');
    const pmrem = new THREE.PMREMGenerator(renderer);
    const suasana = pmrem.fromScene(new RoomEnvironment(), 0.04);
    scene.environment = suasana.texture;
    scene.environmentIntensity = 0.42;
    scene.add(new THREE.HemisphereLight('#FFFFFF', '#D8C09A', 0.9));
    const matahari = new THREE.DirectionalLight('#FFF0D8', 2.2);
    matahari.castShadow = true;
    matahari.shadow.mapSize.set(1024, 1024);
    Object.assign(matahari.shadow.camera, { left: -12, right: 12, top: 12, bottom: -12, near: 1, far: 40 });
    matahari.shadow.bias = -0.0006;
    matahari.shadow.normalBias = 0.03;
    matahari.shadow.radius = 5;
    scene.add(matahari, matahari.target);
    const kamera = new THREE.PerspectiveCamera(42, 1, 0.1, 90);
    const bahan = new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 0.55, metalness: 0.04 });
    const tinggi = rumah(scene, cfg, bahan, renderer);
    const mesh = (geo, mat = bahan) => { const m = new THREE.Mesh(geo, mat); m.castShadow = m.receiveShadow = true; return m; };
    const kartu = (w, h, lukis, lebar) => {
        const c = document.createElement('canvas');
        c.width = w; c.height = h;
        const g = c.getContext('2d');
        const tex = new THREE.CanvasTexture(c);
        tex.colorSpace = THREE.SRGBColorSpace;
        lukis(g);
        const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: tex, transparent: true, depthTest: false, toneMapped: false }));
        s.scale.set(lebar, lebar * h / w, 1);
        s.renderOrder = 5;
        s.ulang = (f) => { g.clearRect(0, 0, w, h); f(g); tex.needsUpdate = true; };
        return s;
    };
    const pil = (teks, warna) => (g) => {
        g.font = '800 46px "Plus Jakarta Sans", sans-serif'; g.textAlign = 'center'; g.textBaseline = 'middle';
        const w = Math.min(376, g.measureText(teks).width + 48);
        g.fillStyle = '#1E1E1E'; g.beginPath(); g.roundRect(192 - w / 2, 10, w, 76, 38); g.fill();
        g.fillStyle = warna; g.beginPath(); g.roundRect(192 - w / 2 + 6, 16, w - 12, 64, 32); g.fill();
        g.fillStyle = '#FFFFFF'; g.fillText(teks, 192, 50, 330);
    };
    const tulisan = (teks, warna, lebar = 1.6) => kartu(384, 96, pil(teks, warna), lebar);

    // ---------------------------------------------------------------- truk & perabot
    const truk = {};
    const perabot = [];
    [1, 2].forEach((t) => {
        const [a, b, c, d] = cfg.truk[t];
        const m = mesh(modelTruk(t));
        m.position.set((a + c) / 2, 0, (b + d) / 2);
        m.rotation.y = t === 1 ? 0 : Math.PI;
        scene.add(m);
        truk[t] = { m, x: (a + c) / 2, z: (b + d) / 2, goyang: 0, arah: t === 1 ? 1 : -1 };
        Object.entries(cfg.awalBarang[t]).forEach(([j, [x, z, sudut]], i) => {
            const g = new THREE.Group();
            g.add(mesh(modelBarang(j)));
            g.rotation.order = 'YXZ';
            scene.add(g);
            const label = tulisan('100%', '#46A05A', 1.05);
            label.visible = false;
            const tegang = kartu(256, 64, () => {}, 1.7);
            tegang.visible = false;
            scene.add(label, tegang);
            perabot.push({ j, t, g, label, tegang, x, z, a: sudut, y: tinggi(x, z), angkat: 0, lompat: 0, vy: 0, utuh: 100, tarik: 0, kirim: 0, sampai: 0, tunda: 0.2 + i * 0.09, v: 0, guncang: 0, plester: [] });
        });
    });
    const cari = (t, j) => perabot.find((o) => o.t === t && o.j === j);
    const lebarPegang = (j) => B[j][2] / 2 + 0.32;
    const titik = (o, h) => { const lx = (h % 2 ? 1 : -1) * lebarPegang(o.j), lz = (h === 1 || h === 2 ? 1 : -1) * B[o.j][3] * 0.27; const s = Math.sin(o.a), c = Math.cos(o.a); return [o.x + lx * c + lz * s, o.z - lx * s + lz * c]; };

    // ---------------------------------------------------------------- orang
    const orang = {};
    const bahanPanah = { 1: new THREE.MeshBasicMaterial({ color: '#FFFFFF', toneMapped: false, transparent: true, depthTest: false }), 2: new THREE.MeshBasicMaterial({ color: '#FFFFFF', toneMapped: false, transparent: true, depthTest: false }) };
    bahanPanah[cfg.tim].color.set('#FFE14D');
    for (const [idTeks, o] of Object.entries(cfg.orang)) {
        const id = Number(idTeks), [x, z, a] = cfg.awal[id], warna = TIM[o.tim].warna;
        const g = new THREE.Group(), bdn = new THREE.Group(), hewan = hewanUntuk(cfg.orang, id, warna);
        g.rotation.order = 'YXZ';
        bdn.add(mesh(badan(hewan, warna, false)));
        const kaki = [-0.12, 0.12].map((kx) => { const k = mesh(kakiKecil(warna)); k.position.x = kx; g.add(k); return k; });
        const tgn = [-1, 1].map((s) => { const m = mesh(cetakHewan('cakar', warna)); m.scale.x = s; m.userData.s = s; bdn.add(m); pasangLengan(bdn, m, s, warna, bdn.children[0].material); return m; });
        const lukis = (img) => (c) => {
            c.save(); c.beginPath(); c.arc(96, 96, 86, 0, 7); c.fillStyle = warna; c.fill(); c.clip();
            if (img) { const s = Math.min(img.width, img.height); c.drawImage(img, (img.width - s) / 2, (img.height - s) / 2, s, s, 10, 10, 172, 172); } else { c.font = '110px sans-serif'; c.textAlign = 'center'; c.textBaseline = 'middle'; c.fillText(o.emoji || '🙂', 96, 104); }
            c.restore(); c.lineWidth = 10; c.strokeStyle = '#FFFFFF'; c.beginPath(); c.arc(96, 96, 86, 0, 7); c.stroke();
        };
        const muka = kartu(192, 192, lukis(), 0.68);
        muka.material.depthTest = true; muka.material.depthWrite = false; muka.renderOrder = 1;
        if (o.foto) { const img = new Image(); img.onload = () => muka.ulang(lukis(img)); img.src = o.foto; }
        pasangTudung(muka, warna, hewan);
        const helm = mesh(modelAlat('helm')); helm.scale.setScalar(0.62);
        helm.rotation.order = 'YXZ';
        const panah = new THREE.Mesh(modelAlat('panah'), bahanPanah[o.tim]);
        panah.renderOrder = 4; panah.visible = false;
        g.add(bdn);
        const nama = tulisan(o.nama, warna, 1.3);
        scene.add(g, muka, helm, nama, panah);
        orang[id] = { id, tim: o.tim, g, bdn, kaki, tgn, muka, helm, nama, panah, x, z, a, y: tinggi(x, z), jalan: 0, langkah: Math.random() * 6, buf: [], pegang: null, dorong: [0, 0], jatuh: 0, rebah: 0 };
    }
    const me = orang[cfg.saya];
    Object.assign(me, { vx: 0, vz: 0, ux: 0, uz: 0 });
    const cincin = new THREE.Mesh(new THREE.RingGeometry(0.3, 0.42, 28), new THREE.MeshBasicMaterial({ color: '#FFE14D', transparent: true, toneMapped: false, depthTest: false }));
    cincin.rotation.x = -Math.PI / 2; cincin.renderOrder = 4; cincin.visible = false;
    scene.add(cincin);

    // ---------------------------------------------------------------- butiran & tulisan melayang
    const N = 220;
    const butir = new THREE.InstancedMesh(new THREE.IcosahedronGeometry(0.5, 1), new THREE.MeshLambertMaterial({ emissive: '#FFFFFF', emissiveIntensity: 0.1 }), N);
    butir.frustumCulled = false;
    const isiButir = Array.from({ length: N }, () => ({ hidup: 0 }));
    const bantu = new THREE.Object3D(), warnaBantu = new THREE.Color();
    bantu.scale.setScalar(0); bantu.updateMatrix();
    for (let i = 0; i < N; i++) { butir.setMatrixAt(i, bantu.matrix); butir.setColorAt(i, warnaBantu.set('#FFF')); }
    scene.add(butir);
    let giliran = 0;
    const sembur = (n, x, y, z, { warna = ['#FFFFFF', '#F1E8DC'], kec = 2, naik = 1.5, berat = 0, umur = 0.7, besar = 0.3, pipih = false } = {}) => {
        for (let i = 0; i < n; i++) {
            const a = Math.random() * Math.PI * 2, v = kec * (0.4 + Math.random() * 0.6);
            isiButir[giliran] = { hidup: umur * (0.7 + Math.random() * 0.5), umur, x, y, z, vx: Math.cos(a) * v, vy: naik * (0.4 + Math.random()), vz: Math.sin(a) * v, berat, besar: besar * (0.6 + Math.random() * 0.7), pipih, p: Math.random() * 6, dasar: tinggi(x, z) };
            butir.setColorAt(giliran, warnaBantu.set(warna[Math.floor(Math.random() * warna.length)]));
            giliran = (giliran + 1) % N;
        }
        butir.instanceColor.needsUpdate = true;
    };
    const gerakButir = (dt) => {
        isiButir.forEach((b, i) => {
            if (b.hidup <= 0) return;
            b.hidup -= dt; b.vy -= b.berat * dt;
            const rem = Math.pow(b.pipih ? 0.35 : 0.1, dt);
            b.vx *= rem; b.vz *= rem;
            if (! b.berat) b.vy *= rem;
            b.x += b.vx * dt; b.y = Math.max(b.dasar + 0.03, b.y + b.vy * dt); b.z += b.vz * dt;
            const p = Math.max(0, b.hidup / b.umur);
            const s = b.hidup <= 0 ? 0 : b.besar * (b.pipih ? Math.min(1, p * 3) : Math.sin(Math.min(1, p) * Math.PI * 0.85 + 0.3));
            bantu.position.set(b.x, b.y, b.z); bantu.rotation.set(b.p + b.hidup * 9, b.p, b.hidup * 7); bantu.scale.set(s, b.pipih ? s * 0.15 : s, s); bantu.updateMatrix();
            butir.setMatrixAt(i, bantu.matrix);
        });
        butir.instanceMatrix.needsUpdate = true;
    };
    const layang = [];
    const popup = (teks, warna, x, y, z) => { const s = tulisan(teks, warna, 1.9); s.position.set(x, y, z); scene.add(s); layang.push({ s, umur: 0 }); };

    // ---------------------------------------------------------------- keadaan dari server
    const st = { 1: null, 2: null };
    const rekam = { 1: [], 2: [] };
    const nomor = { 1: null, 2: null };
    let selisihJam, sibuk = 0, guncang = 0, noPakai = 0;
    const kini = () => performance.now() / 1000 + (selisihJam ?? 0);
    const kejadian = (t, k) => {
        const o = cari(t, k.b), kita = t === cfg.tim, nama = B[k.b][0];
        const tadi = Object.values(orang).filter((q) => q.tadi === o);
        if (k.j === 'kirim') {
            popup(`+${k.nilai}`, '#2FAE66', o.x, tinggi(o.x, o.z) + 2.6, o.z);
            if (kita) { hook.pesan(`${nama} masuk truk! +${k.nilai}`, 'bagus'); [523, 659, 784, 1046].forEach((f, i) => bunyi(f, 0.22, 'triangle', 0.09, i * 0.07)); }
            return;
        }
        o.guncang = 1;
        const y = tinggi(o.x, o.z);
        if (k.j === 'bentur') { sembur(10, o.x, y + 0.7, o.z, { warna: ['#FFFFFF', '#FFD666', '#E9C79B'], kec: 3, naik: 2.4, umur: 0.6, besar: 0.2 }); popup(`−${cfg.bentur}%`, '#E8483F', o.x, y + 2.2, o.z); }
        else {
            o.vy = 3; o.lompat = Math.max(o.lompat, 0.05);
            sembur(24, o.x, y + 0.1, o.z, { kec: 3.6, naik: 1.2, umur: 0.9, besar: 0.45 });
            popup(`−${cfg.jatuh}%`, '#E8483F', o.x, y + 2.2, o.z);
            tadi.forEach((q) => (q.jatuh = 1));
        }
        if (! kita) return;
        bunyi(k.j === 'bentur' ? 150 : 90, 0.25, 'triangle', 0.18, 0, 50);
        if (me.tadi === o && ! tenang) { guncang = k.j === 'bentur' ? 0.2 : 0.4; navigator.userActivation?.hasBeenActive && navigator.vibrate?.(k.j === 'bentur' ? 40 : [60, 40, 120]); }
        hook.pesan({ bentur: `${nama} kebentur!`, jatuh: `Tarik-tarikan! ${nama} jatuh 😱`, luncur: `${nama} meluncur di tangga! 😱` }[k.j], 'jelek');
    };
    const terima = ({ s, k, n }) => {
        for (const t of [1, 2]) {
            const baru = k[t], b = rekam[t];
            if (! b.length || baru.t > b.at(-1).t) { b.push(baru); if (b.length > 14) b.shift(); }
            st[t] = baru;
            const akhir = baru.kejadian.at(-1)?.n ?? 0;
            for (const id in orang) if (orang[id].tim === t) {
                const p = baru.p[id];
                const o = orang[id];
                o.dorong = p ? [p[2], p[3]] : [0, 0];
                const lama = o.pegang;
                o.pegang = p ? { o: cari(t, p[0]), h: p[1] } : null;
                if (o.pegang) o.tadi = o.pegang.o;
                if (lama && ! o.pegang) lepas(o);
                if (o === me && Boolean(lama) !== Boolean(p)) bunyi(p ? 420 : 300, 0.1, 'triangle', 0.1, 0, p ? 760 : 150);
            }
            if (nomor[t] !== null) baru.kejadian.filter((q) => q.n > nomor[t]).forEach((q) => kejadian(t, q));
            nomor[t] = Math.max(nomor[t] ?? 0, akhir);
        }
        for (const [id, [x, z, a, g, w]] of Object.entries(s)) {
            const o = orang[id];
            if (! o || o === me) continue;
            const q = o.buf.at(-1);
            if (q && w <= q.t) continue;
            o.buf.push({ t: w, x, z, a, g });
            if (o.buf.length > 12) o.buf.shift();
        }
        butuh = Math.max(butuh * 0.985, Math.min(0.9, n - k[cfg.tim].t));
        hook.keadaan(st);
    };

    // ---------------------------------------------------------------- gerak sendiri
    const tombol = {}, stik = { x: 0, y: 0 }, R = 0.3;
    const kenaTembok = (x, z) => cfg.tembok[cfg.tim].some(([a, b, c, d]) => Math.hypot(x - jepit(x, a, c), z - jepit(z, b, d)) < R - 0.02);
    /** Baru dilepas: mundur ke arah barang sampai nggak di dalam tembok. */
    function lepas(o) {
        if (o !== me || ! o.tadi) return;
        for (let i = 0; i <= 10; i++) {
            const x = campur(o.x, o.tadi.x, i / 10), z = campur(o.z, o.tadi.z, i / 10);
            if (! kenaTembok(x, z)) { o.x = x; o.z = z; break; }
        }
        o.vx = o.vz = 0;
    }
    const dorong = (x, z) => {
        for (let k = 0; k < 3; k++) {
            if (k < 2) for (const o of perabot) {
                if (o.t !== cfg.tim || o.kirim) continue;
                const s = Math.sin(o.a), c = Math.cos(o.a), dx = x - o.x, dz = z - o.z;
                const lx = dx * c - dz * s, lz = dx * s + dz * c, w = B[o.j][2] / 2, d = B[o.j][3] / 2;
                const px = jepit(lx, -w, w), pz = jepit(lz, -d, d), j = Math.hypot(lx - px, lz - pz);
                if (j >= R) continue;
                let nx, nz;
                if (j > 0.001) { nx = px + ((lx - px) / j) * R; nz = pz + ((lz - pz) / j) * R; } else if (w - Math.abs(lx) < d - Math.abs(lz)) { nx = Math.sign(lx || 1) * (w + R); nz = lz; } else { nx = lx; nz = Math.sign(lz || 1) * (d + R); }
                x = o.x + nx * c + nz * s; z = o.z - nx * s + nz * c;
            }
            for (const [a, b, c, d] of cfg.tembok[cfg.tim]) {
                const px = jepit(x, a, c), pz = jepit(z, b, d), dx = x - px, dz = z - pz, j = Math.hypot(dx, dz);
                if (j >= R) continue;
                if (j > 0.0001) { x = px + (dx / j) * R; z = pz + (dz / j) * R; continue; }
                const keluar = [[x - a, a - R, z], [c - x, c + R, z], [z - b, x, b - R], [d - z, x, d + R]].sort((p, q) => p[0] - q[0])[0];
                x = keluar[1]; z = keluar[2];
            }
        }
        return [x, z];
    };
    let sasaran = null, teksSasaran = null;
    const gerakSaya = (dt) => {
        let ix = (tombol.d || tombol.arrowright ? 1 : 0) - (tombol.a || tombol.arrowleft ? 1 : 0) + stik.x;
        let iz = (tombol.s || tombol.arrowdown ? 1 : 0) - (tombol.w || tombol.arrowup ? 1 : 0) + stik.y;
        const p = Math.hypot(ix, iz);
        if (p > 1) { ix /= p; iz /= p; }
        if (t < 1.6) ix = iz = 0;
        me.ux = ix; me.uz = iz;
        if (me.pegang) { me.dorong = [ix, iz]; return; }
        const kec = me.jatuh > 0 ? 0 : 4.6, f = 1 - Math.exp(-dt * 13);
        me.vx += (ix * kec - me.vx) * f; me.vz += (iz * kec - me.vz) * f;
        [me.x, me.z] = dorong(me.x + me.vx * dt, me.z + me.vz * dt);
        const v = Math.hypot(me.vx, me.vz);
        me.jalan = v > 0.3 ? 1 : 0;
        if (p > 0.1 && v > 0.3) me.a += selisihSudut(Math.atan2(me.vx, me.vz), me.a) * (1 - Math.exp(-dt * 14));
    };
    const cariSasaran = () => {
        let terbaik = null;
        if (st[cfg.tim]?.mulai && ! me.pegang && me.jatuh <= 0) for (const o of perabot) {
            if (o.t !== cfg.tim || o.kirim) continue;
            for (let h = 0; h < 4; h++) {
                if (Object.values(orang).some((q) => q.pegang?.o === o && q.pegang.h === h)) continue;
                const [x, z] = titik(o, h), j = Math.hypot(x - me.x, z - me.z);
                if (j < 1.35 && Math.abs(tinggi(x, z) - me.y) < 0.9 && (! terbaik || j < terbaik.j)) terbaik = { o, h, j, x, z };
            }
        }
        sasaran = terbaik;
        cincin.visible = Boolean(terbaik);
        if (terbaik) { cincin.position.set(terbaik.x, tinggi(terbaik.x, terbaik.z) + 0.05, terbaik.z); cincin.scale.setScalar(1 + Math.sin(t * 7) * 0.1); }
        const kurang = me.pegang && st[cfg.tim] ? st[cfg.tim].butuh - Object.values(orang).filter((q) => q.pegang?.o === me.pegang.o).length : 0;
        const teks = me.pegang ? 'Lepas' : terbaik ? `Angkat ${B[terbaik.o.j][0].toLowerCase()}` : '';
        if (`${teks}${kurang}` !== teksSasaran) { teksSasaran = `${teks}${kurang}`; hook.sasaran(teks, Boolean(me.pegang), Math.max(0, kurang)); }
    };
    const aksi = () => {
        if (sibuk > performance.now()) return;
        if (me.pegang) { sibuk = performance.now() + 900; kirim('lepas'); } else if (sasaran) { sibuk = performance.now() + 900; me.a = Math.atan2(sasaran.o.x - me.x, sasaran.o.z - me.z); kirim('pegang', sasaran.o.j, sasaran.h); }
    };

    // ---------------------------------------------------------------- gambar
    const sudutTruk = [[-1.0, 0.72, -0.6], [-1.0, 0.72, 0.55], [-0.25, 0.72, -0.6], [-0.25, 0.72, 0.55], [-0.8, 1.35, 0], [-0.1, 1.35, 0]];
    const gambarPerabot = (o, jam, dt) => {
        const b = rekam[o.t];
        if (b.length && ! o.kirim) {
            let i = b.length - 1;
            while (i > 0 && b[i - 1].t > jam) i--;
            const q = b[i].b[o.j], p = b[i - 1]?.b[o.j];
            const f = p ? jepit((jam - b[i - 1].t) / Math.max(0.001, b[i].t - b[i - 1].t), 0, 1) : 1;
            const [x, z, a] = p ? [campur(p[0], q[0], f), campur(p[1], q[1], f), p[2] + selisihSudut(q[2], p[2]) * f] : q;
            o.v = campur(o.v, Math.hypot(x - o.x, z - o.z) / dt, 0.2);
            const h = 1 - Math.exp(-dt * 22);
            o.x = campur(o.x, x, h); o.z = campur(o.z, z, h); o.a += selisihSudut(a, o.a) * h;
            o.tarik = q[4];
            if (q[3] !== o.utuh) {
                o.utuh = q[3];
                o.label.ulang(pil(`${o.utuh}%`, o.utuh > 70 ? '#46A05A' : o.utuh > 40 ? '#E59A00' : '#E8483F'));
                while (o.plester.length < Math.min(4, Math.floor((100 - o.utuh) / 15))) { const m = mesh(modelAlat('plester')); const n = o.plester.length; m.position.set((n % 2 ? 0.28 : -0.3) * B[o.j][2], 0.45 + n * 0.12, B[o.j][3] / 2 + 0.03); m.rotation.set(Math.PI / 2, 0, n * 0.8); o.g.add(m); o.plester.push(m); }
            }
            if (q[5] && f >= 1) { o.kirim = q[5]; o.dari = [o.x, o.y, o.z, o.a]; o.sampai = 0; }
        }
        const muncul = membal((t - o.tunda) / 0.55);
        o.label.visible = o.tegang.visible = false;
        if (o.kirim) {
            const tr = truk[o.t], p = o.sampai = Math.min(1, o.sampai + dt / 0.85);
            const [sx, sy, sz] = sudutTruk[(o.kirim - 1) % 6];
            const e = halus(p);
            o.g.position.set(campur(o.dari[0], tr.x + sx * tr.arah, e), campur(o.dari[1], sy, e) + Math.sin(p * Math.PI) * 2.2 + tr.goyang * 0.06, campur(o.dari[2], tr.z + sz, e));
            o.g.rotation.set(0, campur(o.dari[3], 0, e) + e * Math.PI * 2, 0);
            o.g.scale.setScalar(campur(1, 0.46, e));
            if (p >= 1 && ! o.beres) { o.beres = true; tr.goyang = 1; sembur(36, o.g.position.x, 1.6, o.g.position.z, { warna: PESTA, kec: 3.4, naik: 5.5, berat: 9, umur: 1.5, besar: 0.18, pipih: true }); }
            return;
        }
        const pemegang = Object.values(orang).filter((q) => q.pegang?.o === o);
        const naik = pemegang.length >= (st[o.t]?.butuh ?? 2);
        o.angkat += ((naik ? 0.3 : 0) - o.angkat) * (1 - Math.exp(-dt * 9));
        if (o.lompat > 0 || o.vy > 0) { o.vy -= 14 * dt; o.lompat = Math.max(0, o.lompat + o.vy * dt); if (! o.lompat) o.vy = o.vy < -1.5 ? -o.vy * 0.35 : 0; }
        o.guncang *= Math.exp(-dt * 5);
        const s = Math.sin(o.a), c = Math.cos(o.a), l = B[o.j][2] / 2, d = B[o.j][3] / 2;
        const kn = tinggi(o.x + l * c, o.z - l * s), kr = tinggi(o.x - l * c, o.z + l * s), dp = tinggi(o.x + d * s, o.z + d * c), bl = tinggi(o.x - d * s, o.z - d * c);
        const h = 1 - Math.exp(-dt * 14);
        o.y += (Math.max((kn + kr) / 2, (dp + bl) / 2) - o.y) * h;
        o.mz = (o.mz ?? 0) + (Math.atan2(kn - kr, 2 * l) - (o.mz ?? 0)) * h;
        o.mx = (o.mx ?? 0) + (Math.atan2(bl - dp, 2 * d) - (o.mx ?? 0)) * h;
        const jalan = naik && o.v > 0.25, gemetar = o.tarik * 0.09 + o.guncang * 0.12;
        o.g.position.set(o.x + Math.sin(t * 61) * gemetar * 0.5, o.y + o.angkat + o.lompat + (jalan ? Math.abs(Math.sin(t * 9)) * 0.05 : 0), o.z);
        o.g.rotation.set(o.mx + Math.sin(t * 53) * gemetar, o.a, o.mz + Math.sin(t * 47) * gemetar + (jalan ? Math.sin(t * 9) * 0.025 : 0));
        o.g.scale.set(muncul, muncul * (1 - o.guncang * 0.12 * Math.cos(t * 30)), muncul);
        const atas = o.y + (['kulkas', 'lemari'].includes(o.j) ? 2.6 : 2.0);
        if (pemegang.length || o.guncang > 0.05) { o.label.visible = true; o.label.position.set(o.x, atas, o.z); }
        if (o.tarik > 0.05 || (pemegang.length && ! naik)) {
            o.tegang.visible = true;
            o.tegang.position.set(o.x, atas + 0.42, o.z);
            const nilai = naik ? Math.round(o.tarik * 20) : -1;
            if (nilai !== o.nilai) {
                o.nilai = nilai;
                o.tegang.ulang((g) => {
                    g.fillStyle = '#1E1E1E'; g.beginPath(); g.roundRect(4, 8, 248, 48, 24); g.fill();
                    if (nilai >= 0) { g.fillStyle = '#FFFFFF'; g.beginPath(); g.roundRect(12, 16, 232, 32, 16); g.fill(); g.fillStyle = nilai > 11 ? '#FF3B30' : '#FFB52E'; g.beginPath(); g.roundRect(12, 16, Math.max(32, 232 * nilai / 20), 32, 16); g.fill(); }
                    else { g.fillStyle = '#FFE14D'; g.font = '800 27px "Plus Jakarta Sans", sans-serif'; g.textAlign = 'center'; g.textBaseline = 'middle'; g.fillText('Butuh 1 lagi', 128, 34); }
                });
            }
        }
        if (jalan && Math.random() < dt * 7) sembur(1, o.x + (Math.random() - 0.5) * l, o.y + 0.08, o.z, { kec: 0.6, naik: 0.5, umur: 0.5, besar: 0.16 });
    };
    const gambarOrang = (o, jam, dt) => {
        const lamaX = o.x, lamaZ = o.z;
        if (o.pegang) {
            const [x, z] = titik(o.pegang.o, o.pegang.h), f = 1 - Math.exp(-dt * 18);
            o.x += (x - o.x) * f; o.z += (z - o.z) * f;
            o.a += selisihSudut(Math.atan2(o.pegang.o.x - x, o.pegang.o.z - z), o.a) * f;
            o.jalan = o.pegang.o.angkat > 0.1 && Math.hypot(o.x - lamaX, o.z - lamaZ) / dt > 0.25 ? 1 : 0;
        } else if (o !== me && o.buf.length) {
            const b = o.buf;
            let i = b.length - 1;
            while (i > 0 && b[i - 1].t > jam) i--;
            const q = b[i], p = b[i - 1], f = p ? jepit((jam - p.t) / Math.max(0.001, q.t - p.t), 0, 1) : 1;
            let x = p ? campur(p.x, q.x, f) : q.x, z = p ? campur(p.z, q.z, f) : q.z; if (q.g === 1 && o.tim === cfg.tim) [x, z] = dorong(x, z); const h = Math.hypot(x - o.x, z - o.z) > 4 ? 1 : 0.3;
            o.x += (x - o.x) * h; o.z += (z - o.z) * h; o.a += selisihSudut(q.a, o.a) * h; o.jalan = q.g;
        }
        o.y += (tinggi(o.x, o.z) - o.y) * (1 - Math.exp(-dt * 16));
        o.jatuh = Math.max(0, o.jatuh - dt);
        o.rebah += ((o.jatuh > 0 ? 1 : 0) - o.rebah) * (1 - Math.exp(-dt * 12));
        const jalan = o.jalan === 1, rb = o.rebah, bawa = Boolean(o.pegang), [ux, uz] = o.dorong, kuat = bawa ? Math.hypot(ux, uz) : 0;
        o.langkah += dt * (jalan ? (bawa ? 10 : 12) : kuat > 0.2 ? 14 : 0);
        const melangkah = jalan || kuat > 0.2, ayun = melangkah ? Math.abs(Math.sin(o.langkah)) : 0;
        if (jalan && Math.floor(o.langkah / Math.PI) !== o.ketuk) { o.ketuk = Math.floor(o.langkah / Math.PI); sembur(1, o.x, o.y + 0.08, o.z, { kec: 0.8, naik: 0.5, umur: 0.45, besar: 0.13 }); }
        o.g.position.set(o.x, o.y + ayun * 0.07 + rb * 0.12 + Math.sin(rb * Math.PI) * 0.4, o.z);
        o.g.rotation.set(-rb * 1.45, o.a, 0);
        // Badan condong ke arah dorongannya
        const maju = kuat ? ux * Math.sin(o.a) + uz * Math.cos(o.a) : 0, samping = kuat ? ux * Math.cos(o.a) - uz * Math.sin(o.a) : 0;
        o.cx = (o.cx ?? 0) + ((bawa ? maju * 0.38 : jalan ? 0.12 : 0) - (o.cx ?? 0)) * (1 - Math.exp(-dt * 14));
        o.cz = (o.cz ?? 0) + ((bawa ? -samping * 0.3 : 0) - (o.cz ?? 0)) * (1 - Math.exp(-dt * 14));
        o.bdn.rotation.set(o.cx, 0, o.cz + Math.sin(o.langkah) * (melangkah ? 0.07 : 0));
        o.bdn.scale.set(1 - ayun * 0.03, 1 + ayun * 0.05 + (melangkah ? 0 : Math.sin(t * 2.6 + o.id) * 0.015), 1);
        o.kaki.forEach((k, i) => { const q = o.langkah + i * Math.PI; k.position.z = melangkah ? Math.sin(q) * 0.19 : 0; k.position.y = melangkah ? Math.max(0, Math.cos(q)) * 0.11 : rb * Math.abs(Math.sin(t * 16 + i)) * 0.15; });
        o.tgn.forEach((m) => { const s = m.userData.s, q = Math.sin(o.langkah + (s > 0 ? 0 : Math.PI)); bawa ? m.position.set(s * 0.2, 0.5 + o.pegang.o.angkat * 0.5, 0.4) : m.position.set(s * 0.33, 0.5 + q * 0.06 * (jalan ? 1 : 0), q * (jalan ? 0.18 : 0)); });
        const kpl = new THREE.Vector3(o.cz * -0.9, 1.22 + ayun * 0.03, o.cx * 0.9).applyEuler(o.g.rotation).add(o.g.position);
        o.muka.position.copy(kpl);
        o.helm.position.set(kpl.x, kpl.y + 0.38 + Math.sin(rb * Math.PI) * 0.6, kpl.z - 0.28);
        o.helm.rotation.set(-0.1 - rb * 0.9 + o.cx * 0.4, o.a, o.cz * 0.4 + Math.sin(o.langkah) * (jalan ? 0.06 : 0));
        o.nama.position.set(o.x, o.y + 2.24 - rb * 0.8, o.z);
        o.nama.material.opacity = o === me ? jepit(8 - t, 0, 1) : bawa ? 0 : 1;
        o.panah.visible = kuat > 0.15;
        if (o.panah.visible) { const arah = Math.atan2(ux, uz); o.panah.position.set(o.x + Math.sin(arah) * 0.4, o.y + 0.08, o.z + Math.cos(arah) * 0.4); o.panah.rotation.y = arah; o.panah.scale.set(1.15, 1, (0.8 + Math.sin(t * 9) * 0.12) * (0.6 + kuat * 0.6)); }
        if (kuat > 0.5 && ! jalan && Math.random() < dt * 5) sembur(1, kpl.x, kpl.y + 0.3, kpl.z, { warna: ['#8FDCF5', '#BFEFFF'], kec: 1.2, naik: 2, berat: 7, umur: 0.6, besar: 0.11 });
    };

    // ---------------------------------------------------------------- jaringan
    let butuh = 0.3, tunda = 0.35, no = 0, diJalan = 0, terakhir = 0, mati = false, tKirim, arahTadi = '';
    const kirim = async (a, b, h) => {
        const n = ++no;
        if (! a) diJalan++;
        terakhir = performance.now();
        const q = (v) => Math.round(v * 100) / 100;
        try {
            const r = await fetch(cfg.url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ t: cfg.token, x: q(me.x), z: q(me.z), a: q(me.a), g: me.jalan, ux: q(me.ux), uz: q(me.uz), w: selisihJam === undefined ? undefined : Math.round(kini() * 1000) / 1000, ...(a ? { aksi: a, b, h } : {}) }) });
            if (r.ok && ! mati) {
                const j = await r.json(), beda = j.n - performance.now() / 1000;
                selisihJam = selisihJam === undefined || Math.abs(beda - selisihJam) > 1 ? beda : selisihJam * 0.9 + beda * 0.1;
                if (n > noPakai) { noPakai = n; terima(j); }
            }
        } catch { /* coba lagi */ }
        if (a) sibuk = 0; else diJalan--;
    };
    const jadwal = () => {
        if (mati) return;
        // Arah dorong berubah: langsung lapor, biar barangnya cepat nurut
        const arah = me.pegang ? `${Math.round(me.ux * 4)},${Math.round(me.uz * 4)}` : '';
        const lama = performance.now() - terakhir;
        if (diJalan < 2 && (lama >= (me.pegang ? 200 : me.jalan ? 220 : 350) || (arah !== arahTadi && lama > 60))) { arahTadi = arah; kirim(); }
        tKirim = setTimeout(jadwal, 30);
    };

    // ---------------------------------------------------------------- kamera & perulangan
    const lihat = new THREE.Vector3(me.x, 0, me.z - 1.5);
    let t = 0, lalu = performance.now(), raf = 0, lambat = 0, hitung = 0;
    const gerakKamera = (dt) => {
        const potret = kamera.aspect < 0.9, f = 1 - Math.exp(-dt * 4), tepi = potret ? 2.8 : 6;
        lihat.x += (jepit(me.x, tepi, L - tepi) - lihat.x) * f;
        lihat.y += (me.y * 0.8 - lihat.y) * f;
        lihat.z += (jepit(me.z, 3.6, D - 3.6) - (potret ? 0.6 : 0.5) - lihat.z) * f;
        const m = potret ? 1.6 : 1.3, jauh = 1 - halus(jepit((t - 0.4) / 1.8, 0, 1));
        guncang *= Math.exp(-dt * 6);
        const cx = lihat.x + (L / 2 - lihat.x) * jauh;
        kamera.position.set(cx + Math.sin(t * 71) * guncang * 0.4, lihat.y + 10 * m + jauh * 9, lihat.z + 6.6 * m + jauh * 8);
        kamera.lookAt(cx, lihat.y + 0.4, lihat.z);
        matahari.target.position.set(lihat.x, 0, lihat.z);
        matahari.position.set(lihat.x - 5, 15, lihat.z + 6);
    };
    const langkah = (jamKini) => {
        if (mati) return;
        raf = requestAnimationFrame(langkah);
        const asli = (jamKini - lalu) / 1000, dt = Math.min(0.05, Math.max(0.001, asli));
        lalu = jamKini;
        t += dt;
        gerakSaya(dt);
        tunda += jepit(jepit(butuh + 0.12, 0.2, 0.9) - tunda, -0.1 * dt, 0.3 * dt);
        const jam = kini() - tunda;
        perabot.forEach((o) => gambarPerabot(o, jam, dt));
        Object.values(orang).forEach((o) => gambarOrang(o, jam, dt));
        [1, 2].forEach((i) => { const q = truk[i]; q.goyang *= Math.exp(-dt * 4); q.m.rotation.z = Math.sin(t * 22) * q.goyang * 0.05; q.m.scale.y = 1 - q.goyang * 0.08 * Math.cos(t * 22); });
        for (let i = layang.length - 1; i >= 0; i--) { const q = layang[i]; q.umur += dt; q.s.position.y += dt * 0.7; q.s.material.opacity = jepit(2 - q.umur, 0, 1); if (q.umur > 2) { scene.remove(q.s); q.s.material.map.dispose(); q.s.material.dispose(); layang.splice(i, 1); } }
        cariSasaran();
        gerakButir(dt);
        gerakKamera(dt);
        renderer.render(scene, kamera);
        if (t > 3 && asli < 0.2) {
            lambat += asli;
            if (++hitung === 90) { if (lambat / 90 > 0.03) { if (rasio > 1) { rasio = 1; renderer.setPixelRatio(1); ukur(); } else matahari.castShadow = false; } lambat = hitung = 0; }
        }
    };
    const ukur = () => {
        const w = kanvas.parentElement.clientWidth, h = kanvas.parentElement.clientHeight;
        if (! w || ! h) return;
        renderer.setSize(w, h, false);
        kamera.aspect = w / h;
        kamera.updateProjectionMatrix();
    };
    const pengukur = new ResizeObserver(ukur);
    pengukur.observe(kanvas.parentElement);
    ukur();
    raf = requestAnimationFrame(langkah);
    jadwal();

    return {
        stik, tombol, aksi,
        tutup() {
            mati = true;
            cancelAnimationFrame(raf);
            clearTimeout(tKirim);
            pengukur.disconnect();
            scene.traverse((o) => { o.geometry?.dispose(); [o.material].flat().forEach((m) => { m?.map?.dispose(); m?.dispose(); }); });
            suasana.dispose(); pmrem.dispose(); renderer.dispose(); renderer.forceContextLoss();
        },
    };
}
