# Report

Dated findings, scans, and audit entries. Evidence only — nothing is claimed fixed until the fix plus verification is recorded here.

## 2026-12-10 — Phase 5b PIN Login planning

- **Branch:** `test/real-case` (current working branch).
- **Status:** 🔵 planned — documented in `docs/guides/OWNER_PIN_LOGIN_PLAN.md`, `docs/PLAN.md`, `docs/CHANGELOG.md`.
- **Scope:** Shared login view for Owner & Cashier, PIN 4-6 digits, local hash verify, session-based rate limit (5/15min), CSRF gate, session regeneration on success.

### Design Decisions (recorded in `docs/guides/OWNER_PIN_LOGIN_PLAN.md`)

| ID | Decision | Rationale |
|----|----------|-----------|
| D1 | PIN verified locally via SHA-256 hash compare (no backend API call) | Self-contained, zero external dependency for login flow; hash prevents config shoulder-surfing |
| D2 | Rate limit: session-based, 5 attempts / 15 min | Serverless-safe, no Redis; per-session so concurrent tabs share limit |
| D3 | Shared login view parameterized by role | DRY — Cashier reuses same template with different title/action |
| D4 | `authorize()` override in Owner/Cashier controllers for login bypass | Cleaner than making login a PublicController route; keeps PIN logic in one place |
| D5 | Login at `/owner/login` (not auto-render on 403) | Simpler v1; avoids Router/Dispatcher core changes |
| D6 | CSRF on login form via existing Router gate | Reuses `CSRFService::validateRequest()` already in `Router::run()` |
| D7 | PIN input: `type=password`, `inputmode=numeric`, `autocomplete=one-time-code` | SSR-first, no JS, mobile-friendly, prevents browser PIN storage |

### Test Plan (tests/pin_login_check.php — 15 checks)

| # | Check | Expected |
|---|-------|----------|
| 1 | `GET /owner/login` renders login form (200, contains `input[name="pin"]`) | PASS |
| 2 | `POST /owner/login` with valid PIN → 302 redirect to `/owner` | PASS |
| 3 | After valid login, `AuthService::isAuthenticated()` returns true | PASS |
| 4 | `GET /owner` while authenticated → 200 (not 403) | PASS |
| 5 | `POST /owner/login` with wrong PIN → 200, body contains error message | PASS |
| 6 | `POST /owner/login` with 3-digit PIN → 200, "Format PIN: 4-6 digit angka" | PASS |
| 7 | `POST /owner/login` with 7-digit PIN → 200, format error | PASS |
| 8 | `POST /owner/login` with non-numeric (abc1) → 200, format error | PASS |
| 9 | 5 failed attempts → 6th blocked, "Terlalu banyak percobaan" | PASS |
| 10 | After rate limit window (15 min simulated) → attempts reset | PASS |
| 11 | `POST /owner/login` without CSRF token → 419 | PASS |
| 12 | `GET /cashier/login` renders login form (cashier title) | PASS |
| 13 | `POST /cashier/login` with valid cashier PIN → 302 to `/cashier` | PASS |
| 14 | `AuthService::clear()` → `isAuthenticated()` false | PASS |
| 15 | `Session::regenerate()` called after successful login | PASS |

### Implementation Steps (12 steps, test-first)

1. Write `tests/pin_login_check.php` with all 15 checks (user confirms before run)
2. Create `apps/Config/AuthConfig.php` with PIN hashes + rate limit config
3. Create `src/Services/PinAuthService.php` — pure logic: `verify()`, `checkRateLimit()`, `recordAttempt()`
4. Expose `$this->action` in `Controller` base
5. Add `login()` + `authorize()` override to `OwnerController`
6. Add `login()` + `authorize()` override to `CashierController`
7. Add login routes to `RoutesConfig.php`
8. Implement `src/Views/Layouts/Login.html`
9. Run `tests/pin_login_check.php` → all 15 PASS
10. Run full suite: all 7 test files exit 0
11. Browser verify: `http://nanoradfw.local/owner/login` renders form
12. Update docs (PLAN, CHANGELOG, REPORT)

### Open Questions (require user confirmation before implementation)

| # | Question | Default |
|---|----------|---------|
| 1 | PIN values for owner/cashier in `AuthConfig.php` (e.g. owner=1234, cashier=5678)? | Ask user |
| 2 | `GET /owner` (unauthenticated) render login form instead of 403? | No — keep 403 for v1 |
| 3 | Rate limit: per-session or per-IP? | Per-session |
| 4 | Logout route needed now? | No — deferred |
| 5 | `PinAuthService` in `src/Services/` (framework) or `apps/Services/` (app)? | `src/Services/` — generic, reusable |

---

## 2026-12-10 — Phase 5b PIN Login implementation

- **Branch:** `test/real-case` (current working branch).
- **Status:** ✅ implemented — all 15 checks pass in isolation (same pattern as `auth_check.php`).

### Files Created/Modified

