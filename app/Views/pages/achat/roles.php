<?= view('partials/page-heading', ['heading' => 'Rôles Achat']) ?>

<?php if ($message !== null): ?>
    <p role="status"><?= esc($message) ?></p>
<?php endif; ?>

<section class="card">
    <form method="get" action="<?= esc(site_url('achats/roles'), 'attr') ?>">
        <label for="recherche">Identifiant Gestion RH</label>
        <input type="search" id="recherche" name="q" maxlength="120" value="<?= esc($recherche, 'attr') ?>">
        <button type="submit" class="btn btn-secondary">Rechercher</button>
    </form>
    <?php if ($utilisateurs === []): ?>
        <p>Aucun compte actif trouvé.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($utilisateurs as $utilisateur): ?>
                <?php $query = http_build_query(['q' => $recherche, 'utilisateur' => $utilisateur['id_utilisateur']]); ?>
                <li><a href="<?= esc(site_url('achats/roles') . '?' . $query, 'attr') ?>"><?= esc($utilisateur['identifiant']) ?></a></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php if ($cible !== null): ?>
    <section class="card">
        <h2><?= esc($cible['identifiant']) ?></h2>
        <form method="post" action="<?= esc(site_url('achats/roles/' . $cible['id_utilisateur']), 'attr') ?>">
            <?= csrf_field() ?>
            <fieldset>
                <legend>Affectations Achat</legend>
                <?php foreach ($roles as $code => $libelle): ?>
                    <div>
                        <label>
                            <input type="checkbox" name="roles[]" value="<?= esc($code, 'attr') ?>"
                                <?= in_array($code, $rolesActuels, true) ? 'checked' : '' ?>>
                            <?= esc($libelle) ?>
                        </label>
                    </div>
                <?php endforeach; ?>
            </fieldset>
            <button type="submit" class="btn btn-primary">Enregistrer les rôles</button>
        </form>
    </section>
<?php endif; ?>
