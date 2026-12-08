(() => {
    const formLivraison = document.querySelector('[data-book-delivery-form]');
    if (formLivraison) {
        const blocLivraison = formLivraison.querySelector('[data-book-shipping-fields]');
        const champsAdresse = blocLivraison?.querySelectorAll('[data-shipping-required]') ?? [];
        const mettreAJourLivraison = () => {
            const livraisonRequise = [...formLivraison.querySelectorAll('[data-book-format]')]
                .some((champ) => champ.value === 'physique');
            if (!blocLivraison) {
                return;
            }
            blocLivraison.hidden = !livraisonRequise;
            champsAdresse.forEach((champ) => {
                champ.required = livraisonRequise;
                champ.disabled = !livraisonRequise;
            });
        };
        formLivraison.addEventListener('change', mettreAJourLivraison);
        mettreAJourLivraison();
    }

    const formulairePaiement = document.querySelector('[data-payment-simulation-form]');
    formulairePaiement?.addEventListener('submit', () => {
        const bouton = formulairePaiement.querySelector('button[type="submit"]');
        if (bouton) {
            bouton.disabled = true;
            bouton.textContent = 'Simulation en cours…';
        }
    });
})();
