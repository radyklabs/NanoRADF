<?php declare (strict_types=1);

/**
 * Materials service — catalog + category breakdown for the materials
 * and categories owner pages.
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

final class MaterialService extends BaseService
{
    private MaterialModel $materials;

    public function __construct ()
    {
        $this->materials = new MaterialModel();
    }

    /**
     * Materials page: full catalog with cost + stock.
     *
     * @return array{items:list, categories:array<string,int>}
     */
    public function materials (): array
    {
        $items = array_map (
            fn ($r) => [
                'name'     => $r['name'],
                'category' => $r['category'],
                'unit'     => $r['unit'],
                'stock'    => $this->qty ((float) $r['stock_qty']) . ' ' . $r['unit'],
                'min'      => $this->qty ((float) $r['min_qty']) . ' ' . $r['unit'],
                'cost'     => $this->rupiah ((int) $r['cost_per_unit']),
            ],
            $this->materials->all ()
        );

        return [
            'items'      => $items,
            'categories' => $this->materials->countByCategory (),
        ];
    }

    /**
     * Categories page: per-category counts + total stock value.
     *
     * @return array{categories:list, total:int}
     */
    public function categories (): array
    {
        $counts = $this->materials->countByCategory ();

        $cats = array_map (
            fn ($cat, $n) => ['category' => $cat, 'count' => $n],
            array_keys ($counts),
            $counts
        );

        usort ($cats, fn ($a, $b) => $b['count'] <=> $a['count']);

        return [
            'categories' => $cats,
            'total'      => array_sum ($counts),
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
