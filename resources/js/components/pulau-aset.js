// Pulau Pasang: tanah, laut, langit, dan tempelan. Bendanya dari blender/pulau_aset.py, letaknya dari blender/pulau_peta.py.
import * as THREE from 'three';
import ASET from './model/pulau-aset.json';
import { pencetak } from './cetakan';

export { hewanUntuk, warnaPemain } from './hewan-aset';
export { PINGGUL, WARNA, label, pendaki, wajah } from './rantai-aset';
export const cetak = pencetak(ASET);
export const JENIS = ['busa', 'jagung', 'semangka', 'jitu', 'petasan'];
export const CAHAYA = { busa: '#7FE3DC', jagung: '#FFD24A', semangka: '#7FE07A', jitu: '#C58BFF', petasan: '#FF7A5C', helm: '#BFD3E6', teh: '#FFB066', suplai: '#FF5C8A' };

const goyang = (x, z) => { const s = Math.sin(x * 12.99 + z * 78.23) * 43758.55; return s - Math.floor(s); };

/** Butiran halus supaya tanahnya nggak polos kalau dilihat dekat */
function bintik() {
    const c = document.createElement('canvas'); c.width = c.height = 256; const x = c.getContext('2d'); x.fillStyle = '#EDEDED'; x.fillRect(0, 0, 256, 256);
    for (let i = 0; i < 1500; i++) { const a = goyang(i, 1) * 256, b = goyang(i, 2) * 256, l = 3 + goyang(i, 3) * 7, m = (goyang(i, 4) - 0.5) * 1.1; x.strokeStyle = i % 2 ? 'rgba(255,255,255,.5)' : 'rgba(150,150,150,.32)'; x.lineWidth = 1.4; for (const [p, q] of [[0, 0], [256, 0], [0, 256], [-256, 0], [0, -256]]) { x.beginPath(); x.moveTo(a + p, b + q); x.lineTo(a + p + m * l, b + q - l); x.stroke(); } }
    const t = new THREE.CanvasTexture(c); t.wrapS = t.wrapT = THREE.RepeatWrapping; t.repeat.set(44, 44); t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = 4; return t;
}

const W = Object.fromEntries(Object.entries({ dasar: '#C9B98A', basah: '#D9BE86', pasir: '#F2DCA6', rumput: '#86C35A', tua: '#5FA548', atas: '#A5CF62', jalan: '#D9B98A' }).map(([k, v]) => [k, new THREE.Color(v)]));
const naik = (a, b, x) => { const u = Math.max(0, Math.min(1, (x - a) / (b - a))); return u * u * (3 - 2 * u); };
/** Warna tanah menurut tinggi, dipakai juga peta kecil */
export function warnaTanah(h, x, z, w = new THREE.Color()) {
    const n = Math.sin(x * 0.31) * Math.cos(z * 0.27) * 0.5 + goyang(Math.round(x), Math.round(z)) * 0.35; w.copy(W.dasar).lerp(W.basah, naik(-2, 0, h)).lerp(W.pasir, naik(-0.1, 0.5, h));
    w.lerp(W.rumput, naik(1.0, 1.6, h + n * 0.5)); w.lerp(W.tua, naik(0.1, 0.7, n) * naik(1.4, 2.2, h) * 0.6); return w.lerp(W.atas, naik(5.4, 7, h) * 0.75);
}

