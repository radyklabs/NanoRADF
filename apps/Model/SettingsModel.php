<?php declare (strict_types=1);

/**
 * Application-wide site settings model — reads from SQLite database.
 * Replaces static config with database-backed settings.
 *
 * @package     NanoRADF
 * @author      RADLabs Development Team
 * @copyright   Radlabs Studio (c) 1986 - 2026
 * @since       0.0.1
 */

namespace App\Model;

use App\Support\Database;
use Throwable;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 2).DIRECTORY_SEPARATOR.'.errors');}
    catch (Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class SettingsModel
{
    private Database $db;

    public function __construct ()
    {
        $this->db = new Database();
        $this->ensureSchema();
    }

    /**
     * Ensure settings table exists.
     *
     * @return void
     */
    private function ensureSchema (): void
    {
        $this->db->execute ("
            CREATE TABLE IF NOT EXISTS settings (
                key TEXT PRIMARY KEY,
                value TEXT NOT NULL,
                type TEXT NOT NULL DEFAULT 'string',
                updated_at TEXT NOT NULL DEFAULT (datetime('now'))
            )
        ");
    }

    /**
     * Get site-wide settings for templates.
     *
     * @return array<string, mixed>
     */
    public function getSettings (): array
    {
        $rows = $this->db->fetchAll ('SELECT key, value, type FROM settings');
        $settings = [];

        foreach ($rows as $row) {
            $key = $row['key'];
            $value = $row['value'];
            $type = $row['type'] ?? 'string';

            $settings[$key] = match ($type) {
                'boolean' => filter_var ($value, FILTER_VALIDATE_BOOLEAN),
                'integer' => (int) $value,
                'float'   => (float) $value,
                default   => $value,
            };
        }

        // Fallback defaults if DB is empty
        $defaults = [
            'site_name'        => 'NanoRADF',
            'site_version'     => '0.0.1',
            'environment'      => \System\genv('app.env', 'development'),
            'maintenance_mode' => false,
            'contact_email'    => 'hello@nanoradf.local',
            'social_links'     => [
                'github'  => 'https://github.com/radyklabs/NanoRADF',
                'twitter' => 'https://twitter.com/nanoradf',
            ],
        ];

        return $defaults + $settings;
    }

    /**
     * Check if maintenance mode is active.
     *
     * @return bool
     */
    public function isMaintenanceMode (): bool
    {
        return $this->getSettings()['maintenance_mode'] ?? false;
    }

    /**
     * Get a single setting by key.
     *
     * @param string $key
     * @return mixed
     */
    public function get (string $key): mixed
    {
        $row = $this->db->fetchOne ('SELECT value, type FROM settings WHERE key = ?', [$key]);
        if (!$row) {return null;}

        return match ($row['type']) {
            'boolean' => filter_var ($row['value'], FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $row['value'],
            'float'   => (float) $row['value'],
            default   => $row['value'],
        };
    }

    /**
     * Set a setting value.
     *
     * @param string $key
     * @param mixed $value
     * @return void
     */
    public function set (string $key, mixed $value): void
    {
        $type = match (true) {
            is_bool ($value)   => 'boolean',
            is_int ($value)    => 'integer',
            is_float ($value)  => 'float',
            default            => 'string',
        };

        $this->db->execute (
            'INSERT OR REPLACE INTO settings (key, value, type, updated_at) VALUES (?, ?, ?, datetime(\'now\'))',
            [$key, (string) $value, $type]
        );
    }
}