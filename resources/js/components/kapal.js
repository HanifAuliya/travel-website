// Kapal Hantu Nusantara: gerak & kamera, jarak pandang, tombol aksi, tugas mini.
// Keadaan game (peran, tugas, mayat, sabotase) dibaca dari #kapal-status yang dirender ulang Livewire;
// posisi semua orang lewat POST /game/kapal/gerak: tiap ±250 ms kalau lagi jalan, ±700 ms kalau diam.

const KECEPATAN = 270;
const TUNDA = 0.45; // detik, awal: orang lain digambar sedikit di belakang biar selalu ada dua titik buat dihaluskan (lalu menyesuaikan jaringan)

/** Posisi tokoh lain pada jam server `jam`, di antara dua kiriman yang mengapitnya. */
function putarUlang(n, jam) {
    const b = n.buf;
    let i = b.length - 1;
    while (i > 0 && b[i - 1].t > jam) i--;
    const sesudah = b[i];
    const sebelum = b[i - 1];
    let x = sesudah.x;
    let y = sesudah.y;
    let jalan = sesudah.g;
    if (sebelum && jam >= sebelum.t && jam <= sesudah.t) {
        const f = (jam - sebelum.t) / Math.max(0.001, sesudah.t - sebelum.t);
        x = sebelum.x + (sesudah.x - sebelum.x) * f;
        y = sebelum.y + (sesudah.y - sebelum.y) * f;
        jalan = sebelum.g || sesudah.g;
    } else if (jam > sesudah.t && sebelum && sesudah.g) {
        // Kiriman berikutnya telat sedikit: terusin arah geraknya sebentar
        const v = Math.min(jam - sesudah.t, 0.2) / Math.max(0.001, sesudah.t - sebelum.t);
        x = sesudah.x + (sesudah.x - sebelum.x) * v;
        y = sesudah.y + (sesudah.y - sebelum.y) * v;
    } else if (jam < b[0].t) {
        x = b[0].x; y = b[0].y;
    }
    n.a = (sebelum && jam < sesudah.t ? sebelum : sesudah).a;
    n.h = (sebelum && jam < sesudah.t ? sebelum : sesudah).h;
    // Koreksi kecil dihaluskan; loncatan besar (lorong, kumpul) langsung
    const beda = Math.hypot(x - n.x, y - n.y);
    const f = beda > 200 ? 1 : 0.3;
    n.x += (x - n.x) * f; n.y += (y - n.y) * f; n.g = jalan; n.v = sesudah.v;
}
const PANDANG = { awak: 330, penyusup: 430, gelap: 140 };

let audio = null;
function bunyi(nada, lama = 0.12, jenis = 'sine', keras = 0.12, jeda = 0) {
    try {
        audio ??= new (window.AudioContext || window.webkitAudioContext)();
        const t = audio.currentTime + jeda;
        const o = audio.createOscillator();
        const g = audio.createGain();
        o.type = jenis;
        o.frequency.setValueAtTime(nada, t);
        g.gain.setValueAtTime(keras, t);
        g.gain.exponentialRampToValueAtTime(0.001, t + lama);
        o.connect(g).connect(audio.destination);
        o.start(t);
        o.stop(t + lama);
    } catch (e) { /* tanpa suara */ }
}
const suara = {
    langkah: () => bunyi(180 + Math.random() * 40, 0.05, 'triangle', 0.03),
    beres: () => { bunyi(660, 0.12, 'triangle'); bunyi(880, 0.18, 'triangle', 0.12, 0.1); bunyi(1320, 0.25, 'triangle', 0.1, 0.2); },
    klik: () => bunyi(520, 0.06, 'square', 0.05),
    salah: () => bunyi(140, 0.25, 'sawtooth', 0.08),
    tebas: () => { bunyi(900, 0.08, 'sawtooth', 0.15); bunyi(120, 0.5, 'sawtooth', 0.15, 0.06); },
    alarm: () => { for (let i = 0; i < 4; i++) { bunyi(740, 0.18, 'square', 0.08, i * 0.36); bunyi(520, 0.18, 'square', 0.08, i * 0.36 + 0.18); } },
    gong: () => { bunyi(196, 1.6, 'sine', 0.25); bunyi(392, 1.2, 'sine', 0.08); },
    lubang: () => bunyi(300, 0.2, 'triangle', 0.08),
};

/** Buat kolom chat: alasan chat dikunci di Kapal Hantu (atau null kalau boleh). Sama dengan Obrolan::kunci. */
window.kunciChatKapal = () => {
    const el = document.getElementById('kapal-status');
    if (! el) return null;
    const st = JSON.parse(el.dataset.s);
    if (st.fase === 'selesai') return null;
    if (st.fase !== 'rapat') return 'Chat cuma bisa pas rapat 🤫';
    return st.ikut && ! st.hidup ? 'Hantu nggak bisa ikut ngobrol 👻' : null;
};

export function awakHtml(o, kelas = '') {
    const kepala = o.foto
        ? `<img src="${o.foto}" alt="" class="w-full h-full object-cover" draggable="false">`
        : `<span class="emoji-awak">${o.emoji ?? '🙂'}</span>`;
    return `<span class="awak-kapal relative inline-block ${kelas}" style="--w:${o.warna[0]};--wg:${o.warna[1]}">
<svg viewBox="0 0 100 115" class="absolute inset-0 w-full h-full overflow-visible"><ellipse cx="50" cy="109" rx="30" ry="5" fill="rgba(0,0,0,.25)"/>
<rect class="kaki kaki-a" x="29" y="84" width="16" height="24" rx="7" fill="var(--wg)" stroke="#1E1E1E" stroke-width="3"/>
<rect class="kaki kaki-b" x="55" y="84" width="16" height="24" rx="7" fill="var(--wg)" stroke="#1E1E1E" stroke-width="3"/>
<ellipse cx="16" cy="66" rx="8" ry="12" fill="var(--wg)" stroke="#1E1E1E" stroke-width="3"/><ellipse cx="84" cy="66" rx="8" ry="12" fill="var(--wg)" stroke="#1E1E1E" stroke-width="3"/>
<path d="M20 62 C20 44 32 40 50 40 C68 40 80 44 80 62 L80 82 C80 94 70 98 50 98 C30 98 20 94 20 82 Z" fill="var(--w)" stroke="#1E1E1E" stroke-width="3.5"/>
<path d="M66 46 C76 50 78 58 78 66 L78 82 C78 90 72 94 64 96 C70 88 71 70 66 46 Z" fill="var(--wg)" opacity=".55"/>
<path d="M33 42 L50 64 L67 42 Z" fill="#FFF8EC" stroke="#1E1E1E" stroke-width="3" stroke-linejoin="round"/>
<path d="M44 58 L50 66 L56 58 L52 74 L48 74 Z" fill="#E5484D" stroke="#1E1E1E" stroke-width="2.5" stroke-linejoin="round"/><circle cx="50" cy="82" r="2.6" fill="#1E1E1E" opacity=".6"/></svg>
<span class="kepala-awak absolute left-1/2 -translate-x-1/2 rounded-full overflow-hidden border-[2.5px] border-charcoal-900 bg-cream-200 grid place-items-center">${kepala}</span>
<svg viewBox="0 0 100 115" class="absolute inset-0 w-full h-full overflow-visible pointer-events-none"><path d="M28 14 C30 2 70 2 72 14 Z" fill="#FFF8EC" stroke="#1E1E1E" stroke-width="3" stroke-linejoin="round"/>
<rect x="26" y="12" width="48" height="7" rx="3.5" fill="var(--w)" stroke="#1E1E1E" stroke-width="3"/><circle cx="50" cy="3.5" r="4" fill="var(--w)" stroke="#1E1E1E" stroke-width="2.5"/></svg></span>`;
}

const acak = (a, b) => a + Math.random() * (b - a);
const kocok = (arr) => arr.map((v) => [Math.random(), v]).sort((p, q) => p[0] - q[0]).map((p) => p[1]);

