// Mati Lampu: tokoh bertulang & benda pasar malam (modelnya dari blender/genset_tokoh.py dan blender/genset_aset.py).
import * as THREE from 'three';
import TOKOH from './model/genset-tokoh.json';
import ASET from './model/genset-aset.json';
import { pencetak } from './cetakan';

const cetakT = pencetak(TOKOH), cetakA = pencetak(ASET), LAMPU = ASET.palet.indexOf('#FFF1B8');
export const WARNA = ['#D6453D', '#3E8FD6', '#35A66F', '#F6EFE4', '#8E5BD6', '#EC6A9C', '#1FA8A0', '#F07B32'];

/** Benda; titik lampunya ditandai supaya bisa nyala belakangan. */
export function aset(nama, w = '#C7372F') {
    const g = cetakA(nama, w), s = atob(ASET.bagian[nama].w), n = new Float32Array(s.length);
    for (let i = 0; i < s.length; i++) n[i] = s.charCodeAt(i) === LAMPU ? 1 : 0;
    g.setAttribute('lampu', new THREE.BufferAttribute(n, 1)); return g;
}
/** Bahan yang lampunya bisa dinyalakan lewat .nyala.value (0..1) */
export function bahanLampu(mati = 0) {
    const m = new THREE.MeshLambertMaterial({ vertexColors: true, side: THREE.DoubleSide }); m.nyala = { value: mati };
    m.onBeforeCompile = (s) => {
        s.uniforms.uNyala = m.nyala; s.vertexShader = s.vertexShader.replace('#include <common>', '#include <common>\nattribute float lampu; varying float vLampu;').replace('#include <begin_vertex>', '#include <begin_vertex>\nvLampu = lampu;');
        s.fragmentShader = s.fragmentShader.replace('#include <common>', '#include <common>\nuniform float uNyala; varying float vLampu;').replace('#include <emissivemap_fragment>', '#include <emissivemap_fragment>\ntotalEmissiveRadiance += vec3(1.0, .56, .16) * vLampu * uNyala * 1.5; diffuseColor.rgb *= mix(1.0, mix(.45, 1.0, uNyala), vLampu);');
    };
    return m;
}

function bertulang(nama, bahan, w, dua) {
    const g = cetakT(nama, w, dua), R = TOKOH.bagian[nama].rangka, tulang = R.map(() => new THREE.Bone());
    R.forEach(([, i, p], n) => { const q = i < 0 ? [0, 0, 0] : R[i][2]; tulang[n].position.set(p[0] - q[0], p[1] - q[1], p[2] - q[2]); if (i >= 0) tulang[i].add(tulang[n]); });
    const m = new THREE.SkinnedMesh(g, bahan); m.add(tulang[0]); m.bind(new THREE.Skeleton(tulang)); m.castShadow = true; m.frustumCulled = false; m.dasar = tulang[0].position.y; m.t = tulang; return m;
}
const muat = new THREE.TextureLoader();
export function orang(bahan, w, dua, foto, naga) {
    const g = new THREE.Group(), m = bertulang('orang', bahan, w, dua); g.add(m); g.m = m; g.t = m.t;
    if (naga) { const n = new THREE.SkinnedMesh(cetakT('naga', w, dua), bahan); n.castShadow = true; n.frustumCulled = false; n.bind(m.skeleton, m.bindMatrix); m.add(n); }
    const muka = new THREE.Mesh(new THREE.CircleGeometry(0.152, 32), new THREE.MeshLambertMaterial({ color: '#E8C9A8' })); muka.position.set(0, 0.187, 0.139); m.t[2].add(muka);
    if (foto) muat.load(foto, (x) => { x.colorSpace = THREE.SRGBColorSpace; const r = x.image.width / x.image.height; if (r > 1) { x.repeat.x = 1 / r; x.offset.x = (1 - 1 / r) / 2; } else { x.repeat.y = r; x.offset.y = (1 - r) * 0.75; } muka.material = new THREE.MeshLambertMaterial({ map: x, emissiveMap: x, emissive: '#FFFFFF', emissiveIntensity: 0.28 }); });
    return g;
}
export function pemburu(bahan) {
    const g = new THREE.Group(), m = bertulang('ijuk', bahan), c = new THREE.Mesh(cetakT('celurit'), bahan); g.add(m); g.m = m; g.t = m.t;
    c.castShadow = true; c.scale.setScalar(1.25); c.position.set(-0.11, -0.47, 0.2); c.rotation.set(1.25, 0, 0.1); m.t[4].add(c);
    for (const s of [-1, 1]) { const h = halo('#FF4A1E', 0.34); h.position.set(s * 0.09, 0.17, 0.33); m.t[2].add(h); }
    return g;
}
export const celurit = () => cetakT('celurit');

