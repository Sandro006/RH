<?php

declare(strict_types=1);

namespace App\Models\Achat;

use CodeIgniter\Database\BaseConnection;

final class DashboardAchatModel
{
    private const GROUPES = [
        'Référentiels' => [
            'achat_fournisseur' => 'Fournisseurs actifs',
            'achat_article' => 'Articles actifs',
            'achat_centre_cout' => 'Centres de coût actifs',
        ],
        'Demandes et consultations' => [
            'demande_achat' => 'Demandes d’achat',
            'proforma' => 'Proformas',
            'comparaison_fournisseur' => 'Comparaisons fournisseurs',
            'approval_step' => 'Étapes d’approbation',
        ],
        'Approvisionnement et paiement' => [
            'purchase_order' => 'Bons de commande',
            'receipt' => 'Réceptions',
            'delivery_note' => 'Bons de livraison',
            'backorder' => 'Reliquats',
            'invoice' => 'Factures',
            'payment' => 'Paiements',
            'stock_movement' => 'Mouvements de stock',
        ],
    ];

    public function __construct(private readonly BaseConnection $db)
    {
    }

    public function compteurs(): array
    {
        $tables = array_merge(...array_values(self::GROUPES));
        $presence = [];
        foreach ($tables as $table => $libelle) {
            $presence[] = "to_regclass('{$table}') IS NOT NULL AS {$table}";
        }
        $disponibles = $this->db->query('SELECT ' . implode(', ', $presence))->getRowArray();

        $comptages = [];
        foreach ($disponibles as $table => $presente) {
            if (!in_array($presente, [true, 't', '1', 1], true)) {
                continue;
            }
            $filtre = isset(self::GROUPES['Référentiels'][$table]) ? ' WHERE actif' : '';
            $comptages[] = "(SELECT COUNT(*) FROM {$table}{$filtre}) AS {$table}";
        }
        $totaux = $comptages === [] ? [] : $this->db->query('SELECT ' . implode(', ', $comptages))->getRowArray();

        $resultat = [];
        foreach (self::GROUPES as $groupe => $indicateurs) {
            $compteurs = [];
            foreach ($indicateurs as $table => $libelle) {
                $compteurs[] = [
                    'code' => $table,
                    'libelle' => $libelle,
                    'total' => isset($totaux[$table]) ? (int) $totaux[$table] : null,
                ];
            }
            $resultat[] = ['libelle' => $groupe, 'compteurs' => $compteurs];
        }

        return $resultat;
    }
}
