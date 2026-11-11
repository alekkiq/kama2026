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
    show:         'show',
    firstLevel:   'toggle-level--1',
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

        /** @type {HTMLElement[]} Buttons that open a menu, index-matched with controlledNodes. */
        this.triggerNodes = [];
        /** @type {HTMLElement[]} Menus controlled by the buttons above. */
        this.controlledNodes = [];

        /** @type {?number} Index of the currently open menu, or null. */
        this.openIndex = null;
        this.useArrowKeys = true;

        /** @type {?number} Pending hover-close timer id. */
        this.hoverTimer = null;
        /** @type {?{item: HTMLElement, button: HTMLElement, menu: HTMLElement}} Dropdown currently opened by hover. */
        this.hoverItem = null;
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
     * Registers every dropdown button with its sibling <ul>, resets it to closed
     * and attaches click, keyboard and hover handling.
     */
    initDropdowns() {
        const buttons = this.rootNode.querySelectorAll(SELECTORS.dropdownBtn);

        for (let i = 0; i < buttons.length; i++) {
            const button = buttons[i];
            const menu = button.parentNode.querySelector('ul');

            if (menu) {
                // Save ref to button and controlled menu.
                this.triggerNodes.push(button);
                this.controlledNodes.push(menu);

                // Reset menus.
                button.setAttribute('aria-expanded', 'false');
                this.toggleMenu(menu, false);

                // Attach event listeners.
                menu.addEventListener('keydown', this.handleMenuKeyDown.bind(this));
                button.addEventListener('click', this.handleButtonClick.bind(this));
                button.addEventListener('keydown', this.handleButtonKeyDown.bind(this));
                this.initHover(button, menu);
            }
        }
    }

    /**
     * Registers the burger button and the mobile menu.
     */
    initMobileMenu() {
        const mobileButton = this.container.querySelector(SELECTORS.mobileBtn);
        const mobileMenu = this.container.querySelector(SELECTORS.mobileMenu);

        if (mobileMenu && mobileButton) {
            // Save ref to button and controlled menu.
            this.triggerNodes.push(mobileButton);
            this.controlledNodes.push(mobileMenu);

            // Attach event listeners.
            mobileMenu.addEventListener('keydown', this.handleMenuKeyDown.bind(this));
            mobileButton.addEventListener('click', this.handleButtonClick.bind(this));
            mobileButton.addEventListener('keydown', this.handleButtonKeyDown.bind(this));
        }
    }

    /**
     * Registers listeners that are not tied to a single button or menu.
     */
    initGlobalListeners() {
        this.rootNode.addEventListener('focusout', this.handleBlur.bind(this));
        this.container.addEventListener('keydown', this.handleKeyDown.bind(this));
        this.rootNode.addEventListener('focusin', this.handleFocusIn.bind(this));

        // Rotating a tablet past the breakpoint must not leave the scroll locked.
        window.addEventListener('resize', function () {
            if (window.innerWidth >= mobileBreak) {
                this.closeAllMenus(true);
            }
        }.bind(this));

        // Close open menus on a click outside the header.
        document.addEventListener('click', function (event) {
            if (this.openIndex !== null && !this.rootNode.contains(event.target)) {
                this.closeAllMenus();
            }
        }.bind(this));
    }

    /* ---------------------------------------------------------------------
     * Opening and closing
     * ------------------------------------------------------------------ */

    /**
     * Shows or hides a menu. The mobile menu also locks or unlocks page scroll,
     * dropdowns get or lose the `show` class.
     *
     * @param {HTMLElement} domNode Menu to toggle.
     * @param {boolean} show True to show, false to hide.
     */
    toggleMenu(domNode, show) {
        if (domNode) {
            if (show) {
                domNode.classList.remove(CLASSES.hidden);
                if ('mobile-menu' === domNode.id) {
                    this.lockScroll();
                } else {
                    domNode.classList.add(CLASSES.show);
                }
            } else {
                domNode.classList.add(CLASSES.hidden);
                if ('mobile-menu' === domNode.id) {
                    this.unlockScroll();
                } else {
                    domNode.classList.remove(CLASSES.show);
                }
            }
        }
    }

    /**
     * Opens or closes the menu at the given index and updates the button's aria-expanded.
     *
     * @param {number} index Index in triggerNodes / controlledNodes.
     * @param {boolean} expanded True to open, false to close.
     */
    toggleExpand(index, expanded) {
        if (this.triggerNodes[index]) {
            this.openIndex = expanded ? index : null;

            this.triggerNodes[index].setAttribute('aria-expanded', expanded);
            this.toggleMenu(this.controlledNodes[index], expanded);
        }
    }

    /**
     * Closes every dropdown but leaves the mobile menu alone.
     * Also cancels any pending hover timer.
     */
    closeDropdowns() {
        clearTimeout(this.hoverTimer);
        this.hoverItem = null;

        const buttons = this.rootNode.querySelectorAll(SELECTORS.dropdownBtn);
        for (let i = 0; i < buttons.length; i++) {
            const menu = buttons[i].parentNode.querySelector('ul');
            if (menu) {
                buttons[i].setAttribute('aria-expanded', 'false');
                this.toggleMenu(menu, false);
            }
        }
    }

    /**
     * Closes every dropdown and, below the breakpoint (or when forced), the mobile menu.
     *
     * @param {boolean} [force] Close the mobile menu even at desktop width (used on resize).
     */
    closeAllMenus(force) {
        this.closeDropdowns();

        // Mobile overlay: only touch it below the breakpoint, unless forced (resize)
        const mobileButton = this.container.querySelector(SELECTORS.mobileBtn);
        const mobileMenu = this.container.querySelector(SELECTORS.mobileMenu);

        if (mobileMenu && mobileButton && (force || window.innerWidth < mobileBreak)) {
            mobileButton.setAttribute('aria-expanded', 'false');
            this.toggleMenu(mobileMenu, false);
        }

        this.openIndex = null;
    }

    /**
     * Closes all dropdowns when a first-level (toggle-level--1) button is used,
     * so only one top-level dropdown is open at a time, on desktop and mobile.
     *
     * @param {HTMLElement} element The button that was clicked.
     */
    closeFirstLevelMenus(element) {
        if (element.classList.contains(CLASSES.firstLevel)) {
            this.closeDropdowns();
        }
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
        const buttonIndex = this.triggerNodes.indexOf(button);

        const buttonExpanded = button.getAttribute('aria-expanded') === 'true';
        this.closeFirstLevelMenus(button);
        this.toggleExpand(buttonIndex, !buttonExpanded);
    }

    /**
     * Keyboard handling on buttons: ArrowDown moves into an open menu,
     * other navigation keys move between the buttons.
     *
     * @param {KeyboardEvent} event
     */
    handleButtonKeyDown(event) {
        const targetButtonIndex = this.triggerNodes.indexOf(document.activeElement);

        // Move focus into the open menu if the current menu is open.
        if (this.useArrowKeys && this.openIndex === targetButtonIndex && event.key === 'ArrowDown') {
            event.preventDefault();
            this.controlledNodes[this.openIndex].querySelector('a').focus();
        }

        // Handle arrow key navigation between top-level buttons, if set.
        else if (this.useArrowKeys) {
            this.controlFocusByKey(event, this.triggerNodes, targetButtonIndex);
        }
    }

    /**
     * Keyboard handling inside the open menu: arrow keys, Home and End move between its links.
     * Ignores events that bubble up from a nested menu, so focus doesn't move twice.
     *
     * @param {KeyboardEvent} event
     */
    handleMenuKeyDown(event) {
        if (this.openIndex === null) {
            return;
        }
        if (event.currentTarget !== this.controlledNodes[this.openIndex]) {
            return;
        }

        const menuLinks = Array.prototype.slice.call(this.controlledNodes[this.openIndex].querySelectorAll('a'));
        const currentIndex = menuLinks.indexOf(document.activeElement);

        // Handle arrow key navigation within menu links, if set.
        if (this.useArrowKeys) {
            this.controlFocusByKey(event, menuLinks, currentIndex);
        }
    }

    /**
     * Closes everything on Escape.
     *
     * @param {KeyboardEvent} event
     */
    handleKeyDown(event) {
        if (event.key === 'Escape') {
            this.closeAllMenus();
        }
    }

    /**
     * Moves focus within a list of nodes based on the pressed key.
     *
     * @param {KeyboardEvent} keyboardEvent
     * @param {HTMLElement[]} nodeList Elements to move between.
     * @param {number} currentIndex Index of the currently focused element, or -1.
     */
    controlFocusByKey(keyboardEvent, nodeList, currentIndex) {
        switch (keyboardEvent.key) {
            case 'ArrowUp':
            case 'ArrowLeft':
                keyboardEvent.preventDefault();
                if (currentIndex > -1) {
                    const prevIndex = Math.max(0, currentIndex - 1);
                    nodeList[prevIndex].focus();
                }
                break;
            case 'ArrowDown':
            case 'ArrowRight':
                keyboardEvent.preventDefault();
                if (currentIndex > -1) {
                    const nextIndex = Math.min(nodeList.length - 1, currentIndex + 1);
                    nodeList[nextIndex].focus();
                }
                break;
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
     * Closes the open menu when focus leaves the whole header.
     *
     * @param {FocusEvent} event
     */
    handleBlur(event) {
        const menuContainsFocus = this.rootNode.contains(event.relatedTarget);
        if (!menuContainsFocus && this.openIndex !== null) {
            this.toggleExpand(this.openIndex, false);
        }
    }

    /**
     * Desktop only: when focus lands outside an open dropdown's list item, closes that dropdown.
     * Checks aria-expanded in the DOM, since openIndex tracks only one menu.
     *
     * @param {FocusEvent} event
     */
    handleFocusIn(event) {
        // Desktop only: on mobile the menus behave as an accordion
        if (window.innerWidth < mobileBreak) {
            return;
        }

        const open = this.rootNode.querySelectorAll(SELECTORS.dropdownBtn + '[aria-expanded="true"]');

        for (let i = 0; i < open.length; i++) {
            const item = open[i].parentNode; // the <li> holding the link, button and dropdown

            if (!item.contains(event.target)) {
                open[i].setAttribute('aria-expanded', 'false');
                this.toggleMenu(item.querySelector('ul'), false);

                if (this.triggerNodes[this.openIndex] === open[i]) {
                    this.openIndex = null;
                }
            }
        }
    }

    /* ---------------------------------------------------------------------
     * Hover (desktop, devices that can hover)
     * ------------------------------------------------------------------ */

    /**
     * Opens a dropdown on mouse enter and closes it hoverDelay ms after mouse leave.
     * The timer sits on the <li>, so moving from the link to the dropdown doesn't count as leaving.
     *
     * @param {HTMLElement} button The dropdown's toggle button.
     * @param {HTMLElement} menu The dropdown <ul>.
     */
    initHover(button, menu) {
        const self = this;
        const item = button.parentNode;

        // Only for devices that can really hover
        if (!window.matchMedia('(hover: hover)').matches) {
            return;
        }

        item.addEventListener('mouseenter', function () {
            if (window.innerWidth < mobileBreak) {
                return;
            }

            clearTimeout(self.hoverTimer);

            // Moving to another item: close the previous one immediately, so they don't overlap
            if (self.hoverItem && self.hoverItem.item !== item) {
                self.closeHovered();
            }

            self.hoverItem = { item: item, button: button, menu: menu };
            self.toggleMenu(menu, true);
        });

        item.addEventListener('mouseleave', function () {
            if (window.innerWidth < mobileBreak) {
                return;
            }

            clearTimeout(self.hoverTimer);
            self.hoverTimer = setTimeout(function () {
                self.closeHovered();
            }, hoverDelay);
        });
    }

    /**
     * Closes the hover-opened dropdown, unless it was opened with the keyboard
     * (aria-expanded is true) or has focus inside.
     */
    closeHovered() {
        const h = this.hoverItem;
        if (!h) {
            return;
        }

        if (h.button.getAttribute('aria-expanded') !== 'true' && !h.item.contains(document.activeElement)) {
            this.toggleMenu(h.menu, false);
        }
        this.hoverItem = null;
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