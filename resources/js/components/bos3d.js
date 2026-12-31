// Jangan Ketahuan Bos: kantor 3D. Kapan ketahuan ditentukan server; di sini cuma animasi, jam bareng, dan lapor tombol yang ditahan.
import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { Rakit, badan, model, teksturLantai } from './umpet-aset';
import { cetak, pasangLengan, pasangTudung } from './orang-aset';
import { cetakHewan, hewanUntuk, warnaHewan, warnaPemain } from './hewan-aset';

const H = '#2B2D3A', P = '#FFFDF7', KULIT = '#FFD9B8';
const WARNA = ['#FF7A59', '#36B5A8', '#8E6CEF', '#F6EFE4', '#FF5C8A', '#3E8DE0', '#5FAE4B', '#B5794A'];
const PESTA = ['#FF7A59', '#FFD666', '#36E0C8', '#8E6CEF', '#FF5C8A', '#5CC1F2'];
const OMEL = ['KERJA WOY!', 'NGAPAIN KAMU?!', 'POTONG GAJI!', 'LEMBUR KAMU!', 'KE RUANGAN SAYA!'];
const jepit = (v, a, b) => Math.max(a, Math.min(b, v));
const campur = (a, b, f) => a + (b - a) * f;
const halus = (p) => p * p * (3 - 2 * p);
const membal = (p) => (p <= 0 ? 0 : p >= 1 ? 1 : 1 + 2.2 * Math.pow(p - 1, 3) + 1.2 * Math.pow(p - 1, 2));

