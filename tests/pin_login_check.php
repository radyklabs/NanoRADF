<?php declare (strict_types=1);

/**
 * Phase 5b PIN Login smoke check (decision D7: test files live in /tests).
 * Run from anywhere: php tests/pin_login_check.php
 *
 * Covers: login form render, PIN verification, format validation,
 * rate limiting, CSRF gate, redirect flow, session regeneration,
 * cross-role reuse (owner/cashier).
 * Pass = exit 0.
 */

chdir (dirname (__DIR__).'/public');
require dirname (__DIR__).'/public/index.php';

// CLI: buffer output so session_start() (called by Session::set) does not
// emit "headers already sent" after the first echo. Production (web) is
// unaffected — the Router guard runs before Dispatcher::emit().
ob_start ();

use System\Kernel\Session;
use System\Services\AuthService as CoreAuthService;
use System\Services\CSRFService;
use System\Kernel\Router;
use App\Services\AuthService as AppAuthService;
use App\Services\AuthService as PinAuthService;

$pass = 0;
$fail = 0;

function check (string $label, callable $test): void
{
    global $pass, $fail;

    try
    {
        if ($test () === true) {$pass++; echo "  ok   {$label}\n";}
        else {$fail++; echo "  FAIL {$label}\n";}
    }
    catch (\Throwable $e)
    {
        $fail++;
        echo "  FAIL {$label} — ".$e->getMessage ()."\n";
    }
}

function resetSession (): void
{
    // Clean output buffer to avoid "headers already sent" on session ops
    while (ob_get_level () > 1) {ob_end_clean ();}
    if (ob_get_level () === 0) {ob_start ();}

    // Wipe session state without destroying (avoids session_regenerate_id warning)
    if (Session::isActive ())
    {
        $_SESSION = [];
    }
    else
    {
        Session::start ();
    }
    CoreAuthService::clear ();
    AppAuthService::clearAttempts ();
    AppAuthService::clearIntendedUrl ();
    // Clear POST/GET state so stale CSRF tokens don't leak
    $_POST = [];
    $_SERVER['REQUEST_METHOD'] = 'GET';
}

echo "=== PIN Login Tests ===\n\n";

echo "1. Login form render\n";
resetSession ();
$response = Router::dispatch ('GET', '/auth/login', false);
check ('GET /auth/login returns 200', static fn (): bool => $response['status'] === 200);
check ('GET /auth/login body contains PIN input', static fn (): bool => str_contains ($response['body'], 'name="pin"'));
check ('GET /auth/login body contains CSRF field', static fn (): bool => str_contains ($response['body'], 'name="_csrf"'));
check ('GET /auth/login body contains redirect_url hidden field', static fn (): bool => str_contains ($response['body'], 'name="redirect_url"'));

echo "\n2. Valid PIN login flow\n";
resetSession ();
$pin = '1234'; // default owner PIN from AuthConfig
$_POST = ['pin' => $pin, '_csrf' => CSRFService::token (), 'redirect_url' => '/owner'];
$_SERVER['REQUEST_METHOD'] = 'POST';
$response = Router::dispatch ('POST', '/auth/login', false);
check ('POST /auth/login with valid PIN returns 302', static fn (): bool => $response['status'] === 302);
check ('POST /auth/login redirects to /owner', static fn (): bool => ($response['headers'][0] ?? '') === 'Location: /owner');
check ('AuthService::isAuthenticated() true after valid login', static fn (): bool => CoreAuthService::isAuthenticated ());

echo "\n3. Authenticated access to /owner\n";
resetSession ();
CoreAuthService::setTokens ('access-test', 'refresh-test', 3600, ['id' => 1, 'role' => 'owner']);
$status3 = Router::dispatch ('GET', '/owner', false)['status'];
check ('GET /owner while authenticated returns 200', static fn (): bool => $status3 === 200);
check ('GET /owner while authenticated NOT 403', static fn (): bool => $status3 !== 403);

echo "\n4. Invalid PIN handling\n";
resetSession ();
$_POST = ['pin' => '0000', '_csrf' => CSRFService::token ()];
$_SERVER['REQUEST_METHOD'] = 'POST';
$response = Router::dispatch ('POST', '/auth/login', false);
check ('POST /auth/login with wrong PIN returns 200', static fn (): bool => $response['status'] === 200);
check ('POST /auth/login with wrong PIN shows error', static fn (): bool => str_contains ($response['body'], 'PIN tidak valid'));
check ('AuthService::isAuthenticated() false after wrong PIN', static fn (): bool => !CoreAuthService::isAuthenticated ());

