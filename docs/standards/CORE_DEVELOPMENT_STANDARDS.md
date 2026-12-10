# Core Development Standards — NanoRADF Framework

**Version:** 1.0  
**Status:** Authoritative reference for framework core development  
**Audience:** AI agents, core contributors, framework maintainers  

---

## 1. Philosophy & Principles

### 1.1 Design Mandate
> **Minimal, small, light, fast.** Zero runtime dependencies. Two-mode (SSR frontend / headless backend). Server-to-server communication.

### 1.2 Core Principles
| Principle | Description |
|-----------|-------------|
| **Zero Dependencies** | No Composer, no npm, no vendor/, no plugins. PSR-4 via `Boot::autoloader` only. |
| **SSR First** | Core navigation works without JavaScript. JS is progressive enhancement only. |
| **Security by Default** | Escape all output, validate all input, tokens in `$_SESSION` only, hardened cookies. |
| **Explicit over Implicit** | Config over convention. Central route table. One class per file. |
| **Test-Driven** | Every non-trivial logic change ships a runnable check. All tests in `/tests`. |
| **Documentation Sync** | PLAN, PRD, REPORT, CHANGELOG, README move together. |

---

## 2. PHP Standards (PHP 8.1+)

### 2.1 File Header (Mandatory)
```php
<?php declare (strict_types=1);

/**
 * Brief description — what this file does and why.
 * --
 * Longer context if needed.
 *
 * @package     NanoRADF
 * @author      RADLabs Development Team
 * @copyright   Radlabs Studio (c) 1986 - 2026
 * @since       0.0.1
 */

namespace System\Kernel; // or appropriate namespace

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, N).DIRECTORY_SEPARATOR.'.errors');}
    catch (Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}
```

### 2.2 Formatting Conventions
| Rule | Standard |
|------|----------|
| **Strict types** | `declare(strict_types=1);` first line, every file |
| **Indentation** | 4 spaces, no tabs |
| **Line endings** | LF (`.gitattributes: * text=auto`) |
| **Quotes** | Single quotes unless interpolation/escapes needed |
| **Braces** | Own line for functions/classes/control structures; single-line allowed for trivial bodies |
| **Spacing** | Space before call parens: `interlace (...)`; space after control keywords: `if (...)` |
| **Naming** | Classes: PascalCase; Methods/props: camelCase; Global functions: snake_case; Constants: lowercase |

### 2.3 Forbidden Patterns
```php
// NEVER use on untrusted input
eval(), exec(), shell_exec(), system(), proc_open(), popen(), 
unserialize(), create_function(), variable variables from input,
dynamic include/require of user-controlled paths
```

### 2.4 Security Requirements
- **Output escaping:** `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')` via `Utilities::escape()` or Drip `{{ }}`
- **Input validation:** Validate type, length, format at trust boundary
- **Database:** Prepared statements only (when DB writes introduced)
- **Secrets:** Only in `.env` (gitignored). JWT secret backend-side only.
- **Tokens:** `$_SESSION` only. Never `localStorage`/client-side storage.

---

## 3. Architecture Standards

### 3.1 Directory Boundaries (Non-Negotiable)
| Directory | Namespace | Purpose | Rules |
|-----------|-----------|---------|-------|
| `src/` | `System\...` | Framework core | Never contains app logic |
| `apps/` | `App\...` | Main MVC (always active) | App-specific code only |
| `modules/` | `Modules\...` | Optional HMVC | Gated by `app.modules=true` |
| `public/` | — | Web root only | Single front controller, no business logic |
| `tests/` | — | All test files | Never in `public/` or `src/` |
| `docs/` | — | Project documents | PLAN, PRD, REPORT, CHANGELOG |

### 3.2 Two-Root Autoload (Always Active)
```php
// Boot::autoloader() resolves:
System\...   → src/
App\...      → apps/
Modules\...  → modules/  (always, regardless of app.modules)
```
`app.modules` gates only per-module folder templates (`controllersfmod`, etc.), not root resolution.

### 3.3 Three-Surface Controller Hierarchy
```
Controller (base)
├── PublicController    → Visitor-facing, no auth required
├── PrivateController   → Staff-facing, requires session auth
└── ApiController       → Programmatic, requires Bearer token
```

### 3.4 Module Contract (Required Structure)
```
modules/<Name>/
├── Manifest.json          # Identity, enabled flag, metadata
├── Config/                # Module config classes
├── Controllers/           # HTTP controllers
├── Model/                 # Data access (read-only vs headless API)
├── Services/              # Business logic
└── Views/                 # Module view classes (.html files)
```

---

## 4. Bootstrap & Configuration Standards

### 4.1 Bootstrap Chain (Fragile - Do Not Reorder)
```
public/index.php → public/nanoradf → .config → .supports → .structures → src/Kernel/Boot.php
```
**After ANY edit to these files:** Run boot smoke check before commit.

