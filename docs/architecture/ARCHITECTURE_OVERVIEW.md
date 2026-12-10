# Architecture Overview — NanoRADF Framework

**Version:** 1.0  
**Status:** Authoritative architecture reference  

---

## 1. High-Level Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                        NANORADF FRAMEWORK                        │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  ┌──────────────┐    ┌──────────────┐    ┌──────────────┐      │
│  │   PUBLIC     │    │   PRIVATE    │    │     API      │      │
│  │  (face)      │    │  (bone)      │    │  (bone)      │      │
│  └──────┬───────┘    └──────┬───────┘    └──────┬───────┘      │
│         │                   │                   │               │
│         ▼                   ▼                   ▼               │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │                    DISPATCHER                             │  │
│  │  Assets → Router → Controller → View/JSON Response       │  │
│  └──────────────────────────────────────────────────────────┘  │
│         │                   │                   │               │
│         ▼                   ▼                   ▼               │
│  ┌──────────────┐    ┌──────────────┐    ┌──────────────┐      │
│  │  PublicController  │  PrivateController  │  ApiController   │  │
│  └──────────────┘    └──────────────┘    └──────────────┘      │
│         │                   │                   │               │
│         └───────────────────┼───────────────────┘               │
│                             ▼                                   │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │                    APPLICATION LAYER                       │  │
│  │  apps/ (App\...)          modules/ (Modules\...)          │  │
│  │  Controllers, Services, Models, Views, Config             │  │
│  └──────────────────────────────────────────────────────────┘  │
│                             │                                   │
│         ┌───────────────────┼───────────────────┐               │
│         ▼                   ▼                   ▼               │
│  ┌──────────────┐    ┌──────────────┐    ┌──────────────┐      │
│  │   VIEWS      │    │   ASSETS     │    │   HTTP       │      │
│  │  (Drip)      │    │  (AssetsSvc) │    │  (HttpSvc)   │      │
│  └──────────────┘    └──────────────┘    └──────────────┘      │
│                             │                                   │
│         ┌───────────────────┼───────────────────┐               │
│         ▼                   ▼                   ▼               │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │                    FRAMEWORK CORE                          │  │
│  │  Kernel (Boot, Router, Dispatcher, Session)               │  │
│  │  Helpers (interlace, genv, gserver, pathify, ...)         │  │
│  │  Contracts (Interfaces, Traits)                           │  │
│  └──────────────────────────────────────────────────────────┘  │
│                             │                                   │
│         ┌───────────────────┼───────────────────┐               │
│         ▼                   ▼                   ▼               │
│  ┌──────────────┐    ┌──────────────┐    ┌──────────────┐      │
│  │  BOOTSTRAP   │    │   CONFIG     │    │   ERRORS     │      │
│  │  (.config,   │    │  (gconfig,   │    │  (.errors,   │      │
│  │  .supports,  │    │   genv)      │    │   is_debug)  │      │
│  │  .structures)│    │              │    │              │      │
│  └──────────────┘    └──────────────┘    └──────────────┘      │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
```

---

## 2. Request Lifecycle

```
HTTP Request
    │
    ▼
public/index.php (Front Controller)
    │
    ▼
public/nanoradf (Gateway)
    │  ├─ Defines basepath, publicpath, sep
    │  ├─ Loads .config → .supports → .structures
    │  ├─ Validates $application_folder, $system_folder, $modules_folder
    │  └─ Calls Boot::initiate()
    ▼
Boot::initiate()
    │  ├─ Loads helper files (src/Config/HelperConfig + apps/Config/HelperConfig)
    │  └─ Registers PSR-4 autoloader (3 roots: System, App, Modules)
    ▼
Dispatcher::handle()
    │  ├─ Session::start() (lazy - writer starts, reader never)
    │  ├─ Normalize method + path
    │  ├─ Dispatch assets first (masked URLs intercept before routing)
    │  ├─ Router::dispatch(method, path)
    │  │    ├─ Match route from apps/Config/RoutesConfig.php
    │  │    ├─ Merge module routes (if app.modules=true)
    │  │    ├─ Instantiate controller
    │  │    ├─ Set $controller->action
    │  │    ├─ Call $controller->authorize()
    │  │    │    ├─ true → proceed
    │  │    │    └─ false → $controller->authorizeResponse() or 403
    │  │    ├─ Call controller action
    │  │    └─ Return response array
    │  └─ Dispatcher::emit(response)
    │       ├─ Security headers (CSP, HSTS, X-Frame-Options, etc.)
    │       ├─ Status + Content-Type
    │       └─ Body
    ▼
