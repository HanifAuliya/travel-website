// Malam Tahun Baru: langit, siluet gunung & kota, pantulan danau, dan semua kembang apinya.
// Kembang api = satu wadah titik besar; geraknya dihitung kartu grafis, jadi seramai apa pun tetap enteng.
import * as THREE from 'three';

export const AIR = -0.45, LAMA = 190;
export const WARNA_API = ['#FFC861', '#FF5A5F', '#58A6FF', '#5CE6A0', '#B48CFF', '#FF8FC7', 'pelangi'];
const PELANGI = ['#FF6B6B', '#FFC861', '#5CE6A0', '#58C7FF', '#B48CFF', '#FF8FC7'], TAU = Math.PI * 2;
export const benih = (s) => () => { s = (s + 0x6D2B79F5) | 0; let t = Math.imul(s ^ (s >>> 15), 1 | s); t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t; return ((t ^ (t >>> 14)) >>> 0) / 4294967296; };

// ---------------------------------------------------------------- titik cahaya lembut (lampu, bintang, jendela)
const VS_CAHAYA = `attribute vec3 aC; attribute vec2 aS; uniform float uT, uH, uM, uA; varying vec3 vC;
void main(){ vec4 w = modelMatrix * vec4(position, 1.); if(uM > .5){ w.y = ${(2 * AIR).toFixed(2)} - w.y; w.x += sin(w.y * .7 + uT * 1.7 + w.z) * .25; }
 vec4 v = viewMatrix * w; gl_Position = projectionMatrix * v; gl_PointSize = clamp(aS.x * uH / -v.z, 1.3, 300.);
 vC = aC * uA * (uM > .5 ? .45 : 1.) * (aS.y < 0. ? 1. : .72 + .28 * sin(uT * (1.2 + fract(aS.y * 7.3) * 2.4) + aS.y * 40.)); }`;
const FS_CAHAYA = `varying vec3 vC; void main(){ float d = length(gl_PointCoord - .5) * 2.; if(d > 1.) discard; float a = pow(1. - d, 2.4) * .55 + smoothstep(.26, .1, d); gl_FragColor = vec4(vC * a, 1.);
#include <colorspace_fragment>
}`;
export const seragam = { uT: { value: 0 }, uH: { value: 500 } };
/** titik: [[x, y, z, warna, besar, kedip?]…]; kedip < 0 = diam */
export function cahaya(titik, { cermin = false, terang = 1 } = {}) {
    const g = new THREE.BufferGeometry(), n = titik.length, p = new Float32Array(n * 3), c = new Float32Array(n * 3), s = new Float32Array(n * 2), w = new THREE.Color();
    titik.forEach((t, i) => { p.set([t[0], t[1], t[2]], i * 3); w.set(t[3]); c.set([w.r, w.g, w.b], i * 3); s.set([t[4], t[5] ?? -1], i * 2); });
    g.setAttribute('position', new THREE.BufferAttribute(p, 3)); g.setAttribute('aC', new THREE.BufferAttribute(c, 3)); g.setAttribute('aS', new THREE.BufferAttribute(s, 2));
    const m = new THREE.ShaderMaterial({ vertexShader: VS_CAHAYA, fragmentShader: FS_CAHAYA, transparent: true, depthWrite: false, blending: THREE.AdditiveBlending, uniforms: { ...seragam, uM: { value: cermin ? 1 : 0 }, uA: { value: terang } } });
    const q = new THREE.Points(g, m); q.frustumCulled = false; q.renderOrder = cermin ? 1 : 4; return q;
}

