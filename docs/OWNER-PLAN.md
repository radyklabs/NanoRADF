# OWNER PLAN — PIN Login for Owner & Cashier

Status: 🔵 in progress · Last updated: 2026-12-10

## 1. Objective

Build a PIN-based login form on `/owner` (and `/cashier`) using a shared login view. PIN is 4-6 numeric digits. The view is shared so it can be reused for Cashier without duplication.

## 2. Context & Current State

| Layer | Current state |
|-------|---------------|
| `PrivateController::authorize()` | Returns `AuthService::isAuthenticated()` → unauthenticated → Router 403 |
| `AuthService` | Session-only token storage; `setTokens()`, `getAccessToken()`, `isAuthenticated()`, `clear()`, `canRefresh()` |
| `CSRFService` | `token()`, `validateRequest()`, `regenerate()` — gate runs in `Router::run()` for POST/PUT/PATCH/DELETE |
| `Session` | Lazy start, hardened cookie flags (`HttpOnly`, `SameSite=Strict`), `regenerate()` on privilege change |
| `Router` | Prefix groups (`'/owner' => [...]`), CSRF gate in `run()`, `authorize()` gate before action |
| `RoutesConfig` | `/owner` group has `GET /` only; no login routes |
| `Login.html` | Empty file at `src/Views/Layouts/Login.html` |
| `OwnerController` | `index()` renders `owner.index`; extends `PrivateController` |
| `CashierController` | `index()` renders `cashier.index`; extends `PrivateController` |
| `HttpService` | Exists at `src/Services/HttpService.php` (Phase 4 scaffold) |

## 3. Design Decisions

### D1 — PIN as session credential (no backend API call in v1)

PIN is verified **locally** by comparing against a hash stored in config/session. No server-to-server call to a backend auth API. This keeps the feature self-contained within the frontend framework (zero external dependency for the login flow).

- PIN stored as `hash('sha256', $pin)` in `apps/Config/AuthConfig.php` (owner + cashier entries).
- Verification: `hash_equals(stored_hash, hash('sha256', $input))` — constant-time compare, no timing oracle.
- No `HttpService` call for login. Backend API integration is a later phase concern.

> **Rationale:** Best practice for simple local PIN auth. SHA-256 is sufficient for short numeric PINs (4-6 digits = ~77-120 bits of entropy; the hash prevents shoulder-surfing of the config value). No salt needed for single-hash local verify (the hash IS the stored secret). If multi-user PINs come later, migrate to per-user salted hash + DB.

### D2 — Rate limiting: session-based, 5 attempts / 15 min

- `$_SESSION['login_attempts']` = array of timestamps.
- Prune entries older than `window_seconds` (900s).
- If `count >= max_attempts` (5) → block, return error message, no verify attempt.
- No in-memory lockout (serverless-safe, no Redis dependency).
- Stored per-session, so concurrent tabs share the limit (correct behavior).

### D3 — Shared login view, parameterized

- `src/Views/Layouts/Login.html` is the shared template.
- Controller passes: `$title` (role-specific), `$action` (route URL), `$error` (optional), `$role` (owner/cashier).
- Cashier reuses the same view with different params. No view duplication.

### D4 — `authorize()` bypass for login action

`OwnerController::authorize()` and `CashierController::authorize()` override the base:

```php
public function authorize (): bool
{
    if ($this->action === 'login') {return true;}
    return parent::authorize();
}
```

The Router already knows the current action (it dispatches `Class::action`). The controller base stores the action name before running it. If `Controller` doesn't expose it, add a `$action` property set in `__construct` or `run()`.

> **Alternative (simpler):** Make login a `PublicController` subclass route instead. But that duplicates the PIN verify logic. Override is cleaner.

### D5 — Redirect flow

1. Unauthenticated `GET /owner` → `PrivateController::authorize()` returns false → Router 403.
2. **Enhancement:** Instead of 403, the Dispatcher (or a thin override) detects "auth-required + not authenticated" → renders the login view with `intended_url` stored in session.
3. Successful `POST /owner/login` → redirect (`302`) to `intended_url` (default `/owner`).
4. After login: `Session::regenerate()` + `CSRFService::regenerate()` + clear `login_attempts`.

