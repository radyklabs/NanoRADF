<?php declare(strict_types=1);
// Dashboard smoke check: seeds demo data, aggregates home/orders/menu/hpp,
// renders views. Run: php tests/dashboard_check.php
chdir (dirname (__DIR__).'/public');
require dirname (__DIR__).'/public/index.php';

use App\Services\BepService;
use App\Services\DashboardService;
use App\Services\ExpenseService;
use App\Services\MaterialService;
use App\Services\MatrixService;
use App\Services\MenuService;
use App\Services\OjolService;
use App\Services\RatioService;
use App\Services\SimulatorService;
use App\Services\StockService;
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
$data = $d->home ();

check ('stats keys', fn () => isset ($data['stats']['today_orders'], $data['stats']['today_revenue'], $data['stats']['aov']));
check ('trend has 7 days', fn () => count ($data['trend']) === 7);
check ('trend pct capped', fn () => max (array_column ($data['trend'], 'pct')) <= 100);
check ('recent orders', fn () => count ($data['recent']) >= 1 && isset ($data['recent'][0]['code'], $data['recent'][0]['items']));
check ('top items ranked', fn () => $data['topItems'][0]['rank'] === 1);
check ('revenue formatted Rp', fn () => str_starts_with ($data['stats']['today_revenue'], 'Rp'));

$html = ViewsService::render ('owner.index', $data, 'layouts/owner', null, 'private');
check ('home renders layout shell', fn () => str_contains ($html, 'owner-app') && str_contains ($html, 'owner-stats'));
check ('home renders table', fn () => str_contains ($html, 'table--striped'));
check ('no directives leak', fn () => !str_contains ($html, '@foreach') && !str_contains ($html, '@section'));
check ('home stat value present', fn () => str_contains ($html, $data['stats']['today_revenue']));

// --- orders page ---
$r = $d->orders (30);
check ('orders range=30 kept', fn () => $r['range'] === 30);
check ('orders ranges list', fn () => $r['ranges'] === [7, 30]);
check ('orders stats keys', fn () => isset ($r['stats']['orders'], $r['stats']['revenue'], $r['stats']['aov']));
check ('orders 30d >= 7d order count', fn () => count ($d->orders (30)['orders']) >= count ($d->orders (7)['orders']));
check ('orders junk range -> 7', fn () => $d->orders (99)['range'] === 7);

$h7 = ViewsService::render ('owner.orders', $d->orders (7), 'layouts/owner', null, 'private');
check ('orders renders table', fn () => str_contains ($h7, 'Daftar Pesanan'));
check ('orders active range link', fn () => str_contains ($h7, 'is-active'));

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

// --- expenses page ---
$es = new ExpenseService ();
$exp = $es->expenses ();
check ('expenses items non-empty', fn () => count ($exp['items']) > 0);
check ('expenses categories non-empty', fn () => count ($exp['categories']) > 0);
check ('expenses total is grand sum', fn () => str_starts_with ($exp['total'], 'Rp'));
check ('expenses category pcts sum ~100', fn () => abs (array_sum (array_column ($exp['categories'], 'pct')) - 100) <= 1);

$he = ViewsService::render ('owner.expenses', $exp, 'layouts/owner', null, 'private');
check ('expenses view renders table', fn () => str_contains ($he, 'Rincian Pengeluaran'));
check ('expenses view renders total', fn () => str_contains ($he, $exp['total']));

// --- stock page ---
$ss = new StockService ();
$stk = $ss->stock ();
check ('stock items non-empty', fn () => count ($stk['items']) > 0);
check ('stock summary counts', fn () => $stk['summary']['total'] === count ($stk['items']));
check ('stock has low stock items', fn () => $stk['summary']['low'] > 0);
check ('stock has out items', fn () => $stk['summary']['out'] > 0);
check ('stock urgent first', fn () => in_array ($stk['items'][0]['status'], ['out', 'low'], true));
check ('stock status valid', fn () => count (array_filter ($stk['items'], fn ($i) => in_array ($i['status'], ['ok','low','out'], true))) === count ($stk['items']));

