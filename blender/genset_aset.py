"""Pasar malam terbengkalai (Mati Lampu). Jalankan: python blender/genset_aset.py [folder gambar]"""
import math, random, sys
sys.path.insert(0, __file__.rsplit('genset_aset', 1)[0])
from alat import *

PALET = ['w', 'tua', 'muda', '#7A5236', '#5B3B27', '#A67C52', '#8E979F', '#59626B', '#2A2F38', '#9A4E2C', '#C7372F', '#EFE3C8', '#2C8C8A', '#F0B03A', '#FFF1B8', '#3C4A35', '#4C3B30', '#6E7468', '#D9D2C2', '#33383F', '#B8862E', '#26546B']
W, TUA, MUDA, KAYU, KAYU2, KAYU3, BESI, BESI2, HITAM, KARAT, MERAH, KREM, TOSKA, KUNING, LAMPU, DAUN, POHON, BATU, PUTIH, BAN, EMAS, BIRU = range(22)
random.seed(11)
A = lambda u: math.tau * u


def k(n, w, sz, p, b=.02, rot=(0, 0, 0), seg=2): return catat(kotak(sz, p, min(b, min(sz) * .45), rot, seg), n, w)
def b(n, w, r, p, s=(1, 1, 1), seg=16): return catat(bulat(r, p, s, seg=seg), n, w)
def s(n, w, t, r, res=3, kel=2, tutup=False): return catat(selang(t, r, res, kel, tutup), n, w)
def p(n, w, prof, seg=20, sk=(1, 1), pos=(0, 0, 0)): return catat(putar(prof, seg, sk, pos), n, w)
def cincin(r, z, m=20, y=0): return [(math.sin(A(i / m)) * r, y + math.cos(A(i / m)) * r, z) for i in range(m)]
def tegak(r, x=0, m=24, c=0): return [(x, math.sin(A(i / m)) * r, c + math.cos(A(i / m)) * r) for i in range(m)]
def lampu(n, q, r=.035): b(n, LAMPU, r, q, seg=8)


def genset():
    n = 'genset'
    for x in (-.42, .42): s(n, BESI2, [(x, -.78, .1), (x, .78, .1)], .05); [s(n, BESI2, [(x, y, .1), (x, y, .92), (x * .96, y * .96, 1.02)], .035) for y in (-.72, .72)]
    for y in (-.72, .72): s(n, BESI2, [(-.42, y, 1.0), (.42, y, 1.0)], .035); k(n, BESI2, (.9, .12, .06), (0, y * .8, .1))
    for x in (-.42, .42): s(n, BESI2, [(x, -.72, 1.0), (x, .72, 1.0)], .035)
    k(n, MERAH, (.62, .62, .5), (0, .32, .46), .05, seg=4); k(n, KARAT, (.66, .1, .08), (0, .32, .74), .02)
    for i in range(6): k(n, HITAM, (.5, .025, .035), (0, .2 + i * .05, .725))
    for y in (.12, .3, .48): p(n, BESI, [(.075, 0), (.085, .02), (.085, .1), (.06, .13), (.03, .15)], 14, pos=(0, y, .72))
    o = putar([(.3, -.24), (.33, -.2), (.33, .2), (.3, .24)], 28); o.rotation_euler = (math.pi / 2, 0, 0); o.location = (0, -.3, .47); pilih(o); bpy.ops.object.transform_apply(); catat(o, n, KUNING)
    for i in range(12): a = A(i / 12); s(n, BESI2, [(math.sin(a) * .335, -.5, .47 + math.cos(a) * .335), (math.sin(a) * .335, -.1, .47 + math.cos(a) * .335)], .012, 1, 1)
    o = putar([(.2, 0), (.21, .06), (.05, .08)], 24); o.rotation_euler = (math.pi / 2, 0, 0); o.location = (0, -.53, .47); pilih(o); bpy.ops.object.transform_apply(); catat(o, n, HITAM)
    k(n, TOSKA, (.5, .34, .26), (0, .3, 1.06), .07, seg=4); p(n, HITAM, [(.05, 0), (.055, .05), (.02, .06)], 12, pos=(.1, .3, 1.19))
    k(n, BESI, (.34, .1, .3), (0, -.42, .95), .02); k(n, HITAM, (.28, .02, .13), (0, -.475, 1.0), .008); [b(n, w, .024, (x, -.48, .87), seg=8) for x, w in ((-.09, MERAH), (0, KUNING), (.09, TOSKA))]
    s(n, HITAM, [(.12, -.4, .82), (.3, -.45, .6), (.34, -.2, .5), (.3, .1, .55)], .018, 5, 2); s(n, MERAH, [(-.12, -.4, .82), (-.32, -.3, .7), (-.3, .1, .6)], .018, 5, 2)
    s(n, KARAT, [(.32, .4, .5), (.5, .45, .55), (.53, .45, .95), (.53, .45, 1.45)], .05, 5, 3); s(n, HITAM, [(.53, .45, 1.05), (.53, .45, 1.3)], .085, 2, 3)
    for y in (-.6, .62): s(n, BAN, tegak(.15, .53, 18, .15) if y > 0 else [(.53, q[1] - .5, q[2]) for q in tegak(.15, 0, 18, .15)], .055, 2, 3, True); s(n, BAN, tegak(.15, -.53, 18, .15) if y > 0 else [(-.53, q[1] - .5, q[2]) for q in tegak(.15, 0, 18, .15)], .055, 2, 3, True)


