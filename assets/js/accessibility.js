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

// Detect all links that open in new window.
document.addEventListener('DOMContentLoaded', detectLinksBlank);

/**
 * Run function after DOMContentLoaded is loaded.
 */
function detectLinksBlank() {
    const blankLinks = document.querySelectorAll('a[target="_blank"], #site-footer a[target="_blank"]');

    blankLinks.forEach(link => {
        link.setAttribute('aria-label', link.innerHTML + ' ' + localizeText.newwin);
    });
}