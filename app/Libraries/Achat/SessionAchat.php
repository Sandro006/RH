<?php

declare(strict_types=1);

namespace App\Libraries\Achat;

use App\Libraries\Common\SessionUtilisateur;

final class SessionAchat
{
    private const CLE = 'session_achat';
    private const INACTIVITE_MAX = 1800;

    public static function enregistrer(SessionUtilisateur $utilisateur): void
    {
        service('session')->set(self::CLE, [
            'idUtilisateur' => $utilisateur->idUtilisateur,
            'dateConnexionRh' => $utilisateur->dateConnexion,
            'derniereActivite' => time(),
        ]);
    }

    public static function fermer(): void
    {
        service('session')->remove(self::CLE);
    }

    public static function estOuverte(?SessionUtilisateur $utilisateur): bool
    {
        $achat = service('session')->get(self::CLE);

        return $utilisateur !== null && is_array($achat)
            && ($achat['idUtilisateur'] ?? null) === $utilisateur->idUtilisateur
            && ($achat['dateConnexionRh'] ?? null) === $utilisateur->dateConnexion
            && time() - ($achat['derniereActivite'] ?? 0) < self::INACTIVITE_MAX;
    }

    public static function utilisateurCourant(): ?SessionUtilisateur
    {
        $utilisateur = SessionUtilisateur::courante();
        if ($utilisateur === null || !self::estOuverte($utilisateur)) {
            self::fermer();

            return null;
        }

        self::enregistrer($utilisateur);

        return $utilisateur;
    }
}
