"""Peta Pulau Pasang: tinggi tanah, letak benda, tembok padat, dan titik barang. Jalankan: python blender/pulau_peta.py
Dinding rumah di sini dipakai juga oleh pulau_aset.py, jadi gambar dan temboknya selalu pas."""
import json, math, random
from pathlib import Path

SETENGAH, LANGKAH = 62, 1.0
KURVA = [(0, 7.4), (9.5, 7.4), (15, 5.8), (22, 4.5), (30, 3.1), (38, 1.7), (45, .7), (50, -.35), (56, -2.0), (140, -8)]

# kotak padat rumah, titik nol di tengah lantai: (x, z, setengah x, setengah z, bawah, atas)
T = .1
RUMAH = [
    (-3.2, 2.7, .3, T, 0, 2.9), (-2.2, 2.7, .7, T, 0, 1.0), (-2.2, 2.7, .7, T, 2.1, 2.9), (-1.1, 2.7, .4, T, 0, 2.9),
    (1.1, 2.7, .4, T, 0, 2.9), (2.2, 2.7, .7, T, 0, 1.0), (2.2, 2.7, .7, T, 2.1, 2.9), (3.2, 2.7, .3, T, 0, 2.9), (0, 2.7, .7, T, 2.25, 2.9),
    (-3.4, -1.75, T, .95, 0, 2.9), (-3.4, 0, T, .8, 0, 1.0), (-3.4, 0, T, .8, 2.1, 2.9), (-3.4, 1.75, T, .95, 0, 2.9), (3.4, 0, T, 2.7, 0, 2.9),
    (-1.1, -2.7, 2.4, T, 0, 2.9), (3.05, -2.7, .45, T, 0, 2.9), (1.95, -2.7, .65, T, 2.25, 2.9),
]
ATAP = [(0, 0, 3.75, 3.0, 2.9, 3.1)]
PARAPET = [(0, 2.9, 3.75, .1, 3.1, 3.55), (0, -2.9, 3.75, .1, 3.1, 3.55), (-3.65, 0, .1, 2.8, 3.1, 3.55), (3.65, 1.2, .1, 1.6, 3.1, 3.55)]
TANGGA = [(4.25, 3.0 - i * .5, .5, .25, 0, (i + 1) * .3875) for i in range(8)] + [(4.25, -1.6, .5, .85, 2.9, 3.1)]
MEJA = [(-2.2, -1.9, .75, .45, 0, .8)]
GUBUK = [(x, z, .1, .1, 0, 2.5) for x in (-1.8, 1.8) for z in (-1.5, 1.5)] + [(0, 0, 2.3, 2.0, 2.5, 2.8)]
WARUNG = [(0, 1.0, 1.6, .3, 0, 1.05), (-1.5, -.3, .1, 1.0, 0, 1.05), (1.5, -.3, .1, 1.0, 0, 1.05)] + [(x, z, .07, .07, 0, 2.7) for x in (-1.55, 1.55) for z in (-1.2, 1.25)] + [(0, 0, 1.9, 1.6, 2.7, 2.85)]
PADAT = {
    'rumah': RUMAH + ATAP + PARAPET + TANGGA + MEJA, 'gubuk': GUBUK, 'warung': WARUNG, 'karung': [(0, 0, 1.1, .32, 0, 1.0)], 'peti': [(0, 0, .5, .5, 0, 1.0)], 'perahu': [(0, 0, .75, 2.3, 0, .95)],
    'dermaga': [(0, 0, 1.4, 2.0, .55, .75)],
}
BUNDAR = {'kelapa': (.2, 5.6), 'pohon': (.32, 3.0), 'batu': (1.0, 1.25), 'mercusuar': (2.05, 11)}
BESAR = [  # rumah, warung, gubuk, mercusuar: [benda, x, z, putar, setengah lapangan]
    ('rumah', -18, -13, 0, (5.6, 4.6)), ('rumah', 17, -15, 180, (5.6, 4.6)), ('rumah', 21, 11, 90, (4.6, 5.6)), ('rumah', -13, 21, 180, (5.6, 4.6)), ('rumah', -33, 2, 270, (4.6, 5.6)), ('rumah', 6, 33, 0, (5.6, 4.6)), ('rumah', 34, -7, 0, (5.6, 4.6)),
    ('warung', 9, 20, 180, (2.6, 2.4)), ('warung', -25, 14, 90, (2.4, 2.6)), ('warung', 2, -21, 0, (2.6, 2.4)), ('gubuk', -4, -34, 0, (2.8, 2.6)), ('gubuk', -29, -23, 0, (2.8, 2.6)), ('gubuk', 32, 25, 0, (2.8, 2.6)), ('mercusuar', 0, 0, 0, (3, 3)),
]
halus = lambda u: (lambda q: q * q * (3 - 2 * q))(max(0, min(1, u)))


def dasar(x, z):
    a = math.atan2(z, x); r = math.hypot(x, z) / (1 + .07 * math.sin(3 * a + 1) + .05 * math.sin(5 * a + 2.2))
    for (r0, h0), (r1, h1) in zip(KURVA, KURVA[1:]):
        if r <= r1:
            h = h0 + (h1 - h0) * halus((r - r0) / (r1 - r0)) if r0 >= 9 and r0 < 22 else h0 + (h1 - h0) * (r - r0) / (r1 - r0); break
    gel = (math.sin(x * .21 + 1) * math.cos(z * .19) * .45 + math.sin(x * .09 - z * .13) * .5) * halus((r - 10) / 6) * halus((50 - r) / 9)
    return h + gel


