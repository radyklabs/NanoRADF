# App Development Standards — NanoRADF Framework

**Version:** 1.0  
**Status:** Authoritative reference for application/module development  
**Audience:** AI agents, app developers, module authors  

---

## 1. Philosophy & Principles

### 1.1 App Layer Role
The `apps/` directory is the **main MVC** — always active, always loaded. It contains your application's routes, controllers, services, models, and views. The framework core (`src/`) never contains app logic.

### 1.2 Module Layer Role
The `modules/` directory is **optional HMVC** — gated by `app.modules=true`. Each module is a self-contained feature package with its own Config, Controllers, Model, Services, Views, and Manifest.

### 1.3 Development Modes (Choose Before Starting)
| Mode | `app.mode` | Description |
|------|------------|-------------|
| **Full** | `full` | Both SSR frontend + headless API in one codebase (default) |
| **Frontend** | `face` | SSR frontend → talks to separate headless backend via HTTP |
| **Headless** | `bone` | Headless API backend only, no SSR frontend |

---

## 2. Application Structure

### 2.1 Required App Directories
```
apps/
├── Config/           # Required - central configuration
│   ├── RoutesConfig.php      # Route table (single source of truth)
│   ├── ModulesConfig.php     # Module registry
│   ├── ThemeConfig.php       # Theme selection
│   ├── AssetsConfig.php      # Asset queues
│   ├── HelperConfig.php      # Helper registry
│   ├── HttpConfig.php        # HTTP client config
│   └── AuthConfig.php        # Auth settings (PIN, rate limit, etc.)
├── Controllers/      # Required - HTTP controllers
├── Services/         # Optional - shared business logic
├── Model/            # Optional - data access
└── Views/            # Optional - app-level views
```

### 2.2 Config File Naming Convention
**All config files in `apps/Config/` must follow `*Config.php` pattern:**
- `RoutesConfig.php` ✅
- `ModulesConfig.php` ✅
- `ThemeConfig.php` ✅
- `AssetsConfig.php` ✅
- `HelperConfig.php` ✅
- `HttpConfig.php` ✅
- `AuthConfig.php` ✅

---

## 3. Controller Development

### 3.1 Choose the Right Base Controller
| Surface | Base Class | Use For |
|---------|------------|---------|
| Public | `System\Controllers\PublicController` | Landing pages, public content, login forms |
| Private | `System\Controllers\PrivateController` | Authenticated user areas, dashboards |
| API | `System\Controllers\ApiController` | JSON endpoints, server-to-server |

### 3.2 Controller Template (Public)
```php
<?php declare (strict_types=1);

namespace App\Controllers;

use System\Controllers\PublicController;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 2).DIRECTORY_SEPARATOR.'.errors');}
    catch (Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class MyController extends PublicController
{
    public function index (): array
    {
        return $this->view ('my.view', [
            'title' => 'Page Title',
        ]);
    }
}
```

### 3.3 Controller Template (Private + Role)
```php
<?php declare (strict_types=1);

namespace App\Controllers;

use System\Controllers\PrivateController;
use System\Services\AuthService;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 2).DIRECTORY_SEPARATOR.'.errors');}
    catch (Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class MyController extends PrivateController
{
    private const LOGIN_URL = '/auth/login';

    public function index (): array
    {
        return $this->view ('my.view', [
            'title' => 'Protected Page',
        ]);
    }

    public function authorize (): bool
    {
        if (!parent::authorize ()) {return false;}

        $user = AuthService::getUser ();
        $role = $user['role'] ?? 'owner';

        return $role === 'myrole'; // or your role logic
    }

    public function authorizeResponse (): ?array
    {
        $current = rawurldecode ((string) ($_SERVER['REQUEST_URI'] ?? '/myroute'));
        return [
            'status'  => 302,
            'body'    => '',
            'headers' => ['Location: ' . self::LOGIN_URL . '?redirect_url=' . rawurlencode ($current)],
        ];
    }
}
```

