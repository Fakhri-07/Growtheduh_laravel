/*
 * GROWTHEDUH front-end behaviour (vanilla JS, no framework):
 *  - scroll reveal animations + header shadow
 *  - mobile menu
 *  - review carousel
 *  - star rating picker on the review form
 */

// ---------------------------------------------------------------- motion
function initMotion() {
    const root = document.documentElement;
    const onScroll = () => root.toggleAttribute('data-scrolled', window.scrollY > 8);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
        return;
    }

    const selector = '[data-reveal]:not([data-inview]), [data-stagger]:not([data-inview])';
    const io = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (entry.isIntersecting) {
                    entry.target.dataset.inview = 'true';
                    io.unobserve(entry.target);
                }
            }
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0.12 },
    );
    const inViewport = (el) => {
        const r = el.getBoundingClientRect();
        return r.top < window.innerHeight && r.bottom > 0;
    };

    // Content already on screen stays visible (no flicker); the rest reveals on scroll.
    document.querySelectorAll(selector).forEach((el) => {
        if (inViewport(el)) el.dataset.inview = 'instant';
        else io.observe(el);
    });
    root.setAttribute('data-motion', '');
}

// ----------------------------------------------------------- mobile menu
function initMobileMenu() {
    const button = document.querySelector('[data-menu-button]');
    const menu = document.getElementById('menu-mobile');
    if (!button || !menu) return;

    const setOpen = (open) => {
        menu.hidden = !open;
        button.setAttribute('aria-expanded', String(open));
        button.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
        button.querySelector('[data-icon-open]').hidden = open;
        button.querySelector('[data-icon-close]').hidden = !open;
        document.body.style.overflow = open ? 'hidden' : '';
    };
    button.addEventListener('click', () => setOpen(menu.hidden));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !menu.hidden) {
            setOpen(false);
            button.focus();
        }
    });
}

// -------------------------------------------------------------- carousel
function initCarousels() {
    document.querySelectorAll('[data-carousel]').forEach((wrap) => {
        const track = wrap.querySelector('[data-carousel-track]');
        const prev = wrap.querySelector('[data-carousel-prev]');
        const next = wrap.querySelector('[data-carousel-next]');
        if (!track) return;
        const update = () => {
            if (prev) prev.disabled = track.scrollLeft <= 4;
            if (next) next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
        };
        const step = (dir) => track.scrollBy({ left: dir * track.clientWidth * 0.9, behavior: 'smooth' });
        prev?.addEventListener('click', () => step(-1));
        next?.addEventListener('click', () => step(1));
        track.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);
        update();
    });
}

// ---------------------------------------------------------- star rating
function initRatingPicker() {
    document.querySelectorAll('[data-rating]').forEach((group) => {
        const labels = ['', 'Kurang', 'Cukup', 'Baik', 'Sangat baik', 'Luar biasa'];
        const stars = [...group.querySelectorAll('[data-star]')];
        const caption = group.querySelector('[data-rating-caption]');
        const paint = (n) => {
            stars.forEach((s, i) => s.classList.toggle('is-on', i < n));
            if (caption) caption.textContent = n ? labels[n] : 'Pilih rating';
        };
        const checked = () => Number(group.querySelector('input:checked')?.value ?? 0);
        group.addEventListener('change', () => paint(checked()));
        stars.forEach((s, i) => s.closest('label').addEventListener('mouseenter', () => paint(i + 1)));
        group.addEventListener('mouseleave', () => paint(checked()));
        paint(checked());
    });
}

// Live character counter for textareas with data-count.
function initCounters() {
    document.querySelectorAll('[data-count]').forEach((el) => {
        const out = document.getElementById(el.dataset.count);
        const update = () => out && (out.textContent = `${el.value.length}/${el.maxLength}`);
        el.addEventListener('input', update);
        update();
    });
}

// Copy-link buttons (article share).
function initCopyButtons() {
    document.querySelectorAll('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(btn.dataset.copy);
                const status = btn.parentElement.querySelector('[data-copy-status]');
                if (status) {
                    status.textContent = 'Tautan disalin';
                    setTimeout(() => (status.textContent = ''), 2000);
                }
            } catch {
                window.prompt('Salin tautan artikel:', btn.dataset.copy);
            }
        });
    });
}

// Show / hide password fields (x-password-input).
function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
        const input = document.getElementById(btn.getAttribute('aria-controls'));
        if (!input) return;
        btn.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', String(show));
            btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            btn.querySelector('[data-eye-open]').hidden = show;
            btn.querySelector('[data-eye-closed]').hidden = !show;
        });
    });
}

// Loading state on submit (forms with data-loading-form); prevents double submits.
function initLoadingForms() {
    document.querySelectorAll('form[data-loading-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('button[type="submit"][data-loading-text]');
            if (!btn || btn.disabled) return;
            // Defer so the browser submits before the button is disabled.
            setTimeout(() => {
                btn.disabled = true;
                btn.setAttribute('aria-busy', 'true');
                btn.querySelector('[data-spinner]')?.removeAttribute('hidden');
                const label = btn.querySelector('[data-label]');
                if (label) label.textContent = btn.dataset.loadingText;
            }, 0);
        });
    });
    // Restore buttons when the page comes back from the bfcache (browser Back).
    window.addEventListener('pageshow', (e) => {
        if (!e.persisted) return;
        document.querySelectorAll('button[aria-busy="true"]').forEach((btn) => {
            btn.disabled = false;
            btn.removeAttribute('aria-busy');
            btn.querySelector('[data-spinner]')?.setAttribute('hidden', '');
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initMotion();
    initMobileMenu();
    initCarousels();
    initRatingPicker();
    initCounters();
    initCopyButtons();
    initPasswordToggles();
    initLoadingForms();
});
