// Itinerary: tandai acara yang sedang berlangsung ("sekarang di sini") & berikutnya
export default (acara) => ({
    acara: acara.map((a) => ({ ...a, mulai: Date.parse(a.mulai), selesai: Date.parse(a.selesai) })),
    sekarang: Date.now(),
    timer: null,

    init() {
        this.timer = setInterval(() => (this.sekarang = Date.now()), 30000);
    },

    destroy() {
        clearInterval(this.timer);
    },

    get indeksSekarang() {
        return this.acara.findIndex((a) => a.mulai <= this.sekarang && this.sekarang < a.selesai);
    },

    get indeksBerikutnya() {
        return this.acara.findIndex((a) => a.mulai > this.sekarang);
    },

    status(i) {
        const a = this.acara[i];
        if (i === this.indeksSekarang) return 'sekarang';
        if (a.selesai <= this.sekarang) return 'lewat';
        // Di sela-sela acara (mis. malam hari), tandai acara berikutnya
        if (this.indeksSekarang === -1 && i === this.indeksBerikutnya && this.sekarang >= this.acara[0].mulai) return 'berikutnya';
        return 'nanti';
    },

    get banner() {
        const awal = this.acara[0];
        const akhir = this.acara[this.acara.length - 1];
        if (this.sekarang < awal.mulai) {
            const hari = Math.ceil((awal.mulai - this.sekarang) / 86400000);
            return { label: 'BELUM BERANGKAT', teks: `Jadwal dimulai ${hari} hari lagi` };
        }
        if (this.sekarang >= akhir.selesai) return { label: 'TRIP SELESAI', teks: 'Semua jadwal kelar! 🎉' };
        const kini = this.acara[this.indeksSekarang];
        if (kini) return { label: 'SEKARANG', teks: kini.judul };
        return { label: 'BERIKUTNYA', teks: this.acara[this.indeksBerikutnya]?.judul ?? '-' };
    },
});
