"""Benda & senjata mainan Pulau Pasang. Jalankan: python blender/pulau_aset.py [folder gambar]"""
import math, random, sys
sys.path.insert(0, __file__.rsplit('pulau_aset', 1)[0])
from alat import *
import pulau_peta as PETA

PALET = ['w', 'tua', 'muda', '#8A5A3A', '#5E3C28', '#C08A55', '#B8C0C6', '#59626B', '#2A2F38', '#E2483D', '#F7EBD3', '#2BA6A0', '#F3A02C', '#4FA64B', '#2F7A3C', '#86C755', '#8D8F8A', '#FFFFFF', '#D8BC86', '#7FC4E8', '#FFCF4A', '#B5652F', '#F08A3C', '#3F78C9', '#DDE3E6']
W, TUA, MUDA, KAYU, KAYU2, KAYU3, BESI, BESI2, HITAM, MERAH, KREM, TOSKA, JINGGA, DAUN, DAUN2, DAUN3, BATU, PUTIH, KARUNG, KACA, JAGUNG, TEH, ORANYE, BIRU, ABU = range(25)
random.seed(5)
A = lambda u: math.tau * u
SENJATA = {}


def k(n, w, sz, p, b=.02, rot=(0, 0, 0), seg=2): return catat(kotak(sz, p, min(b, min(sz) * .45), rot, seg), n, w)
def b(n, w, r, p, s=(1, 1, 1), seg=16, rot=(0, 0, 0)): return catat(bulat(r, p, s, rot, seg), n, w)
def s(n, w, t, r, res=3, kel=2, tutup=False): return catat(selang(t, r, res, kel, tutup), n, w)
def p(n, w, prof, seg=20, pos=(0, 0, 0), sk=(1, 1)): return catat(putar(prof, seg, sk, pos), n, w)
def tidur(n, w, prof, seg=20, pos=(0, 0, 0)):  # bubut yang rebah, menghadap depan (+y)
    o = putar(prof, seg); o.rotation_euler = (-math.pi / 2, 0, 0); o.location = pos; pilih(o); bpy.ops.object.transform_apply(); return catat(o, n, w)
def goncang(o, q=.07, f=9):
    for v in o.data.vertices: c = v.co; v.co = c * (1 + (math.sin(c.x * f + 1) * math.cos(c.y * f * .9 + 2) + math.sin(c.z * f * 1.2 + c.x * 5)) * q)
    return o
def padat(n, w, l, bev=.02):
    for x, z, hx, hz, a, t in l: k(n, w, (hx * 2, hz * 2, t - a), (x, z, (a + t) / 2), bev)


