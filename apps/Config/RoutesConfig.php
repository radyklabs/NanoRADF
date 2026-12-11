<?php declare (strict_types=1);

/**
 * Every URL the application answers, and who answers it.
 * --
 * One table, one place to look. Each line pairs a method and path with the
 * controller action that handles it, so adding a page means adding a line here
 * rather than hunting through the code.
 *
 * Two ways to write an entry:
 *
 * - Flat, for a single address:
 *   `'GET /hello/{name}' => 'App\Controllers\HomeController::hello'`
 * - Grouped under a shared prefix, so the prefix is not repeated:
 *   `'/admin' => ['prefix' => '/admin', 'routes' => ['GET /dashboard' => ...]]`
 *   Inner keys may carry the method or leave it out, in which case GET is
 *   assumed.
 *
 * A `{name}` part of the path is required and matches one segment;
 * `{name:regex}` narrows what that segment may be. When two entries could
 * match the same request, the one without placeholders wins. Captured values
 * are handed to the action in the order they appear in the path.
 *
 * @package     NanoRADF
 * @author      RADLabs Development Team
 * @copyright   Radlabs Studio (c) 1986 - 2026
 * @since       0.0.1
 */

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 2).DIRECTORY_SEPARATOR.'.errors');}
    catch (Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

$customer = 'App\Controllers\CustomerController';
$owner    = 'App\Controllers\OwnerController';
$cashier  = 'App\Controllers\CashierController';

return [
    'GET /'                         => "{$customer}::index",

    '/owner' => [
        'GET /'                     => "{$owner}::index",
        'GET /orders'              => "{$owner}::orders",
        'GET /menu'                => "{$owner}::menu",
        'GET /menu/edit'           => "{$owner}::menuEdit",
        'POST /menu/edit'          => "{$owner}::saveMenuEdit",
        'GET /hpp'                 => "{$owner}::hpp",
        'GET /stock'               => "{$owner}::stock",
        'GET /expenses'            => "{$owner}::expenses",
        'GET /categories'          => "{$owner}::categories",
        'GET /categories/add'      => "{$owner}::categoryAdd",
        'GET /materials'           => "{$owner}::materials",
        'GET /materials/add'       => "{$owner}::ingredientAdd",
        'POST /materials/add'      => "{$owner}::saveIngredient",
        'GET /ojol'                => "{$owner}::ojolReversal",
        'GET /bep'                 => "{$owner}::bep",
        'GET /simulator'           => "{$owner}::simulator",
        'GET /matrix'              => "{$owner}::matrix",
        'GET /espresso'            => "{$owner}::espresso",
        'GET /pour'                => "{$owner}::pour",
        'GET /longblack'           => "{$owner}::longblack",
        'GET /coldbrew'            => "{$owner}::coldbrew",
        'GET /settings'            => "{$owner}::settings",
        'POST /settings'           => "{$owner}::saveSettings",
        'GET /guide'               => "{$owner}::guide",

        // Legacy Indonesian slugs — 301 to the English equivalents above.
        'GET /riwayat'             => "{$owner}::redirectLegacy",
        'GET /stok'               => "{$owner}::redirectLegacy",
        'GET /pengeluaran'        => "{$owner}::redirectLegacy",
        'GET /master'             => "{$owner}::redirectLegacy",
        'GET /master/category/add' => "{$owner}::redirectLegacy",
        'GET /bahan'              => "{$owner}::redirectLegacy",
        'GET /bahan/add'          => "{$owner}::redirectLegacy",
        'GET /revers'             => "{$owner}::redirectLegacy",
        'GET /sim'                => "{$owner}::redirectLegacy",
        'GET /pengaturan'         => "{$owner}::redirectLegacy",
        'GET /panduan'            => "{$owner}::redirectLegacy",
    ],

    '/cashier' => [
        'GET /'                     => 'App\Controllers\CashierController::index',
    ],

    '/auth' => [
        'GET /login'                => 'App\Controllers\AuthController::login',
        'POST /login'               => 'App\Controllers\AuthController::login',
        'GET /logout'               => 'App\Controllers\AuthController::logout',
    ],
    // 'GET /owner'                    => 'App\Controllers\OwnerController::index',
    // 'GET /cashier'                  => 'App\Controllers\CashierController::index',
    // 'GET /home'                     => 'App\Controllers\HomeController::index',
    // 'GET /hello/{name}'             => 'App\Controllers\HomeController::hello',
    // 'GET /page/{line}'              => 'App\Controllers\HomeController::page',
    // 'GET /ping'                     => 'App\Controllers\PingController::index',
    // 'GET /status/{code:[45]\d\d}'   => 'App\Controllers\PingController::fail',

    // API routes — only loaded when app.mode is 'bone' or 'full'
    '/api' => [
        'GET /v1/health'     => 'App\Controllers\Api\HealthController::index',
        'GET /v1/users'      => 'App\Controllers\Api\UserController::list',
        'GET /v1/users/{id}' => 'App\Controllers\Api\UserController::show',
        'POST /v1/users'     => 'App\Controllers\Api\UserController::create',
        'PUT /v1/users/{id}' => 'App\Controllers\Api\UserController::update',
        'DELETE /v1/users/{id}' => 'App\Controllers\Api\UserController::delete',
        'GET /v1/posts'      => 'App\Controllers\Api\PostController::list',
        'GET /v1/posts/{id}' => 'App\Controllers\Api\PostController::show',
        'POST /v1/posts'     => 'App\Controllers\Api\PostController::create',
        'PUT /v1/posts/{id}' => 'App\Controllers\Api\PostController::update',
        'DELETE /v1/posts/{id}' => 'App\Controllers\Api\PostController::delete',
    ],
];
