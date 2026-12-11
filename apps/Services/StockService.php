<?php declare (strict_types=1);

/**
 * Stock service — material inventory status for the stock page.
 *
 * @package     NanoRADF
 * @author      RADLabs Development Team
 * @copyright   Radlabs Studio (c) 1986 - 2026
 * @since       0.0.1
 */

namespace App\Services;

use App\Model\MaterialModel;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 2).DIRECTORY_SEPARATOR.'.errors');}
    catch (\Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class StockService extends BaseService
{
    private MaterialModel $materials;

    public function __construct ()
    {
        $this->materials = new MaterialModel();
    }

    /**
     * Data for the stock page: inventory rows with status + summary.
     *
     * @return array{items:list, categories:array<string,int>, summary:array{total:int, low:int, out:int}}
     */
    public function stock (): array
    {
        $rows = $this->materials->all ();

        $low = 0;
        $out = 0;

        $items = array_map (
            function ($r) use (&$low, &$out)
            {
                $stock = (float) $r['stock_qty'];
                $min   = (float) $r['min_qty'];

                $status = 'ok';
                if ($stock <= 0)
                {
                    $status = 'out';
                    $out++;
                }
                elseif ($stock < $min)
                {
                    $status = 'low';
                    $low++;
                }

                // Inventory value in Rp, rounded to the nearest Rupiah.
                $value = $status === 'out'
                    ? 0
                    : (int) round ($stock * $r['cost_per_unit']);

                return [
                    'name'      => $r['name'],
                    'category'  => $r['category'],
                    'stock'     => $this->qty ($stock) . ' ' . $r['unit'],
                    'min'       => $this->qty ($min) . ' ' . $r['unit'],
                    'cost'      => $this->rupiah ((int) $r['cost_per_unit']),
                    'value'     => $this->rupiah ($value),
                    'status'    => $status,
                ];
            },
            $rows
        );

        // Low/out stock surface first, then alphabetical — most urgent on top.
        usort ($items, fn ($a, $b) =>
            match ($b['status']) { 'out' => 2, 'low' => 1, default => 0 }
            <=>
            match ($a['status']) { 'out' => 2, 'low' => 1, default => 0 }
            ?: strcmp ($a['name'], $b['name'])
        );

        return [
            'items'      => $items,
            'categories' => $this->materials->countByCategory (),
            'summary'    => [
                'total' => count ($items),
                'low'   => $low,
                'out'   => $out,
            ],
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