### 3.4 Controller Template (API)
```php
<?php declare (strict_types=1);

namespace App\Controllers\Api;

use System\Controllers\ApiController;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 3).DIRECTORY_SEPARATOR.'.errors');}
    catch (Throwable $e){$file = basename(__FILE__); exit("404 Forbidden {$file}");}
}

final class MyController extends ApiController
{
    public function list (): array
    {
        return $this->ok([
            'items' => [...],
            'total' => 1,
        ]);
    }

    public function show (string $id): array
    {
        // Validate $id, fetch data
        return $this->ok(['id' => $id, 'data' => ...]);
    }

    public function create (): array
    {
        // Validate input, create
        return $this->ok(['id' => 1, 'message' => 'Created'], 201);
    }
}
```

### 3.5 Key Rules
- **Never `echo`/`exit`/`header()` in controllers** — return response arrays
- **Extend correct base** — determines surface, auth, response format
- **Use `$this->view()` for HTML** — auto-injects assets, resolves layout
- **Use `$this->ok()`/`$this->json()` for API** — consistent envelope
- **Validate all input** — never trust route params or request data

---

## 4. Routing

### 4.1 Route Table (apps/Config/RoutesConfig.php)
```php
return [
    // Public routes
    'GET /' => 'App\Controllers\HomeController::index',
    'GET /about' => 'App\Controllers\HomeController::about',
    
    // Auth routes
    '/auth' => [
        'GET /login'  => 'App\Controllers\AuthController::login',
        'POST /login' => 'App\Controllers\AuthController::login',
        'GET /logout' => 'App\Controllers\AuthController::logout',
    ],
    
    // Private routes (role-gated via controller authorize())
    '/owner' => [
        'GET /' => 'App\Controllers\OwnerController::index',
    ],
    
    '/cashier' => [
        'GET /' => 'App\Controllers\CashierController::index',
    ],
    
    // API routes (gated by app.mode)
    '/api' => [
        'GET /v1/health' => 'App\Controllers\Api\HealthController::index',
        'GET /v1/items'  => 'App\Controllers\Api\ItemController::list',
    ],
];
```

### 4.2 Route Rules
- **Flat format:** `'METHOD /path' => 'Class::method'`
- **Group format:** `'/prefix' => ['METHOD /path' => 'Class::method']`
- **Params:** `{name}` or `{name:regex}` — passed positionally
- **Method matters:** `GET`, `POST`, `PUT`, `DELETE`, `PATCH`
- **HEAD auto-served** from GET (empty body)
- **Order matters:** Exact matches before parametric

---

## 5. Views (Drip Template Engine)

### 5.1 View Locations
| Scope | Path | Namespace |
|-------|------|-----------|
| App | `apps/Views/` | `file` or `folder.file` |
| Module | `modules/<Name>/Views/` | `Module.file` or `Module.folder.file` |
| Framework | `src/Views/` | Via constants only (not dot-notation) |

### 5.2 View Naming
- **Folders:** lowercase (`apps/Views/layouts/`, `modules/Welcome/Views/welcome/`)
- **Files:** `.html` extension (engine appends, never write in code)
- **Dot-notation:** `welcome.index` → `apps/Views/welcome/index.html`
- **Module views:** `Welcome.index` → `modules/Welcome/Views/welcome/index.html`

### 5.3 View Template Structure
```html
<!-- apps/Views/my/view.html -->
@extends('index')  {{-- layout from active theme --}}

@section('content')
    <h1>{{$title}}</h1>
    
    @if($items)
        <ul>
            @foreach($items as $item)
                <li>{{$item}}</li>
            @endforeach
        </ul>
    @endif
    
    @include('shared.partial', ['extra' => $data])
@endsection
```

### 5.4 Drip Syntax Quick Reference
| Syntax | Description |
|--------|-------------|
| `{{$var}}` | Escaped output (auto) |
| `{{!$var!}}` | Raw output (use sparingly) |
| `@extends('layout')` | Extend layout (3rd arg of `view()` wins) |
| `@section('name')` ... `@endsection` | Define section |
| `@yield('name')` | Yield section content |
| `@include('view', $data)` | Include partial |
| `@if`/`@elseif`/`@else`/`@endif` | Conditionals |
| `@foreach`/`@endforeach` | Loops |
| `@class(['base', 'mod' => $cond])` | Conditional classes |
| `{{-- comment --}}` | Dropped at compile |

### 5.5 Critical Rules
- **Never** `htmlspecialchars()` inside `{{ }}` — double-escape error
- **Layout** = 3rd arg of `$this->view()` — no `@layout` in views
- **Missing view** error shows resolved path + "pastikan file ada" + "pastikan menggunakan file html"

---

