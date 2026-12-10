<?php declare (strict_types=1);

namespace App\Controllers;

use System\Controllers\PrivateController;
use System\Services\AuthService;

class CashierController extends PrivateController
{
    /** Where unauthenticated requests are redirected. App-controlled. */
    private const LOGIN_URL = '/auth/login';

    public function index (): array
    {
        return $this->view ('cashier.index', [
            'title' => 'Cashier Page',
        ]);
    }

    public function authorize (): bool
    {
        if (!parent::authorize ()) {return false;}

        $user = AuthService::getUser ();
        $role = $user['role'] ?? 'owner';

        return $role === 'cashier';
    }

    public function authorizeResponse (): ?array
    {
        $current = rawurldecode ((string) ($_SERVER['REQUEST_URI'] ?? '/cashier'));
        return [
            'status'  => 302,
            'body'    => '',
            'headers' => ['Location: ' . self::LOGIN_URL . '?redirect_url=' . rawurlencode ($current)],
        ];
    }
}