// ---------------------------------------------------------------- pemandangan jauh
export function pemandangan(scene, hp) {
    const r = benih(2027), bulan = new THREE.Vector3(-0.42, 0.34, -0.84).normalize();
    const kilat = { value: new THREE.Color(0, 0, 0) };
    // Di bawah garis air langitnya dicerminkan: pantulan danau gratis
    const langit = new THREE.Mesh(new THREE.SphereGeometry(480, 40, 28), new THREE.ShaderMaterial({ side: THREE.BackSide, depthWrite: false, depthTest: false, uniforms: { ...seragam, uB: { value: bulan }, uK: kilat }, vertexShader: 'varying vec3 d; void main(){ d = position; vec4 p = projectionMatrix * mat4(mat3(viewMatrix)) * vec4(position, 1.); gl_Position = p; }',
        fragmentShader: `uniform vec3 uB, uK; uniform float uT; varying vec3 d;
float h1(vec2 p){ return fract(sin(dot(p, vec2(41.3, 289.1))) * 43758.5); } float nz(vec2 p){ vec2 i = floor(p), f = fract(p); f = f*f*(3.-2.*f); return mix(mix(h1(i), h1(i+vec2(1,0)), f.x), mix(h1(i+vec2(0,1)), h1(i+vec2(1,1)), f.x), f.y); }
float fb(vec2 p){ return nz(p)*.5 + nz(p*2.1)*.27 + nz(p*4.3)*.15 + nz(p*8.7)*.08; }
void main(){ vec3 n = normalize(d); bool bw = n.y < 0.; n.y = abs(n.y); float y = n.y, dep = smoothstep(.9, -.6, n.z);
 vec3 c = mix(vec3(.17,.075,.19), vec3(.035,.03,.115), smoothstep(.0,.32,y)); c = mix(c, vec3(.008,.012,.045), smoothstep(.25,.95,y));
 c += vec3(.62,.22,.16) * exp(-y*13.) * (.25+.75*dep) + vec3(.24,.09,.22) * exp(-y*5.) * dep;
 vec2 q = n.xz / (y + .28); float pita = exp(-pow((n.x*.72 + n.y*.5 - .12 + (fb(q*1.6)-.5)*.35)*3.6, 2.)); c += vec3(.09,.075,.17) * pita * fb(q*3.) * smoothstep(.1,.5,y) * 1.5;
 float aw = smoothstep(.5,.78, fb(q*vec2(1.1,2.3) + uT*.006)) * smoothstep(.02,.14,y) * smoothstep(.62,.2,y); c = mix(c, vec3(.16,.09,.21) + vec3(.3,.12,.12)*exp(-y*7.)*dep, aw*.5);
 float m = dot(n, uB); c += vec3(.75,.68,.85) * pow(max(m,0.), 260.) * .5 + vec3(.25,.22,.42) * pow(max(m,0.), 16.) * .38; float cakram = smoothstep(.99915,.9993,m); vec2 mp = (n.xy-uB.xy)*70.; c = mix(c, vec3(1.,.95,.84)*(1.-.22*fb(mp+3.)), cakram);
 c += uK * (.18 + .5*exp(-y*2.2)) * (.4+.6*dep); if(bw) c = c*.62 + vec3(.002,.004,.014); c += (h1(gl_FragCoord.xy)-.5)*.006; gl_FragColor = vec4(c,1.);
#include <colorspace_fragment>
}` })); langit.renderOrder = -10; langit.frustumCulled = false; scene.add(langit);

    const bintang = []; for (let i = 0; i < (hp ? 700 : 1500); i++) { const y = 0.06 + r() * 0.94, a = r() * TAU, j = Math.sqrt(1 - y * y), v = new THREE.Vector3(Math.cos(a) * j, y, Math.sin(a) * j); if (v.dot(bulan) > 0.985) continue; const b = r(); bintang.push([v.x * 440, v.y * 440, v.z * 440, ['#FFFFFF', '#CFE0FF', '#FFE8C8', '#E2D2FF'][i % 4], b > 0.97 ? 7 : 1.6 + b * 2.4, r()]); }
    scene.add(cahaya(bintang, { terang: 0.85 }), cahaya(bintang.slice(0, hp ? 200 : 500), { cermin: true, terang: 0.8 }));

    // Siluet gunung: makin jauh makin pudar kena cahaya ufuk
    const lapis = (jari, dasar, tinggi, atas, bawah, s, pinus = 0) => {
        const n = pinus ? 1400 : 260, v = [], c = [], ix = [], A = new THREE.Color(atas), B = new THREE.Color(bawah), f = (a) => { let h = 0; for (const [k, m] of [[3, 1], [7, 0.55], [15, 0.3], [31, 0.14]]) h += m * (0.5 + 0.5 * Math.sin(a * k + s * k * 1.7) * Math.cos(a * (k * 0.6 | 0) + s)); return dasar + tinggi * Math.pow(h / 1.99, 1.5); };
        for (let i = 0; i <= n; i++) { const a = (i / n) * TAU, x = Math.sin(a) * jari, z = Math.cos(a) * jari, gigi = pinus ? (i % 2 ? pinus * (0.45 + 0.55 * Math.abs(Math.sin(i * 12.9 + s))) : 0) : 0, h = f(a) + gigi; v.push(x, h, z, x, AIR, z); c.push(A.r, A.g, A.b, B.r, B.g, B.b); if (i < n) ix.push(i * 2, i * 2 + 1, i * 2 + 2, i * 2 + 1, i * 2 + 3, i * 2 + 2); }
        const g = new THREE.BufferGeometry(); g.setAttribute('position', new THREE.Float32BufferAttribute(v, 3)); g.setAttribute('color', new THREE.Float32BufferAttribute(c, 3)); g.setIndex(ix);
        for (const m of [1, -1]) { const q = new THREE.Mesh(g, new THREE.MeshBasicMaterial({ vertexColors: true, side: THREE.DoubleSide, fog: false, toneMapped: false, color: m < 0 ? '#8C88B0' : '#FFFFFF' })); if (m < 0) { q.scale.y = -1; q.position.y = 2 * AIR; } q.renderOrder = -9; q.frustumCulled = false; scene.add(q); }
    };
    lapis(400, 22, 105, '#3B2A5C', '#8A4A6E', 1.3); lapis(330, 14, 72, '#271E49', '#5F3763', 4.1); lapis(270, 7, 42, '#1A1638', '#3D2850', 2.2); lapis(222, 2.5, 13, '#100E28', '#2A1D40', 5.6, 4.5);

    // Kota di seberang danau
    const g = [], jendela = [], garis = [], W = ['#FFD08A', '#FFC06A', '#FFE4B5', '#9CD8FF', '#FFB0A0'], bk = new THREE.BoxGeometry(1, 1, 1), im = new THREE.InstancedMesh(bk, new THREE.MeshBasicMaterial({ color: '#0D0C22', fog: false, toneMapped: false }), 92), im2 = new THREE.InstancedMesh(bk, new THREE.MeshBasicMaterial({ color: '#0A0A1C', fog: false, toneMapped: false }), 92), M = new THREE.Matrix4();
    for (let i = 0; i < 92; i++) { const a = -1.12 + (i / 91) * 2.24 + (r() - 0.5) * 0.02, j = 176 + r() * 24, x = Math.sin(a) * j, z = -Math.cos(a) * j, t = 5 + Math.pow(r(), 2.2) * 34 * Math.exp(-a * a * 1.6) + r() * 4, l = 3.4 + r() * 4; g.push([x, z, t, l]); M.makeRotationY(-a).setPosition(x, AIR + t / 2, z).scale(new THREE.Vector3(l, t, l)); im.setMatrixAt(i, M); M.makeRotationY(-a).setPosition(x, AIR - t / 2, z).scale(new THREE.Vector3(l, t, l)); im2.setMatrixAt(i, M);
        const w = W[Math.floor(r() * W.length)]; for (let y = 1.6; y < t - 0.6; y += 1.5) for (let k = -1; k <= 1; k++) if (r() < 0.42) { const u = k * l * 0.3; jendela.push([x + Math.cos(a) * u + Math.sin(-a) * l * 0.52, AIR + y, z + Math.sin(a) * u + Math.cos(a) * l * 0.52, r() < 0.8 ? w : W[Math.floor(r() * 5)], 1.35, r() < 0.12 ? r() : -1]); } if (t > 24) jendela.push([x, AIR + t + 1, z, '#FF4B4B', 5, r()]); garis.push([x, z, l, t, w]); }
    for (let i = 0; i < 60; i++) { const a = -1.15 + (i / 59) * 2.3; jendela.push([Math.sin(a) * 172, AIR + 1.1, -Math.cos(a) * 172, i % 5 ? '#FFC06A' : '#FF9FC8', 4.2, -1]); }
    im.renderOrder = im2.renderOrder = -8; im.frustumCulled = im2.frustumCulled = false; scene.add(im, im2, cahaya(jendela), cahaya(jendela, { cermin: true, terang: 0.9 }));
    // Lajur cahaya kota yang memanjang di air
    { const v = [], c = [], u = [], ix = [], w = new THREE.Color(); garis.forEach(([x, z, l, t, wr], i) => { const p = Math.hypot(x, z), ux = x / p, uz = z / p, q = 24 + t * 2.4, lb = l * 0.55; w.set(wr); const e = (0.12 + t / 90); for (const [d, s] of [[0, 1], [0, -1], [q, 1], [q, -1]]) { v.push(x - ux * (6 + d) + uz * lb * s, AIR + 0.04, z - uz * (6 + d) - ux * lb * s); c.push(w.r * e, w.g * e, w.b * e); u.push(s, d / q); } const k = i * 4; ix.push(k, k + 1, k + 2, k + 1, k + 3, k + 2); });
        const g2 = new THREE.BufferGeometry(); g2.setAttribute('position', new THREE.Float32BufferAttribute(v, 3)); g2.setAttribute('aC', new THREE.Float32BufferAttribute(c, 3)); g2.setAttribute('uv', new THREE.Float32BufferAttribute(u, 2)); g2.setIndex(ix);
        const q = new THREE.Mesh(g2, new THREE.ShaderMaterial({ side: THREE.DoubleSide, transparent: true, depthWrite: false, blending: THREE.AdditiveBlending, uniforms: seragam, vertexShader: 'attribute vec3 aC; varying vec3 c; varying vec2 q; varying vec3 w; void main(){ c = aC; q = uv; w = position; gl_Position = projectionMatrix * viewMatrix * vec4(position, 1.); }', fragmentShader: 'uniform float uT; varying vec3 c; varying vec2 q; varying vec3 w; void main(){ float r = .45 + .55 * sin(length(w.xz) * 2.6 + sin(w.x * .9 + uT) * 1.6 + uT * 1.5); gl_FragColor = vec4(c * r * pow(1. - abs(q.x), 1.4) * pow(1. - q.y, 1.5) * 1.5, 1.);\n#include <colorspace_fragment>\n}' })); q.renderOrder = 3; q.frustumCulled = false; scene.add(q); }

    // Permukaan air: tembus ke dunia cermin di bawahnya, dikasih riak & jalur sinar bulan
    const air = new THREE.Mesh(new THREE.PlaneGeometry(900, 900).rotateX(-Math.PI / 2), new THREE.ShaderMaterial({ transparent: true, depthWrite: false, uniforms: { ...seragam, uB: { value: bulan }, uK: kilat }, vertexShader: 'varying vec3 w; void main(){ vec4 p = modelMatrix * vec4(position, 1.); w = p.xyz; gl_Position = projectionMatrix * viewMatrix * p; }',
        fragmentShader: `uniform float uT; uniform vec3 uB, uK; varying vec3 w; float h(vec2 p){ return fract(sin(dot(p, vec2(12.7, 78.2))) * 43758.5); } float n(vec2 p){ vec2 i = floor(p), f = fract(p); f = f*f*(3.-2.*f); return mix(mix(h(i), h(i+vec2(1,0)), f.x), mix(h(i+vec2(0,1)), h(i+vec2(1,1)), f.x), f.y); }
void main(){ vec3 v = cameraPosition - w; float j = length(v); v /= j; vec2 p = w.xz; float a = n(p*vec2(.55,1.3) + vec2(uT*.35, uT*.5)), b = n(p*vec2(1.3,2.9) - vec2(uT*.5, -uT*.35)), halus = 1. / (1. + j*.035); vec3 m = normalize(vec3((a-.5)*.55*halus + (b-.5)*.3*halus, 1., (b-.5)*.6*halus + (a-.5)*.3*halus));
 float fr = pow(1. - max(dot(v, m), 0.), 3.); vec3 dasar = mix(vec3(.012,.03,.07), vec3(.05,.045,.12), fr); float s = pow(max(dot(reflect(-v, m), uB), 0.), 90.) * 1.6; float riak = smoothstep(.62,.95, a*.5 + b*.6) * halus; vec3 c = dasar + vec3(.95,.85,.78)*s + vec3(.25,.24,.42)*riak*.32 + uK*(riak*.8 + .08); float al = mix(.62, .16, fr) + s*.6 + riak*.12; gl_FragColor = vec4(c, clamp(al, 0., .95));
#include <colorspace_fragment>
}` })); air.position.y = AIR; air.renderOrder = 2; scene.add(air);
    return { bulan, kilat, kota: g };
}

