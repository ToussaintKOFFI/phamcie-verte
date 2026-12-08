(() => {
    const main = document.querySelector('.admin-main');
    const gsap = window.gsap;
    const ScrollTrigger = window.ScrollTrigger;
    if (!main || !gsap || !ScrollTrigger) return;

    gsap.registerPlugin(ScrollTrigger);

    const motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
    let context = null;

    const initialiser = () => {
        context?.revert();
        context = null;
        document.body.classList.remove('admin-is-scrolled');
        if (motionPreference.matches) {
            return;
        }

        context = gsap.context(() => {
            const scrub = (element, from, to, options = {}) => {
                gsap.fromTo(element, from, {
                    ...to,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: options.trigger || element,
                        start: options.start || 'top 92%',
                        end: options.end || 'top 56%',
                        scrub: options.scrub || 0.65,
                        invalidateOnRefresh: true,
                    },
                });
            };

            main.querySelectorAll('.admin-page-heading h1').forEach((heading) => {
                scrub(heading, {
                    clipPath: 'inset(0 0 100% 0)',
                    y: 28,
                }, {
                    clipPath: 'inset(0 0 0% 0)',
                    y: 0,
                }, { start: 'top 96%', end: 'top 54%', scrub: 0.7 });
            });

            main.querySelectorAll('.admin-page-heading > p:last-child').forEach((subtitle) => {
                scrub(subtitle, { autoAlpha: 0.25, x: 22 }, { autoAlpha: 1, x: 0 }, {
                    start: 'top 94%',
                    end: 'top 65%',
                });
            });

            main.querySelectorAll('.admin-card h2, .admin-card h3').forEach((heading) => {
                scrub(heading, { clipPath: 'inset(0 100% 0 0)' }, { clipPath: 'inset(0 0% 0 0)' }, {
                    start: 'top 94%',
                    end: 'top 68%',
                    scrub: 0.5,
                });
            });

            const statGroups = main.querySelectorAll('.admin-stats, .contact-admin-stats, .health-admin-stats');
            statGroups.forEach((group) => {
                const cards = Array.from(group.children).filter((child) =>
                    child.classList.contains('dashboard-stat-card')
                    || child.tagName === 'ARTICLE'
                    || child.tagName === 'DIV'
                );
                if (!cards.length) return;
                gsap.fromTo(cards, {
                    autoAlpha: 0.35,
                    y: 38,
                    rotationY: -3,
                    transformPerspective: 1000,
                    transformOrigin: '50% 50%',
                }, {
                    autoAlpha: 1,
                    y: 0,
                    rotationY: 0,
                    ease: 'none',
                    stagger: { each: 0.055, from: 'start' },
                    scrollTrigger: {
                        trigger: group,
                        start: 'top 91%',
                        end: 'bottom 60%',
                        scrub: 0.8,
                        invalidateOnRefresh: true,
                    },
                });
            });

            main.querySelectorAll('.admin-card').forEach((card, index) => {
                scrub(card, {
                    autoAlpha: 0.45,
                    y: 32,
                    rotationX: index % 2 === 0 ? 1.4 : -1.4,
                    transformPerspective: 1100,
                    transformOrigin: '50% 0%',
                }, {
                    autoAlpha: 1,
                    y: 0,
                    rotationX: 0,
                }, { start: 'top 95%', end: 'top 62%', scrub: 0.7 });
            });

            main.querySelectorAll('.admin-shortcuts > a').forEach((shortcut, index) => {
                scrub(shortcut, {
                    autoAlpha: 0.4,
                    x: index % 2 === 0 ? -24 : 24,
                    scale: 0.97,
                }, { autoAlpha: 1, x: 0, scale: 1 }, { start: 'top 94%', end: 'top 65%' });
            });

            const maximumLignesAnimees = window.matchMedia('(max-width: 760px)').matches ? 8 : 16;
            main.querySelectorAll('.admin-table-wrap tbody tr').forEach((ligne, index) => {
                if (index >= maximumLignesAnimees) return;
                scrub(ligne, {
                    autoAlpha: 0.35,
                    x: index % 2 === 0 ? -16 : 16,
                }, { autoAlpha: 1, x: 0 }, { start: 'top 96%', end: 'top 74%', scrub: 0.45 });
            });

            main.querySelectorAll('.admin-card img:not([aria-hidden="true"])').forEach((image) => {
                scrub(image, {
                    clipPath: 'inset(8% 0 8% 0)',
                    scale: 1.06,
                }, { clipPath: 'inset(0% 0 0% 0)', scale: 1 }, {
                    trigger: image.closest('.admin-card'),
                    start: 'top 92%',
                    end: 'top 58%',
                    scrub: 0.8,
                });
            });

            main.querySelectorAll('.admin-notice, .admin-message').forEach((notice) => {
                scrub(notice, { autoAlpha: 0.4, x: -18 }, { autoAlpha: 1, x: 0 }, {
                    start: 'top 94%',
                    end: 'top 64%',
                });
            });

            main.querySelectorAll('[data-dashboard-chart]').forEach((canvas) => {
                const kind = canvas.dataset.chartKind;
                let clipInitial = 'inset(0 100% 0 0)';
                if (kind === 'doughnut' || kind === 'pie') {
                    clipInitial = 'circle(0% at 50% 50%)';
                } else if (kind === 'bar') {
                    clipInitial = 'inset(100% 0 0 0)';
                }
                scrub(canvas, { clipPath: clipInitial }, {
                    clipPath: kind === 'doughnut' || kind === 'pie'
                        ? 'circle(150% at 50% 50%)'
                        : 'inset(0% 0 0 0)',
                }, {
                    trigger: canvas.closest('.admin-chart-frame'),
                    start: 'top 92%',
                    end: 'top 40%',
                    scrub: 0.9,
                });
            });

            const scene = main.querySelector('[data-admin-scene]');
            if (scene) {
                scrub(scene, { scale: 0.965, rotationX: 1.5, transformPerspective: 1200 }, {
                    scale: 1,
                    rotationX: 0,
                }, { start: 'top 94%', end: 'top 48%', scrub: 0.8 });
            }

            ScrollTrigger.create({
                start: 80,
                end: 'max',
                onEnter: () => document.body.classList.add('admin-is-scrolled'),
                onLeaveBack: () => document.body.classList.remove('admin-is-scrolled'),
            });
        }, main);

        const raf = window.requestAnimationFrame(() => ScrollTrigger.refresh());
        const onLoad = () => ScrollTrigger.refresh();
        if (document.readyState !== 'complete') window.addEventListener('load', onLoad, { once: true });
        return () => {
            window.cancelAnimationFrame(raf);
            window.removeEventListener('load', onLoad);
        };
    };

    let cancelRefresh = initialiser();
    const onMotionChange = () => {
        cancelRefresh?.();
        cancelRefresh = initialiser();
    };
    if (motionPreference.addEventListener) {
        motionPreference.addEventListener('change', onMotionChange);
    } else {
        motionPreference.addListener(onMotionChange);
    }

    window.addEventListener('pagehide', (event) => {
        if (event.persisted) return;
        cancelRefresh?.();
        context?.revert();
        context = null;
        document.body.classList.remove('admin-is-scrolled');
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            cancelRefresh?.();
            cancelRefresh = initialiser();
        }
    });
})();
