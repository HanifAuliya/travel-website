// Orang-orangan bersama (blender/orang.py): badan, tudung hewan yang selalu menghadap kamera, dan lengan yang menyambung ke tangan.
import * as THREE from 'three';
import { kepalaHewan } from './hewan-aset';
import ORANG from './model/orang.json';
import { pencetak } from './cetakan';

export const cetak = pencetak(ORANG);
/** Untuk digabung ke dalam Rakit. */
export const masuk = (r, nama, w, dua) => { r.bagian.push(cetak(nama, w, dua).toNonIndexed()); return r; };

const v = new THREE.Vector3(), u = new THREE.Vector3(), s = new THREE.Vector3(), q = new THREE.Quaternion(), putar = new THREE.Quaternion(), BAWAH = new THREE.Vector3(0, -1, 0), Z = new THREE.Vector3(0, 0, 1);

/** Foto muka (sprite) dikasih tudung 3D: ikut geser, membesar, dan miring bareng fotonya. */
export function pasangTudung(foto, warna, hewan, { bahan = null, besar = 1.55 } = {}) {
    const m = new THREE.Mesh(kepalaHewan(hewan, warna), bahan ?? new THREE.MeshStandardMaterial({ vertexColors: true, roughness: 0.65 }));
    m.frustumCulled = false; foto.material.depthTest = true; foto.renderOrder = Math.min(foto.renderOrder, 1);
    m.onBeforeRender = (_, __, kamera) => {
        foto.matrixWorld.decompose(v, q, s); const k = foto.material.opacity < 0.3 ? 0 : besar;
        kamera.getWorldQuaternion(q).multiply(putar.setFromAxisAngle(Z, foto.material.rotation));
        m.matrixWorld.compose(v, q, s.set(s.x * k, s.y * k, s.x * k)); if (! bahan) m.material.color.copy(foto.material.color);
    };
    foto.add(m); return m;
}

/** Lengan jaket dari pundak ke tangan, dihitung ulang tiap gambar. Badan & tangan boleh beda induk. */
export function pasangLengan(badan, tangan, sisi, warna, bahan, { dua = '#FFF8EC', bahu = [0.2, 0.77, 0] } = {}) {
    const m = new THREE.Mesh(cetak('lengan', warna, dua), bahan); m.frustumCulled = false;
    m.onBeforeRender = () => {
        badan.matrixWorld.decompose(u, q, s); const k = s.x; v.set(bahu[0] * sisi, bahu[1], bahu[2]).applyMatrix4(badan.matrixWorld);
        u.setFromMatrixPosition(tangan.matrixWorld).sub(v); const j = u.length() || 0.001; q.setFromUnitVectors(BAWAH, u.divideScalar(j));
        m.matrixWorld.compose(v, q, s.set(k, Math.max(0.35 * k, (j - 0.03 * k) / 0.3), k));
    };
    badan.add(m); return m;
}