// ---------------------------------------------------------------- kembang api
const VS_API = `attribute vec3 aP, aV, aC; attribute vec4 aA; attribute vec3 aB; uniform float uT, uH, uM; varying vec3 vC;
void main(){ float t = uT - aA.x, L = aA.y; if(t < 0. || t > L || L <= 0.){ gl_Position = vec4(2., 2., 2., 1.); gl_PointSize = 0.; return; }
 vec3 p = aP + aV * (1. - exp(-aB.x * t)) / aB.x; float g = max(0., t - aB.y); p.y -= aB.z * g * g * .5 / (1. + g * .55);
 if(uM > .5){ p.y = ${(2 * AIR).toFixed(2)} - p.y; p.x += sin(p.y * .45 + uT * 2.1) * .7; }
 vec4 v = viewMatrix * vec4(p, 1.); gl_Position = projectionMatrix * v; float f = 1. - smoothstep(L * .5, L, t), lahir = exp(-t * 5.); gl_PointSize = clamp(aA.z * (.45 + .55 * f) * uH / -v.z, 1., 90.);
 float k = aA.w > 0. ? mix(1., .35 + .65 * step(.35, fract(sin(floor(t * 11.) * 7.7 + aA.w * 91.) * 437.)), smoothstep(L * .3, L * .6, t)) : 1.; vC = (aC + lahir * .35) * f * k * (uM > .5 ? .42 : 1.15); }`;
