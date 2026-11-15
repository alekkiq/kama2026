function initLatestPostsCarousels() {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const carousels = document.querySelectorAll('.kama-block-latest-posts--carousel');

    carousels.forEach((carousel) => {
        const viewport = carousel.querySelector('.kama-block-latest-posts__viewport');
        const track = carousel.querySelector('.kama-block-latest-posts__track');
        const prevButton = carousel.querySelector('[data-carousel-prev]');
        const nextButton = carousel.querySelector('[data-carousel-next]');
        const status = carousel.querySelector('[data-carousel-status]');

        if (!viewport || !track || !prevButton || !nextButton) {
            return;
        }

        const cards = Array.from(track.querySelectorAll('.kama-block-latest-posts__item'));
        if (cards.length === 0) {
            return;
        }

        // In RTL the track starts on the right, so horizontal direction flips.
        const direction = getComputedStyle(viewport).direction === 'rtl' ? -1 : 1;
        const statusTemplate = status?.dataset.statusText ?? '';
        let lastStatus = '';

        function getScrollDistance() {
            const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
            return cards[0].getBoundingClientRect().width + gap;
        }

        function getVisibleRange() {
            const bounds = viewport.getBoundingClientRect();
            const visible = cards
                .map((card, index) => ({ index, rect: card.getBoundingClientRect() }))
                .filter(({ rect }) => rect.left >= bounds.left - 1 && rect.right <= bounds.right + 1)
                .map(({ index }) => index);

            if (visible.length === 0) {
                return null;
            }

            return {
                first: visible[0] + 1,
                last: visible[visible.length - 1] + 1,
                total: cards.length,
            };
        }

        function updateState() {
            const offset = Math.abs(viewport.scrollLeft);
            const maxScroll = viewport.scrollWidth - viewport.clientWidth;

            prevButton.setAttribute('aria-disabled', String(offset <= 1));
            nextButton.setAttribute('aria-disabled', String(offset >= maxScroll - 1));

            const range = getVisibleRange();
            if (status && range && statusTemplate) {
                const text = statusTemplate
                    .replace('{first}', range.first)
                    .replace('{last}', range.last)
                    .replace('{total}', range.total);

                if (text !== lastStatus) {
                    status.textContent = text;
                    lastStatus = text;
                }
            }
        }

        function scrollCards(step) {
            viewport.scrollBy({
                left: step * direction * getScrollDistance(),
                behavior: reduceMotion.matches ? 'auto' : 'smooth',
            });
        }

        prevButton.addEventListener('click', () => {
            if (prevButton.getAttribute('aria-disabled') === 'true') return;
            scrollCards(-1);
        });

        nextButton.addEventListener('click', () => {
            if (nextButton.getAttribute('aria-disabled') === 'true') return;
            scrollCards(1);
        });

        let ticking = false;
        viewport.addEventListener('scroll', () => {
            if (!ticking) {
                window.requestAnimationFrame(() => {
                    updateState();
                    ticking = false;
                });
                ticking = true;
            }
        });

        window.addEventListener('resize', updateState);
        updateState();
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLatestPostsCarousels);
} else {
    initLatestPostsCarousels();
}