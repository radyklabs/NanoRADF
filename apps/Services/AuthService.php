<?php declare (strict_types=1);

/**
 * PIN authentication service — local hash verification with rate limiting.
 * --
 * Verifies 4-6 digit PINs against SHA-256 hashes stored in apps/Config/AuthConfig.php.
 * Implements session-based rate limiting (5 attempts / 15 min window).
 * No external dependencies — self-contained for frontend framework.
 *
 * @package     NanoRADF
 * @author      RADLabs Development Team
 * @copyright   Radlabs Studio (c) 1986 - 2026
 * @since       0.0.1
 */

namespace App\Services;

use System\Kernel\Session;
use Throwable;
use function System\interlace;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 3).DIRECTORY_SEPARATOR.'.errors');}
    catch (Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class AuthService
{
    /** @var array|null Cached config */
    private static ?array $config = null;

    /**
     * Load config from apps/Config/AuthConfig.php once.
     *
     * @since  0.0.1
     * @return array
     */
    private static function config (): array
    {
        if (self::$config !== null) {return self::$config;}

        $confPath = interlace (basepath, 'apps', 'Config', 'AuthConfig.php');
        self::$config = is_readable ($confPath) ? require $confPath : [];
        return self::$config;
    }

    /**
     * Verify a PIN against the stored hash for the given role.
     *
     * @since  0.0.1
     * @param  string $pin   Raw PIN input (4-6 digits).
     * @param  string $role  Role key: 'owner' or 'cashier'.
     * @return bool
     */
    public static function verify (string $pin, string $role): bool
    {
        $storedHash = self::config ()['pin'][$role] ?? '';
        if ($storedHash === '') {return false;}

        return hash_equals ($storedHash, hash ('sha256', $pin));
    }

    /**
     * Check if the current session is rate limited.
     *
     * Prunes attempts older than the configured window, then checks
     * if remaining attempts >= max_attempts.
     *
     * @since  0.0.1
     * @return bool  True if rate limited (blocked), false if allowed.
     */
    public static function checkRateLimit (): bool
    {
        $config        = self::config ();
        $maxAttempts   = (int) ($config['rate_limit']['max_attempts'] ?? 5);
        $windowSeconds = (int) ($config['rate_limit']['window_seconds'] ?? 900);
        $key           = $config['session_keys']['attempts'] ?? 'login_attempts';

        $attempts = Session::get ($key, []);
        if (!is_array ($attempts)) {$attempts = [];}

        $now = time ();
        $attempts = array_filter ($attempts, static fn (int $ts): bool => $now - $ts < $windowSeconds);

        return count ($attempts) >= $maxAttempts;
    }

    /**
     * Record a failed login attempt in the session.
     *
     * @since  0.0.1
     * @return void
     */
    public static function recordAttempt (): void
    {
        $config = self::config ();
        $key    = $config['session_keys']['attempts'] ?? 'login_attempts';

        $attempts = Session::get ($key, []);
        if (!is_array ($attempts)) {$attempts = [];}

        $attempts[] = time ();
        Session::set ($key, $attempts);
    }

    /**
     * Clear all recorded login attempts for the current session.
     *
     * @since  0.0.1
     * @return void
     */
    public static function clearAttempts (): void
    {
        $config = self::config ();
        Session::forget ($config['session_keys']['attempts'] ?? 'login_attempts');
    }

    /**
     * Get the intended URL from session (for post-login redirect).
     *
     * @since  0.0.1
     * @return string|null
     */
    public static function getIntendedUrl (): ?string
    {
        $config = self::config ();
        $key    = $config['session_keys']['intended_url'] ?? 'intended_url';
        $url    = Session::get ($key);
        return is_string ($url) && $url !== '' ? $url : null;
    }

    /**
     * Set the intended URL in session.
     *
     * @since  0.0.1
     * @param  string $url
     * @return void
     */
    public static function setIntendedUrl (string $url): void
    {
        $config = self::config ();
        Session::set ($config['session_keys']['intended_url'] ?? 'intended_url', $url);
    }

    /**
     * Clear the intended URL from session.
     *
     * @since  0.0.1
     * @return void
     */
    public static function clearIntendedUrl (): void
    {
        $config = self::config ();
        Session::forget ($config['session_keys']['intended_url'] ?? 'intended_url');
    }
}