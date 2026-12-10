# Owner Role Migration Specification — BrewMetrics → NanoRADF PHP

**Source:** `/Users/rahen/Projects/BrewMatrics` (JavaScript/Node.js SPA)  
**Target:** NanoRADF PHP framework (server-side rendered, headless-capable)  
**Scope:** Owner role only — all views, business logic, formulas, data models, API contracts

---

## 1. Architecture Overview

### 1.1 Source Stack (BrewMetrics)
- **Runtime:** Node.js (ESM modules, `.mjs`)
- **Frontend:** Vanilla JS SPA with hash routing (`#view`)
- **State:** Central `Store` (observable, shallow-merge)
- **Templates:** HTML fragments loaded via `TemplateLoader` + `bind` (DOM-based)
- **I18n:** Custom `I18n` with `data-i18n` attributes
- **Backend:** SQLite (better-sqlite3 sync) + REST API (`/api/owner/*`, `/api/cashier/*`, `/api/public/*`)
- **Auth:** PIN-based, role `owner`/`cashier`, session tokens in `sessions` table
- **Real-time:** Server-sent events / polling (30s owner, 5s cashier)

### 1.2 Target Stack (NanoRADF PHP)
- **Runtime:** PHP 8.1+, `declare(strict_types=1)`
- **Rendering:** Server-side (Drip template engine, Blade-shaped directives)
- **State:** PHP session (`$_SESSION`) + server-side catalog state
- **Templates:** `.html` files in `src/Views/` taxonomy (Components, Elements, Layouts, Patterns, Errors, Scripts, Tokens)
- **I18n:** PHP array-based, `{{ $t('key') }}` in Drip
- **Backend:** Same SQLite schema, PHP PDO, server-to-server HTTP client for headless mode
- **Auth:** PHP session, `HttpOnly`/`SameSite=Strict`/`Secure` cookies
- **Polling:** Optional, via AJAX endpoints returning JSON

---

## 2. Data Models (Catalog State)

### 2.1 Catalog Structure (`owner_state.payload`)

```json
{
  "categories": [
    { "id": "M", "label": "Bahan Makanan", "wastePct": 0.04 },
    { "id": "K", "label": "Kemasan Takeaway", "wastePct": 0.015 },
    { "id": "C", "label": "Consumable", "wastePct": 0.015 },
    { "id": "B", "label": "Bahan Minuman", "wastePct": 0.02 },
    { "id": "G", "label": "Condiments & Garnish", "wastePct": 0.03 },
    { "id": "S", "label": "Cleaning & Sanitation", "wastePct": 0.005 },
    { "id": "F", "label": "Cooking Fuel & Gas", "wastePct": 0.005 }
  ],
  "ingredients": [
    {
      "code": "B01",
      "name": "Kopi Robusta",
      "cat": "Bahan Minuman",
      "unit": "gram",
      "qty": 1000,
      "price": 120000,
      "waste": 0.02,
      "minStock": 200,
      "priceHistory": [
        { "date": "2025-01-15T10:00:00.000Z", "packQty": 1000, "packPrice": 120000, "totalPaid": 120000, "receivedQty": 1000, "source": "receiving" }
      ]
    }
  ],
  "recipes": [
    {
      "id": "menu-uuid",
      "name": "Espresso",
      "description": "",
      "image": "",
      "kind": "menu",
      "yield": 36,
      "yieldUOM": "ml",
      "lines": [
        { "type": "Bahan", "name": "Kopi Robusta", "qty": 18, "unit": "gram" },
        { "type": "Kemasan", "name": "Cup 8oz", "qty": 1, "unit": "pcs" }
      ]
    },
    {
      "id": "sub-uuid",
      "name": "Simple Syrup",
      "kind": "sub",
      "yield": 500,
      "yieldUOM": "ml",
      "lines": [
        { "type": "Bahan", "name": "Gula Pasir", "qty": 500, "unit": "gram" },
        { "type": "Bahan", "name": "Air", "qty": 500, "unit": "ml" }
      ]
    }
  ],
  "prices": [
    { "dineIn": 25000, "takeaway": 22000, "volume": 120, "manualDineIn": false, "manualTakeaway": false }
  ],
  "bep": {
    "capex": [
      { "name": "Espresso Machine", "price": 50000000, "months": 36 }
    ],
    "opex": [
      { "name": "Listrik & Air", "value": 2000000 }
    ],
    "salesMix": [
      { "recipeId": "menu-uuid", "menu": "Espresso", "mix": 0.4 }
    ]
  },
  "params": {
    "gofood": { "comm": 0.20, "fee": 1000, "ppn": 0.11, "evidence": { "verifiedAt": "2025-01-15", "source": "GoFood Merchant Portal", "commissionRate": 0.20, "fixedFee": 1000, "taxRate": 0.11 } },
    "grab": { "comm": 0.25, "fee": 0, "ppn": 0.11, "evidence": null },
    "shopee": { "comm": 0.20, "fee": 0, "ppn": 0.11, "evidence": null }
  },
  "settings": {
    "promoDiscount": 0.20,
    "promoMerchant": 0.50,
    "targetFoodCost": 0.32,
    "isBakery": false,
    "populateDemoOnReset": false
  }
}
```

### 2.2 Key Invariants
- `prices.length === recipes.length` (auto-padded with zeros)
- `ingredients[i].code` format: `{categoryId}{NN}` (e.g., `B01`, `M12`)
- `recipes[i].id` = UUID (client-generated, server accepts)
- `bep.salesMix` rows reference `recipeId` (rename-safe)
- `priceHistory` append-only, latest entry = current cost basis

---

## 3. Owner Views (Routes)

| Route (Hash) | View Key | Nav Group | Poll | Template |
|--------------|----------|-----------|------|----------|
| `#beranda` | `beranda` | `beranda` | ✅ | `pages/beranda.html` |
| `#panduan` | `panduan` | `more` | | `pages/panduan.html` |
| `#pengaturan` | `pengaturan` | `more` | | `pages/pengaturan.html` |
| `#riwayat` | `riwayat` | `riwayat` | ✅ | `pages/riwayat.html` |
| `#menu` | `menu` | `menu` | | `pages/menu.html` |
| `#menuEdit` | `menuEdit` | `menu` | | `pages/menu-edit.html` |
| `#hpp` | `hpp` | `more` | ✅ | `pages/hpp.html` |
| `#stok` | `stok` | `stok` | ✅ | `pages/stok.html` |
| `#pengeluaran` | `pengeluaran` | `pengeluaran` | | `pages/pengeluaran.html` |
| `#master` | `master` | `more` | | `pages/kategori-bahan.html` |
| `#categoryAdd` | `categoryAdd` | `more` | | `pages/category-add.html` |
| `#bahan` | `bahan` | `more` | | `pages/bahan-baku.html` |
| `#ingredientAdd` | `ingredientAdd` | `more` | | `pages/ingredient-add.html` |
| `#revers` | `revers` | `more` | | `pages/reverse-ojol.html` |
| `#bep` | `bep` | `more` | | `pages/bep.html` |
| `#sim` | `sim` | `more` | | `pages/simulator.html` |
| `#matrix` | `matrix` | `more` | | `pages/menu-engineering.html` |
| `#espresso` | `espresso` | `more` | | `pages/ratio-shell.html` |
| `#pour` | `pour` | `more` | | `pages/ratio-shell.html` |
| `#longblack` | `longblack` | `more` | | `pages/ratio-shell.html` |
| `#coldbrew` | `coldbrew` | `more` | | `pages/ratio-shell.html` |

