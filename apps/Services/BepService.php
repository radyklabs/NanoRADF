<?php declare (strict_types=1);

/**
 * BEP service — break-even point from fixed costs + sales-mix margins.
 * --
 * Formula (per migration spec §3.5):
 *   weighted contribution margin = Σ(item margin × units sold) / Σ units sold
 *   break-even units = fixed costs / weighted contribution margin
 *   break-even revenue = break-even units × avg price
 *
 * @package     NanoRADF
 * @author      RADLabs Development Team
 * @copyright   Radlabs Studio (c) 1986 - 2026
 * @since       0.0.1
 */

namespace App\Services;

use App\Model\ExpenseModel;
use App\Model\MenuItemModel;
use App\Model\OrderModel;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 2).DIRECTORY_SEPARATOR.'.errors');}
    catch (\Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class BepService extends BaseService
{
    /**
     * Data for the BEP page.
     *
     * @return array{fixed_costs:string, fixed_costs_raw:int, weighted_margin:string,
     *               weighted_margin_raw:int, bep_units:int, bep_revenue:string,
     *               bep_revenue_raw:int, avg_price:string, items:list}
     */
    public function bep (): array
    {
        $fixed = (int) array_sum (array_map (
            fn ($c) => (int) $c['total'],
            (new ExpenseModel ())->totalsByCategory ()
        ));

        $menu = (new MenuItemModel ())->all ();
        $sold = (new OrderModel ())->topItems (50);

        $soldMap = array_column ($sold, 'qty', 'name');

        $weightedSum = 0;
        $unitsTotal  = 0;
        $priceSum    = 0;

        $items = array_map (
            function ($m) use ($soldMap, &$weightedSum, &$unitsTotal, &$priceSum)
            {
                $qty = (int) ($soldMap[$m['name']] ?? 0);
                $weightedSum += $m['margin'] * $qty;
                $unitsTotal  += $qty;
                $priceSum    += $m['price'] * $qty;

                return [
                    'name'   => $m['name'],
                    'price'  => $this->rupiah ($m['price']),
                    'margin' => $this->rupiah ($m['margin']),
                    'sold'   => (string) $qty,
                ];
            },
            $menu
        );

        $weightedMargin = $unitsTotal > 0 ? intdiv ($weightedSum, $unitsTotal) : 0;
        $avgPrice       = $unitsTotal > 0 ? intdiv ($priceSum, $unitsTotal) : 0;

        $bepUnits   = $weightedMargin > 0 ? (int) ceil ($fixed / $weightedMargin) : 0;
        $bepRevenue = $bepUnits * $avgPrice;

        return [
            'fixed_costs'         => $this->rupiah ($fixed),
            'fixed_costs_raw'     => $fixed,
            'weighted_margin'     => $this->rupiah ($weightedMargin),
            'weighted_margin_raw' => $weightedMargin,
            'bep_units'           => $bepUnits,
            'bep_revenue'         => $this->rupiah ($bepRevenue),
            'bep_revenue_raw'     => $bepRevenue,
            'avg_price'           => $this->rupiah ($avgPrice),
            'items'               => $items,
        ];
    }

    private function rupiah (int $v): string
    {
        return 'Rp' . number_format ($v, 0, ',', '.');
    }
}