> **Note:** The "render login instead of 403" behavior is a Router/Dispatcher concern. For v1, the simplest path: `GET /owner/login` shows the form; `POST /owner/login` processes; `GET /owner` still 403s unless authenticated. User manually navigates to `/owner/login` or gets a 403 with a "go to login" link. This avoids modifying the Router core.

### D6 — CSRF on login form

`Router::run()` already gates POST with `CSRFService::validateRequest()`. The login form must embed the CSRF token:

```html
<input type="hidden" name="_csrf" value="...">
```

The `CSRFService::token()` is called server-side during view render; the value is embedded as a hidden field.

### D7 — PIN input UX

- `type="password"` (obscures digits on screen)
- `inputmode="numeric"` (mobile keyboard)
- `pattern="[0-9]{4,6}"` (browser validation)
- `maxlength="6"`
- `autocomplete="one-time-code"` (prevents browser from storing PIN)
- `autofocus` on the single field
- No JavaScript required (SSR-first, NFR-3)

## 4. File Plan

### New files

| File | Description |
|------|-------------|
| `apps/Config/AuthConfig.php` | PIN hashes (owner, cashier), rate limit params, session keys |
| `tests/pin_login_check.php` | Test file for PIN login flow (see §5) |

### Modified files

| File | Change |
|------|--------|
| `apps/Config/RoutesConfig.php` | Add `GET /login` + `POST /login` to `/owner` and `/cashier` groups |
| `apps/Controllers/OwnerController.php` | Add `login()` action; override `authorize()` for login bypass |
| `apps/Controllers/CashierController.php` | Add `login()` action; override `authorize()` for login bypass |
| `src/Views/Layouts/Login.html` | Implement shared login form (currently empty) |
| `src/Kernel/Controller.php` | Expose current action name (`$this->action`) if not already set |

### No changes to

- `src/Services/AuthService.php` — used as-is (`setTokens`, `isAuthenticated`, `clear`)
- `src/Services/CSRFService.php` — used as-is
- `src/Kernel/Session.php` — used as-is
- `src/Kernel/Router.php` — no core changes (CSRF gate + authorize gate already work)
- `src/Views/Tokens/*.css` — form tokens already exist; Login.html composes them

## 5. Test Plan

**Rule: Every task/feature/logic ships a test file first with pass expectations. Changes to test files require user confirmation.**

### Test file: `tests/pin_login_check.php`

Run: `php tests/pin_login_check.php` → exit 0 = pass.

| # | Check | Expected |
|---|-------|----------|
| 1 | `GET /owner/login` renders login form (200, contains `input[name="pin"]`) | PASS |
| 2 | `POST /owner/login` with valid PIN (from AuthConfig) → 302 redirect to `/owner` | PASS |
| 3 | After valid login, `AuthService::isAuthenticated()` returns true | PASS |
| 4 | `GET /owner` while authenticated → 200 (not 403) | PASS |
| 5 | `POST /owner/login` with wrong PIN → 200, body contains error message | PASS |
| 6 | `POST /owner/login` with 3-digit PIN → 200, "Format PIN: 4-6 digit angka" | PASS |
| 7 | `POST /owner/login` with 7-digit PIN → 200, format error | PASS |
| 8 | `POST /owner/login` with non-numeric (abc1) → 200, format error | PASS |
| 9 | 5 failed attempts in a row → 6th attempt blocked, "Terlalu banyak percobaan" | PASS |
| 10 | After rate limit window (15 min simulated) → attempts reset, login possible again | PASS |
| 11 | `POST /owner/login` without CSRF token → 419 | PASS |
| 12 | `GET /cashier/login` renders login form (cashier title) | PASS |
| 13 | `POST /cashier/login` with valid cashier PIN → 302 to `/cashier` | PASS |
| 14 | `AuthService::clear()` → `isAuthenticated()` false | PASS |
| 15 | `Session::regenerate()` called after successful login (session ID changes) | PASS |

### Test implementation notes

