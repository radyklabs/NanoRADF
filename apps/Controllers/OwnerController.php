<?php declare (strict_types=1);

namespace App\Controllers;

use System\Controllers\PrivateController;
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
use System\Services\AuthService;

class OwnerController extends PrivateController
{
    /** Where unauthenticated requests are redirected. App-controlled. */
    private const LOGIN_URL = '/auth/login';

    /**
     * Render an owner page into the owner shell layout.
     *
     * @param string $view   Dot-notation view name (owner.*)
     * @param string $title  Topbar title
     * @param string $active Active nav key (drives sidebar + bottomnav highlight)
     * @return array{status:int, body:string, headers:list<string>}
     */
    private function page (string $view, string $title, string $active, array $data = []): array
    {
        return $this->view ($view, ['title' => $title, 'active' => $active] + $data, 'layouts/owner');
    }

    // --- Top-level pages ---

    public function index (): array
    {
        $dashboard = (new DashboardService ())->home ();

        return $this->page ('owner.index', 'Beranda', 'home', $dashboard);
    }

    public function orders (): array
    {
        // ponytail: range is a public GET param — whitelist to the two
        // selectors (7/30) or fall back to 7; no open-ended query here.
        $raw   = $_GET['range'] ?? '7';
        $range = in_array ($raw, ['7', '30'], true) ? (int) $raw : 7;

        $data = (new DashboardService ())->orders ($range);

        return $this->page ('owner.orders', 'Riwayat Pesanan', 'orders', $data);
    }

    public function menu (): array
    {
        return $this->page ('owner.menu', 'Menu', 'menu', (new MenuService ())->menu ());
    }

    public function menuEdit (): array
    {
        $model = new \App\Model\MenuItemModel ();
        $items = $model->all ();

        $selected = isset ($_GET['id']) ? (int) $_GET['id'] : (int) ($items[0]['id'] ?? 0);
        $current  = $model->find ($selected) ?? ($items[0] ?? null);

        return $this->page ('owner.menu-edit', 'Edit Menu', 'menu', [
            'items'    => $items,
            'selected' => $selected,
            'price'    => $current['price'] ?? 0,
            'hpp'      => $current['hpp'] ?? 0,
            'category' => $current['category'] ?? '',
        ]);
    }

    public function saveMenuEdit (): array
    {
        $id       = (int) ($_POST['id'] ?? 0);
        $price    = max (0, (int) ($_POST['price'] ?? 0));
        $hpp      = max (0, (int) ($_POST['hpp'] ?? 0));
        $category = trim ((string) ($_POST['category'] ?? ''));

        if ($id > 0 && $category !== '')
        {
            (new \App\Model\MenuItemModel ())->update ($id, $price, $hpp, $category);
        }

        return [
            'status'  => 302,
            'body'    => '',
            'headers' => ['Location: /owner/menu/edit?id=' . $id],
        ];
    }

    public function hpp (): array
    {
        return $this->page ('owner.hpp', 'HPP & Margin', 'hpp', (new MenuService ())->hpp ());
    }

    public function stock (): array
    {
        return $this->page ('owner.stock', 'Stok Bahan', 'stock', (new StockService ())->stock ());
    }

    public function expenses (): array
    {
        return $this->page ('owner.expenses', 'Pengeluaran', 'expenses', (new ExpenseService ())->expenses ());
    }

    public function categories (): array
    {
        return $this->page ('owner.categories', 'Kategori Bahan', 'categories', (new MaterialService ())->categories ());
    }

    public function categoryAdd (): array
    {
        return $this->page ('owner.category-add', 'Tambah Kategori', 'categories');
    }

    public function materials (): array
    {
        return $this->page ('owner.materials', 'Bahan Baku', 'materials', (new MaterialService ())->materials ());
    }

    public function ingredientAdd (): array
    {
        return $this->page ('owner.ingredient-add', 'Tambah Bahan', 'materials');
    }

    public function saveIngredient (): array
    {
        $name     = trim ((string) ($_POST['name'] ?? ''));
        $category = trim ((string) ($_POST['category'] ?? ''));
        $unit     = (string) ($_POST['unit'] ?? 'g');
        $stock    = (float) ($_POST['stock_qty'] ?? 0);
        $min      = (float) ($_POST['min_qty'] ?? 0);
        $cost     = max (0, (int) ($_POST['cost_per_unit'] ?? 0));

        if ($name !== '' && $category !== '' && in_array ($unit, ['g', 'ml', 'pcs'], true))
        {
            (new \App\Model\MaterialModel ())->create ($name, $category, $unit, $stock, $min, $cost);
        }

        return [
            'status'  => 302,
            'body'    => '',
            'headers' => ['Location: /owner/materials'],
        ];
    }

