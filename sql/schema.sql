-- Schema definition for NanoRADF SQLite database
-- This file is tracked in git. The .sqlite file is NOT tracked.

PRAGMA foreign_keys = ON;

-- Settings table (replaces static data in SettingsModel)
CREATE TABLE IF NOT EXISTS settings (
    key TEXT PRIMARY KEY,
    value TEXT NOT NULL,
    type TEXT NOT NULL DEFAULT 'string',
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Sample seed data
INSERT OR IGNORE INTO settings (key, value, type) VALUES
    ('site_name', 'NanoRADF', 'string'),
    ('site_version', '0.0.1', 'string'),
    ('environment', 'development', 'string'),
    ('maintenance_mode', 'false', 'boolean');