<?= view('partials/page-heading', ['heading' => 'Achat']) ?>

<section class="card">
    <?php if ($identite === null): ?>
        <form method="post" action="<?= esc(site_url('achats/session'), 'attr') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-primary">Ouvrir ma session Achat</button>
        </form>
    <?php else: ?>
        <p>Connecté en tant que <?= esc($identite['nom']) ?>.</p>
        <p>Rôles Achat
            <?= $identite['roles'] === [] ? 'Aucun rôle attribué' : esc(implode(', ', array_map(
                static fn (string $role): string => \App\Libraries\Achat\PermissionsAchat::ROLES[$role],
                $identite['roles']
            ))) ?>
        </p>
        <?php if (in_array(\App\Libraries\Achat\PermissionsAchat::LIRE_ROLES, $identite['permissions'], true)): ?>
            <p><a href="<?= esc(site_url('achats/roles'), 'attr') ?>">Gérer les rôles Achat</a></p>
        <?php endif; ?>
        <?php if (in_array(\App\Libraries\Achat\PermissionsAchat::GERER_REFERENTIELS, $identite['permissions'], true)): ?>
            <p><a href="<?= esc(site_url('achats/referentiels'), 'attr') ?>">Gérer les référentiels Achat</a></p>
        <?php endif; ?>
        <?php if (in_array(\App\Libraries\Achat\PermissionsAchat::GERER_CONFIGURATION, $identite['permissions'], true)): ?>
            <p><a href="<?= esc(site_url('achats/configuration'), 'attr') ?>">Configurer Achat</a></p>
        <?php endif; ?>
        <form method="post" action="<?= esc(site_url('achats/session/fermer'), 'attr') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-secondary">Fermer ma session Achat</button>
        </form>
    <?php endif; ?>
</section>
