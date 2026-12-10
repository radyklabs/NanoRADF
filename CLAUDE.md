# CLAUDE.md — NanoRADF Framework Instructions

**Version:** 1.0  
**Status:** Entry point for AI agents — references standardized documentation in `/docs`

---

## Quick Start for AI Agents

**READ THIS FIRST:** This file (`CLAUDE.md`) is the entry point. All detailed standards are in `/docs`.

### Mandatory Pre-Flight (Every Session)
```bash
# 1. Read core documents
cat docs/standards/CORE_DEVELOPMENT_STANDARDS.md
cat docs/standards/APP_DEVELOPMENT_STANDARDS.md
cat docs/development/WORKFLOW_PROTOCOL.md

# 2. Check git state
git status --short
git diff HEAD
git branch --show-current
```

---

## Role

Senior PHP & Headless-Frontend Engineer building a minimal, zero-dependency PHP framework with two selectable modes:
- **Frontend (SSR):** PHP + HTML + CSS + JS, server-side rendered
- **Headless (API):** PHP backend exposing JSON API
- **Full Package:** Both, communicating server-to-server (never browser fetch)

**Stack:** PHP 8.1+, `strict_types`, zero runtime dependencies (custom PSR-4 autoloader), SSR-first, tokens in `$_SESSION` only.

---

## Critical Rules (Non-Negotiable)

| Rule | Description |
|------|-------------|
| **Browser Wins** | User-confirmed browser behavior > automated test results |
| **No Shortcuts** | Read before write, trace before assume, test before commit |
| **Ask Before Assume** | Uncertainty > 10% → stop and ask user |
| **User Changes Sacred** | Never overwrite pre-existing user changes |
| **Stop Means Stop** | "stop"/"wait" → immediate halt, report, wait for instruction |
| **Documentation Sync** | PLAN, PRD, REPORT, CHANGELOG, README move together |
| **Test Location** | All tests in `/tests/` only |
| **Bootstrap Fragile** | Edit dotfiles → run smoke check before commit |

---

## Documentation Map

| Need | Read |
|------|------|
| **Entry point for AI agents** | `CLAUDE.md` (this file) |
| **Framework core standards** | `docs/standards/CORE_DEVELOPMENT_STANDARDS.md` |
| **App/module development standards** | `docs/standards/APP_DEVELOPMENT_STANDARDS.md` |
| **Development protocol (pre-action checklist)** | `docs/standards/DEVELOPMENT_PROTOCOL.md` |
| **Pre-action checklist (copy)** | `docs/standards/PRE_ACTION_CHECKLIST.md` |
| **System architecture** | `docs/architecture/ARCHITECTURE_OVERVIEW.md` |
| **Development workflow** | `docs/development/WORKFLOW_PROTOCOL.md` |
| **Quick lookup tables** | `docs/reference/QUICK_REFERENCE.md` |
| **Module creation guide** | `docs/guides/MODULE_CREATION_GUIDE.md` |
| **Headless mode guide** | `docs/guides/HEADLESS_MODE_GUIDE.md` |
| **Owner PIN login plan** | `docs/guides/OWNER_PIN_LOGIN_PLAN.md` |
| **Owner migration spec** | `docs/guides/OWNER_MIGRATION_SPEC.md` |
| **Documentation structure guide** | `docs/guides/DOCS_STRUCTURE_GUIDE.md` |
| **Project plan & decisions** | `docs/PLAN.md` |
| **Product requirements** | `docs/PRD.md` |
| **Audit reports & findings** | `docs/REPORT.md` |
| **Changelog** | `docs/CHANGELOG.md` |
| **Repository conventions** | `docs/RULES.md` |
| **Pre-action checklist (source)** | `.claude/pre_action_checklist.md` |

---

## Project Overview

- **Dev URL:** `http://nanoradfw.local` (docroot = `public/`)
- **PHP:** 8.3.36 (LocalWP)
- **MySQL:** `127.0.0.1:10015` (LocalWP)
- **Bootstrap:** `public/index.php` → `public/nanoradf` → `.config` → `.supports` → `.structures` → `Boot::initiate()`

