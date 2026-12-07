// Versi JS dari App\Support\Skd\GambarSoal (pratinjau soal di admin). Keluarannya harus sama persis dengan versi PHP.
export const POLA = /\[\[(matriks|serial|bentuk):([a-z0-9@;|?]+)\]\]/g;

const SEL = 60;

// Pembulatan setengah menjauhi nol, sama seperti round() di PHP
const bulat = (v, d) => (Math.sign(v) * Math.round(Math.abs(v) * d)) / d;
const n = (v) => String(bulat(Number(v), 10) || 0);
const bulat3 = (v) => bulat(v, 1000);

function lingkar(jumlah, luar, dalam) {
    const t = [];
    for (let i = 0; i < jumlah; i++) {
        const a = -Math.PI / 2 + (i * 2 * Math.PI) / jumlah;
        const j = i % 2 ? dalam : luar;
        t.push([bulat3(Math.cos(a) * j), bulat3(Math.sin(a) * j)]);
    }
    return t;
}

function bentuk(b, cx, cy, u, gaya, putar) {
    const r = u / 2;
    const tr = putar ? ` transform="rotate(${putar} ${cx} ${cy})"` : '';
    if (b === 'lin') return `<circle cx="${cx}" cy="${cy}" r="${n(r)}" ${gaya}/>`;
    if (b === 'kot') return `<rect x="${n(cx - r * 0.85)}" y="${n(cy - r * 0.85)}" width="${n(r * 1.7)}" height="${n(r * 1.7)}" ${gaya}${tr}/>`;
    const titik = {
        seg: [[0, -1], [0.95, 0.8], [-0.95, 0.8]],
        bel: [[0, -1], [0.75, 0], [0, 1], [-0.75, 0]],
        lim: lingkar(5, 1, 1),
        bin: lingkar(10, 1, 0.45),
        pan: [[0, -1], [0.75, -0.15], [0.28, -0.15], [0.28, 0.95], [-0.28, 0.95], [-0.28, -0.15], [-0.75, -0.15]],
    }[b];
    const p = titik.map(([tx, ty]) => `${n(cx + tx * r)},${n(cy + ty * r)}`).join(' ');
    return `<polygon points="${p}" ${gaya}${tr}/>`;
}

function sel(spek, x, y) {
    if (spek === '?') return `<text x="${x + SEL / 2}" y="${y + SEL / 2 + 10}" text-anchor="middle" font-size="28" font-weight="800" fill="#1E1E1E">?</text>`;
    const m = spek.match(/^(seg|kot|lin|bel|bin|lim|pan)([1-4])([io]?)(?:@(\d+))?$/);
    if (! m) return '';
    const [, b, jumlah, isi] = m;
    const putar = parseInt(m[4] ?? '0', 10);
    const tempat = {
        1: [[0.5, 0.5]],
        2: [[0.28, 0.5], [0.72, 0.5]],
        3: [[0.5, 0.27], [0.27, 0.72], [0.73, 0.72]],
        4: [[0.28, 0.28], [0.72, 0.28], [0.28, 0.72], [0.72, 0.72]],
    }[jumlah];
    const ukuran = jumlah === '1' ? 34 : 20;
    const gaya = isi === 'i' ? 'fill="#1E1E1E" stroke="#1E1E1E" stroke-width="2"' : 'fill="none" stroke="#1E1E1E" stroke-width="2.5"';
    return tempat.map(([px, py]) => bentuk(b, Number(n(x + px * SEL)), Number(n(y + py * SEL)), ukuran, gaya, putar)).join('');
}

export function svg(jenis, isi) {
    const s = SEL;
    if (jenis === 'bentuk') {
        return `<svg class="gambar-opsi" viewBox="0 0 ${s} ${s}" width="${s}" height="${s}" role="img" aria-label="gambar">${sel(isi, 0, 0)}</svg>`;
    }
    const baris = jenis === 'matriks' ? isi.split('|') : [isi];
    const kolom = Math.max(...baris.map((b) => b.split(';').length));
    const w = kolom * s;
    const h = baris.length * s;
    let out = `<svg class="gambar-soal" viewBox="-2 -2 ${w + 4} ${h + 4}" width="${w + 4}" height="${h + 4}" role="img" aria-label="gambar ${jenis}">`;
    baris.forEach((b, r) => {
        b.split(';').forEach((spek, c) => {
            const x = c * s;
            const y = r * s;
            out += `<rect x="${x}" y="${y}" width="${s}" height="${s}" fill="${spek === '?' ? '#F9D27A' : '#fff'}" stroke="#1E1E1E" stroke-width="2"/>`;
            out += sel(spek, x, y);
        });
    });
    return out + '</svg>';
}

export default function gantiGambar(teks) {
    return teks.replace(POLA, (_, jenis, isi) => svg(jenis, isi));
}
