"""Tokoh Mati Lampu: orang berjas hujan & Si Ijuk. Satu kulit utuh yang digerakkan tulang. Jalankan: python blender/genset_tokoh.py [folder gambar]"""
import math, random, sys
sys.path.insert(0, __file__.rsplit('genset_tokoh', 1)[0])
from alat import *
from alat import bagian

PALET = ['w', 'tua', 'muda', 'dua', '#22303F', '#33475E', '#1C1E26', '#E8C9A8', '#D8DDE2', '#C98B3A', '#FFE9A8', '#3A2E27', '#54433A', '#241C1A', '#8A5F3C', '#6A4429', '#E9DEC4', '#8D939C', '#8C4A2C', '#B9AE98', '#FF5A2A', '#FFB648']
W, TUA, MUDA, DUA, JEANS, JEANS2, HITAM, KULIT, PERAK, KULITTAS, LAMPU, IJUK, IJUK2, IJUK3, KAYU, KAYU2, GIGI, BESI, KARAT, PERBAN, BARA, TANDUK = range(22)
random.seed(4)


def rangka(k, tinggi):
    """k = skala badan. Urutannya dipakai animasi di JS."""
    pg, dd, kp, bhu, sk, pt, pa, lt, mk = tinggi
    t = [('pinggul', -1, (0, 0, pg), (0, 0, dd)), ('dada', 0, (0, 0, dd), (0, 0, kp)), ('kepala', 1, (0, 0, kp), (0, 0, kp + .4 * k))]
    for s, n in ((-1, 'Ki'), (1, 'Ka')):
        i = len(t); f = lambda p: (p[0] * s, p[1], p[2])
        t += [('lengan' + n, 1, f(bhu), f(sk)), ('siku' + n, i, f(sk), f(pt)), ('paha' + n, 0, f(pa), f(lt)), ('lutut' + n, i + 2, f(lt), f(mk))]
    return t


ORANG = rangka(1, (.86, 1.08, 1.33, (.17, 0, 1.27), (.29, -.01, 1.03), (.345, .05, .8), (.095, 0, .84), (.11, .012, .47), (.115, 0, .1)))
IJ = rangka(1.4, (1.12, 1.45, 1.86, (.27, .02, 1.8), (.5, -.02, 1.38), (.6, .16, .98), (.14, 0, 1.08), (.17, .03, .6), (.17, 0, .12)))
bit = lambda *n: sum(1 << i for i in n)
PG, DD, KP = 0, 1, 2
LGN, SKU, PAH, LUT = (lambda s: 3 + 4 * s), (lambda s: 4 + 4 * s), (lambda s: 5 + 4 * s), (lambda s: 6 + 4 * s)


def taruh(o, n, w, t, halus=True):
    o['tulang'] = t; return catat(o, n, w, halus)


def goyang(o, f):
    for v in o.data.vertices:
        v.co = f(v.co.copy())
    return o


def kerucut(a, b, r, n=6):
    a, b = Vector(a), Vector(b); d = b - a
    bpy.ops.mesh.primitive_cone_add(vertices=n, radius1=r, radius2=r * .12, depth=d.length, location=(a + b) / 2, rotation=d.to_track_quat('Z', 'Y').to_euler()); bpy.ops.object.transform_apply(); return bpy.context.object


