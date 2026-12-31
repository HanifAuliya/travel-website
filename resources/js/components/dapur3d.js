// Dapur Kacau: dunia 3D (gerak, aksi masak, animasi, kirim-terima keadaan). Dimuat belakangan oleh dapur.js.
import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { pasangLengan, pasangTudung } from './orang-aset';
import { cetakHewan, hewanUntuk } from './hewan-aset';
import { TIM, TINGGI, kakiKecil, koki, modelAlat, modelBahan, modelMeja, ruangan, topi } from './dapur-aset';

const TUNDA = 0.4;
const H = '#2B2D3A';
const KETUK = { potong: 5, cuci: 4 }; // berapa kali pencet sampai beres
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
    ambil: () => bunyi(420, 0.09, 'sine', 0.09, 0, 760),
    taruh: () => bunyi(300, 0.1, 'triangle', 0.1, 0, 150),
    tolak: () => bunyi(190, 0.18, 'square', 0.04, 0, 140),
    potong: () => { bunyi(900, 0.04, 'square', 0.04, 0, 300); bunyi(180, 0.06, 'triangle', 0.1); },
    cuci: () => bunyi(700 + Math.random() * 500, 0.09, 'sine', 0.05, 0, 1500),
    matang: () => [880, 1175].forEach((f, i) => bunyi(f, 0.18, 'triangle', 0.08, i * 0.1)),
    antar: () => [523, 659, 784, 1046].forEach((f, i) => bunyi(f, 0.22, 'triangle', 0.09, i * 0.07)),
    jatuh: () => { bunyi(900, 0.4, 'sine', 0.09, 0, 160); bunyi(90, 0.2, 'triangle', 0.18, 0.38, 50); },
    ngebut: () => bunyi(240, 0.22, 'sawtooth', 0.04, 0, 700),
};
const jepit = (v, a, b) => Math.max(a, Math.min(b, v));
const membal = (p) => (p <= 0 ? 0 : p >= 1 ? 1 : 1 + 2.2 * Math.pow(p - 1, 3) + 1.2 * Math.pow(p - 1, 2));
const halus = (p) => p * p * (3 - 2 * p);
const selisihSudut = (a, b) => Math.atan2(Math.sin(a - b), Math.cos(a - b));

