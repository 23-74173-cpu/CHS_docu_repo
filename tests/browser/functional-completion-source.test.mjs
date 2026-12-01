// Source-only guards for the remaining functional-completion corrections.
// No Laravel boot, database, browser, mail, or network.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const read = (file) => readFileSync(new URL(`../../${file}`, import.meta.url), 'utf8');

test('approval-stage assignment cannot clear the recorded reviewer and the route uses the assignment policy', () => {
  const service = read('app/Services/CommitteeRequests.php');
  const member = read('app/Http/Controllers/Member/CommitteeRequestController.php');
  const admin = read('app/Http/Controllers/Admin/CommitteeRequestController.php');
  const actions = read('resources/views/committee-requests/_actions.blade.php');

  assert.match(service, /STAGE_APPROVAL\), 409/);
  assert.match(service, /STAGE_REVIEW\) && \$assigneeId === null/);
  assert.match(member, /authorize\('assignReviewer', \$committeeRequest\)/);
  assert.match(admin, /authorize\('assignReviewer', \$committeeRequest\)/);
  assert.match(actions, /\$canAssignReviewer && !\$req->isInStage/);
});

test('clarification and comment bodies are rendered in both activity histories', () => {
  for (const file of [
    'resources/views/member/committee-requests/show.blade.php',
    'resources/views/admin/committee-requests/show.blade.php',
  ]) {
    const view = read(file);
    assert.match(view, /act-discussion-body/);
    assert.match(view, /ACTION_COMMENT_ADDED/);
    assert.match(view, /ACTION_CLARIFICATION_REQUESTED/);
    assert.match(view, /\$activity->meta\['body'\]/);
  }
});

