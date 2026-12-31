"""Delapan kostum piyama hewan + naga kuning khusus Layali. Jalankan: D:/blender-py/venv/Scripts/python.exe blender/hewan.py [folder-gambar]
Kepala: pusat foto muka di 0,0,0. Badan 'piyama' & 'ekor-*': nol di pinggul. Lengan: nol di pundak. Kaki: nol di pinggul, telapak -.47."""
import math, sys
from pathlib import Path
from alat import *

GAMBAR = Path(sys.argv[1]) if len(sys.argv) > 1 else None
PALET = ['w', 'tua', 'muda', '#FFF8EC', '#2B2D3A', '#FFFFFF', '#FF9A3C', '#FF9DB5', '#F6D3B3', '#FFD23F', '#E8742A', 'dua', '#46639C', '#33497A', '#D9A566', '#F2DDB0', '#EAF76B', '#E8483F', '#FFC93C', '#5A3B28']
W, TUA, MUDA, KREM, HITAM, PUTIH, ORANYE, PINK, KULIT, KUNING, ORANYE2, DUA, DENIM, DENIM2, KARDUS, SELOTIP, LEMON, MERAH, EMAS, COKLAT = range(20)


def tudung(n, bingkai=KREM):
    t = bulat(.355, (0, -.03, .025), (1.03, .98, 1), seg=48); lubang = bulat(.31, (0, .36, -.01), (.93, 1, .95), seg=48); dalam = bulat(.302, (0, 0, .005), seg=48)
    for alat in (dalam, lubang):
        b = t.modifiers.new('x', 'BOOLEAN'); b.operation = 'DIFFERENCE'; b.object = alat; b.solver = 'EXACT'
        bpy.context.view_layer.objects.active = t; bpy.ops.object.modifier_apply(modifier='x')
    catat(lebur([t], .013, 6, .16), n, W)
    for o in (dalam, lubang):
        bpy.data.objects.remove(o)
    ring = []
    for i in range(16):
        a = i / 16 * math.tau; x, z = math.cos(a) * .266, math.sin(a) * .262 - .01
        ring.append((x, math.sqrt(max(0, .35 ** 2 - x * x - z * z)) * .98 - .012, z))
    catat(selang(ring, .036, 3, 4, True), n, bingkai)


def mata(n, x, y, z, r=.036):  # mata kancing mengilap di dahi tudung
    for s in (-1, 1):
        catat(bulat(r, (s * x, y, z), (1, .6, 1.15), (-.7, 0, 0), seg=18), n, HITAM)
        catat(bulat(r * .36, (s * x + r * .3, y + r * .5, z + r * .62), seg=10), n, PUTIH)


def pipi(n, x=.215, y=.225, z=.2):
    for s in (-1, 1):
        catat(bulat(.03, (s * x, y, z), (1.25, .5, .85), (-.6, 0, -s * .7), seg=14), n, PINK)


def kucing():
    n = 'kepala-kucing'; tudung(n)
    for s in (-1, 1):
        catat(lebur([putar([(.125, 0), (.11, .06), (.07, .13), (.022, .19), (.004, .2)], 24, s=(1, .55), p=(0, 0, 0))], .012, 4, .35), n, W)
        o = bagian[n][-1]; o.rotation_euler = (0, s * .42, 0); o.location = (s * .2, -.04, .28); pilih(o); bpy.ops.object.transform_apply(location=True, rotation=True)
        k = putar([(.075, 0), (.062, .05), (.03, .105), (.004, .13)], 18, s=(1, .4)); k.rotation_euler = (0, s * .42, 0); k.location = (s * .205, .018, .3); pilih(k); bpy.ops.object.transform_apply(location=True, rotation=True); catat(k, n, PINK)
        for i in range(2):
            catat(selang([(s * .13, .24, .28 - i * .034), (s * .2, .222, .285 - i * .05), (s * .27, .17, .29 - i * .07)], [.008, .008, .003], 5, 2), n, PUTIH)
    mata(n, .085, .228, .315); catat(bulat(.026, (0, .268, .285), (1.25, .7, .85), seg=14), n, PINK)
    for x in (-.05, 0, .05):
        catat(selang([(x, .1 - abs(x), .372 - abs(x) * .1), (x, .02, .383 - abs(x) * .1), (x, -.09 + abs(x), .375 - abs(x) * .1)], [.006, .014, .005], 5, 2), n, TUA)


