"""Karakter bersama untuk game 3D. Jalankan: D:/blender-py/venv/Scripts/python.exe blender/karakter.py [folder-gambar]
Sumbu di sini: x kanan, y ke depan muka, z atas -> di three.js jadi (x, z, y). Tiap bagian berpusat di sendinya."""
import math, sys
from pathlib import Path
from alat import *

GAMBAR = Path(sys.argv[1]) if len(sys.argv) > 1 else None
# warna ke-0..2 ikut warna pemain (polos, tua, muda); sisanya tetap
PALET = ['w', 'tua', 'muda', '#FFF8EC', '#F6D3B3', '#343949', '#C98B50', '#8E5A33', '#FFC93C', '#5F9C8E', '#F3F5F8', '#2B2A30']
W, TUA, MUDA, KREM, KULIT, GELAP, TAS, TALI, EMAS, MATRAS, PUTIH, SOL = range(12)
CONTOH = ['#F2734E', '#A8472E', '#F79A7E']

# ------------------------------------------------------------------ badan (nol di pinggul)
def buat_badan():
    n = 'badan'
    # jaket gembung menyambung ke pundak
    catat(lebur([
        putar([(.02, .02), (.2, .015), (.258, .06), (.276, .14), (.27, .25), (.246, .36), (.205, .45), (.15, .51), (.09, .54)], s=(1, .86)),
        bulat(.115, (.185, 0, .415)), bulat(.115, (-.185, 0, .415)), bulat(.17, (0, .05, .2), (1.25, 1.1, 1)),
    ], .016, 10, .32), n, W)
    # ban bawah jaket + celana
    catat(putar([(.2, .0), (.262, .008), (.278, .035), (.278, .07), (.262, .095), (.2, .1)], s=(1, .86)), n, TUA)
    catat(lebur([bulat(.225, (0, 0, -.01), (1.06, .92, .62)), bulat(.13, (.115, 0, -.06), (1, 1, .9)), bulat(.13, (-.115, 0, -.06), (1, 1, .9))], .018, 8, .3), n, GELAP)
    # resleting, saku, tali tudung
    def depan(z):  # permukaan depan jaket kira-kira
        return .243 - .9 * max(0, z - .24) ** 2 * 3.2 - max(0, .12 - z) * .25
    catat(selang([(0, depan(z) + .004, z) for z in (.1, .17, .24, .31, .38, .44)], .013, 4, 2), n, KREM)
    catat(kotak((.034, .018, .05), (0, depan(.4) + .02, .4), .008), n, EMAS)
    for s in (-1, 1):
        catat(selang([(s * .085, .236, .2), (s * .125, .222, .165), (s * .165, .197, .14)], [.012, .013, .012], 5, 2), n, TUA)
        catat(selang([(s * .06, .165, .475), (s * .068, .21, .43), (s * .062, .228, .37)], [.011, .011, .011], 6, 2), n, PUTIH)
        catat(bulat(.018, (s * .062, .231, .352), (1, 1, 1.3), seg=12), n, EMAS)
    # kerah syal empuk
    catat(selang([(math.cos(a) * .165, math.sin(a) * .15 + .005, .515 + math.sin(a) * -.018) for a in [i / 10 * math.tau for i in range(10)]], .062, 5, 4, True), n, KREM)
    # ransel
    catat(lebur([kotak((.36, .18, .4), (0, -.3, .29), .088), bulat(.19, (0, -.31, .24), (1.02, .74, 1)), bulat(.16, (0, -.3, .43), (1.1, .72, .7))], .015, 14, .3), n, TAS)
    catat(lebur([kotak((.27, .1, .17), (0, -.415, .2), .048)], .012, 7, .35), n, TALI)
    catat(selang([(-.12, -.458, .25), (0, -.474, .238), (.12, -.458, .25)], .012, 6, 2), n, TAS)
    catat(kotak((.045, .022, .04), (0, -.476, .234), .009), n, EMAS)
    # matras gulung
    catat(selang([(-.235, -.3, .575), (0, -.3, .575), (.235, -.3, .575)], .083, 2, 6), n, MATRAS)
    for s in (-1, 1):
        catat(selang([(s * (.235 + .002), -.3 + math.cos(a) * r, .575 + math.sin(a) * r) for a, r in [(i * .75, .012 + i * .0062) for i in range(11)]], .006, 3, 1), n, KREM)
        catat(selang([(s * .13, -.3 + math.cos(a) * .088, .575 + math.sin(a) * .088) for a in [i / 8 * math.tau for i in range(8)]], .014, 3, 2, True), n, TALI)
        # tali ransel lewat pundak
        catat(selang([(s * .15, -.2, .42), (s * .155, -.09, .515), (s * .16, .045, .5), (s * .168, .15, .4), (s * .18, .185, .27), (s * .2, .12, .16), (s * .19, -.13, .13)], .021, 7, 2), n, TALI)


