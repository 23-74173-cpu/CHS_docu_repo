// Text-only contracts; no application, database, credentials or browser bootstrap.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('overview is authorized, compact, escaped and contains no workflow forms or private metadata', () => {
  const view = read('resources/views/committee-requests/_overview.blade.php');
  const component = read('resources/views/components/request/overview.blade.php');
  assert.match(view, /^@can\('view', \$req\)/);
  assert.match(view, /<x-request\.overview/);
  for (const label of ['Requester', 'Submitted', 'View full details', 'Close']) assert.ok(component.includes(label));
  assert.match(component, /x-ui\.status-badge/);
  for (const label of ['Committee', 'Request type', 'Workflow']) assert.ok(view.includes(label));
  assert.match(view, /Str::limit\(\$overviewSummary, 240\)/);
  assert.match(view, /route\(\$prefix\.'\.committee-requests.show', \$req\)/);
  assert.doesNotMatch(component, /<form|data-doc-tab|data-request-viewer|_actions|_files|activities|requester_email|secretariat_remarks|\{!!/);
});

test('cards and active entry points mount overview; full-details links never act as modal triggers', () => {
  const card = read('resources/views/committee-requests/_card.blade.php');
  assert.match(card, /@can\('view', \$req\)<button[^>]*data-open-modal="\{\{ \$modalId \}\}"/);
  const link = card.match(/<a[^>]*class="[^"]*request-card-detail[^>]*>/)?.[0];
  assert.ok(link?.includes('href="{{ $showUrl }}"'));
  assert.ok(!link.includes('data-open-modal'));
  for (const path of ['resources/views/committee-requests/_card.blade.php', 'resources/views/committee-requests/_results.blade.php', 'resources/views/member/dashboard.blade.php']) {
    assert.ok(read(path).includes("@include('committee-requests._overview'"));
    assert.ok(!read(path).includes("@include('committee-requests._details'"));
  }
  const js = read('public/js/pages/request-overview.js');
  assert.match(js, /event.defaultPrevented/);
  assert.match(js, /event.target.closest\(interactiveTarget\)/);
  assert.match(js, /trigger,/);
});

