<?php use App\Libraries\Achat\PermissionsAchat; ?>

<?= view('partials/page-heading', ['heading' => 'Permissions Achat']) ?>

<section class="card">
    <h2>Mes permissions</h2>
    <?php if ($roles === []): ?>
        <p>Aucun rôle Achat attribué.</p>
    <?php else: ?>
        <p><?= esc(implode(', ', array_map(static fn (string $role): string => PermissionsAchat::ROLES[$role], $roles))) ?></p>
        <ul>
            <?php foreach ($permissions as $action): ?>
                <li><?= esc(PermissionsAchat::LIBELLES[$action]) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php if (in_array(PermissionsAchat::LIRE_ROLES, $permissions, true)): ?>
    <section class="card">
        <h2>Permissions par rôle</h2>
        <?php foreach (PermissionsAchat::ROLES as $code => $libelle): ?>
            <details>
                <summary><?= esc($libelle) ?></summary>
                <ul>
                    <?php foreach (PermissionsAchat::pourRoles([$code]) as $action): ?>
                        <li><?= esc(PermissionsAchat::LIBELLES[$action]) ?></li>
                    <?php endforeach; ?>
                </ul>
            </details>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
