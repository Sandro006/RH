<?= view('partials/page-heading', ['heading' => 'Configuration Achat']) ?>

<?php if ($message !== null): ?><p role="status"><?= esc($message) ?></p><?php endif; ?>
<?php if ($erreur !== null): ?><p role="alert"><?= esc($erreur) ?></p><?php endif; ?>

<section class="card">
    <form method="post" action="<?= esc(site_url('achats/configuration'), 'attr') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="revision" value="<?= esc((string) $valeurs['revision'], 'attr') ?>">
        <div class="form-grid">
            <?php foreach ($champs as $cle => $champ): ?>
                <?php [$libelle, $type] = $champ; $valeur = $valeurs[$cle]; ?>
                <div>
                    <label for="<?= esc($cle, 'attr') ?>"><?= esc($libelle) ?></label>
                    <?php if ($type === 'choix'): ?>
                        <select id="<?= esc($cle, 'attr') ?>" name="<?= esc($cle, 'attr') ?>" required>
                            <?php foreach ($champ[2] as $code => $option): ?>
                                <?php $selection = is_bool($valeur) ? (string) (int) $valeur : (string) $valeur; ?>
                                <option value="<?= esc((string) $code, 'attr') ?>" <?= (string) $code === $selection ? 'selected' : '' ?>>
                                    <?= esc($option) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input type="number" id="<?= esc($cle, 'attr') ?>" name="<?= esc($cle, 'attr') ?>"
                            min="<?= esc((string) $champ[2], 'attr') ?>" max="<?= esc((string) $champ[3], 'attr') ?>"
                            step="<?= $type === 'decimal' ? '0.01' : '1' ?>"
                            value="<?= esc(str_replace(',', '.', (string) $valeur), 'attr') ?>" <?= $champ[4] ? 'required' : '' ?>>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="submit" class="btn btn-primary">Enregistrer la configuration</button>
    </form>
</section>