test('CADS remarks authority is committee-scoped and available to member secretariat', () => {
  const user = read('app/Models/User.php');
  const policy = read('app/Policies/CommitteeRequestPolicy.php');
  const actions = read('resources/views/committee-requests/_actions.blade.php');

  assert.match(user, /function isSecretariatFor\(string \$committeeKey\)/);
  assert.match(user, /committee_key === \$committeeKey/);
  assert.match(policy, /isSecretariatFor\('cads'\)/);
  assert.doesNotMatch(policy, /canBypassCommitteeScope\(\) \|\| \$user->isSecretariat\(\)/);
  assert.doesNotMatch(actions, /\$prefix === 'admin' && auth\(\)->user\(\)->can\('updateRemarks'/);
});

test('member provisioning is atomic and removes a staged photo when the transaction fails', () => {
  const controller = read('app/Http/Controllers/Admin/MemberAccountController.php');
  assert.match(controller, /DB::transaction\(function \(\) use \(\$data, \$assignments, \$request, \$storedPhoto\)/);
  assert.match(controller, /Storage::disk\('public'\)->delete\(\$storedPhoto\)/);
  assert.match(controller, /'photo_path' => \$storedPhoto !== null/);
});

test('new anonymous intake is closed by default before any write', () => {
  const config = read('config/guest_forms.php');
  const controller = read('app/Http/Controllers/GoogleFormImportController.php');
  const env = read('.env.example');
  const test = read('tests/Feature/GuestImportTest.php');

  assert.match(config, /'accept_new_intake' => \(bool\) env\('GUEST_FORMS_ACCEPT_NEW_INTAKE', false\)/);
  assert.match(controller, /config\('guest_forms\.accept_new_intake', false\)/);
  assert.match(controller, /response\(\)->json\([\s\S]*\], 410\)/);
  assert.match(env, /GUEST_FORMS_ACCEPT_NEW_INTAKE=false/);
  assert.match(test, /guest_forms\.accept_new_intake' => true/);
  assert.match(test, /test_new_anonymous_intake_is_closed_by_default_before_any_write/);
});

test('legacy guest delivery is retired for new grants only, preserving existing obligations', () => {
  const config = read('config/guest_forms.php');
  const deliveries = read('app/Services/GuestDeliveries.php');
  const test = read('tests/Feature/GuestDeliveryTest.php');

  assert.match(config, /'legacy_delivery_enabled' => \(bool\) env\('GUEST_FORMS_LEGACY_DELIVERY_ENABLED', true\)/);
  assert.match(deliveries, /private function assertLegacyDeliveryEnabled/);
  assert.match(deliveries, /\$this->assertLegacyDeliveryEnabled\(\);\s*\n\s*return DB::transaction/);
  assert.match(deliveries, /Guest delivery is retired\. Use the authenticated member workflow\./);
  assert.match(test, /test_retired_legacy_delivery_refuses_new_grants_without_touching_existing_ones/);
});

test('personal folder ZIP includes the owner placement set', () => {
  const controller = read('app/Http/Controllers/FolderController.php');
  assert.match(controller, /\$folder->isPersonal\(\) && \(int\) \$folder->owner_id === \(int\) \$request->user\(\)->id/);
  assert.match(controller, /FolderService::personalDocuments\(\$request->user\(\), \$folder, true\)/);
  assert.match(controller, /->unique\('id'\)/);
});

test('CMS navigation, council logo and footer note reach the public landing page', () => {
  const landing = read('resources/views/uim-alternative.blade.php');
  assert.match(landing, /\$navItems = collect\(\$published\['navigation'\]/);
  assert.match(landing, /\$councilLogo = \$safePublicUrl\(\$publishedCouncil\['logo'\]/);
  assert.match(landing, /:src="\$councilLogo"/);
  assert.match(landing, /id="footerNote"/);
  assert.match(landing, /c\.welcome/);
  assert.match(landing, /c\.title/);
  assert.match(landing, /DATA\.footer\.note/);
  assert.match(landing, /preg_match\('#\^https\?:\/\//);
});

test('sort controls expose explicit directions and do not depend on re-selecting a selected option', () => {
  for (const file of [
    'resources/views/requests/_results.blade.php',
    'resources/views/committee-requests/_results.blade.php',
  ]) {
    const view = read(file);
    assert.match(view, /Subject · A–Z/);
    assert.match(view, /Subject · Z–A/);
    assert.match(view, /Date · newest first/);
    assert.match(view, /Date · oldest first/);
    assert.match(view, /'sort' => 'subject', 'dir' => 'asc'/);
  }
});

test('async filters follow hidden query state, reject stale responses, and tear down with the region', () => {
  const filter = read('public/js/pages/async-filter.js');
  assert.match(filter, /control\.type === 'hidden' && \(control\.name\.charAt\(0\) === '_' \|\| control\.hasAttribute\('data-preserve'\)\)/);
  assert.match(filter, /if \(!form\.isConnected \|\| !region\.isConnected \|\| !document\.contains\(region\)\) return;/);
  assert.match(filter, /region: function \(\) \{ return region; \}/);
  assert.match(filter, /scope\.contains\(region\)/);

  const header = read('public/js/pages/header-search.js');
  assert.match(header, /uim:results-updated/);
  assert.match(header, /input\.value = peerInput\.value/);
});

test('portal history navigation protects dirty forms', () => {
  const nav = read('public/js/portal-nav.js');
  assert.match(nav, /var lastUrl = window\.location\.href/);
  assert.match(nav, /if \(dirtyForm\(\)\) \{[\s\S]*confirmDiscard\(\{ href: target \}\)/);
  assert.match(nav, /lastUrl = normalizedUrl\(window\.location\.href\)/);
});

test('analytics tab changes update the date filter and preset links', () => {
  const tabs = read('public/js/pages/editor-tabs.js');
  const analytics = read('resources/views/admin/analytics.blade.php');
  assert.match(tabs, /input\[name="tab"\]/);
  assert.match(tabs, /a\[data-tab-sync\]/);
  assert.match(analytics, /data-tab-sync/);
});

test('committee structural edits mark the external owning form dirty', () => {
  const rows = read('public/js/pages/committee-rows.js');
  assert.match(rows, /grid\.querySelector\('\[form\]'\)/);
  assert.match(rows, /document\.getElementById\(formId\)/);
});

test('search exposes continuation links and no longer hides folder matches', () => {
  const search = read('app/Services/UnifiedSearch.php');
  const view = read('resources/views/member/search.blade.php');
  assert.match(search, /'View all matching documents'/);
  assert.match(search, /'View all matching document requests'/);
  assert.match(search, /'View all matching committee requests'/);
  assert.match(search, /'more' => \$more/);
  assert.doesNotMatch(search, /\$visible->take\(8\)/);
  assert.match(view, /\$group\['more'\]/);
});

test('mail delivery has a finite SMTP timeout and pauses instead of consuming disabled jobs', () => {
  const mail = read('config/mail.php');
  const job = read('app/Jobs/SendMemberEmail.php');
  const notifications = read('config/email-notifications.php');
  assert.match(mail, /'timeout' => \(float\) env\('MAIL_TIMEOUT', 10\)/);
  assert.match(job, /\$this->release\(now\(\)->addMinutes/);
  assert.match(job, /non-production environments must use the array or log mailer/);
  assert.match(notifications, /disabled_retry_minutes/);
});

test('document offer persists recipient email intents inside the owning transaction', () => {
  const requests = read('app/Services/DocumentRequests.php');
  assert.match(requests, /self::queueCommitteeEmails\(\$request->to_committee_key, \$notification\);/);
  assert.match(requests, /inApp: true,\s*email: false/);
  assert.match(requests, /private static function queueCommitteeEmails/);
});

test('UAT fixtures provide exact committee members, authorities, and clear retained expiry', () => {
  const seeder = read('database/seeders/UatTestSeeder.php');
  assert.match(seeder, /'cfim_reviewer'.*'position' => 'Member'/);
  assert.match(seeder, /'chear_reviewer'.*'position' => 'Member'/);
  assert.match(seeder, /'cads_reviewer'.*'position' => 'Member'/);
  assert.match(seeder, /'expires_at' => null/);
  assert.match(seeder, /'stage' => CommitteeWorkflowAuthority::STAGE_REVIEW/);
  assert.match(seeder, /'stage' => CommitteeWorkflowAuthority::STAGE_APPROVAL/);

  const authorities = read('app/Services/CommitteeWorkflowAuthorities.php');
  assert.match(authorities, /function hasEligibleCommitteeMember/);
  const requests = read('app/Services/CommitteeRequests.php');
  assert.match(requests, /no active Committee Member available to review/);
});

test('portal progress completes and standalone errors can go back', () => {
  const ui = read('public/js/ui.js');
  const errors = read('resources/views/errors/layout.blade.php');
  const landing = read('resources/views/uim-alternative.blade.php');
  assert.match(ui, /uim:results-updated', progressHide/);
  assert.match(errors, /data-history-back/);
  assert.match(errors, /window\.history\.back\(\)/);
  assert.doesNotMatch(landing, /refreshScroll\(\)/);
});
