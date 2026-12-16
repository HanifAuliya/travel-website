// Chat di room Latihan SKD (pasangan App\Livewire\Skd\Obrolan), gaya komentar live:
// tiap pesan muncul sebagai gelembung yang mengapung naik lalu hilang sendiri, tanpa panel/kotak.
// Tiap ~2 detik minta pesan baru setelah id terakhir; tanpa render ulang HTML dari server.
const LAMA_TAMPIL = 7000;

export default ({ sayaId, batas }) => ({
    ketik: false,   // kolom ketik terbuka?
    apung: [],      // pesan yang sedang mengapung di layar
    terakhir: 0,
    teks: '',
    batas,
    sibuk: false,
    timer: null,

    async init() {
        // Pesan lama tidak dimunculkan lagi; cukup catat id terakhir
        const lama = await this.$wire.ambil(0);
        this.terakhir = lama.length ? lama[lama.length - 1].id : 0;
        this.timer = setInterval(() => this.segarkan(), 2000);
        document.addEventListener('visibilitychange', () => { if (! document.hidden) this.segarkan(); });
    },

    destroy() {
        clearInterval(this.timer);
    },

    async segarkan() {
        if (document.hidden || this.sibuk) return;
        // Ada panel chat di samping papan (layar lebar) → biar panel itu aja yang nanya
        if (document.querySelector('[data-obrolan-panel]') && window.matchMedia('(min-width: 1024px)').matches) return;
        this.sibuk = true;
        try {
            this.tambah(await this.$wire.ambil(this.terakhir));
        } catch { /* koneksi putus: coba lagi di putaran berikutnya */ } finally {
            this.sibuk = false;
        }
    },

    tambah(daftar = []) {
        const baru = daftar.filter((p) => p.id > this.terakhir);
        if (! baru.length) return;
        this.terakhir = baru[baru.length - 1].id;
        baru.forEach((p, i) => setTimeout(() => this.munculkan(p), i * 350));
        if (baru.some((p) => p.pemain !== sayaId)) window.suara?.('pop');
    },

    munculkan(p) {
        // sedikit miring & geser acak biar kayak stiker ditempel
        this.apung = [...this.apung, { ...p, miring: (Math.random() * 4 - 2).toFixed(1), geser: Math.round(Math.random() * 24) }].slice(-6);
        setTimeout(() => (this.apung = this.apung.filter((a) => a.id !== p.id)), LAMA_TAMPIL);
    },

    async kirim(isi = this.teks) {
        isi = isi.trim();
        if (! isi) return;
        if (isi === this.teks.trim()) this.teks = '';
        const hasil = await this.$wire.kirim(isi);
        if (hasil) this.tambah([hasil]);
    },

    bukaTutup() {
        this.ketik = ! this.ketik;
        if (this.ketik) setTimeout(() => this.$refs.ketik?.focus({ preventScroll: true }), 150); // tunggu kolom tampil
    },

    punyaSaya(p) {
        return p.pemain === sayaId;
    },
});
