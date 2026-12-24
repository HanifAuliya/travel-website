// Kurir Angker: kontrol (mouse terkunci / sentuh), HUD, peta kecil, pesan. Dunianya di kurir3d.js.
const HANTU_MUNCUL = { kuping: 'Si Kuping dengar kamu! Mengecil (C), jangan bersuara', manekin: 'Manekin mendekat! Balik badan, tatap dia', lentera: 'Tuan Lentera lihat kamu! Kabur ke balik tembok atau kolong meja' };

export default (cfg) => {
    let D = null, tUi, tPesan, tekan = {}, tahanSejak = 0, balikKunci = false, copot = [];
    const S = { input: { x: 0, y: 0, lari: false, jongkok: false }, senter: true };
    return {
        muat: true, gagal: false, terkunci: false, sentuh: window.matchMedia('(pointer: coarse)').matches, panduan: false, petaBesar: false, putus: false, luka: 0,
        bidik: null, pegang: false, dorong: false, dekat: null, hp: 100, maks: 100, garam: 1, mati: false, tenaga: 100, lelah: false, suara: 0, bahaya: 0, dikejar: null, ruang: '', digendong: '',
        sisa: 0, isi: 0, butuh: 0, ke: 0, pulang: 0, uang: 0, tamat: null, teman: [], pesan: '', nada: 'info', senter: true, lari: false, jongkok: false, kolong: 0, stik: { x: 0, y: 0 },

        async init() {
            this.panduan = ! localStorage.getItem('kurir-cara');
            const pasang = (o, n, f, p) => { o.addEventListener(n, f, p); copot.push(() => o.removeEventListener(n, f, p)); };
            pasang(window, 'keydown', (e) => this.tombol(e, true)); pasang(window, 'keyup', (e) => this.tombol(e, false)); pasang(window, 'blur', () => { tekan = {}; this.arah(); });
            pasang(document, 'pointerlockchange', () => { this.terkunci = document.pointerLockElement === this.$refs.kanvas; if (this.terkunci) balikKunci = false; });
            const layar = this.$refs.kanvas; let jari = null, lx = 0, ly = 0, geser = 0;
            const lihat = (dx, dy, s) => { if (! S.me) return; S.me.a -= dx * s; S.me.p = Math.max(-1.35, Math.min(1.35, S.me.p - dy * s)); };
            pasang(layar, 'pointerdown', (e) => {
                if (e.pointerType === 'mouse') { if (! this.terkunci) { this.kunciMouse(); if (document.pointerLockElement === null && e.button === 0) { jari = e.pointerId; lx = e.clientX; ly = e.clientY; } return; } if (e.button === 2) D?.lempar(); else if (e.button === 0) { tahanSejak = 0; if (D?.pegang()) tahanSejak = performance.now(); } return; }
                if (jari === null) { jari = e.pointerId; lx = e.clientX; ly = e.clientY; geser = 0; }
            });
            pasang(window, 'pointermove', (e) => { if (this.terkunci) { lihat(Math.max(-120, Math.min(120, e.movementX)), Math.max(-120, Math.min(120, e.movementY)), 0.0023); return; } if (e.pointerId !== jari) return; geser += Math.abs(e.clientX - lx) + Math.abs(e.clientY - ly); lihat(e.clientX - lx, e.clientY - ly, 0.0062); lx = e.clientX; ly = e.clientY; });
            const angkat = (e) => { if (e.pointerId === jari) jari = null; if (e.pointerType === 'mouse' && e.button === 0 && tahanSejak && performance.now() - tahanSejak > 280) D?.lepas(); tahanSejak = 0; };
            pasang(window, 'pointerup', angkat); pasang(window, 'pointercancel', angkat); pasang(layar, 'contextmenu', (e) => e.preventDefault()); pasang(layar, 'wheel', (e) => { e.preventDefault(); D?.jarak(e.deltaY > 0 ? -0.18 : 0.18); }, { passive: false });

            S.pesan = (t, n, l) => this.beri(t, n, l); S.kejadian = (e, b) => this.kabar(e, b); S.gambarPeta = () => this.gambarPeta();
            S.tumbang = () => { this.beri('Kamu tumbang! Teman bisa bawa helmmu ke lingkaran setor atau mobil', 'jelek', 6000); S.guncang(1.4); }; S.bangkit = () => this.beri('Kamu bangkit lagi!', 'bagus');
            S.basi = () => this.$wire?.$refresh();
            try { const { buatKurir3D } = await import('./kurir3d'); if (! this.$refs.kanvas?.isConnected) return; D = buatKurir3D(this.$refs.kanvas, cfg, S); if (import.meta.env.DEV || window.__uji) window.__kurir = { D, S }; } catch (e) { console.error(e); this.gagal = true; }
            this.muat = false; if (D && ! this.panduan) this.beri(`Malam ${cfg.malam}: ${cfg.nama}. Kumpulkan barang berharga!`, 'info', 4500);
            tUi = setInterval(() => this.segar(), 90);
        },
        destroy() { clearInterval(tUi); clearTimeout(tPesan); copot.forEach((f) => f()); if (document.pointerLockElement) document.exitPointerLock(); D?.bersih(); D = null; },

        segar() {
            if (! D) return; const k = S.k, h = S.hud, z = cfg.setor[k.ke]; for (const n in h) if (n === 'bidik' || n === 'dekat' ? JSON.stringify(this[n]) !== JSON.stringify(h[n]) : this[n] !== h[n]) { if (n === 'dikejar' && h[n]) this.beri(HANTU_MUNCUL[h[n]], 'jelek'); this[n] = h[n]; }
            const baru = { sisa: Math.ceil(k.sisa), ke: k.ke, isi: z ? k.s[k.ke][0] : 0, butuh: z?.butuh ?? 0, pulang: k.pulang, uang: k.uang, tamat: k.tamat, putus: !! S.putus }; for (const n in baru) if (this[n] !== baru[n]) this[n] = baru[n];
            const tm = Object.entries(k.o).filter(([id]) => Number(id) !== cfg.saya && cfg.orang[id]).map(([id, o]) => ({ id, nama: cfg.orang[id].nama, warna: cfg.orang[id].warna, hp: Math.round(o[7] / o[8] * 100), mati: !! o[9], pulang: Math.round(o[0] / cfg.K) === 2 && Math.round(o[1] / cfg.K) === 0 })); if (JSON.stringify(tm) !== JSON.stringify(this.teman)) this.teman = tm;
            this.luka = Math.max(0, this.luka - 0.08); S.berhenti = this.panduan;
            const butuhMouse = this.panduan || this.tamat || !! document.querySelector('.swal2-container') || ['INPUT', 'TEXTAREA'].includes(document.activeElement?.tagName);
            if (butuhMouse && document.pointerLockElement) { balikKunci = true; document.exitPointerLock(); } else if (! butuhMouse && balikKunci && ! document.pointerLockElement) this.kunciMouse();
        },
        kunciMouse() { const k = this.$refs.kanvas; if (this.sentuh || this.panduan || ! k?.requestPointerLock || document.pointerLockElement || ! document.hasFocus()) return; balikKunci = false; try { k.requestPointerLock()?.catch?.(() => {}); } catch { /* pakai seret */ } },
        tutupPanduan() { this.panduan = false; localStorage.setItem('kurir-cara', 1); document.activeElement?.blur(); this.kunciMouse(); },

        tombol(e, turun) {
            if (e.target.closest?.('input, textarea, [contenteditable], .swal2-container')) return; const k = e.key.toLowerCase();
            if (this.panduan) { if (turun && ['escape', 'enter', 'h', ' '].includes(k)) { e.preventDefault(); this.tutupPanduan(); } return; }
            const jalan = { w: 'w', arrowup: 'w', s: 's', arrowdown: 's', a: 'a', arrowleft: 'a', d: 'd', arrowright: 'd', shift: 'lari' }[k];
            if (jalan) { if (k.startsWith('arrow')) e.preventDefault(); tekan[jalan] = turun; this.arah(); if (turun && ! e.repeat && ! this.terkunci && jalan !== 'lari') this.kunciMouse(); return; }
            if (k === ' ') e.preventDefault(); if (! turun || e.repeat || e.ctrlKey || e.metaKey || e.altKey) return;
            ({ ' ': () => D?.pegang(), e: () => this.kerja(), t: () => D?.lempar(), c: () => this.gantiJongkok(), f: () => this.gantiSenter(), g: () => this.pakaiGaram(), m: () => (this.petaBesar = ! this.petaBesar), h: () => (this.panduan = true) })[k]?.();
        },
        arah() { S.input.x = (tekan.d ? 1 : 0) - (tekan.a ? 1 : 0); S.input.y = (tekan.s ? 1 : 0) - (tekan.w ? 1 : 0); S.input.lari = ! this.digendong && (!! tekan.lari || this.lari); if (S.input.lari && this.jongkok) { this.gantiJongkok(); if (this.jongkok) this.lari = S.input.lari = false; } },
        gantiJongkok() { if (this.jongkok && D && ! D.bisaBesar()) return this.beri('Duk! Kepalamu mentok. Keluar dulu dari kolong', 'info', 1800); if (! this.jongkok && this.dorong) D?.kerja(); this.jongkok = S.input.jongkok = ! S.input.jongkok; if (this.jongkok) { this.lari = false; S.input.lari = !! tekan.lari; } }, gantiLari() { if (this.digendong) return; this.lari = ! this.lari; if (this.lari && this.jongkok) { this.gantiJongkok(); if (this.jongkok) this.lari = false; } S.input.lari = this.lari; }, gantiSenter() { this.senter = S.senter = ! S.senter; },
        pakaiGaram() { if (this.garam > 0) D?.garam(); else this.beri('Garammu habis, beli lagi di toko', 'info'); },
        aksiPegang() { D?.pegang(); }, aksiLempar() { D?.lempar(); }, aksiKerja() { this.kerja(); }, kerja() { if (this.jongkok && typeof this.dekat === 'number') { this.gantiJongkok(); if (this.jongkok) return; } D?.kerja(); },
        stikMulai(e) { this.idStik = e.pointerId; e.currentTarget.setPointerCapture(e.pointerId); this.stikGerak(e); },
        stikGerak(e) { if (e.pointerId !== this.idStik) return; const r = this.$refs.stik.getBoundingClientRect(), x = (e.clientX - r.left - r.width / 2) / 42, y = (e.clientY - r.top - r.height / 2) / 42, j = Math.max(1, Math.hypot(x, y)); this.stik = { x: x / j, y: y / j }; S.input.x = Math.abs(this.stik.x) < 0.12 ? 0 : this.stik.x; S.input.y = Math.abs(this.stik.y) < 0.12 ? 0 : this.stik.y; },
        stikLepas() { this.idStik = null; this.stik = { x: 0, y: 0 }; S.input.x = S.input.y = 0; },

        beri(t, nada = 'info', lama = 3000) { this.pesan = ''; this.$nextTick(() => { this.pesan = t; this.nada = nada; }); clearTimeout(tPesan); tPesan = setTimeout(() => (this.pesan = ''), lama); },
        kabar(e, b) {
            const n = e.p === cfg.saya ? 'Kamu' : cfg.orang[e.p]?.nama ?? 'Teman', H = cfg.namaHantu;
            if (e.j === 'hancur') this.beri(`${n} mecahin ${b?.nama ?? 'barang'}! 😭`, 'jelek'); else if (e.j === 'setor') this.beri(e.pulang ? 'Target tercapai! Semua ke mobil 🚚' : 'Titik pertama beres! Lanjut ke titik ke-2', 'bagus', 5000);
            else if (e.j === 'kena' && e.p === cfg.saya) { this.luka = 1; S.guncang(1); } else if (e.j === 'tumbang' && e.p !== cfg.saya) this.beri(`${n} tumbang! Bawa helmnya ⛑️ ke lingkaran setor / mobil`, 'jelek', 5000); else if (e.j === 'bangkit' && e.p !== cfg.saya) this.beri(`${n} bangkit lagi!`, 'bagus');
            else if (e.j === 'lempar' && e.k !== cfg.saya) this.beri(`${n} ngelempar ${cfg.orang[e.k]?.nama ?? 'teman'}! 🤣`, 'info', 1800); else if (e.j === 'nyolong') this.beri(`Tuyul nyolong ${b?.nama ?? 'barang'}! Kejar 👶`, 'jelek'); else if (e.j === 'hantam') this.beri(`${H[e.h]} kena lempar, pingsan!`, 'bagus'); else if (e.j === 'garam') this.beri(`${n} nyebar garam 🧂`, 'info', 1800); else if (e.j === 'pulang') this.beri('Semua selamat, tancap gas!', 'bagus', 5000);
        },
        waktu() { return `${Math.floor(this.sisa / 60)}:${String(this.sisa % 60).padStart(2, '0')}`; },
        gambarPeta() {
            const k = this.$refs.peta; if (! k || ! k.offsetParent) return; const u = this.petaBesar ? 420 : 190; if (k.width !== u) k.width = k.height = u; const c = k.getContext('2d'), sel = Object.entries(cfg.sel), xs = sel.map(([, s]) => s.x), zs = sel.map(([, s]) => s.z), x0 = Math.min(...xs), z0 = Math.min(...zs), n = Math.max(Math.max(...xs) - x0, -z0) + 1, L = (u - 16) / n, ke = (x, z) => [8 + (x / cfg.K - x0 + 0.5) * L, 8 + (z / cfg.K - z0 + 0.5) * L];
            c.clearRect(0, 0, u, u); c.lineWidth = Math.max(2, L * 0.05);
            for (const [q, s] of sel) { const [x, y] = ke(s.x * cfg.K, s.z * cfg.K); if (! S.petaku.has(q)) continue; c.fillStyle = s.j === 'mobil' ? '#3E5A3A' : '#4A4560'; c.strokeStyle = '#CFC6EA'; c.fillRect(x - L / 2, y - L / 2, L, L); c.strokeRect(x - L / 2, y - L / 2, L, L); }
            for (const [q, l] of Object.entries(cfg.pintu)) { const [a, b] = q.slice(0, -1).split(',').map(Number), d = q.endsWith('x'), o = d ? `${a + 1},${b}` : `${a},${b + 1}`; if (! S.petaku.has(`${a},${b}`) && ! S.petaku.has(o)) continue; const [x, y] = ke((a + (d ? 0.5 : 0)) * cfg.K, (b + (d ? 0 : 0.5)) * cfg.K), w = l / cfg.K * L; c.fillStyle = '#FFD86B'; d ? c.fillRect(x - 2.5, y - w, 5, w * 2) : c.fillRect(x - w, y - 2.5, w * 2, 5); }
            c.textAlign = 'center'; c.textBaseline = 'middle'; const ikon = (t, x, z, b = 0.42) => { c.font = `${L * b}px sans-serif`; c.fillStyle = '#FFF'; c.fillText(t, ...ke(x, z)); }; ikon('🚚', 16, 2); const z = cfg.setor[S.k.ke]; if (z) ikon('🟩', z.x, z.z, 0.5); S.kereta.forEach((g) => ikon('🛒', g.x, g.z, 0.32));
            S.k.b.forEach((b, i) => { if (b && D?.barang[i]?.j === 'helm') ikon('⛑️', D.barang[i].x, D.barang[i].z, 0.4); });
            Object.values(S.tokoh).forEach((q) => { if (! q.g.visible) return; const [x, y] = ke(q.x, q.z); c.fillStyle = cfg.orang[q.id].warna; c.beginPath(); c.arc(x, y, L * 0.09, 0, 7); c.fill(); });
            const [x, y] = ke(S.me.x, S.me.z); c.save(); c.translate(x, y); c.rotate(-S.me.a); c.fillStyle = '#FFF'; c.strokeStyle = '#1E1E1E'; c.beginPath(); c.moveTo(0, -L * 0.17); c.lineTo(L * 0.11, L * 0.12); c.lineTo(0, L * 0.05); c.lineTo(-L * 0.11, L * 0.12); c.closePath(); c.fill(); c.stroke(); c.restore();
        },
    };
};