export function buatDunia(kanvas, cfg, hook) {
    const [L, D] = cfg.ukuran;
    const B = cfg.bahan; // jenis → [nama, emoji, potong?, detik masak]
    const tenang = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const renderer = new THREE.WebGLRenderer({ canvas: kanvas, antialias: true, powerPreference: 'high-performance' });
    let rasio = Math.min(window.devicePixelRatio || 1, 1.75);
    renderer.setPixelRatio(rasio);
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.toneMapping = THREE.NeutralToneMapping;
    renderer.toneMappingExposure = 1.05;
    const scene = new THREE.Scene();
    scene.background = new THREE.Color('#FFD9B0');
    const pmrem = new THREE.PMREMGenerator(renderer);
    const suasana = pmrem.fromScene(new RoomEnvironment(), 0.04);
    scene.environment = suasana.texture;
    scene.environmentIntensity = 0.42;
    scene.add(new THREE.HemisphereLight('#FFFFFF', '#F2B98A', 0.9));
    const matahari = new THREE.DirectionalLight('#FFF0D8', 2.2);
    matahari.castShadow = true;
    matahari.shadow.mapSize.set(1024, 1024);
    Object.assign(matahari.shadow.camera, { left: -11, right: 11, top: 11, bottom: -11, near: 1, far: 36 });
    matahari.shadow.bias = -0.0006;
    matahari.shadow.normalBias = 0.03;
    matahari.shadow.radius = 5;
    scene.add(matahari, matahari.target);
    const kamera = new THREE.PerspectiveCamera(42, 1, 0.1, 90);
    const bahan = new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 0.55, metalness: 0.04 });
    const bahanGosong = new THREE.MeshStandardMaterial({ color: '#25211F', roughness: 1 });
    const bahanApi = new THREE.MeshBasicMaterial({ vertexColors: true, toneMapped: false, transparent: true, opacity: 0.9 });
    ruangan(scene, cfg.ukuran, cfg.sekat, bahan, renderer);

    const mesh = (geo, mat = bahan) => { const m = new THREE.Mesh(geo, mat); m.castShadow = m.receiveShadow = true; return m; };
    const tanda = (lukis, s = 0.5) => {
        const c = document.createElement('canvas');
        c.width = c.height = 96;
        lukis(c.getContext('2d'));
        const t = new THREE.CanvasTexture(c);
        t.colorSpace = THREE.SRGBColorSpace;
        const m = new THREE.Sprite(new THREE.SpriteMaterial({ map: t, transparent: true, depthTest: false, toneMapped: false }));
        m.scale.setScalar(s);
        m.renderOrder = 6;
        return m;
    };
    const bulat = (g, warna) => { g.fillStyle = '#1E1E1E'; g.beginPath(); g.arc(48, 48, 44, 0, 7); g.fill(); g.fillStyle = warna; g.beginPath(); g.arc(48, 48, 37, 0, 7); g.fill(); };
    const tulisan = (teks, warna, lebar = 1.6) => {
        const c = document.createElement('canvas');
        c.width = 384; c.height = 96;
        const g = c.getContext('2d');
        g.font = '800 46px "Plus Jakarta Sans", sans-serif'; g.textAlign = 'center'; g.textBaseline = 'middle';
        const w = Math.min(376, g.measureText(teks).width + 48);
        g.fillStyle = '#1E1E1E'; g.beginPath(); g.roundRect(192 - w / 2, 10, w, 76, 38); g.fill();
        g.fillStyle = warna; g.beginPath(); g.roundRect(192 - w / 2 + 6, 16, w - 12, 64, 32); g.fill();
        g.fillStyle = '#FFFFFF'; g.fillText(teks, 192, 50, 330);
        const t = new THREE.CanvasTexture(c);
        t.colorSpace = THREE.SRGBColorSpace;
        const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: t, transparent: true, depthTest: false, toneMapped: false }));
        s.scale.set(lebar, lebar / 4, 1);
        s.renderOrder = 5;
        return s;
    };
    /** Barang utuh: bahan, piring + isinya, atau pisang */
    const rupa = (b, wujud = b.s) => {
        const g = new THREE.Group();
        if (b.j === 'piring') {
            g.add(mesh(modelAlat('piring')));
            b.isi.forEach((j, i) => {
                const m = mesh(modelBahan(j, B[j][3] ? 2 : 1));
                const a = (i / Math.max(1, b.isi.length)) * Math.PI * 2 + 0.5;
                const d = b.isi.length > 1 ? 0.11 : 0;
                m.position.set(Math.sin(a) * d, 0.055 + i * 0.012, Math.cos(a) * d);
                m.scale.setScalar(b.isi.length > 1 ? 0.62 : 0.8);
                g.add(m);
            });
        } else g.add(mesh(b.j === 'pisang' ? modelAlat('pisang') : modelBahan(b.j, wujud), wujud === 3 ? bahanGosong : bahan));
        return g;
    };

    // ---------------------------------------------------------------- meja
    const batang = () => {
        const g = new THREE.Group();
        const kotak = (w, h, warna, z) => { const m = new THREE.Mesh(new THREE.PlaneGeometry(w, h), new THREE.MeshBasicMaterial({ color: warna, toneMapped: false, depthTest: false, transparent: true })); m.position.z = z; m.renderOrder = 6 + z * 10; g.add(m); return m; };
        kotak(0.9, 0.2, '#1E1E1E', 0); kotak(0.82, 0.12, '#FFFFFF', 0.01);
        const isi = kotak(0.82, 0.12, '#46C46A', 0.02);
        g.rotation.x = -0.95;
        g.visible = false;
        g.atur = (p, warna) => { g.visible = true; isi.scale.x = Math.max(0.001, p); isi.position.x = -0.41 * (1 - p); isi.material.color.set(warna); };
        scene.add(g);
        return g;
    };
    const meja = cfg.meja.map(([jenis, x, z, putar, tim], i) => {
        const m = mesh(modelMeja(jenis, tim));
        const a = putar * Math.PI / 2;
        m.position.set(x, 0, z);
        m.rotation.y = a;
        scene.add(m);
        const o = { i, jenis, x, z, a, tim, m, w: 0, kunci: '', isi: null, wadah: new THREE.Group(), tap: 0, tunda: 0.15 + Math.hypot(x - cfg.awal[cfg.saya][0], z - cfg.awal[cfg.saya][1]) * 0.06 };
        o.wadah.position.set(x, TINGGI + (jenis === 'talenan' ? 0.06 : jenis === 'kompor' ? 0.14 : 0), z);
        o.wadah.rotation.y = a;
        scene.add(o.wadah);
        if (jenis === 'kompor') {
            o.wajan = mesh(modelAlat('wajan'));
            o.api = new THREE.Mesh(modelAlat('api'), bahanApi);
            o.wajan.position.set(x, TINGGI + 0.07, z); o.api.position.set(x, TINGGI + 0.02, z);
            o.wajan.rotation.y = 0.35;
            o.api.visible = false;
            o.beres = tanda((g) => { bulat(g, '#46C46A'); g.strokeStyle = '#FFFFFF'; g.lineWidth = 12; g.lineCap = g.lineJoin = 'round'; g.beginPath(); g.moveTo(30, 50); g.lineTo(43, 63); g.lineTo(67, 35); g.stroke(); });
            o.awas = tanda((g) => { bulat(g, '#FF4B3E'); g.fillStyle = '#FFFFFF'; g.font = '900 62px sans-serif'; g.textAlign = 'center'; g.textBaseline = 'middle'; g.fillText('!', 48, 52); }, 0.62);
            [o.beres, o.awas].forEach((s) => { s.position.set(x, 1.75, z); s.visible = false; scene.add(s); });
            scene.add(o.wajan, o.api);
        }
        if (jenis === 'talenan') { o.pisau = mesh(modelAlat('pisau')); scene.add(o.pisau); }
        if (['kompor', 'talenan', 'wastafel'].includes(jenis)) { o.bar = batang(); o.bar.position.set(x, 1.62, z); }
        return o;
    });
    const tumpuk = (o, n, jenis) => {
        if (o.tumpukan === n) return;
        o.tumpukan = n;
        o.wadah.clear();
        for (let i = 0; i < n; i++) { const p = mesh(modelAlat(jenis)); p.position.set(jenis === 'piringkotor' ? -0.3 : 0, 0.05 + i * 0.065, jenis === 'piringkotor' ? 0.1 : 0); p.rotation.y = i * 1.3; o.wadah.add(p); }
        o.w = Math.max(o.w, 0.5);
    };

    // ---------------------------------------------------------------- koki
    const orang = {};
    for (const [idTeks, o] of Object.entries(cfg.orang)) {
        const id = Number(idTeks);
        const [x, z, a] = cfg.awal[id];
        const warna = TIM[o.tim].warna;
        const g = new THREE.Group();
        const badan = new THREE.Group(), hewan = hewanUntuk(cfg.orang, id, warna);
        badan.add(mesh(koki(warna, hewan)));
        const kaki = [-0.12, 0.12].map((kx) => { const k = mesh(kakiKecil(warna)); k.position.x = kx; g.add(k); return k; });
        const tgn = [-1, 1].map((s) => { const m = mesh(cetakHewan('cakar', warna)); m.scale.x = s; m.userData.s = s; badan.add(m); pasangLengan(badan, m, s, warna, badan.children[0].material); return m; });
        const kanvasMuka = document.createElement('canvas');
        kanvasMuka.width = kanvasMuka.height = 192;
        const tex = new THREE.CanvasTexture(kanvasMuka);
        tex.colorSpace = THREE.SRGBColorSpace;
        const lukis = (img) => {
            const c = kanvasMuka.getContext('2d');
            c.save(); c.beginPath(); c.arc(96, 96, 86, 0, 7); c.fillStyle = warna; c.fill(); c.clip();
            if (img) { const s = Math.min(img.width, img.height); c.drawImage(img, (img.width - s) / 2, (img.height - s) / 2, s, s, 10, 10, 172, 172); } else { c.font = '110px sans-serif'; c.textAlign = 'center'; c.textBaseline = 'middle'; c.fillText(o.emoji || '🙂', 96, 104); }
            c.restore(); c.lineWidth = 10; c.strokeStyle = '#FFFFFF'; c.beginPath(); c.arc(96, 96, 86, 0, 7); c.stroke();
            tex.needsUpdate = true;
        };
        lukis();
        if (o.foto) { const img = new Image(); img.onload = () => lukis(img); img.src = o.foto; }
        const muka = new THREE.Sprite(new THREE.SpriteMaterial({ map: tex, transparent: true, depthWrite: false, toneMapped: false }));
        muka.scale.set(0.68, 0.68, 1); pasangTudung(muka, warna, hewan);
        const tp = mesh(topi(warna));
        const bawa = new THREE.Group();
        badan.add(bawa);
        g.add(badan);
        const nama = tulisan(o.nama, warna, 1.35);
        scene.add(g, muka, tp, nama);
        orang[id] = { id, tim: o.tim, g, badan, kaki, tgn, muka, tp, bawa, nama, x, z, a, jalan: 0, langkah: Math.random() * 6, buf: [], kunci: '', angkat: 0, jatuh: 0, kerja: 0 };
    }
    const me = orang[cfg.saya];
    Object.assign(me, { vx: 0, vz: 0, ngebut: 0, oleng: 0 });

    const sorot = new THREE.Mesh(new THREE.RingGeometry(0.62, 0.72, 4, 1, Math.PI / 4), new THREE.MeshBasicMaterial({ color: '#FFFFFF', transparent: true, opacity: 0.95, toneMapped: false, depthTest: false }));
    sorot.rotation.x = -Math.PI / 2;
    sorot.renderOrder = 4;
    sorot.visible = false;
    scene.add(sorot);

    // ---------------------------------------------------------------- butiran
    const N = 240;
    const butir = new THREE.InstancedMesh(new THREE.IcosahedronGeometry(0.5, 1), new THREE.MeshLambertMaterial({ emissive: '#FFFFFF', emissiveIntensity: 0.1 }), N);
    butir.frustumCulled = false;
    const isiButir = Array.from({ length: N }, () => ({ hidup: 0 }));
    const bantu = new THREE.Object3D();
    const warnaBantu = new THREE.Color();
    bantu.scale.setScalar(0); bantu.updateMatrix();
    for (let i = 0; i < N; i++) { butir.setMatrixAt(i, bantu.matrix); butir.setColorAt(i, warnaBantu.set('#FFF')); }
    scene.add(butir);
    let giliran = 0;
    const sembur = (n, x, y, z, { warna = ['#FFFFFF', '#F1E8DC'], kec = 2, naik = 1.5, berat = 0, umur = 0.7, besar = 0.3, pipih = false } = {}) => {
        for (let i = 0; i < n; i++) {
            const a = Math.random() * Math.PI * 2, v = kec * (0.4 + Math.random() * 0.6);
            isiButir[giliran] = { hidup: umur * (0.7 + Math.random() * 0.5), umur, x, y, z, vx: Math.cos(a) * v, vy: naik * (0.4 + Math.random()), vz: Math.sin(a) * v, berat, besar: besar * (0.6 + Math.random() * 0.7), pipih, p: Math.random() * 6 };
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
            b.x += b.vx * dt; b.y = Math.max(0.03, b.y + b.vy * dt); b.z += b.vz * dt;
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
    let st = { mulai: null, pegang: {}, isi: {}, kulit: [], kejadian: [], t: {} };
    let versi = 0, nomor = null, selisihJam, sibuk = 0;
    const kini = () => performance.now() / 1000 + (selisihJam ?? 0);
    const kulit = new Map();
    const wujudKompor = (b) => { const l = kini() - b.m; const m = B[b.j][3]; return l < m ? b.s : l < m + cfg.gosong ? 2 : 3; };
    const terapkan = (k, v) => {
        if (v < versi) return;
        versi = v;
        st = k;
        for (const o of meja) {
            if (o.jenis === 'piring') tumpuk(o, st.t[o.tim].bersih, 'piring');
            else if (o.jenis === 'wastafel') { if (o.kotor !== st.t[o.tim].kotor) { o.kotor = st.t[o.tim].kotor; o.tap = 0; } tumpuk(o, o.kotor, 'piringkotor'); }
            else o.isi = st.isi[o.i] ?? null;
        }
        for (const o of Object.values(orang)) {
            const b = st.pegang[o.id] ?? null;
            const kunci = JSON.stringify(b);
            if (kunci === o.kunci) continue;
            o.kunci = kunci; o.barang = b; o.angkat = 0;
            o.bawa.clear();
            if (b) o.bawa.add(rupa(b));
            if (o === me) b ? suara.ambil() : suara.taruh();
        }
        const ada = new Set(st.kulit.map((q) => q[0]));
        for (const [id, q] of kulit) if (! ada.has(id)) { scene.remove(q.m); kulit.delete(id); }
        for (const [id, x, z, oleh] of st.kulit) if (! kulit.has(id)) {
            const m = mesh(modelAlat('kulit'));
            m.position.set(x, 0, z); m.rotation.y = id;
            scene.add(m);
            kulit.set(id, { m, x, z, umur: 0, oleh, kena: false });
        }
        const terbaru = st.kejadian.at(-1)?.n ?? 0;
        if (nomor !== null) st.kejadian.filter((q) => q.n > nomor).forEach(kejadian);
        nomor = Math.max(nomor ?? 0, terbaru);
        hook.keadaan(st, selisihJam);
    };
    const nama = (id) => (id === cfg.saya ? 'Kamu' : cfg.orang[id]?.nama ?? 'Seseorang');
    const kejadian = (k) => {
        const o = orang[k.siapa];
        if (k.j === 'antar') {
            const m = meja.find((q) => q.jenis === 'antar' && q.tim === k.tim);
            m.w = 1;
            sembur(40, m.x, 1.3, m.z, { warna: PESTA, kec: 3.4, naik: 5.5, berat: 9, umur: 1.5, besar: 0.18, pipih: true });
            popup(`+${k.poin}`, '#2FAE66', m.x + (k.tim === 1 ? 0.7 : -0.7), 2.4, m.z);
            if (k.tim === me.tim) { suara.antar(); hook.pesan(`${cfg.menu[k.menu][0]} terkirim! +${k.poin}`, 'bagus'); }
        } else if (k.j === 'lewat' && k.tim === me.tim) { suara.tolak(); hook.pesan(`Pelanggannya ngambek, −${cfg.denda} 😤`, 'jelek'); }
        else if (k.j === 'tolak' && o === me) { suara.tolak(); hook.pesan('Nggak ada yang pesan itu 🤨', 'jelek'); }
        else if (k.j === 'gosong') { if (o) sembur(14, o.x, 1, o.z, { warna: ['#3A3634', '#5A5552'], kec: 1, naik: 2, umur: 1, besar: 0.4 }); hook.pesan(`${nama(k.siapa)} bikin masakan gosong 🔥`, 'jelek'); }
        else if (k.j === 'jatuh') hook.pesan(k.siapa === cfg.saya ? 'Kamu kepeleset kulit pisang! 🍌' : `${nama(k.siapa)} kepeleset! 🍌😂`, 'info');
    };

    // ---------------------------------------------------------------- yang bisa dilakukan di satu meja: [tulisan, aksi]
    const siapSaji = (b) => B[b.j] && (b.m ? wujudKompor(b) : b.s) === (B[b.j][3] ? 2 : 1);
    const muat = (p, b) => p.j === 'piring' && siapSaji(b) && ! p.isi.includes(b.j) && p.isi.length < 3;
    const pilihan = (o) => {
        const h = me.barang, c = o.isi, t = st.t[o.tim];
        if (! t) return null;
        if (B[o.jenis] || o.jenis === 'pisang') return ! h ? [`Ambil ${B[o.jenis]?.[0].toLowerCase() ?? 'pisang'}`, 'e'] : h.j === o.jenis && h.s === 0 ? ['Balikin', 'e'] : null;
        if (o.jenis === 'sampah') return h && (h.j !== 'piring' || h.isi.length) ? ['Buang', 'e'] : null;
        if (o.jenis === 'wastafel') return ! h && t.kotor ? ['Cuci!', 'cuci'] : null;
        if (o.jenis === 'antar') return h?.j === 'piring' && o.tim === me.tim ? ['Antar!', 'e'] : null;
        if (o.jenis === 'piring') return h?.j === 'piring' && ! h.isi.length ? ['Balikin', 'e'] : t.bersih && (! h || siapSaji(h) && h.j !== 'piring') ? ['Ambil piring', 'e'] : null;
        if (! c) {
            if (! h) return null;
            const b = B[h.j];
            return o.jenis === 'meja' ? ['Taruh', 'e'] : o.jenis === 'talenan' ? (b?.[2] && h.s === 0 ? ['Taruh', 'e'] : null) : b?.[3] && h.s === (b[2] ? 1 : 0) ? ['Masak', 'e'] : null;
        }
        if (! h) {
            if (o.jenis === 'talenan' && c.s === 0) return ['Potong!', 'potong'];
            return o.jenis === 'kompor' && wujudKompor(c) < 2 ? null : ['Angkat', 'e'];
        }
        return muat(h, c) || muat(c, h) ? ['Ke piring', 'e'] : null;
    };
    let sasaran = null, teksSasaran = '';
    const cariSasaran = () => {
        let terbaik = null;
        if (st.mulai && ! me.jatuh) for (const o of meja) {
            const dx = o.x - me.x, dz = o.z - me.z, j = Math.hypot(dx, dz);
            if (j > (o.jenis === 'antar' ? 1.75 : 1.5)) continue;
            const p = pilihan(o);
            if (! p) continue;
            const nilai = j - 0.75 * ((dx / j) * Math.sin(me.a) + (dz / j) * Math.cos(me.a));
            if (! terbaik || nilai < terbaik.nilai) terbaik = { o, p, nilai };
        }
        sasaran = terbaik;
        const teks = terbaik ? terbaik.p[0] : me.barang?.j === 'pisang' ? 'Lempar kulit' : '';
        if (teks !== teksSasaran) hook.sasaran(teksSasaran = teks);
        sorot.visible = Boolean(terbaik);
        if (terbaik) {
            sorot.position.set(terbaik.o.x, TINGGI + 0.03, terbaik.o.z);
            sorot.scale.setScalar((terbaik.o.jenis === 'antar' ? 1.3 : 1.05) + Math.sin(t * 7) * 0.04);
        }
    };
    const aksi = () => {
        if (! st.mulai || me.jatuh || sibuk > performance.now()) return;
        if (! sasaran) { if (me.barang?.j === 'pisang') { sibuk = performance.now() + 900; me.kerja = 0.3; kirim('lempar', -1); } return; }
        const { o, p: [, a] } = sasaran;
        me.a = Math.atan2(o.x - me.x, o.z - me.z);
        o.w = Math.max(o.w, 0.35);
        if (KETUK[a]) {
            me.kerja = 0.28;
            o.tap++;
            if (a === 'potong') { suara.potong(); o.iris = 1; sembur(4, o.x, TINGGI + 0.2, o.z, { warna: { ayam: ['#FFB9A3'], sayur: ['#74CE70', '#A6E58B'], cabai: ['#E5322D'] }[o.isi.j], kec: 1.4, naik: 2.6, berat: 9, umur: 0.5, besar: 0.1 }); }
            else { suara.cuci(); sembur(5, o.x, TINGGI + 0.15, o.z, { warna: ['#FFFFFF', '#BFEFFF'], kec: 0.8, naik: 1.4, umur: 0.8, besar: 0.16 }); }
            if (o.tap < KETUK[a]) return;
        }
        sibuk = performance.now() + 900;
        kirim(a, o.i);
    };

    // ---------------------------------------------------------------- gerak
    const tombol = {};
    const stik = { x: 0, y: 0 };
    const R = 0.3;
    const dorong = (x, z) => {
        for (let k = 0; k < 2; k++) for (const [a, b, c, d] of cfg.halangan) {
            const px = jepit(x, a, c), pz = jepit(z, b, d), dx = x - px, dz = z - pz, j = Math.hypot(dx, dz);
            if (j >= R) continue;
            if (j > 0.0001) { x = px + (dx / j) * R; z = pz + (dz / j) * R; continue; }
            const keluar = [[x - a, a - R, z], [c - x, c + R, z], [z - b, x, b - R], [d - z, x, d + R]].sort((p, q) => p[0] - q[0])[0];
            x = keluar[1]; z = keluar[2];
        }
        return [jepit(x, R, L - R), jepit(z, R, D - R)];
    };
    const gerakSaya = (dt) => {
        let ix = (tombol.d || tombol.arrowright ? 1 : 0) - (tombol.a || tombol.arrowleft ? 1 : 0) + stik.x;
        let iz = (tombol.s || tombol.arrowdown ? 1 : 0) - (tombol.w || tombol.arrowup ? 1 : 0) + stik.y;
        const p = Math.hypot(ix, iz);
        if (p > 1) { ix /= p; iz /= p; }
        me.ngebut = Math.max(0, me.ngebut - dt);
        me.oleng = Math.max(0, me.oleng - dt);
        me.jatuh = Math.max(0, me.jatuh - dt);
        me.kerja = Math.max(0, me.kerja - dt);
        if (t < 1.4) ix = iz = 0;
        if (me.ngebut > 0 && p < 0.1) { ix = Math.sin(me.a); iz = Math.cos(me.a); }
        const kec = me.jatuh || me.oleng ? 0 : me.ngebut > 0 ? 7.6 : 4.3;
        const f = 1 - Math.exp(-dt * (me.jatuh ? 2.4 : me.oleng ? 5 : 13));
        me.vx += (ix * kec - me.vx) * f; me.vz += (iz * kec - me.vz) * f;
        for (const o of Object.values(orang)) {
            if (o === me) continue;
            const dx = me.x - o.x, dz = me.z - o.z, j = Math.hypot(dx, dz) || 0.01;
            if (j < 0.62) {
                me.x += (dx / j) * (0.62 - j) * 0.4; me.z += (dz / j) * (0.62 - j) * 0.4;
                if (o.jalan === 2 && ! me.oleng && ! me.jatuh) { me.oleng = 0.45; me.vx = (dx / j) * 6; me.vz = (dz / j) * 6; sembur(8, me.x, 1.2, me.z, { warna: ['#FFD666'], kec: 2.2, naik: 2, umur: 0.5, besar: 0.16 }); bunyi(160, 0.14, 'triangle', 0.14, 0, 70); }
            }
        }
        [me.x, me.z] = dorong(me.x + me.vx * dt, me.z + me.vz * dt);
        const v = Math.hypot(me.vx, me.vz);
        me.jalan = me.jatuh ? 3 : v > 0.3 ? (me.ngebut > 0 ? 2 : 1) : me.kerja ? 4 : 0;
        if (p > 0.1 && v > 0.3 && ! me.jatuh && ! me.oleng) me.a += selisihSudut(Math.atan2(me.vx, me.vz), me.a) * (1 - Math.exp(-dt * 14));
        if (! me.jatuh && st.mulai) for (const [id, q] of kulit) {
            if (q.kena || (q.oleh === cfg.saya && q.umur < 1.2) || Math.hypot(q.x - me.x, q.z - me.z) > 0.42) continue;
            q.kena = true;
            me.jatuh = 1.5;
            me.vx = Math.sin(me.a) * 5; me.vz = Math.cos(me.a) * 5;
            suara.jatuh();
            navigator.vibrate?.([30, 60, 120]);
            guncang = tenang ? 0 : 0.3;
            kirim('jatuh', id);
            break;
        }
    };
    const putarUlang = (o, jam) => {
        const b = o.buf;
        if (! b.length) return;
        let i = b.length - 1;
        while (i > 0 && b[i - 1].t > jam) i--;
        const q = b[i], tadi = b[i - 1];
        let { x, z, a, g } = q;
        if (tadi && jam < q.t) { const f = jepit((jam - tadi.t) / Math.max(0.001, q.t - tadi.t), 0, 1); x = tadi.x + (q.x - tadi.x) * f; z = tadi.z + (q.z - tadi.z) * f; a = tadi.a + selisihSudut(q.a, tadi.a) * f; g = tadi.g || q.g; }
        if (g === 1) [x, z] = dorong(x, z); // jangan motong sudut tembok
        const f = Math.hypot(x - o.x, z - o.z) > 3 ? 1 : 0.35;
        o.x += (x - o.x) * f; o.z += (z - o.z) * f; o.a += selisihSudut(a, o.a) * f; o.jalan = g;
        if (g === 4 && ! o.kerja) o.kerja = 0.28;
        o.kerja = Math.max(0, o.kerja - 0.016);
    };

    // ---------------------------------------------------------------- gambar
    const gambarOrang = (o, dt) => {
        const jalan = o.jalan === 1 || o.jalan === 2;
        o.langkah += dt * (o.jalan === 2 ? 20 : jalan ? 12 : 0);
        const ayun = jalan ? Math.abs(Math.sin(o.langkah)) : 0;
        if (jalan && Math.floor(o.langkah / Math.PI) !== o.ketuk) { o.ketuk = Math.floor(o.langkah / Math.PI); sembur(o.jalan === 2 ? 5 : 1, o.x, 0.08, o.z, { kec: 0.8, naik: 0.5, umur: 0.45, besar: o.jalan === 2 ? 0.24 : 0.12 }); if (o === me) bunyi(130 + Math.random() * 30, 0.05, 'sine', 0.03, 0, 80); }
        o.rebah = (o.rebah ?? 0) + ((o.jalan === 3 ? 1 : 0) - (o.rebah ?? 0)) * (1 - Math.exp(-dt * 12));
        o.angkat = Math.min(1, o.angkat + dt * 5);
        const rb = o.rebah, napas = jalan ? 0 : Math.sin(t * 2.6 + o.id) * 0.015;
        const mukul = o.kerja > 0 ? Math.sin((o.kerja / 0.28) * Math.PI) : 0;
        o.g.position.set(o.x, ayun * 0.07 + rb * 0.12 + Math.sin(rb * Math.PI) * 0.5, o.z);
        o.g.rotation.set(-rb * 1.45, o.a + (o === me && me.oleng ? Math.sin(t * 40) * 0.3 : 0), 0, 'YXZ');
        o.badan.rotation.set((jalan ? 0.12 : 0) + mukul * 0.22, 0, Math.sin(o.langkah) * (jalan ? 0.08 : 0));
        o.badan.scale.set(1 - ayun * 0.03, 1 + ayun * 0.05 + napas, 1);
        o.kaki.forEach((k, i) => { const s = Math.sin(o.langkah + i * Math.PI); k.position.z = jalan ? s * 0.19 : 0; k.position.y = jalan ? Math.max(0, Math.cos(o.langkah + i * Math.PI)) * 0.11 : rb * Math.abs(Math.sin(t * 16 + i)) * 0.15; });
        const angkat = o.barang ? membal(o.angkat) : 0;
        o.tgn.forEach((m) => { const s = m.userData.s; m.position.set(s * (0.33 - angkat * 0.08), 0.5 + angkat * 0.08 + mukul * (s > 0 ? 0.28 : 0.05) + (o.barang ? 0 : Math.sin(o.langkah + (s > 0 ? 0 : Math.PI)) * 0.06 * (jalan ? 1 : 0)), angkat * 0.36 + mukul * 0.35 + (o.barang ? 0 : Math.sin(o.langkah + (s > 0 ? 0 : Math.PI)) * (jalan ? 0.18 : 0))); });
        o.bawa.position.set(0, 0.56 + (1 - angkat) * 0.25, 0.5);
        o.bawa.scale.setScalar(angkat * 1.05);
        o.bawa.rotation.z = Math.sin(o.langkah) * (jalan ? 0.1 : 0);
        // Foto & topi ikut kepala, termasuk pas jatuh telentang
        const kpl = new THREE.Vector3(0, 1.22 + ayun * 0.03, 0.02).applyEuler(o.g.rotation).add(o.g.position);
        o.muka.position.copy(kpl);
        o.tp.position.set(kpl.x, kpl.y + 0.4 + ayun * 0.05 + Math.sin(rb * Math.PI) * 0.6, kpl.z - 0.3);
        o.tp.rotation.set(-0.12 - rb * 0.9, o.a, Math.sin(o.langkah) * (jalan ? 0.1 : 0), 'YXZ');
        o.nama.position.set(o.x, 2.38 - rb * 0.8, o.z);
        if (o === me) o.nama.material.opacity = jepit(7 - t, 0, 1); // cukup di awal, biar nggak nutupin meja
        if (rb > 0.7 && Math.random() < dt * 9) sembur(1, kpl.x, kpl.y + 0.4, kpl.z, { warna: ['#FFD666'], kec: 0.9, naik: 0.8, umur: 0.7, besar: 0.16 });
    };
    const gambarMeja = (o, dt) => {
        const p = membal((t - o.tunda) / 0.5);
        o.w *= Math.exp(-dt * 6);
        const s = 1 + Math.sin(o.w * 14) * o.w * 0.1;
        o.m.scale.set(p / Math.sqrt(s), p * s, p / Math.sqrt(s));
        o.wadah.scale.setScalar(p);
        if (o.isi || o.kunci) {
            const w = o.isi ? (o.isi.m ? wujudKompor(o.isi) : o.isi.s) : 0;
            const kunci = o.isi ? JSON.stringify([o.isi.j, o.isi.isi, w]) : '';
            if (kunci !== o.kunci) {
                if (o.jenis === 'kompor' && w === 2 && o.kunci && o.tim === me.tim) suara.matang();
                o.kunci = kunci; o.tap = 0; o.lahir = 0;
                o.wadah.clear();
                if (o.isi) { const g = rupa(o.isi, w); g.scale.setScalar(o.jenis === 'kompor' ? 0.82 : 1); o.wadah.add(g); }
            }
        }
        o.lahir = Math.min(1, (o.lahir ?? 1) + dt * 4);
        if (o.isi) o.wadah.scale.setScalar(p * membal(o.lahir));
        if (o.bar) o.bar.visible = false;
        if (o.jenis === 'kompor') {
            o.wajan.scale.setScalar(p);
            o.api.visible = Boolean(o.isi);
            o.beres.visible = o.awas.visible = false;
            o.wajan.rotation.z = 0;
            if (o.isi?.m) {
                const l = kini() - o.isi.m, m = B[o.isi.j][3], sisa = m + cfg.gosong - l;
                o.api.scale.set(1.15, 0.9 + Math.sin(t * 23 + o.i) * 0.25, 1.15);
                o.api.rotation.y = t * 2;
                const goyang = Math.sin(t * 9 + o.i);
                o.wajan.rotation.z = goyang * 0.05;
                o.wadah.position.y = TINGGI + 0.15 + (sisa > 0 ? Math.max(0, goyang) * 0.13 : 0);
                if (l < m) o.bar.atur(l / m, '#FFB52E');
                else if (sisa > 0) { const gawat = sisa < 5; o.beres.visible = ! gawat; o.awas.visible = gawat && Math.sin(t * 16) > -0.3; o.beres.position.y = 1.7 + Math.abs(Math.sin(t * 5)) * 0.12; if (gawat && Math.random() < dt * 8) sembur(1, o.x, 1.1, o.z, { warna: ['#8C8580'], kec: 0.3, naik: 1.8, umur: 1.1, besar: 0.3 }); }
                else { o.awas.visible = true; o.api.scale.multiplyScalar(1.6); if (Math.random() < dt * 14) sembur(1, o.x, 1.1, o.z, { warna: ['#3A3634', '#5A5552', '#FF7A3D'], kec: 0.4, naik: 2.4, umur: 1.3, besar: 0.42 }); }
                if (l < m + 4 && Math.random() < dt * 4) sembur(1, o.x, 1.1, o.z, { kec: 0.2, naik: 1.3, umur: 0.9, besar: 0.2 });
            }
        }
        if (o.pisau) {
            o.iris = Math.max(0, (o.iris ?? 0) - dt * 6);
            o.pisau.scale.setScalar(p);
            o.pisau.position.set(o.x + (o.iris ? 0.02 : 0.3), TINGGI + 0.07 + (o.iris ? Math.sin(o.iris * Math.PI) * 0.35 : 0), o.z + 0.05);
        }
        if (o.tap && (o.jenis === 'talenan' ? o.isi?.s === 0 : o.kotor)) o.bar.atur(Math.min(1, o.tap / KETUK[o.jenis === 'talenan' ? 'potong' : 'cuci']), '#46C46A');
    };

    // ---------------------------------------------------------------- jaringan
    let butuh = TUNDA, tunda = TUNDA, no = 0, noPakai = 0, diJalan = 0, terakhir = 0, mati = false, tKirim;
    const kirim = async (a, i) => {
        const n = ++no;
        if (! a) diJalan++;
        terakhir = performance.now();
        const b = (v) => Math.round(v * 100) / 100;
        const w = selisihJam === undefined ? undefined : Math.round(kini() * 1000) / 1000;
        try {
            const r = await fetch(cfg.url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ t: cfg.token, x: b(me.x), z: b(me.z), a: b(me.a), g: me.jalan, w, v: versi, ...(a ? { aksi: a, i } : {}) }) });
            if (r.ok && ! mati) {
                const j = await r.json();
                const beda = j.n - performance.now() / 1000;
                selisihJam = selisihJam === undefined || Math.abs(beda - selisihJam) > 1 ? beda : selisihJam * 0.9 + beda * 0.1;
                if (n > noPakai) { noPakai = n; terima(j); }
                if (j.k) terapkan(j.k, j.v);
            }
        } catch { /* coba lagi */ }
        if (a) { sibuk = 0; } else diJalan--;
    };
    const jadwal = () => {
        if (mati) return;
        if (diJalan < 2 && performance.now() - terakhir >= (me.jalan ? 200 : 300)) kirim();
        tKirim = setTimeout(jadwal, 50);
    };
    const terima = ({ s, n }) => {
        butuh *= 0.985;
        for (const [id, [x, z, a, g, w]] of Object.entries(s)) {
            const o = orang[id];
            if (! o || o === me) continue;
            const akhirnya = o.buf.at(-1);
            if (akhirnya && w <= akhirnya.t) continue;
            if (akhirnya) butuh = Math.max(butuh, Math.min(1.2, n - akhirnya.t)); else { o.x = x; o.z = z; o.a = a; }
            o.buf.push({ t: w, x, z, a, g });
            if (o.buf.length > 12) o.buf.shift();
        }
    };

    // ---------------------------------------------------------------- kamera & perulangan
    const lihat = new THREE.Vector3(me.x, 0, me.z - 1);
    let t = 0, lalu = performance.now(), raf = 0, guncang = 0, lambat = 0, hitung = 0;
    const gerakKamera = (dt) => {
        const potret = kamera.aspect < 0.9;
        const f = 1 - Math.exp(-dt * 5);
        const tepi = potret ? 3.3 : 5.8;
        lihat.x += (jepit(me.x + me.vx * 0.2, tepi, L - tepi) - lihat.x) * f;
        lihat.z += (jepit(me.z, potret ? 3.6 : 4.8, D - (potret ? 3.4 : 4.6)) - (potret ? 1.5 : 0.9) - lihat.z) * f;
        const m = potret ? 1.6 : 1.36;
        const jauh = 1 - halus(jepit((t - 0.4) / 1.4, 0, 1));
        guncang *= Math.exp(-dt * 6);
        kamera.position.set(lihat.x + (L / 2 - lihat.x) * jauh + Math.sin(t * 71) * guncang * 0.4, 9.6 * m + jauh * 10, lihat.z + 6.8 * m + jauh * 9);
        kamera.lookAt(lihat.x + (L / 2 - lihat.x) * jauh, 0.5, lihat.z);
        matahari.target.position.set(lihat.x, 0, lihat.z);
        matahari.position.set(lihat.x - 5, 14, lihat.z + 5);
    };
    const langkah = (jamKini) => {
        if (mati) return;
        raf = requestAnimationFrame(langkah);
        const asli = (jamKini - lalu) / 1000;
        const dt = Math.min(0.05, Math.max(0.001, asli));
        lalu = jamKini;
        t += dt;
        gerakSaya(dt);
        tunda += jepit(jepit(butuh + 0.08, 0.25, 1.1) - tunda, -0.1 * dt, 0.3 * dt);
        const jam = jamKini / 1000 + (selisihJam ?? 0) - tunda;
        Object.values(orang).forEach((o) => { if (o !== me) putarUlang(o, jam); gambarOrang(o, dt); });
        meja.forEach((o) => gambarMeja(o, dt));
        kulit.forEach((q) => { q.umur += dt; q.m.visible = ! q.kena; q.m.scale.setScalar(membal(q.umur * 3)); q.m.position.y = Math.max(0, 0.5 - q.umur * 2.2); });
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
        ngebut() { if (me.jatuh || me.oleng || t < 1.4) return false; me.ngebut = 0.38; suara.ngebut(); sembur(8, me.x, 0.15, me.z, { kec: 1.6, naik: 0.8, umur: 0.6, besar: 0.3 }); return true; },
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