export function tanah(peta, F) {
    const { setengah: H, n: N } = peta, g = new THREE.PlaneGeometry(H * 2, H * 2, N - 1, N - 1).rotateX(-Math.PI / 2), p = g.attributes.position, c = new Float32Array(p.count * 3), w = new THREE.Color(), pijakan = peta.benda.filter((b) => ['rumah', 'warung', 'gubuk', 'mercusuar'].includes(b[0]));
    for (let i = 0; i < p.count; i++) {
        const x = p.getX(i), z = p.getZ(i), h = F.tinggi(x, z); p.setY(i, h); warnaTanah(h, x, z, w); let d = 99; for (const b of pijakan) d = Math.min(d, Math.hypot(x - b[1], z - b[3]) - (b[0] === 'rumah' ? 5 : 3)); // halaman rumah & jalan setapak ke mercusuar
        for (const b of pijakan) { const l = Math.hypot(b[1], b[3]); if (! l) continue; const u = (x * b[1] + z * b[3]) / l; if (u > 2 && u < l) d = Math.min(d, Math.abs((x * b[3] - z * b[1]) / l + Math.sin(u * 0.4) * 0.9) - 0.7); }
        if (h > 0.6) w.lerp(W.jalan, (1 - naik(-0.6, 0.9, d + (goyang(x, z) - 0.5) * 0.7)) * 0.75); c.set([w.r, w.g, w.b], i * 3);
    }
    g.setAttribute('color', new THREE.BufferAttribute(c, 3)); g.computeVertexNormals(); const m = new THREE.Mesh(g, new THREE.MeshLambertMaterial({ vertexColors: true, map: bintik() })); m.receiveShadow = true; return m;
}

/** Laut: dangkalnya bening, tepinya berbuih mengikuti garis pantai yang terus naik */
export function laut(peta) {
    const N = peta.n, d = new Uint16Array(N * N); peta.tinggi.forEach((t, i) => (d[i] = THREE.DataUtils.toHalfFloat(t / 100))); const t = new THREE.DataTexture(d, N, N, THREE.RedFormat, THREE.HalfFloatType); t.minFilter = t.magFilter = THREE.LinearFilter; t.needsUpdate = true;
    const u = { t: { value: 0 }, tanah: { value: t }, h: { value: peta.setengah }, air: { value: 0 }, kabut: { value: new THREE.Color('#BFE6F5') }, naik: { value: 0 } };
    const m = new THREE.Mesh(new THREE.PlaneGeometry(560, 560).rotateX(-Math.PI / 2), new THREE.ShaderMaterial({ uniforms: u, transparent: true, depthWrite: false, side: THREE.DoubleSide,
        vertexShader: 'varying vec3 p; void main(){ vec4 w = modelMatrix * vec4(position,1.); p = w.xyz; gl_Position = projectionMatrix * viewMatrix * w; }',
        fragmentShader: `uniform float t,h,air,naik; uniform sampler2D tanah; uniform vec3 kabut; varying vec3 p;
            float r(vec2 q){ return fract(sin(dot(q,vec2(12.99,78.23)))*43758.55); } float n(vec2 q){ vec2 i=floor(q),f=fract(q); f=f*f*(3.-2.*f); return mix(mix(r(i),r(i+vec2(1,0)),f.x),mix(r(i+vec2(0,1)),r(i+vec2(1,1)),f.x),f.y); }
            void main(){ vec2 uv=(p.xz+h)/(2.*h); float d = (uv.x>0.&&uv.x<1.&&uv.y>0.&&uv.y<1.) ? air-texture2D(tanah,uv).r : 6.; d=max(d,0.);
                float a=n(p.xz*.55+vec2(t*.35,t*.2)), b=n(p.xz*1.3-vec2(t*.3,t*.45)); vec3 w=mix(vec3(.36,.83,.80),vec3(.10,.55,.72),smoothstep(.1,2.6,d)); w=mix(w,vec3(.05,.40,.62),smoothstep(2.4,6.,d));
                w+=smoothstep(.62,.9,a*.6+b*.5)*.16; float buih=(1.-smoothstep(0.,.34+.12*sin(t*1.4+a*5.),d-b*.16))+(1.-smoothstep(0.,.09,abs(d-.62-.16*sin(t*.9+a*4.))))*.55*step(.35,b); w=mix(w,vec3(1.),clamp(buih,0.,1.)*.92); w=mix(w,vec3(1.,.93,.86),naik*.12*b);
                float j=distance(p,cameraPosition); gl_FragColor=vec4(mix(w,kabut,smoothstep(70.,230.,j)),mix(mix(.55,.9,smoothstep(0.,1.6,d)),1.,smoothstep(60.,160.,j)));
                #include <tonemapping_fragment>
                #include <colorspace_fragment>
            }` })); m.renderOrder = 2; return m;
}