const FS_API = `varying vec3 vC; void main(){ float d = length(gl_PointCoord - .5) * 2.; if(d > 1.) discard; gl_FragColor = vec4(vC * (pow(1. - d, 2.) * .8 + smoothstep(.4, .05, d)), 1.);
#include <colorspace_fragment>
}`;

export function kembangApi(scene, hp, kejadian) {
    const N = hp ? 11000 : 24000, S = 16, data = new Float32Array(N * S), buf = new THREE.InterleavedBuffer(data, S), g = new THREE.BufferGeometry(); buf.setUsage(THREE.DynamicDrawUsage);
    [['aP', 3, 0], ['aV', 3, 3], ['aC', 3, 6], ['aA', 4, 9], ['aB', 3, 13]].forEach(([n, b, o]) => g.setAttribute(n, new THREE.InterleavedBufferAttribute(buf, b, o))); g.setAttribute('position', g.getAttribute('aP'));
    for (const c of [0, 1]) { const q = new THREE.Points(g, new THREE.ShaderMaterial({ vertexShader: VS_API, fragmentShader: FS_API, transparent: true, depthWrite: false, blending: THREE.AdditiveBlending, uniforms: { ...seragam, uM: { value: c } } })); q.frustumCulled = false; q.renderOrder = c ? 1 : 5; scene.add(q); }
    let ke = 0, awal = -1, isi = 0; const wr = new THREE.Color(), kilat = new THREE.Color(0, 0, 0), jarang = hp ? 0.55 : 1;
    const taruh = (x, y, z, vx, vy, vz, w, t, umur, besar, kedip, k, tahan, grav, redup = 1) => { if (awal < 0) awal = ke; wr.set(w); data.set([x, y, z, vx, vy, vz, wr.r * redup, wr.g * redup, wr.b * redup, t, umur, besar, kedip, k, tahan, grav], ke * S); ke = (ke + 1) % N; isi++; };
    const unggah = () => { if (! isi) return; if (isi >= N || awal + isi > N) { buf.clearUpdateRanges(); buf.addUpdateRange(0, N * S); } else buf.addUpdateRange(awal * S, isi * S); buf.needsUpdate = true; awal = -1; isi = 0; };
    const warna = (i, r) => { const w = WARNA_API[i]; return w === 'pelangi' ? PELANGI[Math.floor(r() * 6)] : w; };
    const arah = (i, n) => { const y = 1 - (2 * (i + 0.5)) / n, a = i * 2.39996, j = Math.sqrt(1 - y * y); return [Math.cos(a) * j, y, Math.sin(a) * j]; };

    /** Pecah di (x, y, z) pada waktu t (detik lokal). bentuk: 0 bola, 1 cincin, 2 hati, 3 bintang, 4 willow, 5 palem */
    function pecah(t, x, y, z, bentuk, wi, r, u = 1, hadap = 0) {
        const cw = warna(wi, r), dua = r() < 0.35 ? '#FFD98A' : cw, n = Math.round([150, 90, 96, 100, 90, 26][bentuk] * jarang * Math.min(1.4, u)), ekor = [2, 3, 2, 2, hp ? 6 : 9, hp ? 8 : 13][bentuk], ca = Math.cos(hadap), sa = Math.sin(hadap);
        for (let i = 0; i < n; i++) {
            let d, v = 25 * u, umur = 2.3 + r() * 0.7, k = 1.5, gr = 4.2, bs = 1.15, tahan = 0, w = wi === 6 ? PELANGI[i % 6] : i % 3 ? cw : dua; const a = (i / n) * TAU;
            if (bentuk === 0) { d = arah(i, n); v *= 0.86 + r() * 0.2; } else if (bentuk === 1) { d = [Math.cos(a), Math.sin(a) * 0.35, Math.sin(a) * 0.95]; if (i % 3 === 0) { d = arah(i, n); v *= 0.42; w = '#FFF1D0'; } }
            else if (bentuk === 2) { d = [(16 * Math.sin(a) ** 3) / 15, (13 * Math.cos(a) - 5 * Math.cos(2 * a) - 2 * Math.cos(3 * a) - Math.cos(4 * a)) / 15, 0]; tahan = 0.9; umur = 2.9; } else if (bentuk === 3) { const s = (a / TAU) * 10, p = s % 1, A = (q) => { const j = q % 2 ? 0.42 : 1.05, b = (q / 10) * TAU + Math.PI / 2; return [Math.cos(b) * j, Math.sin(b) * j]; }, [ax, ay] = A(Math.floor(s)), [bx, by] = A(Math.floor(s) + 1); d = [ax + (bx - ax) * p, ay + (by - ay) * p, 0]; tahan = 0.9; umur = 2.9; }
            else if (bentuk === 4) { d = arah(i, n); d[1] = d[1] * 0.7 + 0.35; v *= 0.95; umur = 4.2 + r(); gr = 4.6; k = 1.1; bs = 0.85; } else { d = arah(i, n); d[1] = Math.abs(d[1]) * 0.8 + 0.25; v *= 1.12; umur = 2.7 + r() * 0.4; gr = 6.5; k = 1.05; bs = 1.35; }
            if (bentuk === 2 || bentuk === 3) d = [d[0] * ca, d[1], -d[0] * sa]; const kd = r() < (bentuk === 4 ? 0.8 : 0.35) ? r() + 0.01 : 0;
            for (let e = 0; e < ekor; e++) taruh(x, y, z, d[0] * v, d[1] * v, d[2] * v, w, t + e * (bentuk > 3 ? 0.075 : 0.05), umur - e * 0.03, bs * u ** 0.5 * (1 - (e / ekor) * 0.6), kd, k, tahan, gr, 1 - (e / ekor) * 0.75);
        }
        antre.push([t, () => { kilat.lerp(wr.set(cw), 0.5); kejadian.dor(x, y, z, u, bentuk); }]);
    }
    const antre = [];
    /** Roket naik dari permukaan danau lalu pecah */
    function luncur(t, x, y, z, bentuk, wi, r, u = 1, hadap = 0, naik = 1.5, dy = AIR) {
        const k = 1.1, f = k / (1 - Math.exp(-k * naik)), gx = (r() - 0.5) * 7; for (let e = 0; e < (hp ? 9 : 16); e++) taruh(x + gx, dy, z, -gx * f, (y - dy) * f, 0, '#FFCF87', t + e * 0.035, naik - e * 0.02, 0.8 * (1 - e / 20), 0, k, 9, 0, 0.9 - e * 0.05);
        antre.push([t, () => kejadian.siul(x, z, naik)]); pecah(t + naik, x, y, z, bentuk, wi, r, u, hadap);
    }
    const huruf = {};
    const titikTulisan = (s) => (huruf[s] ??= (() => {
        const c = document.createElement('canvas'), k = c.getContext('2d', { willReadFrequently: true }), font = '900 120px "Arial Black", Arial, sans-serif'; k.font = font; c.width = Math.ceil(k.measureText(s).width + s.length * 14) + 20; c.height = 150; k.font = font; k.textBaseline = 'middle'; k.fillStyle = '#FFF'; let x = 10; for (const h of s) { k.fillText(h, x, 78); x += k.measureText(h).width + 14; }
        const d = k.getImageData(0, 0, c.width, c.height).data, ada = (a, b) => a >= 0 && b >= 0 && a < c.width && b < c.height && d[(b * c.width + a) * 4 + 3] > 120, tepi = [], dalam = []; for (let b = 0; b < c.height; b += 5) for (let a = (b / 5) % 2 ? 2 : 0; a < c.width; a += 5) if (ada(a, b)) (ada(a - 6, b) && ada(a + 6, b) && ada(a, b - 6) && ada(a, b + 6) ? dalam : tepi).push([a - c.width / 2, c.height / 2 - b]);
        const kocok = (q) => { const a = benih(3); for (let i = q.length - 1; i > 0; i--) { const j = Math.floor(a() * (i + 1)); [q[i], q[j]] = [q[j], q[i]]; } return q; }; return { tepi: kocok(tepi), dalam: kocok(dalam), l: c.width };
    })());
    /** Tulisan menyala di langit, selalu menghadap yang nonton */
    function tulis(t, s, { x = 0, y = 44, z = -92, lebar = 90, tahan = 7, w1 = '#FFC04D', w2 = '#FFA63D', kamera, r }) {
        const T = titikTulisan(s), sk = lebar / T.l, h = Math.atan2(kamera.x - x, kamera.z - z), ca = Math.cos(h), sa = Math.sin(h), maks = hp ? 1700 : 2600, semua = [...T.tepi.map((p) => [...p, 1]), ...T.dalam.map((p) => [...p, 0])], lompat = Math.max(1, semua.length / maks), K = 3.4;
        for (let q = 0; q < semua.length; q += lompat) { const [a, b, tp] = semua[Math.floor(q)], u = a * sk, dx = u * ca, dy = b * sk, dz = -u * sa, jd = (a / T.l + 0.5) * 0.9 + r() * 0.12; taruh(x + dx * 0.25, y - 7, z + dz * 0.25, dx * 0.75 * K, (dy + 7) * K, dz * 0.75 * K, tp ? w1 : w2, t + jd, tahan + 1.8 + r() * 1.6, Math.max(0.72, sk * 8.5) * (tp ? 1.1 : 0.8), r() < 0.22 ? r() + 0.01 : 0, K, tahan, 5, tp ? 0.8 : 0.4); }
        antre.push([t, () => { kilat.lerp(wr.set(w1), 0.45); kejadian.dor(x, y, z, 1.5); }]);
    }
    /** Percikan kecil di dekat orang: lilin menyala, not piano, cipratan air */
    const sembur = (x, y, z, w, t, n, r, naik = 1.4) => { for (let i = 0; i < n; i++) { const q = r() * TAU; taruh(x, y, z, Math.cos(q) * 0.7 * r(), naik * (0.5 + r()), Math.sin(q) * 0.7 * r(), w, t, 0.9 + r() * 0.8, 0.16, 0, 1.2, 0, 1.6); } };
    return {
        sembur, luncur, pecah, tulis, kilat, siapkan: (s) => titikTulisan(s),
        bingkai(t, dt) { unggah(); for (let i = antre.length - 1; i >= 0; i--) if (antre[i][0] <= t) { const [w, f] = antre.splice(i, 1)[0]; if (t - w < 0.6) f(); } kilat.multiplyScalar(Math.exp(-2.6 * dt)); },
    };
}

