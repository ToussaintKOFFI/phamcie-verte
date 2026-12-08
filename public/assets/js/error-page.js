(() => {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const gsap = window.gsap;

    if (reducedMotion || !gsap) return;

    document.body.classList.add('error-page--gsap');

    gsap.from('.error-visual', {
        autoAlpha: 0,
        scale: 0.94,
        duration: 0.8,
        ease: 'power2.out',
    });

    gsap.from('.error-content > *', {
        autoAlpha: 0,
        y: 18,
        duration: 0.65,
        stagger: 0.09,
        ease: 'power2.out',
        clearProps: 'all',
    });

    gsap.to('.error-leaf--one, .error-leaf--three, .error-leaf--five', {
        rotation: -4,
        duration: 2.8,
        yoyo: true,
        repeat: -1,
        transformOrigin: 'bottom center',
        ease: 'sine.inOut',
    });

    gsap.to('.error-leaf--two, .error-leaf--four', {
        rotation: 4,
        duration: 3.1,
        yoyo: true,
        repeat: -1,
        transformOrigin: 'bottom center',
        ease: 'sine.inOut',
    });
})();
