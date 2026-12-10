<?php

declare(strict_types=1);

namespace App\Controllers\Achat;

use App\Controllers\ApiController;
use App\Exceptions\AccesRefuseException;
use App\Exceptions\DonneesIncoherentesException;
use App\Exceptions\ObjetIntrouvableException;
use App\Libraries\Achat\PermissionsAchat;
use App\Libraries\Common\SessionUtilisateur;
use App\Models\Achat\AffectationRoleModel;
use CodeIgniter\HTTP\ResponseInterface;

final class AchatController extends ApiController
{
    private const CLE_SESSION = 'session_achat';
    private const INACTIVITE_MAX = 1800;

    public function index(): ResponseInterface
    {
        $identite = $this->identiteCourante();

        return $this->response->setHeader('Cache-Control', 'no-store')->setBody(view('layouts/app', [
            'title'      => 'Achat · Gestion RH',
            'active'     => 'achats',
            'breadcrumb' => [['label' => 'Achat']],
            'content'    => view('pages/achat/index', [
                'identite' => $identite === null ? null : $this->avecPermissions($identite),
            ]),
        ]));
    }

    public function ouvrir(): ResponseInterface
    {
        $utilisateur = SessionUtilisateur::courante();
        if ($utilisateur === null) {
            return redirect()->to(site_url('login'), 303);
        }

        if ($this->sessionAchatCourante($utilisateur) === null) {
            service('auditService')->journaliserObligatoire(
                $utilisateur->idUtilisateur,
                'LOGIN',
                'achat_session',
                $utilisateur->idUtilisateur,
                null,
                $this->request->getIPAddress(),
            );
        }

        service('session')->set(self::CLE_SESSION, [
            'idUtilisateur' => $utilisateur->idUtilisateur,
            'dateConnexionRh' => $utilisateur->dateConnexion,
            'derniereActivite' => time(),
        ]);

        return redirect()->to(site_url('achats'), 303)->withCookies();
    }

    public function fermer(): ResponseInterface
    {
        $utilisateur = SessionUtilisateur::courante();
        $etaitOuverte = $this->sessionAchatCourante($utilisateur) !== null;
        service('session')->remove(self::CLE_SESSION);

        if ($etaitOuverte) {
            service('auditService')->journaliser(
                $utilisateur->idUtilisateur,
                'LOGOUT',
                'achat_session',
                $utilisateur->idUtilisateur,
                null,
                $this->request->getIPAddress(),
            );
        }

        return redirect()->to(site_url('achats'), 303)->withCookies();
    }

    public function session(): ResponseInterface
    {
        $this->response->setHeader('Cache-Control', 'no-store');
        $identite = $this->identiteCourante();

        return $identite === null
            ? $this->erreur('SESSION_ACHAT_INACTIVE', 'Ouvrez une session Achat.', 401)
            : $this->ok(['utilisateur' => $this->avecPermissions($identite)]);
    }

