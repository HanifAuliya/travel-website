// Stiker "✈️ N hari lagi" (navbar & teaser di landing page)
export function setupCountdownChip() {
    document.querySelectorAll('[data-countdown-chip]').forEach(pasang);
}

function pasang(el) {
    const berangkat = new Date(el.dataset.berangkat).getTime();
    const update = () => {
        const sisa = berangkat - Date.now();
        const hari = Math.floor(sisa / 86400000);
        if (sisa <= 0) el.textContent = sisa > -86400000 ? 'Hari ini!' : 'Next trip?';
        else el.textContent = hari > 0 ? `${hari} hari lagi` : '< 24 jam!';
    };
    update();
    setInterval(update, 60000);
}