def hiu():
    n = 'kepala-hiu'; tudung(n, PUTIH)
    catat(lebur([kotak((.05, .2, .2), (0, -.09, .44), .024, (-.55, 0, 0)), bulat(.09, (0, -.05, .36), (.5, 1.5, .6))], .013, 6, .3), n, W)
    for i in range(9):  # gigi di atas muka
        a = math.radians(38 + i * 13); x, z = math.cos(a) * .235, math.sin(a) * .232 - .01
        g = putar([(.027, 0), (.018, .026), (.003, .052)], 10, s=(1, .5)); g.rotation_euler = (0, math.pi / 2 - a + math.pi, 0); g.location = (x, .262, z + .012); pilih(g); bpy.ops.object.transform_apply(location=True, rotation=True); catat(g, n, PUTIH)
    mata(n, .15, .175, .315, .04)
    for s in (-1, 1):
        for i in range(3):
            catat(selang([(s * .338, -.03 - i * .055, .06), (s * (.352 - i * .012), -.03 - i * .055, .01), (s * .335, -.03 - i * .055, -.05)], [.005, .011, .005], 5, 2), n, TUA)


def katak():
    n = 'kepala-katak'; tudung(n)
    for s in (-1, 1):
        catat(lebur([bulat(.112, (s * .17, .06, .355), (1, .95, 1)), bulat(.1, (s * .16, .03, .28), (1.1, 1.1, .8))], .012, 6, .3), n, W)
        catat(bulat(.086, (s * .178, .108, .378), (1, .75, 1), seg=24), n, PUTIH)
        catat(bulat(.052, (s * .172, .152, .388), (1, .6, 1.1), seg=18), n, HITAM); catat(bulat(.017, (s * .172 + .018, .182, .408), seg=10), n, PUTIH)
        catat(bulat(.009, (s * .022, .27, .292), seg=8), n, TUA)
    pipi(n, .2, .222, .235)


def bebek():
    n = 'kepala-bebek'; tudung(n)
    catat(lebur([bulat(.12, (0, .315, .262), (1.12, 1.15, .28), (.1, 0, 0)), bulat(.08, (0, .27, .285), (1.2, 1, .5))], .01, 5, .35), n, ORANYE)
    catat(selang([(-.105, .335, .258), (0, .435, .243), (.105, .335, .258)], [.007, .009, .007], 8, 2), n, ORANYE2)
    for s in (-1, 1):
        catat(bulat(.009, (s * .03, .33, .3), seg=8), n, ORANYE2)
    mata(n, .125, .205, .325, .038)
    for x, k, t in ((0, 0, .16), (-.03, -.5, .12), (.03, .5, .12)):
        catat(selang([(x * .4, -.02, .36), (x + k * .03, -.03, .36 + t * .6), (x + k * .12, -.075, .36 + t)], [.028, .026, .006], 6, 3), n, W)
    pipi(n, .22, .2, .23)


def dino():
    n = 'kepala-dino'; tudung(n)
    for i in range(6):
        a = 1.25 + i * .37; r = .335; g = putar([(.072, 0), (.056, .045), (.028, .1), (.004, .13)], 14, s=(.42, 1)); g.rotation_euler = (a - math.pi / 2, 0, 0); g.location = (0, -.03 + math.cos(a) * r, .025 + math.sin(a) * r); g.scale = (1, 1, 1.1 - abs(i - 2) * .12); pilih(g); bpy.ops.object.transform_apply(location=True, rotation=True, scale=True)
        catat(lebur([g], .009, 3, .4), n, KUNING)
    for s in (-1, 1):
        catat(lebur([putar([(.045, 0), (.038, .04), (.016, .085), (.004, .095)], 16)], .009, 2, .5), n, KREM)
        o = bagian[n][-1]; o.rotation_euler = (-.5, s * .35, 0); o.location = (s * .165, .11, .29); pilih(o); bpy.ops.object.transform_apply(location=True, rotation=True)
        for p in ((.3, -.12, .16, .04), (.24, -.2, .24, .032), (.33, -.1, .03, .028)):
            catat(bulat(p[3], (s * p[0], p[1], p[2]), (.6, 1, 1), (0, 0, s * .5), seg=12), n, TUA)
        catat(bulat(.011, (s * .032, .276, .286), seg=8), n, TUA)
    mata(n, .115, .215, .32, .04)


