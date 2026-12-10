# Quick Reference — NanoRADF Framework

**Version:** 1.0  
**Status:** Quick lookup tables for common tasks  

---

## 1. Namespace & Directory Mapping

| Namespace | Directory | Always Active? |
|-----------|-----------|----------------|
| `System\...` | `src/` | ✅ Yes |
| `App\...` | `apps/` | ✅ Yes |
| `Modules\...` | `modules/` | ✅ Yes |
| `Modules\<Name>\...` | `modules/<Name>/` | ⚠️ Gated by `app.modules=true` |

---

## 2. Base Controller Selection

| Use Case | Extend | Auth | Response |
|----------|--------|------|----------|
| Public page | `System\Controllers\PublicController` | None | HTML |
| Authenticated user | `System\Controllers\PrivateController` | Session | HTML |
| JSON API | `System\Controllers\ApiController` | Bearer | JSON |
| Module public | `System\Controllers\PublicController` | None | HTML |
| Module private | `System\Controllers\PrivateController` | Session + role | HTML |

---

## 3. Response Shape

### HTML Response (Public/Private)
```php
return [
    'status'  => 200,
    'body'    => '<html>...</html>',
    'headers' => ['X-Custom: value'],
];
```

### JSON Response (API)
```php
return $this->ok(['data' => [...], 'total' => 1], 200);
// → {"ok":true,"data":{...},"status":200}

return $this->error('Not found', 404);
// → {"ok":false,"error":"Not found","status":404}
```

### Redirect Response
```php
return [
    'status'  => 302,
    'body'    => '',
    'headers' => ['Location: /target'],
];
```

---

## 4. View Naming (Dot-Notation)

| Name | Resolves To |
|------|-------------|
| `myview` | `apps/Views/myview.html` |
| `folder.myview` | `apps/Views/folder/myview.html` |
| `Welcome.index` | `modules/Welcome/Views/welcome/index.html` |
| `Welcome.folder.myview` | `modules/Welcome/Views/welcome/folder/myview.html` |

**Rules:**
- No `.html` in code (engine appends)
- Leading capital = module
- Folders lowercase
- Missing view error: "pastikan file ada" + "pastikan menggunakan file html"

---

## 5. Drip Template Syntax

| Syntax | Description |
|--------|-------------|
| `{{$var}}` | Auto-escaped |
| `{{!$var!}}` | Raw (opt-out) |
| `@extends('layout')` | Extend layout |
| `@section('name')` ... `@endsection` | Define section |
| `@yield('name')` | Yield section |
| `@include('view', $data)` | Include partial |
| `@if` / `@elseif` / `@else` / `@endif` | Conditionals |
| `@foreach` / `@endforeach` | Loops |
| `@class(['base', 'mod' => $cond])` | Conditional classes |
| `{{-- comment --}}` | Dropped at compile |
| `@enqueueStyles` / `@enqueueScripts` | Asset directives |
| `@style` ... `@endstyle` / `@script` ... `@endscript` | Inline assets |

---

## 6. Config Access

```php
// Framework config
\System\gconfig('assets')['enqueue_styles']

// App config (merged over framework)
\System\gconfig('theme')['default']['private']

// Module config
\System\gconfig('welcome')['features']['show_features_list']

// Env (typed)
\System\genv('app.mode', 'full')
\System\genv('app.backend_url')

// Dot-notation
\System\genv('session.cookie_secure', true)
```

---

## 7. Session & Auth

### Session Methods
| Method | Starts Session? |
|--------|----------------|
| `Session::get(key, default)` | ❌ No (reader) |
| `Session::set(key, value)` | ✅ Yes (writer) |
| `Session::has(key)` | ❌ No (reader) |
| `Session::forget(key)` | ✅ Yes (writer) |
| `Session::regenerate()` | ✅ Yes (writer) |
| `Session::destroy()` | ✅ Yes (writer) |

### AuthService Methods
| Method | Description |
|--------|-------------|
| `setTokens(access, refresh, expires, user)` | Store tokens in session |
| `getAccessToken()` | Get unexpired token or null |
| `getRefreshToken()` | Get refresh token |
| `getUser()` | Get user data |
| `isAuthenticated()` | Bool: valid token exists |
| `canRefresh()` | Bool: expired but refresh token |
| `getExpiresAt()` | Int: expiry timestamp |
| `clear()` | Remove tokens from session |

### CSRF
| Method | Description |
|--------|-------------|
| `CSRFService::token()` | Get/create session token |
| `CSRFService::validateRequest()` | Gate in Router::run() |
| `CSRFService::regenerate()` | Hook after privilege change |

---