def rumah():
    n = 'rumah'; padat(n, W, PETA.RUMAH); padat(n, KREM, PETA.ATAP, .04); padat(n, TUA, PETA.PARAPET, .04); padat(n, ABU, PETA.TANGGA, .02)
    k(n, KAYU3, (6.7, 5.3, .06), (0, 0, .0), .01); k(n, BATU, (7.3, 5.9, .5), (0, 0, -.24), .04)
    for x, w in ((0, 1.4),): [k(n, KAYU2, (.09, .28, 2.25), (x + e * w / 2, 2.7, 1.12), .015) for e in (-1, 1)]; k(n, KAYU2, (1.58, .28, .1), (0, 2.7, 2.28), .015)
    [k(n, KAYU2, (.09, .28, 2.25), (1.95 + e * .65, -2.7, 1.12), .015) for e in (-1, 1)]; k(n, KAYU2, (1.45, .28, .1), (1.95, -2.7, 2.28), .015)
    for x in (-2.2, 2.2):
        k(n, KAYU2, (1.5, .3, .08), (x, 2.7, 1.02), .015); k(n, KAYU2, (1.5, .26, .08), (x, 2.7, 2.1), .015); [k(n, KAYU, (.36, .05, 1.0), (x + e * .92, 2.84, 1.56), .015) for e in (-1, 1)]
        for i in range(6): k(n, (MERAH, PUTIH)[i % 2], (.29, .8, .04), (x - .72 + i * .288, 3.14, 2.42), .01, (-.42, 0, 0))
    k(n, KAYU2, (.3, 1.7, .08), (-3.4, 0, 1.02), .015); k(n, KAYU2, (.26, 1.7, .08), (-3.4, 0, 2.1), .015)
    for x, z, w in ((-3.0, 3.2, MERAH), (-1.0, 3.2, JINGGA), (1.05, 3.2, MERAH)): p(n, KAYU3, [(.12, 0), (.18, .28), (.2, .3), (.15, .31)], 12, (x, z, 0)); [b(n, (DAUN, DAUN3)[i % 2], .13, (x + math.sin(i * 2) * .1, z + math.cos(i * 2) * .1, .42 + i * .04), seg=8) for i in range(4)]; b(n, w, .07, (x, z + .1, .6), seg=8)
    x, z, hx, hz, a, t = PETA.MEJA[0]; k(n, KAYU, (hx * 2, hz * 2, .08), (x, z, t - .04), .02); [k(n, KAYU2, (.09, .09, t), (x + i * (hx - .1), z + j * (hz - .1), t / 2), .015) for i in (-1, 1) for j in (-1, 1)]; k(n, KAYU3, (hx * 1.7, .04, .5), (x, z, .4), .01)
    s(n, BESI2, [(3.4, 2.7, 3.5), (3.4, 2.7, 5.0)], .03, 1, 1); [s(n, BESI, [(3.05, 2.7, h), (3.75, 2.7, h)], .018, 1, 1) for h in (4.5, 4.7, 4.9)]
    k(n, KREM, (1.0, .12, .5), (0, 2.86, 2.62), .03); b(n, MERAH, .13, (0, 2.94, 2.62), (1, .4, 1), 10)


def bangunan():
    n = 'gubuk'; k(n, KAYU3, (4.0, 3.4, .1), (0, 0, 0), .02)
    for x in (-1.8, 1.8):
        for y in (-1.5, 1.5): s(n, KAYU, [(x, y, -.4), (x, y, 2.6)], .09, 1, 3)
    for i in range(4): z = 2.55 + i * .3; r = 1 - i * .235; o = kotak((4.7 * r, 4.1 * r, .34), (0, 0, z), .1, seg=2); catat(goncang(o, .012, 7), n, (KARUNG, KAYU3)[i % 2])
    k(n, TOSKA, (1.3, .5, .1), (0, -1.0, .5), .03); [k(n, KAYU2, (.09, .4, .5), (x, -1.0, .25), .01) for x in (-.5, .5)]
    n = 'warung'; k(n, KAYU, (3.2, .1, .95), (0, 1.25, .5), .02); k(n, KAYU3, (3.4, .75, .09), (0, 1.0, 1.02), .025); k(n, KAYU, (3.0, .5, .9), (0, .95, .47), .02); [k(n, KAYU, (.14, 2.0, 1.03), (x, -.3, .52), .02) for x in (-1.5, 1.5)]
    for i in range(8): k(n, (W, PUTIH)[i % 2], (.36, .025, .8), (-1.26 + i * .36, 1.31, .5), .008)
    for x in (-1.55, 1.55): [s(n, KAYU2, [(x, y, 0), (x, y, 2.75)], .065, 1, 2) for y in (-1.2, 1.25)]
    for i in range(10): k(n, (W, PUTIH)[i % 2], (.385, 3.3, .07), (-1.73 + i * .385, 0, 2.78), .015); k(n, (W, PUTIH)[i % 2], (.385, .05, .28), (-1.73 + i * .385, 1.66, 2.66), .02)
    for i, w in enumerate((MERAH, JINGGA, DAUN3, BIRU, JAGUNG)): p(n, w, [(.07, 0), (.085, .02), (.085, .2), (.04, .27), (.04, .32)], 10, (-1.2 + i * .24, 1.0, 1.06))
    p(n, KACA, [(.2, 0), (.22, .03), (.22, .34), (.18, .38)], 16, (.7, .95, 1.06)); p(n, MERAH, [(.23, .38), (.2, .44), (.04, .47)], 16, (.7, .95, 1.06))
    n = 'dermaga'
    for i in range(7): k(n, (KAYU, KAYU3)[i % 2], (2.8, .52, .1), (random.uniform(-.04, .04), -1.71 + i * .57, .7), .02, (0, 0, random.uniform(-.015, .015)))
    [k(n, KAYU2, (.14, 4.0, .12), (x, 0, .59), .02) for x in (-1.1, 1.1)]; [s(n, KAYU2, [(x, y, -4), (x, y, .95)], .11, 1, 3) for x in (-1.3, 1.3) for y in (-1.5,)]
    n = 'mercusuar'; prof = [(2.05, -.6), (2.05, 1.2), (1.75, 5), (1.45, 8.6)]; r = lambda z: 2.05 if z < 1.2 else 2.05 - (z - 1.2) * .081
    for i in range(7): z = -.4 + i * 1.3; p(n, (PUTIH, MERAH)[i % 2], [(r(z), z), (r(z + 1.3), z + 1.3)], 32)
    p(n, BESI2, [(2.0, 8.7), (2.1, 8.75), (2.1, 8.9), (1.2, 8.95)], 32); s(n, BESI2, [(math.sin(A(i / 16)) * 2, math.cos(A(i / 16)) * 2, 9.6) for i in range(16)], .035, 2, 1, True); [s(n, BESI2, [(math.sin(A(i / 12)) * 2, math.cos(A(i / 12)) * 2, 8.9), (math.sin(A(i / 12)) * 2, math.cos(A(i / 12)) * 2, 9.6)], .025, 1, 1) for i in range(12)]
    p(n, KACA, [(1.0, 8.9), (1.0, 10.3)], 12); p(n, JAGUNG, [(.4, 8.95), (.5, 9.2), (.5, 9.9), (.3, 10.1)], 14); p(n, MERAH, [(1.35, 10.3), (1.3, 10.4), (.5, 11.1), (.1, 11.35)], 24); b(n, JAGUNG, .16, (0, 0, 11.45), seg=10)
    k(n, KAYU2, (1.0, .3, 1.9), (0, 1.98, .95), .06); k(n, KAYU, (.84, .1, 1.76), (0, 2.12, .9), .03); b(n, JAGUNG, .05, (.28, 2.2, .9), seg=8); [k(n, KACA, (.5, .12, .7), (0, r(z), z), .06) for z in (4.2, 6.8)]


