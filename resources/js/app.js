// AkabaGO front-end entry point.
//
// JavaScript is used only where it provides clear value. The public site is fully
// readable and navigable without it. Alpine.js is supplied by Livewire, so it is NOT
// imported here (importing it twice breaks Livewire).
//
// Later phases add: the learner activity player and Chart.js (loaded only on report
// pages), and the PWA service worker.

// Landing page polish. Everything here is optional: the page is complete without it.
document.documentElement.classList.add('js');

const reveals = document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-zoom, .stagger, .pop-in, .story-step');
if (reveals.length) {
    if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const io = new IntersectionObserver(
            (entries) => {
                entries.forEach((e) => {
                    if (e.isIntersecting) {
                        e.target.classList.add('is-in');
                        if (e.target.classList.contains('stagger')) {
                            setTimeout(() => e.target.classList.add('done'), 1400);
                        }
                        io.unobserve(e.target);
                    }
                });
            },
            { threshold: 0.1 },
        );
        reveals.forEach((el) => io.observe(el));
    } else {
        reveals.forEach((el) => el.classList.add('is-in', 'done'));
    }
}

// Header gains a shadow once the page is scrolled.
const header = document.querySelector('[data-site-header]');
if (header) {
    const onScroll = () => header.classList.toggle('shadow-soft', window.scrollY > 8);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
}

// Close the mobile menu after choosing a link.
document.querySelectorAll('details.nav-menu a').forEach((a) =>
    a.addEventListener('click', () => a.closest('details')?.removeAttribute('open')),
);
