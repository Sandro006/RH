<div class="sidebar-label">Achats</div>
<?php foreach ($liens as $cle => [$libelle, $route]): ?>
    <a href="<?= esc(site_url($route), 'attr') ?>"<?= $active === $cle ? ' class="active" aria-current="page"' : '' ?>>
        <?= esc($libelle) ?>
    </a>
<?php endforeach; ?>
