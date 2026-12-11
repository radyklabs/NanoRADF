<?php declare (strict_types=1);

/**
 * Ratio service — drink recipes + HPP for the 4 ratio pages.
 * --
 * HPP per drink = Σ(qty × cost_per_unit) ÷ yield. Ingredients without a
 * material row (e.g. "Air") cost 0 — ponytail: water is free in the demo;
 * add a materials row when it should carry a cost.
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

final class RatioService extends BaseService
{
    /** Drink keys the ratio shell serves. */
    public const DRINKS = ['espresso', 'pour', 'longblack', 'coldbrew'];

    private RatioModel $ratios;
    private MaterialModel $materials;

    public function __construct ()
    {
        $this->ratios    = new RatioModel();
        $this->materials = new MaterialModel();
    }

    /**
     * Data for one ratio page: recipe lines + computed HPP.
     *
     * @param string $drink One of self::DRINKS
     * @return array{drink:string, lines:list, hpp:string, hpp_raw:int, yield:float}
     */
    public function ratio (string $drink): array
    {
        $costs = $this->costMap ();
        $rows  = $this->ratios->forDrink ($drink);

        $lines = array_map (
            function ($l) use ($costs)
            {
                $cost = $costs[$l['ingredient']] ?? 0;
                $lineCost = (int) round ($l['qty'] * $cost);

                return [
                    'ingredient' => $l['ingredient'],
                    'qty'        => $this->qty ($l['qty']) . ' ' . $l['unit'],
                    'cost'       => $this->rupiah ($lineCost),
                    'cost_raw'   => $lineCost,
                ];
            },
            $rows
        );

        $yield = (float) ($rows[0]['yield'] ?? 0.9);
        $raw   = array_sum (array_column ($lines, 'cost_raw'));
        $hpp   = $yield > 0 ? (int) round ($raw / $yield) : $raw;

        return [
            'drink' => $drink,
            'lines' => $lines,
            'hpp'   => $this->rupiah ($hpp),
            'hpp_raw' => $hpp,
            'yield' => $yield,
        ];
    }

    /**
     * Ingredient name → cost per unit (Rp).
     *
     * @return array<string, int>
     */
    private function costMap (): array
    {
        $map = [];

        foreach ($this->materials->all () as $m)
        {
            $map[$m['name']] = (int) $m['cost_per_unit'];
        }

        return $map;
    }

    private function rupiah (int $v): string
    {
        return 'Rp' . number_format ($v, 0, ',', '.');
    }

    /**
     * Format a quantity: thousands separators, no trailing ".0".
     *
     * @param float $v
     * @return string
     */
    private function qty (float $v): string
    {
        $s = number_format ($v, 1, '.', ',');

        return str_ends_with ($s, '.0') ? substr ($s, 0, -2) : $s;
    }
}