## 6. Services & Business Logic

### 6.1 Service Pattern
```php
<?php declare (strict_types=1);

namespace App\Services;

use App\Model\MyModel;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 2).DIRECTORY_SEPARATOR.'.errors');}
    catch (Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class MyService
{
    private MyModel $model;

    public function __construct ()
    {
        $this->model = new MyModel();
    }

    public function getData (): array
    {
        return $this->model->fetch();
    }
}
```

### 6.2 BaseService Helper
```php
// In your service extending BaseService
protected function config (string $path, mixed $default = null): mixed
{
    // Dot-notation access to merged config
    // e.g., $this->config('theme.default.public') → 'default'
}
```

### 6.3 Service Rules
- **One class per file**, PascalCase, `final` where possible
- **Inject models in constructor** — not static calls
- **No HTTP logic in services** — controllers handle request/response
- **Return data arrays** — not response objects

---

## 7. Models & Data Access

### 7.1 Model Pattern (v1: Static Data)
```php
<?php declare (strict_types=1);

namespace App\Model;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 2).DIRECTORY_SEPARATOR.'.errors');}
    catch (Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class MyModel extends BaseModel
{
    public function getData (): array
    {
        return [
            'key' => $this->getStaticData('config_key'),
        ];
    }
}
```

### 7.2 BaseModel Helper
```php
// In your model extending BaseModel
protected function getStaticData (string $key): mixed
{
    $data = [
        'app_name'    => 'MyApp',
        'app_version' => '1.0.0',
        'environment' => \System\genv('app.env', 'development'),
    ];
    return $data[$key] ?? null;
}
```

### 7.3 Phase 4: Headless API Client
When `app.mode` is `face` or `full`, models will use `ApiController` HTTP methods:
```php
// In ApiController-extended controller
$response = $this->backendGet('/api/v1/data');
if ($response['ok']) {
    return $response['data'];
}
```

---

## 8. Module Development

### 8.1 Module Structure (Required)
```
modules/MyModule/
├── Manifest.json              # Required
├── Config/
│   ├── RoutesConfig.php       # Module routes
│   └── MyModuleConfig.php     # Module config (gconfig mergeable)
├── Controllers/
│   └── MyController.php       # Extends Public/Private/ApiController
├── Model/
│   └── MyModel.php            # Data access
├── Services/
│   └── MyService.php          # Business logic
└── Views/
    └── mymodule/
        ├── index.html
        └── partial.html
```

### 8.2 Manifest.json Template
```json
{
    "name": "MyModule",
    "version": "1.0.0",
    "description": "Module description",
    "author": "Your Name",
    "enabled": true,
    "access": "public",
    "dependencies": [],
    "provides": {
        "routes": true,
        "config": true,
        "views": true
    }
}
```

### 8.3 Module Config (Mergeable via gconfig)
```php
// modules/MyModule/Config/MyModuleConfig.php
return [
    'name' => 'MyModule',
    'feature_flag' => true,
    'api' => [
        'endpoint' => '/api/v1/mymodule',
    ],
];
```
Access in code: `gconfig('mymodule')` returns merged config.

### 8.4 Module Controller
```php
// modules/MyModule/Controllers/MyController.php
namespace Modules\MyModule\Controllers;

use System\Controllers\PublicController;

final class MyController extends PublicController
{
    public function index (): array
    {
        return $this->view('mymodule.index', [
            'title' => 'My Module',
        ], null, 'MyModule');  // 4th arg = module context
    }
}
```

### 8.5 Module Registration
1. Add to `apps/Config/ModulesConfig.php`:
```php
'MyModule' => [
    'enabled' => true,
    'access'  => 'public',
],
```
2. Routes auto-discovered from `modules/MyModule/Config/RoutesConfig.php`

---

## 9. Configuration

### 9.1 Environment Variables (.env)
```bash
# App mode
app.mode=full
app.modules=true
app.debug=false

# Session
session.cookie_secure=true
session.cookie_httponly=true
session.cookie_samesite=Strict
session.name=MYAPP_SESSID

# Backend (for headless mode)
app.backend_url=https://api.example.com

# Auth
auth.pin_hash.owner=...
auth.pin_hash.cashier=...
```