def orang():
    n, batang = 'orang', bit(PG, DD, PAH(0), PAH(1))
    # jas: dibubut, bawahnya melebar & berlipat
    def lipat(v):
        a = math.atan2(v.x, v.y); d = max(0, (.98 - v.z) / .42); k = 1 + .07 * d * math.sin(a * 7 + 1) + .035 * d * math.sin(a * 11)
        return Vector((v.x * k, v.y * k + (.012 if v.z > 1.05 and v.y > 0 else 0), v.z + .016 * d * math.sin(a * 5)))
    taruh(goyang(putar([(.262, .565), (.272, .58), (.258, .66), (.232, .78), (.206, .9), (.196, 1.0), (.2, 1.1), (.2, 1.2), (.178, 1.28), (.12, 1.335), (.08, 1.36)], 64, (1, .78)), lipat), n, W, batang)
    taruh(goyang(putar([(.25, .57), (.02, .6)], 40, (1, .78)), lipat), n, TUA, batang)
    # kelim & garis pantul
    for z, r, w, tb in ((.585, .271, TUA, .011), (.93, .208, PERAK, .017), (.885, .213, PERAK, .009)):
        taruh(goyang(selang([(math.sin(i / 16 * math.tau) * r, math.cos(i / 16 * math.tau) * r * .78, z) for i in range(16)], tb, 4, 2, True), lipat), n, w, batang)
    # belahan depan, kancing kayu, saku
    taruh(goyang(kotak((.05, .02, .66), (0, .163, .92), .008), lambda v: Vector((v.x, v.y + max(0, .95 - v.z) * .13 + (.0 if v.z < 1.15 else -(v.z - 1.15) * .14), v.z))), n, TUA, batang)
    for i, z in enumerate((1.17, 1.03, .8, .69)):
        taruh(selang([(-.035, .178 + max(0, .95 - z) * .13, z), (.035, .178 + max(0, .95 - z) * .13, z)], .012, 2, 2), n, KULITTAS, batang)
    for s in (-1, 1):
        taruh(kotak((.115, .025, .1), (s * .125, .163, .755), .012, (0, 0, -s * .5)), n, W, batang); taruh(kotak((.125, .03, .035), (s * .125, .17, .8), .01, (0, 0, -s * .5)), n, TUA, batang)
    # tas selempang & talinya
    taruh(kotak((.27, .13, .31), (0, -.215, 1.08), .045, seg=5), n, KULITTAS, bit(DD)); taruh(kotak((.28, .14, .12), (0, -.217, 1.2), .04, seg=4), n, KARAT, bit(DD)); taruh(kotak((.17, .05, .12), (0, -.29, 1.02), .02), n, KARAT, bit(DD))
    taruh(selang([(-.17, -.22, 1.265), (.17, -.22, 1.265)], .042, 2, 4), n, JEANS2, bit(DD))
    for s in (-1, 1):
        taruh(selang([(s * .1, -.19, 1.24), (s * .115, -.06, 1.325), (s * .115, .1, 1.25), (s * .125, .155, 1.1), (s * .17, .06, .98), (s * .13, -.17, .97)], .017, 6, 2), n, KARAT, bit(DD))
    # tudung: depannya rata buat foto, ujungnya runcing sedikit ke belakang
    def tdg(v):
        v.z += max(0, v.z - 1.62) * .35; v.y -= max(0, v.z - 1.6) * .35; v.y = min(v.y, .125); return v
    taruh(goyang(bulat(.222, (0, -.02, 1.52), (1, 1.04, 1.02), seg=48), tdg), n, W, bit(KP))
    taruh(putar([(.15, 1.27), (.185, 1.3), (.17, 1.36), (.12, 1.38)], 36, (1, .85)), n, W, bit(KP, DD))
    taruh(selang([(math.sin(i / 14 * math.tau) * .163, .132, 1.515 + math.cos(i / 14 * math.tau) * .168) for i in range(14)], .024, 5, 4, True), n, TUA, bit(KP))
    taruh(bulat(.158, (0, .118, 1.515), (1, .08, 1.03)), n, HITAM, bit(KP))
    taruh(selang([(0, .145, 1.69), (0, .06, 1.775), (0, -.1, 1.76), (0, -.225, 1.6), (0, -.225, 1.42)], .008, 5, 2), n, TUA, bit(KP))
    for s in (-1, 1):
        taruh(selang([(s * .05, .155, 1.355), (s * .055, .175, 1.27), (s * .05, .185, 1.19)], .007, 4, 2), n, PERAK, bit(DD, KP)); taruh(bulat(.013, (s * .05, .187, 1.18)), n, PERAK, bit(DD))
        q = 0 if s < 0 else 1; f = lambda x, y, z: (s * x, y, z)
        # lengan jas, manset, tangan bersarung
        taruh(selang([f(.12, 0, 1.285), f(.19, 0, 1.24), f(.245, -.006, 1.13), f(.292, -.008, 1.02), f(.322, .02, .91), f(.34, .043, .845)], [.07, .083, .073, .069, .068, .073], 6, 5), n, W, bit(DD, LGN(q), SKU(q)))
        taruh(selang([f(.333, .036, .872), f(.343, .046, .838)], .077, 2, 4), n, TUA, bit(SKU(q)))
        taruh(lebur([bulat(.044, f(.355, .058, .785), (.8, 1.05, 1.2)), selang([f(.325, .085, .8), f(.312, .108, .765)], [.021, .017], 3, 4)] + [selang([f(.352 + .003 * j, .03 + j * .024, .76), f(.356, .035 + j * .025, .715), f(.345, .045 + j * .024, .685)], [.018, .017, .013], 3, 4) for j in range(3)], .007, 3, .5), n, DUA, bit(SKU(q)))
        # celana & sepatu bot
        taruh(selang([f(.085, -.005, .8), f(.1, .005, .64), f(.11, .014, .47), f(.113, .004, .33)], [.092, .088, .073, .07], 6, 5), n, JEANS, bit(PG, PAH(q), LUT(q)))
        taruh(selang([f(.112, 0, .37), f(.114, -.004, .22), f(.115, -.004, .09)], [.081, .077, .076], 5, 5), n, DUA, bit(LUT(q))); taruh(selang([f(.112, 0, .355), f(.112, 0, .385)], .087, 2, 4), n, HITAM, bit(LUT(q)))
        taruh(lebur([bulat(.08, f(.115, -.01, .085), (1, 1.05, .95)), bulat(.08, f(.12, .1, .07), (1.02, 1.3, .8))], .012, 6, .4), n, DUA, bit(LUT(q)))
        sol = kotak((.215, .345, .036), f(.118, .052, .018), .014)
        taruh(goyang(sol, lambda v: Vector((s * .118 + (v.x - s * .118) * math.sqrt(max(.12, 1 - .75 * abs((v.y - .052) / .173) ** 3)), v.y, v.z))), n, HITAM, bit(LUT(q)))


