<?php

declare(strict_types=1);

namespace App\Libraries\Achat;

use App\Exceptions\AccesRefuseException;

final class PermissionsAchat
{
    public const LIRE_ROLES = 'roles.consulter';
    public const GERER_ROLES = 'roles.modifier';
    public const GERER_REFERENTIELS = 'referentiels.modifier';
    public const GERER_CONFIGURATION = 'configuration.modifier';

    public const ROLES = [
        'administrateur_achat' => 'Administrateur Achat',
        'demandeur'           => 'Demandeur',
        'acheteur'            => 'Acheteur',
        'finance'             => 'Finance',
        'magasinier'          => 'Magasinier',
        'approbateur_n1'       => 'Approbateur N1',
        'approbateur_n2'       => 'Approbateur N2',
        'approbateur_n3'       => 'Approbateur N3',
    ];

    private const MATRICE = [
        'administrateur_achat' => [self::LIRE_ROLES, self::GERER_ROLES, self::GERER_REFERENTIELS, self::GERER_CONFIGURATION],
        'demandeur'            => ['demande.creer', 'demande.modifier', 'demande.soumettre', 'demande.annuler'],
        'acheteur'             => ['consultation.gerer', 'commande.emettre', 'surplus.valider_acheteur'],
        'finance'              => ['demande.valider_finance', 'facture.controler', 'paiement.enregistrer', 'surplus.valider_finance'],
        'magasinier'           => ['demande.analyser_stock', 'reception.enregistrer', 'stock.enregistrer_mouvement'],
        'approbateur_n1'       => ['approbation.decider_n1'],
        'approbateur_n2'       => ['approbation.decider_n2'],
        'approbateur_n3'       => ['approbation.decider_n3'],
    ];

    /** @param list<string> $roles */
    public static function pourRoles(array $roles): array
    {
        $permissions = [];
        foreach ($roles as $role) {
            array_push($permissions, ...(self::MATRICE[$role] ?? []));
        }

        return array_values(array_unique($permissions));
    }

    /** @param list<string> $roles */
    public static function exigerRole(array $roles, string $action): void
    {
        if (!in_array($action, self::pourRoles($roles), true)) {
            throw new AccesRefuseException('Votre rôle Achat ne permet pas cette action.');
        }
    }
}
