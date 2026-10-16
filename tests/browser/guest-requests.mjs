// Guest committee-request browser checks (real rendered UI, simulated import).
//
// Covers: landing renders public request links (no login wall) on desktop and
// mobile, the configured redirect issues a 302 to the exact configured test
// URL, the unconfigured committee renders the styled unavailable page (never
// a login prompt), a signed CFIM fixture import (simulated CBRRS delivery)
// lands in the committee-request pipeline with a CR- reference, and a signed
// CHEAR fixture import still lands in the reviewer guest queue.
// Run directly: node tests/browser/guest-requests.mjs
import { createHmac } from 'node:crypto';
import { mkdirSync } from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { bootApp, checkCollector, importPlaywright, launchBrowser } from './lib/app-server.mjs';

// Test-only fixture identity. Never a real form URL, ID, or secret: these
// values exist only inside this script and the scratch test database.
const TEST_COMMITTEE_FORM_ID = 'browser-fixture-cfim-form';
const TEST_COMMITTEE_FORM_SECRET = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';
const TEST_GUEST_FORM_ID = 'browser-fixture-chear-form';
const TEST_GUEST_FORM_SECRET = 'abcdef0123456789abcdef0123456789abcdef0123456789abcdef0123456789';
const TEST_FORM_URL = 'https://docs.google.com/forms/d/e/TEST-CFIM-BROWSER/viewform';
process.env.GUEST_CFIM_FORM_ID = TEST_COMMITTEE_FORM_ID;
process.env.GUEST_CFIM_FORM_SECRET = TEST_COMMITTEE_FORM_SECRET;
process.env.GUEST_CFIM_FORM_URL_OVERRIDE = TEST_FORM_URL;
process.env.GUEST_CHEAR_FORM_ID = TEST_GUEST_FORM_ID;
process.env.GUEST_CHEAR_FORM_SECRET = TEST_GUEST_FORM_SECRET;

const { finish, ok } = checkCollector();
const shots = path.join(os.tmpdir(), 'uim-browser-artifacts', 'guest-requests');
mkdirSync(shots, { recursive: true });

const chromium = await importPlaywright();
const { base, stop, artisan } = await bootApp({
  seeds: [
    { name: 'Guest Reviewer', email: 'browser.guest.reviewer@g.batstate-u.edu.ph', password: 'pw123456', role: 'member', committee: 'cfim', assignments: [{ committee_key: 'cfim', position: 'Project Head' }] },
    { name: 'CHEAR Reviewer', email: 'browser.chear.reviewer@g.batstate-u.edu.ph', password: 'pw123456', role: 'member', committee: 'chear' },
  ],
});

// Review authority + published CMS mapping (cfim configured, chear blank).
artisan([
  'tinker',
  '--execute',
  `$u=App\\Models\\User::where('email','browser.guest.reviewer@g.batstate-u.edu.ph')->firstOrFail();` +
    `App\\Models\\CommitteeWorkflowAuthority::create(['user_id'=>$u->id,'committee_key'=>'cfim','stage'=>'review','active'=>true]);` +
    `$c=App\\Services\\UimContent::defaultCommittees();` +
     `foreach($c as $i=>$row){ if(($row['id']??'')==='cfim'){ $c[$i]['google_form_url']='https://forms.gle/PUBLISHED-BROWSER-FIXTURE'; } }` +
    `App\\Services\\UimContent::saveDraft(App\\Services\\UimContent::KEY_COMMITTEES,$c,$u);` +
    `App\\Services\\UimContent::publishAll($u);echo 'cms ready';`,
]);
const browser = await launchBrowser(chromium);

async function login(page, email, portal = 'member') {
  await page.goto(`${base}/login`);
  await page.fill('#email', email);
  await page.fill('#password', 'pw123456');
  await page.locator('button[type=submit]').click();
  await page.waitForURL((url) => url.pathname.startsWith(`/${portal}/`));
}

const noOverflow = async (page, label) => {
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  ok(overflow <= 1, `${label}: no horizontal overflow (delta ${overflow}px)`);
};

const postImport = (formId, secret, payload) => {
  const raw = JSON.stringify(payload);
  const timestamp = String(Math.floor(Date.now() / 1000));
  const signature = createHmac('sha256', secret).update(`${timestamp}.${raw}`).digest('hex');

  return fetch(`${base}/api/integrations/google-forms/import`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      'X-UIM-Form-Id': formId,
      'X-UIM-Timestamp': timestamp,
      'X-UIM-Signature': signature,
    },
    body: raw,
  });
};

