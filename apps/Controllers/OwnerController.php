<?php declare (strict_types=1);

namespace App\Controllers;

use System\Controllers\PrivateController;
use App\Services\DashboardService;
use App\Services\MenuService;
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
        $dashboard = (new DashboardService ())->beranda ();

        return $this->page ('owner.index', 'Beranda', 'beranda', $dashboard);
    }

    public function riwayat (): array
    {
        // ponytail: range is a public GET param — whitelist to the two
        // selectors (7/30) or fall back to 7; no open-ended query here.
        $raw   = $_GET['range'] ?? '7';
        $range = in_array ($raw, ['7', '30'], true) ? (int) $raw : 7;

        $data = (new DashboardService ())->riwayat ($range);

        return $this->page ('owner.riwayat', 'Riwayat Pesanan', 'riwayat', $data);
    }

    public function menu (): array
    {
        return $this->page ('owner.menu', 'Menu', 'menu', (new MenuService ())->menu ());
    }

    public function menuEdit (): array
    {
        return $this->page ('owner.menu-edit', 'Edit Menu', 'menu');
    }

    public function hpp (): array
    {
        return $this->page ('owner.hpp', 'HPP & Margin', 'hpp', (new MenuService ())->hpp ());
    }

    public function stok (): array
    {
        return $this->page ('owner.stok', 'Stok Bahan', 'stok');
    }

    public function pengeluaran (): array
    {
        return $this->page ('owner.pengeluaran', 'Pengeluaran', 'pengeluaran');
    }

    public function master (): array
    {
        return $this->page ('owner.master', 'Kategori Bahan', 'master');
    }

    public function categoryAdd (): array
    {
        return $this->page ('owner.category-add', 'Tambah Kategori', 'master');
    }

    public function bahan (): array
    {
        return $this->page ('owner.bahan', 'Bahan Baku', 'bahan');
    }

    public function ingredientAdd (): array
    {
        return $this->page ('owner.ingredient-add', 'Tambah Bahan', 'bahan');
    }

    public function revers (): array
    {
        return $this->page ('owner.revers', 'Reverse Ojol', 'revers');
    }

    public function bep (): array
    {
        return $this->page ('owner.bep', 'BEP Operasional', 'bep');
    }

    public function sim (): array
    {
        return $this->page ('owner.sim', 'Simulator Modifier', 'sim');
    }

    public function matrix (): array
    {
        return $this->page ('owner.matrix', 'Menu Engineering', 'matrix');
    }

    public function espresso (): array
    {
        return $this->page ('owner.espresso', 'Espresso', 'espresso');
    }

    public function pour (): array
    {
        return $this->page ('owner.pour', 'Pour Over', 'pour');
    }

    public function longblack (): array
    {
        return $this->page ('owner.longblack', 'Long Black', 'longblack');
    }

    public function coldbrew (): array
    {
        return $this->page ('owner.coldbrew', 'Cold Brew', 'coldbrew');
    }

    public function pengaturan (): array
    {
        return $this->page ('owner.pengaturan', 'Pengaturan', 'pengaturan');
    }

    public function panduan (): array
    {
        return $this->page ('owner.panduan', 'Panduan', 'panduan');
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
