// Siapa Paling: milih satu teman (palingPilih) & animasi suara dibuka satu-satu (palingBuka).

export function palingPilih({ sisa, total, awal }) {
    let t = null, sibuk = false;
    return {
        pilih: awal, sisa, total,
        init() { t = setInterval(() => (this.sisa = Math.max(0, this.sisa - 1)), 1000); },
        destroy() { clearInterval(t); },
        get lebar() { return (this.sisa / this.total) * 100; },
        async ambil(id) {
            if (sibuk || this.sisa === 0 || id === this.pilih) return;
            const lama = this.pilih;
            this.pilih = id;
            sibuk = true;
            navigator.vibrate?.(20);
            try { await this.$wire.aksi('pilih', id); } catch { this.pilih = lama; } finally { sibuk = false; }
        },
    };
}

// Jadwalnya dihitung dari awal fase, jadi yang telat buka langsung lompat ke bagian yang lagi jalan.
export function palingBuka({ lewat, n, meriah }) {
    const suara = (i) => 700 + i * 420, tVonis = suara(n) + 500, mulai = performance.now() - lewat;
    let t = null, pesta = false;
    return {
        kini: lewat,
        init() {
            t = setInterval(() => {
                this.kini = performance.now() - mulai;
                if (! this.vonis) return;
                if (meriah && ! pesta && this.kini < tVonis + 1500) {
                    this.$root.querySelectorAll('[data-terpilih]').forEach((el) => { const r = el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + r.height / 3); });
                }
                pesta = true;
                clearInterval(t);
            }, 60);
        },
        destroy() { clearInterval(t); },
        sudah(i) { return this.kini >= suara(i); },
        hitung(urutan) { return urutan.filter((i) => this.sudah(i)).length; },
        get vonis() { return this.kini >= tVonis; },
    };
}
