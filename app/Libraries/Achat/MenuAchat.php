<?php

declare(strict_types=1);

namespace App\Libraries\Achat;

final class MenuAchat
{
    private const ENTREES = [
        'achats-roles' => ['Rôles Achat', 'achats/roles', PermissionsAchat::LIRE_ROLES],
        'achats-referentiels' => ['Référentiels', 'achats/referentiels', PermissionsAchat::GERER_REFERENTIELS],
        'achats-configuration' => ['Configuration', 'achats/configuration', PermissionsAchat::GERER_CONFIGURATION],
    ];

    /** @param list<string>|null $permissions Null indique une session Achat fermée. */
    public static function liens(?array $permissions): array
    {
        if ($permissions === null) {
            return ['achats' => ['Connexion Achat', 'achats']];
        }

        $liens = [
            'achats' => [
                in_array(PermissionsAchat::LIRE_DASHBOARD, $permissions, true) ? 'Tableau de bord Achat' : 'Accueil Achat',
                'achats',
            ],
            'achats-permissions' => ['Permissions', 'achats/permissions'],
        ];
        foreach (self::ENTREES as $cle => [$libelle, $route, $permission]) {
            if (in_array($permission, $permissions, true)) {
                $liens[$cle] = [$libelle, $route];
            }
        }

        return $liens;
    }
}