def alam():
    n = 'kelapa'; t = [(0, 0, -.4), (.05, 0, 1.4), (.25, .05, 3.2), (.75, .1, 5.2)]; s(n, KAYU3, t, [.24, .19, .16, .13], 8, 3)
    for i in range(11): u = i / 11; q = (.05 * u + .7 * u * u, .1 * u, .3 + u * 4.7); p(n, KAYU, [(.21 - u * .06, -.03), (.235 - u * .06, .04), (.19 - u * .06, .08)], 12, q)
    for i in range(9):
        a = A(i / 9) + .2; c, d = math.cos(a), math.sin(a); L = 2.1 + (i % 3) * .2; naik = .55 - (i % 2) * .35; ti = [(.75 + c * L * u, .1 + d * L * u, 5.25 + naik * math.sin(u * 2.4) * 1.3 - u * u * 1.35) for u in (0, .25, .5, .75, 1)]
        v, f = [], []
        for j in range(11):
            u = j / 10; q = min(3, int(u * 4)); w = u * 4 - q; c0 = [ti[q][e] + (ti[q + 1][e] - ti[q][e]) * w for e in range(3)]; l = math.sin(math.pi * min(1, u * .92 + .08)) * .42 * (1 if j % 2 else .72); v += [(c0[0] - d * l, c0[1] + c * l, c0[2] - l * .5), tuple(c0), (c0[0] + d * l, c0[1] - c * l, c0[2] - l * .5)]
            if j: f += [(j * 3 - 3, j * 3 - 2, j * 3 + 1, j * 3), (j * 3 - 2, j * 3 - 1, j * 3 + 2, j * 3 + 1)]
        m = bpy.data.meshes.new('d'); m.from_pydata(v, [], f); o = bpy.data.objects.new('d', m); bpy.context.collection.objects.link(o); pilih(o); catat(o, n, (DAUN, DAUN2, DAUN3)[i % 3])
    [b(n, (KAYU, DAUN)[i % 2], .17, (.75 + math.sin(i * 2.1) * .24, .1 + math.cos(i * 2.1) * .24, 5.0), seg=10) for i in range(4)]
    n = 'pohon'; s(n, KAYU, [(0, 0, -.4), (.04, 0, 1.0), (-.03, .03, 2.4)], [.34, .24, .18], 5, 3); s(n, KAYU, [(0, 0, 1.6), (.5, .1, 2.4)], [.13, .08], 3, 2)
    for i, (x, y, z, r) in enumerate(((0, 0, 3.4, 1.15), (.85, .2, 2.85, .8), (-.8, .35, 2.95, .82), (.1, -.85, 2.9, .8), (-.1, .9, 3.0, .74), (.2, .1, 4.25, .75))): catat(goncang(bulat(r, (x, y, z), (1, 1, .86), seg=16), .012, 4), n, (DAUN, DAUN2, DAUN, DAUN3, DAUN2, DAUN3)[i])
    [b(n, JINGGA, .1, (math.sin(i * 2.4) * 1.05, math.cos(i * 2.4) * 1.05, 2.7 + (i % 3) * .4), seg=8) for i in range(7)]
    n = 'batu'; catat(goncang(bulat(.95, (0, 0, .45), (1.05, .95, .88), seg=20), .05, 3), n, BATU); catat(goncang(bulat(.42, (.75, .45, .15), seg=14), .05), n, ABU)
    n = 'semak'
    for i in range(7): a = i * 2.4; r = 0 if not i else .5; catat(goncang(bulat(.52 - i * .02, (math.sin(a) * r, math.cos(a) * r, .42 + (i % 2) * .16), (1, 1, .95), seg=14), .02, 6), n, (DAUN, DAUN3, DAUN2)[i % 3])
    [b(n, (MERAH, PUTIH)[i % 2], .055, (math.sin(i * 1.9) * .82, math.cos(i * 1.9) * .82, .5 + (i % 3) * .17), seg=6) for i in range(8)]
    n = 'rumput'
    for i in range(9): a = i * 2.4; r = .1; h = .22 + (i % 3) * .1; s(n, (DAUN, DAUN3)[i % 2], [(math.sin(a) * r, math.cos(a) * r, -.03), (math.sin(a) * r * 1.6, math.cos(a) * r * 1.6, h * .6), (math.sin(a) * .28, math.cos(a) * .28, h)], [.022, .018, .003], 2, 1)


