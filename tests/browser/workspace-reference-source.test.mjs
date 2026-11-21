import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
test('reference layer is versioned after Documents and before modal styling', () => {
  const base = read('resources/views/layouts/base.blade.php');
  assert.ok(base.indexOf("asset('css/workspace-reference.css')") > base.indexOf("asset('css/documents-workspace-v2.css')"));
  assert.ok(base.indexOf("asset('css/workspace-reference.css')") < base.indexOf("asset('css/modal-reference.css')"));
  assert.match(base, /filemtime\(public_path\('css\/workspace-reference.css'\)\)/);
});
test('reference has bounded mobile grids and existing council branding only', () => {
  const css = read('public/css/workspace-reference.css');
  assert.match(css, /chs-sc-logo\.webp/);
  assert.doesNotMatch(css, /login-campus|https?:|!important/);
  assert.match(css, /pointer-events:\s*none/);
  assert.match(css, /#pending-work/);
  assert.match(css, /nth-child\(odd\):last-child/);
  assert.match(css, /max-width:\s*360px/);
  assert.match(css, /prefers-reduced-motion/);
});
test('member dashboard uses overview/attention groups and the three-cell activity anatomy', () => {
  const member = read('resources/views/member/dashboard.blade.php');
  assert.match(member, /title="Member workspace"/);
  assert.match(member, /class="v26-dashboard-overview"/);
  assert.match(member, /kicker="Attention"[^\n]*id="pending-work"/);
  assert.equal((member.match(/class="member-workspace-columns"/g) || []).length, 2);
  for (const kind of ['request', 'document']) {
    const row = member.split('\n').find(line => line.includes(`$activity->${kind}?->`) && line.includes('<li>'));
    assert.match(row, /<li><span class="dashboard-activity-dot[^>]*aria-hidden="true"><\/span><p>/);
    assert.match(row, /<\/p><time datetime=/);
  }
  assert.doesNotMatch(member, /<x-ui.card title="Quick actions">\s*<x-ui.toolbar label="Quick actions">\s*<button[^>]+data-open-modal="uploadModal"/);
});
test('member dashboard omits redundant identity strip and shortcut buttons', () => {
  const member = read('resources/views/member/dashboard.blade.php');
  assert.doesNotMatch(member, /data-dashboard-identity|Profile settings|Edit profile|member-workspace-actions|label="Quick actions"/);
  assert.match(member, /Waiting for committee assignment/);
  assert.match(member, /data-open-modal="uploadModal"/); // Keep the contextual empty-state upload action.
});
test('dashboard watermark is a large complete seal rather than a cropped strip', () => {
  const css = read('public/css/workspace-reference.css');
  const mark = css.match(/\.layout>\.main::before\s*\{([^}]+)\}/)?.[1];
  assert.ok(mark);
  assert.match(mark, /aspect-ratio:\s*1/);
  assert.match(mark, /460px/);
  assert.doesNotMatch(mark, /height:\s*220px/);
  assert.match(mark, /position:\s*fixed/);
});
test('theme and unboxed desktop headers belong to the shared shell, not dashboard routes', () => {
  const css = read('public/css/workspace-reference.css');
  assert.match(css, /html:is\(\[data-uim-shell=portal\],\[data-uim-shell=workspace\]\) body \.layout>\.main::before/);
  assert.doesNotMatch(css, /:is\(\.admin-dashboard,\.member-dashboard\)::before/);
  assert.match(css, /\.layout \.page-head\.page-head-editorial\s*\{[^}]*background:transparent;[^}]*border:0/s);
  assert.match(css, /\.folder-workspace \.folder-main\)\s*\{\s*background:transparent/);
});
test('results panel content spans both toolbar columns', () => {
  const css = read('public/css/workspace-reference.css');
  // A relative selector inside :is() is dropped by the forgiving list, which
  // left the list in the toolbar's auto column (large right-hand rail).
  assert.doesNotMatch(css, /:is\([^)]*>\*/);
  assert.match(css, /\.results-panel>\*,[\s\S]*?\.results-panel :is\(\.request-results[^\n]*>\*,[\s\S]*?\.results-panel>:is\(\.ui-card,\.ui-table-card\)>\*\s*\{\s*grid-column:1\/-1/);
  assert.match(css, /\.member-directory[^}]*grid-template-columns:minmax\(0,1fr\)/);
  assert.match(css, /\.admin-identity-action\s*\{[^}]*min-height:44px/);
});

test('branding isolates the whole shell without trapping page dialogs beneath navigation', () => {
  const css = read('public/css/workspace-reference.css');
  assert.match(css, /body \.layout\s*\{\s*isolation:isolate/);
  const main = css.match(/body \.layout>\.main\s*\{([^}]+)\}/)?.[1];
  assert.ok(main);
  assert.doesNotMatch(main, /isolation:isolate|z-index|transform|filter:/);
});
