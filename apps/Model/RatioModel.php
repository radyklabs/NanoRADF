<?php declare (strict_types=1);

/**
 * Ratio lines model — drink recipes (ingredient quantities per drink).
 * --
 * One table drives the 4 ratio pages, the matrix page, and the simulator.
 * HPP per drink = Σ(qty × cost_per_unit) ÷ yield.
 *
 * @package     NanoRADF
 * @author      RADLabs Development Team
 * @copyright   Radlabs Studio (c) 1986 - 2026
 * @since       0.0.1
 */

namespace App\Model;

use App\Support\Database;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 2).DIRECTORY_SEPARATOR.'.errors');}
    catch (\Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class RatioModel
{
    private Database $db;

    public function __construct ()
    {
        $this->db = new Database();
        $this->ensureSchema ();
        $this->seed ();
    }

    /**
     * Ensure the ratio_lines table exists.
     *
     * @return void
     */
    private function ensureSchema (): void
    {
        $this->db->execute ("
            CREATE TABLE IF NOT EXISTS ratio_lines (
                id          INTEGER PRIMARY KEY AUTOINCREMENT,
                drink       TEXT NOT NULL,
                ingredient  TEXT NOT NULL,
                qty         REAL NOT NULL DEFAULT 0,
                unit        TEXT NOT NULL DEFAULT 'g',
                yield       REAL NOT NULL DEFAULT 0.9,
                UNIQUE (drink, ingredient)
            )
        ");
    }

    /**
     * Seed demo recipes (idempotent via drink+ingredient uniqueness).
     * ponytail: fixed demo recipes stand in for a recipe editor; replace
     * when the ratio form writes real rows.
     *
     * @return void
     */
    private function seed (): void
    {
        if ($this->db->fetchOne ('SELECT 1 FROM ratio_lines LIMIT 1'))
        {return;}

        $recipes = [
            // drink, ingredient, qty, unit, yield
            ['espresso', 'Biji Kopi Dark', 18, 'g', 0.9],
            ['espresso', 'Air', 36, 'ml', 0.9],
            ['pour', 'Biji Kopi Light', 15, 'g', 0.9],
            ['pour', 'Air', 250, 'ml', 0.9],
            ['longblack', 'Biji Kopi Dark', 18, 'g', 0.9],
            ['longblack', 'Air', 180, 'ml', 0.9],
            ['coldbrew', 'Biji Kopi Light', 60, 'g', 0.9],
            ['coldbrew', 'Air', 500, 'ml', 0.9],
            ['coldbrew', 'Es Batu', 2, 'pcs', 0.9],
        ];

        $stmt = $this->db->pdo ()->prepare (
            'INSERT INTO ratio_lines (drink, ingredient, qty, unit, yield) VALUES (?, ?, ?, ?, ?)'
        );

        foreach ($recipes as $row)
        {
            $stmt->execute ($row);
        }
    }

    /**
     * Recipe lines for one drink.
     *
     * @param string $drink
     * @return list<array<string, mixed>>
     */
    public function forDrink (string $drink): array
    {
        return $this->db->fetchAll (
            'SELECT * FROM ratio_lines WHERE drink = ? ORDER BY ingredient',
            [$drink]
        );
    }

    /**
     * All recipe lines, grouped by drink.
     *
     * @return list<array<string, mixed>>
     */
    public function all (): array
    {
        return $this->db->fetchAll ('SELECT * FROM ratio_lines ORDER BY drink, ingredient');
    }
}
