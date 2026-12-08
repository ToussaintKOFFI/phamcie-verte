(() => {
    const shell = document.querySelector('[data-admin-shell]');
    const toggle = document.querySelector('[data-admin-toggle]');
    const close = document.querySelector('[data-admin-close]');
    const collapse = document.querySelector('[data-admin-collapse]');
    if (!shell) return;

    const setOpen = (open) => {
        shell.classList.toggle('is-menu-open', open);
        if (toggle) {
            toggle.setAttribute('aria-expanded', String(open));
            toggle.setAttribute('aria-label', open ? 'Fermer le menu d’administration' : 'Ouvrir le menu d’administration');
        }
    };

    if (toggle) toggle.addEventListener('click', () => setOpen(!shell.classList.contains('is-menu-open')));
    if (close) close.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') setOpen(false);
    });

    if (collapse) {
        const setCollapsed = (collapsed) => {
            shell.classList.toggle('is-collapsed', collapsed);
            collapse.setAttribute('aria-pressed', String(collapsed));
            collapse.setAttribute('aria-label', collapsed ? 'Développer la navigation' : 'Réduire la navigation');
            collapse.title = collapsed ? 'Développer la navigation' : 'Réduire la navigation';
        };
        collapse.addEventListener('click', () => setCollapsed(!shell.classList.contains('is-collapsed')));
    }

    const navGroups = [...document.querySelectorAll('.admin-nav-group')];
    navGroups.forEach((group) => {
        group.addEventListener('toggle', () => {
            if (!group.open) return;
            navGroups.forEach((other) => {
                if (other !== group && other.open) other.open = false;
            });
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            const links = group.querySelector('.admin-nav-links');
            if (links && window.gsap) window.gsap.fromTo(links, { opacity: 0, y: -4 }, { opacity: 1, y: 0, duration: 0.18, ease: 'power1.out' });
        });
    });
})();
