<?php

declare(strict_types=1);

namespace App\Filters\Achat;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Security\Exceptions\SecurityException;

final class CsrfAchatApiFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        try {
            service('security')->verify($request);
        } catch (SecurityException) {
            return service('response')->setStatusCode(403)->setHeader('Cache-Control', 'no-store')->setJSON([
                'error' => 'CSRF_INVALIDE',
                'message' => 'Récupérez un jeton CSRF depuis la session Achat.',
            ]);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
