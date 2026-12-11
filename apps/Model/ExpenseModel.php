<?php declare (strict_types=1);

/**
 * Expenses model — operational cost entries (rent, utilities, payroll…).
 * --
 * Same pattern as OrderModel/MenuItemModel: owns its schema, seeds demo
 * data once so the expenses page has real numbers.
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

final class ExpenseModel
{
    private Database $db;

    public function __construct ()
    {
        $this->db = new Database();
        $this->ensureSchema ();
        $this->seed ();
    }

    /**
     * Ensure the expenses table exists.
     *
     * @return void
     */
    private function ensureSchema (): void
    {
        $this->db->execute ("
            CREATE TABLE IF NOT EXISTS expenses (
                id        INTEGER PRIMARY KEY AUTOINCREMENT,
                name      TEXT NOT NULL,
                category  TEXT NOT NULL DEFAULT 'lainnya',
                amount    INTEGER NOT NULL DEFAULT 0,
                month     TEXT NOT NULL DEFAULT (strftime('%Y-%m', 'now')),
                created_at TEXT NOT NULL DEFAULT (datetime('now'))
            )
        ");
    }

    /**
     * Seed demo expenses for the current month (idempotent per name+month).
     * ponytail: fixed demo list stands in for the expenses form; replace
     * when the POST endpoint writes real rows.
     *
     * @return void
     */
    private function seed (): void
    {
        $month = (new \DateTimeImmutable ())->format ('Y-m');

        $existing = $this->db->fetchOne (
            'SELECT COUNT (*) AS n FROM expenses WHERE month = ?',
            [$month]
        );

        if ((int) ($existing['n'] ?? 0) > 0)
        {return;}

        $items = [
            ['Sewa Tempat', 'operasional', 3500000],
            ['Listrik', 'utilitas', 450000],
            ['Air', 'utilitas', 150000],
            ['Gaji Barista (3)', 'tenaga kerja', 4500000],
            ['Gaji Kasir', 'tenaga kerja', 2000000],
            ['Beban Ojol (komisi)', 'platform', 600000],
            ['Cleaning Service', 'operasional', 500000],
            ['Izin & Pajak Operasional', 'administrasi', 350000],
        ];

        $stmt = $this->db->pdo ()->prepare (
            'INSERT INTO expenses (name, category, amount, month) VALUES (?, ?, ?, ?)'
        );

        foreach ($items as [$name, $cat, $amount])
        {
            $stmt->execute ([$name, $cat, $amount, $month]);
        }
    }

    /**
     * All expenses for the current month.
     *
     * @return list<array{name:string, category:string, amount:int}>
     */
    public function currentMonth (): array
    {
        $month = (new \DateTimeImmutable ())->format ('Y-m');

        return $this->db->fetchAll (
            'SELECT name, category, amount FROM expenses
             WHERE month = ?
             ORDER BY category, name',
            [$month]
        );
    }

    /**
     * Totals grouped by category for the current month.
     *
     * @return list<array{category:string, total:int}>
     */
    public function totalsByCategory (): array
    {
        $month = (new \DateTimeImmutable ())->format ('Y-m');

        return $this->db->fetchAll (
            'SELECT category, SUM (amount) AS total
             FROM expenses
             WHERE month = ?
             GROUP BY category
             ORDER BY total DESC',
            [$month]
        );
    }
}