# ------------------------------------------------------------------ kepala (nol di leher; muka foto r=.33 di z=.28)
def buat_kepala():
    n = 'kepala'
    catat(bulat(.305, (0, 0, .28), (1, .98, .99)), n, KULIT)
    # tudung: bola tebal yang dilubangi di muka
    t = bulat(.345, (0, -.022, .3), (1, .98, 1.0), seg=48)
    lubang = bulat(.31, (0, .36, .265), (.93, 1, .97), seg=48)
    dalam = bulat(.3, (0, 0, .28), seg=48)
    for alat in (dalam, lubang):
        b = t.modifiers.new('x', 'BOOLEAN'); b.operation = 'DIFFERENCE'; b.object = alat; b.solver = 'EXACT'
        bpy.context.view_layer.objects.active = t; bpy.ops.object.modifier_apply(modifier='x')
    catat(lebur([t], .012, 6, .16), n, W)
    for o in (dalam, lubang):
        bpy.data.objects.remove(o)
    # bingkai empuk di pinggir muka
    ring = []
    for i in range(16):
        a = i / 16 * math.tau; x, z = math.cos(a) * .262, math.sin(a) * .268
        ring.append((x, math.sqrt(max(0, .345 ** 2 - x * x - z * z)) * .98 - .012, .272 + z))
    catat(selang(ring, .036, 4, 4, True), n, KREM)
    # kuping tudung bulat + isi
    for s in (-1, 1):
        catat(lebur([bulat(.1, (s * .215, -.03, .575), (1, .55, 1), (0, s * .45, 0))], .014, 3, .4), n, W)
        catat(bulat(.066, (s * .218, .012, .578), (1, .4, 1), (0, s * .45, 0), seg=20), n, MUDA)
    # jahitan tengah tudung
    catat(selang([(0, math.cos(a) * .343 - .022, .3 + math.sin(a) * .346) for a in [.95 + i * .27 for i in range(9)]], .011, 4, 2), n, TUA)


# ------------------------------------------------------------------ lengan (nol di pundak, menggantung)
def buat_lengan():
    n = 'lengan'
    catat(lebur([selang([(0, 0, .015), (.008, 0, -.09), (.01, .004, -.19), (.006, .012, -.285)], [.092, .1, .092, .084], 10, 5), bulat(.093, (0, 0, .0))], .013, 6, .34), n, W)
    catat(putar([(.05, -.318), (.079, -.314), (.088, -.298), (.087, -.276), (.076, -.262), (.05, -.26)], 24, p=(.005, .012, 0)), n, KREM)
    # sarung tangan dengan jempol
    catat(lebur([bulat(.083, (.005, .016, -.372), (.86, 1, 1.12)), bulat(.036, (-.012, .083, -.35), (1, 1.2, 1.35), (-.5, 0, 0)), selang([(.005, .015, -.29), (.005, .016, -.36)], .058, 3, 4)], .011, 6, .32), n, GELAP)


# ------------------------------------------------------------------ kaki (nol di pinggul, telapak di z = -.47)
def buat_kaki():
    n = 'kaki'
    catat(lebur([selang([(0, 0, .0), (0, .004, -.1), (0, .002, -.21), (0, 0, -.285)], [.115, .114, .104, .108], 10, 5), bulat(.112, (0, 0, .0))], .014, 5, .34), n, GELAP)
    catat(putar([(.06, -.325), (.102, -.322), (.115, -.305), (.115, -.283), (.102, -.268), (.06, -.265)], 24), n, TUA)
    # sepatu: bodi, ujung karet, sol
    catat(lebur([bulat(.1, (0, -.03, -.36), (1, 1, .95)), bulat(.108, (0, .085, -.395), (1.0, 1.2, .66)), bulat(.105, (0, -.02, -.4), (1, 1.05, .6))], .012, 7, .3), n, W)
    catat(lebur([bulat(.098, (0, .145, -.413), (1.0, .82, .55))], .012, 3, .35), n, PUTIH)
    sol = kotak((.215, .37, .05), (0, .045, -.447), .024); catat(sol, n, KREM)
    # sol dibuat lonjong
    for v in sol.data.vertices:
        t = (v.co.y - .045) / .185
        v.co.x *= math.sqrt(max(.12, 1 - .62 * abs(t) ** 3)) * (1.03 if v.co.y > 0 else .95)
    for i, z in enumerate((.075, .045, .015)):
        catat(selang([(-.05, z + .02, -.337 + i * .026 - .012), (0, z + .032, -.318 + i * .024 - .012), (.05, z + .02, -.337 + i * .026 - .012)], .011, 5, 2), n, KREM)


for f in (buat_badan, buat_kepala, buat_lengan, buat_kaki):
    f()
hasil = simpan('karakter.json', PALET, {'badan': 5200, 'kepala': 3800, 'lengan': 900, 'kaki': 1700})  # segitiga paling banyak per bagian
if GAMBAR:
    P = .47; warnai(hasil, CONTOH + PALET[3:]); b, k, l, g = (hasil[x] for x in ('badan', 'kepala', 'lengan', 'kaki'))
    salin(b, (0, 0, P)); salin(k, (0, 0, P + .54))
    for s in (-1, 1):
        salin(g, (s * .125, 0, P), (s, 1, 1)); salin(l, (s * .27, 0, P + .42), (s, 1, 1), (0, -.22 * s, 0))
    potret(GAMBAR / 'kar-depan.png', (1.3, 3.6, 1.5), (0, 0, .82)); potret(GAMBAR / 'kar-belakang.png', (-1.9, -3.3, 1.7), (0, 0, .82))
