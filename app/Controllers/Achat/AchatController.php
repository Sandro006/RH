<?php

declare(strict_types=1);

namespace App\Controllers\Achat;

use App\Controllers\ApiController;
use App\Exceptions\AccesRefuseException;
use App\Exceptions\DonneesIncoherentesException;
use App\Exceptions\ObjetIntrouvableException;
use App\Libraries\Achat\PermissionsAchat;
use App\Libraries\Achat\SessionAchat;
use App\Libraries\Common\SessionUtilisateur;
use App\Models\Achat\AffectationRoleModel;
use App\Models\Achat\DashboardAchatModel;
use CodeIgniter\HTTP\ResponseInterface;

final class AchatController extends ApiController
{
    public function index(): ResponseInterface
    {
        $identite = $this->identiteCourante();
        if ($identite !== null) {
            $identite = $this->avecPermissions($identite);
        }
        $dashboard = in_array(PermissionsAchat::LIRE_DASHBOARD, $identite['permissions'] ?? [], true)
            ? (new DashboardAchatModel(db_connect()))->compteurs()
            : [];

        return $this->response->setHeader('Cache-Control', 'no-store')->setBody(view('pages/achat/layout', [
            'title'      => 'Achat',
            'active'     => 'achats',
            'breadcrumb' => [['label' => 'Achat']],
            'permissions' => $identite['permissions'] ?? null,
            'content'    => view('pages/achat/index', [
                'identite' => $identite,
                'dashboard' => $dashboard,
            ]),
        ]));
    }

    public function ouvrir(): ResponseInterface
    {
        $utilisateur = SessionUtilisateur::courante();
        if ($utilisateur === null) {
            return redirect()->to(site_url('login'), 303);
        }

        if (!SessionAchat::estOuverte($utilisateur)) {
            service('auditService')->journaliserObligatoire(
                $utilisateur->idUtilisateur,
                'LOGIN',
                'achat_session',
                $utilisateur->idUtilisateur,
                null,
                $this->request->getIPAddress(),
            );
        }

        SessionAchat::enregistrer($utilisateur);

        return redirect()->to(site_url('achats'), 303)->withCookies();
    }

    public function fermer(): ResponseInterface
    {
        $utilisateur = SessionUtilisateur::courante();
        $etaitOuverte = $utilisateur !== null && SessionAchat::estOuverte($utilisateur);
        SessionAchat::fermer();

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

        if ($identite === null) {
            return $this->erreur('SESSION_ACHAT_INACTIVE', 'Ouvrez une session Achat.', 401);
        }

        $this->response->setHeader('X-CSRF-Hash', csrf_hash());

        return $this->ok(['utilisateur' => $this->avecPermissions($identite)]);
    }

    public function roles(): ResponseInterface
    {
        $identite = $this->identiteCourante();
        if ($identite === null) {
            return redirect()->to(site_url('achats'), 303);
        }

        $affectations = new AffectationRoleModel(db_connect());
        $rolesActeur = $affectations->rolesDe($identite['idUtilisateur']);
        $permissions = PermissionsAchat::pourRoles($rolesActeur);
        $recherche = $this->request->getGet('q');
        $recherche = is_string($recherche) ? trim($recherche) : '';
        $id = filter_var($this->request->getGet('utilisateur'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        try {
            PermissionsAchat::exigerRole($rolesActeur, PermissionsAchat::LIRE_ROLES);
            $cible = $id === false ? null : $affectations->utilisateurActif($id);
        } catch (AccesRefuseException | ObjetIntrouvableException $e) {
            return $this->erreurRoles($e->getMessage(), $e instanceof AccesRefuseException ? 403 : 404, $permissions);
        }

        return $this->pageRoles(view('pages/achat/roles', [
            'recherche'    => $recherche,
            'utilisateurs' => $affectations->rechercherUtilisateurs($recherche),
            'cible'        => $cible,
            'rolesActuels' => $cible === null ? [] : $affectations->rolesDe($id),
            'roles'        => PermissionsAchat::ROLES,
            'message'      => service('session')->getFlashdata('achat_roles_message'),
        ]), $permissions);
    }

    public function permissions(): ResponseInterface
    {
        $utilisateur = SessionAchat::utilisateurCourant();
        if ($utilisateur === null) {
            return redirect()->to(site_url('achats'), 303);
        }

        $roles = (new AffectationRoleModel(db_connect()))->rolesDe($utilisateur->idUtilisateur);
        $permissions = PermissionsAchat::pourRoles($roles);

        return $this->response->setHeader('Cache-Control', 'no-store')->setBody(view('pages/achat/layout', [
            'title' => 'Permissions Achat',
            'active' => 'achats-permissions',
            'breadcrumb' => [['label' => 'Achat', 'url' => site_url('achats')], ['label' => 'Permissions']],
            'permissions' => $permissions,
            'content' => view('pages/achat/permissions', [
                'roles' => $roles,
                'permissions' => $permissions,
            ]),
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

    private function erreurRoles(string $message, int $statut, ?array $permissions = null): ResponseInterface
    {
        if ($permissions === null) {
            $utilisateur = SessionUtilisateur::courante();
            $permissions = $utilisateur === null
                ? []
                : PermissionsAchat::pourRoles((new AffectationRoleModel(db_connect()))->rolesDe($utilisateur->idUtilisateur));
        }
        $contenu = '<section class="card"><p role="alert">' . esc($message) . '</p><a href="'
            . esc(site_url('achats'), 'attr') . '">Revenir à Achat</a></section>';

        return $this->pageRoles($contenu, $permissions)->setStatusCode($statut);
    }

    private function pageRoles(string $contenu, array $permissions): ResponseInterface
    {
        return $this->response->setHeader('Cache-Control', 'no-store')->setBody(view('pages/achat/layout', [
            'title'      => 'Rôles Achat',
            'active'     => 'achats-roles',
            'permissions' => $permissions,
            'breadcrumb' => [['label' => 'Achat', 'url' => site_url('achats')], ['label' => 'Rôles']],
            'content'    => $contenu,
        ]));
    }

    private function identiteCourante(): ?array
    {
        $utilisateur = SessionAchat::utilisateurCourant();
        if ($utilisateur === null) {
            return null;
        }

        $profil = service('dashboardService')->infosUtilisateur($utilisateur);

        return [
            'idUtilisateur' => $utilisateur->idUtilisateur,
            'identifiant'   => $utilisateur->identifiant,
            'nom'           => $profil['nomComplet'] ?? $utilisateur->identifiant,
        ];
    }
}
