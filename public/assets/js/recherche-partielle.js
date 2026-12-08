(() => {
  const resultsSelector = '[data-ajax-results]';
  const forms = Array.from(document.querySelectorAll('form[data-ajax-search]'));
  let requeteCatalogue;
  let requeteGlobale;

  const statutCatalogue = (cle) => document.querySelector(`[data-ajax-status="${cle}"]`);

  function appliquerValeurs(form, url) {
    const parametres = new URL(url, window.location.href).searchParams;
    Array.from(form.elements).forEach((element) => {
      if (!element.name || element.disabled) return;
      const valeurs = parametres.getAll(element.name);
      if (element.type === 'checkbox' || element.type === 'radio') {
        element.checked = valeurs.includes(element.value);
      } else if (valeurs.length > 0) {
        element.value = valeurs[0];
      } else if (element instanceof HTMLSelectElement) {
        element.selectedIndex = 0;
      } else {
        element.value = '';
      }
    });
  }

  function construireUrl(form) {
    const url = new URL(form.action || window.location.href, window.location.href);
    url.search = '';
    const rechercheGlobale = new URL(window.location.href).searchParams.get('_recherche_site');
    if (rechercheGlobale) url.searchParams.set('_recherche_site', rechercheGlobale);
    new FormData(form).forEach((valeur, nom) => {
      if (typeof valeur === 'string' && valeur !== '') url.searchParams.append(nom, valeur);
    });
    return url;
  }

  async function actualiserCatalogue(url, cle, options = {}) {
    const urlCible = new URL(url, window.location.href);
    const formulaire = forms.find((form) => {
      if (form.dataset.ajaxSearch !== cle) return false;
      return new URL(form.action || window.location.href, window.location.href).pathname === urlCible.pathname;
    });
    const resultatsActuels = Array.from(document.querySelectorAll(resultsSelector))
      .find((element) => element.dataset.ajaxResults === cle);
    const statut = statutCatalogue(cle);

    if (!formulaire || !resultatsActuels || urlCible.origin !== window.location.origin) {
      if (statut) statut.textContent = 'La zone de résultats est introuvable. Actualisez la page et réessayez.';
      return;
    }

    if (requeteCatalogue) requeteCatalogue.abort();
    const controleur = new AbortController();
    requeteCatalogue = controleur;
    resultatsActuels.setAttribute('aria-busy', 'true');
    resultatsActuels.classList.add('ajax-search-loading');
    if (statut) statut.textContent = 'Recherche en cours…';

    try {
      const reponse = await fetch(urlCible.href, {
        credentials: 'same-origin',
        headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
        signal: controleur.signal,
      });
      if (!reponse.ok) throw new Error('La recherche n’a pas pu aboutir.');

      const documentReponse = new DOMParser().parseFromString(await reponse.text(), 'text/html');
      const nouveauxResultats = Array.from(documentReponse.querySelectorAll(resultsSelector))
        .find((element) => element.dataset.ajaxResults === cle);
      if (!nouveauxResultats) throw new Error('La zone de résultats est introuvable.');

      resultatsActuels.replaceWith(nouveauxResultats);
      const compteur = document.querySelector(`[data-ajax-count="${cle}"]`);
      const nouveauCompteur = documentReponse.querySelector(`[data-ajax-count="${cle}"]`);
      if (compteur && nouveauCompteur) compteur.textContent = nouveauCompteur.textContent;
      if (formulaire) appliquerValeurs(formulaire, urlCible);
      if (options.push !== false) {
        window.history.pushState({ ...(window.history.state || {}), _catalogueRecherche: cle }, '', urlCible.href);
      }
      if (statut) statut.textContent = 'Résultats mis à jour.';
      window.dispatchEvent(new CustomEvent('pharmacie-verte:search-results-updated', {
        detail: { cle, conteneur: nouveauxResultats },
      }));
    } catch (erreur) {
      if (erreur.name === 'AbortError') return;
      if (statut) statut.textContent = 'La recherche n’a pas pu être mise à jour. Réessayez.';
    } finally {
      const conteneurActuel = Array.from(document.querySelectorAll(resultsSelector))
        .find((element) => element.dataset.ajaxResults === cle);
      if (requeteCatalogue === controleur && conteneurActuel) {
        conteneurActuel.removeAttribute('aria-busy');
        conteneurActuel.classList.remove('ajax-search-loading');
      }
      if (requeteCatalogue === controleur && statut && statut.textContent === 'Recherche en cours…') statut.textContent = '';
    }
  }

  function urlRechercheGlobale(form, terme) {
    const url = new URL(window.location.href);
    url.searchParams.delete('_recherche_site');
    const urlAccueil = new URL(form.action || window.location.origin, window.location.href);
    if (window.location.pathname === urlAccueil.pathname) url.searchParams.delete('q');
    if (terme) url.searchParams.set('_recherche_site', terme);
    return url;
  }

  async function actualiserRechercheGlobale(form, terme, options = {}) {
    const statut = document.querySelector('[data-global-search-status]');
    const input = form.querySelector('input[name="q"]');
    const urlHistorique = urlRechercheGlobale(form, terme);

    if (input) input.value = terme;
    if (requeteGlobale) requeteGlobale.abort();
    requeteGlobale = null;

    if (!terme) {
      const zoneActuelle = document.querySelector('[data-global-search-results]');
      if (zoneActuelle) {
        if (zoneActuelle.hidden) zoneActuelle.replaceChildren();
        else zoneActuelle.remove();
      }
      form.removeAttribute('aria-busy');
      if (statut) statut.textContent = 'Recherche effacée.';
      if (options.push !== false) window.history.pushState({ ...(window.history.state || {}), _rechercheGlobale: '' }, '', urlHistorique.href);
      return;
    }

    const urlAccueil = new URL(form.action || window.location.origin, window.location.href);
    urlAccueil.searchParams.set('q', terme);
    const controleur = new AbortController();
    requeteGlobale = controleur;
    form.setAttribute('aria-busy', 'true');
    if (statut) statut.textContent = 'Recherche en cours…';

    try {
      const reponse = await fetch(urlAccueil.href, {
        credentials: 'same-origin',
        headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
        signal: controleur.signal,
      });
      if (!reponse.ok) throw new Error('La recherche n’a pas pu aboutir.');
      const documentReponse = new DOMParser().parseFromString(await reponse.text(), 'text/html');
      const nouveauxResultats = documentReponse.querySelector('[data-global-search-results]');
      if (!nouveauxResultats || nouveauxResultats.hidden) throw new Error('Les résultats de recherche sont indisponibles.');

      const zoneActuelle = document.querySelector('[data-global-search-results]');
      if (zoneActuelle) {
        zoneActuelle.replaceWith(nouveauxResultats);
      } else {
        const entete = document.querySelector('[data-site-header]');
        const contenuPrincipal = document.querySelector('main#contenu');
        if (contenuPrincipal) contenuPrincipal.insertAdjacentElement('afterbegin', nouveauxResultats);
        else if (entete) entete.insertAdjacentElement('afterend', nouveauxResultats);
        else throw new Error('La zone de recherche est introuvable.');
      }

      if (options.push !== false) {
        window.history.pushState({ ...(window.history.state || {}), _rechercheGlobale: terme }, '', urlHistorique.href);
      }
      if (statut) statut.textContent = 'Résultats de recherche mis à jour.';
    } catch (erreur) {
      if (erreur.name === 'AbortError') return;
      if (statut) statut.textContent = 'La recherche n’a pas pu être mise à jour. Réessayez.';
    } finally {
      if (requeteGlobale === controleur) {
        form.removeAttribute('aria-busy');
        if (statut && statut.textContent === 'Recherche en cours…') statut.textContent = '';
      }
    }
  }

  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;

    if (form.matches('[data-global-search]')) {
      if (!window.fetch || !window.DOMParser) return;
      event.preventDefault();
      const terme = (new FormData(form).get('q') || '').toString().trim().slice(0, 100);
      actualiserRechercheGlobale(form, terme);
      return;
    }

    const cle = form.dataset.ajaxSearch;
    if (!cle || form.method.toLowerCase() !== 'get' || !window.fetch || !window.DOMParser) return;
    event.preventDefault();
    actualiserCatalogue(construireUrl(form), cle);
  });

  document.addEventListener('click', (event) => {
    const lien = event.target.closest('a[href]');
    if (!lien || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if (!window.fetch || !window.DOMParser) return;

    const conteneur = lien.closest(resultsSelector);
    const navPagination = lien.closest('.shop-pagination, .health-pagination, .learning-pagination');
    const cleLien = lien.dataset.ajaxLink;
    const cleResultats = conteneur?.dataset.ajaxResults || cleLien;
    if (!cleResultats || (!navPagination && !cleLien)) return;

    const url = new URL(lien.href, window.location.href);
    if (url.origin !== window.location.origin) return;
    event.preventDefault();
    actualiserCatalogue(url, cleResultats);
  });

  window.addEventListener('popstate', () => {
    const formulaireGlobal = document.querySelector('[data-global-search]');
    if (formulaireGlobal) {
      const url = new URL(window.location.href);
      const termeGlobal = url.searchParams.get('_recherche_site')
        || (url.pathname === new URL(formulaireGlobal.action, window.location.href).pathname ? url.searchParams.get('q') : '');
      if (termeGlobal) actualiserRechercheGlobale(formulaireGlobal, termeGlobal, { push: false });
      else {
        const zoneActuelle = document.querySelector('[data-global-search-results]');
        if (zoneActuelle) {
          if (zoneActuelle.hidden) zoneActuelle.replaceChildren();
          else zoneActuelle.remove();
        }
        const input = formulaireGlobal.querySelector('input[name="q"]');
        if (input) input.value = '';
      }
    }

    const urlActuelle = new URL(window.location.href);
    const formulaireCatalogue = forms.find((form) => new URL(form.action || window.location.href, window.location.href).pathname === urlActuelle.pathname);
    if (formulaireCatalogue) {
      appliquerValeurs(formulaireCatalogue, urlActuelle);
      actualiserCatalogue(urlActuelle, formulaireCatalogue.dataset.ajaxSearch, { push: false });
    }
  });

  const parametreRechercheSite = new URL(window.location.href).searchParams.get('_recherche_site');
  const formulaireGlobal = document.querySelector('[data-global-search]');
  if (parametreRechercheSite && formulaireGlobal) {
    actualiserRechercheGlobale(formulaireGlobal, parametreRechercheSite, { push: false });
  }
})();
