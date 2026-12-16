// Juragan Nusantara: bidak, dadu, dan uang di papan. Server mengirim satu "kejadian" per giliran yang terus
// ditambah isinya (jalan, uang, info). Tiap HP hanya memutar bagian yang belum diputar, berurutan:
// dadu berguling → bidak lompat petak demi petak → kartu kejutan → koin terbang dari yang bayar ke yang terima.

const tunggu = (ms) => new Promise((r) => setTimeout(r, ms));
const hemat = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

// Ukuran grid papan (dalam % lebar papan): padding 1, jarak antar petak .5, 8 petak
const PAD = 1;
const JARAK = 0.5;
const PETAK = (100 - PAD * 2 - JARAK * 7) / 8;
const tengahSel = (n) => PAD + (n - 1) * (PETAK + JARAK) + PETAK / 2;

const KEJUTAN_KELAS = 'bg-mustard-400 text-charcoal-900';

export default function juragan({ posisi = {}, seq = 0, id = 0, jumlah = null, letak = [] } = {}) {
    return {
        pos: { ...posisi },
        seq,
        idKejadian: id,
        sudah: jumlah ?? { jalan: 0, uang: 0, info: 0, jual: 0 },
        antrian: Promise.resolve(),
        pesan: null,
        pesanKe: 0,

        init() {
            this.tata(false);
        },

        bidak(pid) {
            return this.$el.querySelector(`[data-bidak="${pid}"]`);
        },

        titikPetak(i) {
            const [baris, kolom] = letak[i] ?? [8, 8];
            return [tengahSel(kolom), tengahSel(baris)];
        },

        /** Letakkan semua bidak; yang sepetak berbaris rapi. */
        tata(halus = true) {
            const perPetak = {};
            Object.entries(this.pos).forEach(([pid, n]) => (perPetak[n] ??= []).push(pid));
            Object.entries(perPetak).forEach(([n, ids]) => {
                const [x, tengah] = this.titikPetak(+n);
                // Berdiri di bagian depan petak (pita nama) biar nggak ketutup gambar kota
                const y = tengah + PETAK * 0.3;
                ids.forEach((pid, i) => {
                    const el = this.bidak(pid);
                    if (! el) return;
                    const kolom = ids.length > 1 ? (i % 2) - 0.5 : 0;
                    const baris = ids.length > 2 ? Math.floor(i / 2) - (Math.ceil(ids.length / 2) - 1) / 2 : 0;
                    el.classList.toggle('tanpa-transisi', ! halus);
                    el.style.left = `${x + kolom * 4.6}%`;
                    el.style.top = `${y + baris * 2}%`;
                    el.style.zIndex = Math.round(y * 10) + i;
                });
            });
        },

        lompat(pid) {
            const badan = this.bidak(pid)?.firstElementChild;
            if (! badan) return;
            badan.classList.remove('bidak-loncat');
            void badan.offsetWidth;
            badan.classList.add('bidak-loncat');
        },

        tampilkan(ikon, teks, kelas, sub = null) {
            this.pesan = { ikon, teks, kelas, sub };
            this.pesanKe++;
        },

        nama(pid) {
            return this.bidak(pid)?.dataset.nama ?? '?';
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
            window.__jrSibuk = true;
            window.dispatchEvent(new CustomEvent('jr-sibuk', { detail: true }));
            const baru = k.id !== this.idKejadian;
            if (baru) {
                this.idKejadian = k.id;
                this.sudah = { jalan: 0, uang: 0, info: 0, jual: 0 };
            }
            const ambil = (kunci) => {
                const daftar = (k[kunci] ?? []).slice(this.sudah[kunci]);
                this.sudah[kunci] = (k[kunci] ?? []).length;
                return daftar;
            };
            const jalan = ambil('jalan');
            const info = ambil('info');
            const uang = ambil('uang');
            const jual = ambil('jual');

            // 1. Dadu
            if (baru && k.jenis === 'lempar') {
                window.dispatchEvent(new CustomEvent('jr-dadu', { detail: k.dadu }));
                window.suara?.('dadu');
                await tunggu(hemat ? 200 : 1050);
                if (k.dadu[0] === k.dadu[1]) this.tampilkan('🎲🎲', `Dobel ${k.dadu[0]}!`, 'bg-white text-charcoal-900', 'lempar lagi habis ini');
            } else if (baru && k.jenis === 'terbang') {
                this.tampilkan('✈️', `${this.nama(k.pemain)} terbang!`, 'bg-[#DCE8F5] text-charcoal-900');
            }

            // 2. Jalan (langkah pertama), lalu kartu kejutan, lalu langkah susulan (maju/mundur dari kartu)
            const kejutan = info.filter((x) => x.jenis === 'kejutan' || x.jenis === 'macet' || x.jenis === 'masuk-macet');
            const lain = info.filter((x) => ! kejutan.includes(x));
            for (const [n, j] of jalan.entries()) {
                if (n === 1) await this.kartu(kejutan.splice(0));
                await this.gerak(j);
            }
            await this.kartu(kejutan);

            // 3. Uang: koin terbang
            for (const j of jual) {
                this.tampilkan('🏚️', `${this.nama(j.pemain)} jual kota buat bayar`, 'bg-white text-charcoal-900', `dapat 💰${j.n}`);
                await tunggu(900);
            }
            for (const u of uang) await this.koin(u);

            // 4. Beli / bangun / ambil alih
            for (const x of lain) {
                const kota = document.querySelector(`[data-petak="${x.kotak}"] .nama-petak`)?.textContent ?? '';
                if (x.jenis === 'beli') this.tampilkan('🏷️', `${this.nama(x.pemain)} beli ${kota}!`, 'bg-sage-600 text-white');
                if (x.jenis === 'bangun') this.tampilkan(x.level === 4 ? '🌟' : '🏗️', `${this.nama(x.pemain)} bangun ${['Kavling', 'Rumah', 'Vila', 'Gedung', 'Ikon Kota'][x.level]}`, x.level === 4 ? 'bg-mustard-400 text-charcoal-900' : 'bg-white text-charcoal-900', `di ${kota}`);
                if (x.jenis === 'ambil') this.tampilkan('😈', `${this.nama(x.pemain)} ambil alih ${kota}!`, 'bg-charcoal-900 text-white');
                window.suara?.(x.jenis === 'ambil' ? 'salah' : 'benar');
                this.debu(x.kotak);
                await tunggu(1200);
            }
            if (k.bangkrut && baru !== null && uang.length) {
                this.tampilkan('💀', `${this.nama(k.bangkrut)} BANGKRUT!`, 'bg-sunset-600 text-white');
                window.suara?.('habis');
                await tunggu(1400);
            }

            this.pos = { ...posisi };
            this.tata();
            await tunggu(250);
            window.__jrSibuk = false;
            window.dispatchEvent(new CustomEvent('jr-sibuk', { detail: false }));
        },

        async gerak(j) {
            const pid = String(j.pemain);
            this.pos[pid] = j.dari;
            this.tata();
            if (j.terbang) {
                const el = this.bidak(pid);
                el?.classList.add('bidak-terbang');
                window.suara?.('naik');
                await tunggu(350);
                this.pos[pid] = j.ke;
                el?.classList.add('lambat');
                this.tata();
                await tunggu(hemat ? 100 : 1100);
                el?.classList.remove('bidak-terbang', 'lambat');
                this.lompat(pid);
                return;
            }
            for (const petak of j.langkah) {
                this.pos[pid] = petak;
                this.tata();
                this.lompat(pid);
                window.suara?.(petak === 0 ? 'pop' : 'langkah');
                await tunggu(hemat ? 60 : 210);
            }
            await tunggu(200);
        },

        async kartu(daftar) {
            for (const x of daftar) {
                if (x.jenis === 'kejutan') {
                    this.tampilkan('🎁', x.teks, KEJUTAN_KELAS, `kartu kejutan buat ${this.nama(x.pemain)}`);
                    window.suara?.('soal');
                    await tunggu(1700);
                } else if (x.jenis === 'masuk-macet') {
                    this.tampilkan('🚧', `${this.nama(x.pemain)} kejebak macet!`, 'bg-sunset-500 text-white', 'giliran berikutnya hangus, habis itu jalan lagi');
                    window.suara?.('salah');
                    await tunggu(1700);
                } else if (x.jenis === 'macet') {
                    this.tampilkan('🚧', `${this.nama(x.pemain)} masih kena macet`, 'bg-sunset-500 text-white', 'giliran ini dilewati, putaran depan udah bebas');
                    await tunggu(1300);
                }
            }
        },

        /** Koin terbang dari yang bayar ke yang terima (bank = tengah papan) + angka melayang. */
        async koin(u) {
            const dari = u.dari ? this.titikPetak(this.pos[u.dari] ?? 0) : [50, 50];
            const ke = u.ke ? this.titikPetak(this.pos[u.ke] ?? 0) : [50, 50];
            const plus = u.jenis !== 'bayar';
            const asal = plus ? [50, 50] : dari;
            const tuju = plus ? ke : ke;
            const jumlahKoin = Math.min(8, 3 + Math.floor(u.n / 100));
            window.suara?.('koin');
            for (let c = 0; c < jumlahKoin; c++) {
                const el = document.createElement('span');
                el.className = 'koin-jr';
                el.textContent = '🪙';
                el.style.left = `${asal[0]}%`;
                el.style.top = `${asal[1]}%`;
                this.$el.appendChild(el);
                const dx = this.$el.clientWidth * (tuju[0] - asal[0]) / 100;
                const dy = this.$el.clientHeight * (tuju[1] - asal[1]) / 100;
                const tinggi = -40 - Math.random() * 30;
                el.animate([
                    { transform: 'translate(-50%, -50%) scale(.4)', opacity: 0 },
                    { transform: `translate(calc(-50% + ${dx * 0.5}px), calc(-50% + ${dy * 0.5 + tinggi}px)) scale(1.15) rotate(180deg)`, opacity: 1, offset: 0.5 },
                    { transform: `translate(calc(-50% + ${dx}px), calc(-50% + ${dy}px)) scale(.7) rotate(360deg)`, opacity: 0.2 },
                ], { duration: hemat ? 200 : 750, delay: c * 70, easing: 'cubic-bezier(.3,.6,.4,1)', fill: 'forwards' })
                    .finished.then(() => el.remove());
            }
            // Angka melayang di atas bidak yang uangnya berubah
            const angka = (pid, teks, kelas) => {
                if (! pid) return;
                const [x, y] = this.titikPetak(this.pos[pid] ?? 0);
                const el = document.createElement('span');
                el.className = `angka-jr ${kelas}`;
                el.textContent = teks;
                el.style.left = `${x}%`;
                el.style.top = `${y}%`;
                this.$el.appendChild(el);
                setTimeout(() => el.remove(), 1600);
            };
            await tunggu(hemat ? 100 : 500);
            if (plus) angka(u.ke, `+${u.n}`, 'naik');
            else {
                angka(u.dari, `-${u.n}`, 'turun');
                angka(u.ke, `+${u.n}`, 'naik');
            }
            if (u.ket && u.n >= 100 && ! plus) this.tampilkan('💸', u.ket, 'bg-white text-charcoal-900', `💰${u.n}${u.ke ? ' ke ' + this.nama(u.ke) : ''}`);
            await tunggu(hemat ? 150 : 700);
        },

        /** Kepulan debu waktu bangunan muncul. */
        debu(i) {
            const [x, y] = this.titikPetak(i);
            for (let c = 0; c < 6; c++) {
                const el = document.createElement('span');
                el.className = 'debu-jr';
                el.style.left = `${x}%`;
                el.style.top = `${y + 2}%`;
                el.style.setProperty('--a', `${c * 60}deg`);
                this.$el.appendChild(el);
                setTimeout(() => el.remove(), 900);
            }
        },
    };
}

