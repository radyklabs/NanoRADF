<?php declare(strict_types=1);
// Dashboard smoke check: seeds orders, aggregates beranda + riwayat, renders views.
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
check ('beranda renders layout shell', fn () => str_contains ($html, 'owner-app') && str_contains ($html, 'owner-stats'));
check ('beranda renders table', fn () => str_contains ($html, 'table--striped'));
check ('no directives leak', fn () => !str_contains ($html, '@foreach') && !str_contains ($html, '@section'));
check ('beranda stat value present', fn () => str_contains ($html, $data['stats']['today_revenue']));

// --- riwayat page ---
$r = $d->riwayat (30);
check ('riwayat range=30 kept', fn () => $r['range'] === 30);
check ('riwayat ranges list', fn () => $r['ranges'] === [7, 30]);
check ('riwayat stats keys', fn () => isset ($r['stats']['orders'], $r['stats']['revenue'], $r['stats']['aov']));
check ('riwayat 30d >= 7d order count', fn () => count ($d->riwayat (30)['orders']) >= count ($d->riwayat (7)['orders']));
check ('riwayat junk range -> 7', fn () => $d->riwayat (99)['range'] === 7);

$h7 = ViewsService::render ('owner.riwayat', $d->riwayat (7), 'layouts/owner', null, 'private');
check ('riwayat renders table', fn () => str_contains ($h7, 'Daftar Pesanan'));
check ('riwayat active range link', fn () => str_contains ($h7, 'is-active'));

echo "{$pass} passed, {$fail} failed\n";
exit ($fail > 0 ? 1 : 0);