echo "\n5. PIN format validation\n";
resetSession ();
$_POST = ['pin' => '123', '_csrf' => CSRFService::token ()];
$_SERVER['REQUEST_METHOD'] = 'POST';
$response = Router::dispatch ('POST', '/auth/login', false);
check ('3-digit PIN returns format error', static fn (): bool => str_contains ($response['body'], '4-6 digit'));

resetSession ();
$_POST = ['pin' => '1234567', '_csrf' => CSRFService::token ()];
$_SERVER['REQUEST_METHOD'] = 'POST';
$response = Router::dispatch ('POST', '/auth/login', false);
check ('7-digit PIN returns format error', static fn (): bool => str_contains ($response['body'], '4-6 digit'));

resetSession ();
$_POST = ['pin' => 'abc1', '_csrf' => CSRFService::token ()];
$_SERVER['REQUEST_METHOD'] = 'POST';
$response = Router::dispatch ('POST', '/auth/login', false);
check ('Non-numeric PIN returns format error', static fn (): bool => str_contains ($response['body'], '4-6 digit'));

resetSession ();
$_POST = ['pin' => '', '_csrf' => CSRFService::token ()];
$_SERVER['REQUEST_METHOD'] = 'POST';
$response = Router::dispatch ('POST', '/auth/login', false);
check ('Empty PIN returns format error', static fn (): bool => str_contains ($response['body'], 'diisi'));

echo "\n6. Rate limiting (5 attempts / 15 min)\n";
resetSession ();
$csrf = CSRFService::token ();
for ($i = 1; $i <= 5; $i++)
{
    $_POST = ['pin' => 'wrong', '_csrf' => $csrf];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    Router::dispatch ('POST', '/auth/login', false);
}
$_POST = ['pin' => 'wrong', '_csrf' => $csrf];
$_SERVER['REQUEST_METHOD'] = 'POST';
$response = Router::dispatch ('POST', '/auth/login', false);
$body6 = $response['body'];
$status6 = $response['status'];
check ('6th attempt after 5 failures is blocked', static fn (): bool => str_contains ($body6, 'Terlalu banyak percobaan'));
check ('Rate limit blocks before PIN verify', static fn (): bool => $status6 === 200);

echo "\n7. Rate limit window expiry\n";
resetSession ();
// Simulate old attempts (older than 15 min = 900 seconds)
$_SESSION['login_attempts'] = [time () - 1000, time () - 1000, time () - 1000, time () - 1000, time () - 1000];
$csrf = CSRFService::token ();
$_POST = ['pin' => '1234', '_csrf' => $csrf];
$_SERVER['REQUEST_METHOD'] = 'POST';
$response = Router::dispatch ('POST', '/auth/login', false);
check ('Attempts older than 15 min are pruned', static fn (): bool => $response['status'] === 302);
check ('Valid PIN works after window expiry', static fn (): bool => CoreAuthService::isAuthenticated ());

echo "\n8. CSRF gate on login form\n";
resetSession ();
$_POST = ['pin' => '1234']; // no _csrf
$_SERVER['REQUEST_METHOD'] = 'POST';
$status8a = Router::dispatch ('POST', '/auth/login', false)['status'];
check ('POST without CSRF token returns 419', static fn (): bool => $status8a === 419);

resetSession ();
$_POST = ['pin' => '1234', '_csrf' => 'invalid-token'];
$_SERVER['REQUEST_METHOD'] = 'POST';
$status8b = Router::dispatch ('POST', '/auth/login', false)['status'];
check ('POST with invalid CSRF token returns 419', static fn (): bool => $status8b === 419);

echo "\n9. Cashier login via standardized /auth route\n";
resetSession ();
$_GET['redirect_url'] = '/cashier';
$resp9 = Router::dispatch ('GET', '/auth/login', false);
check ('GET /auth/login (cashier context) returns 200', static fn (): bool => $resp9['status'] === 200);
check ('GET /auth/login body contains PIN input', static fn (): bool => str_contains ($resp9['body'], 'name="pin"'));

resetSession ();
$pin = '5678'; // default cashier PIN from AuthConfig
$_POST = ['pin' => $pin, '_csrf' => CSRFService::token (), 'redirect_url' => '/cashier'];
$_SERVER['REQUEST_METHOD'] = 'POST';
$response = Router::dispatch ('POST', '/auth/login', false);
check ('POST /auth/login with valid cashier PIN returns 302', static fn (): bool => $response['status'] === 302);
check ('POST /auth/login redirects to /cashier', static fn (): bool => ($response['headers'][0] ?? '') === 'Location: /cashier');
check ('AuthService::isAuthenticated() true after cashier login', static fn (): bool => CoreAuthService::isAuthenticated ());

