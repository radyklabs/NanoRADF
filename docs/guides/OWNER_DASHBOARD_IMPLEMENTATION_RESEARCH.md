# Owner Dashboard Implementation Research Report

**Date:** 2026-12-11  
**Branch:** `test/real-case` (commit 6b57c89)  
**Source:** `docs/guides/OWNER_MIGRATION_SPEC.md` (BrewMetrics → NanoRADF migration)

---

## Executive Summary

This report analyzes the Owner dashboard implementation requirements from the BrewMetrics migration specification and maps them to the current NanoRADF framework state.

**Current State:** Minimal - only `OwnerController::index()` with basic admin theme  
**Target State:** Full Owner dashboard with 21 views, layout, components, services, repositories

---

## 1. Current NanoRADF State

### Existing Files
| File | Status |
|------|--------|
| `apps/Controllers/OwnerController.php` | ✅ Exists - single `index()` action |
| `apps/Views/owner/index.html` | ✅ Exists - basic content |
| `apps/Config/RoutesConfig.php` | ✅ `/owner` prefix with `GET /` |
| `apps/Config/ModulesConfig.php` | ✅ UI module registered |
| `apps/Themes/admin/index.html` | ✅ Admin theme (bone surface) |
| `apps/Themes/admin/layouts/owner/dashboard.html` | ✅ Created (empty) |

### Missing (Per Migration Spec)
| Category | Count | Details |
|----------|-------|---------|
| **Views** | 21 | `pages/beranda.html`, `pages/menu.html`, etc. |
| **Layout** | 1 | `Layouts/Owner.html` (sidebar, topbar, bottomnav, modals, toast) |
| **Components** | 6+ | StatCard, Table, Badge, Modal, Toast, ColumnToggle |
| **Patterns** | 3+ | NavSidebar, NavBottom, BepSection |
| **Scripts** | 1 | `OwnerApp.js` (polling, modals, toast) |
| **Services** | 5+ | OwnerStateService, OrdersService, StockService, MenuService, AuthService |
| **Repositories** | 8+ | Order, StockMovement, Operator, Session, OwnerState, Preference, Expense, PushSubscription |
| **Routes** | 21+ | `/owner/beranda`, `/owner/menu`, etc. |
| **Polling** | 5+ | AJAX endpoints for real-time views |

---

## 2. Migration Specification Analysis

### 2.1 Owner Views (21 Routes)

| Route | View Key | Nav Group | Poll | Template |
|-------|----------|-----------|------|----------|
| `/owner/beranda` | `beranda` | `beranda` | ✅ | `pages/beranda.html` |
| `/owner/panduan` | `panduan` | `more` | | `pages/panduan.html` |
| `/owner/pengaturan` | `pengaturan` | `more` | | `pages/pengaturan.html` |
| `/owner/riwayat` | `riwayat` | `riwayat` | ✅ | `pages/riwayat.html` |
| `/owner/menu` | `menu` | `menu` | | `pages/menu.html` |
| `/owner/menu/edit` | `menuEdit` | `menu` | | `pages/menu-edit.html` |
| `/owner/hpp` | `hpp` | `more` | ✅ | `pages/hpp.html` |
| `/owner/stok` | `stok` | `stok` | ✅ | `pages/stok.html` |
| `/owner/pengeluaran` | `pengeluaran` | `pengeluaran` | | `pages/pengeluaran.html` |
| `/owner/master` | `master` | `more` | | `pages/kategori-bahan.html` |
| `/owner/master/category/add` | `categoryAdd` | `more` | | `pages/category-add.html` |
| `/owner/bahan` | `bahan` | `more` | | `pages/bahan-baku.html` |
| `/owner/bahan/add` | `ingredientAdd` | `more` | | `pages/ingredient-add.html` |
| `/owner/revers` | `revers` | `more` | | `pages/reverse-ojol.html` |
| `/owner/bep` | `bep` | `more` | | `pages/bep.html` |
| `/owner/sim` | `sim` | `more` | | `pages/simulator.html` |
| `/owner/matrix` | `matrix` | `more` | | `pages/menu-engineering.html` |
| `/owner/espresso` | `espresso` | `more` | | `pages/ratio-shell.html` |
| `/owner/pour` | `pour` | `more` | | `pages/ratio-shell.html` |
| `/owner/longblack` | `longblack` | `more` | | `pages/ratio-shell.html` |
| `/owner/coldbrew` | `coldbrew` | `more` | | `pages/ratio-shell.html` |

### 2.2 Layout Requirements (`Layouts/Owner.html`)

**Required Elements:**
- Sidebar navigation (collapsible, grouped by nav group)
- Topbar (title, user menu, notifications)
- Bottom navigation (mobile)
- More sheet (settings, help, logout)
- Modals (confirm, form, detail)
- Toast notifications
- Column toggle for tables
- Polling integration (30s owner, 5s cashier)

