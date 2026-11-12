/*
 * Disclosure menu: dropdowns, full-screen mobile menu and keyboard behaviour.
 *
 * Based on the W3C disclosure navigation example, licensed under the W3C Software License:
 * https://www.w3.org/Consortium/Legal/2015/copyright-software-and-document
 *
 * Expected markup:
 *   .disclosure-menu                  root element (header), contains everything below
 *   .mobile-menu-toggle               burger button
 *   #mobile-menu                      nav that is the overlay on mobile and the bar on desktop
 *   .disclosure-menu-toggle           dropdown button, followed by a sibling <ul>
 *   .toggle-level--1                  (extra class) opening it closes the other top-level dropdowns on desktop
 */


/** Viewport width (px) at which the mobile menu turns into the desktop bar. Match the `menu:` breakpoint. */
const mobileBreak = 992;

/** Delay (ms) before a hover-opened dropdown closes after the pointer leaves it. */
const hoverDelay = 300;

const SELECTORS = {
    root:         '.disclosure-menu',
    dropdownBtn:  '.disclosure-menu-toggle',
    mobileBtn:    '.mobile-menu-toggle',
    mobileMenu:   '#mobile-menu',
};

const CLASSES = {
    hidden:       '!hidden',
    scrollLocked: 'overflow-hidden',
};

/* Initialize Disclosure Menus */
window.addEventListener('load', function () {
    const menus = document.querySelectorAll(SELECTORS.root);

    for (let i = 0; i < menus.length; i++) {
        new DisclosureNav(menus[i]).init();
    }
}, false);


class DisclosureNav {

    /**
     * @param {HTMLElement} domNode Root element of the menu (.disclosure-menu).
     */
    constructor(domNode) {
        this.container = document;
        this.rootNode = domNode;

        this.useArrowKeys = true;

        /**
         * Hover timers, stored per menu item.
         * @type {WeakMap<HTMLElement, number>}
         */
        this.hoverTimers = new WeakMap();
    }

    /* ---------------------------------------------------------------------
     * Setup
     * ------------------------------------------------------------------ */

    /**
     * Registers all buttons, menus and listeners.
     */
    init() {
        this.initDropdowns();
        this.initMobileMenu();
        this.initGlobalListeners();
    }

    /**
     * Registers every dropdown button and attaches its listeners.
     */
    initDropdowns() {
        const buttons = this.rootNode.querySelectorAll(SELECTORS.dropdownBtn);

        buttons.forEach(button => {
            const menu = button.parentNode.querySelector(':scope > .submenu-panel');

            if (!menu) return;

            button.setAttribute('aria-expanded', 'false');
            this.toggleMenu(menu, false);

            menu.addEventListener('keydown', this.handleMenuKeyDown.bind(this));
            button.addEventListener('click', this.handleButtonClick.bind(this));
            button.addEventListener('keydown', this.handleButtonKeyDown.bind(this));

            this.initHover(button, menu);
        });
    }

    /**
     * Registers the burger button and the mobile menu.
     */
    initMobileMenu() {
        this.mobileButton = this.container.querySelector(SELECTORS.mobileBtn);
        this.mobileMenu = this.container.querySelector(SELECTORS.mobileMenu);

        if (!this.mobileMenu || !this.mobileButton) return;

        this.mobileButton.setAttribute('aria-expanded', 'false');
        this.toggleMenu(this.mobileMenu, false);

        this.mobileMenu.addEventListener('keydown', this.handleMenuKeyDown.bind(this));
        this.mobileButton.addEventListener('click', this.handleButtonClick.bind(this));
        this.mobileButton.addEventListener('keydown', this.handleButtonKeyDown.bind(this));
    }

    /**
     * Registers listeners that are not tied to a single button or menu.
     */
    initGlobalListeners() {
        this.rootNode.addEventListener('focusout', this.handleBlur.bind(this));
        this.rootNode.addEventListener('focusin', this.handleFocusIn.bind(this));

        this.container.addEventListener('keydown', this.handleKeyDown.bind(this));

        // Rotating a tablet past the breakpoint must not leave the scroll locked.
        window.addEventListener('resize', () => {
            if (window.innerWidth >= mobileBreak) {
                this.closeAllMenus(true);
            }
        });

        // Close open menus on a click outside the navigation.
        document.addEventListener('click', event => {
            if (
                !this.rootNode.contains(event.target) &&
                (this.hasOpenDropdowns() || this.isMobileMenuOpen())
            ) {
                this.closeAllMenus();
            }
        });
    }

    /* ---------------------------------------------------------------------
     * Opening and closing
     * ------------------------------------------------------------------ */