def hiasnaga():
    """Buat Layali: tanduk, duri & ekor di atas jas kuningnya."""
    n = 'naga'
    for s in (-1, 1):
        taruh(selang([(s * .1, -.03, 1.69), (s * .135, -.045, 1.78), (s * .125, -.03, 1.86)], [.04, .03, .008], 5, 4), n, TANDUK, bit(KP))
        taruh(bulat(.045, (s * .09, .085, 1.7), (1, .9, 1.1)), n, PERAK, bit(KP)); taruh(bulat(.027, (s * .092, .122, 1.705), (1, .5, 1.1)), n, HITAM, bit(KP))
        taruh(kerucut((s * .2, -.05, 1.52), (s * .33, -.08, 1.6), .055, 8), n, TANDUK, bit(KP)); taruh(kerucut((s * .2, -.05, 1.46), (s * .31, -.08, 1.47), .045, 8), n, TANDUK, bit(KP))
    for z, y in ((1.78, -.13), (1.66, -.235), (1.52, -.255)):
        taruh(kerucut((0, y + .02, z), (0, y - .08, z + .03), .04, 8), n, TANDUK, bit(KP))
    taruh(selang([(0, -.15, .8), (0, -.34, .7), (0, -.5, .72), (0, -.58, .84)], [.085, .07, .045, .012], 7, 5), n, W, bit(PG))
    for y, z in ((-.3, .79), (-.42, .77), (-.53, .81)):
        taruh(kerucut((0, y, z - .02), (0, y - .02, z + .07), .03, 8), n, TANDUK, bit(PG))


