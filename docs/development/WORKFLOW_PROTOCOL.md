# Development Workflow Protocol — NanoRADF Framework

**Version:** 1.0  
**Status:** Authoritative workflow reference for all development tasks  

---

## 1. Task Execution Protocol

### 1.1 Pre-Flight (Mandatory Before ANY Task)
```bash
# 1. Read all required documents
cat .claude/pre_action_checklist.md
cat CLAUDE.md
cat docs/RULES.md
cat docs/PLAN.md
cat .claude/learnings.json

# 2. Check git state
git status --short
git diff HEAD
git branch --show-current
```

### 1.2 Task Definition
Before starting, define in writing:
- **Scope:** "I will [action] to [outcome] because [reason]"
- **Files to touch:** List all files
- **Dependencies:** What else is affected
- **Success criteria:** Specific test names, expected outputs

### 1.3 Deep Analysis (Before ANY Edit)
- [ ] Read every target file completely (not skim)
- [ ] Read all dependent files (trace upstream/downstream)
- [ ] Trace config loading flow
- [ ] Trace constant definitions
- [ ] Trace function call chains
- [ ] Trace data flow
- [ ] List all breaking changes
- [ ] List all side effects
- [ ] Identify rollback plan
- [ ] Verify every assumption with actual code

### 1.4 Implementation Plan
Write numbered steps with:
- Exact file:line references
- Atomic, verifiable actions
- Verification command for each step
- Highest risk step identified
- Rollback for each step
- Stop criteria (when to abort and ask)

---

## 2. Phase-Based Development

### 2.1 Current Phase Model
| Phase | Focus | Status |
|-------|-------|--------|
| 0 | Bootstrap & Kernel | ✅ Done |
| 0b | `app.modules` Layout Toggle | ✅ Done |
| 1 | Routing & Controllers | ✅ Done |
| 2 | View System & Assets | ✅ Done |
| 2b | Security Hardening | ✅ Done |
| 2c | Code Quality & Cleanup | ✅ Done |
| 2d | Asset Register Restructuring | ✅ Done |
| 3 | Welcome Module E2E | ✅ Done |
| 4 | Headless Mode & HTTP Client | ✅ Done |
| 4b | AssetsService Refactor | ✅ Done |
| 5 | Session & Auth Token Storage | ✅ Done |
| 6 | Errors, Polish, Docs Sync | ✅ Done |
| 7 | Audit & Release Readiness | ✅ Done |

### 2.2 Starting New Work
1. Check `docs/PLAN.md` for next phase or open tasks
2. Read relevant PRD acceptance criteria
3. Check `docs/REPORT.md` for known issues
4. Create feature branch: `>branch <description>`
5. Follow task execution protocol

---

## 3. Code Change Workflow

### 3.1 Per-Step Execution
For EACH step in your plan:
1. **Make the change** (single file, atomic)
2. **Run verification command immediately**
3. **If FAIL:** STOP → Revert → Analyze → Ask user if needed
4. **If PASS:** Document result → Next step

### 3.2 Continuous Verification
- Run smoke test after every logical group of changes
- Run full test suite before commit
- Check `git diff` — only intended changes present

### 3.3 Pre-Commit Validation (ALL MUST PASS)
```bash
php tests/smoke_check.php        # PASS
php tests/assets_check.php       # PASS
php tests/view_check.php         # PASS
php tests/route_check.php        # PASS
php tests/layout_check.php       # PASS (if applicable)
php tests/bootstrap_probe.php    # PASS (if applicable)
php tests/auth_check.php         # PASS
php tests/pin_login_check.php    # PASS
```

### 3.4 Code Quality Checks
- [ ] `git diff` — only intended changes, no accidental whitespace
- [ ] No debug code (`var_dump`, `echo`, `die`, `print_r`)
- [ ] No commented-out code blocks (unless documented why)
- [ ] All new code follows project style (4-space, LF, single quotes)

### 3.5 Documentation Sync (Same Change Set)
- [ ] Update `docs/CHANGELOG.md` under `[Unreleased]`
- [ ] Update `docs/PLAN.md` if phase/status/decision changed
- [ ] Update `docs/PRD.md` if requirements changed
- [ ] Update `docs/REPORT.md` if defects found/fixed
- [ ] Update `.claude/learnings.json` if new lesson learned

---

## 4. Git & Commit Workflow

### 4.1 Branching
```bash
# From dev tip
>branch feat/new-feature
# Creates feat/new-feature from dev, switches to it
```