export function kapalHantu(cfg) {
    // Keadaan per frame (di luar Alpine biar nggak berat)
    const S = {
        me: { x: cfg.meja[0], y: cfg.meja[1], a: 1, g: 0, v: 0, h: 0, t: 0 } /* h = arah hadap, t = dongak: cuma pandangan mata sendiri */, p: undefined, siap: false, kirim: false, terakhirKirim: 0,
        node: {}, mayatNode: {}, status: null, statusMentah: '', kejSeq: null, tombol: {}, stik: null, langkah: 0,
        akhirBocor: 0, akhirBunuh: 0, akhirSabotase: 0, beresLokal: {}, frame: null, jalanTerakhir: 0, skala: 1,
    };
    const rects = [...Object.values(cfg.ruang).map((r) => r.slice(1)), ...cfg.lorong];
    const bisaDiinjak = (x, y) => rects.some(([a, b, w, h]) => x >= a + cfg.jari && x <= a + w - cfg.jari && y >= b + cfg.jari && y <= b + h - cfg.jari);
    // Titik lantai terdekat (buat keluar lorong / kalau sampai nyangkut di dinding)
    const lantaiTerdekat = (x, y) => {
        if (bisaDiinjak(x, y)) return [x, y];
        let best = null;
        for (const [a, b, w, h] of rects) {
            const px = Math.min(Math.max(x, a + cfg.jari + 2), a + w - cfg.jari - 2);
            const py = Math.min(Math.max(y, b + cfg.jari + 2), b + h - cfg.jari - 2);
            const d = Math.hypot(px - x, py - y);
            if (w > cfg.jari * 2 + 4 && h > cfg.jari * 2 + 4 && (! best || d < best[2])) best = [px, py, d];
        }
        return best ? [best[0], best[1]] : [x, y];
    };
    const jarak = (a, b) => Math.hypot(a.x - b.x, a.y - b.y);

    return {
        peta: false, spanduk: null, tumbang: false, mini: null, menuSabotase: false, stik: { x: 0, y: 0 },
        saya: { x: cfg.meja[0], y: cfg.meja[1] }, hidup: true, penyusup: false, daftarTugas: [], titikPerbaiki: [], sabotase: null,
        sisaBocor: 0, jedaBunuh: 0, jedaSabotase: 0, targetBunuh: null, mayatDekat: null, lubangDekat: null,
        pilihLubang: null, bisaPakai: false, labelPakai: 'Pakai', ikonPakai: '✋', warnaSaya: '#fff', fase: 'jalan',
        fps: cfg.pandang === 'mata', siap3d: false, sudahNengok: false, panduan: false, gong: false, terkunci: false, ruangKini: '', tujuan: null,

        init() {
            this.bacaStatus(true);
            this.pantau = setInterval(() => this.bacaStatus(false), 200);
            this.tekan = (e) => this.tombol(e, true);
            this.lepas = (e) => this.tombol(e, false);
            window.addEventListener('keydown', this.tekan);
            window.addEventListener('keyup', this.lepas);
            if (this.fps) this.pasangMata();
            try { this.panduan = ! localStorage.getItem('kapal-panduan-2'); } catch { /* mode privat */ }
            let lalu = performance.now();
            const putar = (t) => {
                S.asli = (t - lalu) / 1000;
                const dt = Math.min(0.05, S.asli);
                lalu = t;
                this.langkah(dt, t);
                S.frame = requestAnimationFrame(putar);
            };
            S.frame = requestAnimationFrame(putar);
            this.kirimPosisi();
            this.detik = setInterval(() => this.hitungJeda(), 250);
        },
        destroy() {
            cancelAnimationFrame(S.frame);
            clearInterval(this.pantau);
            clearInterval(this.detik);
            clearTimeout(this.tKirim);
            window.removeEventListener('keydown', this.tekan);
            window.removeEventListener('keyup', this.lepas);
            S.mati = true;
            this.lepasMata?.();
            S.dunia?.tutup();
            S.dunia = null;
        },

        // ---------------------------------------------------------------- pandangan mata sendiri (3D)
        async pasangMata() {
            const layar = this.$refs.layar;
            const lihat = (dx, dy, peka) => {
                if (S.status?.fase !== 'jalan' || this.mini || this.panduan) return;
                S.me.h = Math.atan2(Math.sin(S.me.h - dx * peka), Math.cos(S.me.h - dx * peka));
                S.me.t = Math.max(-1, Math.min(0.9, S.me.t - dy * peka * 0.85));
            };
            // Komputer: klik sekali buat mengunci mouse. HP: geser layar di mana saja di luar tombol.
            let jari = null;
            const turun = (e) => {
                if (e.pointerType === 'mouse') { // klik di mana saja di layar game (kecuali tombol) = mouse masuk game
                    if (document.pointerLockElement === this.$refs.kanvas3d) this.klikUtama();
                    else if (! e.target.closest('button, input, a') && ! this.butuhMouse()) this.kunciMouse();
                }
                if (e.target !== this.$refs.kanvas3d) return;
                jari ??= { id: e.pointerId, x: e.clientX, y: e.clientY, sentuh: e.pointerType !== 'mouse' };
            };
            const geser = (e) => {
                if (document.pointerLockElement === this.$refs.kanvas3d) { lihat(Math.max(-120, Math.min(120, e.movementX)), Math.max(-120, Math.min(120, e.movementY)), 0.0024); return; }
                if (! jari || e.pointerId !== jari.id) return;
                lihat(e.clientX - jari.x, e.clientY - jari.y, jari.sentuh ? 0.0068 : 0.005);
                this.sudahNengok = true;
                jari.x = e.clientX; jari.y = e.clientY;
            };
            const naik = (e) => { if (jari?.id === e.pointerId) jari = null; };
            const kunci = () => {
                this.terkunci = document.pointerLockElement === this.$refs.kanvas3d;
                if (this.terkunci) S.balikKunci = false;
            };
            layar.addEventListener('pointerdown', turun);
            window.addEventListener('pointermove', geser);
            window.addEventListener('pointerup', naik);
            window.addEventListener('pointercancel', naik);
            document.addEventListener('pointerlockchange', kunci);
            this.lepasMata = () => {
                window.removeEventListener('pointermove', geser);
                window.removeEventListener('pointerup', naik);
                window.removeEventListener('pointercancel', naik);
                document.removeEventListener('pointerlockchange', kunci);
                this.bukaKunci();
            };
            const { buatKapal3D } = await import('./kapal3d');
            if (S.mati) return;
            S.dunia = buatKapal3D(this.$refs.kanvas3d, cfg, S); if (window.__uji) window.__S = S;
            this.siap3d = true;
        },
        tutupPanduan() {
            this.panduan = false;
            try { localStorage.setItem('kapal-panduan-2', '1'); } catch { /* mode privat */ }
        },
        /** Lepas mouse sebentar (misi, panduan, rapat); dikunci lagi sendiri begitu balik jalan */
        bukaKunci() {
            if (! document.pointerLockElement) return;
            S.balikKunci = true;
            document.exitPointerLock();
        },
        butuhMouse() {
            return S.status.fase !== 'jalan' || !! this.mini || this.panduan;
        },
        kunciMouse() {
            const k = this.$refs.kanvas3d;
            if (! k?.requestPointerLock || document.pointerLockElement || ! document.hasFocus()) return;
            S.balikKunci = false; // sekali coba; kalau ditolak browser, klik / tombol jalan berikutnya mencoba lagi
            try { k.requestPointerLock()?.catch?.(() => {}); } catch { /* tanpa kunci: pakai seret */ }
        },
        pukulGong() {
            this.gong = false;
            if (S.pakai?.jenis === 'darurat') this.$wire.aksi('darurat');
        },
        /** Klik kiri: yang paling mendesak dulu */
        klikUtama() {
            if (this.gong || this.peta || this.menuSabotase || this.pilihLubang) return;
            if (this.mayatDekat) this.lapor();
            else if (this.targetBunuh && ! this.jedaBunuh) this.bunuh();
            else if (this.bisaPakai) this.pakai();
        },
        gambarMata(dt, t) {
            const D = S.dunia, me = S.me;
            if (! D) return;
            if (this.butuhMouse()) this.bukaKunci();
            else if (S.balikKunci && ! document.pointerLockElement && ! document.querySelector('.swal2-container')) this.kunciMouse();
            D.gambar(dt, S.asli, this);
            D.petaKecil(this.$refs.petaKecil, this);
            if (this.peta) this.saya = { x: Math.round(me.x), y: Math.round(me.y) };
            if (t - (S.cekMata ?? 0) < 100) return;
            S.cekMata = t;
            this.ruangKini = Object.values(cfg.ruang).find((r) => me.x >= r[1] && me.x <= r[1] + r[3] && me.y >= r[2] && me.y <= r[2] + r[4])?.[0] ?? 'Lorong';
            // Panah ke tujuan terdekat: perbaikan dulu, baru tugas
            const tuju = this.titikPerbaiki.length && S.status.hidup ? this.titikPerbaiki : (! this.penyusup && this.hidup ? this.daftarTugas.filter((q) => ! q.beres) : []);
            const q = [...tuju].sort((a, b) => jarak(a, me) - jarak(b, me))[0];
            this.tujuan = q ? { nama: q.nama ?? cfg.perbaiki[q.k][0], bahaya: ! q.nama, jauh: Math.round(jarak(q, me) / 60), putar: Math.round(-D.sudut(q) * 57.3) } : null;
            // Langkah kaki dekat yang nggak kelihatan: tepi layar menyala (nggak bilang siapa)
            const sisi = { kiri: 0, kanan: 0, belakang: 0 };
            if (S.status.fase === 'jalan' && this.hidup && ! me.v) {
                for (const [id, n] of Object.entries(S.node)) {
                    if (Number(id) === cfg.saya || ! n.o.hidup || n.o.keluar || n.v) continue;
                    const d = jarak(n, me), a = D.sudut(n);
                    if (d > 270 || Math.abs(a) < 0.75 || ! D.kelihatan(me, n)) continue;
                    const s = Math.abs(a) > 2.2 ? 'belakang' : a > 0 ? 'kiri' : 'kanan';
                    sisi[s] = Math.max(sisi[s], 1 - d / 330);
                }
            }
            for (const [s, v] of Object.entries(sisi)) this.$refs['dekat_' + s].style.opacity = v.toFixed(2);
        },

        // ---------------------------------------------------------------- status dari Livewire
        bacaStatus(awal) {
            const el = document.getElementById('kapal-status');
            if (! el || el.dataset.s === S.statusMentah) {
                return;
            }
            S.statusMentah = el.dataset.s;
            const st = JSON.parse(S.statusMentah);
            const lama = S.status;
            S.status = st;
            this.fase = st.fase;
            if (st.fase !== 'jalan') this.gong = false;
            this.penyusup = st.penyusup;
            if (lama && lama.hidup && ! st.hidup && st.fase === 'jalan') {
                suara.tebas();
                const lama = S.dunia ? 1150 : 0; // mata sendiri: lihat dulu siapa yang nerkam
                S.dunia?.tumbang();
                S.beku = performance.now() + lama;
                setTimeout(() => (this.tumbang = true), lama);
                setTimeout(() => (this.tumbang = false), lama + 3200);
            }
            this.hidup = st.hidup;
            this.sabotase = st.sabotase;
            S.akhirBocor = st.sisaBocor ? Date.now() + st.sisaBocor * 1000 : 0;
            S.akhirBunuh = Date.now() + st.jedaBunuh * 1000;
            S.akhirSabotase = Date.now() + st.jedaSabotase * 1000;
            this.hitungJeda();
            this.daftarTugas = Object.entries(st.tugas).map(([k, beres]) => ({
                k, nama: cfg.tugas[k][0], ruang: cfg.ruang[cfg.tugas[k][1]][0], x: cfg.tugas[k][2], y: cfg.tugas[k][3], beres: beres || !! S.beresLokal[k],
            }));
            this.titikPerbaiki = st.sabotase
                ? Object.entries(cfg.perbaiki).filter(([k, p]) => p[1] === st.sabotase.jenis && ! st.sabotase.beres.includes(k)).map(([k, p]) => ({ k, x: p[2], y: p[3] }))
                : [];
            const saya = st.orang[cfg.saya];
            if (saya) {
                this.warnaSaya = saya.warna[0];
            }
            this.susunOrang(st);
            this.susunMayat(st);
            this.susunTitik();
            if (st.fase !== 'jalan') {
                this.tutupMini(true);
                this.menuSabotase = false;
            }
            // Kejadian baru → spanduk
            const kej = st.kejadian;
            if (awal) {
                S.kejSeq = kej?.seq ?? 0;
                const kunci = 'kapal-intro-' + cfg.mulai;
                if (st.fase === 'jalan' && ! sessionStorage.getItem(kunci)) {
                    sessionStorage.setItem(kunci, '1');
                    this.introPeran(st);
                }
            } else if (kej && kej.seq !== S.kejSeq) {
                S.kejSeq = kej.seq;
                this.kejadian(kej, st);
            }
        },

        penandaPeta() {
            let h = '';
            if (! this.penyusup && this.hidup) {
                for (const t of this.daftarTugas.filter((t) => ! t.beres)) h += `<circle cx="${t.x}" cy="${t.y}" r="22" fill="#F5B700" stroke="#1E1E1E" stroke-width="5" class="kedip-bahaya"/>`;
            }
            for (const p of this.titikPerbaiki) h += `<circle cx="${p.x}" cy="${p.y}" r="28" fill="#E5484D" stroke="#fff" stroke-width="6" class="kedip-bahaya"/>`;
            return h + `<circle cx="${this.saya.x}" cy="${this.saya.y}" r="26" fill="${this.warnaSaya}" stroke="#fff" stroke-width="7"/>`;
        },

        nama(id) {
            return S.status?.orang[id]?.nama ?? '?';
        },

        tampilSpanduk(isi, lama = 2600) {
            this.spanduk = { ...isi, n: Date.now() };
            clearTimeout(this.tSpanduk);
            this.tSpanduk = setTimeout(() => (this.spanduk = null), lama);
        },

        introPeran(st) {
            const teman = Object.entries(st.orang).filter(([id, o]) => o.teman || (! st.penyusup && Number(id) === cfg.saya));
            const tokoh = (st.penyusup ? teman : Object.entries(st.orang))
                .slice(0, 8).map(([, o]) => `<span class="w-12 h-14 sm:w-16 sm:h-[4.6rem] inline-block">${awakHtml(o, 'w-full h-full')}</span>`).join('');
            this.tampilSpanduk(st.penyusup
                ? { judul: 'Penyusup', warna: 'text-[#FF6B6B]', isi: 'Singkirkan awak kapal tanpa ketahuan 🗡️', latar: 'bg-[#2A0508]/90', tokoh }
                : { judul: 'Awak Kapal', warna: 'text-[#7EE0A6]', isi: 'Ada penyusup di antara kita. Kerjain tugas & waspada!', latar: 'bg-[#0E2A47]/90', tokoh }, 3800);
            suara.gong();
        },

        kejadian(k, st) {
            const o = (id) => st.orang[id];
            if (k.jenis === 'lapor' || k.jenis === 'darurat') {
                const tokoh = o(k.pemain) ? `<span class="w-20 h-24 inline-block goyang-kapal">${awakHtml(o(k.pemain), 'w-full h-full')}</span>` : '';
                this.tampilSpanduk(k.jenis === 'lapor'
                    ? { judul: '💀 Mayat Ditemukan!', warna: 'text-[#FF6B6B]', isi: `${this.nama(k.pemain)} nemuin ${this.nama(k.mayat)}`, latar: 'bg-[#2A0508]/85', tokoh }
                    : { judul: '📢 Rapat Darurat!', warna: 'text-[#F5B700]', isi: `${this.nama(k.pemain)} mukul gong rapat`, latar: 'bg-[#0E2A47]/85', tokoh }, 2400);
                k.jenis === 'lapor' ? suara.alarm() : suara.gong();
            } else if (k.jenis === 'sabotase' && ! st.penyusup) {
                this.tampilSpanduk({ judul: k.sabotase === 'gelap' ? '🕯️ Lentera Padam!' : '🌊 Air Bocor!', warna: 'text-[#FF6B6B]', isi: (k.sabotase === 'gelap' ? 'Perbaiki panel di ' + cfg.tempat.gelap : 'Tambal di ' + cfg.tempat.bocor + ' sebelum 45 detik'), latar: 'bg-black/40' }, 2000);
                suara.alarm();
            } else if (k.jenis === 'beres') {
                bunyi(880, 0.2, 'triangle', 0.1);
            }
        },

        // ---------------------------------------------------------------- tokoh di peta
        susunOrang(st) {
            const wadah = this.$refs.orang;
            for (const [idTeks, o] of Object.entries(st.orang)) {
                const id = Number(idTeks);
                let n = S.node[id];
                if (! n) {
                    const el = document.createElement('div');
                    el.className = 'tokoh-kapal absolute left-0 top-0';
                    el.innerHTML = `<div class="badan-tokoh">${awakHtml(o, 'w-[60px] h-[69px]')}</div><div class="nama-tokoh"></div>`;
                    wadah.appendChild(el);
                    n = S.node[id] = { el, x: cfg.meja[0], y: cfg.meja[1], tx: cfg.meja[0], ty: cfg.meja[1], a: 1, g: 0, v: 0, baru: true };
                }
                n.o = o;
                n.el.querySelector('.nama-tokoh').textContent = o.nama;
                n.el.classList.toggle('teman-penyusup', !! o.teman && id !== cfg.saya);
                n.el.classList.toggle('hantu-kapal', ! o.hidup);
            }
        },

        susunMayat(st) {
            const ada = new Set();
            for (const m of st.mayat) {
                ada.add(m.id);
                if (! S.mayatNode[m.id] && st.orang[m.id]) {
                    const el = document.createElement('div');
                    el.className = 'mayat-kapal absolute';
                    el.style.transform = `translate(${m.x - 34}px, ${m.y - 30}px)`;
                    el.innerHTML = `<div class="rebah">${awakHtml(st.orang[m.id], 'w-[60px] h-[69px]')}</div><div class="bintang-mayat">💫</div>`;
                    this.$refs.mayat.appendChild(el);
                    S.mayatNode[m.id] = el;
                }
            }
            for (const [id, el] of Object.entries(S.mayatNode)) {
                if (! ada.has(Number(id))) {
                    el.remove();
                    delete S.mayatNode[id];
                }
            }
        },

        susunTitik() {
            const ikon = { kompas: '🧭', peta: '🗺️', masak: '🍲', rempah: '⚖️', tali: '🪢', lentera: '🏮', pompa: '💧', jangkar: '⚓', jaring: '🕸️', lipat: '👕', mesiu: '💣' };
            let html = '';
            if (! this.penyusup && this.hidup) {
                for (const t of this.daftarTugas.filter((t) => ! t.beres)) {
                    html += `<div class="titik-tugas" style="left:${t.x}px;top:${t.y}px"><span>${ikon[t.k] ?? '❗'}</span></div>`;
                }
            }
            for (const p of this.titikPerbaiki) {
                html += `<div class="titik-tugas titik-bahaya" style="left:${p.x}px;top:${p.y}px"><span>${this.sabotase?.jenis === 'gelap' ? '🕯️' : '🔧'}</span></div>`;
            }
            if (this.$refs.titik.innerHTML !== html) {
                this.$refs.titik.innerHTML = html;
            }
        },

        hitungJeda() {
            const now = Date.now();
            this.sisaBocor = S.akhirBocor ? Math.max(0, Math.ceil((S.akhirBocor - now) / 1000)) : 0;
            this.jedaBunuh = Math.max(0, Math.ceil((S.akhirBunuh - now) / 1000));
            this.jedaSabotase = Math.max(0, Math.ceil((S.akhirSabotase - now) / 1000));
        },

        // ---------------------------------------------------------------- input
        tombol(e, turun) {
            if (e.target?.closest?.('input, textarea, [contenteditable]')) {
                return;
            }
            const k = e.key.toLowerCase();
            if (this.mini) { // di dalam misi: Spasi menekan / menahan tombol utamanya, panah buat memilah
                const b = this.$refs.arenaMini.querySelector(k === ' ' ? '[data-spasi]' : `[data-tuts="${k}"]`);
                if (k === ' ' || b) e.preventDefault();
                if (b && ! e.repeat) { if (b.dataset.spasi === 'tahan') b.dispatchEvent(new CustomEvent(turun ? 'tahan' : 'lepas')); else if (turun) b.click(); }
                if (k === 'escape' && turun) this.tutupMini();
                if (turun) return;
            }
            if (this.fps && (k === 'arrowleft' || k === 'arrowright')) { // panah kiri/kanan = menengok
                S.tombol[k] = turun;
                e.preventDefault();
                return;
            }
            if (this.gong && turun) {
                if (k === ' ' || k === 'e' || k === 'enter') { if (! e.repeat) this.pukulGong(); e.preventDefault(); return; }
                this.gong = false; // tombol lain (termasuk jalan) = batal
                if (k === 'escape') return;
            }
            const arah = { w: 'atas', arrowup: 'atas', s: 'bawah', arrowdown: 'bawah', a: 'kiri', arrowleft: 'kiri', d: 'kanan', arrowright: 'kanan' }[k];
            if (arah) {
                // Mouse di luar game (baru mulai / Esc / pindah jendela): begitu jalan, langsung masuk game
                if (turun && ! e.repeat && this.fps && ! this.terkunci && ! this.butuhMouse()) this.kunciMouse();
                S.tombol[arah] = turun;
                e.preventDefault();
                return;
            }
            if (! turun) {
                return;
            }
            if (k === 'e' || k === ' ') { this.bisaPakai && this.pakai(); e.preventDefault(); }
            else if (k === 'r') { this.mayatDekat && this.lapor(); }
            else if (k === 'q') { this.bunuh(); }
            else if (k === 'm') { this.peta = ! this.peta; }
            else if (k === 'h') { this.panduan ? this.tutupPanduan() : (this.panduan = true, this.bukaKunci()); }
            else if (k === 'f') { this.penyusup && this.hidup && (S.me.v || this.lubangDekat !== null) && this.lewatLubang(); }
            else if (k === 'x') { this.penyusup && this.hidup && ! this.jedaSabotase && ! this.sabotase && (this.menuSabotase = ! this.menuSabotase); }
            else if (this.menuSabotase && (k === '1' || k === '2')) { this.sabot(k === '1' ? 'gelap' : 'bocor'); }
            else if (this.pilihLubang && /^[1-9]$/.test(k)) { const l = this.pilihLubang[k - 1]; l && this.keLubang(l.j); }
            else if (k === 'escape') { this.tutupMini(); this.panduan && this.tutupPanduan(); this.peta = false; this.menuSabotase = false; }
        },
        stikMulai(e) {
            S.stik = this.$refs.stik.getBoundingClientRect();
            e.target.setPointerCapture?.(e.pointerId);
            this.stikGerak(e);
        },
        stikGerak(e) {
            if (! S.stik) {
                return;
            }
            const r = S.stik;
            let x = (e.clientX - (r.left + r.width / 2)) / (r.width / 2);
            let y = (e.clientY - (r.top + r.height / 2)) / (r.height / 2);
            const p = Math.hypot(x, y);
            if (p > 1) { x /= p; y /= p; }
            this.stik = { x, y };
        },
        stikLepas() {
            S.stik = null;
            this.stik = { x: 0, y: 0 };
        },

        // ---------------------------------------------------------------- tiap frame
        langkah(dt, t) {
            const st = S.status;
            if (! st) {
                return;
            }
            const me = S.me;
            const bebas = st.fase === 'jalan' && ! this.mini && S.siap && ! this.tumbang && ! me.v && ! (S.beku > performance.now());
            let dx = 0;
            let dy = 0;
            if (bebas) {
                dx = (S.tombol.kanan ? 1 : 0) - (S.tombol.kiri ? 1 : 0) + this.stik.x;
                dy = (S.tombol.bawah ? 1 : 0) - (S.tombol.atas ? 1 : 0) + this.stik.y;
                const p = Math.hypot(dx, dy);
                if (p > 1) { dx /= p; dy /= p; }
                if (p < 0.15) { dx = 0; dy = 0; }
                if (this.fps) {
                    me.h += ((S.tombol.arrowleft ? 1 : 0) - (S.tombol.arrowright ? 1 : 0)) * 2.4 * dt;
                    const c = Math.cos(me.h), s = Math.sin(me.h);
                    [dx, dy] = [dx * c + dy * s, dy * c - dx * s]; // maju = ke arah pandang
                }
            }
            const gerak = dx !== 0 || dy !== 0;
            if (gerak) {
                const kec = this.fps ? 235 : KECEPATAN;
                let nx = me.x + dx * kec * dt;
                let ny = me.y + dy * kec * dt;
                if (S.dunia && st.hidup) [nx, ny] = S.dunia.tabrak(nx, ny);
                if (! st.hidup) {
                    me.x = Math.max(40, Math.min(cfg.lebar - 40, nx));
                    me.y = Math.max(40, Math.min(cfg.tinggi - 40, ny));
                } else {
                    if (! bisaDiinjak(me.x, me.y)) {
                        // Nyangkut di dinding (mis. habis dipindah server) → tarik ke lantai terdekat
                        [me.x, me.y] = lantaiTerdekat(me.x, me.y);
                    }
                    if (bisaDiinjak(nx, me.y)) me.x = nx;
                    if (bisaDiinjak(me.x, ny)) me.y = ny;
                }
                if (Math.abs(dx) > 0.1) me.a = dx > 0 ? 1 : -1;
                if (st.hidup && t - S.jalanTerakhir > 260) { S.jalanTerakhir = t; suara.langkah(); }
            }
            me.g = gerak ? 1 : 0;

            // Orang lain diputar ulang ±0,3 detik di belakang jam server, mulus di antara dua posisi yang diketahui
            // Tundaan ikut jaringan: naik cepat kalau data sering telat, turun pelan kalau lancar
            const target = Math.min(1.2, Math.max(0.25, (S.butuh ?? TUNDA) + 0.08));
            S.tunda ??= TUNDA;
            S.tunda += Math.max(-0.1 * dt, Math.min(0.3 * dt, target - S.tunda));
            const jamTampil = (t / 1000) + (S.selisihJam ?? 0) - S.tunda;
            for (const [id, n] of Object.entries(S.node)) {
                if (Number(id) === cfg.saya) {
                    n.x = me.x; n.y = me.y; n.a = me.a; n.g = me.g; n.v = me.v;
                } else if (n.buf?.length) {
                    putarUlang(n, jamTampil);
                }
            }
            this.fps ? this.gambarMata(dt, t) : this.gambar();
            this.cekSekitar(t);

        },

        gambar() {
            const st = S.status;
            const layar = this.$refs.layar;
            const w = layar.clientWidth;
            const h = layar.clientHeight;
            const s = (S.skala = Math.min(Math.max(w / 1100, h / 640), 1.25));
            const me = S.me;
            this.$refs.dunia.style.transform = `translate(${Math.round(w / 2 - me.x * s)}px, ${Math.round(h / 2 - me.y * s)}px) scale(${s})`;
            const gelap = st.sabotase?.jenis === 'gelap' && ! st.penyusup;
            const r = ! st.hidup ? 0 : (st.penyusup ? PANDANG.penyusup : (gelap ? PANDANG.gelap : PANDANG.awak));
            const latar = r ? `radial-gradient(circle at 50% 50%, transparent ${Math.round(r * s * 0.78)}px, rgba(4,10,22,.9) ${Math.round(r * s)}px)` : 'none';
            if (latar !== S.latarPandang) {
                S.latarPandang = latar;
                this.$refs.pandang.style.background = latar;
            }
            for (const [idTeks, n] of Object.entries(S.node)) {
                const id = Number(idTeks);
                const o = n.o;
                let tampil = ! o.keluar;
                if (id !== cfg.saya && tampil) {
                    if (! o.hidup) tampil = ! st.hidup; // hantu cuma kelihatan sesama hantu
                    else if (n.v) tampil = false;
                    else if (r && jarak(n, me) > r + 20) tampil = false;
                }
                if (id === cfg.saya && me.v) tampil = false;
                n.el.style.opacity = tampil ? '1' : '0';
                n.el.style.transform = `translate(${Math.round(n.x - 30)}px, ${Math.round(n.y - 62)}px)`;
                n.el.style.zIndex = String(Math.round(n.y));
                n.el.classList.toggle('lagi-jalan', !! n.g);
                n.el.classList.toggle('hadap-kiri', n.a < 0);
                n.tampil = tampil;
            }
            if (this.peta) this.saya = { x: Math.round(me.x), y: Math.round(me.y) };
        },

        cekSekitar(t) {
            if (t - (S.cekTerakhir ?? 0) < 120) {
                return;
            }
            S.cekTerakhir = t;
            const st = S.status;
            const me = S.me;
            let pakai = null;
            if (st.fase === 'jalan') {
                if (! st.penyusup && st.hidup) {
                    const tugas = this.daftarTugas.find((tg) => ! tg.beres && jarak(tg, me) <= cfg.jarakPakai);
                    if (tugas) pakai = { jenis: 'tugas', k: tugas.k, label: 'Pakai', ikon: '✋' };
                }
                if (! pakai && st.hidup && st.sabotase) {
                    const p = this.titikPerbaiki.find((p) => jarak(p, me) <= cfg.jarakPakai);
                    if (p) pakai = { jenis: 'perbaiki', k: p.k, label: 'Perbaiki', ikon: '🔧' };
                }
                if (! pakai && st.hidup && st.darurat > 0 && ! st.sabotase?.batas && jarak({ x: cfg.meja[0], y: cfg.meja[1] }, me) <= cfg.jarakPakai) {
                    pakai = { jenis: 'darurat', label: 'Rapat', ikon: '🔔' };
                }
            }
            S.pakai = pakai;
            this.bisaPakai = !! pakai;
            this.labelPakai = pakai?.label ?? 'Pakai';
            this.ikonPakai = pakai?.ikon ?? '✋';

            const mayat = st.hidup && st.fase === 'jalan' ? st.mayat.find((m) => jarak(m, me) <= cfg.jarakPakai + 30) : null;
            this.mayatDekat = mayat ? mayat.id : null;

            let target = null;
            if (st.penyusup && st.hidup && st.fase === 'jalan' && ! me.v) {
                let terdekat = cfg.jarakBunuh;
                for (const [idTeks, n] of Object.entries(S.node)) {
                    const id = Number(idTeks);
                    if (id === cfg.saya || ! n.o.hidup || n.o.teman || n.o.keluar || n.v) continue;
                    const d = jarak(n, me);
                    if (S.dunia && (Math.abs(S.dunia.sudut(n)) > 1.1 || ! S.dunia.kelihatan(me, n))) continue; // harus dilihat & nggak kehalang dinding
                    if (d <= terdekat) { terdekat = d; target = id; }
                }
            }
            this.targetBunuh = target;
            for (const [idTeks, n] of Object.entries(S.node)) {
                n.el.classList.toggle('sasaran-kapal', Number(idTeks) === target);
            }
            let lubang = null;
            if (st.penyusup && st.hidup && st.fase === 'jalan') {
                lubang = me.v ? S.dalamLubang : cfg.lubang.findIndex((l) => Math.hypot(l[0] - me.x, l[1] - me.y) <= 90);
                if (lubang < 0) lubang = null;
            }
            if (this.lubangDekat !== lubang) this.lubangDekat = lubang;
            if (me.v && st.fase !== 'jalan') this.keluarLubang();
        },

        // ---------------------------------------------------------------- jaringan
        async kirimPosisi() {
            // Jadwal tetap, nggak nunggu jawaban sebelumnya (maks 2 kiriman di jalan) — biar irama kiriman
            // nggak ikut lambat kalau sinyal HP lagi jelek. Jawaban yang datang telat (lebih tua) diabaikan.
            S.nomor = 0;
            S.nomorDipakai = 0;
            S.diJalan = 0;
            const kirim = async () => {
                const nomor = ++S.nomor;
                S.diJalan++;
                S.kirim = false;
                S.terakhirKirim = performance.now();
                const me = S.me;
                const w = S.selisihJam === undefined ? undefined : Math.round((performance.now() / 1000 + S.selisihJam) * 1000) / 1000;
                const isi = S.siap ? { t: cfg.token, x: me.x, y: me.y, a: me.a, g: me.g, v: me.v, p: S.p, w, ...(cfg.pandang === 'mata' ? { h: Math.round(me.h * 100) / 100 } : {}) } : { t: cfg.token };
                try {
                    const r = await fetch(cfg.url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(isi) });
                    if (r.ok) {
                        const j = await r.json();
                        if (nomor > S.nomorDipakai) {
                            S.nomorDipakai = nomor;
                            this.terimaPosisi(j.s, j.n);
                        }
                    }
                } catch (e) { /* coba lagi */ }
                S.diJalan--;
            };
            const jadwal = () => {
                const jeda = performance.now() - S.terakhirKirim;
                if (S.diJalan < 2 && (! S.siap ? S.diJalan === 0 : jeda >= (S.me.g ? (cfg.pandang === 'mata' ? 160 : 200) : (cfg.pandang === 'mata' ? 220 : 300)))) {
                    kirim();
                }
                this.tKirim = setTimeout(jadwal, 50);
            };
            jadwal();
        },

        terimaPosisi(semua, jamServer) {
            // Selisih jam server − jam HP (dihaluskan)
            const selisih = jamServer - performance.now() / 1000;
            S.selisihJam = S.selisihJam === undefined || Math.abs(selisih - S.selisihJam) > 1 ? selisih : S.selisihJam * 0.9 + selisih * 0.1;
            S.butuh = (S.butuh ?? TUNDA) * 0.985; // pelan-pelan turun lagi kalau jaringan membaik
            for (const [idTeks, [x, y, a, g, v, p, t, h]] of Object.entries(semua)) {
                const id = Number(idTeks);
                if (id === cfg.saya) {
                    if (! S.siap || p !== S.p) {
                        // Dipindah server (kumpul habis rapat / nerkam): loncat
                        S.me.x = x; S.me.y = y; S.p = p; S.siap = true;
                        if (h !== null && h !== undefined) { S.me.h = h; S.me.t = 0; }
                    }
                    continue;
                }
                const n = S.node[id];
                if (n) {
                    n.buf ??= [];
                    const akhir = n.buf[n.buf.length - 1];
                    // Seberapa "basi" data terbaru orang ini tadinya → tundaan gambar harus segitu biar nggak kehabisan
                    if (akhir && t > akhir.t) S.butuh = Math.max(S.butuh, jamServer - akhir.t);
                    if (! akhir || t > akhir.t) {
                        // Loncat jauh (kumpul / lorong / nerkam) → jangan diseret melintasi peta
                        if (akhir && Math.hypot(akhir.x - x, akhir.y - y) > 300) n.buf = [];
                        n.buf.push({ t, x, y, a, g, v, h });
                        if (n.buf.length > 12) n.buf.shift();
                    }
                }
            }
        },

        // ---------------------------------------------------------------- aksi
        pakai() {
            const p = S.pakai;
            if (! p) return;
            if (p.jenis === 'darurat') { this.gong = true; return; }
            this.bukaKunci();
            this.bukaMini(p.jenis, p.k);
        },
        lapor() {
            if (this.mayatDekat) this.$wire.aksi('lapor');
        },
        bunuh() {
            if (! this.targetBunuh || this.jedaBunuh > 0) return;
            suara.tebas();
            S.dunia?.tebas();
            this.$wire.aksi('bunuh', this.targetBunuh);
        },
        sabot(jenis) {
            this.menuSabotase = false;
            this.$wire.aksi('sabotase', null, { kunci: jenis });
        },
        // Lorong rahasia: masuk → pilih keluar di ruangan mana aja (semua lubang nyambung)
        lewatLubang() {
            if (S.me.v) {
                this.keluarLubang();
                return;
            }
            const i = this.lubangDekat;
            if (i === null) return;
            suara.lubang();
            S.me.v = 1;
            S.me.x = cfg.lubang[i][0];
            S.me.y = cfg.lubang[i][1];
            this.masukLubang(i);
        },
        masukLubang(i) {
            S.dalamLubang = i;
            this.lubangDekat = i;
            this.pilihLubang = cfg.lubang.map((l, j) => ({ j, nama: cfg.namaRuang[l[2]] ?? l[2] })).filter((l) => l.j !== i);
        },
        keLubang(j) {
            if (! S.me.v) return;
            suara.lubang();
            S.me.x = cfg.lubang[j][0];
            S.me.y = cfg.lubang[j][1];
            this.masukLubang(j);
        },
        keluarLubang() {
            if (! S.me.v) return;
            suara.lubang();
            [S.me.x, S.me.y] = lantaiTerdekat(S.me.x, S.me.y + 30);
            S.me.v = 0;
            this.pilihLubang = null;
        },

        // ---------------------------------------------------------------- tugas mini
        tutupMini(paksa = false) {
            if (! this.mini) return;
            if (this.mini.beres && ! paksa) return;
            this.mini.bersih?.();
            this.mini = null;
            this.$refs.arenaMini.innerHTML = '';
        },
        bukaMini(jenis, k) {
            const judul = jenis === 'tugas' ? cfg.tugas[k][0] : cfg.perbaiki[k][0];
            this.mini = { judul, petunjuk: '', beres: false, jenis, k };
            this.$nextTick(() => {
                const arena = this.$refs.arenaMini;
                const selesai = () => {
                    if (! this.mini || this.mini.beres) return;
                    this.mini.beres = true;
                    suara.beres();
                    if (jenis === 'tugas') {
                        S.beresLokal[k] = true;
                        this.daftarTugas = this.daftarTugas.map((t) => (t.k === k ? { ...t, beres: true } : t));
                        this.susunTitik();
                        this.$wire.aksi('tugas', null, { kunci: k });
                    } else {
                        this.$wire.aksi('perbaiki', null, { kunci: k });
                    }
                    setTimeout(() => this.tutupMini(true), 900);
                };
                const pembuat = jenis === 'tugas' ? MINI[k] : MINI[cfg.perbaiki[k][1] === 'gelap' ? 'saklar' : 'tambal'];
                const hasil = pembuat(arena, selesai);
                this.mini.petunjuk = hasil.petunjuk;
                this.mini.bersih = hasil.bersih;
                this.mini.spasi = !! arena.querySelector('[data-spasi]');
            });
        },
    };
}

