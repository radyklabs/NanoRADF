<?php declare (strict_types=1);

/**
 * Menu items model — the owner's product list with price + HPP.
 * --
 * Same pattern as OrderModel: owns its schema, seeds demo data once.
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

final class MenuItemModel
{
    private Database $db;

    public function __construct ()
    {
        $this->db = new Database();
        $this->ensureSchema();
        $this->seed ();
    }

    /**
     * Ensure the menu_items table exists.
     *
     * @return void
     */
    private function ensureSchema (): void
    {
        $this->db->execute ("
            CREATE TABLE IF NOT EXISTS menu_items (
                id        INTEGER PRIMARY KEY AUTOINCREMENT,
                name      TEXT NOT NULL UNIQUE,
                category  TEXT NOT NULL DEFAULT 'coffee',
                price     INTEGER NOT NULL DEFAULT 0,
                hpp       INTEGER NOT NULL DEFAULT 0
            )
        ");
    }

    /**
     * Seed demo menu (idempotent via name uniqueness).
     * ponytail: fixed demo list stands in for menu CRUD; replace when the
     * menu-edit form writes real rows.
     *
     * @return void
     */
    private function seed (): void
    {
        if ($this->db->fetchOne ('SELECT 1 FROM menu_items LIMIT 1'))
        {return;}

        $items = [
            ['Espresso 2x2', 'coffee', 22000, 6000],
            ['Long Black', 'coffee', 25000, 6500],
            ['Latte Oat', 'coffee', 35000, 11000],
            ['Pour Over', 'specialty', 30000, 7000],
            ['Cold Brew Tonic', 'cold', 38000, 12000],
            ['Kopi Susu Gula Aren', 'indonesia', 32000, 9000],
        ];

        $stmt = $this->db->pdo ()->prepare (
            'INSERT INTO menu_items (name, category, price, hpp) VALUES (?, ?, ?, ?)'
        );

        foreach ($items as [$name, $cat, $price, $hpp])
        {
            $stmt->execute ([$name, $cat, $price, $hpp]);
        }
    }

    /**
     * All menu items with derived margin fields.
     *
     * @return list<array{name:string, category:string, price:int, hpp:int, margin:int, margin_pct:float}>
     */
    public function all (): array
    {
        $rows = $this->db->fetchAll ('SELECT * FROM menu_items ORDER BY category, name');

        foreach ($rows as &$row)
        {
            $row['margin']     = $row['price'] - $row['hpp'];
            $row['margin_pct'] = $row['price'] > 0
                ? round (($row['margin'] / $row['price']) * 100, 1)
                : 0.0;
        }

        return $rows;
    }

    /**
     * Count of items grouped by category.
     *
     * @return array<string, int>
     */
    public function countByCategory (): array
    {
        $rows = $this->db->fetchAll (
            'SELECT category, COUNT (*) AS n FROM menu_items GROUP BY category'
        );

        return array_column ($rows, 'n', 'category');
    }

    /**
     * One item by id, or null.
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function find (int $id): ?array
    {
        $row = $this->db->fetchOne ('SELECT * FROM menu_items WHERE id = ?', [$id]);

        return $row ?: null;
    }

    /**
     * Update price/HPP/category of an item.
     *
     * @param int    $id
     * @param int    $price
     * @param int    $hpp
     * @param string $category
     * @return void
     */
    public function update (int $id, int $price, int $hpp, string $category): void
    {
        $this->db->execute (
            'UPDATE menu_items SET price = ?, hpp = ?, category = ? WHERE id = ?',
            [$price, $hpp, $category, $id]
        );
    }
}