def tiang():
    n = 'tiang'; p(n, BESI2, [(.2, 0), (.2, .08), (.1, .14), (.075, .5), (.06, 3.4), (.05, 3.5)], 12); s(n, BESI2, [(0, 0, 3.3), (0, .3, 3.6), (0, .75, 3.6)], .035, 5)
    p(n, TOSKA, [(.04, 3.6), (.09, 3.58), (.26, 3.42), (.27, 3.4)], 18, pos=(0, .78, 0)); b(n, LAMPU, .12, (0, .78, 3.4))
    n = 'bohlam'  # untaian 4 m
    pts = [(-2 + i * .4, 0, -.45 * (1 - ((i - 5) / 5) ** 2)) for i in range(11)]; s(n, HITAM, pts, .014, 2, 1)
    for i, q in enumerate(pts[1:-1]): s(n, HITAM, [q, (q[0], 0, q[2] - .07)], .022, 1, 1); b(n, (W, KUNING, LAMPU)[i % 3], .062, (q[0], 0, q[2] - .13), (1, 1, 1.2), 10)


def kurungan():
    n = 'kurungan'; p(n, KARAT, [(.72, 0), (.74, .05), (.7, .1), (.2, .12)], 28)
    for q in cincin(.66, 0, 14): s(n, BESI2, [(q[0], q[1], .08), (q[0] * 1.04, q[1] * 1.04, 1.2), (q[0] * .9, q[1] * .9, 1.95), (q[0] * .45, q[1] * .45, 2.4), (0, 0, 2.55)], .024, 4, 1)
    for z, r in ((.62, .685), (1.25, .69), (1.9, .605)): s(n, KARAT, cincin(r, z), .028, 2, 2, True)
    s(n, KARAT, [(0, .1 * math.sin(A(i / 10)), 2.68 + .13 * math.cos(A(i / 10))) for i in range(10)], .032, 3, 2, True)
    s(n, KAYU2, [(-1.0, -.2, 0), (-1.0, -.2, 3.2), (-.7, -.13, 3.5), (0, 0, 3.55)], .1, 5, 3); s(n, KAYU2, [(-1.0, -.2, 2.5), (-.45, -.1, 3.5)], .06, 2, 2); s(n, BESI, [(0, 0, 3.5), (0, 0, 2.8)], .022, 1, 1)
    for i in range(3): s(n, MERAH, [(-1.0 + .1 * math.sin(A(i / 3)), -.2 + .1 * math.cos(A(i / 3)), 2.1), (-1.0 + .14 * math.sin(A(i / 3)), -.2 + .16 * math.cos(A(i / 3)), 1.5)], [.045, .02], 2, 1)


