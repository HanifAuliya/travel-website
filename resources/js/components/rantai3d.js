// Rantai Kaki: dunia 3D, gerakan sendiri, tarikan rantai, dan jaringan.
// Tiap HP ngitung badannya sendiri. Yang gelantungan ngikut ke tetangga yang (lebih dekat ke) orang yang masih berdiri;
// yang berdiri cuma keseret pelan. Jadi nggak ada dua HP yang rebutan mindahin orang yang sama.
import { longgar, santai } from './laju';
import * as THREE from 'three';
import { warnaPemain } from './hewan-aset';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import * as A from './rantai-aset';

const JALAN = 4.7, LOMPAT = 7.6, G = 18.5, R = 0.3, TINGGI = 1.45, MANJAT = 1.7;
export const TERIAK = ['', '3, 2, 1…', 'Tunggu!', 'Tahan!', 'Jalan!'];
const jepit = (v, a, b) => Math.max(a, Math.min(b, v)), putar = (a, b, k) => a + Math.atan2(Math.sin(b - a), Math.cos(b - a)) * k;

export function buatRantai3D(kanvas, cfg, S) {
    const hp = window.matchMedia('(pointer: coarse)').matches, tema = cfg.peta.kunci, T = A.TEMA[tema], L = cfg.panjang;
    const renderer = new THREE.WebGLRenderer({ canvas: kanvas, antialias: true, powerPreference: 'high-performance' });
    renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFSoftShadowMap; renderer.toneMapping = THREE.ACESFilmicToneMapping; renderer.toneMappingExposure = 1.02;
    const scene = new THREE.Scene(), kamera = new THREE.PerspectiveCamera(62, 1, 0.1, 260); scene.fog = new THREE.Fog(T.kabut, 32, 120);
    const pm = new THREE.PMREMGenerator(renderer); scene.environment = pm.fromScene(new RoomEnvironment(), 0.04).texture; scene.environmentIntensity = 0.42; pm.dispose();
    scene.add(new THREE.HemisphereLight('#FFFFFF', T.kabut, 1.15));
    const surya = new THREE.DirectionalLight(T.matahari, 2.5); surya.castShadow = true; surya.shadow.mapSize.setScalar(hp ? 1024 : 2048); Object.assign(surya.shadow.camera, { left: -14, right: 14, top: 14, bottom: -14, near: 1, far: 60 }); surya.shadow.bias = -0.0006; surya.shadow.normalBias = 0.03; scene.add(surya, surya.target);
    const bahan = new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 0.68 });
    const jala = (geo, m = bahan, bayang = true) => { const q = new THREE.Mesh(geo, m); q.castShadow = q.receiveShadow = bayang; return q; };

    // ---------------------------------------------------------------- langit & menara
    const langit = new THREE.Mesh(new THREE.SphereGeometry(200, 24, 14), new THREE.ShaderMaterial({ side: THREE.BackSide, depthWrite: false, fog: false, uniforms: { a: { value: new THREE.Color(T.langit[0]) }, b: { value: new THREE.Color(T.langit[1]) } }, vertexShader: 'varying float h; void main(){ h = normalize(position).y; gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.); }', fragmentShader: 'uniform vec3 a, b; varying float h; void main(){ gl_FragColor = vec4(mix(b, a, smoothstep(-.05, .65, h)), 1.);\n#include <colorspace_fragment>\n}' })); scene.add(langit);
    const alas = new THREE.Mesh(new THREE.CircleGeometry(150, 48), new THREE.MeshStandardMaterial({ color: T.tanah, roughness: 1 })); alas.rotation.x = -Math.PI / 2; alas.position.y = -17; scene.add(alas);
    const puncak = cfg.peta.pojok.at(-1); const batang = jala(A.tiang(tema, puncak[1] - 1)); batang.castShadow = false; scene.add(batang);
    const awan = []; { const geo = [A.awanBesar(1, T.awan), A.awanBesar(9, T.awan)], m = new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 1, transparent: true, opacity: 0.94 }); for (let i = 0; i < (hp ? 16 : 30); i++) { const q = jala(geo[i % 2], m, false), a = i * 2.4, j = i < 14 ? 16 + (i % 7) * 5 : 38 + (i % 5) * 9; q.position.set(Math.cos(a) * j, i < 14 ? -13 + (i % 3) : ((i * 7) % 44) - 4, Math.sin(a) * j); q.scale.setScalar(0.8 + (i % 4) * 0.4); q.userData.a = a; q.userData.j = j; awan.push(q); scene.add(q); } }

    // ---------------------------------------------------------------- lantai
    const kotak = [], gerak = [], ban = [], kedip = [];
    const teksBan = (() => { const c = document.createElement('canvas'); c.width = c.height = 128; const g = c.getContext('2d'); g.fillStyle = tema === 'dapur' ? '#4C5663' : '#3A3F4D'; g.fillRect(0, 0, 128, 128); g.fillStyle = tema === 'dapur' ? '#FF8A5B' : '#FFC93C'; g.beginPath(); g.moveTo(24, 40); g.lineTo(64, 84); g.lineTo(104, 40); g.lineTo(104, 62); g.lineTo(64, 106); g.lineTo(24, 62); g.fill(); g.fillStyle = 'rgba(255,255,255,.12)'; g.fillRect(0, 0, 128, 5); const t = new THREE.CanvasTexture(c); t.wrapS = t.wrapT = THREE.RepeatWrapping; t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = 8; return t; })();
    cfg.peta.lantai.forEach(([jenis, x, y, z, w, t, d, g], n) => {
        const b = { jenis, x, y, z, w: w / 2, t, d: d / 2, g: g ?? {}, px: x, py: y, pz: z, ox: x, oy: y, oz: z, ada: true }; kotak.push(b); let q;
        if (jenis === 'ban') {
            const [bx, bz] = b.g.b, panjang = Math.abs(bx) > Math.abs(bz), tex = teksBan.clone(); tex.needsUpdate = true; const laju = Math.hypot(bx, bz), arah = Math.atan2(bx, bz);
            const pl = panjang ? w : d, lb = panjang ? d : w; tex.repeat.set(Math.round(lb / 1.1), Math.round(pl / 1.1)); const r = new A.Rakit(); q = new THREE.Group();
            r.k(w, t * 0.8, d, '#5F6879', 0, -t - 0.02, 0, 0.12); for (const s of [-1, 1]) r.k(panjang ? w * 1.02 : 0.14, 0.22, panjang ? 0.14 : d * 1.02, '#E4572E', panjang ? 0 : s * (w / 2 + 0.02), -0.2, panjang ? s * (d / 2 + 0.02) : 0, 0.05); for (let i = 0; i < 6; i++) for (const s of [-1, 1]) r.t(0.11, 0.11, 0.05, '#C3CBD6', panjang ? (i - 2.5) * w * 0.16 : s * w * 0.52, -t * 0.62, panjang ? s * d * 0.52 : (i - 2.5) * d * 0.16, panjang ? [Math.PI / 2, 0, 0] : [0, 0, Math.PI / 2], 14);
            const muka = new THREE.Mesh(new THREE.PlaneGeometry(lb, pl), new THREE.MeshStandardMaterial({ map: tex, roughness: 0.75 })); muka.geometry.rotateX(-Math.PI / 2); muka.rotation.y = arah; muka.position.y = -0.004; muka.receiveShadow = true; q.add(jala(r.jadi()), muka); ban.push([tex, laju / 1.1]);
        } else if (jenis === 'pantul') { q = new THREE.Group(); b.alas = jala(A.pantul(w, d, tema)); b.pegas = jala(A.pegas(w, d)); q.add(b.alas, b.pegas); gerak.push(b); }
        else if (jenis === 'kedip') { const r = new A.Rakit(); r.k(w, 0.3, d, '#FFFFFF', 0, -0.3, 0, 0.1); b.m = new THREE.MeshStandardMaterial({ color: tema === 'kantor' ? '#5AC8F0' : tema === 'dapur' ? '#FFB84D' : '#C79BFF', roughness: 0.25, transparent: true, opacity: 0.9, emissive: tema === 'dapur' ? '#FF7A1A' : '#3F6CFF', emissiveIntensity: 0.28 }); q = jala(r.jadi(), b.m); const rr = new A.Rakit(); rr.k(w * 1.03, 0.1, 0.1, '#FFFFFF', 0, -0.36, d / 2, 0.03).k(w * 1.03, 0.1, 0.1, '#FFFFFF', 0, -0.36, -d / 2, 0.03).k(0.1, 0.1, d, '#FFFFFF', w / 2, -0.36, 0, 0.03).k(0.1, 0.1, d, '#FFFFFF', -w / 2, -0.36, 0, 0.03); const rangka = jala(rr.jadi()); rangka.position.set(x, y, z); scene.add(rangka); kedip.push(b); }
        else { const r = new A.Rakit(); A.lantai(r, tema, jenis, w, t, d, n); q = jala(r.jadi()); }
        if (b.g.s) gerak.push(b); b.q = q; q.position.set(x, y, z); scene.add(q); if (! gerak.includes(b)) { q.updateMatrixWorld(true); if (q.isMesh && jenis !== 'kedip') q.matrixAutoUpdate = false; }
    });
    const tempat = (b, t) => { const g = b.g; b.ox = b.px; b.oy = b.py; b.oz = b.pz; if (g.s) { const o = g.a * Math.sin((Math.PI * 2 * t) / g.t + g.f); if (g.s === 'x') b.px = b.x + o; else if (g.s === 'y') b.py = b.y + o; else b.pz = b.z + o; } if (g.k) { const f = (((t + g.k[2]) % (g.k[0])) + g.k[0]) % g.k[0]; b.ada = f < g.k[0] - g.k[1]; b.sisa = g.k[0] - g.k[1] - f; } };

    // bahaya
    const bahaya = cfg.peta.bahaya.map(([j, x, y, z, n, sb]) => {
        const b = { j, x, y, z, n, sb }; if (j === 'bola') { b.q = new THREE.Group(); const tali = new A.Rakit(); tali.t(0.045, 0.045, 5.2, '#C3CBD6', 0, -5, 0); const bl = jala(A.bola()); bl.position.y = -5.1 - 0.62; b.q.add(jala(tali.jadi()), bl); b.py = y + 0.95 + 5.72; b.q.position.set(x, b.py, z); const gt = new A.Rakit(); gt.k(0.7, 0.4, 0.7, '#3C4252', 0, 0, 0, 0.1).c(0.2, 0.07, '#C3CBD6', 0, 0, 0, [0, 0, 0]); const gm = jala(gt.jadi()); gm.position.set(x, b.py, z); const jl = Math.hypot(x, z), k = sb === 'z' ? [0, Math.sign(z)] : [Math.sign(x), 0]; const lg = new A.Rakit(), pj = 13 - 4.5; lg.k(k[0] ? pj : 0.3, 0.3, k[0] ? 0.3 : pj, '#5F6879', (-k[0] * pj) / 2, 0.1, (-k[1] * pj) / 2, 0.06); const lm = jala(lg.jadi()); lm.position.set(x, b.py, z); scene.add(gm, lm); void jl; } else { b.q = jala(A.palang(3.3)); b.q.position.set(x, y, z); } scene.add(b.q); return b;
    });
    const ayunBola = (b, t) => 0.95 * Math.sin((Math.PI * 2 * t) / 4.2 + b.n);
    const tiang = cfg.peta.pojok.slice(1).map(([x, y, z], i) => { const akhir = i === cfg.peta.pojok.length - 2, g = new THREE.Group(); if (akhir) { const p = jala(A.piala()); g.add(p); g.userData.piala = p; } else { const [t, k] = A.bendera(); const kain = new THREE.Mesh(k, new THREE.MeshStandardMaterial({ color: '#8A93A3', side: THREE.DoubleSide, roughness: 0.8 })); kain.castShadow = true; g.add(jala(t), kain); g.userData.kain = kain; g.userData.asli = k.attributes.position.array.slice(); } const s = 1 / Math.hypot(x, z); g.position.set(x + (akhir ? -x * s * 1.6 : x * s * 3.2), y, z + (akhir ? -z * s * 1.6 : z * s * 3.2)); scene.add(g); return g; });

    // ---------------------------------------------------------------- orang
    const orang = {};
    cfg.urutan.forEach((id, n) => {
        const o = cfg.orang[id]; if (! o) return; const w = warnaPemain(o, A.WARNA[n % A.WARNA.length]), P = A.pendaki(w, cfg.orang, id), g = new THREE.Group(), tubuh = new THREE.Group(), badan = new THREE.Group(), q = { id, n, nama: o.nama, w, g, tubuh, badan, buf: [], x: 0, y: 0, z: 0, a: 0, tanah: 1, s: 0, e: 0, fase: 0, balik: 0, laju: 0, vy: 0 };
        badan.position.y = A.PINGGUL; badan.add(jala(P.badan)); q.kepala = new THREE.Group(); q.kepala.position.y = 0.54; q.kepala.add(jala(P.kepala), A.wajah(o, renderer)); badan.add(q.kepala);
        for (const [k, s] of [['lk', 1], ['ln', -1]]) { q[k] = jala(P.lengan); q[k].position.set(s * 0.29, 0.47, 0); badan.add(q[k]); } tubuh.add(badan);
        for (const [k, s] of [['kk', 1], ['kn', -1]]) { q[k] = jala(P.kaki); q[k].position.set(s * 0.125, A.PINGGUL, 0); tubuh.add(q[k]); }
        g.add(tubuh); scene.add(g); if (id !== cfg.saya) { q.label = A.label(o.nama, w); scene.add(q.label); }
        const p = cfg.posisi[id] ?? cfg.muncul[0][n]; Object.assign(q, { x: p[0], y: p[1], z: p[2], a: p[3] }); g.visible = id === cfg.saya; orang[id] = q;
    });
    const aku = orang[cfg.saya]; const me = { x: aku.x, y: aku.y, z: aku.z, vx: 0, vy: 0, vz: 0, a: aku.a, tanah: true, di: null, udara: 0, tali: L, tahan: false, e: 0, gantung: false, dekatTepi: 0, kaget: 0, hy: aku.a, hp: -0.3 };
    let hidup = [cfg.saya], u = cfg.u, cp = cfg.cp, tamat = false, tutup = false, cekJauh = 0, lompatMau = 0, guncang = 0, gelap = 0;

    // mata rantai & kerincing kaki
    const MATA = hp ? 20 : 30, rantai = new THREE.InstancedMesh(A.mataRantai(), new THREE.MeshStandardMaterial({ color: '#FFFFFF', metalness: 0.75, roughness: 0.32 }), MATA * 8); rantai.castShadow = true; rantai.frustumCulled = false; scene.add(rantai);

    // debu lompat & konfeti
    const debu = new THREE.InstancedMesh(new THREE.SphereGeometry(0.1, 8, 6), new THREE.MeshStandardMaterial({ color: '#FFFFFF', transparent: true, opacity: 0.8, roughness: 1 }), 40); debu.frustumCulled = false; scene.add(debu); const butir = Array.from({ length: 40 }, () => ({ u: 9 })); let nd = 0;
    const kepul = (x, y, z, n = 6, k = 1) => { for (let i = 0; i < n; i++) { const s = Math.random() * 7; butir[nd++ % 40] = { x, y: y + 0.06, z, vx: Math.cos(s) * k * (0.6 + Math.random()), vy: 0.5 + Math.random() * k, vz: Math.sin(s) * k * (0.6 + Math.random()), u: 0 }; } };

    // ---------------------------------------------------------------- waktu server
    let geser = cfg.sekarang - performance.now() / 1000, geserMau = geser, rttKecil = 9; const jam = () => performance.now() / 1000 + geser;

    // ---------------------------------------------------------------- tabrakan
    const tabrakSisi = () => { let kena = null; for (const b of kotak) { if (! b.ada || Math.abs(b.px - me.x) > b.w + R || Math.abs(b.pz - me.z) > b.d + R || me.y >= b.py - 0.02 || me.y + TINGGI <= b.py - b.t) continue; const naik = b.py - me.y; if (naik <= 0.36 && (me.tanah || me.vy <= 0)) { me.y = b.py; me.vy = Math.max(0, me.vy); mendarat(b); continue; } const dx = b.w + R - Math.abs(me.x - b.px), dz = b.d + R - Math.abs(me.z - b.pz), dy = me.y + TINGGI - (b.py - b.t); if (dy < Math.min(dx, dz) && dy < 0.4) { me.y -= dy; me.vy = Math.min(me.vy, 0); continue; } if (dx < dz) { const s = Math.sign(me.x - b.px) || 1; me.x += s * dx; if (me.vx * s < 0) me.vx = 0; kena = { b, nx: -s, nz: 0 }; } else { const s = Math.sign(me.z - b.pz) || 1; me.z += s * dz; if (me.vz * s < 0) me.vz = 0; kena = { b, nx: 0, nz: -s }; } } return kena; };
    const mendarat = (b) => { if (! me.tanah) { if (me.udara > 0.25) { kepul(me.x, b.py, me.z, 7, 1.1); aku.tekan = Math.min(1, me.udara); } if (b.jenis === 'pantul') { me.vy = b.g.p; me.y = b.py + 0.05; b.goyang = 1; kepul(me.x, b.py, me.z, 9, 1.6); me.udara = 0; return; } } me.tanah = true; me.di = b; me.udara = 0; me.tali = L; };
    const lantaiDi = (x, z, y) => { let t = -99; for (const b of kotak) if (b.ada && b.py <= y + 0.5 && b.py > t && Math.abs(b.px - x) < b.w && Math.abs(b.pz - z) < b.d) t = b.py; return t; };

    /** Orang q berdiri di lantai, titik p gelantungan di bawahnya: rantai menekuk di pinggir lantai itu. */
    const tepian = (q, p) => {
        if (! q.tanah || p.y > q.y - 0.35) return null; const b = kotak.find((o) => o.ada && Math.abs(o.py - q.y) < 0.35 && Math.abs(o.px - q.x) < o.w + R && Math.abs(o.pz - q.z) < o.d + R); if (! b) return null;
        const dx = p.x - b.px, dz = p.z - b.pz, w = b.w + R + 0.02, d = b.d + R + 0.02, sx = w - Math.abs(dx), sz = d - Math.abs(dz); let x = jepit(dx, -w, w), z = jepit(dz, -d, d); if (sx > 0 && sz > 0) { if (sx < sz) x = (Math.sign(dx) || 1) * w; else z = (Math.sign(dz) || 1) * d; }
        return { x: b.px + x, y: b.py, z: b.pz + z };
    };

    /** Tetangga di rantai (yang masih nyambung) + jarak hitungan ke orang terdekat yang berdiri */
    const barisan = () => cfg.urutan.filter((id) => hidup.includes(id) && orang[id]);
    const hop = (br, tanah) => { const h = br.map((id) => (tanah(id) ? 0 : 99)); for (let i = 1; i < h.length; i++) h[i] = Math.min(h[i], h[i - 1] + 1); for (let i = h.length - 2; i >= 0; i--) h[i] = Math.min(h[i], h[i + 1] + 1); return h; };
    const gantungkah = (q) => ! q.tanah && q.udara > 0.55;

    function langkah(dt, t) {
        for (const b of kotak) if (b.g.s || b.g.k) tempat(b, t);
        const I = S.tahan ? { x: 0, y: 0 } : S.input, m = Math.hypot(I.x, I.y) || 1, km = Math.max(1, m), s = Math.sin(me.hy), c = Math.cos(me.hy); let ix = (I.x * c + I.y * s) / km, iz = (-I.x * s + I.y * c) / km; if (me.gantung) { const g = me.manjat ? 0 : 0.35; ix *= g; iz *= g; } const ada = Math.hypot(ix, iz) > 0.1;
        me.tahan = S.tekanTahan && me.tanah && ! S.tahan;
        if (me.di) { const b = me.di; if (! b.ada) { me.tanah = false; me.di = null; } else { me.x += b.px - b.ox; me.y = b.py; me.z += b.pz - b.oz; if (b.g.b) { me.x += b.g.b[0] * dt * (me.tahan ? 0.35 : 1); me.z += b.g.b[1] * dt * (me.tahan ? 0.35 : 1); } } }

        // rantai: siapa di sebelahku, siapa yang nahan siapa
        const br = barisan(), i = br.indexOf(cfg.saya), h = hop(br, (id) => (id === cfg.saya ? me.tanah : orang[id].tanah)); let beban = 0, sx = 0, sz = 0, tegang = 0, penopang = null, jp = 0; const sebelah = [i - 1, i + 1].filter((k) => br[k]).map((k) => orang[br[k]]);
        if (me.tanah) for (const [k, arah] of [[i - 1, -1], [i + 1, 1]]) { let n = 0; for (let j = k; br[j] && gantungkah(orang[br[j]]); j += arah) n++; if (n && orang[br[k]].y < me.y - 0.8) { beban += n; const q = orang[br[k]], d = Math.hypot(q.x - me.x, q.z - me.z) || 1; sx += ((q.x - me.x) / d) * n; sz += ((q.z - me.z) / d) * n; } }
        me.beban = beban;
        const laju = me.tahan ? 0 : JALAN * (beban ? Math.max(0.42, 0.72 - beban * 0.1) : 1), kk = me.tanah ? 34 : 13, tx = ix * laju, tz = iz * laju, ax = tx - me.vx, az = tz - me.vz, al = Math.hypot(ax, az), mk = kk * dt;
        if (me.tanah || ada) { const f = al > mk ? mk / al : 1; me.vx += ax * f; me.vz += az * f; }
        if (me.tanah && beban) { const v = Math.max(0, (me.tahan ? beban * 0.45 - 0.9 : 0.35 + beban * 0.5)), sl = Math.hypot(sx, sz) || 1; me.x += (sx / sl) * v * dt; me.z += (sz / sl) * v * dt; me.kaget = Math.max(me.kaget, me.tahan ? 0.2 : 0.6); }
        if (ada && ! me.gantung) me.a = putar(me.a, Math.atan2(-ix, -iz), 1 - Math.exp(-14 * dt));

        lompatMau -= dt; if (lompatMau > 0 && (me.tanah || me.udara < 0.1) && me.vy <= 0.1 && ! me.tahan) { me.vy = LOMPAT; me.tanah = false; me.di = null; me.udara = 0.11; lompatMau = 0; kepul(me.x, me.y, me.z, 5, 0.8); aku.tekan = -0.6; }
        if (! me.tanah) { me.vy = Math.max(-24, me.vy - G * dt); me.udara += dt; }
        const y0 = me.y; me.x += me.vx * dt; me.z += me.vz * dt; if (! me.tanah) me.y += me.vy * dt;

        // tarikan rantai
        const bisaManjat = ! me.tanah && me.udara > 0.5 && S.tekanLompat && ! S.tahan;
        // satu penopang saja: yang paling dekat ke orang yang berdiri, lalu yang jalurnya paling pendek (yang lama dipertahankan)
        let tepi = null; if (! me.tanah) { let bagus = 1e9; for (const q of sebelah) { const k = br.indexOf(q.id); if (h[k] >= h[i] || h[k] > 50) continue; const E = tepian(q, me), p = E ? Math.hypot(q.x - E.x, q.y - E.y, q.z - E.z) + Math.hypot(me.x - E.x, me.y - E.y, me.z - E.z) : Math.hypot(q.x - me.x, q.y - me.y, q.z - me.z), n = h[k] * 100 + p - (me.penopang === q ? 0.8 : 0); if (n < bagus) { bagus = n; penopang = q; tepi = E; jp = p; } } }
        sebelah.forEach((q) => {
            const k = br.indexOf(q.id), E = penopang === q ? tepi : null, lewat = E ? Math.hypot(q.x - E.x, q.y - E.y, q.z - E.z) : 0, ujung = E ?? q; let dx = ujung.x - me.x, dy = ujung.y - me.y, dz = ujung.z - me.z, d = Math.hypot(dx, dy, dz) || 0.001; tegang = Math.max(tegang, (d + lewat) / L); const lawan = h[k] < h[i] ? 1 : h[k] === h[i] ? 0.5 : 0;
            let w = lawan; if (me.tanah && q.tanah) w = me.tahan ? 0.08 : q.s === 1 ? 1 : 0.5; else if (w === 0 && d > L * 1.5) w = 0.25;
            const batas = Math.max(0.12, (penopang === q ? me.tali : L) - lewat); if (d <= batas || ! w) return; dx /= d; dy /= d; dz /= d; const tarik = Math.min((d - batas) * w, (me.tanah ? 5 : 9) * dt * (d > L * 1.6 ? 3 : 1));
            me.x += dx * tarik; me.z += dz * tarik; if (! me.tanah) me.y += dy * tarik; const v = me.vx * dx + me.vy * dy + me.vz * dz; if (v < 0 && ! me.tanah) { me.vx -= dx * v * w; me.vy -= dy * v * w; me.vz -= dz * v * w; if (v < -5) { me.kaget = 1; guncang = 0.25; } }
        });
        me.gantung = !! penopang && me.udara > 0.55 && jp > me.tali * 0.92;
        if (me.gantung) { me.vx *= 1 - 0.7 * dt; me.vz *= 1 - 0.7 * dt; } if (bisaManjat && penopang) { me.manjat = true; me.tali = Math.max(0.55, Math.min(me.tali, jp + 0.1) - MANJAT * dt); } else { me.manjat = false; if (me.gantung) me.tali = Math.min(L, me.tali + 0.12 * dt); }

        // sampai di bibir lantai: naik
        if (me.manjat && tepi && me.y > tepi.y - 0.5) { const b = kotak.find((o) => o.ada && Math.abs(o.py - tepi.y) < 0.01 && Math.abs(o.px - tepi.x) < o.w + R + 0.1 && Math.abs(o.pz - tepi.z) < o.d + R + 0.1); if (b) { me.x = jepit(me.x, b.px - b.w + 0.12, b.px + b.w - 0.12); me.z = jepit(me.z, b.pz - b.d + 0.12, b.pz + b.d - 0.12); me.y = b.py + 0.01; me.vx = me.vz = 0; me.vy = 0; } }

        // badan nggak numpuk: geser pelan menjauh
        if (me.tanah && ! me.tahan) for (const id of hidup) { const q = orang[id]; if (q === aku || ! q || ! q.tanah || Math.abs(q.y - me.y) > 1) continue; let dx = me.x - q.x, dz = me.z - q.z, d = Math.hypot(dx, dz); if (d > 0.62) continue; if (d < 0.05) { dx = Math.cos(aku.n * 1.7); dz = Math.sin(aku.n * 1.7); d = 1; } const g = Math.min(1, (0.62 - d) * 3 + 0.25) * 1.9 * dt; me.x += (dx / d) * g; me.z += (dz / d) * g; }

        // lantai & dinding
        const turun = me.y <= y0 || me.vy <= 0; let di = null;
        if (turun && ! me.tanah) for (const b of kotak) if (b.ada && Math.abs(b.px - me.x) < b.w + R * 0.7 && Math.abs(b.pz - me.z) < b.d + R * 0.7 && y0 >= b.oy - 0.16 && me.y <= b.py + 0.001) if (! di || b.py > di.py) di = b;
        if (di) { me.y = di.py; if (di.jenis !== 'pantul') me.vy = 0; mendarat(di); }
        else if (me.tanah && me.di) { const b = me.di; if (Math.abs(b.px - me.x) > b.w + R * 0.7 || Math.abs(b.pz - me.z) > b.d + R * 0.7) { let ganti = null; for (const o of kotak) if (o.ada && o !== b && Math.abs(o.py - me.y) < 0.3 && Math.abs(o.px - me.x) < o.w + R * 0.7 && Math.abs(o.pz - me.z) < o.d + R * 0.7) ganti = o; if (ganti) { me.di = ganti; me.y = ganti.py; } else { me.tanah = false; me.di = null; me.udara = 0; me.vy = 0; } } }
        const kena = tabrakSisi();
        if (kena && ! me.tanah) { const naik = kena.b.py - me.y, ke = penopang ? [penopang.x - me.x, penopang.z - me.z] : [0, 0], mau = ix * kena.nx + iz * kena.nz > 0.3 || (me.manjat && ke[0] * kena.nx + ke[1] * kena.nz > 0); if (mau && naik > 0 && naik < (me.manjat ? 1.25 : 0.8)) { me.vy = Math.max(me.vy, 4.3); if (naik < 0.2) { me.x += kena.nx * 0.12; me.z += kena.nz * 0.12; me.y = kena.b.py + 0.01; } } }

        // bahaya: bola ayun & palang muter
        for (const b of bahaya) {
            if (Math.abs(b.y - me.y) > 3) continue;
            if (b.j === 'bola') { const a = ayunBola(b, t), bx = b.x + (b.sb === 'x' ? Math.sin(a) * 5.72 : 0), bz = b.z + (b.sb === 'z' ? Math.sin(a) * 5.72 : 0), by = b.py - Math.cos(a) * 5.72, dx = me.x - bx, dz = me.z - bz, dy = me.y + 0.7 - by, d = Math.hypot(dx, dy, dz); if (d < 1) { const v = Math.cos((Math.PI * 2 * t) / 4.2 + b.n) > 0 ? 1 : -1; if (b.sb === 'x') me.vx = v * 5; else me.vz = v * 5; pukul(3.4); } }
            else { const a = (Math.PI * 2 * t) / b.n, dx = me.x - b.x, dz = me.z - b.z, r = Math.hypot(dx, dz), ux = Math.cos(a), uz = -Math.sin(a), mj = dx * ux + dz * uz, sm = dx * uz - dz * ux; if (r < 3.5 && Math.abs(mj) < 3.5 && Math.abs(sm) < 0.42 && me.y < b.y + 0.52 && me.y > b.y - 0.4) { const w = (-Math.PI * 2) / b.n, px = -dz * -w, pz = dx * -w, pl = Math.hypot(px, pz) || 1; me.vx = (px / pl) * 5.2 + (dx / (r || 1)) * 1.6; me.vz = (pz / pl) * 5.2 + (dz / (r || 1)) * 1.6; pukul(3.2); } }
        }
        me.tegang = tegang; me.penopang = penopang; me.kaget = Math.max(0, me.kaget - dt * 2);
    }
    const pukul = (v) => { if (me.kebal > performance.now()) return; me.kebal = performance.now() + 700; me.vy = v; me.tanah = false; me.di = null; me.udara = 0.12; me.kaget = 1; guncang = 0.35; S.pesan('Kesenggol!', 'jelek', 1200); };

    const pindah = (p) => { Object.assign(me, { x: p[0], y: p[1], z: p[2], vx: 0, vy: 0, vz: 0, tanah: true, di: null, udara: 0, tali: L, gantung: false }); if (p[3] !== undefined) { me.a = me.hy = p[3]; me.hp = -0.3; } me.di = kotak.filter((b) => Math.abs(b.py - me.y) < 0.3 && Math.abs(b.px - me.x) < b.w && Math.abs(b.pz - me.z) < b.d)[0] ?? null; me.tanah = !! me.di; };
    const balik = () => { const n = cfg.urutan.indexOf(cfg.saya); pindah(cfg.muncul[cp][n]); Object.values(orang).forEach((q) => { if (q !== aku) { const p = cfg.muncul[cp][q.n]; q.buf = []; Object.assign(q, { x: p[0], y: p[1], z: p[2], tanah: 1, udara: 0 }); } }); gelap = 1; };
    if (cfg.posisi[cfg.saya]) pindah(cfg.posisi[cfg.saya]);

    // ---------------------------------------------------------------- jaringan
    let gagal = 0;
    async function kirim() {
        if (tutup) return; const t0 = performance.now(); let jeda = santai() ? 700 : 135 * longgar(cfg.urutan.length);
        try {
            const r = await fetch(cfg.url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ t: cfg.token, x: +me.x.toFixed(3), y: +me.y.toFixed(3), z: +me.z.toFixed(3), a: +Math.atan2(Math.sin(me.a), Math.cos(me.a)).toFixed(3), n: me.tanah ? 1 : 0, s: me.tahan ? 1 : me.manjat && me.gantung ? 3 : me.gantung ? 2 : 0, e: me.e, u, w: +jam().toFixed(3) }), signal: AbortSignal.timeout(6000) });
            if (r.status === 403) { jeda = 1500; throw 0; } if (! r.ok) throw 0; const d = await r.json(), t1 = performance.now(), rtt = (t1 - t0) / 1000; if (tutup) return;
            if (rtt < rttKecil + 0.03) { rttKecil = Math.min(rttKecil, rtt); geserMau = d.n + rtt / 2 - t1 / 1000; if (Math.abs(geserMau - geser) > 0.6) geser = geserMau; } rttKecil += 0.0008; gagal = 0; S.sambung(true); terima(d);
        } catch { if (++gagal > 2) S.sambung(false); jeda = Math.max(jeda, 500); }
        setTimeout(kirim, Math.max(15, jeda - (performance.now() - t0)));
    }
    function terima(d) {
        if (d.cp > cp) { cp = d.cp; S.titik(cp); const g = tiang[cp - 1]; for (let i = 0; i < 3; i++) setTimeout(() => ! tutup && kepul(g.position.x, g.position.y + 1.6, g.position.z, 10, 2.4), i * 160); }
        if (d.u > u) { u = d.u; balik(); S.jatuh(d.b); }
        const lama = hidup; hidup = cfg.urutan.filter((id) => d.s[id] || id === cfg.saya);
        for (const id of hidup) { if (id === cfg.saya) continue; const p = d.s[id], q = orang[id]; if (! q || p[7] !== u) continue; if (! lama.includes(id)) { q.buf = []; q.g.visible = true; } const akhir = q.buf.at(-1); if (! akhir || p[8] > akhir.w) { q.buf.push({ x: p[0], y: p[1], z: p[2], a: p[3], n: p[4], s: p[5], e: p[6], w: p[8] }); if (q.buf.length > 12) q.buf.shift(); } }
        if (d.f && ! tamat) { tamat = true; S.tamat(); }
    }
    setTimeout(kirim, 60);

    // ---------------------------------------------------------------- gambar orang & rantai
    const v1 = new THREE.Vector3(), v2 = new THREE.Vector3(), mt = new THREE.Matrix4(), qt = new THREE.Quaternion(), q2 = new THREE.Quaternion(), e1 = new THREE.Euler(), sk = new THREE.Vector3(1, 1, 1), Z = new THREE.Vector3(0, 1, 0), wr = new THREE.Color(), BIASA = new THREE.Color('#AEB8C6'), TEGANG = new THREE.Color('#FF4B3A');
    const susul = (q, t, dt) => {
        const b = q.buf, w = t - 0.24; if (! b.length) return; const ox = q.x, oy = q.y, oz = q.z; while (b.length > 2 && b[1].w <= w) b.shift(); const a = b[0], c = b[1]; let k = c ? jepit((w - a.w) / Math.max(0.01, c.w - a.w), 0, 1.25) : 0; const g = c ?? a;
        let x = a.x + (g.x - a.x) * k, y = a.y + (g.y - a.y) * k, z = a.z + (g.z - a.z) * k; const jauh = Math.hypot(x - q.x, y - q.y, z - q.z) > 5, h = jauh ? 1 : 1 - Math.exp(-22 * dt); q.x += (x - q.x) * h; q.y += (y - q.y) * h; q.z += (z - q.z) * h; q.a = putar(q.a, g.a, 1 - Math.exp(-14 * dt)); q.tanah = g.n; q.s = g.s; q.e = g.e; q.udara = q.tanah ? 0 : (q.udara ?? 0) + dt; q.laju = q.laju * 0.8 + (Math.hypot(q.x - ox, q.z - oz) / Math.max(dt, 0.001)) * 0.2; q.vy = (q.y - oy) / Math.max(dt, 0.001);
    };
    const gayakan = (q, dt, t) => {
        const jln = q.tanah ? jepit(q.laju / JALAN, 0, 1.2) : 0; q.fase += dt * (4 + q.laju * 2.3) * (jln > 0.08 ? 1 : 0); const f = q.fase, k = 1 - Math.exp(-13 * dt), T2 = t * 11 + q.n * 2, P = { lk: [0.1, 0.16], ln: [0.1, -0.16], kk: 0, kn: 0, b: [0, 0], by: 0, kp: 0, tg: 0 };
        const terbalik = q.s === 2 ? 1 : 0; q.balik += (terbalik - q.balik) * (1 - Math.exp(-6 * dt));
        if (jln > 0.08) { const s = Math.sin(f) * jln; P.kk = s * 0.95; P.kn = -s * 0.95; P.lk = [-s * 0.9 - 0.2, 0.22]; P.ln = [s * 0.9 - 0.2, -0.22]; P.b = [0.14 * jln, Math.cos(f) * 0.05]; P.by = Math.abs(Math.cos(f)) * 0.05 * jln; } else { P.by = Math.sin(t * 2.2 + q.n) * 0.008; P.kp = Math.sin(t * 0.7 + q.n * 2) * 0.1; }
        if (q.s === 1) { P.kk = 0.5; P.kn = -0.62; P.b = [-0.34, 0]; P.by = -0.13; P.lk = [-1.15, 0.12]; P.ln = [-1.15, -0.12]; P.b[1] = Math.sin(T2 * 2) * 0.03; }
        else if (q.s === 2) { P.lk = [Math.sin(T2) * 0.5 - 2.7, 0.55]; P.ln = [Math.cos(T2 * 1.1) * 0.5 - 2.7, -0.55]; P.kn = 0.5 + Math.sin(T2 * 0.8) * 0.4; P.b = [Math.sin(T2 * 0.5) * 0.12, Math.sin(T2 * 0.37) * 0.1]; }
        else if (q.s === 3) { const s = Math.sin(t * 7 + q.n); P.lk = [-2.75 + s * 0.35, 0.05]; P.ln = [-2.75 - s * 0.35, -0.05]; P.kk = -0.7 + s * 0.3; P.kn = -0.7 - s * 0.3; }
        else if (! q.tanah && (q.udara ?? 0) > 0.06) { if (q.vy > 0) { P.lk = [-2.5, 0.35]; P.ln = [-2.5, -0.35]; P.kk = -0.75; P.kn = 0.45; } else { P.lk = [Math.sin(T2) * 0.7 - 2, 0.9]; P.ln = [Math.cos(T2) * 0.7 - 2, -0.9]; P.kk = Math.sin(T2) * 0.5; P.kn = -Math.sin(T2) * 0.5; P.b = [-0.12, 0]; } }
        if (tamat && q.tanah) { const s = Math.abs(Math.sin(t * 6 + q.n)); P.lk = [-2.9, 0.3 + s * 0.3]; P.ln = [-2.9, -0.3 - s * 0.3]; P.by = s * 0.14; }
        const u2 = (o, a, z = 0) => { o.rotation.x += (a - o.rotation.x) * k; o.rotation.z += (z - o.rotation.z) * k; }; u2(q.lk, ...P.lk); u2(q.ln, ...P.ln); u2(q.kk, P.kk); u2(q.kn, P.kn); u2(q.badan, ...P.b); q.badan.position.y += (A.PINGGUL + P.by - q.badan.position.y) * k; q.kepala.rotation.y += (P.kp - q.kepala.rotation.y) * k; q.kepala.rotation.x += (-P.b[0] * 0.6 - q.kepala.rotation.x) * k;
        q.tekan = (q.tekan ?? 0) * Math.exp(-9 * dt); q.g.scale.set(1 + q.tekan * 0.14, 1 - q.tekan * 0.2, 1 + q.tekan * 0.14); q.g.position.set(q.x, q.y + q.balik * 0.05, q.z); q.g.rotation.y = q.a + Math.PI; q.tubuh.rotation.x = q.balik * Math.PI;
        if (q.label) { q.label.visible = q.g.visible; q.label.position.set(q.x, q.y + (q.balik > 0.5 ? 0.6 : 2.1), q.z); q.label.tulis(TERIAK[q.e]); const j = kamera.position.distanceTo(q.label.position), s = jepit(j / 7, 0.7, 2.2) * (q.e ? 1.25 : 1); q.label.scale.set(1.5 * s, 0.5 * s, 1); }
    };
    const pergelangan = (q, v) => v.set(q.x, q.y + 0.17, q.z);
    const gambarRantai = () => {
        const br = barisan(); let n = 0;
        for (let i = 0; i + 1 < br.length && i < 8; i++) {
            const a = orang[br[i]], b = orang[br[i + 1]]; pergelangan(a, v1); pergelangan(b, v2); const d = v1.distanceTo(v2), lendut = Math.sqrt(Math.max(0, (L * L - d * d) * 0.375)) * 0.8, dt2 = jepit((d / L - 0.86) / 0.14, 0, 1); let ex = v1.x, ey = v1.y, ez = v1.z; wr.copy(BIASA).lerp(TEGANG, dt2);
            const E = gantungkah(b) ? tepian(a, b) : gantungkah(a) ? tepian(b, a) : null, p1 = E ? Math.hypot(E.x - v1.x, E.y - v1.y, E.z - v1.z) : 0, bagi = E ? p1 / (p1 + Math.hypot(E.x - v2.x, E.y - v2.y, E.z - v2.z) || 1) : 0;
            for (let k = 0; k < MATA; k++) {
                const s = (k + 1) / MATA; let x, y, z; if (E) { const [m, n2, r] = s < bagi ? [v1, E, s / bagi] : [E, v2, (s - bagi) / (1 - bagi || 1)]; x = m.x + (n2.x - m.x) * r; y = m.y + (n2.y - m.y) * r; z = m.z + (n2.z - m.z) * r; } else { x = v1.x + (v2.x - v1.x) * s; z = v1.z + (v2.z - v1.z) * s; y = v1.y + (v2.y - v1.y) * s - lendut * 4 * s * (1 - s); }
                if (lendut > 0.05 && ! E) y = Math.max(y, lantaiDi(x, z, Math.max(v1.y, v2.y)) + 0.05); const dx = x - ex, dy = y - ey, dz = z - ez, l = Math.hypot(dx, dy, dz) || 0.001; qt.setFromUnitVectors(Z, v3.set(dx / l, dy / l, dz / l)); q2.setFromAxisAngle(Z, (k % 2) * (Math.PI / 2)); qt.multiply(q2); mt.compose(v3.set((x + ex) / 2, (y + ey) / 2, (z + ez) / 2), qt, sk.set(1, jepit(l / 0.115, 0.7, 1.9), 1)); rantai.setMatrixAt(n, mt); rantai.setColorAt(n++, wr); ex = x; ey = y; ez = z; }
        }
        rantai.count = n; rantai.instanceMatrix.needsUpdate = true; if (rantai.instanceColor) rantai.instanceColor.needsUpdate = true; void e1;
    };
    const v3 = new THREE.Vector3(), lihat = new THREE.Vector3(aku.x, aku.y + 1.2, aku.z);

    // ---------------------------------------------------------------- masukan mouse & sentuh
    const jari = {}; const gerakMouse = (e) => { if (document.pointerLockElement !== kanvas) return; if (Math.abs(e.movementX) > 300) return; me.hy -= e.movementX * 0.0024; me.hp = jepit(me.hp - e.movementY * 0.0021, -1.25, 0.75); };
    const kunci = () => { if (! hp && ! S.tahan && ! tutup) { try { kanvas.requestPointerLock?.()?.catch?.(() => {}); } catch { /* browser nolak */ } } };
    const turunP = (e) => { if (e.pointerType === 'touch') { jari[e.pointerId] = [e.clientX, e.clientY]; kanvas.setPointerCapture?.(e.pointerId); } else if (document.pointerLockElement !== kanvas) kunci(); };
    const gerakP = (e) => { const j = jari[e.pointerId]; if (! j) return; me.hy -= (e.clientX - j[0]) * 0.0065; me.hp = jepit(me.hp - (e.clientY - j[1]) * 0.005, -1.25, 0.75); jari[e.pointerId] = [e.clientX, e.clientY]; }; const naikP = (e) => delete jari[e.pointerId];
    const ganti = () => S.terkunci(document.pointerLockElement === kanvas);
    document.addEventListener('mousemove', gerakMouse); document.addEventListener('pointerlockchange', ganti); kanvas.addEventListener('pointerdown', turunP); kanvas.addEventListener('pointermove', gerakP); kanvas.addEventListener('pointerup', naikP); kanvas.addEventListener('pointercancel', naikP);

    const ukur = () => { const r = kanvas.parentElement.getBoundingClientRect(); if (! r.width) return; renderer.setPixelRatio(Math.min(window.devicePixelRatio, hp ? 1.5 : 1.75) * mutu); renderer.setSize(r.width, r.height, false); kamera.aspect = r.width / r.height; kamera.fov = kamera.aspect < 0.8 ? 74 : 62; kamera.updateProjectionMatrix(); }; let mutu = 1; const ro = new ResizeObserver(ukur); ro.observe(kanvas.parentElement); ukur();

    // ---------------------------------------------------------------- putaran
    let raf = 0, lalu = performance.now(), sisa = 0, lambat = 0, nHud = 0;
    const bingkai = (now, paksa) => {
        if (! paksa) raf = requestAnimationFrame(bingkai); const nyata = (now - lalu) / 1000, dt = Math.min(0.05, Math.max(0.001, nyata)); lalu = now; geser += (geserMau - geser) * Math.min(1, dt * 2); const t = jam(), tm = t - cfg.awal;
        lambat = lambat * 0.97 + (nyata > 0.026 && nyata < 0.2 ? 0.03 : 0); if (lambat > 0.7 && mutu > 0.6) { mutu -= 0.15; lambat = 0; ukur(); }
        for (const id of hidup) if (id !== cfg.saya && orang[id]) susul(orang[id], t, dt); for (const id in orang) { const q = orang[id]; q.g.visible = hidup.includes(q.id); if (q.label && ! q.g.visible) q.label.visible = false; }
        sisa = Math.min(0.1, sisa + Math.min(nyata, 0.1)); const H = 1 / 90; while (sisa >= H) { sisa -= H; langkah(H, tm - sisa); }
        // kelepasan jauh dari tetangga (baru nyambung lagi): nyusul ke dia
        const br = barisan(), i = br.indexOf(cfg.saya), tt = orang[br[i - 1]] ?? orang[br[i + 1]]; if (tt && tt.buf.length && Math.hypot(tt.x - me.x, tt.y - me.y, tt.z - me.z) > L * 2.4) { cekJauh += dt; if (cekJauh > (me.y < tt.y ? 0.9 : 2.5)) { cekJauh = 0; pindah([tt.x, tt.y + 0.1, tt.z]); me.tanah = false; } } else cekJauh = 0;
        Object.assign(aku, { x: me.x, y: me.y, z: me.z, a: me.a, tanah: me.tanah, udara: me.udara, vy: me.vy, laju: me.tanah ? Math.hypot(me.vx, me.vz) : 0, s: me.tahan ? 1 : me.manjat && me.gantung ? 3 : me.gantung ? 2 : 0 });
        for (const id in orang) if (orang[id].g.visible) gayakan(orang[id], dt, t); gambarRantai();

        for (const b of gerak) { if (b.g.s) b.q.position.set(b.px, b.py, b.pz); if (b.alas) { b.goyang = (b.goyang ?? 0) * Math.exp(-3.5 * dt); const o = -Math.sin((1 - b.goyang) * 16) * b.goyang * 0.22; b.alas.position.y = o; b.pegas.scale.y = 1 + o * 0.9; } }
        for (const b of kedip) { const awas = b.ada && b.sisa < 1.3; b.q.visible = b.ada || b.sisa > -0.25; b.q.position.x = b.x + (awas ? Math.sin(t * 46) * 0.035 : 0); b.q.scale.setScalar(b.ada ? 1 : jepit(1 + b.sisa * 4, 0.01, 1)); b.m.emissiveIntensity = awas ? 0.5 + Math.sin(t * 20) * 0.5 : 0.28; b.m.opacity = b.ada ? 0.92 : 0.4; }
        for (const [x, v] of ban) x.offset.y = (tm * v) % 1; for (const b of bahaya) if (b.j === 'bola') { const a = ayunBola(b, tm); if (b.sb === 'x') b.q.rotation.z = a; else b.q.rotation.x = -a; } else b.q.rotation.y = (Math.PI * 2 * tm) / b.n;
        tiang.forEach((g, k) => { if (g.userData.piala) { g.userData.piala.rotation.y = t * 0.8; return; } const m = g.userData.kain, nyala = k < cp; m.material.color.set(nyala ? '#35C46F' : '#8A93A3'); const p = m.geometry.attributes.position, o = g.userData.asli; g.userData.n = (g.userData.n ?? 0) + ((nyala ? 1 : 0) - (g.userData.n ?? 0)) * Math.min(1, dt * 3); for (let v = 0; v < p.count; v++) { const x = o[v * 3]; p.setZ(v, Math.sin(x * 5 - t * 6) * 0.09 * x); p.setY(v, o[v * 3 + 1] - 1.3 * (1 - g.userData.n)); } p.needsUpdate = true; });
        for (const q of awan) { q.userData.a += (dt * 0.12) / q.userData.j; q.position.x = Math.cos(q.userData.a) * q.userData.j; q.position.z = Math.sin(q.userData.a) * q.userData.j; }
        butir.forEach((b, k) => { b.u += dt; const s = b.u < 0.6 ? 1.3 * (1 - b.u / 0.6) : 0; if (s) { b.x += b.vx * dt; b.y += b.vy * dt; b.z += b.vz * dt; } mt.makeScale(s, s, s).setPosition(b.x ?? 0, b.y ?? 0, b.z ?? 0); debu.setMatrixAt(k, mt); }); debu.instanceMatrix.needsUpdate = true;

        // kamera di belakang, nggak masuk ke tiang tengah
        const ks = 1 - Math.exp(-16 * dt); lihat.x += (me.x - lihat.x) * ks; lihat.z += (me.z - lihat.z) * ks; lihat.y += (me.y + 1.25 - lihat.y) * (1 - Math.exp(-9 * dt)); if (lihat.distanceTo(v3.set(me.x, me.y + 1.25, me.z)) > 6) lihat.copy(v3);
        if (tamat) me.hy += dt * 0.35; const cpit = Math.cos(me.hp), fx = Math.sin(me.hy) * cpit, fy = -Math.sin(me.hp), fz = Math.cos(me.hy) * cpit; let jr = kamera.aspect < 0.8 ? 7.4 : 6.4; for (let j = 0.8; j < jr; j += 0.2) { const x = lihat.x + fx * j, y = lihat.y + fy * j, z = lihat.z + fz * j; if (Math.abs(x) < 7.6 && Math.abs(z) < 7.6 || kotak.some((b) => b.ada && Math.abs(b.px - x) < b.w + 0.15 && Math.abs(b.pz - z) < b.d + 0.15 && y < b.py + 0.15 && y > b.py - b.t - 0.15)) { jr = Math.max(1.4, j - 0.25); break; } }
        if (me.gantung && jr < 3.4 && me.hp < 0.45) { me.hpLama ??= me.hp; me.hp += dt * 1.1; } else if (me.tanah && me.hpLama !== undefined && me.hpLama !== null) { me.hp += (me.hpLama - me.hp) * Math.min(1, dt * 4); if (Math.abs(me.hpLama - me.hp) < 0.02) me.hpLama = null; } // kehalang lantai: kamera turun pelan ke bawah
        guncang = Math.max(0, guncang - dt); const gg = guncang * 0.35, jk = (kamera.userData.j ?? jr); kamera.userData.j = jr < jk ? jr : jk + (jr - jk) * Math.min(1, dt * 5); const jj = kamera.userData.j; kamera.position.set(lihat.x + fx * jj + (Math.random() - 0.5) * gg, lihat.y + fy * jj + (Math.random() - 0.5) * gg, lihat.z + fz * jj); kamera.lookAt(lihat.x, lihat.y + 0.25, lihat.z); langit.position.copy(kamera.position);
        surya.target.position.set(me.x, me.y, me.z); surya.position.set(me.x + 9, me.y + 26, me.z + 12); gelap = Math.max(0, gelap - dt * 1.6);
        renderer.render(scene, kamera);
        if (++nHud % 6 === 0) S.hud({ y: Math.max(0, me.y), gantung: me.gantung, manjat: me.manjat, beban: me.beban ?? 0, tegang: me.tegang ?? 0, tahan: me.tahan, gelap, titik: br.map((id) => [id, orang[id].y, orang[id].w]), sebelah: [br[i - 1], br[i + 1]].filter(Boolean).filter((id) => gantungkah(orang[id]) && orang[id].y < me.y - 0.8).map((id) => orang[id].nama) });
    };
    raf = requestAnimationFrame(bingkai);

    let tTeriak;
    return {
        kunci, lompat() { lompatMau = 0.16; }, teriak(n) { me.e = n; clearTimeout(tTeriak); tTeriak = setTimeout(() => (me.e = 0), n === 1 ? 3300 : 2200); }, me, orang, kotak, langkah, bingkai, renderer, info: () => ({ u, cp, hidup, tamat, waktu: jam() - cfg.awal }),
        tutup() { tutup = true; cancelAnimationFrame(raf); ro.disconnect(); document.removeEventListener('mousemove', gerakMouse); document.removeEventListener('pointerlockchange', ganti); if (document.pointerLockElement === kanvas) document.exitPointerLock(); scene.traverse((o) => { o.geometry?.dispose(); [o.material].flat().forEach((m) => { m?.map?.dispose(); m?.dispose(); }); }); scene.environment?.dispose(); renderer.dispose(); },
    };
}