def lindung():
    n = 'karung'
    for j in range(3):
        for i in range(4 - j % 2): b(n, (KARUNG, KREM, KARUNG)[(i + j) % 3], .32, (-.81 + i * .54 + (j % 2) * .27, random.uniform(-.02, .02), .16 + j * .31), (.95, .92, .56), 14)
    n = 'peti'; k(n, KAYU3, (.92, .92, .92), (0, 0, .5), .02)
    for x in (-1, 1):
        for y in (-1, 1): k(n, KAYU, (.13, .13, 1.0), (x * .44, y * .44, .5), .02)
        for z in (.06, .94): k(n, KAYU, (.13, 1.0, .12), (x * .44, 0, z), .02); k(n, KAYU, (1.0, .13, .12), (0, x * .44, z), .02)
        k(n, KAYU, (.06, .1, 1.1), (x * .47, 0, .5), .015, (.78, 0, 0)); k(n, KAYU, (.1, .06, 1.1), (0, x * .47, .5), .015, (0, .78, 0))
    n = 'perahu'; v, f = [], []; R = 12
    for i in range(R + 1):
        u = i / R * 2 - 1; l = .74 * (1 - abs(u) ** 2.6) + .02; z0 = .32 * u ** 4; t = .72 + .3 * u * u
        for q in ((-l, t), (-l * .8, z0 + .22), (0, z0), (l * .8, z0 + .22), (l, t), (l * .86, t), (l * .66, z0 + .3), (0, z0 + .14), (-l * .66, z0 + .3), (-l * .86, t)): v.append((q[0], u * 2.3, q[1]))
        if i: f += [((i - 1) * 10 + j, (i - 1) * 10 + (j + 1) % 10, i * 10 + (j + 1) % 10, i * 10 + j) for j in range(10)]
    m = bpy.data.meshes.new('p'); m.from_pydata(v, [], f); o = bpy.data.objects.new('p', m); bpy.context.collection.objects.link(o); pilih(o); catat(o, n, W)
    for e in (-1, 1): s(n, PUTIH, [(e * (.74 * (1 - abs(u) ** 2.6) + .03), u * 2.3, .74 + .3 * u * u) for u in (-1, -.8, -.4, 0, .4, .8, 1)], .045, 4, 2)
    [k(n, KAYU3, (1.2, .3, .06), (0, y, .62), .02) for y in (-.9, .5)]; s(n, KAYU, [(-.3, -1.6, .75), (.35, 1.4, .82)], .035, 2, 2); k(n, KAYU, (.2, .5, .04), (.4, 1.6, .83), .015, (0, 0, -.2))
    n = 'suplai'; k(n, MERAH, (.8, .8, .62), (0, 0, .33), .06, seg=3); k(n, PUTIH, (.84, .2, .66), (0, 0, .33), .03); k(n, PUTIH, (.2, .84, .66), (0, 0, .33), .03); [b(n, JAGUNG, .13, (e * .13, 0, .72), (1.3, .7, .8), 10) for e in (-1, 1)]


