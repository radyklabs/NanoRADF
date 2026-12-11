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

return [
    'GET /'                         => 'App\Controllers\CustomerController::index',

    '/owner' => [
        'GET /'                     => 'App\Controllers\OwnerController::index',
        'GET /riwayat'              => 'App\Controllers\OwnerController::riwayat',
        'GET /menu'                 => 'App\Controllers\OwnerController::menu',
        'GET /menu/edit'            => 'App\Controllers\OwnerController::menuEdit',
        'GET /hpp'                  => 'App\Controllers\OwnerController::hpp',
        'GET /stok'                 => 'App\Controllers\OwnerController::stok',
        'GET /pengeluaran'          => 'App\Controllers\OwnerController::pengeluaran',
        'GET /master'               => 'App\Controllers\OwnerController::master',
        'GET /master/category/add'  => 'App\Controllers\OwnerController::categoryAdd',
        'GET /bahan'                => 'App\Controllers\OwnerController::bahan',
        'GET /bahan/add'            => 'App\Controllers\OwnerController::ingredientAdd',
        'GET /revers'               => 'App\Controllers\OwnerController::revers',
        'GET /bep'                  => 'App\Controllers\OwnerController::bep',
        'GET /sim'                  => 'App\Controllers\OwnerController::sim',
        'GET /matrix'               => 'App\Controllers\OwnerController::matrix',
        'GET /espresso'             => 'App\Controllers\OwnerController::espresso',
        'GET /pour'                 => 'App\Controllers\OwnerController::pour',
        'GET /longblack'            => 'App\Controllers\OwnerController::longblack',
        'GET /coldbrew'             => 'App\Controllers\OwnerController::coldbrew',
        'GET /pengaturan'           => 'App\Controllers\OwnerController::pengaturan',
        'GET /panduan'              => 'App\Controllers\OwnerController::panduan',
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
