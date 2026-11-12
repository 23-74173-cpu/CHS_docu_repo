import { bootApp, checkCollector, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const { finish, ok } = checkCollector();
const chromium = await importPlaywright();
const { base, stop } = await bootApp({
  seeds: [
    { name: 'CFIM Browser Member', email: 'browser.cfim@g.batstate-u.edu.ph', password: 'pw123456', role: 'member', committee: 'cfim', assignments: [{ committee_key: 'cfim', position: 'Auditor' }, { committee_key: 'chear', position: 'Member' }] },
    { name: 'CADS Browser Officer', email: 'browser.cads@g.batstate-u.edu.ph', password: 'pw123456', role: 'member', committee: 'cads', position: 'Facilitating Officer', assignments: [{ committee_key: 'cads', position: 'Facilitating Officer' }] },
    { name: 'CADS Browser Project Head', email: 'browser.cads.projecthead@g.batstate-u.edu.ph', password: 'pw123456', role: 'member', committee: 'cads', position: 'Project Head', assignments: [{ committee_key: 'cads', position: 'Project Head' }] },
    { name: 'CADS Browser Committee Reviewer', email: 'browser.cads.reviewer@g.batstate-u.edu.ph', password: 'pw123456', role: 'member', committee: 'cads', position: 'Member', assignments: [{ committee_key: 'cads', position: 'Member' }] },
    { name: 'Admin Browser User', email: 'browser.admin@g.batstate-u.edu.ph', password: 'pw123456', role: 'admin' },
  ],
  workflowAuthorities: [
    { committee_key: 'cads', stage: 'review', email: 'browser.cads.projecthead@g.batstate-u.edu.ph' },
    { committee_key: 'cads', stage: 'approval', email: 'browser.cads@g.batstate-u.edu.ph' },
  ],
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
  // Wait for the confirmed form's own POST and the page it returns to before moving on.
  const submitted = page.waitForResponse((response) => response.request().method() === 'POST'
    && response.request().resourceType() === 'document');
  await page.locator('#uimConfirmGo').click();
  await submitted;
  await page.waitForLoadState('load');
}

async function openCard(page, subject) {
  await page.goto(`${base}/member/committee-requests`);
  const card = page.locator('.cr-card', { hasText: subject }).first();
  await card.locator('.cr-card-title').click();
  const modal = page.locator('[data-request-details-modal].is-open');
  await modal.waitFor();
  // The dialog opens on Overview; its review actions live in the Workflow tab panel.
  await modal.locator('[role="tab"][id$="-tab-workflow"]').click();
  await modal.locator('[role="tabpanel"][id$="-workflow-panel"]').waitFor({ state: 'visible' });
  return { card, modal };
}

try {
  const guest = await browser.newPage({ viewport: { width: 1280, height: 800 } });
  await guest.goto(`${base}/member/committee-requests/cads/create`);
  ok(new URL(guest.url()).pathname === '/login', 'guest request action redirects to login');
  await guest.close();

  // One submitter login shared by every width: eight logins a minute (plus the actors below)
  // would trip the login throttle (throttle:10,1). Each width still gets a fresh page.
  const submitterContext = await browser.newContext();
  await login(await submitterContext.newPage(), 'browser.cfim@g.batstate-u.edu.ph');
  for (const width of [320, 375, 430, 768, 1024, 1280, 1440, 1920]) {
    const submitter = await submitterContext.newPage();
    await submitter.setViewportSize({ width, height: 900 });
    await submitter.goto(`${base}/member/committee-requests/cads/create`);
    if (width === 320) {
      await submitter.getByRole('button', { name: 'Save request draft', exact: true }).click();
      ok(await submitter.locator('form[action*="/member/committee-requests/cads"]').evaluate((form) => !form.checkValidity()), '[320px] empty request submission is blocked by required-field validation');
      ok(new URL(submitter.url()).pathname === '/member/committee-requests/cads/create', '[320px] invalid request remains on the form');
    }
    if (width === 1280) {
      ok(await submitter.locator('#active-committee').count() === 1, '[1280px] multi-committee selector is visible');
      ok(await submitter.locator('#active-committee option').count() === 2, '[1280px] selector contains only assigned committees');
      await submitter.selectOption('#active-committee', 'chear');
      ok(await submitter.locator('#active-committee').inputValue() === 'chear', '[1280px] active committee switches securely');
    }
    await submitter.fill('#document-type', 'Project proposal');
    await submitter.fill('#document-link', 'https://example.test/proposal.pdf');
    await submitter.fill('#project-title', `Browser request ${width}`);
    await submitter.fill('#position-category', 'Student organization');
    await submitter.fill('#specified-position', 'Project officer');
    await submitter.fill('#finalization-status', 'Final');
    await submitter.check('#consent');
    await submitter.getByRole('button', { name: 'Save request draft', exact: true }).click();
    await confirm(submitter, 'Save draft');
    await submitter.waitForURL((url) => url.pathname === '/member/committee-requests', { waitUntil: 'commit' });
    await submitter.waitForLoadState('networkidle');
    ok((await submitter.locator('body').textContent()).includes('CADS'), `[${width}px] submitted request appears in member workspace`);
    await submitter.close();
  }

  const projectHead = await browser.newPage({ viewport: { width: 1280, height: 800 } });
  await login(projectHead, 'browser.cads.projecthead@g.batstate-u.edu.ph');
  const draft = await openCard(projectHead, 'Browser request 1280');
  const assignedReviewer = draft.modal.locator('select[name=assigned_reviewer_id]');
  // Choose this script's own reviewer by name (the shared QA schema also holds UAT fixtures).
  await assignedReviewer.selectOption(await assignedReviewer.locator('option', { hasText: 'CADS Browser Committee Reviewer' }).first().getAttribute('value'));
  await draft.modal.getByRole('button', { name: 'Submit request for review' }).click();
  await confirm(projectHead, 'Submit for review');
  await projectHead.close();

  const reviewer = await browser.newPage({ viewport: { width: 1280, height: 800 } });
  await login(reviewer, 'browser.cads.reviewer@g.batstate-u.edu.ph');
  const claimed = await openCard(reviewer, 'Browser request 1280');
  ok((await claimed.card.innerText()).toLowerCase().includes('committee member review'), 'Project Head assigns the request to a Committee Member reviewer');
  const approverSelect = claimed.modal.locator('select[name="approval_assignee_id"]');
  await approverSelect.selectOption(await approverSelect.locator('option', { hasText: 'CADS Browser Officer' }).first().getAttribute('value'));
  await claimed.modal.locator('textarea[name="review_note"]').fill('Browser Committee Member review completed.');
  await claimed.modal.getByRole('button', { name: 'Complete review' }).click();
  await confirm(reviewer, 'Complete review');
  const reviewed = await openCard(reviewer, 'Browser request 1280');
  ok((await reviewed.card.innerText()).toLowerCase().includes('facilitating officer decision'), 'review handoff moves the request to final approval');
  await reviewer.close();

  const target = await browser.newPage({ viewport: { width: 1280, height: 800 } });
  await login(target, 'browser.cads@g.batstate-u.edu.ph');
  const decision = await openCard(target, 'Browser request 1280');
  ok(await decision.modal.getByRole('button', { name: 'Record final decision' }).count() === 1, 'target committee approver can record a decision');
  await decision.modal.locator('select[name="status"]').selectOption('approved');
  await decision.modal.locator('textarea[name="response_note"]').fill('Browser Facilitating Officer approval.');
  await decision.modal.getByRole('button', { name: 'Record final decision' }).click();
  await confirm(target, 'Approve request');
  const approved = await openCard(target, 'Browser request 1280');
  ok((await approved.card.innerText()).toLowerCase().includes('approved'), 'target committee can approve the request');
  await target.close();

  const admin = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  await login(admin, 'browser.admin@g.batstate-u.edu.ph', 'admin');
  await admin.goto(`${base}/admin/members?modal=memberModal`);
  await admin.fill('#mm-name', 'Managed Multi Assignment');
  await admin.fill('#mm-email', 'managed.multi@g.batstate-u.edu.ph');
  await admin.fill('#mm-password', 'Qa!Browser-2026-Zx9');
  await admin.fill('#mm-password-confirmation', 'Qa!Browser-2026-Zx9');
  await admin.selectOption('#assignment-0-committee', 'cfim');
  await admin.selectOption('#assignment-0-position-preset', 'Auditor');
  await admin.click('#addMemberAssignment');
  await admin.waitForSelector('#assignment-1-committee');
  await admin.selectOption('#assignment-1-committee', 'chear');
  await admin.selectOption('#assignment-1-position-preset', 'Member');
  await admin.locator('#memberModalForm button[type="submit"]').click();
  await confirm(admin, 'Create member');
  await admin.waitForURL((url) => url.pathname === '/admin/members' && !url.searchParams.has('modal'), { waitUntil: 'commit' });
  await admin.waitForLoadState('networkidle');
  ok((await admin.locator('body').textContent()).includes('Managed Multi Assignment'), '[1280px] admin can create one account with multiple assignments');
  await admin.close();
} finally {
  await browser.close();
  await stop();
}

finish('COMMITTEE REQUEST BROWSER');
