// Ular Tangga: bidak & dadu di papan. Server cuma kirim "kejadian" terakhir (dadu, langkah, naik/turun);
// semua HP memutar animasi yang sama: dadu berguling → bidak lompat kotak demi kotak → meluncur di ular / naik tangga.
// Lapisan bidak di-wire:ignore supaya Livewire nggak mengganggu animasi; kejadian baru datang lewat event window
// 'ut-kejadian' dari elemen kecil yang di-render ulang tiap seq berubah.

const tunggu = (ms) => new Promise((r) => setTimeout(r, ms));
const geser = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

/** Titik tengah kotak n (0–100, sama dengan UlarTangga::titik di PHP). */
export function titik(n) {
    n = Math.max(1, Math.min(100, n));
    const baris = Math.floor((n - 1) / 10);
    const kolom = baris % 2 === 0 ? (n - 1) % 10 : 9 - ((n - 1) % 10);
    return [kolom * 10 + 5, (9 - baris) * 10 + 5];
}

export default function ularTangga({ posisi = {}, seq = 0 } = {}) {
    return {
        pos: { ...posisi },
        seq,
        antrian: Promise.resolve(),
        pesan: null,
        pesanKe: 0,

        init() {
            this.tata(false);
        },

        bidak(id) {
            return this.$el.querySelector(`[data-bidak="${id}"]`);
        },

        /** Letakkan semua bidak sesuai this.pos; yang sekotak disusun melingkar biar kelihatan semua. */
        tata(halus = true, kecuali = null) {
            const perKotak = {};
            Object.entries(this.pos).forEach(([id, n]) => (perKotak[n] ??= []).push(id));
            Object.entries(perKotak).forEach(([n, ids]) => {
                const r = ids.length > 1 ? 2.4 : 0;
                // Tengah kelompok digeser ke dalam biar bidak di kotak pinggir nggak kepotong tepi papan
                const [tx, ty] = titik(+n);
                const x = Math.max(4.6 + r, Math.min(95.4 - r, tx));
                const y = Math.max(5.6 + r, Math.min(93.6 - r, ty));
                ids.forEach((id, i) => {
                    if (id === kecuali) return;
                    const el = this.bidak(id);
                    if (! el) return;
                    const sudut = (i / ids.length) * Math.PI * 2 + Math.PI; // berdua: kiri-kanan
                    el.classList.toggle('tanpa-transisi', ! halus);
                    el.style.left = `${x + Math.cos(sudut) * r}%`;
                    el.style.top = `${y + Math.sin(sudut) * r}%`;
                    el.style.zIndex = 10 + i;
                });
            });
        },

        taruh(id, x, y) {
            const el = this.bidak(id);
            if (! el) return;
            el.style.left = `${x}%`;
            el.style.top = `${y}%`;
        },

        lompat(id) {
            const isi = this.bidak(id)?.firstElementChild;
            if (! isi) return;
            isi.classList.remove('bidak-lompat');
            void isi.offsetWidth; // reset animasi
            isi.classList.add('bidak-lompat');
        },

        /** Bidak meluncur mengikuti path SVG (badan ular / tangga) selama `lama` ms. */
        async meluncur(id, path, lama) {
            const el = this.bidak(id);
            if (! el || ! path || geser) return;
            const panjang = path.getTotalLength();
            el.classList.add('tanpa-transisi', 'meluncur');
            el.style.zIndex = 40;
            await new Promise((selesai) => {
                const mulai = performance.now();
                const langkah = (t) => {
                    const p = Math.min(1, (t - mulai) / lama);
                    const e = p < 0.5 ? 2 * p * p : 1 - Math.pow(-2 * p + 2, 2) / 2; // pelan-cepat-pelan
                    const titikJalur = path.getPointAtLength(e * panjang);
                    this.taruh(id, titikJalur.x, titikJalur.y);
                    p < 1 ? requestAnimationFrame(langkah) : selesai();
                };
                requestAnimationFrame(langkah);
            });
            el.classList.remove('meluncur');
        },

        tampilkan(teks, kelas) {
            this.pesan = { teks, kelas };
            this.pesanKe++;
        },

        terima({ kejadian, posisi, seq }) {
            if (seq <= this.seq) return;
            this.seq = seq;
            this.antrian = this.antrian.then(() => this.putar(kejadian, posisi)).catch(() => {
                this.pos = { ...posisi };
                this.tata();
            });
        },

        async putar(k, posisi) {
            window.dispatchEvent(new CustomEvent('ut-sibuk', { detail: true }));
            const id = String(k.pemain);

            // 1. Dadu berguling
            window.dispatchEvent(new CustomEvent('ut-dadu', { detail: k.dadu }));
            window.suara?.('dadu');
            await tunggu(geser ? 200 : 1000);

            // 2. Sinkronkan dulu posisi semua orang (kalau ada kejadian yang kelewat)
            const digeser = (k.geser ?? []).map((g) => String(g.pemain));
            this.pos = { ...this.pos, ...Object.fromEntries(Object.entries(posisi).filter(([p]) => p !== id && ! digeser.includes(p))) };
            digeser.forEach((p) => (this.pos[p] = k.ke)); // masih di kotaknya sampai kesenggol
            this.pos[id] = k.dari;
            this.tata();

            // 3. Jalan kotak demi kotak
            for (const kotak of k.langkah) {
                this.pos[id] = kotak;
                this.tata(true);
                this.lompat(id);
                window.suara?.(kotak === 100 ? 'pop' : 'langkah');
                await tunggu(geser ? 60 : 250);
            }
            await tunggu(150);

            // 4. Naik tangga / dipatok ular
            const nama = this.bidak(id)?.dataset.nama ?? '';
            if (k.jenis === 'tangga' || (k.jenis === 'menang' && k.mendarat !== k.ke)) {
                this.tampilkan(`🪜 ${nama} naik tangga! ${k.mendarat} → ${k.ke}`, 'bg-sage-600 text-white');
                window.suara?.('naik');
                await this.meluncur(id, document.getElementById(`ut-jalur-${k.mendarat}`), 1000);
            } else if (k.jenis === 'ular') {
                this.tampilkan(`🐍 ${nama} dipatok ular! ${k.mendarat} → ${k.ke}`, 'bg-sunset-500 text-white');
                this.bidak(id)?.firstElementChild?.classList.add('goyang-salah');
                window.suara?.('turun');
                await tunggu(350);
                await this.meluncur(id, document.getElementById(`ut-jalur-${k.mendarat}`), 1300);
                this.bidak(id)?.firstElementChild?.classList.remove('goyang-salah');
            } else if (k.jenis === 'mantul') {
                this.tampilkan(`↩️ Kelebihan! ${nama} mantul ke ${k.ke}`, 'bg-mustard-400 text-charcoal-900');
                window.suara?.('salah');
            }
            this.pos[id] = k.ke;
            this.tata(true);
            this.lompat(id);

            // 5. Nyenggol yang udah duluan di kotak itu → mundur satu
            if (k.geser?.length) {
                await tunggu(250);
                const korban = k.geser.map((g) => this.bidak(String(g.pemain))?.dataset.nama ?? '').join(' & ');
                this.tampilkan(`💥 ${nama} nyenggol ${korban}! mundur ke ${k.ke - 1}`, 'bg-[#8E5BB5] text-white');
                window.suara?.('salah');
                for (const g of k.geser) {
                    const p = String(g.pemain);
                    this.bidak(p)?.firstElementChild?.classList.add('goyang-salah');
                    this.pos[p] = g.ke;
                }
                this.tata(true);
                k.geser.forEach((g) => this.lompat(String(g.pemain)));
                await tunggu(600);
                k.geser.forEach((g) => this.bidak(String(g.pemain))?.firstElementChild?.classList.remove('goyang-salah'));
            }

            if (k.jenis === 'menang') {
                this.tampilkan(`👑 ${nama} sampai 100!`, 'bg-charcoal-900 text-white');
                window.suara?.('menang');
            } else if (k.lagi) {
                await tunggu(200);
                this.tampilkan(`🎲 Dapat 6! ${nama} lempar lagi`, 'bg-white text-charcoal-900');
            }
            await tunggu(300);
            window.dispatchEvent(new CustomEvent('ut-sibuk', { detail: false }));
        },
    };
}

/** Dadu 3D: berguling lalu berhenti di angka yang keluar. */
export function daduUT({ nilai = 1 } = {}) {
    // Rotasi kubus supaya sisi n menghadap ke depan
    const HADAP = { 1: [0, 0], 2: [0, -90], 3: [-90, 0], 4: [90, 0], 5: [0, 90], 6: [0, 180] };
    return {
        putaran: 0,
        guling: false,
        init() {
            this.atur(nilai, false);
        },
        atur(n, putar = true) {
            const [rx, ry] = HADAP[n] ?? HADAP[1];
            if (putar) this.putaran += 2;
            const k = this.putaran * 360;
            this.$refs.kubus.style.transform = `rotateX(${k + rx}deg) rotateY(${k + ry + (putar ? 360 : 0)}deg)`;
        },
        lempar(n) {
            this.guling = true;
            this.atur(n);
            setTimeout(() => (this.guling = false), 1000);
        },
    };
}