**Legacy aliases** (auto-redirect):
- `#io`, `#pin` → `#pengaturan`
- `#resep`, `#harga`, `#margin` → `#menu`

---

## 4. Business Logic — Core Formulas

### 4.1 Unit Conversion (`app/domain/units.mjs`)

```php
// Families: mass (g, kg, oz), volume (ml, l), count (pcs)
// Cross-family conversion returns null (no density assumption)
function convertQuantity(float $quantity, string $fromUnit, string $toUnit): ?float
```

**Unit Base Values:**
- `g`/`gram` = 1, `kg` = 1000, `oz` = 28.3495
- `ml` = 1, `l`/`liter`/`litre` = 1000
- `pcs`/`piece`/`pieces` = 1

### 4.2 Ingredient Unit Cost (`app/domain/pricing.mjs`)

```php
function unitCostInfo(array $catalog, string $ingredientName): array
// Returns: ['cost' => float, 'ok' => bool, 'reason' => string]
// cost = price / (qty * (1 - waste))
// Fails if: ingredient not found, qty <= 0, waste not in [0,1), net qty <= 0, price invalid
```

### 4.3 Recipe Cost Detail (`app/domain/pricing.mjs`)

```php
function recipeCostDetail(array $catalog, array $recipe, array $seen = []): array
// Returns: ['dine' => float, 'pack' => float, 'takeaway' => float, 'issues' => string[]]
// Sub-recipe lines: cost = (sub batch cost / sub yield) * converted qty
// Issues collected: missing ingredient, invalid qty, unit mismatch, cycle, zero yield
```

### 4.4 Recipe HPP for Orders (`app/domain/pricing.mjs`)

```php
function computeRecipeHpp(array $catalog, string $recipeName, string $channel, array $seen = []): ?array
// channel: 'dineIn' → dine only; else dine+pack
// Returns null if any line cannot be costed (never partial)
// Returns: ['dine' => int, 'pack' => int, 'total' => int, 'takeaway' => int] (whole rupiah)
```

### 4.5 Expand Recipe Requirements (`app/domain/pricing.mjs`)

```php
function expandRecipeRequirements(array $catalog, string $menuName, int $portions = 1, Set $seen = null): Map
// Returns Map<stockKey, totalQty> for stock deduction
// Sub-recipes expand recursively through yield ratio
// Cross-family unit conversion skips line
```

### 4.6 Stock Key (`app/domain/pricing.mjs`)

```php
function stockKey(string $name): string
// Lowercase, trimmed, locale-aware (id-ID)
```

### 4.7 Costing Metrics (`app/domain/costing.mjs`)

```php
// Food Cost % = HPP / Price
// Gross Margin % = (Price - HPP) / Price
// Markup % = (Price - HPP) / HPP
// Contribution Rupiah = Price - HPP - ExtraVariableCost
// Contribution Margin % = Contribution / Price

function recipeMetrics(array $opts): array
// opts: hpp, price, extraVariableCost, targetFoodCost, costComplete
// Returns: status (ok/warn/critical/no-price/incomplete), foodCostPct, grossMarginPct, markupPct, contributionRupiah, contributionMarginPct
```

### 4.8 Channel Quote (Ojol Pricing) (`app/domain/costing.mjs`)

```php
function channelQuote(array $opts): ?array
// Model: (listed * commission + fee) * (1 + tax) = cost
// listed = roundUpTo((netTarget + fee*(1+tax)) / (1 - commission*(1+tax)), 500)
// Returns: raw, listed, feeTotal, commPpn, ppnOnFee, fixedFee, net
// Denominator must be > 0
```

### 4.9 Rate Evidence (`app/domain/costing.mjs`)

```php
function rateEvidenceStatus(array $params): array
// Verified iff: evidence object exists, has verifiedAt (YYYY-MM-DD), source (non-empty), snapshot matches current comm/fee/ppn
// Returns: status (verified/stale/unverified), verified (bool), verifiedAt, source, mismatch
```

### 4.10 Break-Even Units (`app/domain/costing.mjs`)

```php
function breakEvenUnits(float $fixedCost, float $weightedContribution): ?int
// Returns ceil(fixedCost / weightedContribution) or null if invalid
```

### 4.11 Margin Health Check (`app/domain/costing.mjs`)

```php
function marginHealthCheck(array $recipeTotals, float $price, array $target, array $opts = []): array
// floor default 3000
// warnLowMargin: target.margin < 0.5
// warnThinContribution: (price - HPP) < floor
// Returns: warnLowMargin, warnThinContribution, spread, floor, reasons[]
```

### 4.12 Resolve Mix Rows (`app/domain/costing.mjs`)

```php
function resolveMixRows(array $mixRows, array $recipes): array
// ID-first lookup (rename-safe), fallback to name
// Returns rows with recipeId, menu, orphaned flag
// Persists recipeId + current name back to state
```

### 4.13 Pack Price from Purchase (`app/domain/costing.mjs`)

```php
function packPriceFromPurchase(float $totalPaid, float $packQty, float $receivedQty): ?float
// packPrice = totalPaid * packQty / receivedQty
```

### 4.14 Price History (`app/domain/costing.mjs`)

```php
function appendPriceHistory(array &$ing, array $entry): ?array
// Mutates ingredient, pushes record, updates ing.price & ing.qty
// entry: date, packQty, packPrice, totalPaid?, receivedQty?, note?, source ('manual'|'receiving')
```

### 4.15 Menu Stats & Matrix Classification (`app/owner/owner.helpers.mjs`)

```php
function menuStats(array $catalog): array
// Returns array of: ri, name, hpp, price, profit, volume, incomplete
// profit = price - hpp (takeaway), null if incomplete

function classifyMatrix(array $catalog): array
// Adds quad: stars (hiP,hiV), plowhorse (loP,hiV), puzzle (hiP,loV), dog (loP,loV)
// Medians computed on complete rows (profit) and all rows (volume)
```

### 4.16 Monthly Usage Map (`app/owner/owner.helpers.mjs`)

```php
function monthlyUsageMap(array $catalog, array $orders, string $monthKey): Map
// Expands each order item via expandRecipeRequirements
// Returns Map<stockKey, totalQty>
```

### 4.17 Low Stock Count (`app/owner/owner.helpers.mjs`)

```php
function lowStockCount(array $catalog, array $balances, Map $usageMap, int $daysElapsed): int
// Low if: minStock set && balance <= minStock
// OR minStock not set && (usage/daysElapsed) > 0 && balance / (usage/daysElapsed) <= 3
```

### 4.18 Food Cost Target (`app/owner/owner.helpers.mjs`)

