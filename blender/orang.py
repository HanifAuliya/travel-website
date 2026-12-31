"""Orang-orang di game kantor (umpet, arena, bos, dapur, pindahan), Kapal Hantu, dan Kurir Angker.
Jalankan: D:/blender-py/venv/Scripts/python.exe blender/orang.py [folder-gambar]"""
import math, sys
from pathlib import Path
from alat import *

GAMBAR = Path(sys.argv[1]) if len(sys.argv) > 1 else None
# 0..3 diisi game: warna pemain, versi tua, versi muda, warna kedua
PALET = ['w', 'tua', 'muda', 'dua', '#FFF8EC', '#343949', '#F2C29B', '#FFC93C', '#E8483F', '#34384F', '#22253A', '#4A3428', '#F3F5F8', '#C08A4E', '#E8CF9C', '#F2F7C8', '#5C3B24', '#3A4058', '#3A2618', '#1E130B', '#C9A227', '#A5713B', '#FFF3C4', '#6B4A36']
W, TUA, MUDA, DUA, KREM, GELAP, KULIT, EMAS, MERAH, JAS, JAS2, RAMBUT, PUTIH, KARDUS, SELOTIP, LEMON, KAYU, CELANA, BOT, SOL, KUNINGAN, KARDUS2, LAMPU, RAMBUT2 = range(24)


def lingkar(rx, ry, z, r, n=12, miring=0, res=4, kel=4, dy=0):
    return selang([(math.cos(a) * rx, math.sin(a) * ry + dy, z + math.sin(a) * miring) for a in [i / n * math.tau for i in range(n)]], r, res, kel, True)


# ================================================================== badan gembul (telapak di 0, puncak kerah .98)
def torso(n, w, ws, celana):
    f = lambda pr: [(r, .3 + z * 1.16) for r, z in pr]
    catat(lebur([putar(f([(.02, .02), (.21, .015), (.262, .06), (.278, .15), (.268, .27), (.24, .38), (.2, .47), (.15, .53), (.1, .56)]), s=(1, .88)),
                 bulat(.12, (.185, 0, .76)), bulat(.12, (-.185, 0, .76)), bulat(.18, (0, .05, .52), (1.25, 1.12, 1.05))], .017, 12, .3), n, w)
    catat(putar(f([(.2, .0), (.264, .008), (.281, .035), (.281, .07), (.264, .095), (.2, .1)]), s=(1, .88)), n, ws)
    catat(lebur([bulat(.235, (0, 0, .29), (1.05, .92, .58)), bulat(.135, (.115, 0, .22), (1, 1.05, .85)), bulat(.135, (-.115, 0, .22), (1, 1.05, .85))], .018, 8, .3), n, celana)


def gembul():
    n = 'gembul'; torso(n, W, TUA, GELAP)
    d = lambda z: .262 - max(0, z - .58) ** 2 * 1.5 - max(0, .43 - z) * .25
    catat(selang([(0, d(z), z) for z in (.42, .5, .58, .66, .74, .82)], .013, 4, 2), n, KREM)
    catat(kotak((.036, .018, .052), (0, d(.8) + .015, .79), .008), n, EMAS)
    for s in (-1, 1):
        catat(selang([(s * .085, .252, .53), (s * .13, .236, .485), (s * .172, .205, .455)], [.012, .014, .012], 5, 2), n, TUA)
        catat(selang([(s * .06, .18, .87), (s * .07, .235, .81), (s * .064, .25, .73)], .011, 6, 2), n, PUTIH)
        catat(bulat(.019, (s * .064, .253, .712), (1, 1, 1.3), seg=12), n, EMAS)
    catat(lingkar(.17, .155, .9, .066, 10, -.018), n, KREM)


