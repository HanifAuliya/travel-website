// Animasi muncul saat di-scroll
let obs;

export function setupReveal() {
    obs ??= new IntersectionObserver((entries) => {
        entries.forEach((e) => {
            if (e.isIntersecting) {
                e.target.classList.add('active');
                obs.unobserve(e.target);
            }
        });
    }, { threshold: 0.1 });
    document.querySelectorAll('.reveal:not(.active)').forEach((el) => obs.observe(el));
}