```php
function foodCostTarget(array $catalog, array $recipe, array $benchmark): array
// Returns: low, high, hppWarn, override (bool)
// Default: beverage 0.18–0.25, food 0.28–0.35
// Bakery mode: beverage 0.18–0.25, food 0.28–0.35 (same but bakeryHigh=0.35)
// Per-recipe override via recipe.targetFoodCost
```

### 4.19 Recipe Totals (`app/owner/owner.helpers.mjs`)

```php
function recipeTotals(array $catalog, array $recipe): array
// Wrapper around recipeCostDetail, returns dine, pack, takeaway, issues
```

### 4.20 Sync Volumes from Sales (`app/owner/owner.helpers.mjs`)

```php
function syncVolumesFromSales(array &$catalog, array $orders, string $monthKey): bool
// Updates catalog.prices[ri].volume from monthlyUsageMap
// Returns true if any changed
```

### 4.21 Monthly Volume by Name (`app/owner/owner.helpers.mjs`)

```php
function monthlyVolumeByName(array $orders, string $monthKey): Map
// Returns Map<menuName, qty> for paid completed orders in month
```

### 4.22 Sub Cost Of (`app/owner/owner.helpers.mjs`)

```php
function subCostOf(array $catalog, string $name): ?array
// Returns subCostDetail result or null
```

### 4.23 Recipe Cycle Guard (`app/owner/owner.helpers.mjs`)

```php
function recipeCycleGuard(array $catalog, string $recipeName, string $candidateSubName): bool
// Returns true if adding candidateSubName as sub-recipe would create cycle
```

### 4.24 Validate Ingredient/Category Input (`app/owner/owner.helpers.mjs`)

```php
function validateIngredientInput(array $input): array
// Returns issues[] (empty = valid)

function validateCategoryInput(array $input): array
```

### 4.25 Known Waste % (`app/owner/owner.helpers.mjs`)

```php
function knownWastePct(string $categoryLabel): float
// Returns seeded wastePct for category or 0
```

### 4.26 Alt Unit Of (`app/owner/owner.helpers.mjs`)

```php
function altUnitOf(string $unit, float $qty): string
// gram>=1000 → " = X kg", ml>=1000 → " = X L", etc.
```

### 4.27 Conv Qty (`app/owner/owner.helpers.mjs`)

```php
function convQty(float $value, string $from, string $to): float
// Wrapper around convertQuantity, returns NaN on failure
```

### 4.28 Next Code For (`app/owner/owner.helpers.mjs`)

```php
function nextCodeFor(array $catalog, string $catLabel, ?array $exclude = null): string
// Finds next sequential code for category prefix
```

### 4.29 Regenerate Codes (`app/owner/owner.helpers.mjs`)

```php
function regenerateCodes(array &$catalog): array
// Renumbers all ingredient codes by category prefix
```

### 4.30 Detect Category (`app/owner/owner.helpers.mjs`)

```php
function detectCategory(string $name): string
// Keyword heuristics → category label
```

### 4.31 Normalize Catalog (`app/owner/owner.helpers.mjs`)

```php
function normalizeCatalog(array $input, array $options = []): array
// Boot migrations: seed categories, wastePct, bep structure, params defaults, price padding, ID generation, mix resolution, code regeneration
// Options: seedCategories, seedBep, idGen
```

### 4.32 Demo Catalog (`app/owner/owner.store.mjs`)

```php
function demoCatalog(array $options = []): array
// Pre-filled demo ingredients, recipes, BEP rows
```

---

## 5. Ratio Formulas (`app/domain/formula.mjs`)

### 5.1 Espresso
```
Input: in (g), yield (g), time (s)
Ratio = yield / in
Yield ML = round(yield * 1.05)
Bands: ≤1.5 Ristretto, 1.5–2.2 Normale, 2.2–3 Lungo, >3 Very Light
Advisories: time missing, time outside 25-30s (for normale), ratio outside 1-4
```

### 5.2 Pour Over
```
Input: dose (g), ratio, totaltime (s), method (continuous|46|bloom|custom)
Water = dose * ratio
Output = water - 2.1 * dose (LRR)
Methods:
- continuous: single pour
- 46: 5 pours at 40/40/60/60/60% at 0%, 21%, 43%, 62%, 76% of time
- bloom: bloom = min(2*dose, water*0.5) at 30% time, main at 85%
- custom: user-defined schedule (time m:ss, amount ml), must sum to water
Advisories: ratio outside 12-20, custom schedule validation
```

### 5.3 Long Black
```
Input: espresso (g yield), water (ml)
Espresso ML = espressoYieldML(espresso)
Total = espressoML + water
Ratio = water / espresso
Advisory: ratio outside 2.5-4.5
```

### 5.4 Cold Brew
```
Input: coffee (g), ratio, time (h), style (concentrate|rtd)
Water = coffee * ratio
Held = 2.5 * coffee
Brewed = max(0, water - held)
Dilution: concentrate ratio≤4→2, ratio 5/8→1, rtd→0
After dilution = brewed * (1 + dilution)
Advisories: held≥water, concentrate time 12-24h, concentrate ratio 4-8, rtd ratio 12-15, rtd time 4-36h
```

### 5.5 Preset Storage
- Custom presets stored in `localStorage` key `bm_custom_presets` + server preference `custom`
- Only known fields per formula type persisted (via `presetSet`)
- Legacy `longblack.shots` normalized to `espresso` (shots * 18g)

---

## 6. BEP (Break-Even Point) Logic (`app/owner/views/bep.view.mjs`)

### 6.1 Fixed Cost Calculation
```
Monthly Fixed = Σ(capex.price / capex.months) + Σ(opex.value)
Requires: all items have price>0, months>0 (capex)
```

### 6.2 Sales Mix Resolution
- Manual mix: user-entered `mix` per menu (must sum ≈ 1.0)
- Actual mix: derived from paid completed orders in current month
- Actual mix used if: paid orders exist AND menus have valid cost+price
- Weighted contribution = Σ(contribution * mix) for active mix rows

### 6.3 Break-Even
```
BEP Monthly = ceil(Monthly Fixed / Weighted Contribution)
BEP Daily = ceil(BEP Monthly / 30)
Scenarios: 15, 30, 50 cups/day → profit = q*30*weightedMargin - fixed
```

### 6.4 Blocked Conditions
- Fixed cost incomplete
- Weighted margin ≤ 0 or unavailable
- Mix issues: menu not found, cost incomplete, price missing

---

## 7. Stock / Inventory Logic

### 7.1 Stock Movements (Append-Only)
- Table: `stock_movements` (id, ingredient_key, delta_milli, unit, reason, ref_order_id, note, created_at)
- Reasons: `in`, `out`, `adjust`
- Triggers prevent UPDATE/DELETE
- Unique index on (ref_order_id, ingredient_key) WHERE reason='out' (idempotent order consumption)

### 7.2 Balance Calculation
```
balance = Σ(delta_milli) / 1000 per ingredient_key
```