- CLI-based (like `auth_check.php`): `chdir(public)`, `require public/index.php`, `ob_start()`.
- PIN verify logic is a pure function (extracted for testability): `PinAuthService::verify(string $pin, string $role): bool`.
- Rate limit state is in session; test by manipulating `$_SESSION` directly.
- `GET /owner/login` test: `Router::dispatch('GET', '/owner/login')` → check status + body.
- `POST` test: simulate `$_POST`, `$_SERVER['REQUEST_METHOD']`, CSRF token, then `Router::dispatch('POST', '/owner/login')`.

## 6. Implementation Steps (ordered)

| Step | Action | File | Verify |
|------|--------|------|--------|
| 1 | Write `tests/pin_login_check.php` with all 15 checks | `tests/pin_login_check.php` | File exists, runs (all FAIL initially) |
| 2 | Create `apps/Config/AuthConfig.php` with PIN hashes + rate limit config | `apps/Config/AuthConfig.php` | `genv('auth.pin_hash.owner')` resolves |
| 3 | Create `src/Services/PinAuthService.php` — `verify()`, `checkRateLimit()`, `recordAttempt()` | `src/Services/PinAuthService.php` | Unit-testable pure logic |
| 4 | Expose `$this->action` in `Controller` base (if not already) | `src/Kernel/Controller.php` | `$controller->action === 'login'` |
| 5 | Add `login()` + `authorize()` override to `OwnerController` | `apps/Controllers/OwnerController.php` | Action callable |
| 6 | Add `login()` + `authorize()` override to `CashierController` | `apps/Controllers/CashierController.php` | Action callable |
| 7 | Add login routes to `RoutesConfig.php` | `apps/Config/RoutesConfig.php` | `route_check.php` still PASS |
| 8 | Implement `src/Views/Layouts/Login.html` | `src/Views/Layouts/Login.html` | `view_check.php` still PASS |
| 9 | Run `tests/pin_login_check.php` → all 15 PASS | — | exit 0 |
| 10 | Run full suite: `smoke_check`, `assets_check`, `view_check`, `route_check`, `layout_check`, `auth_check`, `pin_login_check` | — | All exit 0 |
| 11 | Browser verify: `http://nanoradfw.local/owner/login` renders form | — | Visual check |
| 12 | Update `docs/PLAN.md`, `docs/CHANGELOG.md` | docs | Sync rule |

## 7. Security Checklist

- [x] PIN never logged or echoed (NFR-4)
- [x] Constant-time hash compare (`hash_equals`)
- [x] CSRF gate on POST (existing Router behavior)
- [x] Rate limit (session-based, 5/15min)
- [x] `Session::regenerate()` after login (session fixation)
- [x] `CSRFService::regenerate()` after login
- [x] PIN input: `type=password`, `inputmode=numeric`, `autocomplete=one-time-code`
- [x] No client-side PIN storage (no localStorage)
- [x] Session cookie: `HttpOnly`, `SameSite=Strict` (existing `Session::start()`)
- [x] `strict_types=1` in all new/modified PHP files

## 8. Open Questions (confirm before implementation)

| # | Question | Default |
|---|----------|---------|
| 1 | PIN values for owner/cashier in `AuthConfig.php` — what are they? (e.g. owner=1234, cashier=5678) | Ask user |
| 2 | Should `GET /owner` (unauthenticated) render the login form instead of 403? | No — keep 403 for v1, login at `/owner/login` |
| 3 | Rate limit: per-session or per-IP? | Per-session (simpler, no IP parsing) |
| 4 | Logout route needed now? | No — deferred |
| 5 | Should `PinAuthService` live in `src/Services/` (framework) or `apps/Services/` (app layer)? | `src/Services/` — it's generic PIN verify, reusable by any app |

## 9. Test File Change Protocol

> **Every test file creation/modification requires explicit user confirmation before execution.**
> - Step 1 produces `tests/pin_login_check.php` — user reviews + approves before running.
> - Any subsequent change to the test file (adding checks, changing expectations) stops work, reports the diff, and waits for user approval.
> - Rationale: tests are the spec; changing the spec without confirmation breaks the "failing-before / passing-after" guarantee.
