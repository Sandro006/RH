<?php

declare(strict_types=1);

namespace App\Models\Achat;

use App\Exceptions\DonneesIncoherentesException;
use App\Exceptions\ObjetIntrouvableException;
use App\Libraries\Achat\PermissionsAchat;
use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

final class AffectationRoleModel
{
    private const TABLE = 'achat_role_utilisateur';

    public function __construct(private readonly BaseConnection $db)
    {
    }

    public function rolesDe(int $idUtilisateur): array
    {
        $lignes = $this->db->table(self::TABLE)->select('role')->where('id_utilisateur', $idUtilisateur)
            ->orderBy('role')->get()->getResultArray();

        return array_column($lignes, 'role');
    }

    public function rechercherUtilisateurs(string $recherche): array
    {
        return $this->db->table('utilisateur')->select('id_utilisateur, identifiant')
            ->where('actif', true)->like('identifiant', $recherche, 'both', null, true)
            ->orderBy('identifiant')->limit(30)->get()->getResultArray();
    }

    public function utilisateurActif(int $idUtilisateur): array
    {
        $utilisateur = $this->db->table('utilisateur')->select('id_utilisateur, identifiant')
            ->where('id_utilisateur', $idUtilisateur)->where('actif', true)->get()->getRowArray();

        if ($utilisateur === null) {
            throw new ObjetIntrouvableException('Compte Gestion RH actif introuvable.');
        }

        return $utilisateur;
    }

    public function remplacer(int $acteur, int $cible, array $roles): void
    {
        foreach ($roles as $role) {
            if (!is_string($role) || !isset(PermissionsAchat::ROLES[$role])) {
                throw new DonneesIncoherentesException('Rôle Achat inconnu.');
            }
        }

        if (!$this->db->transBegin()) {
            throw new RuntimeException('Transaction des rôles Achat indisponible.');
        }

        try {
            // Sérialise les affectations et vérifie le droit d’agir après avoir pris le verrou.
            $this->db->query('LOCK TABLE achat_role_utilisateur IN SHARE ROW EXCLUSIVE MODE');
            PermissionsAchat::exigerRole($this->rolesDe($acteur), PermissionsAchat::GERER_ROLES);
            $this->utilisateurActif($cible);
            $this->db->table(self::TABLE)->where('id_utilisateur', $cible)->delete();
            foreach (array_unique($roles) as $role) {
                $this->db->table(self::TABLE)->insert(['id_utilisateur' => $cible, 'role' => $role]);
            }

            if (!$this->db->transStatus() || !$this->db->transCommit()) {
                throw new RuntimeException('Impossible d’enregistrer les rôles Achat.');
            }
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }
}