def kelinci():
    n = 'kepala-kelinci'; tudung(n)
    for s in (-1, 1):  # satu kuping tegak, satu terlipat
        jalur = [(s * .11, -.04, .3), (s * .135, -.05, .45), (s * .15, -.055, .58), (s * .15, -.05, .66)] if s < 0 else [(.11, -.04, .3), (.14, -.04, .45), (.2, -.01, .545), (.285, .05, .5), (.32, .09, .41)]
        jari = [.05, .074, .072, .032] if s < 0 else [.05, .072, .07, .066, .03]
        catat(lebur([selang(jalur, jari, 8, 5)], .012, 5, .3), n, W)
        catat(selang([(x + (0 if s < 0 else .012 * i), y + .05 - (0 if s < 0 else i * .001), z + (0 if s < 0 else .016 * i * (i < 3))) for i, (x, y, z) in enumerate(jalur[1:-1] if s < 0 else jalur[1:4])], [.04, .04] if s < 0 else [.036, .04, .034], 6, 4), n, PINK)
    mata(n, .09, .225, .318); pipi(n, .175, .23, .26); catat(bulat(.024, (0, .27, .287), (1.2, .7, .85), seg=14), n, PINK)


def koala():
    n = 'kepala-koala'; tudung(n)
    for s in (-1, 1):
        catat(lebur([bulat(.15, (s * .315, -.04, .2), (1, .5, 1))] + [bulat(.05, (s * (.315 + math.cos(a) * .115), -.035, .2 + math.sin(a) * .115)) for a in [(-1.2 + i * .5) if s > 0 else math.pi - (-1.2 + i * .5) for i in range(7)]], .015, 4, .3), n, W)
        catat(bulat(.098, (s * .325, .022, .2), (1, .4, 1), seg=20), n, PUTIH)
    catat(bulat(.052, (0, .262, .305), (.85, .75, 1.25), (-.5, 0, 0), seg=20), n, HITAM); catat(bulat(.014, (.014, .295, .34), seg=8), n, PUTIH)
    mata(n, .12, .212, .322, .033)


def beruang():
    n = 'kepala-beruang'; tudung(n)
    for s in (-1, 1):
        catat(lebur([bulat(.108, (s * .222, -.03, .3), (1, .6, 1), (0, s * .45, 0))], .013, 3, .4), n, W); catat(bulat(.07, (s * .226, .022, .304), (1, .4, 1), (0, s * .45, 0), seg=20), n, MUDA)
    catat(lebur([bulat(.068, (0, .235, .29), (1.25, .7, .8), (-.5, 0, 0))], .01, 3, .4), n, KREM); catat(bulat(.027, (0, .285, .312), (1.25, .7, .9), seg=14), n, HITAM)
    mata(n, .115, .215, .33, .033)


def naga():  # khusus Layali: naga kuning gembul, tanduk mungil, sirip pipi, pipi merah
    n = 'kepala-naga'; tudung(n)
    for s in (-1, 1):
        catat(lebur([selang([(s * .13, -.03, .33), (s * .165, -.045, .41), (s * .16, -.03, .475)], [.044, .037, .018], 8, 4)], .009, 3, .45), n, ORANYE)
        catat(lebur([selang([(s * .31, -.05, .14 + i * .062), (s * (.4 + (i == 1) * .035), -.075, .15 + i * .085)], [.04, .016], 6, 3) for i in range(3)], .011, 5, .4), n, ORANYE)
        catat(bulat(.066, (s * .125, .212, .318), (1, .6, 1.12), (-.6, 0, 0), seg=26), n, PUTIH)
        catat(bulat(.045, (s * .118, .246, .33), (1, .55, 1.15), (-.6, 0, 0), seg=22), n, HITAM)
        catat(bulat(.016, (s * .118 + .014, .268, .356), seg=10), n, PUTIH); catat(bulat(.008, (s * .118 - .014, .274, .328), seg=8), n, PUTIH)
        catat(bulat(.0095, (s * .022, .283, .287), seg=8), n, ORANYE2)
        catat(bulat(.042, (s * .225, .212, .215), (1.25, .5, .85), (-.6, 0, -s * .7), seg=16), n, PINK)
    for i in range(4):
        a = 1.5 + i * .42; catat(bulat(.05 - i * .005, (0, -.03 + math.cos(a) * .345, .025 + math.sin(a) * .345), (.55, 1, 1), seg=16), n, ORANYE)


