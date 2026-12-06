// Pratinjau "struk perubahan" di form admin: nilai lama dicoret → nilai baru disorot,
// ikut berubah selagi mengetik (membaca $wire.data langsung, tanpa bolak-balik ke server).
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

    teks(f, v) {
        if (f.tipe === 'checkbox') return v ? '✓ ya' : '✗ tidak';
        v = v == null ? '' : String(v).trim();
        if (v === '') return '—';
        if (f.tipe === 'select') return f.opsi?.[v] ?? v;
        if (f.tipe === 'rupiah') return 'Rp' + Number(v).toLocaleString('id-ID');
        if (f.tipe === 'datetime') return v.replace('T', ' ');
        if (f.tipe === 'gambar') return '🖼 ' + v.split('/').pop();

        return v;
    },

    nilaiBaru(f) {
        return this.adaUnggahan(f) ? '📤 foto baru (diunggah)' : this.teks(f, this.isi(f.k));
    },

    get jumlah() {
        return this.field.filter((f) => this.berubah(f)).length;
    },
});