### 7.3 Order Stock Consumption
- On order completion: expandRecipeRequirements for each line item
- Aggregate by ingredient_key (multiple menus may share ingredient)
- Insert single `out` movement per ingredient with aggregated delta
- Idempotent via unique index

### 7.4 Stock-In with Price Recording
- User enters: qty, packQty, totalPaid
- packPrice = packPriceFromPurchase(totalPaid, packQty, receivedQty)
- Appends to ingredient.priceHistory, updates ingredient.price & ingredient.qty
- Rollback on server failure

### 7.5 Opname (Adjustment)
- User enters actual count
- delta = actual - currentBalance
- Inserts `adjust` movement

### 7.6 Min Stock Threshold
- Per-ingredient `minStock` (optional)
- Low stock: balance <= minStock (if set) OR daysLeft <= 3 (if not set)
- daysLeft = balance / (monthlyUsage / daysElapsed)

---

## 8. Order Flow & HPP Snapshots

### 8.1 Order Creation
- Source: `customer` (public) or `cashier` (POS)
- Channel: `dineIn` (customer + tableCode), `takeaway`, `ojol`
- Payment: `cash`, `qris`, `other` → status `unpaid`/`pending`/`paid`
- Items: menuId, name, quantity, unitPriceRupiah, lineTotalRupiah, hppRupiah, discountRupiah

### 8.2 HPP Snapshot on Order
- For each line: `computeRecipeHpp(catalog, menuName, channel)` at order time
- Stored in `order_lines.hpp_rupiah` (whole rupiah)
- Null if any line cannot be costed (order still created, HPP missing)

### 8.3 Order Status Transitions
```
submitted → accepted → preparing → ready → completed
                    ↘ cancelled
```

### 8.4 Payment Confirmation
- Updates `payments` table: status=paid, method, tendered, change, reference, confirmed_at
- Touches `orders.updated_at`

---

## 9. API Contracts (Owner)

### 9.1 GET `/api/owner/state`
```json
{ "state": { ...catalog... }, "updatedAt": "2025-01-15T10:30:00.000Z" }
```

### 9.2 PUT `/api/owner/state`
```json
// Request
{ "state": { ...catalog... }, "baseUpdatedAt": "2025-01-15T10:30:00.000Z" }
// Response 200: { "updatedAt": "2025-01-15T10:35:00.000Z" }
// Response 409: { "error": "Conflict", "conflictHandled": true }
```

### 9.3 GET `/api/owner/preferences`
```json
{ "preferences": { "hargacols": ["hppDine","hppTake",...], "sim": {...}, "custom": {...}, "backup": { "at": "..." } } }
```

### 9.4 PUT `/api/owner/preferences/{key}`
```json
{ "value": ... }
```

### 9.5 GET `/api/owner/backup`
```json
{
  "format": "brewmetrics-local-backup",
  "version": 1,
  "exportedAt": "2025-01-15T10:30:00.000Z",
  "data": { "ownerState": {...}, "preferences": {...}, "orders": [...], "stockMovements": [...] }
}
```

### 9.6 POST `/api/owner/backup` (restore)
```json
// Request: backup object from GET
// Response: { "yieldRepairs": [...] }
```

### 9.7 POST `/api/owner/legacy-import`
```json
{ "ownerState": {...}, "preferences": {...} }
```

### 9.8 GET `/api/owner/orders?limit=10000`
```json
{ "orders": [ { ...order with items... }, ... ] }
```

### 9.9 GET `/api/owner/expenses`
```json
{ "expenses": [ { id, date, category, amountRupiah, method, note, voidedAt, createdAt }, ... ] }
```

### 9.10 POST `/api/owner/expenses`
```json
{ "date": "2025-01-15", "category": "Listrik", "amountRupiah": 2000000, "method": "transfer", "note": "Bulan Januari" }
// Response: { "id": "uuid" }
```

### 9.11 POST `/api/owner/expenses/{id}/void`
```json
// Response: 200 OK
```

### 9.12 GET `/api/owner/stock/summary`
```json
{
  "balances": { "kopi robusta": 500.5, ... },
  "soldOut": [ "Espresso", ... ],
  "movements": [ { id, ingredientKey, delta, unit, reason, orderId, note, createdAt }, ... ]
}
```

### 9.13 POST `/api/owner/stock/movement`
```json
{ "ingredientKey": "Kopi Robusta", "delta": 1000, "unit": "gram", "reason": "in", "orderId": null, "note": "Pembelian" }
// Response: true
```

---

## 10. UI Components & Interactions

### 10.1 Navigation
- Sidebar with collapsible sections: POS, Biaya & Bahan, Formula
- Bottom nav (mobile): Beranda, Pesanan, Stok, Menu, Lainnya (more sheet)
- More sheet replicates sidebar groups

### 10.2 Toast System
- Single toast, auto-dismiss 3s
- Types: success, warning, error, info

### 10.3 Modal System
- Confirm dialog (async `confirmInApp`)
- Text entry dialog (async `promptInApp`)
- Custom modal nodes (stock in/opname)

### 10.4 Column Toggle (HPP View)
- Persisted via preference `hargacols` (server) + localStorage mirror
- Default visible: `hppDine`, `hppTake`, `contrib`, `net`

### 10.5 Polling
- Views in `POLL_VIEWS`: `beranda`, `riwayat`, `hpp`, `stok`
- Interval: 30s (config `pollOwnerMs`)
- Triggers re-render via store `setRoute` (same route)

---

## 11. PHP Porting Checklist

### 11.1 Domain Layer (Pure Functions)
- [ ] `Units` class: `family()`, `convertQuantity()`
- [ ] `Pricing` class: `unitCostInfo()`, `recipeCostDetail()`, `computeRecipeHpp()`, `expandRecipeRequirements()`, `stockKey()`, `subCostDetail()`
- [ ] `Costing` class: `recipeMetrics()`, `channelQuote()`, `rateEvidenceStatus()`, `breakEvenUnits()`, `marginHealthCheck()`, `resolveMixRows()`, `packPriceFromPurchase()`, `appendPriceHistory()`, `lastPriceEntry()`
- [ ] `Formula` class: `parseClock()`, `ratioText()`, `espressoYieldML()`, `dilutionFor()`, `bloomWater()`, `pourOutput()`, `presetSet()`, `normalizePresetSet()`, `createFormula()` → compute methods
- [ ] `Inventory` class: `toQuantityMilli()`, `inventoryBalances()`
- [ ] `Order` class: `orderChannel()`, `shopStatus()`, `nextOpeningAfter()`

### 11.2 Catalog Normalization
- [ ] `CatalogNormalizer::normalize()` — boot migrations
- [ ] `CatalogNormalizer::defaultCatalog()`
- [ ] `CatalogNormalizer::demoCatalog()`
- [ ] `CatalogNormalizer::regenerateCodes()`
- [ ] `CatalogNormalizer::nextCodeFor()`
- [ ] `CatalogNormalizer::detectCategory()`

