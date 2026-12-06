// Peta jejak (sudah dikunjungi) & peta rencana next trip (Leaflet + OpenStreetMap)
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

export default (stops, rencana = false) => ({
    stops,
    rencana,
    aktif: -1,
    peta: null,
    markers: [],
    timer: null,
    bukaPopup: null,

    init() {
        const L = window.L;
        const el = this.$refs.peta;
        if (!L || !el || !this.stops.length) return;

        this.peta = L.map(el, { scrollWheelZoom: false });
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            maxZoom: 18,
        }).addTo(this.peta);

        // Garis rute hanya untuk peta rencana; peta jejak cuma kumpulan tempat yang pernah didatangi
        if (this.rencana) {
            const titik = this.stops.map((s) => [s.lat, s.lng]);
            L.polyline(titik, { color: '#1E1E1E', weight: 6, opacity: 0.15 }).addTo(this.peta);
            L.polyline(titik, { color: '#1E1E1E', weight: 3, lineCap: 'round', className: 'rute-rencana' }).addTo(this.peta);
        }

        this.markers = this.stops.map((s, i) => {
            const icon = L.divIcon({
                className: `pin-jejak ${s.titikAwal ? 'start' : ''} ${this.rencana ? 'rencana' : ''}`,
                html: `<div class="pin"><span>${s.titikAwal ? '★' : (this.rencana ? i : '✓')}</span></div>`,
                iconSize: [38, 38],
                iconAnchor: [4, 40],
                popupAnchor: [16, -38],
            });
            const fallback = `https://placehold.co/400x260/F4B942/1E1E1E?text=${encodeURIComponent(s.nama)}`;
            const popup = `
                <div class="bg-white p-2 pb-3">
                    <img src="${esc(s.foto || fallback)}" onerror="this.onerror=null;this.src='${fallback}'" alt="${esc(s.nama)}" class="w-full h-32 object-cover rounded">
                    <div class="px-1 pt-2">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-sage-600">${esc(s.daerah)}</div>
                        <div class="font-display font-extrabold text-base text-charcoal-900 leading-tight">${esc(s.nama)}</div>
                        <p class="font-hand text-lg leading-tight text-charcoal-900 !mt-1 !mb-0">${esc(s.catatan)}</p>
                        <div class="text-[10px] font-mono text-stone-400 mt-1">${esc(s.tanggal)}</div>
                    </div>
                </div>`;
            const m = L.marker([s.lat, s.lng], { icon, riseOnHover: true })
                .addTo(this.peta)
                .bindPopup(popup, { className: 'popup-jejak', maxWidth: 240, minWidth: 220 });
            m.on('click', () => this.tandai(i));
            return m;
        });

        // Tombol kecil buat lihat semua titik (kalau awalnya fokus ke kumpulan yang berdekatan)
        if (this.batas(true).toBBoxString() !== this.batas().toBBoxString()) {
            const Semua = L.Control.extend({
                onAdd: () => {
                    const b = L.DomUtil.create('button', 'leaflet-bar tombol-semua-titik');
                    b.type = 'button';
                    b.innerHTML = '🗺️ Semua';
                    b.title = 'Lihat semua tempat';
                    L.DomEvent.disableClickPropagation(b);
                    L.DomEvent.on(b, 'click', () => {
                        this.peta.closePopup();
                        this.tandai(-1);
                        this.peta.flyToBounds(this.batas(true), { padding: [50, 50], maxZoom: 16, duration: 1.2 });
                    });
                    return b;
                },
            });
            new Semua({ position: 'topright' }).addTo(this.peta);
        }

        this.peta.fitBounds(this.batas(), { padding: [50, 50], maxZoom: 16 });
        setTimeout(() => this.peta.invalidateSize(), 800);
    },

    // Peta rencana fokus ke daerah tujuan (titik kumpul yang jauh tetap tergambar).
    // Peta jejak fokus ke kumpulan tempat yang paling banyak & berdekatan (±15 km),
    // supaya pin-pin di satu kota nggak numpuk jadi satu. semua = true → semua titik.
    batas(semua = false) {
        const L = window.L;
        let dipakai = this.stops;
        if (!semua && this.rencana) {
            const tujuan = this.stops.filter((s) => !s.titikAwal);
            if (tujuan.length >= 2) dipakai = tujuan;
        } else if (!semua) {
            const dekat = (a, b) => L.latLng(a.lat, a.lng).distanceTo([b.lat, b.lng]) <= 15000;
            const kumpulan = this.stops
                .map((s) => this.stops.filter((t) => dekat(s, t)))
                .sort((a, b) => b.length - a.length)[0];
            if (kumpulan && kumpulan.length >= 2) dipakai = kumpulan;
        }
        return L.latLngBounds(dipakai.map((s) => [s.lat, s.lng]));
    },

    tandai(i) {
        this.aktif = i;
        this.markers.forEach((m, k) => m.getElement()?.classList.toggle('aktif', k === i));
        const list = this.$refs.list;
        const card = list?.querySelector(`[data-stop="${i}"]`);
        if (card && list.scrollHeight > list.clientHeight) {
            list.scrollTo({ top: card.offsetTop - list.offsetTop - 8, behavior: 'smooth' });
        }
    },

    fokus(i, durasi = 1.2) {
        if (!this.peta) return;
        const s = this.stops[i];
        this.tandai(i);
        // Batalkan popup yang masih menunggu dari klik sebelumnya (klik cepat beruntun)
        if (this.bukaPopup) this.peta.off('moveend', this.bukaPopup);
        this.bukaPopup = () => {
            this.bukaPopup = null;
            if (this.markers[i]?._map) this.markers[i].openPopup();
        };
        this.peta.once('moveend', this.bukaPopup);
        this.peta.flyTo([s.lat, s.lng], Math.max(this.peta.getZoom(), 15), { duration: durasi });
    },

    putarRute() {
        if (!this.peta) return;
        clearTimeout(this.timer);
        let i = 0;
        const langkah = () => {
            this.fokus(i, 1.6);
            i++;
            if (i < this.stops.length) {
                this.timer = setTimeout(langkah, 3400);
            } else {
                this.timer = setTimeout(() => {
                    this.peta.closePopup();
                    this.peta.flyToBounds(this.batas(), { padding: [50, 50], maxZoom: 16, duration: 1.6 });
                    this.tandai(-1);
                }, 3800);
            }
        };
        langkah();
    },
});