def papan():
    """Papan wahana yang bisa dirobohkan; titik nol di tengah bawah, lebar 1.9 di sumbu x."""
    n = 'papan'
    for i in range(5): k(n, (MERAH, KREM)[i % 2], (.35, .07, 2.15 + (i % 2) * .08 - abs(i - 2) * .07), (-.72 + i * .36, 0, 1.08), .015, (0, random.uniform(-.02, .02), 0))
    for z in (.5, 1.55): k(n, KAYU2, (1.86, .07, .15), (0, -.065, z), .015)
    k(n, KAYU2, (.13, .06, 1.35), (0, -.12, 1.02), .015, (0, .85, 0)); [b(n, BESI, .025, (x, -.11, z), seg=8) for x in (-.72, 0, .72) for z in (.5, 1.55)]
    p(n, KUNING, [(.3, -.02), (.3, .02)], 5); o = bpy.context.object; o.rotation_euler = (math.pi / 2, 0, 0); o.location = (0, .05, 1.35); pilih(o); bpy.ops.object.transform_apply()


def loker():
    n = 'loker'; k(n, TOSKA, (.92, .74, 2.05), (0, 0, 1.06), .04, seg=3); k(n, BESI2, (.98, .8, .09), (0, 0, .05), .02); k(n, BESI2, (.98, .8, .07), (0, 0, 2.1), .02)
    n = 'pintu'; k(n, W, (.8, .05, 1.86), (.4, 0, .93), .02); k(n, TUA, (.68, .02, 1.72), (.4, .025, .93), .01)
    for i in range(6): k(n, HITAM, (.42, .03, .035), (.4, .035, 1.5 + i * .06), .008)
    k(n, BESI, (.04, .06, .2), (.7, .05, .95), .012); k(n, KUNING, (.24, .012, .2), (.4, .042, 1.28), .004)


def gerbang():
    n = 'gerbang'
    for x in (-2.3, 2.3):
        k(n, KREM, (.95, .95, 3.4), (x, 0, 1.7), .04, seg=3)
        for i in range(6): k(n, MERAH, (.98, .98, .28), (x, 0, .3 + i * .56), .02)
        p(n, MERAH, [(.72, 3.4), (.74, 3.5), (.05, 4.5), (0.01, 4.55)], 16, pos=(x, 0, 0)); b(n, EMAS, .13, (x, 0, 4.6)); [lampu(n, (x + q[0], q[1], 3.5), .05) for q in cincin(.74, 0, 12)]
    k(n, TOSKA, (3.9, .3, .95), (0, 0, 3.55), .08, seg=4); k(n, EMAS, (4.0, .34, .1), (0, 0, 3.05), .03); k(n, EMAS, (4.0, .34, .1), (0, 0, 4.06), .03)
    [lampu(n, (-1.75 + i * .35, y, z), .05) for i in range(11) for y in (.19, -.19) for z in (3.2, 3.9)]
    n = 'daungerbang'  # satu daun, engsel di x=0, lebar 1.8
    for x in (.04, 1.76): s(n, BESI2, [(x, 0, .1), (x, 0, 2.7)], .05)
    for i in range(9): x = .2 + i * .175; s(n, BESI2, [(x, 0, .15), (x, 0, 2.75 + .15 * math.sin(i / 8 * math.pi))], .024, 1, 1); p(n, EMAS, [(.03, 0), (.045, .04), (.005, .16)], 6, pos=(x, 0, 2.75 + .15 * math.sin(i / 8 * math.pi)))
    for z in (.18, 1.1, 2.6): k(n, KARAT, (1.76, .06, .08), (.9, 0, z), .015)
    n = 'saklar'; k(n, BESI2, (.12, .12, 1.2), (0, 0, .6), .02); k(n, KUNING, (.5, .2, .62), (0, 0, 1.35), .04, seg=3); k(n, HITAM, (.38, .02, .3), (0, .105, 1.42), .01); [b(n, w, .035, (x, .11, 1.16), seg=8) for x, w in ((-.12, MERAH), (0, KUNING), (.12, TOSKA))]
    n = 'tuas'; s(n, BESI, [(0, 0, 0), (0, 0, .34)], .025, 1, 2); b(n, MERAH, .06, (0, 0, .37))


def pagar():
    n = 'pagar'  # 4 m
    for x in (-2, 0): k(n, KAYU2, (.16, .16, 2.5), (x, 0, 1.25), .02)
    for i in range(13):
        h = 2.25 + random.uniform(-.22, .15); k(n, (KAYU, KAYU2, KAYU3, KAYU)[random.randrange(4)], (.28, .045, h), (-1.85 + i * .308, .09, h / 2), .012, (0, random.uniform(-.025, .025), 0), 1)
    for z in (.6, 1.8): k(n, KAYU2, (4.0, .07, .13), (0, 0, z), .015)