def koki():
    n = 'koki'; torso(n, W, TUA, GELAP)
    # celemek melengkung ikut perut
    a = putar([(.284, .24), (.298, .27), (.303, .42), (.297, .56), (.282, .67), (.262, .72), (.25, .72), (.2, .6), (.2, .3)], 48, s=(1, .92))
    b = a.modifiers.new('x', 'BOOLEAN'); b.operation = 'INTERSECT'; b.solver = 'EXACT'; alat = kotak((.36, .5, .7), (0, .27, .5), .07); b.object = alat
    bpy.context.view_layer.objects.active = a; bpy.ops.object.modifier_apply(modifier='x'); bpy.data.objects.remove(alat)
    catat(lebur([a], .011, 5, .22), n, PUTIH)
    catat(selang([(-.1, .3, .47), (-.095, .3, .385), (0, .312, .365), (.095, .3, .385), (.1, .3, .47)], .012, 6, 2), n, W)
    catat(selang([(-.1, .3, .47), (0, .313, .468), (.1, .3, .47)], .013, 5, 2), n, W)
    catat(lingkar(.291, .266, .5, .014, 12), n, PUTIH)
    for s in (-1, 1):
        catat(selang([(s * .155, .2, .7), (s * .15, .16, .82), (s * .13, .06, .9)], .017, 6, 2), n, PUTIH)
    # syal diikat di depan
    catat(lingkar(.165, .15, .885, .058, 10, -.018), n, MUDA)
    catat(bulat(.042, (0, .212, .845), seg=16), n, MUDA)
    for s in (-1, 1):
        catat(selang([(0, .215, .84), (s * .04, .243, .79), (s * .062, .25, .735)], [.018, .03, .008], 6, 3), n, MUDA)


def jasbos():
    n = 'jasbos'; torso(n, JAS, JAS, JAS2)
    d = lambda z: .268 - max(0, z - .58) ** 2 * 1.4
    # kemeja, kerah lancip, dasi
    catat(lebur([kotak((.17, .05, .34), (0, .222, .72), .02), kotak((.1, .05, .2), (0, .237, .58), .02)], .012, 5, .25), n, PUTIH)
    catat(lebur([kotak((.062, .03, .055), (0, .238, .845), .012), kotak((.075, .026, .22), (0, .262, .7), .012), kotak((.055, .026, .055), (0, .266, .575), .01, (0, .785, 0))], .009, 3, .3), n, MERAH)
    for s in (-1, 1):
        catat(selang([(s * .085, .185, .885), (s * .125, .235, .78), (s * .09, .264, .65), (s * .025, .277, .535)], [.024, .044, .036, .014], 8, 3), n, JAS2)
        catat(selang([(0, .2, .888), (s * .06, .222, .855), (s * .105, .2, .815)], [.014, .028, .008], 5, 3), n, PUTIH)
        catat(kotak((.1, .02, .022), (s * .165, .222, .5), .009, (0, 0, -s * .55)), n, JAS2)
    for z in (.5, .43):
        catat(bulat(.019, (0, d(z) + .004, z), (1, .6, 1), seg=14), n, EMAS)
    catat(lebur([kotak((.07, .03, .05), (-.15, .232, .7), .01, (0, .15, .5))], .008, 2, .4), n, MERAH)
    catat(lingkar(.155, .14, .888, .042, 10, -.018), n, PUTIH)


def sepatu():
    n = 'sepatu'  # telapak di 0; kaki celana naik sampai ke dalam badan
    catat(lebur([selang([(0, 0, .3), (0, 0, .2), (0, 0, .13)], [.088, .094, .092], 6, 5)], .013, 4, .3), n, GELAP)
    catat(putar([(.05, .102), (.09, .104), (.102, .12), (.102, .14), (.09, .154), (.05, .156)], 24), n, KREM)
    catat(lebur([bulat(.093, (0, -.02, .085), (1, 1, .8)), bulat(.098, (0, .08, .066), (1, 1.2, .62))], .012, 6, .3), n, W)
    catat(lebur([bulat(.09, (0, .137, .052), (1, .8, .52))], .012, 3, .35), n, PUTIH)
    s = kotak((.198, .345, .045), (0, .043, .022), .02)
    for v in s.data.vertices:
        t = (v.co.y - .043) / .1725; v.co.x *= math.sqrt(max(.12, 1 - .62 * abs(t) ** 3))
    catat(s, n, KREM)
    for i in range(2):
        catat(selang([(-.045, .06 + i * .034, .122 - i * .02), (0, .066 + i * .034, .133 - i * .02), (.045, .06 + i * .034, .122 - i * .02)], .01, 5, 2), n, KREM)


def sarung(n='sarung', w=GELAP):  # pusat di telapak, jari ke depan; cermin x untuk kiri
    catat(lebur([bulat(.082, (0, .01, 0), (.88, 1.08, .92)), bulat(.036, (-.066, .03, .018), (1.1, 1.35, .95), (0, 0, .6))], .01, 5, .35), n, w)