export function buatDunia(kanvas, cfg, hook) {
    const tenang = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const renderer = new THREE.WebGLRenderer({ canvas: kanvas, antialias: true, powerPreference: 'high-performance' });
    let rasio = Math.min(window.devicePixelRatio || 1, 1.75);
    renderer.setPixelRatio(rasio);
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.toneMapping = THREE.NeutralToneMapping;
    renderer.toneMappingExposure = 1.05;
    const scene = new THREE.Scene();
    scene.background = new THREE.Color('#F3D9B8');
    const pmrem = new THREE.PMREMGenerator(renderer);
    const suasana = pmrem.fromScene(new RoomEnvironment(), 0.04);
    scene.environment = suasana.texture;
    scene.environmentIntensity = 0.42;
    const langit = new THREE.HemisphereLight('#FFFFFF', '#D8B890', 0.95);
    const matahari = new THREE.DirectionalLight('#FFF0D8', 2.1);
    matahari.castShadow = true;
    matahari.shadow.mapSize.set(1024, 1024);
    Object.assign(matahari.shadow.camera, { left: -10, right: 10, top: 10, bottom: -10, near: 1, far: 40 });
    matahari.shadow.bias = -0.0006;
    matahari.shadow.normalBias = 0.03;
    matahari.position.set(-5, 13, 7);
    scene.add(langit, matahari);
    const kamera = new THREE.PerspectiveCamera(34, 1, 0.1, 120);
    const bahan = new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 0.55, metalness: 0.04 });
    const bahanOrang = bahan.clone(); // karyawan & mejanya: di layar bos digelapin jadi bayangan
    let bahanKini = bahan;
    const mesh = (geo, mat = bahanKini) => { const m = new THREE.Mesh(geo, mat); m.castShadow = m.receiveShadow = true; return m; };
    const rakit = (f) => { const r = new Rakit(); f(r); return mesh(r.jadi()); };
    const kartu = (w, h, lukis, lebar, depan = true) => {
        const c = document.createElement('canvas');
        c.width = w; c.height = h;
        const g = c.getContext('2d');
        const tex = new THREE.CanvasTexture(c);
        tex.colorSpace = THREE.SRGBColorSpace;
        lukis(g);
        const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: tex, transparent: true, depthTest: ! depan, depthWrite: false, toneMapped: false }));
        s.scale.set(lebar, lebar * h / w, 1);
        s.renderOrder = depan ? 5 : 1;
        s.ulang = (f) => { g.clearRect(0, 0, w, h); f(g); tex.needsUpdate = true; };
        return s;
    };
    const huruf = (g, px) => { g.font = `800 ${px}px "Plus Jakarta Sans", sans-serif`; g.textAlign = 'center'; g.textBaseline = 'middle'; };
    const pil = (teks, warna, tinta = '#FFFFFF') => (g) => {
        huruf(g, 46);
        const w = Math.min(376, g.measureText(teks).width + 48);
        g.fillStyle = '#1E1E1E'; g.beginPath(); g.roundRect(192 - w / 2, 10, w, 76, 38); g.fill();
        g.fillStyle = warna; g.beginPath(); g.roundRect(192 - w / 2 + 6, 16, w - 12, 64, 32); g.fill();
        g.fillStyle = tinta; g.fillText(teks, 192, 50, 330);
    };
    const tulisan = (teks, warna, lebar = 1.6, tinta) => kartu(384, 96, pil(teks, warna, tinta), lebar);
    const emoji = (e, lebar) => kartu(128, 128, (g) => { huruf(g, 92); g.fillText(e, 64, 70); }, lebar);

    // ---------------------------------------------------------------- tata letak: layar tegak = barisnya lebih banyak
    const ids = cfg.karyawan, n = ids.length;
    const induk = kanvas.parentElement, tegak = induk.clientWidth / Math.max(1, induk.clientHeight) < 0.9;
    const kolom = tegak ? (n <= 2 ? n : n <= 4 ? 2 : 3) : (n <= 4 ? n : Math.ceil(n / 2));
    const baris = Math.ceil(n / kolom), JX = tegak ? 2.0 : 2.5, JZ = 2.5;
    const tempat = ids.map((_, i) => {
        const b = Math.floor(i / kolom), isi = b === baris - 1 ? n - b * kolom : kolom, geser = isi === kolom && b % 2 && kolom > 1 && ! tegak ? 0.5 : 0;
        return [(i % kolom - (isi - 1) / 2 + geser) * JX, -b * JZ];
    });
    const ZB = -(baris - 1) * JZ - 3.6, TB = 0.55, lebarR = Math.max(6, (kolom - 1) * JX / 2 + 3.4);

    // ---------------------------------------------------------------- kantor
    const lantai = (w, d, x, y, z, corak, ulang) => {
        const tex = teksturLantai(corak, renderer);
        tex.repeat.set(w / ulang, d / ulang);
        const m = new THREE.Mesh(new THREE.PlaneGeometry(w, d), new THREE.MeshStandardMaterial({ map: tex, roughness: 0.65 }));
        m.rotation.x = -Math.PI / 2; m.position.set(x, y, z); m.receiveShadow = true;
        scene.add(m);
    };
    const zBelakang = ZB - 1.7;
    lantai(60, 60, 0, -0.01, 0, ['kayu', '#E5B780', '#D6A268'], 3);
    lantai(lebarR * 1.55, (baris - 1) * JZ + 3.4, 0, 0.01, -(baris - 1) * JZ / 2 + 0.3, ['karpet', '#8CC9C1', '#7ABBB2'], 3);
    const belakang = new THREE.Group(), depanR = new THREE.Group();
    scene.add(belakang, depanR);
    belakang.add(rakit((r) => {
        const L = 30;
        r.k(L * 2, 5.2, 0.3, '#FFF1DC', 0, 0, zBelakang - 0.15, 0.02).k(L * 2, 0.35, 0.36, '#B5794A', 0, 0, zBelakang - 0.12, 0.03).k(L * 2, 1.0, 0.33, '#F7C98F', 0, 0.3, zBelakang - 0.14, 0.02);
    }));
    scene.add(rakit((r) => {
        // Panggung bos + karpet merah
        r.k(5.2, TB, 3.1, '#A9713F', 0, 0, ZB - 0.1, 0.06).k(4.9, 0.03, 2.8, '#C8443C', 0, TB - 0.01, ZB - 0.1, 0.01).k(2.2, TB / 2, 0.5, '#C98B52', 0, 0, ZB + 1.65, 0.04);
        [-1, 1].forEach((s) => { r.t(0.05, 0.05, 0.9, '#F5C542', s * 2.45, TB, ZB + 1.3).b(0.09, '#F5C542', s * 2.45, TB + 0.95, ZB + 1.3); });
    }));
    belakang.add(rakit((r) => {
        // Papan target, jam, poster di dinding belakang
        const y = 2.3;
        [-1, 1].forEach((s) => { // jendela besar
            const x = s * 5.2;
            r.k(3.0, 1.9, 0.1, P, x, y - 0.5, zBelakang + 0.03, 0.04).k(2.8, 1.7, 0.06, '#BFEAFF', x, y - 0.4, zBelakang + 0.07, 0.02).k(0.08, 1.8, 0.08, P, x, y - 0.45, zBelakang + 0.09, 0.02);
            for (let i = 0; i < 6; i++) r.k(0.38, 0.4 + (i * 37 % 60) / 60, 0.03, ['#8FB8D8', '#A6C9E2'][i % 2], x - 1.1 + i * 0.44, y - 0.4, zBelakang + 0.1, 0.01);
        });
        r.k(2.4, 1.3, 0.08, '#8A5A33', 0, 2.55, zBelakang + 0.03, 0.03).k(2.24, 1.14, 0.05, P, 0, 2.63, zBelakang + 0.07, 0.01);
    }));
    const poster = new THREE.Mesh(new THREE.PlaneGeometry(2.16, 1.06), new THREE.MeshBasicMaterial({ toneMapped: false }));
    {
        const c = document.createElement('canvas'); c.width = 648; c.height = 318;
        const g = c.getContext('2d');
        g.fillStyle = '#FFFDF7'; g.fillRect(0, 0, 648, 318);
        huruf(g, 76); g.fillStyle = '#C8443C'; g.fillText('KERJA! KERJA!', 324, 100, 600);
        huruf(g, 40); g.fillStyle = H; g.fillText('bukan rebahan', 324, 172);
        ['#36B5A8', '#F2A900', '#FF7A59', '#C8443C'].forEach((w, i) => { g.fillStyle = w; const h = 88 - i * 20; g.fillRect(150 + i * 92, 300 - h, 64, h); });
        poster.material.map = new THREE.CanvasTexture(c); poster.material.map.colorSpace = THREE.SRGBColorSpace;
    }
    poster.position.set(0, 3.2, zBelakang + 0.135);
    belakang.add(poster);
    // Tembok seberang: cuma kelihatan dari meja bos
    const zDepan = 4.6;
    if (cfg.sayaBos) depanR.add(rakit((r) => {
        r.k(60, 5.6, 0.3, '#FFF1DC', 0, 0, zDepan, 0.02).k(60, 1.0, 0.33, '#F7C98F', 0, 0.3, zDepan - 0.02, 0.02).k(60, 0.3, 0.36, '#B5794A', 0, 0, zDepan - 0.03, 0.02);
        r.k(1.7, 3.0, 0.1, '#8F5C36', 0, 0, zDepan - 0.2, 0.03).k(1.4, 2.8, 0.08, '#B5794A', 0, 0, zDepan - 0.26, 0.03).k(0.9, 0.9, 0.05, '#BFEAFF', 0, 1.6, zDepan - 0.31, 0.02).b(0.08, '#F5C542', -0.52, 1.25, zDepan - 0.36);
        [-1, 1].forEach((s) => { const x = s * 4; r.k(3.2, 1.9, 0.1, P, x, 1.9, zDepan - 0.2, 0.04).k(3.0, 1.7, 0.06, '#BFEAFF', x, 2, zDepan - 0.25, 0.02).k(0.08, 1.8, 0.08, P, x, 1.95, zDepan - 0.28, 0.02); });
    }));
    const taruh = (j, x, z, a = 0, s = 1, y = 0) => { const m = mesh(model(j)); m.position.set(x, y, z); m.rotation.y = a; m.scale.setScalar(s); scene.add(m); return m; };
    const taruhB = (...q) => belakang.add(taruh(...q));
    taruh('tanaman', -2.1, ZB - 1.1, 0, 1.1, TB); taruh('tanaman', 2.1, ZB - 1.1, 1, 1.1, TB);
    taruhB('dispenser', -3.4, zBelakang + 0.6, 0.2, 1.15); taruhB('printer', 3.4, zBelakang + 0.7, -0.25, 1.1);
    taruhB('rak', -5.4, zBelakang + 0.5); taruhB('rak', 5.4, zBelakang + 0.5);
    [[-1, 0.6], [1, 0.6], [-1, -(baris - 1) * JZ], [1, -(baris - 1) * JZ]].forEach(([s, z], i) => taruh(i % 2 ? 'tanaman' : 'laci', s * (lebarR + 0.2), z, -s * 0.5, 1.1));

    // ---------------------------------------------------------------- wajah
    const wajah = (o, warna, lebar) => {
        const dasar = (g, isi) => { g.save(); g.beginPath(); g.arc(96, 96, 86, 0, 7); g.fillStyle = warna; g.fill(); g.clip(); isi(g); g.restore(); g.lineWidth = 10; g.strokeStyle = '#FFFFFF'; g.beginPath(); g.arc(96, 96, 86, 0, 7); g.stroke(); };
        const lukis = (img) => (g) => dasar(g, () => {
            if (img) { const s = Math.min(img.width, img.height); g.drawImage(img, (img.width - s) / 2, (img.height - s) / 2, s, s, 10, 10, 172, 172); } else if (o.komputer) {
                g.fillStyle = '#F5C6A0'; g.fillRect(0, 0, 192, 192); g.fillStyle = '#4A3428'; g.fillRect(0, 60, 26, 60); g.fillRect(166, 60, 26, 60);
                g.fillStyle = '#FFFFFF'; [66, 126].forEach((x) => { g.beginPath(); g.arc(x, 92, 17, 0, 7); g.fill(); });
                g.fillStyle = '#1E1E1E'; [70, 122].forEach((x) => { g.beginPath(); g.arc(x, 95, 8, 0, 7); g.fill(); });
                g.lineWidth = 12; g.lineCap = 'round'; g.strokeStyle = '#4A3428'; g.beginPath(); g.moveTo(42, 58); g.lineTo(84, 76); g.moveTo(150, 58); g.lineTo(108, 76); g.stroke();
                g.fillStyle = '#4A3428'; g.beginPath(); g.ellipse(76, 130, 26, 11, -0.2, 0, 7); g.ellipse(116, 130, 26, 11, 0.2, 0, 7); g.fill(); g.fillStyle = '#E99B7C'; g.beginPath(); g.arc(96, 114, 12, 0, 7); g.fill();
                g.lineWidth = 6; g.beginPath(); g.arc(96, 166, 16, Math.PI, 0); g.stroke();
            } else { huruf(g, 110); g.fillText(o.emoji || '🙂', 96, 104); }
        });
        const s = kartu(192, 192, lukis(), lebar, false);
        if (o.foto) { const img = new Image(); img.onload = () => s.ulang(lukis(img)); img.src = o.foto; }
        return s;
    };

    // ---------------------------------------------------------------- karyawan
    const laptop = new Rakit().k(0.62, 0.03, 0.42, '#C9CCD6', 0, 0, 0.0, 0.012).k(0.62, 0.42, 0.03, '#D9DCE6', 0, 0.02, 0.21, 0.02, [0.22, 0, 0]).b(0.05, '#FFFFFF', 0, 0.25, 0.27, [1, 1, 0.3]).jadi();
    const meja = new Rakit().k(1.55, 0.09, 0.8, '#E9BE8E', 0, 0.72, 0, 0.03).k(1.45, 0.42, 0.05, '#D39A66', 0, 0.3, 0.33, 0.02).k(0.08, 0.72, 0.7, P, -0.7, 0, 0, 0.02).k(0.08, 0.72, 0.7, P, 0.7, 0, 0, 0.02).jadi();
    const hape = new Rakit().k(0.2, 0.36, 0.035, H, 0, -0.18, 0, 0.03).k(0.16, 0.3, 0.01, '#8FE8FF', 0, -0.15, -0.022, 0.01).b(0.025, '#FF5C8A', 0.05, 0.12, 0.022).b(0.025, '#FFD666', 0.05, 0.05, 0.022).jadi();
    const mangkuk = new Rakit().t(0.21, 0.12, 0.17, '#E8483F', 0, 0, 0).t(0.215, 0.215, 0.03, P, 0, 0.16, 0).t(0.18, 0.18, 0.02, '#F2B55C', 0, 0.165, 0).b(0.06, '#FFF3D0', 0.06, 0.19, 0.03, [1, 0.6, 1]).b(0.03, '#FF9F1C', 0.06, 0.215, 0.03).b(0.04, '#5FAE4B', -0.07, 0.19, 0.06, [1, 0.4, 1]).jadi();
    const sumpit = new Rakit().k(0.018, 0.42, 0.018, '#8F5C36', -0.02, 0, 0, 0.004).k(0.018, 0.42, 0.018, '#8F5C36', 0.02, 0, 0, 0.004).k(0.05, 0.16, 0.03, '#FFD98A', 0, -0.12, 0, 0.012).jadi();
    const bantal = new Rakit().k(0.62, 0.15, 0.42, '#BFD6FF', 0, 0, 0, 0.07).jadi();
    const tangan = cetak('tangan');
    const kertas = new Rakit().k(0.34, 0.02, 0.26, P, 0, 0, 0, 0.004).k(0.22, 0.004, 0.02, '#8FB8D8', 0, 0.02, -0.05, 0.001).k(0.22, 0.004, 0.02, '#8FB8D8', 0, 0.02, 0.02, 0.001).jadi();
    const bola = new THREE.IcosahedronGeometry(0.11, 0);
    const orang = {};
    bahanKini = bahanOrang;
    ids.forEach((id, i) => {
        const o = cfg.orang[id] ?? { nama: '…', emoji: '👤' };
        const [x, z] = tempat[i], warna = warnaPemain(cfg.orang[id], WARNA[i % WARNA.length]), hewan = hewanUntuk(cfg.orang, id, warna), kulit = warnaHewan(hewan, warna), g = new THREE.Group();
        g.position.set(x, 0, z);
        const kursi = mesh(model('kursi')); kursi.position.z = -0.62; g.add(kursi);
        const mj = mesh(meja); mj.position.z = 0.35; g.add(mj);
        const lp = mesh(laptop); lp.position.set(-0.3, 0.815, 0.36); lp.rotation.y = 0.12; g.add(lp);
        const kt = mesh(kertas); kt.position.set(0.52, 0.815, 0.5); kt.rotation.y = -0.2; g.add(kt);
        const gelas = mesh(new Rakit().t(0.07, 0.06, 0.14, warna, 0, 0, 0).c(0.045, 0.014, warna, 0.08, 0.07, 0, [0, 0, 0]).jadi()); gelas.position.set(0.66, 0.815, 0.22); g.add(gelas);
        const bdn = new THREE.Group(); bdn.position.set(0, 0.32, -0.42); bdn.add(mesh(badan(hewan, kulit, false))); g.add(bdn);
        const tgn = [-1, 1].map((s) => { const m = mesh(cetakHewan('cakar', kulit)); m.scale.x = s; m.userData.s = s; g.add(m); pasangLengan(bdn, m, s, kulit, bdn.children[0].material); return m; });
        const alat = { hp: mesh(hape), ngemil: mesh(mangkuk), tidur: mesh(bantal) };
        const sp = mesh(sumpit); Object.values(alat).forEach((m) => g.add(m)); g.add(sp);
        const muka = wajah(o, warna, 0.86); pasangTudung(muka, warna, hewan);
        const nama = tulisan(id === cfg.saya ? 'Kamu' : o.nama, id === cfg.saya ? '#1E1E1E' : warna, 1.5);
        nama.position.set(x, 0.42, z + 0.85);
        const saku = tulisan('+0', '#2FAE66', 1.25);
        saku.visible = false;
        scene.add(g, muka, nama, saku);
        orang[id] = { id, o, g, bdn, kursi, lp, kt, tgn, alat, sp, muka, nama, saku, x, z, warna, jadi: { hp: 0, ngemil: 0, tidur: 0, marah: 0 }, akt: null, sejak: 0, bank: 0, marah: 0, kaget: 0, lambat: 0, tunda: 0.15 + i * 0.07, tik: 0 };
    });
    bahanKini = bahan;
    const me = orang[cfg.saya] ?? null;
    if (me) {
        const cincin = new THREE.Mesh(new THREE.RingGeometry(1.0, 1.1, 40), new THREE.MeshBasicMaterial({ color: '#FFFFFF', transparent: true, opacity: 0.9, toneMapped: false }));
        cincin.rotation.x = -Math.PI / 2; cincin.position.set(me.x, 0.03, me.z); scene.add(cincin);
    }

    // ---------------------------------------------------------------- bos
    const bos = new THREE.Group();
    bos.position.set(0, TB, ZB);
    const kursiBos = rakit((r) => r.k(0.95, 1.15, 0.2, '#5A2E22', 0, 0.5, -0.42, 0.09).k(0.9, 0.18, 0.8, '#6E3A2B', 0, 0.42, 0, 0.07).k(0.14, 0.12, 0.6, '#5A2E22', -0.48, 0.72, 0, 0.05).k(0.14, 0.12, 0.6, '#5A2E22', 0.48, 0.72, 0, 0.05).t(0.06, 0.06, 0.36, H, 0, 0.06).k(0.9, 0.06, 0.12, H, 0, 0.02).k(0.12, 0.06, 0.9, H, 0, 0.02));
    const tubuh = new THREE.Group();
    const jas = mesh(cetak('jasbos')); jas.scale.setScalar(1.35);
    tubuh.add(jas);
    const rambut = mesh(cetak('rambutbos'));
    const tgnBos = [-1, 1].map((s) => { const m = mesh(tangan); m.scale.set(1.5 * s, 1.5, 1.5); m.userData.s = s; tubuh.add(m); pasangLengan(jas, m, s, '#34384F', jas.material, { dua: '#F3F5F8' }); return m; });
    tubuh.position.y = 0.38;
    bos.add(kursiBos, tubuh, rambut);
    const mejaBos = rakit((r) => r.k(2.5, 0.12, 0.8, '#7A4A22', 0, 0.78, 0, 0.04).k(0.6, 0.78, 0.7, '#8F5C36', -0.9, 0, 0, 0.03).k(0.6, 0.78, 0.7, '#8F5C36', 0.9, 0, 0, 0.03).k(0.7, 0.45, 0.05, H, 0, 0.98, -0.1, 0.03).k(0.08, 0.12, 0.08, H, 0, 0.88, -0.1).t(0.09, 0.08, 0.16, P, 0.85, 0.9, 0.1).k(0.4, 0.14, 0.3, P, -0.85, 0.9, 0.05, 0.01));
    mejaBos.position.set(0, TB, ZB - 1.02);
    const dataBos = cfg.orang[cfg.bos] ?? { nama: 'Pak Bos', komputer: true };
    const mukaBos = wajah(dataBos, '#34384F', 1.08);
    const namaBos = tulisan(cfg.bos === cfg.saya ? 'Kamu bosnya' : `${dataBos.nama}${dataBos.komputer ? '' : ' (bos)'}`, '#C8443C', 2.1);
    namaBos.position.set(0, TB + 0.12, ZB + 0.95);
    const tanda = { awas: emoji('❗', 0.8), lihat: emoji('👀', 0.95) };
    const omelan = kartu(512, 160, () => {}, 3.1);
    omelan.visible = false;
    // Sorot mata: kipas merah di lantai + kerucut tipis
    const kipas = new THREE.Mesh(new THREE.CircleGeometry(16, 40, -Math.PI / 2 - 0.85, 1.7), new THREE.MeshBasicMaterial({ color: '#FF3B30', transparent: true, opacity: 0, depthWrite: false, toneMapped: false }));
    kipas.rotation.x = -Math.PI / 2; kipas.position.set(0, 0.035, ZB + 1.2);
    const sorot = new THREE.Mesh(new THREE.ConeGeometry(0.95, 3.6, 28, 1, true), new THREE.MeshBasicMaterial({ color: '#FFF3B0', transparent: true, opacity: 0, depthWrite: false, side: THREE.DoubleSide, toneMapped: false }));
    sorot.position.y = 1.8;
    scene.add(bos, mejaBos, mukaBos, namaBos, tanda.awas, tanda.lihat, omelan, kipas, sorot);

    // ---------------------------------------------------------------- butiran, tulisan melayang, bola kertas
    const N = 260;
    const butir = new THREE.InstancedMesh(new THREE.IcosahedronGeometry(0.5, 1), new THREE.MeshLambertMaterial({ emissive: '#FFFFFF', emissiveIntensity: 0.12 }), N);
    butir.frustumCulled = false;
    const isiButir = Array.from({ length: N }, () => ({ hidup: 0 })), bantu = new THREE.Object3D(), wb = new THREE.Color();
    bantu.scale.setScalar(0); bantu.updateMatrix();
    for (let i = 0; i < N; i++) { butir.setMatrixAt(i, bantu.matrix); butir.setColorAt(i, wb.set('#FFF')); }
    scene.add(butir);
    let giliran = 0;
    const sembur = (k, x, y, z, { warna = ['#FFFFFF'], kec = 2, naik = 1.5, berat = 0, umur = 0.7, besar = 0.2, pipih = false } = {}) => {
        for (let i = 0; i < k; i++) {
            const a = Math.random() * 6.3, v = kec * (0.4 + Math.random() * 0.6);
            isiButir[giliran] = { hidup: umur * (0.7 + Math.random() * 0.5), umur, x, y, z, vx: Math.cos(a) * v, vy: naik * (0.4 + Math.random()), vz: Math.sin(a) * v, berat, besar: besar * (0.6 + Math.random() * 0.7), pipih, p: Math.random() * 6 };
            butir.setColorAt(giliran, wb.set(warna[Math.floor(Math.random() * warna.length)]));
            giliran = (giliran + 1) % N;
        }
        butir.instanceColor.needsUpdate = true;
    };
    const gerakButir = (dt) => {
        isiButir.forEach((b, i) => {
            if (b.hidup <= 0) return;
            b.hidup -= dt; b.vy -= b.berat * dt;
            const rem = Math.pow(b.pipih ? 0.35 : 0.15, dt);
            b.vx *= rem; b.vz *= rem;
            b.x += b.vx * dt; b.y = Math.max(0.03, b.y + b.vy * dt); b.z += b.vz * dt;
            const p = Math.max(0, b.hidup / b.umur), s = b.hidup <= 0 ? 0 : b.besar * Math.min(1, p * 2.5);
            bantu.position.set(b.x, b.y, b.z); bantu.rotation.set(b.p + b.hidup * 9, b.p, b.hidup * 7); bantu.scale.set(s, b.pipih ? s * 0.15 : s, s); bantu.updateMatrix();
            butir.setMatrixAt(i, bantu.matrix);
        });
        butir.instanceMatrix.needsUpdate = true;
    };
    const layang = [];
    const terbang = (s, x, y, z, { vx = 0, vy = 0.8, lama = 1.6, goyang = 0 } = {}) => { s.position.set(x, y, z); scene.add(s); layang.push({ s, x, vx, vy, lama, goyang, umur: 0, lebar: s.scale.x, tinggi: s.scale.y }); };
    const simpanEmoji = {};
    const emojiTerbang = (e, x, y, z, opsi, lebar = 0.42) => { simpanEmoji[e] ??= emoji(e, 1).material.map; const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: simpanEmoji[e], transparent: true, depthTest: false, toneMapped: false })); s.renderOrder = 5; s.scale.set(lebar, lebar, 1); s.userData.bersama = true; terbang(s, x, y, z, opsi); };
    const lemparan = [];

    // ---------------------------------------------------------------- keadaan & kejadian
    let t = 0;
    let st = null, selisihJam, nomor = null, guncang = 0, zum = 0, tertegur = null, tahan = null, tahanSejak = 0, harusLepas = false;
    const kini = () => performance.now() / 1000 + (selisihJam ?? 0);
    const kejadian = (k) => {
        const p = orang[k.p];
        if (! p) return;
        const saya = p === me;
        if (k.j === 'aman') {
            terbang(tulisan(`+${k.nilai}`, '#2FAE66', saya ? 2.0 : 1.5), p.x, 2.2, p.z);
            sembur(saya ? 22 : 8, p.x, 1.6, p.z, { warna: ['#FFD666', '#F5B700', '#FFF3B0'], kec: 2.4, naik: 3.6, berat: 8, umur: 1, besar: 0.15, pipih: true });
            if (saya) hook.pesan(k.nilai >= 40 ? `Nekat! +${k.nilai} aman 😎` : `+${k.nilai} aman`, 'bagus');
        } else if (k.j === 'marah') {
            // Ketahuan bareng-bareng: di layar sendiri, yang diomelin tetap diri sendiri
            const teks = OMEL[k.n % OMEL.length], utama = ! (tertegur && tertegur.p === me && tertegur.umur < 1.5);
            if (utama) tertegur = { p, umur: 0 };
            if (utama) omelan.ulang((g) => {
                g.fillStyle = '#1E1E1E'; g.beginPath(); g.roundRect(4, 4, 504, 122, 34); g.moveTo(226, 120); g.lineTo(256, 158); g.lineTo(290, 120); g.fill();
                g.fillStyle = '#FFFFFF'; g.beginPath(); g.roundRect(12, 12, 488, 106, 28); g.moveTo(238, 114); g.lineTo(256, 142); g.lineTo(276, 114); g.fill();
                huruf(g, 34); g.fillStyle = '#1E1E1E'; g.fillText(p.o.nama === 'Kamu' ? cfg.namaSaya.toUpperCase() : p.o.nama.toUpperCase(), 256, 42, 450); huruf(g, 46); g.fillStyle = '#E8483F'; g.fillText(teks, 256, 87, 460);
            });
            sembur(20, p.x, 1.8, p.z, { warna: ['#FF3B30', '#FF9D92', '#FFD666'], kec: 3.4, naik: 3, umur: 0.7, besar: 0.2 });
            terbang(tulisan(`−${k.nilai}`, '#E8483F', 1.9), p.x, 2.5, p.z, { lama: 2.2 });
            if (! tenang) { guncang = saya ? 0.5 : 0.22; zum = 1; }
            if (saya) { navigator.userActivation?.hasBeenActive && navigator.vibrate?.([80, 40, 160]); tahan = null; harusLepas = true; }
            hook.pesan(saya ? `KETAHUAN! −${k.nilai} 😭` : `${p.o.nama} ketahuan ${{ hp: 'main HP', ngemil: 'ngemil', tidur: 'tidur' }[k.a]}! 😂`, saya ? 'jelek' : 'info');
            hook.ketahuan(saya);
        } else if (k.j === 'lempar') {
            const q = orang[k.k];
            const m = mesh(bola, new THREE.MeshStandardMaterial({ color: '#FFFDF7', roughness: 0.9, flatShading: true }));
            scene.add(m); lemparan.push({ m, p, q, umur: 0 });
            if (q === me) hook.pesan(`${p.o.nama} ngelempar kertas ke kamu! Kaget 1 detik`, 'jelek');
            else if (saya) hook.pesan(`Kena ${q.o.nama}! Dia kaget 😈`, 'bagus');
        }
    };
    const terima = (k) => {
        st = k;
        for (const [id, [akt, sejak, selesai, bank, marah, kali]] of Object.entries(k.w)) {
            const o = orang[id];
            if (! o) continue;
            Object.assign(o, { sAkt: akt || null, sSejak: sejak, sSelesai: selesai, marah, kali });
            if (bank !== o.bank) { o.bank = bank; o.nama.ulang(pil(`${o === me ? 'Kamu' : o.o.nama.slice(0, 9)} · ${bank}`, o === me ? '#1E1E1E' : o.warna)); }
        }
        const akhir = k.kejadian.at(-1)?.n ?? 0;
        if (nomor !== null) k.kejadian.filter((q) => q.n > nomor).forEach(kejadian);
        nomor = Math.max(nomor ?? 0, akhir);
        hook.keadaan({ mulai: k.mulai, tangkap: k.tangkap, bank: me?.bank ?? 0, berisik: k.berisik, siap: k.siap, marah: me?.marah ?? 0 });
    };
    /** Bos lagi apa: [putaran 0–1, 'aman' | 'awas' | 'lihat'] */
    const tatapan = (jam) => {
        for (const [, j, s, a, b, e] of [...(st?.tengok ?? [])].reverse()) {
            if (jam < s || jam > e) continue;
            const palsu = j === 'palsu';
            if (jam < a) return [palsu ? Math.sin((jam - s) / (e - s) * Math.PI) * 0.42 : halus((jam - s) / (a - s)), 'awas'];
            if (palsu) return [Math.sin((jam - s) / (e - s) * Math.PI) * 0.42, 'awas'];
            return jam <= b ? [1, 'lihat'] : [1 - halus((jam - b) / (e - b)), 'aman'];
        }
        return [0, 'aman'];
    };

    // ---------------------------------------------------------------- jaringan
    let no = 0, noPakai = 0, diJalan = 0, terakhir = 0, mati = false, tKirim;
    const kirim = async (aksi) => {
        const k = ++no;
        if (! aksi) diJalan++;
        terakhir = performance.now();
        try {
            const r = await fetch(cfg.url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ t: cfg.token, akt: tahan, w: selisihJam === undefined ? undefined : Math.round(kini() * 1000) / 1000, ...(aksi ? { aksi } : {}) }) });
            if (r.ok && ! mati) {
                const j = await r.json(), beda = j.n - performance.now() / 1000;
                selisihJam = selisihJam === undefined || Math.abs(beda - selisihJam) > 1 ? beda : selisihJam * 0.9 + beda * 0.1;
                if (k > noPakai) { noPakai = k; terima(j.k); }
            }
        } catch { /* coba lagi */ }
        if (! aksi) diJalan--;
    };
    const jadwal = () => {
        if (mati) return;
        if (diJalan < 2 && performance.now() - terakhir >= 200) kirim();
        tKirim = setTimeout(jadwal, 30);
    };
    const santai = (akt) => {
        if (akt === tahan || ! me || ! st?.mulai) return;
        if (akt && (harusLepas || kini() < me.marah)) return;
        tahan = akt;
        if (akt) tahanSejak = kini();
        kirim(); // langsung lapor, jamnya ikut dikirim
    };
    const lepasTombol = () => { harusLepas = false; santai(null); };

    // ---------------------------------------------------------------- gambar
    const v3 = new THREE.Vector3();
    const gambarOrang = (o, jam, dt, lihat) => {
        // Punya sendiri: langsung ikut tombol, nggak nunggu server
        const akt = o === me ? tahan : o.sAkt && ! (o.sSelesai && jam > o.sSelesai - 0.15) ? o.sAkt : null;
        const dimarahi = jam < o.marah;
        if (akt && akt !== o.akt) o.sejak = o === me ? tahanSejak : o.sSejak;
        if (akt !== o.akt && ! akt && ! dimarahi && ! (cfg.sayaBos && lihat !== 'lihat')) o.gugup = 1;
        o.akt = akt;
        o.gugup = Math.max(0, (o.gugup ?? 0) - dt * 1.6);
        o.kaget = Math.max(0, o.kaget - dt);
        const f = 1 - Math.exp(-dt * 15);
        for (const j of ['hp', 'ngemil', 'tidur']) o.jadi[j] += ((akt === j && ! dimarahi ? 1 : 0) - o.jadi[j]) * f;
        o.jadi.marah += ((dimarahi ? 1 : 0) - o.jadi.marah) * f;
        const { hp, ngemil, tidur, marah } = o.jadi, kerja = Math.max(0, 1 - hp - ngemil - tidur - marah);
        const muncul = membal((t - o.tunda) / 0.6);
        o.g.scale.set(muncul, muncul, muncul);
        const ngebut = 1 + (lihat === 'lihat' ? 0.9 : 0) + o.gugup;
        o.ketik = (o.ketik ?? o.id) + dt * 15 * ngebut;
        const ketik = Math.sin(o.ketik), gemetar = marah * Math.sin(t * 46) * 0.03 + (o.kaget > 0 ? Math.sin(t * 60) * 0.05 : 0), napas = Math.sin(t * 1.8 + o.id);
        const kunyah = Math.sin(t * 7 + o.id), goyang = hp * Math.sin(t * 3.4 + o.id) * 0.05;
        o.bdn.position.set(gemetar, 0.32 - marah * 0.12 + kerja * Math.abs(ketik) * 0.012 * ngebut, -0.42);
        o.bdn.rotation.set(tidur * 0.62 + kerja * 0.1 - marah * 0.08 + hp * -0.1, 0, goyang);
        o.bdn.scale.set(1, 1 + tidur * napas * 0.035 - marah * 0.12, 1);
        // Kepala: tegak saat kerja, rebah ke bantal saat tidur, ciut saat dimarahi
        const kx = campur(gemetar + goyang * 1.6, 0.32, tidur), ky = campur(1.55 + kerja * Math.abs(ketik) * 0.02 - marah * 0.2 + ngemil * (kunyah > 0 ? -0.03 : 0) + (o.kaget > 0 ? 0.12 : 0), 1.22 + napas * 0.025, tidur), kz = campur(-0.32 + kerja * 0.05, 0.42, tidur);
        o.muka.position.set(o.x + kx * muncul, ky * muncul, o.z + kz * muncul);
        o.muka.material.rotation = -tidur * 1.15 + goyang * 1.5 + marah * Math.sin(t * 30) * 0.08;
        const sk = 0.86 * muncul;
        o.muka.scale.set(sk * (1 - marah * 0.12) * (1 + ngemil * kunyah * 0.035), sk * (1 - marah * 0.2) * (1 - ngemil * kunyah * 0.035), 1);
        o.muka.material.color.setRGB(1, 1 - marah * 0.4, 1 - marah * 0.45).multiplyScalar(1 - gelap * 0.9);
        o.nama.material.opacity = 1 - gelap;
        // Alat santai: muncul dari bawah meja
        const alat = o.alat;
        alat.hp.visible = hp > 0.02; alat.hp.position.set(0.3 + goyang, campur(0.6, 1.24, hp), 0.12); alat.hp.rotation.set(-0.25, 0.35, 0.12 + goyang); alat.hp.scale.setScalar(Math.max(0.01, hp) * 1.15);
        alat.ngemil.visible = o.sp.visible = ngemil > 0.02; alat.ngemil.position.set(0.3, 0.815, 0.3); alat.ngemil.scale.setScalar(Math.max(0.01, membal(ngemil)) * 1.2);
        const suap = (Math.sin(t * 3.5 + o.id) + 1) / 2;
        o.sp.position.set(campur(0.32, 0.14, suap), campur(1.08, 1.45, suap) * Math.max(0.6, ngemil), campur(0.3, 0.1, suap)); o.sp.rotation.set(0.5, 0, -0.5); o.sp.scale.setScalar(Math.max(0.01, ngemil));
        alat.tidur.visible = tidur > 0.02; alat.tidur.position.set(0.32, 0.88, 0.34); alat.tidur.scale.setScalar(Math.max(0.01, membal(tidur)));
        o.lp.position.y = 0.815 + kerja * Math.abs(ketik) * 0.006; o.lp.position.x = campur(-0.12, -0.42, Math.max(ngemil, tidur));
        o.kt.rotation.y = -0.2 + kerja * Math.sin(o.ketik * 0.3) * 0.08;
        o.tgn.forEach((m) => {
            const s = m.userData.s;
            const x = campur(campur(-0.12 + s * 0.16, 0.3 + s * 0.1, hp), campur(s > 0 ? campur(0.36, 0.2, suap) : 0.1, s * 0.3, tidur), Math.max(ngemil, tidur));
            const y = campur(campur(0.87 + Math.max(0, Math.sin(o.ketik + (s > 0 ? 0 : Math.PI))) * 0.07, 1.12, hp), s > 0 && ngemil > 0.4 ? campur(1.15, 1.5, suap) : 0.88, Math.max(ngemil, tidur));
            m.position.set(x, campur(y, 0.95, marah), campur(0.12, 0.02, hp));
            if (marah > 0.3) m.position.set(s * 0.2, 1.3, 0.0); // nutup muka
        });
        o.kursi.rotation.y = goyang * 2;
        // Saku: poin yang belum aman
        const lama = jam - o.sejak;
        o.saku.visible = Boolean(akt && lama > 0.2);
        if (o.saku.visible) {
            const [, , r] = cfg.santai[akt], nilai = Math.floor(r * (Math.min(lama, 3) + 1.5 * jepit(lama - 3, 0, 3) + 2 * Math.max(0, lama - 6)));
            if (nilai !== o.nilai) { o.nilai = nilai; o.denyut = 1; o.saku.ulang(pil(`+${nilai}`, lama > 6 ? '#E8483F' : lama > 3 ? '#F28A1E' : '#46A05A')); }
            o.denyut = (o.denyut ?? 0) * Math.exp(-dt * 10);
            const u = (1.15 + Math.min(0.5, lama * 0.05)) * (1 + o.denyut * 0.12);
            o.saku.scale.set(u, u / 4, 1);
            o.saku.position.set(o.x + (lama > 6 ? Math.sin(t * 40) * 0.02 : 0), campur(2.18, 1.98, tidur), o.z - 0.1);
        } else o.nilai = null;
        // Hiasan kecil
        o.tik -= dt;
        if (o.tik <= 0) {
            o.tik = akt === 'tidur' ? 0.75 : akt ? 0.85 : 0.3;
            if (akt === 'tidur') emojiTerbang('💤', o.x + 0.55, 1.6, o.z + 0.3, { vx: 0.3, vy: 0.7, lama: 1.7, goyang: 0.1 });
            else if (akt === 'hp') emojiTerbang(['❤️', '😂', '👍'][Math.floor(Math.random() * 3)], o.x + 0.42, 1.5, o.z + 0.2, { vx: 0.15, vy: 0.9, lama: 1.1, goyang: 0.08 }, 0.3);
            else if (akt === 'ngemil') sembur(3, o.x + 0.3, 1.1, o.z + 0.3, { warna: ['#FFFFFF', '#FFF3E0'], kec: 0.25, naik: 0.9, umur: 0.9, besar: 0.13 });
            else if (dimarahi) sembur(3, o.x + (Math.random() - 0.5) * 0.5, 1.5, o.z + 0.1, { warna: ['#7FD3F8', '#BFEFFF'], kec: 1.4, naik: 2, berat: 8, umur: 0.7, besar: 0.13 });
            else if (lihat === 'lihat' || o.gugup > 0.2) sembur(1, o.x + 0.35, 1.85, o.z - 0.1, { warna: ['#8FDCF5'], kec: 0.8, naik: 1.6, berat: 7, umur: 0.6, besar: 0.12 });
        }
        o.nama.scale.set(1.5 * muncul, 0.375 * muncul, 1);
    };
    // Layar bos: `pandang` 0 = menghadap meja, 1 = menghadap karyawan. Naiknya ngikut server, turunnya pelan biar nggak ketutup mendadak.
    let aBos = Math.PI, merah = 0, layar = '', pandang = 1, tPandang = 0, tahanLihat = 0, gelap = 0, tBunyi = 0, dekat = false;
    const aturPandang = (putar, mode, dt) => {
        tPandang += dt;
        if (mode === 'lihat') tahanLihat = tPandang + 0.6;
        if (tertegur && tertegur.umur < 2.7) tahanLihat = Math.max(tahanLihat, tPandang + 0.3); // omelannya ditonton sampai habis
        const mau = st?.mulai ? putar : 1;
        if (mau >= pandang) pandang = mau;
        else if (tPandang > tahanLihat) pandang = Math.max(mau, pandang - dt * 0.85);
        const gelapKe = st?.mulai && mode !== 'lihat' && tPandang > tahanLihat - 0.45 ? 1 : 0;
        gelap += (gelapKe - gelap) * (1 - Math.exp(-dt * (gelapKe ? 4 : 16)));
        bahanOrang.color.setRGB(1 - gelap * 0.88, 1 - gelap * 0.9, 1 - gelap * 0.8);
        bahanOrang.envMapIntensity = 1 - gelap * 0.9;
        // Bunyi mencurigakan dari belakang: cuma seberapa rame, bukan siapa
        tBunyi -= dt;
        if (tBunyi <= 0 && gelap > 0.8 && pandang < 0.1 && st.berisik > 0) {
            const b = st.berisik, sisi = Math.random() < 0.5 ? -1 : 1, daftar = b > 0.6 ? ['Zzz…', 'Grook!', 'Kriuk'] : b > 0.3 ? ['Kriuk', 'Slurp!', 'Hihihi'] : ['Hihihi', 'Klik klik'];
            tBunyi = 1.5 - b * 0.9;
            terbang(tulisan(daftar[Math.floor(Math.random() * daftar.length)], b > 0.6 ? '#D93A2B' : b > 0.3 ? '#C26A00' : '#3B7F4B', 1.25), sisi * (0.95 + Math.random() * 0.25), TB + 1.7 + Math.random() * 0.7, ZB, { vx: sisi * 0.12, vy: 0.45, lama: 1.5, goyang: 0.05 });
        }
    };
    const kamPutar = () => (! cfg.sayaBos ? 1 : tenang ? (pandang > 0.6 ? 1 : 0) : halus(jepit((pandang - 0.42) / 0.58, 0, 1))); // badan muter duluan, kamera nyusul
    const gambarBos = (jam, dt, asli) => {
        const [putar, mode] = tatapan(jam);
        if (cfg.sayaBos) aturPandang(putar, mode, Math.min(0.25, asli)); // waktu asli: di HP lambat pun baliknya nggak telat
        const tujuan = Math.PI * (1 - (cfg.sayaBos ? pandang : putar));
        aBos += (tujuan - aBos) * (1 - Math.exp(-dt * 30));
        const lihat = mode === 'lihat', depan = Math.cos(aBos - Math.atan2(kamera.position.x, kamera.position.z - ZB)), geram = tertegur && tertegur.umur < 2.6 ? 1 : 0;
        const lompat = geram ? Math.abs(Math.sin(t * 13)) * 0.16 : mode === 'awas' ? Math.abs(Math.sin(t * 20)) * 0.03 : 0;
        bos.rotation.y = aBos;
        bos.position.y = TB;
        tubuh.position.set(0, 0.38 + lompat, 0);
        tubuh.rotation.x = lihat ? 0.12 + geram * 0.1 : 0.04;
        const yk = 1.98 + lompat + Math.sin(t * 2.2) * 0.012;
        rambut.position.set(0, yk - 0.03, -0.14); rambut.scale.set(1, 1.02, 0.86);
        mukaBos.visible = depan > 0.05;
        v3.set(Math.sin(aBos) * 0.34, TB + yk, ZB + Math.cos(aBos) * 0.34);
        mukaBos.position.copy(v3);
        const curiga = cfg.sayaBos && ! lihat && pandang < 0.1 ? st?.berisik ?? 0 : 0;
        mukaBos.material.rotation = curiga > 0.2 ? Math.sin(t * 2.4) * 0.16 * curiga : 0;
        namaBos.visible = ! cfg.sayaBos || kamPutar() > 0.6;
        const u = 1.08 * (lihat ? 1.12 + Math.sin(t * 9) * 0.02 : 1);
        mukaBos.scale.set(u * jepit(depan * 1.25, 0.05, 1), u, 1);
        mukaBos.material.color.setRGB(1, 1 - (geram ? 0.35 : 0), 1 - (geram ? 0.4 : 0));
        tgnBos.forEach((m) => { const s = m.userData.s; if (lihat && s > 0) { const q = geram ? Math.sin(t * 24) * 0.09 : 0; m.position.set(0.42, 0.85 + q, 0.75); } else m.position.set(s * 0.45, lihat ? 0.55 : 0.52 + Math.abs(Math.sin(t * 9 + s)) * 0.05, lihat ? 0.15 : 0.45); });
        merah += ((lihat ? 1 : 0) - merah) * (1 - Math.exp(-dt * 14));
        kipas.material.opacity = merah * (0.2 + Math.sin(t * 8) * 0.04);
        kipas.scale.setScalar(0.4 + merah * 0.6);
        langit.intensity = 0.95 - merah * 0.3; matahari.intensity = 2.1 - merah * 0.7;
        langit.color.setRGB(1, 1 - merah * 0.22, 1 - merah * 0.25);
        tanda.awas.visible = mode === 'awas' && kamPutar() > 0.6; tanda.lihat.visible = lihat && ! geram;
        const yt = TB + 3.0 + Math.abs(Math.sin(t * 10)) * 0.1;
        tanda.awas.position.set(0, yt, ZB); tanda.lihat.position.set(0, yt, ZB);
        if (geram && Math.random() < dt * 16) [-1, 1].forEach((s) => sembur(1, s * 0.5, TB + 2.1, ZB, { warna: ['#FFFFFF', '#FFD9D2'], kec: 1.2, naik: 1.6, umur: 0.6, besar: 0.22 }));
        if (tertegur) {
            tertegur.umur += dt;
            const q = tertegur.umur, m = membal(q / 0.35) * jepit((3 - q) * 4, 0, 1);
            omelan.visible = m > 0.01 && kamPutar() > 0.6; omelan.position.set(0, TB + 3.25, ZB + 0.3); omelan.scale.set(3.1 * m, 3.1 * m * 160 / 512, 1); omelan.material.rotation = q < 1.6 ? Math.sin(t * 34) * 0.025 : 0;
            sorot.position.set(tertegur.p.x, 1.8, tertegur.p.z); sorot.material.opacity = 0.34 * m;
            if (q > 3) { tertegur = null; omelan.visible = false; sorot.material.opacity = 0; }
        }
        if (mode !== layar) { layar = mode; hook.tatap(mode); }
        if (cfg.sayaBos && dekat !== kamPutar() < 0.3) { dekat = ! dekat; hook.dekat(dekat); }
        return mode;
    };

    // ---------------------------------------------------------------- kamera: cari jarak terdekat yang memuat semua orang
    const titikMuat = [];
    tempat.forEach(([x, z]) => titikMuat.push([x - 0.85, 0.2, z + 0.9], [x + 0.85, 0.2, z + 0.9], [x, 2.3, z]));
    titikMuat.push([-1.3, TB + 3.3, ZB], [1.3, TB + 3.3, ZB]);
    let jarak = 14, geserY = 0;
    const tengahZ = ZB / 2 + 0.2, arah = new THREE.Vector3(0, tegak ? 0.74 : 0.52, 1).normalize();
    const pasang = (d) => { kamera.position.set(arah.x * d, 1 + arah.y * d, tengahZ + arah.z * d); kamera.lookAt(0, 1, tengahZ); kamera.updateMatrixWorld(); };
    /** Kamera memutari bos: dari depan mejanya (layar bos) sampai pandangan seluruh kantor. */
    const pasangKamera = (kali = 1) => {
        const f = kamPutar(), w = induk.clientWidth, h = induk.clientHeight, d = Math.max(6.2, 3.3 / (0.611 * kamera.aspect));
        pasang(jarak * kali);
        const { x, y, z } = kamera.position;
        if (f < 1) {
            const a = Math.PI * (1 - f), r = campur(d, z - ZB, f);
            kamera.position.set(x + Math.sin(a) * r + (1 - f) * 0.5, campur(TB + 2.9, y, f), ZB + Math.cos(a) * r);
            kamera.lookAt(0, campur(TB + 1.55, 1, f), campur(ZB + 0.3, tengahZ, f));
        }
        kamera.setViewOffset(w, h, 0, campur(tegak ? 75 : 45, -geserY, f), w, h);
        belakang.visible = kamera.position.z > zBelakang;
        depanR.visible = kamera.position.z < zDepan;
    };
    const ukur = () => {
        const w = induk.clientWidth, h = induk.clientHeight;
        if (! w || ! h) return;
        renderer.setSize(w, h, false);
        kamera.aspect = w / h;
        kamera.clearViewOffset();
        kamera.updateProjectionMatrix();
        // Ruang buat tulisan di atas & tombol di bawah
        const atas = 1 - 2 * Math.min(0.2, 78 / h), bawah = -1 + 2 * Math.min(0.3, (tegak ? 150 : 128) / h);
        for (jarak = 5; jarak < 60; jarak += 0.25) {
            pasang(jarak);
            let x = 0, y1 = -9, y2 = 9;
            titikMuat.forEach((q) => { v3.set(...q).project(kamera); x = Math.max(x, Math.abs(v3.x)); y1 = Math.max(y1, v3.y); y2 = Math.min(y2, v3.y); });
            if (x < 0.97 && y1 - y2 < atas - bawah) { geserY = ((y1 + y2) / 2 - (atas + bawah) / 2) * h / 2; break; }
        }
        pasangKamera();
        renderer.render(scene, kamera); // setSize mengosongkan kanvas: jangan sampai kelihatan kosong
    };
    const pengukur = new ResizeObserver(ukur);
    pengukur.observe(induk);
    ukur();

    let lalu = performance.now(), raf = 0, lambat = 0, hitung = 0;
    const langkah = (jamKini) => {
        if (mati) return;
        raf = requestAnimationFrame(langkah);
        const asli = (jamKini - lalu) / 1000, dt = Math.min(0.05, Math.max(0.001, asli));
        lalu = jamKini;
        t += dt;
        const jam = kini(), mode = gambarBos(jam, dt, asli);
        Object.values(orang).forEach((o) => gambarOrang(o, jam, dt, mode));
        for (let i = lemparan.length - 1; i >= 0; i--) {
            const q = lemparan[i], p = (q.umur += dt) / 0.6;
            q.m.position.set(campur(q.p.x, q.q.x, p), 1.6 + Math.sin(Math.min(1, p) * Math.PI) * 1.3, campur(q.p.z, q.q.z, p)); q.m.rotation.set(t * 14, t * 9, 0);
            if (p >= 1) { q.q.kaget = 1; sembur(12, q.q.x, 1.7, q.q.z, { warna: ['#FFFFFF', '#E9E4D8'], kec: 2.6, naik: 2, berat: 5, umur: 0.7, besar: 0.17 }); emojiTerbang('💢', q.q.x + 0.4, 2.0, q.q.z, { vy: 0.5, lama: 1 }, 0.6); scene.remove(q.m); q.m.material.dispose(); lemparan.splice(i, 1); }
        }
        for (let i = layang.length - 1; i >= 0; i--) {
            const q = layang[i]; q.umur += dt;
            q.x += q.vx * dt; q.s.position.x = q.x + Math.sin(q.umur * 5) * q.goyang; q.s.position.y += q.vy * dt;
            const m = membal(q.umur / 0.3); q.s.scale.set(q.lebar * m, q.tinggi * m, 1); q.s.material.opacity = jepit((q.lama - q.umur) * 3, 0, 1);
            if (q.umur > q.lama) { scene.remove(q.s); if (! q.s.userData.bersama) q.s.material.map.dispose(); q.s.material.dispose(); layang.splice(i, 1); }
        }
        gerakButir(dt);
        guncang *= Math.exp(-dt * 6); zum *= Math.exp(-dt * 1.4);
        const masuk = 1 - halus(jepit((t - 0.2) / 1.5, 0, 1));
        pasangKamera(1 + masuk * 0.7 - zum * 0.05);
        kamera.position.x += Math.sin(t * 71) * guncang * 0.35; kamera.position.y += Math.sin(t * 83) * guncang * 0.25;
        renderer.render(scene, kamera);
        if (t > 3 && asli < 0.2) {
            lambat += asli;
            if (++hitung === 90) { if (lambat / 90 > 0.03) { if (rasio > 1) { rasio = 1; renderer.setPixelRatio(1); ukur(); } else matahari.castShadow = false; } lambat = hitung = 0; }
        }
    };
    raf = requestAnimationFrame(langkah);
    jadwal();

    return {
        santai, lepasTombol, kini, aksi: (a) => kirim(a),
        tahan: () => tahan,
        tutup() {
            mati = true;
            cancelAnimationFrame(raf);
            clearTimeout(tKirim);
            pengukur.disconnect();
            scene.traverse((o) => { o.geometry?.dispose(); [o.material].flat().forEach((m) => { m?.map?.dispose(); m?.dispose(); }); });
            Object.values(simpanEmoji).forEach((m) => m.dispose());
            bahanOrang.dispose(); suasana.dispose(); pmrem.dispose(); renderer.dispose(); renderer.forceContextLoss();
        },
    };
}