### 4.2 Commit
```bash
# Stage specific files (not git add -A unless intentional)
git add apps/Config/RoutesConfig.php apps/Controllers/NewController.php

# Conventional commit message
git commit -m "feat: add new feature controller

- apps/Config/RoutesConfig.php: add route for new feature
- apps/Controllers/NewController.php: new public controller"

# Push to origin
git push origin feat/new-feature
```

### 4.3 Commit Rules
- **Never** include `Co-authored-by:` trailers
- **One task = one change set** — no drive-by refactors
- **Commit completed work immediately** — never leave uncommitted
- **Push current branch to origin** when done

### 4.4 Merge to Dev (`>sync`)
```bash
>sync
# Runs >push, updates against dev, creates PR, merges, deletes branch
```

### 4.5 Release (`>release`)
```bash
>release
# Prepares changelog/version, opens PR dev→main, merges, waits for tag
```

---

## 5. Testing Protocol

### 5.1 Test File Rules
- **All tests in `/tests/`** (decision D7)
- Never in `public/` or `src/`
- Naming: `*_check.php` (smoke), `*_test.php` (unit)
- Self-contained: `chdir(public)` + `require index.php`

### 5.2 Test-First for New Logic
1. Write test file with pass expectations
2. User reviews + approves test file
3. Run test → all FAIL initially
4. Implement feature
5. Run test → all PASS

### 5.3 Test Modification Protocol
- **Any test file change requires explicit user confirmation**
- Report diff, wait for approval
- Rationale: tests are the spec; changing spec breaks "failing-before/passing-after"

### 5.4 Browser Verification
- `http://nanoradfw.local` must render without 500 after bootstrap changes
- Browser result > automated test when user confirms manually

---

## 6. Bootstrap Edit Protocol (Critical)

### 6.1 Fragile Files
```
public/index.php
public/nanoradf
.config
.supports
.structures
src/Kernel/Boot.php
```

### 6.2 After ANY Edit to Above
```bash
# MANDATORY - run boot smoke check
php tests/smoke_check.php
# Must exit 0

# Also verify
php tests/layout_check.php
# Browser: http://nanoradfw.local → 200
```

### 6.3 Fixing ≠ Trimming
- Failing line = root cause and fix
- Never delete/stub to hide trigger
- Keep failing-before / passing-after record in `docs/REPORT.md`

---

## 7. Security Review Checklist

### 7.1 Before Any Commit
- [ ] No `eval()`/`exec()`/`shell_exec()`/`system()`/`proc_open()`/`unserialize()` on input
- [ ] All output escaped (Drip `{{ }}` or `Utilities::escape()`)
- [ ] Input validated at trust boundary
- [ ] No secrets in code (only `.env`)
- [ ] Tokens only in `$_SESSION` (HttpOnly, SameSite=Strict, Secure)
- [ ] CSRF on state-changing endpoints
- [ ] Security headers on all responses
- [ ] Prepared statements for DB writes

### 7.2 Security Audit (Periodic)
Run `>audit` for deep review:
- Manual file-by-file, line-by-line
- Cross-file consistency
- Dead code, security gaps, anomalies
- Record in `docs/REPORT.md`

---

## 8. Documentation Standards

### 8.1 File Headers (Mandatory)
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

namespace System\Kernel; // appropriate namespace

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, N).DIRECTORY_SEPARATOR.'.errors');}
    catch (Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}
```

### 8.2 Docblock Standards
- **Human-readable prose** — explain *what* and *why*, not just *how*
- **Professional tone** — clear, concise, accurate
- **Standard tags:** `@package`, `@author`, `@copyright`, `@since`
- **For functions/methods:** `@param`, `@return`, `@throws` where applicable

### 8.3 Markdown Docs
- English only (decision D4)
- Keep a Changelog format
- Cross-reference with file:line evidence
- Update in same change set as code

---

## 9. Emergency Procedures

### 9.1 Test Failure Protocol (Non-Negotiable — Highest Priority After User Safety)
When ANY test fails:
```
1. STOP ALL ACTIONS IMMEDIATELY. Do not edit, revert, or patch anything.
2. Produce a written report containing:
   - Which test failed and exact error message
   - Root cause analysis (what changed, why it broke)
   - Whether the failure is from user changes or from my changes
   - Whether browser/runtime still works (ask user if unknown)
