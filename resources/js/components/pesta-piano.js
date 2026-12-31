// Piano 61 tuts (C2–C7). Huruf tutsnya sama dengan piano virtual yang biasa dipakai di Roblox: 1 2 3 … m buat tuts putih, Shift buat yang hitam.
const PUTIH = '1234567890qwertyuiopasdfghjklzxcvbnm', SHIFT = '!@#$%^&*()', NAIK = [0, 2, 4, 5, 7, 9, 11];
export const JUMLAH = 61, HURUF = Array(JUMLAH).fill(''), NOMOR = {};
[...PUTIH].forEach((h, i) => { const n = Math.floor(i / 7) * 12 + NAIK[i % 7]; HURUF[n] = h; NOMOR[h] = n; if (! [2, 6].includes(i % 7) && n < JUMLAH - 1) { const s = i < 10 ? SHIFT[i] : h.toUpperCase(); HURUF[n + 1] = s; NOMOR[s] = n + 1; } });
export const hitam = (n) => [1, 3, 6, 8, 10].includes(n % 12);
/** Tuts putih ke berapa (0–35); tuts hitam ikut putih di kirinya */
export const urutPutih = (n) => Math.floor(n / 12) * 7 + [0, 0, 1, 1, 2, 3, 3, 4, 4, 5, 5, 6][n % 12];
/** Tombol keyboard → nomor tuts, dari letak tombolnya supaya Caps Lock nggak ngaruh. */
export function dariTombol(e) { const h = e.code?.startsWith('Digit') ? e.code[5] : e.code?.startsWith('Key') ? e.code[3].toLowerCase() : ''; if (! h || NOMOR[h] === undefined) return null; if (! e.shiftKey) return NOMOR[h]; const n = NOMOR[h] + 1; return n < JUMLAH && hitam(n) ? n : null; }
/** "t [8wt] op" → [{ t: 't', n: [24] }, { t: '[8wt]', n: [12, 19, 24] }, …]. Tanda lain (spasi, |, -) dilewati. */
export function bacaNot(teks) {
    const T = []; for (const [, kurung, satu] of String(teks).slice(0, 6000).matchAll(/\[([^\]]*)\]|(\S)/g)) { const n = [...new Set([...(kurung ?? satu)].map((h) => NOMOR[h]).filter((x) => x !== undefined))]; if (n.length) T.push({ t: n.length > 1 ? `[${n.map((x) => HURUF[x]).join('')}]` : HURUF[n[0]], n }); }
    return T;
}
/** Semuanya lagu lama yang bebas dipakai, aransemen chord-nya bikin sendiri. */
export const LAGU = {
    'Auld Lang Syne': 'w [8wt] t t u [59y] t y u [8wt] t u o [48p] p [8wo] u u t [59y] t y u [48t] e e [5w] [8wt] p [8wo] u u t [59y] t y p [8wo] u u o [48p] s [8wo] u u t [59y] t y u [48t] e e [5w] [8wt]',
    'Bintang Kecil': '[8wt] t [8wo] o [48p] p [8wo] [48i] i [8wu] u [59y] y [8wt] [8wo] o [48i] i [8wu] u [59y] [8wo] o [48i] i [8wu] u [59y] [8wt] t [8wo] o [48p] p [8wo] [48i] i [8wu] u [59y] y [8wt]',
    'Ode to Joy': '[8wu] u i o [59o] i u y [8wt] t y u [59u] y y [8wu] u i o [59o] i u y [8wt] t y u [59y] t [8wt] [59y] y u t [59y] u i u t [59y] u i u y [8wt] y [5w] [8wu] u i o [59o] i u y [8wt] t y u [59y] t [8wt]',
    'Canon': '[8wf] [59d] [60s] [37a] [48p] [8wo] [48p] [59a] [8ws] a [59s] t [60r] o [37y] u [48t] s [8wa] p [48a] f [59h] j [8wg] f [59d] g [60f] d [37s] a [48p] o [8wi] u [48y] i [59u] y [8wt]',
    'Für Elise': 'f D f D f a d s [6p] 0 e t u p [3a] 0 W u O a [6s] 0 e u f D f D f a d s [6p] 0 e t u p [3a] 0 W u s a [6p] 0 e',
    'Jingle Bells': '[8wu] u u [8wu] u u [8wu] o t y [8wu] [48i] i i i [8wi] u u u [59u] y y u [59y] o [8wu] u u [8wu] u u [8wu] o t y [8wu] [48i] i i i [8wi] u u u [59o] o i y [8wt]',
};
