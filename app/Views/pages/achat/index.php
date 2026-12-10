<?= view('partials/page-heading', ['heading' => 'Achat']) ?>

<section class="card">
    <?php if ($identite === null): ?>
        <form method="post" action="<?= esc(site_url('achats/session'), 'attr') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-primary">Ouvrir ma session Achat</button>
        </form>
    <?php else: ?>
        <p>Connecté en tant que <?= esc($identite['nom']) ?>.</p>
        <form method="post" action="<?= esc(site_url('achats/session/fermer'), 'attr') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-secondary">Fermer ma session Achat</button>
        </form>
    <?php endif; ?>
</section>
