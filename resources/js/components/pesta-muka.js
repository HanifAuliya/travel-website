// Muka hewan Malam Tahun Baru: digambar di kanvas, lalu ditempel mengikuti lengkung kepala. Dua lapis: muka (pipi, hidung, mulut) dan mata (buka/kedip).
import * as THREE from 'three';

const TAU = Math.PI * 2, IRIS = { kelinci: '#D0568C', kucing: '#35A06C', katak: '#2E8A58', beruang: '#9A5426', koala: '#4C78B8', hiu: '#2C78D0', panda: '#8A5634', dino: '#7A48C8', naga: '#C06A1C' };
/** Kepala: jari-jari x, y, z; pusatnya di y = 0,05 */
export const KEPALA = (jenis) => (jenis === 'naga' ? [0.43, 0.362, 0.385] : [0.418, 0.348, 0.366]);
export const TONJOL = [0.2, 0.225, 0.135, 0.165]; // tonjolan mata katak: x, y, z, jari-jari
export function permukaan(jenis, x, y, lebih = 1) {
    const [a, b, c] = KEPALA(jenis), t = 1 - (x / a / lebih) ** 2 - ((y - 0.05) / b / lebih) ** 2; let z = t > 0 ? c * lebih * Math.sqrt(t) : 0;
    if (jenis === 'katak') { const [tx, ty, tz, j] = TONJOL, q = (j * lebih) ** 2 - (Math.abs(x) - tx) ** 2 - (y - ty) ** 2; if (q > 0) z = Math.max(z, tz + Math.sqrt(q)); }
    return z;
}
const LETAK = (jenis) => (jenis === 'katak' ? [0.2, 0.215] : jenis === 'naga' ? [0.178, 0.045] : [0.168, 0.02]);

/** Lembar yang nempel di permukaan kepala; [x0, x1, y0, y1] dalam satuan dunia, jadi gambarnya persis seperti dilihat dari depan. */
function lembar(jenis, [x0, x1, y0, y1], lebih) {
    const g = new THREE.PlaneGeometry(1, 1, 40, 26), p = g.attributes.position;
    for (let i = 0; i < p.count; i++) { const x = x0 + (p.getX(i) + 0.5) * (x1 - x0), y = y0 + (p.getY(i) + 0.5) * (y1 - y0); p.setXYZ(i, x, y, permukaan(jenis, x, y, lebih)); }
    g.computeVertexNormals(); return g;
}
function kanvas(kotak, S, gambar) {
    const c = document.createElement('canvas'), [x0, x1, y0, y1] = kotak; c.width = Math.round((x1 - x0) * S); c.height = Math.round((y1 - y0) * S); const k = c.getContext('2d'); k.setTransform(S, 0, 0, S, -x0 * S, y1 * S); k.lineCap = k.lineJoin = 'round'; gambar(k); // di sini y ke bawah: pakai -y
    const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = 4; return t;
}
const elips = (k, x, y, a, b, w, r = 0) => { k.beginPath(); k.ellipse(x, -y, a, b, r, 0, TAU); k.fillStyle = w; k.fill(); };
const garis = (k, w, l, f) => { k.beginPath(); f(); k.strokeStyle = w; k.lineWidth = l; k.stroke(); };