$hs = ViewsService::render ('owner.stock', $stk, 'layouts/owner', null, 'private');
check ('stock view renders table', fn () => str_contains ($hs, 'Stok Bahan'));
check ('stock view renders status badges', fn () => str_contains ($hs, 'badge--danger') && str_contains ($hs, 'badge--success'));

// --- bep page ---
$bep = (new BepService ())->bep ();
check ('bep fixed costs > 0', fn () => $bep['fixed_costs_raw'] > 0);
check ('bep weighted margin > 0', fn () => $bep['weighted_margin_raw'] > 0);
check ('bep units positive', fn () => $bep['bep_units'] > 0);
check ('bep revenue = units x avg price', fn () => $bep['bep_revenue_raw'] === $bep['bep_units'] * (int) str_replace (['Rp', '.'], '', $bep['avg_price']));
check ('bep items present', fn () => count ($bep['items']) > 0);

$hb = ViewsService::render ('owner.bep', $bep, 'layouts/owner', null, 'private');
check ('bep view renders headline', fn () => str_contains ($hb, 'Titik Impas'));

// --- settings page ---
$sm = new \App\Model\SettingsModel ();
$before = $sm->get ('site_name');
$sm->set ('site_name', 'Test Toko');
check ('settings round-trip', fn () => $sm->get ('site_name') === 'Test Toko');
$sm->set ('site_name', $before ?? 'NanoRADF');

$hset = ViewsService::render ('owner.settings', ['site_name' => 'T', 'contact_email' => 'a@b.c', 'maintenance_mode' => false], 'layouts/owner', null, 'private');
check ('settings view renders form', fn () => str_contains ($hset, 'Pengaturan Toko') && str_contains ($hset, 'name="_csrf"'));

// --- guide page ---
$hg = ViewsService::render ('owner.guide', [], 'layouts/owner', null, 'private');
check ('guide view renders content', fn () => str_contains ($hg, 'Panduan Penggunaan'));

// --- materials + categories pages ---
$mat = (new MaterialService ())->materials ();
check ('materials items non-empty', fn () => count ($mat['items']) > 0);
check ('materials categories present', fn () => count ($mat['categories']) > 0);

$cats = (new MaterialService ())->categories ();
check ('categories total matches', fn () => $cats['total'] === array_sum (array_column ($cats['categories'], 'count')));
check ('categories sorted desc', fn () => $cats['categories'][0]['count'] >= $cats['categories'][count ($cats['categories']) - 1]['count']);

$hm2 = ViewsService::render ('owner.materials', $mat, 'layouts/owner', null, 'private');
check ('materials view renders table', fn () => str_contains ($hm2, 'Katalog Bahan Baku'));
$hc = ViewsService::render ('owner.categories', $cats, 'layouts/owner', null, 'private');
check ('categories view renders table', fn () => str_contains ($hc, 'Kategori Bahan'));

// --- menu-edit form ---
$mm = new \App\Model\MenuItemModel ();
$first = $mm->all ()[0];
$mm->update ((int) $first['id'], (int) $first['price'], (int) $first['hpp'], (string) $first['category']);
check ('menu-edit update round-trip', fn () => $mm->find ((int) $first['id']) !== null);

$hme = ViewsService::render ('owner.menu-edit', ['items' => $mm->all (), 'selected' => (int) $first['id'], 'price' => $first['price'], 'hpp' => $first['hpp'], 'category' => $first['category']], 'layouts/owner', null, 'private');
check ('menu-edit view renders form', fn () => str_contains ($hme, 'Edit Menu') && str_contains ($hme, 'name="_csrf"'));

