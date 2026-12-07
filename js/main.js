document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile navigation responsive toggle
    const navToggle = document.getElementById('navToggle');
    const mainNav = document.getElementById('mainNav');
    if (navToggle && mainNav) {
        navToggle.addEventListener('click', () => {
            mainNav.classList.toggle('open');
        });
    }

    // 2. anime.js entrance and floating animations
    if (typeof anime !== 'undefined') {
        anime({
            targets: '.anime-hero',
            translateY: [24, 0],
            opacity: [0, 1],
            delay: anime.stagger(120),
            duration: 750,
            easing: 'easeOutQuad'
        });

        anime({
            targets: '.anime-kindle',
            translateY: [-6, 6],
            direction: 'alternate',
            loop: true,
            duration: 2800,
            easing: 'easeInOutSine'
        });

        anime({
            targets: '.book-card',
            translateY: [20, 0],
            opacity: [0, 1],
            delay: anime.stagger(70),
            duration: 500,
            easing: 'easeOutCubic'
        });

        // Card hover micro-interaction animation
        document.querySelectorAll('.book-card').forEach(card => {
            card.addEventListener('mouseenter', () => {
                anime({
                    targets: card,
                    translateY: -5,
                    duration: 200,
                    easing: 'easeOutQuad'
                });
            });
            card.addEventListener('mouseleave', () => {
                anime({
                    targets: card,
                    translateY: 0,
                    duration: 200,
                    easing: 'easeOutQuad'
                });
            });
        });
    }
});