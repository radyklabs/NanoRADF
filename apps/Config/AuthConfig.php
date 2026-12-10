<?php declare (strict_types=1);

/**
 * Authentication configuration — PIN hashes and rate limit settings.
 * --
 * PINs are stored as SHA-256 hashes. Verification uses constant-time
 * hash_equals() to prevent timing attacks. No salt needed for single-hash
 * local verify (the hash IS the stored secret).
 *
 * @package     NanoRADF
 * @author      RADLabs Development Team
 * @copyright   Radlabs Studio (c) 1986 - 2026
 * @since       0.0.1
 */

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 3).DIRECTORY_SEPARATOR.'.errors');}
    catch (Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

return [
    'pin' => [
        // Default PINs: owner=1234, cashier=5678
        // Generate with: hash('sha256', '1234')
        'owner'   => '03ac674216f3e15c761ee1a5e255f067953623c8b388b4459e13f978d7c846f4',
        'cashier' => 'f8638b979b2f4f793ddb6dbd197e0ee25a7a6ea32b0ae22f5e3c5d119d839e75',
        'min_length' => 4,
        'max_length' => 6,
        'pattern'    => '^[0-9]{4,6}$',
    ],
    'rate_limit' => [
        'max_attempts'   => 5,
        'window_seconds' => 900, // 15 minutes
    ],
    'session_keys' => [
        'attempts'     => 'login_attempts',
        'intended_url' => 'intended_url',
    ],
];