<?php declare (strict_types=1);

namespace App\Controllers;

use System\Controllers\PrivateController;
use System\Services\AuthService;

class OwnerController extends PrivateController
{
    /** Where unauthenticated requests are redirected. App-controlled. */
    private const LOGIN_URL = '/auth/login';

    public function index (): array
    {
        return $this->view ('owner.index', [
            'title'  => 'Beranda',
            'active' => 'beranda',
        ], 'layouts/owner');
    }

    public function authorize (): bool
    {
        if (!parent::authorize ()) {return false;}

        $user = AuthService::getUser ();
        $role = $user['role'] ?? 'owner';

        return $role === 'owner';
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
