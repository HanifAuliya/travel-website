// Petak Umpet Kantor: dunia 3D (gerak, kamera, tabrakan, animasi, kirim-terima posisi). Dimuat belakangan
// oleh umpet.js, jadi three.js cuma diunduh kalau game ini dibuka.
import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { badan, kakiKecil, model, ruangan } from './umpet-aset';
import { pasangTudung } from './orang-aset';
import { hewanUntuk, warnaHewan } from './hewan-aset';

const JARAK = 1.9; // jarak nangkep di HP (server lebih longgar, karena posisi orang lain kelihatan telat)
const TUNDA = 0.45;
const ASAP = ['#FFFFFF', '#F1E8DC', '#DDE6F0'];
const PESTA = ['#FF7A59', '#FFD666', '#36E0C8', '#8E6CEF', '#FF5C8A', '#5CC1F2'];

let ac = null;
function bunyi(f, lama = 0.12, jenis = 'sine', keras = 0.08, jeda = 0, ke = null) {
    try {
        ac ??= new (window.AudioContext || window.webkitAudioContext)();
        const t = ac.currentTime + jeda;
        const o = ac.createOscillator();
        const g = ac.createGain();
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
const suara = {
    plop: (k = 1) => { bunyi(320, 0.14, 'sine', 0.12 * k, 0, 880); bunyi(900, 0.06, 'triangle', 0.04 * k, 0.07); },
    senggol: () => bunyi(190 + Math.random() * 70, 0.09, 'triangle', 0.05, 0, 120),
    langkah: () => bunyi(130 + Math.random() * 30, 0.05, 'sine', 0.035, 0, 80),
    ayun: () => bunyi(700, 0.12, 'sine', 0.05, 0, 240),
    salah: () => { bunyi(220, 0.16, 'square', 0.05, 0, 170); bunyi(160, 0.3, 'square', 0.05, 0.15, 110); },
    kena: () => { bunyi(110, 0.25, 'triangle', 0.16, 0, 55); [523, 659, 784, 1046, 1318].forEach((f, i) => bunyi(f, 0.24, 'triangle', 0.07, 0.08 + i * 0.075)); },
    mulai: () => [392, 523, 784].forEach((f, i) => bunyi(f, 0.2, 'triangle', 0.08, i * 0.12)),
};

const jepit = (v, a, b) => Math.max(a, Math.min(b, v));
/** Muncul membal: 0 → lewat sedikit → 1 */
const membal = (p) => (p <= 0 ? 0 : p >= 1 ? 1 : 1 + 2.2 * Math.pow(p - 1, 3) + 1.2 * Math.pow(p - 1, 2));
const halus = (p) => p * p * (3 - 2 * p);
const selisihSudut = (a, b) => Math.atan2(Math.sin(a - b), Math.cos(a - b));

export function buatDunia(kanvas, cfg, hook) {
    const peta = cfg.peta;
    const [L, D] = peta.ukuran;
    const sayaPencari = cfg.pencari.includes(cfg.saya);
    const tenang = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // ---------------------------------------------------------------- panggung
    const renderer = new THREE.WebGLRenderer({ canvas: kanvas, antialias: true, powerPreference: 'high-performance' });
    let rasio = Math.min(window.devicePixelRatio || 1, 1.75);
    renderer.setPixelRatio(rasio);
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.toneMapping = THREE.NeutralToneMapping;
    renderer.toneMappingExposure = 1.05;
    const scene = new THREE.Scene();
    scene.background = new THREE.Color(peta.latar);
    scene.fog = new THREE.Fog(peta.latar, 24, 52);
    const pmrem = new THREE.PMREMGenerator(renderer);
    const suasana = pmrem.fromScene(new RoomEnvironment(), 0.04);
    scene.environment = suasana.texture;
    scene.environmentIntensity = 0.38;
    scene.add(new THREE.HemisphereLight('#FFFFFF', peta.lantai[1], 0.95));
    const matahari = new THREE.DirectionalLight(peta.cahaya, 2.3);
    matahari.castShadow = true;
    matahari.shadow.mapSize.set(1024, 1024);
    Object.assign(matahari.shadow.camera, { left: -13, right: 13, top: 13, bottom: -13, near: 1, far: 40 });
    matahari.shadow.bias = -0.0006;
    matahari.shadow.normalBias = 0.03;
    matahari.shadow.radius = 5;
    scene.add(matahari, matahari.target);
    const kamera = new THREE.PerspectiveCamera(42, 1, 0.1, 90);
    const bahan = new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 0.6, metalness: 0.04 });
    const bahanHantu = new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 0.6, transparent: true, opacity: 0.4 });

    const perabot = ruangan(scene, peta, bahan, renderer, cfg.foto);
    const foto = scene.userData.foto;

    // ---------------------------------------------------------------- ruangan gelap
    // Pencari cuma lihat isi ruangan yang dia masuki (plus ruangan sebelah kalau berdiri di pintunya).
    const bahanGelap = new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 0.9, color: '#4A4F66' });
    const ruangDi = (x, z) => Math.max(0, peta.ruang.findIndex(([a, b, c, d]) => x >= a && x <= c && z >= b && z <= d));
    const kamar = peta.ruang.map(([a, b, c, d]) => {
        const m = new THREE.Mesh(new THREE.PlaneGeometry(c - a, d - b), new THREE.MeshBasicMaterial({ color: '#1B1E30', transparent: true, opacity: 0, depthWrite: false, fog: false }));
        m.rotation.x = -Math.PI / 2;
        m.position.set((a + c) / 2, 0.03, (b + d) / 2);
        m.renderOrder = -1;
        scene.add(m);
        return { m, x: (a + c) / 2, z: (b + d) / 2, terang: true, nyala: 1 };
    });
    const pintuKamar = peta.pintu.map(([x, z, lebar = 1.6]) => ({ x, z, dekat: lebar / 2 + 0.15, kamar: [...new Set([[-0.3, 0], [0.3, 0], [0, -0.3], [0, 0.3]].map(([p, q]) => ruangDi(x + p, z + q)))] }));
    const nyalakan = (dt) => {
        const batas = sayaPencari && st.fase === 'cari';
        const lihat = batas ? new Set([ruangDi(me.x, me.z)]) : null;
        if (batas) pintuKamar.forEach((p) => { if (Math.hypot(p.x - me.x, p.z - me.z) < p.dekat) p.kamar.forEach((k) => lihat.add(k)); });
        kamar.forEach((k, i) => {
            const terang = ! batas || lihat.has(i);
            if (terang && ! k.terang) bunyi(420, 0.16, 'sine', 0.05, 0, 840);
            k.terang = terang;
            k.nyala = jepit(k.nyala + (terang ? dt * 3.2 : -dt * 2.6), 0, 1);
            k.m.material.opacity = (1 - k.nyala) * 0.62;
            k.m.visible = k.nyala < 1;
        });
    };
    /** Seberapa kelihatan isi ruangan di titik ini (0–1), membal waktu lampunya nyala */
    const tampak = (x, z) => membal(kamar[ruangDi(x, z)].nyala);

    // ---------------------------------------------------------------- barang & orang
    /** Mesh barang yang bisa goyang. `w` = goyangan (sisa tenaga), `muncul` = kapan mulai membal masuk. */
    const benda = (jenis, x, z, a) => {
        const m = new THREE.Mesh(model(jenis), bahan);
        m.position.set(x, 0, z);
        m.rotation.y = a;
        m.castShadow = m.receiveShadow = true;
        scene.add(m);
        return { m, jenis, x, z, a, w: 0, arah: 0, fase: 0, r: peta.jenis[jenis][2] };
    };
    const pusat = [cfg.awal[cfg.saya]?.[0] ?? L / 2, cfg.awal[cfg.saya]?.[1] ?? D / 2];
    const barang = cfg.barang.map(([j, x, z, a], i) => ({ ...benda(j, x, z, a), idx: i, tunda: 0.35 + Math.hypot(x - pusat[0], z - pusat[1]) * 0.07 }));
    perabot.forEach((m) => { m.userData.tunda = 0.1 + Math.hypot(m.position.x - pusat[0], m.position.z - pusat[1]) * 0.07; });

    const gambarSprite = (w, h, lukis) => {
        const c = document.createElement('canvas');
        c.width = w; c.height = h;
        const t = new THREE.CanvasTexture(c);
        t.colorSpace = THREE.SRGBColorSpace;
        const ulang = () => { const g = c.getContext('2d'); g.clearRect(0, 0, w, h); lukis(g); t.needsUpdate = true; };
        const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: t, transparent: true, depthWrite: false, toneMapped: false, fog: false }));
        ulang();
        return { s, ulang };
    };
    const kepala = (o) => {
        let foto = null;
        const k = gambarSprite(192, 192, (g) => {
            g.save();
            g.beginPath(); g.arc(96, 96, 86, 0, 7); g.fillStyle = o.warna; g.fill(); g.clip();
            if (foto) {
                const s = Math.min(foto.width, foto.height);
                g.drawImage(foto, (foto.width - s) / 2, (foto.height - s) / 2, s, s, 10, 10, 172, 172);
            } else {
                g.font = '110px sans-serif'; g.textAlign = 'center'; g.textBaseline = 'middle'; g.fillText(o.emoji || '🙂', 96, 104);
            }
            g.restore();
            g.lineWidth = 10; g.strokeStyle = '#FFFFFF'; g.beginPath(); g.arc(96, 96, 86, 0, 7); g.stroke();
        });
        if (o.foto) {
            const img = new Image();
            img.onload = () => { foto = img; k.ulang(); };
            img.src = o.foto;
        }
        k.s.scale.set(0.66, 0.66, 1);
        return k.s;
    };
    const papanNama = (teks, warna) => {
        const { s } = gambarSprite(320, 80, (g) => {
            g.font = '800 38px "Plus Jakarta Sans", sans-serif';
            const w = Math.min(310, g.measureText(teks).width + 44);
            g.fillStyle = '#1E1E1E'; g.beginPath(); g.roundRect(160 - w / 2, 8, w, 62, 31); g.fill();
            g.fillStyle = warna; g.beginPath(); g.roundRect(160 - w / 2 + 5, 13, w - 10, 52, 26); g.fill();
            g.fillStyle = '#FFFFFF'; g.textAlign = 'center'; g.textBaseline = 'middle'; g.fillText(teks, 160, 41, 280);
        });
        s.material.depthTest = false;
        s.renderOrder = 5;
        s.scale.set(1.28, 0.32, 1);
        return s;
    };

    const orang = {};
    for (const [idTeks, o] of Object.entries(cfg.orang)) {
        const id = Number(idTeks);
        const pencari = cfg.pencari.includes(id);
        const [x, z, a] = cfg.awal[id] ?? [...pusat, 0];
        const g = new THREE.Group();
        const mat = id === cfg.saya && ! pencari ? bahanHantu : bahan;
        const hewan = hewanUntuk(cfg.orang, id, o.warna), kulit = warnaHewan(hewan, o.warna), tubuh = new THREE.Mesh(badan(hewan, kulit, pencari, true), mat);
        const kaki = [-0.12, 0.12].map((kx) => { const k = new THREE.Mesh(kakiKecil(kulit), mat); k.position.x = kx; g.add(k); k.castShadow = true; return k; });
        tubuh.castShadow = true;
        const muka = kepala(o);
        muka.position.y = 1.32; pasangTudung(muka, o.warna, hewan, mat === bahanHantu ? { bahan: mat } : {});
        g.add(tubuh, muka);
        const nama = papanNama(o.nama, o.warna);
        scene.add(g, nama);
        orang[id] = { id, pencari, g, tubuh, kaki, muka, nama, x, z, a, g2: 0, jalan: 0, langkah: Math.random() * 6, samar: null, buf: [], tangkap: null };
    }
    const me = orang[cfg.saya];
    Object.assign(me, { vx: 0, vz: 0 });

    // Penunjuk sasaran pencari
    const cincin = new THREE.Mesh(new THREE.RingGeometry(0.86, 1, 40), new THREE.MeshBasicMaterial({ color: '#FFD666', transparent: true, opacity: 0.95, toneMapped: false, depthWrite: false }));
    cincin.rotation.x = -Math.PI / 2;
    cincin.position.y = 0.025;
    const panah = new THREE.Mesh(new THREE.ConeGeometry(0.13, 0.26, 4), new THREE.MeshBasicMaterial({ color: '#FFD666', toneMapped: false }));
    panah.rotation.x = Math.PI;
    cincin.visible = panah.visible = false;
    scene.add(cincin, panah);

    // Sorotan berkala: lingkaran & tiang cahaya di daerah orang sembunyi. Titik tengahnya digeser, jadi yang ketahuan daerahnya, bukan barangnya.
    const RS = 2.1;
    const kabut = document.createElement('canvas');
    kabut.width = 1; kabut.height = 64;
    { const g = kabut.getContext('2d'), w = g.createLinearGradient(0, 0, 0, 64); w.addColorStop(0, 'rgba(255,255,255,0)'); w.addColorStop(1, 'rgba(255,255,255,1)'); g.fillStyle = w; g.fillRect(0, 0, 1, 64); }
    const cahaya = (geo, terang, map = null) => {
        const m = new THREE.Mesh(geo, new THREE.MeshBasicMaterial({ color: '#FF4FA3', map, transparent: true, opacity: 0, side: THREE.DoubleSide, depthTest: false, depthWrite: false, toneMapped: false, fog: false }));
        m.renderOrder = 4;
        m.userData.terang = terang;
        return m;
    };
    const buatSorot = () => {
        const g = new THREE.Group();
        const datar = [cahaya(new THREE.CircleGeometry(RS, 48), 0.26), cahaya(new THREE.RingGeometry(RS - 0.1, RS, 64), 0.95)];
        datar.forEach((m) => { m.rotation.x = -Math.PI / 2; m.position.y = 0.05; });
        const tiang = cahaya(new THREE.CylinderGeometry(RS, RS, 3.2, 40, 1, true), 0.3, new THREE.CanvasTexture(kabut));
        tiang.position.y = 1.6;
        g.add(...datar, tiang);
        // Panah di kaki pencari, nunjuk ke sorotan yang di luar layar
        const arah = cahaya(new THREE.ShapeGeometry(new THREE.Shape([[0.5, 0], [-0.25, 0.3], [-0.08, 0], [-0.25, -0.3]].map(([x, y]) => new THREE.Vector2(x, y)))), 0.95);
        arah.rotation.order = 'YXZ';
        arah.position.y = 0.06;
        g.visible = arah.visible = false;
        scene.add(g, arah);
        return { g, arah, sisa: 0 };
    };
    const LAMA_SOROT = 5;
    const nyalakanSorot = (o, ke) => {
        const s = (o.sorot ??= buatSorot());
        const acak = (n) => { const v = Math.sin(o.id * 12.9898 + ke * 78.233 + n) * 43758.5453; return v - Math.floor(v); }; // sama di semua HP
        const sudut = acak(1) * Math.PI * 2, geser = 0.4 + acak(2) * 1.1;
        s.g.position.set(jepit(o.x + Math.cos(sudut) * geser, 0.6, L - 0.6), 0, jepit(o.z + Math.sin(sudut) * geser, 0.6, D - 0.6));
        s.sisa = LAMA_SOROT;
    };
    const gambarSorot = (o, dt) => {
        const s = o.sorot;
        if (! s) return;
        s.sisa = bersembunyi(o) && st.fase === 'cari' ? Math.max(0, s.sisa - dt) : 0;
        s.g.visible = s.sisa > 0;
        const umur = LAMA_SOROT - s.sisa;
        const kuat = Math.min(1, umur * 3, s.sisa * 1.2) * (tenang ? 1 : 0.82 + Math.sin(umur * 6) * 0.18);
        const besar = tenang ? 1 : membal(jepit(umur * 2, 0, 1));
        s.g.scale.set(besar, 1, besar);
        const dx = s.g.position.x - me.x, dz = s.g.position.z - me.z, j = Math.hypot(dx, dz);
        s.arah.visible = s.g.visible && sayaPencari && j > 4;
        s.arah.position.x = me.x + (dx / (j || 1)) * 1.35;
        s.arah.position.z = me.z + (dz / (j || 1)) * 1.35;
        s.arah.rotation.set(-Math.PI / 2, Math.atan2(dx, dz) - Math.PI / 2, 0);
        [...s.g.children, s.arah].forEach((m) => (m.material.opacity = m.userData.terang * kuat));
    };

    // ---------------------------------------------------------------- butiran (asap, konfeti, debu)
    const N = 220;
    const butir = new THREE.InstancedMesh(new THREE.IcosahedronGeometry(0.5, 1), new THREE.MeshLambertMaterial({ emissive: '#FFFFFF', emissiveIntensity: 0.12 }), N);
    butir.frustumCulled = false;
    butir.instanceMatrix.setUsage(THREE.DynamicDrawUsage);
    const isiButir = Array.from({ length: N }, () => ({ hidup: 0 }));
    const bantu = new THREE.Object3D();
    const warnaBantu = new THREE.Color();
    bantu.scale.setScalar(0);
    bantu.updateMatrix();
    for (let i = 0; i < N; i++) { butir.setMatrixAt(i, bantu.matrix); butir.setColorAt(i, warnaBantu.set('#FFF')); }
    scene.add(butir);
    let giliranButir = 0;
    const sembur = (n, x, y, z, { warna = ASAP, kec = 2, naik = 1.5, berat = 0, umur = 0.7, besar = 0.3, pipih = false } = {}) => {
        for (let i = 0; i < n; i++) {
            const a = Math.random() * Math.PI * 2;
            const v = kec * (0.4 + Math.random() * 0.6);
            isiButir[giliranButir] = { hidup: umur * (0.7 + Math.random() * 0.5), umur, x, y, z, vx: Math.cos(a) * v, vy: naik * (0.4 + Math.random()), vz: Math.sin(a) * v, berat, besar: besar * (0.6 + Math.random() * 0.7), pipih, p: Math.random() * 6 };
            butir.setColorAt(giliranButir, warnaBantu.set(warna[Math.floor(Math.random() * warna.length)]));
            giliranButir = (giliranButir + 1) % N;
        }
        butir.instanceColor.needsUpdate = true;
    };
    const gerakButir = (dt) => {
        isiButir.forEach((b, i) => {
            if (b.hidup <= 0) return;
            b.hidup -= dt;
            b.vy -= b.berat * dt;
            const rem = Math.pow(b.pipih ? 0.35 : 0.06, dt);
            b.vx *= rem; b.vz *= rem;
            if (! b.berat) b.vy *= rem;
            b.x += b.vx * dt; b.y = Math.max(0.03, b.y + b.vy * dt); b.z += b.vz * dt;
            const p = Math.max(0, b.hidup / b.umur);
            const s = b.hidup <= 0 ? 0 : b.besar * (b.pipih ? Math.min(1, p * 3) : Math.sin(Math.min(1, p) * Math.PI * 0.85 + 0.3));
            bantu.position.set(b.x, b.y, b.z);
            bantu.rotation.set(b.p + b.hidup * 9, b.p, b.hidup * 7);
            bantu.scale.set(s, b.pipih ? s * 0.15 : s, s);
            bantu.updateMatrix();
            butir.setMatrixAt(i, bantu.matrix);
        });
        butir.instanceMatrix.needsUpdate = true;
    };

    // ---------------------------------------------------------------- penyamaran
    const pasangSamar = (o, jenis, diam = false) => {
        if (! jenis || o.samar?.jenis === jenis) return;
        if (o.samar) scene.remove(o.samar.m);
        o.samar = benda(jenis, o.x, o.z, o.a);
        if (! diam) {
            o.samar.lahir = 0;
            o.samar.w = 0.6;
            if (kamar[ruangDi(o.x, o.z)].terang) sembur(16, o.x, 0.4, o.z, { kec: 2.6, naik: 1.6, umur: 0.6, besar: 0.42 });
            suara.plop(o === me ? 1 : redam(o));
        }
    };
    const redam = (o) => jepit(1 - Math.hypot(o.x - me.x, o.z - me.z) / 14, 0.12, 1);
    const goyang = (b, tenaga, dx = 0, dz = 1) => { if (b.w < tenaga) { b.w = tenaga; b.arah = Math.atan2(dx, dz); b.fase = 0; } };

    // ---------------------------------------------------------------- status dari server
    let st = { fase: cfg.fase, ketemu: [], tebakan: [], kejadian: [] };
    let nomor = null;
    let akhir = 0;
    let sorotKe = null;
    let pilihLokal = 0;
    let guncang = 0;
    let zum = 0;
    const tanda = {};
    const status = (baru) => {
        const lama = st;
        st = baru;
        akhir = performance.now() + st.sisa * 1000;
        if (lama.fase === 'sembunyi' && st.fase === 'cari') {
            suara.mulai();
            sorotKe = 0;
        }
        for (const i of st.tebakan) {
            if (tanda[i]) continue;
            const { s } = gambarSprite(96, 96, (g) => {
                g.fillStyle = '#1E1E1E'; g.beginPath(); g.arc(48, 48, 44, 0, 7); g.fill();
                g.fillStyle = '#FFFFFF'; g.beginPath(); g.arc(48, 48, 37, 0, 7); g.fill();
                g.strokeStyle = '#2FAE66'; g.lineWidth = 11; g.lineCap = g.lineJoin = 'round'; g.beginPath(); g.moveTo(31, 50); g.lineTo(44, 63); g.lineTo(66, 36); g.stroke();
            });
            s.scale.setScalar(0.001);
            barang[i].m.geometry.boundingBox ?? barang[i].m.geometry.computeBoundingBox();
            s.position.set(barang[i].x, barang[i].m.geometry.boundingBox.max.y + 0.32, barang[i].z);
            scene.add(s);
            tanda[i] = s;
        }
        const terbaru = st.kejadian.at(-1)?.n ?? 0;
        if (nomor !== null) st.kejadian.filter((k) => k.n > nomor).forEach(kejadian);
        nomor = Math.max(nomor ?? 0, terbaru);
        if (me.samar && st.samar && performance.now() - pilihLokal > 2500) pasangSamar(me, st.samar);
        if (st.fase === 'hasil' && lama.fase === 'cari') Object.values(orang).filter((o) => bersembunyi(o) && o.samar).forEach((o, i) => setTimeout(() => {
            goyang(o.samar, 0.7);
            sembur(18, o.x, 0.9, o.z, { warna: PESTA, kec: 3, naik: 5, berat: 9, umur: 1.3, besar: 0.17, pipih: true });
            suara.plop(0.8);
        }, 350 + i * 260));
    };
    const ketemu = (o) => st.ketemu.includes(o.id);
    const bersembunyi = (o) => ! o.pencari && ! ketemu(o);
    const kejadian = (k) => {
        if (k.jenis === 'ubah') {
            hook.pesan(sayaPencari ? 'Semua yang sembunyi barusan berubah! 🔄' : bersembunyi(me) ? 'Kamu berubah! Cari posisi yang pas 🔄' : 'Semua berubah! 🔄', 'info');
            return;
        }
        const oleh = orang[k.oleh];
        if (k.jenis === 'ketemu') {
            const o = orang[k.siapa];
            if (! o) return;
            o.tangkap = 0;
            if (o.samar) { scene.remove(o.samar.m); }
            sembur(22, o.x, 0.5, o.z, { kec: 3.4, naik: 2, umur: 0.7, besar: 0.5 });
            sembur(46, o.x, 0.9, o.z, { warna: PESTA, kec: 4.2, naik: 6.5, berat: 10, umur: 1.6, besar: 0.18, pipih: true });
            suara.kena();
            navigator.vibrate?.([40, 40, 90]);
            if (! tenang) { guncang = 0.35; zum = 1; }
            hook.pesan(k.siapa === cfg.saya ? `Ketahuan sama ${cfg.orang[k.oleh]?.nama ?? 'pencari'}! 😱` : k.oleh === cfg.saya ? `Kena! ${cfg.orang[k.siapa].nama} ketahuan 🎉` : `${cfg.orang[k.siapa].nama} ketahuan! 🎉`, 'kena');
        } else {
            const b = barang[k.barang];
            goyang(b, 1, b.x - (oleh?.x ?? b.x), b.z - (oleh?.z ?? b.z - 1));
            sembur(10, b.x, 0.4, b.z, { warna: ['#FF8A80', '#FFFFFF'], kec: 2, naik: 1.4, umur: 0.5, besar: 0.26 });
            if (k.oleh === cfg.saya) {
                suara.salah();
                navigator.vibrate?.(80);
                hook.pesan(`Itu ${peta.jenis[b.jenis][0].toLowerCase()} beneran 😅`, 'salah');
            }
        }
    };

    // ---------------------------------------------------------------- gerak
    const tombol = {};
    const stik = { x: 0, y: 0 };
    const halangan = peta.halangan;
    const dorong = (x, z, r) => {
        x = jepit(x, r, L - r); z = jepit(z, r, D - r);
        for (let k = 0; k < 2; k++) {
            for (const [a, b, c, d] of halangan) {
                const px = jepit(x, a, c), pz = jepit(z, b, d);
                const dx = x - px, dz = z - pz;
                const j = Math.hypot(dx, dz);
                if (j >= r) continue;
                if (j > 0.0001) { x = px + (dx / j) * r; z = pz + (dz / j) * r; continue; }
                // Pusatnya di dalam kotak → keluar lewat sisi terdekat
                const keluar = [[x - a, a - r, z], [c - x, c + r, z], [z - b, x, b - r], [d - z, x, d + r]].sort((p, q) => p[0] - q[0])[0];
                x = keluar[1]; z = keluar[2];
            }
        }
        return [jepit(x, r, L - r), jepit(z, r, D - r)];
    };
    const bolehGerak = () => t > 1.9 && st.fase !== 'hasil' && ! (sayaPencari && st.fase === 'sembunyi');
    const gerakSaya = (dt) => {
        let ix = (tombol.d || tombol.arrowright ? 1 : 0) - (tombol.a || tombol.arrowleft ? 1 : 0) + stik.x;
        let iz = (tombol.s || tombol.arrowdown ? 1 : 0) - (tombol.w || tombol.arrowup ? 1 : 0) + stik.y;
        const p = Math.hypot(ix, iz);
        if (p > 1) { ix /= p; iz /= p; }
        if (! bolehGerak()) ix = iz = 0;
        me.ngebut = Math.max(0, (me.ngebut ?? 0) - dt);
        if (me.ngebut > 0 && p < 0.1) { ix = Math.sin(me.a); iz = Math.cos(me.a); } // stik dilepas: lurus ke depan
        const kec = me.pencari ? 4.1 : ketemu(me) ? 4.4 : me.ngebut > 0 ? 6 : st.fase === 'cari' ? 3.4 : 4;
        const f = 1 - Math.exp(-dt * 13);
        me.vx += (ix * kec - me.vx) * f;
        me.vz += (iz * kec - me.vz) * f;
        const v = Math.hypot(me.vx, me.vz);
        me.jalan = v > 0.25 ? (me.ngebut > 0 ? 2 : 1) : 0;
        const r = me.samar && bersembunyi(me) ? me.samar.r : cfg.jari;
        [me.x, me.z] = dorong(me.x + me.vx * dt, me.z + me.vz * dt, r);
        if ((p > 0.1 || me.ngebut > 0) && me.jalan) me.a += selisihSudut(Math.atan2(me.vx, me.vz), me.a) * (1 - Math.exp(-dt * 11));
        // Nyenggol barang: goyang. Yang palsu goyangnya sama persis, jadi nggak bisa buat ngetes.
        if (me.jalan && ! ketemu(me)) {
            const calon = [...barang, ...Object.values(orang).filter((o) => o !== me && o.samar && bersembunyi(o)).map((o) => o.samar)];
            for (const b of calon) {
                const dx = b.m.position.x - me.x, dz = b.m.position.z - me.z;
                if (Math.hypot(dx, dz) < b.r + r * 0.85 && kamar[ruangDi(b.m.position.x, b.m.position.z)].terang && dx * me.vx + dz * me.vz > 0 && b.w < 0.12) {
                    goyang(b, 0.55, dx, dz);
                    suara.senggol();
                }
            }
        }
    };
    const putarUlang = (o, jam) => {
        const b = o.buf;
        if (! b.length) return;
        let i = b.length - 1;
        while (i > 0 && b[i - 1].t > jam) i--;
        const kini = b[i], tadi = b[i - 1];
        let { x, z, a } = kini;
        let g = kini.g;
        if (tadi && jam < kini.t) {
            const f = jepit((jam - tadi.t) / Math.max(0.001, kini.t - tadi.t), 0, 1);
            x = tadi.x + (kini.x - tadi.x) * f;
            z = tadi.z + (kini.z - tadi.z) * f;
            a = tadi.a + selisihSudut(kini.a, tadi.a) * f;
            g = tadi.g || kini.g;
        }
        if (g) [x, z] = dorong(x, z, 0.2); // jangan motong sudut tembok
        const f = Math.hypot(x - o.x, z - o.z) > 3 ? 1 : 0.35;
        o.x += (x - o.x) * f; o.z += (z - o.z) * f; o.a += selisihSudut(a, o.a) * f; o.jalan = g;
    };

    // ---------------------------------------------------------------- gambar tiap benda
    const gambarBenda = (b, dt, skala = 1, lompat = 0) => {
        b.fase += dt;
        b.w *= Math.exp(-dt * 3.4);
        const w = b.w < 0.004 ? 0 : b.w;
        const g = Math.sin(b.fase * 21) * w;
        const s = 1 + Math.cos(b.fase * 24) * w * 0.16;
        b.m.scale.set(skala / Math.sqrt(s), skala * s, skala / Math.sqrt(s));
        b.m.position.y = lompat;
        b.m.rotation.set(Math.cos(b.arah) * g * 0.26, b.a, -Math.sin(b.arah) * g * 0.26, 'YXZ');
    };
    const gambarOrang = (o, dt) => {
        o.langkah += dt * (o.jalan === 2 ? 19 : o.jalan ? 11 : 0);
        const ayun = o.jalan ? Math.abs(Math.sin(o.langkah)) : 0;
        if (o.jalan && Math.floor(o.langkah / Math.PI) !== o.ketuk) {
            o.ketuk = Math.floor(o.langkah / Math.PI);
            if (o === me || o.pencari) suara.langkah();
            const ngebut = o.jalan === 2;
            if (kamar[ruangDi(o.x, o.z)].terang) sembur(ngebut ? 6 : 2, o.x, 0.08, o.z, ngebut ? { kec: 1.3, naik: 0.9, umur: 0.9, besar: 0.3 } : { kec: 0.7, naik: 0.5, umur: 0.4, besar: 0.12 });
        }
        const kena = o.tangkap !== null && o.tangkap < 1.7;
        const jadiBarang = bersembunyi(o) && o.samar;
        const kelihatan = ! jadiBarang && (o.pencari || kena || (o === me && ketemu(o)));
        o.g.visible = kelihatan && ! (sayaPencari && st.fase === 'sembunyi' && ! o.pencari);
        if (o.samar) {
            o.samar.m.visible = Boolean(jadiBarang);
            if (jadiBarang) {
                o.samar.lahir = Math.min(1, (o.samar.lahir ?? 1) + dt * 2.6);
                o.samar.m.position.x = o.x; o.samar.m.position.z = o.z;
                o.samar.a = o.a;
                const t2 = tampak(o.x, o.z);
                o.samar.m.visible = t2 > 0;
                gambarBenda(o.samar, dt, membal(o.samar.lahir) * t2, ayun * 0.16);
                if (o.jalan) o.samar.m.rotation.z += Math.sin(o.langkah) * 0.1;
                if (o.jalan === 2) o.samar.m.rotation.x += 0.28; // condong ke depan
            }
        }
        if (kelihatan) {
            let naik = ayun * 0.07, putar = 0, skala = 1;
            if (kena) {
                o.tangkap += dt;
                const p = o.tangkap / 1.7;
                naik = Math.sin(Math.min(1, p * 1.15) * Math.PI) * 1.9;
                putar = halus(Math.min(1, p)) * Math.PI * 6;
                skala = o === me ? 1 : membal(jepit(p * 6, 0, 1)) * (1 - halus(jepit((p - 0.72) / 0.28, 0, 1)));
            }
            const tarik = o.ayunTebak > 0 ? Math.sin((1 - o.ayunTebak) * Math.PI) : 0;
            o.ayunTebak = Math.max(0, (o.ayunTebak ?? 0) - dt * 3.2);
            o.g.position.set(o.x, naik, o.z);
            o.g.rotation.y = o.a + putar;
            o.g.scale.set(skala * (1 - ayun * 0.03), skala * (1 + ayun * 0.05), skala);
            o.tubuh.rotation.x = (o.jalan ? 0.1 : 0) + tarik * 0.55;
            o.tubuh.rotation.z = Math.sin(o.langkah) * (o.jalan ? 0.07 : 0);
            o.tubuh.scale.y = 1 + (o.jalan ? 0 : Math.sin(t * 2.4 + o.id) * 0.015);
            o.muka.position.set(0, 1.32 + ayun * 0.04, tarik * 0.3);
            o.muka.material.opacity = o === me && ketemu(o) ? 0.55 : 1;
            o.kaki.forEach((k, i) => {
                const s = Math.sin(o.langkah + i * Math.PI);
                k.position.z = o.jalan ? s * 0.17 : 0;
                k.position.y = o.jalan ? Math.max(0, Math.cos(o.langkah + i * Math.PI)) * 0.1 : 0;
            });
        }
        // Nama yang nyamar cuma kelihatan sama sesama yang sembunyi (dan pas hasil dibuka)
        o.nama.visible = (o.g.visible && ! kena) || Boolean(jadiBarang && (! sayaPencari || st.fase === 'hasil'));
        const tinggi = jadiBarang ? (o.samar.m.geometry.boundingBox ?? (o.samar.m.geometry.computeBoundingBox(), o.samar.m.geometry.boundingBox)).max.y + 0.3 : 2.05;
        o.nama.scale.set(1.28 + luas * 1.5, 0.32 + luas * 0.375, 1);
        o.nama.position.set(o.x, tinggi + luas * 0.3 + (st.fase === 'hasil' && jadiBarang ? Math.abs(Math.sin(t * 4)) * 0.22 : 0), o.z);
    };

    // ---------------------------------------------------------------- sasaran pencari
    let sasaran = null;
    let kunciSasaran = 0;
    let jedaTebak = 0;
    const calonSasaran = () => [
        ...barang.filter((b) => ! st.tebakan.includes(b.idx) && kamar[ruangDi(b.x, b.z)].terang).map((b) => ({ x: b.x, z: b.z, b, target: b.idx, jenis: 'barang' })),
        ...Object.values(orang).filter((o) => bersembunyi(o) && o.samar && kamar[ruangDi(o.x, o.z)].terang).map((o) => ({ x: o.x, z: o.z, b: o.samar, target: o.id, jenis: 'orang' })),
    ];
    const cariSasaran = () => {
        const boleh = sayaPencari && st.fase === 'cari';
        const semua = boleh ? calonSasaran() : [];
        const jarak = (c) => Math.hypot(c.x - me.x, c.z - me.z);
        const tetap = kunciSasaran > t && sasaran ? semua.find((c) => c.b === sasaran.b && jarak(c) < JARAK + 0.4) : null;
        const baru = tetap ?? semua.filter((c) => jarak(c) < JARAK).map((c) => {
            const j = jarak(c) || 0.01;
            return { ...c, nilai: j - 0.7 * (((c.x - me.x) / j) * Math.sin(me.a) + ((c.z - me.z) / j) * Math.cos(me.a)) };
        }).sort((a, b) => a.nilai - b.nilai)[0] ?? null;
        if (baru?.b !== sasaran?.b) {
            if (baru) bunyi(1150, 0.035, 'sine', 0.025);
            hook.sasaran(baru ? peta.jenis[baru.b.jenis][0] : null);
        }
        sasaran = baru;
        cincin.visible = panah.visible = Boolean(sasaran);
        if (sasaran) {
            const s = (sasaran.b.r + 0.16) * (1 + Math.sin(t * 7) * 0.05);
            cincin.scale.setScalar(s);
            cincin.position.x += (sasaran.x - cincin.position.x) * 0.35; cincin.position.z += (sasaran.z - cincin.position.z) * 0.35;
            const g = sasaran.b.m.geometry;
            if (! g.boundingBox) g.computeBoundingBox();
            panah.position.set(cincin.position.x, g.boundingBox.max.y + 0.38 + Math.abs(Math.sin(t * 5)) * 0.14, cincin.position.z);
            panah.rotation.y = t * 3;
        }
    };
    const tebak = () => {
        if (! sasaran || jedaTebak > t || ! bolehGerak()) return;
        jedaTebak = t + 0.9;
        const s = sasaran;
        me.a = Math.atan2(s.x - me.x, s.z - me.z);
        me.ayunTebak = 1;
        suara.ayun();
        setTimeout(() => { goyang(s.b, 0.45, s.x - me.x, s.z - me.z); hook.aksi('tebak', s.target, { jenis: s.jenis }); }, 170);
    };
    const pembidik = new THREE.Raycaster();
    const ketuk = (e) => {
        if (! sayaPencari || st.fase !== 'cari') return;
        const k = kanvas.getBoundingClientRect();
        pembidik.setFromCamera(new THREE.Vector2(((e.clientX - k.left) / k.width) * 2 - 1, -((e.clientY - k.top) / k.height) * 2 + 1), kamera);
        const calon = calonSasaran();
        const kena = pembidik.intersectObjects(calon.map((c) => c.b.m), false)[0];
        const c = kena && calon.find((x) => x.b.m === kena.object);
        if (c && Math.hypot(c.x - me.x, c.z - me.z) < JARAK + 0.4) { sasaran = c; kunciSasaran = t + 3; hook.sasaran(peta.jenis[c.b.jenis][0]); }
    };

    // ---------------------------------------------------------------- jaringan (irama kiriman tetap, lihat catatan di kapal.js)
    let selisihJam, butuh = TUNDA, tunda = TUNDA, no = 0, noPakai = 0, diJalan = 0, terakhir = 0, mati = false, tKirim;
    const kirim = async () => {
        const n = ++no;
        diJalan++;
        terakhir = performance.now();
        const bulat = (v) => Math.round(v * 100) / 100;
        const w = selisihJam === undefined ? undefined : Math.round((performance.now() / 1000 + selisihJam) * 1000) / 1000;
        try {
            const r = await fetch(cfg.url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ t: cfg.token, r: cfg.ronde, x: bulat(me.x), z: bulat(me.z), a: bulat(me.a), g: me.jalan, w }) });
            if (r.ok && ! mati) {
                const j = await r.json();
                if (n > noPakai && j.r === cfg.ronde) { noPakai = n; terima(j); }
            }
        } catch { /* coba lagi */ }
        diJalan--;
    };
    const jadwal = () => {
        if (mati) return;
        if (diJalan < 2 && performance.now() - terakhir >= (me.jalan ? 200 : 330)) kirim();
        tKirim = setTimeout(jadwal, 50);
    };
    const terima = ({ s, n }) => {
        const beda = n - performance.now() / 1000;
        selisihJam = selisihJam === undefined || Math.abs(beda - selisihJam) > 1 ? beda : selisihJam * 0.9 + beda * 0.1;
        butuh *= 0.985;
        for (const [id, [x, z, a, g, w, samar]] of Object.entries(s)) {
            const o = orang[id];
            if (! o || o === me) continue;
            if (samar && ! o.pencari) pasangSamar(o, samar, ! o.samar);
            const akhirnya = o.buf.at(-1);
            if (akhirnya && w <= akhirnya.t) continue;
            if (akhirnya) butuh = Math.max(butuh, n - akhirnya.t);
            else { o.x = x; o.z = z; o.a = a; }
            o.buf.push({ t: w, x, z, a, g });
            if (o.buf.length > 12) o.buf.shift();
        }
    };

    // ---------------------------------------------------------------- kamera & perulangan
    const lihat = new THREE.Vector3(pusat[0], 0, pusat[1]);
    const jauh = new THREE.Vector3(L / 2, 21, D / 2 + 19);
    const posKamera = new THREE.Vector3();
    const gerakKamera = (dt) => {
        const potret = kamera.aspect < 0.9;
        const f = 1 - Math.exp(-dt * 6);
        lihat.x += (jepit(me.x + me.vx * 0.25, Math.min(potret ? 3.8 : 7, L / 2), Math.max(L - (potret ? 3.8 : 7), L / 2)) - lihat.x) * f;
        lihat.z += (jepit(me.z + me.vz * 0.25, 2.6, D - 1.8) - lihat.z) * f;
        const mundur = potret ? 1.42 : 1.25;
        posKamera.set(lihat.x, 10.2 * mundur, lihat.z + 7.6 * mundur);
        let ke = lihat.clone().setY(0.4);
        const awal = halus(jepit((t - 0.5) / 1.6, 0, 1));
        const ujung = st.fase === 'hasil' ? (hasilP = Math.min(1, hasilP + dt * 0.8)) : (hasilP = 0);
        luas = Math.max(1 - awal, halus(ujung) * 0.92);
        scene.fog.near = 24 + luas * 40; // dilihat dari jauh: jangan ketutup kabut
        scene.fog.far = 52 + luas * 60;
        if (luas > 0) {
            const lebar = potret ? 1.4 : 0.92;
            posKamera.lerp(jauh.clone().multiply(new THREE.Vector3(1, lebar, lebar)), luas);
            ke = ke.lerp(new THREE.Vector3(L / 2, 0, D / 2 + (st.fase === 'hasil' ? (potret ? 5 : 2.5) : 0)), luas);
        }
        guncang *= Math.exp(-dt * 6);
        zum *= Math.exp(-dt * 2.6);
        posKamera.x += Math.sin(t * 71) * guncang * 0.5;
        posKamera.y += Math.sin(t * 83) * guncang * 0.5;
        kamera.position.copy(posKamera);
        kamera.lookAt(ke);
        const fov = 42 - zum * 8;
        if (Math.abs(kamera.fov - fov) > 0.01) { kamera.fov = fov; kamera.updateProjectionMatrix(); }
        matahari.target.position.set(lihat.x, 0, lihat.z);
        matahari.position.set(lihat.x - 6, 15, lihat.z + 5);
    };

    let t = 0, hasilP = 0, luas = 1, lalu = performance.now(), raf = 0, lambat = 0, hitung = 0;
    const langkah = (kini) => {
        if (mati) return;
        raf = requestAnimationFrame(langkah);
        const asli = (kini - lalu) / 1000;
        const dt = Math.min(0.05, Math.max(0.001, asli));
        lalu = kini;
        t += dt;

        gerakSaya(dt);
        nyalakan(dt);
        tunda += jepit(jepit(butuh + 0.08, 0.25, 1.2) - tunda, -0.1 * dt, 0.3 * dt);
        const jam = kini / 1000 + (selisihJam ?? 0) - tunda;
        Object.values(orang).forEach((o) => { if (o !== me) putarUlang(o, jam); gambarOrang(o, dt); });
        perabot.forEach((m) => { const p = membal((t - m.userData.tunda) / 0.55); m.scale.set(p, p, p); m.visible = p > 0; if (! m.userData.tembok) m.material = kamar[m.userData.kamar ??= ruangDi(m.position.x, m.position.z)].nyala < 0.5 ? bahanGelap : bahan; });
        barang.forEach((b) => { const p = membal((t - b.tunda) / 0.5) * tampak(b.x, b.z); b.m.visible = p > 0; gambarBenda(b, dt, p); });
        Object.values(tanda).forEach((s) => (s.visible = kamar[ruangDi(s.position.x, s.position.z)].terang) && s.scale.setScalar(s.scale.x + (0.42 - s.scale.x) * (1 - Math.exp(-dt * 9))));

        // Sorotan berkala buat semua yang masih sembunyi
        const sisa = Math.max(0, (akhir - performance.now()) / 1000);
        if (st.fase === 'cari') {
            const ke = Math.floor((cfg.waktuCari - sisa) / cfg.jedaSorot);
            if (sorotKe !== null && ke > sorotKe && sisa > 3) Object.values(orang).filter((o) => bersembunyi(o) && o.samar).forEach((o) => nyalakanSorot(o, ke));
            sorotKe = ke;
        }
        Object.values(orang).forEach((o) => gambarSorot(o, dt));
        cariSasaran();
        if (foto?.userData.siap && t > 1.4 && foto.material.opacity < 1) foto.material.opacity = Math.min(1, foto.material.opacity + dt * 1.6);
        gerakButir(dt);
        gerakKamera(dt);
        renderer.render(scene, kamera);

        // HP keberatan? Turunin ketajaman dulu, baru matiin bayangan
        if (t > 3 && asli < 0.2) {
            lambat += asli; hitung++;
            if (hitung === 90) {
                if (lambat / 90 > 0.03) {
                    if (rasio > 1) { rasio = 1; renderer.setPixelRatio(1); ukur(); } else if (matahari.castShadow) matahari.castShadow = false;
                }
                lambat = hitung = 0;
            }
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
    kanvas.addEventListener('pointerdown', ketuk);
    if (! sayaPencari) pasangSamar(me, cfg.samar, true);
    if (me.samar) me.samar.lahir = -1.6; // muncul setelah kamera sampai
    raf = requestAnimationFrame(langkah);
    jadwal();

    return {
        stik, tombol, status, tebak,
        samar(jenis) { pilihLokal = performance.now(); pasangSamar(me, jenis); },
        kabur() {
            if (! bolehGerak() || ! bersembunyi(me)) return false;
            me.ngebut = 1.5;
            bunyi(260, 0.35, 'sawtooth', 0.05, 0, 900);
            navigator.vibrate?.(30);
            sembur(14, me.x, 0.15, me.z, { kec: 2.4, naik: 1.2, umur: 0.8, besar: 0.36 });
            me.samar && goyang(me.samar, 0.5);
            return true;
        },
        putar() { me.a += Math.PI / 4; me.samar && goyang(me.samar, 0.25); bunyi(520, 0.06, 'triangle', 0.05); },
        tutup() {
            mati = true;
            cancelAnimationFrame(raf);
            clearTimeout(tKirim);
            pengukur.disconnect();
            kanvas.removeEventListener('pointerdown', ketuk);
            scene.traverse((o) => { o.geometry?.dispose(); (Array.isArray(o.material) ? o.material : [o.material]).forEach((m) => { m?.map?.dispose(); m?.dispose(); }); });
            bahanGelap.dispose();
            suasana.dispose();
            pmrem.dispose();
            renderer.dispose();
            renderer.forceContextLoss();
        },
    };
}