def dinding():
    """Dinding belakang kios: 1 petak = 2 m. Yang satu lagi ada lubang buat dilompati."""
    for n, bolong in (('dinding', False), ('jendela', True)):
        for x in (-1, 1): k(n, KAYU2, (.17, .24, 2.75), (x, 0, 1.37), .02)
        for i in range(10):
            z = .14 + i * .27
            for y in (.075, -.075):
                w = (W, W, TUA)[random.randrange(3)]
                if bolong and .9 < z < 2.1: [k(n, w, (.36, .045, .255), (x, y, z), .01, seg=1) for x in (-.75, .75)]
                else: k(n, w, (1.96, .045, .255), (0, y, z), .01, (0, random.uniform(-.006, .006), 0), 1)
        k(n, KAYU2, (2.05, .27, .12), (0, 0, 2.79), .02)
        if bolong: k(n, KAYU3, (1.36, .42, .09), (0, 0, .97), .02); k(n, KAYU3, (1.3, .26, .1), (0, 0, 2.2), .02); [k(n, KAYU3, (.1, .26, 1.2), (x, 0, 1.55), .02) for x in (-.6, .6)]
        else: k(n, KREM, (.75, .01, 1.0), (.1, .105, 1.6), .004, (0, .06, 0)); k(n, MERAH, (.62, .012, .3), (.12, .11, 1.8), .004, (0, .06, 0)); b(n, KUNING, .16, (.08, .112, 1.4), (1, .06, 1))


def kios():
    n = 'kios'; k(n, KAYU, (3.0, 1.9, .16), (0, 0, .08), .03)
    for x in (-1.42, 1.42): [k(n, KAYU2, (.12, .12, h), (x, y, h / 2), .02) for y, h in ((.88, 2.5), (-.88, 2.9))]
    for i in range(9): k(n, (W, KREM)[i % 2], (.325, .05, 1.0), (-1.3 + i * .325, .88, .58), .012, seg=1)
    k(n, KAYU3, (3.05, .5, .08), (0, .95, 1.12), .02)
    for i in range(9): k(n, KAYU2, (.32, .05, 2.75), (-1.3 + i * .325, -.88, 1.4), .012, seg=1)
    for x in (-1.42, 1.42): [k(n, KAYU, (.05, .3, 1.0), (x, -.72 + i * .3, .58), .012, seg=1) for i in range(6)]
    for i in range(10):  # atap kain belang, ujungnya bergelombang
        x = -1.53 + i * .34; v, f = [], []
        for j, (y, z) in enumerate(((-1.0, 3.0), (-.3, 2.86), (.5, 2.66), (1.25, 2.42), (1.27, 2.2))):
            v += [(x - .17, y, z), (x, y, z + (.03 if j < 4 else -.09)), (x + .17, y, z)]
            if j: q = j * 3; f += [(q - 3, q - 2, q + 1, q), (q - 2, q - 1, q + 2, q + 1)]
        m = bpy.data.meshes.new('t'); m.from_pydata(v, [], f); o = bpy.data.objects.new('t', m); bpy.context.collection.objects.link(o); so = o.modifiers.new('s', 'SOLIDIFY'); so.thickness = .03; catat(o, n, (W, KREM)[i % 2])
    k(n, W, (2.3, .1, .5), (0, 1.12, 2.95), .06, seg=3); [lampu(n, (-1.05 + i * .3, 1.19, 2.95), .05) for i in range(8)]
    for i in range(6): b(n, (MERAH, KUNING, TOSKA)[i % 3], .14, (-1.1 + i * .42, -.3 + (i % 2) * .15, 1.0 + (i % 2) * .12))
    k(n, KAYU3, (2.7, .35, .06), (0, -.6, 1.75), .015); [b(n, (KUNING, W, TOSKA, MERAH)[i % 4], .13, (-1.05 + i * .35, -.6, 1.92), (1, .9, 1.1)) for i in range(7)]


