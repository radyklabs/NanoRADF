<?php declare (strict_types=1);

/**
 * Materials model — raw material catalog with stock levels + unit cost.
 * --
 * One table, two pages: stock (inventory status) and materials (catalog +
 * cost). Same pattern as OrderModel/MenuItemModel.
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

final class MaterialModel
{
    private Database $db;

    public function __construct ()
    {
        $this->db = new Database();
        $this->ensureSchema ();
        $this->seed ();
    }

    /**
     * Ensure the materials table exists.
     *
     * @return void
     */
    private function ensureSchema (): void
    {
        $this->db->execute ("
            CREATE TABLE IF NOT EXISTS materials (
                id           INTEGER PRIMARY KEY AUTOINCREMENT,
                name         TEXT NOT NULL UNIQUE,
                category     TEXT NOT NULL DEFAULT 'biji',
                unit         TEXT NOT NULL DEFAULT 'g',
                stock_qty    REAL NOT NULL DEFAULT 0,
                min_qty      REAL NOT NULL DEFAULT 0,
                cost_per_unit INTEGER NOT NULL DEFAULT 0
            )
        ");
    }

    /**
     * Seed demo materials (idempotent via name uniqueness).
     * ponytail: fixed demo list + static stock levels; real inventory comes
     * from POS consumption when the cashier flow writes movements.
     *
     * @return void
     */
    private function seed (): void
    {
        if ($this->db->fetchOne ('SELECT 1 FROM materials LIMIT 1'))
        {return;}

        $items = [
            // name, category, unit, stock, min, cost/unit (Rp for g; Rp for ml)
            ['Biji Kopi Light', 'biji', 'g', 1200, 1000, 900],
            ['Biji Kopi Dark', 'biji', 'g', 450, 800, 950],
            ['Susu Sapi', 'susu', 'ml', 3500, 2000, 95],
            ['Susu Oat', 'susu', 'ml', 400, 1500, 140],
            ['Gula Aren', 'gula', 'g', 900, 500, 80],
            ['Gula Pasir', 'gula', 'g', 1500, 500, 15],
            ['Sirup Vanili', 'topping', 'ml', 600, 300, 120],
            ['Es Batu', 'lain', 'pcs', 0, 100, 30],
            ['Gelas 12oz', 'kemasan', 'pcs', 220, 100, 650],
            ['Cup Kraft 8oz', 'kemasan', 'pcs', 80, 200, 450],
        ];

        $stmt = $this->db->pdo ()->prepare (
            'INSERT INTO materials (name, category, unit, stock_qty, min_qty, cost_per_unit)
             VALUES (?, ?, ?, ?, ?, ?)'
        );

        foreach ($items as $row)
        {
            $stmt->execute ($row);
        }
    }

    /**
     * All materials, oldest name first.
     *
     * @return list<array<string, mixed>>
     */
    public function all (): array
    {
        return $this->db->fetchAll ('SELECT * FROM materials ORDER BY category, name');
    }

    /**
     * Count of materials grouped by category.
     *
     * @return array<string, int>
     */
    public function countByCategory (): array
    {
        $rows = $this->db->fetchAll (
            'SELECT category, COUNT (*) AS n FROM materials GROUP BY category'
        );

        return array_column ($rows, 'n', 'category');
    }

    /**
     * Insert a new material.
     *
     * @param string $name
     * @param string $category
     * @param string $unit
     * @param float  $stockQty
     * @param float  $minQty
     * @param int    $costPerUnit
     * @return void
     */
    public function create (string $name, string $category, string $unit, float $stockQty, float $minQty, int $costPerUnit): void
    {
        $this->db->execute (
            'INSERT INTO materials (name, category, unit, stock_qty, min_qty, cost_per_unit)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$name, $category, $unit, $stockQty, $minQty, $costPerUnit]
        );
    }
}