def tangankulit():
    n = 'tangan'
    catat(lebur([bulat(.07, (0, .0, 0), (.95, 1, .8))] + [selang([(x, .035, 0), (x * 1.12, .088 - abs(x) * .25, -.012), (x * 1.08, .108 - abs(x) * .3, -.03)], [.022, .021, .018], 5, 3) for x in (-.044, -.015, .015, .044)] + [selang([(-.05, 0, .01), (-.088, .035, .008), (-.092, .065, -.004)], [.023, .021, .018], 5, 3)], .0085, 4, .3), n, KULIT)


def lenganjaket():  # dari pundak (0) menggantung ke bawah sepanjang .3, dipanjang-pendekkan di game
    catat(lebur([selang([(0, 0, .02), (0, 0, -.1), (0, 0, -.2), (0, 0, -.275)], [.082, .088, .08, .072], 8, 5), bulat(.084, (0, 0, .0))], .013, 6, .3), 'lengan', W)
    catat(putar([(.04, -.302), (.066, -.299), (.076, -.284), (.075, -.262), (.064, -.25), (.04, -.248)], 22), 'lengan', DUA)


# ================================================================== tudung beruang yang selalu menghadap kamera (muka foto r .3 di pusat 0,0,0)
def tudung(n, kuping):
    t = bulat(.345, (0, -.022, .028), (1, .98, 1.0), seg=48); lubang = bulat(.31, (0, .36, 0), (.93, 1, .97), seg=48); dalam = bulat(.3, (0, 0, .008), seg=48)
    for alat in (dalam, lubang):
        b = t.modifiers.new('x', 'BOOLEAN'); b.operation = 'DIFFERENCE'; b.object = alat; b.solver = 'EXACT'
        bpy.context.view_layer.objects.active = t; bpy.ops.object.modifier_apply(modifier='x')
    catat(lebur([t], .013, 6, .14), n, W)
    for o in (dalam, lubang):
        bpy.data.objects.remove(o)
    ring = []
    for i in range(16):
        a = i / 16 * math.tau; x, z = math.cos(a) * .264, math.sin(a) * .27
        ring.append((x, math.sqrt(max(0, .345 ** 2 - x * x - z * z)) * .98 - .012, z))
    catat(selang(ring, .036, 3, 4, True), n, KREM)
    if kuping:
        for s in (-1, 1):
            catat(lebur([bulat(.105, (s * .215, -.03, .305), (1, .55, 1), (0, s * .45, 0))], .014, 3, .4), n, W)
            catat(bulat(.069, (s * .218, .016, .308), (1, .4, 1), (0, s * .45, 0), seg=20), n, MUDA)


def rambutbos():  # pusat kepala bos, jari-jari .47
    n = 'rambutbos'
    catat(lebur([bulat(.455, (0, -.02, -.02), (1, .96, 1.02))], .03, 4, .3), n, KULIT)
    helai = [bulat(.475, (0, -.075, .06), (1.0, .93, 1.0)), bulat(.2, (.0, .2, .44), (1.75, .8, .62), (.25, .25, 0)), bulat(.17, (.27, .12, .4), (1.2, .9, .7), (0, .5, 0)), bulat(.17, (-.27, .12, .38), (1.2, .9, .8), (0, -.55, 0)), bulat(.13, (-.05, .3, .52), (1.6, .7, .7), (.3, .45, 0))]
    for s in (-1, 1):
        helai.append(bulat(.13, (s * .42, .06, .02), (.5, .9, 1.7)))
    catat(lebur(helai, .024, 7, .3), n, RAMBUT)
    for s in (-1, 1):
        catat(bulat(.085, (s * .47, .02, -.05), (.55, .8, 1.15)), n, KULIT)


# ================================================================== kapal & kurir: badan bersendi (nol di pinggul)
def rok(pr, sy=.86, seg=40):
    return putar(pr, seg, s=(1, sy))


