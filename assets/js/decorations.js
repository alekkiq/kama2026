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
    if (!els.length) return;

    const deco = els[0].offsetParent; // .page-deco
    const reduce = matchMedia('(prefers-reduced-motion: reduce)');
    const GAP = 48; // min px of clear space between two blocks on the same side
    const geo = new Map(); // el -> { speed, center }

    /**
     * Hide any block that would overlap the previous visible block on its side,
     * then cache the geometry the parallax needs. offsetTop/offsetHeight ignore
     * the parallax transform, so this is stable regardless of scroll position.
     */
    const layout = () => {
        const sides = { left: [], right: [] };
        for (const el of els) {
            sides[el.dataset.decoSide === 'right' ? 'right' : 'left'].push(el);
        }

        for (const list of Object.values(sides)) {
            list.sort((a, b) => a.offsetTop - b.offsetTop);
            let prevBottom = -Infinity;
            for (const el of list) {
                const fits = el.offsetTop >= prevBottom + GAP;
                el.toggleAttribute('data-deco-hidden', !fits);
                if (fits) prevBottom = el.offsetTop + el.offsetHeight;
            }
        }

        const parentTop = deco.getBoundingClientRect().top + scrollY;
        for (const el of els) {
            geo.set(el, {
                speed: parseFloat(el.dataset.parallax),
                center: parentTop + el.offsetTop + el.offsetHeight / 2,
            });
        }
    };

    /* Parallax */
    let ticking = false;

    const update = () => {
        ticking = false;
        const vh = document.documentElement.clientHeight;
        for (const el of els) {
            if (el.hasAttribute('data-deco-hidden')) continue;
            const { speed, center } = geo.get(el);
            // 0 when the element is centred in the viewport; positive speed = scrolls slower than the page
            const d = Math.max(-vh, Math.min(vh, scrollY + vh / 2 - center));
            el.style.transform = `translate3d(0, ${d * speed}px, 0)`;
        }
    };

    const onScroll = () => {
        if (!ticking) { ticking = true; requestAnimationFrame(update); }
    };

    const relayout = () => { layout(); if (!reduce.matches) onScroll(); };

    // Layout always runs (even with reduced motion) so blocks never overlap
    layout();
    deco.setAttribute('data-ready', ''); // reveal only after overlaps are resolved

    // Re-run when the page height changes (content load, images, accordions, etc.)
    const ro = new ResizeObserver(relayout);
    ro.observe(deco);
    const container = document.querySelector('.site-container');
    if (container) ro.observe(container); // catches shifts from above, e.g. alert banner dismissed
    addEventListener('resize', relayout);
    document.fonts?.ready.then(relayout);

    if (reduce.matches) return;
    addEventListener('scroll', onScroll, { passive: true });
    update();
});