    public function roles(): ResponseInterface
    {
        $identite = $this->identiteCourante();
        if ($identite === null) {
            return redirect()->to(site_url('achats'), 303);
        }

        $affectations = new AffectationRoleModel(db_connect());
        $recherche = $this->request->getGet('q');
        $recherche = is_string($recherche) ? trim($recherche) : '';
        $id = filter_var($this->request->getGet('utilisateur'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        try {
            PermissionsAchat::exigerRole($affectations->rolesDe($identite['idUtilisateur']), PermissionsAchat::LIRE_ROLES);
            $cible = $id === false ? null : $affectations->utilisateurActif($id);
        } catch (AccesRefuseException | ObjetIntrouvableException $e) {
            return $this->erreurRoles($e->getMessage(), $e instanceof AccesRefuseException ? 403 : 404);
        }

        return $this->pageRoles(view('pages/achat/roles', [
            'recherche'    => $recherche,
            'utilisateurs' => $affectations->rechercherUtilisateurs($recherche),
            'cible'        => $cible,
            'rolesActuels' => $cible === null ? [] : $affectations->rolesDe($id),
            'roles'        => PermissionsAchat::ROLES,
            'message'      => service('session')->getFlashdata('achat_roles_message'),
        ]));
    }

    public function modifierRoles(int $id): ResponseInterface
    {
        $identite = $this->identiteCourante();
        if ($identite === null) {
            return redirect()->to(site_url('achats'), 303);
        }

        $roles = $this->request->getPost('roles') ?? [];
        if (!is_array($roles)) {
            return $this->erreurRoles('Sélection de rôles invalide.', 400);
        }

        try {
            (new AffectationRoleModel(db_connect()))->remplacer(
                $identite['idUtilisateur'],
                $id,
                $roles,
                $this->request->getIPAddress(),
            );
        } catch (AccesRefuseException $e) {
            service('auditService')->journaliser(
                $identite['idUtilisateur'],
                'REFUS',
                'achat_roles_utilisateur',
                $id,
                ['motif' => 'permission_insuffisante'],
                $this->request->getIPAddress(),
            );

            return $this->erreurRoles($e->getMessage(), 403);
        } catch (DonneesIncoherentesException $e) {
            return $this->erreurRoles($e->getMessage(), 400);
        } catch (ObjetIntrouvableException $e) {
            return $this->erreurRoles($e->getMessage(), 404);
        }

        if ($id === $identite['idUtilisateur']
            && !in_array(PermissionsAchat::LIRE_ROLES, PermissionsAchat::pourRoles($roles), true)
        ) {
            return redirect()->to(site_url('achats'), 303)->withCookies();
        }

        return redirect()->to(site_url('achats/roles') . '?utilisateur=' . $id, 303)
            ->with('achat_roles_message', 'Rôles Achat enregistrés.')
            ->withCookies();
    }

    private function avecPermissions(array $identite): array
    {
        $roles = (new AffectationRoleModel(db_connect()))->rolesDe($identite['idUtilisateur']);

        return $identite + ['roles' => $roles, 'permissions' => PermissionsAchat::pourRoles($roles)];
    }

    private function erreurRoles(string $message, int $statut): ResponseInterface
    {
        $contenu = '<section class="card"><p role="alert">' . esc($message) . '</p><a href="'
            . esc(site_url('achats'), 'attr') . '">Revenir à Achat</a></section>';

        return $this->pageRoles($contenu)->setStatusCode($statut);
    }

    private function pageRoles(string $contenu): ResponseInterface
    {
        return $this->response->setHeader('Cache-Control', 'no-store')->setBody(view('layouts/app', [
            'title'      => 'Rôles Achat · Gestion RH',
            'active'     => 'achats',
            'breadcrumb' => [['label' => 'Achat', 'url' => site_url('achats')], ['label' => 'Rôles']],
            'content'    => $contenu,
        ]));
    }

    private function identiteCourante(): ?array
    {
        $session = service('session');
        $utilisateur = SessionUtilisateur::courante();
        $achat = $this->sessionAchatCourante($utilisateur);

        if ($achat === null) {
            $session->remove(self::CLE_SESSION);

            return null;
        }

        $achat['derniereActivite'] = time();
        $session->set(self::CLE_SESSION, $achat);
        $profil = service('dashboardService')->infosUtilisateur($utilisateur);

        return [
            'idUtilisateur' => $utilisateur->idUtilisateur,
            'identifiant'   => $utilisateur->identifiant,
            'nom'           => $profil['nomComplet'] ?? $utilisateur->identifiant,
        ];
    }

    private function sessionAchatCourante(?SessionUtilisateur $utilisateur): ?array
    {
        $achat = service('session')->get(self::CLE_SESSION);
        if ($utilisateur === null || !is_array($achat)
            || ($achat['idUtilisateur'] ?? null) !== $utilisateur->idUtilisateur
            || ($achat['dateConnexionRh'] ?? null) !== $utilisateur->dateConnexion
            || time() - ($achat['derniereActivite'] ?? 0) >= self::INACTIVITE_MAX
        ) {
            return null;
        }

        return $achat;
    }
}