try {
  for (const width of [1280, 375]) {
    const guest = await browser.newPage({ viewport: { width, height: 900 } });
    await guest.goto(base, { waitUntil: 'networkidle' });
    const link = guest.locator('a[href="/request/cfim"]').first();
    ok((await link.count()) >= 1, `[${width}px] landing exposes a public CFIM request link`);
    ok(((await link.first().textContent()) || '').includes('Submit'), `[${width}px] public link needs no login`);
    await noOverflow(guest, `[${width}px] landing`);
    if (width === 375) await guest.screenshot({ path: path.join(shots, 'landing-375.png') });
    await guest.close();
  }

  // Configured redirect: exact test URL, no login prompt.
  const redirect = await fetch(`${base}/request/cfim`, { redirect: 'manual' });
  ok(redirect.status === 302, 'configured committee redirects (302)');
  ok(redirect.headers.get('location') === TEST_FORM_URL, 'redirect targets the exact configured test URL');
  await redirect.arrayBuffer().catch(() => {});

  // Unknown slug 404s; unconfigured committee renders the unavailable page.
  const unknown = await fetch(`${base}/request/unknown`);
  ok(unknown.status === 404, 'unknown committee slug returns 404');
  const unavailable = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  await unavailable.goto(`${base}/request/chear`, { waitUntil: 'networkidle' });
  const unavailableBody = (await unavailable.locator('body').textContent()) || '';
  ok(unavailableBody.includes('Form not available yet'), 'unconfigured committee renders the unavailable state');
  ok(!(await unavailable.locator('#uimConfirmModal.open').count()), 'unavailable state shows no login prompt');
  await unavailable.screenshot({ path: path.join(shots, 'unavailable-1280.png') });
  await unavailable.close();

  // Simulated CBRRS delivery: signed CFIM fixture import routes to the
  // committee-request pipeline (public CFIM form slot is reused for CBRRS).
  const committeePayload = {
    google_response_id: 'browser-fixture-response-cfim',
    requester_name: 'Browser Guest',
    requester_email: 'browser.guest@example.test',
    email_verified: true,
    request_type: 'Fund request',
    details: 'Simulated browser import.',
    submitted_at: new Date(Date.now() - 60000).toISOString(),
  };
  const imported = await postImport(TEST_COMMITTEE_FORM_ID, TEST_COMMITTEE_FORM_SECRET, committeePayload);
  ok(imported.status === 200, 'signed CFIM fixture import accepted (simulated)');
  const { reference } = await imported.json();
  ok(typeof reference === 'string' && reference.startsWith('CR-'), 'CFIM import returns a CR reference');

  // Committee reviewer queue shows the imported request with requester identity.
  const reviewer = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  await login(reviewer, 'browser.guest.reviewer@g.batstate-u.edu.ph');
  await reviewer.goto(`${base}/member/committee-requests`, { waitUntil: 'networkidle' });
  const committeeBody = (await reviewer.locator('body').textContent()) || '';
  ok(committeeBody.includes('Fund request'), 'committee queue lists the imported CFIM request');
  ok(committeeBody.includes('Browser Guest'), 'imported request shows the requester name');
  ok(committeeBody.includes('browser.guest@example.test'), 'imported request shows the requester email');
  ok(committeeBody.includes('Imported submission'), 'imported request is labelled as an import');
  await noOverflow(reviewer, '[1280px] committee queue');
  await reviewer.screenshot({ path: path.join(shots, 'committee-queue-1280.png') });
  await reviewer.close();

  // CHEAR keeps the guest flow: signed fixture import still returns a UIM
  // reference and lands in the guest reviewer queue.
  const guestPayload = {
    google_response_id: 'browser-fixture-response-chear',
    requester_name: 'Browser Guest',
    requester_email: 'browser.guest@example.test',
    email_verified: true,
    request_type: 'assistance',
    details: 'Simulated browser guest import.',
    submitted_at: new Date(Date.now() - 60000).toISOString(),
  };
  const guestImported = await postImport(TEST_GUEST_FORM_ID, TEST_GUEST_FORM_SECRET, guestPayload);
  ok(guestImported.status === 200, 'signed CHEAR fixture import accepted (simulated)');
  const guestJson = await guestImported.json();
  ok(typeof guestJson.reference === 'string' && guestJson.reference.startsWith('UIM-'), 'CHEAR import still returns a UIM reference');

  const guestReviewer = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  await login(guestReviewer, 'browser.chear.reviewer@g.batstate-u.edu.ph');
  await guestReviewer.goto(`${base}/member/guest-requests`, { waitUntil: 'networkidle' });
  ok(((await guestReviewer.locator('body').textContent()) || '').includes(guestJson.reference), 'guest reviewer queue lists the CHEAR import');
  await noOverflow(guestReviewer, '[1280px] guest queue');
  await guestReviewer.screenshot({ path: path.join(shots, 'guest-queue-1280.png') });
  await guestReviewer.close();
} finally {
  await browser.close();
  await stop();
}

finish('GUEST REQUEST BROWSER');
