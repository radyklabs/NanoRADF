<?php declare (strict_types=1);

namespace App\Controllers;

use System\Controllers\PublicController;
use System\Kernel\Session;
use System\Services\AuthService;
use System\Services\CSRFService;
use App\Services\PinAuthService;

class AuthController extends PublicController
{
    /**
     * Login form + handler.
     *
     * GET: renders the login form. The `redirect_url` query param (if valid)
     * is stored in the session as the post-login destination.
     * POST: verifies the PIN (rate-limit first, then format, then hash).
     * On success: sets tokens, regenerates session, rotates CSRF, redirects
     * to `redirect_url` (or `/`).
     *
     * @return array{status:int, body:string, headers:list<string>}
     */
    public function login (): array
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $error  = null;

        // Capture redirect_url: query param on GET (initial redirect),
        // POST field on form submit (hidden input in the login view).
        $redirectUrl = '';
        if (isset ($_GET['redirect_url']) && is_string ($_GET['redirect_url']))
        {
            $redirectUrl = $_GET['redirect_url'];
        }
        elseif (isset ($_POST['redirect_url']) && is_string ($_POST['redirect_url']))
        {
            $redirectUrl = $_POST['redirect_url'];
        }

        if ($redirectUrl !== '' && $this->isValidRedirectUrl ($redirectUrl))
        {
            PinAuthService::setIntendedUrl ($redirectUrl);
        }

        $intended = PinAuthService::getIntendedUrl () ?? '/';

        if ($method === 'POST')
        {
            // Rate limit check FIRST — before any input processing
            if (PinAuthService::checkRateLimit ())
            {
                $error = 'Terlalu banyak percobaan, coba lagi 15 menit';
            }

            if ($error === null)
            {
                $pin = trim ((string) ($_POST['pin'] ?? ''));

                // Format validation
                if ($pin === '')
                {
                    $error = 'PIN harus diisi';
                }
                elseif (!preg_match ('/^[0-9]{4,6}$/', $pin))
                {
                    $error = 'Format PIN: 4-6 digit angka';
                }

                // PIN verification
                if ($error === null)
                {
                    $role = $this->currentRole ();

                    if (PinAuthService::verify ($pin, $role))
                    {
                        AuthService::setTokens (
                            $role . '-access-' . bin2hex (random_bytes (16)),
                            $role . '-refresh-' . bin2hex (random_bytes (16)),
                            3600,
                            ['role' => $role]
                        );
                        Session::regenerate ();
                        CSRFService::regenerate ();
                        PinAuthService::clearAttempts ();
                        PinAuthService::clearIntendedUrl ();

                        return $this->redirect ($intended);
                    }

                    $error = 'PIN tidak valid';
                }

                PinAuthService::recordAttempt ();
            }
        }

        $role = $this->currentRole ();

        return $this->view ('layouts.login', [
            'title'        => 'Masuk sebagai ' . ucfirst ($role),
            'error'        => $error,
            'action'       => '/auth/login',
            'role'         => $role,
            'redirect_url' => $redirectUrl,
        ]);
    }

    /**
     * Logout: clear tokens, regenerate session, redirect to home.
     *
     * @return array{status:int, body:string, headers:list<string>}
     */
    public function logout (): array
    {
        AuthService::clear ();
        PinAuthService::clearAttempts ();
        PinAuthService::clearIntendedUrl ();
        Session::regenerate ();
        CSRFService::regenerate ();

        return $this->redirect ('/');
    }

    /**
     * Determine the current role from the intended URL or session.
     *
     * @return string 'owner' or 'cashier'
     */
    private function currentRole (): string
    {
        $intended = PinAuthService::getIntendedUrl () ?? '/';
        if (str_contains ($intended, '/cashier')) {return 'cashier';}

        $user = AuthService::getUser ();
        return $user['role'] ?? 'owner';
    }

    /**
     * Validate a redirect URL: must be a same-origin path (starts with `/`,
     * no `//` scheme-relative, no external host).
     *
     * @param  string $url
     * @return bool
     */
    private function isValidRedirectUrl (string $url): bool
    {
        if ($url === '' || str_starts_with ($url, '//') || !str_starts_with ($url, '/'))
        {
            return false;
        }

        // Reject URLs with credentials or query string tricks
        if (str_contains ($url, '://') || str_contains ($url, '\t') || str_contains ($url, '\n'))
        {
            return false;
        }

        return true;
    }

    private function redirect (string $url): array
    {
        return ['status' => 302, 'body' => '', 'headers' => ['Location: ' . $url]];
    }
}