def badan():
    n = 'piyama'  # gembul, perut buncit, titik nol pinggul
    catat(lebur([putar([(.02, -.12), (.17, -.115), (.262, -.05), (.305, .06), (.31, .17), (.28, .29), (.225, .39), (.16, .47), (.1, .52)], s=(1, .92)), bulat(.115, (.185, 0, .37)), bulat(.115, (-.185, 0, .37)), bulat(.24, (0, .07, .12), (1.1, 1, 1))], .017, 12, .3), n, W)
    a = bulat(.235, (0, .115, .13), (1, .97, 1.08), seg=40); catat(lebur([a], .016, 3, .3), n, KREM)
    for i, z in enumerate((.36, .27)):
        catat(bulat(.021, (0, .247 + i * .045, z + .035), (1, .6, 1), seg=14), n, TUA)
    catat(selang([(math.cos(a) * .15, math.sin(a) * .14 + .01, .475 - math.sin(a) * .02) for a in [i / 10 * math.tau for i in range(10)]], .05, 4, 4, True), n, W)


def anggota():
    n = 'lengan'
    catat(lebur([selang([(0, 0, .01), (.012, 0, -.09), (.016, .004, -.19), (.012, .01, -.27)], [.09, .102, .1, .09], 8, 5), bulat(.095, (0, 0, 0)), bulat(.098, (.012, .012, -.33), (.95, 1.05, 1))], .013, 7, .3), n, W)
    for x, y, r in ((.012, .098, .036), (-.036, .092, .017), (.012, .1, .018), (.06, .092, .017)):
        if r: catat(bulat(r, (x, y + .008, -.345 + (.045 if r < .02 else 0)), (1, .5, 1), seg=14), n, PINK)
    n = 'kaki'
    catat(lebur([selang([(0, 0, 0), (0, .002, -.12), (0, 0, -.25)], [.118, .122, .108], 8, 5), bulat(.115, (0, .0, -.36), (1, 1, .95)), bulat(.118, (0, .075, -.395), (1.08, 1.2, .64))], .013, 8, .28), n, W)
    s = kotak((.225, .34, .035), (0, .045, -.4535), .016)
    for v in s.data.vertices:
        t = (v.co.y - .045) / .17; v.co.x *= math.sqrt(max(.1, 1 - .7 * abs(t) ** 2.6))
    catat(s, n, KREM)
    for x in (-.058, 0, .058):
        catat(bulat(.036, (x, .188 - abs(x) * .45, -.405), (1, .85, .9), seg=14), n, KREM)


def cakar():  # pusat di telapak, jari ke depan
    catat(lebur([bulat(.098, (0, .01, 0), (.98, 1.1, .92))] + [bulat(.036, (x, .098 - abs(x) * .35, .004)) for x in (-.052, 0, .052)], .011, 4, .35), 'cakar', W)
    for x, y, r in ((0, .0, .042), (-.05, .06, .019), (0, .076, .019), (.05, .06, .019)):
        catat(bulat(r, (x, y, -.086 + y * .22), (1.1, 1, .45), seg=12), 'cakar', PINK)