def tenda():
    n = 'tenda'; g = 24; v, f = [], []; prof = [(3.4, .0), (3.4, 2.5), (3.75, 2.4), (3.3, 2.95), (2.2, 3.5), (1.1, 4.4), (.25, 5.7)]
    for q in range(g):
        for w in (0, 1):
            vv, ff = [], []
            for j, (r, z) in enumerate(prof):
                for e in range(3):
                    a = A((q + (w + e / 2) / 2) / g); rr = r * (1 - (.035 if e == 1 and 2 < j < 6 else 0)); vv.append((math.sin(a) * rr, math.cos(a) * rr, z - (.12 if j == 2 and e != 1 else 0)))
                if j: c = j * 3; ff += [(c - 3, c, c + 1, c - 2), (c - 2, c + 1, c + 2, c - 1)]
            m = bpy.data.meshes.new('t'); m.from_pydata(vv, [], ff); o = bpy.data.objects.new('t', m); bpy.context.collection.objects.link(o); catat(o, n, (W, KREM)[w])
    p(n, EMAS, [(.28, 5.6), (.3, 5.75), (.06, 5.85), (.04, 6.9)], 14); s(n, MERAH, [(0, 0, 6.85), (.4, 0, 6.8), (.85, .05, 6.65)], [.13, .09, .01], 4, 1)
    s(n, EMAS, cincin(3.46, 2.52, 30), .05, 2, 2, True); [lampu(n, (q[0], q[1], 2.36), .06) for q in cincin(3.8, 0, 30)]
    for i in range(10): a = A((i + .5) / 10); s(n, KAYU2, [(math.sin(a) * 3.7, math.cos(a) * 3.7, 2.45), (math.sin(a) * 4.5, math.cos(a) * 4.5, 0)], .018, 1, 1); b(n, KAYU2, .08, (math.sin(a) * 4.5, math.cos(a) * 4.5, .06), seg=8)


def bianglala():
    R = 5.2; n = 'roda'  # poros di titik nol, berputar di bidang y-z
    for x in (-.75, .75):
        s(n, W, tegak(R, x, 32), .085, 2, 2, True); s(n, KREM, tegak(R * .62, x, 24), .05, 2, 2, True); s(n, BESI, tegak(.55, x, 14), .08, 2, 2, True)
        for i in range(12): a = A(i / 12); s(n, (W, KREM)[i % 2], [(x * .6, math.sin(a) * .4, math.cos(a) * .4), (x, math.sin(a) * R, math.cos(a) * R)], .045, 1, 2); c = A((i + .5) / 12); s(n, KREM, [(x, math.sin(a) * R * .62, math.cos(a) * R * .62), (x, math.sin(c) * R, math.cos(c) * R)], .03, 1, 1)
        for i in range(48): a = A(i / 48); lampu(n, (x * 1.13, math.sin(a) * R, math.cos(a) * R), .07)
    for i in range(12): a = A(i / 12); s(n, BESI2, [(-.75, math.sin(a) * R, math.cos(a) * R), (.75, math.sin(a) * R, math.cos(a) * R)], .045, 1, 2)
    s(n, BESI2, [(-1.15, 0, 0), (1.15, 0, 0)], .2, 1, 4); [b(n, KUNING, .32, (x, 0, 0), (.4, 1, 1)) for x in (-1.15, 1.15)]
    n = 'gondola'; p(n, W, [(.1, -1.75), (.42, -1.7), (.62, -1.5), (.68, -1.1), (.7, -1.08), (.68, -1.06), (.6, -1.08), (.55, -1.45)], 18); s(n, KREM, cincin(.69, -1.08, 16), .04, 2, 2, True); s(n, TUA, cincin(.66, -1.38, 16), .03, 2, 1, True)
    for i in range(4): a = A((i + .5) / 4); s(n, BESI, [(math.sin(a) * .62, math.cos(a) * .62, -1.1), (math.sin(a) * .62, math.cos(a) * .62, -.2)], .025, 1, 1)
    p(n, MUDA, [(.82, -.25), (.8, -.2), (.4, .02), (.05, .12)], 18); s(n, BESI2, [(0, 0, .1), (0, 0, -.0)], .06, 1, 2)
    n = 'kakiroda'  # poros setinggi 6.3
    for x in (-1.3, 1.3):
        for y in (-2.6, 2.6): s(n, BESI2, [(x * 1.15, y, 0), (x, 0, 6.35)], [.17, .12], 1, 3); k(n, BATU, (.7, .7, .3), (x * 1.15, y, .12), .05)
        s(n, BESI2, [(x * 1.09, -1.55, 2.5), (x * 1.09, 1.55, 2.5)], .07, 1, 2); s(n, BESI2, [(x * 1.13, -2.1, 1.0), (x * 1.08, 1.4, 2.9)], .045, 1, 2); s(n, BESI2, [(x * 1.13, 2.1, 1.0), (x * 1.08, -1.4, 2.9)], .045, 1, 2); b(n, BESI, .26, (x, 0, 6.35), (.6, 1, 1))
    k(n, KAYU, (2.6, 3.0, .28), (0, 0, .14), .04)