// ---------------------------------------------------------------- susunan acara: sama di semua layar, dihitung dari jam server
export function acara(nama, tahun) {
    const r = benih(tahun), a = [], tb = (t, x, y, z, b, w, u = 1) => a.push({ t, j: 'api', x, y, z, b, w, u }), R = (p, q) => p + r() * (q - p), acak = (t0, t1, jeda, u = 1) => { for (let t = t0; t < t1; t += jeda * R(0.6, 1.4)) tb(t, R(-80, 80), R(46, 84), R(-118, -84), [0, 0, 0, 1, 2, 3, 4, 5][Math.floor(r() * 8)], Math.floor(r() * 7), u * R(0.85, 1.35)); };
    const tulis = (t, s, o = {}) => a.push({ t, j: 'tulis', s, o });
    for (let i = 0; i < 9; i++) tb(-1.5 + Math.abs(i - 4) * 0.16, (i - 4) * 19, 66 - Math.abs(i - 4) * 4, -92, i % 2 ? 0 : 4, i % 7, 1.35);
    acak(2, 17, 0.75); for (let k = 0; k < 2; k++) for (let i = 0; i < 7; i++) tb(8 + k * 7 + i * 0.18, (k ? 3 - i : i - 3) * 20, 50, -88, 5, 0, 1.1);
    tulis(20, String(tahun), { lebar: 84, tahan: 8, y: 72, w1: '#FF7DB8', w2: '#FF4F9A' }); acak(31, 43, 0.65, 1.1);
    for (const s of [-1, 1]) for (let i = 0; i < 4; i++) tb(44 + i * 0.3, s * (74 - i * 6), 44 + i * 7, -90, 4, 0, 1);
    tulis(47, 'MANGGATAR', { lebar: 146, tahan: 11, y: 74 }); for (let i = 0; i < 9; i++) tb(50 + i * 0.9, (i % 2 ? 1 : -1) * R(30, 72), R(38, 46), -100, 0, i % 7, 0.75);
    acak(62, 73, 0.6, 1.1); const jd = Math.min(6.5, 54 / Math.max(1, nama.length)), wn = ['#5DB8FF', '#FF9A62', '#6BEBA0', '#BC8CFF', '#FF7DB8', '#FFC04D'];
    nama.forEach((s, i) => { const t = 75 + i * jd; tulis(t, s.toUpperCase(), { lebar: Math.min(96, 22 + s.length * 11), tahan: jd - 1.6, x: i % 2 ? 14 : -14, y: 66, w1: wn[i % 6], w2: wn[i % 6] }); for (const k of [-1, 1]) tb(t + 0.7, k * 66, R(50, 66), -88, [0, 2, 3][i % 3], i % 7, 0.9); });
    const f = 75 + nama.length * jd + 1.5; acak(f, 150, 0.32, 1.25); for (let k = 0; k < 3; k++) for (let i = 0; i < 9; i++) tb(134 + k * 5 + i * 0.12, (i - 4) * 16, 50 + k * 10, -92, [5, 2, 4][k], [0, 5, 6][k], 1.2);
    a.push({ t: 151, j: 'lampion' }); tulis(154, 'MANGGATAR', { lebar: 146, tahan: 14, y: 76 }); for (let t = 156; t < 184; t += 2.1) tb(t, R(-66, 66), R(56, 78), -98, 4, 0, 1.25);
    return a.sort((p, q) => p.t - q.t);
}
