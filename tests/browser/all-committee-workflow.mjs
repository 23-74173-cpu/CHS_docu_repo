// End-to-end proof that every configured committee supports the same
// Project Head submit -> assigned Committee Member review -> FO decision -> completion path.
//
// Runs against the isolated chs_uim_test database through bootApp(), which
// refuses anything except APP_ENV=testing / chs_uim_test / chs_test. Three
// shared workflow users keep login attempts well under the IP throttle while
// still exercising each committee through the real browser UI.
import { bootApp, checkCollector, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const { finish, ok } = checkCollector();
const chromium = await importPlaywright();

const COMMITTEES = [
  { key: 'cfim', abbr: 'CFIM', kind: 'funds', title: 'Browser CFIM funding request' },
  { key: 'chear', abbr: 'CHEAR', kind: 'assistance', title: 'Browser CHEAR assistance request' },
  { key: 'cads', abbr: 'CADS', kind: 'tracking', title: 'Browser CADS tracking request' },
  { key: 'demo-cams', abbr: 'CAMS', kind: 'tracking', title: 'Browser CAMS tracking request' },
  { key: 'demo-caress', abbr: 'CARESS', kind: 'tracking', title: 'Browser CARESS tracking request' },
  { key: 'demo-cast', abbr: 'CAST', kind: 'tracking', title: 'Browser CAST tracking request' },
  { key: 'demo-ccape', abbr: 'CCAPE', kind: 'tracking', title: 'Browser CCAPE tracking request' },
  { key: 'demo-cdrrm', abbr: 'CDRRM', kind: 'tracking', title: 'Browser CDRRM tracking request' },
  { key: 'demo-core', abbr: 'CORE', kind: 'tracking', title: 'Browser CORE tracking request' },
  { key: 'demo-csdg', abbr: 'CSDG', kind: 'tracking', title: 'Browser CSDG tracking request' },
];

const subjectFor = (committee) => committee.kind === 'funds' ? 'Fund request' : committee.title;
const allAssignments = (position) => COMMITTEES.map(({ key }) => ({ committee_key: key, position }));

const { base, stop } = await bootApp({
  seeds: [
    { name: 'Browser Submitter', email: 'browser.submitter@example.test', password: 'pw123456', role: 'member', committee: 'cfim', position: 'Member', assignments: allAssignments('Member') },
    { name: 'Browser Project Head', email: 'browser.projecthead@example.test', password: 'pw123456', role: 'member', committee: 'cfim', position: 'Project Head', assignments: allAssignments('Project Head') },
    { name: 'Browser Reviewer', email: 'browser.reviewer@example.test', password: 'pw123456', role: 'member', committee: 'cfim', position: 'Member', assignments: allAssignments('Member') },
    { name: 'Browser Approver', email: 'browser.approver@example.test', password: 'pw123456', role: 'member', committee: 'cfim', position: 'Facilitating Officer', assignments: allAssignments('Facilitating Officer') },
    { name: 'Browser Outsider', email: 'browser.outsider@example.test', password: 'pw123456', role: 'member', committee: 'demo-core', position: 'Member', assignments: [{ committee_key: 'demo-core', position: 'Member' }] },
    { name: 'Browser Admin', email: 'browser.admin@example.test', password: 'pw123456', role: 'admin', admin_role: 'adviser' },
  ],
  workflowAuthorities: COMMITTEES.flatMap(({ key }) => [
    { committee_key: key, stage: 'review', email: 'browser.projecthead@example.test' },
    { committee_key: key, stage: 'approval', email: 'browser.approver@example.test' },
  ]),
});

const browser = await launchBrowser(chromium);

async function login(page, email, portal = 'member') {
  await page.goto(`${base}/login`);
  await page.fill('#email', email);
  await page.fill('#password', 'pw123456');
  await page.locator('button[type=submit]').click();
  await page.waitForURL((url) => url.pathname.startsWith(`/${portal}/`));
}

async function confirm(page, label) {
  const modal = page.locator('#uimConfirmModal.is-open');
  await modal.waitFor();
  ok((await modal.innerText()).includes(label), `confirmation explains "${label}"`);
  await page.locator('#uimConfirmGo').click();
  await page.waitForLoadState('networkidle');
}

async function submitRequest(page, committee) {
  await page.goto(`${base}/member/committee-requests`);
  await page.getByRole('button', { name: 'Start a request', exact: true }).click();
  const picker = page.locator('#committeePickerModal.is-open');
  await picker.waitFor();
  ok(await picker.getByRole('link').count() === COMMITTEES.length, 'picker offers every configured committee');
  await picker.locator(`a[href$="/member/committee-requests/${committee.key}/create"]`).click();
  await page.waitForURL((url) => url.pathname === `/member/committee-requests/${committee.key}/create`);

  if (committee.kind === 'funds') {
    await page.fill('#org', 'Browser Demo Organization');
    await page.selectOption('#request-type', 'Fund request');
    await page.fill('#description', 'Browser-only funding details.');
  } else if (committee.kind === 'assistance') {
    await page.fill('#org', 'Browser Demo Organization');
    await page.fill('#assistance-type', committee.title);
    await page.fill('#event-date', '2026-11-15');
    await page.fill('#details', 'Browser-only assistance details.');
  } else {
    await page.fill('#document-type', 'Browser document');
    await page.fill('#document-link', 'https://example.test/browser-document');
    await page.fill('#project-title', committee.title);
    await page.fill('#position-category', 'Student organization');
    await page.fill('#specified-position', 'Project officer');
    await page.fill('#finalization-status', 'Final');
  }

  if (committee.key.startsWith('demo-')) {
    ok((await page.locator('body').innerText()).includes('DEMO / UNVERIFIED'), `${committee.abbr} form marks the demo slot`);
  }

  await page.check('#consent');
  await page.getByRole('button', { name: 'Save request draft', exact: true }).click();
  await confirm(page, 'Save draft');
  await page.waitForURL((url) => url.pathname === '/member/committee-requests');
  await page.waitForLoadState('networkidle');
  await page.locator('.cr-card').first().waitFor();
  ok((await page.locator('body').innerText()).includes(subjectFor(committee)), `${committee.abbr} submission appears in the workspace`);
}

async function openCard(page, committee) {
  await page.goto(`${base}/member/committee-requests`);
  const card = page.locator('.cr-card', { hasText: subjectFor(committee) }).first();
  const overviewId = await card.getAttribute('data-request-card');
  ok(/^committee-request-member-\d+$/.test(overviewId ?? ''), `${committee.abbr} card has its own overview id`);
  const trigger = card.locator('.cr-card-title button');
  await trigger.click();
  const overview = page.locator(`#${overviewId}[data-request-overview-modal]`);
  await overview.waitFor();
  const details = overview.getByRole('link', { name: /View full details/ });
  const destination = new URL(await details.getAttribute('href'), base);
  await details.click();
  await page.waitForURL(url => url.pathname === destination.pathname);
  const workspace = page.locator('.cr-workspace');
  await workspace.waitFor();
  return { workspace };
}

async function submitForReview(page, committee) {
  const { workspace } = await openCard(page, committee);
  const select = workspace.locator('select[name=assigned_reviewer_id]');
  ok(await select.count() === 1, committee.abbr + ' Project Head can assign a Committee Member reviewer');
  // Choose this script's own reviewer by name: the shared QA schema also holds UAT fixtures,
  // so the first eligible option is not necessarily the account that later completes review.
  await select.selectOption(await select.locator('option', { hasText: 'Browser Reviewer' }).first().getAttribute('value'));
  await workspace.getByRole('button', { name: 'Submit request for review' }).click();
  await confirm(page, 'Submit for review');
  const { workspace: updated } = await openCard(page, committee);
  ok((await updated.innerText()).toLowerCase().includes('committee member review'), committee.abbr + ' is assigned for Committee Member review');
}

async function completeReview(page, committee) {
  const { workspace } = await openCard(page, committee);
  ok(await workspace.getByRole('button', { name: 'Complete review' }).count() === 1, committee.abbr + ' assigned Committee Member can hand off for decision');
  const select = workspace.locator('select[name="approval_assignee_id"]');
  const approverId = await select.locator('option', { hasText: 'Browser Approver' }).first().getAttribute('value');
  await select.selectOption(approverId);
  await workspace.locator('textarea[name="review_note"]').fill('Browser Committee Member review completed.');
  await workspace.getByRole('button', { name: 'Complete review' }).click();
  await confirm(page, 'Complete review');
  const { workspace: updated } = await openCard(page, committee);
  ok((await updated.innerText()).toLowerCase().includes('facilitating officer decision'), `${committee.abbr} is awaiting final approval`);
}

async function decide(page, committee) {
  const { workspace } = await openCard(page, committee);
  ok(await workspace.getByRole('button', { name: 'Record final decision' }).count() === 1, `${committee.abbr} approver can record a decision`);
  await workspace.locator('select[name="status"]').selectOption('approved');
  await workspace.locator('textarea[name="response_note"]').fill('Browser Facilitating Officer approval.');
  await workspace.getByRole('button', { name: 'Record final decision' }).click();
  await confirm(page, 'Approve request');
  const { workspace: updated } = await openCard(page, committee);
  ok((await updated.innerText()).toLowerCase().includes('approved'), `${committee.abbr} creator sees the approved outcome`);
}

async function completeRequest(page, committee) {
  const { workspace } = await openCard(page, committee);
  const complete = workspace.getByRole('button', { name: 'Mark completed', exact: true });
  ok(await complete.count() === 1, `${committee.abbr} authorized member can explicitly complete approved work`);
  await complete.click();
  await confirm(page, 'Mark request completed?');
  const { workspace: updated } = await openCard(page, committee);
  const details = (await updated.innerText()).toLowerCase();
  ok(details.includes('completed'), `${committee.abbr} completion persists after reloading the detail page`);
  ok(await updated.getByRole('button', { name: 'Mark completed', exact: true }).count() === 0,
    `${committee.abbr} completed request no longer offers the completion action`);
}

try {
  const submitter = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  const projectHead = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  const reviewer = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  const approver = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  const outsider = await browser.newPage({ viewport: { width: 1280, height: 900 } });

  await login(submitter, 'browser.submitter@example.test');
  await login(projectHead, 'browser.projecthead@example.test');
  await login(reviewer, 'browser.reviewer@example.test');
  await login(approver, 'browser.approver@example.test');
  await login(outsider, 'browser.outsider@example.test');

  for (const committee of COMMITTEES) {
    await submitRequest(submitter, committee);
  }

  const cfim = COMMITTEES[0];
  const cfimCard = submitter.locator('.cr-card', { hasText: subjectFor(cfim) }).first();
  const cfimReference = (await cfimCard.locator('.cr-reference').textContent()).trim();
  const cfimModal = await openCard(submitter, cfim);
  ok(await cfimModal.modal.getByRole('button', { name: 'Submit request for review' }).count() === 0, 'request creator without Project Head authority cannot submit for review');
  ok(await cfimModal.modal.getByRole('button', { name: 'Complete review' }).count() === 0, 'request creator cannot review');
  ok(await cfimModal.modal.getByRole('button', { name: 'Record final decision' }).count() === 0, 'creator cannot decide their own request');
  await cfimModal.modal.getByRole('button', { name: 'Close request details' }).click();

  await outsider.goto(`${base}/member/committee-requests`);
  const outsiderText = await outsider.locator('body').innerText();
  ok(!outsiderText.includes(subjectFor(cfim)), 'member of another committee cannot see the CFIM request');
  ok(!outsiderText.includes(cfimReference), 'member of another committee cannot see the CFIM reference');
  ok(outsiderText.includes(subjectFor(COMMITTEES.find((c) => c.key === 'demo-core'))), 'member still sees their own committee request');

  for (const committee of COMMITTEES) {
    await submitForReview(projectHead, committee);
  }
  for (const committee of COMMITTEES) {
    await completeReview(reviewer, committee);
  }
  for (const committee of COMMITTEES) {
    await decide(approver, committee);
  }
  for (const committee of COMMITTEES) {
    await completeRequest(submitter, committee);
  }

  const responsive = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  const responsiveErrors = [];
  responsive.on('pageerror', (error) => responsiveErrors.push(error.message));
  responsive.on('console', (message) => {
    if (message.type() === 'error') responsiveErrors.push(message.text());
  });
  await login(responsive, 'browser.submitter@example.test');
  for (const width of [320, 390, 768, 1440]) {
    await responsive.setViewportSize({ width, height: 900 });
    await responsive.goto(`${base}/member/committee-requests`);
    ok(await responsive.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1), `[${width}px] member committee workspace has no horizontal overflow`);
    const trigger = responsive.getByRole('button', { name: 'Start a request', exact: true });
    await trigger.focus();
    await responsive.keyboard.press('Enter');
    const picker = responsive.locator('#committeePickerModal.is-open');
    await picker.waitFor();
    ok(await picker.getByRole('link').count() === COMMITTEES.length, `[${width}px] all committees remain available`);
    await responsive.keyboard.press('Escape');
    ok(await responsive.locator('#committeePickerModal.is-open').count() === 0, `[${width}px] committee picker closes with Escape`);
    await responsive.waitForFunction(() => document.activeElement instanceof HTMLElement
      && document.activeElement.matches('[data-open-modal="committeePickerModal"]'));
    ok(true, `[${width}px] committee picker restores keyboard focus`);
  }
  ok(responsiveErrors.length === 0, 'responsive member checks raise no browser console errors');
  await responsive.close();

  const admin = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  const adminErrors = [];
  admin.on('pageerror', (error) => adminErrors.push(error.message));
  admin.on('console', (message) => {
    if (message.type() === 'error') adminErrors.push(message.text());
  });
  await login(admin, 'browser.admin@example.test', 'admin');
  for (const width of [320, 390, 768, 1440]) {
    await admin.setViewportSize({ width, height: 900 });
    await admin.goto(`${base}/admin/committee-workflow-authorities`);
    ok(await admin.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1), `[${width}px] admin readiness page has no horizontal overflow`);
  }
  const adminText = await admin.locator('body').innerText();
  for (const committee of COMMITTEES) {
    ok(adminText.includes(committee.abbr), `admin readiness page lists ${committee.abbr}`);
  }
  ok(adminText.includes('DEMO / UNVERIFIED'), 'admin readiness page labels demo slots');
  ok(adminErrors.length === 0, 'admin readiness page raises no uncaught browser errors');
  await admin.close();
} finally {
  await browser.close();
  await stop();
}

finish('ALL COMMITTEE WORKFLOW');