### 4.2 Configuration Loading
- `.env` → process env via `.starter` (`putenv` + `$_ENV`)
- `genv('key', default)` — typed dot-notation access
- `gconfig('config_name')` — loads `src/Config/` + `apps/Config/` merged
- Framework config in `src/Config/*.php`, app overrides in `apps/Config/*.php`

### 4.3 Environment Toggles
| Key | Values | Purpose |
|-----|--------|---------|
| `app.modules` | `true`/`false`/absent | Gates per-module folder templates |
| `app.mode` | `bone`/`face`/`full` | Runtime mode (headless/SSR/both) |
| `app.debug` | `true`/`false` | Error detail disclosure (via `is_debug()`) |

---

## 5. View System Standards (Drip Template Engine)

### 5.1 View Taxonomy (src/Views/)
| Folder | Purpose | Example |
|--------|---------|---------|
| `Components/` | Reusable blocks with state/variants | `Alerts.html` |
| `Elements/` | Small primitive fragments | `Badge.html` |
| `Layouts/` | Full-page shells | `Login.html` |
| `Patterns/` | Recurring page sections | `Header.html` |
| `Errors/` | Error pages | `404.html` |
| `Scripts/` | Progressive-enhancement JS | `Dropdown.js` |
| `Tokens/` | Design tokens as CSS | `System.css` |

### 5.2 Naming Conventions
- **View folders:** lowercase (`apps/Views/layouts/`, `modules/Welcome/Views/welcome/`)
- **View files:** `.html` extension (never written in code — engine appends)
- **Dot-notation:** `file`, `folder.file`, `Module.file`, `Module.folder.file`
- **Leading capital = module** (why folders are lowercase)

### 5.3 Drip Syntax Rules
| Syntax | Behavior |
|--------|----------|
| `{{$var}}` | Auto-escaped via `Utilities::escape()` |
| `{{!$var!}}` | Raw output (opt-out) |
| `@extends`, `@yield`, `@section`/`@endsection`, `@include` | Blade-shaped directives |
| `{{-- ... --}}` | Drip comment (dropped at compile) |
| HTML comment wrapped directive | Unwrapped and compiled (previewable) |

### 5.4 Critical Rules
- **Never** call `htmlspecialchars()` inside `{{ }}` — double-escape guard rejects it
- **Layout** is 3rd argument of `View::render()` — no `@layout` in view files
- **Missing view error** must state resolved path + "pastikan file ada" + "pastikan menggunakan file html"

---

## 6. Asset System Standards

### 6.1 Configuration Structure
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
    'mask_urls' => [],
];
```

### 6.2 Key Rules
- **Explicit registry:** `register_styles`/`register_scripts` arrays with `{id, path}` (path includes extension)
- **No auto-extension:** Extension must be in config
- **Per-surface queues:** `enqueue_*` (face) vs `bone_enqueue_*` (bone)
- **Theme placeholders:** `{face_theme_active_name}`, `{bone_theme_active_name}` in `mask_urls`
- **Direct lookup:** `$pathToId` table built from registry (no reverse-loop)

---

## 7. Session & Auth Standards

### 7.1 Session Lifecycle (D17)
- **Writer starts session:** `Session::set()`, `forget()`, `regenerate()`, `destroy()` call `start()`
- **Reader never starts:** `Session::get()`, `has()` only read `$_SESSION` when active
- **Cookie flags from env:** `secure` (prod=true), `httponly` (true), `samesite` (Strict)

### 7.2 AuthService Scope (D18)
- **Storage only:** `setTokens`, `getAccessToken`, `getRefreshToken`, `getUser`, `isAuthenticated`, `canRefresh`, `getExpiresAt`, `clear`
- **No `refresh()`** — login/logout/refresh are app/module responsibility
- **CSRF hook:** `CSRFService::regenerate()` exposed for module login

### 7.3 PrivateController Guard (D20)
```php
public function authorize(): bool
{
    return AuthService::isAuthenticated();
}
// Returns bool only. Router handles 403. No exit()/header() in controller.
```

### 7.4 ApiController Guard (D19)
```php
public function authorize(): bool
{
    $validator = gconfig('auth')['api_validator'] ?? null;
    if (!is_callable($validator)) {return false;}
    $header = gserver('http.authorization');
    $token  = is_string($header) && str_starts_with($header, 'Bearer ') ? substr($header, 7) : '';
    return $token !== '' && $validator($token) === true;
}
// Fail-closed default (null validator → 401)
```

---

## 8. Routing Standards

### 8.1 Route Table Format (apps/Config/RoutesConfig.php)
```php
return [
    // Flat: 'METHOD /path' => 'Namespace\Class::method'
    'GET /' => 'App\Controllers\HomeController::index',
    
    // Grouped under prefix
    '/admin' => [
        'GET /dashboard' => 'App\Controllers\AdminController::dashboard',
        'GET /users'     => 'App\Controllers\AdminController::users',
    ],
    
    // Params: {name} or {name:regex}
    'GET /user/{id:\d+}' => 'App\Controllers\UserController::show',
];
```

### 8.2 Router Behavior
- Exact match wins over parametric
- Captured values passed positionally to action
- `HEAD` falls back to `GET` (empty body)
- 405 for method mismatch, 404 for no match
- Throws `RuntimeException` on 404/405 (Dispatcher catches, renders themed page)

---

## 9. Testing Standards

### 9.1 Test Location
**All test files in `/tests/`** (decision D7). Never in `public/` or `src/`.

### 9.2 Test Patterns
- **Smoke checks:** Self-contained, any CWD, `chdir(public)` + `require index.php`
- **Unit-style:** Pure logic extracted for testability (e.g., `PinAuthService::verify()`)
- **Integration:** Full request via `Router::dispatch()` with simulated `$_POST`/`$_SERVER`
- **Naming:** `*_check.php` for smoke, `*_test.php` for unit

### 9.3 Verification Floor
| Change Type | Required Validation |
|-------------|---------------------|
| Bootstrap/config | `smoke_check.php` + `layout_check.php` + browser `http://nanoradfw.local` |
| Routing | `route_check.php` |
| Views | `view_check.php` |
| Assets | `assets_check.php` |
| Auth/Session | `auth_check.php` + `pin_login_check.php` |
| All changes | Full 7-suite before commit |

