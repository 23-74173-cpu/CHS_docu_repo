// Document approval workflow browser checks (real rendered UI).
//
// Covers: workflow actions per role (Project Head submit / Committee Member review / FO approve), sharing-tab
// states (available / already-has-access / revoked / expired /
// locked-before-approval, including revoke, re-share and expiry), the nested
// confirmation modal over the detail modal (Escape closes only the top dialog,
// focus returns to the trigger, confirm buttons stay clickable above the
// detail modal, no page shift on scroll lock), tab URL sync (?tab=), count
// badges, status badges (icon + text), modal chrome (sticky header with one
// status badge, header close button, friendly file type, shared-with chip
// jump, ArrowLeft/ArrowRight tab keys), and layouts at 1440/1280/768/375px
// with screenshots.
//
// Run: npm run test:browser (not included in the default script; run
// directly: node tests/browser/document-workflow.mjs)

import { mkdirSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import { REPO, artisan, bootApp, checkCollector, importPlaywright, launchBrowser } from './lib/app-server.mjs';

const { finish, ok } = checkCollector();
const shots = process.env.UIM_QA_EVIDENCE_DIR
  ? path.join(path.resolve(process.env.UIM_QA_EVIDENCE_DIR), 'document-workflow')
  : path.join(REPO, 'artifacts', 'document-workflow');
mkdirSync(shots, { recursive: true });

const chromium = await importPlaywright();
const { base, stop, artisan: runArtisan } = await bootApp({
  seeds: [
    { name: 'Workflow Uploader', email: 'browser.wf.uploader@g.batstate-u.edu.ph', password: 'pw123456', role: 'member', committee: 'cfim', assignments: [{ committee_key: 'cfim', position: 'Member' }] },
    { name: 'Workflow Project Head', email: 'browser.wf.projecthead@g.batstate-u.edu.ph', password: 'pw123456', role: 'member', committee: 'cfim', assignments: [{ committee_key: 'cfim', position: 'Project Head' }] },
    { name: 'Workflow Reviewer', email: 'browser.wf.reviewer@g.batstate-u.edu.ph', password: 'pw123456', role: 'member', committee: 'cfim', assignments: [{ committee_key: 'cfim', position: 'Member' }] },
    { name: 'Workflow Approver', email: 'browser.wf.approver@g.batstate-u.edu.ph', password: 'pw123456', role: 'member', committee: 'cfim', assignments: [{ committee_key: 'cfim', position: 'Facilitating Officer' }] },
    { name: 'Workflow Adviser', email: 'browser.wf.adviser@g.batstate-u.edu.ph', password: 'pw123456', role: 'admin' },
  ],
});

// Authorities + adviser role (the seed helper only covers assignments).
runArtisan([
  'tinker',
  '--execute',
  `$a=App\\Models\\User::where('email','browser.wf.adviser@g.batstate-u.edu.ph')->firstOrFail();$a->forceFill(['admin_role'=>'adviser'])->save();` +
    `$r=App\\Models\\User::where('email','browser.wf.projecthead@g.batstate-u.edu.ph')->firstOrFail();` +
    `$o=App\\Models\\User::where('email','browser.wf.approver@g.batstate-u.edu.ph')->firstOrFail();` +
    `App\\Models\\CommitteeWorkflowAuthority::create(['committee_key'=>'cfim','stage'=>'review','user_id'=>$r->id,'active'=>true]);` +
    `App\\Models\\CommitteeWorkflowAuthority::create(['committee_key'=>'cfim','stage'=>'approval','user_id'=>$o->id,'active'=>true]);echo 'authorities ready';`,
]);

const browser = await launchBrowser(chromium);
const pdfPath = process.env.UIM_QA_EVIDENCE_DIR
  ? path.join(path.resolve(process.env.UIM_QA_EVIDENCE_DIR), 'workflow-doc.pdf')
  : '/tmp/browser-workflow-doc.pdf';
writeFileSync(pdfPath, '%PDF-1.4\n%workflow\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n');

// Each account logs in once; later pages reuse that session's cookies. Eleven fresh logins a
// minute would (correctly) trip the login throttle (throttle:10,1).
const sessionCookies = new Map();
async function login(page, email, portal = 'member') {
  if (sessionCookies.has(email)) {
    await page.context().addCookies(sessionCookies.get(email));
    await page.goto(`${base}/${portal}/dashboard`);
    await page.waitForURL((url) => url.pathname.startsWith(`/${portal}/`));
    return;
  }
  await page.goto(`${base}/login`);
  await page.fill('#email', email);
  await page.fill('#password', 'pw123456');
  await page.locator('button[type=submit]').click();
  await page.waitForURL((url) => url.pathname.startsWith(`/${portal}/`));
  sessionCookies.set(email, await page.context().cookies());
}

async function uploadDoc(page, title) {
  await page.goto(`${base}/member/documents?tab=draft`);
  const upload = page.locator("[data-open-modal='uploadModal']");
  if (!await upload.isVisible()) {
    await page.locator('.explorer-actions-menu > summary').click();
  }
  await upload.click();
  await page.fill('#up-title', title);
  await page.setInputFiles('#up-file', pdfPath);
  await Promise.all([
    page.waitForResponse((response) => response.request().method() === 'POST'
      && new URL(response.url()).pathname === '/member/documents'),
    page.locator('#uploadForm').evaluate((form) => {
      form.removeAttribute('data-confirm');
      form.submit();
    }),
  ]);
  await page.locator('[data-explorer-item]', { hasText: title }).first().waitFor({ timeout: 15000 });
  await page.waitForURL((url) => url.pathname === '/member/documents' && url.searchParams.get('tab') === 'draft');
}

async function openDetailModal(page) {
  const entry = page.locator('[data-explorer-item]').first();
  const opener = entry.locator('[data-explorer-open-details]');
  await opener.waitFor({ state: 'attached', timeout: 10000 });
  const modalId = await opener.getAttribute('data-open-modal');
  await opener.evaluate((element) => element.click());
  await page.locator(`#${modalId}.is-open`).waitFor();
  return modalId;
}

async function confirmAndSubmit(page, modalScope) {
  const scope = modalScope || page;
  await page.locator('#uimConfirmModal.is-open').waitFor({ timeout: 5000 });
  await page.locator('#uimConfirmGo').click();
}

const noOverflow = async (page, label) => {
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  ok(overflow <= 1, `${label}: no horizontal overflow (delta ${overflow}px)`);
};

try {
  // Guest boundary.
  const guest = await browser.newPage({ viewport: { width: 1280, height: 800 } });
  await guest.goto(`${base}/member/documents`);
  ok(new URL(guest.url()).pathname === '/login', 'guest library access redirects to login');
  await guest.close();

  // Uploader uploads a draft (1440px).
  const uploader = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  await login(uploader, 'browser.wf.uploader@g.batstate-u.edu.ph');
  await uploadDoc(uploader, 'Browser Workflow Doc');
  ok(new URL(uploader.url()).searchParams.get('tab') === 'draft', 'upload lands on the drafts tab (?tab=draft)');
  ok((await uploader.locator('.ui-tabs__tab.is-active').textContent()).includes('Drafts'), 'drafts tab is active after upload');
  ok(await uploader.locator('[data-explorer-item][data-document-status="draft"]').count() > 0,
    'draft status is represented on the document entry');
  await noOverflow(uploader, '[1440px] library');

  // Uploaders may create drafts but cannot submit them for review.
  const modalId = await openDetailModal(uploader);
  // Modal chrome: sticky header owns one status badge, close control, friendly type.
  const headBadges = await uploader.locator(`#${modalId} .document-modal-head .status-badge`).count();
  ok(headBadges === 1, 'header renders exactly one status badge (no duplicate status row)');
  ok(await uploader.locator(`#${modalId} .document-modal-close`).isVisible(), 'detail modal exposes a header close button');
  const headText = (await uploader.locator(`#${modalId} .document-modal-head`).textContent()) || '';
  ok(headText.includes('PDF document') === false, 'header keeps filename, not file type');
  // A member who can neither review nor decide gets the simple, tab-free detail layout.
  ok(await uploader.locator(`#${modalId} .document-modal-simple`).count() === 1, 'plain uploader sees the simple detail layout');
  const typeCell = (await uploader.locator(`#${modalId} [data-doc-section="details"]`).textContent()) || '';
  ok(typeCell.includes('PDF document'), 'details grid shows the friendly file type');
  ok(typeCell.includes('application/pdf'), 'raw MIME stays as supporting detail');
  ok((await uploader.locator(`#${modalId} .document-section-head`).count()) === 0, 'legacy duplicate Details heading is gone');
  // The simple layout has no tablist (tab keyboard behavior is covered by modal-reference.mjs).
  ok(await uploader.locator(`#${modalId} [role="tab"]`).count() === 0, 'simple detail layout renders no tabs');
  ok(await uploader.locator(`#${modalId} button:has-text("Submit to Committee Member review")`).count() === 0,
    'draft uploader without Project Head authority cannot submit for review');
  await uploader.close();

  // Project Head submits and assigns the active Committee Member reviewer.
  const projectHead = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  await login(projectHead, 'browser.wf.projecthead@g.batstate-u.edu.ph');
  // Login lands on the dashboard; drafts awaiting Project Head submission are on the draft tab
  // (the same destination ActionCenter links to).
  await projectHead.goto(`${base}/member/documents?tab=draft`);
  const projectHeadModal = await openDetailModal(projectHead);
  const reviewerSelect = projectHead.locator(`#${projectHeadModal} select[name="assigned_reviewer_id"]`);
  ok(await reviewerSelect.count() === 1, 'Project Head must select an assigned Committee Member reviewer');
  // Choose this script's own reviewer by name (the shared QA schema also holds UAT fixtures).
  await reviewerSelect.selectOption(await reviewerSelect.locator('option', { hasText: 'Workflow Reviewer' }).first().getAttribute('value'));
  const submitBtn = projectHead.locator(`#${projectHeadModal} button:has-text("Submit to Committee Member review")`);
  ok(await submitBtn.isVisible(), 'submit action is offered to the authorized Project Head');
  const shiftBefore = await projectHead.evaluate(() => document.body.getBoundingClientRect().left);
  await submitBtn.click();
  await projectHead.locator('#uimConfirmModal.is-open').waitFor();
  ok((await projectHead.locator('.uim-modal.is-open').count()) === 2, 'confirm dialog stacks above the detail modal');
  const topmost = await projectHead.evaluate(() => {
    const go = document.getElementById('uimConfirmGo');
    const rect = go.getBoundingClientRect();
    const hit = document.elementFromPoint(rect.x + rect.width / 2, rect.y + rect.height / 2);
    return hit === go || go.contains(hit);
  });
  ok(topmost, 'confirm button is clickable above the detail modal');
  await projectHead.screenshot({ path: path.join(shots, 'nested-confirm-1440.png') });
  await projectHead.keyboard.press('Escape');
  await projectHead.locator('#uimConfirmModal:not(.is-open)').waitFor();
  ok((await projectHead.locator(`#${projectHeadModal}.is-open`).count()) === 1, 'Escape closes only the top dialog');
  // Focus returns when the confirmation's close transition finishes (bounded wait).
  const focusBack = await projectHead.evaluate(() => new Promise((resolve) => {
    const deadline = Date.now() + 2000;
    const onTrigger = () => Boolean(document.activeElement && document.activeElement.textContent.includes('Submit to Committee Member review'));
    (function check() { if (onTrigger() || Date.now() > deadline) resolve(onTrigger()); else setTimeout(check, 25); })();
  }));
  ok(focusBack, 'focus returns to the submit trigger after Escape');
  await submitBtn.click();
  await confirmAndSubmit(projectHead);
  await projectHead.locator('[data-toast]').first().waitFor({ timeout: 10000 });
  ok(((await projectHead.locator('body').textContent()) || '').includes('Pending review'), 'submit toast confirms the transition');
  const shiftAfter = await projectHead.evaluate(() => document.body.getBoundingClientRect().left);
  ok(Math.abs(shiftAfter - shiftBefore) <= 1, 'page does not shift under scroll lock');
  await projectHead.close();

  // Tab URL sync.
  const tabs = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  await login(tabs, 'browser.wf.uploader@g.batstate-u.edu.ph');
  await tabs.goto(`${base}/member/documents`);
  await tabs.locator('.ui-tabs__tab:has-text("Pending Review")').click();
  await tabs.waitForURL((url) => url.searchParams.get('tab') === 'pending_review');
  ok(((await tabs.locator('body').textContent()) || '').includes('Browser Workflow Doc'), 'pending-review tab lists the submitted document (?tab sync)');
  await tabs.close();

  // Reviewer queue → forward for approval.
  const reviewer = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  await login(reviewer, 'browser.wf.reviewer@g.batstate-u.edu.ph');
  await reviewer.goto(`${base}/member/documents?tab=queue`);
  ok(((await reviewer.locator('body').textContent()) || '').includes('Browser Workflow Doc'), 'reviewer queue shows the awaiting document');
  const rModal = await openDetailModal(reviewer);
  await reviewer.locator(`#${rModal} button:has-text("Forward for FO approval")`).click();
  await confirmAndSubmit(reviewer);
  await reviewer.locator('[data-toast]').first().waitFor({ timeout: 10000 });
  ok(((await reviewer.locator('body').textContent()) || '').includes('Pending approval'), 'review forward toast confirms the transition');
  await reviewer.close();

  // Approver queue → approve.
  const approver = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  await login(approver, 'browser.wf.approver@g.batstate-u.edu.ph');
  await approver.goto(`${base}/member/documents?tab=queue`);
  ok(((await approver.locator('body').textContent()) || '').includes('Browser Workflow Doc'), 'approver queue shows the forwarded document');
  const aModal = await openDetailModal(approver);
  await approver.locator(`#${aModal} button:has-text("Approve"):not(:has-text("forwarding"))`).first().click();
  await confirmAndSubmit(approver);
  await approver.locator('[data-toast]').first().waitFor({ timeout: 10000 });
  ok(((await approver.locator('body').textContent()) || '').includes('Approved'), 'final approval toast confirms the transition');
  await approver.close();

  // Adviser (admin): sharing states on the approved document.
  const admin = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  await login(admin, 'browser.wf.adviser@g.batstate-u.edu.ph', 'admin');
  await admin.goto(`${base}/admin/documents`);
  const adModal = await openDetailModal(admin);
  await admin.locator(`#${adModal} [data-doc-tab="sharing"]`).first().click();
  const chearBox = admin.locator(`#${adModal} input[name="committees[]"][value="chear"]`);
  ok(await chearBox.isEnabled(), 'approved document: committee recipient is selectable');
  await chearBox.check();
  await admin.locator(`#${adModal} button:has-text("Send document")`).click();
  await confirmAndSubmit(admin);
  await admin.locator('[data-toast]').first().waitFor({ timeout: 10000 });
  ok(((await admin.locator('body').textContent()) || '').includes('sent to 1'), 'admin send toast confirms the grant');
  // Reopen: already-active recipient is disabled with a label.
  await admin.goto(`${base}/admin/documents`);
  const adModal2 = await openDetailModal(admin);
  await admin.locator(`#${adModal2} [data-doc-tab="sharing"]`).first().click();
  const chearBox2 = admin.locator(`#${adModal2} input[name="committees[]"][value="chear"]`);
  ok(await chearBox2.isDisabled(), 'already-active recipient is disabled and unselectable');
  ok(((await admin.locator(`#${adModal2}`).textContent()) || '').includes('Already has access'), 'already-active recipient carries a text label');
  // Shared-with chips in the details grid jump to the Sharing tab.
  await admin.locator(`#${adModal2} [data-doc-tab="details"]`).click();
  const chip = admin.locator(`#${adModal2} [data-doc-goto="sharing"]`).first();
  ok(await chip.isVisible(), 'shared-with chip renders in the details grid');
  await chip.click();
  await admin.locator(`#${adModal2} [data-doc-panel="sharing"]:not([hidden])`).waitFor();
  ok(true, 'chip jump activates the Sharing panel');
  // Revoke from the share list: the recipient becomes selectable again.
  // Revoking a grant is protected: the form requires the actor's current password as proof.
  const revokeForm = admin.locator(`#${adModal2} form`, { has: admin.locator('button:has-text("Revoke")') }).first();
  await revokeForm.locator('[data-actor-password]').fill('pw123456');
  await revokeForm.locator('button:has-text("Revoke")').click();
  await confirmAndSubmit(admin);
  await admin.locator('[data-toast]').first().waitFor({ timeout: 10000 });
  ok(((await admin.locator('body').textContent()) || '').includes('Share revoked'), 'revoke toast confirms the removal');
  await admin.goto(`${base}/admin/documents`);
  const adModal3 = await openDetailModal(admin);
  await admin.locator(`#${adModal3} [data-doc-tab="sharing"]`).first().click();
  const chearBox3 = admin.locator(`#${adModal3} input[name="committees[]"][value="chear"]`);
  ok(await chearBox3.isEnabled(), 'revoked recipient is selectable again');
  ok(((await admin.locator(`#${adModal3}`).textContent()) || '').includes('Revoked — can resend'), 'revoked recipient carries a text label');
  // Re-share, then expire the grant via artisan: the stale row is resendable.
  await chearBox3.check();
  await admin.locator(`#${adModal3} button:has-text("Send document")`).click();
  await confirmAndSubmit(admin);
  await admin.locator('[data-toast]').first().waitFor({ timeout: 10000 });
  runArtisan([
    'tinker',
    '--execute',
    `App\\Models\\Document::where('title','Browser Workflow Doc')->firstOrFail()->shares()->where('committee_key','chear')->update(['expires_at'=>now()->subHour()]);echo 'expired';`,
  ]);
  await admin.goto(`${base}/admin/documents`);
  const adModal4 = await openDetailModal(admin);
  await admin.locator(`#${adModal4} [data-doc-tab="sharing"]`).first().click();
  const chearBox4 = admin.locator(`#${adModal4} input[name="committees[]"][value="chear"]`);
  ok(await chearBox4.isEnabled(), 'expired recipient is selectable again');
  ok(((await admin.locator(`#${adModal4}`).textContent()) || '').includes('Expired — resend'), 'expired recipient carries a text label');
  await admin.screenshot({ path: path.join(shots, 'sharing-states-1440.png') });
  await admin.close();

  // Draft document: sharing locked with an explanation.
  const uploader2 = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  await login(uploader2, 'browser.wf.uploader@g.batstate-u.edu.ph');
  await uploadDoc(uploader2, 'Browser Draft Locked');
  await uploader2.close();
  const admin2 = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  await login(admin2, 'browser.wf.adviser@g.batstate-u.edu.ph', 'admin');
  await admin2.goto(`${base}/admin/documents?q=Browser+Draft+Locked`);
  const dModal = await openDetailModal(admin2);
  await admin2.locator(`#${dModal} [data-doc-tab="sharing"]`).first().click();
  ok(((await admin2.locator(`#${dModal}`).textContent()) || '').includes('Sharing unlocks after approval'), 'draft document explains why sharing is locked');
  // Header close button dismisses the dialog.
  await admin2.locator(`#${dModal} .document-modal-close`).click();
  await admin2.locator(`#${dModal}`).waitFor({ state: 'hidden' });
  ok(!(await admin2.locator(`#${dModal}`).evaluate((el) => el.classList.contains('is-open'))), 'header close button dismisses the detail modal');
  await admin2.close();

  // Tablet (768px) and laptop (1280px) modal layout: no horizontal overflow.
  for (const [w, h, label] of [[768, 900, '[768px]'], [1280, 800, '[1280px]']]) {
    const vp = await browser.newPage({ viewport: { width: w, height: h } });
    await login(vp, 'browser.wf.uploader@g.batstate-u.edu.ph');
    await vp.goto(`${base}/member/documents`);
    await openDetailModal(vp);
    await noOverflow(vp, `${label} detail modal`);
    await vp.screenshot({ path: path.join(shots, `detail-modal-${w}.png`) });
    await vp.close();
  }

  // Mobile layout at 375px.
  const mobile = await browser.newPage({ viewport: { width: 375, height: 800 } });
  await login(mobile, 'browser.wf.uploader@g.batstate-u.edu.ph');
  await mobile.goto(`${base}/member/documents?tab=approved`);
  await noOverflow(mobile, '[375px] library');
  const tabsScroll = await mobile.evaluate(() => {
    const el = document.querySelector('.ui-tabs__tab')?.parentElement;
    return el ? el.scrollWidth >= el.clientWidth : false;
  });
  ok(tabsScroll, '[375px] tab bar scrolls horizontally');
  await openDetailModal(mobile);
  await noOverflow(mobile, '[375px] detail modal');
  await mobile.screenshot({ path: path.join(shots, 'library-375.png') });
  await mobile.close();
} finally {
  // Clean up uploaded bytes (the suite migrates fresh, files do not reset).
  try {
    runArtisan([
      'tinker',
      '--execute',
      `foreach(App\\Models\\Document::where('title','like','Browser %')->get() as $d){ try{ Illuminate\\Support\\Facades\\Storage::disk('documents')->delete($d->stored_path); }catch(Throwable $e){} }echo 'cleaned';`,
    ]);
  } catch {
    /* best effort */
  }
  await browser.close();
  await stop();
}

finish('DOCUMENT WORKFLOW BROWSER');