def ekor():
    catat(lebur([selang([(0, -.22, .02), (.02, -.36, .02), (.06, -.44, .14), (.03, -.45, .28), (-.04, -.44, .34)], [.05, .048, .046, .05, .036], 8, 4)], .012, 4, .3), 'ekor-kucing', W); catat(bulat(.055, (-.045, -.44, .345), seg=16), 'ekor-kucing', KREM)
    catat(lebur([selang([(0, -.2, .03), (0, -.36, .02), (0, -.46, .05)], [.12, .06, .035], 6, 4), kotak((.045, .1, .22), (0, -.49, .13), .02, (.35, 0, 0)), kotak((.045, .09, .13), (0, -.48, -.02), .02, (-.5, 0, 0))], .013, 6, .3), 'ekor-hiu', W); catat(lebur([kotak((.05, .16, .16), (0, -.27, .33), .022, (-.6, 0, 0))], .012, 4, .4), 'ekor-hiu', W)
    catat(bulat(.05, (0, -.29, .02), (1, .8, .8), seg=14), 'ekor-katak', W)
    catat(lebur([bulat(.11, (0, -.29, .06), (1.1, 1, .7), (-.6, 0, 0)), selang([(0, -.3, .06), (0, -.4, .13), (0, -.43, .2)], [.07, .05, .015], 6, 4)], .012, 5, .3), 'ekor-bebek', W)
    catat(lebur([selang([(0, -.18, 0), (0, -.34, -.03), (0, -.47, 0), (0, -.55, .08)], [.16, .1, .06, .02], 8, 5)], .014, 5, .3), 'ekor-dino', W)
    for i, (y, z, k) in enumerate(((-.27, .4, 1), (-.31, .27, 1.1), (-.35, .14, 1), (-.43, .08, .7))):
        g = putar([(.07 * k, 0), (.05 * k, .05 * k), (.004, .12 * k)], 14, s=(.42, 1)); g.rotation_euler = (1.15 - i * .2, 0, 0); g.location = (0, y + .03, z); pilih(g); bpy.ops.object.transform_apply(location=True, rotation=True); catat(lebur([g], .009, 3, .4), 'ekor-dino', KUNING)
    n = 'ekor-naga'
    catat(lebur([selang([(0, -.18, .02), (0, -.35, -.02), (0, -.48, .03), (0, -.53, .13)], [.16, .115, .075, .035], 8, 5)], .013, 5, .3), n, W)
    catat(lebur([bulat(.062, (0, -.535, .17), (.6, 1, 1.25))], .01, 3, .5), n, ORANYE)
    for i, (y, z) in enumerate(((-.3, .31), (-.33, .2), (-.42, .1))):
        catat(bulat(.046 - i * .005, (0, y + .015, z), (.55, 1, 1), seg=14), n, ORANYE)
    for s in (-1, 1):  # sayap mungil
        catat(lebur([selang([(s * .09, -.25, .3), (s * .2, -.33, .42), (s * .31, -.36, .44)], [.035, .03, .014], 6, 4)] + [selang([(s * .1, -.26, .28), (s * (.2 + i * .05), -.34, .33 - (1 - i) * .035), (s * (.24 + i * .06), -.355, .27 + i * .055)], [.03, .034, .016], 6, 3) for i in range(2)], .011, 5, .4), n, ORANYE)
    catat(lebur([bulat(.1, (0, -.31, .04))] + [bulat(.05, (math.cos(a) * .07, -.33, .04 + math.sin(a) * .07)) for a in [i / 6 * math.tau for i in range(6)]], .013, 3, .35), 'ekor-kelinci', PUTIH)
    catat(bulat(.055, (0, -.29, .03), seg=16), 'ekor-koala', W); catat(bulat(.075, (0, -.3, .04), seg=18), 'ekor-beruang', W)


def gembul():
    return lebur([putar([(.02, -.12), (.17, -.115), (.262, -.05), (.305, .06), (.31, .17), (.28, .29), (.225, .39), (.16, .47), (.1, .52)], s=(1, .92)), bulat(.115, (.185, 0, .37)), bulat(.115, (-.185, 0, .37)), bulat(.24, (0, .07, .12), (1.1, 1, 1))], .015, 12, .5)


def muka(o, x, z, s=1, luar=.0):
    ok, p, _, _ = o.ray_cast((x, s, z), (0, -s, 0)); return (x, (p.y if ok else 0) + luar * s, z)


def atas(o, x, y, luar=.0):
    ok, p, _, _ = o.ray_cast((x, y, 2), (0, 0, -1)); return (x, y, (p.z if ok else .4) + luar)


def pita(n, x, y, z, k, w, rot=0):  # pita kupu-kupu
    c, s = math.cos(rot), math.sin(rot)
    for m in (-1, 1):
        catat(lebur([bulat(.036 * k, (x + m * .03 * k, y, z)), bulat(.05 * k, (x + m * .068 * k, y, z + .006 * k), (.8, .5, 1)), bulat(.02 * k, (x + m * .1 * k, y, z + .036 * k)), bulat(.02 * k, (x + m * .1 * k, y, z - .026 * k))], .008 * k, 3, .45), n, w)
        catat(selang([(x + m * .012 * k, y, z - .01 * k), (x + m * .04 * k, y + .004, z - .07 * k), (x + m * .06 * k, y, z - .105 * k)], [.018 * k, .02 * k, .012 * k], 5, 3), n, w)
    catat(bulat(.027 * k, (x, y + .014 * k, z), (1, .8, 1.1), seg=14), n, w)


