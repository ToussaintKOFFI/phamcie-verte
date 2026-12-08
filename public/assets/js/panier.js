(() => {
    const formQuantity = document.querySelectorAll('[data-quantity-form]');
    const formatterPrix = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });

    const actualiserSousTotaux = () => {
        const sousTotaux = new Map();
        let totalArticles = 0;

        document.querySelectorAll('[data-cart-item]').forEach((article) => {
            const formulaire = article.querySelector('[data-quantity-form]');
            const quantite = formulaire?.querySelector('[data-cart-quantity]');
            const unite = Number(article.dataset.unitPrice);
            if (!quantite || !Number.isFinite(unite)) {
                return;
            }

            totalArticles += 1;
            if (!Number.isInteger(quantite.valueAsNumber)) {
                return;
            }

            const totalLigne = unite * quantite.valueAsNumber;
            const affichageLigne = article.querySelector('[data-line-total]');
            if (affichageLigne) {
                const devise = article.dataset.currency || 'XOF';
                affichageLigne.textContent = `${formatterPrix.format(totalLigne)} ${devise}`;
            }

            const groupe = article.dataset.cartGroup;
            if (groupe) {
                sousTotaux.set(groupe, (sousTotaux.get(groupe) || 0) + totalLigne);
            }
        });

        document.querySelectorAll('[data-cart-subtotal]').forEach((affichage) => {
            const total = sousTotaux.get(affichage.dataset.cartSubtotal) || 0;
            affichage.textContent = `${formatterPrix.format(total)} ${affichage.dataset.currency || 'XOF'}`;
        });

        const compteur = document.querySelector('[data-cart-item-count]');
        if (compteur) {
            compteur.textContent = String(totalArticles);
            const libelle = document.querySelector('[data-cart-item-count-label]');
            if (libelle) {
                libelle.textContent = totalArticles === 1 ? 'article sélectionné' : 'articles sélectionnés';
            }
        }
    };

    formQuantity.forEach((formulaire) => {
        const quantite = formulaire.querySelector('[data-cart-quantity]');
        const retour = formulaire.querySelector('[data-quantity-feedback]');
        if (!quantite) {
            return;
        }

        let quantiteEnregistree = quantite.value;
        let enregistrementEnCours = false;

        const actualiserBoutonsQuantite = () => {
            const valeur = quantite.valueAsNumber;
            if (!Number.isFinite(valeur)) {
                return;
            }
            const min = Number(quantite.min) || 1;
            const max = Number(quantite.max) || 99;
            formulaire.querySelectorAll('[data-quantity-step]').forEach((bouton) => {
                const pas = Number(bouton.dataset.quantityStep);
                bouton.disabled = pas < 0 ? valeur <= min : valeur >= max;
            });
        };

        const enregistrerQuantite = async () => {
            if (!quantite.checkValidity()) {
                quantite.reportValidity();
                return;
            }
            if (enregistrementEnCours) {
                return;
            }

            enregistrementEnCours = true;
            quantite.readOnly = true;
            formulaire.querySelectorAll('[data-quantity-step]').forEach((bouton) => {
                bouton.disabled = true;
            });
            if (retour) {
                retour.textContent = '';
                retour.classList.remove('is-error', 'is-success');
            }

            try {
                const reponse = await fetch(formulaire.action, {
                    method: formulaire.method.toUpperCase(),
                    headers: { Accept: 'application/json' },
                    body: new FormData(formulaire),
                });
                const estJson = (reponse.headers.get('content-type') || '').includes('application/json');
                const donnees = estJson ? await reponse.json() : {};
                if (!reponse.ok || donnees.succes !== true) {
                    throw new Error(donnees.erreur || 'La quantité n’a pas pu être enregistrée.');
                }

                quantiteEnregistree = quantite.value;
                if (retour) {
                    retour.textContent = 'Quantité enregistrée.';
                    retour.classList.add('is-success');
                }
            } catch (erreur) {
                quantite.value = quantiteEnregistree;
                quantite.dispatchEvent(new Event('input', { bubbles: true }));
                if (retour) {
                    retour.textContent = erreur instanceof Error
                        ? erreur.message
                        : 'La quantité n’a pas pu être enregistrée.';
                    retour.classList.add('is-error');
                }
            } finally {
                enregistrementEnCours = false;
                quantite.readOnly = false;
                actualiserBoutonsQuantite();
            }
        };

        formulaire.addEventListener('click', (event) => {
            const bouton = event.target.closest('[data-quantity-step]');
            if (!bouton || bouton.disabled) {
                return;
            }

            const min = Number(quantite.min) || 1;
            const max = Number(quantite.max) || 99;
            const quantiteActuelle = Number.isFinite(quantite.valueAsNumber) ? quantite.valueAsNumber : min;
            const prochaineQuantite = Math.min(max, Math.max(min, quantiteActuelle + Number(bouton.dataset.quantityStep)));
            quantite.value = String(prochaineQuantite);
            quantite.dispatchEvent(new Event('input', { bubbles: true }));
            quantite.dispatchEvent(new Event('change', { bubbles: true }));
        });

        quantite.addEventListener('input', () => {
            actualiserBoutonsQuantite();
            actualiserSousTotaux();
            if (retour && !enregistrementEnCours) {
                retour.textContent = '';
                retour.classList.remove('is-error', 'is-success');
            }
        });
        quantite.addEventListener('change', () => {
            enregistrerQuantite();
        });
        quantite.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                enregistrerQuantite();
            }
        });
    });

    actualiserSousTotaux();
})();
