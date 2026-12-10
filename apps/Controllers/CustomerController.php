<?php declare (strict_types=1);

namespace App\Controllers;

use System\Controllers\PublicController;

class CustomerController extends PublicController
{
    public function index(): array
    {
        return $this->view ('customer.index', [
            'title' => 'Customer Page',
        ]);
    }
}