3. Present options to user (A/B/C) — never decide alone.
4. Wait for explicit user instruction before any further action.
5. NEVER modify test files to make them pass without user approval.
6. NEVER revert user changes to make tests pass.
7. NEVER assume "test is wrong because code changed" — test and code may both be right in different contexts.
8. Browser result trumps any automated test when user confirms it manually.
```

### 9.2 Unexpected Git Changes
```
1. STOP
2. git status --short + git diff HEAD
3. Distinguish user changes vs your changes
4. Report and ask before proceeding
```

### 9.3 Breaking Change
```
1. STOP
2. Document breaking change + impact
3. Assess: config, API, behavior, tests
4. Present migration strategy options
5. WAIT for user decision
```

### 9.4 User Says "Stop"/"Wait"
```
1. STOP IMMEDIATELY
2. No more commands, no more edits
3. Acknowledge stop
4. WAIT for explicit instruction to resume
```

### 9.5 Assumption Prohibition (Non-Negotiable)
- Never assume a variable is undefined — verify by reading the actual file.
- Never assume a function is missing — check the actual file content.
- Never assume a file is "broken" — check if user intentionally changed it.
- Never assume test failure means code is wrong — check if test context differs from runtime.
- Never assume "I know what this file does" — read it fresh every time.
- Never assume user wants me to fix something — ask first.
- Never assume a shortcut is acceptable — follow the full process.
- Never assume silence means consent — wait for explicit instruction.

### 9.6 No Shortcuts (Non-Negotiable)
- Never skip Phase 1 (read file) even if file was just reviewed.
- Never skip Phase 2 (plan) even if change seems trivial.
- Never skip Phase 3 (scope check) even if only one file.
- Never skip Phase 4 (test plan) even if no tests exist.
- Never combine multiple unrelated changes in one commit.
- Never use `git reset --hard` without explicit user permission.
- Never use `git checkout HEAD --` without explicit user permission.
- Never edit a file without reading it first — even if "I just read it."
- Never run tests as a substitute for asking the user.
- Never run tests to "verify" before asking — ask first, test after.

### 9.7 No Hacking (Non-Negotiable)
- Never add namespace shims to make tests pass.
- Never add global function wrappers to bypass namespace issues.
- Never modify test files to match broken code.
- Never revert user changes to make tests pass.
- Never add `use function` statements to files without user approval.
- Never change file structure to make tests pass.
- Never add compatibility layers without explicit user request.
- Never "fix" something by making it work differently than intended.

### 9.8 No Hallucination (Non-Negotiable)
- Never claim a file exists without reading it.
- Never claim a function exists without verifying.
- Never claim a variable is defined without checking.
- Never claim code works without running it.
- Never claim tests pass without running them.
- Never fabricate file paths, line numbers, or code snippets.
- Never describe pending behavior as done.
- Never invent API contracts or function signatures.

### 9.9 Browser Wins (Non-Negotiable)
- If user confirms browser works (HTTP 200 OK, page renders), that is the source of truth.
- Automated tests are subordinate to confirmed browser behavior.
- Never revert user changes to make tests pass.
- Never modify tests to match user's intentional changes.
- Always ask user before changing anything when browser and tests disagree.

### 9.10 User Changes Are Sacred (Non-Negotiable)
- Never overwrite, revert, delete, move, or alter pre-existing user changes.
- Never assume user changes are "wrong" — they may be intentional.
- Never assume user changes are "bugs" — they may be features.
- Never assume user changes are "temporary" — they may be permanent.
- Always distinguish user changes from my changes before any edit.
- Always ask before touching any file with user modifications.

---

## 10. Quality Gates Summary

| Gate | When | Command | Must |
|------|------|---------|------|
| Pre-flight | Every task start | Read 5 docs + git status | PASS |
| Bootstrap edit | After dotfile change | `php tests/smoke_check.php` | exit 0 |
| Logic change | After each step | Relevant test file | PASS |
| Pre-commit | Before commit | Full 7-test suite | All PASS |
| Pre-push | Before push | `git diff` clean + docs sync | PASS |
| Pre-merge | Before PR to dev | `>sync` workflow | PASS |
| Release | Before tag | `>release` workflow | PASS |

---

## 11. Reference: Key Commands

| Command | Description |
|---------|-------------|
| `>branch <desc>` | Create feature branch from dev |
| `>push` | Verify tests, commit, push |
| `>sync` | Push, update dev, PR, merge, delete branch |
| `>track` | Sync plan against code, update docs, commit, push |
| `>audit` | Deep audit, record in REPORT.md |
| `>release` | Prepare release, PR dev→main, wait for tag |
| `>commit` | Stage all tracked, detailed commit, push |
| `>docfile [path]` | Refine docblocks, commit as docs: |

---

*This protocol is binding. Violations = task failure. When in doubt: ASK.*