## 8. Common Controller Snippets

### Get Request Info
```php
$method = \System\gserver('request.method', 'GET');
$path   = \System\gserver('request.uri', '/');
$ip     = \System\gserver('request.ip');
```

### Redirect
```php
private function redirect (string $url): array
{
    return ['status' => 302, 'body' => '', 'headers' => ['Location: ' . $url]];
}
```

### View with Data
```php
return $this->view ('my.view', [
    'title' => 'Page Title',
    'items' => $items,
], null, 'MyModule');  // 4th arg = module context (optional)
```

### API Backend Call
```php
$response = $this->backendGet('/api/v1/data');
if ($response['ok']) {
    $data = $response['data'];
    return $this->ok($data);
}
return $this->error($response['error'] ?? 'Unknown error', 502);
```

---

## 9. Route Table Format

```php
return [
    // Flat
    'GET /' => 'App\Controllers\HomeController::index',
    
    // Grouped
    '/admin' => [
        'GET /dashboard' => 'App\Controllers\AdminController::dashboard',
        'GET /users'     => 'App\Controllers\AdminController::users',
    ],
    
    // With params
    'GET /user/{id:\d+}' => 'App\Controllers\UserController::show',
    
    // API
    '/api' => [
        'GET /v1/health' => 'App\Controllers\Api\HealthController::index',
    ],
];
```

---

## 10. Module Manifest Template

```json
{
    "name": "MyModule",
    "version": "1.0.0",
    "description": "Module description",
    "author": "Author Name",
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

---

## 11. Security Headers (Auto-Added)

| Header | Value |
|--------|-------|
| X-Content-Type-Options | nosniff |
| X-Frame-Options | DENY |
| Referrer-Policy | strict-origin-when-cross-origin |
| Strict-Transport-Security | max-age=31536000 (HTTPS only) |
| Content-Security-Policy | JSON: `default-src 'none'` / HTML: `default-src 'self'` |

---

## 12. Test Commands

```bash
# Full suite
php tests/smoke_check.php
php tests/assets_check.php
php tests/view_check.php
php tests/route_check.php
php tests/layout_check.php
php tests/bootstrap_probe.php
php tests/auth_check.php
php tests/pin_login_check.php

# Individual probes
php tests/url_exists_test.php
php tests/urlprettify_test.php
```

---

## 13. Git Conventions

| Type | Use |
|------|-----|
| `feat:` | New feature/capability |
| `fix:` | Defect/bug fix |
| `docs:` | Documentation only |
| `refactor:` | Code restructuring, no behavior change |
| `test:` | Test additions/changes |
| `chore:` | Maintenance, tooling, config |
| `security:` | Security fix |

**Rules:**
- No `Co-authored-by:` trailers
- One task = one commit
- Stage specific files: `git add <files>`
- Push to current branch on `origin`

---

## 14. Emergency Stop Triggers

| Trigger | Action |
|---------|--------|
| Test fails unexpectedly | STOP, report, wait |
| Git shows unexpected changes | STOP, report, wait |
| Breaking change discovered | STOP, report, wait |
| Constant/function not found | STOP, report, wait |
| Uncertainty > 10% | STOP, ask user |
| User says "stop"/"wait" | STOP IMMEDIATELY, no more output |

---

## 15. Key File Locations

| File | Purpose |
|------|---------|
| `public/index.php` | Front controller |
| `public/nanoradf` | Gateway |
| `.config` | Bootstrap config |
| `.supports` | Global helpers |
| `.structures` | Path/namespace constants |
| `src/Kernel/Boot.php` | Autoloader |
| `src/Kernel/Router.php` | Route matching |
| `src/Kernel/Dispatcher.php` | Request dispatch |
| `src/Kernel/Controller.php` | Base controller |
| `src/Kernel/Session.php` | Session lifecycle |
| `src/Controllers/PublicController.php` | Public base |
| `src/Controllers/PrivateController.php` | Private base |
| `src/Controllers/ApiController.php` | API base |
| `src/Services/AuthService.php` | Token storage |
| `src/Services/CSRFService.php` | CSRF protection |
| `src/Services/AssetsService.php` | Asset resolution |
| `src/Services/ViewsService.php` | View resolution |
| `src/Services/DripService.php` | Template compiler |
| `src/Services/HttpService.php` | HTTP client |
| `apps/Config/RoutesConfig.php` | Route table |
| `apps/Config/ModulesConfig.php` | Module registry |
| `tests/` | All test files |

---

*Quick reference for common tasks. For complete standards, see `CORE_DEVELOPMENT_STANDARDS.md` and `APP_DEVELOPMENT_STANDARDS.md`.*