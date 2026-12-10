<?php declare (strict_types=1);

namespace App\Controllers;

use System\Controllers\PrivateController;
use System\Kernel\Session;
use System\Services\AuthService;
use System\Services\CSRFService;
use App\Services\PinAuthService;

class CashierController extends PrivateController
{
    /**
     * Current action name (set by Router before dispatch).
     *
     * @var string
     */
    public string $action = '';

    public function index(): array
    {
        return $this->view ('cashier.index', [
            'title' => 'Cashier Page',
        ]);
    }

    public function login(): array
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $error  = null;
        $intended = PinAuthService::getIntendedUrl () ?? '/cashier';

        if ($method === 'POST')
        {
            // Rate limit check FIRST — before any input processing
            if (PinAuthService::checkRateLimit ())
            {
                $error = 'Terlalu banyak percobaan, coba lagi 15 menit';
            }

            // Only process PIN if not rate limited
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
                    if (PinAuthService::verify ($pin, 'cashier'))
                    {
                        // Login success
                        AuthService::setTokens ('cashier-access-' . bin2hex (random_bytes (16)), 'cashier-refresh-' . bin2hex (random_bytes (16)), 3600, ['role' => 'cashier']);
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

        // Store intended URL if coming from a protected page
        if ($method === 'GET' && !PinAuthService::getIntendedUrl ())
        {
            $referer = $_SERVER['HTTP_REFERER'] ?? '';
            if ($referer !== '' && str_contains ($referer, '/cashier') && !str_contains ($referer, '/login'))
            {
                PinAuthService::setIntendedUrl ($referer);
            }
        }

        return $this->view ('layouts.login', [
            'title'  => 'Masuk sebagai Cashier',
            'error'  => $error,
            'action' => '/cashier/login',
            'role'   => 'cashier',
        ]);
    }

    public function authorize (): bool
    {
        // Allow login action without authentication
        if ($this->action === 'login')
        {
            return true;
        }

        return parent::authorize ();
    }

    /** Where unauthenticated requests are redirected. App-controlled. */
    private const LOGIN_URL = '/cashier/login';
    private const INTENDED_URL = '/cashier';

    public function authorizeResponse (): ?array
    {
        PinAuthService::setIntendedUrl (self::INTENDED_URL);
        return ['status' => 302, 'body' => '', 'headers' => ['Location: ' . self::LOGIN_URL]];
    }

    /**
     * Build a redirect response.
     *
     * @param  string $url
     * @return array{status:int, body:string, headers:list<string>}
     */
    private function redirect (string $url): array
    {
        return ['status' => 302, 'body' => '', 'headers' => ['Location: ' . $url]];
    }
}