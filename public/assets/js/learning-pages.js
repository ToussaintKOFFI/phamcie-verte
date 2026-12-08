(() => {
  const storageKey = 'pharmacie-verte:favoris-livres:v1';
  let favoris = [];
  let stockageDisponible = true;

  try {
    const valeurStockee = JSON.parse(window.localStorage.getItem(storageKey) || '[]');
    favoris = Array.isArray(valeurStockee) ? valeurStockee.filter((slug) => typeof slug === 'string') : [];
  } catch {
    stockageDisponible = false;
  }

  const actualiserBouton = (bouton, estFavori) => {
    const titre = bouton.getAttribute('aria-label') || 'ce livre';
    const nomLivre = titre.replace(/^(Ajouter|Retirer) /, '').replace(/ aux favoris sur cet appareil$/, '');
    bouton.setAttribute('aria-pressed', estFavori ? 'true' : 'false');
    bouton.setAttribute(
      'aria-label',
      `${estFavori ? 'Retirer' : 'Ajouter'} ${nomLivre} aux favoris sur cet appareil`
    );
    const icone = bouton.querySelector('i');
    if (icone) {
      icone.classList.toggle('bi-heart-fill', estFavori);
      icone.classList.toggle('bi-heart', !estFavori);
    }
  };

  function initialiserFavoris(conteneur = document) {
    conteneur.querySelectorAll('[data-book-favorite]').forEach((bouton) => {
      actualiserBouton(bouton, favoris.includes(bouton.dataset.bookFavorite));
    });
    const note = document.querySelector('[data-favorites-note]');
    if (note && !stockageDisponible) {
      note.textContent = 'Le stockage local est indisponible : vos favoris ne seront pas conservés après cette page.';
    }
  }

  document.addEventListener('click', (event) => {
    const bouton = event.target.closest('[data-book-favorite]');
    if (!bouton) return;
    const slug = bouton.dataset.bookFavorite;
    const estFavori = !favoris.includes(slug);
    favoris = estFavori ? [...favoris, slug] : favoris.filter((item) => item !== slug);
    actualiserBouton(bouton, estFavori);

    if (stockageDisponible) {
      try {
        window.localStorage.setItem(storageKey, JSON.stringify(favoris));
      } catch {
        stockageDisponible = false;
      }
    }

    const note = document.querySelector('[data-favorites-note]');
    if (note) {
      note.textContent = stockageDisponible
        ? (estFavori ? 'Livre ajouté à vos favoris sur cet appareil.' : 'Livre retiré de vos favoris sur cet appareil.')
        : 'Le stockage local est indisponible : ce choix ne sera pas conservé après cette page.';
    }
  });

  window.addEventListener('pharmacie-verte:search-results-updated', (event) => {
    if (event.detail?.conteneur) initialiserFavoris(event.detail.conteneur);
  });
  initialiserFavoris();
})();
