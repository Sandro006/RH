<?= view('partials/page-heading', ['heading' => $identite === null ? 'Connexion Achat' : 'Achat']) ?>

<section class="card">
    <?php if ($identite === null): ?>
        <p>Utilisez votre compte Gestion RH pour ouvrir une session Achat.</p>
        <form method="post" action="<?= esc(site_url('achats/session'), 'attr') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-primary">Ouvrir ma session Achat</button>
        </form>
    <?php else: ?>
        <p>Connecté en tant que <?= esc($identite['nom']) ?>.</p>
        <p><?= $identite['roles'] === [] ? 'Aucun rôle Achat attribué.' : esc(implode(', ', array_map(
                static fn (string $role): string => \App\Libraries\Achat\PermissionsAchat::ROLES[$role],
                $identite['roles']
            ))) ?>
        </p>
        <form method="post" action="<?= esc(site_url('achats/session/fermer'), 'attr') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-secondary">Fermer ma session Achat</button>
        </form>
    <?php endif; ?>
</section>

<?php if ($dashboard !== []): ?>
    <h2>Tableau de bord Achat</h2>
    <?php foreach ($dashboard as $groupe): ?>
        <section class="card">
            <h3><?= esc($groupe['libelle']) ?></h3>
            <dl class="form-grid">
                <?php foreach ($groupe['compteurs'] as $compteur): ?>
                    <div>
                        <dt><?= esc($compteur['libelle']) ?></dt>
                        <dd><?= $compteur['total'] === null ? 'Module indisponible' : esc(number_format($compteur['total'], 0, ',', ' ')) ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </section>
    <?php endforeach; ?>
<?php endif; ?>