LAPANG = [(x, z, hx, hz, round(dasar(x, z), 2)) for _, x, z, _, (hx, hz) in BESAR]


def tinggi(x, z):
    h = dasar(x, z)
    for px, pz, hx, hz, ph in LAPANG:
        d = math.hypot(max(0, abs(x - px) - hx), max(0, abs(z - pz) - hz))
        if d < 4: h = ph + (h - ph) * halus(d / 4)
    return h


def putar(x, z, p):
    for _ in range(p // 90 % 4): x, z = z, -x
    return x, z


def buat():
    random.seed(77); benda, kotak, bulat, barang = [], [], [], []
    n = int(SETENGAH * 2 / LANGKAH) + 1
    kisi = [round(tinggi(-SETENGAH + i * LANGKAH, -SETENGAH + j * LANGKAH) * 100) for j in range(n) for i in range(n)]
    def rata(x, z):  # sama persis dengan hitungan di layar: bilinear dari kisi
        u, v = (x + SETENGAH) / LANGKAH, (z + SETENGAH) / LANGKAH; i, j = min(n - 2, int(u)), min(n - 2, int(v)); u -= i; v -= j; k = lambda a, b: kisi[(j + b) * n + i + a] / 100
        return (k(0, 0) * (1 - u) + k(1, 0) * u) * (1 - v) + (k(0, 1) * (1 - u) + k(1, 1) * u) * v
    def taruh(j, x, z, p=0, y=None, s=1):
        y = rata(x, z) if y is None else y; benda.append([j, round(x, 2), round(y, 2), round(z, 2), p, round(s, 2)])
        for bx, bz, hx, hz, a, b in PADAT.get(j, []):
            qx, qz = putar(bx, bz, p); hx, hz = (hz, hx) if p % 180 else (hx, hz); kotak.append([round(v, 2) for v in (x + qx, z + qz, hx, hz, y + a - (.6 if a == 0 else 0), y + b)])
        if j in BUNDAR: r, t = BUNDAR[j]; bulat.append([round(v, 2) for v in (x, z, r * (s if j == 'batu' else 1), y - .6, y + t * s)])
        return y
    pakai = []
    for j, x, z, p, (hx, hz) in BESAR:
        y = taruh(j, x, z, p); pakai.append((x, z, math.hypot(hx, hz) if j == 'rumah' else 3.6))
        titik = {'rumah': [(2.2, -.6, .05), (-2.3, .9, .05), (-1.2, 0, 3.1)], 'warung': [(0, -.3, .05)], 'gubuk': [(0, 0, .05)], 'mercusuar': [(0, 3.4, .05), (0, -3.4, .05)]}[j]
        for bx, bz, by in titik: qx, qz = putar(bx, bz, p); barang.append([round(x + qx, 2), round(y + by, 2), round(z + qz, 2), int(j != 'rumah')])
    for i in range(4): taruh('dermaga', 47.5 + i * 4, -20, 90, 0)
    pakai += [(47, -20, 3.2)]; barang.append([53, .8, -20, 0])
    for i in range(8):  # karung pasir melingkari puncak
        a = i / 8 * math.tau + .3; x, z = math.cos(a) * 7.6, math.sin(a) * 7.6; taruh('karung', x, z, 90 if abs(math.cos(a)) > .7 else 0); pakai.append((x, z, 1.4))
    def acak(r0, r1, jarak):
        while True:
            a, r = random.random() * math.tau, math.sqrt(random.uniform(r0 * r0, r1 * r1)); x, z = math.cos(a) * r, math.sin(a) * r
            if all(math.hypot(x - q[0], z - q[1]) > q[2] + jarak for q in pakai): return x, z
    for j, banyak, r0, r1, jr in (('karung', 12, 13, 40, 1.8), ('perahu', 4, 43, 46, 3.0), ('batu', 15, 12, 45, 1.8), ('pohon', 15, 12, 35, 1.7), ('kelapa', 26, 34, 47, 1.1), ('peti', 16, 11, 42, 1.3), ('semak', 34, 11, 41, 1.0)):
        for i in range(banyak):
            x, z = acak(r0, r1, jr); p = random.choice([0, 90]) if j != 'semak' else 0; s = random.uniform(.8, 1.25) if j in ('batu', 'pohon', 'kelapa', 'semak') else 1
            y = taruh(j, x, z, p, None, s); pakai.append((x, z, jr))
            if j == 'peti' and i % 3 == 0: taruh('peti', x + (1.02 if p else 0), z + (0 if p else 1.02), 0, y)
            if j == 'peti' and i % 4 == 0: taruh('peti', x, z, 0, y + 1)
    for _ in range(30):
        x, z = acak(8.5, 44, .9); pakai.append((x, z, 3)); barang.append([round(x, 2), round(rata(x, z) + .05, 2), round(z, 2), 1])
    return {'setengah': SETENGAH, 'langkah': LANGKAH, 'n': n, 'tinggi': kisi, 'benda': benda, 'kotak': kotak, 'bulat': bulat, 'barang': barang}


if __name__ == '__main__':
    d = buat(); f = Path(__file__).resolve().parent.parent / 'resources/js/components/model/pulau-peta.json'; f.write_text(json.dumps(d, separators=(',', ':')))
    print(len(d['benda']), 'benda', len(d['kotak']), 'kotak', len(d['bulat']), 'bulat', len(d['barang']), 'barang', f.stat().st_size // 1024, 'KB', 'tinggi', min(d['tinggi']), max(d['tinggi']))
