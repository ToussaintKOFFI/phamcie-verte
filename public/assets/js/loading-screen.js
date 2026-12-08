(() => {
  const loader = document.querySelector('[data-site-loading-screen]');
  let resolveReady;
  window.siteLoadingReady = new Promise((resolve) => {
    resolveReady = resolve;
  });

  if (!loader) {
    resolveReady();
    return;
  }

  const cleSession = 'pharmacie-verte:loading-screen-seen';
  const mouvementReduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let dejaVu = false;
  try {
    dejaVu = window.sessionStorage.getItem(cleSession) === '1';
  } catch (erreur) {
    console.warn('La préférence de session du chargement ne peut pas être mémorisée.', erreur);
  }

  if (dejaVu || mouvementReduit) {
    resolveReady();
    return;
  }

  const scene = loader.querySelector('[data-loading-scene]');
  const contenu = loader.querySelector('.site-loading-screen__content');
  const barre = loader.querySelector('[data-loading-bar]');
  const progression = loader.querySelector('[data-loading-progress]');
  const pourcentage = loader.querySelector('[data-loading-percent]');
  const message = loader.querySelector('[data-loading-message]');
  const boutonPasser = loader.querySelector('[data-loading-skip]');
  const gsap = window.gsap;
  const urlScene = loader.dataset.sceneModule || '';
  const scenePossible = Boolean(
    scene && urlScene && typeof window.WebGLRenderingContext !== 'undefined'
  );
  const ressources = Array.from(document.querySelectorAll(
    'link[rel="stylesheet"], link[rel="preload"][as="font"], script[src], img:not([loading="lazy"])'
  ));
  const entreesChargees = new Set(
    window.performance.getEntriesByType('resource')
      .filter((entree) => entree.responseEnd > 0)
      .map((entree) => entree.name)
  );
  let ressourcesResolues = 0;
  let sceneResolue = !scenePossible;
  let instanceScene = null;
  let termine = false;
  let minuterieSortie;

  const actualiserMessage = (valeur) => {
    if (!message) return;
    const nouveauMessage = valeur >= 100
      ? 'Votre espace naturel est prêt.'
      : valeur >= 72
        ? 'Derniers préparatifs botaniques…'
        : valeur >= 35
          ? 'Vos ressources prennent leur place…'
          : 'Préparation de votre espace naturel…';
    if (message.textContent.trim() === nouveauMessage) return;
    if (gsap && !mouvementReduit) {
      gsap.to(message, {
        autoAlpha: 0,
        y: -3,
        duration: 0.12,
        onComplete: () => {
          message.textContent = nouveauMessage;
          gsap.fromTo(message, { autoAlpha: 0, y: 3 }, {
            autoAlpha: 1,
            y: 0,
            duration: 0.18,
            ease: 'power1.out'
          });
        }
      });
    } else {
      message.textContent = nouveauMessage;
    }
  };

  const actualiserProgression = () => {
    const total = ressources.length + (scenePossible ? 1 : 0);
    if (total === 0) return;
    const resolues = ressourcesResolues + (scenePossible && sceneResolue ? 1 : 0);
    const valeur = Math.min(100, Math.round((resolues / total) * 100));
    if (barre) barre.style.width = `${valeur}%`;
    if (pourcentage) pourcentage.textContent = `${valeur}%`;
    if (progression) {
      progression.setAttribute('aria-valuenow', String(valeur));
      progression.setAttribute('aria-valuetext', `${valeur}% des ressources chargées`);
    }
    actualiserMessage(valeur);
  };

  const terminer = (raison) => {
    if (termine) return;
    termine = true;
    window.clearTimeout(minuterieSortie);
    if (raison === 'pret') {
      ressources.forEach(marquerRessourceResolue);
      if (scenePossible) sceneResolue = true;
      actualiserProgression();
      actualiserMessage(100);
    }

    instanceScene?.celebrer();
    const finaliser = () => {
      instanceScene?.detruire();
      instanceScene = null;
      if (scene) scene.dataset.disposeScene = 'true';
      loader.hidden = true;
      loader.removeAttribute('data-exiting');
      document.documentElement.classList.remove('site-loading-active');
      document.dispatchEvent(new Event('site-loading:ready'));
      resolveReady();
    };

    if (gsap && contenu) {
      gsap.timeline({ onComplete: finaliser })
        .to(contenu, {
          autoAlpha: 0,
          y: -10,
          duration: 0.26,
          ease: 'power1.out'
        }, 0)
        .to(loader, {
          yPercent: -102,
          duration: 0.72,
          ease: 'power3.inOut'
        }, 0.06);
    } else {
      loader.dataset.exiting = 'true';
      window.setTimeout(finaliser, 740);
    }
  };

  const marquerRessourceResolue = (ressource) => {
    if (ressource.dataset.loadingResolved === 'true') return;
    ressource.dataset.loadingResolved = 'true';
    ressourcesResolues += 1;
    actualiserProgression();
  };

  ressources.forEach((ressource) => {
    const url = ressource instanceof HTMLImageElement
      ? ressource.currentSrc || ressource.src
      : ressource.href || ressource.src;
    const dejaChargee = ressource instanceof HTMLImageElement
      ? ressource.complete
      : (ressource instanceof HTMLLinkElement && ressource.sheet !== null)
        || entreesChargees.has(url);

    if (dejaChargee) {
      marquerRessourceResolue(ressource);
    } else {
      ressource.addEventListener('load', () => marquerRessourceResolue(ressource), { once: true });
      ressource.addEventListener('error', () => marquerRessourceResolue(ressource), { once: true });
    }
  });
  actualiserProgression();

  loader.hidden = false;
  document.documentElement.classList.add('site-loading-active');
  try {
    window.sessionStorage.setItem(cleSession, '1');
  } catch (erreur) {
    console.warn('La préférence de session du chargement ne peut pas être enregistrée.', erreur);
  }

  boutonPasser?.addEventListener('click', () => terminer('passer'), { once: true });
  minuterieSortie = window.setTimeout(() => terminer('delai'), 3200);
  window.addEventListener('pagehide', () => {
    if (scene) scene.dataset.disposeScene = 'true';
    instanceScene?.detruire();
    instanceScene = null;
  }, { once: true });

  const creerScene = async () => {
    if (!scenePossible) return;
    try {
      const urlModule = new URL(urlScene, window.location.href).href;
      const moduleScene = await import(urlModule);
      if (termine) return;
      const faiblePuissance = window.innerWidth <= 700
        || (navigator.deviceMemory !== undefined && navigator.deviceMemory <= 4)
        || (navigator.hardwareConcurrency !== undefined && navigator.hardwareConcurrency <= 4);
      instanceScene = moduleScene.creerSceneChargement(scene, gsap, faiblePuissance);
    } catch (erreur) {
      console.warn('La scène botanique 3D du chargement est indisponible; le dessin statique est conservé.', erreur);
    } finally {
      sceneResolue = true;
      actualiserProgression();
    }
  };
  const sceneEnChargement = creerScene();

  const pagePrete = () => {
    ressources.forEach(marquerRessourceResolue);
    if (!scenePossible || sceneResolue) {
      terminer('pret');
      return;
    }

    const delaiScene = window.setTimeout(() => terminer('delai'), 700);
    sceneEnChargement.then(() => {
      window.clearTimeout(delaiScene);
      terminer('pret');
    });
  };
  if (document.readyState === 'complete') window.setTimeout(pagePrete, 0);
  else window.addEventListener('load', pagePrete, { once: true });
})();
