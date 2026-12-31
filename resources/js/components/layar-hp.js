// Game 3D di HP: panggungnya jadi satu layar penuh & mendatar.
// Android: layar penuh asli + orientasi dikunci. iPhone nggak punya dua-duanya, jadi halamannya yang diputar 90° lewat CSS,
// lalu posisi sentuhan & kotak elemen ikut dibalik di sini supaya stik dan geser kamera semua game tetap pas.
const PANGGUNG = '.panggung-umpet, .panggung-kurir, .panggung-kapal';
let putar = false, aktif = false, tombol = null;

const pasangPemutar = () => {
    const x = Object.getOwnPropertyDescriptor(MouseEvent.prototype, 'clientX').get, y = Object.getOwnPropertyDescriptor(MouseEvent.prototype, 'clientY').get;
    Object.defineProperty(MouseEvent.prototype, 'clientX', { configurable: true, enumerable: true, get() { return putar ? y.call(this) : x.call(this); } });
    Object.defineProperty(MouseEvent.prototype, 'clientY', { configurable: true, enumerable: true, get() { return putar ? window.innerWidth - x.call(this) : y.call(this); } });
    const kotak = Element.prototype.getBoundingClientRect;
    Element.prototype.getBoundingClientRect = function () {
        const r = kotak.call(this);
        return putar ? new DOMRect(r.top, window.innerWidth - r.right, r.height, r.width) : r;
    };
};

const mau = () => sessionStorage.getItem('layar-hp') !== '0';
const cari = () => {
    const p = document.querySelector(PANGGUNG);
    return p && p.querySelector(':scope > [wire\\:ignore]') && ! p.querySelector('.rapat-kapal') ? p : null;
};

async function mintaPenuh() {
    try {
        if (! document.fullscreenElement) await document.documentElement.requestFullscreen?.({ navigationUI: 'hide' });
        await screen.orientation?.lock?.('landscape');
    } catch { /* nggak didukung (iPhone): cukup diputar CSS */ }
}

function atur() {
    const p = cari(), nyala = !! p && mau(), akar = document.documentElement;
    if (p && ! tombol?.isConnected) {
        tombol = document.createElement('button');
        tombol.type = 'button'; tombol.className = 'tombol-layar-hp';
        tombol.addEventListener('click', () => {
            sessionStorage.setItem('layar-hp', mau() ? '0' : '1');
            if (mau()) mintaPenuh(); else { screen.orientation?.unlock?.(); if (document.fullscreenElement) document.exitFullscreen?.(); }
            atur();
        });
        document.body.append(tombol);
    }
    if (! p && tombol) { tombol.remove(); tombol = null; }
    if (tombol) { const t = nyala ? '✕' : '⛶ Layar penuh'; if (tombol.textContent !== t) { tombol.textContent = t; tombol.setAttribute('aria-label', nyala ? 'Keluar dari layar penuh' : 'Layar penuh'); } }
    const tegak = window.innerHeight > window.innerWidth;
    akar.style.setProperty('--hp-l', `${window.innerWidth}px`); akar.style.setProperty('--hp-t', `${window.innerHeight}px`);
    if (nyala === aktif && (nyala && tegak) === putar) return;
    aktif = nyala; putar = nyala && tegak;
    akar.classList.toggle('layar-hp', aktif); akar.classList.toggle('layar-hp-putar', putar);
    window.dispatchEvent(new Event('resize'));
}

export default function layarHp() {
    if (! window.matchMedia('(pointer: coarse)').matches) return;
    pasangPemutar();
    // Browser cuma ngasih layar penuh kalau ada ketukan
    document.addEventListener('pointerup', (e) => { if (aktif && ! document.fullscreenElement && e.target !== tombol) mintaPenuh(); }, true);
    window.addEventListener('resize', atur);
    setInterval(atur, 400);
    atur();
}
