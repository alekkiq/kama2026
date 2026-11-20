/**
 * The main Javascript entrypoint. Import all major javascript here,
 * this is the file that will be compiled and enqueued in the theme.
 */

// necessary imports
import "./accessibility.js";
import "./disclosure-menu.js";

import "./alert-banner.js";
import "./decorations.js";
import "./animations.js";

const header = document.querySelector('#site-header');
const menu = document.querySelector('#mobile-menu');

const updateMenuHeight = () => {
    const headerBottom = header.getBoundingClientRect().bottom;
    const availableHeight = window.innerHeight - headerBottom;

    menu.style.setProperty(
        '--mobile-menu-height',
        `${Math.max(0, availableHeight)}px`
    );
};

window.addEventListener('scroll', updateMenuHeight, { passive: true });
window.addEventListener('resize', updateMenuHeight);

updateMenuHeight();