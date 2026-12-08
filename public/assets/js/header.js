(() => {
  const header = document.querySelector('[data-site-header]');
  if (!header) return;

  const mobileMenu = header.querySelector('.mobile-nav');
  const mobileSummary = mobileMenu?.querySelector('summary');
  const mobilePanel = mobileMenu?.querySelector('nav');
  const desktopNav = header.querySelector('.main-nav');
  const indicator = desktopNav?.querySelector('.nav-active-indicator');
  const desktopItems = Array.from(header.querySelectorAll(
    '.main-nav > a[data-nav-key], .main-nav > .nav-dropdown > summary[data-nav-key]'
  ));
  const stateItems = Array.from(header.querySelectorAll('[data-nav-key]'));
  const pageLinks = Array.from(header.querySelectorAll('[data-nav-page-key]'));
  const currentPage = header.dataset.currentPage || '';
  const gsap = window.gsap;
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const updateActiveState = (key) => {
    const activeNavigation = new Set();
    stateItems.forEach((item) => {
      const navigation = item.closest('.main-nav, .mobile-nav nav, .nav-actions');
      const active = item.dataset.navKey === key && !activeNavigation.has(navigation);
      if (active) activeNavigation.add(navigation);
      item.classList.toggle('active', active);
      if (item instanceof HTMLAnchorElement) {
        if (active) item.setAttribute('aria-current', 'page');
        else item.removeAttribute('aria-current');
      }
    });

    pageLinks.forEach((link) => {
      if (link.dataset.navPageKey === key) link.setAttribute('aria-current', 'page');
      else link.removeAttribute('aria-current');
    });
  };

  const moveIndicator = (key) => {
    if (!indicator || !desktopNav) return;
    const target = desktopItems.find((item) => item.dataset.navKey === key);
    if (!target || target.getClientRects().length === 0) {
      if (gsap) gsap.to(indicator, { autoAlpha: 0, width: 0, duration: reducedMotion ? 0 : 0.18 });
      else {
        indicator.style.opacity = '0';
        indicator.style.width = '0';
      }
      return;
    }

    const navBounds = desktopNav.getBoundingClientRect();
    const targetBounds = target.getBoundingClientRect();
    const position = {
      x: targetBounds.left - navBounds.left,
      width: targetBounds.width,
      autoAlpha: 1,
    };

    if (gsap) {
      if (reducedMotion) gsap.set(indicator, position);
      else gsap.to(indicator, { ...position, duration: 0.38, ease: 'power2.out', overwrite: 'auto' });
    } else {
      indicator.style.opacity = '1';
      indicator.style.width = `${position.width}px`;
      indicator.style.transform = `translateX(${position.x}px)`;
    }
  };

  const sectionsNavigation = desktopItems
    .filter((item) => ['academie', 'bibliotheque', 'actualites'].includes(item.dataset.navKey || ''))
    .map((link) => {
      if (!(link instanceof HTMLAnchorElement)) return null;
      const cible = new URL(link.href, window.location.href);
      if (cible.pathname !== window.location.pathname || !cible.hash) return null;
      const section = document.getElementById(decodeURIComponent(cible.hash.slice(1)));
      return section ? { key: link.dataset.navKey, section } : null;
    })
    .filter(Boolean);

  const activeSectionKey = () => {
    if (currentPage !== 'accueil') return currentPage;
    const threshold = header.getBoundingClientRect().height + Math.max(120, window.innerHeight * 0.16);
    const sectionAncree = sectionsNavigation.find(({ section }) => `#${section.id}` === window.location.hash);
    if (sectionAncree) {
      const bounds = sectionAncree.section.getBoundingClientRect();
      if (bounds.bottom > threshold && bounds.top < window.innerHeight) return sectionAncree.key;
    }

    let activeSection = null;
    sectionsNavigation.forEach(({ key, section }) => {
      const bounds = section.getBoundingClientRect();
      if (bounds.top <= threshold && bounds.bottom > threshold) activeSection = key;
    });
    return activeSection || currentPage;
  };

  const syncNavigation = () => {
    const key = activeSectionKey();
    updateActiveState(key);
    moveIndicator(key);
  };

  if (gsap && !reducedMotion) {
    gsap.fromTo(header, { y: -8, autoAlpha: 0 }, {
      y: 0,
      autoAlpha: 1,
      duration: 0.45,
      ease: 'power2.out',
      clearProps: 'transform,opacity,visibility',
    });
    gsap.fromTo(desktopItems, { autoAlpha: 0, y: 7 }, {
      autoAlpha: 1,
      y: 0,
      duration: 0.3,
      stagger: 0.035,
      delay: 0.12,
      ease: 'power2.out',
      clearProps: 'transform,opacity,visibility',
    });

    desktopItems.forEach((item) => {
      item.addEventListener('pointerenter', () => {
        gsap.to(item, { y: -2, duration: 0.18, ease: 'power2.out', overwrite: 'auto' });
      });
      item.addEventListener('pointerleave', () => {
        gsap.to(item, { y: 0, duration: 0.18, ease: 'power2.out', overwrite: 'auto' });
      });
    });

    header.querySelectorAll('.nav-actions > .icon-link, .nav-actions > .search-menu > summary, .mobile-nav > summary')
      .forEach((action) => {
        action.addEventListener('pointerenter', () => {
          gsap.to(action, { scale: 1.05, duration: 0.18, ease: 'power2.out', overwrite: 'auto' });
        });
        action.addEventListener('pointerleave', () => {
          gsap.to(action, { scale: 1, duration: 0.18, ease: 'power2.out', overwrite: 'auto' });
        });
      });
  }

  const mettreAJourAriaMenu = () => {
    if (!mobileSummary || !mobileMenu) return;
    mobileSummary.setAttribute('aria-expanded', String(mobileMenu.open));
    mobileSummary.setAttribute('aria-label', mobileMenu.open ? 'Fermer le menu' : 'Ouvrir le menu');
  };

  const fermerMenuMobile = () => {
    if (!mobileMenu || !mobileMenu.open) return;
    if (gsap && !reducedMotion && mobilePanel) {
      gsap.killTweensOf(mobilePanel);
      gsap.to(mobilePanel, {
        autoAlpha: 0,
        y: -6,
        duration: 0.14,
        ease: 'power1.in',
        onComplete: () => {
          mobileMenu.open = false;
          gsap.set(mobilePanel, { clearProps: 'all' });
        },
      });
      return;
    }
    mobileMenu.open = false;
  };

  if (mobileMenu && mobileSummary && mobilePanel) {
    mobileMenu.addEventListener('toggle', () => {
      mettreAJourAriaMenu();
      if (mobileMenu.open && gsap && !reducedMotion) {
        const panelLinks = Array.from(mobilePanel.querySelectorAll('a'));
        gsap.killTweensOf([mobilePanel, ...panelLinks]);
        gsap.fromTo(mobilePanel, { autoAlpha: 0, y: -8, scale: 0.98 }, {
          autoAlpha: 1,
          y: 0,
          scale: 1,
          duration: 0.24,
          ease: 'power2.out',
        });
        gsap.fromTo(panelLinks, { autoAlpha: 0, y: -5 }, {
          autoAlpha: 1,
          y: 0,
          duration: 0.2,
          stagger: 0.025,
          ease: 'power2.out',
          delay: 0.03,
        });
      } else if (gsap && mobilePanel) {
        gsap.set([mobilePanel, ...mobilePanel.querySelectorAll('a')], { clearProps: 'all' });
      }
    });

    mobileSummary.addEventListener('click', (event) => {
      if (!mobileMenu.open || !gsap || reducedMotion) return;
      event.preventDefault();
      fermerMenuMobile();
    });

    mobilePanel.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', fermerMenuMobile);
    });
  }

  let animationDefilement = 0;
  const mettreAJourEntete = () => {
    animationDefilement = 0;
    header.classList.toggle('is-scrolled', window.scrollY > 24);
    syncNavigation();
  };

  const programmerMiseAJour = () => {
    if (animationDefilement) return;
    animationDefilement = window.requestAnimationFrame(mettreAJourEntete);
  };
  window.addEventListener('scroll', programmerMiseAJour, { passive: true });
  window.addEventListener('resize', programmerMiseAJour, { passive: true });
  window.addEventListener('hashchange', programmerMiseAJour);
  mettreAJourEntete();
  mettreAJourAriaMenu();

  document.addEventListener('pointerdown', (event) => {
    header.querySelectorAll('.nav-dropdown[open], .mobile-nav[open], .search-menu[open]').forEach((menu) => {
      if (menu.contains(event.target)) return;
      if (menu === mobileMenu) fermerMenuMobile();
      else menu.open = false;
    });
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    header.querySelectorAll('.nav-dropdown[open], .mobile-nav[open], .search-menu[open]').forEach((menu) => {
      if (menu === mobileMenu) fermerMenuMobile();
      else menu.open = false;
    });
  });
})();
