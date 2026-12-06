// Hitung mundur trip berikutnya (boarding pass)
const pad = (n) => String(n).padStart(2, '0');

export default ({ berangkat, mulai, judul }) => ({
    berangkat: new Date(berangkat).getTime(),
    mulai: new Date(mulai).getTime(),
    judul,
    sisa: 0,
    sekarang: Date.now(),
    timer: null,

    init() {
        this.tick();
        this.timer = setInterval(() => this.tick(), 1000);
    },

    destroy() {
        clearInterval(this.timer);
    },

    tick() {
        this.sekarang = Date.now();
        this.sisa = this.berangkat - this.sekarang;
        if (this.sisa <= 0) clearInterval(this.timer);
    },

    get selesai() { return this.sisa <= 0; },
    get hari() { return Math.max(0, Math.floor(this.sisa / 86400000)); },
    get lewatHari() { return Math.floor(-this.sisa / 86400000); },

    get units() {
        const s = Math.max(0, this.sisa);
        return [
            { key: 'hari', label: 'HARI', value: String(Math.floor(s / 86400000)) },
            { key: 'jam', label: 'JAM', value: pad(Math.floor(s / 3600000) % 24) },
            { key: 'menit', label: 'MENIT', value: pad(Math.floor(s / 60000) % 60) },
            { key: 'detik', label: 'DETIK', value: pad(Math.floor(s / 1000) % 60) },
        ];
    },

    get persen() {
        const p = ((this.sekarang - this.mulai) / (this.berangkat - this.mulai)) * 100;
        return Math.min(100, Math.max(0, p));
    },

    get status() {
        if (this.selesai) return this.lewatHari < 1 ? 'BOARDING' : 'SELESAI';
        return this.hari <= 7 ? 'FINAL CALL' : 'ON SCHEDULE';
    },

    get selesaiJudul() {
        return this.lewatHari < 1 ? 'Hari ini berangkat!' : `${this.judul} sudah terlaksana!`;
    },

    get selesaiSub() {
        return this.lewatHari < 1 ? 'Cek barang bawaan sekali lagi!' : 'Saatnya bikin wacana jilid berikutnya~';
    },

    get ejekan() {
        if (this.selesai) return '"Bukan wacana lagi, terbukti!"';
        const h = this.hari;
        if (h > 90) return '"Masih lama, tapi nabungnya dari sekarang ya!"';
        if (h > 30) return '"Kali ini beneran berangkat, kan?"';
        if (h > 7) return '"Mulai bikin packing list, jangan mepet!"';
        if (h > 1) return '"Tinggal hitungan hari! Jangan ada yang sakit dulu!"';
        return '"Besok berangkat! Tari siap gedor pintu jam 3 pagi."';
    },
});