    /**
     * Shows or hides a menu.
     *
     * @param {HTMLElement} domNode Menu to toggle.
     * @param {boolean} show True to show, false to hide.
     */
    toggleMenu(domNode, show) {
        if (!domNode) return;

        if (domNode.id === 'mobile-menu') {
            domNode.classList.toggle(CLASSES.hidden, !show);

            if (show) {
                this.lockScroll();
            } else {
                this.unlockScroll();
            }

            return;
        }

        domNode.classList.toggle('is-open', show);
        domNode.inert = !show;
    }

    /**
     * Returns the submenu controlled by a button.
     *
     * @param {HTMLElement} button Disclosure button.
     * @returns {?HTMLElement}
     */
    getControlledMenu(button) {
        return button.parentNode.querySelector(':scope > .submenu-panel');
    }

    /**
     * Returns the <li> belonging to a disclosure button.
     *
     * @param {HTMLElement} button Disclosure button.
     * @returns {?HTMLElement}
     */
    getMenuItem(button) {
        return button.closest('li');
    }

    /**
     * Returns the immediate sibling disclosure buttons of a button.
     *
     * @param {HTMLElement} button Disclosure button.
     * @returns {HTMLElement[]}
     */
    getSiblingButtons(button) {
        const parentList = button.closest('ul');

        if (!parentList) return [];

        return Array.from(
            parentList.querySelectorAll(
                ':scope > li > .disclosure-menu-toggle'
            )
        );
    }

    /**
     * Opens a dropdown and closes any other open dropdowns in its sibling group.
     *
     * @param {HTMLElement} button Disclosure button.
     */
    openMenu(button) {
        const menu = this.getControlledMenu(button);

        if (!menu) return;

        this.closeSiblingMenus(button);

        button.setAttribute('aria-expanded', 'true');
        this.toggleMenu(menu, true);
    }

    /**
     * Closes other open dropdowns belonging to the same immediate parent list.
     *
     * @param {HTMLElement} button Disclosure button.
     */
    closeSiblingMenus(button) {
        const siblings = this.getSiblingButtons(button);

        siblings.forEach(sibling => {
            if (
                sibling !== button &&
                sibling.getAttribute('aria-expanded') === 'true'
            ) {
                this.closeMenu(sibling);
            }
        });
    }

    /**
     * Closes a dropdown and all of its expanded descendants.
     *
     * @param {HTMLElement} button Disclosure button.
     */
    closeMenu(button) {
        const menu = this.getControlledMenu(button);

        if (!menu) return;

        // Close any expanded descendants first.
        const descendants = menu.querySelectorAll(
            SELECTORS.dropdownBtn + '[aria-expanded="true"]'
        );

        descendants.forEach(descendant => {
            this.closeMenu(descendant);
        });

        // Cancel any pending hover-close timer for this item.
        this.clearHoverTimer(this.getMenuItem(button));

        button.setAttribute('aria-expanded', 'false');
        delete button.dataset.openByHover;

        this.toggleMenu(menu, false);
    }

    /**
     * Closes every dropdown but leaves the mobile menu alone.
     */
    closeDropdowns() {
        const buttons = this.rootNode.querySelectorAll(
            SELECTORS.dropdownBtn + '[aria-expanded="true"]'
        );

        buttons.forEach(button => {
            this.closeMenu(button);
        });
    }

    /**
     * Closes every dropdown and, below the breakpoint (or when forced),
     * the mobile menu.
     *
     * @param {boolean} [force] Close the mobile menu even at desktop width.
     */
    closeAllMenus(force = false) {
        this.closeDropdowns();

        if (
            this.mobileMenu &&
            this.mobileButton &&
            (force || window.innerWidth < mobileBreak)
        ) {
            this.mobileButton.setAttribute('aria-expanded', 'false');
            this.toggleMenu(this.mobileMenu, false);
        }
    }

    /**
     * Checks whether any dropdown is currently expanded.
     *
     * @returns {boolean}
     */
    hasOpenDropdowns() {
        return !!this.rootNode.querySelector(
            SELECTORS.dropdownBtn + '[aria-expanded="true"]'
        );
    }

    /**
     * Checks whether the mobile menu is currently expanded.
     *
     * @returns {boolean}
     */
    isMobileMenuOpen() {
        return (
            this.mobileButton?.getAttribute('aria-expanded') === 'true'
        );
    }

    /* ---------------------------------------------------------------------
     * Click and keyboard handlers
     * ------------------------------------------------------------------ */

