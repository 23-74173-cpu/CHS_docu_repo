// Guest committee-request browser checks (real rendered UI, simulated import).
//
// Covers: landing renders public request links (no login wall) on desktop and
// mobile, the configured redirect issues a 302 to the exact configured test
// URL, the unconfigured committee renders the styled unavailable page (never
// a login prompt), and a signed fixture import (simulated Google Forms
// delivery, HMAC-signed in this script) lands in the reviewer queue.
// Run directly: node tests/browser/guest-requests.mjs
import { createHmac } from 'node:crypto';
import { mkdirSync } from 'node:fs';
import path from 'node:path';
import { REPO, bootApp, checkCollector, importPlaywright, launchBrowser } from './lib/app-server.mjs';

// Test-only fixture identity. Never a real form URL, ID, or secret: these
// values exist only inside this script and the scratch test database.
const TEST_FORM_ID = 'browser-fixture-cfim-form';
const TEST_FORM_SECRET = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';
const TEST_FORM_URL = 'https://docs.google.com/forms/d/e/TEST-CFIM-BROWSER/viewform';
process.env.GUEST_CFIM_FORM_ID = TEST_FORM_ID;
process.env.GUEST_CFIM_FORM_SECRET = TEST_FORM_SECRET;

const { finish, ok } = checkCollector();
const shots = path.join(REPO, 'artifacts', 'guest-requests');
mkdirSync(shots, { recursive: true });

const chromium = await importPlaywright();
const { base, stop, artisan } = await bootApp({
  seeds: [
    { name: 'Guest Reviewer', email: 'browser.guest.reviewer@g.batstate-u.edu.ph', password: 'pw123456', role: 'member', committee: 'cfim', assignments: [{ committee_key: 'cfim', position: 'Project Head' }] },
  ],
});

// Review authority + published CMS mapping (cfim configured, chear blank).
artisan([
  'tinker',
  '--execute',
  `$u=App\\Models\\User::where('email','browser.guest.reviewer@g.batstate-u.edu.ph')->firstOrFail();` +
    `App\\Models\\CommitteeWorkflowAuthority::create(['user_id'=>$u->id,'committee_key'=>'cfim','stage'=>'review','active'=>true]);` +
    `$c=App\\Services\\UimContent::defaultCommittees();` +
    `foreach($c as $i=>$row){ if(($row['id']??'')==='cfim'){ $c[$i]['google_form_url']='${TEST_FORM_URL}'; } }` +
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

  // Simulated Google Forms delivery: HMAC-signed fixture import.
  const payload = {
    google_response_id: 'browser-fixture-response-1',
    requester_name: 'Browser Guest',
    requester_email: 'browser.guest@example.test',
    email_verified: true,
    request_type: 'assistance',
    details: 'Simulated browser import.',
    submitted_at: new Date(Date.now() - 60000).toISOString(),
  };
  const raw = JSON.stringify(payload);
  const timestamp = String(Math.floor(Date.now() / 1000));
  const signature = createHmac('sha256', TEST_FORM_SECRET).update(`${timestamp}.${raw}`).digest('hex');
  const imported = await fetch(`${base}/api/integrations/google-forms/import`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      'X-UIM-Form-Id': TEST_FORM_ID,
      'X-UIM-Timestamp': timestamp,
      'X-UIM-Signature': signature,
    },
    body: raw,
  });
  ok(imported.status === 200, 'signed fixture import accepted (simulated)');
  const { reference } = await imported.json();
  ok(typeof reference === 'string' && reference.startsWith('UIM-'), 'import returns a UIM reference');

  // Reviewer queue shows the imported request.
  const reviewer = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  await login(reviewer, 'browser.guest.reviewer@g.batstate-u.edu.ph');
  await reviewer.goto(`${base}/member/guest-requests`, { waitUntil: 'networkidle' });
  ok(((await reviewer.locator('body').textContent()) || '').includes(reference), 'reviewer queue lists the imported request');
  await noOverflow(reviewer, '[1280px] reviewer queue');
  await reviewer.screenshot({ path: path.join(shots, 'reviewer-queue-1280.png') });
  await reviewer.close();
} finally {
  await browser.close();
  await stop();
}

finish('GUEST REQUEST BROWSER');
