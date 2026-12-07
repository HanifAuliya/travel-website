// Loading setiap pindah halaman: begitu link/form diklik, muncul pita progres + mobil kecil di atas,
// supaya kelihatan halamannya lagi dimuat. Tidak menahan halaman baru (situs tetap terasa cepat).
// Layar loading besar (mobil jemput geng) tetap hanya di kunjungan pertama, lihat x-loading-mobil.
export function setupLoadingPindah() {
    const el = document.createElement('div');
    el.id = 'loading-pindah';
    el.setAttribute('role', 'status');
    el.setAttribute('aria-live', 'polite');
    el.innerHTML = '<div class="lp-pita"><div class="lp-isi"><span class="lp-mobil" aria-hidden="true">🚗</span></div></div>'
        + '<div class="lp-chip">🚗💨 otw halaman berikutnya…</div>';
    document.body.append(el);

    let jaga;
    const tampil = () => {
        el.classList.remove('aktif');
        void el.offsetWidth; // ulang animasi dari awal
        el.classList.add('aktif');
        clearTimeout(jaga);
        jaga = setTimeout(sembunyi, 12000); // jaga-jaga kalau ternyata tidak jadi pindah halaman
    };
    const sembunyi = () => el.classList.remove('aktif');

    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const a = e.target.closest('a[href]');
        if (! a || a.hasAttribute('download') || (a.target && a.target !== '_self') || a.closest('[data-tanpa-loading]')) return;
        const url = new URL(a.href, location.href);
        if (! /^https?:$/.test(url.protocol) || url.origin !== location.origin) return;
        if (url.pathname === location.pathname && url.search === location.search) return; // cuma lompat ke #bagian
        if (/\.[a-z0-9]{2,5}$/i.test(url.pathname)) return; // file (foto, pdf, video), bukan halaman
        tampil();
    });

    // Form biasa yang pindah halaman (mis. login admin). Form Livewire tidak pindah halaman.
    document.addEventListener('submit', (e) => {
        const f = e.target;
        if (e.defaultPrevented || f.getAttributeNames().some((n) => n.startsWith('wire:'))) return;
        tampil();
    });

    // Kembali lewat tombol back (halaman dari cache browser): sembunyikan lagi
    window.addEventListener('pageshow', sembunyi);
}
