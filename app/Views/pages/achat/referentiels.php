<?= view('partials/page-heading', ['heading' => 'Référentiels Achat']) ?>

<nav class="actions" aria-label="Référentiels">
    <?php foreach ($types as $code => $libelle): ?>
        <a class="btn btn-secondary" href="<?= esc(site_url('achats/referentiels/' . $code), 'attr') ?>"
            <?= $code === $type ? 'aria-current="page"' : '' ?>><?= esc($libelle) ?></a>
    <?php endforeach; ?>
</nav>

<?php if ($message !== null): ?><p role="status"><?= esc($message) ?></p><?php endif; ?>
<?php if ($erreur !== null): ?><p role="alert"><?= esc($erreur) ?></p><?php endif; ?>

<section class="card">
    <h2><?= esc($types[$type]) ?></h2>
    <?php if ($lignes === []): ?>
        <p>Aucune entrée enregistrée.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($lignes as $ligne): ?>
                <li>
                    <?php if ($type === 'services'): ?>
                        <?= esc($ligne['nom']) ?>
                    <?php else: ?>
                        <a href="<?= esc($url . '?id=' . $ligne['id'], 'attr') ?>"><?= esc($ligne['code'] . ' · ' . $ligne['nom']) ?></a>
                        <?= $ligne['actif'] ? '' : ' (inactif)' ?>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php if ($type !== 'services'): ?>
    <section class="card">
        <h2><?= $id === false ? 'Ajouter une entrée' : 'Modifier une entrée' ?></h2>
        <form method="post" action="<?= esc($id === false ? $url : $url . '?id=' . $id, 'attr') ?>">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div>
                    <label for="code">Code</label>
                    <input type="text" id="code" name="code" maxlength="40" value="<?= esc($valeurs['code'] ?? '', 'attr') ?>" required>
                </div>
                <div>
                    <label for="nom">Libellé</label>
                    <input type="text" id="nom" name="nom" maxlength="150" value="<?= esc($valeurs['nom'] ?? '', 'attr') ?>" required>
                </div>
                <?php if ($type === 'fournisseurs'): ?>
                    <div>
                        <label for="email">E-mail</label>
                        <input type="email" id="email" name="email" maxlength="254" value="<?= esc($valeurs['email'] ?? '', 'attr') ?>">
                    </div>
                    <div>
                        <label for="telephone">Téléphone</label>
                        <input type="tel" id="telephone" name="telephone" maxlength="40" value="<?= esc($valeurs['telephone'] ?? '', 'attr') ?>">
                    </div>
                <?php elseif ($type === 'tva'): ?>
                    <div>
                        <label for="taux">Taux (%)</label>
                        <input type="number" id="taux" name="taux" min="0" max="100" step="0.01"
                            value="<?= esc(str_replace(',', '.', $valeurs['taux'] ?? ''), 'attr') ?>" required>
                    </div>
                <?php endif; ?>
                <?php foreach ($liens as $cle => [$libelle]): ?>
                    <div>
                        <label for="<?= esc($cle, 'attr') ?>"><?= esc($libelle) ?></label>
                        <select id="<?= esc($cle, 'attr') ?>" name="<?= esc($cle, 'attr') ?>" required>
                            <option value="">Sélectionner</option>
                            <?php foreach ($options[$cle] as $option): ?>
                                <?php $selection = (string) $option['id'] === (string) ($valeurs[$cle] ?? ''); ?>
                                <?php if ($option['actif'] || $selection): ?>
                                    <option value="<?= esc((string) $option['id'], 'attr') ?>" <?= $selection ? 'selected' : '' ?>>
                                        <?= esc($option['nom']) ?><?= $option['actif'] ? '' : ' (inactif)' ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endforeach; ?>
                <div>
                    <label for="actif">Statut</label>
                    <select id="actif" name="actif">
                        <option value="1" <?= $valeurs['actif'] ? 'selected' : '' ?>>Actif</option>
                        <option value="0" <?= $valeurs['actif'] ? '' : 'selected' ?>>Inactif</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <?php if ($id !== false): ?><a href="<?= esc($url, 'attr') ?>">Annuler</a><?php endif; ?>
        </form>
    </section>
<?php endif; ?>