def jaspelaut():
    n = 'jaspelaut'
    catat(lebur([rok([(.02, -.12), (.24, -.128), (.262, -.11), (.243, -.02), (.212, .08), (.216, .2), (.228, .31), (.21, .4), (.15, .46), (.08, .49)]), bulat(.09, (.19, 0, .365)), bulat(.09, (-.19, 0, .365))], .014, 7, .3), n, W)
    catat(lebur([kotak((.13, .04, .33), (0, .17, .27), .018), bulat(.1, (0, .1, .34), (1, 1, 1.2))], .012, 4, .25), n, KREM)
    for z in (.3, .36):  # jabot berumbai
        catat(lebur([bulat(.036, (x, .2, z - abs(x) * .3), (1, .6, 1.15)) for x in (-.032, 0, .032)], .009, 2, .4), n, PUTIH)
    for s in (-1, 1):
        catat(selang([(s * .055, .188, .1), (s * .083, .2, .22), (s * .118, .178, .34), (s * .11, .1, .44)], [.014, .034, .043, .024], 8, 3), n, DUA)
        for z in (.16, .235, .31):
            catat(bulat(.018, (s * (.128 + (z - .16) * .18), .178 - (z - .16) * .12, z), (1, .7, 1), seg=12), n, EMAS)
        catat(lebur([bulat(.088, (s * .212, 0, .4), (1.05, .95, .42), (0, s * .35, 0))], .012, 3, .35), n, DUA)
        catat(selang([(s * (.212 + math.cos(a) * .085), math.sin(a) * .08, .388 - math.cos(a) * .03) for a in [i / 10 * math.tau for i in range(10)]], .013, 3, 2, True), n, EMAS)
        catat(kotak((.1, .024, .06), (s * .15, .182, -.045), .012, (0, 0, -s * .6)), n, DUA)
    catat(lingkar(.222, .196, .062, .031, 14), n, KAYU)
    catat(kotak((.1, .03, .082), (0, .2, .062), .014), n, EMAS); catat(kotak((.052, .034, .04), (0, .202, .062), .008), n, KAYU)
    catat(lingkar(.13, .118, .452, .046, 10, -.015), n, DUA)


def seragamkurir():
    n = 'seragam'
    catat(lebur([rok([(.02, -.12), (.215, -.128), (.246, -.1), (.236, 0), (.226, .12), (.232, .28), (.21, .39), (.15, .46), (.08, .49)]), bulat(.092, (.19, 0, .365)), bulat(.092, (-.19, 0, .365)), bulat(.15, (0, .05, .1), (1.2, 1.05, 1))], .014, 9, .3), n, W)
    catat(lingkar(.236, .208, -.1, .026, 14), n, TUA)
    for z in (.05, .225):
        catat(lingkar(.234, .212, z, .019, 14), n, LEMON)
    for s in (-1, 1):
        catat(selang([(s * .105, .196, .06), (s * .11, .2, .2), (s * .115, .17, .34), (s * .11, .06, .455)], .018, 7, 2), n, LEMON)
        catat(kotak((.1, .03, .085), (s * .1, .198, -.03), .014, (0, 0, -s * .42)), n, TUA)
    catat(selang([(0, .215, z) for z in (-.08, .05, .18, .3, .37)], .01, 3, 2), n, PUTIH)
    catat(kotak((.075, .02, .05), (.095, .206, .16), .008, (0, 0, -.35)), n, PUTIH)
    catat(lingkar(.128, .116, .452, .044, 10, -.015), n, GELAP)
    # paket di punggung + tali
    catat(kotak((.36, .23, .38), (0, -.295, .22), .028), n, KARDUS)
    catat(kotak((.075, .236, .386), (0, -.295, .22), .012), n, SELOTIP)
    catat(kotak((.366, .236, .035), (0, -.295, .22), .01), n, KARDUS2)
    catat(kotak((.09, .012, .07), (.105, -.41, .31), .004), n, PUTIH)


