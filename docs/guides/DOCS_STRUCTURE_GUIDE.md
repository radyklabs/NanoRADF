# Documentation Structure Guide — NanoRADF Framework

**Version:** 1.0  
**Status:** Authoritative guide for `/docs` folder organization  

---

## 1. Folder Structure

```
docs/
├── standards/                         # Coding & architecture standards
│   ├── CORE_DEVELOPMENT_STANDARDS.md  # Framework core (src/) standards
│   ├── APP_DEVELOPMENT_STANDARDS.md   # App/module (apps/, modules/) standards
│   ├── DEVELOPMENT_PROTOCOL.md        # Mandatory pre-action checklist
│   └── PRE_ACTION_CHECKLIST.md        # Pre-action checklist (copy of .claude/pre_action_checklist.md)
├── architecture/                      # System architecture docs
│   └── ARCHITECTURE_OVERVIEW.md       # High-level architecture
├── development/                       # Development workflow
│   └── WORKFLOW_PROTOCOL.md           # Task execution protocol
├── guides/                            # Task-specific guides
│   ├── DOCS_STRUCTURE_GUIDE.md        # This guide
│   ├── MODULE_CREATION_GUIDE.md       # Creating HMVC modules
│   ├── HEADLESS_MODE_GUIDE.md         # Headless API + SSR frontend
│   ├── OWNER_PIN_LOGIN_PLAN.md        # Owner PIN login implementation plan
│   └── OWNER_MIGRATION_SPEC.md        # Owner role migration specification
├── reference/                         # Quick lookup tables
│   └── QUICK_REFERENCE.md             # Common patterns & snippets
├── PLAN.md                            # Phased plan + decisions + status
├── PRD.md                             # Product requirements + acceptance
├── REPORT.md                          # Dated findings + audit entries
├── CHANGELOG.md                       # Keep a Changelog format
├── RULES.md                           # Repository conventions
└── AUDIT_APPS_MODULES_2026-12-10.md   # Audit reports (dated)
```

---

## 2. Document Categories

### 2.1 Standards (`/standards`)
**Purpose:** Authoritative coding and architecture standards  
**Audience:** All developers, AI agents  
**Update frequency:** When standards change (rare)  
**Files:**
- `CORE_DEVELOPMENT_STANDARDS.md` — Framework core (`src/`) development
- `APP_DEVELOPMENT_STANDARDS.md` — Application/module (`apps/`, `modules/`) development

### 2.2 Architecture (`/architecture`)
**Purpose:** System architecture documentation  
**Audience:** Architects, senior developers, AI agents  
**Update frequency:** When architecture changes  
**Files:**
- `ARCHITECTURE_OVERVIEW.md` — High-level architecture, request lifecycle, data flow

### 2.3 Development (`/development`)
**Purpose:** Development workflow and protocols  
**Audience:** All developers, AI agents  
**Update frequency:** When workflow changes  
**Files:**
- `WORKFLOW_PROTOCOL.md` — Task execution, git, testing, emergency procedures

### 2.4 Guides (`/guides`)
**Purpose:** Task-specific how-to guides  
**Audience:** Developers working on specific features  
**Update frequency:** As needed for new features  
**Files:** Created on-demand (e.g., `MODULE_CREATION_GUIDE.md`, `HEADLESS_MODE_GUIDE.md`)

### 2.5 Reference (`/reference`)
**Purpose:** Quick lookup tables and cheat sheets  
**Audience:** All developers during coding  
**Update frequency:** When APIs/patterns change  
**Files:**
- `QUICK_REFERENCE.md` — Namespace mapping, controller selection, view naming, Drip syntax, etc.

### 2.6 Project Documents (Root `/docs`)
**Purpose:** Living project management documents  
**Audience:** All stakeholders  
**Update frequency:** Every change set (synced together)  
**Files:**
- `PLAN.md` — Phased plan, decisions, status, parallelism map
- `PRD.md` — Product requirements, acceptance criteria
- `REPORT.md` — Dated findings, audits, evidence
- `CHANGELOG.md` — Keep a Changelog format
- `RULES.md` — Repository conventions
- `PROTOCOL.md` — Mandatory pre-action checklist
- `OWNER-PLAN.md` — Owner role migration plan
- `OWNER-MIGRATION.md` — Owner role migration specification

---

## 3. Document Relationships

```
┌─────────────────────────────────────────────────────────────────┐
│                    DOCUMENT HIERARCHY                            │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  CLAUDE.md (ENTRY POINT)                                        │
│       │                                                          │
│       ├─► standards/CORE_DEVELOPMENT_STANDARDS.md               │
│       │       │                                                  │
│       │       ├─► architecture/ARCHITECTURE_OVERVIEW.md         │
│       │       └─► reference/QUICK_REFERENCE.md                  │
│       │                                                          │
│       ├─► standards/APP_DEVELOPMENT_STANDARDS.md                │
│       │       │                                                  │
│       │       ├─► architecture/ARCHITECTURE_OVERVIEW.md         │
│       │       └─► reference/QUICK_REFERENCE.md                  │
│       │                                                          │
│       └─► development/WORKFLOW_PROTOCOL.md                      │
│               │                                                  │
│               ├─► PLAN.md (current phase, decisions)            │
│               ├─► PRD.md (requirements)                         │
│               ├─► REPORT.md (findings)                          │
│               └─► CHANGELOG.md (history)                        │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
```

