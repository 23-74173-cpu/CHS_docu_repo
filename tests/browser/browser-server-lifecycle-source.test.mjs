// Offline guard for the browser harness server lifecycle and the uat-roles smoke-test locators.
// Process tests use a synthetic Node parent that starts a worker child, like `artisan serve`
// starting `php -S`; no Laravel, PHP server, database, browser or network is involved.
import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import { existsSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { after, test } from 'node:test';
import { processGroupAlive, REPO, startOwnedProcessGroup } from './lib/app-server.mjs';

const source = (file) => readFileSync(path.join(REPO, file), 'utf8');
const work = mkdtempSync(path.join(tmpdir(), 'uim-server-lifecycle-'));
const strays = [];
after(() => {
  for (const pid of strays) {
    try { process.kill(pid, 'SIGKILL'); } catch { /* already gone */ }
  }
  rmSync(work, { recursive: true, force: true });
});

// Parent writes its worker's pid, then on SIGTERM exits without stopping the worker.
const parentScript = path.join(work, 'parent.mjs');
writeFileSync(parentScript, `
import { spawn } from 'node:child_process';
import { writeFileSync } from 'node:fs';
const [, , pidFile, workerMode] = process.argv;
const worker = spawn(process.execPath, ['-e', workerMode === 'stubborn'
  ? "process.on('SIGTERM', () => {}); setInterval(() => {}, 1000)"
  : 'setInterval(() => {}, 1000)'], { stdio: 'ignore' });
writeFileSync(pidFile, String(worker.pid));
process.on('SIGTERM', () => process.exit(0));
setInterval(() => {}, 1000);
`);

const pidAlive = (pid) => {
  try {
    const stat = readFileSync(`/proc/${pid}/stat`, 'utf8');
    const state = stat.slice(stat.lastIndexOf(')') + 2).split(' ')[0];
    return state !== 'Z' && state !== 'X';
  } catch {
    return false;
  }
};
const waitFor = async (predicate, ms = 5000) => {
  for (const deadline = Date.now() + ms; Date.now() < deadline;) {
    if (predicate()) return true;
    await new Promise((resolve) => setTimeout(resolve, 25));
  }
  return predicate();
};
const workerPid = async (pidFile) => {
  assert.ok(await waitFor(() => existsSync(pidFile) && readFileSync(pidFile, 'utf8') !== ''), 'worker started');
  return Number(readFileSync(pidFile, 'utf8'));
};

test('control: signalling only the parent orphans its worker (the observed php -S leak)', async () => {
  const pidFile = path.join(work, 'control.pid');
  const parent = spawn(process.execPath, [parentScript, pidFile], { stdio: 'ignore' });
  const worker = await workerPid(pidFile);
  strays.push(worker);
  parent.kill('SIGTERM');
  assert.ok(await waitFor(() => !pidAlive(parent.pid)), 'parent exited');
  assert.equal(pidAlive(worker), true, 'worker survives a parent-only signal');
  process.kill(worker, 'SIGKILL');
});

test('owned process group stops parent and worker, and repeated stops are harmless', async () => {
  const pidFile = path.join(work, 'owned.pid');
  const owned = startOwnedProcessGroup(process.execPath, [parentScript, pidFile], { stdio: 'ignore' });
  const worker = await workerPid(pidFile);
  strays.push(worker);
  assert.equal(processGroupAlive(owned.pgid), true);
  assert.equal(await owned.stop({ graceMs: 3000, killMs: 2000 }), true);
  assert.equal(pidAlive(owned.child.pid), false, 'parent stopped');
  assert.equal(pidAlive(worker), false, 'worker stopped with its group');
  assert.equal(processGroupAlive(owned.pgid), false);
  // Idempotent: further stops never signal the (possibly reused) group id again.
  const signalled = [];
  const original = process.kill;
  process.kill = (...args) => { signalled.push(args); return original.apply(process, args); };
  try {
    assert.equal(await owned.stop(), true);
    assert.equal(owned.stopSync(), true);
    assert.equal(owned.alive(), false);
  } finally {
    process.kill = original;
  }
  assert.deepEqual(signalled.filter(([pid]) => pid === -owned.pgid), [], 'no signal after the group is gone');
});

test('synchronous exit-path stop and SIGKILL escalation for a worker that ignores SIGTERM', async () => {
  const pidFile = path.join(work, 'stubborn.pid');
  const owned = startOwnedProcessGroup(process.execPath, [parentScript, pidFile, 'stubborn'], { stdio: 'ignore' });
  const worker = await workerPid(pidFile);
  strays.push(worker);
  assert.equal(owned.stopSync({ graceMs: 300, killMs: 3000 }), true);
  assert.equal(pidAlive(worker), false, 'stubborn worker killed after the grace period');
  assert.equal(owned.stopSync(), true, 'second synchronous stop is a no-op');
});

test('stopping an owned group never touches unrelated processes', async () => {
  const unrelatedGroup = spawn(process.execPath, ['-e', 'setInterval(() => {}, 1000)'], { stdio: 'ignore', detached: true });
  const sameGroupAsTests = spawn(process.execPath, ['-e', 'setInterval(() => {}, 1000)'], { stdio: 'ignore' });
  strays.push(unrelatedGroup.pid, sameGroupAsTests.pid);
  const pidFile = path.join(work, 'neighbour.pid');
  const owned = startOwnedProcessGroup(process.execPath, [parentScript, pidFile], { stdio: 'ignore' });
  strays.push(await workerPid(pidFile));
  assert.notEqual(owned.pgid, process.pid);
  assert.equal(await owned.stop(), true);
  assert.equal(pidAlive(unrelatedGroup.pid), true, 'a separate process group is untouched');
  assert.equal(pidAlive(sameGroupAsTests.pid), true, "the caller's own process group is untouched");
  assert.equal(pidAlive(process.pid), true);
  unrelatedGroup.kill('SIGKILL');
  sameGroupAsTests.kill('SIGKILL');
});

test('bootApp serves through the owned group and removes storage only after stopping it', () => {
  const harness = source('tests/browser/lib/app-server.mjs');
  assert.match(harness, /server = startOwnedProcessGroup\('php', \['artisan', 'serve', '--host=127\.0\.0\.1', `--port=\$\{port\}`, '--no-reload'\]/);
  assert.match(harness, /spawn\(command, args, \{ \.\.\.options, detached: true \}\)/);
  assert.doesNotMatch(harness, /server\.kill\(|server\?\.kill\(/, 'no parent-only kill remains');
  assert.doesNotMatch(harness, /\b(pkill|killall)\b|pgrep/, 'no name-based process matching');
  assert.match(harness, /const killServer = async \(\) => \{\n\s+if \(server\) await server\.stop\(/);
  assert.match(harness, /const stop = async \(\) => \{\n\s+await killServer\(\);\n\s+scrub\(\);/);
  assert.match(harness, /process\.on\('exit', \(\) => \{\n\s+server\?\.stopSync\(\);\n\s+scrub\(\);/);
  assert.match(harness, /for \(const \[name, code\] of \[\['SIGINT', 130\], \['SIGTERM', 143\]\]\) \{\n\s+process\.once\(name, \(\) => \{\n\s+server\?\.stopSync\(\);\n\s+scrub\(\);\n\s+process\.exit\(code\);/);
  // Database, loopback, role and schema guards are unchanged.
  for (const guard of ["process.env.BROWSER_DB_HOST !== '127.0.0.1'", "!['browser', 'browser-write'].includes(process.env.UIM_QA_ROLE)",
    'requires an already-migrated target; it will not reset the schema.', "BROWSER_DB_PORT !== '3312'", 'BROWSER_DB_DATABASE must be chs_uim_test']) {
    assert.ok(harness.includes(guard), guard);
  }
});

test('uat-roles matches the current dashboard heading and the seeded CADS request card', () => {
  const roles = source('tests/browser/uat-roles.mjs');
  assert.match(roles, /account\.portal === 'admin' \? 'Admin workspace' : 'Member workspace'\);/);
  assert.match(source('resources/views/member/dashboard.blade.php'), /<x-page-header title="Member workspace"/);
  assert.doesNotMatch(roles, /\/UAT\/\)/, 'old member heading pattern removed');
  // Scoped to the seeded CADS request: the card article is named by its subject heading.
  const subject = 'UAT document tracking request';
  assert.ok(source('database/seeders/UatTestSeeder.php').includes(`'subject' => '${subject}'`));
  assert.match(roles, /cads\.getByRole\('article', \{ name: 'UAT document tracking request', exact: true \}\)/);
  assert.match(roles, /seededCard\.getByRole\('button', \{ name: \/\^Open details for \/ \}\)/);
  assert.doesNotMatch(roles, /view details/i, 'outdated locator removed');
  const card = source('resources/views/committee-requests/_card.blade.php');
  assert.match(card, /^<article class="[^"\n]*" data-request-card="\{\{ \$modalId \}\}" aria-labelledby="\{\{ \$modalId \}\}-card-title">$/m);
  assert.match(card, /<h2 [^>]*id="\{\{ \$modalId \}\}-card-title">\{\{ \$req->subject \}\}<\/h2>/);
  assert.match(card, /data-open-modal="\{\{ \$modalId \}\}" aria-haspopup="dialog" aria-label="Open details for \{\{ \$req->reference\(\) \}\}"/);
  // The decision control is the one inside the dialog that this card opens.
  assert.match(source('resources/views/committee-requests/_actions.blade.php'), /<label for="\{\{ \$modalId \}\}-decision">Final decision<\/label>/);
  const dialogLib = source('tests/browser/lib/request-dialog.mjs');
  assert.match(dialogLib, /workflowPanel\.locator\(`\[id="\$\{dialogId\}-decision"\]`\)/);
  // The form is the decision field's own closest ancestor, never a has: filter.
  assert.match(dialogLib, /const decisionForm = decision\.locator\('xpath=ancestor::form\[1\]'\);/);
  assert.doesNotMatch(dialogLib + roles, /has: decision/);
  assert.match(roles, /ok\(decidePath === memberDecideEndpoint\(detailDialog\)/);
  // Decision outcome assertions are preserved.
  assert.match(roles, /'CADS member can record the seeded CADS final decision'/);
  assert.match(roles, /#uimConfirmModal\.is-open/);
});

test('uat-roles selects the seeded dialog\'s Workflow tab before using its decision field', () => {
  const roles = source('tests/browser/uat-roles.mjs');
  // Current markup: the dialog root carries the id; Workflow is an unselected tab whose hidden
  // panel contains the review actions, including the Final decision field.
  assert.match(source('resources/views/components/modal.blade.php'), /'id' => \$id, 'role' => 'dialog'/);
  const details = source('resources/views/committee-requests/_details.blade.php');
  assert.match(details, /<x-modal :id="\$modalId"/);
  assert.match(details, /<button type="button" role="tab" id="\{\{ \$modalId \}\}-tab-workflow" aria-selected="false" aria-controls="\{\{ \$modalId \}\}-workflow-panel"/);
  const panelStart = details.indexOf('<div id="{{ $modalId }}-workflow-panel" role="tabpanel"');
  const panelEnd = details.indexOf('<div id="{{ $modalId }}-activity-panel"');
  const actions = details.indexOf("@include('committee-requests._actions')");
  assert.ok(panelStart > 0 && panelStart < actions && actions < panelEnd, 'actions are inside the Workflow panel');
  assert.match(details.slice(panelStart, panelStart + 200), /data-doc-panel="workflow" tabindex="0" hidden>/);
  // Every step is scoped to the seeded request's own dialog, in user order.
  const steps = [
    "await openDetails.click();",
    'const { dialog, workflowTab, workflowPanel, decision, decisionForm } = requestDialogLocators(cads, detailDialog);',
    "await dialog.waitFor({ state: 'visible' });",
    'await workflowTab.click();',
    "await workflowPanel.waitFor({ state: 'visible' });",
    "ok(await workflowTab.getAttribute('aria-selected') === 'true', 'seeded request dialog selects its Workflow tab');",
    "await decision.waitFor({ state: 'visible' });",
    "ok(await decisionForm.count() === 1, 'seeded request decision field has exactly one containing form');",
    "const decidePath = new URL(await decisionForm.getAttribute('action'), base).pathname;",
    'ok(decidePath === memberDecideEndpoint(detailDialog), `seeded request decision form posts to its own decide endpoint (${decidePath})`);',
    "await decision.selectOption('approved');",
    "await decisionForm.getByRole('button', { name: 'Record final decision' }).click();",
  ];
  let at = -1;
  for (const step of steps) {
    const next = roles.indexOf(step);
    assert.ok(next > at, `in order: ${step}`);
    at = next;
  }
  // Normal interaction only: no forced clicks, no visibility or tab-state manipulation.
  assert.doesNotMatch(roles, /force:\s*true|\.hidden\s*=|setAttribute\(|removeAttribute\(|dispatchEvent\(/);
  assert.doesNotMatch(roles, /\.evaluate\(/, 'the decision is submitted with its own button, not a script call');
});

test('the CADS approval can only pass on the saved request, after its own decide response', () => {
  const roles = source('tests/browser/uat-roles.mjs');
  // Static explanatory text contains "Approved" whatever the request state, so page text proves nothing.
  const details = source('resources/views/committee-requests/_details.blade.php');
  assert.ok(details.includes('Approved work is completed separately.') && details.includes('Approved work remains open until it is marked complete.'));
  assert.doesNotMatch(roles, /textContent\.includes\('Approved'\)|textContent\(\)\)\.includes\('Approved'\)|getByText\('Approved'/, 'no page-wide "Approved" search');
  // The success check reads the seeded card's server-rendered status badge after the redirect.
  const badge = source('resources/views/components/ui/status-badge.blade.php');
  assert.match(badge, /'approved' => \['icon' => 'check-circle', 'label' => 'Approved', 'class' => 'is-approved'\]/);
  assert.match(badge, /'pending' => \['icon' => 'clock', 'label' => 'Pending', 'class' => 'is-pending'\]/);
  const card = source('resources/views/committee-requests/_card.blade.php');
  assert.match(card, /\$statusLabel = \$req->isPending\(\) \? \$req->stageLabel\(\)/, 'a pending card never reads "Approved"');
  assert.match(card, /<x-ui\.status-badge :status="\$req->status" :label="\$statusLabel" \/>/);
  assert.match(roles, /cads\.getByRole\('article', \{ name: 'UAT document tracking request', exact: true \}\)\n\s+\.locator\('\.request-row-state \.status-badge\.is-approved'\);/);
  assert.match(roles, /ok\(await decidedBadge\.count\(\) === 1 && \(await decidedBadge\.textContent\(\)\)\.trim\(\) === 'Approved', 'CADS member can record the seeded CADS final decision'\);/);
  // The decide response is this request's own POST, and success is read only after it and the reload.
  assert.match(roles, /const decidePath = new URL\(await decisionForm\.getAttribute\('action'\), base\)\.pathname;/);
  assert.match(roles, /response\.request\(\)\.method\(\) === 'POST'\n\s+&& new URL\(response\.url\(\)\)\.pathname === decidePath\)/);
  const order = [
    "await confirmDialog.locator('#uimConfirmGo').click();",
    "ok(firstOutcome === 'submitted', `one confirmation submits the seeded decision without a \"Selections changed\" review",
    'const decideResponse = await decided;',
    "ok(decideResponse?.status() === 302,",
    "await cads.waitForLoadState('networkidle');",
    "const decidedBadge = cads.getByRole('article'",
    "'CADS member can record the seeded CADS final decision');",
  ];
  let at = -1;
  for (const step of order) {
    const next = roles.indexOf(step);
    assert.ok(next > at, `in order: ${step}`);
    at = next;
  }
  // Confirmation controls are scoped to the open confirmation dialog; the review step is explicit.
  assert.match(roles, /const confirmDialog = cads\.locator\('#uimConfirmModal\.is-open'\);/);
  assert.match(roles, /confirmDialog\.getByText\('Selections changed\. Review them before continuing\.'/);
  assert.match(roles, /QA-8\.10-01 acceptance/, 'the QA-8.10-01 acceptance check is documented where it is made');
  // QA-8.10-01: exactly one confirmation; a spurious review fails instead of being confirmed again.
  assert.equal(roles.match(/#uimConfirmGo/g).length, 1);
  assert.doesNotMatch(roles, /firstOutcome === 'review'|Approve request|Decision: Approve/);
  // Access-control and visibility coverage is unchanged.
  assert.equal(roles.match(/checkRoute\(/g).length, 9);
  for (const label of ["sees only its committee's owned documents", 'sees only authorized committee requests', 'has no browser console/runtime errors', 'CHEAR sees the document shared with its committee', 'multi-committee selector exposes only assigned committees']) {
    assert.ok(roles.includes(label), label);
  }
});
