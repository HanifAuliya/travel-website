// Panel chat di samping papan game (layar lebar), pasangan App\Livewire\Game\Obrolan dengan panel=true.
// Riwayat pesan tetap kelihatan; tiap ~2 detik minta pesan baru setelah id terakhir, tanpa render ulang HTML.
// Di layar kecil panelnya disembunyikan & chat melayang yang jalan, jadi panel ini berhenti nanya ke server.
export const LAYAR_PANEL = '(min-width: 1024px)';

export default ({ sayaId, batas }) => ({
    pesan: [],
    terakhir: 0,
    teks: '',
    batas,
    sibuk: false,
    timer: null,

    async init() {
        this.tambah(await this.$wire.ambil(0), false);
        this.timer = setInterval(() => this.segarkan(), 2000);
    },

    destroy() {
        clearInterval(this.timer);
    },

    async segarkan() {
        // Panel yang lagi nggak kelihatan (layar kecil / tab chat lain) nggak usah nanya ke server
        if (document.hidden || this.sibuk || this.$el.offsetParent === null) return;
        // Lagi main game 3D: nanya setengahnya aja, servernya dipakai buat posisi pemain
        if ((this.giliran = ! this.giliran) && document.querySelector('.panggung-umpet canvas, .panggung-kurir canvas, .panggung-kapal canvas')) return;
        this.sibuk = true;
        try {
            this.tambah(await this.$wire.ambil(this.terakhir));
        } catch { /* coba lagi nanti */ } finally {
            this.sibuk = false;
        }
    },

    tambah(daftar = [], bunyi = true) {
        const baru = daftar.filter((p) => p.id > this.terakhir);
        if (! baru.length) return;
        this.terakhir = baru[baru.length - 1].id;
        this.pesan = [...this.pesan, ...baru].slice(-80);
        if (bunyi && baru.some((p) => p.pemain !== sayaId)) window.suara?.('pop');
        this.$nextTick(() => {
            const d = this.$refs.daftar;
            if (d) d.scrollTop = d.scrollHeight;
        });
    },

    async kirim(isi = this.teks) {
        isi = isi.trim();
        if (! isi) return;
        if (isi === this.teks.trim()) this.teks = '';
        const hasil = await this.$wire.kirim(isi);
        if (hasil) this.tambah([hasil], false);
    },

    punyaSaya(p) {
        return p.pemain === sayaId;
    },
});
