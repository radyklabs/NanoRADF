<?php declare (strict_types=1);

/**
 * Owner dashboard service — aggregates order data for the beranda page.
 * --
 * Wraps OrderModel into the shape the beranda template consumes.
 *
 * @package     NanoRADF
 * @author      RADLabs Development Team
 * @copyright   Radlabs Studio (c) 1986 - 2026
 * @since       0.0.1
 */

namespace App\Services;

use App\Model\OrderModel;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 2).DIRECTORY_SEPARATOR.'.errors');}
    catch (\Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class DashboardService extends BaseService
{
    private OrderModel $orders;

    public function __construct ()
    {
        $this->orders = new OrderModel();
    }

    /**
     * Data for the beranda page: stat cards, 7-day trend, top items, recent orders.
     *
     * @return array{stats:array{today:array, week:array, aov:int}, trend:list, topItems:list, recent:list}
     */
    public function beranda (): array
    {
        $today = $this->orders->today ();
        $trend = $this->orders->daily (7);

        $maxRev = max (array_column ($trend, 'revenue')) ?: 1;

        $trendFormatted = array_map (
            fn ($d) => [
                'day'     => $d['day'],
                'orders'  => (string) $d['orders'],
                'revenue' => $this->rupiah ($d['revenue']),
                'pct'     => round (($d['revenue'] / $maxRev) * 100),
            ],
            $trend
        );

        $recent = array_map (
            fn ($o) => [
                'code'    => $o['code'],
                'date'    => $o['date'],
                'items'   => implode (', ', array_map (fn ($i) => $i['qty'].'× '.$i['name'], $o['itemList'])),
                'total'   => $this->rupiah ($o['total']),
                'channel' => $o['channel'],
            ],
            $this->orders->latest (8)
        );

        $topItems = array_map (
            fn ($t, $i) => ['rank' => $i + 1, 'name' => $t['name'], 'qty' => (string) $t['qty']],
            $this->orders->topItems (5),
            range (0, 4)
        );

        return [
            'stats' => [
                'today_orders'  => (string) $today['orders'],
                'today_revenue' => $this->rupiah ($today['revenue']),
                'aov'           => $this->rupiah ($today['aov']),
                'week_orders'   => (string) array_sum (array_column ($trend, 'orders')),
                'week_revenue'  => $this->rupiah ((int) array_sum (array_column ($trend, 'revenue'))),
            ],
            'trend'    => $trendFormatted,
            'recent'   => $recent,
            'topItems' => $topItems,
        ];
    }

    /**
     * Data for the riwayat page: range selector, range stats, order table.
     *
     * @param int $days 7 or 30
     * @return array{range:int, ranges:list<int>, stats:array, orders:list}
     */
    public function riwayat (int $days = 7): array
    {
        $days = $days === 30 ? 30 : 7; // only the two selectors exist — ignore junk

        $stats  = $this->orders->rangeStats ($days);
        $orders = array_map (
            fn ($o) => [
                'code'    => $o['code'],
                'date'    => $o['date'],
                'items'   => implode (', ', array_map (fn ($i) => $i['qty'].'× '.$i['name'], $o['itemList'])),
                'total'   => $this->rupiah ($o['total']),
                'channel' => $o['channel'],
            ],
            $this->orders->inRange ($days)
        );

        return [
            'range'  => $days,
            'ranges' => [7, 30],
            'stats'  => [
                'orders'  => (string) $stats['orders'],
                'revenue' => $this->rupiah ($stats['revenue']),
                'aov'     => $this->rupiah ($stats['aov']),
            ],
            'orders' => $orders,
        ];
    }

    private function rupiah (int $v): string
    {
        return 'Rp' . number_format ($v, 0, ',', '.');
    }
}