### 11.3 Owner Helpers (View-Specific)
- [ ] `menuStats()`, `classifyMatrix()`, `monthlyUsageMap()`, `daysElapsedThisMonth()`, `lowStockCount()`, `monthlyOmzet()`, `completedThisMonth()`, `todayOps()`
- [ ] `foodCostTarget()`, `recipeTotals()`, `syncVolumesFromSales()`, `monthlyVolumeByName()`, `subCostOf()`, `recipeCycleGuard()`
- [ ] `validateIngredientInput()`, `validateCategoryInput()`, `knownWastePct()`, `altUnitOf()`, `convQty()`

### 11.4 BEP Computation
- [ ] `BepComputer::compute()` — returns full data structure for view

### 11.5 Services (API Boundary)
- [ ] `OwnerStateService` — loadState, saveState (optimistic locking), loadPreferences, savePreference, exportBackup, confirmBackup, restoreBackup, importLegacyData, loadExpenses, addExpense, voidExpense
- [ ] `OrdersService` — listOwner, listCashier, createCashier, updateCashierStatus, payCashier, createPublic, getPublicStatus, getPublicReceipt
- [ ] `StockService` — loadSummary, addMovement
- [ ] `MenuService` — getMenu (with stock)
- [ ] `AuthService` — session(), login(), logout()

### 11.6 Controllers (Owner)
- [ ] `OwnerController` — routes for all 21 views
- [ ] Each view method: load data → render Drip template
- [ ] Polling endpoints returning JSON for AJAX

### 11.7 Templates (Drip)
- [ ] Layout: `Layouts/Owner.html` (sidebar, topbar, bottomnav, more sheet, modals, toast)
- [ ] Pages: 21 templates in `Views/owner/pages/`
- [ ] Components: `Components/StatCard.html`, `Components/Table.html`, `Components/Badge.html`, `Components/Modal.html`, `Components/Toast.html`, `Components/ColumnToggle.html`
- [ ] Patterns: `Patterns/NavSidebar.html`, `Patterns/NavBottom.html`, `Patterns/BepSection.html`
- [ ] Scripts: `Scripts/OwnerApp.js` (progressive enhancement: polling, column toggle, modals, confirm, toast)

### 11.8 Database (PDO)
- [ ] Schema migration (same as `system/database.mjs`)
- [ ] Repository classes: `OrderRepository`, `StockMovementRepository`, `OperatorRepository`, `SessionRepository`, `OwnerStateRepository`, `PreferenceRepository`, `ExpenseRepository`, `PushSubscriptionRepository`

### 11.9 Auth & Session
- [ ] PIN verification (bcrypt/argon2)
- [ ] Session token generation, storage, validation
- [ ] Middleware: `RequireOwnerRole`, `RequireCashierRole`

### 11.10 Configuration
- [ ] `.env` → `config/app.php`, `config/database.php`, `config/server.php`
- [ ] Constants: `pollOwnerMs`, `pollCashierMs`, `sessionTtlMs`, `maxBodyBytes`

---

## 12. Test Coverage Requirements

Each pure function must have at least one test case covering:
- Happy path
- Edge cases (zero, null, empty arrays)
- Error conditions (invalid input, missing data)
- Boundary conditions (exact thresholds)

Key test files to port:
- `v2-domain-units.test.mjs`
- `v2-domain-pricing.test.mjs`
- `v2-domain-costing.test.mjs`
- `v2-domain-formula.test.mjs`
- `v2-domain-order.test.mjs`
- `v2-owner-bep.test.mjs`
- `v2-owner-hpp.test.mjs`
- `v2-owner-beranda.test.mjs`
- `v2-owner-riwayat.test.mjs`
- `v2-owner-stok.test.mjs`
- `v2-owner-ratio.test.mjs`
- `v2-owner-revers.test.mjs`
- `v2-owner-menu.test.mjs`
- `v2-owner-bahan.test.mjs`
- `v2-database.test.mjs`
- `v2-services.test.mjs`

---

## 13. Configuration Constants

```php
// From system/config.mjs DEFAULT_APP
const POLL_OWNER_MS = 30000;
const POLL_CASHIER_MS = 5000;
const DEFAULT_LOCALE = 'id';
const LOCALES = ['id', 'en'];
const APP_VERSION = '2.12.0';
const TPL_CACHE = 'versioned';

// From system/config.mjs DEFAULTS
const DEFAULT_HOST = '0.0.0.0';
const DEFAULT_PORT = 4173;
const DEFAULT_DB_PATH = 'db/brewmetrics.sqlite';
const SESSION_TTL_MS = 12 * 60 * 60 * 1000; // 12 hours
const MAX_BODY_BYTES = 10 * 1024 * 1024; // 10 MB

// Shop timezone
const SHOP_TIME_ZONE = 'Asia/Jakarta';

// Quantity scale
const QUANTITY_SCALE = 1000; // milli-units

// Default Ojol Params
const DEFAULT_OJOL_PARAMS = [
    'gofood' => ['comm' => 0.20, 'fee' => 1000, 'ppn' => 0.11],
    'grab'   => ['comm' => 0.25, 'fee' => 0,     'ppn' => 0.11],
    'shopee' => ['comm' => 0.20, 'fee' => 0,     'ppn' => 0.11],
];

// Default Settings
const DEFAULT_SETTINGS = [
    'promoDiscount' => 0.20,
    'promoMerchant' => 0.50,
    'targetFoodCost' => 0.32,
    'isBakery' => false,
    'populateDemoOnReset' => false,
];

// Category Waste Seeds
const CATEGORY_WASTE_SEED = [
    'Bahan Minuman' => 0.02,
    'Bahan Makanan' => 0.04,
    'Kemasan Takeaway' => 0.015,
    'Consumable' => 0.015,
];

// Category Seed Extra (always present)
const CATEGORY_SEED_EXTRA = [
    ['id' => 'M', 'label' => 'Bahan Makanan', 'wastePct' => 0.04],
    ['id' => 'G', 'label' => 'Condiments & Garnish', 'wastePct' => 0.03],
    ['id' => 'S', 'label' => 'Cleaning & Sanitation', 'wastePct' => 0.005],
    ['id' => 'F', 'label' => 'Cooking Fuel & Gas', 'wastePct' => 0.005],
];

// Ojol Platforms
const OJOL_PLATS = ['gofood', 'grab', 'shopee'];

// HPP Column Defaults
const DEFAULT_HPP_COLS = ['hppDine', 'hppTake', 'contrib', 'net'];
const HPP_COLS = [
    ['k' => 'hppDine', 'g' => 'HPP', 'labelKey' => 'owner.menu.colHppDineIn'],
    ['k' => 'hppTake', 'g' => 'HPP', 'labelKey' => 'owner.menu.colHppTakeaway'],
    ['k' => 'gpDine', 'g' => 'Metrik', 'labelKey' => 'owner.hpp.colSpreadDineIn'],
    ['k' => 'contrib', 'g' => 'Metrik', 'labelKey' => 'owner.hpp.colContribTakeaway'],
    ['k' => 'net', 'g' => 'Metrik', 'labelKey' => 'owner.hpp.colNetAfterFixed'],
    ['k' => 'volume', 'g' => 'Volume', 'labelKey' => 'owner.hpp.colVolumeAuto'],
    ['k' => 'fcDine', 'g' => 'Food Cost', 'labelKey' => 'owner.hpp.colFcDineIn'],
    ['k' => 'fcTake', 'g' => 'Food Cost', 'labelKey' => 'owner.hpp.colFcTakeaway'],
    ['k' => 'ojol', 'g' => 'Ojol & Promo', 'labelKey' => 'owner.hpp.colOjolPrice'],
    ['k' => 'ojolFee', 'g' => 'Ojol & Promo', 'labelKey' => 'owner.hpp.colOjolFee'],
    ['k' => 'ppnCost', 'g' => 'Ojol & Promo', 'labelKey' => 'owner.hpp.colPpnInFee'],
    ['k' => 'verify', 'g' => 'Ojol & Promo', 'labelKey' => 'owner.hpp.colNetAfterOjol'],
    ['k' => 'promo', 'g' => 'Ojol & Promo', 'labelKey' => 'owner.hpp.colPromoSim'],
];

// Bahan Columns
const BAHAN_COLS = [
    ['k' => 'cat', 'labelKey' => 'owner.bahan.colCat'],
    ['k' => 'equiv', 'labelKey' => 'owner.bahan.colEquivLabel'],
    ['k' => 'netQty', 'labelKey' => 'owner.bahan.colNetLabel'],
    ['k' => 'unitCost', 'labelKey' => 'owner.bahan.colUnitCostLabel'],
    ['k' => 'lastBought', 'labelKey' => 'owner.bahan.colLastBought'],
];

// Formula Preset Keys
const PRESET_KEYS = [
    'espresso' => ['in', 'yield', 'time'],
    'pour' => ['dose', 'ratio', 'totaltime', 'method', 'schedule'],
    'longblack' => ['espresso', 'water'],
    'coldbrew' => ['coffee', 'ratio', 'time', 'style'],
];

// Espresso Bands
const ESPRESSO_BANDS = [
    ['max' => 1.5, 'labelKey' => 'owner.formula.bandRistretto', 'label' => 'Pekat (ristretto)', 'range' => '≤ 1:1.5'],
    ['max' => 2.2, 'labelKey' => 'owner.formula.bandNormale', 'label' => 'Seimbang (normale)', 'range' => '1:1.5–2.2'],
    ['max' => 3.0, 'labelKey' => 'owner.formula.bandLungo', 'label' => 'Ringan (lungo)', 'range' => '2.2–3'],
    ['max' => INF, 'labelKey' => 'owner.formula.bandVeryLight', 'label' => 'Sangat ringan', 'range' => '> 3'],
];

// Status Constants
const ORDER_STATUSES = ['submitted', 'accepted', 'preparing', 'ready', 'completed', 'cancelled'];
const PAYMENT_STATUSES = ['unpaid', 'pending', 'paid'];
const PAYMENT_METHODS = ['cash', 'qris', 'other'];
const STOCK_REASONS = ['in', 'out', 'adjust'];
const EXPENSE_METHODS = ['cash', 'qris', 'transfer', 'other'];
const CHANNELS = ['dineIn', 'takeaway', 'ojol'];
const SOURCES = ['customer', 'cashier'];
```