// ================================================================ MINI GAME
// Tiap pembuat: (arena, selesai) → { petunjuk, bersih? }
const el = (tag, kelas = '', html = '') => {
    const e = document.createElement(tag);
    e.className = kelas;
    e.innerHTML = html;
    return e;
};
const goyang = (e) => { e.classList.remove('goyang-salah'); void e.offsetWidth; e.classList.add('goyang-salah'); suara.salah(); };

/** Tombol yang ditahan: jari / mouse, atau Spasi (lihat tombol()) */
const pasangTahan = (b, atur) => {
    b.dataset.spasi = 'tahan';
    b.addEventListener('pointerdown', (e) => { atur(true); b.setPointerCapture(e.pointerId); });
    ['pointerup', 'pointercancel', 'pointerleave', 'lepas'].forEach((n) => b.addEventListener(n, () => atur(false)));
    b.addEventListener('tahan', () => atur(true));
};
/** Bulatan kemajuan: ●●○ */
const bulatan = (n) => { const d = el('div', 'flex justify-center gap-2 mb-3', Array.from({ length: n }, () => '<span class="w-5 h-5 rounded-full border-2 border-charcoal-900 bg-white transition"></span>').join('')); d.isi = (k) => [...d.children].forEach((s, i) => (s.style.background = i < k ? '#30A46C' : '#fff')); return d; };
const TOMBOL_MINI = 'rounded-2xl border-4 border-charcoal-900 font-display font-extrabold text-white shadow-[4px_4px_0_#1E1E1E] select-none touch-none active:translate-y-1 active:shadow-none';
/** Putaran tiap frame sampai dihentikan */
const putaran = (f) => { let jalan = true, lalu = performance.now(); const p = (t) => { if (! jalan) return; const dt = Math.min(0.05, (t - lalu) / 1000); lalu = t; f(dt, t / 1000); requestAnimationFrame(p); }; requestAnimationFrame(p); return () => (jalan = false); };

