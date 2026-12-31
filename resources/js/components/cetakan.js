// Pencetak model dari Blender (folder blender/). Isinya posisi, arah, nomor warna, dan bayangan halus per titik.
// Warna 0-2 selalu ikut pemain: polos, tua, muda. Kalau paletnya punya 'dua', itu warna kedua.
import * as THREE from 'three';

const buka = (s, T) => { const b = atob(s), u = new Uint8Array(b.length); for (let i = 0; i < b.length; i++) u[i] = b.charCodeAt(i); return new T(u.buffer); };

export function pencetak(data) {
    const siap = {};
    const ambil = (k) => (siap[k] ??= (() => { const b = data.bagian[k]; return { p: Float32Array.from(buka(b.p, Int16Array), (x) => x / 32767 * (b.s ?? 1)), n: Float32Array.from(buka(b.n, Int8Array), (x) => x / 127), w: buka(b.w, Uint8Array), a: buka(b.a, Uint8Array), i: buka(b.i, Uint16Array) }; })());
    return (nama, w = '#FFFFFF', dua = '#FFF8EC') => {
        const b = ambil(nama), dasar = new THREE.Color(w), khusus = { w: dasar, tua: dasar.clone().multiplyScalar(0.62), muda: dasar.clone().lerp(new THREE.Color('#FFFFFF'), 0.45), dua: new THREE.Color(dua) };
        const warna = data.palet.map((c) => khusus[c] ?? new THREE.Color(c)), g = new THREE.BufferGeometry(), c = new Float32Array(b.w.length * 3);
        b.w.forEach((q, i) => { const a = 0.45 + 0.55 * Math.min(1, b.a[i] / 215); c.set([warna[q].r * a, warna[q].g * a, warna[q].b * a], i * 3); });
        g.setAttribute('position', new THREE.BufferAttribute(b.p.slice(), 3)); g.setAttribute('normal', new THREE.BufferAttribute(b.n.slice(), 3)); g.setAttribute('color', new THREE.BufferAttribute(c, 3)); if (data.bagian[nama].ti) { const q = data.bagian[nama]; g.setAttribute('skinIndex', new THREE.BufferAttribute(buka(q.ti, Uint8Array), 4)); g.setAttribute('skinWeight', new THREE.BufferAttribute(buka(q.tw, Uint8Array), 4, true)); }
        g.setIndex(new THREE.BufferAttribute(b.i, 1));
        return g;
    };
}
