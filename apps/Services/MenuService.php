<?php declare (strict_types=1);

/**
 * Menu & HPP service — item margins + per-category breakdown for
 * the menu and hpp owner pages.
 *
 * @package     NanoRADF
 * @author      RADLabs Development Team
 * @copyright   Radlabs Studio (c) 1986 - 2026
 * @since       0.0.1
 */

namespace App\Services;

use App\Model\MenuItemModel;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 2).DIRECTORY_SEPARATOR.'.errors');}
    catch (\Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class MenuService extends BaseService
{
    private MenuItemModel $items;

    public function __construct ()
    {
        $this->items = new MenuItemModel();
    }

    /**
     * Menu page: item list with price/HPP/margin.
     *
     * @return array{items:list, categories:array<string,int>}
     */
    public function menu (): array
    {
        return [
            'items'      => $this->formatItems ($this->items->all ()),
            'categories' => $this->items->countByCategory (),
        ];
    }

    /**
     * HPP page: margins + averages.
     *
     * @return array{items:list, avg_margin_pct:float, worst:array|null, best:array|null}
     */
    public function hpp (): array
    {
        $items = $this->formatItems ($this->items->all ());

        $avg = count ($items) > 0
            ? array_sum (array_column ($items, 'margin_pct')) / count ($items)
            : 0.0;

        usort ($items, fn ($a, $b) => $b['margin_pct'] <=> $a['margin_pct']);

        return [
            'items'        => $items,
            'avg_margin_pct' => round ($avg, 1),
            'best'         => $items[0] ?? null,
            'worst'        => $items ? end ($items) : null,
        ];
    }

    /**
     * Money + bar width ready for the template.
     *
     * @param  list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function formatItems (array $rows): array
    {
        return array_map (
            fn ($r) => [
                'name'        => $r['name'],
                'category'    => $r['category'],
                'price'       => $this->rupiah ($r['price']),
                'hpp'         => $this->rupiah ($r['hpp']),
                'margin'      => $this->rupiah ($r['margin']),
                'margin_pct'  => $r['margin_pct'],
                'bar'         => (int) round ($r['margin_pct']),
            ],
            $rows
        );
    }

    private function rupiah (int $v): string
    {
        return 'Rp' . number_format ($v, 0, ',', '.');
    }
}
