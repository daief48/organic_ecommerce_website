import '@fontsource/hind-siliguri/400.css';
import '@fontsource/hind-siliguri/500.css';
import '@fontsource/hind-siliguri/600.css';
import '@fontsource/hind-siliguri/700.css';
import '@fontsource/noto-serif-bengali/700.css';
import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

// <form data-confirm="..."> asks before submitting
document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;
    if (message && !window.confirm(message)) event.preventDefault();
});

const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const bnDigits = (n) => String(n).replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]);

// Fade-and-rise as things scroll into view. Classes are removed afterwards so no
// transform is left behind (it would break fixed-position modals inside a card).
if (!still && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
        let order = 0;
        entries.forEach(({ isIntersecting, target }) => {
            if (!isIntersecting) return;
            observer.unobserve(target);
            const delay = Math.min(order++ * 90, 540);
            setTimeout(() => target.classList.add('reveal-in'), delay);
            setTimeout(() => target.classList.remove('reveal', 'reveal-in'), delay + 800);
        });
    }, { threshold: 0.05 });

    document.querySelectorAll('[data-reveal], main .card, main .section-title').forEach((el) => {
        if (el.parentElement.closest('.reveal, [data-no-reveal]')) return;
        el.classList.add('reveal');
        observer.observe(el);
    });

    // count-up numbers: <span data-count="15">
    const counter = new IntersectionObserver((entries) => entries.forEach(({ isIntersecting, target }) => {
        if (!isIntersecting) return;
        counter.unobserve(target);
        const end = Number(target.dataset.count);
        const start = performance.now();
        const tick = (now) => {
            const progress = Math.min(Math.max((now - start) / 1400, 0), 1);
            target.textContent = bnDigits(Math.round(end * (1 - (1 - progress) ** 3)));
            if (progress < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    }));
    document.querySelectorAll('[data-count]').forEach((el) => counter.observe(el));
}

// reading progress bar
const bar = document.querySelector('.scroll-progress');
if (bar) {
    const update = () => {
        const max = document.documentElement.scrollHeight - window.innerHeight;
        bar.style.transform = `scaleX(${max > 0 ? window.scrollY / max : 0})`;
    };
    window.addEventListener('scroll', update, { passive: true });
    update();
}