def komidi():
    n = 'komidi'; p(n, MERAH, [(3.0, 0), (3.05, .05), (3.05, .3), (2.95, .36)], 32); p(n, KAYU3, [(2.93, .3), (2.93, .37), (.1, .375)], 32); s(n, EMAS, cincin(3.04, .2, 28), .05, 2, 2, True)
    p(n, KREM, [(.75, .36), (.7, .5), (.62, 1.0), (.62, 2.6), (.85, 2.9)], 16); [k(n, (MERAH, TOSKA)[i % 2], (.24, .03, 1.3), (math.sin(A(i / 8)) * .63, math.cos(A(i / 8)) * .63, 1.75), .01, (0, 0, -A(i / 8))) for i in range(8)]
    for q in range(16):
        vv, ff = [], []
        for j, (r, z) in enumerate(((3.25, 2.95), (3.3, 3.25), (2.4, 3.6), (1.2, 4.05), (.1, 4.8))):
            for e in range(3): a = A((q + e / 2) / 16); vv.append((math.sin(a) * r, math.cos(a) * r, z - (.13 if j == 0 and e == 1 else 0)))
            if j: c = j * 3; ff += [(c - 3, c, c + 1, c - 2), (c - 2, c + 1, c + 2, c - 1)]
        m = bpy.data.meshes.new('t'); m.from_pydata(vv, [], ff); o = bpy.data.objects.new('t', m); bpy.context.collection.objects.link(o); catat(o, n, (W, KREM)[q % 2])
    b(n, EMAS, .2, (0, 0, 4.9)); p(n, KAYU, [(3.2, 3.0), (.6, 3.05)], 24); [lampu(n, (q[0], q[1], 3.08), .065) for q in cincin(3.32, 0, 32)]
    n = 'kuda'
    catat(lebur([bulat(.24, (0, 0, .95), (.8, 1.75, .95)), bulat(.2, (0, .3, 1.02)), selang([(0, .3, 1.0), (0, .47, 1.28), (0, .55, 1.47)], [.17, .125, .1], 4, 4), selang([(0, .52, 1.5), (0, .68, 1.43), (0, .8, 1.34)], [.115, .095, .07], 4, 4)], .028, 5, .4), n, KREM)
    for x, y, t in ((-.11, .33, ((0, .28, .62), (0, .2, .5))), (.11, .33, ((0, .22, .72), (0, .36, .48))), (-.11, -.3, ((0, -.3, .6), (0, -.48, .42))), (.11, -.3, ((0, -.22, .6), (0, -.36, .38)))):
        s(n, KREM, [(x, y, .9), (x, y + t[0][1] * .5, t[0][2]), (x, y + t[1][1] * .7, t[1][2])], [.09, .055, .045], 4, 3); b(n, EMAS, .058, (x, y + t[1][1] * .72, t[1][2] - .02), seg=8)
    for i in range(6): s(n, W, [(0, .5 - i * .06, 1.56 - i * .09), (.0, .36 - i * .055, 1.56 - i * .1), (0, .3 - i * .05, 1.42 - i * .1)], [.045, .05, .008], 3, 2)
    s(n, W, [(0, -.42, 1.05), (0, -.62, 1.0), (0, -.66, .65)], [.05, .08, .01], 4, 2); k(n, W, (.42, .42, .07), (0, 0, 1.17), .03, seg=3); k(n, MERAH, (.24, .34, .12), (0, 0, 1.22), .05, seg=3); s(n, EMAS, [(0, 0, .35), (0, 0, 3.0)], .03, 1, 2); [b(n, HITAM, .02, (x, .64, 1.5), seg=8) for x in (-.085, .085)]; [s(n, KREM, [(x, .5, 1.56), (x * 1.3, .48, 1.68)], [.035, .005], 1, 2) for x in (-.05, .05)]


