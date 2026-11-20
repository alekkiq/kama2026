/**
 * This file contains necessary javascript for elements that are intended
 * as purely decorative. Add nothing else!
 */

/**
 * Hero heading underline width fix
 */
document.addEventListener('DOMContentLoaded', () => {
    const h1 = document.getElementById('hero-heading');
    if (!h1) return; // pages without a hero heading

    const update = () => {
        const range = document.createRange();
        range.selectNodeContents(h1);
        const rects = [...range.getClientRects()];
        if (!rects.length) return;
        const widest = Math.max(...rects.map((r) => r.width));
        h1.style.setProperty('--text-w', `${widest}px`);
    };

    update();
    new ResizeObserver(update).observe(h1);
    document.fonts?.ready.then(update);
});

/**
 * Background binary 0s and 1s low opacity decoration
 */
document.addEventListener('DOMContentLoaded', () => {
    const els = [...document.querySelectorAll('[data-parallax]')];
    const reduce = matchMedia('(prefers-reduced-motion: reduce)');
    if (!els.length || reduce.matches) return;

    let ticking = false;

    const update = () => {
        ticking = false;
        const vh = innerHeight;
        for (const el of els) {
            if (!el.offsetParent) continue;
            const speed = parseFloat(el.dataset.parallax);
            const parentTop = el.offsetParent.getBoundingClientRect().top + scrollY;
            const center = parentTop + el.offsetTop + el.offsetHeight / 2;
            // 0 when the element is centred in the viewport; positive speed = scrolls slower than the page
            const d = Math.max(-vh, Math.min(vh, scrollY + vh / 2 - center));
            el.style.transform = `translate3d(0, ${d * speed}px, 0)`;
        }
    };

    const onScroll = () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } };

    addEventListener('scroll', onScroll, { passive: true });
    addEventListener('resize', onScroll);
    update();
});