// ---------------------------------------------------------------- gerak tubuh. Tulang: 0 pinggul 1 dada 2 kepala, 3 lengan 4 siku 5 paha 6 lutut (kiri), 7..10 kanan
const POSE = {
    diam: (f) => [[0.03, 0, 0], [0.02 + Math.sin(f * 0.25) * 0.02, 0, 0], [0, Math.sin(f * 0.11) * 0.25, 0], [0.05, 0, -0.05], [-0.2, 0, 0], [0, 0, 0], [0, 0, 0], [0.05, 0, 0.05], [-0.2, 0, 0], [0, 0, 0], [0, 0, 0], 0],
    lari: (f) => { const s = Math.sin(f), c = Math.cos(f); return [[0.24, s * 0.12, 0], [0.12, -s * 0.24, 0], [-0.24, s * 0.1, 0], [s * 0.95, 0, -0.12], [-1.15 + s * 0.25, 0, 0], [-s * 0.85 - 0.12, 0, 0], [0.45 + Math.max(0, c) * 1.0, 0, 0], [-s * 0.95, 0, 0.12], [-1.15 - s * 0.25, 0, 0], [s * 0.85 - 0.12, 0, 0], [0.45 + Math.max(0, -c) * 1.0, 0, 0], Math.abs(c) * 0.05 - 0.03]; },
    pelan: (f) => { const s = Math.sin(f), c = Math.cos(f); return [[0.5, s * 0.06, 0], [0.28, 0, 0], [-0.55, 0, 0], [-0.3 + s * 0.25, 0, -0.2], [-0.9, 0, 0], [-1.15 - s * 0.35, 0, -0.08], [1.35 + Math.max(0, c) * 0.35, 0, 0], [-0.3 - s * 0.25, 0, 0.2], [-0.9, 0, 0], [-1.15 + s * 0.35, 0, 0.08], [1.35 + Math.max(0, -c) * 0.35, 0, 0], -0.24]; },
    luka: (f) => { const s = Math.sin(f), c = Math.cos(f); return [[0.34, s * 0.08, s * 0.06], [0.3, -s * 0.1, -0.12], [-0.42, 0, 0.12], [-0.45, 0, 0.35], [-1.75, 0, 0.35], [-s * 0.7 - 0.2, 0, 0], [0.5 + Math.max(0, c) * 0.8, 0, 0], [-s * 0.55, 0, 0.2], [-0.8, 0, 0], [s * 0.4 - 0.2, 0, 0], [0.4 + Math.max(0, -c) * 0.4, 0, 0], Math.abs(c) * 0.05 - 0.06]; },
    kerja: (f) => { const s = Math.sin(f * 2.2), c = Math.cos(f * 1.7); return [[0.42, 0, 0], [0.4, s * 0.05, 0], [-0.25, c * 0.08, 0], [-0.75 + s * 0.12, 0, 0.12], [-0.75 - s * 0.25, 0, 0], [-1.5, 0, -0.12], [1.75, 0, 0], [-0.75 + c * 0.12, 0, -0.12], [-0.75 - c * 0.25, 0, 0], [-0.65, 0, 0.1], [1.65, 0, 0], -0.36]; },
    obati: (f) => { const s = Math.sin(f * 1.6); return [[0.2, 0, 0], [0.25, 0, 0], [0.1, 0, 0], [-1.0 + s * 0.1, 0, 0.15], [-0.6 - s * 0.2, 0, 0], [-0.25, 0, 0], [0.4, 0, 0], [-1.0 - s * 0.1, 0, -0.15], [-0.6 + s * 0.2, 0, 0], [-0.1, 0, 0], [0.25, 0, 0], -0.04]; },
    tumbang: (f) => { const s = Math.sin(f); return [[1.42, s * 0.12, 0], [0.12, 0, s * 0.1], [-0.95, 0, 0], [-2.6 + s * 0.35, 0, -0.35], [-0.7 - s * 0.35, 0, 0], [0.12 + s * 0.12, 0, -0.15], [0.2, 0, 0], [-2.6 - s * 0.35, 0, 0.35], [-0.7 + s * 0.35, 0, 0], [0.12 - s * 0.12, 0, 0.15], [0.2, 0, 0], -0.64]; },
    gotong: (f) => { const s = Math.sin(f * 3); return [[1.5, 0, 0], [0.55, 0, s * 0.12], [0.2, s * 0.2, 0], [-1.9 + s * 0.3, 0, -0.1], [-0.3, 0, 0], [-0.6 + s * 0.25, 0, 0], [0.8, 0, 0], [-1.9 - s * 0.3, 0, 0.1], [-0.3, 0, 0], [-0.6 - s * 0.25, 0, 0], [0.8, 0, 0], 0]; },
    kurung: (f) => { const s = Math.sin(f * 0.5); return [[0, 0, 0], [0.32 + s * 0.05, 0, 0], [0.35, s * 0.25, 0], [-0.9, 0, 0.25], [-1.1, 0, 0], [-1.65, 0, -0.1], [2.1, 0, 0], [-0.9, 0, -0.25], [-1.1, 0, 0], [-1.65, 0, 0.1], [2.1, 0, 0], -0.6]; },
    lompat: () => [[0.5, 0, 0], [0.35, 0, 0], [-0.4, 0, 0], [-0.9, 0, -0.2], [-0.5, 0, 0], [-1.7, 0, -0.1], [1.5, 0, 0], [0.4, 0, 0.7], [-0.4, 0, 0], [-0.3, 0, 0.1], [0.9, 0, 0], 0],
};
const BURU = {
    diam: (f) => [[0.14, 0, 0], [0.22 + Math.sin(f * 0.3) * 0.03, 0, 0], [-0.3, Math.sin(f * 0.17) * 0.3, 0], [-0.1, 0, -0.06], [-0.45, 0, 0], [-0.12, 0, 0], [0.22, 0, 0], [0.05, 0, 0.06], [-0.4, 0, 0], [-0.05, 0, 0], [0.15, 0, 0], -0.02],
    lari: (f) => { const s = Math.sin(f), c = Math.cos(f); return [[0.24, s * 0.12, 0], [0.26, -s * 0.2, s * 0.04], [-0.42, s * 0.08, 0], [-0.35 + s * 0.3, 0, -0.15], [-0.7, 0, 0], [-s * 0.62 - 0.12, 0, 0], [0.32 + Math.max(0, c) * 0.7, 0, 0], [-s * 0.6, 0, 0.12], [-0.6, 0, 0], [s * 0.62 - 0.12, 0, 0], [0.32 + Math.max(0, -c) * 0.7, 0, 0], Math.abs(c) * 0.06 - 0.05]; },
    gotong: (f) => { const p = BURU.lari(f); p[7] = [-1.5, 0, 0.5]; p[8] = [-1.9, 0, 0]; p[1][2] = -0.08; return p; },
    pusing: (f) => { const s = Math.sin(f * 2.5); return [[0.4, 0, s * 0.1], [0.55, s * 0.15, 0], [0.4, s * 0.4, 0], [-1.7, 0, 0.35], [-1.7, 0, 0], [-0.35, 0, 0], [0.6, 0, 0], [-1.7, 0, -0.35], [-1.7, 0, 0], [0.1, 0, 0], [0.4, 0, 0], -0.1]; },
    hancur: (f) => { const s = Math.sin(f * 3); return [[0.2, s * 0.2, 0], [0.3, s * 0.3, 0], [-0.3, 0, 0], [-1.8 + s * 0.9, 0, -0.1], [-0.6, 0, 0], [-0.3, 0, 0], [0.4, 0, 0], [-0.6, 0, 0.2], [-0.8, 0, 0], [0.2, 0, 0], [0.3, 0, 0], -0.05]; },
    lolong: () => [[-0.1, 0, 0], [-0.35, 0, 0], [-0.7, 0, 0], [-0.4, 0, -1.2], [-0.5, 0, 0], [-0.1, 0, -0.08], [0.1, 0, 0], [-0.4, 0, 1.2], [-0.5, 0, 0], [-0.1, 0, 0.08], [0.1, 0, 0], 0],
};
/** Gerakkan tulang menuju posenya dengan halus. tebas: 0..1 selama nyabet. */
export function gerakkan(g, mode, f, dt, dia = false, tebas = 0) {
    const p = ((dia ? BURU : POSE)[mode] ?? POSE.diam)(f), l = 1 - Math.exp(-dt * 13);
    if (tebas > 0) { const u = tebas < 0.35 ? tebas / 0.35 : 1 - (tebas - 0.35) / 0.65, k = tebas < 0.35 ? -2.6 * u : -2.6 + 3.4 * Math.min(1, (tebas - 0.35) / 0.25); p[3] = [k, 0, -0.1]; p[4] = [-0.35, 0, 0]; p[1] = [0.1 + (tebas > 0.35 ? 0.45 * u : -0.2 * u), tebas < 0.35 ? -0.5 * u : 0.5 * u, 0]; }
    for (let i = 0; i < 11; i++) { const b = g.t[i].rotation, q = p[i]; b.x += (q[0] - b.x) * (i === 3 && tebas ? 1 : l); b.y += (q[1] - b.y) * l; b.z += (q[2] - b.z) * l; }
    const y = g.m.dasar + p[11] * (dia ? 1.25 : 1); g.t[0].position.y += (y - g.t[0].position.y) * l;
}

