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
    public const LIRE_DASHBOARD = 'dashboard.consulter';

    public const LIBELLES = [
        self::LIRE_ROLES => 'Consulter les affectations de rôles',
        self::GERER_ROLES => 'Modifier les affectations de rôles',
        self::GERER_REFERENTIELS => 'Gérer les référentiels Achat',
        self::GERER_CONFIGURATION => 'Gérer la configuration Achat',
        self::LIRE_DASHBOARD => 'Consulter le tableau de bord Achat',
        'demande.creer' => 'Créer une demande d’achat',
        'demande.modifier' => 'Modifier une demande d’achat',
        'demande.soumettre' => 'Soumettre une demande d’achat',
        'demande.annuler' => 'Annuler une demande d’achat',
        'consultation.gerer' => 'Gérer les consultations fournisseurs',
        'commande.emettre' => 'Émettre les bons de commande',
        'surplus.valider_acheteur' => 'Valider un surplus en tant qu’acheteur',
        'demande.valider_finance' => 'Valider une demande en tant que Finance',
        'facture.controler' => 'Contrôler une facture',
        'paiement.enregistrer' => 'Enregistrer un paiement',
        'surplus.valider_finance' => 'Valider un surplus en tant que Finance',
        'demande.analyser_stock' => 'Analyser la disponibilité en stock',
        'reception.enregistrer' => 'Enregistrer une réception',
        'stock.enregistrer_mouvement' => 'Enregistrer un mouvement de stock',
        'approbation.decider_n1' => 'Statuer sur une approbation de niveau 1',
        'approbation.decider_n2' => 'Statuer sur une approbation de niveau 2',
        'approbation.decider_n3' => 'Statuer sur une approbation de niveau 3',
    ];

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
        if ($permissions !== []) {
            $permissions[] = self::LIRE_DASHBOARD;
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
