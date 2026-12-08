// Pemilih lokasi di form admin: tempel link Google Maps (dibaca server), cari nama tempat (OpenStreetMap), atau klik peta.
const bulat = (v) => Math.round(v * 1e7) / 1e7;
const angka = (v) => (v === null || v === '' || ! isFinite(parseFloat(v)) ? null : parseFloat(v));

export default function pilihLokasi({ lat, lng }) {
    return {
        link: '',
        cari: '',
        mencari: false,
        hasilCari: [],
        peta: null,
        pin: null,

        init() {
            const L = window.L;
            const a = angka(lat);
            const b = angka(lng);
            const ada = a !== null && b !== null;
            this.peta = L.map(this.$refs.peta, { scrollWheelZoom: false }).setView(ada ? [a, b] : [-2.9, 115.3], ada ? 14 : 7);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' }).addTo(this.peta);
            if (ada) this.taruh(a, b);

            this.peta.on('click', (e) => this.isi(e.latlng.lat, e.latlng.lng));
            this.$wire.$on('lokasi-terbaca', ({ lat, lng }) => {
                this.taruh(lat, lng);
                this.peta.setView([lat, lng], 15);
                this.link = '';
            });

            // Kalau Latitude/Longitude diketik manual, pin ikut pindah
            const sinkron = () => {
                const x = angka(this.$wire.data.lat);
                const y = angka(this.$wire.data.lng);
                if (x !== null && y !== null && Math.abs(x) <= 90 && Math.abs(y) <= 180) this.taruh(x, y);
            };
            ['f-lat', 'f-lng'].forEach((id) => document.getElementById(id)?.addEventListener('change', sinkron));
            setTimeout(() => this.peta.invalidateSize(), 200);
        },

        destroy() {
            this.peta?.remove();
        },

        taruh(lat, lng) {
            const L = window.L;
            if (! this.pin) {
                const icon = L.divIcon({ className: 'pin-jejak rencana', html: '<div class="pin"><span>📍</span></div>', iconSize: [38, 38], iconAnchor: [4, 40] });
                this.pin = L.marker([lat, lng], { draggable: true, icon }).addTo(this.peta);
                this.pin.on('dragend', () => {
                    const p = this.pin.getLatLng();
                    this.isi(p.lat, p.lng);
                });
            } else {
                this.pin.setLatLng([lat, lng]);
            }
        },

        // Simpan ke form (tanpa langsung kirim ke server; ikut terkirim saat Simpan)
        isi(lat, lng) {
            this.taruh(lat, lng);
            this.$wire.data.lat = bulat(lat);
            this.$wire.data.lng = bulat(lng);
        },

        baca() {
            if (this.link.trim()) this.$wire.bacaLokasi(this.link);
        },

        async cariTempat() {
            const q = this.cari.trim();
            if (! q) return;
            this.mencari = true;
            try {
                const url = 'https://nominatim.openstreetmap.org/search?format=json&limit=5&accept-language=id&q=' + encodeURIComponent(q);
                this.hasilCari = await (await fetch(url)).json();
                if (! this.hasilCari.length) window.dispatchEvent(new CustomEvent('toast', { detail: { pesan: 'Tempatnya nggak ketemu, coba nama lain atau tempel link Maps 🙏' } }));
            } catch {
                this.hasilCari = [];
            } finally {
                this.mencari = false;
            }
        },

        pilihHasil(h) {
            const a = parseFloat(h.lat);
            const b = parseFloat(h.lon);
            this.isi(a, b);
            this.peta.setView([a, b], 15);
            if (! this.$wire.data.nama) this.$wire.data.nama = h.display_name.split(',')[0];
            this.hasilCari = [];
        },
    };
}
