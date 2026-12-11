<?php declare (strict_types=1);

/**
 * Expenses service — current-month operational costs for the expenses page.
 *
 * @package     NanoRADF
 * @author      RADLabs Development Team
 * @copyright   Radlabs Studio (c) 1986 - 2026
 * @since       0.0.1
 */

namespace App\Services;

use App\Model\ExpenseModel;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 2).DIRECTORY_SEPARATOR.'.errors');}
    catch (\Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class ExpenseService extends BaseService
{
    private ExpenseModel $expenses;

    public function __construct ()
    {
        $this->expenses = new ExpenseModel();
    }

    /**
     * Data for the expenses page: line items, per-category totals, grand total.
     *
     * @return array{month:string, items:list, categories:list, total:string}
     */
    public function expenses (): array
    {
        $items    = $this->expenses->currentMonth ();
        $cats     = $this->expenses->totalsByCategory ();
        $total    = array_sum (array_map (fn ($c) => (int) $c['total'], $cats));
        $grandPct = $total > 0 ? fn (int $v): int => (int) round (($v / $total) * 100) : fn (int $v): int => 0;

        $catsFormatted = array_map (
            fn ($c) => [
                'category' => $c['category'],
                'total'   => $this->rupiah ((int) $c['total']),
                'pct'     => $grandPct ((int) $c['total']),
            ],
            $cats
        );

        $itemsFormatted = array_map (
            fn ($i) => [
                'name'    => $i['name'],
                'category' => $i['category'],
                'amount'  => $this->rupiah ((int) $i['amount']),
            ],
            $items
        );

        return [
            'month'      => date ('F Y'),
            'items'      => $itemsFormatted,
            'categories' => $catsFormatted,
            'total'      => $this->rupiah ($total),
        ];
    }

    private function rupiah (int $v): string
    {
        return 'Rp' . number_format ($v, 0, ',', '.');
    }
}