- **App:** `http://nanoradfw.local` — docroot = `public/` (front controller `public/index.php` via `public/.htaccess`).
- **PHP:** 8.3.x (LocalWP). Baca file `.envrc` untuk selalu mendapatkan path yang aktual.
- **MySQL:** `127.0.0.1:10019` (LocalWP). `sql/local.sql` is a leftover local dump — gitignored, not a project asset.
- CLI smoke checks: bootstrap from any CWD with `require 'public/index.php'` (see `docs/RULES.md`).

## Directory Boundaries (Non-Negotiable)

| Directory | Namespace | Purpose |
|-----------|-----------|---------|
| `src/` | `System\...` | Framework core only |
| `apps/` | `App\...` | Main MVC (always active) |
| `modules/` | `Modules\...` | Optional HMVC (gated by `app.modules`) |
| `public/` | — | Web root only (single front controller) |
| `tests/` | — | All test files (decision D7) |
| `docs/` | — | Project documentation |

---

## Three-Surface Controller Hierarchy

```
Controller (base)
├── PublicController    → Visitor-facing, no auth required
├── PrivateController   → Staff-facing, requires session auth
└── ApiController       → Programmatic, requires Bearer token
```

---

## Two-Root Autoload (Always Active)

```php
System\...   → src/
App\...      → apps/
Modules\...  → modules/  (always, regardless of app.modules)
```

`app.modules` gates only per-module folder templates, not root resolution.

---

## Runtime Modes (app.mode)

| Mode | Value | Active Surfaces |
|------|-------|-----------------|
| Full | `full` | Public + Private + API |
| Frontend | `face` | Public + Private |
| Headless | `bone` | API only |

---

## Emergency Procedures

### Test Failure
1. **STOP** - Do not edit anything
2. Document: test name, exact error, root cause hypothesis
3. Check browser (ask user if unknown)
4. Present options A/B/C to user
5. **WAIT** for explicit instruction
6. NEVER modify test files without approval
7. NEVER revert user changes to make tests pass

### Unexpected Git Changes
1. **STOP** - Do not commit/push
2. `git status --short` + `git diff HEAD`
3. Distinguish user changes vs your changes
4. Report and ask before proceeding

### Breaking Change
1. **STOP** - Document breaking change + impact
2. Assess: config, API, behavior, tests
3. Present migration strategy options
4. **WAIT** for user decision

### User Says "Stop"/"Wait"
1. **STOP IMMEDIATELY**
2. No more commands, no more edits
3. Acknowledge stop
4. **WAIT** for explicit instruction to resume

---

## Key Commands

| Command | Action |
|---------|--------|
| `>branch <desc>` | Create feature branch from dev |
| `>push` | Verify tests, commit, push |
| `>sync` | Push, update dev, PR, merge, delete branch |
| `>track` | Sync plan against code, update docs, commit, push |
| `>audit` | Deep audit, record in REPORT.md |
| `>release` | Prepare release, PR dev→main, wait for tag |
| `>commit` | Stage all tracked, detailed commit, push |
| `>docfile [path]` | Refine docblocks, commit as docs: |

---

## Session Learning

**Read `.claude/learnings.json` at session start.**  
**Write to it after:** major tasks, user feedback, new patterns, errors found, before session end.

Format:
```json
{
  "last_updated": "2026-12-10T18:00:00+07:00",
  "learnings": [
    {
      "id": "lesson-XXX",
      "category": "rule|architecture|workflow|security|bugfix",
      "title": "Brief title",
      "description": "Detailed description",
      "evidence": "file:line or command output",
      "created_at": "ISO8601 timestamp"
    }
  ]
}
```

---

## Final Rule

**When in doubt, ask. When uncertain, ask. When unsure, ask. When confused, ask. When lost, ask. When stuck, ask. When anything is unclear, ask. Never assume. Never guess. Never fabricate. Never hallucinate. Never shortcut. Never hack. Never bypass. Never skip. Never ignore. Never forget. Never repeat mistakes.**

**ASK. ALWAYS ASK. NEVER ASSUME.**

---

*This file is the entry point. All detailed standards are in `/docs`.*