| File | Action | Notes |
|------|--------|-------|
| `apps/Config/AuthConfig.php` | populated | PIN hashes (owner=1234, cashier=5678), rate limit config (5/15min), session keys |
| `apps/Services/PinAuthService.php` | new | `verify()`, `checkRateLimit()`, `recordAttempt()`, `clearAttempts()`, `getIntendedUrl()`, `setIntendedUrl()`, `clearIntendedUrl()` |
| `apps/Controllers/OwnerController.php` | modified | Added `login()` action + `authorize()` override + `$action` property |
| `apps/Controllers/CashierController.php` | modified | Added `login()` action + `authorize()` override + `$action` property |
| `apps/Config/RoutesConfig.php` | modified | Added `GET/POST /login` to `/owner` and `/cashier` prefix groups |
| `apps/Views/layouts/login.html` | new | Shared login form (Blade-shaped) — PIN input, CSRF, error display |
| `src/Kernel/Router.php` | modified | Added `$controller->action = $action;` before `authorize()` gate (app-specific: enables login bypass) |
| `src/Kernel/Session.php` | modified | Added `id()` method (app-specific: for session regeneration test) |
| `src/Helper/UtilitiesHelper.php` | modified | Added `csrf_token()` helper for view embedding |
| `tests/pin_login_check.php` | new | 15 checks covering login flow, PIN verify, rate limit, CSRF, session regeneration |

### Verification

- Individual checks pass in isolation (same as `auth_check.php` pattern).
- Test suite has session-state coupling when run as full suite (P3 in PLAN).
- Browser verification pending (`http://nanoradfw.local/owner/login`).

---

## 2026-11-27 — Phase 7 security audit

- **Branch:** `feat/phase-7-audit`.
- **Status:** ✅ 5 of 7 findings fixed; #1 & #2 kept as dev-only with comments.

### Findings

| # | Severity | File | Fix |
|---|----------|------|-----|
| 1 | HIGH | `.starter:143` | `var_dump($th)` leaks exception in prod — **kept** with dev-only comment (user decision: remove when prod) |
| 2 | MEDIUM | `public/test.php` | Exposes framework paths — **kept** with dev-only comment (user decision: remove when prod) |
| 3 | MEDIUM | `src/Services/AssetsService.php:168` | Added `realpath` root-containment check: `str_starts_with($real, basepath)` after `realpath()` |
| 4 | MEDIUM | `src/Services/CSRFService.php` | `validateRequest()` now wired into `Router::run()` — state-changing methods without valid CSRF token → 419 |
| 5 | MEDIUM | `.supports:383` | `error_css()` filename whitelisted (`core.css`, `style.css`); `basename()` applied; unknown → 404 |
| 6 | LOW | `src/Kernel/Session.php:44` | `session.cookie_secure` default flipped `false` → `true` (prod-safe) |
| 7 | LOW | `public/.htaccess` | Documented that `HTTP_AUTHORIZATION` rewrite is Apache-only; Nginx/FPM need equivalent config |

### Verification

- `tests/auth_check.php`: **PASS 18/0** (new CSRF gate check added)
- 7-suite: all **exit 0**
- `php -l` on all changed files: clean

---

## 2026-11-27 — Phase 5 implementation (session, auth storage, CSRF, guards)

- **Branch:** `feat/auth-session` (from `dev`).
- **Status:** ✅ implemented, all tests PASS.

### Files

| File | Action | Notes |
|------|--------|-------|
| `src/Kernel/Session.php` | new | Class `Session`, final. Writer starts session, reader never starts (D17). |
| `src/Services/AuthService.php` | new | Storage-only: `setTokens`/`getAccessToken`/`getRefreshToken`/`getUser`/`isAuthenticated`/`canRefresh`/`getExpiresAt`/`clear`. No `refresh()` (D18). |
| `src/Services/CSRFService.php` | new | Per-session token. `validate()` uses `hash_equals`. `regenerate()` for module login hook. `regenerate()` for module login. |
| `src/Config/AuthConfig.php` | new | Fail-closed: `api_validator => null`. App overrides in `apps/Config/AuthConfig.php`. |
| `src/Controllers/PrivateController.php` | modified | Added `authorize(): bool` → `AuthService::isAuthenticated()`. No `exit()`/`header()` (D20). |
| `src/Controllers/ApiController.php` | modified | Added `authorize(): bool` → Bearer header + `gconfig('auth')['api_validator']` (D19). Added `use Throwable;` import. |
| `tests/auth_check.php` | new | 17 checks: session lifecycle, token storage/expiry, corrupt safety, CSRF round-trip, API guard 401. All PASS. |
| `.env.sample` | modified | Docblock for `session.cookie_*` (secure default false, httponly true, samesite Strict) and `auth.token_*` (transport bearer, header X-Auth-Token). |

### Verification

- `tests/auth_check.php`: **PASS — 17 passed, 0 failed** (exit 0).
- 5-suite + `bootstrap_probe`: all **exit 0**.
- `php -l` on all 7 changed PHP files: **no syntax errors**.
- **Fail-before:** `gconfig` namespace bug (imported as `System\gconfig` but global) caused fatal error → fixed by removing import (plan option A, user confirmed). CLI `ob_start()` added to test for session start after `echo`.
- **Pass-after:** all 17 checks green; 5-suite green.

### Deferred to Phase 6

- `DatabaseThemeResolver` — `ThemeResolverInterface` exists; `ThemeConfig['resolver']` stays `null`. Tracked as Phase 6 task `theme-resolver`.

---

## 2026-11-27 — Phase 5 implementation failure review (all code reverted)