test('edit routes remain authenticated and separate from submission', () => {
  const routes = read('routes/web.php');
  // The established member group uses chained arrows, not a second new auth boundary.
  assert.ok(routes.includes("Route::middleware(['auth', 'active.session'])->prefix('member')->name('member.')"));
  for (const name of ['committee-requests.edit', 'committee-requests.draft.update']) assert.ok(routes.includes(`name('${name}')`));
  const controller = read('app/Http/Controllers/Member/CommitteeRequestController.php');
  const edit = controller.slice(controller.indexOf('public function edit('), controller.indexOf('public function submitForReview('));
  assert.match(edit, /findVisible\(\$request, \$committeeRequest\)/);
  assert.match(edit, /authorize\('editDraft', \$draft\)/);
  assert.match(edit, /UpdateCommitteeRequestDraft \$request/);
  assert.match(edit, /CommitteeRequests::updateDraft/);
  assert.doesNotMatch(edit, /submitForReview\(/);
  assert.match(edit, /catch \(ConflictHttpException \$exception\)/);
  assert.match(edit, /redirect\(\)->route\('member\.committee-requests\.edit'/);
  assert.match(edit, /withErrors\(\['draft_revision'/);
  const form = read('resources/views/committee-requests/edit.blade.php');
  assert.match(form, /@extends\(\$prefix === 'admin' \? 'layouts\.admin' : 'layouts\.member'\)/);
});

test('locked draft save reauthorizes, validates revision and writes same-transaction activity without storage effects', () => {
  const service = read('app/Services/CommitteeRequests.php');
  const save = service.slice(service.indexOf('public static function updateDraft('), service.indexOf('public static function linkDocumentFulfillment('));
  assert.match(save, /\$draft->getConnection\(\)->transaction/);
  assert.match(save, /setConnection\(\$draft->getConnectionName\(\)\)/);
  assert.match(save, /\$draft->newQuery\(\)->lockForUpdate\(\)->findOrFail/);
  assert.match(save, /Gate::forUser\(\$actor\)->authorize\('editDraft', \$locked\)/);
  assert.match(save, /\$locked->activities\(\)->create/);
  assert.match(save, /ACTION_DRAFT_UPDATED/);
  assert.match(save, /changed_fields.*=== \[\]/);
  assert.doesNotMatch(save, /Storage::|notify|workflow_stage' => \$|status' =>/);
  assert.match(service, /hash_equals\(self::draftRevision\(\$draft\), \$data\['draft_revision'\]\)/);
  const request = read('app/Http/Requests/CommitteeRequest/UpdateCommitteeRequestDraft.php');
  assert.match(request, /can\('editDraft', \$this->draft\(\)\)/);
  assert.match(request, /StoreCommitteeRequest::originalFieldRules/);
  assert.match(request, /'payload', 'attachment', 'attachments', 'consent'/);
});

test('My Requests and both workspaces gate edit/cancel and expose no permanent-delete route or control', () => {
  const actions = read('resources/views/committee-requests/_management-actions.blade.php');
  assert.match(actions, /@can\('editDraft', \$req\)/);
  assert.match(actions, /@can\('cancel', \$req\)/);
  assert.match(actions, /committee-requests.decide/);
  assert.match(actions, /name="status" value="cancelled"/);
  assert.match(actions, /attachments and activity history are retained/);
  assert.doesNotMatch(actions, /@method\('DELETE'\)|committee-requests.destroy/);
  for (const path of ['resources/views/member/my-requests.blade.php', 'resources/views/member/committee-requests/show.blade.php', 'resources/views/admin/committee-requests/show.blade.php']) {
    assert.ok(read(path).includes("@include('committee-requests._management-actions'"));
  }
  assert.doesNotMatch(read('routes/web.php'), /Route::delete\('\/committee-requests/);
  const form = read('resources/views/committee-requests/edit.blade.php');
  assert.match(form, /@method\('PUT'\)/);
  assert.match(form, /name="draft_revision"/);
  assert.doesNotMatch(form, /type="file"|name="consent"|name="committee_key"/);
});

test('admin fulfillment link targets a registered admin route with the same policy and no extra permission', () => {
  const routes = read('routes/web.php');
  const admin = read('resources/views/admin/committee-requests/show.blade.php');
  const member = read('resources/views/member/committee-requests/show.blade.php');
  assert.ok(admin.includes("route('admin.committee-requests.fulfillment', $req)"));
  assert.ok(!admin.includes("route('member.committee-requests.fulfillment'"));
  assert.ok(member.includes("route('member.committee-requests.fulfillment', $req)"));
  assert.ok(!member.includes("route('admin.committee-requests.fulfillment'"));
  assert.match(routes, /Route::post\('\/committee-requests\/\{committeeRequest\}\/fulfillment', \[AdminCommitteeRequestController::class, 'linkFulfillment'\]\)/);
  assert.match(routes, /Route::post\('\/committee-requests\/\{committeeRequest\}\/fulfillment', \[MemberCommitteeRequestController::class, 'linkFulfillment'\]\)/);
  const controller = read('app/Http/Controllers/Admin/CommitteeRequestController.php');
  const method = controller.slice(controller.indexOf('public function linkFulfillment('), controller.indexOf('public function download('));
  assert.match(method, /LinkDocumentFulfillment \$request, CommitteeRequest \$committeeRequest/);
  assert.match(method, /authorize\('linkFulfillment', \$committeeRequest\)/);
  assert.match(method, /CommitteeRequests::linkDocumentFulfillment/);
  assert.doesNotMatch(method, /withoutMiddleware|Gate::before|isMember\(\)/);
  assert.match(read('app/Policies/CommitteeRequestPolicy.php'), /public function linkFulfillment\(User \$user, CommitteeRequest \$request\): bool/);
});

test('admin and member portal navigation stay on their own route prefix', () => {
  const routes = read('routes/web.php');
  const adminRoutes = routes.slice(routes.indexOf("->prefix('admin')->name('admin.')"), routes.indexOf('// Browser-check hook'));
  const memberRoutes = routes.slice(routes.indexOf("->prefix('member')->name('member.')"), routes.indexOf('// Administrator portal.'));
  for (const name of ['committee-requests.edit', 'committee-requests.draft.update']) {
    assert.ok(adminRoutes.includes(`name('${name}')`), `admin route ${name}`);
    assert.ok(memberRoutes.includes(`name('${name}')`), `member route ${name}`);
  }
  const actions = read('resources/views/committee-requests/_management-actions.blade.php');
  assert.match(actions, /route\(\$prefix\.'\.committee-requests\.edit'/);
  assert.match(actions, /route\(\$prefix\.'\.committee-requests\.decide'/);
  assert.doesNotMatch(actions, /route\('member\.|route\('admin\./);

  const form = read('resources/views/committee-requests/edit.blade.php');
  assert.match(form, /@extends\(\$prefix === 'admin' \? 'layouts\.admin' : 'layouts\.member'\)/);
  assert.match(form, /route\(\$prefix\.'\.committee-requests\.draft\.update'/);
  assert.match(form, /route\(\$prefix\.'\.committee-requests\.show'/);
  assert.doesNotMatch(form, /route\('member\.|route\('admin\./);

  const adminController = read('app/Http/Controllers/Admin/CommitteeRequestController.php');
  const memberController = read('app/Http/Controllers/Member/CommitteeRequestController.php');
  assert.match(adminController, /view\('committee-requests\.edit', \[/);
  assert.match(adminController, /'prefix' => 'admin'/);
  assert.match(memberController, /view\('committee-requests\.edit', \[/);
  assert.match(memberController, /'prefix' => 'member'/);
  assert.match(adminController, /route\('admin\.committee-requests\.(edit|show)'/);
  assert.match(memberController, /route\('member\.committee-requests\.(edit|show)'/);
});

test('every literal route name referenced by request views is registered', () => {
  const routes = read('routes/web.php');
  const memberSlice = routes.slice(routes.indexOf("->name('member.')"), routes.indexOf('// Administrator portal.'));
  const adminSlice = routes.slice(routes.indexOf("->name('admin.')"), routes.indexOf('// Browser-check hook'));
  const registered = new Set();
  const collect = (slice, prefix) => {
    for (const match of slice.matchAll(/name\('([^']+)'\)/g)) registered.add(prefix + match[1]);
  };
  collect(memberSlice, 'member.');
  collect(adminSlice, 'admin.');
  const outside = routes.replace(memberSlice, '').replace(adminSlice, '');
  for (const match of outside.matchAll(/name\('([^']+)'\)/g)) registered.add(match[1]);
  assert.ok(registered.has('member.committee-requests.show') && registered.has('admin.committee-requests.fulfillment'));
  const views = [
    'resources/views/committee-requests/_overview.blade.php',
    'resources/views/committee-requests/_management-actions.blade.php',
    'resources/views/committee-requests/_card.blade.php',
    'resources/views/committee-requests/_results.blade.php',
    'resources/views/committee-requests/edit.blade.php',
    'resources/views/member/committee-requests/show.blade.php',
    'resources/views/admin/committee-requests/show.blade.php',
    'resources/views/member/my-requests.blade.php',
  ];
  const missing = [];
  for (const path of views) {
    const source = read(path);
    for (const match of source.matchAll(/route\('([a-z][a-z0-9_.-]+)'/g)) {
      if (!registered.has(match[1])) missing.push(`${path}: ${match[1]}`);
    }
    for (const match of source.matchAll(/route\(\$prefix\.'\.([a-z0-9_.-]+)'/g)) {
      for (const prefix of ['member', 'admin']) {
        if (!registered.has(`${prefix}.${match[1]}`)) missing.push(`${path}: ${prefix}.${match[1]}`);
      }
    }
  }
  assert.deepEqual(missing, []);
});

test('draft form request resolves both scalar and bound route models', () => {
  const request = read('app/Http/Requests/CommitteeRequest/UpdateCommitteeRequestDraft.php');
  assert.match(request, /\$route = \$this->route\('committeeRequest'\)/);
  assert.match(request, /\$route instanceof CommitteeRequest \? \(int\) \$route->getKey\(\) : \(int\) \$route/);
  assert.doesNotMatch(request, /findOrFail\(\(int\) \$this->route\('committeeRequest'\)\)/);
});
