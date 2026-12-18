// Telepon Rusak Gambar: isian satu langkah (tulis / tebak / gambar). Dikirim otomatis menjelang waktu habis.
export function teleponIsi({ jenis, sisa, contoh }) {
    return {
        jenis, contoh, teks: '', terkirim: false,
        warnaList: ['#1E1E1E', '#E5484D', '#F76B15', '#F5B700', '#30A46C', '#3E63DD', '#8E4EC6', '#8E5E33', '#FFC9A8', '#FFFFFF'],
        warna: '#1E1E1E', tebal: 10, hapus: false, riwayat: [], coret: false, adaCoretan: false,

        init() {
            if (this.jenis === 'gambar') {
                this.ctx = this.$refs.kanvas.getContext('2d');
                this.ctx.fillStyle = '#FFFFFF';
                this.ctx.fillRect(0, 0, 800, 600);
                this.ctx.lineCap = 'round';
                this.ctx.lineJoin = 'round';
            } else {
                this.$nextTick(() => this.$refs.teks?.focus({ preventScroll: true }));
            }
            // Kirim otomatis 1,5 detik sebelum habis (server masih nerima beberapa detik setelahnya)
            this.tOtomatis = setTimeout(() => this.kirim(true), Math.max(0, sisa * 1000 - 1500));
        },
        destroy() { clearTimeout(this.tOtomatis); },

        titik(e) {
            const r = this.$refs.kanvas.getBoundingClientRect();
            return [(e.clientX - r.left) * 800 / r.width, (e.clientY - r.top) * 600 / r.height];
        },
        mulaiGores(e) {
            if (this.terkirim) return;
            this.$refs.kanvas.setPointerCapture?.(e.pointerId);
            this.riwayat.push(this.ctx.getImageData(0, 0, 800, 600));
            if (this.riwayat.length > 25) this.riwayat.shift();
            this.coret = true;
            this.adaCoretan = true;
            this.akhir = this.titik(e);
            const [x, y] = this.akhir;
            this.ctx.fillStyle = this.hapus ? '#FFFFFF' : this.warna;
            this.ctx.beginPath();
            this.ctx.arc(x, y, (this.hapus ? this.tebal * 2.2 : this.tebal) / 2, 0, Math.PI * 2);
            this.ctx.fill();
        },
        gores(e) {
            if (! this.coret) return;
            const daftar = e.getCoalescedEvents?.() ?? [e];
            this.ctx.strokeStyle = this.hapus ? '#FFFFFF' : this.warna;
            this.ctx.lineWidth = this.hapus ? this.tebal * 2.2 : this.tebal;
            for (const ev of daftar) {
                const p = this.titik(ev);
                this.ctx.beginPath();
                this.ctx.moveTo(...this.akhir);
                this.ctx.lineTo(...p);
                this.ctx.stroke();
                this.akhir = p;
            }
        },
        akhiriGores() { this.coret = false; },
        urung() {
            const g = this.riwayat.pop();
            if (g) this.ctx.putImageData(g, 0, 0);
        },
        bersihkan() {
            this.riwayat.push(this.ctx.getImageData(0, 0, 800, 600));
            this.ctx.fillStyle = '#FFFFFF';
            this.ctx.fillRect(0, 0, 800, 600);
        },

        async kirim(otomatis = false) {
            if (this.terkirim) return;
            let isi;
            if (this.jenis === 'gambar') {
                if (otomatis && ! this.adaCoretan) return; // kosong → biar server isi "nggak sempat gambar"
                let url = this.$refs.kanvas.toDataURL('image/webp', 0.8);
                if (! url.startsWith('data:image/webp') || url.length > 500000) url = this.$refs.kanvas.toDataURL('image/jpeg', 0.75);
                isi = { gambar: url };
            } else {
                const t = this.teks.trim();
                if (! t) return;
                isi = { teks: t };
            }
            this.terkirim = true;
            clearTimeout(this.tOtomatis);
            try {
                await this.$wire.aksi('kirim', null, isi);
            } catch (e) {
                this.terkirim = false;
            }
        },
    };
}
