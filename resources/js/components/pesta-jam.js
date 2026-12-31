/** Sisa detik jadi [jam, menit, detik]. Dipisah supaya halaman biasa nggak ikut memuat mesin 3D. */
const dua = (n) => String(n).padStart(2, '0');
export const jamTeks = (d) => { const s = Math.max(0, Math.ceil(d)); return [dua(Math.floor(s / 3600)), dua(Math.floor(s / 60) % 60), dua(s % 60)]; };
/** Detik unix → "22.30" waktu WITA, di HP zona mana pun. */
export const jamWita = (d) => { const j = new Date((d + 8 * 3600) * 1000); return `${dua(j.getUTCHours())}.${dua(j.getUTCMinutes())}`; };