---

## 4. Sync Rules

### 4.1 Four Documents Move Together
**Every behavior/scope/decision change updates all applicable:**
1. `docs/PLAN.md` — Status, decisions, track log
2. `docs/PRD.md` — Requirements/acceptance (only when requirements change)
3. `docs/REPORT.md` — Findings/defects (when defects found/fixed)
4. `docs/CHANGELOG.md` — `[Unreleased]` entries
5. `README.md` — Current phase status

### 4.2 Standards Documents
- Updated when standards evolve (rare)
- Changes require team consensus
- Version bump in document header

### 4.3 Architecture/Workflow/Reference
- Updated when corresponding system changes
- Reference docs updated with API changes

---

## 5. Naming Conventions

| Type | Pattern | Example |
|------|---------|---------|
| Standards | `*_STANDARDS.md` | `CORE_DEVELOPMENT_STANDARDS.md` |
| Architecture | `*_OVERVIEW.md` | `ARCHITECTURE_OVERVIEW.md` |
| Workflow | `*_PROTOCOL.md` | `WORKFLOW_PROTOCOL.md` |
| Guides | `*_GUIDE.md` | `MODULE_CREATION_GUIDE.md` |
| Reference | `*_REFERENCE.md` | `QUICK_REFERENCE.md` |
| Audit Reports | `AUDIT_*_YYYY-MM-DD.md` | `AUDIT_APPS_MODULES_2026-12-10.md` |
| Project Docs | UPPERCASE.md | `PLAN.md`, `PRD.md` |

---

## 6. Creating New Documents

### 6.1 New Standard
1. Create in `docs/standards/`
2. Follow template: header, version, status, audience
3. Link from `CLAUDE.md` (Documentation Map)
4. Announce in `CHANGELOG.md`

### 6.2 New Guide
1. Create in `docs/guides/`
2. Focus on single task/feature
3. Link from relevant standards doc
4. Include code examples

### 6.3 New Reference Entry
1. Add to `docs/reference/QUICK_REFERENCE.md`
2. Or create new `*_REFERENCE.md` if large
3. Keep tables concise

### 6.4 Audit Report
1. Create in root `docs/`
2. Name: `AUDIT_<scope>_YYYY-MM-DD.md`
3. Include: scope, findings table, evidence, recommendations
4. Link from `REPORT.md`

---

## 7. Deprecation Policy

| Document | Deprecation Trigger | Action |
|----------|---------------------|--------|
| Standards | Major architecture change | Version bump, archive old |
| Architecture | System redesign | Rewrite, keep history in REPORT |
| Workflow | Process change | Update in place |
| Guides | Feature removed | Move to `archive/` or delete |
| Reference | API changed | Update in place |
| Project Docs | Never | Living documents |

---

## 8. AI Agent Usage

### 8.1 Required Reading Order
```bash
# Every session start:
1. CLAUDE.md
2. docs/standards/CORE_DEVELOPMENT_STANDARDS.md (if working on src/)
3. docs/standards/APP_DEVELOPMENT_STANDARDS.md (if working on apps/modules)
4. docs/architecture/ARCHITECTURE_OVERVIEW.md
5. docs/development/WORKFLOW_PROTOCOL.md
6. docs/reference/QUICK_REFERENCE.md (as needed)
```

### 8.2 Task-Specific Reading
| Task | Additional Reading |
|------|-------------------|
| Add route | `APP_DEVELOPMENT_STANDARDS.md` §4 |
| Create controller | `APP_DEVELOPMENT_STANDARDS.md` §3 |
| Create view | `APP_DEVELOPMENT_STANDARDS.md` §5 + `CORE_DEVELOPMENT_STANDARDS.md` §5 |
| Add module | `APP_DEVELOPMENT_STANDARDS.md` §8 |
| Debug bootstrap | `CORE_DEVELOPMENT_STANDARDS.md` §4 + `RULES.md` §3 |
| Run tests | `CORE_DEVELOPMENT_STANDARDS.md` §9 |
| Security review | `CORE_DEVELOPMENT_STANDARDS.md` §2.4 + `WORKFLOW_PROTOCOL.md` §7 |

---

## 9. Maintenance Checklist

### Monthly
- [ ] Review `QUICK_REFERENCE.md` for outdated entries
- [ ] Check `CLAUDE.md` links are valid
- [ ] Verify standards match current codebase

### Per Release
- [ ] Update version in all standards docs
- [ ] Archive old audit reports if > 6 months
- [ ] Sync `README.md` with `PLAN.md` phase status

### Per Major Change
- [ ] Update affected standards/architecture docs
- [ ] Add decision to `PLAN.md` decision log
- [ ] Add entry to `CHANGELOG.md`

---

*This guide defines the standardized `/docs` folder structure for NanoRADF. All AI agents and contributors must follow this organization.*