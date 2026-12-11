<?php declare (strict_types=1);

/**
 * Simulator service — scales a drink recipe by servings.
 * --
 * Given a drink + serving count, multiplies every recipe line and
 * recomputes cost. Pure SSR GET form — no JS needed.
 *
 * @package     NanoRADF
 * @author      RADLabs Development Team
 * @copyright   Radlabs Studio (c) 1986 - 2026
 * @since       0.0.1
 */

namespace App\Services;

use App\Model\MaterialModel;
use App\Model\RatioModel;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 2).DIRECTORY_SEPARATOR.'.errors');}
    catch (\Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class SimulatorService extends BaseService
{
    private RatioModel $ratios;
    private MaterialModel $materials;

    public function __construct ()
    {
        $this->ratios    = new RatioModel();
        $this->materials = new MaterialModel();
    }

    /**
     * Scaled recipe for $servings of $drink.
     *
     * @param string $drink
     * @param int    $servings
     * @return array{drink:string, servings:int, lines:list, total:string, total_raw:int, per_serving:string}
     */
    public function simulate (string $drink, int $servings): array
    {
        $servings = max (1, min ($servings, 10000)); // ponytail: cap avoids absurd totals

        $costs = [];

        foreach ($this->materials->all () as $m)
        {
            $costs[$m['name']] = (int) $m['cost_per_unit'];
        }

        $rows = $this->ratios->forDrink ($drink);

        $lines = array_map (
            function ($l) use ($costs, $servings)
            {
                $qty  = (float) $l['qty'] * $servings;
                $cost = (int) round ($qty * ($costs[$l['ingredient']] ?? 0));

                return [
                    'ingredient' => $l['ingredient'],
                    'qty'        => $this->qty ($qty) . ' ' . $l['unit'],
                    'cost'       => $this->rupiah ($cost),
                    'cost_raw'   => $cost,
                ];
            },
            $rows
        );

        $total = array_sum (array_column ($lines, 'cost_raw'));

        return [
            'drink'       => $drink,
            'servings'    => $servings,
            'lines'       => $lines,
            'total'       => $this->rupiah ($total),
            'total_raw'   => $total,
            'per_serving' => $this->rupiah ($servings > 0 ? intdiv ($total, $servings) : 0),
        ];
    }

    private function rupiah (int $v): string
    {
        return 'Rp' . number_format ($v, 0, ',', '.');
    }

    private function qty (float $v): string
    {
        $s = number_format ($v, 1, '.', ',');

        return str_ends_with ($s, '.0') ? substr ($s, 0, -2) : $s;
    }
}
