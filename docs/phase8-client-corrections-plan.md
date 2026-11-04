# Client visual corrections — 3 November 2026

## Scope and gates

Implement A → B → C → D incrementally; verify each coherent batch before continuing.
Use existing server 127.0.0.1:8000 and local demo authentication only. No content
submissions, fixtures, seeds, resets, migrations, Graphify regeneration or Git publication.
Database-backed PHPUnit is blocked pending exact invocation/reset authorization.

## Progress

- [x] A: shared headers, brand/navigation, dashboard heading, informational modals.
- [ ] B: request/dashboard/member-card presentation improved and checked on available
      records; assignment removal/password enforcement and fixture coverage pending.
- [x] C: workspace drawer/backdrop, labeled Locations, simplified controls,
      member disclosures, version hierarchy, visible file actions and rail regressions.
- [x] D: member-only redundant summary removed; admin read-only profile retained.

## Findings

- Starting worktree has extensive existing dirty/untracked work; preserve it.
- Read AGENTS, current handoff and frontend conventions. No nested resources/public
  AGENTS or .ai/rules found. Existing graph queried without regeneration.
- Shared topbar accepts brandUrl but does not render a brand link. It repeats
  section/page labels; page-header independently renders breadcrumb chains.
- Member dashboard still uses a time-dependent greeting.
- Three request detail templates contained redundant Close details footer buttons.
- Existing modal runtime must remain the sole focus/Escape/scroll-lock owner.

## Evidence / errors

Batch A: five role groups, all seven widths, dashboard/profile/notifications and
authorized Documents checked (133 route/width combinations); President Documents
remains policy-expected 403. Another 39 visible navigation route visits checked at
seven widths. Eleven request-page dialogs passed keyboard open/Escape/focus restore.
All five roles passed confirmation cancellation/focus and dashboard brand clicks.
No page exceptions in the first matrix. Scoped Pint --test and diff --check passed.
Before/after screenshots: /tmp/opencode/uim-client-{before,after-A}-*.png.

CLI initially expected missing Google Chrome; used existing /usr/bin/chromium via
external config, without installation. First run-code callback had the wrong
argument shape; corrected to async(page), then all checks ran.

Batch B investigation: assignment removal intentionally ignores the last row;
dynamic row IDs reuse row count and can collide after removal. Persistence uses
transactional synchronization retaining inactive assignments. Password enforcement
is absent on destructive routes. Backend/security changes require isolated guarded
tests; no reset invocation is authorized. Keep these gated; proceed with safe UI.

Batch B presentation: seven available request dialogs across all five role groups
checked at seven widths. Member document requests/My Requests and President
committee requests had no visible detail fixture. First selector hit a creation
dialog; narrowed to record-specific IDs. No fixture created. Source/privacy
disclosures and original records retained. Follow-up: compact dashboard identity and
shared member table/card assignment component added; more-than-three assignments
now use native disclosure. Destructive inventory/design: phase8-destructive-password-scope.md.

Batch C: reproduced right-edge gap (380px backdrop in 390px viewport); browser-only
gutter probe proved cause. Open-state gutter now releases reserved strip, existing
runtime compensates actual released width. Four role groups × seven widths passed
drawer coverage/right-edge hit-testing, Escape/focus/scroll cleanup, file menus and
Versions open. Reduced-motion checks passed. Desktop rails at 901/1024/1440 × 500
scroll independently, inner sidebar overflow visible. 899→900→901 cleanup passed.
President Documents remains inaccessible by policy, not changed.

Screenshot review caught centered Locations grid track and version-card vertical
flex-basis whitespace; corrected. Follow-up: Locations left=0; mobile version card
248px high. One follow-up CLI call exceeded 30 seconds; fresh call with visible
menu locator and longer timeout passed. Screenshots: /tmp/opencode/uim-client-after-C-*.

Final accessibility: five primary roles, dashboard/profile/Documents and authorized
member management at 390px, plus four role navigation/Versions dialogs, zero axe
WCAG 2 A/AA + 2.1 AA violations after correcting a toolbar group role. Member card
mode also checked at seven widths for Adviser/Admin, zero axe violations. Browser
instrumentation used CSP bypass only for axe injection, not functional matrices.

Additional CFIM/CHEAR/CADS Project Heads, Cross-committee member, VP Internal and
VP External passed dashboard/profile/notifications at seven widths without page
exceptions. First four lack personal roots; Documents deliberately not visited.
Touch/DOM-only 300+ character filename checks passed all widths; not stored data.
B3 Chromium reproduction: last row remains; add/remove/add duplicates assignment-2
IDs. No submit. Existing login inline-script CSP violation remains out of scope.

Final checks: scoped Pint check, three JS syntax checks, in-memory Blade PHP parsing,
Vite build, diff whitespace checks. Vite optional fontaine warning only. No PHPUnit,
reset, migration, fixture writes, staging, commit or deployment. Full details and
manual checklist: phase8-client-corrections-report.md. Overall acceptance withheld.

Documentation patch initially used an unmatched context and made no changes; split
into the exact frontend-rule boundary and applied. Browser daemon closed between
work segments; reopened existing Chromium configuration on the same local server.