function gambarMata(k, jenis, tutup) {
    const [mx, my] = LETAK(jenis), a = 0.063, b = 0.077;
    for (const s of [-1, 1]) {
        const x = s * mx;
        if (tutup) { garis(k, jenis === 'panda' ? '#FFF4E2' : '#2A1F33', 0.015, () => k.arc(x, -my + 0.028, 0.052, Math.PI * 1.12, Math.PI * 1.88)); continue; }
        if (jenis === 'panda') elips(k, x, my, a + 0.009, b + 0.009, '#FFFFFF');
        elips(k, x, my, a, b, '#221A2C'); k.save(); k.beginPath(); k.ellipse(x, -my, a * 0.92, b * 0.93, 0, 0, TAU); k.clip();
        const g = k.createLinearGradient(0, -my - b, 0, -my + b); g.addColorStop(0, '#1B1425'); g.addColorStop(0.42, '#2A1F38'); g.addColorStop(0.75, IRIS[jenis]); g.addColorStop(1, '#FFE9D0'); k.fillStyle = g; k.fillRect(x - a, -my - b, a * 2, b * 2);
        elips(k, x, my - 0.008, a * 0.5, b * 0.52, '#1B1425'); k.restore();
        elips(k, x - 0.02, my + 0.03, 0.023, 0.026, '#FFFFFF', -0.3); elips(k, x + 0.026, my - 0.022, 0.0105, 0.0115, 'rgba(255,255,255,.95)'); elips(k, x + 0.024, my + 0.038, 0.006, 0.006, 'rgba(255,255,255,.8)');
        garis(k, '#1B1425', 0.012, () => k.ellipse(x, -my, a, b, 0, Math.PI * 1.13, Math.PI * 1.87)); // garis kelopak
        if (['kelinci', 'kucing', 'koala'].includes(jenis)) garis(k, '#1B1425', 0.01, () => { k.moveTo(x + s * 0.05, -my - 0.05); k.lineTo(x + s * 0.079, -my - 0.069); });
    }
}
function gambarMuka(k, jenis) {
    const [mx, my] = LETAK(jenis), katak = jenis === 'katak', naga = jenis === 'naga';
    if (jenis === 'panda') for (const s of [-1, 1]) elips(k, s * (mx + 0.008), my - 0.008, 0.098, 0.118, '#3A3346', s * 0.35);
    // pipi: rona lembut + dua goresan kecil
    for (const s of [-1, 1]) { const x = s * (katak ? 0.25 : 0.262), y = katak ? 0.0 : my - 0.105; k.save(); k.translate(x, -y); k.scale(1, 0.68); const g = k.createRadialGradient(0, 0, 0.008, 0, 0, 0.066); g.addColorStop(0, 'rgba(255,112,138,.92)'); g.addColorStop(0.55, 'rgba(255,122,146,.62)'); g.addColorStop(1, 'rgba(255,130,150,0)'); k.fillStyle = g; k.fillRect(-0.07, -0.07, 0.14, 0.14); k.restore(); for (const d of [-0.012, 0.012]) garis(k, 'rgba(255,255,255,.75)', 0.006, () => { k.moveTo(x + d + 0.005, -y - 0.012); k.lineTo(x + d - 0.005, -y + 0.01); }); }
    // alis kecil
    if (! katak && jenis !== 'panda') for (const s of [-1, 1]) garis(k, 'rgba(70,35,40,.5)', 0.01, () => { k.moveTo(s * (mx - 0.022), -my - 0.112); k.quadraticCurveTo(s * (mx + 0.004), -my - 0.124, s * (mx + 0.03), -my - 0.108); });
    const mulutY = katak ? 0.015 : naga ? -0.085 : -0.098, G = '#6E2B3C';
    if (katak || naga || jenis === 'dino' || jenis === 'hiu') {
        for (const s of [-1, 1]) elips(k, s * (katak ? 0.022 : 0.03), mulutY + (katak ? 0.062 : 0.05), 0.007, 0.0055, 'rgba(60,30,40,.65)');
        const l = katak ? 0.075 : jenis === 'hiu' ? 0.07 : 0.056, d = katak ? 0.068 : 0.062, bentuk = () => { k.moveTo(-l, -mulutY); k.quadraticCurveTo(0, -mulutY + 0.018, l, -mulutY); k.bezierCurveTo(l * 0.95, -mulutY + d * 1.15, -l * 0.95, -mulutY + d * 1.15, -l, -mulutY); };
        k.beginPath(); bentuk(); k.fillStyle = '#8A2C42'; k.fill(); k.save(); k.clip(); elips(k, 0, mulutY - d * 0.92, l * 0.62, d * 0.42, '#FF8FA0'); k.fillStyle = '#FFFFFF'; const G2 = jenis === 'hiu' ? [-0.045, -0.015, 0.015, 0.045] : katak ? [] : [-l * 0.62, l * 0.62]; for (const x of G2) { k.beginPath(); k.moveTo(x - 0.014, -mulutY - 0.004); k.lineTo(x + 0.014, -mulutY - 0.004); k.lineTo(x, -mulutY + 0.034); k.fill(); } k.restore();
        garis(k, G, 0.009, bentuk); for (const s of [-1, 1]) garis(k, G, 0.009, () => { k.moveTo(s * l, -mulutY); k.quadraticCurveTo(s * (l + 0.01), -mulutY - 0.004, s * (l + 0.014), -mulutY - 0.014); });
        return;
    }
    // mulut "w" + senyum kecil terbuka
    const y = mulutY - 0.012, r = 0.027; k.beginPath(); k.moveTo(-r * 0.85, -y + r * 0.62); k.quadraticCurveTo(0, -y + r * 0.2, r * 0.85, -y + r * 0.62); k.bezierCurveTo(r * 0.8, -y + r * 2.35, -r * 0.8, -y + r * 2.35, -r * 0.85, -y + r * 0.62); k.fillStyle = '#C24A60'; k.fill(); elips(k, 0, y - r * 1.62, r * 0.5, r * 0.3, '#FF9DAA');
    garis(k, G, 0.0095, () => { k.arc(-r, -y, r, Math.PI, 0, true); k.arc(r, -y, r, Math.PI, 0, true); }); garis(k, G, 0.009, () => { k.moveTo(0, -y - 0.028); k.lineTo(0, -y); });
}
const simpan = {};
/** { muka, mata, buka, kedip }: dua jala + dua tekstur mata. Teksturnya dipakai bareng oleh hewan yang sama. */
export function pasangMuka(jenis, hp) {
    const S = hp ? 900 : 1500, km = [-0.35, 0.35, -0.2, 0.2], [mx, my] = LETAK(jenis), ke = [-mx - 0.1, mx + 0.1, my - 0.1, my + 0.1];
    const T = (simpan[jenis + S] ??= { muka: kanvas(km, S, (k) => gambarMuka(k, jenis)), buka: kanvas(ke, S, (k) => gambarMata(k, jenis, false)), kedip: kanvas(ke, S, (k) => gambarMata(k, jenis, true)), gm: lembar(jenis, km, 1.022), ge: lembar(jenis, ke, 1.03) });
    const M = (map) => new THREE.MeshStandardMaterial({ map, transparent: true, depthWrite: false, roughness: 0.42, emissive: '#FFFFFF', emissiveMap: map, emissiveIntensity: 0.16 }), muka = new THREE.Mesh(T.gm, M(T.muka)), mata = new THREE.Mesh(T.ge, M(T.buka)); mata.renderOrder = 1;
    return { muka, mata, buka: T.buka, kedip: T.kedip };
}
export const lupakanMuka = () => { for (const k in simpan) { for (const x of Object.values(simpan[k])) x.dispose(); delete simpan[k]; } };