def kecil():
    n = 'pohon'; c = [(0, 0, -.1), (.08, .05, .9), (-.06, .02, 1.9), (.1, -.08, 2.9), (.02, .05, 4.0), (.15, .1, 5.2)]; s(n, POHON, c, [.3, .21, .18, .14, .09, .01], 5, 3)
    for i in range(5): a = A(i / 5) + .3; s(n, POHON, [(0, 0, .35), (math.sin(a) * .32, math.cos(a) * .32, .1), (math.sin(a) * .7, math.cos(a) * .7, -.05)], [.14, .1, .03], 3, 2)
    for i in range(11):
        a = i * 2.4; z = 1.7 + i * .29; l = 1.5 - i * .07; q = (.03, 0, z); e = (math.sin(a) * l * .55, math.cos(a) * l * .55, z + .35); u = (math.sin(a + .2) * l, math.cos(a + .2) * l, z + .95); s(n, POHON, [q, e, u], [.08, .05, .006], 4, 2)
        for j in (-1, 1): s(n, POHON, [e, (e[0] + math.sin(a + j) * .4, e[1] + math.cos(a + j) * .4, e[2] + .3), (e[0] + math.sin(a + j * .8) * .7, e[1] + math.cos(a + j * .8) * .7, e[2] + .4 + .2 * j)], [.035, .02, .004], 2, 1)
    n = 'drum'; p(n, W, [(.3, 0), (.31, .02), (.3, .05), (.3, .3), (.315, .33), (.3, .36), (.3, .62), (.315, .65), (.3, .68), (.3, .9), (.31, .93), (.28, .94), (.27, .91), (.01, .9)], 22); [b(n, KARAT, .1, (math.sin(a) * .28, math.cos(a) * .28, z), (1, 1, 1.3), 10) for a, z in ((.5, .2), (2.4, .7), (4.1, .45))]
    n = 'peti'; k(n, KAYU3, (.92, .92, .86), (0, 0, .46), .015); [k(n, KAYU, (.98, .98, .11), (0, 0, z), .015) for z in (.07, .87)]; [k(n, KAYU, (.11, .11, .9), (x, y, .46), .015) for x in (-.45, .45) for y in (-.45, .45)]
    for r, q in ((0, (0, .47)), (0, (0, -.47)), (math.pi / 2, (.47, 0)), (math.pi / 2, (-.47, 0))): k(n, KAYU, (1.05, .035, .1), (*q, .47), .01, (0, .72, r) if not r else (.72, 0, math.pi / 2))
    n = 'gerobak'; k(n, W, (1.6, .8, .62), (0, 0, .82), .05, seg=3); k(n, KREM, (1.64, .84, .09), (0, 0, 1.14), .02); [s(n, KAYU2, [(x, y, 1.1), (x, y, 2.2)], .03, 1, 2) for x in (-.72, .72) for y in (-.34, .34)]
    for i in range(6): k(n, (W, KREM)[i % 2], (.31, 1.15, .06), (-.78 + i * .31, 0, 2.25), .02)
    for x in (-.5, .5):
        for y in (-.44, .44): s(n, KAYU2, [(x + math.sin(A(i / 16)) * .3, y, .33 + math.cos(A(i / 16)) * .3) for i in range(16)], .035, 2, 2, True); [s(n, KAYU2, [(x, y, .33), (x + math.sin(A(i / 6)) * .3, y, .33 + math.cos(A(i / 6)) * .3)], .018, 1, 1) for i in range(6)]
    s(n, KAYU, [(.8, -.3, .95), (1.2, -.3, 1.02), (1.2, .3, 1.02), (.8, .3, .95)], .03, 4, 2); [b(n, (PUTIH, KUNING)[i % 2], .09, (-.5 + i * .22, .1 - (i % 2) * .2, 1.24)) for i in range(5)]
    n = 'rumput'
    for i in range(16): a = i * 2.4; r = random.uniform(.02, .24); h = random.uniform(.25, .55); s(n, DAUN if i % 3 else BATU, [(math.sin(a) * r, math.cos(a) * r, 0), (math.sin(a) * r * 1.4, math.cos(a) * r * 1.4, h * .6), (math.sin(a) * (r + .2), math.cos(a) * (r + .2), h)], [.02, .016, .003], 2, 1)
    n = 'batu'; catat(goncang(bulat(.6, (0, 0, .28), (1.2, .95, .72), seg=20)), n, BATU); catat(goncang(bulat(.3, (.62, .3, .12), seg=14)), n, BATU)
    n = 'lubang'; k(n, KAYU2, (1.3, 1.3, .12), (0, 0, .04), .03); k(n, HITAM, (1.04, 1.04, .03), (0, 0, .1), .005); [k(n, KAYU, (.2, 1.02, .05), (-.86 - i * .0 - .3 * math.sin(.5), -.42 + i * .0, .1), .01) for i in range(0)]
    for i in range(5): k(n, KAYU, (.05, .2, .95), (-.68, -.44 + i * .22, .55), .01, (0, -.25, 0))
    [s(n, BESI, [(-.68 - .25 * z * 0, y, z), (-.7, y, z)], .02, 1, 1) for y in (-.35, .35) for z in (.15,)]
    n = 'bangku'; [k(n, KAYU3, (1.7, .13, .05), (0, y, .46), .012) for y in (-.16, 0, .16)]; [k(n, KAYU3, (1.7, .05, .13), (0, -.27, z), .012) for z in (.72, .9)]; [k(n, BESI2, (.07, w, h), (x, y, z), .012) for x in (-.65, .65) for w, h, y, z in ((.45, .06, 0, .41), (.06, .44, .18, .21), (.06, 1.0, -.23, .48))]


