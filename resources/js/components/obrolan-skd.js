// Chat di room Latihan SKD (pasangan App\Livewire\Skd\Obrolan).
// Tiap ~2 detik minta pesan baru setelah id terakhir; tanpa render ulang HTML dari server.
export default ({ sayaId, batas }) => ({
    buka: false,
    pesan: [],
    terakhir: 0,
    belumDibaca: 0,
    intip: null, // pesan terbaru orang lain, muncul sebentar di samping tombol saat chat tertutup
    teks: '',
    batas,
    sibuk: false,
    timer: null,

    async init() {
        this.tambah(await this.$wire.ambil(0), true);
        this.timer = setInterval(() => this.segarkan(), 2000);
        document.addEventListener('visibilitychange', () => { if (! document.hidden) this.segarkan(); });
    },

    destroy() {
        clearInterval(this.timer);
    },

    async segarkan() {
        if (document.hidden || this.sibuk) return;
        this.sibuk = true;
        try {
            this.tambah(await this.$wire.ambil(this.terakhir));
        } catch { /* koneksi putus: coba lagi di putaran berikutnya */ } finally {
            this.sibuk = false;
        }
    },

    tambah(daftar = [], awal = false) {
        const baru = daftar.filter((p) => p.id > this.terakhir);
        if (! baru.length) return;
        this.pesan = [...this.pesan, ...baru].slice(-80);
        this.terakhir = baru[baru.length - 1].id;
        const dariOrang = baru.filter((p) => p.pemain !== sayaId);
        if (! awal && dariOrang.length) {
            if (! this.buka) {
                this.belumDibaca += dariOrang.length;
                this.intip = dariOrang[dariOrang.length - 1];
                clearTimeout(this._intip);
                this._intip = setTimeout(() => (this.intip = null), 4000);
            }
            window.suara?.('pop');
        }
        this.gulung();
    },

    async kirim(isi = this.teks) {
        isi = isi.trim();
        if (! isi) return;
        if (isi === this.teks.trim()) this.teks = '';
        const hasil = await this.$wire.kirim(isi);
        if (hasil) this.tambah([hasil]);
    },

    bukaTutup() {
        this.buka = ! this.buka;
        if (this.buka) {
            this.belumDibaca = 0;
            this.intip = null;
            this.gulung();
            setTimeout(() => this.$refs.ketik?.focus({ preventScroll: true }), 80); // tunggu panel tampil
        }
    },

    gulung() {
        this.$nextTick(() => { const d = this.$refs.daftar; if (d) d.scrollTop = d.scrollHeight; });
    },

    punyaSaya(p) {
        return p.pemain === sayaId;
    },
});
