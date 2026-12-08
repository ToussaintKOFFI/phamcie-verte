(() => {
  const notification = document.querySelector('[data-notification]');
  let notificationTimer;

  function notifier(message, erreur = false) {
    if (!notification) return;
    notification.textContent = message;
    notification.classList.toggle('is-error', erreur);
    notification.classList.add('is-visible');
    window.clearTimeout(notificationTimer);
    notificationTimer = window.setTimeout(() => {
      notification.classList.remove('is-visible');
    }, 3500);
  }

  document.querySelectorAll('.home-univers-panel').forEach((section) => {
    const grille = section.querySelector('[data-univers-grid]');
    if (!grille) return;

    const faireDefilerUnivers = (direction) => {
      const carte = grille.querySelector('.home-univers-card');
      if (!carte) return;
      const styles = window.getComputedStyle(grille);
      const espace = Number.parseFloat(styles.columnGap || styles.gap) || 0;
      grille.scrollBy({
        left: direction * (carte.getBoundingClientRect().width + espace),
        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
      });
    };

    section.querySelector('[data-univers-prev]')?.addEventListener('click', () => faireDefilerUnivers(-1));
    section.querySelector('[data-univers-next]')?.addEventListener('click', () => faireDefilerUnivers(1));
  });

  document.addEventListener('submit', async (event) => {
    const form = event.target.closest('.add-to-cart-form');
    if (!form) return;
    event.preventDefault();
    const button = form.querySelector('button[type="submit"]');
    const formData = new FormData(form);
    if (!button || button.disabled) return;

    button.disabled = true;
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'X-CSRF-Token': formData.get('_jeton_csrf'),
        },
        body: JSON.stringify({
          produit_id: formData.get('produit_id'),
          quantite: formData.get('quantite') || '1',
        }),
      });
      const resultat = await response.json();
      if (!response.ok) throw new Error(resultat.erreur || 'Impossible d’ajouter ce produit.');

      document.querySelectorAll('[data-cart-count]').forEach((compteur) => {
        compteur.textContent = String(resultat.nombre_articles);
      });
      notifier(resultat.message);
    } catch (erreur) {
      notifier(erreur instanceof Error ? erreur.message : 'Une erreur est survenue.', true);
    } finally {
      button.disabled = false;
    }
  });

  document.querySelectorAll('[data-testimonial-carousel]').forEach((carousel) => {
    const faireDefiler = (direction) => {
      const carte = carousel.querySelector('.testimonial-card');
      if (!carte) return;
      carousel.scrollBy({
        left: direction * (carte.getBoundingClientRect().width + 16),
        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
      });
    };

    document.querySelector('[data-carousel-prev]')?.addEventListener('click', () => faireDefiler(-1));
    document.querySelector('[data-carousel-next]')?.addEventListener('click', () => faireDefiler(1));
  });

  const reduireAnimations = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!reduireAnimations && window.gsap && window.ScrollTrigger) {
    window.gsap.registerPlugin(window.ScrollTrigger);
    const heroCopy = document.querySelector('.hero-copy');
    if (heroCopy) {
      window.gsap.from(heroCopy.children, {
        y: 18,
        opacity: 0,
        duration: 0.65,
        stagger: 0.1,
        ease: 'power2.out',
      });
    }
    window.gsap.utils.toArray('.reveal').forEach((element) => {
      window.gsap.fromTo(
        element,
        { y: 20, opacity: 0 },
        {
          y: 0,
          opacity: 1,
          duration: 0.6,
          ease: 'power2.out',
          scrollTrigger: {
            trigger: element,
            start: 'top 88%',
            once: true,
          },
        },
      );
    });
    const heroLeaves = document.querySelectorAll('.hero-art .leaf');
    if (heroLeaves.length) {
      window.gsap.to(heroLeaves, {
        y: -8,
        duration: 3.4,
        stagger: 0.35,
        repeat: -1,
        yoyo: true,
        ease: 'sine.inOut',
      });
    }
  } else if (!reduireAnimations && 'IntersectionObserver' in window) {
    const observateur = new IntersectionObserver((entrees, observer) => {
      entrees.forEach((entree) => {
        if (entree.isIntersecting) {
          entree.target.classList.add('is-visible');
          observer.unobserve(entree.target);
        }
      });
    }, { threshold: 0.12 });
    document.querySelectorAll('.reveal').forEach((element) => observateur.observe(element));
  } else {
    document.querySelectorAll('.reveal').forEach((element) => element.classList.add('is-visible'));
  }
})();