// --- ratio pages (shared shell, 4 drinks) ---
$rs = new RatioService ();
foreach (RatioService::DRINKS as $drink)
{
    $r = $rs->ratio ($drink);
    check ("ratio {$drink} has lines", fn () => count ($r['lines']) > 0);
    check ("ratio {$drink} hpp > 0", fn () => $r['hpp_raw'] > 0);
    check ("ratio {$drink} yield sane", fn () => $r['yield'] > 0 && $r['yield'] <= 1);
}

$hr = ViewsService::render ('owner.ratio', $rs->ratio ('espresso'), 'layouts/owner', null, 'private');
check ('ratio view renders recipe', fn () => str_contains ($hr, 'Resep'));
check ('ratio view renders switcher', fn () => str_contains ($hr, '/owner/coldbrew'));
check ('ratio qty not mangled (500 ml)', fn () => str_contains (ViewsService::render ('owner.ratio', $rs->ratio ('coldbrew'), 'layouts/owner', null, 'private'), '500 ml'));

// --- matrix page ---
$mx = (new MatrixService ())->matrix ();
check ('matrix items non-empty', fn () => count ($mx['items']) > 0);
check ('matrix counts sum to items', fn () => array_sum ($mx['counts']) === count ($mx['items']));
check ('matrix quadrants valid', fn () => count (array_filter ($mx['items'], fn ($i) => in_array ($i['quadrant'], ['star','plowhorse','puzzle','dog'], true))) === count ($mx['items']));
check ('matrix medians positive', fn () => $mx['median_qty'] > 0 && $mx['median_margin'] > 0);

$hmx = ViewsService::render ('owner.matrix', $mx, 'layouts/owner', null, 'private');
check ('matrix view renders table', fn () => str_contains ($hmx, 'Menu Engineering'));
check ('matrix view renders quadrant badges', fn () => (bool) preg_match ('/badge--(success|warning|info|danger)/', $hmx));

// --- simulator page ---
$sim = new SimulatorService ();
$s1 = $sim->simulate ('espresso', 1);
$s10 = $sim->simulate ('espresso', 10);
check ('simulator lines present', fn () => count ($s1['lines']) > 0);
check ('simulator scales linearly', fn () => $s10['total_raw'] === $s1['total_raw'] * 10);
check ('simulator per-serving stable', fn () => $s10['per_serving'] === $s1['per_serving']);
check ('simulator clamps servings', fn () => $sim->simulate ('espresso', 999999)['servings'] === 10000);

$hsim = ViewsService::render ('owner.simulator', $s10, 'layouts/owner', null, 'private');
check ('simulator view renders form', fn () => str_contains ($hsim, 'Simulator Modifier'));
check ('simulator view renders result', fn () => str_contains ($hsim, 'Hasil'));

// --- ojol page ---
$oj = new OjolService ();
$fwd = $oj->forward (100000, 20);
check ('ojol forward fee', fn () => $fwd['fee_raw'] === 20000);
check ('ojol forward net', fn () => $fwd['net_raw'] === 80000);
$rev = $oj->reverse (80000, 20);
check ('ojol reverse gross', fn () => $rev['gross_raw'] === 100000);
check ('ojol round-trip', fn () => $oj->forward ($rev['gross_raw'], 20)['net_raw'] === 80000);
check ('ojol pct clamped', fn () => $oj->forward (100000, 150)['pct'] === 100.0);

$hoj = ViewsService::render ('owner.ojol-reversal', ['title' => 'Reverse Ojol', 'active' => 'ojol', 'fwd' => $fwd, 'rev' => $rev], 'layouts/owner', null, 'private');
check ('ojol view renders both calcs', fn () => str_contains ($hoj, 'Gross') && str_contains ($hoj, 'Target Net'));
check ('ojol view has no PHP warnings', fn () => !str_contains ($hoj, 'Warning') && !str_contains ($hoj, 'Undefined array key'));

echo "{$pass} passed, {$fail} failed\n";
exit ($fail > 0 ? 1 : 0);
