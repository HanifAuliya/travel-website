"""Alat bersama untuk membuat model game pakai Blender Python (bpy)."""
import base64, json, math
from pathlib import Path
import bpy, numpy as np
from mathutils import Vector

AKAR = Path(__file__).resolve().parent.parent
MODEL = AKAR / 'resources/js/components/model'

bpy.ops.wm.read_factory_settings(use_empty=True)
bagian = {}


def catat(o, nama, warna, halus=True):
    bpy.context.view_layer.objects.active = o
    for m in list(o.modifiers):
        bpy.ops.object.modifier_apply(modifier=m.name)
    if halus:
        o.data.polygons.foreach_set('use_smooth', [True] * len(o.data.polygons))
    o['warna'] = warna
    bagian.setdefault(nama, []).append(o)
    return o


def pilih(*os):
    bpy.ops.object.select_all(action='DESELECT')
    for o in os:
        o.select_set(True)
    bpy.context.view_layer.objects.active = os[0]


def bulat(r, p, s=(1, 1, 1), rot=(0, 0, 0), seg=32):
    bpy.ops.mesh.primitive_uv_sphere_add(radius=r, segments=seg, ring_count=seg // 2, location=p, rotation=rot)
    o = bpy.context.object; o.scale = s
    bpy.ops.object.transform_apply(location=True, rotation=True, scale=True)
    return o


def kotak(sz, p, bulatan, rot=(0, 0, 0), seg=4):
    bpy.ops.mesh.primitive_cube_add(size=1, location=p, rotation=rot)
    o = bpy.context.object; o.scale = sz
    bpy.ops.object.transform_apply(location=True, rotation=True, scale=True)
    b = o.modifiers.new('b', 'BEVEL'); b.width = bulatan; b.segments = seg; b.limit_method = 'NONE'
    return o


def selang(titik, jari, res=8, keliling=4, tutup=False):
    """Tabung mulus lewat titik-titik, jari-jari boleh beda di tiap titik."""
    c = bpy.data.curves.new('s', 'CURVE'); c.dimensions = '3D'; c.resolution_u = res; c.bevel_depth = 1; c.bevel_resolution = keliling; c.use_fill_caps = True
    s = c.splines.new('BEZIER'); s.bezier_points.add(len(titik) - 1); s.use_cyclic_u = tutup
    for b, t, r in zip(s.bezier_points, titik, jari if hasattr(jari, '__len__') else [jari] * len(titik)):
        b.co = t; b.radius = r; b.handle_left_type = b.handle_right_type = 'AUTO'
    o = bpy.data.objects.new('s', c); bpy.context.collection.objects.link(o); pilih(o)
    bpy.ops.object.convert(target='MESH')
    return bpy.context.object


def putar(profil, seg=40, s=(1, 1), p=(0, 0, 0)):
    """Bentuk bubut dari profil (jari-jari, tinggi)."""
    v, f = [], []
    for r, z in profil:
        for i in range(seg):
            a = i / seg * math.tau; v.append((p[0] + math.cos(a) * r * s[0], p[1] + math.sin(a) * r * s[1], p[2] + z))
    for j in range(len(profil) - 1):
        for i in range(seg):
            k = (i + 1) % seg; f.append((j * seg + i, j * seg + k, (j + 1) * seg + k, (j + 1) * seg + i))
    f += [tuple(reversed(range(seg))), tuple(range((len(profil) - 1) * seg, len(profil) * seg))]
    m = bpy.data.meshes.new('p'); m.from_pydata(v, [], f); o = bpy.data.objects.new('p', m); bpy.context.collection.objects.link(o); pilih(o)
    return o


def lebur(os, voxel, halus, sisa):
    """Gabung beberapa bentuk jadi satu kulit yang menyambung mulus."""
    pilih(*os); bpy.ops.object.join(); o = bpy.context.object
    r = o.modifiers.new('r', 'REMESH'); r.mode = 'VOXEL'; r.voxel_size = voxel
    s = o.modifiers.new('s', 'SMOOTH'); s.factor = 0.5; s.iterations = halus
    d = o.modifiers.new('d', 'DECIMATE'); d.ratio = sisa
    return o


# ------------------------------------------------------------------ bayangan halus (AO) dipanggang ke titik-titiknya
def simpan(berkas, palet, jatah, rangka=None, jarak=.22):
    """rangka: [(nama, induk, pangkal, ujung)]; o['tulang'] = daftar bit tulang yang boleh menggerakkan benda itu."""
    adegan = bpy.context.scene
    adegan.render.engine = 'CYCLES'; adegan.cycles.device = 'CPU'; adegan.cycles.samples = 48
    dunia = bpy.data.worlds.new('d'); adegan.world = dunia
    dunia.light_settings.distance = jarak
    hasil = {}
    for nama, os in bagian.items():
        for o in os:
            idx = o.data.attributes.new('palet', 'INT', 'POINT'); idx.data.foreach_set('value', [o['warna']] * len(o.data.vertices))
            if rangka:
                b = o.data.attributes.new('tulang', 'INT', 'POINT'); b.data.foreach_set('value', [o.get('tulang', 1)] * len(o.data.vertices))
        pilih(*os); bpy.ops.object.join(); o = bpy.context.object; o.name = nama
        d = o.modifiers.new('d', 'DECIMATE'); d.ratio = min(1, jatah[nama] / sum(len(f.vertices) - 2 for f in o.data.polygons)); d.use_collapse_triangulate = True; bpy.ops.object.modifier_apply(modifier='d')
        a = o.data.color_attributes.new('ao', 'BYTE_COLOR', 'POINT'); o.data.color_attributes.active_color = a
        if not o.data.materials:
            o.data.materials.append(bpy.data.materials.new('m'))
        for q in bpy.data.objects:
            q.hide_render = q is not o
        bpy.ops.object.bake(type='AO', target='VERTEX_COLORS')
        hasil[nama] = o
    for q in bpy.data.objects:
        q.hide_render = False

    # ------------------------------------------------------------------ simpan ringkas: posisi 16 bit, arah 8 bit, palet, AO
    keluar, total = {}, 0
    for nama, o in hasil.items():
        m = o.data; m.calc_loop_triangles(); nv = len(m.vertices)
        p = np.empty(nv * 3); m.vertices.foreach_get('co', p); p = p.reshape(-1, 3)[:, [0, 2, 1]]
        nr = np.array([v.vector for v in m.vertex_normals]).reshape(-1, 3)[:, [0, 2, 1]]
        ao = np.empty(nv * 4, np.float32); m.color_attributes['ao'].data.foreach_get('color', ao); ao = ao.reshape(-1, 4)[:, 0]
        pal = np.empty(nv, np.int32); m.attributes['palet'].data.foreach_get('value', pal)
        t = np.empty(len(m.loop_triangles) * 3, np.int32); m.loop_triangles.foreach_get('vertices', t); t = t.reshape(-1, 3)[:, ::-1]
        assert nv < 65536
        skala = max(1, float(abs(p).max()) * 1.0001)
        enk = lambda x, d: base64.b64encode(np.ascontiguousarray(x).astype(d).tobytes()).decode()
        keluar[nama] = {'p': enk(np.round(p / skala * 32767), '<i2'), 'n': enk(np.round(np.clip(nr, -1, 1) * 127), 'i1'), 'w': enk(pal, 'u1'), 'a': enk(np.clip(ao * 255, 0, 255), 'u1'), 'i': enk(t, '<u2')}
        if skala > 1:
            keluar[nama]['s'] = round(skala, 6)
        if rangka and nama in rangka:
            q = p[:, [0, 2, 1]]; bit = np.empty(nv, np.int32); m.attributes['tulang'].data.foreach_get('value', bit); d = np.full((nv, len(rangka[nama])), 1e9)
            for k, (_, _, a, b) in enumerate(rangka[nama]):
                a, b = np.array(a), np.array(b); ab = b - a; u = np.clip(((q - a) @ ab) / (ab @ ab), 0, 1)[:, None]; d[:, k] = np.where(bit >> k & 1, np.linalg.norm(q - a - u * ab, axis=1) + .004, 1e9)
            w = 1 / d ** 5; urut = np.argsort(-w, axis=1)[:, :4]; w = np.take_along_axis(w, urut, 1); w /= w.sum(1, keepdims=True); w = np.round(w * 255); w[:, 0] += 255 - w.sum(1)
            keluar[nama] |= {'ti': enk(urut, 'u1'), 'tw': enk(w, 'u1'), 'rangka': [[n, i, [round(c, 4) for c in (a[0], a[2], a[1])]] for n, i, a, _ in rangka[nama]]}
        total += len(t); print(nama, nv, 'titik', len(t), 'segitiga, AO rata2', round(float(ao.mean()), 2))
    tuju = MODEL / berkas; tuju.parent.mkdir(exist_ok=True)
    tuju.write_text(json.dumps({'palet': palet, 'bagian': keluar}, separators=(',', ':')))
    print('total', total, 'segitiga,', tuju.stat().st_size // 1024, 'KB')
    return hasil


def lin(h):
    c = [int(h[i:i + 2], 16) / 255 for i in (1, 3, 5)]
    return [x / 12.92 if x <= .04045 else ((x + .055) / 1.055) ** 2.4 for x in c]


def warnai(hasil, palet):
    """palet: daftar warna #RRGGBB lengkap. Buat dilihat di gambar uji saja."""
    warna = np.array([lin(h) for h in palet]); mat = bpy.data.materials.new('tampil'); mat.use_nodes = True; nt = mat.node_tree
    bsdf = next(x for x in nt.nodes if x.type == 'BSDF_PRINCIPLED'); bsdf.inputs['Roughness'].default_value = .6
    at = nt.nodes.new('ShaderNodeAttribute'); at.attribute_name = 'jadi'; nt.links.new(at.outputs['Color'], bsdf.inputs['Base Color'])
    for o in hasil.values():
        m = o.data; pal = np.empty(len(m.vertices), np.int32); m.attributes['palet'].data.foreach_get('value', pal)
        c = np.ones((len(pal), 4), np.float32); c[:, :3] = warna[pal]; x = m.color_attributes.new('jadi', 'FLOAT_COLOR', 'POINT'); x.data.foreach_set('color', c.ravel()); m.materials.clear(); m.materials.append(mat)
        o.hide_render = True


def salin(o, p, s=(1, 1, 1), rot=(0, 0, 0)):
    q = o.copy(); q.location = p; q.scale = s; q.rotation_euler = rot; q.hide_render = False; bpy.context.collection.objects.link(q); return q


def potret(berkas, dari, ke, ukuran=(560, 680), lensa=60):
    adegan = bpy.context.scene
    if 'kam' not in bpy.data.objects:
        bpy.ops.mesh.primitive_plane_add(size=30); lantai = bpy.context.object; ml = bpy.data.materials.new('l'); ml.use_nodes = True; next(x for x in ml.node_tree.nodes if x.type == 'BSDF_PRINCIPLED').inputs['Base Color'].default_value = (.55, .62, .72, 1); lantai.data.materials.append(ml)
        adegan.world.use_nodes = True; next(x for x in adegan.world.node_tree.nodes if x.type == 'BACKGROUND').inputs[0].default_value = (.55, .62, .75, 1)
        m = bpy.data.lights.new('m', 'SUN'); m.energy = 2.6; m.angle = .15; mo = bpy.data.objects.new('m', m); mo.rotation_euler = (.7, .1, 2.5); bpy.context.collection.objects.link(mo)
        k = bpy.data.objects.new('kam', bpy.data.cameras.new('kam')); bpy.context.collection.objects.link(k); adegan.camera = k
    k = bpy.data.objects['kam']; k.data.lens = lensa; k.location = dari; k.rotation_euler = (Vector(ke) - Vector(dari)).to_track_quat('-Z', 'Y').to_euler()
    adegan.render.resolution_x, adegan.render.resolution_y = ukuran; adegan.cycles.samples = 24; adegan.view_settings.view_transform = 'Standard'; adegan.cycles.use_denoising = False
    adegan.render.filepath = str(berkas); bpy.ops.render.render(write_still=True)