HTTP Response
```

---

## 3. Three-Surface Architecture

### 3.1 Surface Definitions

| Surface | Controller Base | Auth | Response | Use Case |
|---------|-----------------|------|----------|----------|
| **Public** | `PublicController` | None | HTML (Drip) | Landing, login, public content |
| **Private** | `PrivateController` | Session token | HTML (Drip) | Dashboards, admin, user areas |
| **API** | `ApiController` | Bearer token | JSON | Server-to-server, headless |

### 3.2 Surface Resolution
```php
// Controller::getSurface() uses class hierarchy:
class PublicController extends Controller {}     // → 'public'
class PrivateController extends Controller {}    // → 'private'
class ApiController extends Controller {}        // → 'api'

// Affects:
// - Which theme layout (public vs private)
// - Auth guard behavior
// - Response format (HTML vs JSON)
// - CSP policy
```

---

## 4. Two-Root Autoload System

### 4.1 Always Active Roots
```php
// Boot::autoloader() resolves:
System\...   → src/           // Framework core
App\...      → apps/          // Main MVC (ALWAYS)
Modules\...  → modules/       // Optional HMVC (ALWAYS)
```

### 4.2 `app.modules` Toggle
| Setting | Effect |
|---------|--------|
| `true` | Registers per-module folder templates (`controllersfmod`, `modelfmod`, etc.) |
| `false`/absent | Templates unregistered, but `Modules\...` root still resolves |

**Key insight:** Module classes always autoload. `app.modules` only controls route registration and view resolution context.

---

## 5. Module System (HMVC)

### 5.1 Module Contract
```
modules/<Name>/
├── Manifest.json          # Identity, enabled, access mode
├── Config/                # Module config (mergeable via gconfig)
├── Controllers/           # HTTP controllers
├── Model/                 # Data access
├── Services/              # Business logic
└── Views/                 # View files (.html)
```

### 5.2 Module Registration
1. `Manifest.json` declares module
2. `apps/Config/ModulesConfig.php` enables it (`'enabled' => true`)
3. Routes auto-discovered from `Config/RoutesConfig.php`
4. Config merged via `gconfig('modulename')`
5. Views resolved with module context (`Module.view`)

### 5.3 Access Modes
| Mode | Routes | Autoload |
|------|--------|----------|
| `public` | Registered | Yes |
| `internal` | Not registered | Yes |
| `disabled` | Not registered | Yes (PSR-4 only) |

---

## 6. View System (Drip Template Engine)

### 6.1 Resolution Algorithm
```
View name: "welcome.index" (context=null)
    │
    ├─ No leading capital → app view
    ├─ Split: ["welcome", "index"]
    ├─ Base: viewsfapp (apps/Views/)
    └─ Path: apps/Views/welcome/index.html

View name: "Welcome.index" (context="Welcome")
    │
    ├─ Leading capital → module view
    ├─ Module: "Welcome", rest: ["index"]
    ├─ Check: app.modules === true
    ├─ Base: modulesf/Welcome/Views/
    └─ Path: modules/Welcome/Views/welcome/index.html
```

### 6.2 Layout Resolution
1. Explicit `$layout` argument (wins)
2. Active theme's `index.html` (`<theme>/index.html`)
3. No fallback to `src/Views/Layouts/`

### 6.3 Asset Injection
Every view receives:
```php
[
    'head'      => AssetsService::renderFaceStyles(),
    'foot'      => AssetsService::renderFaceScripts(),
    'bone_head' => AssetsService::renderBoneStyles(),
    'bone_foot' => AssetsService::renderBoneScripts(),
]
```
Used in theme layout: `{{!$head!}}`, `{{!$foot!}}`, etc.

---

## 7. Asset System

### 7.1 Configuration
```php
// apps/Config/AssetsConfig.php
return [
    'enqueue_styles'  => ['style'],
    'enqueue_scripts' => [],
    'bone_enqueue_styles'  => [],
    'bone_enqueue_scripts' => [],
    'register_styles' => [
        ['id' => 'style', 'path' => 'css/style.css'],
    ],
    'register_scripts' => [],
    'mask_urls' => [
        '/css/{*}' => 'public/themes/{face_theme_active_name}/css/{*}',
        '/js/{*}'  => 'public/themes/{face_theme_active_name}/js/{*}',
        '/system/css/{*}' => 'src/Views/Tokens/{*}',
        '/assets/css/{*}' => 'apps/Themes/{bone_theme_active_name}/css/{*}',
    ],
];
```

### 7.2 Resolution Flow
```
Request: /css/style.css
    │
    ▼
