<?php

declare(strict_types=1);

namespace App\Controllers\Achat;

use App\Controllers\ApiController;
use App\Exceptions\DonneesIncoherentesException;
use App\Libraries\Achat\PermissionsAchat;
use App\Libraries\Achat\SessionAchat;
use App\Models\Achat\AffectationRoleModel;
use App\Models\Achat\ConfigurationAchatModel;
use App\Models\Achat\DashboardAchatModel;
use App\Models\Achat\ReferentielAchatModel;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use CodeIgniter\HTTP\ResponseInterface;
use stdClass;

final class ApiAchatController extends ApiController
{
    public function utilisateurs(): ResponseInterface
    {
        return $this->avecSession(PermissionsAchat::LIRE_ROLES, function (): array {
            $recherche = $this->request->getGet('q') ?? '';
            if (!is_string($recherche) || mb_strlen($recherche) > 120) {
                throw new DonneesIncoherentesException('Recherche utilisateur invalide.');
            }

            return ['utilisateurs' => (new AffectationRoleModel(db_connect()))->rechercherUtilisateurs(trim($recherche))];
        });
    }

    public function roles(): ResponseInterface
    {
        return $this->avecSession(PermissionsAchat::LIRE_ROLES, static function (): array {
            $catalogue = [];
            foreach (PermissionsAchat::ROLES as $code => $libelle) {
                $catalogue[] = ['code' => $code, 'libelle' => $libelle, 'permissions' => PermissionsAchat::pourRoles([$code])];
            }

            return ['roles' => $catalogue];
        });
    }

    public function rolesUtilisateur(int $id): ResponseInterface
    {
        return $this->avecSession(PermissionsAchat::LIRE_ROLES, static function () use ($id): array {
            $affectations = new AffectationRoleModel(db_connect());

            return ['utilisateur' => $affectations->utilisateurActif($id), 'roles' => $affectations->rolesDe($id)];
        });
    }

    public function modifierRoles(int $id): ResponseInterface
    {
        return $this->avecSession(PermissionsAchat::GERER_ROLES, function (int $acteur) use ($id): array {
            $roles = $this->corpsJson()['roles'] ?? null;
            if (!is_array($roles)) {
                throw new DonneesIncoherentesException('Fournissez le tableau JSON « roles ».');
            }
            $affectations = new AffectationRoleModel(db_connect());
            $affectations->remplacer($acteur, $id, $roles, $this->request->getIPAddress());

            return ['idUtilisateur' => $id, 'roles' => $affectations->rolesDe($id)];
        });
    }

    public function permissions(): ResponseInterface
    {
        return $this->avecSession(null, static fn (int $id, array $roles): array => [
            'idUtilisateur' => $id,
            'roles' => $roles,
            'permissions' => PermissionsAchat::pourRoles($roles),
        ]);
    }

    public function referentiels(): ResponseInterface
    {
        return $this->avecSession(PermissionsAchat::GERER_REFERENTIELS, static function (): array {
            $catalogue = [];
            foreach (ReferentielAchatModel::REFERENTIELS as $code => $libelle) {
                $catalogue[] = ['code' => $code, 'libelle' => $libelle, 'modifiable' => $code !== 'services'];
            }

            return ['referentiels' => $catalogue];
        });
    }

    public function lireReferentiel(string $type, ?int $id = null): ResponseInterface
    {
        return $this->avecSession(PermissionsAchat::GERER_REFERENTIELS, static function () use ($type, $id): array {
            $model = new ReferentielAchatModel(db_connect());

            return $id === null
                ? ['entrees' => $model->lister($type)]
                : ['entree' => $model->trouver($type, $id)];
        });
    }

    public function enregistrerReferentiel(string $type, ?int $id = null): ResponseInterface
    {
        return $this->avecSession(PermissionsAchat::GERER_REFERENTIELS, function () use ($type, $id): array {
            $model = new ReferentielAchatModel(db_connect());
            $idEnregistre = $model->enregistrer($type, $id, $this->corpsJson());

            return ['entree' => $model->trouver($type, $idEnregistre)];
        }, $id === null ? 201 : 200);
    }

    public function configuration(): ResponseInterface
    {
        return $this->avecSession(PermissionsAchat::GERER_CONFIGURATION, static fn (): array => [
            'configuration' => (new ConfigurationAchatModel(db_connect()))->lire(),
        ]);
    }

    public function modifierConfiguration(): ResponseInterface
    {
        return $this->avecSession(PermissionsAchat::GERER_CONFIGURATION, function (int $acteur): array {
            $model = new ConfigurationAchatModel(db_connect());
            $modifiee = $model->modifier($this->corpsJson(), $acteur, $this->request->getIPAddress());

            return ['modifiee' => $modifiee, 'configuration' => $model->lire()];
        });
    }

    public function dashboard(): ResponseInterface
    {
        return $this->avecSession(PermissionsAchat::LIRE_DASHBOARD, static fn (): array => [
            'groupes' => (new DashboardAchatModel(db_connect()))->compteurs(),
        ]);
    }

    private function avecSession(?string $permission, callable $action, int $statut = 200): ResponseInterface
    {
        $this->response->setHeader('Cache-Control', 'no-store');
        if ($this->request->is('post') || $this->request->is('put')) {
            $this->response->setHeader('X-CSRF-Hash', csrf_hash());
        }
        $utilisateur = SessionAchat::utilisateurCourant();
        if ($utilisateur === null) {
            return $this->erreur('SESSION_ACHAT_INACTIVE', 'Ouvrez une session Achat.', 401);
        }

        return $this->executer(static function () use ($utilisateur, $permission, $action): array {
            $roles = (new AffectationRoleModel(db_connect()))->rolesDe($utilisateur->idUtilisateur);
            if ($permission !== null) {
                PermissionsAchat::exigerRole($roles, $permission);
            }

            return $action($utilisateur->idUtilisateur, $roles);
        }, $statut);
    }

    private function corpsJson(): array
    {
        try {
            $corps = $this->request->getJSON();
        } catch (HTTPException) {
            throw new DonneesIncoherentesException('Corps JSON invalide.');
        }
        if (!$corps instanceof stdClass) {
            throw new DonneesIncoherentesException('Fournissez un objet JSON.');
        }

        return (array) $corps;
    }
}