// ---------------------------------------------------------------- tempelan
let texHalo; const cahaya = () => (texHalo ??= (() => { const c = document.createElement('canvas'); c.width = c.height = 64; const x = c.getContext('2d'), g = x.createRadialGradient(32, 32, 0, 32, 32, 32); g.addColorStop(0, 'rgba(255,255,255,1)'); g.addColorStop(0.25, 'rgba(255,255,255,.45)'); g.addColorStop(1, 'rgba(255,255,255,0)'); x.fillStyle = g; x.fillRect(0, 0, 64, 64); return new THREE.CanvasTexture(c); })());
export function halo(w, s) { const h = new THREE.Sprite(new THREE.SpriteMaterial({ map: cahaya(), color: w, blending: THREE.AdditiveBlending, depthWrite: false, transparent: true, fog: false })); h.scale.setScalar(s); return h; }
export function tulisan(teks, w = '#FFFFFF') {
    const c = document.createElement('canvas'), x = c.getContext('2d'), f = '800 44px "Plus Jakarta Sans", system-ui, sans-serif'; x.font = f; c.width = Math.ceil(x.measureText(teks).width) + 44; c.height = 68; x.font = f; x.fillStyle = 'rgba(16,14,22,.72)'; x.beginPath(); x.roundRect(0, 0, c.width, 68, 26); x.fill(); x.fillStyle = w; x.textBaseline = 'middle'; x.fillText(teks, 22, 36);
    const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: t, depthWrite: false, transparent: true, fog: false })); s.scale.set(c.width / 230, 68 / 230, 1); return s;
}
/** Penanda yang tembus tembok, ukurannya tetap di layar */
export function penanda(emoji, w) {
    const c = document.createElement('canvas'); c.width = c.height = 96; const x = c.getContext('2d'); x.fillStyle = w; x.beginPath(); x.arc(48, 48, 42, 0, 7); x.fill(); x.lineWidth = 5; x.strokeStyle = '#15121C'; x.stroke(); x.font = '46px system-ui, "Segoe UI Emoji", sans-serif'; x.textAlign = 'center'; x.textBaseline = 'middle'; x.fillText(emoji, 48, 52);
    const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: t, depthTest: false, depthWrite: false, transparent: true, fog: false, sizeAttenuation: false })); s.scale.setScalar(0.052); s.renderOrder = 20; return s;
}
/** Tanah: rumput kering, jalan setapak, jerami, noda. */
export function tanah(L, D, jalur) {
    const c = document.createElement('canvas'); c.width = 1664; c.height = 1280; const x = c.getContext('2d'), k = c.width / (L * 2), ac = (() => { let s = 7; return () => (s = (s * 16807) % 2147483647) / 2147483647; })();
    x.fillStyle = '#4A5238'; x.fillRect(0, 0, c.width, c.height);
    for (let i = 0; i < 2600; i++) { x.fillStyle = ['rgba(86,98,58,.35)', 'rgba(58,68,44,.4)', 'rgba(110,104,66,.22)', 'rgba(70,58,44,.3)'][i % 4]; x.beginPath(); x.ellipse(ac() * c.width, ac() * c.height, 8 + ac() * 34, 5 + ac() * 18, ac() * 3, 0, 7); x.fill(); }
    x.lineCap = x.lineJoin = 'round'; for (const [w, l] of [['rgba(104,84,62,.55)', 3.6], ['rgba(126,104,78,.6)', 2.6], ['rgba(146,122,92,.42)', 1.5]]) { x.strokeStyle = w; x.lineWidth = l * k; for (const j of jalur) { x.beginPath(); j.forEach(([a, b], i) => x[i ? 'lineTo' : 'moveTo']((a + L) * k, (b + D) * k)); x.stroke(); } }
    for (let i = 0; i < 2400; i++) { const a = ac() * c.width, b = ac() * c.height, r = ac() * 3; x.strokeStyle = i % 3 ? 'rgba(196,170,110,.3)' : 'rgba(30,28,24,.32)'; x.lineWidth = 1.4; x.beginPath(); x.moveTo(a, b); x.lineTo(a + Math.cos(r) * 9, b + Math.sin(r) * 9); x.stroke(); }
    for (let i = 0; i < 34; i++) { x.fillStyle = 'rgba(24,24,30,.26)'; x.beginPath(); x.ellipse(ac() * c.width, ac() * c.height, 20 + ac() * 40, 12 + ac() * 20, ac() * 3, 0, 7); x.fill(); }
    const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = 4; return t;
}
