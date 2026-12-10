<?php

declare(strict_types=1);

namespace App\Filters\Achat;

use App\Filters\AuthFilter;
use CodeIgniter\HTTP\RequestInterface;

final class AuthAchatFilter extends AuthFilter
{
    protected function surCompteDesactive(int $idUtilisateur, RequestInterface $request): void
    {
        service('auditService')->journaliser(
            $idUtilisateur,
            'REFUS',
            'achat_session',
            $idUtilisateur,
            ['motif' => 'compte_rh_desactive'],
            $request->getIPAddress(),
        );
    }
}
