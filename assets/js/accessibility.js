/**
 * Details element a11y setup.
 */
document.addEventListener('DOMContentLoaded', setupDetails);

function setupDetails() {
    const details = document.querySelectorAll('details');

    details.forEach(detail => {
        const summary = detail.querySelector('summary');
        const content = detail.querySelector('summary + *');

        detail.addEventListener('toggle', () => {
            if (detail.open) {
                summary.setAttribute('aria-expanded', 'true');
                content.setAttribute('aria-hidden', 'false');
            } else {
                summary.setAttribute('aria-expanded', 'false');
                content.setAttribute('aria-hidden', 'true');
            }
        })
    });

    document.addEventListener('click', event => {
        details.forEach(detail => {
            if (detail.open && !detail.contains(event.target)) {
                detail.removeAttribute('open'); // Triggers toggle event
            }
        });
    });
}

/**
 * Detect all links that open in new window.
 */
document.addEventListener('DOMContentLoaded', detectLinksBlank);

function detectLinksBlank() {
    const blankLinks = document.querySelectorAll('a[target="_blank"]:not(.icon-link), #site-footer a[target="_blank"]:not(.icon-link)');

    blankLinks.forEach(link => {
        link.setAttribute('aria-label', link.innerHTML + ' ' + localizeText.newwin);
    });
}


/**
 * Scroll back to top button
 */
document.addEventListener('DOMContentLoaded', setupBackToTop);
function setupBackToTop() {
    const button = document.getElementById('scroll-top');

    if (!button) return;

    const SHOW_AFTER = 400 // pixels scrolled
    let ticking = false;

    const update = () => {
        button.dataset.visible = window.scrollY > SHOW_AFTER ? 'true' : 'false';
        ticking = false
    }

    window.addEventListener('scroll', () => {
        if (!ticking) {
            ticking = true;
            requestAnimationFrame(update)
        }
    }, { passive: true });

    button.addEventListener('click', (e) => {
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });

        const header = document.querySelector('header');
        if (header) {
            header.setAttribute('tabindex', '-1');
            header.focus({ preventScroll: true });
        }
    });

    update();
}