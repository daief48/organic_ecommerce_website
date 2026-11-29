import '@fontsource/hind-siliguri/400.css';
import '@fontsource/hind-siliguri/500.css';
import '@fontsource/hind-siliguri/600.css';
import '@fontsource/hind-siliguri/700.css';
import '@fontsource/noto-serif-bengali/700.css';
import Alpine from 'alpinejs';

// search box dropdown: suggestions while typing, best sellers on an empty box
Alpine.data('search', (endpoint) => ({
    term: '', show: false, products: [], categories: [], active: -1, loaded: null, timer: null, request: null,

    init() { this.term = this.$refs.input.value; },
    // the order here is the order on screen: categories first, then products
    get links() { return [...this.categories, ...this.products]; },
    focus() { this.show = true; this.load(); },
    type() {
        this.show = true;
        this.active = -1;
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.load(), 200);
    },
    async load() {
        const term = this.term.trim();
        this.request?.abort(); // an older request must not overwrite what is shown now
        if (term === this.loaded) return;
        this.request = new AbortController();
        try {
            const response = await fetch(`${endpoint}?q=${encodeURIComponent(term)}`, { signal: this.request.signal, headers: { Accept: 'application/json' } });
            if (!response.ok) return;
            const { products, categories } = await response.json();
            Object.assign(this, { products, categories, loaded: term, active: -1 });
        } catch {
            // a newer keystroke cancelled this one, or we are offline: Enter still searches
        }
    },
    move(step) {
        const count = this.links.length;
        if (!count) return;
        this.show = true;
        this.active = this.active < 0 && step < 0 ? count - 1 : (this.active + step + count) % count;
    },
    go(event) {
        if (this.show && this.links[this.active]) {
            event.preventDefault();
            window.location = this.links[this.active].url;
        }
    },
}));

window.Alpine = Alpine;
Alpine.start();

// Below desktop width, a table too wide for its box turns into one card per row (.stacked in app.css).
// Tables that already fit stay tables.
const tables = [...document.querySelectorAll('.table-wrap > .table')];
tables.forEach((table) => {
    const labels = [...table.querySelectorAll('thead th')].map((th) => th.textContent.trim());
    table.querySelectorAll('tbody tr').forEach((row) => [...row.cells].forEach((cell, i) => {
        if (cell.colSpan > 1 || i === 0) cell.classList.add('cell-wide');
        else if (i === row.cells.length - 1 && ['', 'কাজ'].includes(labels[i])) cell.classList.add('cell-wide', 'cell-actions');
        else cell.dataset.label = labels[i] ?? '';
    }));
});
const stackIfWide = (table) => {
    const box = table.parentElement;
    if (window.innerWidth < 1280 && box.scrollWidth > box.clientWidth + 2) table.classList.add('stacked');
};
// A table can grow well after load (web fonts, emoji, a <details> opening), so watch its size
// instead of measuring once. This only ever adds the class, so it can not loop.
const sizes = new ResizeObserver((entries) => entries.forEach(({ target }) => stackIfWide(target)));
tables.forEach((table) => sizes.observe(table));
let lastWidth = window.innerWidth;
window.addEventListener('resize', () => {
    if (window.innerWidth === lastWidth) return; // phone address bar show/hide only changes height
    lastWidth = window.innerWidth;
    tables.forEach((table) => { table.classList.remove('stacked'); stackIfWide(table); });
});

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