def ijuk():
    n = 'ijuk'; batang = bit(PG, DD, PAH(0), PAH(1))
    taruh(lebur([bulat(.3, (0, 0, 1.66), (1.1, .8, .9)), bulat(.27, (0, .02, 1.4), (1, .8, 1.1)), bulat(.24, (0, 0, 1.12), (1, .85, .9)), bulat(.15, (0, .06, 1.9), (1, 1, 1))], .03, 6, .4), n, IJUK3, bit(PG, DD))
    # jubah ijuk berlapis-lapis
    for z, r, l, m, lebar in ((1.18, .25, .62, 34, .05), (1.4, .28, .6, 34, .05), (1.62, .3, .56, 36, .05), (1.84, .24, .5, 34, .052), (1.95, .15, .36, 24, .045)):
        for i in range(m):
            a = (i + random.random() * .7) / m * math.tau; dx, dy = math.sin(a), math.cos(a); p = l * random.uniform(.75, 1.2); k = 1.12 if z < 1.8 else 1.35
            if z > 1.9 and dy > .72: continue
            ps = [(dx * r * k, dy * r * .82 + .02, z), (dx * (r * k + .09), dy * (r * .82 + .09) + .02, z - p * .5), (dx * (r * k + .07 + random.uniform(0, .09)), dy * (r * .82 + .07) + .02, z - p)]
            o = selang(ps, [lebar * .8, lebar * .62, .006], 2, 1); taruh(o, n, random.choice((IJUK, IJUK, IJUK2, IJUK3)), batang if z < 1.7 else bit(DD, PG))
    taruh(selang([(math.sin(i / 14 * math.tau) * .33, math.cos(i / 14 * math.tau) * .27 + .02, 1.2) for i in range(14)], .026, 4, 3, True), n, PERBAN, bit(PG, DD))
    # topeng kayu
    M = (0, .22, 2.0); at = bit(KP)
    def ukir(v):
        x, z = v.x, v.z - M[2]; k = max(0, 1 - abs(x) / .2)
        v.y += .035 * k * (1 if -.12 < z < .14 else 0) + .03 * math.exp(-((z - .1) / .03) ** 2) - .03 * math.exp(-((abs(x) - .1) / .055) ** 2 - ((z - .03) / .05) ** 2) * 1.8
        v.x *= 1 - .32 * max(0, -z / .3); return v
    taruh(goyang(bulat(.24, M, (.88, .42, 1.32), seg=64), ukir), n, KAYU, at)
    taruh(bulat(.23, (0, .06, 2.03), (.95, .95, 1.05)), n, IJUK3, at)
    for i in range(46):  # rambut ijuk
        a = random.uniform(.75, math.tau - .75); u = random.uniform(.15, 1); dx, dy = math.sin(a), math.cos(a); z = 2.27 - .2 * u * u
        taruh(selang([(dx * .2 * u, .06 + dy * .2 * u, z), (dx * .27, .05 + dy * .27, z - .17), (dx * random.uniform(.26, .33), .04 + dy * .31, z - random.uniform(.36, .52))], [.03, .036, .005], 2, 1), n, random.choice((IJUK, IJUK, IJUK2, IJUK3)), at)
    for s in (-1, 1):
        taruh(selang([(s * .035, .325, 2.075), (s * .1, .315, 2.115), (s * .175, .255, 2.13)], [.026, .03, .014], 5, 4), n, KAYU2, at)
        taruh(bulat(.05, (s * .092, .272, 2.035), (1.15, .5, .75), (0, -s * .35, 0)), n, HITAM, at); taruh(bulat(.022, (s * .09, .297, 2.032), (1.2, .6, .9)), n, BARA, at)
        for x, zz, y in ((.16, 1.95, .27), (.15, 1.9, .27)):
            taruh(selang([(s * x, y, zz), (s * (x - .06), y + .045, zz - .012)], .007, 2, 2), n, KAYU2, at)
        # tanduk ranting
        c = [(s * .1, .05, 2.24), (s * .2, .0, 2.4), (s * .23, -.03, 2.56), (s * .34, -.02, 2.7)]
        taruh(selang(c, [.036, .027, .02, .006], 5, 3), n, KAYU2, at)
        for a, b, r in (((s * .2, 0, 2.4), (s * .36, .05, 2.48), .018), ((s * .225, -.03, 2.53), (s * .13, .02, 2.68), .016), ((s * .29, -.03, 2.64), (s * .4, .03, 2.66), .011), ((s * .3, .03, 2.45), (s * .34, .1, 2.55), .01)):
            taruh(selang([a, tuple((p + q) / 2 + random.uniform(-.015, .015) for p, q in zip(a, b)), b], [r, r * .8, .004], 3, 2), n, KAYU2, at)
    taruh(selang([(0, .335, 2.06), (0, .372, 1.99), (0, .365, 1.955)], [.022, .032, .034], 5, 4), n, KAYU, at)
    taruh(selang([(-.115, .27, 1.875), (-.05, .305, 1.85), (.05, .305, 1.85), (.115, .27, 1.875)], [.012, .032, .032, .012], 6, 4), n, HITAM, at)
    for i in range(7):
        x = -.09 + i * .03; y = .312 - abs(x) * .28; taruh(kerucut((x, y, 1.883 - abs(x) * .05), (x, y + .012, 1.848), .015, 6), n, GIGI, at)
        if i % 2: taruh(kerucut((x, y, 1.815), (x, y + .012, 1.852), .014, 6), n, GIGI, at)
    taruh(selang([(.05, .3, 2.27), (.03, .325, 2.2), (.06, .318, 2.14), (.045, .32, 2.1)], .006, 4, 2), n, IJUK3, at)
    for s in (-1, 1):
        q = 0 if s < 0 else 1; f = lambda x, y, z: (s * x, y, z)
        taruh(selang([f(.2, .02, 1.82), f(.31, .02, 1.74), f(.42, 0, 1.55), f(.5, -.02, 1.38), f(.55, .07, 1.2), f(.595, .15, 1.0)], [.1, .1, .075, .066, .062, .045], 7, 5), n, IJUK2, bit(DD, LGN(q), SKU(q)))
        for i in range(6):
            u = i / 5; taruh(selang([f(.515 + u * .075, -.0 + u * .145, 1.33 - u * .3), f(.525 + u * .07, .005 + u * .145, 1.31 - u * .3)], .07 - u * .02, 2, 4), n, PERBAN, bit(SKU(q)))
        for i in range(12):
            a = i / 12 * math.tau; taruh(kerucut(f(.4 + math.cos(a) * .07, math.sin(a) * .08, 1.62), f(.5 + math.cos(a) * .13, math.sin(a) * .13, 1.25), .035, 5), n, random.choice((IJUK, IJUK3)), bit(LGN(q)))
        taruh(bulat(.058, f(.61, .185, .945), (.75, 1.1, 1.15)), n, IJUK2, bit(SKU(q)))
        for j in range(4):
            y = .135 + j * .034; taruh(selang([f(.612, y, .91), f(.625, y + .015, .84), f(.605, y + .035, .775), f(.585, y + .045, .72)], [.019, .017, .014, .004], 4, 3), n, IJUK2 if j % 2 else IJUK, bit(SKU(q)))
        taruh(selang([f(.585, .22, .95), f(.56, .265, .9), f(.55, .28, .83)], [.02, .016, .004], 4, 3), n, IJUK2, bit(SKU(q)))
        taruh(selang([f(.12, 0, 1.05), f(.155, .015, .83), f(.17, .03, .6), f(.172, .01, .36), f(.17, -.01, .1)], [.12, .1, .076, .07, .055], 7, 5), n, IJUK3, bit(PG, PAH(q), LUT(q)))
        for z in (.18, .23, .28, .33):
            taruh(selang([f(.171, .0, z), f(.171, .002, z + .02)], .078, 2, 4), n, PERBAN, bit(LUT(q)))
        taruh(lebur([bulat(.07, f(.17, 0, .07), (1, 1.2, .9)), bulat(.075, f(.175, .11, .05), (1.1, 1.3, .65))], .013, 5, .5), n, IJUK2, bit(LUT(q)))
        for j in (-1, 0, 1):
            taruh(kerucut(f(.175 + j * .045, .17, .04), f(.177 + j * .055, .27, .015), .026, 6), n, HITAM, bit(LUT(q)))