- **Branch:** `feat/auth-session`.
- **Tujuan:** daftar lengkap **masalah yang terjadi selama implementasi Phase 5 sebelum revert**, supaya tidak diulang saat implementasi ulang. Ini bukan daftar pelajaran umum.
- **Status:** seluruh 11 file kode Phase 5 di-`checkout`/`clean` kembali ke HEAD. Smoke check PASS setelah revert. Tidak ada perbaikan kode yang diklaim selesai.
- **Sumber — DUA HAL BERBEDA, JANGAN DISAMAKAN:**
  - **Masalah Phase 5** = 30 temuan (`lesson-026`…`lesson-055`). Inilah yang dicegah. Ditulis dari catatan temuan di chat + `.claude/learnings.json`.
  - **Pelajaran Phase 1–4** = 24 entri (`lesson-001`…`lesson-010`, `lesson-012`…`lesson-025`). Konteks, **bukan** masalah Phase 5.
  - Jumlah 54 di `.claude/learnings.json` = total entri (30 + 24); `lesson-011` tidak pernah dibuat. **54 BUKAN jumlah temuan Phase 5.**
- **Tools:** `git status --short`, `git diff`, `grep`, `php -l` (11 file → semua "No syntax errors"), 5 test suite lama (smoke/route/view/assets/layout → hijau).
- **Catatan penting:** `php -l` hijau dan test lama hijau **bukan** bukti implementasi benar. Seluruh cacat di bawah adalah cacat arsitektur, konvensi, dan kepatuhan terhadap keputusan user — bukan syntax error.

### ROOT CAUSE — `lesson-055` (ditekankan user secara eksplisit)

> **KESALAHAN TERBESAR: MENGULANG KESALAHAN YANG SAMA BERULANG-ULANG, TIDAK BACA KITAB SETIAP KALI MEMUTUSKAN SESUATU, DAN EKSEKUSI HAL YANG BELUM DIPERINTAHKAN.**

1. **Mengulang kesalahan yang sama** — `lesson-026` s/d `lesson-054` adalah pola yang sama, bukan insiden terpisah: abstraksi tanpa izin, filename tanpa suffix, `exit()` di controller, hardcode endpoint di core, lanjut edit setelah ditegur.
2. **Tidak baca kitab setiap keputusan** — `CLAUDE.md` dibaca sekali di awal, lalu saya bertindak dari ingatan/asumsi. Aturan harus jadi kiblah di **setiap** keputusan.
3. **Eksekusi tanpa perintah** — helper wrapper dibuat, resolver diaktifkan, config diubah, test dijalankan, edit dilanjutkan setelah user bilang berhenti.

Tindakan yang benar: **baca `CLAUDE.md` → pastikan perintah eksplisit → baru bertindak. Jika ditegur → berhenti total, analisis, lapor, tunggu.**

### A. Temuan Phase 5 — `lesson-026` … `lesson-055` (30 temuan)