/**
 * Kartu tawaran melayang yang nempel di kota yang ditawarkan: dicoba di atas, bawah,
 * kanan, lalu kiri petak (yang muat di papan), dengan panah menunjuk ke petaknya.
 */
export function kartuJr(kotak) {
    return {
        tampil: false, x: null, y: null, panah: null, pX: 0, pY: 0, asal: '50% 50%', petak: null,
        init() {
            setTimeout(() => this.sibuk(!!window.__jrSibuk), 150);
        },
        sibuk(lagi) {
            this.tampil = !lagi;
            if (this.tampil) this.$nextTick(() => this.atur());
            else this.sorot(false);
        },
        sorot(nyala) {
            this.petak?.classList.toggle('petak-sorot', nyala);
        },
        atur() {
            if (kotak === null || !this.tampil) return;
            this.petak = document.querySelector(`[data-petak="${kotak}"]`);
            const k = this.$refs.kartu;
            if (!this.petak || !k) return;
            const w = this.$el.getBoundingClientRect();
            const r = this.petak.getBoundingClientRect();
            const kw = k.offsetWidth, kh = k.offsetHeight, jarak = 12, tepi = 6;
            const t = { kiri: r.left - w.left, kanan: r.right - w.left, atas: r.top - w.top, bawah: r.bottom - w.top };
            const cx = (t.kiri + t.kanan) / 2, cy = (t.atas + t.bawah) / 2;
            const jepit = (v, min, max) => Math.min(Math.max(v, min), Math.max(min, max));
            const datar = jepit(cx - kw / 2, tepi, w.width - kw - tepi);
            const tegak = jepit(cy - kh / 2, tepi, w.height - kh - tepi);
            const pilihan = [
                ['bawah', t.atas - jarak - kh >= tepi, datar, t.atas - jarak - kh],
                ['atas', t.bawah + jarak + kh <= w.height - tepi, datar, t.bawah + jarak],
                ['kiri', t.kanan + jarak + kw <= w.width - tepi, t.kanan + jarak, tegak],
                ['kanan', t.kiri - jarak - kw >= tepi, t.kiri - jarak - kw, tegak],
            ];
            const p = pilihan.find((c) => c[1]);
            if (p) {
                [this.panah, , this.x, this.y] = p;
            } else {
                // Nggak muat di mana pun → tengah papan, tanpa panah
                [this.panah, this.x, this.y] = [null, (w.width - kw) / 2, Math.max(tepi, (w.height - kh) / 2)];
            }
            this.pX = jepit(cx - this.x, 22, kw - 22);
            this.pY = jepit(cy - this.y, 22, kh - 22);
            // Kartu "keluar" dari arah kotanya
            this.asal = `${cx - this.x}px ${cy - this.y}px`;
            this.sorot(true);
        },
        destroy() {
            this.sorot(false);
        },
    };
}