const MINI = {
    /** Sasaran goyang kiri-kanan: tembak waktu pas di tengah, 3 kali */
    bidik(arena, selesai) {
        const b0 = bulatan(3); let kena = 0, x = 0, jeda = 0, fase = Math.random() * 6;
        const d = el('div', 'relative mx-auto w-full max-w-[20rem] h-44 rounded-2xl border-4 border-charcoal-900 overflow-hidden bg-gradient-to-b from-[#9ED2E6] to-[#3E8FB0]');
        d.innerHTML = `<div class="sasaran absolute left-1/2 top-1/2 text-6xl leading-none" style="margin:-30px 0 0 -30px">🎯</div><svg viewBox="-50 -50 100 100" class="absolute left-1/2 top-1/2 w-24 h-24 -ml-12 -mt-12 pointer-events-none"><g stroke="#E5484D" stroke-width="4" fill="none"><circle r="26"/><path d="M-44 0 H-16 M16 0 H44 M0 -44 V-16 M0 16 V44"/></g></svg><div class="dor absolute inset-0 bg-white opacity-0 transition-opacity duration-300 pointer-events-none"></div>`;
        const b = el('button', 'mt-3 w-full py-3 bg-[#C2410C] ' + TOMBOL_MINI, '💥 TEMBAK!'); b.type = 'button'; b.dataset.spasi = 'tekan';
        const s = d.querySelector('.sasaran'), dor = d.querySelector('.dor');
        b.onclick = () => {
            if (jeda > 0 || kena >= 3) return;
            dor.style.opacity = 0.9; setTimeout(() => (dor.style.opacity = 0), 60); jeda = 0.45;
            if (Math.abs(x) < 27) { b0.isi(++kena); suara.klik(); s.textContent = '💥'; setTimeout(() => (s.textContent = '🎯'), 380); if (kena === 3) selesai(); } else goyang(d);
        };
        arena.append(b0, d, b);
        const henti = putaran((dt) => { jeda -= dt; if (jeda > 0) return; fase += dt * (1.7 + kena * 0.5); x = Math.sin(fase) * 105; s.style.transform = `translate(${x}px, ${Math.sin(fase * 2) * 10}px)`; });
        return { petunjuk: 'Tembak waktu sasaran pas di tengah bidikan (3×)', bersih: henti };
    },

    /** Hafalkan sandi di kertas, lalu putar tiga roda */
    gembok(arena, selesai) {
        const sandi = Array.from({ length: 3 }, () => Math.floor(Math.random() * 10)), roda = [0, 0, 0]; if (sandi.every((v) => v === 0)) sandi[0] = 7;
        const kertas = el('button', 'mx-auto block w-56 rounded-xl bg-[#F3E3C3] border-[3px] border-charcoal-900 py-2 font-display font-extrabold text-2xl tracking-[.4em] -rotate-1', ''); kertas.type = 'button';
        let waktu; const intip = () => { kertas.textContent = sandi.join(' '); clearTimeout(waktu); waktu = setTimeout(() => (kertas.innerHTML = '<span class="text-sm tracking-normal">👀 pencet buat ngintip lagi</span>'), 2200); };
        kertas.onclick = intip; intip();
        const d = el('div', 'mt-3 mx-auto w-64 rounded-2xl bg-[#8E5E33] border-4 border-charcoal-900 p-3 flex justify-center gap-3');
        roda.forEach((_, i) => {
            const k = el('div', 'text-center'), a = el('div', 'my-1 w-14 h-14 rounded-lg bg-[#FFF8EC] border-[3px] border-charcoal-900 grid place-items-center font-display font-extrabold text-3xl', '0');
            const p = (n, t) => { const b = el('button', 'w-14 h-10 rounded-lg bg-[#E8B04A] border-[3px] border-charcoal-900 font-extrabold active:translate-y-0.5', t); b.type = 'button'; b.onclick = () => { roda[i] = (roda[i] + n + 10) % 10; a.textContent = roda[i]; a.style.background = '#FFF8EC'; suara.klik(); if (roda.every((v, j) => v === sandi[j])) { [...d.querySelectorAll('.my-1')].forEach((x) => (x.style.background = '#7EE0A6')); selesai(); } }; return b; };
            k.append(p(1, '▲'), a, p(-1, '▼')); d.append(k);
        });
        arena.append(kertas, d);
        return { petunjuk: 'Hafalkan sandinya, lalu putar rodanya', bersih: () => clearTimeout(waktu) };
    },

    /** Tahan = kail naik, lepas = turun. Jaga ikan tetap di dalam kotak hijau */
    ikan(arena, selesai) {
        let tahan = false, y = 70, v = 0, ik = 60, isi = 15, f = Math.random() * 9;
        const d = el('div', 'flex items-end justify-center gap-5');
        d.innerHTML = `<div class="relative w-20 h-52 rounded-2xl border-4 border-charcoal-900 overflow-hidden bg-gradient-to-b from-[#9ED2E6] to-[#1B4F72]"><div class="kail absolute left-1 right-1 h-16 rounded-xl bg-[#30A46C]/70 border-2 border-white"></div><div class="ikannya absolute left-1/2 -ml-5 text-4xl leading-none">🐟</div></div><div class="relative w-6 h-52 rounded-full border-4 border-charcoal-900 overflow-hidden bg-white"><div class="bar absolute inset-x-0 bottom-0 bg-[#F5B700]"></div></div>`;
        const b = el('button', 'w-28 h-28 !rounded-full bg-[#1E5C8A] ' + TOMBOL_MINI, 'TAHAN<br>🎣'); b.type = 'button'; pasangTahan(b, (n) => (tahan = n)); d.append(b); arena.append(d);
        const kail = d.querySelector('.kail'), ikan = d.querySelector('.ikannya'), bar = d.querySelector('.bar');
        const henti = putaran((dt) => {
            f += dt; v += (tahan ? -430 : 380) * dt; v = Math.max(-190, Math.min(190, v)); y += v * dt; if (y < 0 || y > 136) { y = Math.max(0, Math.min(136, y)); v = 0; }
            ik = 82 + Math.sin(f * 1.1) * 52 + Math.sin(f * 2.3) * 20; const kena = ik + 18 > y && ik + 18 < y + 64;
            isi = Math.max(0, Math.min(100, isi + (kena ? 27 : -9) * dt)); kail.style.top = y + 'px'; kail.style.background = kena ? 'rgba(48,164,108,.8)' : 'rgba(229,72,77,.55)'; ikan.style.top = ik + 'px'; bar.style.height = isi + '%';
            if (isi >= 100) { henti(); suara.klik(); selesai(); }
        });
        return { petunjuk: 'Tahan = naik, lepas = turun. Jaga ikan di dalam kotak', bersih: henti };
    },

    /** Kerek bendera sesuai urutan contoh */
    bendera(arena, selesai) {
        const POLA = ['linear-gradient(#E5484D 50%,#fff 50%)', 'linear-gradient(90deg,#3E63DD 50%,#F5B700 50%)', 'linear-gradient(45deg,#30A46C 50%,#fff 50%)', 'linear-gradient(90deg,#fff 33%,#E5484D 33% 66%,#fff 66%)', 'radial-gradient(circle,#F5B700 35%,#1E5C8A 36%)', 'linear-gradient(#1E1E1E 33%,#F5B700 33% 66%,#1E1E1E 66%)'];
        const urut = kocok([0, 1, 2, 3, 4, 5]).slice(0, 4); let n = 0;
        const kain = (i) => `<span class="block w-14 h-10 border-[3px] border-charcoal-900 rounded-sm" style="background:${POLA[i]}"></span>`;
        const atas = el('div', 'flex justify-center gap-2 rounded-xl bg-[#9ED2E6] border-4 border-charcoal-900 p-3', urut.map((i, j) => `<span class="relative transition">${kain(i)}<b class="absolute -top-2 -left-2 w-5 h-5 rounded-full bg-charcoal-900 text-white text-xs grid place-items-center">${j + 1}</b></span>`).join(''));
        const bawah = el('div', 'mt-4 grid grid-cols-3 gap-3 justify-items-center');
        const ulang = () => { n = 0; [...atas.children].forEach((x) => (x.style.opacity = 1)); };
        kocok([0, 1, 2, 3, 4, 5]).forEach((i) => { const b = el('button', 'p-2 rounded-xl bg-white border-2 border-charcoal-900 shadow-[2px_2px_0_#1E1E1E] active:translate-y-0.5', kain(i)); b.type = 'button'; b.onclick = () => { if (i !== urut[n]) { goyang(bawah); ulang(); return; } atas.children[n].style.opacity = 0.25; suara.klik(); if (++n === 4) selesai(); }; bawah.append(b); });
        arena.append(atas, bawah);
        return { petunjuk: 'Pencet benderanya sesuai urutan 1 → 4 di atas' };
    },

    kompas(arena, selesai) {
        const target = Math.round(acak(30, 330));
        let sudut = (target + 180) % 360;
        const d = el('div', 'relative mx-auto w-56 h-56 rounded-full bg-[#F6EBD3] border-[6px] border-[#6B4423] shadow-inner touch-none cursor-grab');
        d.innerHTML = `<svg viewBox="-100 -100 200 200" class="absolute inset-0"><circle r="86" fill="#FFF8EC" stroke="#1E1E1E" stroke-width="3"/>
            ${Array.from({ length: 36 }, (_, i) => `<line y1="-86" y2="${i % 9 === 0 ? -68 : -78}" stroke="#1E1E1E" stroke-width="${i % 9 === 0 ? 4 : 2}" transform="rotate(${i * 10})"/>`).join('')}
            <text y="-50" text-anchor="middle" font-weight="900" font-size="20">U</text>
            <g transform="rotate(${target})"><path d="M0 -92 L9 -76 L-9 -76 Z" fill="#30A46C" stroke="#1E1E1E" stroke-width="2"/></g>
            <g class="jarum"><path d="M0 -70 L10 0 L0 70 L-10 0 Z" fill="#E5484D" stroke="#1E1E1E" stroke-width="3"/><path d="M0 0 L10 0 L0 70 L-10 0 Z" fill="#FFF8EC" stroke="#1E1E1E" stroke-width="3"/><circle r="8" fill="#E8B04A" stroke="#1E1E1E" stroke-width="3"/></g></svg>`;
        arena.appendChild(d);
        const jarum = d.querySelector('.jarum');
        const atur = () => jarum.setAttribute('transform', `rotate(${sudut})`);
        atur();
        let tarik = false;
        const gerak = (e) => {
            if (! tarik) return;
            const r = d.getBoundingClientRect();
            sudut = (Math.atan2(e.clientY - (r.top + r.height / 2), e.clientX - (r.left + r.width / 2)) * 180 / Math.PI + 90 + 360) % 360;
            atur();
            const beda = Math.abs(((sudut - target + 540) % 360) - 180);
            if (beda < 7) { tarik = false; jarum.setAttribute('transform', `rotate(${target})`); selesai(); }
        };
        d.addEventListener('pointerdown', (e) => { tarik = true; d.setPointerCapture(e.pointerId); gerak(e); });
        d.addEventListener('pointermove', gerak);
        d.addEventListener('pointerup', () => (tarik = false));
        return { petunjuk: 'Putar jarum kompas sampai lurus ke tanda hijau' };
    },

    peta(arena, selesai) {
        const w = 340; const h = 220;
        const titik = kocok([1, 2, 3, 4, 5]).map((n, i) => ({ n, x: 40 + (i % 3) * 120 + acak(-15, 15), y: i < 3 ? acak(40, 80) : acak(140, 180) }));
        const d = el('div', 'relative mx-auto rounded-2xl border-4 border-[#6B4423] overflow-hidden', '');
        d.style.width = w + 'px'; d.style.height = h + 'px'; d.style.background = 'linear-gradient(#9ED2E6,#6FB3CF)';
        const garis = el('div', 'absolute inset-0');
        d.appendChild(garis);
        let lanjut = 1;
        const jejak = [];
        for (const t of titik) {
            const b = el('button', 'absolute w-14 h-14 -ml-7 -mt-7 rounded-full bg-[#7FB77E] border-[3px] border-charcoal-900 font-display font-extrabold text-xl grid place-items-center shadow transition hover:scale-110', String(t.n));
            b.type = 'button'; b.style.left = t.x + 'px'; b.style.top = t.y + 'px';
            b.onclick = () => {
                if (t.n !== lanjut) { goyang(d); lanjut = 1; jejak.length = 0; garis.innerHTML = ''; d.querySelectorAll('button').forEach((x) => x.classList.remove('!bg-[#F5B700]')); return; }
                suara.klik(); b.classList.add('!bg-[#F5B700]'); jejak.push(t); lanjut++;
                garis.innerHTML = `<svg class="absolute inset-0" width="${w}" height="${h}"><polyline points="${jejak.map((p) => p.x + ',' + p.y).join(' ')}" fill="none" stroke="#C2410C" stroke-width="4" stroke-dasharray="8 6"/></svg>`;
                if (lanjut > 5) selesai();
            };
            d.appendChild(b);
        }
        arena.appendChild(d);
        return { petunjuk: 'Tandai pulau sesuai urutan 1 → 5' };
    },

    masak(arena, selesai) {
        const d = el('div', 'relative mx-auto w-60 h-60 rounded-full bg-[#2B2B2B] border-[6px] border-charcoal-900 touch-none cursor-grab grid place-items-center');
        d.innerHTML = `<div class="w-48 h-48 rounded-full kuali-isi"></div><div class="sendok absolute w-6 h-6 rounded-full bg-[#A9743F] border-[3px] border-charcoal-900 pointer-events-none"></div>`;
        const bar = el('div', 'mt-3 h-3 rounded-full bg-stone-300 overflow-hidden border-2 border-charcoal-900', '<div class="h-full bg-[#E8B04A] transition-all" style="width:0%"></div>');
        arena.append(d, bar);
        const sendok = d.querySelector('.sendok');
        const isi = d.querySelector('.kuali-isi');
        let lalu = null; let total = 0; let tarik = false;
        const gerak = (e) => {
            if (! tarik) return;
            const r = d.getBoundingClientRect();
            const cx = r.left + r.width / 2; const cy = r.top + r.height / 2;
            const s = Math.atan2(e.clientY - cy, e.clientX - cx);
            sendok.style.transform = `translate(${Math.cos(s) * 70}px, ${Math.sin(s) * 70}px)`;
            if (lalu !== null) {
                let beda = s - lalu;
                if (beda > Math.PI) beda -= 2 * Math.PI;
                if (beda < -Math.PI) beda += 2 * Math.PI;
                total += Math.abs(beda);
                isi.style.transform = `rotate(${total * 57}deg)`;
                bar.firstChild.style.width = Math.min(100, total / (6 * Math.PI) * 100) + '%';
                if (total >= 6 * Math.PI) { tarik = false; selesai(); }
            }
            lalu = s;
        };
        d.addEventListener('pointerdown', (e) => { tarik = true; lalu = null; d.setPointerCapture(e.pointerId); });
        d.addEventListener('pointermove', gerak);
        d.addEventListener('pointerup', () => (tarik = false));
        return { petunjuk: 'Aduk gulai memutar 3× (tahan & putar)' };
    },

    rempah(arena, selesai) {
        const target = Math.round(acak(7, 16));
        let isi = 0;
        const d = el('div', 'text-center');
        d.innerHTML = `<div class="relative mx-auto w-72 h-40">
            <div class="absolute left-1/2 bottom-0 w-3 h-28 -ml-1.5 bg-[#6B4423] border-2 border-charcoal-900"></div>
            <div class="lengan absolute left-1/2 top-6 w-64 -ml-32 h-2 bg-charcoal-900 rounded transition-transform duration-300">
                <div class="absolute -left-2 top-2 w-20 h-10 rounded-b-full bg-[#E8B04A] border-[3px] border-charcoal-900 grid place-items-center font-extrabold text-sm">🌶️ <span class="isi">0</span></div>
                <div class="absolute -right-2 top-2 w-20 h-10 rounded-b-full bg-[#C9B48A] border-[3px] border-charcoal-900 grid place-items-center font-extrabold text-sm">⚖️ ${target}</div>
            </div></div>
            <div class="flex justify-center gap-2 mt-3"></div>`;
        const tombol = d.lastElementChild;
        const lengan = d.querySelector('.lengan');
        const atur = () => {
            d.querySelector('.isi').textContent = isi;
            lengan.style.transform = `rotate(${Math.max(-14, Math.min(14, (target - isi) * -2.2))}deg)`;
            if (isi === target) selesai();
        };
        for (const n of [1, 2, 5]) {
            const b = el('button', 'px-4 py-2 rounded-xl bg-white border-2 border-charcoal-900 font-extrabold shadow-[2px_2px_0_#1E1E1E] active:translate-y-0.5', `+${n} ons`);
            b.type = 'button';
            b.onclick = () => { isi += n; suara.klik(); if (isi > target) { goyang(d); isi = 0; } atur(); };
            tombol.appendChild(b);
        }
        const k = el('button', 'px-3 py-2 rounded-xl bg-[#E5484D] text-white border-2 border-charcoal-900 font-extrabold', '↺');
        k.type = 'button'; k.onclick = () => { isi = 0; atur(); };
        tombol.appendChild(k);
        arena.appendChild(d);
        atur();
        return { petunjuk: `Isi rempah pas ${target} ons sampai timbangan seimbang` };
    },

    tali(arena, selesai) {
        const warna = ['#E5484D', '#3E63DD', '#F5B700', '#30A46C'];
        const kanan = kocok([0, 1, 2, 3]);
        const d = el('div', 'relative mx-auto w-80 h-56 rounded-2xl bg-[#8E5E33] border-4 border-charcoal-900');
        const svg = el('div', 'absolute inset-0 pointer-events-none');
        d.appendChild(svg);
        const garis = [];
        let pilih = null; let tersambung = 0;
        const gambarGaris = () => {
            svg.innerHTML = `<svg width="320" height="224" class="absolute inset-0">${garis.map(([i, j]) => `<path d="M40 ${28 + i * 52} C160 ${28 + i * 52} 160 ${28 + j * 52} 280 ${28 + j * 52}" stroke="${warna[i]}" stroke-width="12" fill="none" stroke-linecap="round"/><path d="M40 ${28 + i * 52} C160 ${28 + i * 52} 160 ${28 + j * 52} 280 ${28 + j * 52}" stroke="#1E1E1E" stroke-width="2" stroke-dasharray="6 8" fill="none" opacity=".35"/>`).join('')}</svg>`;
        };
        warna.forEach((c, i) => {
            const b = el('button', 'absolute left-2 w-12 h-10 rounded-lg border-[3px] border-charcoal-900 shadow transition', '');
            b.type = 'button'; b.style.top = (8 + i * 52) + 'px'; b.style.background = c;
            b.onclick = () => { if (garis.some((g) => g[0] === i)) return; pilih = i; d.querySelectorAll('.kiri-aktif').forEach((x) => x.classList.remove('kiri-aktif', 'scale-110')); b.classList.add('kiri-aktif', 'scale-110'); suara.klik(); };
            d.appendChild(b);
        });
        kanan.forEach((ci, j) => {
            const b = el('button', 'absolute right-2 w-12 h-10 rounded-lg border-[3px] border-charcoal-900 shadow', '');
            b.type = 'button'; b.style.top = (8 + j * 52) + 'px'; b.style.background = warna[ci];
            b.onclick = () => {
                if (pilih === null) return;
                if (ci !== pilih) { goyang(d); pilih = null; return; }
                garis.push([pilih, j]); pilih = null; tersambung++; suara.klik(); gambarGaris();
                d.querySelectorAll('.kiri-aktif').forEach((x) => x.classList.remove('kiri-aktif', 'scale-110'));
                if (tersambung === 4) selesai();
            };
            d.appendChild(b);
        });
        arena.appendChild(d);
        return { petunjuk: 'Ikat tali: klik ujung kiri lalu pasangan warnanya di kanan' };
    },

    lentera(arena, selesai) {
        const urut = Array.from({ length: 4 }, () => Math.floor(Math.random() * 5));
        const d = el('div', 'flex justify-center gap-3 py-6 rounded-2xl bg-[#1B2433]');
        const lampu = [];
        for (let i = 0; i < 5; i++) {
            const b = el('button', 'lentera-mini w-12 h-16 rounded-xl border-[3px] border-charcoal-900 bg-[#5C4A2A] transition', '🏮');
            b.type = 'button'; b.disabled = true;
            b.onclick = () => tekan(i);
            lampu.push(b); d.appendChild(b);
        }
        arena.appendChild(d);
        let posisi = 0; let mati = false;
        const nyala = (i, ms = 380) => { lampu[i].classList.add('nyala'); bunyi(400 + i * 90, 0.2, 'triangle', 0.08); setTimeout(() => lampu[i].classList.remove('nyala'), ms); };
        const peragakan = () => {
            lampu.forEach((b) => (b.disabled = true));
            urut.forEach((i, n) => setTimeout(() => ! mati && nyala(i), 600 + n * 600));
            setTimeout(() => { posisi = 0; lampu.forEach((b) => (b.disabled = false)); }, 600 + urut.length * 600);
        };
        const tekan = (i) => {
            nyala(i, 220);
            if (i !== urut[posisi]) { goyang(d); peragakan(); return; }
            if (++posisi === urut.length) { lampu.forEach((b) => b.classList.add('nyala')); selesai(); }
        };
        peragakan();
        return { petunjuk: 'Perhatikan urutan lentera menyala, lalu ulangi', bersih: () => (mati = true) };
    },

    pompa(arena, selesai) {
        let isi = 0; let tahan = false; let jalan = true;
        const d = el('div', 'flex items-end justify-center gap-6');
        d.innerHTML = `<div class="relative w-24 h-44 rounded-2xl border-4 border-charcoal-900 bg-[#5A3A22] overflow-hidden"><div class="air absolute left-0 right-0 bottom-0 bg-[#3E8FB0] transition-[height] duration-100" style="height:100%"></div><div class="absolute inset-x-0 top-1 text-center text-xs font-extrabold text-white">air palka</div></div>`;
        const b = el('button', 'w-28 h-28 rounded-full bg-[#5F7C8A] border-4 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] font-display font-extrabold text-white select-none touch-none active:translate-y-1 active:shadow-none', 'TAHAN<br>💧');
        b.type = 'button';
        pasangTahan(b, (v) => (tahan = v));
        d.appendChild(b);
        arena.appendChild(d);
        const air = d.querySelector('.air');
        let lalu = performance.now();
        const putar = (t) => {
            if (! jalan) return;
            const dt = (t - lalu) / 1000; lalu = t;
            isi = Math.max(0, Math.min(100, isi + (tahan ? 28 : -8) * dt));
            air.style.height = (100 - isi) + '%';
            if (tahan && Math.random() < 0.15) bunyi(120 + isi, 0.05, 'triangle', 0.04);
            if (isi >= 100) { jalan = false; selesai(); return; }
            requestAnimationFrame(putar);
        };
        requestAnimationFrame(putar);
        return { petunjuk: 'Tahan tombol pompa sampai air palka habis', bersih: () => (jalan = false) };
    },

    jangkar(arena, selesai) {
        let naik = 0; let jalan = true; let terakhir = performance.now();
        const d = el('div', 'flex items-center justify-center gap-6');
        d.innerHTML = `<div class="relative w-24 h-48 rounded-2xl bg-gradient-to-b from-[#9ED2E6] to-[#1B4F72] border-4 border-charcoal-900 overflow-hidden"><div class="rantai absolute left-1/2 top-0 w-1.5 -ml-[3px] bg-[#5F7C8A]" style="height:150px"></div><div class="jangkar-mini absolute left-1/2 -ml-5 text-4xl" style="top:150px">⚓</div></div>`;
        const b = el('button', 'w-28 h-28 rounded-full bg-[#6B4423] border-4 border-charcoal-900 text-white font-display font-extrabold shadow-[4px_4px_0_#1E1E1E] select-none active:rotate-45 transition', 'PUTAR<br>KEREKAN');
        b.type = 'button'; b.dataset.spasi = 'tekan';
        b.onclick = () => { naik = Math.min(100, naik + 8); terakhir = performance.now(); bunyi(260 + naik * 3, 0.06, 'square', 0.05); };
        d.appendChild(b);
        arena.appendChild(d);
        const jk = d.querySelector('.jangkar-mini'); const rantai = d.querySelector('.rantai');
        const putar = (t) => {
            if (! jalan) return;
            if (t - terakhir > 900) naik = Math.max(0, naik - 0.5);
            const y = 150 - naik * 1.4;
            jk.style.top = y + 'px'; rantai.style.height = y + 'px';
            if (naik >= 100) { jalan = false; selesai(); return; }
            requestAnimationFrame(putar);
        };
        requestAnimationFrame(putar);
        return { petunjuk: 'Klik kerekan berkali-kali sampai jangkar naik', bersih: () => (jalan = false) };
    },

    /** Baju datang satu-satu: masukkan ke keranjang yang benar */
    lipat(arena, selesai) {
        const ATAS = ['👕', '👔', '🧥', '👚'], BAWAH = ['👖', '🩳', '🧦', '👞'], antri = kocok([...ATAS, ...BAWAH]); let n = 0;
        const b0 = bulatan(8), baju = el('div', 'h-28 grid place-items-center text-7xl !leading-normal transition-all duration-150', antri[0]), d = el('div', 'grid grid-cols-2 gap-3 mt-2');
        const pilih = (kiri) => {
            if (n >= 8) return;
            if (ATAS.includes(antri[n]) !== kiri) { goyang(baju); return; }
            suara.klik(); b0.isi(++n); baju.style.transform = `translate(${kiri ? -90 : 90}px, 60px) scale(.3)`; baju.style.opacity = 0;
            if (n === 8) { selesai(); return; }
            setTimeout(() => { baju.style.transition = 'none'; baju.textContent = antri[n]; baju.style.transform = 'translateY(-20px)'; void baju.offsetWidth; baju.style.transition = ''; baju.style.transform = ''; baju.style.opacity = 1; }, 130);
        };
        [['⬅️ Atasan', 'baju, jaket', true, 'arrowleft', '#1E5C8A'], ['Bawahan ➡️', 'celana, kaki', false, 'arrowright', '#C2410C']].forEach(([t, k, kiri, tuts, w]) => { const b = el('button', 'py-4 ' + TOMBOL_MINI, `${t}<span class="block text-xs font-bold opacity-80">${k}</span>`); b.type = 'button'; b.style.background = w; b.dataset.tuts = tuts; b.onclick = () => pilih(kiri); d.append(b); });
        arena.append(b0, baju, d);
        return { petunjuk: 'Masukkan ke keranjang yang benar (bisa pakai ← →)' };
    },

    /** Isi meriam dengan urutan yang benar */
    mesiu(arena, selesai) {
        const URUT = [['🧨', 'Mesiu'], ['🧻', 'Kain'], ['⚫', 'Peluru'], ['🧵', 'Sumbu'], ['🔥', 'Api']]; let n = 0;
        const b0 = bulatan(5), meriam = el('div', 'relative mx-auto w-64 h-24', `<svg viewBox="0 0 260 96" class="w-full h-full"><rect x="40" y="24" width="190" height="44" rx="18" fill="#3A3F4C" stroke="#1E1E1E" stroke-width="4"/><rect x="214" y="18" width="20" height="56" rx="6" fill="#4A5160" stroke="#1E1E1E" stroke-width="4"/><circle cx="34" cy="46" r="12" fill="#4A5160" stroke="#1E1E1E" stroke-width="4"/><circle cx="90" cy="76" r="17" fill="#A9713F" stroke="#1E1E1E" stroke-width="4"/><circle cx="160" cy="76" r="17" fill="#A9713F" stroke="#1E1E1E" stroke-width="4"/></svg><div class="isi absolute left-[24%] top-[28%] flex gap-1 text-2xl"></div>`);
        const d = el('div', 'grid grid-cols-5 gap-2 mt-3'), catatan = el('div', 'text-center text-xs font-extrabold text-stone-700 mt-2', 'Urutan: ' + URUT.map((u) => u[1]).join(' → '));
        kocok(URUT).forEach((u) => { const b = el('button', 'rounded-xl bg-white border-2 border-charcoal-900 shadow-[2px_2px_0_#1E1E1E] py-2 text-2xl transition disabled:opacity-25', `${u[0]}<span class="block text-[10px] font-extrabold">${u[1]}</span>`); b.type = 'button'; b.onclick = () => { if (u !== URUT[n]) { goyang(meriam); n = 0; b0.isi(0); meriam.querySelector('.isi').textContent = ''; [...d.children].forEach((x) => (x.disabled = false)); return; } b.disabled = true; suara.klik(); b0.isi(++n); meriam.querySelector('.isi').innerHTML += `<span class="pop-simpul-masuk">${u[0]}</span>`; if (n === 5) selesai(); }; d.append(b); });
        arena.append(b0, meriam, d, catatan);
        return { petunjuk: 'Isi meriam dengan urutan yang benar' };
    },

    jaring(arena, selesai) {
        const d = el('div', 'relative mx-auto w-80 h-52 rounded-2xl bg-[#C9B48A] border-4 border-charcoal-900 overflow-hidden');
        d.innerHTML = `<svg class="absolute inset-0 w-full h-full opacity-60"><defs><pattern id="jr-jaring" width="24" height="24" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><path d="M0 12 H24 M12 0 V24" stroke="#6B5B3E" stroke-width="2"/></pattern></defs><rect width="100%" height="100%" fill="url(#jr-jaring)"/></svg>`;
        let sisa = 7;
        for (let i = 0; i < 7; i++) {
            const b = el('button', 'absolute w-11 h-11 -ml-5 -mt-5 rounded-full bg-[#7A6B5D] border-[3px] border-charcoal-900 text-lg grid place-items-center shadow transition', '🪢');
            b.type = 'button'; b.style.left = acak(30, 290) + 'px'; b.style.top = acak(30, 180) + 'px';
            b.onclick = () => { b.classList.add('pop-simpul'); b.disabled = true; suara.klik(); setTimeout(() => b.remove(), 250); if (--sisa === 0) selesai(); };
            d.appendChild(b);
        }
        arena.appendChild(d);
        return { petunjuk: 'Lepas semua simpul kusut di jaring' };
    },

    saklar(arena, selesai) {
        const d = el('div', 'flex justify-center gap-3 py-5 rounded-2xl bg-[#5F7C8A] border-4 border-charcoal-900');
        const nyala = Array.from({ length: 5 }, () => Math.random() < 0.4);
        if (nyala.every(Boolean)) nyala[0] = false;
        nyala.forEach((v, i) => {
            const b = el('button', 'saklar-mini w-11 h-20 rounded-lg bg-[#1E1E1E] border-[3px] border-charcoal-900 relative', '<span class="tuas absolute left-1 right-1 h-8 rounded bg-white transition-all"></span>');
            b.type = 'button';
            const atur = () => { b.classList.toggle('on', nyala[i]); };
            b.onclick = () => { nyala[i] = ! nyala[i]; suara.klik(); atur(); if (nyala.every(Boolean)) selesai(); };
            atur();
            d.appendChild(b);
        });
        arena.appendChild(d);
        return { petunjuk: 'Naikkan semua saklar biar lentera nyala lagi' };
    },

    tambal(arena, selesai) {
        let isi = 0; let tahan = false; let jalan = true;
        const d = el('div', 'text-center');
        d.innerHTML = `<div class="relative mx-auto w-64 h-28 rounded-2xl bg-[#8E5E33] border-4 border-charcoal-900 overflow-hidden"><div class="semprot absolute left-1/2 top-1/2 -ml-8 -mt-8 w-16 h-16 rounded-full bg-[#3E8FB0] kedip-bahaya"></div><div class="papan-tambal absolute left-1/2 top-1/2 -ml-12 -mt-10 w-24 h-20 rounded bg-[#C08A55] border-[3px] border-charcoal-900 scale-0 transition-transform"></div></div>
            <div class="mt-3 h-3 rounded-full bg-stone-300 overflow-hidden border-2 border-charcoal-900"><div class="bar h-full bg-[#30A46C]" style="width:0%"></div></div>`;
        const b = el('button', 'mt-3 px-6 py-3 rounded-2xl bg-[#C2410C] text-white font-display font-extrabold border-2 border-charcoal-900 shadow-[3px_3px_0_#1E1E1E] select-none touch-none', '🔨 TAHAN buat nambal');
        b.type = 'button';
        pasangTahan(b, (v) => (tahan = v));
        d.appendChild(b);
        arena.appendChild(d);
        const bar = d.querySelector('.bar'); const papan = d.querySelector('.papan-tambal');
        let lalu = performance.now();
        const putar = (t) => {
            if (! jalan) return;
            const dt = (t - lalu) / 1000; lalu = t;
            isi = Math.max(0, Math.min(100, isi + (tahan ? 50 : -25) * dt));
            bar.style.width = isi + '%'; papan.style.transform = `scale(${isi / 100})`;
            if (tahan && Math.random() < 0.2) bunyi(200, 0.04, 'square', 0.05);
            if (isi >= 100) { jalan = false; selesai(); return; }
            requestAnimationFrame(putar);
        };
        requestAnimationFrame(putar);
        return { petunjuk: 'Tahan tombol 2 detik buat nambal kebocoran', bersih: () => (jalan = false) };
    },
};
