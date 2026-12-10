<?php

declare(strict_types=1);

namespace App\Controllers\Achat;

use App\Controllers\BaseController;
use App\Exceptions\AccesRefuseException;
use App\Exceptions\ConflitException;
use App\Exceptions\DonneesIncoherentesException;
use App\Exceptions\ObjetIntrouvableException;
use App\Libraries\Achat\PermissionsAchat;
use App\Libraries\Achat\SessionAchat;
use App\Libraries\Common\SessionUtilisateur;
use App\Models\Achat\AffectationRoleModel;
use App\Models\Achat\ConfigurationAchatModel;
use App\Models\Achat\ReferentielAchatModel;
use CodeIgniter\HTTP\ResponseInterface;

final class ParametresController extends BaseController
{
    private array $permissions = [];

    public function referentiels(string $type = 'fournisseurs'): ResponseInterface
    {
        $acteur = $this->autoriser(PermissionsAchat::GERER_REFERENTIELS);
        if ($acteur instanceof ResponseInterface) {
            return $acteur;
        }
        $model = new ReferentielAchatModel(db_connect());
        $url = site_url('achats/referentiels/' . $type);
        $idBrut = $this->request->getGet('id');
        $id = filter_var($idBrut, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $statut = 200;
        $erreur = null;
        $valeurs = ['actif' => true];
        try {
            if (!isset(ReferentielAchatModel::REFERENTIELS[$type])) {
                throw new ObjetIntrouvableException('Référentiel Achat introuvable.');
            }
            if ($idBrut !== null && $id === false) {
                throw new ObjetIntrouvableException('Entrée de référentiel introuvable.');
            }
            if ($id !== false) {
                $valeurs = $model->trouver($type, $id);
            }
            if ($this->request->is('post')) {
                $model->enregistrer($type, $id === false ? null : $id, $this->request->getPost());

                return redirect()->to($url, 303)->with('achat_parametres_message', 'Entrée enregistrée.')->withCookies();
            }
        } catch (ObjetIntrouvableException $e) {
            return $this->erreur($e->getMessage(), 404);
        } catch (DonneesIncoherentesException | ConflitException $e) {
            $erreur = $e->getMessage();
            $statut = $e instanceof ConflitException ? 409 : 400;
            $valeurs = array_filter($this->request->getPost(), 'is_string') + $valeurs;
            $valeurs['actif'] = $valeurs['actif'] === '1';
        }

        $options = [];
        foreach (ReferentielAchatModel::LIENS[$type] ?? [] as $cle => [, $relation]) {
            $options[$cle] = $model->lister($relation);
        }

        return $this->page('Référentiels Achat', 'referentiels', [
            'type' => $type,
            'types' => ReferentielAchatModel::REFERENTIELS,
            'liens' => ReferentielAchatModel::LIENS[$type] ?? [],
            'options' => $options,
            'lignes' => $model->lister($type),
            'valeurs' => $valeurs,
            'url' => $url,
            'id' => $id,
            'erreur' => $erreur,
        ])->setStatusCode($statut);
    }

    public function configuration(): ResponseInterface
    {
        $acteur = $this->autoriser(PermissionsAchat::GERER_CONFIGURATION);
        if ($acteur instanceof ResponseInterface) {
            return $acteur;
        }
        $model = new ConfigurationAchatModel(db_connect());
        $valeurs = $model->lire();
        $statut = 200;
        $erreur = null;
        if ($this->request->is('post')) {
            $saisie = $this->request->getPost();
            try {
                $modifiee = $model->modifier($saisie, $acteur->idUtilisateur, $this->request->getIPAddress());

                return redirect()->to(site_url('achats/configuration'), 303)
                    ->with('achat_parametres_message', $modifiee ? 'Configuration enregistrée.' : 'Aucun changement à enregistrer.')
                    ->withCookies();
            } catch (DonneesIncoherentesException $e) {
                $erreur = $e->getMessage();
                $statut = 400;
                $champsSaisis = array_intersect_key($saisie, ConfigurationAchatModel::CHAMPS + ['revision' => true]);
                $valeurs = array_filter($champsSaisis, 'is_string') + $valeurs;
            } catch (ConflitException $e) {
                $erreur = $e->getMessage();
                $statut = 409;
                $valeurs = $model->lire();
            }
        }

        return $this->page('Configuration Achat', 'configuration', [
            'champs' => ConfigurationAchatModel::CHAMPS,
            'valeurs' => $valeurs,
            'erreur' => $erreur,
        ])->setStatusCode($statut);
    }

    private function autoriser(string $action): SessionUtilisateur|ResponseInterface
    {
        $utilisateur = SessionAchat::utilisateurCourant();
        if ($utilisateur === null) {
            return redirect()->to(site_url('achats'), 303);
        }
        $roles = (new AffectationRoleModel(db_connect()))->rolesDe($utilisateur->idUtilisateur);
        $this->permissions = PermissionsAchat::pourRoles($roles);
        try {
            PermissionsAchat::exigerRole($roles, $action);
        } catch (AccesRefuseException $e) {
            return $this->erreur($e->getMessage(), 403);
        }

        return $utilisateur;
    }

    private function erreur(string $message, int $statut): ResponseInterface
    {
        return $this->page('Achat', 'erreur-parametres', ['erreur' => $message])->setStatusCode($statut);
    }

    private function page(string $titre, string $vue, array $donnees): ResponseInterface
    {
        $donnees['message'] = service('session')->getFlashdata('achat_parametres_message');

        return $this->response->setHeader('Cache-Control', 'no-store')->setBody(view('pages/achat/layout', [
            'title' => $titre,
            'active' => $vue === 'erreur-parametres' ? '' : 'achats-' . $vue,
            'permissions' => $this->permissions,
            'breadcrumb' => [['label' => 'Achat', 'url' => site_url('achats')], ['label' => $titre]],
            'content' => view('pages/achat/' . $vue, $donnees),
        ]));
    }
}
