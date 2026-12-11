<?php declare(strict_types=1);
// Dashboard smoke check: seeds demo data, aggregates beranda/riwayat/menu/hpp,
// renders views. Run: php tests/dashboard_check.php
chdir (dirname (__DIR__).'/public');
require dirname (__DIR__).'/public/index.php';

use App\Services\DashboardService;
use App\Services\MenuService;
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

// --- menu + hpp pages ---
$ms = new MenuService ();
$menu = $ms->menu ();
check ('menu items non-empty', fn () => count ($menu['items']) > 0);
check ('menu margin derived', fn () => $menu['items'][0]['margin'] !== '' && isset ($menu['items'][0]['margin_pct']));
check ('menu categories present', fn () => count ($menu['categories']) > 0);

$hpp = $ms->hpp ();
check ('hpp sorted desc by margin', fn () => $hpp['items'][0]['margin_pct'] >= $hpp['items'][count ($hpp['items']) - 1]['margin_pct']);
check ('hpp best/worst set', fn () => $hpp['best'] !== null && $hpp['worst'] !== null);
check ('hpp avg in range', fn () => $hpp['avg_margin_pct'] > 0 && $hpp['avg_margin_pct'] <= 100);

$hm = ViewsService::render ('owner.menu', $menu, 'layouts/owner', null, 'private');
check ('menu view renders table', fn () => str_contains ($hm, 'Daftar Menu'));
check ('menu badge tiers render', fn () => (bool) preg_match ('/badge--(success|warning|danger)/', $hm));
$hh = ViewsService::render ('owner.hpp', $hpp, 'layouts/owner', null, 'private');
check ('hpp view renders bars', fn () => str_contains ($hh, 'owner-mrow__fill'));

echo "{$pass} passed, {$fail} failed\n";
exit ($fail > 0 ? 1 : 0);