    public function ojolReversal (): array
    {
        $svc = new OjolService ();

        $gross  = max (0, (int) ($_GET['gross'] ?? 100000));
        $pct    = (float) ($_GET['pct'] ?? 20);
        $target = max (0, (int) ($_GET['target'] ?? 80000));
        $rpct   = (float) ($_GET['rpct'] ?? 20);

        return $this->page ('owner.ojol-reversal', 'Reverse Ojol', 'ojol', [
            'fwd' => $svc->forward ($gross, $pct),
            'rev' => $svc->reverse ($target, $rpct),
        ]);
    }

    public function bep (): array
    {
        return $this->page ('owner.bep', 'BEP Operasional', 'bep', (new BepService ())->bep ());
    }

    public function simulator (): array
    {
        $drink = (string) ($_GET['drink'] ?? 'espresso');
        if (!in_array ($drink, RatioService::DRINKS, true)) {$drink = 'espresso';}

        $servings = max (1, min ((int) ($_GET['servings'] ?? 10), 10000));

        return $this->page ('owner.simulator', 'Simulator Modifier', 'simulator', (new SimulatorService ())->simulate ($drink, $servings));
    }

    public function matrix (): array
    {
        return $this->page ('owner.matrix', 'Menu Engineering', 'matrix', (new MatrixService ())->matrix ());
    }

    public function espresso (): array
    {
        return $this->ratio ('espresso', 'Espresso');
    }

    public function pour (): array
    {
        return $this->ratio ('pour', 'Pour Over');
    }

    public function longblack (): array
    {
        return $this->ratio ('longblack', 'Long Black');
    }

    public function coldbrew (): array
    {
        return $this->ratio ('coldbrew', 'Cold Brew');
    }

    /**
     * Shared ratio shell — one view for all four drinks.
     *
     * @param string $drink One of RatioService::DRINKS
     * @param string $title Topbar title
     * @return array{status:int, body:string, headers:list<string>}
     */
    private function ratio (string $drink, string $title): array
    {
        return $this->page ('owner.ratio', $title, $drink, (new RatioService ())->ratio ($drink));
    }

    public function settings (): array
    {
        $s = (new \App\Model\SettingsModel ())->getSettings ();

        return $this->page ('owner.settings', 'Pengaturan', 'settings', [
            'site_name'        => (string) ($s['site_name'] ?? ''),
            'contact_email'    => (string) ($s['contact_email'] ?? ''),
            'maintenance_mode' => (bool) ($s['maintenance_mode'] ?? false),
        ]);
    }

    public function saveSettings (): array
    {
        $model = new \App\Model\SettingsModel ();

        $name  = trim ((string) ($_POST['site_name'] ?? ''));
        $email = trim ((string) ($_POST['contact_email'] ?? ''));
        $maint = ($_POST['maintenance_mode'] ?? 'false') === 'true';

        if ($name !== '') {$model->set ('site_name', $name);}
        if ($email !== '') {$model->set ('contact_email', $email);}
        $model->set ('maintenance_mode', $maint);

        return [
            'status'  => 302,
            'body'    => '',
            'headers' => ['Location: /owner/settings'],
        ];
    }

    public function guide (): array
    {
        return $this->page ('owner.guide', 'Panduan', 'guide');
    }

    // --- Legacy slug redirect (Indonesian → English) ---
    // Old URLs 301 to their English equivalents, passing the query string
    // through so `?range=30` and friends survive the move.

    private const REDIRECTS = [
        '/owner/riwayat'           => '/owner/orders',
        '/owner/pengeluaran'       => '/owner/expenses',
        '/owner/stok'              => '/owner/stock',
        '/owner/master'            => '/owner/categories',
        '/owner/master/category/add' => '/owner/categories/add',
        '/owner/bahan'             => '/owner/materials',
        '/owner/bahan/add'         => '/owner/materials/add',
        '/owner/revers'            => '/owner/ojol',
        '/owner/sim'               => '/owner/simulator',
        '/owner/pengaturan'        => '/owner/settings',
        '/owner/panduan'           => '/owner/guide',
    ];

    public function redirectLegacy (): array
    {
        $base = (string) parse_url ($this->path (), PHP_URL_PATH);
        $to   = self::REDIRECTS[$base] ?? '/owner';
        $query = $_SERVER['QUERY_STRING'] ?? '';

        return [
            'status'  => 301,
            'body'    => '',
            'headers' => ['Location: ' . $to . ($query === '' ? '' : '?' . $query)],
        ];
    }

    // --- Auth gate ---

    public function authorize (): bool
    {
        if (!parent::authorize ()) {return false;}

        $user = AuthService::getUser ();
        $role = $user['role'] ?? 'owner';

        return $role === 'owner';
    }

    public function authorizeResponse (): ?array
    {
        $current = rawurldecode ((string) ($_SERVER['REQUEST_URI'] ?? '/owner'));
        return [
            'status'  => 302,
            'body'    => '',
            'headers' => ['Location: ' . self::LOGIN_URL . '?redirect_url=' . rawurlencode ($current)],
        ];
    }
}
