<?php declare (strict_types=1);

/**
 * POS orders model — reads/writes the SQLite orders table.
 * --
 * Follows the SettingsModel pattern: model owns its schema (CREATE IF NOT
 * EXISTS) and seeds demo data once so the dashboard has real numbers.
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

final class OrderModel
{
    private Database $db;

    public function __construct ()
    {
        $this->db = new Database();
        $this->ensureSchema();
        $this->seed ();
    }

    /**
     * Ensure the orders table exists.
     *
     * @return void
     */
    private function ensureSchema (): void
    {
        $this->db->execute ("
            CREATE TABLE IF NOT EXISTS orders (
                id            INTEGER PRIMARY KEY AUTOINCREMENT,
                code          TEXT NOT NULL UNIQUE,
                channel       TEXT NOT NULL DEFAULT 'walkin',
                items         TEXT NOT NULL,
                subtotal      INTEGER NOT NULL DEFAULT 0,
                total         INTEGER NOT NULL DEFAULT 0,
                status        TEXT NOT NULL DEFAULT 'paid',
                created_at    TEXT NOT NULL DEFAULT (datetime('now'))
            )
        ");
    }

    /**
     * Seed demo orders on first run only (idempotent via code uniqueness).
     * ponytail: demo seed keeps the dashboard real without a POS backend;
     * delete when orders come from the cashier flow.
     *
     * @return void
     */
    private function seed (): void
    {
        if ($this->db->fetchOne ('SELECT 1 FROM orders LIMIT 1'))
        {return;}

        $now = new \DateTimeImmutable ('now');
        $items = [
            ['Espresso 2x2'], ['Latte Oat'], ['Cold Brew Tonic'], ['Pour Over'],
            ['Long Black'], ['Kopi Susu Gula Aren'],
        ];
        $prices = [22000, 35000, 38000, 30000, 25000, 32000];
        $channels = ['walkin', 'grab', 'gofood'];
        $seq = 1;

        $stmt = $this->db->pdo ()->prepare (
            'INSERT INTO orders (code, channel, items, subtotal, total, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        $this->db->beginTransaction ();

        try
        {
            for ($day = 6; $day >= 0; $day--)
            {
                $date = $now->modify (sprintf ('-%d days', $day))->setTime (
                    $day === 0 ? 7 : 9,
                    0,
                    0
                );

                $count = ($day === 0) ? 3 : rand (4, 9);

                for ($i = 0; $i < $count; $i++)
                {
                    $n = rand (1, 3);
                    $subtotal = 0;
                    $itemLines = [];

                    for ($k = 0; $k < $n; $k++)
                    {
                        $idx = array_rand ($prices);
                        $qty = rand (1, 2);
                        $line = $prices[$idx] * $qty;
                        $subtotal += $line;
                        $itemLines[] = ['name' => $items[$idx][0], 'qty' => $qty, 'price' => $prices[$idx]];
                    }

                    $stamp = (clone $date)->modify (sprintf ('+%d hours', $i));

                    $stmt->execute ([
                        sprintf ('ORD-%s-%03d', $date->format ('Ymd'), $seq++),
                        $channels[array_rand ($channels)],
                        json_encode ($itemLines),
                        $subtotal,
                        $subtotal, // no service/tax split in the demo — ponytail
                        'paid',
                        $stamp->format ('Y-m-d H:i:s'),
                    ]);
                }
            }

            $this->db->commit ();
        }

        catch (\Throwable $e)
        {
            $this->db->rollBack ();
            throw $e;
        }
    }

    /**
     * Latest orders, newest first.
     *
     * @param int $limit
     * @return array
     */
    public function latest (int $limit = 10): array
    {
        $rows = $this->db->fetchAll (
            'SELECT * FROM orders ORDER BY created_at DESC, id DESC LIMIT ?',
            [(int) $limit]
        );

        return $this->hydrate ($rows);
    }

    /**
     * Daily totals for the trailing N days (oldest first), for charts.
     *
     * @param int $days
     * @return list<array{date:string, orders:int, revenue:int}>
     */
    public function daily (int $days = 7): array
    {
        // Cutoff computed in PHP (server local tz, matching the seed) so the
        // DB never mixes UTC datetime() with local-stored timestamps.
        $rows = $this->db->fetchAll (
            'SELECT date (created_at) AS day, COUNT (*) AS orders, SUM (total) AS revenue
             FROM orders
             WHERE created_at >= ?
             GROUP BY day
             ORDER BY day',
            [(new \DateTimeImmutable (sprintf ('-%d days', (int) $days)))->format ('Y-m-d H:i:s')]
        );

        return $rows;
    }

    /**
     * Revenue + order count for calendar today.
     *
     * @return array{orders:int, revenue:int, aov:int}
     */
    public function today (): array
    {
        $today = (new \DateTimeImmutable ())->format ('Y-m-d');
        $row = $this->db->fetchOne (
            'SELECT COUNT (*) AS orders, COALESCE (SUM (total), 0) AS revenue
             FROM orders
             WHERE date (created_at) = ?',
            [$today]
        );

        $orders  = (int) ($row['orders'] ?? 0);
        $revenue = (int) ($row['revenue'] ?? 0);

        return [
            'orders'  => $orders,
            'revenue' => $revenue,
            'aov'     => $orders > 0 ? intdiv ($revenue, $orders) : 0,
        ];
    }

    /**
     * Orders inside the trailing N-day window, newest first.
     *
     * @param int $days
     * @return array
     */
    public function inRange (int $days = 7): array
    {
        $rows = $this->db->fetchAll (
            'SELECT * FROM orders WHERE created_at >= ?
             ORDER BY created_at DESC, id DESC',
            [$this->cutoff ($days)]
        );

        return $this->hydrate ($rows);
    }

    /**
     * Order count + revenue for the trailing N-day window.
     *
     * @param int $days
     * @return array{orders:int, revenue:int, aov:int}
     */
    public function rangeStats (int $days = 7): array
    {
        $row = $this->db->fetchOne (
            'SELECT COUNT (*) AS orders, COALESCE (SUM (total), 0) AS revenue
             FROM orders WHERE created_at >= ?',
            [$this->cutoff ($days)]
        );

        $orders  = (int) ($row['orders'] ?? 0);
        $revenue = (int) ($row['revenue'] ?? 0);

        return [
            'orders'  => $orders,
            'revenue' => $revenue,
            'aov'     => $orders > 0 ? intdiv ($revenue, $orders) : 0,
        ];
    }

    /**
     * Window start as a PHP-computed timestamp (matches local-time storage).
     *
     * @param int $days
     * @return string
     */
    private function cutoff (int $days): string
    {
        return (new \DateTimeImmutable (sprintf ('-%d days', (int) $days)))->format ('Y-m-d 00:00:00');
    }

    /**
     * Most-sold items over the recent order window, name → qty.
     *
     * @param int $limit
     * @return list<array{name:string, qty:int}>
     */
    public function topItems (int $limit = 5): array
    {
        // ponytail: scans the last $limit*20 orders, not the whole table;
        // add a GROUP BY over order_items once real POS writes exist.
        $rows = $this->latest ($limit * 20);

        $qty = [];

        foreach ($rows as $order)
        {
            foreach ($order['itemList'] as $line)
            {
                $name = $line['name'];
                $qty[$name] = ($qty[$name] ?? 0) + (int) $line['qty'];
            }
        }

        arsort ($qty);

        return array_slice (
            array_map (fn ($n, $q) => ['name' => $n, 'qty' => $q], array_keys ($qty), $qty),
            0,
            $limit
        );
    }

    /**
     * Decode item JSON + prettify timestamps.
     *
     * @param  list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function hydrate (array $rows): array
    {
        foreach ($rows as &$row)
        {
            $row['itemList'] = json_decode ((string) ($row['items'] ?? '[]'), true, 512, JSON_THROW_ON_ERROR);
            $row['date']     = date ('d M H:i', strtotime ((string) $row['created_at']));
        }

        return $rows;
    }
}
