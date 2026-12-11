<?php declare (strict_types=1);

/**
 * Matrix service — menu engineering quadrants (popularity × margin).
 * --
 * Each menu item is classified by units sold (popularity) and margin %:
 *   Stars    — high popularity, high margin
 *   Plowhorses — high popularity, low margin
 *   Puzzles  — low popularity, high margin
 *   Dogs     — low popularity, low margin
 * Thresholds are the medians of the current menu.
 *
 * @package     NanoRADF
 * @author      RADLabs Development Team
 * @copyright   Radlabs Studio (c) 1986 - 2026
 * @since       0.0.1
 */

namespace App\Services;

use App\Model\MenuItemModel;
use App\Model\OrderModel;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 2).DIRECTORY_SEPARATOR.'.errors');}
    catch (\Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class MatrixService extends BaseService
{
    /**
     * Data for the matrix page: items with quadrant + counts.
     *
     * @return array{items:list, counts:array<string,int>, median_qty:float, median_margin:float}
     */
    public function matrix (): array
    {
        $menu = (new MenuItemModel ())->all ();
        $sold = array_column ((new OrderModel ())->topItems (50), 'qty', 'name');

        $qtys    = array_map (fn ($m) => (int) ($sold[$m['name']] ?? 0), $menu);
        $margins = array_map (fn ($m) => (float) $m['margin_pct'], $menu);

        $medianQty    = $this->median ($qtys);
        $medianMargin = $this->median ($margins);

        $counts = ['star' => 0, 'plowhorse' => 0, 'puzzle' => 0, 'dog' => 0];

        $items = array_map (
            function ($m) use ($sold, $medianQty, $medianMargin, &$counts)
            {
                $qty    = (int) ($sold[$m['name']] ?? 0);
                $margin = (float) $m['margin_pct'];

                $popular = $qty >= $medianQty;
                $profit  = $margin >= $medianMargin;

                $quadrant = match (true) {
                    $popular && $profit   => 'star',
                    $popular && !$profit  => 'plowhorse',
                    !$popular && $profit  => 'puzzle',
                    default               => 'dog',
                };

                $counts[$quadrant]++;

                return [
                    'name'     => $m['name'],
                    'qty'      => (string) $qty,
                    'margin'   => $this->rupiah ($m['margin']),
                    'margin_pct' => $margin,
                    'quadrant' => $quadrant,
                ];
            },
            $menu
        );

        usort ($items, fn ($a, $b) => $b['margin_pct'] <=> $a['margin_pct']);

        return [
            'items'         => $items,
            'counts'        => $counts,
            'median_qty'    => $medianQty,
            'median_margin' => $medianMargin,
        ];
    }

    /**
     * Median of a numeric list (0 for empty).
     *
     * @param list<int|float> $values
     * @return float
     */
    private function median (array $values): float
    {
        if ($values === [])
        {return 0.0;}

        sort ($values);
        $n = count ($values);
        $mid = intdiv ($n, 2);

        return $n % 2 === 1
            ? (float) $values[$mid]
            : ($values[$mid - 1] + $values[$mid]) / 2;
    }

    private function rupiah (int $v): string
    {
        return 'Rp' . number_format ($v, 0, ',', '.');
    }
}