def senjata():
    # semua: gagang di titik nol, moncong ke depan (+y)
    n = 'busa'; k(n, TOSKA, (.1, .42, .15), (0, .14, .1), .035, seg=3); k(n, ORANYE, (.09, .11, .24), (0, -.02, -.06), .03, (.25, 0, 0), 3); tidur(n, ORANYE, [(.045, .3), (.065, .33), (.065, .5), (.05, .52)], 16, (0, 0, .12)); tidur(n, HITAM, [(.035, .5), (.035, .525)], 12, (0, 0, .12)); p(n, JAGUNG, [(.07, 0), (.075, .02), (.075, .1), (.05, .13)], 14, (0, .1, .16)); s(n, HITAM, [(0, .06, .02), (0, .13, -.06), (0, .17, .02)], .014, 4, 1); k(n, JAGUNG, (.108, .14, .03), (0, .2, .1), .01)
    n = 'jagung'; tidur(n, JAGUNG, [(.05, .18), (.095, .24), (.105, .45), (.085, .68), (.05, .8)], 20, (0, 0, .13))
    for j in range(8):
        r = [.098, .108, .111, .11, .106, .1, .09, .078][j]; [b(n, (JAGUNG, JINGGA)[(i + j) % 5 == 0], .026, (math.sin(A((i + j % 2 * .5) / 12)) * r, .26 + j * .063, .13 + math.cos(A((i + j % 2 * .5) / 12)) * r), seg=6) for i in range(12)]
    for i in range(5): a = A(i / 5); s(n, (DAUN, DAUN3)[i % 2], [(math.sin(a) * .04, .02, .13 + math.cos(a) * .04), (math.sin(a) * .115, .22, .13 + math.cos(a) * .115), (math.sin(a) * .15, .42, .13 + math.cos(a) * .15)], [.05, .05, .006], 4, 2)
    tidur(n, BESI2, [(.035, .78), (.04, .8), (.04, .92), (.025, .93)], 12, (0, 0, .13)); k(n, KAYU, (.07, .1, .22), (0, -.0, -.03), .025, (.25, 0, 0), 3); k(n, KAYU, (.07, .34, .12), (0, -.24, .08), .03, (.12, 0, 0), 3); k(n, KAYU2, (.08, .05, .17), (0, -.41, .06), .02); k(n, KAYU, (.06, .1, .16), (0, .42, -.02), .02, (-.15, 0, 0))
    n = 'semangka'; tidur(n, DAUN2, [(.09, -.42), (.12, -.4), (.12, .55), (.15, .62), (.16, .66), (.12, .67)], 24, (0, 0, .17)); [tidur(n, DAUN3, [(.123, y), (.128, y + .02), (.128, y + .06), (.123, y + .08)], 24, (0, 0, .17)) for y in (-.3, -.1, .1, .3)]; tidur(n, MERAH, [(.1, .62), (.1, .672)], 20, (0, 0, .17)); [b(n, HITAM, .014, (math.sin(A(i / 6)) * .055, .675, .17 + math.cos(A(i / 6)) * .055), (.7, .5, 1), 6) for i in range(6)]
    k(n, KAYU, (.07, .1, .2), (0, 0, -.03), .025, (.2, 0, 0), 3); k(n, KAYU, (.07, .1, .18), (0, .32, -.02), .025); k(n, HITAM, (.04, .16, .07), (0, .12, .32), .015); s(n, PUTIH, [(0, .2, .33), (0, .2, .4)], .01, 1, 1)
    n = 'jitu'; s(n, KAYU, [(0, 0, -.16), (0, 0, .06), (0, .02, .12)], [.035, .038, .042], 4, 3); [s(n, KAYU, [(0, .02, .1), (e * .11, .03, .17), (e * .14, .03, .34)], [.04, .034, .028], 5, 3) for e in (-1, 1)]; [s(n, MERAH, [(e * .14, .03, .3), (e * .07, -.18, .27), (0, -.27, .26)], .014, 4, 1) for e in (-1, 1)]; k(n, KAYU2, (.09, .03, .07), (0, -.275, .26), .012); [s(n, JAGUNG, [(math.sin(A(i / 8)) * .04, math.cos(A(i / 8)) * .04, z) for i in range(8)], .012, 2, 1, True) for z in (-.1, -.06, -.02)]
    tidur(n, BESI2, [(.03, -.02), (.034, 0), (.034, .2), (.04, .24)], 14, (0, 0, .4)); k(n, BESI2, (.03, .05, .1), (0, .06, .34), .01); tidur(n, KACA, [(.034, .235), (.034, .245)], 14, (0, 0, .4))
    n = 'petasan'; p(n, MERAH, [(.062, -.13), (.065, -.12), (.065, .12), (.062, .13)], 18); [p(n, JAGUNG, [(.067, z), (.067, z + .03)], 18) for z in (-.11, .08)]; s(n, KREM, [(0, 0, .12), (.02, 0, .19), (-.02, .01, .25)], .01, 5, 1); b(n, ORANYE, .022, (-.02, .01, .26), seg=8)
    n = 'helm'; p(n, BESI, [(.0, .3), (.2, .295), (.33, .24), (.375, .12), (.38, 0), (.4, -.01), (.4, .015), (.385, .03)], 30); [s(n, HITAM, [(e * .38, -.08, .1), (e * .5, -.06, .12), (e * .5, .06, .12), (e * .38, .08, .1)], .028, 5, 2) for e in (-1, 1)]; p(n, MERAH, [(.386, .06), (.39, .07), (.386, .12), (.382, .125)], 30)
    n = 'teh'; b(n, TEH, .13, (0, 0, .13), (1, .8, 1.15), 16); s(n, KACA, [(0, 0, .24), (0, 0, .33)], [.05, .075], 2, 3); s(n, MERAH, [(math.sin(A(i / 8)) * .045, math.cos(A(i / 8)) * .045, .27) for i in range(8)], .012, 2, 1, True); s(n, MERAH, [(.0, 0, .15), (.03, 0, .36), (.09, 0, .43)], .013, 4, 1); [k(n, PUTIH, (.05, .05, .05), (x, y, z), .01, (.3, .4, x * 9)) for x, y, z in ((.06, .08, .18), (-.06, .085, .15), (0, -.09, .19))]
    n = 'payung'; prof = [(.03, .62), (.35, .58), (.75, .42), (1.02, .16), (1.05, .1)]
    for i in range(8):
        v, f = [], []
        for j, (r, z) in enumerate(prof):
            for e in range(5): a = A((i + e / 4) / 8); q = 1 - .06 * math.sin(math.pi * e / 4) * (j / 4); v.append((math.cos(a) * r * q, math.sin(a) * r * q, z + .05 * math.sin(math.pi * e / 4) * (j / 4)))
            if j: f += [((j - 1) * 5 + e, (j - 1) * 5 + e + 1, j * 5 + e + 1, j * 5 + e) for e in range(4)]
        m = bpy.data.meshes.new('p'); m.from_pydata(v, [], f); o = bpy.data.objects.new('p', m); bpy.context.collection.objects.link(o); pilih(o); catat(o, n, (W, PUTIH)[i % 2])
    s(n, KAYU, [(0, 0, .7), (0, 0, -.62), (.06, 0, -.72), (.12, 0, -.64)], .022, 5, 2)
    n = 'camar'; b(n, PUTIH, .17, (0, 0, 0), (.8, 1.5, .8), 16); b(n, PUTIH, .11, (0, .27, .1), seg=14); catat(selang([(0, .36, .1), (0, .47, .07)], [.035, .006], 2, 2), n, ORANYE); [b(n, HITAM, .018, (e * .075, .33, .13), seg=6) for e in (-1, 1)]; k(n, ABU, (.16, .2, .03), (0, -.3, .02), .012)
    n = 'sayap'; k(n, ABU, (.5, .2, .03), (.28, 0, 0), .014); k(n, PUTIH, (.3, .16, .025), (.62, -.03, 0), .012, (0, 0, -.2)); k(n, HITAM, (.12, .1, .024), (.8, -.07, 0), .01, (0, 0, -.35))
    n = 'bola'; b(n, DAUN2, .17, (0, 0, 0), (1, 1.15, 1), 18); [s(n, DAUN3, [(math.sin(A(i / 6)) * .17 * math.sin(math.pi * u), math.cos(math.pi * u) * .198, math.cos(A(i / 6)) * .17 * math.sin(math.pi * u)) for u in (.12, .3, .5, .7, .88)], .016, 3, 1) for i in range(6)]