def bajukapal():  # cuma pita besar di leher, sisanya badan hewannya sendiri
    pita('bajukapal', 0, .235, .4, 1.35, DUA)


def bajukurir():  # cuma ransel kardus yang senyum
    n = 'bajukurir'; b = gembul(); K = (0, -.39, .29)
    catat(kotak((.4, .25, .34), K, .045, seg=5), n, KARDUS); catat(kotak((.07, .258, .348), K, .02), n, SELOTIP)
    for s in (-1, 1):
        catat(bulat(.032, (s * .095, -.514, .32), (1, .35, 1.2), seg=18), n, HITAM); catat(bulat(.011, (s * .095 - .009, -.527, .335), seg=8), n, PUTIH)
        catat(bulat(.028, (s * .145, -.514, .262), (1.2, .3, .75), seg=14), n, PINK)
        catat(selang([(s * .14, -.27, .42), atas(b, s * .17, -.06, .012), muka(b, s * .19, .33, 1, .012), muka(b, s * .23, .2, 1, .008), (s * .27, -.12, .16), (s * .17, -.28, .16)], .018, 6, 3), n, KARDUS)
    catat(selang([(-.04, -.517, .28), (-.018, -.521, .26), (.018, -.521, .26), (.04, -.517, .28)], .0095, 5, 2), n, HITAM)
    bpy.data.objects.remove(b)


def anggotabaju():
    catat(lebur([selang([(0, 0, .02), (0, 0, -.08), (0, 0, -.16), (0, 0, -.225)], [.098, .102, .094, .084], 8, 5), bulat(.1, (0, 0, 0))], .012, 5, .3), 'atas', W)
    n = 'bawah'
    catat(lebur([selang([(0, 0, .02), (0, 0, -.06), (0, 0, -.14)], [.082, .088, .086], 8, 5), bulat(.1, (0, 0, -.2), (1, 1.05, 1.05))] + [bulat(.036, (.004, y, -.282 + abs(y) * .3)) for y in (-.052, 0, .052)], .012, 6, .3), n, W)
    for y, z, r in ((0, -.205, .036), (-.05, -.258, .017), (0, -.275, .017), (.05, -.258, .017)):
        for m in (-1, 1): catat(bulat(r, (m * .09, y, z), (.45, 1, 1), seg=12), n, PINK)
    catat(lebur([selang([(0, 0, .02), (0, 0, -.08), (0, 0, -.22)], [.12, .124, .112], 8, 5)], .013, 4, .3), 'paha', W)
    n = 'betis'
    catat(lebur([selang([(0, 0, .03), (0, 0, -.1), (0, 0, -.19)], [.112, .11, .104], 6, 5), bulat(.112, (0, 0, -.2), (1, 1, .7)), bulat(.115, (0, .072, -.222), (1.08, 1.2, .6))], .013, 8, .3), n, W)
    for x in (-.056, 0, .056):
        catat(bulat(.034, (x, .18 - abs(x) * .45, -.222), (1, .85, .9), seg=14), n, KREM)


HEWAN = [kucing, hiu, katak, bebek, dino, kelinci, koala, beruang, naga]
for f in HEWAN + [badan, anggota, cakar, ekor, bajukapal, bajukurir, anggotabaju]:
    f()
jatah = {'bajukapal': 900, 'bajukurir': 1900, 'atas': 340, 'bawah': 700, 'paha': 420, 'betis': 900, 'piyama': 2400, 'lengan': 620, 'kaki': 900, 'cakar': 420}
for f in HEWAN:
    jatah['kepala-' + f.__name__] = 2500; jatah['ekor-' + f.__name__] = 420
jatah['ekor-dino'] = 700; jatah['ekor-naga'] = 1000; jatah['kepala-naga'] = 3000
hasil = simpan('hewan.json', PALET, jatah)