---

## 14. Migration Sequence

### Phase 1: Domain Layer (Pure PHP)
1. `src/Domain/Units.php`
2. `src/Domain/Pricing.php`
3. `src/Domain/Costing.php`
4. `src/Domain/Formula.php`
5. `src/Domain/Inventory.php`
6. `src/Domain/Order.php`
7. `src/Domain/CatalogNormalizer.php`
8. `src/Domain/BepComputer.php`
9. `src/Domain/OwnerHelpers.php`

### Phase 2: Database & Repositories
1. Schema migration (SQLite)
2. `src/Repository/*Repository.php`
3. `src/Service/DatabaseService.php` (PDO wrapper)

### Phase 3: Services (API Boundary)
1. `src/Service/OwnerStateService.php`
2. `src/Service/OrdersService.php`
3. `src/Service/StockService.php`
4. `src/Service/MenuService.php`
5. `src/Service/AuthService.php`
6. `src/Service/PollController.php`

### Phase 4: Controllers & Routes
1. `apps/Controllers/OwnerController.php`
2. `apps/Config/RoutesConfig.php` (owner routes)
3. Middleware: `RequireOwnerRole`

### Phase 5: Templates (Drip)
1. Layout: `src/Views/Layouts/Owner.html`
2. 21 page templates in `src/Views/owner/pages/`
3. Components, Patterns, Scripts

### Phase 6: Progressive Enhancement JS
1. `public/themes/default/js/owner-app.js` (polling, modals, toast, column toggle, confirm)

### Phase 7: Tests
1. PHPUnit tests for all domain functions
2. Integration tests for services
3. Browser smoke tests for all 21 views

---

## 15. Key Differences to Handle

| Aspect | BrewMetrics (JS) | NanoRADF (PHP) |
|--------|------------------|----------------|
| Rendering | Client-side DOM | Server-side Drip |
| State | In-memory Store | `$_SESSION` + DB |
| Routing | Hash (`#view`) | Server routes (`/owner/view`) |
| Templates | HTML fragments + `bind()` | Drip `.html` + `{{ }}` |
| I18n | `data-i18n` + `I18n.applyTranslations()` | `{{ $t('key') }}` in template |
| Polling | `setInterval` + store re-render | AJAX endpoints + JS enhancement |
| Auth | PIN + token in `localStorage` | PIN + PHP session (HttpOnly cookie) |
| File upload | N/A | N/A (v1) |
| WebSocket/SSE | Polling only | Polling only (v1) |
| Price history | In catalog JSON | In catalog JSON (same) |
| HPP snapshot | At order creation | At order creation (same) |

---

## 16. Acceptance Criteria

- [ ] All 21 owner views render via PHP/Drip at `/owner/{view}`
- [ ] Catalog CRUD persists to SQLite via `OwnerStateService`
- [ ] HPP & Margin view shows correct calculations (match JS output)
- [ ] BEP view computes identical break-even numbers
- [ ] Stock movements append-only, balances correct
- [ ] Order flow: create → status transitions → payment → HPP snapshot
- [ ] Ratio formulas produce identical results for same inputs
- [ ] Polling works via AJAX (30s interval)
- [ ] Backup export/import/restore round-trips
- [ ] Legacy import works
- [ ] All domain tests pass (PHPUnit)
- [ ] Browser smoke test: `http://nanoradfw.local/owner/beranda` → HTTP 200, no 500

---

**Document Version:** 1.0  
**Generated:** 2026-12-10  
**Source Commit:** BrewMetrics `HEAD` (reverse-engineered)

---

## 17. NanoRADF Framework Research & Porting Strategy

### 17.1 Framework Architecture Summary

