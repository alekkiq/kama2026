document.addEventListener('DOMContentLoaded', () => {
    const bannerText = document.querySelector('.banner-text');

    if (bannerText) {
        const track = bannerText.querySelector('.banner-text-track');
        const text = track.querySelector('span');

        const observer = new ResizeObserver(() => {
            const fadeWidth = 12; // in px assuming a 16px root font size
            const distance = text.getBoundingClientRect().width - bannerText.clientWidth + fadeWidth * 2;
            const overflowing = distance > 0;

            bannerText.classList.toggle('is-overflowing', overflowing);

            if (overflowing) {
                // Animation settings
                const speed = 10; // pixels per second
                const duration = distance / speed;

                track.style.setProperty('--marquee-distance', `-${distance}px`);
                track.style.setProperty('--marquee-duration', `${duration}s`);
            } else {
                track.style.removeProperty('--marquee-distance');
                track.style.removeProperty('--marquee-duration');
            }
        });

        observer.observe(bannerText);
        observer.observe(text);
    }
});