    /**
     * Toggles the menu belonging to the clicked button.
     *
     * @param {MouseEvent} event
     */
    handleButtonClick(event) {
        const button = event.currentTarget;

        // Mobile overlay has its own independent behaviour.
        if (button === this.mobileButton) {
            const expanded = button.getAttribute('aria-expanded') === 'true';

            button.setAttribute('aria-expanded', String(!expanded));
            this.toggleMenu(this.mobileMenu, !expanded);

            return;
        }

        // Convert a hover-opened submenu into a click-opened submenu.
        if (button.dataset.openByHover === 'true') {
            delete button.dataset.openByHover;
            this.clearHoverTimer(this.getMenuItem(button));
            return;
        }

        const expanded = button.getAttribute('aria-expanded') === 'true';

        if (expanded) {
            this.closeMenu(button);
        } else {
            this.openMenu(button);
        }
    }

    /**
     * Keyboard handling on buttons.
     * ArrowDown moves into the controlled submenu.
     * Other navigation keys move between sibling disclosure buttons.
     *
     * @param {KeyboardEvent} event
     */
    handleButtonKeyDown(event) {
        if (!this.useArrowKeys) return;

        const button = event.currentTarget;

        if (event.key === 'ArrowDown') {
            event.preventDefault();

            if (button.getAttribute('aria-expanded') !== 'true') {
                this.openMenu(button);
            }

            const menu = this.getControlledMenu(button);
            menu?.querySelector('a')?.focus();

            return;
        }

        const siblingButtons = this.getSiblingButtons(button);
        const currentIndex = siblingButtons.indexOf(button);

        this.controlFocusByKey(event, siblingButtons, currentIndex);
    }

    /**
     * Keyboard handling inside a submenu.
     * Only handles keys for the closest submenu containing the event target.
     *
     * @param {KeyboardEvent} event
     */
    handleMenuKeyDown(event) {
        if (!this.useArrowKeys) return;

        const currentMenu = event.currentTarget;
        const targetMenu = event.target.closest('.submenu-panel');

        // Ignore events bubbling up from nested submenus.
        if (targetMenu !== currentMenu) return;

        const menuLinks = Array.from(
            currentMenu.querySelectorAll(':scope > div > ul > li > a')
        );

        const currentIndex = menuLinks.indexOf(document.activeElement);

        this.controlFocusByKey(event, menuLinks, currentIndex);
    }

    /**
     * Closes the deepest relevant open submenu on Escape.
     *
     * @param {KeyboardEvent} event
     */
    handleKeyDown(event) {
        if (event.key !== 'Escape') return;

        const openButtons = Array.from(
            this.rootNode.querySelectorAll(
                SELECTORS.dropdownBtn + '[aria-expanded="true"]'
            )
        );

        if (openButtons.length) {
            event.preventDefault();
            event.stopPropagation();

            const activeElement = document.activeElement;

            // Prefer the deepest open submenu containing the current focus.
            const focusedButtons = openButtons.filter(button => {
                return this.getMenuItem(button)?.contains(activeElement);
            });

            const candidates = focusedButtons.length
                ? focusedButtons
                : openButtons;

            const deepestButton = candidates.reduce((deepest, button) => {
                return this.getMenuDepth(button) > this.getMenuDepth(deepest)
                    ? button
                    : deepest;
            });

            this.closeMenu(deepestButton);
            deepestButton.focus();

            return;
        }

        // If no dropdown is open, Escape closes the mobile overlay.
        if (this.isMobileMenuOpen()) {
            event.preventDefault();
            event.stopPropagation();

            this.closeAllMenus();
            this.mobileButton.focus();
        }
    }

    /**
     * Returns the nesting depth of a menu item.
     *
     * @param {HTMLElement} button Disclosure button.
     * @returns {number}
     */
    getMenuDepth(button) {
        let depth = 0;
        let item = this.getMenuItem(button);

        while (item && this.rootNode.contains(item)) {
            depth++;
            item = item.parentElement?.closest('li');
        }

        return depth;
    }

    /**
     * Moves focus within a list of nodes based on the pressed key.
     *
     * @param {KeyboardEvent} keyboardEvent
     * @param {HTMLElement[]} nodeList Elements to move between.
     * @param {number} currentIndex Index of the currently focused element.
     */
    controlFocusByKey(keyboardEvent, nodeList, currentIndex) {
        if (!nodeList.length || currentIndex < 0) return;

        switch (keyboardEvent.key) {
            case 'ArrowUp':
            case 'ArrowLeft': {
                keyboardEvent.preventDefault();
                const prevIndex = Math.max(0, currentIndex - 1);
                nodeList[prevIndex].focus();
                break;
            }

            case 'ArrowDown':
            case 'ArrowRight': {
                keyboardEvent.preventDefault();
                const nextIndex = Math.min(nodeList.length - 1, currentIndex + 1);
                nodeList[nextIndex].focus();
                break;
            }

            case 'Home':
                keyboardEvent.preventDefault();
                nodeList[0].focus();
                break;

            case 'End':
                keyboardEvent.preventDefault();
                nodeList[nodeList.length - 1].focus();
                break;
        }
    }

