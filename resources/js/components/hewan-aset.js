// Kostum piyama hewan (blender/hewan.py): tiap pemain dapat hewan yang beda, dipilih yang warnanya paling cocok.
import * as THREE from 'three';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';
import HEWAN from './model/hewan.json';
import { pencetak } from './cetakan';

export const cetakHewan = pencetak(HEWAN);
const CIRI = { kucing: '#F2734E', hiu: '#3E8FD6', katak: '#35A66F', bebek: '#F6EFE4', dino: '#9466D4', kelinci: '#EC6A9C', koala: '#2FB3B0', beruang: '#8C6A4A' }, NAGA = '#FFD02E', dibagi = new WeakMap();

/** Panggil berurutan untuk semua pemain (kunci = cfg.orang), biar pembagiannya sama di semua layar. */
export function hewanUntuk(kunci, id, warna) {
    if (! dibagi.has(kunci)) dibagi.set(kunci, {});
    const d = dibagi.get(kunci); if (d[id]) return d[id]; if (kunci[id]?.hewan) return (d[id] = kunci[id].hewan); // 'naga' khusus Layali
    const a = new THREE.Color(warna), b = new THREE.Color(), jarak = (n) => { b.set(CIRI[n]); return (a.r - b.r) ** 2 + (a.g - b.g) ** 2 + (a.b - b.b) ** 2; }, dipakai = Object.values(d), semua = Object.keys(CIRI), sisa = semua.filter((n) => ! dipakai.includes(n));
    return (d[id] = (sisa.length ? sisa : semua).reduce((x, y) => (jarak(y) < jarak(x) ? y : x)));
}

/** Kuning cuma punya Layali; daftar warna pemain lain nggak ada kuningnya. */
export const warnaPemain = (o, w) => (o?.hewan === 'naga' ? NAGA : w);
/** Naga selalu kuning. Badannya ikut warna tim kalau gamenya pakai tim. */
export const warnaHewan = (h, warna) => (h === 'naga' ? NAGA : warna);
export const kepalaHewan = (h, warna) => cetakHewan(`kepala-${h}`, warnaHewan(h, warna));
export const ekorHewan = (h, warna) => cetakHewan(`ekor-${h}`, warnaHewan(h, warna));
export const masukHewan = (r, nama, w, dua) => { r.bagian.push(cetakHewan(nama, w, dua).toNonIndexed()); return r; };
/** Piyama + ekor, titik nol di pinggul. */
export const piyama = (h, warna) => mergeGeometries([h === 'naga' ? cetakHewan('piyama', warna).scale(1.1, 1.02, 1.12) : cetakHewan('piyama', warna), ekorHewan(h, warna)]);
/** Badan untuk game yang titik nolnya di lantai. */
export const badanHewan = (h, warna) => piyama(h, warna).scale(0.94, 1, 0.92).translate(0, 0.4, 0);
/** Kaki pendek, titik nol di telapak. */
export const kakiHewan = (warna) => cetakHewan('kaki', warna).translate(0, 0.47, 0).scale(0.86, 0.78, 0.86);
