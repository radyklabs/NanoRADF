<?php declare(strict_types=1);
// Dashboard smoke check: seeds orders, aggregates, renders beranda view.
chdir (dirname (__DIR__).'/public');
require dirname (__DIR__).'/public/index.php';

use App\Services\DashboardService;
use System\Services\ViewsService;

$pass = 0; $fail = 0;
function check (string $label, callable $test): void
{
    global $pass, $fail;
    try {
        if ($test ()) {$pass++; echo "  ok   {$label}\n";}
        else {$fail++; echo "  FAIL {$label}\n";}
    }
    catch (Throwable $e) {$fail++; echo "  FAIL {$label} — {$e->getMessage ()}\n";}
}

$d = new DashboardService ();
$data = $d->beranda ();

check ('stats keys', fn () => isset ($data['stats']['today_orders'], $data['stats']['today_revenue'], $data['stats']['aov']));
check ('trend has 7 days', fn () => count ($data['trend']) === 7);
check ('trend pct capped', fn () => max (array_column ($data['trend'], 'pct')) <= 100);
check ('recent orders', fn () => count ($data['recent']) >= 1 && isset ($data['recent'][0]['code'], $data['recent'][0]['items']));
check ('top items ranked', fn () => $data['topItems'][0]['rank'] === 1);
check ('revenue formatted Rp', fn () => str_starts_with ($data['stats']['today_revenue'], 'Rp'));

$html = ViewsService::render ('owner.index', $data, 'layouts/owner', null, 'private');
check ('view renders layout shell', fn () => str_contains ($html, 'owner-app') && str_contains ($html, 'owner-stats'));
check ('view renders table', fn () => str_contains ($html, 'table--striped'));
check ('no directives leak', fn () => !str_contains ($html, '@foreach') && !str_contains ($html, '@section'));
check ('stats value present', fn () => str_contains ($html, $data['stats']['today_revenue']));

echo "{$pass} passed, {$fail} failed\n";
exit ($fail > 0 ? 1 : 0);