def goncang(o):
    for v in o.data.vertices:
        c = v.co; q = math.sin(c.x * 9 + 1) * math.cos(c.y * 8 + 2) + math.sin(c.z * 11 + c.x * 5); v.co = c * (1 + q * .07)
    return o


for f in (genset, tiang, kurungan, papan, loker, gerbang, pagar, dinding, kios, tenda, bianglala, komidi, kecil): f()
JATAH = {'genset': 5200, 'tiang': 420, 'bohlam': 420, 'kurungan': 2300, 'papan': 800, 'loker': 260, 'pintu': 420, 'gerbang': 3400, 'daungerbang': 700, 'saklar': 520, 'tuas': 160, 'pagar': 620, 'dinding': 900, 'jendela': 1000, 'kios': 3800, 'tenda': 3600, 'roda': 7500, 'gondola': 900, 'kakiroda': 900, 'komidi': 3600, 'kuda': 1900, 'pohon': 1900, 'drum': 620, 'peti': 700, 'gerobak': 1700, 'rumput': 260, 'batu': 420, 'lubang': 420, 'bangku': 420}
hasil = simpan('genset-aset.json', PALET, JATAH, jarak=.6)
if len(sys.argv) > 1:
    warnai(hasil, [{'w': '#C7372F', 'tua': '#7E211C', 'muda': '#E58A84'}.get(c, c) for c in PALET])
    t = lambda n, x, y, z=0, r=0: salin(hasil[n], (x, y, z), rot=(0, 0, r))
    t('genset', -3.2, 3.6, 0, .8); t('kurungan', -.4, 3.2, 0, .3); t('papan', 1.8, 3.6, 0, -.2); t('loker', 3.7, 3.4, 0, -.3); t('kios', 6.6, 2, 0, -.4); t('gerobak', -6, 4, 0, .5); t('drum', -4.8, 2.4); t('peti', -7.6, 3.2, 0, .4); t('jendela', -7.5, .5, 0, .2); t('dinding', -5.5, .1, 0, .2)
    t('tenda', -4, -7); t('komidi', 5, -5); t('roda', 0, -13, 6.35, 1.2); t('kakiroda', 0, -13, 0, 1.2); t('gerbang', 13, -6, 0, -.5); t('pohon', -11, -2); t('pohon', 9.5, 0, 0, 2); t('kuda', 8.6, 3.8, 0, .9); t('lubang', 5.4, 5); t('bangku', -9.5, 3, 0, .5); t('batu', -2, 5); t('rumput', -1.2, 5.2); t('tiang', 4.6, 0); t('pagar', -13, -5); t('saklar', 9.7, -.5, 0, -.3)
    for i in range(12): a = math.tau * i / 12; q = Vector((0, math.sin(a) * 5.2, math.cos(a) * 5.2)); t('gondola', -q.y * math.sin(1.2), -13 + q.y * math.cos(1.2), 6.35 + q.z)
    potret(sys.argv[1] + '/aset.png', (0, 17, 5.2), (0, 0, 2.2), (1700, 900), 34)