def helmkurir():  # pusat kepala; muka foto di depan (z .305, melengkung)
    n = 'helm'
    catat(bulat(.298, (0, -.02, 0), (1, .95, 1.02)), n, W)
    ring = [(math.cos(a) * .272, .186, -.018 + math.sin(a) * .272) for a in [i / 16 * math.tau for i in range(16)]]
    catat(selang(ring, .03, 3, 4, True), n, GELAP)
    # helm dengan pinggir tebal & rusuk
    t = putar([(.338, 0), (.336, .06), (.31, .15), (.25, .235), (.16, .29), (.06, .312), (.004, .314)], 44, s=(1, 1.03)); t.rotation_euler = (.22, 0, 0); t.location = (0, -.03, .07); pilih(t); bpy.ops.object.transform_apply(location=True, rotation=True, scale=True)
    catat(t, n, W)
    def r3(x, y, z):
        c, s = math.cos(.22), math.sin(.22); return (x, -.03 + y * c - z * s, .07 + y * s + z * c)
    catat(selang([r3(math.cos(a) * .343, math.sin(a) * .353, .004) for a in [i / 16 * math.tau for i in range(16)]], .025, 3, 4, True), n, PUTIH)
    for x in (-.11, 0, .11):
        k = math.sqrt(1 - (x / .345) ** 2)
        catat(selang([r3(x, math.cos(a) * .35 * k, math.sin(a) * .328 * k) for a in [.35 + i * .35 for i in range(8)]], .016 if x else .022, 5, 2), n, PUTIH if not x else TUA)
    catat(selang([r3(math.cos(a) * .345, math.sin(a) * .355, .075) for a in [i / 16 * math.tau for i in range(16)]], .013, 3, 2, True), n, GELAP)
    p = r3(0, .355, .085)
    l = putar([(.02, -.03), (.062, -.028), (.07, 0), (.07, .035), (.058, .045), (.05, .036), (.02, .034)], 24); l.rotation_euler = (-math.pi / 2 + .25, 0, 0); l.location = p; pilih(l); bpy.ops.object.transform_apply(location=True, rotation=True, scale=True); catat(l, n, GELAP)
    catat(bulat(.052, (p[0], p[1] + .025, p[2] - .006), (1, .5, 1), seg=18), n, LAMPU)
    for s in (-1, 1):
        catat(lebur([bulat(.075, (s * .3, -.02, -.02), (.5, 1, 1.15))], .012, 3, .4), n, GELAP)


def kepalapelaut():
    n = 'kepalapelaut'
    catat(bulat(.315, (0, -.02, 0), (1, .95, 1.02), seg=40), n, W)
    catat(selang([(math.cos(a) * .284, .178, -.01 + math.sin(a) * .284) for a in [i / 16 * math.tau for i in range(16)]], .032, 3, 4, True), n, DUA)


def anggota():
    catat(lebur([selang([(0, 0, .02), (0, 0, -.08), (0, 0, -.16), (0, 0, -.225)], [.078, .08, .07, .062], 8, 5), bulat(.08, (0, 0, .0))], .011, 5, .3), 'lenganatas', W)
    n = 'lenganbawah'
    catat(lebur([selang([(0, 0, .02), (0, 0, -.06), (0, 0, -.14)], [.06, .066, .068], 8, 5)], .011, 4, .3), n, W)
    catat(putar([(.05, -.2), (.08, -.198), (.09, -.18), (.088, -.14), (.078, -.122), (.05, -.12)], 24), n, DUA)
    catat(lebur([bulat(.056, (0, 0, -.235), (.85, 1.02, 1))] + [selang([(0, y, -.26), (-.004, y * 1.05, -.3), (-.012, y, -.322)], [.0175, .017, .014], 4, 3) for y in (-.036, -.012, .013, .037)] + [selang([(0, .035, -.225), (-.012, .066, -.25), (-.014, .072, -.28)], [.019, .018, .014], 4, 3)], .0075, 4, .3), n, KULIT)
    catat(lebur([selang([(0, 0, .02), (0, 0, -.08), (0, 0, -.16), (0, 0, -.235)], [.09, .096, .084, .072], 8, 5), bulat(.09, (0, 0, .0))], .012, 5, .3), 'paha', CELANA)
    n = 'betis'
    catat(lebur([selang([(0, 0, .015), (0, 0, -.08)], [.07, .072], 6, 5)], .012, 4, .3), n, CELANA)
    catat(putar([(.05, -.125), (.085, -.122), (.097, -.1), (.096, -.062), (.086, -.045), (.05, -.044)], 24), n, KAYU)
    catat(lebur([selang([(0, 0, -.08), (0, 0, -.22)], [.074, .076], 5, 5), bulat(.082, (0, .0, -.225), (1, 1.1, .62)), bulat(.082, (0, .085, -.232), (1, 1.15, .56))], .011, 6, .3), n, BOT)
    s = kotak((.165, .29, .035), (0, .046, -.264), .015)
    for v in s.data.vertices:
        t = (v.co.y - .046) / .145; v.co.x *= math.sqrt(max(.12, 1 - .62 * abs(t) ** 3))
    catat(s, n, SOL)
    catat(kotak((.05, .02, .036), (0, .094, -.085), .008), n, KUNINGAN)


