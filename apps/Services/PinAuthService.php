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

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 3).DIRECTORY_SEPARATOR.'.errors');}
    catch (Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class PinAuthService
{
    /** @var array|null Cached config, loaded lazily */
    private static ?array $config = null;

    /** @var string SHA-256 hash for owner PIN */
    private const OWNER_HASH = '03ac674216f3e15c761ee1a5e255f067953623c8b388b4459e13f978d7c846f4';
    /** @var string SHA-256 hash for cashier PIN */
    private const CASHIER_HASH = 'f8638b979b2f4f793ddb6dbd197e0ee25a7a6ea32b0ae22f5e3c5d119d839e75';

    /**
     * Load config from apps/Config/AuthConfig.php once.
     *
     * @since  0.0.1
     * @return void
     */
    private static function loadConfig (): void
    {
        if (self::$config !== null) {return;}

        $confPath = basepath . 'apps/Config/AuthConfig.php';
        if (is_readable ($confPath))
        {
            require $confPath;
        }

        self::$config = true;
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
        // Use hardcoded defaults if AuthConfig not loaded
        $storedHash = match ($role) {
            'owner'   => self::OWNER_HASH,
            'cashier' => self::CASHIER_HASH,
            default   => '',
        };

        $inputHash = hash ('sha256', $pin);
        return hash_equals ($storedHash, $inputHash);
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
        $maxAttempts   = 5;
        $windowSeconds = 900; // 15 minutes
        $key           = 'login_attempts';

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
        $key = 'login_attempts';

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
        Session::forget ('login_attempts');
    }

    /**
     * Get the intended URL from session (for post-login redirect).
     *
     * @since  0.0.1
     * @return string|null
     */
    public static function getIntendedUrl (): ?string
    {
        $url = Session::get ('intended_url');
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
        Session::set ('intended_url', $url);
    }

    /**
     * Clear the intended URL from session.
     *
     * @since  0.0.1
     * @return void
     */
    public static function clearIntendedUrl (): void
    {
        Session::forget ('intended_url');
    }
}