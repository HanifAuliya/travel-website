import rapiMatematika from './matematika';

// Pratinjau "begini nanti tampil di situs" di halaman admin: semua item menu ditampilkan seperti di situs.
// Item yang sedang diubah ikut berubah selagi mengetik dan disorot; item baru muncul (disorot) di posisi
// tempat ia akan masuk sesuai urutannya. Membaca $wire langsung, tanpa bolak-balik ke server.
//   field   : [{k, label, tipe, opsi}] dari definisi menu
//   urut    : kunci urutan, mis. ['urutan'] atau ['-disetor_at'] (awalan '-' = menurun)
//   konteks : data tambahan per menu (avatar anggota, tanggal berangkat, …)
export default (field, urut, konteks) => ({
    field,
    urut,
    konteks: konteks ?? {},
    posisiTerakhir: null,

    get editId() {
        return this.$wire.editId;
    },

    get baru() {
        return this.$wire.editId === 'baru';
    },

    // ===== Jumlah kolom yang diubah (untuk tombol Simpan) =====
    isi(k) {
        return this.$wire.data?.[k];
    },

    norm(f, v) {
        return f.tipe === 'checkbox' ? !! v : (v == null ? '' : String(v).trim());
    },

    berubah(f) {
        if (f.tipe === 'gambar' && this.$wire.unggah?.[f.k]) return true;
        const sekarang = this.norm(f, this.isi(f.k));
        if (this.baru) return f.tipe === 'checkbox' ? sekarang : sekarang !== '';

        return this.norm(f, this.$wire.asli?.[f.k]) !== sekarang;
    },

    get jumlah() {
        return this.editId == null ? 0 : this.field.filter((f) => this.berubah(f)).length;
    },

    // ===== Daftar item untuk pratinjau =====
    get daftar() {
        const id = this.$wire.editId;
        let list = (this.$wire.daftarPratinjau ?? []).map((x, i) => ({ ...x, _i: i }));

        if (id != null) {
            const live = { ...(this.$wire.data ?? {}), _aktif: true };
            const gbr = this.$wire.gambarPratinjau ?? {};
            if (id === 'baru') {
                list.push({ ...live, id: '_baru', _baru: true, _gbr: gbr, _i: list.length + 0.5 });
            } else {
                list = list.map((x) => (x.id == id ? { ...x, ...live, _gbr: { ...x._gbr, ...gbr } } : x));
            }
        }

        return this.urut.length ? list.sort((a, b) => this.bandingkan(a, b)) : list;
    },

    bandingkan(a, b) {
        for (const kunci of this.urut) {
            const turun = kunci.startsWith('-');
            const k = turun ? kunci.slice(1) : kunci;
            const x = a[k];
            const y = b[k];
            const kosongX = x == null || x === '';
            const kosongY = y == null || y === '';
            if (kosongX || kosongY) {
                if (kosongX && kosongY) continue;
                return kosongX ? 1 : -1; // yang belum diisi di paling belakang
            }
            const nx = Number(x);
            const ny = Number(y);
            const c = ! isNaN(nx) && ! isNaN(ny) ? nx - ny : String(x).localeCompare(String(y));
            if (c) return turun ? -c : c;
        }

        return a._i - b._i;
    },

    /** Kelas sorotan untuk item yang sedang diubah / ditambah. */
    sorot(it) {
        return it._aktif ? (it._baru ? 'pratinjau-sorot pratinjau-sorot-baru' : 'pratinjau-sorot') : '';
    },

    /** Gulung panel pratinjau ke item yang disorot (saat mulai ubah/tambah dan saat posisinya pindah). */
    ikutiSorotan() {
        const posisi = this.daftar.findIndex((x) => x._aktif);
        const kunci = `${this.editId}:${posisi}`;
        if (posisi < 0 || kunci === this.posisiTerakhir) {
            this.posisiTerakhir = posisi < 0 ? null : this.posisiTerakhir;
            return;
        }
        this.posisiTerakhir = kunci;
        this.$nextTick(() => {
            const panel = this.$refs.panel;
            const el = panel?.querySelector('.pratinjau-sorot');
            if (! panel || ! el) return;
            const atas = el.getBoundingClientRect().top - panel.getBoundingClientRect().top + panel.scrollTop;
            panel.scrollTo({ top: Math.max(0, atas - panel.clientHeight / 3), behavior: 'smooth' });
        });
    },

    // ===== Bantuan untuk partial admin/pratinjau/* (semuanya menerima satu item) =====
    t(it, k, cadangan = '') {
        const x = it?.[k];
        return x == null || String(x).trim() === '' ? cadangan : String(x);
    },

    on(it, k) {
        return !! it?.[k];
    },

    pil(it, k, cadangan = '') {
        const f = this.field.find((x) => x.k === k);
        return f?.opsi?.[it?.[k] ?? ''] ?? cadangan;
    },

    gbr(it, k) {
        return it?._gbr?.[k] ?? null;
    },

    _tgl(it, k) {
        const x = it?.[k];
        if (! x) return null;
        const d = new Date(String(x).length <= 10 ? `${x}T00:00` : x);
        return isNaN(d) ? null : d;
    },

    jam(it, k, cadangan = '--.--') {
        const d = this._tgl(it, k);
        return d ? `${String(d.getHours()).padStart(2, '0')}.${String(d.getMinutes()).padStart(2, '0')}` : cadangan;
    },

    tgl(it, k, cadangan = '—', opsi = { day: 'numeric', month: 'short', year: 'numeric' }) {
        const d = this._tgl(it, k);
        return d ? d.toLocaleDateString('id-ID', opsi) : cadangan;
    },

    rupiah(it, k) {
        return 'Rp' + Number(it?.[k] || 0).toLocaleString('id-ID');
    },

    dua(it, k) {
        return String(parseInt(it?.[k] || 0, 10)).padStart(2, '0');
    },

    /** Teks soal SKD dengan tulisan matematika rapi (HTML aman, untuk x-html). */
    mat(it, k, perLangkah = false) {
        return rapiMatematika(this.t(it, k), perLangkah);
    },

    /** Tanggal (YYYY-MM-DD) dari field datetime, untuk mengelompokkan per hari. */
    tanggalSaja(it, k) {
        return String(it?.[k] ?? '').slice(0, 10);
    },

    /** "Hari 2" dihitung dari tanggal berangkat trip (konteks.berangkat). */
    hariKe(tanggal) {
        if (! tanggal || ! this.konteks.berangkat) return '';
        const n = Math.round((new Date(`${tanggal}T00:00`) - new Date(`${this.konteks.berangkat}T00:00`)) / 864e5) + 1;
        return n >= 1 ? `Hari ${n}` : '';
    },
});
