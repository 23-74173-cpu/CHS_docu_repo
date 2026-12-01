import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const source = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('portal shell does not mount Quick Actions', () => {
  assert.doesNotMatch(source('resources/views/components/app-shell.blade.php'), /<x-quick-actions\b/);
});

test('Documents navigation and system sidebar render the same authorized component', () => {
  const shell = source('resources/views/components/app-shell.blade.php');
  assert.equal((shell.match(/<x-sidebar-content\b/g) || []).length, 2);
  assert.doesNotMatch(shell, /workspace-nav-link|workspace-nav-list/);
  const sidebar = source('resources/views/components/sidebar-content.blade.php');
  assert.match(sidebar, /section\['items'\]/);
  assert.match(sidebar, /aria-current="page"/);
  assert.match(sidebar, /data-close-modal/);
});

test('request cards pin their action footer and omit the access-receipt boilerplate', () => {
  const css = source('public/css/v26.css');
  assert.match(css, /request-structured-card\{display:flex;flex-direction:column;align-items:stretch;gap:0;height:100%/);
  assert.match(css, /\.request-card-footer\{[^}]*margin-top:auto/);
  assert.match(css, /\.request-card-detail\{[^}]*margin-left:auto/);
  assert.doesNotMatch(source('resources/views/requests/_card.blade.php'), /Document access and receipt are tracked separately/);
});

test('Operations uses label, bar, and open-total columns without summing overlapping signals', () => {
  const view = source('resources/views/admin/_workload-bars.blade.php');
  assert.match(view, /dashboard-workload-total/);
  assert.match(view, /\$row\['pending'\].*\$row\['awaiting_completion'\]/);
  assert.match(source('public/css/v26.css'), /grid-template-columns:100px minmax\(0,1fr\) 55px/);
  const dashboard = source('resources/views/admin/dashboard.blade.php');
  assert.doesNotMatch(dashboard, /dashboard-workload-period/);
  assert.doesNotMatch(source('public/css/v26.css'), /dashboard-workload-period/);
  assert.match(dashboard, /Selected period:/);
});

test('shared navbar filters provide a close control and bounded positioning', () => {
  assert.match(source('resources/views/components/ui/filter-card.blade.php'), /data-filter-close/);
  const runtime = source('public/js/pages/filter-toggle.js');
  assert.match(runtime, /window\.innerWidth - width - 12/);
  assert.match(runtime, /window\.innerHeight - top - 12/);
  assert.match(runtime, /body\.inert = !expanded/);
});

test('Documents remains excluded from V26 and keeps its workspace options', () => {
  const view = source('resources/views/documents/_folder-browser.blade.php');
  assert.match(view, /<details class="explorer-view-menu" data-view-menu>/);
  assert.equal((view.match(/aria-label="View options"/g) || []).length, 1);
  assert.doesNotMatch(view, /data-document-options|document-navbar-options/);
  const runtime = source('public/js/pages/document-filter.js');
  assert.doesNotMatch(runtime, /initNavbarOptions|__uimWorkspace|__uimFilterForm/);
  const css = source('public/css/ui.css').split('/* V26 portal chrome.')[1];
  assert.doesNotMatch(css, /folder-workspace|document-navbar-options|docGrid__/);
  for (const line of css.split('\n').filter(line => line.includes('body .layout'))) {
    assert.match(line, /html\[data-uim-shell=portal\](?:\.sidebar-collapsed)? body \.layout/);
  }
});

test('member position filtering is in the navbar form, not a below-title quick-filter row', () => {
  const view = source('resources/views/admin/members.blade.php');
  assert.doesNotMatch(view, /class="member-quick-filters"/);
  assert.match(view, /<select[^>]*name="position"/);
});

test('administrator scope editing uses the existing accessible modal and protected update form', () => {
  const view = source('resources/views/admin/administrators.blade.php');
  assert.match(view, /data-open-modal="adminScopeModal-/);
  assert.match(view, /<x-modal id="adminScopeModal-/);
  assert.match(view, /route\('admin\.administrators\.scope\.update', \$administrator\)/);
  assert.match(view, /@method\('PUT'\)/);
  assert.match(view, /<x-actor-password :required="false" \/>/);
});

test('notifications use content tabs and do not declare unrelated filters', () => {
  const view = source('resources/views/notifications/index.blade.php');
  assert.match(view, /'all'.*'unread'.*'read'/);
  assert.doesNotMatch(view, /data-topbar-control|<x-ui\.filter-card/);
});

test('V26 stylesheet loads after legacy inline rules, is cache-versioned and excludes Documents', () => {
  const layout = source('resources/views/layouts/base.blade.php');
  assert.match(layout, /<\/style>\s*@unless\(request\(\)->routeIs\('member\.documents\*', 'member\.folders\*', 'admin\.documents\*', 'admin\.folders\*'\)\)\s*<link[^>]*css\/v26\.css/);
  assert.match(layout, /filemtime\(public_path\('css\/v26\.css'\)\)/);
  const css = source('public/css/v26.css');
  assert.doesNotMatch(css, /folder-workspace|docGrid__|document-navbar-options/);
  for (const line of css.split('\n').filter(line => line.includes('body .layout'))) {
    assert.match(line, /html\[data-uim-shell=portal\](?:\.sidebar-collapsed)? body \.layout/);
  }
});

test('V26 KPI and tabs enforce connected grids and section-colored active tabs', () => {
  const css = source('public/css/v26.css');
  assert.match(css, /grid-auto-flow:row/);
  assert.match(css, /grid-template-columns:repeat\(var\(--v26-kpi-columns\),minmax\(0,1fr\)\)/);
  assert.match(css, /box-shadow:inset 0 3px var\(--v26-tab-accent\)/);
  assert.match(css, /data-editor-tab=guest-cads/);
  assert.match(css, /\.stat-card-icon\{display:grid/);
});

test('member table uses the shared assignment component for separate committee and role columns', () => {
  const view = source('resources/views/admin/members.blade.php');
  assert.match(view, /part="committees"/);
  assert.match(view, /part="roles"/);
  assert.match(source('resources/views/components/member-assignment-list.blade.php'), /assignments->skip\(3\)/);
});

test('mobile committee details reuse the authorized edit route and shared modal', () => {
  const view = source('resources/views/admin/committees.blade.php');
  assert.match(view, /data-open-modal="committeeDetails-/);
  assert.match(view, /<x-modal :id="'committeeDetails-'/);
  assert.match(view, /route\('admin\.committees\.edit', \$c\['id'\]\)/);
  assert.match(view, /Needs confirmation/);
});

test('portal shell starts with a visible-on-focus skip link to the focusable main landmark', () => {
  const shell = source('resources/views/components/app-shell.blade.php');
  const skip = shell.indexOf('<a class="skip-link" href="#main">Skip to main content</a>');
  assert.ok(skip > shell.indexOf('<div class="layout') && skip < shell.indexOf('<aside class="sidebar"'), 'skip link is the first focus stop');
  assert.match(shell, /<main id="main" tabindex="-1" class="wrap/);
  const base = source('resources/views/layouts/base.blade.php');
  assert.match(base, /\.skip-link\{position:fixed;top:-64px;[^}]*min-height:44px/);
  assert.match(base, /\.skip-link:focus\{top:\.75rem/);
});