### 2.3 Components Required

| Component | Purpose |
|-----------|---------|
| `StatCard` | Dashboard metrics (revenue, orders, etc.) |
| `Table` | Sortable, filterable, paginated, column toggle |
| `Badge` | Status indicators (active, pending, paid) |
| `Modal` | Confirm, form, detail views |
| `Toast` | Success, error, warning notifications |
| `ColumnToggle` | Show/hide table columns |

### 2.4 Patterns Required

| Pattern | Purpose |
|---------|---------|
| `NavSidebar` | Collapsible sidebar with grouped navigation |
| `NavBottom` | Mobile bottom navigation bar |
| `BepSection` | Break-even point calculation sections |

### 2.5 Scripts Required

| Script | Purpose |
|--------|---------|
| `OwnerApp.js` | Polling (30s owner, 5s cashier), column toggle, modals, confirm, toast |

---

## 3. Business Logic (Formulas to Port)

### 3.1 Unit Conversion
- Families: mass (g, kg, oz), volume (ml, l), count (pcs)
- Cross-family conversion returns null (no density assumption)

### 3.2 Ingredient Unit Cost
```php
function unitCostInfo(array $catalog, string $ingredientName): array
// cost = price / (qty * (1 - waste))
```

### 3.3 Recipe Cost Detail
```php
function recipeCostDetail(array $catalog, array $recipe, array $seen = []): array
// Sub-recipe lines: cost = (sub batch cost / sub yield) * converted qty
```

### 3.4 Recipe HPP for Orders
```php
function computeRecipeHpp(array $catalog, string $recipeName, string $channel, array $seen = []): ?array
// channel: 'dineIn' → dine only; else dine+pack
```

### 3.5 BEP (Break-Even Point)
- CAPEX amortization
- OPEX monthly
- Sales mix weighted contribution margin
- Break-even units = Fixed costs / Weighted contribution margin

---

## 4. Implementation Plan (Phased)

### Phase 1: Foundation (Week 1)
- [ ] Create `Layouts/Owner.html` with sidebar, topbar, bottomnav
- [ ] Create `apps/Views/owner/pages/` directory structure
- [ ] Add 21 routes to `RoutesConfig.php`
- [ ] Create `OwnerController` with 21 action methods
- [ ] Create base `OwnerController` extending `PrivateController`

### Phase 2: Layout & Navigation (Week 1-2)
- [ ] Implement `Layouts/Owner.html` (sidebar, topbar, bottomnav)
- [ ] Create `Patterns/NavSidebar.html` (collapsible, grouped)
- [ ] Create `Patterns/NavBottom.html` (mobile)
- [ ] Create `Patterns/MoreSheet.html` (settings, help, logout)
- [ ] Add responsive CSS (sidebar collapse, mobile bottomnav)

### Phase 3: Core Components (Week 2)
- [ ] `Components/StatCard.html`
- [ ] `Components/Table.html` (sortable, filterable, column toggle)
- [ ] `Components/Badge.html` (status variants)
- [ ] `Components/Modal.html` (confirm, form, detail)
- [ ] `Components/Toast.html` (success/error/warning)
- [ ] `Components/ColumnToggle.html`

### Phase 4: Pages - Dashboard & Core (Week 2-3)
- [ ] `pages/beranda.html` (dashboard with StatCards, recent orders)
- [ ] `pages/menu.html` (CRUD table with ColumnToggle)
- [ ] `pages/menu-edit.html` (form with ingredient lines)
- [ ] `pages/riwayat.html` (order history with filters)

### Phase 5: Business Logic Services (Week 3-4)
- [ ] `OwnerStateService` (loadState, saveState, optimistic locking)
- [ ] `OrdersService` (listOwner, createCashier, updateStatus, pay)
- [ ] `StockService` (stok, bahan, pengeluaran)
- [ ] `MenuService` (menu, hpp, bep calculations)
- [ ] `AuthService` extensions (PIN, session, role)

### Phase 6: Repositories (Week 4)
- [ ] `OrderRepository`
- [ ] `StockMovementRepository`
- [ ] `OperatorRepository`
- [ ] `SessionRepository`
- [ ] `OwnerStateRepository`
- [ ] `PreferenceRepository`
- [ ] `ExpenseRepository`
- [ ] `PushSubscriptionRepository`

### Phase 7: Polling & Real-time (Week 4-5)
- [ ] `PollController` (AJAX endpoints)
- [ ] `OwnerApp.js` (polling 30s owner, 5s cashier)
- [ ] Column toggle persistence
- [ ] Toast notifications
- [ ] Modal management

### Phase 7: Business Logic Port (Week 5-6)
- [ ] Unit conversion (mass, volume, count)
- [ ] Ingredient unit cost
- [ ] Recipe cost detail
- [ ] Recipe HPP for orders
- [ ] BEP calculation

