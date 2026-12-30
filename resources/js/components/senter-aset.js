// Senter Terakhir: hantu, tembok, perabot, baterai, senter.
import * as THREE from 'three';
import { RakitHemat, Rakit, pendaki, wajah, label, WARNA, PINGGUL } from './troli-aset';
export { Rakit, pendaki, wajah, label, WARNA, PINGGUL };
const acak = (n) => { const s = Math.sin(n * 57.3 + 2.9) * 43758.5453; return s - Math.floor(s); }, ambil = (n, a) => a[Math.floor(acak(n) * a.length)];

export const TEMA = {
    kantor: { lantai: ['#66779B', '#5B6B8E'], ubin: 1, tinggi: 2.5 },
    museum: { lantai: ['#B78A5E', '#A67B52'], ubin: 1, tinggi: 2.7 },
    kebun: { lantai: ['#6C9A5B', '#639052'], ubin: 0, tinggi: 2.3 },
};
export function tembok(tema, K) {
    const r = new RakitHemat(), t = TEMA[tema].tinggi;
    if (tema === 'kebun') { r.k(K, t - 0.2, K, '#4E8A4A', 0, 0, 0, 0.01); for (let i = 0; i < 12; i++) { const a = i * 1.7, s = i % 4, u = (acak(i) - 0.5) * K * 0.8, y = 0.3 + acak(i + 9) * (t - 0.5), d = K / 2 - 0.03; r.b(0.24 + acak(i + 3) * 0.12, ambil(i, ['#5C9E54', '#6BB05F', '#467F45']), s < 2 ? u : s === 2 ? d : -d, y, s < 2 ? (s ? d : -d) : u, [s < 2 ? 1.3 : 0.4, 1, s < 2 ? 0.4 : 1.3]); if (i < 6) r.b(0.36, ambil(i + 5, ['#6BB05F', '#7CC06C']), Math.cos(a) * 0.5, t - 0.2, Math.sin(a) * 0.5, [1.2, 0.6, 1.2]); if (i % 5 === 0) r.b(0.07, '#FFD3E6', s < 2 ? u : (s === 2 ? 1 : -1) * (d + 0.08), y, s < 2 ? (s ? 1 : -1) * (d + 0.08) : u); } }
    else { const [a, b, c] = tema === 'kantor' ? ['#8E9DBB', '#5A6E99', '#3E4D72'] : ['#BFA57C', '#7F3434', '#5E3B22']; r.k(K, t, K, a, 0, 0, 0, 0.01).k(K + 0.05, 0.2, K + 0.05, c, 0, 0, 0, 0.01).k(K + 0.03, tema === 'kantor' ? 0.12 : 0.85, K + 0.03, b, 0, tema === 'kantor' ? 1.1 : 0.2, 0, 0.01).k(K + 0.08, 0.14, K + 0.08, c, 0, t - 0.1, 0, 0.01); }
    return r.jadi();
}
export function perabot(tema, n) {
    const r = new RakitHemat(), j = n % 3;
    if (tema === 'kantor') { if (j < 2) { r.k(1.5, 0.08, 0.95, '#D9A86C', 0, 0.72, 0, 0.02); for (const x of [-0.66, 0.66]) r.k(0.08, 0.72, 0.85, '#4B5262', x, 0, 0, 0.01); r.k(0.62, 0.4, 0.05, '#2B3040', 0, 0.98, -0.2, 0.01).k(0.56, 0.33, 0.01, j ? '#7FB8E8' : '#9BE0B0', 0, 1.015, -0.17, 0.004).k(0.08, 0.2, 0.08, '#2B3040', 0, 0.8, -0.22, 0.01).k(0.5, 0.03, 0.16, '#E7EBF0', 0, 0.8, 0.15, 0.01).t(0.06, 0.05, 0.13, '#F2563E', 0.5, 0.8, 0.1); } else r.t(0.34, 0.26, 0.5, '#E7EBF0').b(0.42, '#4F9A54', 0, 0.95, 0, [1, 1.1, 1]).b(0.3, '#6BB868', 0.2, 1.25, 0.1).b(0.28, '#5CA85E', -0.2, 1.2, -0.1); }
    else if (tema === 'museum') { r.k(0.95, 0.75, 0.95, '#EFE6D6', 0, 0, 0, 0.02).k(1.1, 0.1, 1.1, '#C9A25E', 0, 0.75, 0, 0.02); if (j === 0) r.t(0.12, 0.2, 0.2, '#3E7CB8', 0, 0.85, 0).b(0.3, '#3E7CB8', 0, 1.2, 0, [1, 1.1, 1]).c(0.27, 0.04, '#FFD666', 0, 1.2, 0).t(0.18, 0.1, 0.22, '#3E7CB8', 0, 1.45, 0); else if (j === 1) r.b(0.32, '#F4EBD8', 0, 1.22, 0, [0.9, 1.1, 1]).k(0.34, 0.16, 0.36, '#F4EBD8', 0, 0.86, 0.05, 0.02).b(0.09, '#2B2A30', -0.12, 1.22, 0.27).b(0.09, '#2B2A30', 0.12, 1.22, 0.27); else r.k(0.34, 0.5, 0.3, '#8FA9A0', 0, 0.85, 0, 0.02).b(0.22, '#8FA9A0', 0, 1.52, 0, [0.9, 1.1, 1]).k(0.5, 0.1, 0.34, '#7C968D', 0, 1.25, 0, 0.02); }
    else if (j === 0) { r.b(0.5, '#F0862E', 0, 0.42, 0, [1.15, 0.85, 1.15]).b(0.42, '#F79A42', 0, 0.44, 0.12, [0.8, 0.95, 1]).t(0.05, 0.08, 0.2, '#5F8A3C', 0, 0.82, 0); } else if (j === 1) { r.k(1.4, 0.1, 0.5, '#B07A48', 0, 0.45, 0, 0.02).k(1.4, 0.45, 0.08, '#B07A48', 0, 0.6, -0.24, 0.02); for (const x of [-0.55, 0.55]) r.k(0.1, 0.45, 0.42, '#6D7691', x, 0, 0, 0.01); } else r.t(0.32, 0.45, 0.45, '#C9CFD6').t(0.2, 0.24, 0.6, '#C9CFD6', 0, 0.45, 0).b(0.36, '#DDE3E8', 0, 1.3, 0).c(0.36, 0.04, '#9AA4B0', 0, 1.3, 0);
    return r.jadi();
}
/** Hantu kain (menghadap +z): [badan, muka, tangan] */
export function hantu() {
    const g = new THREE.SphereGeometry(0.5, 36, 26), p = g.attributes.position; for (let i = 0; i < p.count; i++) { let x = p.getX(i), y = p.getY(i), z = p.getZ(i); if (y < 0) { const u = -y / 0.5, a = Math.atan2(x, z), l = 0.5 * (1 + u * 0.2) + Math.sin(a * 7) * 0.05 * u; x = Math.sin(a) * l; z = Math.cos(a) * l; y = -u * 0.85 + Math.cos(a * 7) * 0.06 * u; if (i >= p.count - 37) { x = z = 0; y = -0.55; } } p.setXYZ(i, x, y + 1.15, z); } g.computeVertexNormals();
    const m = new Rakit(); for (const s of [-1, 1]) m.b(0.095, '#1B1A2B', s * 0.17, 1.26, 0.44, [0.9, 1.5, 0.45]).b(0.028, '#FFFFFF', s * 0.17 + 0.03, 1.32, 0.485).b(0.07, '#FF9DB8', s * 0.3, 1.1, 0.39, [1.2, 0.7, 0.4]); m.b(0.1, '#1B1A2B', 0, 1.03, 0.47, [0.9, 1.3, 0.4]).b(0.06, '#F2563E', 0, 0.98, 0.495, [1, 0.8, 0.4]);
    const t = new THREE.CapsuleGeometry(0.11, 0.26, 6, 12); t.rotateX(Math.PI / 2); t.translate(0, 0, 0.16); return [g, m.jadi(), t];
}
export const senter = () => { const r = new Rakit(); r.t(0.05, 0.05, 0.26, '#F2B53C', 0, 0, 0, [Math.PI / 2, 0, 0]).t(0.09, 0.055, 0.1, '#2F333E', 0, 0.02, 0.2, [Math.PI / 2, 0, 0]).b(0.075, '#FFF6CF', 0, 0.07, 0.25, [1, 1, 0.3]); return r.jadi(); };
export const baterai = () => { const r = new Rakit(); r.t(0.2, 0.2, 0.42, '#3FCB6B', 0, 0, 0, undefined, 24).t(0.2, 0.2, 0.16, '#2B3040', 0, 0.42, 0, undefined, 24).t(0.08, 0.08, 0.08, '#E7EBF0', 0, 0.58, 0).k(0.08, 0.24, 0.03, '#FFFFFF', 0, 0.1, 0.195, 0.01).k(0.24, 0.08, 0.03, '#FFFFFF', 0, 0.18, 0.195, 0.01); return r.jadi(); };
