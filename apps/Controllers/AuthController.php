<?php declare (strict_types=1);

namespace App\Controllers;

use System\Controllers\PublicController;
use System\Kernel\Session;
use System\Services\CSRFService;
use System\Services\AuthService as CoreAuthService;
use App\Services\AuthService;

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
            AuthService::setIntendedUrl ($redirectUrl);
        }

        $intended = AuthService::getIntendedUrl () ?? '/';

        if ($method === 'POST')
        {
            // Rate limit check FIRST — before any input processing
            if (AuthService::checkRateLimit ())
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

                    if (AuthService::verify ($pin, $role))
                    {
                        CoreAuthService::setTokens (
                            $role . '-access-' . bin2hex (random_bytes (16)),
                            $role . '-refresh-' . bin2hex (random_bytes (16)),
                            3600,
                            ['role' => $role]
                        );
                        Session::regenerate ();
                        CSRFService::regenerate ();
                        AuthService::clearAttempts ();
                        AuthService::clearIntendedUrl ();

                        return $this->redirect ($intended);
                    }

                    $error = 'PIN tidak valid';
                }

                AuthService::recordAttempt ();
            }
        }

        $role = $this->currentRole ();

        return $this->view ('auth.login', [
            'title'        => 'Masuk sebagai ' . ucfirst ($role),
            'error'        => $error,
            'action'       => '/auth/login',
            'role'         => $role,
            'redirect_url' => $redirectUrl,
            'brand'        => 'NanoRADF',
            'footer'       => '',
        ], 'login');
    }

    /**
     * Logout: clear tokens, regenerate session, redirect to intended URL or home.
     *
     * If an intended URL was stored (e.g. from login redirect), redirect there.
     * Otherwise fall back to home ('/').
     *
     * @return array{status:int, body:string, headers:list<string>}
     */
    public function logout (): array
    {
        $intended = AuthService::getIntendedUrl () ?? '/';

        CoreAuthService::clear ();
        AuthService::clearAttempts ();
        AuthService::clearIntendedUrl ();
        Session::regenerate ();
        CSRFService::regenerate ();

        return $this->redirect ($intended);
    }

    /**
     * Determine the current role from the intended URL or session.
     *
     * @return string 'owner' or 'cashier'
     */
    private function currentRole (): string
    {
        $intended = AuthService::getIntendedUrl () ?? '/';
        if (str_contains ($intended, '/cashier')) {return 'cashier';}

        $user = CoreAuthService::getUser ();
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