---

## 10. Git & Commit Standards

### 10.1 Branching Model
| Branch | Purpose |
|--------|---------|
| `main` | Release-ready only |
| `dev` | Working branch |
| `feat/<slug>` | New capability |
| `fix/<slug>` | Defect |
| `hotfix/<slug>` | Urgent prod defect |
| `patch/<slug>` | Small adjustment |

### 10.2 Commit Conventions
- **Conventional commits:** `feat:`, `fix:`, `docs:`, `refactor:`, `test:`, `chore:`, `security:`
- **No `Co-authored-by:` trailers** (any tool, any source)
- **One task = one change set** — no drive-by refactors
- **Stage specific files:** `git add <specific-files>` (not `git add -A` unless intentional)

### 10.3 Release Workflow (`>release`)
1. Clean `dev` branch, verify readiness
2. Move `[Unreleased]` → `## [X.Y.Z] - YYYY-MM-DD`
3. Commit `chore(release): X.Y.Z`, push `dev`
4. PR `dev` → `main` titled `chore(release): X.Y.Z`
5. Merge via `gh pr merge --merge`
6. Wait for `release-tag.yml` to create/push `vX.Y.Z` tag
7. Verify tag points to merge commit

---

## 11. Documentation Sync Protocol

**Four files move together in same change set:**
1. `docs/PLAN.md` — phased plan + status + decision log
2. `docs/PRD.md` — product requirements/acceptance criteria (edit when requirements change)
3. `docs/REPORT.md` — dated findings/audit entries with file:line evidence
4. `docs/CHANGELOG.md` — Keep a Changelog format, everything under `[Unreleased]`
5. `README.md` — reflects current phase status

---

## 12. Pre-Action Checklist (Mandatory)

**Read before EVERY task:**
1. `.claude/pre_action_checklist.md`
2. `CLAUDE.md`
3. `docs/RULES.md`
4. `docs/PLAN.md`
5. `git status --short` + `git diff HEAD`

**Emergency Stop Conditions:**
- Any test fails unexpectedly
- Git shows unexpected changes
- Breaking change discovered
- Constant/function not found at runtime
- Uncertainty > 10%
- User says "stop"/"wait"

**When stopped:** Produce written report → wait for user instruction → do not proceed.

---

## 13. Reference: Key Decisions Log

| ID | Decision | Reference |
|----|----------|-----------|
| D1 | Dev URL = `http://nanoradfw.local`, docroot `public/` | PLAN |
| D3 | Fix kernel autoloader defects now | PLAN |
| D4 | Project docs in English | PLAN |
| D6 | `app.modules` toggle: both roots always active | PLAN |
| D7 | All test files in `/tests/` | PLAN, RULES |
| D8 | `app.mode` toggle: bone/face/full | PLAN |
| D9 | Modules at project root `modules/` | PLAN |
| D10 | Two-root autoload contract | PLAN |
| D11 | One debug switch: `app.debug` → `is_debug()` | PLAN |
| D12 | View system: dot-notation, layout 3rd arg, auto-escape | PLAN |
| D13 | Leading capital = module → view folders lowercase | PLAN |
| D14 | Security hardening phase (CSRF, rate limit, headers) | PLAN |
| D15 | Code quality phase (dead code, ThemeHelper, orphans) | PLAN |
| D17 | Session: writer starts, reader never starts | PLAN |
| D18 | AuthService = storage only, no refresh() | PLAN |
| D19 | API guard: Bearer + configurable validator | PLAN |
| D20 | Private guard: bool only, Router handles 403 | PLAN |
| D21 | Theme resolver: interface only, null default | PLAN |
| D22 | Router errorBody: CLI inline, web themed | PLAN |

---

*This document is the authoritative reference for framework core development. All AI agents and contributors must follow these standards.*