**NanoRADF** is a minimal, zero-dependency PHP framework with:
- **PSR-4 autoloader** via `System\Kernel\Boot::autoloader()` (three roots: `System\`→`src/`, `App\`→`apps/`, `Modules\`→`modules/`)
- **Drip template engine** — Blade-shaped directives (`@extends`, `@section`, `@yield`, `@include`, `{{ }}` auto-escaped, `{{! !}}` raw)
- **Router** — flat routes + prefix groups in `apps/Config/RoutesConfig.php`, parameter placeholders `{name}` or `{name:regex}`
- **Dispatcher** — assets first, then routes; security headers on every response
- **Session** — lazy start, `HttpOnly`/`SameSite=Strict`/`Secure` (configurable via `.env`)
- **AuthService** — token storage in session only (no localStorage), `isAuthenticated()` gate
- **ViewsService** — resolves view names to `.html` files; module views under `modules/<Name>/Views/`, app views under `apps/Views/`
- **Controller base** — `respond()`, `view()`, `notFound()`, `authorize()`; surfaces: `public`, `private`, `api`

### 17.2 Current Owner Implementation State

**Existing files:**
- `apps/Controllers/OwnerController.php` — extends `PrivateController`, single `index()` action
- `apps/Views/owner/index.html` — minimal `@section('content')` template
- `apps/Config/RoutesConfig.php` — `/owner` prefix group with `GET /` → `OwnerController::index`
- `apps/Themes/admin/index.html` — admin layout (`bone` surface)

**Missing for full Owner role:**
- 20 additional routes (beranda, panduan, pengaturan, riwayat, menu, menuEdit, hpp, stok, pengeluaran, master, categoryAdd, bahan, ingredientAdd, revers, bep, sim, matrix, espresso, pour, longblack, coldbrew)
- Domain layer (pure PHP classes for formulas, pricing, costing, inventory, BEP)
- Services (OwnerStateService, OrdersService, StockService, MenuService, AuthService extensions)
- Templates (21 Drip views in `apps/Views/owner/` or `src/Views/owner/`)
- Database layer (PDO repositories for SQLite schema)

### 17.3 Porting Strategy — Adjusted for NanoRADF

#### 17.3.1 Domain Layer Placement
```
src/Domain/                    # Framework core (System\Domain\)
├── Units.php                  # Unit conversion
├── Pricing.php                # Recipe costing, HPP, stock expansion
├── Costing.php                # Metrics, channel quote, rate evidence, BEP math
├── Formula.php                # Ratio formulas (espresso, pour, longblack, coldbrew)
├── Inventory.php              # Quantity milli, balances
├── Order.php                  # Order channel, shop status
├── CatalogNormalizer.php      # Boot migrations, default/demo catalog
├── BepComputer.php            # BEP computation
└── OwnerHelpers.php           # View-specific helpers (menuStats, classifyMatrix, etc.)
```
**Rationale:** Pure functions, no framework dependencies → belong in `src/` (System namespace). Reusable by modules.

#### 17.3.2 Database Layer Placement
```
src/Repository/                # Framework core (System\Repository\)
├── OrderRepository.php
├── StockMovementRepository.php
├── OperatorRepository.php
├── SessionRepository.php
├── OwnerStateRepository.php
├── PreferenceRepository.php
├── ExpenseRepository.php
└── PushSubscriptionRepository.php

src/Service/DatabaseService.php # PDO wrapper, connection management
```
**Rationale:** Repositories are framework infrastructure. Use PDO with prepared statements.

#### 17.3.3 Application Services Placement
```
apps/Services/                 # Application layer (App\Services\)
├── OwnerStateService.php      # loadState, saveState (optimistic locking), preferences, backup
├── OrdersService.php          # listOwner, createCashier, updateStatus, pay, public create/track
├── StockService.php           # loadSummary, addMovement
├── MenuService.php            # getMenu (with stock)
├── AuthService.php            # PIN login, session management (extends System\Services\AuthService)
└── PollController.php         # AJAX endpoints for polling views
```
**Rationale:** Application-specific business logic, uses repositories, returns data for controllers.

#### 17.3.4 Controllers Placement
```
apps/Controllers/
├── OwnerController.php        # 21 actions (one per view) + polling AJAX endpoints
├── OwnerController/           # Optional: split into sub-controllers per feature group
│   ├── DashboardController.php
│   ├── MenuController.php
│   ├── InventoryController.php
│   ├── CostingController.php
│   ├── BepController.php
│   ├── FormulaController.php
│   └── SettingsController.php
```
**Rationale:** Single `OwnerController` with 21 methods is acceptable for v1; can split later. All extend `PrivateController` (owner role required).

#### 17.3.5 Routes Configuration
```php
// apps/Config/RoutesConfig.php
'/owner' => [
    'prefix' => '/owner',
    'routes' => [
        'GET /'                    => 'App\Controllers\OwnerController::beranda',
        'GET /panduan'             => 'App\Controllers\OwnerController::panduan',
        'GET /pengaturan'          => 'App\Controllers\OwnerController::pengaturan',
        'GET /riwayat'             => 'App\Controllers\OwnerController::riwayat',
        'GET /menu'                => 'App\Controllers\OwnerController::menu',
        'GET /menu/{id}/edit'      => 'App\Controllers\OwnerController::menuEdit',
        'GET /hpp'                 => 'App\Controllers\OwnerController::hpp',
        'GET /stok'                => 'App\Controllers\OwnerController::stok',
        'GET /pengeluaran'         => 'App\Controllers\OwnerController::pengeluaran',
        'GET /master'              => 'App\Controllers\OwnerController::master',
        'GET /category/add'        => 'App\Controllers\OwnerController::categoryAdd',
        'GET /bahan'               => 'App\Controllers\OwnerController::bahan',
        'GET /ingredient/add'      => 'App\Controllers\OwnerController::ingredientAdd',
        'GET /revers'              => 'App\Controllers\OwnerController::revers',
        'GET /bep'                 => 'App\Controllers\OwnerController::bep',
        'GET /sim'                 => 'App\Controllers\OwnerController::sim',
        'GET /matrix'              => 'App\Controllers\OwnerController::matrix',
        'GET /formula/espresso'    => 'App\Controllers\OwnerController::espresso',
        'GET /formula/pour'        => 'App\Controllers\OwnerController::pour',
        'GET /formula/longblack'   => 'App\Controllers\OwnerController::longblack',
        'GET /formula/coldbrew'    => 'App\Controllers\OwnerController::coldbrew',
        // Polling AJAX endpoints (return JSON)
        'GET /api/poll/beranda'    => 'App\Controllers\OwnerController::pollBeranda',
        'GET /api/poll/riwayat'    => 'App\Controllers\OwnerController::pollRiwayat',
        'GET /api/poll/hpp'        => 'App\Controllers\OwnerController::pollHpp',
        'GET /api/poll/stok'       => 'App\Controllers\OwnerController::pollStok',
    ],
],
```
**Note:** Use server-side routes (`/owner/view`) not hash routes (`#view`). Polling endpoints return JSON for progressive enhancement.

#### 17.3.6 Template Structure
```
apps/Views/owner/                # App-level views (App\Views\owner\)
├── beranda.html
├── panduan.html
├── pengaturan.html
├── riwayat.html
├── menu.html
├── menu-edit.html
├── hpp.html
├── stok.html
├── pengeluaran.html
├── master.html
├── category-add.html
├── bahan.html
├── ingredient-add.html
├── revers.html
├── bep.html
├── sim.html
├── matrix.html
├── formula/
│   ├── espresso.html
│   ├── pour.html
│   ├── longblack.html
│   └── coldbrew.html
├── components/
│   ├── stat-card.html
│   ├── table.html
│   ├── badge.html
│   ├── modal.html
│   ├── toast.html
│   └── column-toggle.html
└── patterns/
    ├── nav-sidebar.html
    ├── nav-bottom.html
    └── bep-section.html
```
**Layout:** `apps/Themes/admin/index.html` (already exists, `bone` surface)

**Rationale:** Owner views are app-specific, not framework core. Use `apps/Views/owner/` per ViewsService resolution. Module views would go in `modules/<Name>/Views/`.

#### 17.3.7 Progressive Enhancement JavaScript
```
public/themes/default/js/owner-app.js
```
**Features:** Polling (30s), column toggle persistence, modal/confirm/toast, form validation, AJAX navigation.

**Integration:** Include via `@enqueueScripts` in layout or view. Drip compiles `@script` blocks inline.

### 17.4 Key Adaptations from BrewMetrics

| BrewMetrics (JS) | NanoRADF (PHP) | Adaptation |
|------------------|----------------|------------|
| Hash routing (`#view`) | Server routes (`/owner/view`) | Router handles; JS enhancement for SPA feel |
| In-memory Store | `$_SESSION` + DB | `OwnerStateService` loads/saves catalog |
| `TemplateLoader` + `bind()` | Drip `ViewsService::render()` | Server-side composition, `{{ $var }}` |
| `data-i18n` attributes | `{{ $t('key') }}` in template | PHP array-based i18n helper |
| Polling via `setInterval` + re-render | AJAX endpoints + JS enhancement | `pollBeranda()` returns JSON, JS updates DOM |
| PIN + token in localStorage | PIN + PHP session (HttpOnly) | `AuthService` extended for PIN verify |
| Client-side formula compute | Server-side compute + JSON API | `Formula` class, AJAX for calculator views |
| SQLite (better-sqlite3 sync) | SQLite (PDO) | Same schema, repositories use prepared statements |
| Append-only stock movements | Same | Triggers via PDO or application logic |

### 17.5 Implementation Priority (Phased)

**Phase 1: Domain Layer (Pure PHP, no framework deps)**
1. `src/Domain/Units.php` — unit conversion
2. `src/Domain/Pricing.php` — recipe costing, HPP, stock expansion
3. `src/Domain/Costing.php` — metrics, channel quote, rate evidence, BEP math
4. `src/Domain/Formula.php` — 4 ratio formulas
5. `src/Domain/Inventory.php` — quantity milli, balances
6. `src/Domain/Order.php` — order channel, shop status
7. `src/Domain/CatalogNormalizer.php` — boot migrations
8. `src/Domain/BepComputer.php` — BEP computation
9. `src/Domain/OwnerHelpers.php` — view helpers
10. **Tests:** PHPUnit for each class

**Phase 2: Database & Repositories**
1. SQLite schema migration (from `system/database.mjs`)
2. `src/Service/DatabaseService.php` — PDO wrapper
3. 8 Repository classes
4. **Tests:** Integration tests with test database

**Phase 3: Application Services**
1. `apps/Services/OwnerStateService.php` — catalog CRUD, optimistic locking
2. `apps/Services/OrdersService.php` — order flow, HPP snapshots
3. `apps/Services/StockService.php` — movements, summary
4. `apps/Services/MenuService.php` — menu with stock
5. `apps/Services/AuthService.php` — PIN login, session
6. `apps/Services/PollController.php` — JSON endpoints

**Phase 4: Controllers & Routes**
1. `apps/Controllers/OwnerController.php` — 21 view actions + 4 poll actions
2. `apps/Config/RoutesConfig.php` — owner route group
3. Middleware: `RequireOwnerRole` (extend `PrivateController`)

**Phase 5: Templates (Drip)**
1. Layout: `apps/Themes/admin/index.html` (exists)
2. 21 page templates in `apps/Views/owner/`
3. Components, Patterns in `apps/Views/owner/components/`, `patterns/`
4. Scripts: `public/themes/default/js/owner-app.js`

**Phase 6: Progressive Enhancement JS**
1. Polling manager (30s interval, `fetch` to `/owner/api/poll/*`)
2. Column toggle (localStorage + server preference sync)
3. Modal/confirm/toast system
4. Form validation (ingredient, recipe, BEP forms)

**Phase 7: Tests & Validation**
1. PHPUnit: all domain functions
2. Integration: services, repositories
3. Browser smoke: all 21 views at `http://nanoradfw.local/owner/*`

### 17.6 Configuration Constants (`.env` → `genv()`)

```env
# Owner-specific
OWNER_POLL_MS=30000
CASHIER_POLL_MS=5000
SESSION_TTL_MS=43200000
MAX_BODY_BYTES=10485760

# Database
DB_PATH=db/brewmetrics.sqlite

# Session (production defaults)
SESSION_COOKIE_SECURE=true
SESSION_COOKIE_HTTPONLY=true
SESSION_COOKIE_SAMESITE=Strict
SESSION_NAME=NANORADF_SESSID

# App
APP_URL=http://nanoradfw.local
APP_DEBUG=false
APP_ENV=production
```

**Access in code:** `genv('owner.poll_ms', 30000)`, `genv('db.path')`, `genv('session.cookie_secure')`

### 17.7 Security Considerations

1. **Input validation** — all route params, POST data validated in services/controllers
2. **Output escaping** — Drip auto-escapes `{{ }}`; never use `htmlspecialchars` inside
3. **SQL injection** — prepared statements only via PDO
4. **CSRF** — `CSRFService` for state-changing endpoints (POST/PUT/DELETE)
5. **Auth** — PIN verify via bcrypt/argon2, tokens in session only
6. **Rate evidence** — verified only with dated source + snapshot match (no guessing)
7. **Error disclosure** — `is_debug()` gate, details to `storage/logs/system.log`

### 17.8 Acceptance Criteria (Updated)

- [ ] All 21 owner views render via PHP/Drip at `/owner/{view}`
- [ ] Catalog CRUD persists to SQLite via `OwnerStateService`
- [ ] HPP & Margin view shows correct calculations (match JS output exactly)
- [ ] BEP view computes identical break-even numbers
- [ ] Stock movements append-only, balances correct
- [ ] Order flow: create → status transitions → payment → HPP snapshot
- [ ] Ratio formulas produce identical results for same inputs
- [ ] Polling works via AJAX (30s interval, JSON endpoints)
- [ ] Backup export/import/restore round-trips
- [ ] Legacy import works
- [ ] All domain tests pass (PHPUnit)
- [ ] Browser smoke test: `http://nanoradfw.local/owner/beranda` → HTTP 200, no 500
- [ ] Progressive enhancement JS loads, polling updates dashboard without refresh
- [ ] Column toggle persists via server preference + localStorage mirror