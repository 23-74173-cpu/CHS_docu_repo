// Source-only guard for Batch A1 committee-request workspace pages (detail).
// Verifies routes, controllers, views and responsive markup without a database.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { Script } from 'node:vm';

const read = (path) => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('member GET show route is registered inside member prefix', () => {
  const routes = read('routes/web.php');
  assert.match(routes, /Route::get\('\/committee-requests\/\{committeeRequest\}', \[MemberCommitteeRequestController::class, 'show'\]\)/);
  assert.match(routes, /name\('committee-requests\.show'\)/);
});

test('admin GET show route is registered inside admin prefix', () => {
  const routes = read('routes/web.php');
  assert.match(routes, /Route::get\('\/committee-requests\/\{committeeRequest\}', \[AdminCommitteeRequestController::class, 'show'\]\)/);
  assert.match(routes, /name\('committee-requests\.show'\)/);
});

test('member show method authorizes view and returns workspace view', () => {
  const controller = read('app/Http/Controllers/Member/CommitteeRequestController.php');
  assert.match(controller, /public function show\(CommitteeRequest \$committeeRequest\): View/);
  assert.match(controller, /\$this->authorize\('view', \$committeeRequest\)/);
  assert.match(controller, /view\('member\.committee-requests\.show'/);
  assert.match(controller, /eligibleAssigneesByCommittee/);
  assert.match(controller, /eligibleCommitteeMemberReviewersByCommittee/);
  assert.match(controller, /eligibleApproversByCommittee/);
});

test('admin show method authorizes view and returns workspace view', () => {
  const controller = read('app/Http/Controllers/Admin/CommitteeRequestController.php');
  assert.match(controller, /public function show\(CommitteeRequest \$committeeRequest\): View/);
  assert.match(controller, /\$this->authorize\('view', \$committeeRequest\)/);
  assert.match(controller, /view\('admin\.committee-requests\.show'/);
  assert.match(controller, /eligibleAssigneesByCommittee/);
  assert.match(controller, /eligibleCommitteeMemberReviewersByCommittee/);
  assert.match(controller, /eligibleApproversByCommittee/);
});

test('member and admin workspace views exist', () => {
  assert.ok(readFileSync(new URL('../../resources/views/member/committee-requests/show.blade.php', import.meta.url)));
  assert.ok(readFileSync(new URL('../../resources/views/admin/committee-requests/show.blade.php', import.meta.url)));
});

test('workspace views reuse existing actions partial and workflow options', () => {
  const member = read('resources/views/member/committee-requests/show.blade.php');
  const admin = read('resources/views/admin/committee-requests/show.blade.php');
  for (const view of [member, admin]) {
    assert.match(view, /@include\('committee-requests\._actions', \['workspaceActions' => true\]\)/);
    assert.match(view, /\$prefix = '/);
    assert.match(view, /\$modalId = '/);
  }
});

test('responsive workspace CSS exists', () => {
  const css = read('public/css/committee-request-workspace.css');
  assert.match(css, /grid-template-columns:minmax\(0,1fr\) 288px/);
  assert.match(css, /@media\(max-width:1180px\)[\s\S]*?grid-template-columns:minmax\(0,1fr\) 280px/);
  assert.doesNotMatch(css, /Backward-compatible width token/);
  assert.match(css, /@media\(max-width:1023px\)/);
  assert.match(css, /position:sticky/);
});

test('actions partial preserves all workflow actions and confirmations', () => {
  const actions = read('resources/views/committee-requests/_actions.blade.php');
  const forms = [
    'member.committee-requests.submit',
    'committee-requests.claim',
    'committee-requests.review.complete',
    'committee-requests.decide',
    'committee-requests.complete',
    'committee-requests.assignment.update',
    'committee-requests.deadline.update',
    'committee-requests.comments.store',
    'admin.committee-requests.approval-assignee.update',
    'admin.committee-requests.override',
    'committee-requests.remarks.update',
  ];
  for (const form of forms) {
    assert.ok(actions.includes(form), `missing workflow form route suffix: ${form}`);
  }
  for (const attr of [
    'data-confirm-title',
    'data-confirm-message',
    'data-confirm-action',
    'data-confirm-review',
  ]) {
    assert.ok(actions.includes(attr), `missing confirmation attribute: ${attr}`);
  }
});

test('detail views have compact horizontal stepper at top of workspace body', () => {
  const member = read('resources/views/member/committee-requests/show.blade.php');
  const admin = read('resources/views/admin/committee-requests/show.blade.php');
  for (const view of [member, admin]) {
    // cr-workflow-section appears first in cr-workspace-body (before cr-overview)
    const bodyStart = view.indexOf('<div class="cr-workspace-body">');
    const stepperIdx = view.indexOf('cr-workflow-section');
    const overviewIdx = view.indexOf('cr-overview');
    assert.ok(bodyStart !== -1, 'cr-workspace-body not found');
    assert.ok(stepperIdx > bodyStart, 'cr-workflow-section should be inside cr-workspace-body');
    assert.ok(overviewIdx > stepperIdx, 'cr-workflow-section should appear before cr-overview');
    // Compact stepper CSS; tablet widths remain vertical to avoid four-step compression.
    assert.match(view, /cr-stepper/);
  }
});

test('detail views have request-overview-groups grid cards', () => {
  const member = read('resources/views/member/committee-requests/show.blade.php');
  const admin = read('resources/views/admin/committee-requests/show.blade.php');
  for (const view of [member, admin]) {
    assert.match(view, /request-overview-groups/);
    assert.match(view, /<section><h4><x-icon name="members" \/>Requester and contact<\/h4><dl class="cr-info-grid">/);
    assert.match(view, /<section><h4><x-icon name="calendar" \/>Submission and deadline<\/h4><dl class="cr-info-grid">/);
    assert.match(view, /<section><h4><x-icon name="committees" \/>Committee and responsible officers<\/h4><dl class="cr-info-grid">/);
    assert.match(view, /<section><h4><x-icon name="layers" \/>Decision and completion<\/h4><dl class="cr-info-grid">/);
  }
});

test('detail views include back navigation in page-header actions slot', () => {
  const member = read('resources/views/member/committee-requests/show.blade.php');
  const admin = read('resources/views/admin/committee-requests/show.blade.php');
  for (const view of [member, admin]) {
    assert.match(view, /x-slot:actions>/);
    assert.match(view, /Committee requests/);
    assert.match(view, /chevron-left/);
  }
});

test('sidebar cards keep next-step guidance, officer and safety without repeated status copy', () => {
  const member = read('resources/views/member/committee-requests/show.blade.php');
  const admin = read('resources/views/admin/committee-requests/show.blade.php');
  for (const view of [member, admin]) {
    assert.match(view, /cr-next-step/);
    assert.match(view, /class="ad-desc">\{\{ \$workflowNextAction \}\}/);
    assert.doesNotMatch(view, /class="(?:side-status cr-sidebar-status|cr-sidebar-stage|cr-a-await)"/);
    assert.match(view, /cr-sidebar-officer/);
    assert.match(view, /cr-sidebar-safety/);
    assert.match(view, /cr-keep/);
  }
});

test('next-step sizing stays scoped, compact, readable and content-sized', () => {
  const css = read('public/css/committee-request-workspace.css');
  assert.match(css, /\.cr-next-step\s*\{\s*display:grid; gap:8px; padding:18px/);
  assert.match(css, /\.cr-next-step \.side-title\s*\{\s*margin:0; font-size:16px/);
  assert.match(css, /\.cr-next-step \.cr-a-action-detail\s*\{\s*margin:0; padding:10px 12px/);
  assert.match(css, /\.cr-next-step \.cr-actions \{ margin:0/);
  assert.match(css, /\.cr-next-step \.request-workflow-form\s*\{\s*gap:8px; padding:10px/);
  assert.match(css, /height:80px; min-height:80px; resize:vertical/);
  assert.match(css, /min-height:44px; padding:8px 10px; font-size:13px/);
  assert.match(css, /\.cr-a-action-detail \.btn \.icon \{ transform:rotate\(45deg\)/);
  assert.doesNotMatch(css, /overflow(?:-y)?:\s*(?:auto|scroll)/);
  for (const portal of ['member', 'admin']) {
    const view = read(`resources/views/${portal}/committee-requests/show.blade.php`);
    assert.match(view, /<span>View workflow guidance<\/span><x-icon name="arrow-up" \/>/);
    assert.equal(view.split('{{ $workflowNextAction }}').length - 1, 1);
  }
  const actions = read('resources/views/committee-requests/_actions.blade.php');
  assert.match(actions, /@if\(!\(\$workspaceActions \?\? false\) && !\$canSubmitForReview/);
  assert.match(actions, /@if\(\$canClarify\)[\s\S]*?name="kind" value="clarification"[\s\S]*?maxlength="5000" required/);
});

test('no duplicate "Review actions" heading in workspace body', () => {
  const member = read('resources/views/member/committee-requests/show.blade.php');
  const admin = read('resources/views/admin/committee-requests/show.blade.php');
  for (const view of [member, admin]) {
    // The old outer wrapper duplicated the "Review actions" heading. It must be
    // gone; the single heading now lives inside the shared _actions partial.
    assert.ok(!view.includes('cr-actions-heading'), 'outer duplicate actions heading should be removed');
    const includes = view.split("@include('committee-requests._actions',").length - 1;
    assert.equal(includes, 1, 'actions partial must be included exactly once');
  }
});

test('both portals keep the Option A card order and actions only inside the next-step sidebar card', () => {
  for (const portal of ['member', 'admin']) {
    const view = read(`resources/views/${portal}/committee-requests/show.blade.php`);
    const order = ['cr-workspace-body', 'cr-progress-heading', 'cr-overview-heading', 'id="a-details"', 'id="a-files"', 'id="a-comments"', 'id="a-history"', '<aside class="cr-workspace-sidebar"', "@include('committee-requests._actions',", 'Responsible officers</h3>', 'More actions</h3>'];
    let last = -1;
    for (const marker of order) {
      const next = view.indexOf(marker, last + 1);
      assert.ok(next > last, `${portal}: missing/out-of-order ${marker}`);
      last = next;
    }
    assert.match(view, /class="cr-page-shell"/);
    assert.match(view, /class="cr-kicker" aria-label="Breadcrumb"/);
    assert.match(view, /class="cr-header-layout"/);
    assert.match(view, /<div class="request-overview-groups">/);
    assert.doesNotMatch(view, /<\/?request-overview-groups>/);
    assert.match(view, /<label for="\{\{ \$modalId \}\}-comment-body">Add a comment/);
    assert.match(view, /@can\('requestClarification', \$req\)[\s\S]*?-clarification'\)\?\.focus\(\)/);
    assert.doesNotMatch(view, /\.value='Clarification requested/);
  }
});

test('Option A CSS restores cards, timeline, composer, single-column sidebar forms and mobile cascade', () => {
  const css = read('public/css/committee-request-workspace.css');
  assert.match(css, /max-width:1340px; margin-inline:auto/);
  assert.match(css, /border-radius:15px; padding:22px 24px/);
  assert.doesNotMatch(css, /\.cr-overview\s*\{[^}]*display:none/);
  assert.doesNotMatch(css, /\.cr-workflow-section\s*\{[^}]*background:transparent/);
  assert.match(css, /\.cr-a-step\s*\{\s*display:block; border-left:0; border-top:4px/);
  for (const state of ['done', 'current', 'declined']) assert.ok(css.includes(`:is(.${state},.is-${state})`));
  assert.match(css, /\.cr-a-activity-list\s*\{\s*list-style:none/);
  assert.match(css, /\.cr-a-comment-form \.form-actions\s*\{\s*display:flex; justify-content:flex-end/);
  assert.match(css, /\.cr-workspace-sidebar \.cr-action-grid\s*\{\s*display:grid; grid-template-columns:minmax\(0,1fr\)/);
  assert.ok(css.indexOf('@media(max-width:1023px)') > css.indexOf('@media(max-width:1180px)'));
  assert.match(css, /\.cr-a-activity-item \.act-time \{ width:100%; padding-left:39px/);
  const actions = read('resources/views/committee-requests/_actions.blade.php');
  assert.match(actions, /\(\$workspaceActions \?\? false\) \? 'Workflow actions' : 'Review actions'/);
  assert.match(actions, /@unless\(\$workspaceActions \?\? false\)\s*@can\('comment'/);
});

test('both detail views retain syntactically valid inline navigation handlers', () => {
  for (const portal of ['member', 'admin']) {
    const view = read(`resources/views/${portal}/committee-requests/show.blade.php`);
    const handlers = [...view.matchAll(/onclick="([^"]+)"/g)];
    assert.ok(handlers.length > 0);
    for (const [, handler] of handlers) {
      // Blade supplies an integer-based modal id; parse only, never execute a handler.
      new Script(handler.replace(/\{\{\s*\$modalId\s*\}\}/g, 'committee-request-test-1'));
    }
  }
});