if GAMBAR:
    H = {**hasil}; warna = ['#F2734E', '#3E8FD6', '#35A66F', '#F2B53C', '#9466D4', '#EC6A9C', '#2FB3B0', '#8C6A4A', '#FFD02E']
    import colorsys
    for i, f in enumerate(HEWAN):
        w = warna[i]; c = [int(w[j:j + 2], 16) for j in (1, 3, 5)]; hx = lambda q: '#' + ''.join('%02X' % int(min(255, v)) for v in q)
        nm = f.__name__; salinan = {k: hasil[k].copy() for k in ('kepala-' + nm, 'ekor-' + nm, 'piyama', 'lengan', 'kaki')}
        for k, o in salinan.items():
            o.data = o.data.copy(); bpy.context.collection.objects.link(o)
        warnai(salinan, [w, hx([v * .8 for v in c]), hx([v + (255 - v) * .55 for v in c])] + ['#FFF8EC' if p == 'dua' else p for p in PALET[3:]])
        x = (i - 4) * 1.02; P = .47; K = 1.2
        for sisi, dy, putaran in ((1, 0, 0), (-1, -3.2, math.pi)):
            g = lambda px, py, pz: (x + px * sisi, dy + py * sisi, pz)
            salin(salinan['piyama'], g(0, 0, P), rot=(0, 0, putaran)); salin(salinan['ekor-' + nm], g(0, 0, P), rot=(0, 0, putaran)); salin(salinan['kepala-' + nm], g(0, 0, P + .54 + .272 * K), (K,) * 3, (0, 0, putaran))
            for s in (-1, 1):
                salin(salinan['kaki'], g(s * .135, 0, P), (s, 1, 1), (0, 0, putaran)); salin(salinan['lengan'], g(s * .28, 0, P + .4), (s, 1, 1), (0, -.38 * s, putaran))
    if len(sys.argv) > 2:
        for o in list(bpy.data.objects):
            if o.type == 'MESH' and o not in hasil.values(): o.hide_render = True
        for x, w, d, nm, bj in ((-1.1, '#F5B700', '#3E63DD', 'bebek', 'bajukapal'), (0, '#F0567A', '#FFC93C', 'kelinci', 'bajukurir')):
            for dy, pt in ((0, 0), (-3, math.pi)):
                q = {}
                for k in ('kepala-' + nm, 'piyama', bj, 'atas', 'bawah', 'paha', 'betis', 'ekor-' + nm):
                    q[k] = hasil[k].copy(); q[k].data = q[k].data.copy(); bpy.context.collection.objects.link(q[k])
                c = [int(w[j:j + 2], 16) for j in (1, 3, 5)]; warnai(q, [w, '#' + ''.join('%02X' % int(v * .7) for v in c), w] + [d if p == 'dua' else p for p in PALET[3:]])
                m = -1 if pt else 1; X = x if not pt else x + 2.6; P = .55; r = (0, 0, pt); g = lambda a, b, z: (X + a * m, dy * 0 + b * m, z)
                salin(q['piyama'], g(0, 0, P), rot=r); salin(q[bj], g(0, 0, P), rot=r); salin(q['kepala-' + nm], g(0, .01, P + .85), (1.15,) * 3, r); salin(q['ekor-' + nm], g(0, 0, P), (1, 1, .45 if bj == 'bajukurir' else 1), r)
                for s in (-1, 1):
                    salin(q['paha'], g(s * .125, 0, P - .03), rot=r); salin(q['betis'], g(s * .125, 0, P - .26), rot=r); salin(q['atas'], g(s * .27, 0, P + .37), rot=(0, -.25 * s * m, 0) if not pt else (0, -.25 * s, pt)); salin(q['bawah'], g(s * .32, 0, P + .16), rot=r)
        for o in hasil.values(): o.hide_render = True
        potret(GAMBAR / 'baju.png', (.8, 8.5, 1.9), (.75, 0, .85), (1300, 560), 55); sys.exit()
    for o in hasil.values(): o.hide_render = True
    potret(GAMBAR / 'hewan-depan.png', (0, 12.2, 1.7), (0, 0, .85), (1500, 430), 50); potret(GAMBAR / 'hewan-belakang.png', (.0, 7.9, 1.9), (0, -3.2, .85), (1500, 430), 50)
