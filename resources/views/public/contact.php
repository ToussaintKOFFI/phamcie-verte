<?php

use App\Helpers\Html;

require dirname(__DIR__) . '/partials/header-public.php';
$valeur = static fn(string $champ): string => is_string($valeurs[$champ] ?? null) ? $valeurs[$champ] : '';
$erreur = static fn(string $champ): string => is_string($erreurs[$champ] ?? null) ? $erreurs[$champ] : '';
$adresseComplete = trim(($coordonnees['contact.adresse'] ?? '') . ' ' . ($coordonnees['contact.ville'] ?? ''));
$telephoneSecondaire = (string) ($coordonnees['contact.telephone_secondaire'] ?? '');
$horairesContact = trim((string) ($coordonnees['contact.horaires'] ?? ''));
?>
<main id="contenu" class="contact-page">
    <section class="contact-hero" data-contact-scene-root>
        <div class="contact-hero-glow" aria-hidden="true"></div>
        <div class="contact-three-scene" data-contact-scene aria-hidden="true"></div>
        <div class="container contact-hero-content">
            <p class="eyebrow eyebrow-light"><span class="eyebrow-line"></span> Contact et assistance</p>
            <h1>Parlons de votre demande.</h1>
            <p>Choisissez le moyen de contact qui vous convient ou écrivez-nous directement. Les coordonnées affichées sont celles configurées par la pharmacie.</p>
            <a class="button button-light" href="#formulaire-contact">Écrire à la pharmacie <span aria-hidden="true">↓</span></a>
        </div>
        <div class="container contact-hero-note"><span>Écoute · Information · Assistance</span><small>Illustration 3D décorative, sans fonction médicale.</small></div>
    </section>

    <?php if ($flashContact): ?>
        <section class="container contact-flash contact-flash-<?= Html::echapper($flashContact['type'] ?? 'success') ?>" role="<?= ($flashContact['type'] ?? '') === 'success' ? 'status' : 'alert' ?>">
            <strong><?= Html::echapper($flashContact['message'] ?? '') ?></strong>
            <?php if (!empty($flashContact['reference'])): ?><span>Référence : <b><?= Html::echapper($flashContact['reference']) ?></b></span><?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($adresseComplete !== '' || $telephone !== '' || $telephoneSecondaire !== '' || $lienWhatsApp !== '' || $emailContact !== '' || $horairesContact !== '' || $reseaux): ?>
    <section class="contact-details section-pad">
        <div class="container">
            <div class="contact-section-heading contact-reveal">
                <div><p class="eyebrow"><span class="eyebrow-line"></span> Nous joindre</p><h2>Les coordonnées de la pharmacie</h2></div>
            </div>
            <div class="contact-detail-grid">
                <?php if ($adresseComplete !== ''): ?>
                <article class="contact-detail-card contact-reveal">
                    <span class="contact-detail-icon" aria-hidden="true">⌖</span>
                    <h3>Adresse</h3>
                    <address><?= nl2br(Html::echapper($adresseComplete)) ?></address>
                </article>
                <?php endif; ?>
                <?php if ($telephone !== '' || $telephoneSecondaire !== '' || $lienWhatsApp !== ''): ?>
                <article class="contact-detail-card contact-reveal">
                    <span class="contact-detail-icon" aria-hidden="true">☎</span>
                    <h3>Téléphone</h3>
                    <?php if ($telephone !== ''): ?><a href="tel:<?= Html::echapper($telephoneLien) ?>"><?= Html::echapper($telephone) ?></a><?php endif; ?>
                    <?php if ($telephoneSecondaire !== ''): ?><a href="tel:<?= Html::echapper(preg_replace('/[^0-9+]/', '', $telephoneSecondaire)) ?>"><?= Html::echapper($telephoneSecondaire) ?></a><?php endif; ?>
                    <?php if ($lienWhatsApp !== ''): ?><a href="<?= Html::echapper($lienWhatsApp) ?>" target="_blank" rel="noopener noreferrer">Écrire sur WhatsApp <span aria-hidden="true">↗</span></a><?php endif; ?>
                </article>
                <?php endif; ?>
                <?php if ($emailContact !== ''): ?>
                <article class="contact-detail-card contact-reveal">
                    <span class="contact-detail-icon" aria-hidden="true">✉</span>
                    <h3>Courriel</h3>
                    <a href="mailto:<?= Html::echapper($emailContact) ?>"><?= Html::echapper($emailContact) ?></a>
                </article>
                <?php endif; ?>
                <?php if ($horairesContact !== ''): ?>
                <article class="contact-detail-card contact-reveal">
                    <span class="contact-detail-icon" aria-hidden="true">◷</span>
                    <h3>Horaires d’ouverture</h3>
                    <p><?= nl2br(Html::echapper($horairesContact)) ?></p>
                </article>
                <?php endif; ?>
            </div>
            <?php if ($reseaux): ?>
                <div class="contact-socials">
                    <strong>Réseaux officiels</strong>
                    <?php foreach ($reseaux as $reseau): ?><a href="<?= Html::echapper($reseau['url']) ?>" target="_blank" rel="noopener noreferrer"><?= Html::echapper($reseau['nom']) ?> <span aria-hidden="true">↗</span></a><?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <section class="contact-form-section section-pad" id="formulaire-contact">
        <div class="container contact-form-layout">
            <div class="contact-form-intro">
                <p class="eyebrow"><span class="eyebrow-line"></span> Envoyer une demande</p>
                <h2>Comment pouvons-nous vous aider&nbsp;?</h2>
                <p>Décrivez votre demande dans le formulaire. Votre message est transmis à l’équipe d’assistance et n’est pas publié sur le site.</p>
                <p class="contact-privacy-note">Les informations fournies servent à traiter votre demande. Ne transmettez pas de données médicales sensibles dans ce formulaire.</p>
            </div>
            <form class="contact-form" action="<?= Html::echapper(Html::url('/contact/envoyer')) ?>" method="post">
                <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                <input type="hidden" name="_contact_nonce" value="<?= Html::echapper($nonceContact) ?>">
                <div class="contact-honeypot" aria-hidden="true">
                    <label for="contact-site-web">Ne pas remplir</label>
                    <input type="text" name="site_web" id="contact-site-web" tabindex="-1" autocomplete="off">
                </div>
                <?php if ($erreur('_form') !== ''): ?><p class="contact-form-error contact-form-error-summary" role="alert"><?= Html::echapper($erreur('_form')) ?></p><?php endif; ?>
                <div class="contact-form-row">
                    <label for="contact-nom"><span class="contact-label-title">Nom <span aria-hidden="true">*</span></span>
                        <input id="contact-nom" name="nom" type="text" maxlength="100" autocomplete="family-name" required value="<?= Html::echapper($valeur('nom')) ?>" <?= $erreur('nom') !== '' ? 'aria-invalid="true" aria-describedby="erreur-nom"' : '' ?>>
                        <?php if ($erreur('nom') !== ''): ?><small class="contact-form-error" id="erreur-nom"><?= Html::echapper($erreur('nom')) ?></small><?php endif; ?>
                    </label>
                    <label for="contact-prenom"><span class="contact-label-title">Prénom <span aria-hidden="true">*</span></span>
                        <input id="contact-prenom" name="prenom" type="text" maxlength="100" autocomplete="given-name" required value="<?= Html::echapper($valeur('prenom')) ?>" <?= $erreur('prenom') !== '' ? 'aria-invalid="true" aria-describedby="erreur-prenom"' : '' ?>>
                        <?php if ($erreur('prenom') !== ''): ?><small class="contact-form-error" id="erreur-prenom"><?= Html::echapper($erreur('prenom')) ?></small><?php endif; ?>
                    </label>
                </div>
                <div class="contact-form-row">
                    <label for="contact-email"><span class="contact-label-title">Adresse e-mail <span aria-hidden="true">*</span></span>
                        <input id="contact-email" name="email" type="email" maxlength="254" autocomplete="email" required value="<?= Html::echapper($valeur('email')) ?>" <?= $erreur('email') !== '' ? 'aria-invalid="true" aria-describedby="erreur-email"' : '' ?>>
                        <?php if ($erreur('email') !== ''): ?><small class="contact-form-error" id="erreur-email"><?= Html::echapper($erreur('email')) ?></small><?php endif; ?>
                    </label>
                    <label for="contact-telephone">Téléphone (facultatif)
                        <input id="contact-telephone" name="telephone" type="tel" maxlength="30" autocomplete="tel" value="<?= Html::echapper($valeur('telephone')) ?>" <?= $erreur('telephone') !== '' ? 'aria-invalid="true" aria-describedby="erreur-telephone"' : '' ?>>
                        <?php if ($erreur('telephone') !== ''): ?><small class="contact-form-error" id="erreur-telephone"><?= Html::echapper($erreur('telephone')) ?></small><?php endif; ?>
                    </label>
                </div>
                <div class="contact-form-row">
                    <label for="contact-sujet"><span class="contact-label-title">Objet <span aria-hidden="true">*</span></span>
                        <input id="contact-sujet" name="sujet" type="text" maxlength="200" required value="<?= Html::echapper($valeur('sujet')) ?>" <?= $erreur('sujet') !== '' ? 'aria-invalid="true" aria-describedby="erreur-sujet"' : '' ?>>
                        <?php if ($erreur('sujet') !== ''): ?><small class="contact-form-error" id="erreur-sujet"><?= Html::echapper($erreur('sujet')) ?></small><?php endif; ?>
                    </label>
                    <label for="contact-categorie"><span class="contact-label-title">Catégorie de demande <span aria-hidden="true">*</span></span>
                        <select id="contact-categorie" name="categorie_id" required <?= $erreur('categorie_id') !== '' ? 'aria-invalid="true" aria-describedby="erreur-categorie"' : '' ?>>
                            <option value="">Choisir une catégorie</option>
                            <?php foreach ($categoriesDemandes as $categorie): ?>
                                <option value="<?= (int) $categorie['id'] ?>" <?= (int) ($valeurs['categorie_id'] ?? 0) === (int) $categorie['id'] ? 'selected' : '' ?>><?= Html::echapper($categorie['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($erreur('categorie_id') !== ''): ?><small class="contact-form-error" id="erreur-categorie"><?= Html::echapper($erreur('categorie_id')) ?></small><?php endif; ?>
                    </label>
                </div>
                <label for="contact-message"><span class="contact-label-title">Votre message <span aria-hidden="true">*</span></span>
                    <textarea id="contact-message" name="message" rows="7" maxlength="5000" required <?= $erreur('message') !== '' ? 'aria-invalid="true" aria-describedby="erreur-message"' : '' ?>><?= Html::echapper($valeur('message')) ?></textarea>
                    <?php if ($erreur('message') !== ''): ?><small class="contact-form-error" id="erreur-message"><?= Html::echapper($erreur('message')) ?></small><?php endif; ?>
                </label>
                <label class="contact-consent" for="contact-consentement">
                    <input id="contact-consentement" name="consentement" value="1" type="checkbox" required <?= ($valeurs['consentement'] ?? '') === '1' ? 'checked' : '' ?> <?= $erreur('consentement') !== '' ? 'aria-invalid="true" aria-describedby="erreur-consentement"' : '' ?>>
                    <span>J’accepte que mes coordonnées soient utilisées pour traiter ma demande. <span aria-hidden="true">*</span>
                        <?php if ($erreur('consentement') !== ''): ?><small class="contact-form-error" id="erreur-consentement"><?= Html::echapper($erreur('consentement')) ?></small><?php endif; ?>
                    </span>
                </label>
                <p class="contact-required-note">Les champs marqués d’un astérisque sont obligatoires.</p>
                <button class="button button-dark" type="submit">Envoyer la demande <span aria-hidden="true">↗</span></button>
            </form>
        </div>
    </section>

    <section class="contact-faq-section section-pad">
        <div class="container contact-faq-layout">
            <div class="contact-faq-intro">
                <p class="eyebrow"><span class="eyebrow-line"></span> Aide et réponses</p>
                <h2>Questions fréquentes</h2>
                <p>Les réponses sont publiées par l’équipe habilitée. Aucune information de service n’est ajoutée sans validation.</p>
            </div>
            <div class="contact-faq-content">
                <form class="contact-faq-search" action="<?= Html::echapper(Html::url('/contact')) ?>" method="get" role="search" data-ajax-search="faq">
                    <label for="faq-recherche">Rechercher dans les questions
                        <input id="faq-recherche" type="search" name="q" maxlength="120" value="<?= Html::echapper($rechercheFaq) ?>" placeholder="Saisir un mot-clé">
                    </label>
                    <label for="faq-categorie">Catégorie
                        <select id="faq-categorie" name="categorie">
                            <option value="">Toutes</option>
                            <?php foreach ($categoriesFaq as $categorie): ?>
                                <option value="<?= (int) $categorie['id'] ?>" <?= $categorieFaqId === (int) $categorie['id'] ? 'selected' : '' ?>><?= Html::echapper($categorie['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button class="button button-outline" type="submit">Rechercher</button>
                    <?php if ($rechercheFaq !== '' || $categorieFaqId !== null): ?><a data-ajax-link="faq" href="<?= Html::echapper(Html::url('/contact#faq')) ?>">Effacer</a><?php endif; ?>
                </form>
                <p class="visually-hidden" data-ajax-status="faq" role="status" aria-live="polite"></p>
                <div data-ajax-results="faq">
                <div class="contact-faq-list" id="faq">
                    <?php if ($faq): ?>
                        <?php foreach ($faq as $question): ?>
                            <details class="contact-faq-item">
                                <summary><?= Html::echapper($question['question']) ?><span aria-hidden="true">+</span></summary>
                                <p class="contact-faq-category"><?= Html::echapper($question['categorie_nom']) ?></p>
                                <div><?= nl2br(Html::echapper($question['reponse'])) ?></div>
                            </details>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="contact-empty">Aucune réponse publiée ne correspond à cette recherche.</p>
                    <?php endif; ?>
                </div>
                </div>
            </div>
        </div>
    </section>

    <?php if ($mapEmbedUrl !== null): ?>
        <section class="contact-map-section">
            <div class="container">
                <div class="contact-map-heading"><div><p class="eyebrow"><span class="eyebrow-line"></span> Localisation</p><h2>Nous trouver</h2></div><p><?= Html::echapper($adresseComplete) ?></p></div>
                <iframe src="<?= Html::echapper($mapEmbedUrl) ?>" title="Carte Google Maps indiquant l’emplacement de la pharmacie" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            </div>
        </section>
    <?php endif; ?>
</main>
<?php require dirname(__DIR__) . '/partials/footer-public.php'; ?>
<div class="site-notification" data-notification role="status" aria-live="polite"></div>
