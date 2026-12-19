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

// The demo game on the public home page (only does anything where the page has it).
import './demo-game.js';

// Hero depth: layers marked .parallax drift a few pixels with the pointer. Only with a mouse, and never for reduced motion.
const parallaxHost = document.querySelector('[data-parallax]');
if (parallaxHost && window.matchMedia('(hover: hover) and (pointer: fine)').matches && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    parallaxHost.addEventListener('pointermove', (e) => {
        const r = parallaxHost.getBoundingClientRect();
        parallaxHost.style.setProperty('--px', String(((e.clientX - r.left) / r.width - 0.5) * 2));
        parallaxHost.style.setProperty('--py', String(((e.clientY - r.top) / r.height - 0.5) * 2));
    });
    parallaxHost.addEventListener('pointerleave', () => {
        parallaxHost.style.setProperty('--px', '0');
        parallaxHost.style.setProperty('--py', '0');
    });
}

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

// ---- Portal shell -----------------------------------------------------------------------------------------------
// Plain JavaScript on data attributes (no inline handlers: the content security policy forbids them). The page is fully
// usable without it: links work, the menu is a <details>, and the sidebar is simply visible on large screens.

const sidebar = document.querySelector('[data-sidebar]');
if (sidebar) {
    const backdrop = document.querySelector('[data-drawer-backdrop]');
    const opener = document.querySelector('[data-sidebar-open]');
    const collapser = document.querySelector('[data-sidebar-collapse]');
    const wide = window.matchMedia('(min-width: 1024px)');
    let lastFocus = null;

    const setOpen = (open) => {
        sidebar.dataset.open = open ? 'true' : 'false';
        if (backdrop) backdrop.hidden = !open;
        opener?.setAttribute('aria-expanded', open ? 'true' : 'false');
        document.body.classList.toggle('overflow-hidden', open && !wide.matches);

        if (open) {
            lastFocus = document.activeElement;
            sidebar.querySelector('a, button')?.focus();
        } else if (lastFocus instanceof HTMLElement) {
            lastFocus.focus();
            lastFocus = null;
        }
    };

    opener?.addEventListener('click', () => setOpen(true));
    backdrop?.addEventListener('click', () => setOpen(false));
    sidebar.querySelector('[data-sidebar-close]')?.addEventListener('click', () => setOpen(false));
    sidebar.querySelectorAll('nav a').forEach((a) => a.addEventListener('click', () => { if (!wide.matches) setOpen(false); }));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && sidebar.dataset.open === 'true') setOpen(false); });
    wide.addEventListener('change', () => { if (wide.matches) setOpen(false); });

    // Desktop: collapse to icons, remembered between visits.
    const syncCollapse = () => {
        const collapsed = document.documentElement.dataset.sidebar === 'collapsed';
        if (collapser) {
            const label = collapsed ? collapser.dataset.labelExpand : collapser.dataset.labelCollapse;
            collapser.setAttribute('aria-label', label ?? '');
            collapser.setAttribute('aria-pressed', collapsed ? 'true' : 'false');
        }
    };
    collapser?.addEventListener('click', () => {
        const collapsed = document.documentElement.dataset.sidebar === 'collapsed';
        if (collapsed) delete document.documentElement.dataset.sidebar;
        else document.documentElement.dataset.sidebar = 'collapsed';
        try { localStorage.setItem('akabago.sidebar', collapsed ? 'expanded' : 'collapsed'); } catch (e) { /* private mode: not remembered */ }
        syncCollapse();
    });
    syncCollapse();
}

// The account menu is a <details>: close it when clicking elsewhere or pressing Escape.
document.addEventListener('click', (e) => {
    document.querySelectorAll('details.user-menu[open]').forEach((d) => { if (!d.contains(e.target)) d.removeAttribute('open'); });
});
document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    document.querySelectorAll('details.user-menu[open]').forEach((d) => { d.removeAttribute('open'); d.querySelector('summary')?.focus(); });
});

// ---- Forms: password visibility and a clear "working" state --------------------------------------------------------
document.addEventListener('click', (e) => {
    const btn = e.target instanceof Element ? e.target.closest('[data-toggle-password]') : null;
    if (!btn) return;
    const input = document.getElementById(btn.getAttribute('data-toggle-password') ?? '');
    if (!(input instanceof HTMLInputElement)) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.setAttribute('aria-pressed', show ? 'true' : 'false');
    btn.setAttribute('aria-label', show ? (btn.dataset.labelHide ?? '') : (btn.dataset.labelShow ?? ''));
    btn.querySelector('[data-icon-show]')?.classList.toggle('hidden', show);
    btn.querySelector('[data-icon-hide]')?.classList.toggle('hidden', !show);
});

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-loading-form') || e.defaultPrevented) return;
    const button = form.querySelector('button[type=submit]');
    if (!(button instanceof HTMLButtonElement)) return;
    button.setAttribute('aria-busy', 'true');
    button.classList.add('is-loading');
    const label = button.querySelector('[data-label]');
    if (label && button.dataset.loadingText) label.textContent = button.dataset.loadingText;
    // Disabled on the next tick, so the browser still submits the form (and its remembered value) normally.
    setTimeout(() => { button.disabled = true; }, 0);
});
// A page restored from the back/forward cache must not stay stuck in "working".
window.addEventListener('pageshow', (e) => {
    if (!e.persisted) return;
    document.querySelectorAll('button.is-loading').forEach((b) => { b.disabled = false; b.classList.remove('is-loading'); b.removeAttribute('aria-busy'); });
});