def celurit():
    """Pegangan di titik nol, bilah ke atas lalu melengkung ke depan."""
    n = 'celurit'; catat(selang([(0, 0, -.2), (0, .004, .1), (0, 0, .34)], [.026, .023, .026], 5, 4), n, KAYU2)
    for z in (-.12, -.05, .02, .09, .16): catat(selang([(0, 0, z), (0, 0, z + .025)], .03, 2, 3), n, PERBAN)
    catat(selang([(0, 0, .32), (0, 0, .46)], .032, 2, 4), n, KARAT)
    t = [(-.02 + math.sin(a) * .0, .28 - math.cos(a) * .3, .5 + math.sin(a) * .36) for a in [i / 14 * 2.5 - .25 for i in range(15)]]; v, f = [], []
    for i, (x, y, z) in enumerate(t):
        u = i / 14; w = (.075 if u < .85 else .075 * (1 - u) / .15) + .004; a = u * 2.5 - .25; nx, nz = -math.cos(a), math.sin(a)
        v += [(-.009, y + nx * w * .5, z + nz * w * .5), (.009, y + nx * w * .5, z + nz * w * .5), (0, y - nx * w * .7, z - nz * w * .7)]
        if i: k = i * 3; f += [(k - 3, k, k + 1, k - 2), (k - 2, k + 1, k + 2, k - 1), (k - 1, k + 2, k, k - 3)]
    f += [(0, 1, 2), (42, 44, 43)]; m = bpy.data.meshes.new('b'); m.from_pydata(v, [], f); o = bpy.data.objects.new('b', m); bpy.context.collection.objects.link(o); catat(o, n, BESI, False)
    catat(selang([(0, .0, .44), (0, -.01, .5)], .028, 3, 3), n, KARAT)


orang(); hiasnaga(); ijuk(); celurit()
hasil = simpan('genset-tokoh.json', PALET, {'orang': 9000, 'naga': 1100, 'ijuk': 14500, 'celurit': 700}, {'orang': ORANG, 'naga': ORANG, 'ijuk': IJ}, .15)
if len(sys.argv) > 1:
    warnai(hasil, [{'w': '#3E8FD6', 'tua': '#27608F', 'muda': '#8FC3EE', 'dua': '#E9A23B'}.get(c, c) for c in PALET])
    for i, r in enumerate((0, .7, math.pi)): salin(hasil['orang'], (-2.4 + i * .85, 0, 0), rot=(0, 0, r))
    salin(hasil['ijuk'], (.35, 0, 0), rot=(0, 0, -.25)); salin(hasil['ijuk'], (1.9, 0, 0), rot=(0, 0, 2.6)); salin(hasil['celurit'], (1.03, .35, 1.0))
    potret(sys.argv[1] + '/tokoh.png', (-.2, 8.2, 2.0), (-.2, 0, 1.25), (1500, 820), 62)