export function langit() {
    const g = new THREE.Group(), s = new THREE.SphereGeometry(260, 24, 14), p = s.attributes.position, c = new Float32Array(p.count * 3), a = new THREE.Color('#BFE6F5'), b = new THREE.Color('#3E9FE0'), w = new THREE.Color(); for (let i = 0; i < p.count; i++) { w.copy(a).lerp(b, Math.max(0, Math.min(1, (p.getY(i) / 260) * 1.7))); c.set([w.r, w.g, w.b], i * 3); }
    s.setAttribute('color', new THREE.BufferAttribute(c, 3)); g.add(new THREE.Mesh(s, new THREE.MeshBasicMaterial({ vertexColors: true, side: THREE.BackSide, fog: false, depthWrite: false })));
    const aw = new THREE.IcosahedronGeometry(1, 2), l = []; for (let i = 0; i < 13; i++) { const q = i * 2.4, r = 95 + goyang(i, 5) * 70, y = 48 + goyang(i, 6) * 30; for (let k = 0; k < 5; k++) l.push([Math.cos(q) * r + (k - 2) * 7, y + goyang(i, k) * 3, Math.sin(q) * r + goyang(k, i) * 7, 5 + goyang(i, k + 9) * 5]); }
    const m = new THREE.InstancedMesh(aw, new THREE.MeshLambertMaterial({ color: '#FFFFFF', emissive: '#BCD7E6', emissiveIntensity: 0.55, fog: false }), l.length), x = new THREE.Matrix4(); l.forEach(([a1, y, z, k], i) => m.setMatrixAt(i, x.makeScale(k * 1.3, k * 0.6, k).setPosition(a1, y, z))); m.frustumCulled = false; g.add(m); g.userData.awan = m; return g;
}

let texHalo; const cahaya = () => (texHalo ??= (() => { const c = document.createElement('canvas'); c.width = c.height = 64; const x = c.getContext('2d'), g = x.createRadialGradient(32, 32, 0, 32, 32, 32); g.addColorStop(0, 'rgba(255,255,255,1)'); g.addColorStop(0.3, 'rgba(255,255,255,.4)'); g.addColorStop(1, 'rgba(255,255,255,0)'); x.fillStyle = g; x.fillRect(0, 0, 64, 64); return new THREE.CanvasTexture(c); })());
export function halo(w, s) { const h = new THREE.Sprite(new THREE.SpriteMaterial({ map: cahaya(), color: w, blending: THREE.AdditiveBlending, depthWrite: false, transparent: true, fog: false })); h.scale.setScalar(s); return h; }

const angkaTex = {};
/** Angka luka yang melayang */
export function angka(n, besar) {
    const k = `${n}${besar}`; angkaTex[k] ??= (() => { const c = document.createElement('canvas'); c.width = 128; c.height = 80; const x = c.getContext('2d'); x.font = '800 60px "Plus Jakarta Sans", system-ui, sans-serif'; x.textAlign = 'center'; x.textBaseline = 'middle'; x.lineWidth = 12; x.lineJoin = 'round'; x.strokeStyle = '#1E1E1E'; x.strokeText(n, 64, 42); x.fillStyle = besar ? '#FF7A5C' : '#FFFFFF'; x.fillText(n, 64, 42); const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; return t; })();
    const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: angkaTex[k], depthTest: false, depthWrite: false, transparent: true, fog: false, sizeAttenuation: false })); s.scale.set(0.085, 0.053, 1); s.renderOrder = 30; return s;
}
