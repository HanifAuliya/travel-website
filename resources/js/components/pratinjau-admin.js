import rapiMatematika from './matematika';

// Pratinjau "begini nanti tampil di situs" di form admin, ikut berubah selagi mengetik
// (membaca $wire.data langsung, tanpa bolak-balik ke server). Juga menghitung kolom yang diubah.
export default (asli, field, baru) => ({
    asli,
    field,
    baru,

    isi(k) {
        return this.$wire.data?.[k];
    },

    norm(f, v) {
        return f.tipe === 'checkbox' ? !! v : (v == null ? '' : String(v).trim());
    },

    adaUnggahan(f) {
        return f.tipe === 'gambar' && !! this.$wire.unggah?.[f.k];
    },

    berubah(f) {
        if (this.adaUnggahan(f)) return true;
        const sekarang = this.norm(f, this.isi(f.k));
        if (this.baru) return f.tipe === 'checkbox' ? sekarang : sekarang !== '';

        return this.norm(f, this.asli[f.k]) !== sekarang;
    },

    get jumlah() {
        return this.field.filter((f) => this.berubah(f)).length;
    },

    // ===== Bantuan untuk partial admin/pratinjau/* =====
    /** Nilai field sekarang sebagai teks ('' bila kosong). */
    v(k, cadangan = '') {
        const x = this.isi(k);
        return x == null || String(x).trim() === '' ? cadangan : String(x);
    },

    on(k) {
        return !! this.isi(k);
    },

    /** Label pilihan untuk field select. */
    pilihan(k, cadangan = '') {
        const f = this.field.find((x) => x.k === k);
        const x = this.isi(k);
        return f?.opsi?.[x ?? ''] ?? cadangan;
    },

    _tgl(k) {
        const x = this.isi(k);
        if (! x) return null;
        const d = new Date(String(x).length <= 10 ? `${x}T00:00` : x);
        return isNaN(d) ? null : d;
    },

    jam(k, cadangan = '--.--') {
        const d = this._tgl(k);
        return d ? `${String(d.getHours()).padStart(2, '0')}.${String(d.getMinutes()).padStart(2, '0')}` : cadangan;
    },

    tanggal(k, cadangan = '—') {
        const d = this._tgl(k);
        return d ? d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : cadangan;
    },

    rupiah(k) {
        return 'Rp' + Number(this.isi(k) || 0).toLocaleString('id-ID');
    },

    /** Teks soal SKD dengan tulisan matematika rapi (HTML aman, untuk x-html). */
    mat(k, perLangkah = false) {
        return rapiMatematika(this.v(k), perLangkah);
    },

    dua(k) {
        return String(parseInt(this.isi(k) || 0, 10)).padStart(2, '0');
    },
});