    /**
     * Switches arrow key navigation on or off.
     *
     * @param {boolean} useArrowKeys
     */
    updateKeyControls(useArrowKeys) {
        this.useArrowKeys = useArrowKeys;
    }

    /* ---------------------------------------------------------------------
     * Focus handlers
     * ------------------------------------------------------------------ */

    /**
     * Closes the open menu when focus leaves the whole navigation.
     *
     * @param {FocusEvent} event
     */
    handleBlur(event) {
        if (!this.rootNode.contains(event.relatedTarget)) {
            this.closeAllMenus();
        }
    }

    /**
     * Desktop only: closes open dropdown branches when focus moves outside
     * their owning menu item.
     *
     * @param {FocusEvent} event
     */
    handleFocusIn(event) {
        if (window.innerWidth < mobileBreak) return;

        const openButtons = Array.from(
            this.rootNode.querySelectorAll(
                SELECTORS.dropdownBtn + '[aria-expanded="true"]'
            )
        );

        openButtons.forEach(button => {
            const item = this.getMenuItem(button);

            if (item && !item.contains(event.target)) {
                this.closeMenu(button);
            }
        });
    }

    /* ---------------------------------------------------------------------
     * Hover (desktop, devices that can hover)
     * ------------------------------------------------------------------ */

    /**
     * Registers hover behaviour for a dropdown.
     *
     * The owning <li> contains its submenu and all descendants, so moving
     * between nested submenu levels does not trigger the parent's mouseleave.
     *
     * @param {HTMLElement} button Disclosure button.
     * @param {HTMLElement} menu Controlled submenu.
     */
    initHover(button, menu) {
        const item = this.getMenuItem(button);

        if (!item || !window.matchMedia('(hover: hover)').matches) {
            return;
        }

        item.addEventListener('mouseenter', () => {
            if (window.innerWidth < mobileBreak) return;

            this.clearHoverTimer(item);

            // Don't turn a click- or keyboard-opened menu into a hover menu.
            if (
                button.getAttribute('aria-expanded') === 'true' &&
                button.dataset.openByHover !== 'true'
            ) {
                return;
            }

            // Already open through hover.
            if (button.dataset.openByHover === 'true') {
                return;
            }

            // Don't let mouse movement interrupt keyboard navigation.
            const focusedOpenButton = Array.from(
                this.rootNode.querySelectorAll(
                    SELECTORS.dropdownBtn + '[aria-expanded="true"]'
                )
            ).find(openButton => {
                return this.getMenuItem(openButton)?.contains(document.activeElement);
            });

            if (
                focusedOpenButton &&
                !this.getMenuItem(focusedOpenButton)?.contains(item)
            ) {
                return;
            }

            // Close siblings, but preserve ancestors.
            this.closeSiblingMenus(button);

            button.setAttribute('aria-expanded', 'true');
            button.dataset.openByHover = 'true';

            this.toggleMenu(menu, true);
        });

        item.addEventListener('mouseleave', () => {
            if (window.innerWidth < mobileBreak) return;

            this.clearHoverTimer(item);

            const timer = window.setTimeout(() => {
                this.closeHovered(button);
                this.hoverTimers.delete(item);
            }, hoverDelay);

            this.hoverTimers.set(item, timer);
        });
    }

    /**
     * Closes a hover-opened dropdown and its descendants,
     * unless focus is still inside its owning item.
     *
     * @param {HTMLElement} button Disclosure button.
     */
    closeHovered(button) {
        if (button.dataset.openByHover !== 'true') return;

        const item = this.getMenuItem(button);

        if (item?.contains(document.activeElement)) return;

        this.closeMenu(button);
    }

    /**
     * Clears the pending hover timer for a menu item.
     *
     * @param {?HTMLElement} item Menu item.
     */
    clearHoverTimer(item) {
        if (!item) return;

        const timer = this.hoverTimers.get(item);

        if (timer !== undefined) {
            clearTimeout(timer);
            this.hoverTimers.delete(item);
        }
    }

    /* ---------------------------------------------------------------------
     * Scroll lock (mobile overlay)
     * ------------------------------------------------------------------ */

    /** Prevents the page behind the mobile menu from scrolling. */
    lockScroll() {
        document.body.classList.add(CLASSES.scrollLocked);
    }

    /** Restores page scrolling. */
    unlockScroll() {
        document.body.classList.remove(CLASSES.scrollLocked);
    }
}