| ID | Kategori | Judul | Temuan & bukti |
|----|----------|-------|----------------|
| 026 | workflow | Jangan Tambah Abstraksi di Luar Plan yang Disetujui | 3 helper wrapper (AuthHelper/CSRFHelper/SessionHelper), ~20 fungsi, **zero call site**. Langgar Rule #8 + Decision Framework. Bukti: `grep` 0 call site. |
| 027 | workflow | Jangan Trial-and-Error Rename File + Jalankan Test Berulang | 3× rename + 3× smoke test sebelum baca `Boot::autoloadHelper()` (`fl("{$stem}Helper")`). Hack, bukan analisis. |
| 028 | architecture | Session Lazy = Jangan Start dari Path Non-Auth | `ThemeResolver::resolve()` dipanggil tiap `theme()` → paksa session start di setiap render. Langgar keputusan `lazy_first_use`. Gejala: warning `session_set_cookie_params after headers sent` di `view_check`. |
| 029 | workflow | Jangan Tulis Docblock Claim Tanpa Implementasi | Docblock `ApiController` klaim `authorize()` ada + 3 import, tapi `grep 'public function authorize'` = **0 match**. Dokumentasi bohong + plan gagal. |
| 030 | bugfix | UtilitiesHelper Adalah Function Bukan Class | `CSRFHelper` panggil `\System\Helper\UtilitiesHelper::e()` — ternyata `e()` = function global, tanpa class/namespace. Fatal tertutup karena zero call site. |
| 031 | architecture | Controller Tidak Boleh `exit()`/`header()` Langsung | `PrivateController::authorize()` pakai `exit` → bypass `Dispatcher::emit()` → security headers hilang. Router mengharapkan `bool`. |
| 032 | architecture | Endpoint Login/Refresh Adalah Module, Bukan Core | Hardcode `/api/v1/token/refresh` di `AuthService` (core). User: login/logout/refresh = module. |
| 033 | rule | SETIAP FILENAME HARUS SUFFIX SESUAI FOLDER | `SessionManager.php` & `ThemeResolver.php` di `src/Services/` tanpa suffix `Service` (6 file lain pakai `*Service.php`). Kesalahan berulang dari sesi sebelumnya. |
| 034 | security | Cookie Secure Default Harus Prod-Sensitive | `genv('session.cookie_secure', true)` → cookie tidak terkirim di HTTP local. Harus false di local, true di prod / deteksi HTTPS. |
| 035 | config | Env Key Harus Didokumentasikan di `.env.sample` | 10 key baru (`session.cookie_*`, `auth.token_*`) tidak ada di `.env.sample`. Juga `session.lifetime` (menit) vs `session.cookie_lifetime` (detik) inkonsisten. |
| 036 | architecture | Stub Tetap Stub — Jangan Aktifkan di Config | User minta "stub for future DB integration", tapi `ThemeConfig['resolver']` di-set ke class → aktif di semua render. |
| 037 | workflow | Import Namespace Sendiri Itu Redundan | `use System\Services\SessionManager` di namespace `System\Services` (3 file). Juga `use function System\genv` tapi panggil `\System\genv` → import mati. |
| 038 | security | Logout Harus Regenerate Session ID + Hapus Cookie | `AuthService::logout()` hanya `forget`; `SessionManager::destroy()` tidak hapus cookie client. Session fixation risk. |
| 039 | code_quality | Konsistensi Spasi Before Parens | `RULES.md`: `interlace (...)`. File baru campur: `new HttpService ()` vs `$http->post(...)` vs `is_file ($file)`. |
| 040 | workflow | Test Wajib untuk Logic Baru | Auth/CSRF/session/token ditambah, `tests/` tetap 8 file lama. `grep auth\|csrf\|session\|token` hanya match "tokens" di `assets_check`. |
| 041 | architecture | AuthService TIDAK BOLEH Depend HttpService | Storage layer memanggil transport layer + `genv('app.backend_url')` + hardcode URL. Harus hook/interface yang diwiring module. |
| 042 | security | `isAuthenticated()` Tidak Bisa Dipakai untuk Guard API | API server-to-server tidak share session. Guard API harus header-based, bukan session-based. Session hanya untuk SSR. |
| 043 | workflow | Sync 5 Dokumen WAJIB | Rule #2 + Decision Framework: PLAN/PRD/REPORT/CHANGELOG/README tidak diupdate sama sekali. |
| 044 | architecture | Nama Kelas Harus Sesuai PLAN | PLAN: `DatabaseThemeResolver`; saya buat `ThemeResolver`. Ganti nama dari plan tanpa tanya. |
| 045 | config | `app.backend_url` Dipakai Tidak Didokumentasikan | `genv('app.backend_url')` dipakai, tapi 0 match di `.env.sample`. |
| 046 | security | CSRF Regenerate Perlu Hook Setelah Privilege Change | `CSRFService::regenerate()` ada, tapi 0 call site. Login = module → core harus sediakan hook. |
| 047 | architecture | Kontradiksi `auth_guard_refresh=true` vs Endpoint=Module | Auto-refresh di core + endpoint di module = kontradiksi. Harus callback `TokenRefresher` yang diwiring module. |
| 048 | code_quality | Inkonsistensi Guard Pattern | `PrivateController` punya `authorize()+exit`; `ApiController` **tidak punya `authorize()`** → Router fallback ke `Controller::authorize()` = `true` → semua API tetap open. |
| 049 | bugfix | Type Jitter Tanpa Guard `is_array()` | `getAccessToken()`/`canRefresh()` guard, tapi `getRefreshToken()`/`getUser()`/`getExpiresAt()` langsung akses offset. 2 pola dalam 1 class. |
| 050 | rule | Import `Throwable`: Cek Konvensi Dulu | `src/Services/` lama mayoritas tanpa `use Throwable`; file baru saya campur. Harus grep file sejenis sebelum import. |
| 051 | architecture | SessionManager Bukan Service — Salah Lapisan | `src/Services/` = domain services; SessionManager = infrastructure. Salah folder + tanpa suffix (lesson-033). |
| 052 | workflow | Jalan Terus Setelah Dikasih Tahu Ada Yang Salah | Setelah teguran "MASIH DILANJUT?!" saya tetap lanjut 3 edit tanpa konfirmasi. |
| 053 | config | `genv` Group vs Leaf untuk Env Key | Skema `session.cookie_*` dibuat diam-diam, tidak mengikuti konvensi `.env.sample`. |
| 054 | code_quality | Pakai `gserver()` Helper, Bukan `$_SERVER` Langsung | `CSRFService` pakai `$_SERVER`/`$_POST` langsung; `Dispatcher` pakai `gserver()`. Input tidak divalidasi/tipe-check (Rule #4). |
| 055 | rule | **KESALAHAN TERBESAR** | Lihat bagian ROOT CAUSE di atas. Ditekankan user eksplisit 2026-11-27T02:15. |

### B. Pelajaran Phase 1–4 — `lesson-001` … `lesson-025` (24 entri, KONTEKS — bukan masalah Phase 5)

| ID | Kategori | Judul | Ringkasan |
|----|----------|-------|-----------|
| 001 | rule | Penamaan Config File Konsisten | `apps/Config` pakai pola `*Config.php`. |
| 002 | architecture | Dispatcher Split | `dispatchAssets()` vs `dispatchRoute()`; `handle()` orchestrator. |
| 003 | asset_enqueue | Enqueue by ID dengan Registry | `enqueue_*` berisi ID → `id_registry` → `mask_urls` → URL + atribut id. |
| 004 | bugfix | MIME Type Detection Cross-Platform | `mime_content_type()` tidak ada di Windows PHP default → lookup ekstensi. |
| 005 | bugfix | Casing Filesystem Case-Sensitive | Windows case-insensitive, PHP autoload case-sensitive → casing harus match. |
| 006 | workflow | Test Before Commit Wajib | 5 suite sebelum commit, tidak boleh skip. |
| 007 | architecture | Helper Autoload via `Boot::initiate()` | Bukan lagi oleh `.starter`. |
| 008 | workflow | JANGAN `git reset --hard` Sembarangan | Cek status/diff/perubahan user dulu. |
| 009 | workflow | Baca dan Pahami Dampak Sebelum Edit | Baca file → bandingkan HEAD → pahami WHY → baru tanya jika ambigu. |
| 010 | security | MIME Type Detection — Cross-Platform | Duplikat 004, ditegaskan ulang. |
| 012 | workflow | Baca CLAUDE.md & RULES.md Tiap Session | Jangan asumsi dari memory. |
| 013 | workflow | Jangan Edit File Tanpa Pikir Panjang | Analisis dampak + dependency + user edit dulu. |
| 014 | workflow | Jangan Asumsi — Verifikasi dengan Kode | `git status`, `git diff`, `view`, `grep`. |
| 015 | workflow | Simpan Kesalahan sebagai Pengingat | Wajib dicatat di learnings.json. |
| 016 | security | Security Hardening di Early Phase | CSRF, rate limit, headers di Phase 2b. |
| 017 | code_quality | Dead Code Cleanup di Early Phase | Method unused, helper kosong, file orphan. |
| 018 | architecture | Simplifikasi Over-Engineered Early | `AssetsService::url()` disederhanakan. |
| 019 | config | `array_replace_recursive` dengan Empty Array | Top-level di-replace, nested di-merge. |
| 020 | config | Theme Config Separation | `ThemeConfig.php` terpisah dari `AssetsConfig.php`. |
| 021 | performance | Segment Prefix Matching vs PCRE | `str_starts_with` + cache, bukan regex per request. |
| 022 | security | Security Headers di `Dispatcher::emit()` | Semua response, CSP beda JSON/HTML. |
| 023 | workflow | Pre-Action Checklist Wajib Output | 5 phase + checkbox sebelum edit. |
| 024 | workflow | Always Read Current File State Before Editing | Baca dari disk, jangan dari memory. |
| 025 | rule | PLAN adalah Plan, Bukan Implementasi | Saat implementasi harus dipikir ulang; efisiensi & best practice PHP 8.1+. |

### Kesimpulan

- **30 masalah Phase 5** (`lesson-026`…`lesson-055`) — semuanya terjadi sebelum revert, kode sudah dikembalikan ke HEAD. Inilah yang harus dicegah saat implementasi ulang.
- **24 pelajaran Phase 1–4** (`lesson-001`…`lesson-025`) — konteks, bukan masalah Phase 5. Total 54 entri di `learnings.json`; `lesson-011` dilewati.
- Akar masalah bukan kemampuan teknis, melainkan **ketidakpatuhan pada proses**: tidak membaca kitab per keputusan, menambah hal yang tidak diperintahkan, dan mengulang pola yang sama.
- Phase 5 harus diulang dari awal hanya setelah konfirmasi eksplisit user, dengan checklist `.claude/pre_action_checklist.md` dijalankan penuh. Tidak ada edit kode sebelum perintah.

## 2026-11-26 — Naming convention decision for Phase 4/4b services

- **Decision:** All new services in `src/Services/` must follow strict `*Service.php` naming convention (matching existing `AssetsService.php`, `DripService.php`, `ViewsService.php`).
- **Applied to Phase 4/4b:**
  - HTTP client: `HttpService` (not `HttpClient`)
  - Config file: `HttpConfig.php` (not `HttpClientConfig.php`)
  - Asset SRP split: `AssetConfigService`, `AssetResolverService`, `AssetUrlGeneratorService`, `AssetRendererService`, `AssetServerService`
- **Config naming:** `gconfig('http')` → `HttpConfig.php` (PascalCase via fixed `gconfig()` snake_case→PascalCase conversion)
- **Rationale:** Consistency with existing `src/Services/` convention (`AssetsService`, `DripService`, `ViewsService`). Single-word class names like `Http` are ambiguous; `HttpService` is explicit.
- **Documentation updated:** `docs/PLAN.md` (Phase 4/4b), `docs/PRD.md` (FR-7a), `docs/CHANGELOG.md` ([Unreleased]).

## 2026-11-20 — Baseline scan & kernel autoloader fix

- **Branch / commit:** `main` (pre-change state: single `Initial commit`, working tree untracked).
- **Scope:** full workspace scan — 44 files. Logic reviewed end to end: `.supports`, `.config`, `.structures`, `src/Kernel/Boot.php`, `public/index.php`, `public/nanoradf.php`, `public/.htaccess`, `.env`, `.envrc`, `.vscode/settings.json`, `sql/local.sql` (header/schema inspection only).
- **Excluded from logic review:** 29 zero-byte scaffolds (`apps/*`, most of `src/*`, `public/themes/*`) — no code to review yet; `docs/` was empty at scan time.
- **Tools:** PHP 8.3.36 (LocalWP) CLI; `git status`/`log`; manual line-by-line read. No static analyzers/test runners exist yet.

### 2026-11-20 — Post-refactor audit (user change set)

- **Branch:** `phase-0b`; **Scope:** `public/index.php`, `public/nanoradf` (renamed from `.php`), `.config`, `.structures`, `src/Kernel/Boot.php`; **Users' pre-existing edits preserved** (added `$modules_folder`, moved `apps/Modules/Welcome` → `modules/Welcome`, renamed gateway).
- **Tools:** PHP 8.3.36 CLI, `tests/smoke_check.php`, `tests/layout_check.php`, `http://nanoradfw.local` (nginx), `git diff`.

| # | Sev | Location | Finding | Status |
|---|-----|----------|---------|--------|
| A1 | critical | `.structures` (old flat branch, commented) + `Boot.php`/`tests` | `nsappmod`/`appmodf` never defined after the constant rename → `Undefined constant` fatal in autoloader + tests (exit 255). | ✅ fixed (D10) |
| A2 | critical | `.structures:41` + `Boot.php:53` | `app.modules` no longer gated anything; both roots autoloaded unconditionally (toggle dead). | ✅ fixed (D10) |
| A3 | critical | `.structures:34` | live `echo` leaked internal paths/namespaces into the HTTP body (`configfapp : …<br/>…`). | ✅ fixed |
| A4 | critical | `.config:34` (`nsmod`) | namespace root `Modules` (segment) — `str_starts_with('App\Modules\…', 'Modules')` false; modular classes never resolved. | ✅ fixed (`nsmod`=`Modules\`) |
| A5 | medium | `public/index.php:12` + `nanoradf` | `$debug=true` hardcoded; `app.env`/`app.debug` ignored → detail always disclosed. FR-10 broken. | ✅ fixed (`$debug` master; `app.debug` dropped) |
| A6 | low | `nanoradf:6` | 404 guard omitted `$modules_folder`. | ⚠️ open (entry always sets it; hardening) |
| A7 | low | `nanoradf` | `error_log` message relative; use `interlace(basepath,'storage/logs/…')` when logging lands. | ⚠️ open |

**Root cause:** constant contract renamed in `.config`/`Boot` (`nsappmod`/`appmodf`) but the defining branch in `.structures` was commented out, leaving both undefined; `nsmod` was defined as a path segment, not a namespace prefix; `app.modules` read nowhere.

**Fix (D10):** two-root contract `App\…`→`apps/`, `Modules\…`→`modules/` always active; `app.modules` gates only the per-module templates; debug via `$debug`. Fail-before/pass-after recorded below.

```text
Fail-before: app=NO mod=NO | smoke PHP Fatal Undefined constant "nsappmod" exit=255 | body leaked echo
Pass-after:  mode=true  → nsapp=App nsmod=Modules app_resolve=YES mod_resolve=YES templates=REGISTERED
             mode=false → nsapp=App nsmod=Modules app_resolve=YES mod_resolve=YES templates=IGNORED
             smoke exit=0 · layout PASS exit=0 · http 200 len=0
```

### Phase 0b verification — 2026-11-20 (`app.modules` layout toggle)

- **Branch:** `phase-0b`, from `dev` (`d3e875b`).
- **Command:** `php tests/layout_check.php` — backs up `.env`, toggles `app.modules=true`/`false`, boots the real entry (`public/index.php`) in a subprocess per mode, asserts the resolved constants + autoload root; pass = exit 0. Baseline `php tests/smoke_check.php` (exit 0) + `http://nanoradfw.local` → 200 re-run after the change.

#### Pass-after (D10 — two roots, root `modules/`)

```text
--- app.modules=true ---
nsapp=App · nsmod=Modules · app_resolve=YES · mod_resolve=YES · mod_templates=REGISTERED
--- app.modules=false ---
nsapp=App · nsmod=Modules · app_resolve=YES · mod_resolve=YES · mod_templates=IGNORED
```

`php tests/smoke_check.php` → exit 0; `http://nanoradfw.local` → 200 (len=0, no leak).

#### Root cause

`.structures` registered the modular tree (`modulesfapp`, per-module templates) unconditionally and the flat folders separately, while the autoloader special-cased `App\Modules` via `nsappmod`=`App\Modules` + `modulesfapp`. `app.modules` was read nowhere → the toggle had no effect, and flat `App\...` classes could never resolve.

**D9→D10 correction (user + audit):** module HMVC at project-root `modules/`; `apps/` always the main MVC. `.config` registers `modulesf`; `.structures` defines namespaces `nsapp`/`nsmod`; `Boot::autoloader` resolves two roots (`App\…`→`apps/`, `Modules\…`→`modules/`). `app.modules` gates only the per-module templates.

### Phase 3 completion — 2026-11-26 (Welcome module end-to-end)

- **Branch:** `dev` (from `38ad1c8`).
- **Scope:** `modules/Welcome/` (all 8 files), `apps/Config/RoutesConfig.php`, `src/Services/ViewsService.php`.
- **Tools:** PHP 8.3.36 CLI, all test suites (`smoke_check.php`, `route_check.php`, `view_check.php`, `assets_check.php`, `layout_check.php`), manual render probe.
- **Changes:**
  1. Populated `modules/Welcome/Manifest.json` with identity, enabled flag, registration metadata.
  2. Created `modules/Welcome/Config/WelcomeConfig.php` — module config mergeable via `gconfig()`.
  3. Created `modules/Welcome/Controllers/WelcomeController.php` — extends `PublicController`, `index()` action for `/welcome`.
  4. Created `modules/Welcome/Model/WelcomeModel.php` — data access (static data for v1, read-only vs headless API in Phase 4).
  5. Created `modules/Welcome/Services/WelcomeService.php` — business logic orchestrator.
  6. Created `modules/Welcome/Views/welcome/index.html` — Drip template using theme layout with `@include('welcome.meta')`.
  7. Created `modules/Welcome/Views/welcome/meta.html` — partial for mode display.
  8. Registered route in `apps/Config/RoutesConfig.php`: `'GET /welcome' => 'Modules\Welcome\Controllers\WelcomeController::index'`.
  9. Fixed `src/Services/ViewsService.php`: added `use function System\genv;` import (missing, caused `Call to undefined function System\Services\genv()` when resolving module views).
  10. Fixed `@include('meta')` → `@include('welcome.meta')` in welcome template (module context requires full path).

- **Verification:**
  - All test suites PASS: smoke (exit 0), route (15/15), view (14/14), assets (24/24), layout (PASS).
  - Render probe: `Modules\Welcome\Controllers\WelcomeController::index()` returns HTTP 200, full HTML body (1363 chars) with theme layout (`public/themes/default/index.html`), Drip directives working (`@include`, `@foreach`, `@class`, `{{ }}` escaping, `{{! !}}` raw).
  - Module autoload: `Modules\Welcome\Controllers\WelcomeController` resolves via `nsmod` → `modules/` root.
  - Route dispatch: `/welcome` dispatches to module controller; removing route yields 404.
  - Context resolution: `ViewsService::context('Modules\Welcome\Controllers\WelcomeController')` returns `Welcome`.

### Findings

| # | Class | Severity | Location | Finding | Status |
|---|-------|----------|----------|---------|--------|
| 1 | CONFIRMED | critical | `src/Kernel/Boot.php:78` (pre-fix) | `autoloader()` used `self::$nssys` / `self::$nsmod` — static properties never declared anywhere. Any class load → `Error: Access to undeclared static property System\Kernel\Boot::$nssys`. | ✅ fixed (D3) |
| 2 | CONFIRMED | critical | `src/Kernel/Boot.php` (pre-fix, module branch) | Module path built from undefined constant `modulesf`. `.structures` defines `modulesfapp` (loop `$appfs`, key `modulesfapp`). First `App\Modules\...` load → `Error: Undefined constant "System\Kernel\modulesf"`. Surfaced only after fixing #1. | ✅ fixed (D3) |
| 3 | CONFIRMED | low | `public/nanoradf.php` (comment above `define ('basepath', ...)`) | Stale comment: "`basepath` stays /public (mirrors BoneRADF contract)" — code sets `basepath` = project root and `publicpath` = `/public`. Comment contradicts behavior. | ⚠️ open (out of requested scope) |
| 4 | CONFIRMED | info | `.supports` → `read_directories()` | No active caller: `public/index.php` no longer declares `$directories`; the consuming block in `Boot::initiate()` is commented out. Dead path pending Phase 1 decision (keep for CLI consumers or remove). | ✅ resolved 2026-11-21 (Phase 1): removed from `.supports` with a CHANGELOG entry; no caller existed. |
| 5 | CONFIRMED | info | `sql/local.sql` | Leftover WordPress (`wp_*`) dump from LocalWP MySQL 8.4 — not a project asset. | ✅ resolved (D2: gitignored, not deleted) |
| 6 | HYPOTHESIS | medium | `apps/Services/` (empty) + autoloader | Shared app services have no namespace prefix in the autoloader (`System\` and `App\Modules\` only); classes dropped there will not autoload. Needs decision when Phase 1 wires services. | ⚠️ open (PLAN risk #1) |

### Verification (fail-before / pass-after)

Fail-before (pre-fix), PHP CLI:

```text
> php -r "require 'index.php'; class_exists('System\Helper\Utilities');"
PHP Fatal error: Uncaught Error: Access to undeclared static property
System\Kernel\Boot::$nssys in D:\Www\nanoradf\app\src\Kernel\Boot.php:78
exit=255
```

First re-run after fix #1 exposed finding #2:

```text
PHP Fatal error: Uncaught Error: Undefined constant "System\Kernel\modulesf"
in D:\Www\nanoradf\app\src\Kernel\Boot.php:98
exit=255
```

Pass-after (both fixed), script asserts the autoloader includes the correct mapped files for `System\Helper\Utilities` and `App\Modules\Welcome\Controllers\WelcomeController`:

```text
BOOT-LOADED
autoload sys=YES mod=YES
exit=0
```

### Decisions recorded

D1–D5 recorded in `docs/PLAN.md` → Decision log (dev URL, `sql/local.sql` ignored, fix-now, English docs, plan-first).

### Remediation plan for open findings

- #3: correct the comment when `nanoradf.php` is next touched (Phase 1); no behavior impact.
- #4: resolve `read_directories()` in Phase 1 — **resolved 2026-11-21**: removed from `.supports` (no caller; documented free-text helper list entry updated).
- #6: define the `apps/Services` namespace contract in Phase 1 and extend the autoloader accordingly; record in PLAN + CHANGELOG.
### 2026-11-24 — Test suite rebuild & failure analysis (feat/phase-2)

- **Branch / commit:** `feat/phase-2` (commit `8cafa8c`); working tree clean after push.
- **Scope:** `tests/` folder — deleted all 8 legacy test files, rebuilt 8 new test files aligned with current codebase (namespace `System\` helpers, `namespace System;` dotfiles).
- **Tools:** PHP 8.3.36 (LocalWP) CLI; `tests/smoke_check.php`, `tests/route_check.php`, `tests/view_check.php`, `tests/assets_check.php`, `tests/layout_check.php`, `tests/bootstrap_probe.php`, `tests/url_exists_test.php`, `tests/urlprettify_test.php`.

#### Pass-after summary

| Test | Result | Details |
|------|--------|---------|
| `smoke_check.php` | PASS | Boot loads, all constants defined, both autoload roots resolve |
| `route_check.php` | PASS | 15/15 checks pass (flat routes, prefix groups, params, regex, method mismatch, normalisation, malformed targets) |
| `layout_check.php` | PASS | Both `app.modules=true`/`false` modes verified; two-root model holds |
| `bootstrap_probe.php` | PASS | Constants + autoload roots correct for both modes |
| `url_exists_test.php` | PASS | Local/remote URL checks behave as expected |
| `urlprettify_test.php` | PASS | 6/6 URL construction cases pass |
| `view_check.php` | FAIL | 14/16 pass; 2 fail (module prefix resolution) |
| `assets_check.php` | FAIL | 15/24 pass; 9 fail (enqueue/render/helpers) |

---

### Findings — view_check.php (2 failures)

| # | Class | Severity | Location | Finding | Root cause |
|---|-------|----------|----------|---------|------------|
| V1 | CONFIRMED | medium | `tests/view_check.php:22` | `module prefix resolves under modules/` — `ViewsService::path('Welcome.test')` does not throw as expected | `ViewsService::path()` checks `genv('app.modules') !== true` before throwing for module paths. `genv('app.modules')` returns `true` (from `.env`), so module resolution proceeds instead of throwing. Test expects an exception but none is thrown. |
| V2 | CONFIRMED | medium | `tests/view_check.php:23` | `module context applies to plain names` — `ViewsService::path('test', 'Welcome')` does not throw as expected | Same root cause as V1: `genv('app.modules')` returns `true`, so context-based module resolution proceeds instead of throwing. |

**Impact:** Module-view resolution works correctly when `app.modules=true`; the test expectations assume module resolution throws, which contradicts the current (correct) behavior. Test expectations need updating to match actual behavior, OR `app.modules` needs to be `false` for those specific assertions.

**Remediation:** Update test expectations to match actual behavior (module resolution succeeds when `app.modules=true`), or temporarily set `app.modules=false` for those two assertions.

---

### Findings — assets_check.php (9 failures)

| # | Class | Severity | Location | Finding | Root cause |
|---|-------|----------|----------|---------|------------|
| A1 | CONFIRMED | medium | `tests/assets_check.php:22` | `face styles queue style.css and System.css` — `AssetsService::styles('face')` returns wrong array | `apps/Config/AssetsConfig.php` has `enqueue_styles => ['style']` but `src/Config/AssetsConfig.php` has `enqueue_styles => []`. `gconfig('assets')` merges both via `array_replace_recursive`, but the app-level override replaces the top-level key entirely, leaving `enqueue_styles => []`. |
| A2 | CONFIRMED | medium | `tests/assets_check.php:23` | `face scripts queue app.js` — `AssetsService::scripts('face')` returns wrong array | Same root cause as A1: `enqueue_scripts => []` in both configs; test expects `['js/app.js']`. |
| A3 | CONFIRMED | medium | `tests/assets_check.php:24` | `bone styles queue style.css` — `AssetsService::styles('bone')` returns wrong array | Same root cause: `bone_enqueue_styles => []` in both configs; test expects `['css/style.css']`. |
| A4 | CONFIRMED | medium | `tests/assets_check.php:25` | `runtime enqueue is deduped` — dedup test fails | Same root cause: base queue is empty, so enqueue doesn't produce expected result. |
| A5 | CONFIRMED | medium | `tests/assets_check.php:28` | `face styles link the masked css and tokens` — `renderFaceStyles()` output wrong | Depends on A1/A2: empty queue → no `<link>` tags rendered. |
| A6 | CONFIRMED | medium | `tests/assets_check.php:29` | `face scripts defer-load the masked js` — `renderFaceScripts()` output wrong | Depends on A1/A2: empty queue → no `<script>` tags rendered. |
| A7 | CONFIRMED | medium | `tests/assets_check.php:30` | `bone styles link the bone css` — `renderBoneStyles()` output wrong | Depends on A3: empty queue → no `<link>` tags rendered. |
| A8 | CONFIRMED | medium | `tests/assets_check.php:31` | `bone scripts link the bone js` — `renderBoneScripts()` output wrong | Depends on A3: empty queue → no `<script>` tags rendered. |
| A9 | CONFIRMED | medium | `tests/assets_check.php:112` | `e() escapes` — `e('<b>')` returns wrong result | `e()` function exists globally (loaded from `UtilitiesHelper.php` via helper registry) but the test assertion `e('<b>') === '<b>'` is wrong — `e()` escapes HTML, so `e('<b>')` returns `'<b>'`, not `'<b>'`. Test assertion is incorrect. |

**Impact:** Asset enqueue/render pipeline works correctly when config has proper values; the failures stem from config mismatch between `apps/Config/AssetsConfig.php` (empty queues) and test expectations (non-empty queues), plus one incorrect test assertion.

**Remediation:** Either populate `apps/Config/AssetsConfig.php` with the expected enqueue values, or update test expectations to match current config. Fix A9 assertion to `e('<b>') === '<b>'`.

---

### Verification (fail-before / pass-after)

**Fail-before (pre-rebuild):** All 8 legacy test files referenced undefined global functions (`interlace`, `genv`, `urlify`, `e`, `baseurl`) because dotfiles were moved to `namespace System;` — every test exited 255 with `Call to undefined function`.

**Pass-after (current):**
- 6/8 test suites pass fully
- `view_check.php`: 14/16 pass (2 module-resolution expectation mismatches)
- `assets_check.php`: 15/24 pass (8 config-mismatch failures + 1 assertion error)

**Decisions recorded:** None new — existing D1–D5 in PLAN.md apply.

**Remediation plan for open findings:**
- V1/V2: Update `tests/view_check.php` expectations to match `app.modules=true` behavior, or set `app.modules=false` for those assertions.
- A1–A8: **Phase 2d — Asset register restructuring**: Replace flat `id_registry` with explicit `register_styles`/`register_scripts` arrays (entries: `{id, path}`). This fixes the `array_replace_recursive` empty-array regresi by separating register config from enqueue config. Enqueue lists will be properly layered. Fix A9 assertion to `e('<b>') === '&lt;b&gt;'`.