def topikoki():
    n = 'topikoki'
    catat(putar([(.17, 0), (.2, .002), (.208, .02), (.212, .15), (.2, .17), (.17, .17)], 36), n, PUTIH)
    catat(lebur([bulat(.19, (0, 0, .3), (1.05, 1.05, .8))] + [bulat(.115, (math.cos(a) * .15, math.sin(a) * .15, .265 + .02 * (i % 2)), (1, 1, 1)) for i, a in enumerate(i / 7 * math.tau for i in range(7))], .017, 5, .3), n, PUTIH)
    catat(lingkar(.207, .207, .035, .013, 14), n, W)


for f in (gembul, koki, jasbos, sepatu, sarung, tangankulit, lenganjaket, lambda: tudung('tudung', True), lambda: tudung('tudungpolos', False), rambutbos, jaspelaut, seragamkurir, helmkurir, kepalapelaut, anggota, topikoki):
    f()
if not GAMBAR:  # sudah diganti kostum hewan (hewan.py), cuma dipakai di gambar contoh
    for k in ('gembul', 'sepatu', 'sarung', 'tudung', 'tudungpolos', 'helm', 'koki', 'kepalapelaut', 'jaspelaut', 'seragam', 'lenganatas', 'lenganbawah', 'paha', 'betis'):
        for o in bagian.pop(k): bpy.data.objects.remove(o)
hasil = simpan('orang.json', PALET, dict(gembul=2800, koki=3000, jasbos=2900, sepatu=620, sarung=260, tangan=520, lengan=380, tudung=2300, tudungpolos=1800, rambutbos=1700, jaspelaut=3000, seragam=2800, helm=2600, kepalapelaut=1100, lenganatas=280, lenganbawah=760, paha=280, betis=620, topikoki=900))

if GAMBAR:
    warnai(hasil, ['#F2734E', '#A8472E', '#F79A7E', '#F5B700'] + PALET[4:]); H = hasil; pi = math.pi
    def kantor(x, badan, kepala, topi=False):
        salin(H[badan], (x, 0, 0)); salin(H[kepala], (x, 0, 1.28), (1.12,) * 3)
        for s in (-1, 1):
            salin(H['sepatu'], (x + s * .12, 0, 0), (s, 1, 1)); salin(H['lengan'], (x + s * .23, 0, .76), (1, 1, .85), (0, -.35 * s, 0)); salin(H['sarung' if badan != 'jasbos' else 'tangan'], (x + s * .34, .02, .46), (s, 1, 1), (-1.2, 0, 0))
        if topi: salin(H['topikoki'], (x, -.03, 1.6), (1, 1, 1), (-.1, 0, 0))
    def sendi(x, badan, kepala):
        P = .55; salin(H[badan], (x, 0, P)); salin(H[kepala], (x, .01, P + .79))
        for s in (-1, 1):
            salin(H['paha'], (x + s * .1, 0, P - .03)); salin(H['betis'], (x + s * .1, 0, P - .26)); salin(H['lenganatas'], (x + s * .245, 0, P + .35), rot=(0, -.2 * s, 0)); salin(H['lenganbawah'], (x + s * .29, 0, P + .135), (s, 1, 1), (.3, -.1 * s, 0))
    kantor(-2.1, 'gembul', 'tudung'); kantor(-1.05, 'koki', 'tudungpolos', True); kantor(0, 'jasbos', 'tudungpolos'); sendi(1.05, 'jaspelaut', 'kepalapelaut'); sendi(2.1, 'seragam', 'helm'); salin(H['rambutbos'], (3.2, 0, 1.2), (.8, .8, .8))
    potret(GAMBAR / 'org-depan.png', (.3, 9, 1.9), (.5, 0, .85), (1300, 560), 52); potret(GAMBAR / 'org-belakang.png', (1.5, -9, 2.2), (.5, 0, .85), (1300, 560), 52)
