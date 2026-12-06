// Peta Jejak Perjalanan (Leaflet + OpenStreetMap)
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

export default (stops) => ({
    stops,
    aktif: -1,
    peta: null,
    markers: [],
    timer: null,

    init() {
        const L = window.L;
        const el = this.$refs.peta;
        if (!L || !el || !this.stops.length) return;

        this.peta = L.map(el, { scrollWheelZoom: false });
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            maxZoom: 18,
        }).addTo(this.peta);

        const titik = this.stops.map((s) => [s.lat, s.lng]);
        L.polyline(titik, { color: '#1E1E1E', weight: 6, opacity: 0.15 }).addTo(this.peta);
        L.polyline(titik, { color: '#FF6B4A', weight: 4, lineCap: 'round', className: 'rute-jejak' }).addTo(this.peta);

        this.markers = this.stops.map((s, i) => {
            const icon = L.divIcon({
                className: `pin-jejak ${s.titikAwal ? 'start' : ''}`,
                html: `<div class="pin"><span>${s.titikAwal ? '★' : i}</span></div>`,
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

        this.peta.fitBounds(L.latLngBounds(titik), { padding: [50, 50] });
        setTimeout(() => this.peta.invalidateSize(), 800);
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
        this.peta.flyTo([s.lat, s.lng], Math.max(this.peta.getZoom(), 10), { duration: durasi });
        this.peta.once('moveend', () => this.markers[i].openPopup());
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
                    this.peta.flyToBounds(window.L.latLngBounds(this.stops.map((s) => [s.lat, s.lng])), { padding: [50, 50], duration: 1.6 });
                    this.tandai(-1);
                }, 3800);
            }
        };
        langkah();
    },
});
