# Changelog

All notable changes to NanoRADF are documented here.
Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). Versioning: [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added
- **Phase 8 — Design system (128 files):**
  - `src/Views/Tokens/` (21 + 1): design-system CSS — `tokens.css` (primitives/semantic/component vars + dark override), `base.css`, `typography`, `layout`, `spacing`, `forms`, `buttons`, `cards`, `tables`, `badges`, `navigation`, `modals`, `tooltips`, `toggle`, `notifications`, `loading`, `animations`, `utilities`, `a11y`, `responsive`, `components`, `elements` (element/component class coverage), and `design-system.css` (entry, `@layer` cascade). `system.css` re-targeted as the enqueued entry. 7 superseded legacy partials (color/space/elevation/nav/media/motion/form) removed to end duplicate rule ownership.
  - `src/Views/Elements/` (23): aspect-ratio, avatar, badge, button, checkbox, chip, gravatar, icon, image, input, kbd, label, progress, radio, search-box, select, skeleton, skip-link, spinner, sr-only, textarea, theme-toggle, truncate.
  - `src/Views/Components/` (70): all PLAN-listed components — ~45 SSR-pure (full markup + variants + ARIA), ~25 overlay/behavior (markup + `data-*` hooks + ARIA), 5 ponytail scaffold (chart, map, kanban, rich-editor, signature-pad) with `data-ponytail` markers.
  - `src/Views/Patterns/` (3): header, footer, sidebar. `src/Views/Layouts/login.html` populated. (All 5 prior 0-byte dummies filled.)
  - `src/Views/Scripts/` (9, per-component, vanilla, zero-dep): dropdown, modal, tabs, accordion, collapsible, tooltip, drawer, carousel, toggle. `dropdown.js` (was 0-byte) now has real behaviour. Registered in `apps/Config/AssetsConfig.php` as `ui-*` (enqueued on demand, not auto-loaded).
  - `src/Services/ViewsService.php`: `System.<Role>.<name>` resolver in `path()` → `src/Views/<Role>/<name>.html` (the design-system fragment resolver).
  - `tests/components_check.php`: renders all 96 fragments (empty + sample data); asserts no `&quot;` in attributes, no duplicate static ids, every class resolves to `Tokens/` CSS, every scripted-overlay root `data-*` hook has a script, and the CSS enqueue chain produces a `<link>`.
- `docs/DESIGN-SYSTEM.md` (new): design-system research — 10 highest-starred repos, validation of the curated 124-file requirement list, per-file needs matrix, and a 25-error prevention guide. Corrected from full disk data: 59/93 files carry `Inspired by`, 34 do not; total 124 files.
- `docs/PLAN.md`: Phase 8 section with the complete 121-file creation list (21 CSS in `Tokens/`, 23 elements, 70 components, 3 patterns, 2 scripts, 1 service edit, 1 test), folder rule, naming rule, and verification gate.

### Removed
- `src/Views/Errors/General.html`: unused error page deleted (error views are `404`, `500`, `env`, `base`).

### Fixed
- `src/Services/DripService.php`: `@foreach` now reads its argument with the one-level-nested-paren pattern (like the other directives), so an iterable containing a call with parens — e.g. `@foreach(range(1,7) as $d)` — compiles instead of leaving a dangling `endforeach` parse error.
- `tests/assets_check.php`: 3 assertions updated to the post-Phase-8 contract (face queue = `style.css` + `system/css/system.css`; two `<link>`; the design-system link present).
- `src/Services/DripService.php` (Drip hardening, round 2):
  - `guard()` now allows method calls (`$obj->e()`, `$obj->htmlspecialchars()`) while still rejecting bare global `e()` / `htmlspecialchars()` / `htmlentities()` inside `{{ }}` (N1 false-positive fix).
  - `@if` and `@foreach` are null-coalesced so undefined variables default to `false` / `[]` instead of emitting PHP warnings (N4 Phase-8 blocker).
  - `load()` memoises the compiled template per request, so `filemtime` and `require` happen only once per path (N6/N7 performance).
  - `@extends` theme-layout fallback is explicitly documented as public surface; private surfaces require an explicit layout path (N3/N5).
- `docs/RULES.md`: Drip section updated with the above behaviour, including the method-call guard rule, `@if`/`@foreach` null-coalescing, per-request memo, and public-surface fallback note.

### Changed
- Phase 8 batch 1 (`574e7f6`) — design-system file naming and error/asset wiring:
  - `src/Views/Elements/Badge.html` → `badge.html`, `src/Views/Layouts/Login.html` → `login.html`, `src/Views/Patterns/Header.html` → `header.html`, `src/Views/Scripts/Dropdown.js` → `dropdown.js`, `src/Views/Tokens/System.css` → `system.css` — lowercase filenames across the design-system taxonomy (the framework's `System.<Role>.<name>` resolver and template names are lowercase).
  - `src/Views/Errors/base.html`: stylesheet now points at the whitelisted `/exception/error.css` route instead of the unmasked theme path; `{{!$message}}` corrected to the raw-echo form `{{!$message!}}`.
  - `.errors`: debug-environment error code is `env` (was `ErrorEnv`), matching `src/Views/Errors/env.html`.
  - `apps/Config/AssetsConfig.php`: `app` script registered (`/js/app.js`) so a surface can enqueue the app entry.
  - `src/Services/AssetsService.php`: JS assets under `Views/Scripts` are served only to the `face` surface.
  - `docs/PLAN.md`: P3 added — 5 `data-ponytail` component scaffolds (chart, map, kanban, rich-editor, signature-pad) recorded as deferred future features.
- `CLAUDE.md`: PHP version/path replaced with `8.3.x` and a pointer to `.envrc` for the actual path (LocalWP auto-generates it; the hardcoded `8.3.36+0` was stale).
- `.claude/learnings.json`: corrected `lesson-062` to the owner fact (`Styles/` = CSS outside design system; all design-system CSS in `Tokens/`), added `lesson-063` (correct numbers from full data only), chronological timestamps.
- `src/Services/DripService.php`: Drip template-engine hardening —
  - `@include` second argument now parsed by a balanced-paren scanner (`compileIncludes`/`readExpression`), so a variable, any expression, or a `)` inside a quoted string no longer breaks compilation (was: only a literal array, and a `)` in a string value broke the regex).
  - `guard()` strips quoted strings before the manual-escape check, so `{{ "has e( text" }}` no longer throws `drip_escape`; a real `e()`/`htmlspecialchars()` call is still rejected (fixes a false-positive).
  - `@extends` falls back to the active theme layout when the name is not an app/module/system view (`ViewsService::themeLayoutPath`), so `@extends('index')` works.
  - `@extends` twice now throws `drip_extends` instead of silently keeping the first.
  - `renderFile` no longer loads the child template twice (was: `render` then `load` again).
  - `@style`/`@script` always emit the wrapping tag and sanitise the block: the wrapper's own and the other asset tag are stripped from the content, and any surviving `</tag>` is escaped, so content cannot break out.
  - `@class` documented to accept a list, a map, or a plain string (the string form is handled by `classlist`).
  - `@enqueueStyles`/`@enqueueScripts` kept and documented as the manual-render counterpart of the auto-injected `{{!$head!}}`/`{{!$foot!}}` variables.
- `src/Services/ViewsService.php`: added public `themeLayoutPath()` (used by the `@extends` fallback); `missing()` error now carries the looked-up path for debuggability.
- `src/Helper/UtilitiesHelper.php`: `classlist()` accepts `array|string` (a string is split on whitespace) so `@class("a b")` works.
- `docs/RULES.md`: Drip section updated — `@include` argument rules, `@extends` theme fallback, `@section` layout-only behaviour, `@style`/`@script` sanitisation, `@class` string form, `@enqueue*` vs `$head`/`$foot`.

## [0.0.1] - 2026-11-27

### Added
- **Phase 7 — Security audit & hardening:**
  - `src/Services/AssetsService.php`: `realpath` root-containment guard — reject paths resolving outside `basepath` (finding #3)
  - `src/Kernel/Router.php`: CSRF gate in `run()` — state-changing methods require valid `CSRFService::validateRequest()` token → 419 on failure (finding #4)
  - `.supports` `error_stylesheet_handler()`: filename whitelist (`core.css`, `style.css`); unknown → 404 (finding #5)
  - `src/Kernel/Session.php`: `session.cookie_secure` default flipped to `true` (finding #6)
  - `public/.htaccess`: documented Apache-only `HTTP_AUTHORIZATION` requirement (finding #7)
- **Phase 6 (partial) — error page conditional body:**
  - `src/Kernel/Router.php`: `errorBody()` private method — CLI returns inline markup, web renders themed page via `DripService::renderFile()` (D22).
- **Phase 5 — Session, auth token storage, CSRF, guards:**
  - `src/Kernel/Session.php` (new): final class, lazy writer-starts-session design (D17). Methods: `start()`, `isActive()`, `get()`, `set()`, `has()`, `forget()`, `regenerate()`, `destroy()`, `id()`.
  - `src/Kernel/Session.php` (new): final class, lazy writer-starts-session design (D17). Methods: `start()`, `isActive()`, `get()`, `set()`, `has()`, `forget()`, `regenerate()`, `destroy()`, `id()`.
  - `src/Services/AuthService.php` (new): storage-only — `setTokens()`, `getAccessToken()`, `getRefreshToken()`, `getUser()`, `isAuthenticated()`, `canRefresh()`, `getExpiresAt()`, `clear()`. No `refresh()` — login/refresh is module responsibility (D18).
  - `src/Services/CSRFService.php` (new): per-session token — `token()`, `validate()`, `validateRequest()`, `requiresValidation()`, `regenerate()`, `fieldName()`. `hash_equals` for constant-time compare.
  - `src/Config/AuthConfig.php` (new): fail-closed default — `api_validator => null`. App overrides in `apps/Config/AuthConfig.php`.
  - `tests/auth_check.php` (new): 17 checks — session lifecycle, token storage/expiry, corrupt session safety, CSRF round-trip, API guard 401.
  - `.env.sample`: docblock for `session.cookie_*` (secure=false default, httponly=true, samesite=Strict) and `auth.token_*` (transport=bearer, header=X-Auth-Token).
- `src/Controllers/PrivateController.php`: `authorize(): bool` → `AuthService::isAuthenticated()` (D20). No `exit()`/`header()` — Router handles 403.
- `src/Controllers/ApiController.php`: `authorize(): bool` → Bearer header + `gconfig('auth')['api_validator']` (D19). Added `use Throwable;` import.

### Changed
- **Phase 3 — Welcome module end-to-end:** Complete HMVC module implementation at `modules/Welcome/` with Manifest.json, Config/WelcomeConfig.php, Controllers/WelcomeController.php, Model/WelcomeModel.php, Services/WelcomeService.php, Views/welcome/index.html, Views/welcome/meta.html. Route registered in `apps/Config/RoutesConfig.php` as `GET /welcome => Modules\Welcome\Controllers\WelcomeController::index`.
- `src/Services/ViewsService.php`: added `use function System\genv;` import to fix undefined-function error when resolving module views.

### Changed
- **Naming convention for Phase 4/4b services:** All new services in `src/Services/` follow strict `*Service.php` convention:
  - HTTP client: `HttpService` (not `HttpClient`)
  - Asset SRP split: `AssetConfigService`, `AssetResolverService`, `AssetUrlGeneratorService`, `AssetRendererService`, `AssetServerService`
  - Config files: `HttpConfig.php` (not `HttpClientConfig.php`)

### Fixed
- `src/Views/Tokens/system.css`: broken `@import url("type.css")` → `typography.css` (file `type.css` never existed; runtime `AssetsService::resolve('/system/css/type.css')` returned null, so typography tokens never loaded in the browser).
- `nanoradf` gateway: `publicpath` now resolves to `basepath/public/` under CLI (previously used `getcwd()`, which pointed at the project root when tests ran from there); web SAPI behavior unchanged.
- `src/Services/AssetsService.php::url()`: symbolic id lookup now searches both `register_styles` and `register_scripts` registries instead of inferring asset kind by string-parsing the name (`str_contains('.css')` misclassified plain ids like `style`).

### Changed
- **Phase 2d — Asset register restructuring (breaking change):** Replaced flat `id_registry` key with two separate explicit arrays: `register_styles` and `register_scripts`. Each entry is a struct: `['id' => <string>, 'path' => '<mask-relative-path-with-extension>']`. Path extension is now explicit in config; auto-extension logic removed from `AssetsService::names()`. The renderer builds a `$pathToId` lookup table from registry entries directly, eliminating the previous reverse-loop lookup. Fixes long-standing `array_replace_recursive` empty-array regresi (REPORT A1/A2/A3): enqueue lists are no longer silently overwritten by framework defaults. `design-system` token (`/system/css/System.css`) now enqueued to face surface. Updated docblocks across AssetsService. All 24 asset tests, 14 view tests, route checks, and smoke checks PASS.
- `src/Services/AssetsService.php`: removed dead code — `regex()`, `matchPattern()`, `expand()` (no callers) and the legacy `ds/` fast-path in `url()` (~110 lines).
- `apps/Config/HelperConfig.php`: removed non-English comment; no functional change.
- **Sentinelization:** 19 descriptive throws converted to sentinel keys across `ViewsService`, `DripService`, `Router`; `blackwall()` branch reordered (debug first → sentinel → generic); 19 new sentinel keys added to `.starter` with user-friendly messages. All test suites PASS.

### Docs
- `docs/PLAN.md`: Phase 2 audit — marked the Blade-shaped composer (`Layouts` ← `Patterns` ← `Components`/`Elements`) as **deferred** (scaffold exists, no composer logic); marked the optional registry `scope` key as **deferred** (not implemented; per-surface enqueue separation covers current needs); corrected stale wording (`src/Themes/admin` → `apps/Themes/admin`, `src/Helper/Utilities.php` → `UtilitiesHelper.php`, `mask_urls` location → `src/Config/AssetsConfig.php`). Dated batch-log entries left untouched as history.

### Added
- urlprettify() function in .supports: builds full URLs from paths with auto-detected or configured base URL, normalizes slashes with urlify(), and handles server/protocol detection

### Docs
- Humanized docblocks across framework bootstrap layer (public/index.php, nanoradf, .starter, .config, .structures, .supports): descriptions rewritten for readability while preserving technical accuracy; added @package/@author/@copyright standard headers consistent with existing nanoradf gateway convention.
- `src/Kernel/` docblocks refined: Boot, Router, Dispatcher, Controller class and method descriptions rewritten in plain language; standard headers (`@package NanoRADF`, `@author RADLabs Development Team`, `@copyright Radlabs Studio (c) 1986 - 2026`, `@since 0.0.1`) applied throughout; no logic changes.
- CLAUDE.md Phase 1 checklist enhanced: file reads must always fetch current disk state — never assume content from memory due to potential concurrent edits by user or other agents.
- `apps/Config/` docblocks refined: AssetsConfig, HelperConfig, RoutesConfig, ThemeConfig descriptions rewritten in plain language (what each file decides and how it layers over `src/Config`); standard headers (`@package NanoRADF`, `@author RADLabs Development Team`, `@copyright Radlabs Studio (c) 1986 - 2026`, `@since 0.0.1`) applied; no logic changes.
- `src/Config/` docblocks refined: AssetsConfig, HelperConfig, ThemeConfig descriptions rewritten in plain language (framework defaults, overridden by `apps/Config`); stale `theme` bullet removed from AssetsConfig docblock (theme config moved to ThemeConfig in Phase 2c); standard headers applied; no logic changes.
- `src/Controllers/`, `src/Helper/`, `src/Services/` docblocks refined: controller base classes, helper functions, and AssetsService/DripService/ViewsService class and method descriptions rewritten in plain language; Drip directive list documented; standard headers (`@package NanoRADF`, `@author RADLabs Development Team`, `@copyright Radlabs Studio (c) 1986 - 2026`, `@since 0.0.1`) applied throughout; no logic changes.
- Phase 2c — Surface resolution via class hierarchy: `SurfaceAwareInterface` + `SurfaceResolverTrait` determine surface (`public`/`private`/`api`) from controller inheritance, no mutable `$surface` property; `Controller` implements interface, `Router::run()` and `Controller::respond()` use `getSurface()`.
- Phase 2c — Theme-based layouts: `ViewsService::render()` resolves layout from active theme only (`<theme>/index.html`), no fallback to `src/Views/Layouts/` or `apps/Views/layouts/`; explicit layout argument resolved from active theme folder; new `ViewsService::fragment()` for layout-less rendering; error pages are standalone documents; theme layouts created at `public/themes/default/index.html`, `apps/Themes/default/index.html`, `apps/Themes/admin/index.html`; `apps/Views/layouts/main.html` removed; `ThemeHelper.php` moved to `namespace System`.

### Added
- Config file rename for naming consistency: `apps/Config/Assets.php` → `AppsConfig/AssetsConfig.php`, `apps/Config/Routes.php` → `apps/Config/RoutesConfig.php`, `apps/Config/Helper.php` → `apps/Config/HelperConfig.php` (aligns with `gconf()` stem-to-config resolution pattern used by `ConfigHelper.php`).
- Phase 2b — Security hardening: Security headers (CSP, HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy) applied in `Dispatcher::emit()` via new `securityHeaders()` method; CSP differentiated for JSON vs HTML responses; HSTS only on HTTPS.
- Phase 2c — Code quality & cleanup: Dead code removed from `AssetsService` (`candidate()`, `diskPath()`, `rewrite()`); `ThemeHelper` implemented with global `theme($surface)` function reading from `gconfig('theme')`; Theme config separated from AssetsConfig into dedicated `ThemeConfig.php` (src/Config + apps/Config); `AssetsService::theme()` updated to read from ThemeConfig with backwards-compat aliases (`face`/`bone` → `public`/`private`).
- AssetsService simplification: `url()` and `resolve()` rewritten with segment prefix matching (O(n) string ops) replacing per-request PCRE regex; pre-compiled pattern map cached per surface; `anchor()` helper for config disk path resolution; `allPatterns()` for surface-agnostic resolution.
- Admin theme scaffold: `apps/Themes/admin/css/style.css` and `apps/Themes/admin/js/app.js` created for bone surface asset serving.
- Theme migration: `src/Themes/` → `apps/Themes/` (backend theme assets moved to application layer).
- `.structures`: Added `themesfapp` constant; removed `themesf` from system map.
- `src/Config/AssetsConfig.php`: Updated `mask_urls` bone patterns from `/src/Themes/` to `/apps/Themes/`.
- `src/Services/AssetsService.php`: `anchor()` now handles `/apps/` prefix for theme asset resolution.
- `src/Config/ThemeConfig.php` & `apps/Config/ThemeConfig.php`: Updated docblocks to reference `apps/Themes/`.
- `CLAUDE.md`: Updated directory layout reference.

### Changed
- `apps/Config/AssetsConfig.php`: Restored full override with `enqueue_styles` (style, design-system), `enqueue_scripts` (app), `bone_enqueue_styles` (style), `bone_enqueue_scripts` (app); `id_registry` and `mask_urls` commented (defaults in src/Config).
- `src/Config/ThemeConfig.php` & `apps/Config/ThemeConfig.php`: Structure aligned to `['default' => ['public' => 'default', 'private' => 'default']]` with override `['default' => ['private' => 'admin']]`.
- `src/Helper/ThemeHelper.php`: Implemented global `theme($surface)` function with alias support.
- `src/Services/AssetsService.php`: Removed dead methods; `theme()` reads from ThemeConfig; `url()` and `resolve()` use segment prefix matching; added `patternMap()`, `allPatterns()`, `anchor()`.
- `src/Kernel/Dispatcher.php`: Added `securityHeaders()` called from `emit()`; security headers applied to all responses.
- `tests/assets_check.php`: Updated bone theme expectation to 'admin'; face scripts check updated for cache-buster query string.
- Asset enqueue via symbolic ids (`id_registry` in AssetsConfig): config now uses human-readable ids (`style`, `design-system`, `app`) that resolve to masked URLs via the id registry; render output includes `<link ... id="design-system">` and `<script ... id="app">` attributes.
- Helper autoload moved to `Boot::autoloadHelper()`: called from `initiate()` after PSR-4 registration, using `configfapp` constant to locate `apps/Config/HelperConfig.php` stem list — fixes missing `e()` and `baseurl()` on some load paths.
- `Dispatcher` split: `dispatchAssets()` resolves masked assets against `mask_urls` config and returns absolute file path or null; `serveAsset()` serves the resolved file with headers; `dispatchRoute()` handles MVC route matching. Entrypoint `handle()` orchestrates both stages cleanly separated.
- Token CSS split scaffold: `System.css` now contains only `@import url('base.css');` as first line; modular token files (`color.css`, `space.css`, etc.) move into `src/Views/Tokens/` directory; mask pattern `/system/css/{*}` resolves tokens correctly.

### Changed
- `tests/assets_check.php`: updated expectations to match id-based enqueue (`design-system` → `/system/css/System.css`), added `id=` attribute assertions.
- `tests/smoke_check.php`: corrected helper filename probe (`UtilitiesHelper.php`) and config path (`RoutesConfig.php`).
- `tests/bootstrap_probe.php`: updated config path reference to `RoutesConfig.php`.

### Added
- Phase 2 batch 3 — Pattern-based mask URL engine: `mask_urls` config uses flexible regex patterns with `{*}` path capture and `{face_theme_active_name}` / `{bone_theme_active_name}` placeholders; pattern matching in AssetsService::resolve() supersedes static slug map. Theme-aware asset serving: face routes resolve under public/themes/{theme}/, bone routes under src/Themes/{theme}/ with separate queue dedup via `$queuedFaceAssets` / `$queuedBoneAssets`.
- Helper auto-autoload registry: new `apps/Config/HelperConfig.php` stem list (`['uri', 'utilities']`) loaded by `.starter` after config, before kernel init, ensuring helpers are available when classes start loading. File naming convention aligned to `*Helper.php` suffix (UriHelper, UtilitiesHelper).
- Auto head/foot injection: `Views::render()` now merges default asset tags (`head`, `foot`, `bone_head`, `bone_foot`) into template scope from AssetsService; controller no longer needs manual assignment. WelcomeController cleaned of redundant $head/$foot lines.
- Drip directive engine extension: `@enqueueStyles` → `AssetsService::renderFaceStyles()`, `@enqueueScripts` → `AssetsService::renderFaceScripts()`, `@style` / `@script` for inline blocks (fully qualified namespace in compiled PHP).
- Dispatcher-level asset interception: `Dispatcher::handle()` intercepts masked assets BEFORE Router dispatch; private static `asset()` method serves with proper headers (Content-Type, ETag, Cache-Control, Content-Length); no route entries needed for assets.
- Error pages from `src/Views/Errors/`: 404.html and 500.html created as standalone HTML templates with error.css styling; `Dispatcher::errorPage()` renders them via Drip (no layout wrapping) using hardcoded paths; router throws RuntimeException on 404/405, dispatcher catches and delegates to themed error rendering.
- CSS token design system collapsed: 8 modular partial files (color, space, type, elevation, motion, media, form, nav) merged into single `System.css` (~11.5KB) containing all design tokens; theme folder renamed from admin → default.
- Theme default configuration: `src/Config/Theme.php` defines active theme names per surface (face/bone), defaults to 'default'.
- Config helper and Theme helper: `ConfigHelper.php` (gconf()), `ThemeHelper.php` (activeTheme()) providing typed accessors for app and theme settings.

### Changed
- Echo syntax finalised as `{{$var}}` (escaped) / `{{!$var!}}` (raw); the earlier `|raw` filter idea was dropped — no filter machinery, no `e()` helper. Manual escape functions inside `{{ }}` now throw at compile time instead of silently double-escaping.
- View folders under `apps/Views` are lowercase: a leading capital letter always means a module, so `Layouts.main` would be read as module `Layouts`. `src/Views` keeps its capitalised taxonomy, reached through constants rather than dot-notation.

### Changed
- NFR-1 strengthened: the framework is fully self-contained — no Composer packages, plugins, or third-party runtime/build dependency is required to run, route, dispatch, or render; PSR-4 via `System\Kernel\Boot::autoloader`, no `vendor/`. Dev-time tooling (if any) is optional and never a runtime requirement. Background: every `require`/`use` in the codebase resolves to the app's own namespaces, so no package registry or plugin loader exists.

### Added
- Phase 1 — routing & controllers: `src/Kernel/Router.php` and `src/Kernel/Controller.php`, base controllers `PublicController`, `PrivateController`, `ApiController`, route table `apps/Config/RoutesConfig.php` wired through the gateway. Route keys are flat `'GET /path'` => `Ctrl::class.'::action'`, with prefix groups (`'/admin' => [ 'GET /dash' => ... ]`; inner keys must be full `METHOD /path`); exact-before-parameterised; browser-probed `/`, `/hello/{name}`, `/ping`, `/status/{code}`, `POST /` (405).
- API envelope contract: api-surface `respond()` always emits JSON and sets `Content-Type: application/json; charset=utf-8`. `/status/{code:[45]\d\d}` returns the error envelope `{"ok":false,"error":"scoped failure"}` for a real API error path.
- Gateway simplicity (2026-11-22): dispatch moved to `src/Kernel/Dispatcher.php`; one catch-all in `nanoradf` delegates to `blackwall()` from `.starter`; new error page asset `public/themes/default/css/error.css`.

### Removed
- `.supports` → `read_directories()` (dead code, no caller since `public/index.php` stopped declaring `$directories`; REPORT #4 closed).
- `src/Kernel/Boot.php::initiate()` no longer emits the leftover `echo 'boot initiated!'` debug line (it leaked into every response body). `.config` drops unused entry locals and keeps only constants.

### Changed
- Gateway: one catch-all (`Dispatcher` for the happy path, `blackwall()` for faults). Disclosure per `is_debug()` (driven by `app.debug`); `APP_DEBUG` constant removed.
- Router capture groups are canonicalized to positional slots so sibling patterns with different placeholder names cannot collide.
- Route table: flat `'GET /path'` keys; prefix group key is the prefix; inner keys must be full `METHOD /path`; `Allow:` derived from the table; `HEAD` served from the GET candidate with an empty body.

### Fixed
- Route named-group collision (e.g. `/x/{name}` vs `/x/{id:\d+}`) captured the wrong value; fixed with canonical capture slots. Covered by `tests/route_check.php` and commit `9371800`.
- API media type: `respond()` on the api surface emits JSON with `Content-Type: application/json; charset=utf-8`; the gateway now applies response headers before the status line so HTML vs JSON never collide.
- The gateway's runtime error branch is gated by `APP_DEBUG` (from `app.debug`); the earlier entry-level `$debug` switch was removed so `app.debug` drives disclosure again (no duplicate/conflicting master). Logs status-normalised entries; bootstrap sentinels keep their friendly messages.
- Two-root autoload contract (D10, Phase 0b): `App\…` → `apps/` and `Modules\…` → `modules/` always active; namespaces `nssys`/`nsapp`/`nsmod`; `app.modules` gates the per-module templates (`configfmod`, `controllersfmod`, `modelfmod`, `servicesfmod`, `viewsfmod`). `tests/layout_check.php` asserts both roots resolve + template gate.

### Fixed
- Audit of the refactored bootstrap (`index.php`, `nanoradf`, `.config`, `.structures`, `Boot.php`): removed a fatal `Undefined constant "nsappmod"` in the autoloader/tests (`nsappmod`/`appmodf` were never defined), removed the `echo` debug leak in `.structures`, corrected modular namespace to `Modules\`, made `app.modules` functional again, and gated error disclosure with `$debug` in `index.php` (was hardcoded true, breaking FR-10).
- `.starter` / `genv` dotenv consolidation: `.starter` is now the single `.env` parser (dotted keys, first-wins, inline `#` strip, silent skip when missing; registers via `putenv()` + `$_ENV`); `genv()` became a `getenv()` wrapper with `enval()` typing — removed its duplicate file parser, static cache, and `env_clear_cache()` (no callers).

### Added

- Project bootstrap chain: `public/index.php` → `nanoradf` → `.config` → `.supports` → `.structures` → `src/Kernel/Boot.php` with `initiate()` guard and gated error output.
- Global helper library in `.supports` (`is`, `urlify`, `namespacify`, `pathify`, `interlace`, `gserver`, `enval`, `genv`, `statc`, `fl`).
- Directory/namespace structure map (`.structures`, `is_dir` guarded) and PSR-4 autoloader for `System\...` and `App\...` / `App\Modules\...`.
- Application scaffold: `apps/` (Routes, Welcome module, shared Services) and `src/` core placeholders (Kernel Router/Controller, base controllers, Services, Helper, Contracts, Views taxonomy, themes).
- Web entry hardening: `.htaccess` front controller, `$debug`-gated error disclosure (was `app.env`/`app.debug`) with `error_log` fallback.
- `.env` environment template (RADYK-style dot-notation keys).
- Project documentation: completed `CLAUDE.md` (Dev URL, Modular Architecture, Blade-shaped View System, Directory Layout, File Boundary, Secure Coding Rules) and new `docs/RULES.md`, `docs/PLAN.md`, `docs/PRD.md`, `docs/REPORT.md`, `docs/CHANGELOG.md`; expanded `README.md`.
- `docs/PLAN.md` track log: plan-vs-code status verification records (`>track` runs).
- PRD/PLAN coverage for the `app.modules` env toggle: flat vs modular `apps/` layout, default `false` when key missing, everything except `Manifest.json` moves flat, single `App\` PSR-4 root (PRD FR-11, PLAN Phase 0b, decision D6).
- `.env` docblocks for `app.modules` and `app.mode` (available values, defaults, effects); `app.mode` coverage in PRD FR-12 and PLAN decision D8 (next to Phase 4 headless/SSR work).
- `.gitignore` for local-only files (`.env`, `.envrc`, `.vscode/`, `sql/local.sql`, `docs/CONFIG.md`, `/vendor/`).
- `tests/` directory for all test/smoke-check files (decision D7); bootstrap smoke check at `tests/smoke_check.php`, self-contained from any working directory.
- Phase 0b — `app.modules` layout toggle (decisions D6/D9/D10, PRD FR-11/FR-13): two-root autoload. Namespaces `nsapp=`App`, `nsmod=`Modules`; path roots `apps/` (main MVC) and `modules/` (optional HMVC). `app.modules=true` registers the per-module templates under `modules/%s/…`; `false`/absent leaves roots resolving but templates unregistered. All registered in `.structures`, resolved by `System\Kernel\Boot::autoloader`.
- Phase 0b layout verification added: `tests/layout_check.php` toggles `.env` `app.modules=true`/`false` (auto-restores `.env`), boots the real entry in a subprocess per mode, asserts constants + autoload resolution. Companion probe: `tests/bootstrap_probe.php`.

### Changed

- `nanoradf` — gateway slimmed (+19/−39): guarded `.starter` load (`$error='starter'`), version gate / `.supports` / `.config` loading delegated to the `.starter` sentinel chain, kernel hand-off reduced to a single `$error` throw + `initiate()`; catch maps sentinel codes (`starter`, `phpmin`, `common`, `config`, `structure`, `boot`, `kernel`) to friendly messages, `APP_DEBUG` appends `file:line`.
- Gateway relocated: `public/nanoradf` → project-root `nanoradf` (entry `public/index.php` now requires it); `.starter` (dotenv loader) required before `.supports`.
- `.supports` — helper renames: `__f()`→`fl()`, `__env()`→`genv()`, `__server()`→`gserver()`, `cast_value()`→`enval()`, `__s()`→`statc()`; call sites in `.config`, `nanoradf`, `.structures`, and `tests/bootstrap_probe.php` updated.
- `CLAUDE.md` — `>branch` custom command now follows the Branching Model: derive `<type>/<slug>` from the task (`feat`/`fix`/`hotfix`/`patch`), verify unused local + `origin`, create from the `dev` tip, and switch.

- `.config` — registers `appf`/`modulesf`/`systemf` from entry vars + namespaces `nsapp`/`nsmod`/`nssys`; structural guard requires `modulesf` + `kernelf`.
- `public/nanoradf` — failure handler: `$code = $th->getCode() ?: 500`; error appended to `<root>/storage/logs/system.log` via `error_log(…, 3, $path)` (auto-mkdir, fallback to default log if unwritable); generic body unless `$debug`; 404 guard requires all entry folder vars (`||`).
- `public/nanoradf` — error path uses plain concatenation (`basepath . '/storage/logs/system.log'`, `"{$log_dir}/system.log"`) instead of `interlace()`; double separator tolerated by Windows paths.
- `.structures` — Phase 0b layout toggle (D6/D9/D10): root namespaces `nsapp`=`App`, `nsmod`=`Modules`; flat app folders (`configfapp`, `controllersfapp`, `modelfapp`, `servicesfapp`, `viewsfapp`); per-module templates (`configfmod`, `controllersfmod`, `modelfmod`, `servicesfmod`, `viewsfmod`) only when `app.modules=true`.
- `src/Kernel/Boot.php` — `autoloader()` two roots: `nssys`→`src/`, `nsapp`→`apps/`, `nsmod`→`modules/`.
- `public/index.php` — declares `$modules_folder = 'modules'`; `$debug` master disclosure flag (default false).
- `public/nanoradf` — gateway (renamed from `public/nanoradf.php`).
- `.structures` — app map gains flat-mode folders (`controllersfapp`, `modelfapp`, `viewsfapp` + namespace constants); new per-module folder/namespace template map (`configf`, `controllersf`, `modelf`, `servicesf`, `viewsf` with `%s` module-name placeholders); explicit `else {continue;}` guards; 404 guard.
- `public/nanoradf.php` — 404 when an entry point sets neither `$application_folder` nor `$system_folder`; decides the `appdebug` constant before boot; `message in file:line` detail only when `appdebug === true` (generic message otherwise; details always to `error_log`).
- `src/Kernel/Boot.php` — `initiate()` no longer defines `basepath`/`publicpath`/`sep` nor re-requires `.supports`/`.structures`; the entry chain owns bootstrap, the kernel only registers the autoloader.

### Fixed

- `System\Kernel\Boot::autoloader` read undeclared static properties `self::$nssys` / `self::$nsmod` — first class load threw `Error: Access to undeclared static property`. Now reads the global namespace constants registered by `.config` / `.structures`.
- `System\Kernel\Boot::autoloader` resolved module paths from undefined constant `modulesf`; the constant defined by `.structures` is `modulesfapp`. First module class load threw `Error: Undefined constant`. Now resolves via the `modulesfapp` constant.