### Phase 8: Testing & Polish (Week 6)
- [ ] Unit tests for all pure functions
- [ ] Browser smoke tests for all 21 views
- [ ] Polling integration tests
- [ ] Responsive design verification

---

## 5. File Structure Target

```
apps/
├── Controllers/
│   ├── OwnerController.php          # 21 actions + polling endpoints
│   └── PollController.php           # AJAX polling endpoints
├── Services/
│   ├── OwnerStateService.php
│   ├── OrdersService.php
│   ├── StockService.php
│   ├── MenuService.php
│   └── AuthService.php (extensions)
├── Models/
│   └── Repositories/
│       ├── OrderRepository.php
│       ├── StockMovementRepository.php
│       ├── OperatorRepository.php
│       ├── SessionRepository.php
│       ├── OwnerStateRepository.php
│       ├── PreferenceRepository.php
│       ├── ExpenseRepository.php
│       └── PushSubscriptionRepository.php
├── Views/
│   ├── Layouts/
│   │   └── Owner.html
│   ├── Patterns/
│   │   ├── NavSidebar.html
│   │   ├── NavBottom.html
│   │   ├── MoreSheet.html
│   │   └── BepSection.html
│   ├── Components/
│   │   ├── StatCard.html
│   │   ├── Table.html
│   │   ├── Badge.html
│   │   ├── Modal.html
│   │   ├── Toast.html
│   │   └── ColumnToggle.html
│   └── owner/
│       ├── pages/
│       │   ├── beranda.html
│       │   ├── panduan.html
│       │   ├── pengaturan.html
│       │   ├── riwayat.html
│       │   ├── menu.html
│       │   ├── menu-edit.html
│       │   ├── hpp.html
│       │   ├── stok.html
│       │   ├── pengeluaran.html
│       │   ├── kategori-bahan.html
│       │   ├── category-add.html
│       │   ├── bahan-baku.html
│       │   ├── ingredient-add.html
│       │   ├── reverse-ojol.html
│       │   ├── bep.html
│       │   ├── simulator.html
│       │   ├── menu-engineering.html
│       │   └── ratio-shell.html
│       └── index.html (redirect to beranda)
└── Config/
    └── RoutesConfig.php (21 owner routes)

src/
├── Views/
│   ├── Layouts/
│   │   └── Owner.html (fallback)
│   ├── Patterns/
│   │   ├── NavSidebar.html
│   │   ├── NavBottom.html
│   │   └── BepSection.html
│   ├── Components/
│   │   ├── StatCard.html
│   │   ├── Table.html
│   │   ├── Badge.html
│   │   ├── Modal.html
│   │   ├── Toast.html
│   │   └── ColumnToggle.html
│   └── Scripts/
│       └── OwnerApp.js
```

---

## 6. Technical Decisions

### 6.1 Layout Location
- **Primary:** `apps/Views/Layouts/Owner.html` (app-level, overrides theme)
- **Fallback:** `src/Views/Layouts/Owner.html` (framework default)

### 6.2 Theme Surface
- Owner dashboard uses **private surface** (extends `PrivateController`)
- Theme: `apps/Themes/admin/` (bone surface)

### 6.3 View Resolution
- Controller views: `owner.pages.beranda` → `apps/Views/owner/pages/beranda.html`
- Layout: `layouts.owner.dashboard` → `apps/Views/Layouts/Owner.html`
- Components: `@include('StatCard', [...])` → `apps/Views/Components/StatCard.html`

### 6.4 Polling Endpoints
- Separate `PollController` for AJAX endpoints
- Returns JSON for `OwnerApp.js` consumption
- 30s interval for owner views, 5s for cashier views

---

## 8. Risk Assessment

| Risk | Impact | Mitigation |
|------|--------|------------|
| **Scope creep** | High | Strict phase gates, no scope expansion |
| **Business logic complexity** | High | Port formulas incrementally with tests |
| **Polling performance** | Medium | Optimize queries, add caching |
| **Mobile responsiveness** | Medium | Test on real devices early |
| **State management** | High | Optimistic locking in OwnerStateService |

---

## 9. Next Steps

1. **Immediate:** Create `Layouts/Owner.html` with basic structure
2. **Day 1-2:** Add 21 routes, create `OwnerController` skeleton
3. **Day 3-5:** Build layout components (sidebar, topbar, bottomnav)
4. **Week 2:** Build core components (Table, Modal, Toast, StatCard)
4. **Week 3:** Implement services and repositories
5. **Week 4:** Port business logic formulas
6. **Week 5:** Polling, real-time, testing

---

**Status:** Research complete. Ready for implementation phase.
**Next Action:** Begin Phase 1 - Foundation (Layout + Routes + Controller skeleton)