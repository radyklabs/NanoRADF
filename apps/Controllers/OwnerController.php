<?php declare (strict_types=1);

namespace App\Controllers;

use System\Controllers\PrivateController;

class OwnerController extends PrivateController
{
    /** Where unauthenticated requests are redirected. App-controlled. */
    private const LOGIN_URL = '/auth/login';

    public function index (): array
    {
        return $this->view ('owner.index', [
            'title' => 'Owner Page',
        ]);
    }

    public function authorizeResponse (): ?array
    {
        $current = rawurldecode ((string) ($_SERVER['REQUEST_URI'] ?? '/owner'));
        return [
            'status'  => 302,
            'body'    => '',
            'headers' => ['Location: ' . self::LOGIN_URL . '?redirect_url=' . rawurlencode ($current)],
        ];
    }
}