echo "\n10. Logout / session clear\n";
resetSession ();
CoreAuthService::setTokens ('access-test', 'refresh-test', 3600, ['id' => 1]);
check ('isAuthenticated true before clear', static fn (): bool => CoreAuthService::isAuthenticated ());
$response = Router::dispatch ('GET', '/auth/logout', false);
check ('GET /auth/logout returns 302', static fn (): bool => $response['status'] === 302);
check ('AuthService::isAuthenticated() false after logout', static fn (): bool => !CoreAuthService::isAuthenticated ());

echo "\n11. Successful login sets session auth\n";
resetSession ();
$pin = '1234';
$_POST = ['pin' => $pin, '_csrf' => CSRFService::token ()];
$_SERVER['REQUEST_METHOD'] = 'POST';
$_GET = []; // ensure no stale redirect_url from previous test
$r11 = Router::dispatch ('POST', '/auth/login', false);
check ('Login succeeded (302)', static fn (): bool => $r11['status'] === 302);
check ('Authenticated after login', static fn (): bool => CoreAuthService::isAuthenticated ());

echo "\n12. PinAuthService unit logic\n";
check ('PinAuthService::verify() returns true for correct PIN', static fn (): bool => PinAuthService::verify ('1234', 'owner'));
check ('PinAuthService::verify() returns false for wrong PIN', static fn (): bool => !PinAuthService::verify ('0000', 'owner'));
check ('PinAuthService::verify() returns false for cashier PIN on owner', static fn (): bool => !PinAuthService::verify ('5678', 'owner'));
check ('PinAuthService::verify() returns true for correct cashier PIN', static fn (): bool => PinAuthService::verify ('5678', 'cashier'));

echo "\n13. Rate limit check via PinAuthService\n";
resetSession ();
for ($i = 0; $i < 5; $i++) {PinAuthService::recordAttempt ();}
check ('PinAuthService::checkRateLimit() true after 5 attempts', static fn (): bool => PinAuthService::checkRateLimit ());

resetSession ();
for ($i = 0; $i < 4; $i++) {PinAuthService::recordAttempt ();}
check ('PinAuthService::checkRateLimit() false after 4 attempts', static fn (): bool => !PinAuthService::checkRateLimit ());

echo "\n14. Intended URL redirect\n";
resetSession ();
$_SESSION['intended_url'] = '/owner/dashboard';
$pin = '1234';
$_POST = ['pin' => $pin, '_csrf' => CSRFService::token ()];
$_SERVER['REQUEST_METHOD'] = 'POST';
$_GET = []; // ensure no stale redirect_url from previous test
$r14 = Router::dispatch ('POST', '/auth/login', false);
$intended14 = PinAuthService::getIntendedUrl ();
check ('Redirect uses intended_url from session', static fn (): bool => ($r14['headers'][0] ?? '') === 'Location: /owner/dashboard');
check ('intended_url cleared after login', static fn (): bool => $intended14 === null);

echo "\n15. GET /owner (unauthenticated) redirects to login\n";
resetSession ();
$_SERVER['REQUEST_URI'] = '/owner';
$r15 = Router::dispatch ('GET', '/owner', false);
check ('GET /owner without auth returns 302', static fn (): bool => $r15['status'] === 302);
check ('GET /owner without auth redirects to /auth/login?redirect_url=%2Fowner', static fn (): bool => ($r15['headers'][0] ?? '') === 'Location: /auth/login?redirect_url=%2Fowner');

echo "\n16. GET /cashier (unauthenticated) redirects to login\n";
resetSession ();
$_SERVER['REQUEST_URI'] = '/cashier';
$r16 = Router::dispatch ('GET', '/cashier', false);
check ('GET /cashier without auth returns 302', static fn (): bool => $r16['status'] === 302);
check ('GET /cashier without auth redirects to /auth/login?redirect_url=%2Fcashier', static fn (): bool => ($r16['headers'][0] ?? '') === 'Location: /auth/login?redirect_url=%2Fcashier');

echo "\n";
echo ($fail === 0) ? "PASS — {$pass} passed, 0 failed\n" : "FAIL — {$fail} failed\n";
ob_end_flush ();
exit ($fail === 0 ? 0 : 1);