for f in (rumah, bangunan, alam, lindung, senjata): f()
JATAH = {'rumah': 5200, 'gubuk': 1300, 'warung': 2600, 'dermaga': 520, 'mercusuar': 2600, 'kelapa': 1500, 'pohon': 1500, 'batu': 420, 'semak': 900, 'rumput': 220, 'karung': 1100, 'peti': 760, 'perahu': 1100, 'suplai': 700, 'busa': 1100, 'jagung': 2600, 'semangka': 1500, 'jitu': 1300, 'petasan': 420, 'helm': 900, 'teh': 800, 'payung': 1100, 'camar': 700, 'sayap': 150, 'bola': 700}
hasil = simpan('pulau-aset.json', PALET, JATAH, jarak=.6)
if len(sys.argv) > 1:
    warnai(hasil, [{'w': '#F08A6B', 'tua': '#A8503A', 'muda': '#F9C4B3'}.get(c, c) for c in PALET])
    t = lambda n, x, y, z=0, r=0, sk=1: salin(hasil[n], (x, y, z), (sk,) * 3, (0, 0, r))
    t('rumah', -4, -2, 0, .35); t('mercusuar', 5, -7); t('warung', 3.4, 1.5, 0, .1); t('gubuk', 9, -1.5, 0, -.3); t('kelapa', -10.5, -3); t('pohon', 13, -4); t('batu', 7, 3.4); t('semak', 5.8, 4.5); t('karung', .4, 4.6); t('peti', -2.2, 4.8, 0, .4); t('perahu', -9.6, 4, 0, 1.2); t('suplai', -4.2, 5.4, 0, .3); t('dermaga', 11.5, 4.5, 0, .5)
    potret(sys.argv[1] + '/pulau1.png', (0, 21, 7.5), (0, 0, 2.6), (1700, 900), 34)
    for o in list(bpy.context.scene.objects):
        if o.type == 'MESH' and '.' in o.name and not o.name.startswith('Plane'): o.hide_render = True
    for i, n in enumerate(('busa', 'jagung', 'semangka', 'jitu', 'petasan', 'helm', 'teh', 'bola', 'camar')): t(n, 1.9 - (i % 5) * .95, 0, 1.55 - (i // 5) * .85, -1.2 if i < 4 else .3)
    t('sayap', -1.0 , 0, .7, .3); t('payung', 3.1, 0, .9)
    potret(sys.argv[1] + '/pulau2.png', (0, 7, 1.7), (.3, 0, 1.1), (1500, 800), 46)
