<?php

use App\Helpers\Html;

?>
<section class="admin-page">
    <div class="admin-page-heading">
        <div>
            <p class="eyebrow">Académie</p>
            <h1>Gestion LMS</h1>
        </div>
    </div>

    <form method="get" action="<?= Html::echapper(Html::url('/admin/formations/lms')) ?>" class="admin-filter">
        <label>Formation
            <select name="formation_id" onchange="this.form.submit()">
                <option value="">Sélectionner une formation</option>
                <?php foreach ($formations as $formation): ?>
                    <option value="<?= (int) $formation['id'] ?>" <?= (int) ($formationId ?? 0) === (int) $formation['id'] ? 'selected' : '' ?>>
                        <?= Html::echapper($formation['titre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
    </form>

    <?php if ($formationId): ?>
        <div class="admin-grid">
            <section class="admin-card">
                <h2>Sessions</h2>
                <?php foreach ($sessions as $session): ?>
                    <p><strong><?= Html::echapper($session['nom']) ?></strong> — <?= Html::echapper($session['date_debut']) ?> — <?= Html::echapper($session['statut']) ?></p>
                <?php endforeach; ?>
                <form method="post" action="<?= Html::echapper(Html::url('/admin/formations/sessions/enregistrer')) ?>">
                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                    <input type="hidden" name="formation_id" value="<?= (int) $formationId ?>">
                    <label>Nom <input name="nom" required maxlength="150"></label>
                    <label>Début <input name="date_debut" type="datetime-local" required></label>
                    <label>Fin <input name="date_fin" type="datetime-local" required></label>
                    <label>Lieu <input name="lieu" maxlength="255"></label>
                    <label>Capacité <input name="capacite" type="number" min="1"></label>
                    <label>Prix <input name="prix" value="0" pattern="\d+(?:\.\d{1,2})?" required></label>
                    <label>Statut
                        <select name="statut">
                            <option value="planifiee">Planifiée</option>
                            <option value="ouverte">Ouverte</option>
                            <option value="terminee">Terminée</option>
                            <option value="annulee">Annulée</option>
                        </select>
                    </label>
                    <button class="button button-primary" type="submit">Ajouter la session</button>
                </form>
            </section>

            <section class="admin-card">
                <h2>Modules</h2>
                <?php foreach ($modules as $module): ?>
                    <p><strong><?= Html::echapper($module['titre']) ?></strong> — <?= (int) $module['nombre_lecons'] ?> leçon(s)</p>
                <?php endforeach; ?>
                <form method="post" action="<?= Html::echapper(Html::url('/admin/formations/modules/enregistrer')) ?>">
                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                    <input type="hidden" name="formation_id" value="<?= (int) $formationId ?>">
                    <label>Titre <input name="titre" required maxlength="200"></label>
                    <label>Description <textarea name="description" maxlength="10000"></textarea></label>
                    <label>Ordre <input name="ordre" type="number" min="0" value="0"></label>
                    <button class="button button-primary" type="submit">Ajouter le module</button>
                </form>
            </section>
        </div>

        <section class="admin-card">
            <h2>Leçons</h2>
            <form method="post" action="<?= Html::echapper(Html::url('/admin/formations/lecons/enregistrer')) ?>">
                <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                <input type="hidden" name="formation_id" value="<?= (int) $formationId ?>">
                <label>Module
                    <select name="module_id" required>
                        <?php foreach ($modules as $module): ?>
                            <option value="<?= (int) $module['id'] ?>"><?= Html::echapper($module['titre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Titre <input name="titre" required maxlength="200"></label>
                <label>Type
                    <select name="type_contenu">
                        <option value="texte">Texte</option>
                        <option value="video">Vidéo</option>
                        <option value="audio">Audio</option>
                        <option value="pdf">PDF</option>
                        <option value="document">Document</option>
                    </select>
                </label>
                <label>Contenu <textarea name="contenu" maxlength="100000"></textarea></label>
                <label>Durée (minutes) <input name="duree_minutes" type="number" min="0" value="0"></label>
                <label>Ordre <input name="ordre" type="number" min="0" value="0"></label>
                <button class="button button-primary" type="submit">Ajouter la leçon</button>
            </form>
        </section>

        <section class="admin-card">
            <h2>Évaluations</h2>
            <form method="post" action="<?= Html::echapper(Html::url('/admin/formations/evaluations/enregistrer')) ?>">
                <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                <input type="hidden" name="formation_id" value="<?= (int) $formationId ?>">
                <label>Module
                    <select name="module_id" required>
                        <?php foreach ($modules as $module): ?>
                            <option value="<?= (int) $module['id'] ?>"><?= Html::echapper($module['titre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Titre <input name="titre" required maxlength="200"></label>
                <label>Description <textarea name="description" maxlength="10000"></textarea></label>
                <label>Note maximale <input name="note_maximale" value="20" pattern="\d+(?:\.\d{1,2})?" required></label>
                <label>Note minimale <input name="note_minimale" value="10" pattern="\d+(?:\.\d{1,2})?" required></label>
                <label>Durée (minutes) <input name="duree_minutes" type="number" min="0"></label>
                <button class="button button-primary" type="submit">Créer l’évaluation</button>
            </form>
        </section>
    <?php endif; ?>
</section>
