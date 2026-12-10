<?php

declare(strict_types=1);

namespace App\Controllers\Achat;

use App\Controllers\ApiController;
use App\Libraries\Common\SessionUtilisateur;
use CodeIgniter\HTTP\ResponseInterface;

final class AchatController extends ApiController
{
    private const CLE_SESSION = 'session_achat';
    private const INACTIVITE_MAX = 1800;

    public function index(): ResponseInterface
    {
        return $this->response->setHeader('Cache-Control', 'no-store')->setBody(view('layouts/app', [
            'title'      => 'Achat · Gestion RH',
            'active'     => 'achats',
            'breadcrumb' => [['label' => 'Achat']],
            'content'    => view('pages/achat/index', ['identite' => $this->identiteCourante()]),
        ]));
    }

    public function ouvrir(): ResponseInterface
    {
        $utilisateur = SessionUtilisateur::courante();
        if ($utilisateur === null) {
            return redirect()->to(site_url('login'), 303);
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
        service('session')->remove(self::CLE_SESSION);

        return redirect()->to(site_url('achats'), 303)->withCookies();
    }

    public function session(): ResponseInterface
    {
        $this->response->setHeader('Cache-Control', 'no-store');
        $identite = $this->identiteCourante();

        return $identite === null
            ? $this->erreur('SESSION_ACHAT_INACTIVE', 'Ouvrez une session Achat.', 401)
            : $this->ok(['utilisateur' => $identite]);
    }

    private function identiteCourante(): ?array
    {
        $session = service('session');
        $achat = $session->get(self::CLE_SESSION);
        $utilisateur = SessionUtilisateur::courante();
        $maintenant = time();

        if ($achat === null || $utilisateur === null
            || ($achat['idUtilisateur'] ?? null) !== $utilisateur->idUtilisateur
            || ($achat['dateConnexionRh'] ?? null) !== $utilisateur->dateConnexion
            || $maintenant - ($achat['derniereActivite'] ?? 0) >= self::INACTIVITE_MAX
        ) {
            $session->remove(self::CLE_SESSION);

            return null;
        }

        $achat['derniereActivite'] = $maintenant;
        $session->set(self::CLE_SESSION, $achat);
        $profil = service('dashboardService')->infosUtilisateur($utilisateur);

        return [
            'idUtilisateur' => $utilisateur->idUtilisateur,
            'identifiant'   => $utilisateur->identifiant,
            'nom'           => $profil['nomComplet'] ?? $utilisateur->identifiant,
        ];
    }
}