### 9.2 Accessing Config
```php
// Framework config (src/Config/)
\System\gconfig('assets')['enqueue_styles']

// App config (apps/Config/) - merged over framework
\System\gconfig('theme')['default']['private']

// Module config
\System\gconfig('welcome')['features']['show_features_list']

// Env via genv
\System\genv('app.mode', 'full')
\System\genv('app.backend_url')
```

---

## 10. Security Checklist for App Code

### 10.1 Input Validation
- [ ] Validate all `$_GET`, `$_POST`, `$_REQUEST` at controller entry
- [ ] Validate route params (type, format, range)
- [ ] Reject unknown keys — allowlist only

### 10.2 Output Escaping
- [ ] Use `{{ }}` in Drip views (auto-escape)
- [ ] Never `htmlspecialchars()` inside `{{ }}`
- [ ] Use `{{! !}}` only for vetted non-user HTML

### 10.3 Auth & Session
- [ ] Private controllers extend `PrivateController`
- [ ] API controllers extend `ApiController`
- [ ] Tokens only in `$_SESSION` (never localStorage)
- [ ] CSRF token in all state-changing forms

### 10.4 Headless Communication
- [ ] Server-to-server only (PHP HTTP client)
- [ ] Validate HTTP status (2xx only)
- [ ] Validate JSON schema before rendering
- [ ] No browser `fetch()` for data loading

---

## 11. Testing Your App Code

### 11.1 Test File Location
**All tests in `/tests/`** — never in `apps/` or `modules/`.

### 11.2 Test Patterns
```php
// tests/my_feature_check.php
chdir(dirname(__DIR__) . '/public');
require dirname(__DIR__) . '/public/index.php';

use System\Kernel\Router;

// Test route dispatch
$response = Router::dispatch('GET', '/myroute');
assert($response['status'] === 200);
assert(str_contains($response['body'], 'Expected Content'));
```

### 11.3 Run Tests
```bash
php tests/smoke_check.php
php tests/route_check.php
php tests/view_check.php
php tests/assets_check.php
php tests/auth_check.php
# ... your custom test
```

---

## 12. Common Patterns & Snippets

### 12.1 Redirect Response
```php
private function redirect (string $url): array
{
    return ['status' => 302, 'body' => '', 'headers' => ['Location: ' . $url]];
}
```

### 12.2 Get Current Request Info
```php
$method = \System\gserver('request.method', 'GET');
$path   = \System\gserver('request.uri', '/');
$ip     = \System\gserver('request.ip');
```

### 12.3 CSRF Token in View
```html
<input type="hidden" name="_csrf" value="{{csrf_token()}}">
```

### 12.4 Asset URLs in View
```html
{{!$head!}}  {{-- styles in <head> --}}
{{!$foot!}}  {{-- scripts before </body> --}}
```

### 12.5 Conditional Classes
```html
<div @class(['card', 'card--featured' => $featured])>...</div>
```

---

## 13. Do's and Don'ts

| ✅ Do | ❌ Don't |
|-------|----------|
| Extend correct base controller | Put business logic in `src/` |
| Use `$this->view()` for HTML | `echo` or `exit` in controllers |
| Validate all input | Trust route params or request data |
| Use `{{ }}` for output | `htmlspecialchars()` in Drip views |
| Keep config in `*Config.php` | Hardcode values in logic |
| Write tests in `/tests/` | Put tests in `apps/` or `modules/` |
| Follow `*Config.php` naming | Use random config file names |
| Use `genv()` for env access | Use `getenv()` or `$_ENV` directly |
| Return response arrays | Modify global state in services |

---

## 14. Reference: Key Files to Know

| File | Purpose |
|------|---------|
| `apps/Config/RoutesConfig.php` | Your route table |
| `apps/Config/ModulesConfig.php` | Module registry |
| `apps/Config/ThemeConfig.php` | Theme selection |
| `apps/Config/AssetsConfig.php` | Asset queues |
| `apps/Config/AuthConfig.php` | Auth settings |
| `src/Kernel/Controller.php` | Base controller methods |
| `src/Services/ViewsService.php` | View resolution logic |
| `src/Services/AssetsService.php` | Asset resolution |
| `src/Kernel/Session.php` | Session lifecycle |
| `src/Services/AuthService.php` | Token storage |
| `src/Services/CSRFService.php` | CSRF protection |

---

*This document is the authoritative reference for application and module development on NanoRADF. All AI agents and app developers must follow these standards.*