Dispatcher::dispatchAssets()
    │
    ▼
AssetsService::resolve()
    │
    ├─ Match against mask_urls patterns (segment prefix matching)
    ├─ Resolve theme placeholders
    ├─ Check file exists + realpath within basepath
    └─ Return {file, mime, modified}
    │
    ▼
AssetsService::serveAsset()
    │
    ├─ Conditional GET (ETag, If-Modified-Since → 304)
    ├─ Security headers
    └─ Stream file
```

---

## 8. Session & Authentication

### 8.1 Session Lifecycle (D17)
```
Reader (Session::get, has)
    │
    ├─ Check session_status() === PHP_SESSION_ACTIVE
    ├─ If active: return $_SESSION[key]
    └─ If inactive: return default (NEVER start)

Writer (Session::set, forget, regenerate, destroy)
    │
    └─ Call Session::start() → session_set_cookie_params() → session_start()
```

### 8.2 AuthService Scope (D18)
```
Storage ONLY:
├─ setTokens(access, refresh, expires, user)
├─ getAccessToken() → string|null
├─ getRefreshToken() → string|null
├─ getUser() → array
├─ isAuthenticated() → bool
├─ canRefresh() → bool
├─ getExpiresAt() → int|null
└─ clear()

NOT included: refresh(), login(), logout() — app/module responsibility
```

### 8.3 CSRF Protection
- Token stored in session
- `CSRFService::validateRequest()` in `Router::run()` for POST/PUT/PATCH/DELETE
- `CSRFService::regenerate()` hook for module login
- Form embed: `<input name="_csrf" value="{{csrf_token()}}">`

---

## 9. Configuration System

### 9.1 Loading Order
```
1. .env → process env (via .starter)
2. Framework config: src/Config/*.php
3. App config: apps/Config/*.php (overrides framework)
4. Module config: modules/*/Config/*.php (merged via gconfig)
```

### 9.2 Access Patterns
```php
// Framework config
\System\gconfig('assets')['enqueue_styles']

// App config (merged)
\System\gconfig('theme')['default']['private']

// Module config
\System\gconfig('welcome')['features']['show_features_list']

// Env (typed)
\System\genv('app.mode', 'full')
\System\genv('app.backend_url')
```

---

## 10. Runtime Modes (app.mode)

| Mode | Value | Surfaces Active | Description |
|------|-------|-----------------|-------------|
| **Full** | `full` | Public + Private + API | Default - both SSR and headless |
| **Frontend** | `face` | Public + Private | SSR only, talks to headless backend |
| **Headless** | `bone` | API only | API backend, no SSR |

**Gating in RoutesConfig:**
```php
// API routes only loaded when app.mode is 'bone' or 'full'
'/api' => [
    'GET /v1/health' => 'App\Controllers\Api\HealthController::index',
    // ...
],
```

---

## 11. Error Handling

### 11.1 Error Disclosure (D11)
- **Single switch:** `app.debug` → `is_debug()` helper
- **Production:** Generic 500 body, details logged to `storage/logs/system.log`
- **Development:** `message in file:line` shown in response

### 11.2 Error Page Rendering (D22)
```
Router::dispatch() throws RuntimeException (404/405)
    │
    ▼
Dispatcher::handle() catches
    │
    ├─ CLI (php_sapi_name() === 'cli') → inline markup
    └─ Web → Dispatcher::errorPage() → DripService::renderFile()
         │
         ├─ src/Views/Errors/404.html (or 500.html)
         └─ No layout wrapper (theme might be broken)
```

---

## 12. Security Architecture

### 12.1 Trust Boundaries
```
┌────────────────────────────────────────────────────────────┐
│                      USER INPUT                            │
│  $_GET, $_POST, $_REQUEST, $_FILES, $_SERVER, CLI args    │
└──────────────────────────┬─────────────────────────────────┘
                           │ VALIDATE at boundary
                           ▼
┌────────────────────────────────────────────────────────────┐
│                    CONTROLLER LOGIC                        │
│  Route params (validated), Service calls, Model access    │
└──────────────────────────┬─────────────────────────────────┘
                           │ ESCAPE at output
                           ▼
┌────────────────────────────────────────────────────────────┐
│                      OUTPUT                                │
│  Drip {{ }} (auto-escape), JSON envelope, Asset URLs      │
└────────────────────────────────────────────────────────────┘
```

### 12.2 Security Headers (All Responses)
| Header | Value |
|--------|-------|
| X-Content-Type-Options | nosniff |
| X-Frame-Options | DENY |
| Referrer-Policy | strict-origin-when-cross-origin |
| Strict-Transport-Security | max-age=31536000 (HTTPS only) |
| Content-Security-Policy | Differentiated JSON vs HTML |

---

## 13. Headless Communication (Phase 4)

### 13.1 Server-to-Server Only
```
Browser                    Frontend (NanoRADF)              Backend (Headless)
   │                            │                                │
   │  HTTP Request              │                                │
   ├───────────────────────────►│                                │
   │                            │  PHP HTTP Client (cURL)        │
   │                            ├──────────────────────────────►│
   │                            │  Validate status + schema      │
   │                            │◄──────────────────────────────┤
   │                            │  Render HTML with data         │
   │  HTML Response             │                                │
   ◄────────────────────────────┤                                │
```

### 13.2 HttpService (ApiController)
```php
// In ApiController-extended controller
$response = $this->backendGet('/api/v1/data');
$response = $this->backendPost('/api/v1/data', $body);
$response = $this->backendRequest('PUT', '/api/v1/data', $body);

// Response shape:
['ok' => true, 'data' => ..., 'status' => 200]
['ok' => false, 'error' => '...', 'status' => 4xx/5xx]
```

---

## 14. Bootstrap Dotfiles (Fragile)

### 14.1 Load Order (DO NOT REORDER)
```
public/index.php
    │
    ▼
public/nanoradf (gateway)
    │  ├─ basepath, publicpath, sep
    │  ├─ $application_folder, $system_folder, $modules_folder
    │  └─ require .config
    ▼
.config
    │  ├─ require .supports (helpers: interlace, pathify, is, genv, ...)
    │  ├─ require .structures (path + namespace constants)
    │  └─ require src/Kernel/Boot.php
    ▼
.supports
    │  Global helper functions
    ▼
.structures
    │  Constants: basepath, systemf, appf, modulesf, nssys, nsapp, nsmod, ...
    ▼
src/Kernel/Boot.php
    │  Boot::initiate() → autoload helpers → register PSR-4 autoloader
```

### 14.2 After Any Edit
**Run boot smoke check before commit:**
```bash
php tests/smoke_check.php
# Must exit 0
```

---

## 15. Data Flow Summary

```
┌─────────────┐     ┌─────────────┐     ┌─────────────┐     ┌─────────────┐
│   REQUEST   │────►│  ROUTER     │────►│ CONTROLLER  │────►│  SERVICE    │
│  (method,   │     │  (match,    │     │  (authorize,│     │  (business  │
│   path,     │     │   params)   │     │   action)   │     │   logic)    │
│   params)   │     └─────────────┘     └─────────────┘     └──────┬──────┘
└─────────────┘                                                      │
                                                                    ▼
┌─────────────┐     ┌─────────────┐     ┌─────────────┐     ┌─────────────┐
│  RESPONSE   │◄────│  EMIT       │◄────│  VIEW/JSON  │◄────│   MODEL     │
│  (status,   │     │  (headers,  │     │  (render,   │     │  (data      │
│   body,     │     │   security) │     │   envelope) │     │   access)   │
│   headers)  │     └─────────────┘     └─────────────┘     └─────────────┘
└─────────────┘
```

---

*This document provides the authoritative architecture reference. For implementation standards, see `CORE_DEVELOPMENT_STANDARDS.md` and `APP_DEVELOPMENT_STANDARDS.md`.*