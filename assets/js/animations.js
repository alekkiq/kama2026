import { gsap } from "gsap";

// Configuration
const ANIMATION_DEFAULTS = {
    duration: 0.65,
    ease: "power2.out",
};

const ANIMATIONS = {
    "kama-fade-in": {
        from: { autoAlpha: 0 },
        to: { autoAlpha: 1 },
    },

    "kama-fade-up": {
        from: { autoAlpha: 0, y: 24 },
        to: { autoAlpha: 1, y: 0 },
    },

    "kama-fade-down": {
        from: { autoAlpha: 0, y: -24 },
        to: { autoAlpha: 1, y: 0 },
    },

    "kama-fade-left": {
        from: { autoAlpha: 0, x: 24 },
        to: { autoAlpha: 1, x: 0 },
    },

    "kama-fade-right": {
        from: { autoAlpha: 0, x: -24 },
        to: { autoAlpha: 1, x: 0 },
    },

    "kama-grow-y": {
        from: { scaleY: 0, transformOrigin: "top" },
        to: { scaleY: 1 },
        duration: 0.8,
    },

    "kama-grow-x": {
        from: { scaleX: 0, transformOrigin: "left" },
        to: { scaleX: 1 },
        duration: 0.8,
    },
};

// Classes for setting animation delays (after the element enters the viewport)
const ANIMATION_DELAYS = {
    "kama-delay-100": 0.1,
    "kama-delay-200": 0.2,
    "kama-delay-300": 0.3,
    "kama-delay-400": 0.4,
    "kama-delay-500": 0.5,
};

// Classes for setting animation durations
const ANIMATION_DURATIONS = {
    "kama-duration-250": 0.25,
    "kama-duration-300": 0.3,
    "kama-duration-350": 0.35,
    "kama-duration-400": 0.4,
    "kama-duration-500": 0.5,
    "kama-duration-650": 0.65, // default
    "kama-duration-700": 0.7,
    "kama-duration-1000": 1.0,
    "kama-duration-1200": 1.2,
};

const getAnimationClass = element =>
    Object.keys(ANIMATIONS).find(name => element.classList.contains(name));

// Animation
const animateElement = (element, animation) => {
    const delayClass = Object.keys(ANIMATION_DELAYS).find(name =>
        element.classList.contains(name)
    );

    const durationClass = Object.keys(ANIMATION_DURATIONS).find(name =>
        element.classList.contains(name)
    );

    gsap.fromTo(
        element,
        animation.from,
        {
            ...animation.to,
            duration: durationClass
                ? ANIMATION_DURATIONS[durationClass]
                : animation.duration ?? ANIMATION_DEFAULTS.duration,
            ease: animation.ease ?? ANIMATION_DEFAULTS.ease,
            delay: delayClass ? ANIMATION_DELAYS[delayClass] : 0,
        }
    );
};

// Initialize the animations
const initAnimations = () => {
    // Respect reduced motion preferences
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;

    console.log("initializing animations")

    const selector = Object.keys(ANIMATIONS)
        .map(className => `.${className}`)
        .join(", ");

    const elements = document.querySelectorAll(selector);

    if (!elements.length) return;

    // Apply the starting state up front to avoid a flash of visible content
    elements.forEach(element => {
        const className = getAnimationClass(element);
        if (className) gsap.set(element, ANIMATIONS[className].from);
    });

    // Fallback for browsers without IntersectionObserver
    if (!("IntersectionObserver" in window)) {
        elements.forEach(element => {
            const className = getAnimationClass(element);
            if (className) animateElement(element, ANIMATIONS[className]);
        });

        return;
    }

    const observer = new IntersectionObserver(
        entries => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;

                const element = entry.target;
                const className = getAnimationClass(element);

                if (className) {
                    animateElement(element, ANIMATIONS[className]);
                }

                observer.unobserve(element);
            });
        },
        {
            root: null,
            rootMargin: "0px 0px -7.5% 0px",
            threshold: 0,
        }
    );

    elements.forEach(element => observer.observe(element));
};

// Activate animations when the page is ready
if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initAnimations);
} else {
    initAnimations();
}